<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$rating   = (int) get_post_meta( $post->ID, '_odf_review_rating', true );
$photo    = get_post_meta( $post->ID, '_odf_review_photo', true );
$date     = get_post_meta( $post->ID, '_odf_review_date', true );
$source   = get_post_meta( $post->ID, '_odf_review_source', true );
$google_id = get_post_meta( $post->ID, '_odf_review_google_id', true );

wp_nonce_field( 'odf_review_meta_nonce_action', 'odf_review_meta_nonce' );
?>

<p>
	<label for="_odf_review_rating"><strong>Rating</strong></label><br>
	<select name="_odf_review_rating" id="_odf_review_rating" style="width:100%;">
		<?php for ( $i = 5; $i >= 1; $i-- ) : ?>
			<option value="<?php echo $i; ?>" <?php selected( $rating, $i ); ?>>
				<?php echo str_repeat( '★', $i ) . str_repeat( '☆', 5 - $i ); ?>
			</option>
		<?php endfor; ?>
	</select>
</p>

<p>
	<label for="_odf_review_photo"><strong>Photo URL</strong></label><br>
	<input type="url" name="_odf_review_photo" id="_odf_review_photo" value="<?php echo esc_attr( $photo ); ?>" style="width:100%;" placeholder="https://...">
</p>

<p>
	<label for="_odf_review_date"><strong>Review Date</strong></label><br>
	<input type="date" name="_odf_review_date" id="_odf_review_date" value="<?php echo esc_attr( $date ? date( 'Y-m-d', strtotime( $date ) ) : '' ); ?>" style="width:100%;">
</p>

<p>
	<strong>Source:</strong>
	<?php if ( 'google' === $source ) : ?>
		<span style="background:#4285F4;color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Google</span>
	<?php elseif ( $source ) : ?>
		<span style="background:#666;color:#fff;padding:2px 8px;border-radius:3px;font-size:11px;">Manual</span>
	<?php else : ?>
		<span style="color:#999;">Will be set to Manual on save</span>
	<?php endif; ?>
</p>

<?php if ( $google_id ) : ?>
<p>
	<strong>Google ID:</strong><br>
	<code style="font-size:11px;word-break:break-all;"><?php echo esc_html( $google_id ); ?></code>
</p>
<?php endif; ?>
