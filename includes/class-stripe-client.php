<?php
/**
 * Stripe Checkout Session API (PrettyPay hosted checkout).
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Stripe_Client {

	public static function is_configured(): bool {
		return self::secret_key() !== '';
	}

	public static function secret_key(): string {
		return Snipr_Affiliate_Links_Crypto::decrypt( (string) get_option( 'snipr_afl_stripe_secret_key', '' ) );
	}

	public static function store_secret_key( string $plain ): void {
		update_option( 'snipr_afl_stripe_secret_key', Snipr_Affiliate_Links_Crypto::encrypt( trim( $plain ) ) );
	}

	public static function webhook_secret(): string {
		return Snipr_Affiliate_Links_Crypto::decrypt( (string) get_option( 'snipr_afl_stripe_webhook_secret', '' ) );
	}

	public static function store_webhook_secret( string $plain ): void {
		update_option( 'snipr_afl_stripe_webhook_secret', Snipr_Affiliate_Links_Crypto::encrypt( trim( $plain ) ) );
	}

	public static function verify_webhook_signature( string $payload, string $sig_header, string $secret ): bool {
		if ( ! $payload || ! $sig_header || ! $secret ) {
			return false;
		}
		$timestamp = 0;
		$signatures = array();
		foreach ( explode( ',', $sig_header ) as $part ) {
			$part = trim( $part );
			if ( str_starts_with( $part, 't=' ) ) {
				$timestamp = (int) substr( $part, 2 );
			} elseif ( str_starts_with( $part, 'v1=' ) ) {
				$signatures[] = substr( $part, 3 );
			}
		}
		if ( ! $timestamp || ! $signatures ) {
			return false;
		}
		if ( abs( time() - $timestamp ) > 300 ) {
			return false;
		}
		$signed = hash_hmac( 'sha256', $timestamp . '.' . $payload, $secret );
		foreach ( $signatures as $sig ) {
			if ( hash_equals( $signed, $sig ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * @return array{url:string,id:string}|WP_Error
	 */
	public static function create_checkout_session( object $link, string $success_url ) {
		$key = self::secret_key();
		if ( ! $key ) {
			return new WP_Error( 'stripe_no_key', __( 'Stripe secret key not configured.', 'snipr-affiliate-links' ) );
		}

		$dest = (string) $link->destination;
		if ( Snipr_Affiliate_Links_PrettyPay::is_stripe_payment_url( $dest ) ) {
			return array(
				'url' => $dest,
				'id'  => '',
			);
		}

		$amount = self::price_to_cents( (string) ( $link->product_price ?? '' ) );
		if ( $amount < 50 ) {
			return new WP_Error( 'stripe_no_price', __( 'Set a product price (min $0.50) for Checkout Session.', 'snipr-affiliate-links' ) );
		}

		$currency = strtolower( (string) ( $link->stripe_currency ?? get_option( 'snipr_afl_stripe_default_currency', 'USD' ) ) );
		$name     = (string) ( $link->title ?: $link->slug );
		$cancel   = Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug );

		$body = array(
			'mode'                => 'payment',
			'success_url'         => $success_url ?: $dest,
			'cancel_url'          => $cancel,
			'client_reference_id' => 'snipr_' . (int) $link->id,
			'line_items[0][price_data][currency]'     => $currency,
			'line_items[0][price_data][unit_amount]'  => (string) $amount,
			'line_items[0][price_data][product_data][name]' => $name,
			'line_items[0][quantity]'                 => '1',
		);

		$response = wp_remote_post(
			'https://api.stripe.com/v1/checkout/sessions',
			array(
				'timeout' => 25,
				'headers' => array(
					'Authorization' => 'Bearer ' . $key,
					'Content-Type'  => 'application/x-www-form-urlencoded',
				),
				'body'    => $body,
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 || ! is_array( $data ) ) {
			$msg = is_array( $data ) ? ( $data['error']['message'] ?? 'Stripe error' ) : 'Stripe error';
			return new WP_Error( 'stripe_api', (string) $msg );
		}
		if ( empty( $data['url'] ) ) {
			return new WP_Error( 'stripe_api', __( 'No checkout URL returned.', 'snipr-affiliate-links' ) );
		}
		return array(
			'url' => (string) $data['url'],
			'id'  => (string) ( $data['id'] ?? '' ),
		);
	}

	private static function price_to_cents( string $price ): int {
		$normalized = preg_replace( '/[^\d\.\,\-]/', '', $price );
		if ( ! is_string( $normalized ) || ! is_numeric( str_replace( ',', '', $normalized ) ) ) {
			return 0;
		}
		$amount = (float) str_replace( ',', '', $normalized );
		return (int) round( $amount * 100 );
	}
}
