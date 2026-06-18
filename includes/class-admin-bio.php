<?php
/**
 * Admin builder for Link in Bio v2.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Bio {

	public static function register(): void {
		add_action( 'admin_menu', array( self::class, 'register_menu' ) );
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue_assets' ) );
	}

	public static function register_menu(): void {
		add_submenu_page(
			'snipr-affiliate-links-dashboard',
			__( 'Link in Bio', 'snipr-affiliate-links' ),
			__( 'Link in Bio', 'snipr-affiliate-links' ),
			'edit_posts',
			'snipr-affiliate-links-bio',
			array( self::class, 'render_page' )
		);
	}

	public static function enqueue_assets( string $hook ): void {
		if ( false === strpos( $hook, 'snipr-affiliate-links-bio' ) ) {
			return;
		}
		wp_enqueue_script( 'snipr-afl-bio-admin', SNIPR_AFL_URL . 'assets/js/bio-admin.js', array(), SNIPR_AFL_VERSION, true );
		$snipr_links = array();
		foreach ( Snipr_Affiliate_Links_Link_Repository::query( array( 'per_page' => 200, 'enabled' => 1 ) ) as $l ) {
			$snipr_links[] = array(
				'slug'  => $l->slug,
				'title' => $l->title ?: $l->slug,
				'url'   => Snipr_Affiliate_Links_Link_Repository::wp_url( $l->slug ),
			);
		}
		wp_localize_script( 'snipr-afl-bio-admin', 'SniprAflBio', array( 'links' => $snipr_links ) );
	}

	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		self::handle_post();

		$profile = Snipr_Affiliate_Links_Link_In_Bio::profile();
		$links   = Snipr_Affiliate_Links_Link_In_Bio::links();
		$social  = Snipr_Affiliate_Links_Link_In_Bio::social_links();
		$slug    = Snipr_Affiliate_Links_Link_In_Bio::slug();
		$url     = home_url( '/' . $slug );

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'Link in Bio', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Themes, social icons, and Snipr slug links — Pretty Links Bio parity', 'snipr-affiliate-links' ),
				'theme'    => 'studio',
			)
		);
		?>
		<form method="post">
			<?php wp_nonce_field( 'snipr_afl_bio_save', 'snipr_afl_bio_nonce' ); ?>
			<?php
			Snipr_Affiliate_Links_Admin_Layout::section(
				array(
					'id'    => 'bio-settings',
					'title' => __( 'Profile & design', 'snipr-affiliate-links' ),
					'desc'  => __( 'Theme, colors, avatar, and public URL.', 'snipr-affiliate-links' ),
					'icon'  => 'dashicons-admin-users',
				),
				static function () use ( $profile, $slug, $url ) {
					?>
					<div class="snipr-afl-field-grid snipr-afl-field-grid-3">
						<label><?php esc_html_e( 'Title', 'snipr-affiliate-links' ); ?><input type="text" name="bio_title" class="regular-text" value="<?php echo esc_attr( $profile['title'] ); ?>"></label>
						<label><?php esc_html_e( 'Slug', 'snipr-affiliate-links' ); ?><input type="text" name="bio_slug" class="regular-text" value="<?php echo esc_attr( $slug ); ?>"></label>
						<label><?php esc_html_e( 'Theme', 'snipr-affiliate-links' ); ?>
							<select name="bio_theme">
								<?php foreach ( Snipr_Affiliate_Links_Link_In_Bio::themes() as $t ) : ?>
									<option value="<?php echo esc_attr( $t ); ?>" <?php selected( $profile['theme'], $t ); ?>><?php echo esc_html( ucfirst( $t ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label><?php esc_html_e( 'Button style', 'snipr-affiliate-links' ); ?>
							<select name="bio_button_style">
								<?php foreach ( array( 'rounded' => 'Rounded', 'pill' => 'Pill', 'outline' => 'Outline' ) as $val => $label ) : ?>
									<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $profile['button_style'], $val ); ?>><?php echo esc_html( $label ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label><?php esc_html_e( 'Animation', 'snipr-affiliate-links' ); ?>
							<select name="bio_animation">
								<?php foreach ( Snipr_Affiliate_Links_Link_In_Bio::animations() as $a ) : ?>
									<option value="<?php echo esc_attr( $a ); ?>" <?php selected( $profile['animation'] ?? 'fade', $a ); ?>><?php echo esc_html( ucfirst( $a ) ); ?></option>
								<?php endforeach; ?>
							</select>
						</label>
						<label><?php esc_html_e( 'Background color', 'snipr-affiliate-links' ); ?><input type="color" name="bio_bg_color" value="<?php echo esc_attr( $profile['bg_color'] ?: '#0f172a' ); ?>"></label>
						<label class="snipr-afl-span2"><?php esc_html_e( 'Subtitle', 'snipr-affiliate-links' ); ?><textarea name="bio_subtitle" rows="2" class="large-text"><?php echo esc_textarea( $profile['subtitle'] ); ?></textarea></label>
						<label class="snipr-afl-span2"><?php esc_html_e( 'Avatar URL', 'snipr-affiliate-links' ); ?><input type="url" name="bio_avatar" class="large-text" value="<?php echo esc_url( $profile['avatar'] ); ?>"></label>
					</div>
					<p class="description"><?php esc_html_e( 'Public URL:', 'snipr-affiliate-links' ); ?> <a href="<?php echo esc_url( $url ); ?>" target="_blank" rel="noopener"><?php echo esc_html( $url ); ?></a></p>
					<?php
				}
			);

			Snipr_Affiliate_Links_Admin_Layout::section(
				array(
					'id'    => 'bio-social',
					'title' => __( 'Social icons', 'snipr-affiliate-links' ),
					'desc'  => __( 'Show social profile links above your bio buttons.', 'snipr-affiliate-links' ),
					'icon'  => 'dashicons-share',
				),
				static function () use ( $social ) {
					$encoded = wp_json_encode( $social );
					?>
					<input type="hidden" id="snipr-afl-bio-social-json" name="bio_social_json" value="<?php echo esc_attr( $encoded ?: '[]' ); ?>">
					<ul id="snipr-afl-bio-social" class="snipr-afl-bio-admin-list">
						<?php foreach ( $social as $row ) : ?>
							<li class="snipr-afl-bio-admin-item">
								<select data-field="network">
									<?php foreach ( Snipr_Affiliate_Links_Link_In_Bio::social_networks() as $key => $label ) : ?>
										<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $row['network'], $key ); ?>><?php echo esc_html( $label ); ?></option>
									<?php endforeach; ?>
								</select>
								<input type="url" class="large-text" data-field="url" value="<?php echo esc_url( $row['url'] ); ?>" placeholder="https://">
								<button type="button" class="button-link-delete snipr-afl-bio-social-remove">×</button>
							</li>
						<?php endforeach; ?>
					</ul>
					<p><button type="button" class="button" id="snipr-afl-bio-social-add"><?php esc_html_e( 'Add social link', 'snipr-affiliate-links' ); ?></button></p>
					<?php
				}
			);

			Snipr_Affiliate_Links_Admin_Layout::section(
				array(
					'id'    => 'bio-links',
					'title' => __( 'Bio links', 'snipr-affiliate-links' ),
					'desc'  => __( 'Drag to reorder. Use Snipr slug to auto-resolve your /go/ URL.', 'snipr-affiliate-links' ),
					'icon'  => 'dashicons-sort',
				),
				static function () use ( $links ) {
					$encoded = wp_json_encode( $links );
					?>
					<input type="hidden" id="snipr-afl-bio-links-json" name="bio_links_json" value="<?php echo esc_attr( $encoded ?: '[]' ); ?>">
					<ul id="snipr-afl-bio-links" class="snipr-afl-bio-admin-list">
						<?php foreach ( $links as $link ) : ?>
							<li class="snipr-afl-bio-admin-item" draggable="true">
								<span class="dashicons dashicons-menu"></span>
								<input type="text" class="regular-text" data-field="icon" value="<?php echo esc_attr( $link['icon'] ?? '' ); ?>" placeholder="🔥" title="<?php esc_attr_e( 'Icon (emoji)', 'snipr-affiliate-links' ); ?>">
								<input type="text" class="regular-text" data-field="label" value="<?php echo esc_attr( $link['label'] ); ?>" placeholder="<?php esc_attr_e( 'Label', 'snipr-affiliate-links' ); ?>">
								<input type="text" class="regular-text snipr-afl-bio-slug" data-field="slug" value="<?php echo esc_attr( $link['slug'] ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Snipr slug', 'snipr-affiliate-links' ); ?>" list="snipr-bio-slugs">
								<input type="url" class="large-text" data-field="url" value="<?php echo esc_url( $link['url'] ); ?>" placeholder="https:// or leave blank if slug set">
								<button type="button" class="button-link-delete snipr-afl-bio-remove">×</button>
							</li>
						<?php endforeach; ?>
					</ul>
					<datalist id="snipr-bio-slugs"></datalist>
					<p>
						<button type="button" class="button" id="snipr-afl-bio-add"><?php esc_html_e( 'Add bio link', 'snipr-affiliate-links' ); ?></button>
					</p>
					<?php
				}
			);

			$bio_counts = Snipr_Affiliate_Links_Bio_Click_Logger::counts_by_slug();
			Snipr_Affiliate_Links_Admin_Layout::section(
				array(
					'id'    => 'bio-analytics',
					'title' => __( 'Bio analytics', 'snipr-affiliate-links' ),
					'desc'  => __( 'Clicks attributed from your Link in Bio page.', 'snipr-affiliate-links' ),
					'icon'  => 'dashicons-chart-area',
				),
				static function () use ( $bio_counts ) {
					$total = Snipr_Affiliate_Links_Bio_Click_Logger::total();
					echo '<p><strong>' . esc_html( sprintf( __( 'Total bio clicks: %d', 'snipr-affiliate-links' ), $total ) ) . '</strong></p>';
					if ( ! $bio_counts ) {
						echo '<p class="description">' . esc_html__( 'No bio clicks yet — links from your bio page include tracking automatically.', 'snipr-affiliate-links' ) . '</p>';
						return;
					}
					echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'Slug', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Bio clicks', 'snipr-affiliate-links' ) . '</th></tr></thead><tbody>';
					foreach ( $bio_counts as $slug => $count ) {
						echo '<tr><td>' . esc_html( $slug ) . '</td><td>' . (int) $count . '</td></tr>';
					}
					echo '</tbody></table>';
				}
			);
			?>
			<p class="submit"><button type="submit" class="button button-primary button-hero"><?php esc_html_e( 'Save bio page', 'snipr-affiliate-links' ); ?></button></p>
		</form>
		<?php
		Snipr_Affiliate_Links_Admin_Layout::close();
	}

	private static function handle_post(): void {
		if ( ! isset( $_POST['snipr_afl_bio_nonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_afl_bio_nonce'] ) ), 'snipr_afl_bio_save' ) ) {
			return;
		}

		$title        = sanitize_text_field( wp_unslash( $_POST['bio_title'] ?? '' ) );
		$subtitle     = sanitize_textarea_field( wp_unslash( $_POST['bio_subtitle'] ?? '' ) );
		$avatar       = esc_url_raw( wp_unslash( $_POST['bio_avatar'] ?? '' ) );
		$slug         = sanitize_title( wp_unslash( $_POST['bio_slug'] ?? 'bio' ) );
		$theme        = sanitize_key( wp_unslash( $_POST['bio_theme'] ?? 'dark' ) );
		$button_style = sanitize_key( wp_unslash( $_POST['bio_button_style'] ?? 'rounded' ) );
		$anim         = sanitize_key( wp_unslash( $_POST['bio_animation'] ?? 'fade' ) );
		$bg_color     = sanitize_hex_color( wp_unslash( $_POST['bio_bg_color'] ?? '' ) ) ?: '';
		$raw_json     = wp_unslash( $_POST['bio_links_json'] ?? '[]' );
		$raw_social   = wp_unslash( $_POST['bio_social_json'] ?? '[]' );

		$links = self::parse_links_json( (string) $raw_json );
		$social = self::parse_social_json( (string) $raw_social );

		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_TITLE, $title );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_SUBTITLE, $subtitle );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_AVATAR, $avatar );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_SLUG, $slug ?: 'bio' );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_THEME, $theme );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_BUTTON_STYLE, $button_style );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_ANIMATION, $anim );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_BG_COLOR, $bg_color );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_LINKS_JSON, wp_json_encode( $links ) );
		update_option( Snipr_Affiliate_Links_Link_In_Bio::OPTION_SOCIAL_JSON, wp_json_encode( $social ) );

		Snipr_Affiliate_Links_Link_In_Bio::register_rewrite_rule();
		flush_rewrite_rules();

		echo '<div class="notice notice-success is-dismissible"><p>' . esc_html__( 'Bio page saved.', 'snipr-affiliate-links' ) . '</p></div>';
	}

	/** @return array<int,array<string,string>> */
	private static function parse_links_json( string $raw ): array {
		$parsed = json_decode( $raw, true );
		$links  = array();
		if ( ! is_array( $parsed ) ) {
			return $links;
		}
		foreach ( $parsed as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$links[] = array(
				'label' => sanitize_text_field( (string) ( $row['label'] ?? '' ) ),
				'url'   => esc_url_raw( (string) ( $row['url'] ?? '' ) ),
				'slug'  => sanitize_title( (string) ( $row['slug'] ?? '' ) ),
				'icon'  => sanitize_text_field( (string) ( $row['icon'] ?? '' ) ),
			);
		}
		return $links;
	}

	/** @return array<int,array<string,string>> */
	private static function parse_social_json( string $raw ): array {
		$parsed = json_decode( $raw, true );
		$out    = array();
		if ( ! is_array( $parsed ) ) {
			return $out;
		}
		$nets = array_keys( Snipr_Affiliate_Links_Link_In_Bio::social_networks() );
		foreach ( $parsed as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}
			$network = sanitize_key( (string) ( $row['network'] ?? '' ) );
			if ( ! in_array( $network, $nets, true ) ) {
				continue;
			}
			$out[] = array(
				'network' => $network,
				'url'     => esc_url_raw( (string) ( $row['url'] ?? '' ) ),
			);
		}
		return $out;
	}
}
