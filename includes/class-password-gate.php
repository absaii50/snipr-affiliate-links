<?php
/**
 * Password-protected pretty links + unlock flow.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Password_Gate {

	private const COOKIE_PREFIX = 'snipr_afl_unlock_';

	public static function hash_password( string $password ): string {
		return wp_hash_password( $password );
	}

	public static function verify( object $link, string $password ): bool {
		if ( empty( $link->password_hash ) ) {
			return true;
		}
		return wp_check_password( $password, (string) $link->password_hash );
	}

	public static function is_unlocked( object $link ): bool {
		if ( empty( $link->password_hash ) ) {
			return true;
		}
		$cookie = isset( $_COOKIE[ self::cookie_name( (int) $link->id ) ] ) ? sanitize_text_field( wp_unslash( $_COOKIE[ self::cookie_name( (int) $link->id ) ] ) ) : '';
		return $cookie && hash_equals( self::token( $link ), $cookie );
	}

	public static function set_unlock_cookie( object $link ): void {
		$name = self::cookie_name( (int) $link->id );
		setcookie( $name, self::token( $link ), time() + DAY_IN_SECONDS, COOKIEPATH, COOKIE_DOMAIN, is_ssl(), true );
		$_COOKIE[ $name ] = self::token( $link );
	}

	public static function maybe_render_form( object $link ): bool {
		if ( self::is_unlocked( $link ) ) {
			return false;
		}
		$error = '';
		if ( isset( $_POST['snipr_unlock_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_unlock_nonce'] ) ), 'snipr_unlock_' . (int) $link->id ) ) {
			$pass = isset( $_POST['snipr_unlock_pass'] ) ? (string) wp_unslash( $_POST['snipr_unlock_pass'] ) : '';
			if ( self::verify( $link, $pass ) ) {
				self::set_unlock_cookie( $link );
				wp_safe_redirect( Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ) );
				exit;
			}
			$error = __( 'Incorrect password.', 'snipr-affiliate-links' );
		}
		status_header( 200 );
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . esc_html__( 'Protected link', 'snipr-affiliate-links' ) . '</title>';
		echo '<style>body{font-family:system-ui,sans-serif;background:#0f172a;color:#f8fafc;display:flex;align-items:center;justify-content:center;min-height:100vh;margin:0}.box{background:#1e293b;padding:2rem;border-radius:12px;max-width:360px;width:100%}input{width:100%;padding:10px;margin:8px 0 16px;border-radius:8px;border:1px solid #334155;background:#0f172a;color:#fff}button{width:100%;padding:10px;border:0;border-radius:8px;background:linear-gradient(135deg,#8b5cf6,#06b6d4);color:#fff;font-weight:600;cursor:pointer}.err{color:#f87171;font-size:14px}</style></head><body><div class="box">';
		echo '<h2>' . esc_html( $link->title ?: $link->slug ) . '</h2><p>' . esc_html__( 'This link is password protected.', 'snipr-affiliate-links' ) . '</p>';
		if ( $error ) {
			echo '<p class="err">' . esc_html( $error ) . '</p>';
		}
		echo '<form method="post"><input type="password" name="snipr_unlock_pass" placeholder="' . esc_attr__( 'Password', 'snipr-affiliate-links' ) . '" required />';
		wp_nonce_field( 'snipr_unlock_' . (int) $link->id, 'snipr_unlock_nonce' );
		echo '<button type="submit">' . esc_html__( 'Unlock', 'snipr-affiliate-links' ) . '</button></form></div></body></html>';
		exit;
	}

	private static function cookie_name( int $link_id ): string {
		return self::COOKIE_PREFIX . $link_id;
	}

	private static function token( object $link ): string {
		return hash_hmac( 'sha256', (string) $link->id . (string) $link->password_hash, wp_salt( 'auth' ) );
	}
}
