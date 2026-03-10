<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ODF_Reviews_CPT {

	public function __construct() {
		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_boxes' ) );
		add_action( 'save_post_odf_review', array( $this, 'save_meta' ), 10, 2 );
		add_filter( 'manage_odf_review_posts_columns', array( $this, 'add_columns' ) );
		add_action( 'manage_odf_review_posts_custom_column', array( $this, 'render_column' ), 10, 2 );
	}

	public function register_post_type() {
		register_post_type( 'odf_review', array(
			'labels'       => array(
				'name'               => 'Reviews',
				'singular_name'      => 'Review',
				'add_new'            => 'Add New Review',
				'add_new_item'       => 'Add New Review',
				'edit_item'          => 'Edit Review',
				'all_items'          => 'All Reviews',
				'search_items'       => 'Search Reviews',
				'not_found'          => 'No reviews found',
				'not_found_in_trash' => 'No reviews found in Trash',
				'menu_name'          => 'Reviews',
			),
			'public'       => false,
			'show_ui'      => true,
			'show_in_menu' => true,
			'menu_position' => 25,
			'menu_icon'    => 'dashicons-star-filled',
			'supports'     => array( 'title', 'editor' ),
			'has_archive'  => false,
			'rewrite'      => false,
			'show_in_rest' => false,
		) );
	}

	public function add_meta_boxes() {
		add_meta_box(
			'odf_review_details',
			'Review Details',
			array( $this, 'render_meta_box' ),
			'odf_review',
			'side',
			'high'
		);
	}

	public function render_meta_box( $post ) {
		include ODF_REVIEWS_PATH . 'includes/views/meta-box-review.php';
	}

	public function save_meta( $post_id, $post ) {
		if ( ! isset( $_POST['odf_review_meta_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( $_POST['odf_review_meta_nonce'], 'odf_review_meta_nonce_action' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}

		// Rating (1-5).
		if ( isset( $_POST['_odf_review_rating'] ) ) {
			$rating = absint( $_POST['_odf_review_rating'] );
			$rating = max( 1, min( 5, $rating ) );
			update_post_meta( $post_id, '_odf_review_rating', $rating );
		}

		// Photo URL.
		if ( isset( $_POST['_odf_review_photo'] ) ) {
			update_post_meta( $post_id, '_odf_review_photo', esc_url_raw( $_POST['_odf_review_photo'] ) );
		}

		// Review date.
		if ( isset( $_POST['_odf_review_date'] ) ) {
			update_post_meta( $post_id, '_odf_review_date', sanitize_text_field( $_POST['_odf_review_date'] ) );
		}

		// Source: default to manual if not already set.
		$source = get_post_meta( $post_id, '_odf_review_source', true );
		if ( empty( $source ) ) {
			update_post_meta( $post_id, '_odf_review_source', 'manual' );
		}
	}

	public function add_columns( $columns ) {
		$new = array();
		foreach ( $columns as $key => $label ) {
			$new[ $key ] = $label;
			if ( 'title' === $key ) {
				$new['odf_rating'] = 'Rating';
				$new['odf_source'] = 'Source';
				$new['odf_review_date'] = 'Review Date';
			}
		}
		return $new;
	}

	public function render_column( $column, $post_id ) {
		switch ( $column ) {
			case 'odf_rating':
				$rating = (int) get_post_meta( $post_id, '_odf_review_rating', true );
				echo str_repeat( '<span style="color:#FBBF24;">&#9733;</span>', $rating );
				echo str_repeat( '<span style="color:#555;">&#9733;</span>', 5 - $rating );
				break;

			case 'odf_source':
				$source = get_post_meta( $post_id, '_odf_review_source', true );
				if ( 'google' === $source ) {
					echo '<span style="background:#4285F4;color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Google</span>';
				} else {
					echo '<span style="background:#666;color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Manual</span>';
				}
				break;

			case 'odf_review_date':
				$date = get_post_meta( $post_id, '_odf_review_date', true );
				if ( $date ) {
					echo esc_html( date_i18n( get_option( 'date_format' ), strtotime( $date ) ) );
				} else {
					echo '—';
				}
				break;
		}
	}
}
