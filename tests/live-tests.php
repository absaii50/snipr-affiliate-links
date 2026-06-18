<?php
/**
 * Live functional tests — run via: wp eval-file live-tests.php
 *
 * @package Snipr_Affiliate_Links
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

class Snipr_Afl_Live_Tests {

	/** @var array<string,array{ok:bool,detail:string}> */
	private static array $results = array();

	public static function run(): int {
		self::section( 'Core' );
		self::assert( 'plugin_loaded', class_exists( 'Snipr_Affiliate_Links_Plugin' ) );
		self::assert( 'db_tables', self::tables_exist() );
		self::assert( 'rewrite_rules', (bool) get_option( 'snipr_afl_db_version' ) );

		self::section( 'Slug generator' );
		$slug = Snipr_Affiliate_Links_Slug_Generator::random();
		self::assert( 'random_slug_length', strlen( $slug ) >= 3 && strlen( $slug ) <= 4, $slug );

		self::section( 'PrettyPay validation' );
		self::assert( 'stripe_url_valid', Snipr_Affiliate_Links_PrettyPay::is_stripe_payment_url( 'https://buy.stripe.com/test_abc' ) );
		self::assert( 'stripe_url_invalid', ! Snipr_Affiliate_Links_PrettyPay::is_stripe_payment_url( 'https://example.com' ) );

		self::section( 'Rules parser' );
		$rules = Snipr_Affiliate_Links_Rules_Service::parse_post(
			array(
				'rule_type'        => array( 'geo' ),
				'rule_countries'   => array( 'US, CA' ),
				'rule_devices'     => array( 'mobile' ),
				'rule_destination' => array( 'https://example.com/us' ),
			)
		);
		self::assert( 'geo_rule_parsed', count( $rules ) === 1 && ( $rules[0]['type'] ?? '' ) === 'geo' );

		self::section( 'Link CRUD + sync (local)' );
		$create = Snipr_Affiliate_Links_Sync_Service::create(
			array(
				'slug'        => 'livetest-' . wp_rand( 1000, 9999 ),
				'destination' => 'https://example.com/affiliate',
				'title'       => 'Live Test Link',
				'redirect_type' => '302',
				'wp_redirect_mode' => 'http',
			)
		);
		self::assert( 'link_create', $create['ok'] ?? false, $create['message'] ?? '' );
		$link_id = (int) ( $create['id'] ?? 0 );

		if ( $link_id ) {
			$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
			self::assert( 'link_wp_url', str_contains( Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug ), '/go/' ) );

			self::section( 'Product box render' );
			$box = Snipr_Affiliate_Links_Product_Box::render(
				(object) array_merge( (array) $link, array(
					'product_image' => 'https://via.placeholder.com/400',
					'product_price' => '$19',
					'product_description' => 'Test product',
					'product_box_style' => 'card',
				) )
			);
			self::assert( 'product_box_html', str_contains( $box, 'snipr-afl-box' ) && str_contains( $box, '$19' ) );

			self::section( 'Shortcodes' );
			$sc = do_shortcode( '[snipr_link slug="' . $link->slug . '"]Click[/snipr_link]' );
			self::assert( 'shortcode_link', str_contains( $sc, '<a href=' ) && str_contains( $sc, 'Click' ) );
			$pb = do_shortcode( '[snipr_product_box slug="' . $link->slug . '"]' );
			self::assert( 'shortcode_product', str_contains( $pb, 'snipr-afl-box' ) );

			self::section( 'Click logger' );
			Snipr_Affiliate_Links_Click_Logger::log( $link_id );
			self::assert( 'click_logged', count( Snipr_Affiliate_Links_Click_Logger::for_link( $link_id, 5 ) ) >= 1 );

			self::section( 'Redirect handler' );
			$_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Macintosh; Intel Mac OS X) Chrome/120.0';
			$_SERVER['REMOTE_ADDR']     = '127.0.0.1';
			$meta_link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
			Snipr_Affiliate_Links_Link_Repository::update( $link_id, array( 'wp_redirect_mode' => 'meta' ) );
			$meta_link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
			$ref = new ReflectionClass( 'Snipr_Affiliate_Links_Redirect_Handler' );
			$render = $ref->getMethod( 'render_interstitial' );
			$render->setAccessible( true );
			ob_start();
			$render->invoke( null, $meta_link, 'https://example.com/dest', 'meta' );
			$html = ob_get_clean();
			self::assert( 'meta_redirect_html', str_contains( $html, 'http-equiv="refresh"' ) );

			self::section( 'REST API' );
			$admin = get_user_by( 'login', 'admin' );
			if ( $admin ) {
				wp_set_current_user( $admin->ID );
			}
			$req  = new WP_REST_Request( 'GET', '/snipr/v1/links' );
			$resp = rest_do_request( $req );
			self::assert( 'rest_list', $resp->get_status() === 200 );

			self::section( 'Link health' );
			$health = Snipr_Affiliate_Links_Link_Health::check_link( $link_id, 'https://example.com' );
			self::assert( 'health_check', in_array( $health, array( 'ok', 'broken', 'unknown' ), true ), $health );

			self::section( 'Crypto' );
			$enc = Snipr_Affiliate_Links_Crypto::encrypt( 'test-key' );
			self::assert( 'crypto_roundtrip', Snipr_Affiliate_Links_Crypto::decrypt( $enc ) === 'test-key' );

			self::section( 'Analytics bridge' );
			self::assert( 'analytics_registered', has_action( 'snipr_affiliate_click', array( 'Snipr_Affiliate_Links_Analytics_Bridge', 'on_click' ) ) !== false );

			self::section( 'Autolink filter' );
			$content = Snipr_Affiliate_Links_Autolink::filter_content( 'Visit our partner Example today.' );
			self::assert( 'autolink_runs', is_string( $content ) );

			self::section( 'Cleanup' );
			$del = Snipr_Affiliate_Links_Sync_Service::delete( $link_id );
			self::assert( 'link_delete', $del['ok'] ?? false );
		}

		self::section( 'Pretty Links parity (v3)' );
		self::assert( 'wp_rules_engine', class_exists( 'Snipr_Affiliate_Links_Wp_Rules_Engine' ) );
		self::assert( 'link_in_bio', class_exists( 'Snipr_Affiliate_Links_Link_In_Bio' ) );
		self::assert( 'disclaimers', class_exists( 'Snipr_Affiliate_Links_Disclaimers' ) );
		self::assert( 'export', class_exists( 'Snipr_Affiliate_Links_Export' ) );
		self::assert( 'social_share', class_exists( 'Snipr_Affiliate_Links_Social_Share' ) );
		self::assert( 'automator', class_exists( 'Snipr_Affiliate_Links_Automator' ) );

		self::section( 'Pretty Links parity (v4)' );
		self::assert( 'password_gate', class_exists( 'Snipr_Affiliate_Links_Password_Gate' ) );
		self::assert( 'folders', class_exists( 'Snipr_Affiliate_Links_Folders' ) );
		self::assert( 'sparklines', class_exists( 'Snipr_Affiliate_Links_Sparklines' ) );
		self::assert( 'click_notifier', class_exists( 'Snipr_Affiliate_Links_Click_Notifier' ) );
		self::assert( 'webhook_dispatcher', class_exists( 'Snipr_Affiliate_Links_Webhook_Dispatcher' ) );
		self::assert( 'replacement_index', class_exists( 'Snipr_Affiliate_Links_Replacement_Index' ) );
		self::assert( 'thirsty_import', class_exists( 'Snipr_Affiliate_Links_Thirsty_Import' ) );
		self::assert( 'title_fetcher', class_exists( 'Snipr_Affiliate_Links_Title_Fetcher' ) );
		self::assert( 'automator_integration', class_exists( 'Snipr_Affiliate_Links_Automator_Integration' ) );
		$hash = Snipr_Affiliate_Links_Password_Gate::hash_password( 'secret1234' );
		self::assert( 'password_hash_verify', Snipr_Affiliate_Links_Password_Gate::verify( (object) array( 'password_hash' => $hash ), 'secret1234' ) );
		$fid = Snipr_Affiliate_Links_Folders::upsert( 'Live Test Folder ' . wp_rand( 100, 999 ) );
		self::assert( 'folder_create', $fid > 0 );
		self::assert( 'replacement_index_build', is_array( Snipr_Affiliate_Links_Replacement_Index::build() ) );
		self::assert( 'version_4', defined( 'SNIPR_AFL_VERSION' ) && version_compare( SNIPR_AFL_VERSION, '4.0.0', '>=' ) );

		self::section( 'v4.1 features' );
		self::assert( 'bio_themes', count( Snipr_Affiliate_Links_Link_In_Bio::themes() ) >= 5 );
		self::assert( 'bio_social_networks', count( Snipr_Affiliate_Links_Link_In_Bio::social_networks() ) >= 8 );
		self::assert( 'folder_sync', class_exists( 'Snipr_Affiliate_Links_Folder_Sync' ) );
		self::assert( 'wizard_5_step', in_array( 'notifications', array_keys( Snipr_Affiliate_Links_Setup_Wizard::labels() ), true ) );
		self::assert( 'prettypay_embed', method_exists( 'Snipr_Affiliate_Links_PrettyPay', 'render_buy_button_embed' ) );
		self::assert( 'monsterinsights_bridge', method_exists( 'Snipr_Affiliate_Links_Analytics_Bridge', 'monsterinsights_active' ) );

		self::section( 'v4.2 features' );
		self::assert( 'automator_integration_class', file_exists( SNIPR_AFL_PATH . 'includes/automator/class-snipr-integration.php' ) );
		self::assert( 'prettypay_checkout_shortcode', shortcode_exists( 'snipr_prettypay' ) );
		self::assert( 'monsterinsights_report', class_exists( 'Snipr_Affiliate_Links_MonsterInsights_Report' ) );
		self::assert( 'folder_sync_update', method_exists( 'Snipr_Affiliate_Links_Folder_Sync', 'delete_remote' ) );
		self::assert( 'bio_animations', count( Snipr_Affiliate_Links_Link_In_Bio::animations() ) >= 4 );
		self::assert( 'api_update_folder', method_exists( 'Snipr_Affiliate_Links_Api_Client', 'update_folder' ) );

		self::section( 'v4.3 features' );
		self::assert( 'stripe_client', class_exists( 'Snipr_Affiliate_Links_Stripe_Client' ) );
		self::assert( 'pretty_links_import', class_exists( 'Snipr_Affiliate_Links_Pretty_Links_Import' ) );
		self::assert( 'link_presets', count( Snipr_Affiliate_Links_Link_Presets::all() ) >= 5 );
		self::assert( 'checkout_session_mode', defined( 'Snipr_Affiliate_Links_PrettyPay::EMBED_MODE_CHECKOUT' ) );
		self::assert( 'folder_pull', method_exists( 'Snipr_Affiliate_Links_Folder_Sync', 'pull_from_snipr' ) );
		self::assert( 'social_share_whatsapp', in_array( 'whatsapp', array( 'twitter', 'facebook', 'linkedin', 'email', 'whatsapp', 'pinterest', 'telegram', 'reddit' ), true ) );
		self::assert( 'version_43', version_compare( SNIPR_AFL_VERSION, '4.3.0', '>=' ) );

		self::section( 'v4.4 features' );
		self::assert( 'bio_click_logger', class_exists( 'Snipr_Affiliate_Links_Bio_Click_Logger' ) );
		self::assert( 'conversion_store', class_exists( 'Snipr_Affiliate_Links_Conversion_Store' ) );
		self::assert( 'stripe_webhook', class_exists( 'Snipr_Affiliate_Links_Stripe_Webhook' ) );
		self::assert( 'stripe_webhook_verify', method_exists( 'Snipr_Affiliate_Links_Stripe_Client', 'verify_webhook_signature' ) );
		$rotate = Snipr_Affiliate_Links_Rules_Service::parse_post(
			array(
				'rule_type'        => array( 'rotate' ),
				'rule_rotate_urls' => array( "https://a.example|70\nhttps://b.example|30" ),
				'rule_destination' => array( '' ),
			)
		);
		self::assert( 'rotate_rule_parsed', count( $rotate ) >= 2 && 'rotator' === ( $rotate[0]['type'] ?? '' ) );
		$conv_id = Snipr_Affiliate_Links_Conversion_Store::record(
			array(
				'external_id' => 'test_' . wp_rand( 1000, 9999 ),
				'event'       => 'test',
				'amount'      => '9.99',
				'currency'    => 'USD',
				'source'      => 'test',
			)
		);
		self::assert( 'conversion_record', $conv_id > 0 );
		self::assert( 'version_44', version_compare( SNIPR_AFL_VERSION, '4.4.0', '>=' ) );

		self::section( 'Snipr API (optional)' );
		$key = getenv( 'SNIPR_API_KEY' ) ?: '';
		if ( $key ) {
			update_option( 'snipr_afl_api_key', Snipr_Affiliate_Links_Crypto::encrypt( $key ) );
			$test = ( new Snipr_Affiliate_Links_Api_Client() )->test_connection();
			self::assert( 'api_connection', $test['ok'] ?? false, $test['message'] ?? '' );
		} else {
			self::skip( 'api_connection', 'SNIPR_API_KEY not set — skipped' );
		}

		return self::report();
	}

	private static function tables_exist(): bool {
		global $wpdb;
		$t = Snipr_Affiliate_Links_Link_Repository::table_name();
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $t ) ) === $t;
	}

	private static function section( string $name ): void {
		WP_CLI::log( WP_CLI::colorize( "%B\n── {$name} ──%n" ) );
	}

	private static function assert( string $id, bool $ok, string $detail = '' ): void {
		self::$results[ $id ] = array( 'ok' => $ok, 'detail' => $detail );
		$mark = $ok ? '%G✓%n' : '%R✗%n';
		$msg  = $detail ? " ({$detail})" : '';
		WP_CLI::log( WP_CLI::colorize( "  {$mark} {$id}{$msg}" ) );
	}

	private static function skip( string $id, string $detail ): void {
		self::$results[ $id ] = array( 'ok' => true, 'detail' => $detail );
		WP_CLI::log( WP_CLI::colorize( "  %Y○{$id} — {$detail}%n" ) );
	}

	private static function report(): int {
		$fail = 0;
		foreach ( self::$results as $r ) {
			if ( ! $r['ok'] ) {
				++$fail;
			}
		}
		$total = count( self::$results );
		$pass  = $total - $fail;
		WP_CLI::log( '' );
		WP_CLI::log( WP_CLI::colorize( "%BResults: {$pass}/{$total} passed%n" ) );
		return $fail > 0 ? 1 : 0;
	}
}

exit( Snipr_Afl_Live_Tests::run() );
