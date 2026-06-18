<?php
/**
 * Functions reference page — catalog theme.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Functions {

	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		$catalog = self::catalog();

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'Functions catalog', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Every capability in the plugin — grouped by feature area', 'snipr-affiliate-links' ),
				'theme'    => 'catalog',
			)
		);

		foreach ( $catalog as $group ) {
			Snipr_Affiliate_Links_Admin_Layout::section(
				array(
					'id'    => $group['id'],
					'title' => $group['title'],
					'desc'  => $group['desc'],
					'icon'  => $group['icon'],
					'badge' => count( $group['items'] ) . ' ' . __( 'functions', 'snipr-affiliate-links' ),
				),
				static function () use ( $group ) {
					echo '<table class="snipr-afl-fn-table widefat striped"><thead><tr><th>' . esc_html__( 'ID', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Function', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Description', 'snipr-affiliate-links' ) . '</th></tr></thead><tbody>';
					foreach ( $group['items'] as $item ) {
						echo '<tr><td><code>' . esc_html( $item['id'] ) . '</code></td><td><strong>' . esc_html( $item['name'] ) . '</strong></td><td>' . esc_html( $item['desc'] ) . '</td></tr>';
					}
					echo '</tbody></table>';
				}
			);
		}

		Snipr_Affiliate_Links_Admin_Layout::close();
	}

	/** @return array<int,array{id:string,title:string,desc:string,icon:string,items:array}> */
	private static function catalog(): array {
		return array(
			array(
				'id' => 'group-dual', 'title' => __( 'Dual-link system', 'snipr-affiliate-links' ), 'desc' => __( 'WordPress + snipr.sh mirrored links', 'snipr-affiliate-links' ), 'icon' => 'dashicons-randomize',
				'items' => array(
					array( 'id' => 'dual-url', 'name' => 'Dual URL publishing', 'desc' => 'Same slug on yoursite.com/go/ and snipr.sh/r/' ),
					array( 'id' => 'sync-create', 'name' => 'Create & sync', 'desc' => 'Local save + Snipr API create' ),
					array( 'id' => 'sync-update', 'name' => 'Update & sync', 'desc' => 'Edits propagate to Snipr' ),
					array( 'id' => 'sync-delete', 'name' => 'Delete & sync', 'desc' => 'Removes from both systems' ),
					array( 'id' => 'sync-resync', 'name' => 'Re-sync', 'desc' => 'Retry failed sync per link' ),
					array( 'id' => 'sync-resync-all', 'name' => 'Bulk re-sync', 'desc' => 'Sync all pending links' ),
					array( 'id' => 'sync-duplicate', 'name' => 'Duplicate', 'desc' => 'Clone link with new slug' ),
				),
			),
			array(
				'id' => 'group-wp', 'title' => __( 'WordPress redirects', 'snipr-affiliate-links' ), 'desc' => __( 'Pretty Links style on your domain', 'snipr-affiliate-links' ), 'icon' => 'dashicons-external',
				'items' => array(
					array( 'id' => 'wp-redirect', 'name' => 'Pretty URL redirect', 'desc' => '/go/{slug} rewrite rules' ),
					array( 'id' => 'wp-clicks', 'name' => 'WP click tracking', 'desc' => 'Counts redirects on your site' ),
					array( 'id' => 'url-prefix', 'name' => 'URL prefix', 'desc' => 'go, recommends, out…' ),
					array( 'id' => 'link-expiry', 'name' => 'Expiration', 'desc' => 'HTTP 410 after expiry date' ),
					array( 'id' => 'link-disable', 'name' => 'Enable/disable', 'desc' => 'Toggle link without deleting' ),
					array( 'id' => 'amazon-uncloak', 'name' => 'Amazon uncloak', 'desc' => 'Compliance direct redirect' ),
					array( 'id' => 'cloak-routing', 'name' => 'Cloak routing', 'desc' => 'Route through snipr.sh when cloaked' ),
				),
			),
			array(
				'id' => 'group-api', 'title' => __( 'Snipr API', 'snipr-affiliate-links' ), 'desc' => __( 'Cloud sync and analytics', 'snipr-affiliate-links' ), 'icon' => 'dashicons-cloud',
				'items' => array(
					array( 'id' => 'api-key', 'name' => 'API key', 'desc' => 'Encrypted Pro+ authentication' ),
					array( 'id' => 'api-test', 'name' => 'Connection test', 'desc' => 'Verify API key works' ),
					array( 'id' => 'api-clicks', 'name' => 'Click pull', 'desc' => 'Hourly cron + manual refresh' ),
					array( 'id' => 'api-qr', 'name' => 'QR codes', 'desc' => 'Download QR from Snipr' ),
				),
			),
			array(
				'id' => 'group-content', 'title' => __( 'Content insertion', 'snipr-affiliate-links' ), 'desc' => __( 'Shortcodes, blocks, auto-link', 'snipr-affiliate-links' ), 'icon' => 'dashicons-edit',
				'items' => array(
					array( 'id' => 'shortcode', 'name' => '[snipr_link]', 'desc' => 'Shortcode with slug/id' ),
					array( 'id' => 'gutenberg-block', 'name' => 'Gutenberg block', 'desc' => 'snipr/affiliate-link block' ),
					array( 'id' => 'autolink-keywords', 'name' => 'Auto-link', 'desc' => 'Keyword replacement in posts' ),
					array( 'id' => 'metabox-insert', 'name' => 'Post metabox', 'desc' => 'Sidebar shortcode helper' ),
					array( 'id' => 'csv-import', 'name' => 'CSV import', 'desc' => 'Bulk create dual links' ),
				),
			),
			array(
				'id' => 'group-dev', 'title' => __( 'Developer tools', 'snipr-affiliate-links' ), 'desc' => __( 'REST API, CLI, hooks', 'snipr-affiliate-links' ), 'icon' => 'dashicons-editor-code',
				'items' => array(
					array( 'id' => 'rest-api', 'name' => 'REST API', 'desc' => '/wp-json/snipr/v1/links' ),
					array( 'id' => 'cli-sync', 'name' => 'WP-CLI', 'desc' => 'wp snipr sync | stats' ),
					array( 'id' => 'hooks', 'name' => 'WordPress hooks', 'desc' => 'Filters & actions for extensions' ),
				),
			),
		);
	}
}
