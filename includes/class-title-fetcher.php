<?php
/**
 * Auto-fetch page title from destination URL.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Title_Fetcher {

	public static function from_url( string $url ): string {
		$url = esc_url_raw( $url );
		if ( ! $url ) {
			return '';
		}
		$response = wp_remote_get( $url, array( 'timeout' => 10, 'redirection' => 3, 'user-agent' => 'SniprLinksTitleBot/1.0' ) );
		if ( is_wp_error( $response ) ) {
			return '';
		}
		$html = (string) wp_remote_retrieve_body( $response );
		if ( preg_match( '/<title[^>]*>([^<]+)<\/title>/i', $html, $m ) ) {
			return sanitize_text_field( html_entity_decode( trim( $m[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' ) );
		}
		return '';
	}
}
