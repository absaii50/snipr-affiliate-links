<?php
/**
 * Full folder sync — create, update, delete on Snipr API.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Folder_Sync {

	public static function sync( int $folder_id ): bool {
		$folder = Snipr_Affiliate_Links_Folders::get( $folder_id );
		if ( ! $folder ) {
			return false;
		}
		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			return false;
		}
		if ( ! empty( $folder->snipr_folder_id ) ) {
			return self::update_remote( $folder_id, $folder );
		}
		return self::create_remote( $folder_id, $folder );
	}

	public static function push( int $folder_id ): void {
		self::sync( $folder_id );
	}

	public static function delete_remote( int $folder_id, ?string $snipr_folder_id = null ): void {
		if ( ! $snipr_folder_id ) {
			$folder = Snipr_Affiliate_Links_Folders::get( $folder_id );
			$snipr_folder_id = $folder ? (string) ( $folder->snipr_folder_id ?? '' ) : '';
		}
		if ( ! $snipr_folder_id ) {
			return;
		}
		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( $client->is_configured() ) {
			$client->delete_folder( $snipr_folder_id );
		}
	}

	public static function sync_all(): int {
		$synced = 0;
		foreach ( Snipr_Affiliate_Links_Folders::all() as $folder ) {
			if ( self::sync( (int) $folder->id ) ) {
				++$synced;
			}
		}
		return $synced;
	}

	public static function pull_from_snipr(): int {
		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			return 0;
		}
		$data = $client->get_folders();
		if ( is_wp_error( $data ) ) {
			return 0;
		}
		$list = $data['folders'] ?? $data;
		if ( ! is_array( $list ) ) {
			return 0;
		}
		$pulled = 0;
		foreach ( $list as $remote ) {
			if ( ! is_array( $remote ) || empty( $remote['id'] ) ) {
				continue;
			}
			$id = Snipr_Affiliate_Links_Folders::upsert_from_snipr(
				(string) $remote['id'],
				(string) ( $remote['name'] ?? 'Folder' ),
				(string) ( $remote['color'] ?? '#8b5cf6' )
			);
			if ( $id ) {
				++$pulled;
			}
		}
		return $pulled;
	}

	private static function create_remote( int $folder_id, object $folder ): bool {
		$client = new Snipr_Affiliate_Links_Api_Client();
		$result = $client->create_folder(
			array(
				'name'  => (string) $folder->name,
				'color' => (string) ( $folder->color ?? '#8b5cf6' ),
			)
		);
		if ( is_wp_error( $result ) || empty( $result['id'] ) ) {
			return false;
		}
		global $wpdb;
		$wpdb->update(
			Snipr_Affiliate_Links_Folders::table(),
			array(
				'snipr_folder_id' => (string) $result['id'],
				'updated_at'      => current_time( 'mysql' ),
			),
			array( 'id' => $folder_id )
		);
		return true;
	}

	private static function update_remote( int $folder_id, object $folder ): bool {
		$client = new Snipr_Affiliate_Links_Api_Client();
		$result = $client->update_folder(
			(string) $folder->snipr_folder_id,
			array(
				'name'  => (string) $folder->name,
				'color' => (string) ( $folder->color ?? '#8b5cf6' ),
			)
		);
		return ! is_wp_error( $result );
	}
}
