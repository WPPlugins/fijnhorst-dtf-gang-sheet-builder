<?php
/**
 * HTTP client for the hosted builder service.
 *
 * The shop registers itself the first time it needs the service and stores the
 * site token it gets back. The shop owner never types a key.
 *
 * @package GangsheetBuilderForDtf
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Gangsheet_Fijnhorst_Api {
	const SITE_OPTION    = 'fijnhorst_gsb_site';
	const CHALLENGE_NAME = 'fijnhorst_gsb_challenge';

	/**
	 * @param string $path
	 * @param array  $body
	 * @param int    $timeout
	 * @return array|WP_Error
	 */
	public function post( $path, $body, $timeout = 20 ) {
		$base = Gangsheet_Fijnhorst_Settings::api_base();
		if ( '' === $base ) {
			return new WP_Error( 'fijnhorst_gsb_api', __( 'Set the hosted builder URL first.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		}

		$response = wp_remote_post(
			$base . $path,
			array(
				'timeout' => $timeout,
				'headers' => array( 'Content-Type' => 'application/json' ),
				'body'    => wp_json_encode( $body ),
			)
		);

		return $this->decode( $response );
	}

	/**
	 * The stored site token, registering the shop first if needed.
	 *
	 * @return string|WP_Error
	 */
	public function site_token() {
		$site = get_option( self::SITE_OPTION, array() );
		if ( is_array( $site ) && ! empty( $site['token'] ) ) {
			return (string) $site['token'];
		}
		return $this->register();
	}

	/**
	 * Registers this shop with the hosted builder and stores the site token.
	 *
	 * @return string|WP_Error
	 */
	public function register() {
		$body   = array(
			'siteUrl'    => home_url( '/' ),
			'adminEmail' => (string) get_option( 'admin_email' ),
		);
		$result = $this->post( '/api/v1/sites/register', $body );
		if ( is_wp_error( $result ) ) {
			return $result;
		}
		if ( ! empty( $result['challenge']['id'] ) && ! empty( $result['challenge']['value'] ) ) {
			// This shop was registered before. Serve a one-time code so the service can confirm it is this site.
			set_transient(
				self::CHALLENGE_NAME,
				array(
					'id'    => sanitize_key( $result['challenge']['id'] ),
					'value' => sanitize_key( $result['challenge']['value'] ),
				),
				10 * MINUTE_IN_SECONDS
			);
			$body['challengeId'] = sanitize_key( $result['challenge']['id'] );
			$result              = $this->post( '/api/v1/sites/register', $body );
			delete_transient( self::CHALLENGE_NAME );
			if ( is_wp_error( $result ) ) {
				return $result;
			}
		}
		if ( empty( $result['siteToken'] ) ) {
			return new WP_Error( 'fijnhorst_gsb_api', __( 'The builder did not register this shop.', 'fijnhorst-dtf-gang-sheet-builder' ) );
		}
		update_option(
			self::SITE_OPTION,
			array(
				'token'   => sanitize_text_field( $result['siteToken'] ),
				'site_id' => isset( $result['siteId'] ) ? sanitize_key( $result['siteId'] ) : '',
			),
			false
		);
		return sanitize_text_field( $result['siteToken'] );
	}

	/**
	 * Answers the one-time site check from the hosted builder.
	 */
	public static function answer_challenge() {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Public, read-only check; it only echoes a code the service issued.
		if ( ! isset( $_GET[ self::CHALLENGE_NAME ] ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$id      = sanitize_key( wp_unslash( $_GET[ self::CHALLENGE_NAME ] ) );
		$pending = get_transient( self::CHALLENGE_NAME );
		if ( ! is_array( $pending ) || empty( $pending['id'] ) || ! hash_equals( (string) $pending['id'], $id ) ) {
			return;
		}
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		echo esc_html( (string) $pending['value'] );
		exit;
	}

	/**
	 * Calls the service with the site token. Registers again once if the token is no longer known.
	 *
	 * @param string $path
	 * @param array  $body
	 * @param int    $timeout
	 * @return array|WP_Error
	 */
	private function post_as_site( $path, $body, $timeout = 20 ) {
		$token = $this->site_token();
		if ( is_wp_error( $token ) ) {
			return $token;
		}
		$result = $this->post( $path, array_merge( $body, array( 'siteToken' => $token ) ), $timeout );
		if ( is_wp_error( $result ) && 401 === (int) $this->status( $result ) ) {
			delete_option( self::SITE_OPTION );
			$token = $this->register();
			if ( is_wp_error( $token ) ) {
				return $token;
			}
			$result = $this->post( $path, array_merge( $body, array( 'siteToken' => $token ) ), $timeout );
		}
		return $result;
	}

	/**
	 * @param WP_Error $error
	 * @return int
	 */
	public function status( $error ) {
		$data = $error->get_error_data();
		return is_array( $data ) && isset( $data['status'] ) ? (int) $data['status'] : 0;
	}

	/**
	 * @return array|WP_Error
	 */
	public function create_session() {
		$settings      = Gangsheet_Fijnhorst_Settings::get();
		$unit          = 'imperial' === $settings['unit'] ? 'imperial' : 'metric';
		$sizes         = 'imperial' === $unit ? $settings['sizes_imperial'] : $settings['sizes_metric'];
		$payload_sizes = array();
		foreach ( $sizes as $size ) {
			$payload_sizes[] = array(
				'id'       => $size['id'],
				'label'    => $size['label'],
				'widthMm'  => (float) $size['width_mm'],
				'heightMm' => (float) $size['height_mm'],
				'price'    => $size['price'],
			);
		}

		return $this->post(
			'/api/v1/sessions',
			array(
				'config' => array(
					'shopName'       => get_bloginfo( 'name' ),
					'siteUrl'        => home_url( '/' ),
					'platform'       => 'woocommerce',
					'currency'       => function_exists( 'get_woocommerce_currency' ) ? get_woocommerce_currency() : 'USD',
					'currencyFormat' => $this->currency_format(),
					'chrome'         => ( isset( $settings['chrome'] ) && 'dark' === $settings['chrome'] ) ? 'dark' : 'light',
					'accent'         => $settings['accent'],
					'logoUrl'        => '' !== $settings['logo_url'] ? $settings['logo_url'] : null,
					'unit'           => $unit,
					'sizes'          => $payload_sizes,
					'gapMm'          => (float) $settings['gap_mm'],
					'marginMm'       => (float) $settings['margin_mm'],
					'bleedMm'        => (float) $settings['bleed_mm'],
					'rollWidthMm'    => (float) $settings['roll_width_mm'],
					'output'         => $settings['output_format'],
					'autoMirror'     => (bool) $settings['auto_mirror'],
				),
			)
		);
	}

	/**
	 * Mirrors WooCommerce → Settings → General currency display.
	 *
	 * @return array
	 */
	private function currency_format() {
		$position = get_option( 'woocommerce_currency_pos', 'left' );
		if ( ! in_array( $position, array( 'left', 'right', 'left_space', 'right_space' ), true ) ) {
			$position = 'left';
		}
		$symbol = function_exists( 'get_woocommerce_currency_symbol' ) ? get_woocommerce_currency_symbol() : '$';
		return array(
			'position' => $position,
			'symbol'   => html_entity_decode( (string) $symbol, ENT_QUOTES, 'UTF-8' ),
			'decimal'  => function_exists( 'wc_get_price_decimal_separator' ) ? wc_get_price_decimal_separator() : '.',
			'thousand' => function_exists( 'wc_get_price_thousand_separator' ) ? wc_get_price_thousand_separator() : ',',
			'decimals' => function_exists( 'wc_get_price_decimals' ) ? (int) wc_get_price_decimals() : 2,
		);
	}

	/**
	 * @param string $token
	 * @return array|WP_Error
	 */
	public function verify_cart( $token ) {
		return $this->post(
			'/api/v1/cart/verify',
			array(
				'token'   => $token,
				'siteUrl' => home_url( '/' ),
			)
		);
	}

	/**
	 * Tells the service an order is paid. The service builds the print files and keeps them. No credit is used.
	 *
	 * @param WC_Order $order
	 * @param array    $sheets
	 * @return array|WP_Error
	 */
	public function notify_order( $order, $sheets ) {
		return $this->post_as_site(
			'/api/v1/orders/notify',
			array(
				'siteUrl'  => home_url( '/' ),
				'platform' => 'woocommerce',
				'orderId'  => (string) $order->get_id(),
				'status'   => $order->get_status(),
				'sheets'   => $sheets,
			),
			120
		);
	}

	/**
	 * A link to the full-resolution print file. The service uses 1 credit the first time an order is released.
	 *
	 * @param int    $order_id
	 * @param string $sheet_id
	 * @param string $format
	 * @param string $purpose download or email.
	 * @return array|WP_Error
	 */
	public function file_link( $order_id, $sheet_id, $format, $purpose = 'download' ) {
		return $this->post_as_site(
			'/api/v1/orders/file-link',
			array(
				'orderId' => (string) $order_id,
				'sheetId' => $sheet_id,
				'format'  => $format,
				'purpose' => $purpose,
			)
		);
	}

	/**
	 * Credit balance, credit packs and recent orders.
	 *
	 * @return array|WP_Error
	 */
	public function wallet() {
		return $this->post_as_site( '/api/v1/sites/wallet', array() );
	}

	/**
	 * Starts a Polar checkout for a credit pack.
	 *
	 * @param string $pack_id
	 * @param string $return_url
	 * @return array|WP_Error
	 */
	public function checkout( $pack_id, $return_url ) {
		return $this->post_as_site(
			'/api/v1/sites/checkout',
			array(
				'packId'    => $pack_id,
				'returnUrl' => $return_url,
			)
		);
	}

	/**
	 * Confirms a finished checkout so its credits are added straight away.
	 *
	 * @param string $checkout_id
	 * @return array|WP_Error
	 */
	public function claim_checkout( $checkout_id ) {
		return $this->post_as_site( '/api/v1/sites/claim-checkout', array( 'checkoutId' => $checkout_id ) );
	}

	/**
	 * A print-file download link is followed only when it is served by the same
	 * host as the builder URL the shop configured.
	 *
	 * @param string $package_url
	 * @return bool
	 */
	public function host_is_allowed( $package_url ) {
		$api     = wp_parse_url( Gangsheet_Fijnhorst_Settings::api_base() );
		$package = wp_parse_url( $package_url );
		if ( ! is_array( $api ) || ! is_array( $package ) ) {
			return false;
		}
		if ( empty( $api['host'] ) || empty( $package['host'] ) ) {
			return false;
		}
		if ( strtolower( $api['host'] ) !== strtolower( $package['host'] ) ) {
			return false;
		}
		$api_scheme     = isset( $api['scheme'] ) ? strtolower( $api['scheme'] ) : 'https';
		$package_scheme = isset( $package['scheme'] ) ? strtolower( $package['scheme'] ) : '';
		return $package_scheme === $api_scheme && ( $package_scheme === 'https' || $package_scheme === 'http' );
	}

	/**
	 * @param array|WP_Error $response
	 * @return array|WP_Error
	 */
	private function decode( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = (int) wp_remote_retrieve_response_code( $response );
		$raw  = wp_remote_retrieve_body( $response );
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			$data = array();
		}
		if ( $code < 200 || $code >= 300 ) {
			$message = isset( $data['error'] ) ? (string) $data['error'] : __( 'The builder could not complete that request.', 'fijnhorst-dtf-gang-sheet-builder' );
			return new WP_Error( 'fijnhorst_gsb_api', $message, array( 'status' => $code ) );
		}
		return $data;
	}
}
