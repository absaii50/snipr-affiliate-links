<?php
/**
 * Import from Pretty Links CSV export.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Pretty_Links_Import {

	/**
	 * @return array{imported:int,skipped:int,errors:array<int,string>}
	 */
	public static function import_csv( string $file_path ): array {
		$result = array( 'imported' => 0, 'skipped' => 0, 'errors' => array() );
		if ( ! is_readable( $file_path ) ) {
			$result['errors'][] = __( 'File not readable.', 'snipr-affiliate-links' );
			return $result;
		}
		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			$result['errors'][] = __( 'Could not open file.', 'snipr-affiliate-links' );
			return $result;
		}
		$header = fgetcsv( $handle );
		if ( ! $header ) {
			fclose( $handle );
			return $result;
		}
		$map = self::map_headers( $header );
		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			$slug = self::col( $row, $map, array( 'slug', 'link_slug', 'pretty_link_slug' ) );
			$dest = self::col( $row, $map, array( 'url', 'target', 'redirect', 'destination', 'redirect_url' ) );
			if ( ! $slug || ! $dest ) {
				++$result['skipped'];
				continue;
			}
			$slug = sanitize_title( $slug );
			if ( Snipr_Affiliate_Links_Link_Repository::get_by_slug( $slug ) ) {
				++$result['skipped'];
				continue;
			}
			$title = self::col( $row, $map, array( 'name', 'title', 'link_name', 'link_title' ) ) ?: $slug;
			$nofollow = self::col( $row, $map, array( 'nofollow', 'track_me', 'nofollow_tracking' ) );
			$redirect = self::col( $row, $map, array( 'redirect_type', 'redirect' ) ) ?: '302';
			$id = Snipr_Affiliate_Links_Link_Repository::insert(
				array(
					'slug'          => $slug,
					'destination'   => esc_url_raw( $dest ),
					'title'         => sanitize_text_field( $title ),
					'nofollow'      => in_array( strtolower( $nofollow ), array( '1', 'yes', 'true', 'nofollow' ), true ) ? 1 : 1,
					'enabled'       => 1,
					'redirect_type' => in_array( $redirect, array( '301', '302', '307' ), true ) ? $redirect : '302',
					'sync_status'   => 'pending',
				)
			);
			if ( $id ) {
				Snipr_Affiliate_Links_Sync_Service::sync_link( $id );
				++$result['imported'];
			} else {
				$result['errors'][] = sprintf( __( 'Failed: %s', 'snipr-affiliate-links' ), $slug );
			}
		}
		fclose( $handle );
		return $result;
	}

	/** @param array<int,string> $header @return array<string,int> */
	private static function map_headers( array $header ): array {
		$map = array();
		foreach ( $header as $i => $col ) {
			$map[ strtolower( trim( preg_replace( '/[^a-z0-9_]/', '_', (string) $col ) ) ) ] = $i;
		}
		return $map;
	}

	/** @param array<int,string> $row @param array<string,int> $map @param array<int,string> $keys */
	private static function col( array $row, array $map, array $keys ): string {
		foreach ( $keys as $k ) {
			if ( isset( $map[ $k ] ) && isset( $row[ $map[ $k ] ] ) ) {
				return trim( (string) $row[ $map[ $k ] ] );
			}
		}
		return '';
	}
}
