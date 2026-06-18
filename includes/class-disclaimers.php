<?php
/**
 * Auto-inject affiliate disclaimers for eligible content.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Disclaimers {

	public static function register(): void {
		add_filter( 'the_content', array( self::class, 'filter_content' ), 25 );
	}

	public static function filter_content( string $content ): string {
		if ( is_admin() || ! is_singular() || ! in_the_loop() || ! is_main_query() ) {
			return $content;
		}

		$post_id = get_the_ID();
		if ( ! $post_id || get_post_meta( $post_id, '_snipr_autolink_disabled', true ) ) {
			return $content;
		}

		if ( ! self::is_supported_post_type( (string) get_post_type( $post_id ) ) ) {
			return $content;
		}

		if ( ! self::has_enabled_autolink_rules() ) {
			return $content;
		}

		$text = self::disclaimer_for_post( $content );
		if ( '' === $text ) {
			return $content;
		}

		if ( false !== strpos( $content, 'snipr-afl-disclaimer' ) ) {
			return $content;
		}

		return $content . '<p class="snipr-afl-disclaimer">' . wp_kses_post( $text ) . '</p>';
	}

	private static function disclaimer_for_post( string $content ): string {
		$global = trim( (string) get_option( 'snipr_afl_disclaimer_text', '' ) );
		if ( preg_match_all( '/\/go\/([a-z0-9-]+)/i', $content, $matches ) && ! empty( $matches[1] ) ) {
			foreach ( array_unique( $matches[1] ) as $slug ) {
				$link = Snipr_Affiliate_Links_Link_Repository::get_by_slug( sanitize_title( (string) $slug ) );
				if ( $link && ! empty( $link->disclaimer_text ) ) {
					return trim( (string) $link->disclaimer_text );
				}
			}
		}
		return $global;
	}

	private static function is_supported_post_type( string $post_type ): bool {
		if ( '' === $post_type || ! post_type_exists( $post_type ) ) {
			return false;
		}

		$obj = get_post_type_object( $post_type );
		return (bool) ( $obj && $obj->public );
	}

	private static function has_enabled_autolink_rules(): bool {
		static $has_rules = null;
		if ( null !== $has_rules ) {
			return $has_rules;
		}

		global $wpdb;
		$count = (int) $wpdb->get_var(
			'SELECT COUNT(*) FROM ' . Snipr_Affiliate_Links_Link_Repository::autolink_table() . ' WHERE enabled = 1'
		);
		$has_rules = $count > 0;
		return $has_rules;
	}
}
