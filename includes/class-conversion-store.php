<?php
/**
 * Local conversion records (Stripe webhooks + manual).
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Conversion_Store {

	public static function table(): string {
		global $wpdb;
		return $wpdb->prefix . 'snipr_conversions';
	}

	/**
	 * @param array<string,mixed> $data
	 */
	public static function record( array $data ): int {
		global $wpdb;
		$external = sanitize_text_field( (string) ( $data['external_id'] ?? '' ) );
		if ( $external && self::exists_external( $external ) ) {
			return 0;
		}
		$wpdb->insert(
			self::table(),
			array(
				'link_id'     => max( 0, (int) ( $data['link_id'] ?? 0 ) ),
				'external_id' => $external,
				'event'       => sanitize_key( (string) ( $data['event'] ?? 'conversion' ) ),
				'amount'      => sanitize_text_field( (string) ( $data['amount'] ?? '' ) ),
				'currency'    => strtoupper( sanitize_text_field( (string) ( $data['currency'] ?? '' ) ) ),
				'source'      => sanitize_key( (string) ( $data['source'] ?? 'stripe' ) ),
				'status'      => sanitize_key( (string) ( $data['status'] ?? 'completed' ) ),
				'payload_json'=> wp_json_encode( $data['payload'] ?? array() ),
				'created_at'  => current_time( 'mysql' ),
			)
		);
		delete_transient( 'snipr_afl_conversions_cache' );
		do_action( 'snipr_affiliate_conversion', (int) $wpdb->insert_id, $data );
		return (int) $wpdb->insert_id;
	}

	public static function exists_external( string $external_id ): bool {
		global $wpdb;
		return (bool) $wpdb->get_var(
			$wpdb->prepare( 'SELECT id FROM ' . self::table() . ' WHERE external_id = %s LIMIT 1', $external_id )
		);
	}

	/** @return array<int,array<string,mixed>> */
	public static function rows( int $limit = 100 ): array {
		global $wpdb;
		$results = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT c.*, l.slug, l.title FROM ' . self::table() . ' c
				LEFT JOIN ' . Snipr_Affiliate_Links_Link_Repository::table_name() . ' l ON l.id = c.link_id
				ORDER BY c.created_at DESC LIMIT %d',
				$limit
			),
			ARRAY_A
		);
		$rows = array();
		foreach ( $results ?: array() as $item ) {
			$rows[] = array(
				'id'         => (string) ( $item['id'] ?? '' ),
				'created_at' => (string) ( $item['created_at'] ?? '' ),
				'slug'       => (string) ( $item['slug'] ?? '' ),
				'title'      => (string) ( $item['title'] ?? '' ),
				'event'      => (string) ( $item['event'] ?? 'conversion' ),
				'value'      => (string) ( $item['amount'] ?? '' ),
				'currency'   => (string) ( $item['currency'] ?? '' ),
				'source'     => (string) ( $item['source'] ?? 'local' ),
				'status'     => (string) ( $item['status'] ?? '' ),
			);
		}
		return $rows;
	}
}
