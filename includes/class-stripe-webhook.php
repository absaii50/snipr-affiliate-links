<?php
/**
 * Stripe webhook receiver — records PrettyPay conversions locally.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Stripe_Webhook {

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'register_routes' ) );
	}

	public static function endpoint_url(): string {
		return rest_url( 'snipr/v1/stripe-webhook' );
	}

	public static function register_routes(): void {
		register_rest_route(
			'snipr/v1',
			'/stripe-webhook',
			array(
				'methods'             => 'POST',
				'callback'            => array( self::class, 'handle' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * @param WP_REST_Request $request
	 */
	public static function handle( $request ) {
		$payload = (string) $request->get_body();
		if ( ! $payload ) {
			return new WP_REST_Response( array( 'error' => 'empty' ), 400 );
		}

		$sig_header = isset( $_SERVER['HTTP_STRIPE_SIGNATURE'] )
			? sanitize_text_field( wp_unslash( $_SERVER['HTTP_STRIPE_SIGNATURE'] ) )
			: '';
		$secret = Snipr_Affiliate_Links_Stripe_Client::webhook_secret();
		if ( $secret && ! Snipr_Affiliate_Links_Stripe_Client::verify_webhook_signature( $payload, $sig_header, $secret ) ) {
			return new WP_REST_Response( array( 'error' => 'invalid_signature' ), 400 );
		}

		$event = json_decode( $payload, true );
		if ( ! is_array( $event ) || empty( $event['type'] ) ) {
			return new WP_REST_Response( array( 'error' => 'invalid_event' ), 400 );
		}

		$type = (string) $event['type'];
		if ( in_array( $type, array( 'checkout.session.completed', 'payment_intent.succeeded' ), true ) ) {
			self::record_from_event( $event );
		}

		return new WP_REST_Response( array( 'received' => true ), 200 );
	}

	/** @param array<string,mixed> $event */
	private static function record_from_event( array $event ): void {
		$object = is_array( $event['data']['object'] ?? null ) ? $event['data']['object'] : array();
		$external_id = (string) ( $object['id'] ?? $event['id'] ?? '' );
		if ( ! $external_id ) {
			return;
		}

		$link_id = 0;
		$ref     = (string) ( $object['client_reference_id'] ?? '' );
		if ( preg_match( '/^snipr_(\d+)$/', $ref, $m ) ) {
			$link_id = (int) $m[1];
		}

		$amount   = '';
		$currency = strtoupper( (string) ( $object['currency'] ?? '' ) );
		if ( isset( $object['amount_total'] ) ) {
			$amount = number_format( ( (int) $object['amount_total'] ) / 100, 2, '.', '' );
		} elseif ( isset( $object['amount'] ) ) {
			$amount = number_format( ( (int) $object['amount'] ) / 100, 2, '.', '' );
		}

		Snipr_Affiliate_Links_Conversion_Store::record(
			array(
				'link_id'     => $link_id,
				'external_id' => $external_id,
				'event'       => sanitize_key( (string) ( $event['type'] ?? 'conversion' ) ),
				'amount'      => $amount,
				'currency'    => $currency,
				'source'      => 'stripe',
				'status'      => sanitize_key( (string) ( $object['payment_status'] ?? $object['status'] ?? 'completed' ) ),
				'payload'     => $object,
			)
		);
	}
}
