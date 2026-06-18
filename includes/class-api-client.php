<?php
/**
 * HTTP client for Snipr REST API.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Api_Client {

	private string $api_key;
	private string $base_url;

	public function __construct( ?string $api_key = null, ?string $base_url = null ) {
		$stored         = $api_key ?? (string) get_option( 'snipr_afl_api_key', '' );
		$this->api_key  = Snipr_Affiliate_Links_Crypto::decrypt( $stored );
		$this->base_url = rtrim( $base_url ?? (string) get_option( 'snipr_afl_api_base', 'https://snipr.sh/api' ), '/' );
	}

	public function is_configured(): bool {
		return $this->api_key !== '';
	}

	public static function store_api_key( string $plain ): void {
		update_option( 'snipr_afl_api_key', Snipr_Affiliate_Links_Crypto::encrypt( trim( $plain ) ) );
	}

	/**
	 * @return array{ok:bool,message:string}
	 */
	public function test_connection(): array {
		if ( ! $this->is_configured() ) {
			return array( 'ok' => false, 'message' => __( 'API key is missing.', 'snipr-affiliate-links' ) );
		}
		$response = $this->request( 'GET', '/links' );
		if ( is_wp_error( $response ) ) {
			return array( 'ok' => false, 'message' => $response->get_error_message() );
		}
		$code = wp_remote_retrieve_response_code( $response );
		if ( $code >= 200 && $code < 300 ) {
			return array( 'ok' => true, 'message' => __( 'Connected to Snipr successfully.', 'snipr-affiliate-links' ) );
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$msg  = is_array( $body ) ? ( $body['message'] ?? $body['error'] ?? 'HTTP ' . $code ) : 'HTTP ' . $code;
		return array( 'ok' => false, 'message' => (string) $msg );
	}

	/**
	 * @return array<string,array{total:int,unique:int}>|WP_Error
	 */
	public function get_click_counts() {
		return $this->decode( $this->request( 'GET', '/links/clicks' ) );
	}

	/**
	 * @return array<string,mixed>|WP_Error
	 */
	public function check_slug( string $slug ) {
		return $this->decode( $this->request( 'GET', '/links/check-slug', null, array( 'slug' => $slug ) ) );
	}

	/**
	 * @param array<string,mixed> $payload
	 * @return array<string,mixed>|WP_Error
	 */
	public function create_link( array $payload ) {
		return $this->decode( $this->request( 'POST', '/links', $payload ) );
	}

	/**
	 * @param array<string,mixed> $payload
	 * @return array<string,mixed>|WP_Error
	 */
	public function update_link( string $snipr_id, array $payload ) {
		return $this->decode( $this->request( 'PUT', '/links/' . rawurlencode( $snipr_id ), $payload ) );
	}

	/**
	 * @return array<string,mixed>|WP_Error
	 */
	public function delete_link( string $snipr_id ) {
		return $this->decode( $this->request( 'DELETE', '/links/' . rawurlencode( $snipr_id ) ) );
	}

	public function qr_url( string $snipr_id ): string {
		return $this->base_url . '/links/' . rawurlencode( $snipr_id ) . '/qr';
	}

	/**
	 * @return array<int,array<string,mixed>>|WP_Error
	 */
	public function get_rules( string $snipr_id ) {
		$data = $this->decode( $this->request( 'GET', '/links/' . rawurlencode( $snipr_id ) . '/rules' ) );
		return is_wp_error( $data ) ? $data : ( is_array( $data ) ? $data : array() );
	}

	/**
	 * @param array<int,array<string,mixed>> $rules
	 * @return array<int,array<string,mixed>>|WP_Error
	 */
	public function put_rules( string $snipr_id, array $rules ) {
		return $this->decode( $this->request( 'PUT', '/links/' . rawurlencode( $snipr_id ) . '/rules', array( 'rules' => $rules ) ) );
	}

	/**
	 * @param array<string,string|int> $query
	 * @return array<string,mixed>|WP_Error
	 */
	public function get_conversions( array $query = array() ) {
		return $this->decode( $this->request( 'GET', '/conversions', null, $query ) );
	}

	/**
	 * @return array<string,array{sparkline:array<int,int>,topCountry:?string}>|WP_Error
	 */
	public function get_sparklines() {
		return $this->decode( $this->request( 'GET', '/links/sparklines' ) );
	}

	/**
	 * @return array<int,array<string,mixed>>|WP_Error
	 */
	public function get_folders() {
		return $this->decode( $this->request( 'GET', '/folders' ) );
	}

	/**
	 * @param array<string,mixed> $payload
	 * @return array<string,mixed>|WP_Error
	 */
	public function create_folder( array $payload ) {
		return $this->decode( $this->request( 'POST', '/folders', $payload ) );
	}

	/**
	 * @param array<string,mixed> $payload
	 * @return array<string,mixed>|WP_Error
	 */
	public function update_folder( string $snipr_id, array $payload ) {
		return $this->decode( $this->request( 'PUT', '/folders/' . rawurlencode( $snipr_id ), $payload ) );
	}

	/**
	 * @return array<string,mixed>|WP_Error
	 */
	public function delete_folder( string $snipr_id ) {
		return $this->decode( $this->request( 'DELETE', '/folders/' . rawurlencode( $snipr_id ) ) );
	}

	/**
	 * @param array<string,mixed>|null $body
	 * @param array<string,string|int> $query
	 * @return array<string,mixed>|WP_Error
	 */
	private function request( string $method, string $path, ?array $body = null, array $query = array() ) {
		$url = $this->base_url . $path;
		if ( $query ) {
			$url = add_query_arg( $query, $url );
		}
		$args = array(
			'method'  => $method,
			'timeout' => 25,
			'headers' => array(
				'X-API-Key'    => $this->api_key,
				'Content-Type' => 'application/json',
				'Accept'       => 'application/json',
				'User-Agent'   => 'SniprAffiliateLinks/' . SNIPR_AFL_VERSION . '; ' . home_url(),
			),
		);
		if ( null !== $body ) {
			$args['body'] = wp_json_encode( $body );
		}
		return wp_remote_request( $url, $args );
	}

	/**
	 * @return array<string,mixed>|WP_Error
	 */
	private function decode( $response ) {
		if ( is_wp_error( $response ) ) {
			return $response;
		}
		$code = wp_remote_retrieve_response_code( $response );
		$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $code < 200 || $code >= 300 ) {
			$msg = is_array( $data ) ? ( $data['message'] ?? $data['error'] ?? 'Request failed' ) : 'Request failed';
			return new WP_Error( 'snipr_api_error', (string) $msg, array( 'status' => $code ) );
		}
		return is_array( $data ) ? $data : array();
	}
}
