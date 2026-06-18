<?php
/**
 * 7-day sparkline data from Snipr API.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Sparklines {

	/** @return array<string,array{sparkline:array<int,int>,topCountry:?string}> */
	public static function fetch(): array {
		$cached = get_transient( 'snipr_afl_sparklines' );
		if ( is_array( $cached ) ) {
			return $cached;
		}
		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			return array();
		}
		$data = $client->get_sparklines();
		if ( is_wp_error( $data ) ) {
			return array();
		}
		set_transient( 'snipr_afl_sparklines', $data, 15 * MINUTE_IN_SECONDS );
		return is_array( $data ) ? $data : array();
	}

	public static function render_svg( array $points, int $w = 80, int $h = 24 ): string {
		if ( ! $points ) {
			return '';
		}
		$max = max( 1, max( $points ) );
		$n   = count( $points );
		$step = $n > 1 ? $w / ( $n - 1 ) : $w;
		$coords = array();
		foreach ( $points as $i => $v ) {
			$x = (int) round( $i * $step );
			$y = (int) round( $h - ( $v / $max ) * ( $h - 2 ) ) - 1;
			$coords[] = $x . ',' . $y;
		}
		return '<svg width="' . $w . '" height="' . $h . '" class="snipr-afl-sparkline" aria-hidden="true"><polyline fill="none" stroke="#8b5cf6" stroke-width="2" points="' . esc_attr( implode( ' ', $coords ) ) . '"/></svg>';
	}
}
