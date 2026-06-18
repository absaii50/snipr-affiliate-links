<?php
/**
 * Plugin Name:       Snipr Links
 * Plugin URI:        https://snipr.sh/wordpress
 * Description:       Pretty Links parity on your domain, synced to snipr.sh. Link in Bio, auto-linking, geo/device rules, disclaimers, social share, export, PrettyPay, product boxes & analytics.
 * Version:           4.4.0
 * Requires at least: 6.4
 * Requires PHP:      8.1
 * Author:            Snipr
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       snipr-affiliate-links
 */

defined( 'ABSPATH' ) || exit;

define( 'SNIPR_AFL_VERSION', '4.4.0' );
define( 'SNIPR_AFL_FILE', __FILE__ );
define( 'SNIPR_AFL_PATH', plugin_dir_path( __FILE__ ) );
define( 'SNIPR_AFL_URL', plugin_dir_url( __FILE__ ) );

require_once SNIPR_AFL_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, array( 'Snipr_Affiliate_Links_Plugin', 'activate' ) );
register_deactivation_hook( __FILE__, array( 'Snipr_Affiliate_Links_Plugin', 'deactivate' ) );

Snipr_Affiliate_Links_Plugin::instance();
