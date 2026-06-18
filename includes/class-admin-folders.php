<?php
/**
 * Admin folders management page.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Folders {

	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		if ( isset( $_POST['snipr_folder_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_folder_nonce'] ) ), 'snipr_folder' ) ) {
			$name = isset( $_POST['folder_name'] ) ? sanitize_text_field( wp_unslash( $_POST['folder_name'] ) ) : '';
			$id   = isset( $_POST['folder_id'] ) ? (int) $_POST['folder_id'] : 0;
			$color = isset( $_POST['folder_color'] ) ? sanitize_hex_color( wp_unslash( $_POST['folder_color'] ) ) : '#8b5cf6';
			if ( $name ) {
				Snipr_Affiliate_Links_Folders::upsert( $name, $id ?: null, null, $color ?: '#8b5cf6' );
			}
		}
		if ( isset( $_GET['pull_folders'] ) && check_admin_referer( 'snipr_pull_folders' ) ) {
			$n = Snipr_Affiliate_Links_Folder_Sync::pull_from_snipr();
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Pulled %d folders from Snipr.', 'snipr-affiliate-links' ), $n ) ) . '</p></div>';
		}
		if ( isset( $_GET['sync_folders'] ) && check_admin_referer( 'snipr_sync_folders' ) ) {
			$n = Snipr_Affiliate_Links_Folder_Sync::sync_all();
			echo '<div class="notice notice-success"><p>' . esc_html( sprintf( __( 'Synced %d folders to Snipr.', 'snipr-affiliate-links' ), $n ) ) . '</p></div>';
		}
		if ( isset( $_GET['delete_folder'] ) && isset( $_GET['_wpnonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ), 'delete_folder_' . (int) $_GET['delete_folder'] ) ) {
			Snipr_Affiliate_Links_Folders::delete( (int) $_GET['delete_folder'] );
		}
		$folders = Snipr_Affiliate_Links_Folders::all();
		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'Folders', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Organize links like Pretty Links Pro', 'snipr-affiliate-links' ),
				'theme'    => 'studio',
			)
		);
		echo '<form method="post" class="snipr-afl-card"><h3>' . esc_html__( 'Add folder', 'snipr-affiliate-links' ) . '</h3>';
		echo '<input type="text" name="folder_name" required placeholder="' . esc_attr__( 'Folder name', 'snipr-affiliate-links' ) . '" /> ';
		echo '<input type="color" name="folder_color" value="#8b5cf6" title="' . esc_attr__( 'Folder color', 'snipr-affiliate-links' ) . '" /> ';
		wp_nonce_field( 'snipr_folder', 'snipr_folder_nonce' );
		echo '<button type="submit" class="button button-primary">' . esc_html__( 'Save', 'snipr-affiliate-links' ) . '</button></form>';
		echo '<p><a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( 'sync_folders', '1' ), 'snipr_sync_folders' ) ) . '">' . esc_html__( 'Push folders to Snipr', 'snipr-affiliate-links' ) . '</a> ';
		echo '<a class="button" href="' . esc_url( wp_nonce_url( add_query_arg( 'pull_folders', '1' ), 'snipr_pull_folders' ) ) . '">' . esc_html__( 'Pull folders from Snipr', 'snipr-affiliate-links' ) . '</a></p>';
		echo '<table class="widefat striped" style="margin-top:1rem"><thead><tr><th>' . esc_html__( 'Name', 'snipr-affiliate-links' ) . '</th><th></th></tr></thead><tbody>';
		foreach ( $folders as $f ) {
			$del = wp_nonce_url( add_query_arg( 'delete_folder', (int) $f->id ), 'delete_folder_' . (int) $f->id );
			echo '<tr><td>' . esc_html( $f->name ) . '</td><td><a href="' . esc_url( $del ) . '" class="submitdelete">' . esc_html__( 'Delete', 'snipr-affiliate-links' ) . '</a></td></tr>';
		}
		echo '</tbody></table>';
		Snipr_Affiliate_Links_Admin_Layout::close();
	}
}
