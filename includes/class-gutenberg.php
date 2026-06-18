<?php
/**
 * Gutenberg block — Snipr Link.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Gutenberg {

	public static function register(): void {
		add_action( 'init', array( self::class, 'register_block' ) );
	}

	public static function register_block(): void {
		wp_register_script(
			'snipr-afl-block',
			SNIPR_AFL_URL . 'assets/js/block.js',
			array( 'wp-blocks', 'wp-element', 'wp-block-editor', 'wp-components', 'wp-i18n' ),
			SNIPR_AFL_VERSION,
			true
		);

		$links = array();
		foreach ( Snipr_Affiliate_Links_Link_Repository::query( array( 'per_page' => 200 ) ) as $l ) {
			$links[] = array(
				'slug'  => $l->slug,
				'title' => $l->title ?: $l->slug,
			);
		}
		wp_localize_script( 'snipr-afl-block', 'SniprAflBlock', array( 'links' => $links ) );

		register_block_type(
			'snipr/affiliate-link',
			array(
				'editor_script'   => 'snipr-afl-block',
				'render_callback' => array( self::class, 'render' ),
				'attributes'      => array(
					'slug'    => array( 'type' => 'string', 'default' => '' ),
					'label'   => array( 'type' => 'string', 'default' => '' ),
					'use'     => array( 'type' => 'string', 'default' => 'wp' ),
					'newTab'  => array( 'type' => 'boolean', 'default' => false ),
				),
			)
		);

		register_block_type(
			'snipr/product-box',
			array(
				'editor_script'   => 'snipr-afl-block',
				'render_callback' => array( self::class, 'render_product_box' ),
				'attributes'      => array(
					'slug'  => array( 'type' => 'string', 'default' => '' ),
					'style' => array( 'type' => 'string', 'default' => 'card' ),
					'use'   => array( 'type' => 'string', 'default' => 'wp' ),
				),
			)
		);
	}

	/** @param array<string,mixed> $attributes */
	public static function render_product_box( array $attributes ): string {
		$slug = sanitize_title( $attributes['slug'] ?? '' );
		if ( ! $slug ) {
			return '';
		}
		return do_shortcode(
			sprintf(
				'[snipr_product_box slug="%s" style="%s" use="%s"]',
				esc_attr( $slug ),
				esc_attr( $attributes['style'] ?? 'card' ),
				esc_attr( ( $attributes['use'] ?? 'wp' ) === 'snipr' ? 'snipr' : 'wp' )
			)
		);
	}

	/** @param array<string,mixed> $attributes */
	public static function render( array $attributes ): string {
		$slug = sanitize_title( $attributes['slug'] ?? '' );
		if ( ! $slug ) {
			return '';
		}
		$label = $attributes['label'] ?? '';
		$use   = ( $attributes['use'] ?? 'wp' ) === 'snipr' ? 'snipr' : 'wp';
		$target = ! empty( $attributes['newTab'] ) ? '_blank' : '';
		return do_shortcode(
			sprintf(
				'[snipr_link slug="%s" use="%s"%s]%s[/snipr_link]',
				esc_attr( $slug ),
				esc_attr( $use ),
				$target ? ' target="' . esc_attr( $target ) . '"' : '',
				$label ? esc_html( $label ) : esc_html( $slug )
			)
		);
	}
}
