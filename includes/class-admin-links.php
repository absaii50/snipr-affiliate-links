<?php
/**
 * Links admin — datagrid list + studio editor themes.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Links {

	public static function render_page(): void {
		if ( ! current_user_can( 'edit_posts' ) ) {
			return;
		}
		self::handle_actions();
		$action = isset( $_GET['action'] ) ? sanitize_key( wp_unslash( $_GET['action'] ) ) : 'list';
		if ( in_array( $action, array( 'new', 'edit' ), true ) ) {
			self::render_form( 'edit' === $action ? (int) ( $_GET['id'] ?? 0 ) : 0 );
			return;
		}
		self::render_list();
	}

	private static function handle_actions(): void {
		if ( isset( $_GET['export_clicks'] ) && check_admin_referer( 'snipr_export_clicks_' . (int) $_GET['export_clicks'] ) ) {
			Snipr_Affiliate_Links_Click_Logger::export_csv( (int) $_GET['export_clicks'] );
		}
		if ( isset( $_POST['snipr_link_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_link_nonce'] ) ), 'snipr_link_save' ) ) {
			$input = self::input_from_post( wp_unslash( $_POST ) );
			if ( empty( $_POST['link_id'] ) && ! empty( $_POST['link_preset'] ) ) {
				$input = array_merge( Snipr_Affiliate_Links_Link_Presets::defaults_for( (string) $_POST['link_preset'] ), $input );
			}
			$edit_id = (int) ( $_POST['link_id'] ?? 0 );
			self::notice( $edit_id ? Snipr_Affiliate_Links_Sync_Service::update( $edit_id, $input ) : Snipr_Affiliate_Links_Sync_Service::create( $input ) );
		}
		if ( isset( $_GET['health_check'], $_GET['id'] ) && check_admin_referer( 'snipr_health_' . (int) $_GET['id'] ) ) {
			$link = Snipr_Affiliate_Links_Link_Repository::get( (int) $_GET['id'] );
			if ( $link ) {
				$status = Snipr_Affiliate_Links_Link_Health::check_link( (int) $link->id, (string) $link->destination );
				self::notice( array( 'ok' => true, 'message' => sprintf( __( 'Health check: %s', 'snipr-affiliate-links' ), $status ) ) );
			}
		}
		if ( isset( $_GET['resync'], $_GET['id'] ) && check_admin_referer( 'snipr_resync_' . (int) $_GET['id'] ) ) {
			self::notice( Snipr_Affiliate_Links_Sync_Service::resync( (int) $_GET['id'] ) );
		}
		if ( isset( $_GET['duplicate'], $_GET['id'] ) && check_admin_referer( 'snipr_dup_' . (int) $_GET['id'] ) ) {
			self::notice( Snipr_Affiliate_Links_Sync_Service::duplicate( (int) $_GET['id'] ) );
		}
		if ( isset( $_GET['delete'], $_GET['id'] ) && check_admin_referer( 'snipr_delete_' . (int) $_GET['id'] ) ) {
			self::notice( Snipr_Affiliate_Links_Sync_Service::delete( (int) $_GET['id'] ) );
		}
	}

	/** @param array{ok:bool,message?:string,wp_url?:string,snipr_url?:string} $result */
	private static function notice( array $result ): void {
		$class = $result['ok'] ? 'success' : 'error';
		echo '<div class="notice notice-' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $result['message'] ?? '' ) . '</p></div>';
	}

	private static function render_list(): void {
		$search   = isset( $_GET['s'] ) ? sanitize_text_field( wp_unslash( $_GET['s'] ) ) : '';
		$category = isset( $_GET['category'] ) ? sanitize_text_field( wp_unslash( $_GET['category'] ) ) : '';
		$tags     = isset( $_GET['tags'] ) ? sanitize_text_field( wp_unslash( $_GET['tags'] ) ) : '';
		$folder   = isset( $_GET['folder_id'] ) ? (int) $_GET['folder_id'] : 0;
		$paged    = max( 1, (int) ( $_GET['paged'] ?? 1 ) );
		$per_page = 20;
		$args     = array( 'search' => $search, 'category' => $category, 'tags' => $tags, 'folder_id' => $folder, 'per_page' => $per_page, 'offset' => ( $paged - 1 ) * $per_page );
		$links    = Snipr_Affiliate_Links_Link_Repository::query( $args );
		$total    = Snipr_Affiliate_Links_Link_Repository::count( $args );
		$cats     = Snipr_Affiliate_Links_Link_Repository::categories();
		$folders  = Snipr_Affiliate_Links_Folders::all();
		$sparklines = Snipr_Affiliate_Links_Sparklines::fetch();

		$actions = '<a href="' . esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=new' ) ) . '" class="button button-primary">' . esc_html__( 'Add link', 'snipr-affiliate-links' ) . '</a>';

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'All Links', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Data grid — manage every dual link', 'snipr-affiliate-links' ),
				'theme'    => 'datagrid',
				'actions'  => $actions,
			)
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'link-search', 'title' => __( 'Search & filter', 'snipr-affiliate-links' ), 'desc' => __( 'Find links by name, slug, destination, or category.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-search' ),
			static function () use ( $search, $category, $tags, $folder, $cats, $folders ) {
				?>
				<form method="get" class="snipr-afl-filter-bar">
					<input type="hidden" name="page" value="snipr-affiliate-links" />
					<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search…', 'snipr-affiliate-links' ); ?>" class="regular-text" />
					<select name="category"><option value=""><?php esc_html_e( 'All categories', 'snipr-affiliate-links' ); ?></option>
					<?php foreach ( $cats as $c ) : ?><option value="<?php echo esc_attr( $c->slug ); ?>" <?php selected( $category, $c->slug ); ?>><?php echo esc_html( $c->name ); ?></option><?php endforeach; ?>
					</select>
					<input type="text" name="tags" value="<?php echo esc_attr( $tags ); ?>" placeholder="<?php esc_attr_e( 'Filter by tag', 'snipr-affiliate-links' ); ?>" />
					<select name="folder_id"><option value=""><?php esc_html_e( 'All folders', 'snipr-affiliate-links' ); ?></option>
					<?php foreach ( $folders as $f ) : ?><option value="<?php echo (int) $f->id; ?>" <?php selected( $folder, (int) $f->id ); ?>><?php echo esc_html( $f->name ); ?></option><?php endforeach; ?>
					</select>
					<button type="submit" class="button"><?php esc_html_e( 'Apply', 'snipr-affiliate-links' ); ?></button>
				</form>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'link-crud', 'title' => __( 'Link inventory', 'snipr-affiliate-links' ), 'desc' => __( 'CRUD, sync status, copy URLs, duplicate, delete.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-list-view', 'badge' => (string) $total ),
			static function () use ( $links, $total, $per_page, $paged, $sparklines ) {
				?>
				<div class="snipr-afl-datagrid-wrap">
				<table class="snipr-afl-datagrid widefat">
					<thead><tr>
						<th><?php esc_html_e( 'Link', 'snipr-affiliate-links' ); ?></th>
						<th><?php esc_html_e( 'WordPress', 'snipr-affiliate-links' ); ?></th>
						<th><?php esc_html_e( 'Snipr', 'snipr-affiliate-links' ); ?></th>
						<th><?php esc_html_e( 'Clicks', 'snipr-affiliate-links' ); ?></th>
						<th><?php esc_html_e( '7d', 'snipr-affiliate-links' ); ?></th>
						<th><?php esc_html_e( 'Sync', 'snipr-affiliate-links' ); ?></th>
						<th><?php esc_html_e( 'Actions', 'snipr-affiliate-links' ); ?></th>
					</tr></thead>
					<tbody>
					<?php if ( ! $links ) : ?><tr><td colspan="7"><?php esc_html_e( 'No links.', 'snipr-affiliate-links' ); ?></td></tr>
					<?php else : foreach ( $links as $link ) :
						$wp = Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug );
						$badge = 'synced' === $link->sync_status ? 'green' : ( 'error' === $link->sync_status ? 'red' : 'amber' );
						$spark = ( $link->snipr_link_id && isset( $sparklines[ $link->snipr_link_id ]['sparkline'] ) ) ? $sparklines[ $link->snipr_link_id ]['sparkline'] : array();
						?>
						<tr>
							<td><strong><a href="<?php echo esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=edit&id=' . (int) $link->id ) ); ?>"><?php echo esc_html( $link->title ?: $link->slug ); ?></a></strong><div class="snipr-afl-row-meta"><code><?php echo esc_html( $link->slug ); ?></code><?php if ( ! empty( $link->password_hash ) ) : ?> <span class="snipr-afl-badge">🔒</span><?php endif; ?></div></td>
							<td><button type="button" class="snipr-afl-copy snipr-afl-chip" data-copy="<?php echo esc_attr( $wp ); ?>"><?php echo esc_html( wp_parse_url( $wp, PHP_URL_PATH ) ); ?></button></td>
							<td><?php if ( $link->snipr_url ) : ?><button type="button" class="snipr-afl-copy snipr-afl-chip snipr-afl-chip-sn" data-copy="<?php echo esc_attr( $link->snipr_url ); ?>"><?php echo esc_html( preg_replace( '#^https?://#', '', $link->snipr_url ) ); ?></button><?php else : ?>—<?php endif; ?></td>
							<td><?php echo (int) $link->wp_clicks; ?> / <?php echo (int) $link->snipr_clicks; ?></td>
							<td><?php echo Snipr_Affiliate_Links_Sparklines::render_svg( $spark ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?></td>
							<td><span class="snipr-afl-badge snipr-afl-badge-<?php echo esc_attr( $badge ); ?>"><?php echo esc_html( $link->sync_status ); ?></span></td>
							<td class="snipr-afl-actions">
								<a href="<?php echo esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=edit&id=' . (int) $link->id ) ); ?>"><?php esc_html_e( 'Edit', 'snipr-affiliate-links' ); ?></a>
								<?php if ( ! empty( $link->snipr_link_id ) ) : ?><a href="<?php echo esc_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=edit&id=' . (int) $link->id . '#link-qr' ) ); ?>"><?php esc_html_e( 'QR', 'snipr-affiliate-links' ); ?></a><?php endif; ?>
								<a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links&duplicate=1&id=' . (int) $link->id ), 'snipr_dup_' . (int) $link->id ) ); ?>"><?php esc_html_e( 'Dup', 'snipr-affiliate-links' ); ?></a>
								<?php if ( 'synced' !== $link->sync_status ) : ?><a href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links&resync=1&id=' . (int) $link->id ), 'snipr_resync_' . (int) $link->id ) ); ?>"><?php esc_html_e( 'Sync', 'snipr-affiliate-links' ); ?></a><?php endif; ?>
								<a class="snipr-afl-text-danger" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links&delete=1&id=' . (int) $link->id ), 'snipr_delete_' . (int) $link->id ) ); ?>" onclick="return confirm('<?php echo esc_js( __( 'Delete?', 'snipr-affiliate-links' ) ); ?>');">×</a>
							</td>
						</tr>
					<?php endforeach; endif; ?>
					</tbody>
				</table>
				</div>
				<?php
				$pages = (int) ceil( $total / $per_page );
				if ( $pages > 1 ) {
					echo '<div class="tablenav"><div class="tablenav-pages">' . paginate_links( array( 'base' => add_query_arg( 'paged', '%#%' ), 'format' => '', 'current' => $paged, 'total' => $pages ) ) . '</div></div>';
				}
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'shortcode-help', 'title' => __( 'Insert in content', 'snipr-affiliate-links' ), 'desc' => __( 'Shortcode and Gutenberg block reference.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-shortcode' ),
			static function () {
				echo '<div class="snipr-afl-code-cards">';
				echo '<div class="snipr-afl-code-card"><strong>Shortcode</strong><code>[snipr_link slug="your-slug"]Text[/snipr_link]</code></div>';
				echo '<div class="snipr-afl-code-card"><strong>Snipr URL</strong><code>[snipr_link slug="x" use="snipr"]</code></div>';
				echo '<div class="snipr-afl-code-card"><strong>Block</strong><code>snipr/affiliate-link</code></div>';
				echo '</div>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::close();
	}

	private static function render_form( int $id ): void {
		$link    = $id ? Snipr_Affiliate_Links_Link_Repository::get( $id ) : null;
		$is_edit = (bool) $link;
		if ( ! $link ) {
			$link = (object) array();
		}
		$cats    = Snipr_Affiliate_Links_Link_Repository::categories();
		$folders = Snipr_Affiliate_Links_Folders::all();

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => $is_edit ? __( 'Edit link', 'snipr-affiliate-links' ) : __( 'New link', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Studio editor — configure then sync to Snipr', 'snipr-affiliate-links' ),
				'theme'    => 'studio',
				'actions'  => '<a class="button" href="' . esc_url( admin_url( 'admin.php?page=snipr-affiliate-links' ) ) . '">' . esc_html__( '← Back', 'snipr-affiliate-links' ) . '</a>',
			)
		);

		if ( $is_edit ) {
			Snipr_Affiliate_Links_Admin_Layout::section(
				array( 'id' => 'dual-url-live', 'title' => __( 'Live dual URLs', 'snipr-affiliate-links' ), 'desc' => __( 'Both URLs are active right now.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-admin-site-alt3', 'badge' => __( 'Live', 'snipr-affiliate-links' ) ),
				static function () use ( $link ) {
					$wp = Snipr_Affiliate_Links_Link_Repository::wp_url( $link->slug );
					echo '<div class="snipr-afl-live-urls"><button type="button" class="snipr-afl-live-pill snipr-afl-copy" data-copy="' . esc_attr( $wp ) . '">WP: ' . esc_html( $wp ) . '</button>';
					if ( $link->snipr_url ) {
						echo '<button type="button" class="snipr-afl-live-pill snipr-afl-live-pill-sn snipr-afl-copy" data-copy="' . esc_attr( $link->snipr_url ) . '">Snipr: ' . esc_html( $link->snipr_url ) . '</button>';
					}
					echo '</div>';
					if ( ! empty( $link->snipr_link_id ) ) {
						echo '<p><a class="button button-secondary" href="#link-qr">' . esc_html__( 'View QR code', 'snipr-affiliate-links' ) . '</a></p>';
					}
				}
			);

			Snipr_Affiliate_Links_Admin_Layout::section(
				array( 'id' => 'link-qr', 'title' => __( 'QR code', 'snipr-affiliate-links' ), 'desc' => __( 'Display and download a QR PNG from Snipr.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-image-filter' ),
				static function () use ( $link ) {
					Snipr_Affiliate_Links_QR::render_for_link( $link );
				}
			);

			$recent_clicks = Snipr_Affiliate_Links_Click_Logger::for_link( (int) $link->id, 10 );
			$bio_clicks    = Snipr_Affiliate_Links_Bio_Click_Logger::count_for_link( (int) $link->id );
			Snipr_Affiliate_Links_Admin_Layout::section(
				array( 'id' => 'click-log', 'title' => __( 'Recent clicks', 'snipr-affiliate-links' ), 'desc' => __( 'WordPress click log with browser, OS, and source.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-visibility' ),
				static function () use ( $recent_clicks, $bio_clicks, $link ) {
					echo '<p>' . esc_html( sprintf( __( 'Bio page clicks: %d', 'snipr-affiliate-links' ), $bio_clicks ) ) . ' · ';
					echo '<a href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links&export_clicks=' . (int) $link->id ), 'snipr_export_clicks_' . (int) $link->id ) ) . '">' . esc_html__( 'Export CSV', 'snipr-affiliate-links' ) . '</a></p>';
					if ( ! $recent_clicks ) {
						echo '<p class="snipr-afl-empty">' . esc_html__( 'No clicks logged yet.', 'snipr-affiliate-links' ) . '</p>';
						return;
					}
					echo '<table class="widefat striped"><thead><tr><th>' . esc_html__( 'When', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Browser', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'OS', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Source', 'snipr-affiliate-links' ) . '</th><th>' . esc_html__( 'Referrer', 'snipr-affiliate-links' ) . '</th></tr></thead><tbody>';
					foreach ( $recent_clicks as $c ) {
						echo '<tr><td>' . esc_html( (string) $c->created_at ) . '</td><td>' . esc_html( (string) $c->browser ) . '</td><td>' . esc_html( (string) $c->os ) . '</td><td>' . esc_html( (string) ( $c->click_source ?: 'direct' ) ) . '</td><td>' . esc_html( wp_parse_url( (string) $c->referrer, PHP_URL_HOST ) ?: '—' ) . '</td></tr>';
					}
					echo '</tbody></table>';
				}
			);
		}

		echo '<form method="post" class="snipr-afl-studio-form">';
		wp_nonce_field( 'snipr_link_save', 'snipr_link_nonce' );
		if ( $is_edit ) {
			echo '<input type="hidden" name="link_id" value="' . (int) $link->id . '" />';
		}

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'link-details', 'title' => __( 'Link details', 'snipr-affiliate-links' ), 'desc' => __( 'Title, slug, destination, category, notes.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-admin-links' ),
			static function () use ( $link, $is_edit, $cats, $folders ) {
				if ( ! $is_edit ) :
					?>
					<label><?php esc_html_e( 'Quick preset', 'snipr-affiliate-links' ); ?>
						<select name="link_preset">
							<option value=""><?php esc_html_e( '— Custom —', 'snipr-affiliate-links' ); ?></option>
							<?php foreach ( Snipr_Affiliate_Links_Link_Presets::all() as $key => $preset ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( isset( $_GET['preset'] ) ? sanitize_key( wp_unslash( $_GET['preset'] ) ) : '', $key ); ?>><?php echo esc_html( $preset['label'] ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<?php
				endif;
				?>
				<div class="snipr-afl-field-grid">
					<label><?php esc_html_e( 'Title', 'snipr-affiliate-links' ); ?>
						<span class="snipr-afl-slug-row">
							<input name="title" id="snipr-afl-title" type="text" class="regular-text" value="<?php echo esc_attr( $link->title ?? '' ); ?>" />
							<button type="button" class="button snipr-afl-fetch-title"><?php esc_html_e( 'Fetch from URL', 'snipr-affiliate-links' ); ?></button>
						</span>
					</label>
					<label><?php esc_html_e( 'Slug', 'snipr-affiliate-links' ); ?>
						<span class="snipr-afl-slug-row">
							<input name="slug" id="snipr-afl-slug" type="text" class="regular-text" value="<?php echo esc_attr( $link->slug ?? '' ); ?>" <?php echo $is_edit ? 'readonly' : ''; ?> placeholder="<?php esc_attr_e( 'Leave blank for random (e.g. w7a)', 'snipr-affiliate-links' ); ?>" />
							<?php if ( ! $is_edit ) : ?><button type="button" class="button snipr-afl-random-slug"><?php esc_html_e( 'Random', 'snipr-affiliate-links' ); ?></button><?php endif; ?>
						</span>
					</label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Destination URL', 'snipr-affiliate-links' ); ?><input name="destination" type="url" class="large-text" value="<?php echo esc_url( $link->destination ?? '' ); ?>" required /></label>
					<label><?php esc_html_e( 'Category', 'snipr-affiliate-links' ); ?><input name="category" list="snipr-cats" value="<?php echo esc_attr( $link->category ?? '' ); ?>" /><datalist id="snipr-cats"><?php foreach ( $cats as $c ) : ?><option value="<?php echo esc_attr( $c->name ); ?>"><?php endforeach; ?></datalist></label>
					<label><?php esc_html_e( 'Folder', 'snipr-affiliate-links' ); ?>
						<select name="folder_id">
							<option value=""><?php esc_html_e( '— None —', 'snipr-affiliate-links' ); ?></option>
							<?php foreach ( $folders as $f ) : ?><option value="<?php echo (int) $f->id; ?>" <?php selected( (int) ( $link->folder_id ?? 0 ), (int) $f->id ); ?>><?php echo esc_html( $f->name ); ?></option><?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Tags', 'snipr-affiliate-links' ); ?><input name="tags" type="text" value="<?php echo esc_attr( $link->tags ?? '' ); ?>" placeholder="<?php esc_attr_e( 'affiliate, email, twitter', 'snipr-affiliate-links' ); ?>" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Notes', 'snipr-affiliate-links' ); ?><textarea name="notes" rows="2" class="large-text"><?php echo esc_textarea( $link->notes ?? '' ); ?></textarea></label>
				</div>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'tracking-utm', 'title' => __( 'Tracking & UTM', 'snipr-affiliate-links' ), 'desc' => __( 'Append campaign parameters to destination.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-chart-line' ),
			static function () use ( $link ) {
				?>
				<div class="snipr-afl-field-grid snipr-afl-field-grid-3">
					<label>utm_source<input name="utm_source" type="text" value="<?php echo esc_attr( $link->utm_source ?? '' ); ?>" /></label>
					<label>utm_medium<input name="utm_medium" type="text" value="<?php echo esc_attr( $link->utm_medium ?? get_option( 'snipr_afl_default_utm_medium', 'affiliate' ) ); ?>" /></label>
					<label>utm_campaign<input name="utm_campaign" type="text" value="<?php echo esc_attr( $link->utm_campaign ?? '' ); ?>" /></label>
					<label><?php esc_html_e( 'Redirect type', 'snipr-affiliate-links' ); ?>
						<select name="redirect_type">
							<?php
							$rt = $link->redirect_type ?? get_option( 'snipr_afl_default_redirect', '302' );
							foreach ( array( '301' => __( '301 Permanent', 'snipr-affiliate-links' ), '302' => __( '302 Temporary', 'snipr-affiliate-links' ), '307' => __( '307 Temporary', 'snipr-affiliate-links' ) ) as $code => $label ) :
								?>
								<option value="<?php echo esc_attr( $code ); ?>" <?php selected( $rt, $code ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Expires', 'snipr-affiliate-links' ); ?><input name="expires_at" type="datetime-local" value="<?php echo $link && $link->expires_at ? esc_attr( gmdate( 'Y-m-d\TH:i', strtotime( $link->expires_at ) ) ) : ''; ?>" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Expired redirect URL', 'snipr-affiliate-links' ); ?><input name="fallback_url" type="url" class="large-text" value="<?php echo esc_url( $link->fallback_url ?? '' ); ?>" placeholder="<?php esc_attr_e( 'Where to send visitors after expiry', 'snipr-affiliate-links' ); ?>" /></label>
				</div>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'advanced-redirects', 'title' => __( 'Advanced redirects', 'snipr-affiliate-links' ), 'desc' => __( 'PrettyLinks Pro: HTTP, meta refresh, JS, pixel, or route via Snipr.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-randomize' ),
			static function () use ( $link ) {
				$mode       = $link->wp_redirect_mode ?? 'http';
				$cloak_mode = $link->cloak_mode ?? 'default';
				?>
				<div class="snipr-afl-field-grid snipr-afl-field-grid-3">
					<label><?php esc_html_e( 'WP redirect mode', 'snipr-affiliate-links' ); ?>
						<select name="wp_redirect_mode">
							<?php foreach ( array( 'http' => 'HTTP redirect', 'meta' => 'Meta refresh', 'js' => 'JavaScript', 'pixel' => 'Tracking pixel + JS', 'via_snipr' => 'Via Snipr URL' ) as $val => $label ) : ?>
								<option value="<?php echo esc_attr( $val ); ?>" <?php selected( $mode, $val ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</label>
					<label><?php esc_html_e( 'Cloak mode', 'snipr-affiliate-links' ); ?>
						<select name="cloak_mode">
							<option value="default" <?php selected( $cloak_mode, 'default' ); ?>><?php esc_html_e( 'Default behavior', 'snipr-affiliate-links' ); ?></option>
							<option value="iframe" <?php selected( $cloak_mode, 'iframe' ); ?>><?php esc_html_e( 'Iframe cloak page', 'snipr-affiliate-links' ); ?></option>
							<option value="force_snipr" <?php selected( $cloak_mode, 'force_snipr' ); ?>><?php esc_html_e( 'Always use Snipr URL', 'snipr-affiliate-links' ); ?></option>
							<option value="force_destination" <?php selected( $cloak_mode, 'force_destination' ); ?>><?php esc_html_e( 'Always direct destination', 'snipr-affiliate-links' ); ?></option>
						</select>
					</label>
					<label class="snipr-afl-toggle" style="align-self:end"><input type="checkbox" name="forward_params" value="1" <?php checked( ! isset( $link->forward_params ) || ! empty( $link->forward_params ) ); ?> /><span><?php esc_html_e( 'Forward incoming URL params', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle" style="align-self:end"><input type="checkbox" name="bot_filter" value="1" <?php checked( ! isset( $link->bot_filter ) || ! empty( $link->bot_filter ) ); ?> /><span><?php esc_html_e( 'Bot filter (skip bot click logs)', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle" style="align-self:end"><input type="checkbox" name="hide_referrer" value="1" <?php checked( ! empty( $link->hide_referrer ) ); ?> /><span><?php esc_html_e( 'Hide referrer (Snipr Growth+)', 'snipr-affiliate-links' ); ?></span></label>
				</div>
				<?php
			}
		);

		$rule_rows = $is_edit && ! empty( $link->id ) ? Snipr_Affiliate_Links_Rules_Service::get_local( (int) $link->id ) : array();
		if ( ! $rule_rows ) {
			$rule_rows = array(
				array(
					'type'           => 'geo',
					'conditions'     => array( 'countries' => array() ),
					'destinationUrl' => '',
				),
			);
		}
		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'geo-rules', 'title' => __( 'Rule-based routing', 'snipr-affiliate-links' ), 'desc' => __( 'Geo, device, time windows, weighted rotate, and A/B split rules.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-location-alt' ),
			static function () use ( $rule_rows ) {
				echo '<div class="snipr-afl-rules-matrix">';
				foreach ( $rule_rows as $row ) {
					$type       = $row['type'] ?? 'geo';
					$conditions = is_array( $row['conditions'] ?? null ) ? $row['conditions'] : array();
					$countries  = isset( $conditions['countries'] ) && is_array( $conditions['countries'] ) ? implode( ', ', $conditions['countries'] ) : '';
					$device     = is_array( $conditions['devices'] ?? null ) ? ( $conditions['devices'][0] ?? 'mobile' ) : 'mobile';
					$time_start = isset( $conditions['start'] ) ? (string) $conditions['start'] : '';
					$time_end   = isset( $conditions['end'] ) ? (string) $conditions['end'] : '';
					$time_tz    = isset( $conditions['timezone'] ) ? (string) $conditions['timezone'] : ( wp_timezone_string() ?: 'UTC' );
					$time_days  = isset( $conditions['days'] ) && is_array( $conditions['days'] ) ? implode( ',', $conditions['days'] ) : '';
					$ab_a       = '';
					$ab_b       = '';
					$ab_split   = 50;
					if ( 'ab' === $type ) {
						$variant = sanitize_key( (string) ( $conditions['variant'] ?? 'a' ) );
						$weight  = max( 1, min( 99, (int) ( $conditions['weight'] ?? 50 ) ) );
						if ( 'b' === $variant ) {
							$ab_b     = (string) ( $row['destinationUrl'] ?? '' );
							$ab_split = 100 - $weight;
						} else {
							$ab_a     = (string) ( $row['destinationUrl'] ?? '' );
							$ab_split = $weight;
						}
					}
					$rotate_text = '';
					if ( in_array( $type, array( 'rotate', 'rotator' ), true ) ) {
						$line = trim( (string) ( $row['destinationUrl'] ?? '' ) );
						if ( $line ) {
							$weight      = max( 1, (int) ( $conditions['weight'] ?? 1 ) );
							$rotate_text = $line . '|' . $weight;
						}
					}
					?>
					<div class="snipr-afl-rules-row">
						<select name="rule_type[]">
							<option value="geo" <?php selected( $type, 'geo' ); ?>>Geo</option>
							<option value="device" <?php selected( $type, 'device' ); ?>>Device</option>
							<option value="browser" <?php selected( $type, 'browser' ); ?>>Browser</option>
							<option value="os" <?php selected( $type, 'os' ); ?>>OS</option>
							<option value="time" <?php selected( $type, 'time' ); ?>>Time</option>
							<option value="rotate" <?php selected( $type, 'rotate' ); selected( $type, 'rotator' ); ?>>Rotate</option>
							<option value="ab" <?php selected( $type, 'ab' ); ?>>A/B</option>
						</select>
						<input type="text" name="rule_countries[]" value="<?php echo esc_attr( $countries ); ?>" placeholder="US, GB, CA" />
						<select name="rule_devices[]"><option value="mobile" <?php selected( $device, 'mobile' ); ?>>Mobile</option><option value="desktop" <?php selected( $device, 'desktop' ); ?>>Desktop</option><option value="tablet" <?php selected( $device, 'tablet' ); ?>>Tablet</option></select>
						<input type="text" name="rule_browsers[]" value="<?php echo esc_attr( isset( $conditions['browsers'] ) && is_array( $conditions['browsers'] ) ? implode( ', ', $conditions['browsers'] ) : 'chrome' ); ?>" placeholder="chrome, safari" />
						<input type="text" name="rule_oses[]" value="<?php echo esc_attr( isset( $conditions['oses'] ) && is_array( $conditions['oses'] ) ? implode( ', ', $conditions['oses'] ) : 'ios' ); ?>" placeholder="ios, android" />
						<input type="url" name="rule_destination[]" value="<?php echo esc_url( $row['destinationUrl'] ?? '' ); ?>" placeholder="https://destination" class="large-text" />
						<textarea name="rule_rotate_urls[]" rows="2" class="large-text" placeholder="https://a.example|70&#10;https://b.example|30"><?php echo esc_textarea( $rotate_text ); ?></textarea>
						<input type="url" name="rule_ab_a[]" value="<?php echo esc_url( $ab_a ); ?>" placeholder="A URL" />
						<input type="url" name="rule_ab_b[]" value="<?php echo esc_url( $ab_b ); ?>" placeholder="B URL" />
						<input type="number" name="rule_ab_split[]" min="1" max="99" value="<?php echo esc_attr( (string) $ab_split ); ?>" placeholder="A %" />
						<input type="time" name="rule_time_start[]" value="<?php echo esc_attr( $time_start ); ?>" />
						<input type="time" name="rule_time_end[]" value="<?php echo esc_attr( $time_end ); ?>" />
						<input type="text" name="rule_time_timezone[]" value="<?php echo esc_attr( $time_tz ); ?>" placeholder="America/New_York" />
						<input type="text" name="rule_time_days[]" value="<?php echo esc_attr( $time_days ); ?>" placeholder="mon,tue,wed" />
					</div>
					<?php
				}
				echo '</div><p class="description">' . esc_html__( 'Rotate format: one URL per line using optional |weight (max 20 URLs). A/B split is percent for variant A. Time uses HH:MM and optional day list (mon..sun). Rules sync to Snipr on save.', 'snipr-affiliate-links' ) . '</p>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'analytics-tracking', 'title' => __( 'Google Analytics', 'snipr-affiliate-links' ), 'desc' => __( 'Per-link GA4/GTM — fires on meta/JS redirects and syncs to Snipr.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-chart-area' ),
			static function () use ( $link ) {
				?>
				<div class="snipr-afl-field-grid snipr-afl-field-grid-3">
					<label>GA4 ID<input name="ga4_id" value="<?php echo esc_attr( $link->ga4_id ?? '' ); ?>" placeholder="G-XXXXXXXX" /></label>
					<label>GTM ID<input name="gtm_id" value="<?php echo esc_attr( $link->gtm_id ?? '' ); ?>" placeholder="GTM-XXXXXXX" /></label>
					<label>OG title<input name="og_title" value="<?php echo esc_attr( $link->og_title ?? '' ); ?>" /></label>
				</div>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'product-display', 'title' => __( 'Product display box', 'snipr-affiliate-links' ), 'desc' => __( 'PrettyLinks Pro — [snipr_product_box slug="…"]', 'snipr-affiliate-links' ), 'icon' => 'dashicons-cart' ),
			static function () use ( $link ) {
				$style = $link->product_box_style ?? 'card';
				?>
				<div class="snipr-afl-field-grid">
					<label class="snipr-afl-span2"><?php esc_html_e( 'Product image URL', 'snipr-affiliate-links' ); ?><input name="product_image" type="url" class="large-text" value="<?php echo esc_url( $link->product_image ?? '' ); ?>" /></label>
					<label><?php esc_html_e( 'Price', 'snipr-affiliate-links' ); ?><input name="product_price" value="<?php echo esc_attr( $link->product_price ?? '' ); ?>" placeholder="$29" /></label>
					<label><?php esc_html_e( 'Box style', 'snipr-affiliate-links' ); ?>
						<select name="product_box_style">
							<?php foreach ( array( 'card', 'minimal', 'highlight', 'payment' ) as $s ) : ?><option value="<?php echo esc_attr( $s ); ?>" <?php selected( $style, $s ); ?>><?php echo esc_html( ucfirst( $s ) ); ?></option><?php endforeach; ?>
						</select>
					</label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Description', 'snipr-affiliate-links' ); ?><textarea name="product_description" rows="2" class="large-text"><?php echo esc_textarea( $link->product_description ?? '' ); ?></textarea></label>
					<label><?php esc_html_e( 'Button text', 'snipr-affiliate-links' ); ?><input name="product_button_text" value="<?php echo esc_attr( $link->product_button_text ?? '' ); ?>" /></label>
				</div>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'prettypay', 'title' => __( 'PrettyPay™', 'snipr-affiliate-links' ), 'desc' => __( 'Stripe Payment Links from your branded short URL.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-money-alt' ),
			static function () use ( $link ) {
				$lt = $link->link_type ?? 'affiliate';
				$embed = $link->stripe_embed_mode ?? 'link';
				?>
				<label><?php esc_html_e( 'Link type', 'snipr-affiliate-links' ); ?>
					<select name="link_type">
						<option value="affiliate" <?php selected( $lt, 'affiliate' ); ?>><?php esc_html_e( 'Affiliate / redirect', 'snipr-affiliate-links' ); ?></option>
						<option value="payment" <?php selected( $lt, 'payment' ); ?>><?php esc_html_e( 'PrettyPay (Stripe Payment Link)', 'snipr-affiliate-links' ); ?></option>
					</select>
				</label>
				<div class="snipr-afl-field-grid snipr-afl-field-grid-3" style="margin-top:12px">
					<label><?php esc_html_e( 'Stripe embed mode', 'snipr-affiliate-links' ); ?>
						<select name="stripe_embed_mode">
							<option value="link" <?php selected( $embed, 'link' ); ?>><?php esc_html_e( 'Payment link redirect', 'snipr-affiliate-links' ); ?></option>
							<option value="buy_button" <?php selected( $embed, 'buy_button' ); ?>><?php esc_html_e( 'Embedded Buy Button', 'snipr-affiliate-links' ); ?></option>
							<option value="checkout_session" <?php selected( $embed, 'checkout_session' ); ?>><?php esc_html_e( 'Stripe Checkout Session', 'snipr-affiliate-links' ); ?></option>
						</select>
					</label>
					<label><?php esc_html_e( 'Buy button ID', 'snipr-affiliate-links' ); ?><input name="stripe_buy_button_id" value="<?php echo esc_attr( $link->stripe_buy_button_id ?? '' ); ?>" placeholder="buy_btn_…" /></label>
					<label><?php esc_html_e( 'Publishable key', 'snipr-affiliate-links' ); ?><input name="stripe_publishable_key" value="<?php echo esc_attr( $link->stripe_publishable_key ?? '' ); ?>" placeholder="pk_live_…" /></label>
					<label><?php esc_html_e( 'Currency', 'snipr-affiliate-links' ); ?><input name="stripe_currency" maxlength="3" value="<?php echo esc_attr( $link->stripe_currency ?? 'USD' ); ?>" /></label>
				</div>
				<p class="description"><?php esc_html_e( 'PrettyPay: Stripe Payment Link, Buy Button embed, or hosted Checkout Session (requires secret key in Settings).', 'snipr-affiliate-links' ); ?></p>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'pro-features', 'title' => __( 'Pro features', 'snipr-affiliate-links' ), 'desc' => __( 'Password, deep links, webhooks, per-link disclaimer.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-lock' ),
			static function () use ( $link, $is_edit ) {
				?>
				<div class="snipr-afl-field-grid">
					<label><?php esc_html_e( 'Link password', 'snipr-affiliate-links' ); ?><input type="password" name="link_password" autocomplete="new-password" placeholder="<?php echo $is_edit && ! empty( $link->password_hash ) ? esc_attr__( 'Leave blank to keep current', 'snipr-affiliate-links' ) : ''; ?>" /></label>
					<?php if ( $is_edit && ! empty( $link->password_hash ) ) : ?>
						<label class="snipr-afl-toggle" style="align-self:end"><input type="checkbox" name="clear_password" value="1" /><span><?php esc_html_e( 'Remove password', 'snipr-affiliate-links' ); ?></span></label>
					<?php endif; ?>
					<label><?php esc_html_e( 'iOS deep link', 'snipr-affiliate-links' ); ?><input type="text" name="ios_deep_link" class="large-text" value="<?php echo esc_attr( $link->ios_deep_link ?? '' ); ?>" placeholder="myapp://path or https://…" /></label>
					<label><?php esc_html_e( 'Android deep link', 'snipr-affiliate-links' ); ?><input type="text" name="android_deep_link" class="large-text" value="<?php echo esc_attr( $link->android_deep_link ?? '' ); ?>" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Click webhook URL', 'snipr-affiliate-links' ); ?><input type="url" name="webhook_url" class="large-text" value="<?php echo esc_url( $link->webhook_url ?? '' ); ?>" /></label>
					<label><?php esc_html_e( 'Notify email', 'snipr-affiliate-links' ); ?><input type="email" name="notify_email" value="<?php echo esc_attr( $link->notify_email ?? '' ); ?>" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Per-link disclaimer', 'snipr-affiliate-links' ); ?><textarea name="disclaimer_text" rows="2" class="large-text"><?php echo esc_textarea( $link->disclaimer_text ?? '' ); ?></textarea></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="is_cloaked" value="1" <?php checked( ! empty( $link->is_cloaked ) ); ?> /><span><?php esc_html_e( 'Cloak via iframe (Snipr Growth+)', 'snipr-affiliate-links' ); ?></span></label>
				</div>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'behavior-options', 'title' => __( 'Behavior & compliance', 'snipr-affiliate-links' ), 'desc' => __( 'Amazon, nofollow, new tab, enabled.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-shield' ),
			static function () use ( $link, $is_edit ) {
				$health = $link->health_status ?? 'unknown';
				if ( $is_edit ) {
					echo '<p>' . esc_html__( 'Link health:', 'snipr-affiliate-links' ) . ' <span class="snipr-afl-badge snipr-afl-badge-' . ( 'ok' === $health ? 'green' : ( 'broken' === $health ? 'red' : 'amber' ) ) . '">' . esc_html( $health ) . '</span>';
					echo ' <a class="button button-small" href="' . esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links&action=edit&health_check=1&id=' . (int) $link->id ), 'snipr_health_' . (int) $link->id ) ) . '">' . esc_html__( 'Check now', 'snipr-affiliate-links' ) . '</a></p>';
				}
				?>
				<div class="snipr-afl-toggle-grid">
					<label class="snipr-afl-toggle"><input type="checkbox" name="enabled" value="1" <?php checked( ! $link || (int) $link->enabled ); ?> /><span><?php esc_html_e( 'Enabled', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="nofollow" value="1" <?php checked( ! $link || (int) ( $link->nofollow ?? 1 ) ); ?> /><span>nofollow + sponsored</span></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="new_tab" value="1" <?php checked( ! empty( $link->new_tab ) ); ?> /><span><?php esc_html_e( 'New tab', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="uncloak_amazon" value="1" <?php checked( ! $link || (int) ( $link->uncloak_amazon ?? 0 ) ); ?> /><span><?php esc_html_e( 'Amazon uncloak', 'snipr-affiliate-links' ); ?></span></label>
				</div>
				<?php
			}
		);

		echo '<p class="submit"><button type="submit" class="button button-primary button-hero">' . esc_html__( 'Save & sync to Snipr', 'snipr-affiliate-links' ) . '</button></p></form>';
		Snipr_Affiliate_Links_Admin_Layout::close();
	}

	/** @param array<string,mixed> $post @return array<string,mixed> */
	private static function input_from_post( array $post ): array {
		return array(
			'slug'                => sanitize_title( $post['slug'] ?? '' ),
			'destination'         => esc_url_raw( $post['destination'] ?? '' ),
			'title'               => sanitize_text_field( $post['title'] ?? '' ),
			'category'            => sanitize_text_field( $post['category'] ?? '' ),
			'notes'               => sanitize_textarea_field( $post['notes'] ?? '' ),
			'utm_source'          => sanitize_text_field( $post['utm_source'] ?? '' ),
			'utm_medium'          => sanitize_text_field( $post['utm_medium'] ?? '' ),
			'utm_campaign'        => sanitize_text_field( $post['utm_campaign'] ?? '' ),
			'is_cloaked'          => ! empty( $post['is_cloaked'] ),
			'uncloak_amazon'      => ! empty( $post['uncloak_amazon'] ),
			'nofollow'            => ! empty( $post['nofollow'] ),
			'new_tab'             => ! empty( $post['new_tab'] ),
			'enabled'             => ! empty( $post['enabled'] ),
			'hide_referrer'       => ! empty( $post['hide_referrer'] ),
			'forward_params'      => ! empty( $post['forward_params'] ),
			'bot_filter'          => ! empty( $post['bot_filter'] ),
			'expires_at'          => sanitize_text_field( $post['expires_at'] ?? '' ),
			'redirect_type'       => sanitize_text_field( $post['redirect_type'] ?? '302' ),
			'wp_redirect_mode'    => sanitize_key( $post['wp_redirect_mode'] ?? 'http' ),
			'cloak_mode'          => sanitize_key( $post['cloak_mode'] ?? 'default' ),
			'tags'                => sanitize_text_field( $post['tags'] ?? '' ),
			'fallback_url'        => esc_url_raw( $post['fallback_url'] ?? '' ),
			'ga4_id'              => sanitize_text_field( $post['ga4_id'] ?? '' ),
			'gtm_id'              => sanitize_text_field( $post['gtm_id'] ?? '' ),
			'og_title'            => sanitize_text_field( $post['og_title'] ?? '' ),
			'link_type'           => sanitize_key( $post['link_type'] ?? 'affiliate' ),
			'product_image'       => esc_url_raw( $post['product_image'] ?? '' ),
			'product_price'       => sanitize_text_field( $post['product_price'] ?? '' ),
			'product_description' => sanitize_textarea_field( $post['product_description'] ?? '' ),
			'product_button_text' => sanitize_text_field( $post['product_button_text'] ?? '' ),
			'product_box_style'   => sanitize_key( $post['product_box_style'] ?? 'card' ),
			'folder_id'           => (int) ( $post['folder_id'] ?? 0 ),
			'webhook_url'         => esc_url_raw( $post['webhook_url'] ?? '' ),
			'notify_email'        => sanitize_email( $post['notify_email'] ?? '' ),
			'ios_deep_link'       => sanitize_text_field( $post['ios_deep_link'] ?? '' ),
			'android_deep_link'   => sanitize_text_field( $post['android_deep_link'] ?? '' ),
			'disclaimer_text'     => sanitize_textarea_field( $post['disclaimer_text'] ?? '' ),
			'link_password'       => (string) ( $post['link_password'] ?? '' ),
			'clear_password'      => ! empty( $post['clear_password'] ),
			'stripe_embed_mode'   => sanitize_key( $post['stripe_embed_mode'] ?? 'link' ),
			'stripe_buy_button_id'=> sanitize_text_field( $post['stripe_buy_button_id'] ?? '' ),
			'stripe_publishable_key' => sanitize_text_field( $post['stripe_publishable_key'] ?? '' ),
			'stripe_currency'     => strtoupper( sanitize_text_field( $post['stripe_currency'] ?? 'USD' ) ),
			'snipr_rules'         => Snipr_Affiliate_Links_Rules_Service::parse_post( $post ),
		);
	}
}
