<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div class="wrap">
	<h1>ODF Google Reviews</h1>

	<?php if ( isset( $_GET['oauth'] ) ) : ?>
		<?php if ( 'success' === $_GET['oauth'] ) : ?>
			<div class="notice notice-success is-dismissible"><p>Successfully connected to Google!</p></div>
		<?php elseif ( 'error' === $_GET['oauth'] ) : ?>
			<div class="notice notice-error is-dismissible">
				<p>OAuth error: <?php echo esc_html( $_GET['message'] ?? 'Unknown error' ); ?></p>
			</div>
		<?php endif; ?>
	<?php endif; ?>

	<?php settings_errors( 'odf_reviews_options' ); ?>

	<form method="post" action="options.php">
		<?php settings_fields( 'odf_reviews_settings' ); ?>

		<!-- Section 1: API Credentials -->
		<h2>Google API Credentials</h2>
		<table class="form-table">
			<tr>
				<th><label for="odf_google_client_id">Client ID</label></th>
				<td>
					<input type="text" id="odf_google_client_id" name="odf_reviews_options[google_client_id]"
						value="<?php echo esc_attr( $options['google_client_id'] ?? '' ); ?>" class="regular-text">
				</td>
			</tr>
			<tr>
				<th><label for="odf_google_client_secret">Client Secret</label></th>
				<td>
					<input type="password" id="odf_google_client_secret" name="odf_reviews_options[google_client_secret]"
						value="<?php echo esc_attr( $options['google_client_secret'] ?? '' ); ?>" class="regular-text">
				</td>
			</tr>
		</table>

		<hr>

		<!-- Section 2: OAuth Connection -->
		<h2>Google Connection</h2>
		<table class="form-table">
			<tr>
				<th>Status</th>
				<td>
					<?php if ( $is_connected ) : ?>
						<span style="background:#16a34a;color:#fff;padding:4px 12px;border-radius:4px;font-weight:600;">Connected</span>
						<button type="button" id="odf-disconnect-btn" class="button" style="margin-left:10px;">Disconnect</button>
					<?php elseif ( $connect_url ) : ?>
						<span style="background:#dc2626;color:#fff;padding:4px 12px;border-radius:4px;font-weight:600;">Not Connected</span>
						<a href="<?php echo esc_url( $connect_url ); ?>" class="button button-primary" style="margin-left:10px;">Connect to Google</a>
					<?php else : ?>
						<span style="color:#999;">Enter and save your API credentials first.</span>
					<?php endif; ?>
				</td>
			</tr>
		</table>

		<?php if ( $is_connected ) : ?>
		<hr>

		<!-- Section 3: Account & Location -->
		<h2>Business Location</h2>

		<?php if ( $accounts_error ) : ?>
			<div class="notice notice-error">
				<p><strong>API Error:</strong> <?php echo esc_html( $accounts_error ); ?></p>
				<p>Make sure the following APIs are enabled in your <a href="https://console.cloud.google.com/apis/library" target="_blank">Google Cloud Console</a>:</p>
				<ol>
					<li><strong>My Business Account Management API</strong></li>
					<li><strong>My Business Business Information API</strong></li>
					<li><strong>Google My Business API</strong> (for reviews)</li>
				</ol>
			</div>
		<?php endif; ?>

		<table class="form-table">
			<tr>
				<th><label for="odf-account-select">Account</label></th>
				<td>
					<select id="odf-account-select" class="regular-text">
						<option value="">— Select Account —</option>
						<?php foreach ( $accounts as $account ) : ?>
							<option value="<?php echo esc_attr( $account['name'] ); ?>"
								<?php selected( $selected_account, $account['name'] ); ?>>
								<?php echo esc_html( $account['accountName'] ?? $account['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="odf-location-select">Location</label></th>
				<td>
					<select id="odf-location-select" class="regular-text">
						<option value="">— Select Location —</option>
						<?php foreach ( $locations as $location ) : ?>
							<option value="<?php echo esc_attr( $location['name'] ); ?>"
								<?php selected( $selected_location, $location['name'] ); ?>>
								<?php echo esc_html( $location['title'] ?? $location['name'] ); ?>
							</option>
						<?php endforeach; ?>
					</select>
					<button type="button" id="odf-save-location-btn" class="button button-primary" style="margin-left:5px;">Save Location</button>
					<span id="odf-location-status" style="margin-left:10px;"></span>
				</td>
			</tr>
		</table>

		<hr>

		<!-- Section 4: Sync Controls -->
		<h2>Sync</h2>
		<table class="form-table">
			<tr>
				<th>Actions</th>
				<td>
					<button type="button" id="odf-sync-btn" class="button button-primary"
						<?php echo ( ! $selected_account || ! $selected_location ) ? 'disabled' : ''; ?>>
						Sync Reviews Now
					</button>
					<span id="odf-sync-status" style="margin-left:10px;"></span>
				</td>
			</tr>
			<tr>
				<th>Last Sync</th>
				<td>
					<?php if ( $last_sync ) : ?>
						<?php echo esc_html( date_i18n( 'F j, Y g:i A', (int) $last_sync ) ); ?>
						<?php if ( $last_sync_status ) : ?>
							— <strong><?php echo esc_html( $last_sync_status ); ?></strong>
						<?php endif; ?>
					<?php else : ?>
						<span style="color:#999;">Never synced.</span>
					<?php endif; ?>
				</td>
			</tr>
		</table>

		<?php endif; ?>

		<hr>

		<!-- Section 5: General Settings -->
		<h2>General Settings</h2>
		<table class="form-table">
			<tr>
				<th><label for="odf_business_name">Business Name</label></th>
				<td>
					<input type="text" id="odf_business_name" name="odf_reviews_options[business_name]"
						value="<?php echo esc_attr( $options['business_name'] ?? '' ); ?>" class="regular-text"
						placeholder="Open Gate Films">
					<p class="description">Displayed on the summary card.</p>
				</td>
			</tr>
			<tr>
				<th><label for="odf_google_reviews_url">Google Reviews URL</label></th>
				<td>
					<input type="url" id="odf_google_reviews_url" name="odf_reviews_options[google_reviews_url]"
						value="<?php echo esc_attr( $options['google_reviews_url'] ?? '' ); ?>" class="regular-text"
						placeholder="https://g.page/r/...">
					<p class="description">Link for "Leave a Review" button (optional).</p>
				</td>
			</tr>
			<tr>
				<th><label for="odf_cache_duration">Sync Interval</label></th>
				<td>
					<select id="odf_cache_duration" name="odf_reviews_options[cache_duration]">
						<option value="3600" <?php selected( $options['cache_duration'] ?? 86400, 3600 ); ?>>Every Hour</option>
						<option value="43200" <?php selected( $options['cache_duration'] ?? 86400, 43200 ); ?>>Every 12 Hours</option>
						<option value="86400" <?php selected( $options['cache_duration'] ?? 86400, 86400 ); ?>>Once Daily</option>
						<option value="604800" <?php selected( $options['cache_duration'] ?? 86400, 604800 ); ?>>Once Weekly</option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="odf_read_more_limit">Read More Limit</label></th>
				<td>
					<input type="number" id="odf_read_more_limit" name="odf_reviews_options[read_more_limit]"
						value="<?php echo esc_attr( $options['read_more_limit'] ?? 150 ); ?>" class="small-text" min="0" step="1">
					<span>characters</span>
					<p class="description">Truncate review text after this many characters with a "Read more" toggle. Set to 0 to disable.</p>
				</td>
			</tr>
			<tr>
				<th><label for="odf_enable_dummy">Demo Reviews</label></th>
				<td>
					<label>
						<input type="checkbox" id="odf_enable_dummy" name="odf_reviews_options[enable_dummy]"
							value="1" <?php checked( ! empty( $options['enable_dummy'] ) ); ?>>
						Enable dummy reviews for testing
					</label>
					<p class="description">Displays 10 sample reviews when no real reviews exist. Disable this in production.</p>
				</td>
			</tr>
		</table>

		<?php submit_button( 'Save Settings' ); ?>
	</form>
</div>
