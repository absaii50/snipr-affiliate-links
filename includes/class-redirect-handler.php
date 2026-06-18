<?php
/**
 * WordPress-side redirect: yoursite.com/go/{slug}
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Redirect_Handler {

	public static function register_rewrite_rules(): void {
		$prefix = trim( (string) get_option( 'snipr_afl_url_prefix', 'go' ), '/' );
		add_rewrite_rule(
			'^' . preg_quote( $prefix, '/' ) . '/([^/]+)/?$',
			'index.php?snipr_go=$matches[1]',
			'top'
		);
		add_rewrite_tag( '%snipr_go%', '([^&]+)' );
	}

	public static function maybe_handle_redirect(): void {
		$slug = get_query_var( 'snipr_go' );
		if ( ! $slug ) {
			return;
		}

		$click_source = isset( $_GET['snipr_src'] ) ? sanitize_key( wp_unslash( $_GET['snipr_src'] ) ) : '';

		$link = Snipr_Affiliate_Links_Link_Repository::get_by_slug( sanitize_title( $slug ) );
		if ( ! $link || ! (int) $link->enabled ) {
			global $wp_query;
			$wp_query->set_404();
			status_header( 404 );
			nocache_headers();
			return;
		}

		if ( ! Snipr_Affiliate_Links_Password_Gate::is_unlocked( $link ) ) {
			Snipr_Affiliate_Links_Password_Gate::maybe_render_form( $link );
			return;
		}

		if ( ! empty( $link->expires_at ) && strtotime( $link->expires_at ) < time() ) {
			$fallback = ! empty( $link->fallback_url ) ? esc_url_raw( (string) $link->fallback_url ) : '';
			if ( $fallback ) {
				self::deliver_redirect( $link, $fallback );
				return;
			}
			global $wp_query;
			$wp_query->set_404();
			status_header( 410 );
			nocache_headers();
			return;
		}

		$destination = Snipr_Affiliate_Links_Link_Repository::destination_with_utm( $link );
		$destination = self::maybe_apply_deep_links( $link, $destination );
		$uncloak     = (int) $link->uncloak_amazon || get_option( 'snipr_afl_uncloak_amazon', '1' );
		$mode        = (string) ( $link->wp_redirect_mode ?? 'http' );
		$cloak_mode  = sanitize_key( (string) ( $link->cloak_mode ?? 'default' ) );
		$rule_eval   = Snipr_Affiliate_Links_Wp_Rules_Engine::evaluate( $link, $destination );
		$destination = $rule_eval['destination'] ?? $destination;
		$matched     = ! empty( $rule_eval['matched'] );

		if ( $uncloak && self::is_amazon_url( $destination ) ) {
			// Direct redirect for Amazon compliance.
		} elseif ( 'force_snipr' === $cloak_mode && ! empty( $link->snipr_url ) ) {
			$destination = (string) $link->snipr_url;
		} elseif ( 'force_destination' !== $cloak_mode ) {
			if ( ! $matched && 'via_snipr' === $mode && ! empty( $link->snipr_url ) ) {
				$destination = (string) $link->snipr_url;
			} elseif ( ! $matched && (int) $link->is_cloaked && ! empty( $link->snipr_url ) ) {
				$destination = (string) $link->snipr_url;
			}
		}

		$forward_params = ! isset( $link->forward_params ) || (int) $link->forward_params;
		$destination    = self::maybe_forward_query_params( $destination, $forward_params );
		$destination = apply_filters( 'snipr_affiliate_destination_url', $destination, $link );

		$checkout_url = Snipr_Affiliate_Links_PrettyPay_Checkout::checkout_redirect_url( $link );
		if ( $checkout_url ) {
			$destination = $checkout_url;
		}

		$bot_filter = ! isset( $link->bot_filter ) || (int) $link->bot_filter;
		if ( ! ( $bot_filter && self::is_bot_request() ) ) {
			Snipr_Affiliate_Links_Link_Repository::increment_wp_clicks( (int) $link->id );
			Snipr_Affiliate_Links_Click_Logger::log( (int) $link->id, $click_source );
			if ( 'bio' === $click_source ) {
				Snipr_Affiliate_Links_Bio_Click_Logger::log( (int) $link->id, (string) $link->slug );
			}
			do_action( 'snipr_affiliate_click', (int) $link->id, 'wordpress' );
		}

		self::deliver_redirect( $link, $destination );
	}

	private static function deliver_redirect( object $link, string $destination ): void {
		$mode = (string) ( $link->wp_redirect_mode ?? 'http' );
		$dest = esc_url( $destination );
		nocache_headers();

		if ( in_array( $mode, array( 'meta', 'js', 'pixel' ), true ) ) {
			self::render_interstitial( $link, $dest, $mode );
			exit;
		}

		$status = self::redirect_status( $link );
		wp_redirect( $dest, $status, 'Snipr Affiliate Links' );
		exit;
	}

	private static function render_interstitial( object $link, string $destination, string $mode ): void {
		$title = esc_html( $link->title ?: get_bloginfo( 'name' ) );
		$ga4   = ! empty( $link->ga4_id ) ? esc_js( $link->ga4_id ) : '';
		$gtm   = ! empty( $link->gtm_id ) ? esc_js( $link->gtm_id ) : '';
		$og_title = ! empty( $link->og_title ) ? esc_attr( $link->og_title ) : esc_attr( $link->title ?? '' );
		$og_image = ! empty( $link->og_image ) ? esc_url( (string) $link->og_image ) : ( ! empty( $link->product_image ) ? esc_url( (string) $link->product_image ) : '' );
		$og_desc  = ! empty( $link->product_description ) ? esc_attr( wp_strip_all_tags( (string) $link->product_description ) ) : '';
		header( 'Content-Type: text/html; charset=utf-8' );
		if ( ! empty( $link->hide_referrer ) ) {
			header( 'Referrer-Policy: no-referrer' );
		}
		echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>' . $title . '</title>';
		if ( $og_title ) {
			echo '<meta property="og:title" content="' . $og_title . '" />';
		}
		if ( $og_image ) {
			echo '<meta property="og:image" content="' . $og_image . '" />';
		}
		if ( $og_desc ) {
			echo '<meta property="og:description" content="' . $og_desc . '" />';
		}
		if ( 'meta' === $mode || 'pixel' === $mode ) {
			echo '<meta http-equiv="refresh" content="0;url=' . esc_attr( $destination ) . '">';
		}
		if ( $gtm ) {
			echo "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','" . $gtm . "');</script>";
		}
		if ( $ga4 ) {
			echo "<script async src='https://www.googletagmanager.com/gtag/js?id=" . esc_attr( $link->ga4_id ) . "'></script>";
			echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . $ga4 . "');gtag('event','snipr_redirect',{link_slug:'" . esc_js( $link->slug ) . "'});</script>";
		}
		echo '</head><body>';
		if ( 'pixel' === $mode ) {
			echo '<img src="' . esc_url( add_query_arg( 'link_id', (int) $link->id, home_url( '/?snipr_px=1' ) ) ) . '" width="1" height="1" alt="" style="position:absolute;left:-9999px" />';
		}
		echo '<p>' . esc_html__( 'Redirecting…', 'snipr-affiliate-links' ) . ' <a href="' . esc_url( $destination ) . '">' . esc_html__( 'Continue', 'snipr-affiliate-links' ) . '</a></p>';
		if ( 'js' === $mode || 'pixel' === $mode ) {
			echo '<script>window.location.replace(' . wp_json_encode( $destination ) . ');</script>';
		}
		echo '</body></html>';
	}

	private static function redirect_status( object $link ): int {
		$type = (string) ( $link->redirect_type ?? get_option( 'snipr_afl_default_redirect', '302' ) );
		if ( ! in_array( $type, array( '301', '302', '307' ), true ) ) {
			$type = '302';
		}
		return (int) apply_filters( 'snipr_affiliate_redirect_status', (int) $type, $link );
	}

	private static function is_amazon_url( string $url ): bool {
		return (bool) preg_match( '#^https?://([a-z0-9-]+\.)?amazon\.#i', $url );
	}

	private static function maybe_apply_deep_links( object $link, string $destination ): string {
		$ua = ! empty( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( $ua && preg_match( '/iphone|ipad|ipod/', $ua ) && ! empty( $link->ios_deep_link ) ) {
			return esc_url_raw( (string) $link->ios_deep_link );
		}
		if ( $ua && preg_match( '/android/', $ua ) && ! empty( $link->android_deep_link ) ) {
			return esc_url_raw( (string) $link->android_deep_link );
		}
		return $destination;
	}

	private static function maybe_forward_query_params( string $destination, bool $enabled ): string {
		if ( ! $enabled || ! isset( $_SERVER['QUERY_STRING'] ) ) {
			return $destination;
		}
		$query = sanitize_text_field( wp_unslash( $_SERVER['QUERY_STRING'] ) );
		if ( ! $query ) {
			return $destination;
		}

		$incoming = array();
		wp_parse_str( $query, $incoming );
		if ( ! is_array( $incoming ) || ! $incoming ) {
			return $destination;
		}

		unset( $incoming['snipr_go'], $incoming['snipr_src'] );
		if ( ! $incoming ) {
			return $destination;
		}

		$dest_query = wp_parse_url( $destination, PHP_URL_QUERY );
		$existing   = array();
		if ( is_string( $dest_query ) && $dest_query !== '' ) {
			wp_parse_str( $dest_query, $existing );
		}

		$add = array();
		foreach ( $incoming as $key => $value ) {
			$key = sanitize_key( (string) $key );
			if ( ! $key || array_key_exists( $key, $existing ) ) {
				continue;
			}
			if ( is_array( $value ) ) {
				$first = reset( $value );
				$value = is_scalar( $first ) ? (string) $first : '';
			}
			if ( ! is_scalar( $value ) ) {
				continue;
			}
			$clean = sanitize_text_field( (string) $value );
			if ( '' === $clean ) {
				continue;
			}
			$add[ $key ] = $clean;
		}

		return $add ? add_query_arg( $add, $destination ) : $destination;
	}

	private static function is_bot_request(): bool {
		$ua = ! empty( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( '' === $ua ) {
			return true;
		}
		return (bool) preg_match(
			'/bot|crawl|spider|slurp|archive|preview|facebookexternalhit|headless|python-requests|curl|wget|uptimerobot/i',
			$ua
		);
	}
}
