<?php
/**
 * Snipr brand constants — matches snipr.sh design system.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Brand {

	public const NAME        = 'Snipr Links';
	public const TAGLINE     = 'Pretty Links parity — branded links, auto-linking, and link-in-bio on your domain, synced to snipr.sh';
	public const VERSION_LABEL = 'for WordPress';
	public const PURPLE      = '#8B5CF6';
	public const CYAN        = '#06B6D4';
	public const SLATE       = '#0F172A';
	public const MUTED       = '#64748B';
	public const URL         = 'https://snipr.sh';
	public const DOCS        = 'https://snipr.sh/wordpress';
	public const DASHBOARD   = 'https://snipr.sh/dashboard';

	public static function logo_url(): string {
		return SNIPR_AFL_URL . 'assets/images/snipr-mark.svg';
	}

	public static function logo_img( int $size = 28, string $class = '' ): string {
		return sprintf(
			'<img src="%s" width="%d" height="%d" alt="%s" class="%s" />',
			esc_url( self::logo_url() ),
			$size,
			$size,
			esc_attr( self::NAME ),
			esc_attr( $class )
		);
	}
}
