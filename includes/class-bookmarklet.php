<?php
/**
 * Bookmarklet generator and handler.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Bookmarklet {

	private const TOKEN_META_KEY = 'snipr_afl_bookmarklet_token';

	public static function register(): void {
		add_action( 'admin_notices', array( self::class, 'render_settings_notice' ) );
		add_action( 'admin_post_snipr_afl_bookmarklet_create', array( self::class, 'handle_request' ) );
		add_action( 'wp_ajax_snipr_afl_fetch_title', array( self::class, 'ajax_fetch_title' ) );
	}

	public static function render_settings_notice(): void {
		if ( ! is_admin() || ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		$page = sanitize_key( wp_unslash( $_GET['page'] ?? '' ) );
		if ( 'snipr-affiliate-links-settings' !== $page ) {
			return;
		}

		$js = self::bookmarklet_js();
		echo '<div class="notice notice-info"><p><strong>' . esc_html__( 'Quick Link Bookmarklet', 'snipr-affiliate-links' ) . '</strong></p>';
		echo '<p>' . esc_html__( 'Drag this to your bookmarks bar. When clicked on any page, it creates a Snipr link from that page URL.', 'snipr-affiliate-links' ) . '</p>';
		echo '<p><a class="button button-secondary" href="' . esc_attr( $js ) . '">' . esc_html( get_option( 'snipr_afl_bookmarklet_label', __( 'Create with Snipr', 'snipr-affiliate-links' ) ) ) . '</a></p>';
		echo '</div>';
	}

	public static function handle_request(): void {
		if ( ! is_user_logged_in() ) {
			wp_die( esc_html__( 'Log in to use this bookmarklet.', 'snipr-affiliate-links' ), 403 );
		}
		if ( ! self::can_create() ) {
			wp_die( esc_html__( 'You do not have permission to create links.', 'snipr-affiliate-links' ), 403 );
		}

		$user_id = get_current_user_id();
		$token   = sanitize_text_field( wp_unslash( $_GET['token'] ?? '' ) );
		$stored  = (string) get_user_meta( $user_id, self::TOKEN_META_KEY, true );
		if ( '' === $token || '' === $stored || ! hash_equals( $stored, $token ) ) {
			wp_die( esc_html__( 'Invalid bookmarklet token.', 'snipr-affiliate-links' ), 403 );
		}

		$destination = esc_url_raw( wp_unslash( $_GET['url'] ?? '' ) );
		$title       = sanitize_text_field( wp_unslash( $_GET['title'] ?? '' ) );
		$slug        = sanitize_title( wp_unslash( $_GET['slug'] ?? '' ) );

		$result = Snipr_Affiliate_Links_Sync_Service::create(
			array(
				'destination' => $destination,
				'title'       => $title,
				'slug'        => $slug,
				'enabled'     => true,
				'new_tab'     => true,
				'nofollow'    => true,
			)
		);

		$status  = $result['ok'] ? 200 : 422;
		$message = $result['message'] ?? __( 'Unknown response.', 'snipr-affiliate-links' );
		status_header( $status );
		nocache_headers();
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width,initial-scale=1">
			<title><?php esc_html_e( 'Snipr Bookmarklet', 'snipr-affiliate-links' ); ?></title>
			<style>
				body{font-family:system-ui,-apple-system,Segoe UI,Roboto,sans-serif;padding:20px;max-width:680px;margin:0 auto;line-height:1.5}
				.ok{color:#166534}.err{color:#b91c1c}
			</style>
		</head>
		<body>
			<h1><?php esc_html_e( 'Snipr Bookmarklet', 'snipr-affiliate-links' ); ?></h1>
			<p class="<?php echo esc_attr( $result['ok'] ? 'ok' : 'err' ); ?>"><?php echo esc_html( $message ); ?></p>
			<?php if ( ! empty( $result['wp_url'] ) ) : ?>
				<p><strong><?php esc_html_e( 'WordPress URL:', 'snipr-affiliate-links' ); ?></strong> <a href="<?php echo esc_url( $result['wp_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $result['wp_url'] ); ?></a></p>
			<?php endif; ?>
			<?php if ( ! empty( $result['snipr_url'] ) ) : ?>
				<p><strong><?php esc_html_e( 'Snipr URL:', 'snipr-affiliate-links' ); ?></strong> <a href="<?php echo esc_url( $result['snipr_url'] ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $result['snipr_url'] ); ?></a></p>
			<?php endif; ?>
			<p><a href="<?php echo esc_url( admin_url( 'admin.php?page=snipr-affiliate-links' ) ); ?>"><?php esc_html_e( 'Go to Links', 'snipr-affiliate-links' ); ?></a></p>
		</body>
		</html>
		<?php
		exit;
	}

	public static function bookmarklet_js(): string {
		$token = self::user_token( get_current_user_id() );
		$label = (string) get_option( 'snipr_afl_bookmarklet_label', __( 'Create with Snipr', 'snipr-affiliate-links' ) );
		$base  = add_query_arg(
			array(
				'action' => 'snipr_afl_bookmarklet_create',
				'token'  => $token,
			),
			admin_url( 'admin-post.php' )
		);
		$base_js = wp_json_encode( $base );
		$label_js = wp_json_encode( $label );
		return "javascript:(function(){var b={$base_js};var u=encodeURIComponent(window.location.href);var t=encodeURIComponent(document.title||'');var s=window.prompt('Slug (optional)','');var x=b+'&url='+u+'&title='+t;if(s){x+='&slug='+encodeURIComponent(s);}window.open(x,'_blank','noopener');})();";
	}

	public static function ajax_fetch_title(): void {
		check_ajax_referer( 'snipr_fetch_title', 'nonce' );
		if ( ! current_user_can( 'edit_posts' ) ) {
			wp_send_json_error( array( 'message' => 'Forbidden' ), 403 );
		}
		$url = isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '';
		$title = $url ? Snipr_Affiliate_Links_Title_Fetcher::from_url( $url ) : '';
		if ( ! $title ) {
			wp_send_json_error( array( 'message' => __( 'Could not fetch title.', 'snipr-affiliate-links' ) ) );
		}
		wp_send_json_success( array( 'title' => $title ) );
	}

	private static function user_token( int $user_id ): string {
		$token = (string) get_user_meta( $user_id, self::TOKEN_META_KEY, true );
		if ( '' === $token ) {
			$token = wp_generate_password( 32, false, false );
			update_user_meta( $user_id, self::TOKEN_META_KEY, $token );
		}
		return $token;
	}

	private static function can_create(): bool {
		$cap = (string) apply_filters( 'snipr_afl_public_create_capability', 'edit_posts' );
		return current_user_can( $cap );
	}
}
