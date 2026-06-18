<?php
/**
 * Public Link in Bio rendering and routing — v2 themes & social.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Link_In_Bio {

	public const OPTION_LINKS_JSON   = 'snipr_afl_bio_links_json';
	public const OPTION_SLUG         = 'snipr_afl_bio_slug';
	public const OPTION_TITLE        = 'snipr_afl_bio_title';
	public const OPTION_SUBTITLE     = 'snipr_afl_bio_subtitle';
	public const OPTION_AVATAR       = 'snipr_afl_bio_avatar';
	public const OPTION_THEME        = 'snipr_afl_bio_theme';
	public const OPTION_BUTTON_STYLE = 'snipr_afl_bio_button_style';
	public const OPTION_SOCIAL_JSON  = 'snipr_afl_bio_social_json';
	public const OPTION_ANIMATION   = 'snipr_afl_bio_animation';
	public const OPTION_BG_COLOR     = 'snipr_afl_bio_bg_color';

	/** @return array<int,string> */
	public static function animations(): array {
		return array( 'none', 'fade', 'slide', 'stagger' );
	}

	/** @return array<int,string> */
	public static function themes(): array {
		return array( 'dark', 'light', 'gradient', 'minimal', 'neon' );
	}

	/** @return array<string,string> */
	public static function social_networks(): array {
		return array(
			'twitter'   => 'X / Twitter',
			'instagram' => 'Instagram',
			'tiktok'    => 'TikTok',
			'youtube'   => 'YouTube',
			'facebook'  => 'Facebook',
			'linkedin'  => 'LinkedIn',
			'threads'   => 'Threads',
			'email'     => 'Email',
			'website'   => 'Website',
		);
	}

	public static function register(): void {
		self::register_rewrite_rule();
		add_filter( 'query_vars', array( self::class, 'register_query_vars' ) );
		add_action( 'template_redirect', array( self::class, 'maybe_render_page' ) );
		add_shortcode( 'snipr_bio', array( self::class, 'render_shortcode' ) );
	}

	public static function slug(): string {
		$slug = sanitize_title( (string) get_option( self::OPTION_SLUG, 'bio' ) );
		return $slug ?: 'bio';
	}

	public static function register_rewrite_rule(): void {
		add_rewrite_rule(
			'^' . preg_quote( self::slug(), '/' ) . '/?$',
			'index.php?snipr_afl_bio=1',
			'top'
		);
	}

	/** @param array<string,mixed> $vars */
	public static function register_query_vars( array $vars ): array {
		$vars[] = 'snipr_afl_bio';
		return $vars;
	}

	public static function maybe_render_page(): void {
		if ( '1' !== (string) get_query_var( 'snipr_afl_bio' ) ) {
			return;
		}
		status_header( 200 );
		nocache_headers();
		$profile = self::profile();
		$links   = self::links();
		$social  = self::social_links();
		$css_url = esc_url( SNIPR_AFL_URL . 'assets/css/bio.css' );
		$title   = esc_html( $profile['title'] ?: get_bloginfo( 'name' ) );
		$theme   = esc_attr( $profile['theme'] );
		$btn     = esc_attr( $profile['button_style'] );
		$anim    = esc_attr( $profile['animation'] );
		$bg      = $profile['bg_color'] ? ' style="--snipr-bio-bg:' . esc_attr( $profile['bg_color'] ) . '"' : '';
		?>
		<!DOCTYPE html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width,initial-scale=1">
			<title><?php echo $title; ?></title>
			<link rel="stylesheet" href="<?php echo $css_url; ?>">
		</head>
		<body class="snipr-afl-bio-page snipr-afl-bio-theme-<?php echo $theme; ?> snipr-afl-bio-btn-<?php echo $btn; ?> snipr-afl-bio-anim-<?php echo $anim; ?>"<?php echo $bg; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<?php self::render_markup( $profile, $links, $social ); ?>
		</body>
		</html>
		<?php
		exit;
	}

	public static function render_shortcode(): string {
		wp_enqueue_style( 'snipr-afl-bio', SNIPR_AFL_URL . 'assets/css/bio.css', array(), SNIPR_AFL_VERSION );
		$profile = self::profile();
		$links   = self::links();
		$social  = self::social_links();
		ob_start();
		echo '<div class="snipr-afl-bio-theme-' . esc_attr( $profile['theme'] ) . ' snipr-afl-bio-btn-' . esc_attr( $profile['button_style'] ) . '">';
		self::render_markup( $profile, $links, $social );
		echo '</div>';
		return (string) ob_get_clean();
	}

	/** @return array{title:string,subtitle:string,avatar:string,theme:string,button_style:string,bg_color:string} */
	public static function profile(): array {
		$theme = sanitize_key( (string) get_option( self::OPTION_THEME, 'dark' ) );
		if ( ! in_array( $theme, self::themes(), true ) ) {
			$theme = 'dark';
		}
		$btn = sanitize_key( (string) get_option( self::OPTION_BUTTON_STYLE, 'rounded' ) );
		if ( ! in_array( $btn, array( 'rounded', 'pill', 'outline' ), true ) ) {
			$btn = 'rounded';
		}
		$anim = sanitize_key( (string) get_option( self::OPTION_ANIMATION, 'fade' ) );
		if ( ! in_array( $anim, self::animations(), true ) ) {
			$anim = 'fade';
		}
		return array(
			'title'         => sanitize_text_field( (string) get_option( self::OPTION_TITLE, get_bloginfo( 'name' ) ) ),
			'subtitle'      => sanitize_textarea_field( (string) get_option( self::OPTION_SUBTITLE, '' ) ),
			'avatar'        => esc_url_raw( (string) get_option( self::OPTION_AVATAR, '' ) ),
			'theme'         => $theme,
			'button_style'  => $btn,
			'animation'     => $anim,
			'bg_color'      => sanitize_hex_color( (string) get_option( self::OPTION_BG_COLOR, '' ) ) ?: '',
		);
	}

	/**
	 * @return array<int,array{label:string,url:string,icon:string,slug:string}>
	 */
	public static function links(): array {
		$raw   = (string) get_option( self::OPTION_LINKS_JSON, '[]' );
		$data  = json_decode( $raw, true );
		$links = array();
		if ( ! is_array( $data ) ) {
			return $links;
		}
		foreach ( $data as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$label = sanitize_text_field( (string) ( $row['label'] ?? '' ) );
			$slug  = sanitize_title( (string) ( $row['slug'] ?? '' ) );
			$url   = esc_url_raw( (string) ( $row['url'] ?? '' ) );
			$icon  = sanitize_text_field( (string) ( $row['icon'] ?? '' ) );
			if ( $slug ) {
				$link = Snipr_Affiliate_Links_Link_Repository::get_by_slug( $slug );
				if ( $link && (int) $link->enabled ) {
					$url = add_query_arg( 'snipr_src', 'bio', Snipr_Affiliate_Links_Link_Repository::wp_url( $slug ) );
					if ( ! $label ) {
						$label = $link->title ?: $slug;
					}
				}
			}
			if ( '' === $label || '' === $url ) {
				continue;
			}
			$links[] = array(
				'label' => $label,
				'url'   => $url,
				'icon'  => $icon,
				'slug'  => $slug,
			);
		}
		return $links;
	}

	/**
	 * @return array<int,array{network:string,url:string}>
	 */
	public static function social_links(): array {
		$raw = (string) get_option( self::OPTION_SOCIAL_JSON, '[]' );
		$data = json_decode( $raw, true );
		$out  = array();
		$nets = array_keys( self::social_networks() );
		if ( ! is_array( $data ) ) {
			return $out;
		}
		foreach ( $data as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$network = sanitize_key( (string) ( $row['network'] ?? '' ) );
			$url     = esc_url_raw( (string) ( $row['url'] ?? '' ) );
			if ( ! in_array( $network, $nets, true ) || ! $url ) {
				continue;
			}
			$out[] = array( 'network' => $network, 'url' => $url );
		}
		return $out;
	}

	/**
	 * @param array{title:string,subtitle:string,avatar:string,theme:string,button_style:string,bg_color:string} $profile
	 * @param array<int,array{label:string,url:string,icon:string,slug:string}> $links
	 * @param array<int,array{network:string,url:string}> $social
	 */
	private static function render_markup( array $profile, array $links, array $social ): void {
		?>
		<div class="snipr-afl-bio-wrap snipr-afl-bio-anim-<?php echo esc_attr( $profile['animation'] ?? 'fade' ); ?>">
			<div class="snipr-afl-bio-card">
				<?php if ( $profile['avatar'] ) : ?>
					<div class="snipr-afl-bio-avatar"><img src="<?php echo esc_url( $profile['avatar'] ); ?>" alt="<?php echo esc_attr( $profile['title'] ); ?>"></div>
				<?php endif; ?>
				<h1 class="snipr-afl-bio-title"><?php echo esc_html( $profile['title'] ); ?></h1>
				<?php if ( $profile['subtitle'] ) : ?>
					<p class="snipr-afl-bio-subtitle"><?php echo esc_html( $profile['subtitle'] ); ?></p>
				<?php endif; ?>
				<?php if ( $social ) : ?>
					<div class="snipr-afl-bio-social">
						<?php foreach ( $social as $s ) : ?>
							<a class="snipr-afl-bio-social-icon snipr-afl-bio-social-<?php echo esc_attr( $s['network'] ); ?>" href="<?php echo esc_url( $s['url'] ); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr( self::social_networks()[ $s['network'] ] ?? $s['network'] ); ?>">
								<span class="snipr-afl-bio-social-label"><?php echo esc_html( strtoupper( substr( $s['network'], 0, 1 ) ) ); ?></span>
							</a>
						<?php endforeach; ?>
					</div>
				<?php endif; ?>
				<div class="snipr-afl-bio-links">
					<?php if ( ! $links ) : ?>
						<p class="snipr-afl-bio-empty"><?php esc_html_e( 'No bio links yet.', 'snipr-affiliate-links' ); ?></p>
					<?php else : ?>
						<?php foreach ( $links as $link ) : ?>
							<a class="snipr-afl-bio-link" href="<?php echo esc_url( $link['url'] ); ?>" target="_blank" rel="noopener noreferrer">
								<?php if ( ! empty( $link['icon'] ) ) : ?><span class="snipr-afl-bio-link-icon"><?php echo esc_html( $link['icon'] ); ?></span><?php endif; ?>
								<?php echo esc_html( $link['label'] ); ?>
							</a>
						<?php endforeach; ?>
					<?php endif; ?>
				</div>
				<p class="snipr-afl-bio-powered"><a href="https://snipr.sh" rel="noopener" target="_blank">Snipr</a></p>
			</div>
		</div>
		<?php
	}
}
