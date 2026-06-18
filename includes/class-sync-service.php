<?php
/**
 * Sync links between WordPress and Snipr — dual URL model.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Sync_Service {

	/**
	 * @param array<string,mixed> $input
	 * @return array{ok:bool,id?:int,message?:string,wp_url?:string,snipr_url?:string}
	 */
	public static function create( array $input ): array {
		$destination = esc_url_raw( $input['destination'] ?? '' );
		$title       = sanitize_text_field( $input['title'] ?? '' );
		$slug        = sanitize_title( $input['slug'] ?? '' );
		$link_type   = sanitize_key( $input['link_type'] ?? Snipr_Affiliate_Links_PrettyPay::LINK_TYPE_AFFILIATE );
		$embed_mode  = sanitize_key( $input['stripe_embed_mode'] ?? 'link' );

		if ( ! $destination && ! ( Snipr_Affiliate_Links_PrettyPay::LINK_TYPE_PAYMENT === $link_type && Snipr_Affiliate_Links_PrettyPay::EMBED_MODE_CHECKOUT === Snipr_Affiliate_Links_PrettyPay::normalize_embed_mode( $embed_mode ) ) ) {
			return array( 'ok' => false, 'message' => __( 'Destination URL is required.', 'snipr-affiliate-links' ) );
		}
		if ( ! Snipr_Affiliate_Links_PrettyPay::validate_destination( $link_type, $destination, $embed_mode ) ) {
			return array( 'ok' => false, 'message' => __( 'PrettyPay links require a valid Stripe Payment Link URL (buy.stripe.com or checkout.stripe.com), or enable Checkout Session with a Stripe secret key.', 'snipr-affiliate-links' ) );
		}
		if ( ! $slug ) {
			$slug = Snipr_Affiliate_Links_Slug_Generator::random();
		}

		if ( Snipr_Affiliate_Links_Link_Repository::get_by_slug( $slug ) ) {
			return array( 'ok' => false, 'message' => __( 'This slug is already in use on your site.', 'snipr-affiliate-links' ) );
		}

		$category = '';
		if ( ! empty( $input['category'] ) ) {
			$category = Snipr_Affiliate_Links_Link_Repository::upsert_category( sanitize_text_field( $input['category'] ) );
		}

		$local_id = Snipr_Affiliate_Links_Link_Repository::insert(
			self::normalize_row( $input, array(
				'slug'        => $slug,
				'destination' => $destination,
				'title'       => $title,
				'category'    => $category,
				'link_type'   => in_array( $link_type, array( 'affiliate', 'payment' ), true ) ? $link_type : 'affiliate',
				'sync_status' => 'pending',
			) )
		);

		if ( ! empty( $input['snipr_rules'] ) && is_array( $input['snipr_rules'] ) ) {
			Snipr_Affiliate_Links_Rules_Service::save_local( $local_id, $input['snipr_rules'] );
		}

		if ( ! empty( $input['link_password'] ) ) {
			self::$pending_passwords[ $local_id ] = (string) $input['link_password'];
		}

		$snipr = self::push_to_snipr( $local_id );
		do_action( 'snipr_affiliate_link_created', $local_id, $snipr );

		return array(
			'ok'        => true,
			'id'        => $local_id,
			'wp_url'    => Snipr_Affiliate_Links_Link_Repository::wp_url( $slug ),
			'snipr_url' => $snipr['snipr_url'] ?? null,
			'message'   => $snipr['ok']
				? __( 'Link published on WordPress and Snipr.', 'snipr-affiliate-links' )
				: ( $snipr['message'] ?? __( 'Saved locally; Snipr sync pending.', 'snipr-affiliate-links' ) ),
		);
	}

	/**
	 * @param array<string,mixed> $input
	 * @return array{ok:bool,message?:string,wp_url?:string,snipr_url?:string}
	 */
	public static function update( int $local_id, array $input ): array {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $local_id );
		if ( ! $link ) {
			return array( 'ok' => false, 'message' => __( 'Link not found.', 'snipr-affiliate-links' ) );
		}

		$row = self::normalize_row( $input, array() );
		if ( isset( $input['destination'] ) ) {
			$dest = esc_url_raw( $input['destination'] );
			$type = $input['link_type'] ?? ( $link->link_type ?? 'affiliate' );
			$embed = $input['stripe_embed_mode'] ?? ( $link->stripe_embed_mode ?? 'link' );
			if ( ! Snipr_Affiliate_Links_PrettyPay::validate_destination( (string) $type, $dest, (string) $embed ) ) {
				return array( 'ok' => false, 'message' => __( 'Invalid destination for link type.', 'snipr-affiliate-links' ) );
			}
			$row['destination'] = $dest;
		}
		if ( isset( $input['title'] ) ) {
			$row['title'] = sanitize_text_field( $input['title'] );
		}
		if ( ! empty( $input['category'] ) ) {
			$row['category'] = Snipr_Affiliate_Links_Link_Repository::upsert_category( sanitize_text_field( $input['category'] ) );
		}
		if ( array_key_exists( 'enabled', $input ) ) {
			$row['enabled'] = ! empty( $input['enabled'] ) ? 1 : 0;
		}

		if ( $row ) {
			Snipr_Affiliate_Links_Link_Repository::update( $local_id, $row );
		}

		if ( isset( $input['snipr_rules'] ) && is_array( $input['snipr_rules'] ) ) {
			Snipr_Affiliate_Links_Rules_Service::save_local( $local_id, $input['snipr_rules'] );
		}

		if ( ! empty( $input['link_password'] ) ) {
			self::$pending_passwords[ $local_id ] = (string) $input['link_password'];
		}

		$snipr = self::push_to_snipr( $local_id );
		if ( ! $snipr['ok'] ) {
			return array( 'ok' => false, 'message' => $snipr['message'] ?? __( 'Sync failed.', 'snipr-affiliate-links' ) );
		}

		do_action( 'snipr_affiliate_link_updated', $local_id );
		$link = Snipr_Affiliate_Links_Link_Repository::get( $local_id );

		return array(
			'ok'        => true,
			'wp_url'    => Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
			'snipr_url' => $link->snipr_url,
			'message'   => __( 'Link updated.', 'snipr-affiliate-links' ),
		);
	}

	public static function delete( int $local_id ): array {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $local_id );
		if ( ! $link ) {
			return array( 'ok' => false, 'message' => __( 'Link not found.', 'snipr-affiliate-links' ) );
		}
		if ( ! empty( $link->snipr_link_id ) ) {
			$client = new Snipr_Affiliate_Links_Api_Client();
			if ( $client->is_configured() ) {
				$client->delete_link( $link->snipr_link_id );
			}
		}
		Snipr_Affiliate_Links_Link_Repository::delete( $local_id );
		do_action( 'snipr_affiliate_link_deleted', $local_id );
		return array( 'ok' => true, 'message' => __( 'Link removed from WordPress and Snipr.', 'snipr-affiliate-links' ) );
	}

	public static function duplicate( int $local_id ): array {
		$new_id = Snipr_Affiliate_Links_Link_Repository::duplicate( $local_id );
		if ( ! $new_id ) {
			return array( 'ok' => false, 'message' => __( 'Could not duplicate.', 'snipr-affiliate-links' ) );
		}
		$snipr = self::push_to_snipr( $new_id );
		$link  = Snipr_Affiliate_Links_Link_Repository::get( $new_id );
		return array(
			'ok'        => true,
			'id'        => $new_id,
			'wp_url'    => Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
			'snipr_url' => $snipr['snipr_url'] ?? null,
			'message'   => __( 'Link duplicated.', 'snipr-affiliate-links' ),
		);
	}

	/** @return array{ok:bool,snipr_url?:string,message?:string} */
	/** @return array{ok:bool,snipr_url?:string,message?:string} */
	public static function sync_link( int $local_id ): array {
		return self::push_to_snipr( $local_id );
	}

	public static function resync( int $local_id ): array {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $local_id );
		if ( ! $link ) {
			return array( 'ok' => false, 'message' => __( 'Link not found.', 'snipr-affiliate-links' ) );
		}
		return self::push_to_snipr( $local_id );
	}

	public static function resync_all(): array {
		$ok   = 0;
		$fail = 0;
		foreach ( Snipr_Affiliate_Links_Link_Repository::all() as $link ) {
			if ( 'synced' === $link->sync_status && $link->snipr_link_id ) {
				continue;
			}
			$r = self::push_to_snipr( (int) $link->id );
			if ( $r['ok'] ) {
				++$ok;
			} else {
				++$fail;
			}
		}
		return array(
			'ok'      => true,
			'synced'  => $ok,
			'failed'  => $fail,
			'message' => sprintf(
				__( 'Bulk sync complete: %1$d synced, %2$d failed.', 'snipr-affiliate-links' ),
				$ok,
				$fail
			),
		);
	}

	/** @return array{ok:bool,snipr_url?:string,message?:string} */
	private static function push_to_snipr( int $local_id ): array {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $local_id );
		if ( ! $link ) {
			return array( 'ok' => false, 'message' => __( 'Link not found.', 'snipr-affiliate-links' ) );
		}

		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			Snipr_Affiliate_Links_Link_Repository::update( $local_id, array( 'sync_status' => 'error', 'sync_error' => 'API key not configured' ) );
			return array( 'ok' => false, 'message' => __( 'Add your Snipr API key in Settings.', 'snipr-affiliate-links' ) );
		}

		$payload = self::build_snipr_payload( $link, $local_id );

		if ( $link->snipr_link_id ) {
			$result = $client->update_link( $link->snipr_link_id, $payload );
		} else {
			$result = $client->create_link( $payload );
		}

		if ( is_wp_error( $result ) ) {
			Snipr_Affiliate_Links_Link_Repository::update( $local_id, array( 'sync_status' => 'error', 'sync_error' => $result->get_error_message() ) );
			return array( 'ok' => false, 'message' => $result->get_error_message() );
		}

		$snipr_id  = (string) ( $result['id'] ?? $link->snipr_link_id );
		$snipr_url = (string) ( $result['shortUrl'] ?? 'https://snipr.sh/r/' . $link->slug );
		Snipr_Affiliate_Links_Link_Repository::update(
			$local_id,
			array(
				'snipr_link_id'  => $snipr_id,
				'snipr_url'      => $snipr_url,
				'sync_status'    => 'synced',
				'sync_error'     => null,
				'last_synced_at' => current_time( 'mysql' ),
			)
		);

		$rules = Snipr_Affiliate_Links_Rules_Service::get_local( $local_id );
		if ( $snipr_id && $rules ) {
			$rules_result = Snipr_Affiliate_Links_Rules_Service::push_to_snipr( $snipr_id, $rules );
			if ( is_wp_error( $rules_result ) ) {
				Snipr_Affiliate_Links_Link_Repository::update( $local_id, array( 'sync_error' => $rules_result->get_error_message() ) );
			}
		}

		do_action( 'snipr_affiliate_link_synced', $local_id, $result );
		unset( self::$pending_passwords[ $local_id ] );
		return array( 'ok' => true, 'snipr_url' => $snipr_url );
	}

	/** @return array<string,mixed> */
	private static function build_snipr_payload( object $link, int $local_id ): array {
		$payload = array(
			'slug'           => $link->slug,
			'destinationUrl' => Snipr_Affiliate_Links_Link_Repository::destination_with_utm( $link ),
			'title'          => $link->title ?: null,
			'isCloaked'      => (bool) $link->is_cloaked,
			'enabled'        => (bool) $link->enabled,
			'note'           => 'wp_link_id:' . $local_id,
		);

		if ( ! empty( $link->hide_referrer ) ) {
			$payload['hideReferrer'] = true;
		}
		if ( isset( $link->forward_params ) ) {
			$payload['propagateUtm'] = (bool) $link->forward_params;
		}
		if ( ! empty( $link->ga4_id ) && preg_match( '/^G-[A-Z0-9]+$/i', $link->ga4_id ) ) {
			$payload['ga4Id'] = $link->ga4_id;
		}
		if ( ! empty( $link->gtm_id ) && preg_match( '/^GTM-[A-Z0-9]+$/i', $link->gtm_id ) ) {
			$payload['gtmId'] = $link->gtm_id;
		}
		if ( ! empty( $link->fallback_url ) ) {
			$payload['fallbackUrl'] = $link->fallback_url;
		}
		if ( ! empty( $link->expires_at ) ) {
			$payload['expiresAt'] = gmdate( 'c', strtotime( $link->expires_at ) );
		}
		$og_title = $link->og_title ?? $link->title ?? '';
		if ( $og_title ) {
			$payload['ogTitle'] = substr( (string) $og_title, 0, 120 );
		}
		$og_image = $link->og_image ?? $link->product_image ?? '';
		if ( $og_image ) {
			$payload['ogImage'] = esc_url_raw( (string) $og_image );
		}
		if ( ! empty( $link->product_description ) ) {
			$payload['ogDescription'] = substr( (string) $link->product_description, 0, 200 );
		}
		if ( ! empty( $link->password_hash ) && self::pending_password( $local_id ) ) {
			$payload['password'] = self::pending_password( $local_id );
		}
		if ( ! empty( $link->folder_id ) ) {
			$folder = Snipr_Affiliate_Links_Folders::get( (int) $link->folder_id );
			if ( $folder && ! empty( $folder->snipr_folder_id ) ) {
				$payload['folderId'] = (string) $folder->snipr_folder_id;
			}
		}
		if ( ! empty( $link->webhook_url ) ) {
			$payload['webhookUrl'] = esc_url_raw( (string) $link->webhook_url );
		}
		if ( ! empty( $link->notify_email ) && is_email( $link->notify_email ) ) {
			$payload['notifyEmail'] = sanitize_email( (string) $link->notify_email );
		}
		if ( ! empty( $link->ios_deep_link ) ) {
			$payload['iosDeepLink'] = esc_url_raw( (string) $link->ios_deep_link );
		}
		if ( ! empty( $link->android_deep_link ) ) {
			$payload['androidDeepLink'] = esc_url_raw( (string) $link->android_deep_link );
		}

		return apply_filters( 'snipr_affiliate_snipr_payload', $payload, $link, $local_id );
	}

	/**
	 * @param array<string,mixed> $input
	 * @param array<string,mixed> $defaults
	 * @return array<string,mixed>
	 */
	/** @var array<int,string> */
	private static array $pending_passwords = array();

	private static function pending_password( int $local_id ): string {
		return self::$pending_passwords[ $local_id ] ?? '';
	}

	private static function normalize_row( array $input, array $defaults ): array {
		$row = $defaults;
		$bool_cols = array( 'is_cloaked', 'uncloak_amazon', 'nofollow', 'new_tab', 'hide_referrer', 'forward_params', 'bot_filter' );
		$text_cols = array(
			'notes', 'utm_source', 'utm_medium', 'utm_campaign', 'tags',
			'ga4_id', 'gtm_id', 'og_title', 'product_price', 'product_button_text',
			'product_box_style', 'link_type', 'cloak_mode', 'notify_email',
			'ios_deep_link', 'android_deep_link',
			'stripe_buy_button_id', 'stripe_publishable_key', 'stripe_currency', 'stripe_embed_mode',
		);
		foreach ( $bool_cols as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$row[ $key ] = ! empty( $input[ $key ] ) ? 1 : 0;
			}
		}
		foreach ( $text_cols as $key ) {
			if ( array_key_exists( $key, $input ) ) {
				$row[ $key ] = sanitize_text_field( (string) $input[ $key ] );
			}
		}
		if ( array_key_exists( 'product_description', $input ) ) {
			$row['product_description'] = sanitize_textarea_field( (string) $input['product_description'] );
		}
		if ( array_key_exists( 'product_image', $input ) ) {
			$row['product_image'] = $input['product_image'] ? esc_url_raw( (string) $input['product_image'] ) : null;
			$row['og_image']      = $row['product_image'];
		}
		if ( array_key_exists( 'og_image', $input ) ) {
			$row['og_image'] = $input['og_image'] ? esc_url_raw( (string) $input['og_image'] ) : null;
		}
		if ( ! empty( $input['wp_redirect_mode'] ) ) {
			$mode = sanitize_key( (string) $input['wp_redirect_mode'] );
			$row['wp_redirect_mode'] = in_array( $mode, array( 'http', 'meta', 'js', 'via_snipr', 'pixel' ), true ) ? $mode : 'http';
		}
		if ( ! empty( $input['cloak_mode'] ) ) {
			$cloak_mode = sanitize_key( (string) $input['cloak_mode'] );
			$row['cloak_mode'] = in_array( $cloak_mode, array( 'default', 'iframe', 'force_snipr', 'force_destination' ), true ) ? $cloak_mode : 'default';
		}
		if ( ! empty( $row['is_cloaked'] ) && ( $row['cloak_mode'] ?? 'default' ) === 'default' ) {
			$row['cloak_mode'] = 'iframe';
		}
		if ( ! empty( $input['expires_at'] ) ) {
			$row['expires_at'] = gmdate( 'Y-m-d H:i:s', strtotime( $input['expires_at'] ) );
		}
		if ( array_key_exists( 'fallback_url', $input ) ) {
			$row['fallback_url'] = $input['fallback_url'] ? esc_url_raw( (string) $input['fallback_url'] ) : null;
		}
		if ( ! empty( $input['redirect_type'] ) ) {
			$rt = (string) $input['redirect_type'];
			$row['redirect_type'] = in_array( $rt, array( '301', '302', '307' ), true ) ? $rt : '302';
		}
		if ( ! empty( $input['link_type'] ) ) {
			$lt = sanitize_key( (string) $input['link_type'] );
			$row['link_type'] = in_array( $lt, array( 'affiliate', 'payment' ), true ) ? $lt : 'affiliate';
		}
		if ( array_key_exists( 'folder_id', $input ) ) {
			$row['folder_id'] = $input['folder_id'] ? (int) $input['folder_id'] : null;
		}
		if ( array_key_exists( 'webhook_url', $input ) ) {
			$row['webhook_url'] = $input['webhook_url'] ? esc_url_raw( (string) $input['webhook_url'] ) : null;
		}
		if ( array_key_exists( 'disclaimer_text', $input ) ) {
			$row['disclaimer_text'] = sanitize_textarea_field( (string) $input['disclaimer_text'] );
		}
		if ( ! empty( $input['link_password'] ) ) {
			$row['password_hash'] = Snipr_Affiliate_Links_Password_Gate::hash_password( (string) $input['link_password'] );
		} elseif ( ! empty( $input['clear_password'] ) ) {
			$row['password_hash'] = null;
		}
		return $row;
	}
}
