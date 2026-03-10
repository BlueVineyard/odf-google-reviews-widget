<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ODF_Reviews_Sync {

	private $api;

	public function __construct( ODF_Reviews_API $api ) {
		$this->api = $api;

		add_action( 'odf_reviews_daily_sync', array( $this, 'sync' ) );

		// Schedule cron if not already scheduled.
		if ( ! wp_next_scheduled( 'odf_reviews_daily_sync' ) ) {
			$options  = get_option( 'odf_reviews_options', array() );
			$interval = ! empty( $options['cache_duration'] ) ? (int) $options['cache_duration'] : 86400;
			$recurrence = $this->get_recurrence( $interval );
			wp_schedule_event( time(), $recurrence, 'odf_reviews_daily_sync' );
		}
	}

	/**
	 * Map cache_duration to a WP Cron recurrence.
	 */
	private function get_recurrence( $seconds ) {
		if ( $seconds <= 3600 ) {
			return 'hourly';
		}
		if ( $seconds <= 43200 ) {
			return 'twicedaily';
		}
		if ( $seconds <= 86400 ) {
			return 'daily';
		}
		return 'weekly';
	}

	/**
	 * Main sync: fetch all reviews from Google and upsert into CPT.
	 */
	public function sync() {
		$account  = get_option( 'odf_reviews_selected_account', '' );
		$location = get_option( 'odf_reviews_selected_location', '' );

		if ( empty( $account ) || empty( $location ) ) {
			$this->update_status( 'error: No account or location selected.' );
			return new WP_Error( 'no_selection', 'No account or location selected.' );
		}

		$created    = 0;
		$updated    = 0;
		$page_token = '';

		do {
			$response = $this->api->get_reviews( $account, $location, $page_token );

			if ( is_wp_error( $response ) ) {
				$this->update_status( 'error: ' . $response->get_error_message() );
				return $response;
			}

			$reviews = $response['reviews'] ?? array();

			foreach ( $reviews as $review ) {
				$result = $this->process_single_review( $review );
				if ( 'created' === $result ) {
					$created++;
				} elseif ( 'updated' === $result ) {
					$updated++;
				}
			}

			$page_token = $response['nextPageToken'] ?? '';

		} while ( ! empty( $page_token ) );

		$this->update_status( 'success' );

		return array(
			'created' => $created,
			'updated' => $updated,
			'total'   => $created + $updated,
		);
	}

	/**
	 * Process a single Google review: create or update CPT post.
	 */
	private function process_single_review( $review ) {
		$google_id = $review['reviewId'] ?? '';
		if ( empty( $google_id ) ) {
			return 'skipped';
		}

		$reviewer_name = $review['reviewer']['displayName'] ?? 'Anonymous';
		$rating        = $this->map_star_rating( $review['starRating'] ?? '' );
		$comment       = $review['comment'] ?? '';
		$photo         = $review['reviewer']['profilePhotoUrl'] ?? '';
		$create_time   = $review['createTime'] ?? '';
		$update_time   = $review['updateTime'] ?? '';

		// Use updateTime if available, else createTime.
		$review_date = ! empty( $update_time ) ? $update_time : $create_time;

		// Check if review already exists by google_id.
		$existing = new WP_Query( array(
			'post_type'      => 'odf_review',
			'post_status'    => 'any',
			'posts_per_page' => 1,
			'meta_query'     => array(
				array(
					'key'   => '_odf_review_google_id',
					'value' => $google_id,
				),
			),
			'fields' => 'ids',
		) );

		$post_data = array(
			'post_type'    => 'odf_review',
			'post_title'   => $reviewer_name,
			'post_content' => $comment,
			'post_status'  => 'publish',
		);

		if ( $existing->have_posts() ) {
			// Update existing post.
			$post_id = $existing->posts[0];
			$post_data['ID'] = $post_id;
			wp_update_post( $post_data );
			$action = 'updated';
		} else {
			// Create new post.
			$post_id = wp_insert_post( $post_data );
			if ( is_wp_error( $post_id ) ) {
				return 'error';
			}
			$action = 'created';
		}

		// Update meta.
		update_post_meta( $post_id, '_odf_review_google_id', $google_id );
		update_post_meta( $post_id, '_odf_review_rating', $rating );
		update_post_meta( $post_id, '_odf_review_photo', esc_url_raw( $photo ) );
		update_post_meta( $post_id, '_odf_review_source', 'google' );

		if ( $review_date ) {
			// Convert ISO 8601 to Y-m-d.
			$date_formatted = date( 'Y-m-d', strtotime( $review_date ) );
			update_post_meta( $post_id, '_odf_review_date', $date_formatted );
		}

		return $action;
	}

	/**
	 * Map Google starRating enum to integer.
	 */
	private function map_star_rating( $star_rating ) {
		$map = array(
			'ONE'   => 1,
			'TWO'   => 2,
			'THREE' => 3,
			'FOUR'  => 4,
			'FIVE'  => 5,
		);
		return $map[ $star_rating ] ?? 5;
	}

	/**
	 * Update last sync timestamp and status.
	 */
	private function update_status( $status ) {
		update_option( 'odf_reviews_last_sync', time() );
		update_option( 'odf_reviews_last_sync_status', $status );
	}
}
