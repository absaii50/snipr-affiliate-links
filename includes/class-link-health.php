<?php
/**
 * Weekly destination health checks — PrettyLinks Pro style.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Link_Health {

	public const CRON_HOOK = 'snipr_afl_health_scan';

	public static function register(): void {
		add_action( self::CRON_HOOK, array( self::class, 'scan_all' ) );
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 3600, 'weekly', self::CRON_HOOK );
		}
	}

	public static function unschedule(): void {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) {
			wp_unschedule_event( $ts, self::CRON_HOOK );
		}
	}

	public static function scan_all(): void {
		foreach ( Snipr_Affiliate_Links_Link_Repository::all() as $link ) {
			self::check_link( (int) $link->id, (string) $link->destination );
		}
	}

	public static function check_link( int $link_id, string $url ): string {
		$status = 'unknown';
		$response = wp_remote_head(
			$url,
			array( 'timeout' => 12, 'redirection' => 3, 'user-agent' => 'SniprLinkHealth/1.0' )
		);
		if ( is_wp_error( $response ) ) {
			$status = 'broken';
		} else {
			$code = wp_remote_retrieve_response_code( $response );
			$status = ( $code >= 200 && $code < 400 ) ? 'ok' : 'broken';
		}
		Snipr_Affiliate_Links_Link_Repository::update(
			$link_id,
			array(
				'health_status'    => $status,
				'health_checked_at' => current_time( 'mysql' ),
			)
		);
		return $status;
	}
}
