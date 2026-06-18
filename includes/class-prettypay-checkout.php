<?php
/**
 * PrettyPay checkout shortcode + global Stripe defaults.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_PrettyPay_Checkout {

	public static function register(): void {
		add_shortcode( 'snipr_prettypay', array( self::class, 'shortcode' ) );
		add_shortcode( 'snipr_checkout', array( self::class, 'shortcode' ) );
	}

	/**
	 * @param array<string,string> $atts
	 */
	public static function shortcode( $atts ): string {
		$atts = shortcode_atts(
			array(
				'slug' => '',
				'id'   => '',
			),
			$atts,
			'snipr_prettypay'
		);
		$link = null;
		if ( $atts['slug'] ) {
			$link = Snipr_Affiliate_Links_Link_Repository::get_by_slug( sanitize_title( $atts['slug'] ) );
		} elseif ( $atts['id'] ) {
			$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $atts['id'] );
		}
		if ( ! $link || ! (int) $link->enabled ) {
			return '';
		}
		if ( Snipr_Affiliate_Links_PrettyPay::can_render_buy_button( $link ) ) {
			return Snipr_Affiliate_Links_PrettyPay::render_buy_button_embed( $link );
		}
		$href = Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug );
		$btn  = Snipr_Affiliate_Links_PrettyPay::default_button_text( $link );
		$price = Snipr_Affiliate_Links_PrettyPay::price_display( $link );
		$html  = '<div class="snipr-afl-prettypay-checkout">';
		if ( $price ) {
			$html .= '<p class="snipr-afl-prettypay-price">' . esc_html( $price ) . '</p>';
		}
		$html .= '<a class="snipr-afl-prettypay-btn button" href="' . esc_url( $href ) . '"';
		$html .= Snipr_Affiliate_Links_Analytics_Bridge::link_data_attr( $link );
		if ( (int) ( $link->new_tab ?? 0 ) ) {
			$html .= ' target="_blank" rel="noopener noreferrer"';
		}
		$html .= '>' . esc_html( $btn ) . '</a></div>';
		return $html;
	}

	public static function uses_checkout_session( object $link ): bool {
		return Snipr_Affiliate_Links_PrettyPay::LINK_TYPE_PAYMENT === ( $link->link_type ?? '' )
			&& Snipr_Affiliate_Links_PrettyPay::EMBED_MODE_CHECKOUT === Snipr_Affiliate_Links_PrettyPay::normalize_embed_mode( (string) ( $link->stripe_embed_mode ?? '' ) )
			&& Snipr_Affiliate_Links_Stripe_Client::is_configured();
	}

	/**
	 * @return string|null Checkout URL or null when not applicable.
	 */
	public static function checkout_redirect_url( object $link ): ?string {
		if ( ! self::uses_checkout_session( $link ) ) {
			return null;
		}
		$success = (string) ( $link->destination ?? '' );
		if ( ! $success || ! filter_var( $success, FILTER_VALIDATE_URL ) ) {
			$success = home_url( '/' );
		}
		$session = Snipr_Affiliate_Links_Stripe_Client::create_checkout_session( $link, $success );
		if ( is_wp_error( $session ) ) {
			return null;
		}
		return (string) ( $session['url'] ?? '' );
	}

	public static function global_publishable_key(): string {
		return (string) get_option( 'snipr_afl_stripe_publishable_key', '' );
	}
}
