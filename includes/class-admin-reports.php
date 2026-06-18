<?php
/**
 * Reports & CSV export — PrettyLinks-style analytics.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Reports {

	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		Snipr_Affiliate_Links_Export::maybe_handle_request();
		$refresh_conversions = isset( $_GET['refresh_conversions'] ) && check_admin_referer( 'snipr_refresh_conversions' );

		$links = Snipr_Affiliate_Links_Link_Repository::all();

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'Reports', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Clicks, unique visitors, browser & OS breakdown', 'snipr-affiliate-links' ),
				'theme'    => 'analytics',
				'actions'  => '<a class="button button-primary" href="' . esc_url( Snipr_Affiliate_Links_Export::export_url( 'clicks' ) ) . '">' . esc_html__( 'Export clicks CSV', 'snipr-affiliate-links' ) . '</a> ' .
					'<a class="button" href="' . esc_url( Snipr_Affiliate_Links_Export::export_url( 'links' ) ) . '">' . esc_html__( 'Export links CSV', 'snipr-affiliate-links' ) . '</a> ' .
					'<a class="button" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links-reports&refresh_conversions=1' ), 'snipr_refresh_conversions' ) ) . '">' . esc_html__( 'Refresh conversions', 'snipr-affiliate-links' ) . '</a>',
			)
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array(
				'id'    => 'click-reports',
				'title' => __( 'Link performance', 'snipr-affiliate-links' ),
				'desc'  => __( 'Total clicks, unique clicks (WP log), Snipr cloud clicks.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-chart-area',
			),
			static function () use ( $links ) {
				echo '<table class="widefat striped"><thead><tr>';
				echo '<th>' . esc_html__( 'Link', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'WP clicks', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'WP unique', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'Snipr clicks', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'Health', 'snipr-affiliate-links' ) . '</th>';
				echo '<th></th></tr></thead><tbody>';
				foreach ( $links as $l ) {
					$unique = Snipr_Affiliate_Links_Click_Logger::unique_count( (int) $l->id );
					$health = $l->health_status ?? 'unknown';
					$export = Snipr_Affiliate_Links_Export::export_url( 'clicks', (int) $l->id );
					echo '<tr>';
					echo '<td><strong>' . esc_html( $l->title ?: $l->slug ) . '</strong><br><code>' . esc_html( $l->slug ) . '</code></td>';
					echo '<td>' . (int) $l->wp_clicks . '</td>';
					echo '<td>' . (int) $unique . '</td>';
					echo '<td>' . (int) $l->snipr_clicks . ' <small>(' . (int) ( $l->snipr_unique_clicks ?? 0 ) . ' uniq)</small></td>';
					echo '<td><span class="snipr-afl-badge snipr-afl-badge-' . ( 'ok' === $health ? 'green' : ( 'broken' === $health ? 'red' : 'amber' ) ) . '">' . esc_html( $health ) . '</span></td>';
					echo '<td><a href="' . esc_url( $export ) . '">' . esc_html__( 'CSV', 'snipr-affiliate-links' ) . '</a></td>';
					echo '</tr>';
				}
				echo '</tbody></table>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array(
				'id'    => 'conversion-reports',
				'title' => __( 'Conversions', 'snipr-affiliate-links' ),
				'desc'  => __( 'Pulled from Snipr /api/conversions when API key is configured.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-money-alt',
			),
			static function () use ( $refresh_conversions ) {
				$rows = Snipr_Affiliate_Links_Conversions::get_rows( $refresh_conversions );
				if ( is_wp_error( $rows ) ) {
					echo '<p>' . esc_html( $rows->get_error_message() ) . '</p>';
					return;
				}
				if ( ! $rows ) {
					echo '<p>' . esc_html__( 'No conversions yet.', 'snipr-affiliate-links' ) . '</p>';
					return;
				}
				echo '<table class="widefat striped"><thead><tr>';
				echo '<th>' . esc_html__( 'Time', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'Link', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'Event', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'Value', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'Source', 'snipr-affiliate-links' ) . '</th>';
				echo '<th>' . esc_html__( 'Status', 'snipr-affiliate-links' ) . '</th>';
				echo '</tr></thead><tbody>';
				foreach ( $rows as $row ) {
					$value = trim( (string) $row['value'] . ' ' . (string) $row['currency'] );
					echo '<tr>';
					echo '<td>' . esc_html( (string) $row['created_at'] ) . '</td>';
					echo '<td><strong>' . esc_html( (string) ( $row['title'] ?: $row['slug'] ) ) . '</strong><br><code>' . esc_html( (string) $row['slug'] ) . '</code></td>';
					echo '<td>' . esc_html( (string) $row['event'] ) . '</td>';
					echo '<td>' . esc_html( $value ?: '—' ) . '</td>';
					echo '<td>' . esc_html( (string) $row['source'] ?: '—' ) . '</td>';
					echo '<td>' . esc_html( (string) $row['status'] ?: '—' ) . '</td>';
					echo '</tr>';
				}
				echo '</tbody></table>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array(
				'id'    => 'monsterinsights',
				'title' => __( 'MonsterInsights / GA', 'snipr-affiliate-links' ),
				'desc'  => __( 'Click event bridge and browser/OS breakdown from WP click log.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-chart-line',
			),
			static function () {
				Snipr_Affiliate_Links_MonsterInsights_Report::render_admin_section();
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::close();
	}
}
