<?php
/**
 * WordPress redirect rules engine for /go/{slug}.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Wp_Rules_Engine {

	/**
	 * @return array{destination:string,matched:bool}
	 */
	public static function evaluate( object $link, string $default_destination ): array {
		$rules = self::rules_from_link( $link );
		if ( ! $rules ) {
			return array(
				'destination' => $default_destination,
				'matched'     => false,
			);
		}

		$country = self::detect_country_code();
		$device  = self::detect_device_type();
		$browser = self::detect_browser();
		$os      = self::detect_os();

		$ab_rules      = array();
		$rotate_rules  = array();
		$rotate_urls   = array();

		foreach ( $rules as $rule ) {
			if ( ! is_array( $rule ) ) {
				continue;
			}
			$type = sanitize_key( (string) ( $rule['type'] ?? '' ) );
			$dest = self::sanitize_destination( (string) ( $rule['destinationUrl'] ?? '' ) );
			if ( ! $type ) {
				continue;
			}

			if ( 'geo' === $type && $dest && self::matches_geo_rule( $rule, $country ) ) {
				return array(
					'destination' => $dest,
					'matched'     => true,
				);
			}

			if ( 'device' === $type && $dest && self::matches_device_rule( $rule, $device ) ) {
				return array(
					'destination' => $dest,
					'matched'     => true,
				);
			}

			if ( 'browser' === $type && $dest && self::matches_string_list_rule( $rule, 'browsers', $browser ) ) {
				return array(
					'destination' => $dest,
					'matched'     => true,
				);
			}

			if ( 'os' === $type && $dest && self::matches_string_list_rule( $rule, 'oses', $os ) ) {
				return array(
					'destination' => $dest,
					'matched'     => true,
				);
			}

			if ( 'time' === $type && $dest && self::matches_time_rule( $rule ) ) {
				return array(
					'destination' => $dest,
					'matched'     => true,
				);
			}

			if ( 'ab' === $type && $dest ) {
				$ab_rules[] = $rule;
				continue;
			}

			if ( in_array( $type, array( 'rotate', 'rotator' ), true ) ) {
				if ( $dest ) {
					$rotate_rules[] = $rule;
				}
				$targets = is_array( $rule['conditions']['targets'] ?? null ) ? $rule['conditions']['targets'] : array();
				foreach ( $targets as $target ) {
					if ( ! is_array( $target ) ) {
						continue;
					}
					$target_url = self::sanitize_destination( (string) ( $target['url'] ?? '' ) );
					if ( ! $target_url ) {
						continue;
					}
					$rotate_urls[] = array(
						'destinationUrl' => $target_url,
						'conditions'     => array( 'weight' => $target['weight'] ?? 1 ),
					);
					if ( count( $rotate_urls ) >= 20 ) {
						break 2;
					}
				}
			}
		}

		$ab_pick = self::weighted_pick( $ab_rules );
		if ( $ab_pick && ! empty( $ab_pick['destinationUrl'] ) ) {
			$ab_destination = self::sanitize_destination( (string) $ab_pick['destinationUrl'] );
			if ( ! $ab_destination ) {
				return array(
					'destination' => $default_destination,
					'matched'     => false,
				);
			}
			return array(
				'destination' => $ab_destination,
				'matched'     => true,
			);
		}

		$candidates = $rotate_urls;
		if ( ! $candidates && $rotate_rules ) {
			$candidates = $rotate_rules;
		}
		$rotate_pick = self::weighted_pick( $candidates );
		if ( $rotate_pick && ! empty( $rotate_pick['destinationUrl'] ) ) {
			$rotate_destination = self::sanitize_destination( (string) $rotate_pick['destinationUrl'] );
			if ( ! $rotate_destination ) {
				return array(
					'destination' => $default_destination,
					'matched'     => false,
				);
			}
			return array(
				'destination' => $rotate_destination,
				'matched'     => true,
			);
		}

		return array(
			'destination' => $default_destination,
			'matched'     => false,
		);
	}

	/**
	 * @return array<int,array<string,mixed>>
	 */
	private static function rules_from_link( object $link ): array {
		if ( empty( $link->snipr_rules_json ) ) {
			return array();
		}
		$decoded = json_decode( (string) $link->snipr_rules_json, true );
		return is_array( $decoded ) ? $decoded : array();
	}

	private static function sanitize_destination( string $url ): string {
		$sanitized = esc_url_raw( $url );
		if ( ! $sanitized ) {
			return '';
		}
		$parts = wp_parse_url( $sanitized );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) ) {
			return '';
		}
		$scheme = strtolower( (string) $parts['scheme'] );
		return in_array( $scheme, array( 'http', 'https' ), true ) ? $sanitized : '';
	}

	private static function detect_country_code(): string {
		if ( ! empty( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
			$cf = strtoupper( trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) ) );
			if ( preg_match( '/^[A-Z]{2}$/', $cf ) ) {
				return $cf;
			}
		}

		$ip = '';
		if ( ! empty( $_SERVER['HTTP_CF_CONNECTING_IP'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_CONNECTING_IP'] ) );
		} elseif ( ! empty( $_SERVER['HTTP_X_FORWARDED_FOR'] ) ) {
			$forwarded = explode( ',', (string) wp_unslash( $_SERVER['HTTP_X_FORWARDED_FOR'] ) );
			$ip        = sanitize_text_field( trim( (string) ( $forwarded[0] ?? '' ) ) );
		} elseif ( ! empty( $_SERVER['REMOTE_ADDR'] ) ) {
			$ip = sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) );
		}

		if ( $ip && function_exists( 'geoip_country_code_by_name' ) ) {
			$geo = strtoupper( (string) geoip_country_code_by_name( $ip ) );
			if ( preg_match( '/^[A-Z]{2}$/', $geo ) ) {
				return $geo;
			}
		}

		if ( empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
			return '';
		}

		$lang_header = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) );
		$raw_tag     = trim( explode( ',', $lang_header )[0] ?? '' );
		if ( ! $raw_tag ) {
			return '';
		}
		if ( preg_match( '/^[a-z]{2}[-_][A-Z]{2}$/', $raw_tag ) ) {
			$parts = preg_split( '/[-_]/', $raw_tag );
			return strtoupper( (string) ( $parts[1] ?? '' ) );
		}
		$primary = strtolower( substr( $raw_tag, 0, 2 ) );
		$map     = array(
			'en' => 'US',
			'es' => 'ES',
			'fr' => 'FR',
			'de' => 'DE',
			'it' => 'IT',
			'pt' => 'BR',
			'nl' => 'NL',
			'ja' => 'JP',
			'ko' => 'KR',
			'zh' => 'CN',
			'ar' => 'SA',
			'ru' => 'RU',
		);
		return $map[ $primary ] ?? '';
	}

	private static function detect_device_type(): string {
		$ua = ! empty( $_SERVER['HTTP_USER_AGENT'] )
			? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) )
			: '';

		if ( ! $ua ) {
			return 'desktop';
		}
		if ( preg_match( '/ipad|tablet|kindle|silk|playbook/', $ua ) ) {
			return 'tablet';
		}
		if ( preg_match( '/mobile|iphone|ipod|android.+mobile|windows phone|blackberry/', $ua ) ) {
			return 'mobile';
		}
		return 'desktop';
	}

	private static function detect_browser(): string {
		$ua = ! empty( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( str_contains( $ua, 'edg/' ) ) {
			return 'edge';
		}
		if ( str_contains( $ua, 'chrome/' ) && ! str_contains( $ua, 'chromium' ) ) {
			return 'chrome';
		}
		if ( str_contains( $ua, 'firefox/' ) ) {
			return 'firefox';
		}
		if ( str_contains( $ua, 'safari/' ) && ! str_contains( $ua, 'chrome' ) ) {
			return 'safari';
		}
		return 'other';
	}

	private static function detect_os(): string {
		$ua = ! empty( $_SERVER['HTTP_USER_AGENT'] ) ? strtolower( (string) wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
		if ( str_contains( $ua, 'iphone' ) || str_contains( $ua, 'ipad' ) || str_contains( $ua, 'ipod' ) ) {
			return 'ios';
		}
		if ( str_contains( $ua, 'android' ) ) {
			return 'android';
		}
		if ( str_contains( $ua, 'windows' ) ) {
			return 'windows';
		}
		if ( str_contains( $ua, 'mac os' ) || str_contains( $ua, 'macintosh' ) ) {
			return 'macos';
		}
		if ( str_contains( $ua, 'linux' ) ) {
			return 'linux';
		}
		return 'other';
	}

	/**
	 * @param array<string,mixed> $rule
	 */
	private static function matches_geo_rule( array $rule, string $country ): bool {
		if ( ! $country ) {
			return false;
		}
		$conditions = is_array( $rule['conditions'] ?? null ) ? $rule['conditions'] : array();
		$countries  = is_array( $conditions['countries'] ?? null ) ? $conditions['countries'] : array();
		if ( ! $countries ) {
			return false;
		}
		$targets = array_map(
			static function ( $code ) {
				return strtoupper( sanitize_text_field( (string) $code ) );
			},
			$countries
		);
		return in_array( strtoupper( $country ), $targets, true );
	}

	/**
	 * @param array<string,mixed> $rule
	 */
	private static function matches_string_list_rule( array $rule, string $key, string $value ): bool {
		$conditions = is_array( $rule['conditions'] ?? null ) ? $rule['conditions'] : array();
		$list       = is_array( $conditions[ $key ] ?? null ) ? $conditions[ $key ] : array();
		if ( ! $list || ! $value ) {
			return false;
		}
		$targets = array_map(
			static function ( $item ) {
				return sanitize_key( (string) $item );
			},
			$list
		);
		return in_array( sanitize_key( $value ), $targets, true );
	}

	/**
	 * @param array<string,mixed> $rule
	 */
	private static function matches_device_rule( array $rule, string $device ): bool {
		$conditions = is_array( $rule['conditions'] ?? null ) ? $rule['conditions'] : array();
		$devices    = is_array( $conditions['devices'] ?? null ) ? $conditions['devices'] : array();
		if ( ! $devices ) {
			return false;
		}
		$targets = array_map(
			static function ( $item ) {
				return sanitize_key( (string) $item );
			},
			$devices
		);
		return in_array( sanitize_key( $device ), $targets, true );
	}

	/**
	 * @param array<string,mixed> $rule
	 */
	private static function matches_time_rule( array $rule ): bool {
		$conditions = is_array( $rule['conditions'] ?? null ) ? $rule['conditions'] : array();

		$timezone = (string) ( $conditions['timezone'] ?? wp_timezone_string() ?: 'UTC' );
		try {
			$now = new DateTimeImmutable( 'now', new DateTimeZone( $timezone ) );
		} catch ( Exception $e ) {
			$now = new DateTimeImmutable( 'now', new DateTimeZone( 'UTC' ) );
		}

		$days = is_array( $conditions['days'] ?? null ) ? $conditions['days'] : array();
		if ( $days ) {
			$allowed_day = array_map(
				static function ( $day ) {
					return substr( strtolower( sanitize_key( (string) $day ) ), 0, 3 );
				},
				$days
			);
			$current_day = strtolower( $now->format( 'D' ) );
			if ( ! in_array( $current_day, $allowed_day, true ) ) {
				return false;
			}
		}

		$start = (string) ( $conditions['start'] ?? '' );
		$end   = (string) ( $conditions['end'] ?? '' );
		if ( ! preg_match( '/^\d{2}:\d{2}$/', $start ) || ! preg_match( '/^\d{2}:\d{2}$/', $end ) ) {
			return false;
		}

		$start_parts   = explode( ':', $start );
		$end_parts     = explode( ':', $end );
		$current_parts = explode( ':', $now->format( 'H:i' ) );
		$start_minutes = ( (int) $start_parts[0] * 60 ) + (int) $start_parts[1];
		$end_minutes   = ( (int) $end_parts[0] * 60 ) + (int) $end_parts[1];
		$now_minutes   = ( (int) $current_parts[0] * 60 ) + (int) $current_parts[1];

		if ( $start_minutes === $end_minutes ) {
			return true;
		}
		if ( $start_minutes < $end_minutes ) {
			return $now_minutes >= $start_minutes && $now_minutes < $end_minutes;
		}
		return $now_minutes >= $start_minutes || $now_minutes < $end_minutes;
	}

	/**
	 * @param array<int,array<string,mixed>> $rules
	 * @return array<string,mixed>|null
	 */
	private static function weighted_pick( array $rules ): ?array {
		if ( ! $rules ) {
			return null;
		}
		$total = 0.0;
		foreach ( $rules as $rule ) {
			$total += self::rule_weight( $rule );
		}
		if ( $total <= 0 ) {
			return $rules[0] ?? null;
		}

		$threshold = ( mt_rand() / mt_getrandmax() ) * $total;
		foreach ( $rules as $rule ) {
			$threshold -= self::rule_weight( $rule );
			if ( $threshold <= 0 ) {
				return $rule;
			}
		}

		return $rules[ count( $rules ) - 1 ] ?? null;
	}

	/**
	 * @param array<string,mixed> $rule
	 */
	private static function rule_weight( array $rule ): float {
		$conditions = is_array( $rule['conditions'] ?? null ) ? $rule['conditions'] : array();
		$weight     = (float) ( $conditions['weight'] ?? 1 );
		return $weight > 0 ? $weight : 1.0;
	}
}
