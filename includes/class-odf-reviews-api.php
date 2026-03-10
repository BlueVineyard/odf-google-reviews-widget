<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class ODF_Reviews_API {

	/**
	 * Encrypt a string using AES-256-CBC.
	 */
	public function encrypt( $data ) {
		if ( empty( $data ) ) {
			return '';
		}
		if ( ! function_exists( 'openssl_encrypt' ) ) {
			return base64_encode( $data );
		}
		$key       = hash( 'sha256', wp_salt( 'auth' ), true );
		$iv        = openssl_random_pseudo_bytes( 16 );
		$encrypted = openssl_encrypt( $data, 'aes-256-cbc', $key, 0, $iv );
		return base64_encode( $iv . '::' . $encrypted );
	}

	/**
	 * Decrypt a string.
	 */
	public function decrypt( $data ) {
		if ( empty( $data ) ) {
			return '';
		}
		if ( ! function_exists( 'openssl_decrypt' ) ) {
			return base64_decode( $data );
		}
		$decoded = base64_decode( $data );
		$parts   = explode( '::', $decoded, 2 );
		if ( count( $parts ) !== 2 ) {
			return '';
		}
		$key = hash( 'sha256', wp_salt( 'auth' ), true );
		return openssl_decrypt( $parts[1], 'aes-256-cbc', $key, 0, $parts[0] );
	}

	/**
	 * Store OAuth tokens.
	 */
	public function store_tokens( $access_token, $refresh_token, $expires_in ) {
		update_option( 'odf_reviews_access_token', $this->encrypt( $access_token ) );
		if ( ! empty( $refresh_token ) ) {
			update_option( 'odf_reviews_refresh_token', $this->encrypt( $refresh_token ) );
		}
		update_option( 'odf_reviews_token_expiry', time() + (int) $expires_in );
	}

	/**
	 * Get a valid access token, refreshing if needed.
	 */
	public function get_access_token() {
		$expiry = (int) get_option( 'odf_reviews_token_expiry', 0 );

		// Refresh if expired or within 5 minutes of expiry.
		if ( time() >= ( $expiry - 300 ) ) {
			$refreshed = $this->refresh_access_token();
			if ( is_wp_error( $refreshed ) ) {
				return $refreshed;
			}
		}

		$encrypted = get_option( 'odf_reviews_access_token', '' );
		$token     = $this->decrypt( $encrypted );

		if ( empty( $token ) ) {
			return new WP_Error( 'no_token', 'No access token available.' );
		}

		return $token;
	}

	/**
	 * Refresh the access token using the refresh token.
	 */
	public function refresh_access_token() {
		$options       = get_option( 'odf_reviews_options', array() );
		$refresh_token = $this->decrypt( get_option( 'odf_reviews_refresh_token', '' ) );

		if ( empty( $refresh_token ) ) {
			return new WP_Error( 'no_refresh_token', 'No refresh token stored.' );
		}

		$response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
			'body' => array(
				'client_id'     => $options['google_client_id'] ?? '',
				'client_secret' => $options['google_client_secret'] ?? '',
				'refresh_token' => $refresh_token,
				'grant_type'    => 'refresh_token',
			),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $body['error'] ) ) {
			// Token revoked or invalid — clear everything.
			$this->disconnect();
			return new WP_Error( 'token_error', $body['error_description'] ?? $body['error'] );
		}

		$this->store_tokens(
			$body['access_token'],
			'', // Refresh token not returned on refresh.
			$body['expires_in'] ?? 3599
		);

		return true;
	}

	/**
	 * Exchange authorization code for tokens.
	 */
	public function exchange_code_for_tokens( $code ) {
		$options      = get_option( 'odf_reviews_options', array() );
		$redirect_uri = admin_url( 'admin.php?page=odf-reviews-oauth' );

		$response = wp_remote_post( 'https://oauth2.googleapis.com/token', array(
			'body' => array(
				'code'          => $code,
				'client_id'     => $options['google_client_id'] ?? '',
				'client_secret' => $options['google_client_secret'] ?? '',
				'redirect_uri'  => $redirect_uri,
				'grant_type'    => 'authorization_code',
			),
		) );

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( isset( $body['error'] ) ) {
			return new WP_Error( 'oauth_error', $body['error_description'] ?? $body['error'] );
		}

		$this->store_tokens(
			$body['access_token'],
			$body['refresh_token'] ?? '',
			$body['expires_in'] ?? 3599
		);

		return $body;
	}

	/**
	 * Check if connected (refresh token exists).
	 */
	public function is_connected() {
		$refresh = get_option( 'odf_reviews_refresh_token', '' );
		return ! empty( $refresh );
	}

	/**
	 * Disconnect: clear all tokens and selection.
	 */
	public function disconnect() {
		delete_option( 'odf_reviews_access_token' );
		delete_option( 'odf_reviews_refresh_token' );
		delete_option( 'odf_reviews_token_expiry' );
		delete_option( 'odf_reviews_selected_account' );
		delete_option( 'odf_reviews_selected_location' );
	}

	/**
	 * Make an authenticated API request.
	 */
	public function api_request( $url, $method = 'GET' ) {
		$token = $this->get_access_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}

		$args = array(
			'headers' => array(
				'Authorization' => 'Bearer ' . $token,
			),
			'timeout' => 30,
		);

		if ( 'GET' === $method ) {
			$response = wp_remote_get( $url, $args );
		} else {
			$response = wp_remote_post( $url, $args );
		}

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = wp_remote_retrieve_response_code( $response );
		$body = json_decode( wp_remote_retrieve_body( $response ), true );

		if ( $code >= 400 ) {
			$message = $body['error']['message'] ?? "API error (HTTP $code)";
			return new WP_Error( 'api_error', $message );
		}

		return $body;
	}

	/**
	 * Get Google Business accounts.
	 */
	public function get_accounts() {
		return $this->api_request( 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts' );
	}

	/**
	 * Get locations for an account.
	 */
	public function get_locations( $account_name ) {
		$url = 'https://mybusinessbusinessinformation.googleapis.com/v1/' . $account_name . '/locations';
		$url = add_query_arg( 'readMask', 'name,title', $url );
		return $this->api_request( $url );
	}

	/**
	 * Get reviews for a location.
	 */
	public function get_reviews( $account_name, $location_name, $page_token = '' ) {
		// Extract IDs from resource names.
		$account_id  = str_replace( 'accounts/', '', $account_name );
		$location_id = str_replace( 'locations/', '', $location_name );

		$url  = "https://mybusiness.googleapis.com/v4/accounts/{$account_id}/locations/{$location_id}/reviews";
		$args = array( 'pageSize' => 50 );
		if ( $page_token ) {
			$args['pageToken'] = $page_token;
		}
		$url = add_query_arg( $args, $url );

		return $this->api_request( $url );
	}
}
