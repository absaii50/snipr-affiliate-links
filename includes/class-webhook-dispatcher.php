<?php
/**
 * Outbound click webhooks — Pretty Links Pro style.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Webhook_Dispatcher {

	public static function register(): void {
		add_action( 'snipr_affiliate_click', array( self::class, 'on_click' ), 20, 2 );
	}

	public static function on_click( int $link_id, string $source ): void {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		if ( ! $link ) {
			return;
		}
		$url = ! empty( $link->webhook_url ) ? esc_url_raw( (string) $link->webhook_url ) : '';
		$global = (string) get_option( 'snipr_afl_global_webhook', '' );
		if ( ! $url && $global ) {
			$url = esc_url_raw( $global );
		}
		if ( ! $url ) {
			return;
		}
		$payload = array(
			'event'       => 'click',
			'link_id'     => $link_id,
			'slug'        => $link->slug,
			'title'       => $link->title,
			'source'      => $source,
			'wp_url'      => Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
			'snipr_url'   => $link->snipr_url,
			'clicked_at'  => gmdate( 'c' ),
		);
		wp_remote_post(
			$url,
			array(
				'timeout'  => 8,
				'blocking' => false,
				'headers'  => array( 'Content-Type' => 'application/json' ),
				'body'     => wp_json_encode( $payload ),
			)
		);
	}
}
