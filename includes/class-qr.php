<?php
/**
 * QR display/download helpers.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_QR {

	public static function render_for_link( object $link ): void {
		if ( empty( $link->snipr_link_id ) ) {
			echo '<p>' . esc_html__( 'Sync this link to Snipr first to generate a QR code.', 'snipr-affiliate-links' ) . '</p>';
			return;
		}

		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			echo '<p>' . esc_html__( 'Add your Snipr API key in Settings to use QR codes.', 'snipr-affiliate-links' ) . '</p>';
			return;
		}

		$qr_url   = $client->qr_url( (string) $link->snipr_link_id );
		$filename = sanitize_file_name( 'snipr-' . ( $link->slug ?? 'link' ) . '-qr.png' );
		$short    = ! empty( $link->snipr_url ) ? (string) $link->snipr_url : '';

		echo '<div class="snipr-afl-qr-wrap">';
		if ( $short ) {
			echo '<p><strong>' . esc_html__( 'Short URL:', 'snipr-affiliate-links' ) . '</strong> <code>' . esc_html( $short ) . '</code></p>';
		}
		echo '<img src="' . esc_url( $qr_url ) . '" alt="' . esc_attr__( 'QR code', 'snipr-affiliate-links' ) . '" style="max-width:220px;height:auto;border:1px solid #ddd;border-radius:8px;padding:8px;background:#fff;" />';
		echo '<p>';
		echo '<a class="button button-secondary" href="' . esc_url( $qr_url ) . '" target="_blank" rel="noopener">' . esc_html__( 'Open QR', 'snipr-affiliate-links' ) . '</a> ';
		echo '<a class="button button-primary" href="' . esc_url( $qr_url ) . '" download="' . esc_attr( $filename ) . '">' . esc_html__( 'Download PNG', 'snipr-affiliate-links' ) . '</a>';
		echo '</p>';
		echo '</div>';
	}
}
