<?php
/**
 * ThirstyAffiliates CSV migration importer.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Thirsty_Import {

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
			$slug = self::col( $row, $map, array( 'slug', 'name' ) );
			$dest = self::col( $row, $map, array( 'destination', 'target', 'url' ) );
			if ( ! $slug || ! $dest ) {
				++$result['skipped'];
				continue;
			}
			$slug = sanitize_title( $slug );
			if ( Snipr_Affiliate_Links_Link_Repository::get_by_slug( $slug ) ) {
				++$result['skipped'];
				continue;
			}
			$title = self::col( $row, $map, array( 'title', 'post_title' ) ) ?: $slug;
			$id = Snipr_Affiliate_Links_Link_Repository::insert(
				array(
					'slug'        => $slug,
					'destination' => esc_url_raw( $dest ),
					'title'       => sanitize_text_field( $title ),
					'nofollow'    => 1,
					'enabled'     => 1,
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
			$map[ strtolower( trim( $col ) ) ] = $i;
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
