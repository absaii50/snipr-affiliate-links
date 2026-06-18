<?php
/**
 * Weekly broken-link alert emails.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Health_Alerts {

	public const CRON_HOOK = 'snipr_afl_health_alerts';

	public static function register(): void {
		add_action( self::CRON_HOOK, array( self::class, 'send_weekly_alert' ) );
		add_filter( 'cron_schedules', array( self::class, 'cron_schedules' ) );
	}

	/**
	 * @param array<string,array<string,mixed>> $schedules
	 * @return array<string,array<string,mixed>>
	 */
	public static function cron_schedules( array $schedules ): array {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = array(
				'interval' => 7 * DAY_IN_SECONDS,
				'display'  => __( 'Once Weekly', 'snipr-affiliate-links' ),
			);
		}
		return $schedules;
	}

	public static function schedule(): void {
		self::register();
		if ( ! wp_next_scheduled( self::CRON_HOOK ) ) {
			wp_schedule_event( time() + 2 * HOUR_IN_SECONDS, 'weekly', self::CRON_HOOK );
		}
	}

	public static function unschedule(): void {
		$ts = wp_next_scheduled( self::CRON_HOOK );
		if ( $ts ) {
			wp_unschedule_event( $ts, self::CRON_HOOK );
		}
	}

	public static function send_weekly_alert(): void {
		global $wpdb;

		Snipr_Affiliate_Links_Link_Health::scan_all();

		$table  = Snipr_Affiliate_Links_Link_Repository::table_name();
		$broken = $wpdb->get_results(
			"SELECT id, slug, title, destination, health_checked_at FROM {$table} WHERE health_status = 'broken' ORDER BY updated_at DESC LIMIT 100"
		);
		if ( ! $broken ) {
			return;
		}

		$to = sanitize_email( (string) get_option( 'admin_email' ) );
		if ( ! $to ) {
			return;
		}

		$count   = count( $broken );
		$subject = sprintf(
			/* translators: %d = number of broken links */
			__( '[Snipr Links] %d broken links detected', 'snipr-affiliate-links' ),
			$count
		);

		$lines   = array();
		$lines[] = sprintf(
			/* translators: %d = number of broken links */
			__( 'Weekly health scan found %d broken links:', 'snipr-affiliate-links' ),
			$count
		);
		$lines[] = '';
		foreach ( $broken as $link ) {
			$name     = $link->title ?: $link->slug;
			$checked  = $link->health_checked_at ?: __( 'unknown', 'snipr-affiliate-links' );
			$lines[]  = sprintf( '- %s (%s)', $name, $link->destination );
			$lines[]  = sprintf( '  %s: %s', __( 'Last checked', 'snipr-affiliate-links' ), $checked );
		}
		$lines[] = '';
		$lines[] = admin_url( 'admin.php?page=snipr-affiliate-links-reports' );

		wp_mail( $to, $subject, implode( "\n", $lines ) );
	}
}
