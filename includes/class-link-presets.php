<?php
/**
 * Quick link presets — Pretty Links style templates.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Link_Presets {

	/** @return array<string,array{label:string,defaults:array<string,mixed>}> */
	public static function all(): array {
		return array(
			'affiliate' => array(
				'label'    => __( 'Affiliate link', 'snipr-affiliate-links' ),
				'defaults' => array(
					'nofollow'         => 1,
					'new_tab'          => 1,
					'redirect_type'    => '302',
					'wp_redirect_mode' => 'http',
					'bot_filter'       => 1,
					'forward_params'   => 1,
				),
			),
			'amazon' => array(
				'label'    => __( 'Amazon affiliate', 'snipr-affiliate-links' ),
				'defaults' => array(
					'nofollow'         => 1,
					'uncloak_amazon'   => 1,
					'new_tab'          => 1,
					'redirect_type'    => '302',
					'utm_medium'       => 'affiliate',
					'utm_source'       => 'blog',
				),
			),
			'cloaked' => array(
				'label'    => __( 'Cloaked affiliate', 'snipr-affiliate-links' ),
				'defaults' => array(
					'is_cloaked'       => 1,
					'cloak_mode'       => 'iframe',
					'nofollow'         => 1,
					'hide_referrer'    => 1,
					'wp_redirect_mode' => 'http',
				),
			),
			'payment' => array(
				'label'    => __( 'PrettyPay / Stripe', 'snipr-affiliate-links' ),
				'defaults' => array(
					'link_type'          => 'payment',
					'stripe_embed_mode'  => 'checkout_session',
					'product_box_style'  => 'payment',
					'enabled'            => 1,
				),
			),
			'password' => array(
				'label'    => __( 'Password protected', 'snipr-affiliate-links' ),
				'defaults' => array(
					'wp_redirect_mode' => 'meta',
					'nofollow'         => 1,
				),
			),
		);
	}

	/** @return array<string,mixed> */
	public static function defaults_for( string $preset ): array {
		$all = self::all();
		$key = sanitize_key( $preset );
		return $all[ $key ]['defaults'] ?? array();
	}
}
