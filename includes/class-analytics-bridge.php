<?php
/**
 * Google Analytics + MonsterInsights click tracking bridge.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Analytics_Bridge {

	public static function register(): void {
		if ( ! get_option( 'snipr_afl_ga_enabled', '1' ) ) {
			return;
		}
		add_action( 'snipr_affiliate_click', array( self::class, 'on_click' ), 10, 2 );
		add_action( 'wp_enqueue_scripts', array( self::class, 'enqueue_tracker' ) );
		if ( self::monsterinsights_active() ) {
			add_filter( 'monsterinsights_frontend_tracking_options_analytics', array( self::class, 'monsterinsights_options' ) );
		}
	}

	public static function enqueue_tracker(): void {
		if ( is_admin() ) {
			return;
		}
		wp_register_script( 'snipr-afl-track', '', array(), SNIPR_AFL_VERSION, true );
		wp_enqueue_script( 'snipr-afl-track' );
		$event = sanitize_key( (string) get_option( 'snipr_afl_ga_event', 'snipr_affiliate_click' ) );
		wp_add_inline_script( 'snipr-afl-track', self::tracker_js( $event ) );
	}

	private static function tracker_js( string $event ): string {
		return "(function(){function fire(slug){if(typeof gtag==='function'){gtag('event','" . esc_js( $event ) . "',{link_slug:slug,event_category:'Snipr'});}if(typeof __gaTracker==='function'){__gaTracker('send','event','Snipr','" . esc_js( $event ) . "',slug);}else if(typeof ga==='function'){ga('send','event','Snipr','" . esc_js( $event ) . "',slug);}if(window.MonsterInsightsObject&&typeof monsterinsights_frontend_send_event==='function'){monsterinsights_frontend_send_event('event','Snipr','" . esc_js( $event ) . "',slug);}}document.addEventListener('click',function(e){var a=e.target.closest('a[data-snipr-link]');if(!a)return;fire(a.getAttribute('data-snipr-link'));});})();";
	}

	public static function on_click( int $link_id, string $source ): void {
		$link = Snipr_Affiliate_Links_Link_Repository::get( $link_id );
		if ( ! $link ) {
			return;
		}
		do_action( 'snipr_affiliate_ga_click', $link_id, $source, $link );
		if ( self::monsterinsights_active() && function_exists( 'monsterinsights_events_tracking_send_event' ) ) {
			monsterinsights_events_tracking_send_event(
				'snipr_affiliate_click',
				array(
					'event_category' => 'Snipr',
					'event_label'    => $link->slug,
					'link_id'        => $link_id,
					'source'         => $source,
				)
			);
		}
	}

	/** @param array<string,mixed> $options */
	public static function monsterinsights_options( array $options ): array {
		$options['snipr_affiliate_tracking'] = true;
		return $options;
	}

	public static function link_data_attr( object $link ): string {
		return ' data-snipr-link="' . esc_attr( $link->slug ) . '"';
	}

	public static function monsterinsights_active(): bool {
		return defined( 'MONSTERINSIGHTS_VERSION' ) || function_exists( 'monsterinsights_get_v4_id_to_output' ) || function_exists( 'monsterinsights_events_tracking_send_event' );
	}
}
