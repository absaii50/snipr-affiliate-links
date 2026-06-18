<?php
/**
 * Uncanny Automator bridge.
 *
 * This class exposes stable WordPress hooks so recipes can subscribe to:
 * - Trigger: snipr_affiliate_automator_link_created
 * - Trigger: snipr_affiliate_automator_click
 * - Action:  snipr_affiliate_automator_create_link
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Automator {

	public static function register(): void {
		add_action( 'snipr_affiliate_link_created', array( self::class, 'on_link_created' ), 10, 2 );
		add_action( 'snipr_affiliate_click', array( self::class, 'on_click' ), 10, 2 );
		add_action( 'snipr_affiliate_automator_create_link', array( self::class, 'handle_create_link_action' ), 10, 2 );
	}

	/**
	 * @param array<string,mixed> $snipr_result
	 */
	public static function on_link_created( int $link_id, array $snipr_result ): void {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		$data = array(
			'link_id'     => $link_id,
			'slug'        => $link ? (string) $link->slug : '',
			'title'       => $link ? (string) $link->title : '',
			'destination' => $link ? (string) $link->destination : '',
			'wp_url'      => $link ? Snipr_Affiliate_Links_Link_Repository::wp_url( (string) $link->slug ) : '',
			'snipr_url'   => (string) ( $snipr_result['snipr_url'] ?? '' ),
		);

		do_action( 'snipr_affiliate_automator_link_created', $data );
	}

	public static function on_click( int $link_id, string $source ): void {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		$data = array(
			'link_id'     => $link_id,
			'source'      => $source,
			'slug'        => $link ? (string) $link->slug : '',
			'title'       => $link ? (string) $link->title : '',
			'destination' => $link ? (string) $link->destination : '',
		);

		do_action( 'snipr_affiliate_automator_click', $data );
	}

	/**
	 * Action handler for recipes that call:
	 * do_action( 'snipr_affiliate_automator_create_link', $input, $context ).
	 *
	 * @param mixed               $input
	 * @param mixed               $context
	 */
	public static function handle_create_link_action( $input, $context = null ): void {
		$payload = is_array( $input ) ? $input : array();
		$result  = Snipr_Affiliate_Links_Sync_Service::create( $payload );
		/**
		 * Fire result hook for downstream recipe steps.
		 *
		 * @param array<string,mixed> $result
		 * @param mixed               $context
		 * @param array<string,mixed> $input
		 */
		do_action( 'snipr_affiliate_automator_create_link_result', $result, $context, $payload );
	}
}
