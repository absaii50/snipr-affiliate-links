<?php
/**
 * Bio page click attribution — Pretty Links Bio analytics.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Bio_Click_Logger {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'snipr_bio_clicks';
	}

	public static function log( int $link_id, string $slug = '' ): void {
		global $wpdb;
		$wpdb->insert(
			self::table(),
			array(
				'link_id'    => $link_id,
				'slug'       => sanitize_title( $slug ),
				'created_at' => current_time( 'mysql' ),
			)
		);
	}

	public static function count_for_link( int $link_id ): int {
		global $wpdb;
		return (int) $wpdb->get_var(
			$wpdb->prepare( 'SELECT COUNT(*) FROM ' . self::table() . ' WHERE link_id = %d', $link_id )
		);
	}

	/** @return array<string,int> slug => count */
	public static function counts_by_slug(): array {
		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT slug, COUNT(*) AS total FROM ' . self::table() . ' GROUP BY slug ORDER BY total DESC',
			ARRAY_A
		);
		$out = array();
		foreach ( $rows ?: array() as $row ) {
			$slug = (string) ( $row['slug'] ?? '' );
			if ( $slug ) {
				$out[ $slug ] = (int) ( $row['total'] ?? 0 );
			}
		}
		return $out;
	}

	public static function total(): int {
		global $wpdb;
		return (int) $wpdb->get_var( 'SELECT COUNT(*) FROM ' . self::table() );
	}
}
