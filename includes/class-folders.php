<?php
/**
 * Link folders — Pretty Links style organization.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Folders {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'snipr_folders';
	}

	/** @return array<int,object> */
	public static function all(): array {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::table() . ' ORDER BY name ASC' );
		return $rows ?: array();
	}

	public static function get( int $id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
		return $row ?: null;
	}

	public static function upsert( string $name, ?int $id = null, ?string $snipr_folder_id = null, string $color = '#8b5cf6' ): int {
		global $wpdb;
		$name = sanitize_text_field( $name );
		$slug = sanitize_title( $name );
		$now  = current_time( 'mysql' );
		$color = sanitize_hex_color( $color ) ?: '#8b5cf6';
		$row = array( 'name' => $name, 'slug' => $slug, 'color' => $color, 'updated_at' => $now );
		if ( $snipr_folder_id ) {
			$row['snipr_folder_id'] = $snipr_folder_id;
		}
		if ( $id ) {
			$wpdb->update( self::table(), $row, array( 'id' => $id ) );
			Snipr_Affiliate_Links_Folder_Sync::sync( $id );
			return $id;
		}
		$row['created_at'] = $now;
		$wpdb->insert( self::table(), $row );
		$new_id = (int) $wpdb->insert_id;
		if ( $new_id ) {
			Snipr_Affiliate_Links_Folder_Sync::push( $new_id );
		}
		return $new_id;
	}

	public static function get_by_snipr_id( string $snipr_folder_id ): ?object {
		global $wpdb;
		$row = $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE snipr_folder_id = %s', $snipr_folder_id ) );
		return $row ?: null;
	}

	public static function upsert_from_snipr( string $snipr_id, string $name, string $color = '#8b5cf6' ): int {
		$existing = self::get_by_snipr_id( $snipr_id );
		if ( $existing ) {
			global $wpdb;
			$wpdb->update(
				self::table(),
				array(
					'name'       => sanitize_text_field( $name ),
					'slug'       => sanitize_title( $name ),
					'color'      => sanitize_hex_color( $color ) ?: '#8b5cf6',
					'updated_at' => current_time( 'mysql' ),
				),
				array( 'id' => (int) $existing->id )
			);
			return (int) $existing->id;
		}
		global $wpdb;
		$now = current_time( 'mysql' );
		$wpdb->insert(
			self::table(),
			array(
				'name'            => sanitize_text_field( $name ),
				'slug'            => sanitize_title( $name ),
				'color'           => sanitize_hex_color( $color ) ?: '#8b5cf6',
				'snipr_folder_id' => $snipr_id,
				'created_at'      => $now,
				'updated_at'      => $now,
			)
		);
		return (int) $wpdb->insert_id;
	}

	public static function delete( int $id ): void {
		global $wpdb;
		$folder = self::get( $id );
		if ( $folder && ! empty( $folder->snipr_folder_id ) ) {
			Snipr_Affiliate_Links_Folder_Sync::delete_remote( $id, (string) $folder->snipr_folder_id );
		}
		$wpdb->delete( self::table(), array( 'id' => $id ) );
		$wpdb->update( Snipr_Affiliate_Links_Link_Repository::table_name(), array( 'folder_id' => null ), array( 'folder_id' => $id ) );
	}
}
