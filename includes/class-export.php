<?php
/**
 * CSV exports for links and clicks.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Export {

	public const NONCE_ACTION = 'snipr_export_data';

	public static function maybe_handle_request(): void {
		if ( ! isset( $_GET['snipr_export'] ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_die( esc_html__( 'Forbidden', 'snipr-affiliate-links' ) );
		}
		if ( ! check_admin_referer( self::NONCE_ACTION ) ) {
			wp_die( esc_html__( 'Invalid request.', 'snipr-affiliate-links' ) );
		}

		$type = sanitize_key( wp_unslash( $_GET['snipr_export'] ) );
		if ( 'links' === $type ) {
			self::export_links_csv();
		}
		if ( 'clicks' === $type ) {
			$link_id = isset( $_GET['link_id'] ) ? (int) $_GET['link_id'] : null;
			Snipr_Affiliate_Links_Click_Logger::export_csv( $link_id ?: null );
		}
	}

	public static function export_url( string $type, ?int $link_id = null ): string {
		$args = array(
			'page'         => 'snipr-affiliate-links-reports',
			'snipr_export' => sanitize_key( $type ),
		);
		if ( $link_id ) {
			$args['link_id'] = $link_id;
		}
		return wp_nonce_url( add_query_arg( $args, admin_url( 'admin.php' ) ), self::NONCE_ACTION );
	}

	private static function export_links_csv(): void {
		$rows = Snipr_Affiliate_Links_Link_Repository::all();

		header( 'Content-Type: text/csv; charset=utf-8' );
		header( 'Content-Disposition: attachment; filename=snipr-links-' . gmdate( 'Y-m-d' ) . '.csv' );

		$out = fopen( 'php://output', 'w' );
		fputcsv(
			$out,
			array(
				'id',
				'slug',
				'title',
				'destination',
				'wp_url',
				'snipr_url',
				'wp_clicks',
				'snipr_clicks',
				'snipr_unique_clicks',
				'health_status',
				'sync_status',
				'category',
				'created_at',
				'updated_at',
			)
		);

		foreach ( $rows as $row ) {
			fputcsv(
				$out,
				array(
					(int) $row->id,
					(string) $row->slug,
					(string) $row->title,
					(string) $row->destination,
					Snipr_Affiliate_Links_Link_Repository::wp_url( (string) $row->slug ),
					(string) ( $row->snipr_url ?? '' ),
					(int) $row->wp_clicks,
					(int) $row->snipr_clicks,
					(int) ( $row->snipr_unique_clicks ?? 0 ),
					(string) ( $row->health_status ?? 'unknown' ),
					(string) $row->sync_status,
					(string) ( $row->category ?? '' ),
					(string) ( $row->created_at ?? '' ),
					(string) ( $row->updated_at ?? '' ),
				)
			);
		}

		fclose( $out );
		exit;
	}
}
