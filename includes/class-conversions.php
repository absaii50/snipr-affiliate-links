<?php
/**
 * Pull and render conversion data from Snipr.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Conversions {

	private const CACHE_KEY = 'snipr_afl_conversions_cache';
	private const CACHE_TTL = 300;

	/**
	 * @return array<int,array<string,mixed>>|WP_Error
	 */
	public static function get_rows( bool $force_refresh = false ) {
		if ( ! $force_refresh ) {
			$cached = get_transient( self::CACHE_KEY );
			if ( is_array( $cached ) ) {
				return $cached;
			}
		}

		$client = new Snipr_Affiliate_Links_Api_Client();
		$rows   = array();
		if ( $client->is_configured() ) {
			$data = $client->get_conversions(
				array(
					'limit' => 100,
				)
			);
			if ( is_wp_error( $data ) ) {
				$rows = Snipr_Affiliate_Links_Conversion_Store::rows( 100 );
				if ( $rows ) {
					set_transient( self::CACHE_KEY, $rows, self::CACHE_TTL );
					return $rows;
				}
				return $data;
			}
			$rows = self::normalize_rows( $data );
		}
		$local = Snipr_Affiliate_Links_Conversion_Store::rows( 100 );
		if ( $local ) {
			$seen = array();
			foreach ( $rows as $row ) {
				if ( ! empty( $row['id'] ) ) {
					$seen[ (string) $row['id'] ] = true;
				}
			}
			foreach ( $local as $row ) {
				$key = 'local_' . ( $row['id'] ?? '' );
				if ( isset( $seen[ $key ] ) ) {
					continue;
				}
				$rows[] = $row;
			}
			usort(
				$rows,
				static function ( $a, $b ) {
					return strcmp( (string) ( $b['created_at'] ?? '' ), (string) ( $a['created_at'] ?? '' ) );
				}
			);
		}
		set_transient( self::CACHE_KEY, $rows, self::CACHE_TTL );
		return $rows;
	}

	/**
	 * @param array<string,mixed> $payload
	 * @return array<int,array<string,mixed>>
	 */
	private static function normalize_rows( array $payload ): array {
		$list = array();
		if ( isset( $payload['conversions'] ) && is_array( $payload['conversions'] ) ) {
			$list = $payload['conversions'];
		} elseif ( isset( $payload['items'] ) && is_array( $payload['items'] ) ) {
			$list = $payload['items'];
		} elseif ( array_is_list( $payload ) ) {
			$list = $payload;
		}

		$rows = array();
		foreach ( $list as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$rows[] = array(
				'id'         => (string) ( $item['id'] ?? $item['conversionId'] ?? '' ),
				'created_at' => (string) ( $item['createdAt'] ?? $item['timestamp'] ?? '' ),
				'slug'       => (string) ( $item['slug'] ?? $item['linkSlug'] ?? '' ),
				'title'      => (string) ( $item['title'] ?? $item['linkTitle'] ?? '' ),
				'event'      => (string) ( $item['event'] ?? $item['type'] ?? 'conversion' ),
				'value'      => (string) ( $item['value'] ?? $item['amount'] ?? '' ),
				'currency'   => (string) ( $item['currency'] ?? '' ),
				'source'     => (string) ( $item['source'] ?? '' ),
				'status'     => (string) ( $item['status'] ?? '' ),
			);
		}

		return $rows;
	}
}
