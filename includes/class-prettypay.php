<?php
/**
 * PrettyPay™ — Stripe Payment Link helpers.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_PrettyPay {

	public const LINK_TYPE_AFFILIATE = 'affiliate';
	public const LINK_TYPE_PAYMENT   = 'payment';
	public const EMBED_MODE_LINK     = 'link';
	public const EMBED_MODE_BUTTON   = 'buy_button';
	public const EMBED_MODE_CHECKOUT = 'checkout_session';

	public static function is_stripe_payment_url( string $url ): bool {
		if ( ! $url ) {
			return false;
		}
		return (bool) preg_match(
			'#^https?://((buy|checkout)\.stripe\.com/|pay\.stripe\.com/)#i',
			$url
		);
	}

	public static function validate_destination( string $link_type, string $url, string $embed_mode = 'link' ): bool {
		if ( self::LINK_TYPE_PAYMENT === $link_type ) {
			if ( self::EMBED_MODE_CHECKOUT === self::normalize_embed_mode( $embed_mode ) && Snipr_Affiliate_Links_Stripe_Client::is_configured() ) {
				return (bool) filter_var( $url, FILTER_VALIDATE_URL ) || '' === $url;
			}
			return self::is_stripe_payment_url( $url );
		}
		return (bool) filter_var( $url, FILTER_VALIDATE_URL );
	}

	public static function default_button_text( object $link ): string {
		if ( ! empty( $link->product_button_text ) ) {
			return (string) $link->product_button_text;
		}
		if ( self::LINK_TYPE_PAYMENT === ( $link->link_type ?? '' ) ) {
			return __( 'Buy now', 'snipr-affiliate-links' );
		}
		return __( 'Get deal', 'snipr-affiliate-links' );
	}

	public static function normalize_embed_mode( string $mode ): string {
		$mode = sanitize_key( $mode );
		return in_array( $mode, array( self::EMBED_MODE_LINK, self::EMBED_MODE_BUTTON, self::EMBED_MODE_CHECKOUT ), true ) ? $mode : self::EMBED_MODE_LINK;
	}

	/**
	 * @param array<string,string> $args
	 * @return array{mode:string,buy_button_id:string,publishable_key:string}
	 */
	public static function embed_config( object $link, array $args = array() ): array {
		$mode = self::normalize_embed_mode( (string) ( $args['stripe_mode'] ?? '' ) );
		if ( '' === ( $args['stripe_mode'] ?? '' ) && ! empty( $link->stripe_embed_mode ) ) {
			$mode = self::normalize_embed_mode( (string) $link->stripe_embed_mode );
		}

		$buy_button_id = sanitize_text_field( (string) ( $args['stripe_buy_button_id'] ?? ( $link->stripe_buy_button_id ?? '' ) ) );
		$publishable   = sanitize_text_field( (string) ( $args['stripe_publishable_key'] ?? ( $link->stripe_publishable_key ?? '' ) ) );
		if ( ! $publishable ) {
			$publishable = Snipr_Affiliate_Links_PrettyPay_Checkout::global_publishable_key();
		}

		return array(
			'mode'            => $mode,
			'buy_button_id'   => $buy_button_id,
			'publishable_key' => $publishable,
		);
	}

	public static function can_render_buy_button( object $link, array $args = array() ): bool {
		$config = self::embed_config( $link, $args );
		if ( self::EMBED_MODE_BUTTON !== $config['mode'] ) {
			return false;
		}
		return '' !== $config['buy_button_id'] && '' !== $config['publishable_key'];
	}

	/**
	 * @param array<string,string> $args
	 */
	public static function render_buy_button_embed( object $link, array $args = array() ): string {
		if ( ! self::can_render_buy_button( $link, $args ) ) {
			return '';
		}
		$config = self::embed_config( $link, $args );

		$attrs = array(
			'buy-button-id="' . esc_attr( $config['buy_button_id'] ) . '"',
			'publishable-key="' . esc_attr( $config['publishable_key'] ) . '"',
		);
		if ( ! empty( $args['client_reference_id'] ) ) {
			$attrs[] = 'client-reference-id="' . esc_attr( sanitize_text_field( (string) $args['client_reference_id'] ) ) . '"';
		}

		return '<script async src="https://js.stripe.com/v3/buy-button.js"></script><stripe-buy-button ' . implode( ' ', $attrs ) . '></stripe-buy-button>';
	}

	public static function format_price( string $price, string $currency = 'USD' ): string {
		$price = trim( $price );
		if ( '' === $price ) {
			return '';
		}

		$normalized = preg_replace( '/[^\d\.\,\-]/', '', $price );
		if ( ! is_string( $normalized ) || '' === $normalized || ! is_numeric( str_replace( ',', '', $normalized ) ) ) {
			return $price;
		}

		$amount = (float) str_replace( ',', '', $normalized );
		$code   = strtoupper( sanitize_text_field( $currency ) );
		$map    = array(
			'USD' => '$',
			'EUR' => 'EUR ',
			'GBP' => 'GBP ',
			'AED' => 'AED ',
			'CAD' => 'CAD ',
		);
		$prefix = $map[ $code ] ?? ( $code . ' ' );

		return $prefix . number_format_i18n( $amount, $amount === floor( $amount ) ? 0 : 2 );
	}

	public static function price_display( object $link, string $currency = 'USD' ): string {
		return self::format_price( (string) ( $link->product_price ?? '' ), $currency );
	}
}
