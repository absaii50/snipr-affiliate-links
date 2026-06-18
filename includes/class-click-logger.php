<?php
/**
 * Detailed WP click tracking (browser, OS, referrer) — PrettyLinks-style.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Click_Logger {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'snipr_click_log';
	}

	public static function log( int $link_id, string $source = '' ): void {
		$ua      = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		$referer = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';
		$ip      = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
		$parsed  = self::parse_ua( $ua );

		global $wpdb;
		$wpdb->insert(
			self::table(),
			array(
				'link_id'    => $link_id,
				'ip_hash'    => $ip ? hash( 'sha256', $ip . wp_salt( 'auth' ) ) : '',
				'user_agent' => substr( $ua, 0, 512 ),
				'referrer'   => substr( $referer, 0, 512 ),
				'browser'    => $parsed['browser'],
				'os'         => $parsed['os'],
				'click_source' => sanitize_key( $source ),
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	/** @return array{browser:string,os:string} */
	private static function parse_ua( string $ua ): array {
		$browser = 'Unknown';
		$os      = 'Unknown';
		if ( str_contains( $ua, 'Firefox' ) ) {
			$browser = 'Firefox';
		} elseif ( str_contains( $ua, 'Edg' ) ) {
			$browser = 'Edge';
		} elseif ( str_contains( $ua, 'Chrome' ) ) {
			$browser = 'Chrome';
		} elseif ( str_contains( $ua, 'Safari' ) ) {
			$browser = 'Safari';
		}
		if ( str_contains( $ua, 'Windows' ) ) {
			$os = 'Windows';
		} elseif ( str_contains( $ua, 'Mac OS' ) || str_contains( $ua, 'Macintosh' ) ) {
			$os = 'macOS';
		} elseif ( str_contains( $ua, 'Android' ) ) {
			$os = 'Android';
		} elseif ( str_contains( $ua, 'iPhone' ) || str_contains( $ua, 'iPad' ) ) {
			$os = 'iOS';
		} elseif ( str_contains( $ua, 'Linux' ) ) {
			$os = 'Linux';
		}
		return array( 'browser' => $browser, 'os' => $os );
	}

	/** @return array<int,object> */
	public static function for_link( int $link_id, int $limit = 500 ): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT * FROM ' . self::table() . ' WHERE link_id = %d ORDER BY created_at DESC LIMIT %d',
				$link_id,
				$limit
			)
		);
		return $rows ?: array();
	}

	public static function unique_count( int $link_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COUNT(DISTINCT ip_hash) FROM ' . self::table() . ' WHERE link_id = %d AND ip_hash != ""',
				$link_id
			)
		);
	}

	public static function export_csv( ?int $link_id = null ): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Forbidden', 'snipr-affiliate-links' ) );
		}
		global $wpdb;
		$sql = 'SELECT l.slug, l.title, c.created_at, c.browser, c.os, c.referrer, c.user_agent
			FROM ' . self::table() . ' c
			INNER JOIN ' . Snipr_Affiliate_Links_Link_Repository::table_name() . ' l ON l.id = c.link_id';
		if ( $link_id ) {
			$sql .= $wpdb->prepare( ' WHERE c.link_id = %d', $link_id );
		}
		$sql .= ' ORDER BY c.created_at DESC LIMIT 10000';
		$rows = $wpdb->get_results( $sql, ARRAY_A );

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=snipr-clicks-' . gmdate( 'Y-m-d' ) . '.csv' );
		$out = fopen( 'php://output', 'w' );
		fputcsv( $out, array( 'slug', 'title', 'clicked_at', 'browser', 'os', 'referrer', 'user_agent' ) );
		foreach ( $rows ?: array() as $row ) {
			fputcsv( $out, $row );
		}
		fclose( $out );
		exit;
	}
}
