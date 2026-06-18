<?php
/**
 * Transparent tracking pixel endpoint (?snipr_px=1).
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Pixel_Endpoint {

	public static function maybe_render(): void {
		$enabled = isset( $_GET['snipr_px'] ) && '1' === (string) wp_unslash( $_GET['snipr_px'] );
		if ( ! $enabled ) {
			return;
		}

		$link_id = isset( $_GET['link_id'] ) ? absint( wp_unslash( $_GET['link_id'] ) ) : 0;
		if ( $link_id > 0 ) {
			do_action( 'snipr_affiliate_pixel_hit', $link_id );
			Snipr_Affiliate_Links_Click_Logger::log( $link_id );
			do_action( 'snipr_affiliate_click', $link_id, 'pixel' );
		}

		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: image/gif' );
		header( 'Cache-Control: no-store, no-cache, must-revalidate, max-age=0' );
		header( 'Pragma: no-cache' );

		// 1x1 transparent GIF.
		echo base64_decode( 'R0lGODlhAQABAIAAAAAAAP///ywAAAAAAQABAAACAUwAOw==' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		exit;
	}
}
