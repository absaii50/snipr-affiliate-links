<?php
/**
 * Import — pipeline theme.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Import {

	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		if ( isset( $_POST['snipr_import_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_import_nonce'] ) ), 'snipr_import' ) ) {
			if ( ! empty( $_FILES['csv_file']['tmp_name'] ) ) {
				$r = Snipr_Affiliate_Links_Bulk_Import::import_csv( sanitize_text_field( wp_unslash( $_FILES['csv_file']['tmp_name'] ) ) );
				echo '<div class="notice notice-' . esc_attr( $r['ok'] ? 'success' : 'error' ) . '"><p>' . esc_html( $r['message'] ) . '</p></div>';
			}
		}
		if ( isset( $_POST['snipr_thirsty_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_thirsty_nonce'] ) ), 'snipr_thirsty' ) ) {
			if ( ! empty( $_FILES['thirsty_csv']['tmp_name'] ) ) {
				$tr = Snipr_Affiliate_Links_Thirsty_Import::import_csv( sanitize_text_field( wp_unslash( $_FILES['thirsty_csv']['tmp_name'] ) ) );
				echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'ThirstyAffiliates import: %1$d imported, %2$d skipped.', 'snipr-affiliate-links' ), $tr['imported'], $tr['skipped'] ) ) . '</p></div>';
			}
		}
		if ( isset( $_POST['snipr_pretty_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_pretty_nonce'] ) ), 'snipr_pretty' ) ) {
			if ( ! empty( $_FILES['pretty_csv']['tmp_name'] ) ) {
				$pr = Snipr_Affiliate_Links_Pretty_Links_Import::import_csv( sanitize_text_field( wp_unslash( $_FILES['pretty_csv']['tmp_name'] ) ) );
				echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Pretty Links import: %1$d imported, %2$d skipped.', 'snipr-affiliate-links' ), $pr['imported'], $pr['skipped'] ) ) . '</p></div>';
			}
		}

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'Bulk import', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Pipeline — CSV → WordPress + Snipr dual links', 'snipr-affiliate-links' ),
				'theme'    => 'pipeline',
			)
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'import-format', 'title' => __( 'CSV format', 'snipr-affiliate-links' ), 'desc' => __( 'Required columns and example row.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-media-spreadsheet' ),
			static function () {
				echo '<div class="snipr-afl-pipeline-steps">';
				echo '<div class="snipr-afl-step"><span>1</span>' . esc_html__( 'Prepare CSV', 'snipr-affiliate-links' ) . '</div>';
				echo '<div class="snipr-afl-step"><span>2</span>' . esc_html__( 'Upload file', 'snipr-affiliate-links' ) . '</div>';
				echo '<div class="snipr-afl-step"><span>3</span>' . esc_html__( 'Auto-sync Snipr', 'snipr-affiliate-links' ) . '</div>';
				echo '</div>';
				echo '<table class="snipr-afl-sample-csv widefat"><thead><tr><th>slug</th><th>destination</th><th>title</th><th>category</th></tr></thead>';
				echo '<tbody><tr><td>amazon-deal</td><td>https://amazon.com/dp/…</td><td>Best Deal</td><td>Electronics</td></tr></tbody></table>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::dual_url_banner();

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'csv-import', 'title' => __( 'Upload CSV', 'snipr-affiliate-links' ), 'desc' => __( 'Each row creates a dual link on WordPress and Snipr.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-upload', 'badge' => __( 'Bulk', 'snipr-affiliate-links' ) ),
			static function () {
				?>
				<form method="post" enctype="multipart/form-data" class="snipr-afl-upload-zone">
					<?php wp_nonce_field( 'snipr_import', 'snipr_import_nonce' ); ?>
					<div class="snipr-afl-drop">
						<span class="dashicons dashicons-cloud-upload"></span>
						<p><?php esc_html_e( 'Choose a .csv file', 'snipr-affiliate-links' ); ?></p>
						<input type="file" name="csv_file" accept=".csv,text/csv" required />
					</div>
					<p class="submit"><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Start import', 'snipr-affiliate-links' ); ?></button></p>
				</form>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'pretty-import', 'title' => __( 'Pretty Links migration', 'snipr-affiliate-links' ), 'desc' => __( 'Import exported Pretty Links CSV.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-migrate' ),
			static function () {
				?>
				<form method="post" enctype="multipart/form-data" class="snipr-afl-upload-zone">
					<?php wp_nonce_field( 'snipr_pretty', 'snipr_pretty_nonce' ); ?>
					<input type="file" name="pretty_csv" accept=".csv,text/csv" required />
					<p class="description"><?php esc_html_e( 'Supports slug, url/target, name/title columns from Pretty Links exports.', 'snipr-affiliate-links' ); ?></p>
					<p class="submit"><button type="submit" class="button button-secondary"><?php esc_html_e( 'Import Pretty Links CSV', 'snipr-affiliate-links' ); ?></button></p>
				</form>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'thirsty-import', 'title' => __( 'ThirstyAffiliates migration', 'snipr-affiliate-links' ), 'desc' => __( 'Import exported ThirstyAffiliates CSV.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-migrate' ),
			static function () {
				?>
				<form method="post" enctype="multipart/form-data" class="snipr-afl-upload-zone">
					<?php wp_nonce_field( 'snipr_thirsty', 'snipr_thirsty_nonce' ); ?>
					<input type="file" name="thirsty_csv" accept=".csv,text/csv" required />
					<p class="submit"><button type="submit" class="button button-secondary"><?php esc_html_e( 'Import ThirstyAffiliates CSV', 'snipr-affiliate-links' ); ?></button></p>
				</form>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::close();
	}
}
