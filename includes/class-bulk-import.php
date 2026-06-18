<?php
/**
 * CSV bulk import.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Bulk_Import {

	/**
	 * @return array{ok:bool,imported:int,failed:int,errors:array<int,string>,message:string}
	 */
	public static function import_csv( string $file_path ): array {
		if ( ! is_readable( $file_path ) ) {
			return array( 'ok' => false, 'imported' => 0, 'failed' => 0, 'errors' => array(), 'message' => __( 'Cannot read file.', 'snipr-affiliate-links' ) );
		}

		$handle = fopen( $file_path, 'r' );
		if ( ! $handle ) {
			return array( 'ok' => false, 'imported' => 0, 'failed' => 0, 'errors' => array(), 'message' => __( 'Cannot open CSV.', 'snipr-affiliate-links' ) );
		}

		$header = fgetcsv( $handle );
		if ( ! $header ) {
			fclose( $handle );
			return array( 'ok' => false, 'imported' => 0, 'failed' => 0, 'errors' => array(), 'message' => __( 'Empty CSV.', 'snipr-affiliate-links' ) );
		}

		$cols = array_map( static fn( $h ) => strtolower( trim( (string) $h ) ), $header );
		$imported = 0;
		$failed   = 0;
		$errors   = array();
		$row_num  = 1;

		while ( ( $row = fgetcsv( $handle ) ) !== false ) {
			++$row_num;
			$data = array();
			foreach ( $cols as $i => $col ) {
				$data[ $col ] = $row[ $i ] ?? '';
			}
			$slug = sanitize_title( $data['slug'] ?? '' );
			$dest = esc_url_raw( $data['destination'] ?? $data['destinationurl'] ?? $data['url'] ?? '' );
			if ( ! $slug || ! $dest ) {
				++$failed;
				$errors[] = sprintf( __( 'Row %d: missing slug or destination.', 'snipr-affiliate-links' ), $row_num );
				continue;
			}
			$result = Snipr_Affiliate_Links_Sync_Service::create(
				array(
					'slug'        => $slug,
					'destination' => $dest,
					'title'       => $data['title'] ?? '',
					'category'    => $data['category'] ?? '',
				)
			);
			if ( $result['ok'] ) {
				++$imported;
			} else {
				++$failed;
				$errors[] = sprintf( __( 'Row %d: %s', 'snipr-affiliate-links' ), $row_num, $result['message'] ?? 'error' );
			}
		}
		fclose( $handle );

		return array(
			'ok'       => true,
			'imported' => $imported,
			'failed'   => $failed,
			'errors'   => $errors,
			'message'  => sprintf(
				__( 'Imported %1$d links. %2$d failed.', 'snipr-affiliate-links' ),
				$imported,
				$failed
			),
		);
	}
}
