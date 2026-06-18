<?php
/**
 * Email notification on link clicks.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Click_Notifier {

	public static function register(): void {
		if ( ! get_option( 'snipr_afl_click_notify_enabled', '0' ) ) {
			return;
		}
		add_action( 'snipr_affiliate_click', array( self::class, 'maybe_notify' ), 25, 2 );
	}

	public static function maybe_notify( int $link_id, string $source ): void {
		$to = (string) get_option( 'snipr_afl_click_notify_email', '' );
		if ( ! $to ) {
			$to = (string) get_option( 'admin_email' );
		}
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		if ( ! $link ) {
			return;
		}
		$key = 'snipr_afl_notify_' . $link_id;
		if ( get_transient( $key ) ) {
			return;
		}
		set_transient( $key, 1, (int) get_option( 'snipr_afl_click_notify_throttle', 300 ) );
		$subject = sprintf( __( '[%s] Click on %s', 'snipr-affiliate-links' ), get_bloginfo( 'name' ), $link->slug );
		$body    = sprintf(
			"Link: %s\nSource: %s\nWP URL: %s\nTime: %s",
			$link->title ?: $link->slug,
			$source,
			Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ),
			gmdate( 'Y-m-d H:i:s' ) . ' UTC'
		);
		wp_mail( $to, $subject, $body );
	}
}
