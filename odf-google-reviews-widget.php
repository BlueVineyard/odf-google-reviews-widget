<?php
/**
 * Plugin Name: ODF Google Reviews Widget
 * Plugin URI:  https://opengate.films
 * Description: A "Words of Trust" Google Reviews carousel widget for Open Gate Films.
 * Version:     1.1.0
 * Author:      Blue Vineyard
 * Author URI:  https://bluevineyard.com
 * License:     GPL-2.0+
 * Text Domain: odf-google-reviews
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'ODF_REVIEWS_URL', plugin_dir_url( __FILE__ ) );
define( 'ODF_REVIEWS_VERSION', '1.1.0' );

/**
 * Register plugin assets.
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
 * Enqueue Swiper if not already loaded by another plugin/theme.
 */
function odf_reviews_enqueue_swiper() {
	// --- Swiper CSS ---
	if ( ! wp_style_is( 'swiper', 'registered' ) && ! wp_style_is( 'swiper', 'enqueued' ) ) {
		wp_enqueue_style(
			'swiper',
			'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
			array(),
			'11.0.0'
		);
	} else {
		if ( ! wp_style_is( 'swiper', 'enqueued' ) ) {
			wp_enqueue_style( 'swiper' );
		}
	}

	// --- Swiper JS ---
	if ( ! wp_script_is( 'swiper', 'registered' ) && ! wp_script_is( 'swiper', 'enqueued' ) ) {
		wp_enqueue_script(
			'swiper',
			'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
			array(),
			'11.0.0',
			true
		);
	} else {
		if ( ! wp_script_is( 'swiper', 'enqueued' ) ) {
			wp_enqueue_script( 'swiper' );
		}
	}
}

/**
 * Return dummy review data.
 */
function odf_get_dummy_reviews() {
	return array(
		array(
			'name'     => 'Sarah Mitchell',
			'role'     => 'Executive Producer',
			'avatar'   => 'SM',
			'rating'   => 5,
			'time_ago' => 'a month ago',
			'text'     => 'Amazing team to work with. The quality of the final video exceeded every expectation.',
		),
		array(
			'name'     => 'James Rodriguez',
			'role'     => 'Creative Director',
			'avatar'   => 'JR',
			'rating'   => 5,
			'time_ago' => '2 weeks ago',
			'text'     => 'Open Gate Films delivered an exceptional brand film that truly captured our company vision. Highly recommend their services.',
		),
		array(
			'name'     => 'Emily Chen',
			'role'     => 'Brand Manager',
			'avatar'   => 'EC',
			'rating'   => 5,
			'time_ago' => '3 months ago',
			'text'     => 'Professional from start to finish. The storytelling in our promotional video was phenomenal.',
		),
		array(
			'name'     => 'Michael Thompson',
			'role'     => 'Marketing Director',
			'avatar'   => 'MT',
			'rating'   => 5,
			'time_ago' => 'a month ago',
			'text'     => 'They understood our brief perfectly and delivered a stunning video that elevated our entire campaign.',
		),
		array(
			'name'     => 'Rachel Foster',
			'role'     => 'CEO, Luxe Brands',
			'avatar'   => 'RF',
			'rating'   => 4,
			'time_ago' => '2 months ago',
			'text'     => 'Great production value and attention to detail. The team was responsive and easy to collaborate with throughout the project.',
		),
		array(
			'name'     => 'David Okafor',
			'role'     => 'Head of Content',
			'avatar'   => 'DO',
			'rating'   => 5,
			'time_ago' => '3 weeks ago',
			'text'     => 'Incredible cinematic quality. Our documentary series looked like a Netflix production thanks to their expertise.',
		),
		array(
			'name'     => 'Anna Petrova',
			'role'     => 'Communications Lead',
			'avatar'   => 'AP',
			'rating'   => 5,
			'time_ago' => 'a month ago',
			'text'     => 'Working with Open Gate Films was a game-changer for our brand. Every frame was thoughtfully crafted.',
		),
		array(
			'name'     => 'Chris Walker',
			'role'     => 'VP of Marketing',
			'avatar'   => 'CW',
			'rating'   => 5,
			'time_ago' => '5 months ago',
			'text'     => 'The team went above and beyond to deliver a video that perfectly represented our brand story. Outstanding work.',
		),
		array(
			'name'     => 'Priya Sharma',
			'role'     => 'Event Coordinator',
			'avatar'   => 'PS',
			'rating'   => 4,
			'time_ago' => '2 months ago',
			'text'     => 'They captured our corporate event beautifully. The highlight reel was polished and engaging.',
		),
		array(
			'name'     => 'Lucas Bennett',
			'role'     => 'Startup Founder',
			'avatar'   => 'LB',
			'rating'   => 5,
			'time_ago' => 'a week ago',
			'text'     => 'Best investment we made for our launch. The pitch video helped us secure our Series A funding. Absolute legends.',
		),
	);
}

/**
 * Render the Google Reviews carousel.
 */
function odf_render_google_reviews() {
	// Enqueue Swiper (with duplicate check).
	odf_reviews_enqueue_swiper();

	// Enqueue plugin assets.
	wp_enqueue_style( 'odf-reviews-style' );
	wp_enqueue_script( 'odf-reviews-script' );

	$reviews = odf_get_dummy_reviews();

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
			<div class="odf-reviews__brand">Open Gate Films</div>
			<div class="odf-reviews__tagline">Trusted by clients Worldwide</div>
		</div>

		<!-- Swiper Slider -->
		<div class="odf-reviews__slider swiper">
			<div class="swiper-wrapper">
				<?php foreach ( $reviews as $index => $review ) : ?>
					<div class="swiper-slide">
						<div class="odf-reviews__card odf-reviews__card--review">
							<div class="odf-reviews__reviewer">
								<div class="odf-reviews__avatar" style="background-color: <?php echo esc_attr( $avatar_colors[ $index % count( $avatar_colors ) ] ); ?>">
									<?php echo esc_html( $review['avatar'] ); ?>
								</div>
								<div class="odf-reviews__reviewer-info">
									<span class="odf-reviews__name"><?php echo esc_html( $review['name'] ); ?></span>
									<span class="odf-reviews__role"><?php echo esc_html( $review['role'] ); ?></span>
								</div>
								<span class="odf-reviews__time"><?php echo esc_html( $review['time_ago'] ); ?></span>
							</div>
							<div class="odf-reviews__stars">
								<?php for ( $i = 0; $i < $review['rating']; $i++ ) : ?>
									<span class="odf-reviews__star odf-reviews__star--full">&#9733;</span>
								<?php endfor; ?>
							</div>
							<blockquote class="odf-reviews__text">
								&ldquo;<?php echo esc_html( $review['text'] ); ?>&rdquo;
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
