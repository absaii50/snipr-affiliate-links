<?php
/**
 * Uninstall cleanup.
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

global $wpdb;
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'snipr_links' );
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'snipr_autolink_rules' );
$wpdb->query( 'DROP TABLE IF EXISTS ' . $wpdb->prefix . 'snipr_link_categories' );

$options = array(
	'snipr_afl_api_key',
	'snipr_afl_api_base',
	'snipr_afl_url_prefix',
	'snipr_afl_autolink_enabled',
	'snipr_afl_uncloak_amazon',
	'snipr_afl_default_utm_source',
	'snipr_afl_default_utm_medium',
	'snipr_afl_default_utm_campaign',
	'snipr_afl_db_version',
);
foreach ( $options as $opt ) {
	delete_option( $opt );
}

wp_clear_scheduled_hook( 'snipr_afl_sync_stats' );
