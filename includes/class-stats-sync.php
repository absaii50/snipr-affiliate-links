<?php
/**
 * Pull click stats from Snipr on a schedule.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Stats_Sync {

	public const CRON_HOOK = 'snipr_afl_sync_stats';

	public static function register(): void {
		add_action( self::CRON_HOOK, array( self::class, 'run' ) );
	}

	public static function schedule(): void {
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 300, 'hourly', self::CRON_HOOK );
		}
	}

	public static function unschedule(): void {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) {
			wp_unschedule_event( $ts, self::CRON_HOOK );
		}
	}

	public static function run(): void {
		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			return;
		}

		$clicks = $client->get_click_counts();
		if ( is_wp_error( $clicks ) || ! is_array( $clicks ) ) {
			return;
		}

		$links = Snipr_Affiliate_Links_Link_Repository::all();
		$now   = current_time( 'mysql' );
		foreach ( $links as $link ) {
			if ( empty( $link->snipr_link_id ) || ! isset( $clicks[ $link->snipr_link_id ] ) ) {
				continue;
			}
			$stat = $clicks[ $link->snipr_link_id ];
			Snipr_Affiliate_Links_Link_Repository::update(
				(int) $link->id,
				array(
					'snipr_clicks'        => (int) ( $stat['total'] ?? 0 ),
					'snipr_unique_clicks' => (int) ( $stat['unique'] ?? 0 ),
					'last_synced_at'      => $now,
				)
			);
		}
	}
}
