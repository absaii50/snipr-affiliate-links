<?php
/**
 * WP REST API for headless / integrations.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Rest_Controller {

	public static function register(): void {
		add_action( 'rest_api_init', array( self::class, 'routes' ) );
	}

	public static function routes(): void {
		register_rest_route(
			'snipr/v1',
			'/links',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'list_links' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( self::class, 'create_link' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
			)
		);

		if ( self::can_view_public() ) {
			register_rest_route(
				'snipr/v1',
				'/links/public',
				array(
					array(
						'methods'             => 'GET',
						'callback'            => array( self::class, 'list_public_links' ),
						'permission_callback' => '__return_true',
					),
				)
			);
		}

		register_rest_route(
			'snipr/v1',
			'/links/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'get_link' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( self::class, 'update_link' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( self::class, 'delete_link' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
			)
		);
		register_rest_route(
			'snipr/v1',
			'/links/(?P<id>\d+)/rules',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( self::class, 'get_rules' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( self::class, 'put_rules' ),
					'permission_callback' => array( self::class, 'can_edit' ),
				),
			)
		);
	}

	public static function get_rules( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $request['id'] );
		if ( ! $link ) {
			return new WP_Error( 'not_found', __( 'Link not found.', 'snipr-affiliate-links' ), array( 'status' => 404 ) );
		}
		return new WP_REST_Response( Snipr_Affiliate_Links_Rules_Service::get_local( (int) $link->id ) );
	}

	public static function put_rules( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $request['id'] );
		if ( ! $link ) {
			return new WP_Error( 'not_found', __( 'Link not found.', 'snipr-affiliate-links' ), array( 'status' => 404 ) );
		}
		$rules = $request->get_param( 'rules' );
		if ( ! is_array( $rules ) ) {
			return new WP_Error( 'invalid_rules', __( 'Rules must be an array.', 'snipr-affiliate-links' ), array( 'status' => 400 ) );
		}
		Snipr_Affiliate_Links_Rules_Service::save_local( (int) $link->id, $rules );
		if ( ! empty( $link->snipr_link_id ) ) {
			Snipr_Affiliate_Links_Rules_Service::push_to_snipr( (string) $link->snipr_link_id, $rules );
		}
		return new WP_REST_Response( $rules );
	}

	public static function can_edit(): bool {
		return current_user_can( 'edit_posts' );
	}

	private static function can_view_public(): bool {
		return (bool) apply_filters( 'snipr_affiliate_rest_public_enabled', (bool) get_option( 'snipr_afl_rest_public_enabled', false ) );
	}

	public static function list_links( WP_REST_Request $request ): WP_REST_Response {
		$links = Snipr_Affiliate_Links_Link_Repository::query(
			array(
				'search'   => $request->get_param( 'search' ),
				'category' => $request->get_param( 'category' ),
				'tags'     => $request->get_param( 'tags' ),
				'per_page' => (int) ( $request->get_param( 'per_page' ) ?: 50 ),
			)
		);
		return new WP_REST_Response( array_map( array( self::class, 'format' ), $links ) );
	}

	public static function list_public_links( WP_REST_Request $request ): WP_REST_Response {
		$links = Snipr_Affiliate_Links_Link_Repository::query(
			array(
				'search'   => $request->get_param( 'search' ),
				'category' => $request->get_param( 'category' ),
				'tags'     => $request->get_param( 'tags' ),
				'enabled'  => 1,
				'per_page' => (int) ( $request->get_param( 'per_page' ) ?: 50 ),
			)
		);
		return new WP_REST_Response(
			array_map(
				static function ( object $link ): array {
					return array(
						'id'          => (int) $link->id,
						'slug'        => $link->slug,
						'title'       => $link->title,
						'wp_url'      => Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
						'category'    => $link->category ?? '',
						'tags'        => $link->tags ?? '',
						'destination' => $link->destination,
					);
				},
				$links
			)
		);
	}

	public static function get_link( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $request['id'] );
		if ( ! $link ) {
			return new WP_Error( 'not_found', __( 'Link not found.', 'snipr-affiliate-links' ), array( 'status' => 404 ) );
		}
		return new WP_REST_Response( self::format( $link ) );
	}

	public static function create_link( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$input  = $request->get_json_params() ?: $request->get_params();
		$result = Snipr_Affiliate_Links_Sync_Service::create( is_array( $input ) ? $input : array() );
		if ( ! $result['ok'] ) {
			return new WP_Error( 'create_failed', $result['message'] ?? 'error', array( 'status' => 400 ) );
		}
		$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $result['id'] );
		return new WP_REST_Response( self::format( $link ), 201 );
	}

	public static function update_link( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$input  = $request->get_json_params() ?: $request->get_params();
		$result = Snipr_Affiliate_Links_Sync_Service::update( (int) $request['id'], is_array( $input ) ? $input : array() );
		if ( ! $result['ok'] ) {
			return new WP_Error( 'update_failed', $result['message'] ?? 'error', array( 'status' => 400 ) );
		}
		$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $request['id'] );
		if ( ! $link ) {
			return new WP_Error( 'not_found', __( 'Link not found.', 'snipr-affiliate-links' ), array( 'status' => 404 ) );
		}
		return new WP_REST_Response( self::format( $link ) );
	}

	public static function delete_link( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$result = Snipr_Affiliate_Links_Sync_Service::delete( (int) $request['id'] );
		if ( ! $result['ok'] ) {
			return new WP_Error( 'delete_failed', $result['message'] ?? 'error', array( 'status' => 400 ) );
		}
		return new WP_REST_Response( array( 'deleted' => true ) );
	}

	/** @return array<string,mixed> */
	private static function format( object $link ): array {
		return array(
			'id'              => (int) $link->id,
			'slug'            => $link->slug,
			'title'           => $link->title,
			'destination'     => $link->destination,
			'wp_url'          => Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
			'snipr_url'       => $link->snipr_url,
			'category'        => $link->category ?? '',
			'tags'            => $link->tags ?? '',
			'folder_id'       => isset( $link->folder_id ) ? (int) $link->folder_id : null,
			'wp_clicks'       => (int) $link->wp_clicks,
			'snipr_clicks'    => (int) $link->snipr_clicks,
			'sync_status'     => $link->sync_status,
			'enabled'         => (bool) $link->enabled,
			'has_password'    => ! empty( $link->password_hash ),
			'ios_deep_link'   => $link->ios_deep_link ?? '',
			'android_deep_link' => $link->android_deep_link ?? '',
			'webhook_url'     => $link->webhook_url ?? '',
			'notify_email'    => $link->notify_email ?? '',
			'redirect_type'   => $link->redirect_type ?? '302',
			'wp_redirect_mode'=> $link->wp_redirect_mode ?? 'http',
			'expires_at'      => $link->expires_at ?? null,
			'fallback_url'    => $link->fallback_url ?? null,
		);
	}
}
