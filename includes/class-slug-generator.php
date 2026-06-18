<?php
/**
 * PrettyLinks-style random slug generation (3–4 chars).
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Slug_Generator {

	public static function random( int $length = 0 ): string {
		if ( $length <= 0 ) {
			$length = wp_rand( 3, 4 );
		}
		$chars = 'abcdefghijklmnopqrstuvwxyz0123456789';
		$slug  = '';
		for ( $i = 0; $i < $length; $i++ ) {
			$slug .= $chars[ wp_rand( 0, strlen( $chars ) - 1 ) ];
		}
		if ( Snipr_Affiliate_Links_Link_Repository::get_by_slug( $slug ) ) {
			return self::random( $length );
		}
		return $slug;
	}
}
