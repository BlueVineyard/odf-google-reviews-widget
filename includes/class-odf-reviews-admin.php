<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ODF_Reviews_Admin {

	private $api;
	private $sync;

	public function __construct( ODF_Reviews_API $api, ODF_Reviews_Sync $sync ) {
		$this->api  = $api;
		$this->sync = $sync;

		add_action( 'admin_menu', array( $this, 'add_menu_pages' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'admin_init', array( $this, 'handle_oauth_redirect' ) );
		add_action( 'wp_ajax_odf_reviews_sync_now', array( $this, 'ajax_sync_now' ) );
		add_action( 'wp_ajax_odf_reviews_disconnect', array( $this, 'ajax_disconnect' ) );
		add_action( 'wp_ajax_odf_reviews_save_location', array( $this, 'ajax_save_location' ) );
		add_action( 'wp_ajax_odf_reviews_get_locations', array( $this, 'ajax_get_locations' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
	}

	public function add_menu_pages() {
		add_options_page(
			'ODF Google Reviews',
			'ODF Reviews',
			'manage_options',
			'odf-google-reviews',
			array( $this, 'render_settings_page' )
		);

		// Hidden page for OAuth callback.
		add_submenu_page(
			null,
			'ODF Reviews OAuth',
			'',
			'manage_options',
			'odf-reviews-oauth',
			array( $this, 'render_oauth_page' )
		);
	}

	public function register_settings() {
		register_setting( 'odf_reviews_settings', 'odf_reviews_options', array(
			'sanitize_callback' => array( $this, 'sanitize_options' ),
		) );
	}

	public function sanitize_options( $input ) {
		$sanitized = array();
		$sanitized['google_client_id']     = sanitize_text_field( $input['google_client_id'] ?? '' );
		$sanitized['google_client_secret']  = sanitize_text_field( $input['google_client_secret'] ?? '' );
		$sanitized['business_name']        = sanitize_text_field( $input['business_name'] ?? '' );
		$sanitized['google_reviews_url']   = esc_url_raw( $input['google_reviews_url'] ?? '' );
		$sanitized['cache_duration']       = absint( $input['cache_duration'] ?? 86400 );
		$sanitized['read_more_limit']      = absint( $input['read_more_limit'] ?? 150 );
		$sanitized['enable_dummy']         = ! empty( $input['enable_dummy'] ) ? 1 : 0;
		return $sanitized;
	}

	public function render_settings_page() {
		$options  = get_option( 'odf_reviews_options', array() );
		$api      = $this->api;

		$is_connected       = $api->is_connected();
		$selected_account   = get_option( 'odf_reviews_selected_account', '' );
		$selected_location  = get_option( 'odf_reviews_selected_location', '' );
		$last_sync          = get_option( 'odf_reviews_last_sync', '' );
		$last_sync_status   = get_option( 'odf_reviews_last_sync_status', '' );

		$connect_url = '';
		if ( ! empty( $options['google_client_id'] ) && ! $is_connected ) {
			$connect_url = $this->get_connect_url();
		}

		// Get accounts and locations if connected (cached for 10 minutes).
		$accounts       = array();
		$locations      = array();
		$accounts_error = '';
		if ( $is_connected ) {
			$cached_accounts = get_transient( 'odf_reviews_cached_accounts' );
			if ( false !== $cached_accounts ) {
				$accounts = $cached_accounts;
			} else {
				$accounts_response = $api->get_accounts();
				if ( is_wp_error( $accounts_response ) ) {
					$accounts_error = $accounts_response->get_error_message();
				} elseif ( isset( $accounts_response['accounts'] ) ) {
					$accounts = $accounts_response['accounts'];
					set_transient( 'odf_reviews_cached_accounts', $accounts, 600 );
				} else {
					$accounts_error = 'Unexpected response: ' . wp_json_encode( $accounts_response );
				}
			}

			if ( $selected_account ) {
				$cached_locations = get_transient( 'odf_reviews_cached_locations_' . md5( $selected_account ) );
				if ( false !== $cached_locations ) {
					$locations = $cached_locations;
				} else {
					$locations_response = $api->get_locations( $selected_account );
					if ( ! is_wp_error( $locations_response ) && isset( $locations_response['locations'] ) ) {
						$locations = $locations_response['locations'];
						set_transient( 'odf_reviews_cached_locations_' . md5( $selected_account ), $locations, 600 );
					}
				}
			}
		}

		include ODF_REVIEWS_PATH . 'includes/views/admin-settings-page.php';
	}

	public function render_oauth_page() {
		// This page only handles the redirect; content is not displayed.
		echo '<p>Redirecting...</p>';
	}

	public function handle_oauth_redirect() {
		if ( ! isset( $_GET['page'] ) || 'odf-reviews-oauth' !== $_GET['page'] ) {
			return;
		}
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// Handle error from Google.
		if ( isset( $_GET['error'] ) ) {
			wp_redirect( admin_url( 'options-general.php?page=odf-google-reviews&oauth=error&message=' . urlencode( $_GET['error'] ) ) );
			exit;
		}

		if ( ! isset( $_GET['code'] ) ) {
			return;
		}

		// Verify state.
		$state = $_GET['state'] ?? '';
		$stored_state = get_transient( 'odf_reviews_oauth_state' );
		if ( empty( $state ) || $state !== $stored_state ) {
			wp_redirect( admin_url( 'options-general.php?page=odf-google-reviews&oauth=error&message=state_mismatch' ) );
			exit;
		}
		delete_transient( 'odf_reviews_oauth_state' );

		// Exchange code for tokens.
		$result = $this->api->exchange_code_for_tokens( sanitize_text_field( $_GET['code'] ) );

		if ( is_wp_error( $result ) ) {
			wp_redirect( admin_url( 'options-general.php?page=odf-google-reviews&oauth=error&message=' . urlencode( $result->get_error_message() ) ) );
			exit;
		}

		wp_redirect( admin_url( 'options-general.php?page=odf-google-reviews&oauth=success' ) );
		exit;
	}

	private function get_connect_url() {
		$options = get_option( 'odf_reviews_options', array() );
		$state   = wp_generate_password( 32, false );
		set_transient( 'odf_reviews_oauth_state', $state, 600 );

		$params = array(
			'client_id'     => $options['google_client_id'] ?? '',
			'redirect_uri'  => admin_url( 'admin.php?page=odf-reviews-oauth' ),
			'response_type' => 'code',
			'scope'         => 'https://www.googleapis.com/auth/business.manage',
			'access_type'   => 'offline',
			'prompt'        => 'consent',
			'state'         => $state,
		);

		return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query( $params );
	}

	public function ajax_sync_now() {
		check_ajax_referer( 'odf_reviews_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized.' );
		}

		$result = $this->sync->sync();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( $result->get_error_message() );
		}

		wp_send_json_success( $result );
	}

	public function ajax_disconnect() {
		check_ajax_referer( 'odf_reviews_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized.' );
		}

		$this->api->disconnect();
		delete_transient( 'odf_reviews_cached_accounts' );
		wp_send_json_success( 'Disconnected.' );
	}

	public function ajax_save_location() {
		check_ajax_referer( 'odf_reviews_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized.' );
		}

		$account  = sanitize_text_field( $_POST['account'] ?? '' );
		$location = sanitize_text_field( $_POST['location'] ?? '' );

		if ( empty( $account ) || empty( $location ) ) {
			wp_send_json_error( 'Please select both account and location.' );
		}

		update_option( 'odf_reviews_selected_account', $account );
		update_option( 'odf_reviews_selected_location', $location );

		wp_send_json_success( 'Location saved.' );
	}

	public function ajax_get_locations() {
		check_ajax_referer( 'odf_reviews_admin_nonce', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( 'Unauthorized.' );
		}

		$account = sanitize_text_field( $_POST['account'] ?? '' );
		if ( empty( $account ) ) {
			wp_send_json_error( 'No account specified.' );
		}

		$response = $this->api->get_locations( $account );
		if ( is_wp_error( $response ) ) {
			wp_send_json_error( $response->get_error_message() );
		}

		wp_send_json_success( $response['locations'] ?? array() );
	}

	public function enqueue_admin_assets( $hook ) {
		if ( 'settings_page_odf-google-reviews' !== $hook ) {
			return;
		}

		wp_enqueue_script(
			'odf-reviews-admin',
			ODF_REVIEWS_URL . 'assets/js/odf-reviews-admin.js',
			array( 'jquery' ),
			ODF_REVIEWS_VERSION,
			true
		);

		wp_localize_script( 'odf-reviews-admin', 'odfReviewsAdmin', array(
			'ajaxUrl' => admin_url( 'admin-ajax.php' ),
			'nonce'   => wp_create_nonce( 'odf_reviews_admin_nonce' ),
		) );
	}
}
