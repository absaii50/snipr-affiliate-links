<?php
/**
 * Public link creation for logged-in users.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Public_Links {

	public static function register(): void {
		add_shortcode( 'snipr_create_link', array( self::class, 'render_shortcode' ) );
		self::register_rewrite_rule();
		add_filter( 'query_vars', array( self::class, 'register_query_vars' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_render_page' ) );
	}

	public static function register_rewrite_rule(): void {
		$prefix = trim( (string) get_option( 'snipr_afl_url_prefix', 'go' ), '/' );
		add_rewrite_rule(
			'^' . preg_quote( $prefix, '/' ) . '/create/?$',
			'index.php?snipr_afl_create=1',
			'top'
		);
	}

	/** @param array<string,mixed> $vars */
	public static function register_query_vars( array $vars ): array {
		$vars[] = 'snipr_afl_create';
		return $vars;
	}

	public static function maybe_render_page(): void {
		if ( '1' !== (string) get_query_var( 'snipr_afl_create' ) ) {
			return;
		}
		$result = self::handle_submission( true );
		status_header( 200 );
		nocache_headers();
		$title = esc_html__( 'Create Link', 'snipr-affiliate-links' );
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width,initial-scale=1">
			<title><?php echo esc_html( $title ); ?></title>
			<link rel="stylesheet" href="<?php echo esc_url( SNIPR_AFL_URL . 'assets/css/bio.css' ); ?>">
		</head>
		<body class="snipr-afl-public-create-page">
			<div class="snipr-afl-bio-wrap">
				<div class="snipr-afl-bio-card">
					<h1 class="snipr-afl-bio-title"><?php echo esc_html( $title ); ?></h1>
					<?php echo self::render_form( $result ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				</div>
			</div>
		</body>
		</html>
		<?php
		exit;
	}

	public static function render_shortcode(): string {
		wp_enqueue_style( 'snipr-afl-bio', SNIPR_AFL_URL . 'assets/css/bio.css', array(), SNIPR_AFL_VERSION );
		$result = self::handle_submission( false );
		return self::render_form( $result );
	}

	/**
	 * @return array{ok:bool,message?:string,wp_url?:string,snipr_url?:string}|null
	 */
	private static function handle_submission( bool $is_page ): ?array {
		if ( 'POST' !== strtoupper( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			return null;
		}
		$nonce = sanitize_text_field( wp_unslash( $_POST['snipr_afl_public_nonce'] ?? '' ) );
		if ( ! wp_verify_nonce( $nonce, 'snipr_afl_public_create' ) ) {
			return array( 'ok' => false, 'message' => __( 'Security check failed.', 'snipr-affiliate-links' ) );
		}
		if ( ! self::can_create() ) {
			return array( 'ok' => false, 'message' => __( 'You do not have permission to create links.', 'snipr-affiliate-links' ) );
		}

		$input = array(
			'destination' => esc_url_raw( wp_unslash( $_POST['destination'] ?? '' ) ),
			'title'       => sanitize_text_field( wp_unslash( $_POST['title'] ?? '' ) ),
			'slug'        => sanitize_title( wp_unslash( $_POST['slug'] ?? '' ) ),
			'category'    => sanitize_text_field( wp_unslash( $_POST['category'] ?? '' ) ),
			'enabled'     => true,
			'new_tab'     => true,
			'nofollow'    => true,
		);
		$result = Snipr_Affiliate_Links_Sync_Service::create( $input );
		if ( $result['ok'] && $is_page ) {
			$_POST = array();
		}
		return $result;
	}

	/**
	 * @param array{ok:bool,message?:string,wp_url?:string,snipr_url?:string}|null $result
	 */
	private static function render_form( ?array $result ): string {
		if ( ! is_user_logged_in() ) {
			$login = wp_login_url( self::current_url() );
			return '<p class="snipr-afl-public-note">' . esc_html__( 'Log in to create links.', 'snipr-affiliate-links' ) . ' <a href="' . esc_url( $login ) . '">' . esc_html__( 'Sign in', 'snipr-affiliate-links' ) . '</a></p>';
		}
		if ( ! self::can_create() ) {
			return '<p class="snipr-afl-public-note">' . esc_html__( 'Your account cannot create links.', 'snipr-affiliate-links' ) . '</p>';
		}

		ob_start();
		if ( $result && ! empty( $result['message'] ) ) {
			$class = $result['ok'] ? 'snipr-afl-public-success' : 'snipr-afl-public-error';
			echo '<p class="' . esc_attr( $class ) . '">' . esc_html( $result['message'] ) . '</p>';
			if ( ! empty( $result['wp_url'] ) ) {
				echo '<p><strong>' . esc_html__( 'WordPress URL:', 'snipr-affiliate-links' ) . '</strong> <a href="' . esc_url( $result['wp_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $result['wp_url'] ) . '</a></p>';
			}
			if ( ! empty( $result['snipr_url'] ) ) {
				echo '<p><strong>' . esc_html__( 'Snipr URL:', 'snipr-affiliate-links' ) . '</strong> <a href="' . esc_url( $result['snipr_url'] ) . '" target="_blank" rel="noopener">' . esc_html( $result['snipr_url'] ) . '</a></p>';
			}
		}
		?>
		<form method="post" class="snipr-afl-public-form">
			<?php wp_nonce_field( 'snipr_afl_public_create', 'snipr_afl_public_nonce' ); ?>
			<label><?php esc_html_e( 'Destination URL', 'snipr-affiliate-links' ); ?>
				<input type="url" name="destination" required value="<?php echo esc_url( wp_unslash( $_POST['destination'] ?? '' ) ); ?>" placeholder="https://example.com/page">
			</label>
			<label><?php esc_html_e( 'Title (optional)', 'snipr-affiliate-links' ); ?>
				<input type="text" name="title" value="<?php echo esc_attr( wp_unslash( $_POST['title'] ?? '' ) ); ?>">
			</label>
			<label><?php esc_html_e( 'Custom slug (optional)', 'snipr-affiliate-links' ); ?>
				<input type="text" name="slug" value="<?php echo esc_attr( wp_unslash( $_POST['slug'] ?? '' ) ); ?>" placeholder="<?php esc_attr_e( 'Leave blank for random', 'snipr-affiliate-links' ); ?>">
			</label>
			<label><?php esc_html_e( 'Category (optional)', 'snipr-affiliate-links' ); ?>
				<input type="text" name="category" value="<?php echo esc_attr( wp_unslash( $_POST['category'] ?? '' ) ); ?>">
			</label>
			<button type="submit"><?php esc_html_e( 'Create short link', 'snipr-affiliate-links' ); ?></button>
		</form>
		<?php
		return (string) ob_get_clean();
	}

	private static function can_create(): bool {
		$cap = (string) apply_filters( 'snipr_afl_public_create_capability', 'edit_posts' );
		return current_user_can( $cap );
	}

	private static function current_url(): string {
		$uri = sanitize_text_field( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) );
		return home_url( $uri ?: '/' );
	}
}
