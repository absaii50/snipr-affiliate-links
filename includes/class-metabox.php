<?php
/**
 * Post editor metabox — quick insert + disable autolink.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Metabox {

	public static function register(): void {
		add_action( 'add_meta_boxes', array( self::class, 'add' ) );
		add_action( 'save_post', array( self::class, 'save' ), 10, 2 );
	}

	public static function add(): void {
		foreach ( array( 'post', 'page' ) as $type ) {
			add_meta_box(
				'snipr_afl_links',
				__( 'Snipr Links', 'snipr-affiliate-links' ),
				array( self::class, 'render' ),
				$type,
				'side',
				'default'
			);
		}
	}

	public static function render( WP_Post $post ): void {
		wp_nonce_field( 'snipr_metabox', 'snipr_metabox_nonce' );
		$disabled = (bool) get_post_meta( $post->ID, '_snipr_autolink_disabled', true );
		$links    = Snipr_Affiliate_Links_Link_Repository::query( array( 'per_page' => 20 ) );
		?>
		<p>
			<label>
				<input type="checkbox" name="snipr_autolink_disabled" value="1" <?php checked( $disabled ); ?> />
				<?php esc_html_e( 'Disable auto-linking on this post', 'snipr-affiliate-links' ); ?>
			</label>
		</p>
		<?php if ( $links ) : ?>
			<p><strong><?php esc_html_e( 'Insert shortcode', 'snipr-affiliate-links' ); ?></strong></p>
			<select id="snipr-afl-metabox-select" class="widefat">
				<option value=""><?php esc_html_e( '— Select link —', 'snipr-affiliate-links' ); ?></option>
				<?php foreach ( $links as $l ) : ?>
					<option value="<?php echo esc_attr( $l->slug ); ?>"><?php echo esc_html( $l->title ?: $l->slug ); ?></option>
				<?php endforeach; ?>
			</select>
			<p><code id="snipr-afl-metabox-code" class="snipr-afl-code-preview">[snipr_link slug=""]</code></p>
			<button type="button" class="button snipr-afl-copy" data-target="#snipr-afl-metabox-code"><?php esc_html_e( 'Copy shortcode', 'snipr-affiliate-links' ); ?></button>
		<?php else : ?>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=new' ) ); ?>"><?php esc_html_e( 'Create your first link', 'snipr-affiliate-links' ); ?></a></p>
		<?php endif;
	}

	public static function save( int $post_id, WP_Post $post ): void {
		if ( ! isset( $_POST['snipr_metabox_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_metabox_nonce'] ) ), 'snipr_metabox' ) ) {
			return;
		}
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		if ( ! empty( $_POST['snipr_autolink_disabled'] ) ) {
			update_post_meta( $post_id, '_snipr_autolink_disabled', '1' );
		} else {
			delete_post_meta( $post_id, '_snipr_autolink_disabled' );
		}
	}
}
