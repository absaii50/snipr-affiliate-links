<?php
/**
 * Auto-link admin — matrix theme.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Autolink {

	public static function register(): void {
		if ( ! get_option( 'snipr_afl_autolink_enabled', '1' ) ) {
			return;
		}
		add_filter( 'the_content', array( self::class, 'filter_content' ), 12 );
		if ( get_option( 'snipr_afl_autolink_excerpt', '0' ) ) {
			add_filter( 'the_excerpt', array( self::class, 'filter_excerpt' ), 12 );
		}
		if ( get_option( 'snipr_afl_autolink_comments', '0' ) ) {
			add_filter( 'comment_text', array( self::class, 'filter_comment_text' ), 12 );
		}
	}

	public static function filter_content( string $content ): string {
		if ( ! self::should_filter_content_context() ) {
			return $content;
		}

		if ( self::current_post_autolink_disabled() ) {
			return $content;
		}

		return self::apply_rules( $content );
	}

	public static function filter_excerpt( string $excerpt ): string {
		if ( is_admin() || ! ( is_home() || is_archive() ) ) {
			return $excerpt;
		}
		if ( self::current_post_autolink_disabled() ) {
			return $excerpt;
		}
		return self::apply_rules( $excerpt );
	}

	public static function filter_comment_text( string $comment_text ): string {
		if ( is_admin() ) {
			return $comment_text;
		}
		return self::apply_rules( $comment_text );
	}

	private static function should_filter_content_context(): bool {
		if ( is_admin() || is_feed() ) {
			return false;
		}

		if ( is_singular() ) {
			return true;
		}

		// Index mode: also autolink post content rendered on home/archive loops.
		return is_home() || is_archive();
	}

	private static function current_post_autolink_disabled(): bool {
		$post_id = get_the_ID();
		return (bool) ( $post_id && get_post_meta( $post_id, '_snipr_autolink_disabled', true ) );
	}

	private static function apply_rules( string $content ): string {
		$rules = self::get_rules();
		if ( ! $rules ) {
			return $content;
		}

		foreach ( $rules as $rule ) {
			if ( '' === trim( (string) $rule->keyword ) ) {
				continue;
			}

			$url    = esc_url( Snipr_Affiliate_Links_Link_Repository::wp_url( $rule->slug ) );
			$attrs  = self::build_link_attrs( (int) ( $rule->nofollow ?? 1 ), (int) ( $rule->new_tab ?? 0 ) );
			$max    = max( 1, (int) $rule->max_replacements );
			$count  = 0;

			if ( 'url' === ( $rule->match_type ?? 'keyword' ) ) {
				$needle = $rule->keyword;
				$content = preg_replace_callback(
					'/' . preg_quote( $needle, '/' ) . '/',
					function ( $m ) use ( $url, $attrs, &$count, $max ) {
						if ( $count >= $max ) {
							return $m[0];
						}
						++$count;
						return '<a href="' . $url . '"' . $attrs . '>' . esc_html( $m[0] ) . '</a>';
					},
					$content,
					$max
				);
				continue;
			}

			$kw     = preg_quote( $rule->keyword, '/' );
			$flags  = $rule->case_sensitive ? '' : 'i';

			$content = preg_replace_callback(
				'/(?<![\w"\'=\/])(' . $kw . ')(?![\w"\'=])/u' . $flags,
				function ( $m ) use ( $url, $attrs, &$count, $max ) {
					if ( $count >= $max ) {
						return $m[0];
					}
					++$count;
					return '<a href="' . $url . '"' . $attrs . '>' . $m[1] . '</a>';
				},
				$content
			);
		}
		return $content;
	}

	/** @return array<int,object> */
	private static function get_rules(): array {
		static $rules = null;
		if ( null !== $rules ) {
			return $rules;
		}

		global $wpdb;
		$rows = $wpdb->get_results(
			'SELECT r.*, l.slug, l.nofollow, l.new_tab FROM ' . Snipr_Affiliate_Links_Link_Repository::autolink_table() . ' r
			INNER JOIN ' . Snipr_Affiliate_Links_Link_Repository::table_name() . ' l ON l.id = r.link_id
			WHERE r.enabled = 1 AND l.enabled = 1 ORDER BY LENGTH(r.keyword) DESC'
		);

		$rules = is_array( $rows ) ? $rows : array();
		return $rules;
	}

	private static function build_link_attrs( int $nofollow, int $new_tab ): string {
		$rels = array();
		if ( $nofollow ) {
			$rels[] = 'nofollow';
			$rels[] = 'sponsored';
		}
		if ( $new_tab ) {
			$rels[] = 'noopener';
		}
		$rel_attr = $rels ? ' rel="' . esc_attr( implode( ' ', array_unique( $rels ) ) ) . '"' : '';
		$target   = $new_tab ? ' target="_blank"' : '';
		return $target . $rel_attr;
	}

	public static function render_admin_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}

		global $wpdb;
		$links = Snipr_Affiliate_Links_Link_Repository::all();

		if ( isset( $_POST['snipr_autolink_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_autolink_nonce'] ) ), 'snipr_autolink_save' ) ) {
			$wpdb->query( 'TRUNCATE TABLE ' . Snipr_Affiliate_Links_Link_Repository::autolink_table() );
			$keywords = isset( $_POST['keyword'] ) && is_array( $_POST['keyword'] ) ? wp_unslash( $_POST['keyword'] ) : array();
			$link_ids = isset( $_POST['link_id'] ) && is_array( $_POST['link_id'] ) ? array_map( 'intval', wp_unslash( $_POST['link_id'] ) ) : array();
			$maxes    = isset( $_POST['max_replacements'] ) && is_array( $_POST['max_replacements'] ) ? array_map( 'intval', wp_unslash( $_POST['max_replacements'] ) ) : array();
			$case     = isset( $_POST['case_sensitive'] ) && is_array( $_POST['case_sensitive'] ) ? wp_unslash( $_POST['case_sensitive'] ) : array();
			$types    = isset( $_POST['match_type'] ) && is_array( $_POST['match_type'] ) ? wp_unslash( $_POST['match_type'] ) : array();
			foreach ( $keywords as $i => $kw ) {
				$kw  = sanitize_text_field( $kw );
				$lid = $link_ids[ $i ] ?? 0;
				$type = sanitize_key( $types[ $i ] ?? 'keyword' );
				if ( ! in_array( $type, array( 'keyword', 'url' ), true ) ) {
					$type = 'keyword';
				}
				if ( $kw && $lid ) {
					$wpdb->insert( Snipr_Affiliate_Links_Link_Repository::autolink_table(), array(
						'link_id' => $lid, 'keyword' => $kw, 'match_type' => $type,
						'max_replacements' => max( 1, $maxes[ $i ] ?? 1 ),
						'case_sensitive' => ! empty( $case[ $i ] ) ? 1 : 0, 'enabled' => 1,
					) );
				}
			}
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Rules saved.', 'snipr-affiliate-links' ) . '</p></div>';
		}

		$rules = $wpdb->get_results(
			'SELECT r.*, l.slug, l.title FROM ' . Snipr_Affiliate_Links_Link_Repository::autolink_table() . ' r
			LEFT JOIN ' . Snipr_Affiliate_Links_Link_Repository::table_name() . ' l ON l.id = r.link_id ORDER BY r.id'
		);
		if ( ! $rules ) {
			$rules = array( (object) array( 'keyword' => '', 'link_id' => 0, 'match_type' => 'keyword', 'max_replacements' => 1, 'case_sensitive' => 0 ) );
		}

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'Auto-Link', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Matrix — keyword & URL replacement in post content', 'snipr-affiliate-links' ),
				'theme'    => 'matrix',
			)
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'autolink-rules-help', 'title' => __( 'How it works', 'snipr-affiliate-links' ), 'desc' => __( 'ThirstyAffiliates-style keyword replacement.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-info-outline' ),
			static function () {
				echo '<ul class="snipr-afl-help-list">';
				echo '<li>' . esc_html__( 'Keyword rules: replace text with your pretty link.', 'snipr-affiliate-links' ) . '</li>';
				echo '<li>' . esc_html__( 'URL rules: replace raw affiliate URLs (PrettyLinks Pro style).', 'snipr-affiliate-links' ) . '</li>';
				echo '<li>' . esc_html__( 'Disable per post via sidebar metabox.', 'snipr-affiliate-links' ) . '</li>';
				echo '</ul>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'autolink-keywords', 'title' => __( 'Keyword rules', 'snipr-affiliate-links' ), 'desc' => __( 'Keyword → link mapping with max replacements and case.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-editor-spellcheck', 'badge' => count( $rules ) . ' rules' ),
			static function () use ( $rules, $links ) {
				?>
				<form method="post">
					<?php wp_nonce_field( 'snipr_autolink_save', 'snipr_autolink_nonce' ); ?>
					<div class="snipr-afl-matrix">
					<?php foreach ( $rules as $idx => $row ) : ?>
						<div class="snipr-afl-matrix-row">
							<select name="match_type[]" class="snipr-afl-matrix-type" title="<?php esc_attr_e( 'Match type', 'snipr-affiliate-links' ); ?>">
								<option value="keyword" <?php selected( $row->match_type ?? 'keyword', 'keyword' ); ?>><?php esc_html_e( 'Keyword', 'snipr-affiliate-links' ); ?></option>
								<option value="url" <?php selected( $row->match_type ?? '', 'url' ); ?>><?php esc_html_e( 'URL', 'snipr-affiliate-links' ); ?></option>
							</select>
							<input type="text" name="keyword[]" value="<?php echo esc_attr( $row->keyword ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Keyword or full URL', 'snipr-affiliate-links' ); ?>" class="snipr-afl-matrix-kw" />
							<select name="link_id[]" class="snipr-afl-matrix-link"><option value="">—</option>
							<?php foreach ( $links as $l ) : ?><option value="<?php echo (int) $l->id; ?>" <?php selected( (int) ( $row->link_id ?? 0 ), (int) $l->id ); ?>><?php echo esc_html( $l->title ?: $l->slug ); ?></option><?php endforeach; ?>
							</select>
							<input type="number" name="max_replacements[]" min="1" max="99" value="<?php echo (int) ( $row->max_replacements ?? 1 ); ?>" class="small-text" title="Max" />
							<label class="snipr-afl-matrix-case"><input type="checkbox" name="case_sensitive[<?php echo (int) $idx; ?>]" value="1" <?php checked( ! empty( $row->case_sensitive ) ); ?> /> Aa</label>
						</div>
					<?php endforeach; ?>
					</div>
					<p class="submit"><button type="submit" class="button button-primary"><?php esc_html_e( 'Save rules', 'snipr-affiliate-links' ); ?></button></p>
				</form>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'replacement-index', 'title' => __( 'Replacement index', 'snipr-affiliate-links' ), 'desc' => __( 'All active keyword/URL replacement rules.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-list-view' ),
			static function () {
				Snipr_Affiliate_Links_Replacement_Index::render_admin_section();
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::close();
	}
}
