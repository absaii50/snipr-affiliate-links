<?php
/**
 * Main plugin bootstrap v2.
 */

defined( 'ABSPATH' ) || exit;

final class Snipr_Affiliate_Links_Plugin {

	private static ?self $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->load_dependencies();
		add_action( 'plugins_loaded', array( $this, 'upgrade' ) );
		add_action( 'init', array( $this, 'init' ) );
		add_action( 'admin_menu', array( $this, 'register_admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( SNIPR_AFL_FILE ), array( $this, 'action_links' ) );
		add_filter( 'plugin_row_meta', array( $this, 'row_meta' ), 10, 2 );
	}

	private function load_dependencies(): void {
		require_once SNIPR_AFL_PATH . 'includes/class-brand.php';
		require_once SNIPR_AFL_PATH . 'includes/class-crypto.php';
		require_once SNIPR_AFL_PATH . 'includes/class-installer.php';
		require_once SNIPR_AFL_PATH . 'includes/class-api-client.php';
		require_once SNIPR_AFL_PATH . 'includes/class-link-repository.php';
		require_once SNIPR_AFL_PATH . 'includes/class-slug-generator.php';
		require_once SNIPR_AFL_PATH . 'includes/class-click-logger.php';
		require_once SNIPR_AFL_PATH . 'includes/class-link-health.php';
		require_once SNIPR_AFL_PATH . 'includes/class-auto-post-link.php';
		require_once SNIPR_AFL_PATH . 'includes/class-rules-service.php';
		require_once SNIPR_AFL_PATH . 'includes/class-wp-rules-engine.php';
		require_once SNIPR_AFL_PATH . 'includes/class-stripe-client.php';
		require_once SNIPR_AFL_PATH . 'includes/class-stripe-webhook.php';
		require_once SNIPR_AFL_PATH . 'includes/class-bio-click-logger.php';
		require_once SNIPR_AFL_PATH . 'includes/class-conversion-store.php';
		require_once SNIPR_AFL_PATH . 'includes/class-prettypay.php';
		require_once SNIPR_AFL_PATH . 'includes/class-analytics-bridge.php';
		require_once SNIPR_AFL_PATH . 'includes/class-product-box.php';
		require_once SNIPR_AFL_PATH . 'includes/class-sync-service.php';
		require_once SNIPR_AFL_PATH . 'includes/class-stats-sync.php';
		require_once SNIPR_AFL_PATH . 'includes/class-redirect-handler.php';
		require_once SNIPR_AFL_PATH . 'includes/class-cloak-page.php';
		require_once SNIPR_AFL_PATH . 'includes/class-pixel-endpoint.php';
		require_once SNIPR_AFL_PATH . 'includes/class-automator.php';
		require_once SNIPR_AFL_PATH . 'includes/class-autolink.php';
		require_once SNIPR_AFL_PATH . 'includes/class-disclaimers.php';
		require_once SNIPR_AFL_PATH . 'includes/class-shortcode.php';
		require_once SNIPR_AFL_PATH . 'includes/class-bulk-import.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-layout.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-dashboard.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-links.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-settings.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-import.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-reports.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-wizard.php';
		require_once SNIPR_AFL_PATH . 'includes/class-setup-wizard.php';
		require_once SNIPR_AFL_PATH . 'includes/class-qr.php';
		require_once SNIPR_AFL_PATH . 'includes/class-export.php';
		require_once SNIPR_AFL_PATH . 'includes/class-social-share.php';
		require_once SNIPR_AFL_PATH . 'includes/class-conversions.php';
		require_once SNIPR_AFL_PATH . 'includes/class-health-alerts.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-functions.php';
		require_once SNIPR_AFL_PATH . 'includes/class-rest-controller.php';
		require_once SNIPR_AFL_PATH . 'includes/class-metabox.php';
		require_once SNIPR_AFL_PATH . 'includes/class-gutenberg.php';
		require_once SNIPR_AFL_PATH . 'includes/class-dashboard-widget.php';
		require_once SNIPR_AFL_PATH . 'includes/class-cli.php';
		require_once SNIPR_AFL_PATH . 'includes/class-link-in-bio.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-bio.php';
		require_once SNIPR_AFL_PATH . 'includes/class-public-links.php';
		require_once SNIPR_AFL_PATH . 'includes/class-bookmarklet.php';
		require_once SNIPR_AFL_PATH . 'includes/class-prettypay-checkout.php';
		require_once SNIPR_AFL_PATH . 'includes/class-monsterinsights-report.php';
		require_once SNIPR_AFL_PATH . 'includes/class-folder-sync.php';
		require_once SNIPR_AFL_PATH . 'includes/class-folders.php';
		require_once SNIPR_AFL_PATH . 'includes/class-password-gate.php';
		require_once SNIPR_AFL_PATH . 'includes/class-webhook-dispatcher.php';
		require_once SNIPR_AFL_PATH . 'includes/class-click-notifier.php';
		require_once SNIPR_AFL_PATH . 'includes/class-sparklines.php';
		require_once SNIPR_AFL_PATH . 'includes/class-title-fetcher.php';
		require_once SNIPR_AFL_PATH . 'includes/class-replacement-index.php';
		require_once SNIPR_AFL_PATH . 'includes/class-thirsty-import.php';
		require_once SNIPR_AFL_PATH . 'includes/class-pretty-links-import.php';
		require_once SNIPR_AFL_PATH . 'includes/class-link-presets.php';
		require_once SNIPR_AFL_PATH . 'includes/class-automator-integration.php';
		require_once SNIPR_AFL_PATH . 'includes/class-admin-folders.php';
	}

	public static function activate(): void {
		require_once SNIPR_AFL_PATH . 'includes/class-crypto.php';
		require_once SNIPR_AFL_PATH . 'includes/class-installer.php';
		require_once SNIPR_AFL_PATH . 'includes/class-link-repository.php';
		require_once SNIPR_AFL_PATH . 'includes/class-click-logger.php';
		require_once SNIPR_AFL_PATH . 'includes/class-link-health.php';
		require_once SNIPR_AFL_PATH . 'includes/class-health-alerts.php';
		require_once SNIPR_AFL_PATH . 'includes/class-stats-sync.php';
		require_once SNIPR_AFL_PATH . 'includes/class-redirect-handler.php';
		Snipr_Affiliate_Links_Installer::activate();
	}

	public static function deactivate(): void {
		require_once SNIPR_AFL_PATH . 'includes/class-installer.php';
		require_once SNIPR_AFL_PATH . 'includes/class-stats-sync.php';
		require_once SNIPR_AFL_PATH . 'includes/class-link-health.php';
		require_once SNIPR_AFL_PATH . 'includes/class-health-alerts.php';
		Snipr_Affiliate_Links_Installer::deactivate();
	}

	public function upgrade(): void {
		Snipr_Affiliate_Links_Installer::maybe_upgrade();
	}

	public function init(): void {
		Snipr_Affiliate_Links_Redirect_Handler::register_rewrite_rules();
		add_action( 'template_redirect', array( 'Snipr_Affiliate_Links_Pixel_Endpoint', 'maybe_render' ), 0 );
		add_action( 'template_redirect', array( 'Snipr_Affiliate_Links_Cloak_Page', 'maybe_render' ), 1 );
		add_action( 'template_redirect', array( 'Snipr_Affiliate_Links_Redirect_Handler', 'maybe_handle_redirect' ), 5 );
		Snipr_Affiliate_Links_Shortcode::register();
		Snipr_Affiliate_Links_Product_Box::register();
		Snipr_Affiliate_Links_Analytics_Bridge::register();
		Snipr_Affiliate_Links_Autolink::register();
		Snipr_Affiliate_Links_Disclaimers::register();
		Snipr_Affiliate_Links_Stats_Sync::register();
		Snipr_Affiliate_Links_Link_Health::register();
		Snipr_Affiliate_Links_Health_Alerts::register();
		Snipr_Affiliate_Links_Auto_Post_Link::register();
		Snipr_Affiliate_Links_Rest_Controller::register();
		Snipr_Affiliate_Links_Metabox::register();
		Snipr_Affiliate_Links_Gutenberg::register();
		Snipr_Affiliate_Links_Dashboard_Widget::register();
		Snipr_Affiliate_Links_Automator::register();
		Snipr_Affiliate_Links_Link_In_Bio::register();
		Snipr_Affiliate_Links_Admin_Bio::register();
		Snipr_Affiliate_Links_Public_Links::register();
		Snipr_Affiliate_Links_Bookmarklet::register();
		Snipr_Affiliate_Links_Webhook_Dispatcher::register();
		Snipr_Affiliate_Links_Click_Notifier::register();
		Snipr_Affiliate_Links_Automator_Integration::register();
		Snipr_Affiliate_Links_PrettyPay_Checkout::register();
		Snipr_Affiliate_Links_Stripe_Webhook::register();
		if ( method_exists( 'Snipr_Affiliate_Links_Social_Share', 'register' ) ) {
			Snipr_Affiliate_Links_Social_Share::register();
		}
	}

	public function register_admin_menu(): void {
		add_menu_page(
			Snipr_Affiliate_Links_Brand::NAME,
			Snipr_Affiliate_Links_Brand::NAME,
			'edit_posts',
			'snipr-affiliate-links-dashboard',
			array( 'Snipr_Affiliate_Links_Admin_Dashboard', 'render_page' ),
			SNIPR_AFL_URL . 'assets/images/snipr-mark.svg',
			58
		);

		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'Dashboard', 'snipr-affiliate-links' ), __( 'Dashboard', 'snipr-affiliate-links' ), 'edit_posts', 'snipr-affiliate-links-dashboard', array( 'Snipr_Affiliate_Links_Admin_Dashboard', 'render_page' ) );
		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'All Links', 'snipr-affiliate-links' ), __( 'All Links', 'snipr-affiliate-links' ), 'edit_posts', 'snipr-affiliate-links', array( 'Snipr_Affiliate_Links_Admin_Links', 'render_page' ) );
		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'Reports', 'snipr-affiliate-links' ), __( 'Reports', 'snipr-affiliate-links' ), 'edit_posts', 'snipr-affiliate-links-reports', array( 'Snipr_Affiliate_Links_Admin_Reports', 'render_page' ) );
		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'Import', 'snipr-affiliate-links' ), __( 'Import', 'snipr-affiliate-links' ), 'edit_posts', 'snipr-affiliate-links-import', array( 'Snipr_Affiliate_Links_Admin_Import', 'render_page' ) );
		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'Auto-Link', 'snipr-affiliate-links' ), __( 'Auto-Link', 'snipr-affiliate-links' ), 'edit_posts', 'snipr-affiliate-links-autolink', array( 'Snipr_Affiliate_Links_Autolink', 'render_admin_page' ) );
		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'Functions', 'snipr-affiliate-links' ), __( 'Functions', 'snipr-affiliate-links' ), 'edit_posts', 'snipr-affiliate-links-functions', array( 'Snipr_Affiliate_Links_Admin_Functions', 'render_page' ) );
		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'Folders', 'snipr-affiliate-links' ), __( 'Folders', 'snipr-affiliate-links' ), 'edit_posts', 'snipr-affiliate-links-folders', array( 'Snipr_Affiliate_Links_Admin_Folders', 'render_page' ) );
		add_submenu_page( 'snipr-affiliate-links-dashboard', __( 'Settings', 'snipr-affiliate-links' ), __( 'Settings', 'snipr-affiliate-links' ), 'manage_options', 'snipr-affiliate-links-settings', array( 'Snipr_Affiliate_Links_Admin_Settings', 'render_page' ) );
	}

	public function enqueue_admin_assets( string $hook ): void {
		if ( strpos( $hook, 'snipr-affiliate-links' ) === false && 'index.php' !== $hook ) {
			return;
		}
		wp_enqueue_style( 'snipr-afl-admin', SNIPR_AFL_URL . 'assets/css/admin.css', array(), SNIPR_AFL_VERSION );
		wp_enqueue_script( 'snipr-afl-admin', SNIPR_AFL_URL . 'assets/js/admin.js', array(), SNIPR_AFL_VERSION, true );
		wp_localize_script(
			'snipr-afl-admin',
			'SniprAflAdmin',
			array(
				'copied'       => __( 'Copied!', 'snipr-affiliate-links' ),
				'fetchTitle'   => __( 'Fetch title from destination', 'snipr-affiliate-links' ),
				'fetching'     => __( 'Fetching…', 'snipr-affiliate-links' ),
				'fetchNonce'   => wp_create_nonce( 'snipr_fetch_title' ),
				'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
			)
		);
		// Hide default .wrap padding when our app shell is active.
		wp_add_inline_style( 'snipr-afl-admin', '.snipr-afl-app .wrap { margin: 0; max-width: none; }' );
	}

	/** @param array<string> $links */
	public function action_links( array $links ): array {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'admin.php?page=snipr-affiliate-links-dashboard' ) ) . '">' . esc_html__( 'Dashboard', 'snipr-affiliate-links' ) . '</a>',
			'<a href="' . esc_url( admin_url( 'admin.php?page=snipr-affiliate-links-settings' ) ) . '">' . esc_html__( 'Settings', 'snipr-affiliate-links' ) . '</a>'
		);
		return $links;
	}

	/** @param array<string> $links @return array<string> */
	public function row_meta( array $links, string $file ): array {
		if ( plugin_basename( SNIPR_AFL_FILE ) !== $file ) {
			return $links;
		}
		$links[] = '<a href="' . esc_url( Snipr_Affiliate_Links_Brand::DOCS ) . '" target="_blank" rel="noopener">' . esc_html__( 'Documentation', 'snipr-affiliate-links' ) . '</a>';
		$links[] = '<a href="' . esc_url( Snipr_Affiliate_Links_Brand::URL ) . '" target="_blank" rel="noopener">snipr.sh</a>';
		return $links;
	}
}
