<?php
/**
 * Local link storage (WordPress DB).
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Link_Repository {

	public static function table_name(): string {
		global $wpdb;
		return $wpdb->prefix . 'snipr_links';
	}

	public static function autolink_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'snipr_autolink_rules';
	}

	public static function categories_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'snipr_link_categories';
	}

	public static function create_tables(): void {
		Snipr_Affiliate_Links_Installer::create_tables();
	}

	/**
	 * @return object|null
	 */
	public static function get_by_slug( string $slug ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE slug = %s LIMIT 1', $slug )
		);
	}

	/**
	 * @return object|null
	 */
	public static function get( int $id ) {
		global $wpdb;
		return $wpdb->get_row(
			$wpdb->prepare( 'SELECT * FROM ' . self::table_name() . ' WHERE id = %d LIMIT 1', $id )
		);
	}

	/**
	 * @param array<string,mixed> $args
	 * @return array<int,object>
	 */
	public static function query( array $args = array() ): array {
		global $wpdb;
		$table = self::table_name();
		$where = array( '1=1' );
		$vals  = array();

		if ( ! empty( $args['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(slug LIKE %s OR title LIKE %s OR destination LIKE %s)';
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
		}
		if ( ! empty( $args['category'] ) ) {
			$where[] = 'category = %s';
			$vals[]  = $args['category'];
		}
		if ( ! empty( $args['tags'] ) ) {
			$tags = self::normalize_tags( $args['tags'] );
			if ( $tags ) {
				$clauses = array();
				foreach ( $tags as $tag ) {
					$clauses[] = 'FIND_IN_SET(%s, LOWER(REPLACE(tags, " ", ""))) > 0';
					$vals[]    = $tag;
				}
				$where[] = '(' . implode( ' OR ', $clauses ) . ')';
			}
		}
		if ( isset( $args['enabled'] ) && $args['enabled'] !== '' ) {
			$where[] = 'enabled = %d';
			$vals[]  = (int) $args['enabled'];
		}
		if ( ! empty( $args['sync_status'] ) ) {
			$where[] = 'sync_status = %s';
			$vals[]  = $args['sync_status'];
		}
		if ( ! empty( $args['folder_id'] ) ) {
			$where[] = 'folder_id = %d';
			$vals[]  = (int) $args['folder_id'];
		}

		$order = 'created_at DESC';
		if ( ! empty( $args['orderby'] ) ) {
			$allowed = array( 'created_at', 'wp_clicks', 'snipr_clicks', 'slug', 'title' );
			$col     = in_array( $args['orderby'], $allowed, true ) ? $args['orderby'] : 'created_at';
			$dir     = ( ! empty( $args['order'] ) && 'asc' === strtolower( $args['order'] ) ) ? 'ASC' : 'DESC';
			$order   = $col . ' ' . $dir;
		}

		$limit = '';
		if ( ! empty( $args['per_page'] ) ) {
			$offset = max( 0, (int) ( $args['offset'] ?? 0 ) );
			$limit  = $wpdb->prepare( ' LIMIT %d OFFSET %d', (int) $args['per_page'], $offset );
		}

		$sql = "SELECT * FROM {$table} WHERE " . implode( ' AND ', $where ) . " ORDER BY {$order}{$limit}";
		if ( $vals ) {
			$sql = $wpdb->prepare( $sql, ...$vals );
		}
		$rows = $wpdb->get_results( $sql );
		return $rows ?: array();
	}

	/**
	 * @param array<string,mixed> $args
	 */
	public static function count( array $args = array() ): int {
		global $wpdb;
		$table = self::table_name();
		$where = array( '1=1' );
		$vals  = array();

		if ( ! empty( $args['search'] ) ) {
			$like    = '%' . $wpdb->esc_like( $args['search'] ) . '%';
			$where[] = '(slug LIKE %s OR title LIKE %s OR destination LIKE %s)';
			$vals[]  = $like;
			$vals[]  = $like;
			$vals[]  = $like;
		}
		if ( ! empty( $args['category'] ) ) {
			$where[] = 'category = %s';
			$vals[]  = $args['category'];
		}
		if ( ! empty( $args['tags'] ) ) {
			$tags = self::normalize_tags( $args['tags'] );
			if ( $tags ) {
				$clauses = array();
				foreach ( $tags as $tag ) {
					$clauses[] = 'FIND_IN_SET(%s, LOWER(REPLACE(tags, " ", ""))) > 0';
					$vals[]    = $tag;
				}
				$where[] = '(' . implode( ' OR ', $clauses ) . ')';
			}
		}
		if ( isset( $args['enabled'] ) && $args['enabled'] !== '' ) {
			$where[] = 'enabled = %d';
			$vals[]  = (int) $args['enabled'];
		}
		if ( ! empty( $args['sync_status'] ) ) {
			$where[] = 'sync_status = %s';
			$vals[]  = $args['sync_status'];
		}
		if ( ! empty( $args['folder_id'] ) ) {
			$where[] = 'folder_id = %d';
			$vals[]  = (int) $args['folder_id'];
		}

		$sql = "SELECT COUNT(*) FROM {$table} WHERE " . implode( ' AND ', $where );
		if ( $vals ) {
			$sql = $wpdb->prepare( $sql, ...$vals );
		}
		return (int) $wpdb->get_var( $sql );
	}

	/**
	 * @param mixed $raw_tags
	 * @return array<int,string>
	 */
	private static function normalize_tags( $raw_tags ): array {
		if ( is_array( $raw_tags ) ) {
			$tags = $raw_tags;
		} else {
			$tags = explode( ',', (string) $raw_tags );
		}

		$normalized = array();
		foreach ( $tags as $tag ) {
			$value = strtolower( str_replace( ' ', '', trim( sanitize_text_field( (string) $tag ) ) ) );
			if ( '' !== $value ) {
				$normalized[] = $value;
			}
		}
		return array_values( array_unique( $normalized ) );
	}

	/**
	 * @return array<int,object>
	 */
	public static function all(): array {
		return self::query();
	}

	/**
	 * @return array{total_links:int,total_wp_clicks:int,total_snipr_clicks:int,synced:int,pending:int,errors:int}
	 */
	public static function dashboard_stats(): array {
		global $wpdb;
		$t = self::table_name();
		$row = $wpdb->get_row(
			"SELECT
				COUNT(*) AS total_links,
				COALESCE(SUM(wp_clicks),0) AS total_wp_clicks,
				COALESCE(SUM(snipr_clicks),0) AS total_snipr_clicks,
				SUM(CASE WHEN sync_status='synced' THEN 1 ELSE 0 END) AS synced,
				SUM(CASE WHEN sync_status='pending' THEN 1 ELSE 0 END) AS pending,
				SUM(CASE WHEN sync_status='error' THEN 1 ELSE 0 END) AS errors
			FROM {$t}",
			ARRAY_A
		);
		return array(
			'total_links'        => (int) ( $row['total_links'] ?? 0 ),
			'total_wp_clicks'    => (int) ( $row['total_wp_clicks'] ?? 0 ),
			'total_snipr_clicks' => (int) ( $row['total_snipr_clicks'] ?? 0 ),
			'synced'             => (int) ( $row['synced'] ?? 0 ),
			'pending'            => (int) ( $row['pending'] ?? 0 ),
			'errors'             => (int) ( $row['errors'] ?? 0 ),
		);
	}

	/**
	 * @param array<string,mixed> $data
	 */
	public static function insert( array $data ): int {
		global $wpdb;
		$now = current_time( 'mysql' );
		$wpdb->insert(
			self::table_name(),
			array_merge(
				array(
					'created_at' => $now,
					'updated_at' => $now,
				),
				$data
			)
		);
		return (int) $wpdb->insert_id;
	}

	/**
	 * @param array<string,mixed> $data
	 */
	public static function update( int $id, array $data ): bool {
		global $wpdb;
		$data['updated_at'] = current_time( 'mysql' );
		return false !== $wpdb->update( self::table_name(), $data, array( 'id' => $id ) );
	}

	public static function delete( int $id ): bool {
		global $wpdb;
		$wpdb->delete( self::autolink_table(), array( 'link_id' => $id ) );
		return false !== $wpdb->delete( self::table_name(), array( 'id' => $id ) );
	}

	public static function duplicate( int $id ): ?int {
		$link = self::get( $id );
		if ( ! $link ) {
			return null;
		}
		$base = $link->slug . '-copy';
		$slug = $base;
		$i    = 1;
		while ( self::get_by_slug( $slug ) ) {
			$slug = $base . '-' . $i;
			++$i;
		}
		return self::insert(
			array(
				'slug'           => $slug,
				'destination'    => $link->destination,
				'title'          => $link->title ? $link->title . ' (Copy)' : '',
				'category'       => $link->category ?? '',
				'notes'          => $link->notes ?? '',
				'utm_source'     => $link->utm_source ?? '',
				'utm_medium'     => $link->utm_medium ?? '',
				'utm_campaign'   => $link->utm_campaign ?? '',
				'is_cloaked'     => (int) $link->is_cloaked,
				'uncloak_amazon' => (int) $link->uncloak_amazon,
				'nofollow'       => (int) ( $link->nofollow ?? 1 ),
				'new_tab'        => (int) ( $link->new_tab ?? 0 ),
				'enabled'        => (int) $link->enabled,
				'redirect_type'  => $link->redirect_type ?? '302',
				'tags'           => $link->tags ?? '',
				'fallback_url'   => $link->fallback_url ?? null,
				'wp_redirect_mode' => $link->wp_redirect_mode ?? 'http',
				'forward_params' => (int) ( $link->forward_params ?? 1 ),
				'bot_filter'     => (int) ( $link->bot_filter ?? 1 ),
				'cloak_mode'     => $link->cloak_mode ?? 'default',
				'hide_referrer'  => (int) ( $link->hide_referrer ?? 0 ),
				'ga4_id'         => $link->ga4_id ?? '',
				'gtm_id'         => $link->gtm_id ?? '',
				'og_title'       => $link->og_title ?? '',
				'og_image'       => $link->og_image ?? null,
				'snipr_rules_json' => $link->snipr_rules_json ?? null,
				'link_type'      => $link->link_type ?? 'affiliate',
				'product_image'  => $link->product_image ?? null,
				'product_price'  => $link->product_price ?? '',
				'product_description' => $link->product_description ?? '',
				'product_button_text' => $link->product_button_text ?? '',
				'product_box_style' => $link->product_box_style ?? 'card',
				'sync_status'    => 'pending',
			)
		);
	}

	public static function increment_wp_clicks( int $id ): void {
		global $wpdb;
		$wpdb->query(
			$wpdb->prepare(
				'UPDATE ' . self::table_name() . ' SET wp_clicks = wp_clicks + 1, updated_at = %s WHERE id = %d',
				current_time( 'mysql' ),
				$id
			)
		);
	}

	public static function wp_url( string $slug ): string {
		$custom = trim( (string) get_option( 'snipr_afl_custom_base_url', '' ) );
		if ( $custom ) {
			return trailingslashit( untrailingslashit( $custom ) ) . rawurlencode( $slug );
		}
		$prefix = trim( (string) get_option( 'snipr_afl_url_prefix', 'go' ), '/' );
		return home_url( '/' . $prefix . '/' . rawurlencode( $slug ) );
	}

	/**
	 * Append UTM parameters when configured.
	 */
	public static function destination_with_utm( object $link ): string {
		$url = (string) $link->destination;
		$utm = array_filter(
			array(
				'utm_source'   => $link->utm_source ?? '',
				'utm_medium'   => $link->utm_medium ?? '',
				'utm_campaign' => $link->utm_campaign ?? '',
			)
		);
		if ( ! $utm ) {
			$defaults = array_filter(
				array(
					'utm_source'   => (string) get_option( 'snipr_afl_default_utm_source', '' ),
					'utm_medium'   => (string) get_option( 'snipr_afl_default_utm_medium', 'affiliate' ),
					'utm_campaign' => (string) get_option( 'snipr_afl_default_utm_campaign', '' ),
				)
			);
			$utm = $defaults;
		}
		if ( ! $utm ) {
			return $url;
		}
		return add_query_arg( $utm, $url );
	}

	/** @return array<int,object> */
	public static function categories(): array {
		global $wpdb;
		$rows = $wpdb->get_results( 'SELECT * FROM ' . self::categories_table() . ' ORDER BY name ASC' );
		return $rows ?: array();
	}

	public static function upsert_category( string $name ): string {
		global $wpdb;
		$slug = sanitize_title( $name );
		$existing = $wpdb->get_var(
			$wpdb->prepare( 'SELECT slug FROM ' . self::categories_table() . ' WHERE slug = %s', $slug )
		);
		if ( ! $existing ) {
			$wpdb->insert(
				self::categories_table(),
				array(
					'name'       => $name,
					'slug'       => $slug,
					'created_at' => current_time( 'mysql' ),
				)
			);
		}
		return $slug;
	}
}
