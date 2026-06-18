<?php
/**
 * Deep integration tests — HTTP flows, edge cases, data integrity.
 *
 * @package Snipr_Affiliate_Links
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit( 1 );
}

class Snipr_Afl_Deep_Tests {

	/** @var array<string,array{ok:bool,detail:string}> */
	private static array $results = array();

	public static function run(): int {
		$base = self::site_base();

		self::section( 'Database integrity' );
		self::assert( 'links_table', self::table_exists( Snipr_Affiliate_Links_Link_Repository::table_name() ) );
		self::assert( 'clicks_table', self::table_exists( Snipr_Affiliate_Links_Click_Logger::table() ) );
		self::assert( 'bio_clicks_table', self::table_exists( Snipr_Affiliate_Links_Bio_Click_Logger::table() ) );
		self::assert( 'conversions_table', self::table_exists( Snipr_Affiliate_Links_Conversion_Store::table() ) );
		self::assert( 'folders_table', self::table_exists( Snipr_Affiliate_Links_Folders::table() ) );

		self::section( 'Link lifecycle' );
		$slug = 'deep-' . wp_rand( 10000, 99999 );
		$create = Snipr_Affiliate_Links_Sync_Service::create(
			array(
				'slug'             => $slug,
				'destination'      => 'https://example.com/deep-test',
				'title'            => 'Deep Test',
				'redirect_type'    => '302',
				'wp_redirect_mode'   => 'http',
				'nofollow'         => 1,
				'enabled'          => 1,
			)
		);
		self::assert( 'create_ok', $create['ok'] ?? false, $create['message'] ?? '' );
		$link_id = (int) ( $create['id'] ?? 0 );

		if ( $link_id ) {
			$dup = Snipr_Affiliate_Links_Sync_Service::duplicate( $link_id );
			self::assert( 'duplicate_ok', $dup['ok'] ?? false );
			if ( ! empty( $dup['id'] ) ) {
				Snipr_Affiliate_Links_Sync_Service::delete( (int) $dup['id'] );
			}

			$upd = Snipr_Affiliate_Links_Link_Repository::update(
				$link_id,
				array( 'title' => 'Deep Updated', 'tags' => 'test,deep' )
			);
			self::assert( 'update_ok', $upd );
			$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
			self::assert( 'tags_saved', str_contains( (string) ( $link->tags ?? '' ), 'deep' ) );

			self::section( 'HTTP redirect' );
			$code = self::http_head( $base . '/go/' . $slug );
			self::assert( 'redirect_30x', in_array( $code, array( 301, 302, 307 ), true ), (string) $code );

			self::section( 'Bio click attribution' );
			$before = Snipr_Affiliate_Links_Bio_Click_Logger::count_for_link( $link_id );
			self::http_head( $base . '/go/' . $slug . '?snipr_src=bio' );
			$after = Snipr_Affiliate_Links_Bio_Click_Logger::count_for_link( $link_id );
			self::assert( 'bio_click_logged', $after > $before, "{$before}→{$after}" );

			self::section( 'Password gate' );
			$hash = Snipr_Affiliate_Links_Password_Gate::hash_password( 'deeppass99' );
			Snipr_Affiliate_Links_Link_Repository::update( $link_id, array( 'password_hash' => $hash ) );
			$pw_code = self::http_head( $base . '/go/' . $slug );
			self::assert( 'password_blocks_redirect', ! in_array( $pw_code, array( 301, 302, 307 ), true ), (string) $pw_code );
			Snipr_Affiliate_Links_Link_Repository::update( $link_id, array( 'password_hash' => null ) );

			self::section( 'Rules engine' );
			$rules_json = wp_json_encode(
				array(
					array(
						'type'           => 'geo',
						'destinationUrl' => 'https://example.com/geo',
						'conditions'     => array( 'countries' => array( 'US' ) ),
					),
				)
			);
			Snipr_Affiliate_Links_Link_Repository::update( $link_id, array( 'snipr_rules_json' => $rules_json ) );
			$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
			$_SERVER['HTTP_CF_IPCOUNTRY'] = 'US';
			$eval = Snipr_Affiliate_Links_Wp_Rules_Engine::evaluate( $link, 'https://example.com/default' );
			self::assert( 'geo_rule_match', ( $eval['matched'] ?? false ) && str_contains( (string) ( $eval['destination'] ?? '' ), 'geo' ) );
			unset( $_SERVER['HTTP_CF_IPCOUNTRY'] );

			self::section( 'REST API write' );
			$admin = get_user_by( 'login', 'admin' );
			if ( $admin ) {
				wp_set_current_user( $admin->ID );
			}
			$req = new WP_REST_Request( 'GET', '/snipr/v1/links/' . $link_id );
			$resp = rest_do_request( $req );
			self::assert( 'rest_get_link', 200 === $resp->get_status() );

			self::section( 'Stripe webhook' );
			$url = self::internal_url( '/wp-json/snipr/v1/stripe-webhook' );
			self::assert( 'webhook_url_rest', str_contains( $url, '/wp-json/snipr/v1/stripe-webhook' ) );
			$empty = wp_remote_post(
				$url,
				array(
					'timeout' => 10,
					'body'    => '',
					'headers' => array( 'Content-Type' => 'application/json' ),
				)
			);
			$empty_code = is_wp_error( $empty ) ? 0 : wp_remote_retrieve_response_code( $empty );
			self::assert( 'webhook_rejects_empty', 400 === (int) $empty_code, (string) $empty_code );

			$payload = wp_json_encode(
				array(
					'id'   => 'evt_test_' . wp_rand( 1000, 9999 ),
					'type' => 'checkout.session.completed',
					'data' => array(
						'object' => array(
							'id'                  => 'cs_test_' . wp_rand( 1000, 9999 ),
							'client_reference_id' => 'snipr_' . $link_id,
							'amount_total'        => 1999,
							'currency'            => 'usd',
							'payment_status'      => 'paid',
						),
					),
				)
			);
			$wh = wp_remote_post(
				$url,
				array(
					'timeout' => 10,
					'body'    => $payload,
					'headers' => array( 'Content-Type' => 'application/json' ),
				)
			);
			$wh_code = is_wp_error( $wh ) ? 0 : wp_remote_retrieve_response_code( $wh );
			self::assert( 'webhook_accepts_event', 200 === (int) $wh_code, (string) $wh_code );

			self::section( 'Conversion dedup' );
			$ext = 'cs_test_dup_' . wp_rand( 1000, 9999 );
			$id1 = Snipr_Affiliate_Links_Conversion_Store::record(
				array( 'external_id' => $ext, 'event' => 'test', 'amount' => '10', 'currency' => 'USD' )
			);
			$id2 = Snipr_Affiliate_Links_Conversion_Store::record(
				array( 'external_id' => $ext, 'event' => 'test', 'amount' => '10', 'currency' => 'USD' )
			);
			self::assert( 'conversion_dedup', $id1 > 0 && 0 === $id2 );

			self::section( 'Imports & presets' );
			$csv = self::temp_csv( "slug,destination,title\nimport-deep,https://example.com/import,Import Deep\n" );
			$imp = Snipr_Affiliate_Links_Bulk_Import::import_csv( $csv );
			self::assert( 'csv_import', ( $imp['imported'] ?? 0 ) >= 1 );
			@unlink( $csv );
			$preset = Snipr_Affiliate_Links_Link_Presets::defaults_for( 'amazon' );
			self::assert( 'preset_amazon', ! empty( $preset['uncloak_amazon'] ) );

			self::section( 'Social & shortcodes' );
			$share = do_shortcode( '[snipr_share slug="' . $slug . '" networks="twitter,whatsapp"]' );
			self::assert( 'social_share_render', str_contains( $share, 'snipr-afl-share' ) && str_contains( $share, 'whatsapp' ) );
			self::assert( 'prettypay_shortcode_reg', shortcode_exists( 'snipr_prettypay' ) );

			self::section( 'Link in Bio page' );
			update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_SLUG, 'bio' );
			Snipr_Affiliate_Links_Link_In_Bio::register_rewrite_rule();
			flush_rewrite_rules( false );
			$bio_code = self::http_head( $base . '/bio' );
			self::assert( 'bio_page_ok', in_array( $bio_code, array( 200, 301, 302 ), true ), (string) $bio_code );
			$bio_html = Snipr_Affiliate_Links_Link_In_Bio::render_shortcode();
			self::assert( 'bio_html_markup', str_contains( $bio_html, 'snipr-afl-bio' ) );

			self::section( 'Cleanup' );
			$imported = Snipr_Affiliate_Links_Link_Repository::get_by_slug( 'import-deep' );
			if ( $imported ) {
				Snipr_Affiliate_Links_Sync_Service::delete( (int) $imported->id );
			}
			$del = Snipr_Affiliate_Links_Sync_Service::delete( $link_id );
			self::assert( 'delete_ok', $del['ok'] ?? false );
			self::assert( 'link_gone', null === Snipr_Affiliate_Links_Link_Repository::get( $link_id ) );
		}

		self::section( 'Stripe signature crypto' );
		$secret = 'whsec_test_secret_key_for_unit';
		$body   = '{"id":"evt_1"}';
		$ts     = (string) time();
		$sig    = hash_hmac( 'sha256', $ts . '.' . $body, $secret );
		$header = 't=' . $ts . ',v1=' . $sig;
		self::assert(
			'stripe_sig_valid',
			Snipr_Affiliate_Links_Stripe_Client::verify_webhook_signature( $body, $header, $secret )
		);
		self::assert(
			'stripe_sig_invalid',
			! Snipr_Affiliate_Links_Stripe_Client::verify_webhook_signature( $body, $header, 'wrong' )
		);

		self::section( 'Plugin file integrity' );
		$required = array(
			'includes/class-plugin.php',
			'includes/class-sync-service.php',
			'includes/class-stripe-webhook.php',
			'includes/automator/bootstrap.php',
			'uninstall.php',
		);
		$missing = array();
		foreach ( $required as $f ) {
			if ( ! file_exists( SNIPR_AFL_PATH . $f ) ) {
				$missing[] = $f;
			}
		}
		self::assert( 'required_files', ! $missing, implode( ', ', $missing ) );

		return self::report();
	}

	private static function site_base(): string {
		$env = getenv( 'SNIPR_TEST_BASE_URL' );
		if ( is_string( $env ) && $env !== '' ) {
			return rtrim( $env, '/' );
		}
		return rtrim( (string) get_option( 'home' ), '/' );
	}

	private static function internal_url( string $path ): string {
		return self::site_base() . $path;
	}

	private static function table_exists( string $table ): bool {
		global $wpdb;
		return $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) === $table;
	}

	private static function http_head( string $url ): int {
		$r = wp_remote_head( $url, array( 'timeout' => 15, 'redirection' => 0 ) );
		if ( is_wp_error( $r ) ) {
			return 0;
		}
		return (int) wp_remote_retrieve_response_code( $r );
	}

	private static function http_get( string $url ): string {
		$r = wp_remote_get( $url, array( 'timeout' => 15, 'redirection' => 5 ) );
		if ( is_wp_error( $r ) ) {
			return '';
		}
		return (string) wp_remote_retrieve_body( $r );
	}

	private static function temp_csv( string $content ): string {
		$path = sys_get_temp_dir() . '/snipr-deep-' . wp_rand( 1000, 9999 ) . '.csv';
		file_put_contents( $path, $content );
		return $path;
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
		WP_CLI::log( WP_CLI::colorize( "%BDeep results: {$pass}/{$total} passed%n" ) );
		return $fail > 0 ? 1 : 0;
	}
}

exit( Snipr_Afl_Deep_Tests::run() );
