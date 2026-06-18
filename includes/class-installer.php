<?php
/**
 * Activation, schema migrations, cron scheduling.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Installer {

	public static function activate(): void {
		require_once SNIPR_AFL_PATH . 'includes/class-folders.php';
		require_once SNIPR_AFL_PATH . 'includes/class-bio-click-logger.php';
		require_once SNIPR_AFL_PATH . 'includes/class-conversion-store.php';
		self::create_tables();
		require_once SNIPR_AFL_PATH . 'includes/class-link-in-bio.php';
		require_once SNIPR_AFL_PATH . 'includes/class-public-links.php';
		Snipr_Affiliate_Links_Redirect_Handler::register_rewrite_rules();
		Snipr_Affiliate_Links_Link_In_Bio::register_rewrite_rule();
		Snipr_Affiliate_Links_Public_Links::register_rewrite_rule();
		flush_rewrite_rules();
		Snipr_Affiliate_Links_Stats_Sync::schedule();
		Snipr_Affiliate_Links_Link_Health::schedule();
		Snipr_Affiliate_Links_Health_Alerts::schedule();
		update_option( 'snipr_afl_db_version', SNIPR_AFL_VERSION );
	}

	public static function maybe_upgrade(): void {
		$current = (string) get_option( 'snipr_afl_db_version', '0' );
		if ( version_compare( $current, SNIPR_AFL_VERSION, '>=' ) ) {
			return;
		}
		self::create_tables();
		self::migrate_legacy_api_key();
		Snipr_Affiliate_Links_Stats_Sync::schedule();
		Snipr_Affiliate_Links_Link_Health::schedule();
		Snipr_Affiliate_Links_Health_Alerts::schedule();
		update_option( 'snipr_afl_db_version', SNIPR_AFL_VERSION );
	}

	private static function migrate_legacy_api_key(): void {
		$key = (string) get_option( 'snipr_afl_api_key', '' );
		if ( $key && 0 !== strpos( $key, 'enc:' ) ) {
			update_option( 'snipr_afl_api_key', Snipr_Affiliate_Links_Crypto::encrypt( $key ) );
		}
	}

	public static function create_tables(): void {
		global $wpdb;
		require_once SNIPR_AFL_PATH . 'includes/class-folders.php';
		require_once SNIPR_AFL_PATH . 'includes/class-bio-click-logger.php';
		require_once SNIPR_AFL_PATH . 'includes/class-conversion-store.php';
		$charset = $wpdb->get_charset_collate();
		$links   = Snipr_Affiliate_Links_Link_Repository::table_name();
		$rules   = Snipr_Affiliate_Links_Link_Repository::autolink_table();
		$cats    = Snipr_Affiliate_Links_Link_Repository::categories_table();

		$sql_links = "CREATE TABLE {$links} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			snipr_link_id char(36) DEFAULT NULL,
			slug varchar(191) NOT NULL,
			destination text NOT NULL,
			title varchar(255) DEFAULT '',
			snipr_url text DEFAULT NULL,
			category varchar(191) DEFAULT '',
			notes text DEFAULT NULL,
			utm_source varchar(100) DEFAULT '',
			utm_medium varchar(100) DEFAULT '',
			utm_campaign varchar(100) DEFAULT '',
			wp_clicks int unsigned NOT NULL DEFAULT 0,
			snipr_clicks int unsigned NOT NULL DEFAULT 0,
			snipr_unique_clicks int unsigned NOT NULL DEFAULT 0,
			is_cloaked tinyint(1) NOT NULL DEFAULT 0,
			uncloak_amazon tinyint(1) NOT NULL DEFAULT 0,
			nofollow tinyint(1) NOT NULL DEFAULT 1,
			new_tab tinyint(1) NOT NULL DEFAULT 0,
			sync_status varchar(20) NOT NULL DEFAULT 'pending',
			sync_error text DEFAULT NULL,
			enabled tinyint(1) NOT NULL DEFAULT 1,
			redirect_type varchar(3) NOT NULL DEFAULT '302',
			tags varchar(255) DEFAULT '',
			fallback_url text DEFAULT NULL,
			health_status varchar(20) NOT NULL DEFAULT 'unknown',
			health_checked_at datetime DEFAULT NULL,
			wp_redirect_mode varchar(20) NOT NULL DEFAULT 'http',
			forward_params tinyint(1) NOT NULL DEFAULT 1,
			bot_filter tinyint(1) NOT NULL DEFAULT 1,
			cloak_mode varchar(20) NOT NULL DEFAULT 'default',
			hide_referrer tinyint(1) NOT NULL DEFAULT 0,
			ga4_id varchar(32) DEFAULT '',
			gtm_id varchar(32) DEFAULT '',
			og_title varchar(120) DEFAULT '',
			og_image text DEFAULT NULL,
			snipr_rules_json longtext DEFAULT NULL,
			link_type varchar(20) NOT NULL DEFAULT 'affiliate',
			product_image text DEFAULT NULL,
			product_price varchar(50) DEFAULT '',
			product_description text DEFAULT NULL,
			product_button_text varchar(100) DEFAULT '',
			product_box_style varchar(20) NOT NULL DEFAULT 'card',
			expires_at datetime DEFAULT NULL,
			password_hash varchar(255) DEFAULT NULL,
			folder_id bigint(20) unsigned DEFAULT NULL,
			webhook_url text DEFAULT NULL,
			notify_email varchar(200) DEFAULT '',
			ios_deep_link text DEFAULT NULL,
			android_deep_link text DEFAULT NULL,
			disclaimer_text text DEFAULT NULL,
			stripe_embed_mode varchar(20) NOT NULL DEFAULT 'link',
			stripe_buy_button_id varchar(100) DEFAULT '',
			stripe_publishable_key varchar(120) DEFAULT '',
			stripe_currency varchar(3) DEFAULT 'USD',
			last_synced_at datetime DEFAULT NULL,
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug),
			KEY snipr_link_id (snipr_link_id),
			KEY category (category),
			KEY enabled (enabled)
		) {$charset};";

		$sql_rules = "CREATE TABLE {$rules} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			link_id bigint(20) unsigned NOT NULL,
			keyword varchar(255) NOT NULL,
			match_type varchar(20) NOT NULL DEFAULT 'keyword',
			max_replacements int unsigned NOT NULL DEFAULT 1,
			case_sensitive tinyint(1) NOT NULL DEFAULT 0,
			enabled tinyint(1) NOT NULL DEFAULT 1,
			PRIMARY KEY (id),
			KEY link_id (link_id),
			KEY keyword (keyword(191))
		) {$charset};";

		$sql_cats = "CREATE TABLE {$cats} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			slug varchar(191) NOT NULL,
			description text DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug)
		) {$charset};";

		$clicks = Snipr_Affiliate_Links_Click_Logger::table();
		$sql_clicks = "CREATE TABLE {$clicks} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			link_id bigint(20) unsigned NOT NULL,
			ip_hash char(64) DEFAULT '',
			user_agent varchar(512) DEFAULT '',
			referrer varchar(512) DEFAULT '',
			browser varchar(64) DEFAULT '',
			os varchar(64) DEFAULT '',
			click_source varchar(20) DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY link_id (link_id),
			KEY created_at (created_at)
		) {$charset};";

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$folders = Snipr_Affiliate_Links_Folders::table();
		$sql_folders = "CREATE TABLE {$folders} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			name varchar(191) NOT NULL,
			slug varchar(191) NOT NULL,
			snipr_folder_id char(36) DEFAULT NULL,
			color varchar(20) DEFAULT '#8b5cf6',
			created_at datetime NOT NULL,
			updated_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY slug (slug)
		) {$charset};";

		dbDelta( $sql_links );
		dbDelta( $sql_rules );
		dbDelta( $sql_cats );
		dbDelta( $sql_clicks );
		dbDelta( $sql_folders );

		$bio_clicks = Snipr_Affiliate_Links_Bio_Click_Logger::table();
		$sql_bio = "CREATE TABLE {$bio_clicks} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			link_id bigint(20) unsigned NOT NULL,
			slug varchar(191) DEFAULT '',
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			KEY link_id (link_id),
			KEY slug (slug),
			KEY created_at (created_at)
		) {$charset};";

		$conversions = Snipr_Affiliate_Links_Conversion_Store::table();
		$sql_conv = "CREATE TABLE {$conversions} (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			link_id bigint(20) unsigned NOT NULL DEFAULT 0,
			external_id varchar(191) DEFAULT '',
			event varchar(50) NOT NULL DEFAULT 'conversion',
			amount varchar(32) DEFAULT '',
			currency varchar(3) DEFAULT '',
			source varchar(20) NOT NULL DEFAULT 'stripe',
			status varchar(20) NOT NULL DEFAULT 'completed',
			payload_json longtext DEFAULT NULL,
			created_at datetime NOT NULL,
			PRIMARY KEY (id),
			UNIQUE KEY external_id (external_id),
			KEY link_id (link_id),
			KEY created_at (created_at)
		) {$charset};";

		dbDelta( $sql_bio );
		dbDelta( $sql_conv );
	}

	public static function deactivate(): void {
		Snipr_Affiliate_Links_Stats_Sync::unschedule();
		Snipr_Affiliate_Links_Link_Health::unschedule();
		Snipr_Affiliate_Links_Health_Alerts::unschedule();
		flush_rewrite_rules();
	}
}
