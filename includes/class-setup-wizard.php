<?php
/**
 * Setup wizard state and actions — 5 steps.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Setup_Wizard {

	private const NONCE_ACTION = 'snipr_afl_setup_wizard';
	private const OPTION_DONE  = 'snipr_afl_setup_done';

	/**
	 * @return array{ok:bool,message:string}|null
	 */
	public static function handle_request(): ?array {
		if ( ! current_user_can( 'manage_options' ) ) {
			return null;
		}
		if ( ! isset( $_POST['snipr_setup_nonce'] ) ) {
			return null;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['snipr_setup_nonce'] ) );
		if ( ! wp_verify_nonce( $nonce, self::NONCE_ACTION ) ) {
			return array(
				'ok'      => false,
				'message' => __( 'Setup request was invalid. Please try again.', 'snipr-affiliate-links' ),
			);
		}

		$step = isset( $_POST['wizard_step'] ) ? sanitize_key( wp_unslash( $_POST['wizard_step'] ) ) : '';
		return match ( $step ) {
			'api'           => self::save_api_key(),
			'prefix'          => self::save_prefix(),
			'notifications' => self::save_notifications(),
			'autolink'        => self::save_autolink(),
			'first_link'      => self::create_first_link(),
			default           => null,
		};
	}

	public static function dismiss(): void {
		update_option( self::OPTION_DONE, '1' );
	}

	public static function is_complete(): bool {
		if ( '1' === get_option( self::OPTION_DONE, '0' ) ) {
			return true;
		}
		if ( self::current_step() === 'done' ) {
			self::dismiss();
			return true;
		}
		return false;
	}

	public static function current_step(): string {
		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			return 'api';
		}

		$stored_prefix = get_option( 'snipr_afl_url_prefix', false );
		$prefix        = is_string( $stored_prefix ) ? trim( $stored_prefix ) : '';
		if ( '' === $prefix ) {
			return 'prefix';
		}

		if ( ! get_option( 'snipr_afl_wizard_notifications_done', '0' ) ) {
			return 'notifications';
		}

		if ( ! get_option( 'snipr_afl_wizard_autolink_done', '0' ) ) {
			return 'autolink';
		}

		if ( Snipr_Affiliate_Links_Link_Repository::count() < 1 ) {
			return 'first_link';
		}

		return 'done';
	}

	/**
	 * @return array<string,string>
	 */
	public static function labels(): array {
		return array(
			'api'           => __( 'API key', 'snipr-affiliate-links' ),
			'prefix'        => __( 'URL prefix', 'snipr-affiliate-links' ),
			'notifications' => __( 'Notifications', 'snipr-affiliate-links' ),
			'autolink'      => __( 'Auto-link', 'snipr-affiliate-links' ),
			'first_link'    => __( 'First link', 'snipr-affiliate-links' ),
			'done'          => __( 'Done', 'snipr-affiliate-links' ),
		);
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	private static function save_api_key(): array {
		$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
		if ( '' === $api_key ) {
			return array(
				'ok'      => false,
				'message' => __( 'API key is required to continue setup.', 'snipr-affiliate-links' ),
			);
		}

		Snipr_Affiliate_Links_Api_Client::store_api_key( $api_key );
		return array(
			'ok'      => true,
			'message' => __( 'API key saved. Choose your URL prefix next.', 'snipr-affiliate-links' ),
		);
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	private static function save_prefix(): array {
		$raw_prefix = isset( $_POST['url_prefix'] ) ? wp_unslash( $_POST['url_prefix'] ) : 'go';
		$prefix     = sanitize_title( $raw_prefix );
		if ( '' === $prefix ) {
			$prefix = 'go';
		}

		update_option( 'snipr_afl_url_prefix', $prefix );
		Snipr_Affiliate_Links_Redirect_Handler::register_rewrite_rules();
		flush_rewrite_rules();

		return array(
			'ok'      => true,
			'message' => __( 'Prefix saved. Configure notifications (optional).', 'snipr-affiliate-links' ),
		);
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	private static function save_notifications(): array {
		update_option( 'snipr_afl_click_notify_enabled', isset( $_POST['click_notify_enabled'] ) ? '1' : '0' );
		$email = isset( $_POST['click_notify_email'] ) ? sanitize_email( wp_unslash( $_POST['click_notify_email'] ) ) : '';
		if ( $email ) {
			update_option( 'snipr_afl_click_notify_email', $email );
		}
		$webhook = isset( $_POST['global_webhook'] ) ? esc_url_raw( wp_unslash( $_POST['global_webhook'] ) ) : '';
		update_option( 'snipr_afl_global_webhook', $webhook );
		update_option( 'snipr_afl_wizard_notifications_done', '1' );

		return array(
			'ok'      => true,
			'message' => __( 'Notification settings saved.', 'snipr-affiliate-links' ),
		);
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	private static function save_autolink(): array {
		update_option( 'snipr_afl_autolink_enabled', isset( $_POST['autolink_enabled'] ) ? '1' : '0' );
		$disclaimer = isset( $_POST['disclaimer_text'] ) ? wp_kses_post( wp_unslash( $_POST['disclaimer_text'] ) ) : '';
		if ( $disclaimer ) {
			update_option( 'snipr_afl_disclaimer_text', $disclaimer );
		}
		update_option( 'snipr_afl_wizard_autolink_done', '1' );

		return array(
			'ok'      => true,
			'message' => __( 'Auto-link preferences saved. Create your first link.', 'snipr-affiliate-links' ),
		);
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	private static function create_first_link(): array {
		$destination = isset( $_POST['destination'] ) ? esc_url_raw( wp_unslash( $_POST['destination'] ) ) : '';
		$title       = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
		$slug        = isset( $_POST['slug'] ) ? sanitize_title( wp_unslash( $_POST['slug'] ) ) : '';

		if ( '' === $destination ) {
			return array(
				'ok'      => false,
				'message' => __( 'Destination URL is required.', 'snipr-affiliate-links' ),
			);
		}

		$result = Snipr_Affiliate_Links_Sync_Service::create(
			array(
				'title'       => $title,
				'slug'        => $slug,
				'destination' => $destination,
				'enabled'     => true,
				'nofollow'    => true,
			)
		);

		if ( ! $result['ok'] ) {
			return array(
				'ok'      => false,
				'message' => (string) ( $result['message'] ?? __( 'Could not create your first link.', 'snipr-affiliate-links' ) ),
			);
		}

		self::dismiss();
		return array(
			'ok'      => true,
			'message' => __( 'Setup complete. Your first dual link is live.', 'snipr-affiliate-links' ),
		);
	}
}
