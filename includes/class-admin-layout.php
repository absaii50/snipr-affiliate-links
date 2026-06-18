<?php
/**
 * Shared admin chrome — nav, sections, unique page shells.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Layout {

	/** @return array<string,array{label:string,slug:string,cap:string,icon:string}> */
	public static function nav_items(): array {
		return array(
			'dashboard' => array(
				'label' => __( 'Dashboard', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links-dashboard',
				'cap'   => 'edit_posts',
				'icon'  => 'dashicons-chart-area',
			),
			'links'     => array(
				'label' => __( 'All Links', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links',
				'cap'   => 'edit_posts',
				'icon'  => 'dashicons-admin-links',
			),
			'bio'       => array(
				'label' => __( 'Link in Bio', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links-bio',
				'cap'   => 'edit_posts',
				'icon'  => 'dashicons-id-alt',
			),
			'reports'   => array(
				'label' => __( 'Reports', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links-reports',
				'cap'   => 'edit_posts',
				'icon'  => 'dashicons-chart-bar',
			),
			'import'    => array(
				'label' => __( 'Import', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links-import',
				'cap'   => 'edit_posts',
				'icon'  => 'dashicons-upload',
			),
			'autolink'  => array(
				'label' => __( 'Auto-Link', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links-autolink',
				'cap'   => 'edit_posts',
				'icon'  => 'dashicons-editor-spellcheck',
			),
			'functions' => array(
				'label' => __( 'Functions', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links-functions',
				'cap'   => 'edit_posts',
				'icon'  => 'dashicons-book-alt',
			),
			'settings'  => array(
				'label' => __( 'Settings', 'snipr-affiliate-links' ),
				'slug'  => 'snipr-affiliate-links-settings',
				'cap'   => 'manage_options',
				'icon'  => 'dashicons-admin-generic',
			),
		);
	}

	public static function current_page(): string {
		$page = isset( $_GET['page'] ) ? sanitize_key( wp_unslash( $_GET['page'] ) ) : '';
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : '';
		if ( 'snipr-affiliate-links' === $page && in_array( $action, array( 'new', 'edit' ), true ) ) {
			return 'editor';
		}
		foreach ( self::nav_items() as $key => $item ) {
			if ( $item['slug'] === $page ) {
				return $key;
			}
		}
		return 'dashboard';
	}

	/**
	 * Open page shell.
	 *
	 * @param array{title:string,subtitle?:string,theme:string,actions?:string} $args
	 */
	public static function open( array $args ): void {
		$theme = sanitize_key( $args['theme'] );
		$current = self::current_page();
		echo '<div class="snipr-afl-app snipr-afl-theme-' . esc_attr( $theme ) . '" data-page="' . esc_attr( $current ) . '">';
		self::render_topbar();
		echo '<div class="snipr-afl-shell">';
		self::render_sidebar( $current );
		echo '<main class="snipr-afl-main">';
		echo '<header class="snipr-afl-page-hero">';
		echo '<div class="snipr-afl-page-hero-text">';
		echo '<h1>' . esc_html( $args['title'] ) . '</h1>';
		if ( ! empty( $args['subtitle'] ) ) {
			echo '<p class="snipr-afl-page-subtitle">' . esc_html( $args['subtitle'] ) . '</p>';
		}
		echo '</div>';
		if ( ! empty( $args['actions'] ) ) {
			echo '<div class="snipr-afl-page-hero-actions">' . $args['actions'] . '</div>';
		}
		echo '</header>';
		echo '<div class="snipr-afl-page-body">';
	}

	public static function close(): void {
		echo '</div></main></div></div>';
	}

	/**
	 * Functional section block.
	 *
	 * @param array{id:string,title:string,desc?:string,icon?:string,badge?:string} $meta
	 * @param callable $callback
	 */
	public static function section( array $meta, callable $callback ): void {
		echo '<section id="' . esc_attr( $meta['id'] ) . '" class="snipr-afl-section" data-function="' . esc_attr( $meta['id'] ) . '">';
		echo '<div class="snipr-afl-section-head">';
		if ( ! empty( $meta['icon'] ) ) {
			echo '<span class="snipr-afl-section-icon dashicons ' . esc_attr( $meta['icon'] ) . '"></span>';
		}
		echo '<div><h2 class="snipr-afl-section-title">' . esc_html( $meta['title'] ) . '</h2>';
		if ( ! empty( $meta['desc'] ) ) {
			echo '<p class="snipr-afl-section-desc">' . esc_html( $meta['desc'] ) . '</p>';
		}
		echo '</div>';
		if ( ! empty( $meta['badge'] ) ) {
			echo '<span class="snipr-afl-section-badge">' . esc_html( $meta['badge'] ) . '</span>';
		}
		echo '</div><div class="snipr-afl-section-body">';
		$callback();
		echo '</div></section>';
	}

	private static function render_topbar(): void {
		$connected = ( new Snipr_Affiliate_Links_Api_Client() )->is_configured();
		echo '<div class="snipr-afl-topbar">';
		echo '<div class="snipr-afl-brand">';
		echo Snipr_Affiliate_Links_Brand::logo_img( 28, 'snipr-afl-brand-logo' );
		echo '<span class="snipr-afl-brand-text"><strong>' . esc_html( Snipr_Affiliate_Links_Brand::NAME ) . '</strong>';
		echo '<small>' . esc_html( Snipr_Affiliate_Links_Brand::VERSION_LABEL ) . '</small></span>';
		echo '</div>';
		echo '<div class="snipr-afl-topbar-meta">';
		echo '<span class="snipr-afl-pill snipr-afl-pill-' . ( $connected ? 'ok' : 'warn' ) . '">';
		echo $connected ? esc_html__( 'Connected to snipr.sh', 'snipr-affiliate-links' ) : esc_html__( 'Connect snipr.sh', 'snipr-affiliate-links' );
		echo '</span>';
		echo '<a class="snipr-afl-topbar-link" href="' . esc_url( Snipr_Affiliate_Links_Brand::DASHBOARD ) . '" target="_blank" rel="noopener">' . esc_html__( 'Dashboard', 'snipr-affiliate-links' ) . ' ↗</a>';
		echo '<a class="snipr-afl-topbar-link" href="' . esc_url( Snipr_Affiliate_Links_Brand::DOCS ) . '" target="_blank" rel="noopener">' . esc_html__( 'Docs', 'snipr-affiliate-links' ) . '</a>';
		echo '</div></div>';
	}

	private static function render_sidebar( string $current ): void {
		echo '<aside class="snipr-afl-sidebar"><nav class="snipr-afl-nav">';
		foreach ( self::nav_items() as $key => $item ) {
			if ( ! current_user_can( $item['cap'] ) ) {
				continue;
			}
			$active = ( $key === $current || ( 'editor' === $current && 'links' === $key ) ) ? ' is-active' : '';
			$url = admin_url( 'admin.php?page=' . $item['slug'] );
			echo '<a class="snipr-afl-nav-item' . esc_attr( $active ) . '" href="' . esc_url( $url ) . '">';
			echo '<span class="dashicons ' . esc_attr( $item['icon'] ) . '"></span> ' . esc_html( $item['label'] );
			echo '</a>';
		}
		echo '<div class="snipr-afl-nav-footer">';
		echo '<a href="' . esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=new' ) ) . '" class="button button-primary snipr-afl-nav-cta">' . esc_html__( '+ New link', 'snipr-affiliate-links' ) . '</a>';
		echo '</div></nav></aside>';
	}

	public static function dual_url_banner(): void {
		$prefix = (string) get_option( 'snipr_afl_url_prefix', 'go' );
		self::section(
			array(
				'id'    => 'dual-url',
				'title' => __( 'Dual-link mode', 'snipr-affiliate-links' ),
				'desc'  => __( 'Every link exists on WordPress and snipr.sh with the same slug.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-randomize',
				'badge' => __( 'Core', 'snipr-affiliate-links' ),
			),
			static function () use ( $prefix ) {
				echo '<div class="snipr-afl-dual-grid">';
				echo '<div class="snipr-afl-dual-card snipr-afl-dual-wp"><span>WordPress</span><code>' . esc_html( home_url( '/' . $prefix . '/{slug}' ) ) . '</code></div>';
				echo '<div class="snipr-afl-dual-card snipr-afl-dual-sn"><span>Snipr</span><code>https://snipr.sh/r/{slug}</code></div>';
				echo '</div>';
			}
		);
	}
}
