<?php
/**
 * Uncanny Automator — legacy hooks + native integration loader.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Automator_Integration {

	public static function register(): void {
		require_once SNIPR_AFL_PATH . 'includes/automator/bootstrap.php';
		add_action( 'snipr_affiliate_click', array( self::class, 'on_click' ), 5, 2 );
		add_action( 'snipr_affiliate_link_created', array( self::class, 'on_created' ), 5, 2 );
	}

	public static function on_click( int $link_id, string $source ): void {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		if ( ! $link ) {
			return;
		}
		do_action(
			'snipr_afl_automator_click',
			$link_id,
			array(
				'slug'        => $link->slug,
				'title'       => $link->title,
				'source'      => $source,
				'wp_url'      => Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
				'destination' => $link->destination,
			)
		);
	}

	/**
	 * @param array<string,mixed> $snipr_result
	 */
	public static function on_created( int $link_id, array $snipr_result ): void {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		if ( ! $link ) {
			return;
		}
		do_action(
			'snipr_afl_automator_link_created',
			$link_id,
			array(
				'slug'      => $link->slug,
				'title'     => $link->title,
				'wp_url'    => Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
				'snipr_url' => $snipr_result['snipr_url'] ?? $link->snipr_url,
			)
		);
	}
}
