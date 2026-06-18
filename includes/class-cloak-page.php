<?php
/**
 * Render a real iframe cloak page for cloaked links.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Cloak_Page {

	public static function maybe_render(): void {
		$slug = (string) get_query_var( 'snipr_go' );
		if ( '' === $slug ) {
			return;
		}

		$link = Snipr_Affiliate_Links_Link_Repository::get_by_slug( sanitize_title( $slug ) );
		if ( ! $link || ! (int) $link->enabled || ! (int) ( $link->is_cloaked ?? 0 ) ) {
			return;
		}

		if ( ! Snipr_Affiliate_Links_Password_Gate::is_unlocked( $link ) ) {
			Snipr_Affiliate_Links_Password_Gate::maybe_render_form( $link );
			return;
		}

		$mode = self::cloak_mode( $link );
		if ( 'iframe' !== $mode ) {
			return;
		}

		if ( ! empty( $link->expires_at ) && strtotime( (string) $link->expires_at ) < time() ) {
			return;
		}

		$destination = Snipr_Affiliate_Links_Link_Repository::destination_with_utm( $link );
		if ( '' === $destination ) {
			return;
		}

		$uncloak = (int) ( $link->uncloak_amazon ?? 0 ) || get_option( 'snipr_afl_uncloak_amazon', '1' );
		if ( $uncloak && self::is_amazon_url( $destination ) ) {
			return;
		}

		$destination = (string) apply_filters( 'snipr_affiliate_destination_url', $destination, $link );
		$destination = esc_url_raw( $destination );
		if ( '' === $destination ) {
			return;
		}

		Snipr_Affiliate_Links_Link_Repository::increment_wp_clicks( (int) $link->id );
		Snipr_Affiliate_Links_Click_Logger::log( (int) $link->id );
		do_action( 'snipr_affiliate_click', (int) $link->id, 'wordpress_iframe' );

		nocache_headers();
		status_header( 200 );
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Robots-Tag: noindex, nofollow', true );

		$title = esc_html( $link->title ?: get_bloginfo( 'name' ) );
		$src   = esc_url( $destination );

		echo '<!DOCTYPE html><html><head><meta charset="utf-8">';
		echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
		echo '<meta name="robots" content="noindex,nofollow">';
		echo '<title>' . $title . '</title>';
		echo '<style>html,body{margin:0;padding:0;height:100%;background:#fff;}iframe{border:0;width:100%;height:100%;display:block;}noscript{padding:20px;font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;}</style>';
		echo '</head><body>';
		echo '<iframe src="' . $src . '" referrerpolicy="no-referrer-when-downgrade" allowfullscreen loading="eager"></iframe>';
		echo '<noscript><p><a href="' . $src . '">' . esc_html__( 'Continue to destination', 'snipr-affiliate-links' ) . '</a></p></noscript>';
		echo '</body></html>';
		exit;
	}

	private static function cloak_mode( object $link ): string {
		$mode = sanitize_key( (string) ( $link->cloak_mode ?? get_option( 'snipr_afl_cloak_mode', 'redirect' ) ) );
		return (string) apply_filters( 'snipr_affiliate_cloak_mode', $mode, $link );
	}

	private static function is_amazon_url( string $url ): bool {
		return (bool) preg_match( '#^https?://([a-z0-9-]+\.)?amazon\.#i', $url );
	}
}
