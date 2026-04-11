<?php
/**
 * Plugin Name: ODF Google Reviews Widget
 * Plugin URI:  https://opengate.films
 * Description: A "Words of Trust" Google Reviews carousel widget for Open Gate Films.
 * Version:     2.0.0
 * Author:      Blue Vineyard
 * Author URI:  https://bluevineyard.com
 * License:     GPL-2.0+
 * Text Domain: odf-google-reviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ODF_REVIEWS_URL', plugin_dir_url( __FILE__ ) );
define( 'ODF_REVIEWS_PATH', plugin_dir_path( __FILE__ ) );
define( 'ODF_REVIEWS_VERSION', '2.0.0' );

// Includes.
require_once ODF_REVIEWS_PATH . 'includes/class-odf-reviews-cpt.php';
require_once ODF_REVIEWS_PATH . 'includes/class-odf-reviews-api.php';
require_once ODF_REVIEWS_PATH . 'includes/class-odf-reviews-sync.php';
require_once ODF_REVIEWS_PATH . 'includes/class-odf-reviews-admin.php';

/**
 * Initialize plugin classes.
 */
function odf_reviews_init() {
	$api  = new ODF_Reviews_API();
	$cpt  = new ODF_Reviews_CPT();
	$sync = new ODF_Reviews_Sync( $api );

	if ( is_admin() ) {
		new ODF_Reviews_Admin( $api, $sync );
	}
}
add_action( 'plugins_loaded', 'odf_reviews_init' );

/**
 * Activation: flush rewrite rules for CPT.
 */
function odf_reviews_activate() {
	$cpt = new ODF_Reviews_CPT();
	$cpt->register_post_type();
	flush_rewrite_rules();
}
register_activation_hook( __FILE__, 'odf_reviews_activate' );

/**
 * Deactivation: clear cron schedule.
 */
function odf_reviews_deactivate() {
	wp_clear_scheduled_hook( 'odf_reviews_daily_sync' );
}
register_deactivation_hook( __FILE__, 'odf_reviews_deactivate' );

/**
 * Register frontend assets.
 */
function odf_reviews_register_assets() {
	wp_register_style(
		'odf-reviews-style',
		ODF_REVIEWS_URL . 'assets/css/odf-reviews.css',
		array(),
		ODF_REVIEWS_VERSION
	);

	wp_register_script(
		'odf-reviews-script',
		ODF_REVIEWS_URL . 'assets/js/odf-reviews.js',
		array( 'swiper' ),
		ODF_REVIEWS_VERSION,
		true
	);
}
add_action( 'wp_enqueue_scripts', 'odf_reviews_register_assets' );

/**
 * Enqueue Swiper if not already loaded.
 */
function odf_reviews_enqueue_swiper() {
	if ( ! wp_style_is( 'swiper', 'registered' ) && ! wp_style_is( 'swiper', 'enqueued' ) ) {
		wp_enqueue_style( 'swiper', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css', array(), '11.0.0' );
	} elseif ( ! wp_style_is( 'swiper', 'enqueued' ) ) {
		wp_enqueue_style( 'swiper' );
	}

	if ( ! wp_script_is( 'swiper', 'registered' ) && ! wp_script_is( 'swiper', 'enqueued' ) ) {
		wp_enqueue_script( 'swiper', 'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js', array(), '11.0.0', true );
	} elseif ( ! wp_script_is( 'swiper', 'enqueued' ) ) {
		wp_enqueue_script( 'swiper' );
	}
}

/**
 * Get reviews from CPT.
 */
function odf_get_reviews_from_cpt() {
	$query = new WP_Query( array(
		'post_type'      => 'odf_review',
		'post_status'    => 'publish',
		'posts_per_page' => 20,
		'meta_key'       => '_odf_review_date',
		'orderby'        => 'meta_value',
		'order'          => 'DESC',
	) );

	$reviews = array();
	if ( $query->have_posts() ) {
		while ( $query->have_posts() ) {
			$query->the_post();
			$name     = get_the_title();
			$initials = '';
			$parts    = explode( ' ', $name );
			foreach ( $parts as $part ) {
				if ( ! empty( $part ) ) {
					$initials .= strtoupper( $part[0] );
				}
			}

			$review_date = get_post_meta( get_the_ID(), '_odf_review_date', true );
			$time_ago    = '';
			if ( $review_date ) {
				$time_ago = human_time_diff( strtotime( $review_date ), current_time( 'timestamp' ) ) . ' ago';
			}

			$reviews[] = array(
				'name'     => $name,
				'role'     => '',
				'avatar'   => $initials,
				'photo'    => get_post_meta( get_the_ID(), '_odf_review_photo', true ),
				'rating'   => (int) get_post_meta( get_the_ID(), '_odf_review_rating', true ),
				'time_ago' => $time_ago,
				'text'     => get_the_content(),
			);
		}
		wp_reset_postdata();
	}

	return $reviews;
}

/**
 * Get dummy reviews for testing.
 */
function odf_get_dummy_reviews() {
	return array(
		array(
			'name'     => 'Sarah Mitchell',
			'role'     => '',
			'avatar'   => 'SM',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '2 weeks ago',
			'text'     => 'Absolutely outstanding work! The team captured every moment beautifully. The final product exceeded all our expectations and delivered a powerful story.',
		),
		array(
			'name'     => 'James Thompson',
			'role'     => '',
			'avatar'   => 'JT',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '1 month ago',
			'text'     => 'Professional, creative, and incredibly talented. They understood our vision from day one and brought it to life in ways we never imagined possible.',
		),
		array(
			'name'     => 'Emily Chen',
			'role'     => '',
			'avatar'   => 'EC',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '1 month ago',
			'text'     => 'From pre-production to the final edit, every step was handled with care and precision. The attention to detail is remarkable. Highly recommended!',
		),
		array(
			'name'     => 'David Rodriguez',
			'role'     => '',
			'avatar'   => 'DR',
			'photo'    => '',
			'rating'   => 4,
			'time_ago' => '2 months ago',
			'text'     => 'Great experience working with the team. They were responsive, professional, and delivered a high-quality production that our audience loved.',
		),
		array(
			'name'     => 'Olivia Parker',
			'role'     => '',
			'avatar'   => 'OP',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '2 months ago',
			'text'     => 'We have worked with many production companies, but none compare. Their storytelling ability is second to none. A truly world-class team.',
		),
		array(
			'name'     => 'Michael Foster',
			'role'     => '',
			'avatar'   => 'MF',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '3 months ago',
			'text'     => 'Incredible cinematic quality. The production value was phenomenal and the team was an absolute pleasure to work with from start to finish.',
		),
		array(
			'name'     => 'Aisha Patel',
			'role'     => '',
			'avatar'   => 'AP',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '3 months ago',
			'text'     => 'They took our brand story and turned it into something truly magical. The feedback from our clients has been overwhelmingly positive.',
		),
		array(
			'name'     => 'Chris Lawson',
			'role'     => '',
			'avatar'   => 'CL',
			'photo'    => '',
			'rating'   => 4,
			'time_ago' => '4 months ago',
			'text'     => 'Very professional team with a clear creative vision. Communication was excellent throughout the project. Would definitely work with them again.',
		),
		array(
			'name'     => 'Natalie Brooks',
			'role'     => '',
			'avatar'   => 'NB',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '5 months ago',
			'text'     => 'The documentary they produced for us was powerful, emotional, and beautifully crafted. It has already won two festival awards. Thank you!',
		),
		array(
			'name'     => 'Liam O\'Connor',
			'role'     => '',
			'avatar'   => 'LO',
			'photo'    => '',
			'rating'   => 5,
			'time_ago' => '6 months ago',
			'text'     => 'Exceptional quality and a seamless production process. The team went above and beyond to make sure we were happy with every frame.',
		),
	);
}

/**
 * Render the Google Reviews carousel.
 */
function odf_render_google_reviews() {
	odf_reviews_enqueue_swiper();
	wp_enqueue_style( 'odf-reviews-style' );
	wp_enqueue_script( 'odf-reviews-script' );

	$reviews = odf_get_reviews_from_cpt();

	if ( empty( $reviews ) ) {
		$options = get_option( 'odf_reviews_options', array() );
		if ( ! empty( $options['enable_dummy'] ) ) {
			$reviews = odf_get_dummy_reviews();
		}
	}

	if ( empty( $reviews ) ) {
		return '';
	}

	$options        = get_option( 'odf_reviews_options', array() );
	$business_name  = ! empty( $options['business_name'] ) ? $options['business_name'] : 'Open Gate Films';
	$read_more_limit = isset( $options['read_more_limit'] ) ? (int) $options['read_more_limit'] : 150;

	$avatar_colors = array(
		'#4F46E5', '#7C3AED', '#DB2777', '#EA580C',
		'#CA8A04', '#16A34A', '#0891B2', '#6366F1',
		'#D946EF', '#059669',
	);

	// Calculate average rating.
	$total = 0;
	foreach ( $reviews as $review ) {
		$total += $review['rating'];
	}
	$average = number_format( $total / count( $reviews ), 2 );

	ob_start();
	?>
	<div class="odf-reviews__carousel">

		<!-- Fixed Summary Card -->
		<div class="odf-reviews__card odf-reviews__card--summary">
			<div class="odf-reviews__rating-score"><?php echo esc_html( $average ); ?></div>
			<div class="odf-reviews__rating-label">Client Satisfaction Rate</div>
			<div class="odf-reviews__summary-stars">
				<?php
				$full_stars = floor( (float) $average );
				$has_half   = ( (float) $average - $full_stars ) >= 0.25;
				for ( $i = 0; $i < $full_stars; $i++ ) {
					echo '<span class="odf-reviews__star odf-reviews__star--full">&#9733;</span>';
				}
				if ( $has_half ) {
					echo '<span class="odf-reviews__star odf-reviews__star--half">&#9733;</span>';
				}
				?>
			</div>
			<div class="odf-reviews__brand"><?php echo esc_html( $business_name ); ?></div>
			<div class="odf-reviews__tagline">Trusted by clients Worldwide</div>
		</div>

		<!-- Swiper Slider -->
		<div class="odf-reviews__slider swiper">
			<div class="swiper-wrapper">
				<?php foreach ( $reviews as $index => $review ) : ?>
					<div class="swiper-slide">
						<div class="odf-reviews__card odf-reviews__card--review">
							<div class="odf-reviews__reviewer">
								<?php if ( ! empty( $review['photo'] ) ) : ?>
									<img src="<?php echo esc_url( $review['photo'] ); ?>" alt="" class="odf-reviews__avatar" style="object-fit:cover;">
								<?php else : ?>
									<div class="odf-reviews__avatar" style="background-color: <?php echo esc_attr( $avatar_colors[ $index % count( $avatar_colors ) ] ); ?>">
										<?php echo esc_html( $review['avatar'] ); ?>
									</div>
								<?php endif; ?>
								<div class="odf-reviews__reviewer-info">
									<span class="odf-reviews__name"><?php echo esc_html( $review['name'] ); ?></span>
									<?php if ( ! empty( $review['role'] ) ) : ?>
										<span class="odf-reviews__role"><?php echo esc_html( $review['role'] ); ?></span>
									<?php endif; ?>
								</div>
								<span class="odf-reviews__time"><?php echo esc_html( $review['time_ago'] ); ?></span>
							</div>
							<div class="odf-reviews__stars">
								<?php for ( $i = 0; $i < $review['rating']; $i++ ) : ?>
									<span class="odf-reviews__star odf-reviews__star--full">&#9733;</span>
								<?php endfor; ?>
							</div>
							<blockquote class="odf-reviews__text">
								<?php
								$text = $review['text'];
								if ( $read_more_limit > 0 && mb_strlen( $text ) > $read_more_limit ) :
									$truncated = mb_substr( $text, 0, $read_more_limit );
									// Avoid cutting mid-word.
									$last_space = mb_strrpos( $truncated, ' ' );
									if ( $last_space ) {
										$truncated = mb_substr( $truncated, 0, $last_space );
									}
								?>
									&ldquo;<span class="odf-reviews__text-truncated"><?php echo esc_html( $truncated ); ?>&hellip;</span><span class="odf-reviews__text-full" style="display:none;"><?php echo esc_html( $text ); ?></span>&rdquo;
									<span class="odf-reviews__read-more">Read more</span>
								<?php else : ?>
									&ldquo;<?php echo esc_html( $text ); ?>&rdquo;
								<?php endif; ?>
							</blockquote>
						</div>
					</div>
				<?php endforeach; ?>
			</div>
		</div>

	</div>
	<?php
	return ob_get_clean();
}
add_shortcode( 'odf_google_reviews', 'odf_render_google_reviews' );
