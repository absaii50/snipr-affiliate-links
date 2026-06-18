<?php
/**
 * Geo / device routing rules — synced to Snipr link rules API.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Rules_Service {

	/**
	 * @return array<int,array<string,mixed>>
	 */
	public static function get_local( int $link_id ): array {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		if ( ! $link || empty( $link->snipr_rules_json ) ) {
			return array();
		}
		$decoded = json_decode( (string) $link->snipr_rules_json, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	/**
	 * @param array<int,array<string,mixed>> $rules
	 */
	public static function save_local( int $link_id, array $rules ): void {
		Snipr_Affiliate_Links_Link_Repository::update(
			$link_id,
			array( 'snipr_rules_json' => wp_json_encode( array_values( $rules ) ) )
		);
	}

	/**
	 * Parse admin POST into Snipr rule payloads.
	 *
	 * @param array<string,mixed> $post
	 * @return array<int,array<string,mixed>>
	 */
	public static function parse_post( array $post ): array {
		$types         = isset( $post['rule_type'] ) && is_array( $post['rule_type'] ) ? $post['rule_type'] : array();
		$dests         = isset( $post['rule_destination'] ) && is_array( $post['rule_destination'] ) ? $post['rule_destination'] : array();
		$geo           = isset( $post['rule_countries'] ) && is_array( $post['rule_countries'] ) ? $post['rule_countries'] : array();
		$devices       = isset( $post['rule_devices'] ) && is_array( $post['rule_devices'] ) ? $post['rule_devices'] : array();
		$rotate_urls   = isset( $post['rule_rotate_urls'] ) && is_array( $post['rule_rotate_urls'] ) ? $post['rule_rotate_urls'] : array();
		$ab_a          = isset( $post['rule_ab_a'] ) && is_array( $post['rule_ab_a'] ) ? $post['rule_ab_a'] : array();
		$ab_b          = isset( $post['rule_ab_b'] ) && is_array( $post['rule_ab_b'] ) ? $post['rule_ab_b'] : array();
		$ab_split      = isset( $post['rule_ab_split'] ) && is_array( $post['rule_ab_split'] ) ? $post['rule_ab_split'] : array();
		$time_start    = isset( $post['rule_time_start'] ) && is_array( $post['rule_time_start'] ) ? $post['rule_time_start'] : array();
		$time_end      = isset( $post['rule_time_end'] ) && is_array( $post['rule_time_end'] ) ? $post['rule_time_end'] : array();
		$time_timezone = isset( $post['rule_time_timezone'] ) && is_array( $post['rule_time_timezone'] ) ? $post['rule_time_timezone'] : array();
		$time_days     = isset( $post['rule_time_days'] ) && is_array( $post['rule_time_days'] ) ? $post['rule_time_days'] : array();
		$rules         = array();

		foreach ( $types as $i => $type ) {
			$type = sanitize_key( (string) $type );
			$dest = esc_url_raw( (string) ( $dests[ $i ] ?? '' ) );

			if ( 'geo' === $type ) {
				if ( ! $dest ) {
					continue;
				}
				$countries = self::parse_countries( (string) ( $geo[ $i ] ?? '' ) );
				if ( ! $countries ) {
					continue;
				}
				self::append_rule(
					$rules,
					array(
						'type'           => 'geo',
						'destinationUrl' => $dest,
						'conditions'     => array( 'countries' => $countries ),
					)
				);
				continue;
			}

			if ( 'device' === $type ) {
				if ( ! $dest ) {
					continue;
				}
				$device = sanitize_key( (string) ( $devices[ $i ] ?? 'mobile' ) );
				if ( ! in_array( $device, array( 'mobile', 'desktop', 'tablet' ), true ) ) {
					$device = 'mobile';
				}
				self::append_rule(
					$rules,
					array(
						'type'           => 'device',
						'destinationUrl' => $dest,
						'conditions'     => array( 'devices' => array( $device ) ),
					)
				);
				continue;
			}

			if ( 'browser' === $type ) {
				if ( ! $dest ) {
					continue;
				}
				$browsers = self::parse_list( (string) ( $post['rule_browsers'][ $i ] ?? 'chrome' ) );
				if ( ! $browsers ) {
					continue;
				}
				self::append_rule(
					$rules,
					array(
						'type'           => 'browser',
						'destinationUrl' => $dest,
						'conditions'     => array( 'browsers' => $browsers ),
					)
				);
				continue;
			}

			if ( 'os' === $type ) {
				if ( ! $dest ) {
					continue;
				}
				$oses = self::parse_list( (string) ( $post['rule_oses'][ $i ] ?? 'ios' ) );
				if ( ! $oses ) {
					continue;
				}
				self::append_rule(
					$rules,
					array(
						'type'           => 'os',
						'destinationUrl' => $dest,
						'conditions'     => array( 'oses' => $oses ),
					)
				);
				continue;
			}

			if ( 'time' === $type ) {
				if ( ! $dest ) {
					continue;
				}
				$start = self::sanitize_hhmm( (string) ( $time_start[ $i ] ?? '' ) );
				$end   = self::sanitize_hhmm( (string) ( $time_end[ $i ] ?? '' ) );
				if ( ! $start || ! $end ) {
					continue;
				}
				$days = self::parse_days( (string) ( $time_days[ $i ] ?? '' ) );
				$tz   = sanitize_text_field( (string) ( $time_timezone[ $i ] ?? '' ) );
				if ( ! $tz ) {
					$tz = wp_timezone_string() ?: 'UTC';
				}
				self::append_rule(
					$rules,
					array(
						'type'           => 'time',
						'destinationUrl' => $dest,
						'conditions'     => array(
							'start'    => $start,
							'end'      => $end,
							'timezone' => $tz,
							'days'     => $days,
						),
					)
				);
				continue;
			}

			if ( 'ab' === $type ) {
				$dest_a = esc_url_raw( (string) ( $ab_a[ $i ] ?? '' ) );
				$dest_b = esc_url_raw( (string) ( $ab_b[ $i ] ?? '' ) );
				if ( ! $dest_a || ! $dest_b ) {
					continue;
				}
				$split_a  = max( 1, min( 99, (int) ( $ab_split[ $i ] ?? 50 ) ) );
				$split_b  = 100 - $split_a;
				self::append_rule(
					$rules,
					array(
						'type'           => 'ab',
						'destinationUrl' => $dest_a,
						'conditions'     => array( 'weight' => $split_a, 'variant' => 'a' ),
					)
				);
				self::append_rule(
					$rules,
					array(
						'type'           => 'ab',
						'destinationUrl' => $dest_b,
						'conditions'     => array( 'weight' => $split_b, 'variant' => 'b' ),
					)
				);
				continue;
			}

			if ( in_array( $type, array( 'rotate', 'rotator' ), true ) ) {
				$parsed = self::parse_rotate_targets( (string) ( $rotate_urls[ $i ] ?? '' ) );
				if ( ! $parsed && $dest ) {
					$parsed[] = array(
						'url'    => $dest,
						'weight' => 1,
					);
				}
				if ( ! $parsed ) {
					continue;
				}
				foreach ( array_slice( $parsed, 0, 20 ) as $target ) {
					self::append_rule(
						$rules,
						array(
							'type'           => 'rotator',
							'destinationUrl' => (string) $target['url'],
							'conditions'     => array( 'weight' => (int) $target['weight'] ),
						)
					);
				}
			}
		}

		return $rules;
	}

	/**
	 * @param array<int,array<string,mixed>> $rules
	 * @return true|WP_Error
	 */
	public static function push_to_snipr( string $snipr_link_id, array $rules ) {
		$client = new Snipr_Affiliate_Links_Api_Client();
		if ( ! $client->is_configured() ) {
			return new WP_Error( 'snipr_rules', __( 'API key not configured.', 'snipr-affiliate-links' ) );
		}
		return $client->put_rules( $snipr_link_id, self::normalize_for_api( $rules ) );
	}

	/**
	 * @param array<int,array<string,mixed>> $rules
	 * @return array<int,array<string,mixed>>
	 */
	private static function normalize_for_api( array $rules ): array {
		$normalized = array();
		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$type = sanitize_key( (string) ( $rule['type'] ?? '' ) );
			if ( 'rotate' === $type ) {
				$type = 'rotator';
			}
			$dest = esc_url_raw( (string) ( $rule['destinationUrl'] ?? '' ) );
			if ( ! $type || ! $dest ) {
				continue;
			}
			$normalized[] = array(
				'type'           => $type,
				'destinationUrl' => $dest,
				'conditions'     => is_array( $rule['conditions'] ?? null ) ? $rule['conditions'] : array(),
				'priority'       => count( $normalized ),
			);
		}
		return $normalized;
	}

	/**
	 * @param array<int,array<string,mixed>> $rules
	 * @param array<string,mixed>            $rule
	 */
	private static function append_rule( array &$rules, array $rule ): void {
		$rule['priority'] = count( $rules );
		$rules[]          = $rule;
	}

	/**
	 * @return array<int,string>
	 */
	private static function parse_list( string $raw ): array {
		$items = array_filter(
			array_map(
				static function ( $item ) {
					return sanitize_key( trim( (string) $item ) );
				},
				preg_split( '/[\s,]+/', $raw ) ?: array()
			)
		);
		return array_values( array_unique( $items ) );
	}

	/**
	 * @return array<int,string>
	 */
	private static function parse_countries( string $raw ): array {
		$countries = array_filter(
			array_map(
				static function ( $country ) {
					$country = strtoupper( trim( (string) $country ) );
					return preg_match( '/^[A-Z]{2}$/', $country ) ? $country : '';
				},
				preg_split( '/[\s,]+/', $raw ) ?: array()
			)
		);
		return array_values( array_unique( $countries ) );
	}

	private static function sanitize_hhmm( string $value ): string {
		$value = trim( $value );
		if ( ! preg_match( '/^\d{1,2}:\d{2}$/', $value ) ) {
			return '';
		}
		$parts = explode( ':', $value );
		$hour  = (int) ( $parts[0] ?? 0 );
		$min   = (int) ( $parts[1] ?? 0 );
		if ( $hour < 0 || $hour > 23 || $min < 0 || $min > 59 ) {
			return '';
		}
		return sprintf( '%02d:%02d', $hour, $min );
	}

	/**
	 * @return array<int,string>
	 */
	private static function parse_days( string $days_raw ): array {
		$days = array_filter(
			array_map(
				static function ( $day ) {
					$token = strtolower( trim( sanitize_key( (string) $day ) ) );
					$token = substr( $token, 0, 3 );
					return in_array( $token, array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ), true ) ? $token : '';
				},
				preg_split( '/[\s,]+/', $days_raw ) ?: array()
			)
		);
		return array_values( array_unique( $days ) );
	}

	/**
	 * @return array<int,array{url:string,weight:int}>
	 */
	private static function parse_rotate_targets( string $raw ): array {
		$targets = array();
		$lines   = preg_split( '/\r\n|\r|\n/', $raw ) ?: array();
		foreach ( $lines as $line ) {
			$line = trim( (string) $line );
			if ( '' === $line ) {
				continue;
			}
			$weight = 1;
			$url    = $line;
			if ( str_contains( $line, '|' ) ) {
				$parts  = array_map( 'trim', explode( '|', $line, 2 ) );
				$url    = (string) ( $parts[0] ?? '' );
				$weight = max( 1, (int) ( $parts[1] ?? 1 ) );
			}
			$url = esc_url_raw( $url );
			if ( ! $url ) {
				continue;
			}
			$targets[] = array(
				'url'    => $url,
				'weight' => $weight,
			);
			if ( count( $targets ) >= 20 ) {
				break;
			}
		}
		return $targets;
	}
}
