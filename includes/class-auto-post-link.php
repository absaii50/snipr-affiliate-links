<?php
/**
 * Auto-create pretty link when a post/page is published — PrettyLinks Pro.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Auto_Post_Link {

	public static function register(): void {
		if ( ! get_option( 'snipr_afl_auto_post_links', '0' ) ) {
			return;
		}

		foreach ( self::enabled_post_types() as $post_type ) {
			add_action( 'publish_' . $post_type, array( self::class, 'maybe_create' ), 20, 2 );
		}
	}

	public static function maybe_create( int $post_id, WP_Post $post ): void {
		if (
			wp_is_post_revision( $post_id ) ||
			get_post_meta( $post_id, '_snipr_afl_auto_link_id', true ) ||
			! in_array( $post->post_type, self::enabled_post_types(), true )
		) {
			return;
		}
		$slug = sanitize_title( $post->post_name ?: $post->post_title );
		if ( ! $slug || Snipr_Affiliate_Links_Link_Repository::get_by_slug( $slug ) ) {
			$slug = Snipr_Affiliate_Links_Slug_Generator::random();
		}
		$result = Snipr_Affiliate_Links_Sync_Service::create(
			array(
				'slug'        => $slug,
				'destination' => get_permalink( $post_id ),
				'title'       => $post->post_title,
				'category'    => 'posts',
				'redirect_type' => '302',
			)
		);
		if ( $result['ok'] && ! empty( $result['id'] ) ) {
			update_post_meta( $post_id, '_snipr_afl_auto_link_id', (int) $result['id'] );
		}
	}

	/** @return array<int,string> */
	private static function enabled_post_types(): array {
		$raw = get_option( 'snipr_afl_auto_post_cpts', array( 'post', 'page' ) );
		$list = is_array( $raw ) ? $raw : array( 'post', 'page' );
		$list = array_map( 'sanitize_key', $list );
		$list = array_filter( $list, 'post_type_exists' );
		$list = array_values( array_unique( $list ) );
		return $list ?: array( 'post', 'page' );
	}
}
