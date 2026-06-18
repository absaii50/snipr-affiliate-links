<?php
/**
 * [snipr_link slug="deal"] shortcode.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Shortcode {

	public static function register(): void {
		add_shortcode( 'snipr_link', array( self::class, 'render' ) );
		add_shortcode( 'snipr', array( self::class, 'render' ) );
		if ( ! class_exists( 'Snipr_Affiliate_Links_Social_Share' ) ) {
			require_once SNIPR_AFL_PATH . 'includes/class-social-share.php';
		}
		add_shortcode( 'snipr_share', array( 'Snipr_Affiliate_Links_Social_Share', 'render_shortcode' ) );
	}

	/**
	 * @param array<string,string> $atts
	 */
	public static function render( $atts, ?string $content = null ): string {
		$atts = shortcode_atts(
			array(
				'slug'   => '',
				'id'     => '',
				'target' => '',
				'rel'    => '',
				'use'    => 'wp',
				'class'  => '',
			),
			$atts,
			'snipr_link'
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

		$href = 'snipr' === $atts['use'] && $link->snipr_url
			? (string) $link->snipr_url
			: Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug );

		$href = esc_url( apply_filters( 'snipr_affiliate_short_url', $href, $link ) );
		$text = $content !== null && $content !== '' ? $content : ( $link->title ?: $link->slug );

		$rel_parts = array_filter( explode( ' ', $atts['rel'] ?: '' ) );
		if ( ! $rel_parts && (int) ( $link->nofollow ?? 1 ) ) {
			$rel_parts = array( 'nofollow', 'sponsored' );
		}
		$rel = $rel_parts ? ' rel="' . esc_attr( implode( ' ', array_unique( $rel_parts ) ) ) . '"' : '';

		$target = $atts['target'] ?: ( (int) ( $link->new_tab ?? 0 ) ? '_blank' : '' );
		$target_attr = $target ? ' target="' . esc_attr( $target ) . '"' : '';
		$class = $atts['class'] ? ' class="' . esc_attr( $atts['class'] ) . '"' : '';
		$data  = Snipr_Affiliate_Links_Analytics_Bridge::link_data_attr( $link );

		return '<a href="' . $href . '"' . $target_attr . $rel . $class . $data . '>' . esc_html( $text ) . '</a>';
	}
}
