<?php
/**
 * MonsterInsights-compatible click analytics report.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_MonsterInsights_Report {

	/**
	 * @return array{browsers:array<string,int>,oses:array<string,int>,total:int,mi_active:bool,event_name:string}
	 */
	public static function click_breakdown( int $days = 30 ): array {
		global $wpdb;
		$table = Snipr_Affiliate_Links_Click_Logger::table();
		$since = gmdate( 'Y-m-d H:i:s', strtotime( '-' . $days . ' days' ) );
		$rows  = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT browser, os FROM {$table} WHERE created_at >= %s",
				$since
			)
		);
		$browsers = array();
		$oses     = array();
		foreach ( $rows ?: array() as $row ) {
			$b = $row->browser ?: 'unknown';
			$o = $row->os ?: 'unknown';
			$browsers[ $b ] = ( $browsers[ $b ] ?? 0 ) + 1;
			$oses[ $o ]     = ( $oses[ $o ] ?? 0 ) + 1;
		}
		arsort( $browsers );
		arsort( $oses );
		return array(
			'browsers'   => $browsers,
			'oses'       => $oses,
			'total'      => count( $rows ?: array() ),
			'mi_active'  => Snipr_Affiliate_Links_Analytics_Bridge::monsterinsights_active(),
			'event_name' => (string) get_option( 'snipr_afl_ga_event', 'snipr_affiliate_click' ),
		);
	}

	public static function render_admin_section(): void {
		$data = self::click_breakdown();
		if ( $data['mi_active'] ) {
			echo '<p class="description">' . esc_html__( 'MonsterInsights is active. Snipr fires the event below on pretty-link clicks (frontend + server redirect).', 'snipr-affiliate-links' ) . '</p>';
			echo '<p><code>' . esc_html( $data['event_name'] ) . '</code> → GA4 via MonsterInsights</p>';
		} else {
			echo '<p>' . esc_html__( 'Install MonsterInsights to send Snipr click events to Google Analytics automatically.', 'snipr-affiliate-links' ) . '</p>';
		}
		echo '<p><strong>' . esc_html__( 'WP click log (last 30 days):', 'snipr-affiliate-links' ) . '</strong> ' . (int) $data['total'] . '</p>';
		if ( $data['browsers'] ) {
			echo '<h4>' . esc_html__( 'Browsers', 'snipr-affiliate-links' ) . '</h4><ul>';
			foreach ( array_slice( $data['browsers'], 0, 8, true ) as $name => $count ) {
				echo '<li>' . esc_html( $name ) . ': ' . (int) $count . '</li>';
			}
			echo '</ul>';
		}
		if ( $data['oses'] ) {
			echo '<h4>' . esc_html__( 'Operating systems', 'snipr-affiliate-links' ) . '</h4><ul>';
			foreach ( array_slice( $data['oses'], 0, 8, true ) as $name => $count ) {
				echo '<li>' . esc_html( $name ) . ': ' . (int) $count . '</li>';
			}
			echo '</ul>';
		}
	}
}
