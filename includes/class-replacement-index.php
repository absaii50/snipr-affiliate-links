<?php
/**
 * Keyword / URL replacement index report.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Replacement_Index {

	/** @return array<int,array<string,mixed>> */
	public static function build(): array {
		global $wpdb;
		$rules = $wpdb->get_results(
			'SELECT r.*, l.slug, l.title FROM ' . Snipr_Affiliate_Links_Link_Repository::autolink_table() . ' r
			INNER JOIN ' . Snipr_Affiliate_Links_Link_Repository::table_name() . ' l ON l.id = r.link_id
			WHERE r.enabled = 1 ORDER BY r.keyword ASC'
		);
		$out = array();
		foreach ( $rules ?: array() as $r ) {
			$out[] = array(
				'keyword'     => $r->keyword,
				'match_type'  => $r->match_type,
				'link_slug'   => $r->slug,
				'link_title'  => $r->title,
				'max'         => (int) $r->max_replacements,
			);
		}
		return $out;
	}

	public static function render_admin_section(): void {
		$rows = self::build();
		echo '<h3>' . esc_html__( 'Replacement index', 'snipr-affiliate-links' ) . '</h3>';
		if ( ! $rows ) {
			echo '<p>' . esc_html__( 'No active auto-link rules.', 'snipr-affiliate-links' ) . '</p>';
			return;
		}
		echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Keyword / URL', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Type', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Link', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Max', 'snipr-affiliate-links' ) . '</th></tr></thead><tbody>';
		foreach ( $rows as $row ) {
			echo '<tr><td>' . esc_html( $row['keyword'] ) . '</td><td>' . esc_html( $row['match_type'] ) . '</td><td>' . esc_html( $row['link_title'] ?: $row['link_slug'] ) . '</td><td>' . (int) $row['max'] . '</td></tr>';
		}
		echo '</tbody></table>';
	}
}
