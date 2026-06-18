<?php
/**
 * Dashboard — analytics theme.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Dashboard {

	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		Snipr_Affiliate_Links_Admin_Wizard::handle_actions();

		if ( isset( $_GET['sync_stats'] ) && check_admin_referer( 'snipr_sync_stats' ) ) {
			Snipr_Affiliate_Links_Stats_Sync::run();
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Stats refreshed from Snipr.', 'snipr-affiliate-links' ) . '</p></div>';
		}
		if ( isset( $_GET['resync_all'] ) && check_admin_referer( 'snipr_resync_all' ) ) {
			$r = Snipr_Affiliate_Links_Sync_Service::resync_all();
			echo '<div class="notice notice-success"><p>' . esc_html( $r['message'] ) . '</p></div>';
		}

		$stats  = Snipr_Affiliate_Links_Link_Repository::dashboard_stats();
		$recent = Snipr_Affiliate_Links_Link_Repository::query( array( 'per_page' => 6 ) );
		$sparklines = Snipr_Affiliate_Links_Sparklines::fetch();

		$actions = '<a href="' . esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=new' ) ) . '" class="button button-primary">' . esc_html__( 'New link', 'snipr-affiliate-links' ) . '</a>';

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => Snipr_Affiliate_Links_Brand::NAME,
				'subtitle' => Snipr_Affiliate_Links_Brand::TAGLINE,
				'theme'    => 'analytics',
				'actions'  => $actions,
			)
		);

		Snipr_Affiliate_Links_Admin_Wizard::render_section();

		Snipr_Affiliate_Links_Admin_Layout::section(
			array(
				'id'    => 'dashboard-stats',
				'title' => __( 'Performance metrics', 'snipr-affiliate-links' ),
				'desc'  => __( 'Aggregate clicks and sync health across all dual links.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-chart-bar',
			),
			static function () use ( $stats ) {
				?>
				<div class="snipr-afl-metric-row">
					<div class="snipr-afl-metric snipr-afl-metric-purple"><span><?php esc_html_e( 'Total links', 'snipr-affiliate-links' ); ?></span><strong><?php echo (int) $stats['total_links']; ?></strong></div>
					<div class="snipr-afl-metric snipr-afl-metric-blue"><span><?php esc_html_e( 'WP clicks', 'snipr-affiliate-links' ); ?></span><strong><?php echo number_format_i18n( (int) $stats['total_wp_clicks'] ); ?></strong></div>
					<div class="snipr-afl-metric snipr-afl-metric-teal"><span><?php esc_html_e( 'Snipr clicks', 'snipr-affiliate-links' ); ?></span><strong><?php echo number_format_i18n( (int) $stats['total_snipr_clicks'] ); ?></strong></div>
					<div class="snipr-afl-metric snipr-afl-metric-green"><span><?php esc_html_e( 'Synced', 'snipr-affiliate-links' ); ?></span><strong><?php echo (int) $stats['synced']; ?><small>/<?php echo (int) $stats['total_links']; ?></small></strong></div>
					<?php if ( (int) $stats['errors'] > 0 ) : ?>
						<div class="snipr-afl-metric snipr-afl-metric-red"><span><?php esc_html_e( 'Sync errors', 'snipr-affiliate-links' ); ?></span><strong><?php echo (int) $stats['errors']; ?></strong></div>
					<?php endif; ?>
				</div>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::dual_url_banner();

		if ( $sparklines ) {
			Snipr_Affiliate_Links_Admin_Layout::section(
				array(
					'id'    => 'click-trends',
					'title' => __( '7-day click trends', 'snipr-affiliate-links' ),
					'desc'  => __( 'Sparklines from Snipr analytics.', 'snipr-affiliate-links' ),
					'icon'  => 'dashicons-chart-line',
				),
				static function () use ( $sparklines ) {
					echo '<div class="snipr-afl-sparkline-grid">';
					$shown = 0;
					foreach ( $sparklines as $slug => $meta ) {
						if ( $shown >= 8 ) {
							break;
						}
						if ( ! is_array( $meta ) || empty( $meta['sparkline'] ) ) {
							continue;
						}
						$svg = Snipr_Affiliate_Links_Sparklines::render_svg( $meta['sparkline'] );
						echo '<div class="snipr-afl-sparkline-card"><strong>' . esc_html( (string) $slug ) . '</strong>' . $svg . '</div>';
						++$shown;
					}
					echo '</div>';
				}
			);
		}

		Snipr_Affiliate_Links_Admin_Layout::section(
			array(
				'id'    => 'recent-links',
				'title' => __( 'Recent links', 'snipr-affiliate-links' ),
				'desc'  => __( 'Latest dual links — click to edit.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-clock',
			),
			static function () use ( $recent ) {
				if ( ! $recent ) {
					echo '<p class="snipr-afl-empty">' . esc_html__( 'No links yet. Create your first dual link.', 'snipr-affiliate-links' ) . '</p>';
					return;
				}
				echo '<div class="snipr-afl-timeline">';
				foreach ( $recent as $l ) {
					$edit = admin_url( 'admin.php?page=snipr-affiliate-links&action=edit&id=' . (int) $l->id );
					echo '<a class="snipr-afl-timeline-item" href="' . esc_url( $edit ) . '">';
					echo '<strong>' . esc_html( $l->title ?: $l->slug ) . '</strong>';
					echo '<span>' . (int) $l->wp_clicks . ' WP · ' . (int) $l->snipr_clicks . ' Snipr</span>';
					echo '<em class="snipr-afl-badge snipr-afl-badge-' . ( 'synced' === $l->sync_status ? 'green' : 'amber' ) . '">' . esc_html( $l->sync_status ) . '</em>';
					echo '</a>';
				}
				echo '</div>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array(
				'id'    => 'quick-actions',
				'title' => __( 'Quick actions', 'snipr-affiliate-links' ),
				'desc'  => __( 'One-click maintenance tasks.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-performance',
			),
			static function () {
				$items = array(
					array( __( 'Refresh Snipr stats', 'snipr-affiliate-links' ), wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links-dashboard&sync_stats=1' ), 'snipr_sync_stats' ), 'dashicons-update' ),
					array( __( 'Re-sync all pending', 'snipr-affiliate-links' ), wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links-dashboard&resync_all=1' ), 'snipr_resync_all' ), 'dashicons-cloud-upload' ),
					array( __( 'Manage auto-links', 'snipr-affiliate-links' ), admin_url( 'admin.php?page=snipr-affiliate-links-autolink' ), 'dashicons-editor-spellcheck' ),
					array( __( 'Import CSV', 'snipr-affiliate-links' ), admin_url( 'admin.php?page=snipr-affiliate-links-import' ), 'dashicons-upload' ),
				);
				echo '<div class="snipr-afl-action-grid">';
				foreach ( $items as $item ) {
					echo '<a class="snipr-afl-action-card" href="' . esc_url( $item[1] ) . '"><span class="dashicons ' . esc_attr( $item[2] ) . '"></span>' . esc_html( $item[0] ) . '</a>';
				}
				echo '</div>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::close();
	}
}
