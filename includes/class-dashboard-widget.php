<?php
/**
 * WP Dashboard widget.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Dashboard_Widget {

	public static function register(): void {
		add_action( 'wp_dashboard_setup', array( self::class, 'add' ) );
	}

	public static function add(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		wp_add_dashboard_widget(
			'snipr_afl_overview',
			__( 'Snipr Affiliate Links', 'snipr-affiliate-links' ),
			array( self::class, 'render' )
		);
	}

	public static function render(): void {
		$s = Snipr_Affiliate_Links_Link_Repository::dashboard_stats();
		?>
		<ul class="snipr-afl-dash-stats">
			<li><strong><?php echo (int) $s['total_links']; ?></strong> <?php esc_html_e( 'links', 'snipr-affiliate-links' ); ?></li>
			<li><strong><?php echo number_format_i18n( (int) $s['total_wp_clicks'] ); ?></strong> <?php esc_html_e( 'WP clicks', 'snipr-affiliate-links' ); ?></li>
			<li><strong><?php echo number_format_i18n( (int) $s['total_snipr_clicks'] ); ?></strong> <?php esc_html_e( 'Snipr clicks', 'snipr-affiliate-links' ); ?></li>
		</ul>
		<p>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=snipr-affiliate-links-dashboard' ) ); ?>"><?php esc_html_e( 'Open dashboard', 'snipr-affiliate-links' ); ?></a>
			·
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=new' ) ); ?>"><?php esc_html_e( 'New link', 'snipr-affiliate-links' ); ?></a>
		</p>
		<?php
	}
}
