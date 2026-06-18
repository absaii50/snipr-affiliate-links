<?php
/**
 * Settings — vault theme.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Settings {

	public static function render_page(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_POST['snipr_settings_nonce'] ) && wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['snipr_settings_nonce'] ) ), 'snipr_settings_save' ) ) {
			$api_key = isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '';
			if ( $api_key !== '' ) {
				Snipr_Affiliate_Links_Api_Client::store_api_key( $api_key );
			}
			$allowed_auto_post_types = array_keys( self::available_auto_post_types() );
			$posted_auto_post_types  = isset( $_POST['auto_post_cpts'] ) && is_array( $_POST['auto_post_cpts'] )
				? array_map( 'sanitize_key', wp_unslash( $_POST['auto_post_cpts'] ) )
				: array();
			$auto_post_types         = array_values( array_intersect( $posted_auto_post_types, $allowed_auto_post_types ) );
			update_option( 'snipr_afl_api_base', esc_url_raw( wp_unslash( $_POST['api_base'] ?? 'https://snipr.sh/api' ) ) );
			update_option( 'snipr_afl_url_prefix', sanitize_title( wp_unslash( $_POST['url_prefix'] ?? 'go' ) ) );
			update_option( 'snipr_afl_autolink_enabled', isset( $_POST['autolink_enabled'] ) ? '1' : '0' );
			update_option( 'snipr_afl_autolink_comments', isset( $_POST['autolink_comments'] ) ? '1' : '0' );
			update_option( 'snipr_afl_autolink_excerpt', isset( $_POST['autolink_excerpt'] ) ? '1' : '0' );
			update_option( 'snipr_afl_disclaimer_text', wp_kses_post( wp_unslash( $_POST['disclaimer_text'] ?? '' ) ) );
			update_option( 'snipr_afl_uncloak_amazon', isset( $_POST['uncloak_amazon'] ) ? '1' : '0' );
			update_option( 'snipr_afl_default_utm_source', sanitize_text_field( wp_unslash( $_POST['default_utm_source'] ?? '' ) ) );
			update_option( 'snipr_afl_default_utm_medium', sanitize_text_field( wp_unslash( $_POST['default_utm_medium'] ?? 'affiliate' ) ) );
			update_option( 'snipr_afl_default_utm_campaign', sanitize_text_field( wp_unslash( $_POST['default_utm_campaign'] ?? '' ) ) );
			update_option( 'snipr_afl_default_redirect', sanitize_text_field( wp_unslash( $_POST['default_redirect'] ?? '302' ) ) );
			update_option( 'snipr_afl_auto_post_links', isset( $_POST['auto_post_links'] ) ? '1' : '0' );
			update_option( 'snipr_afl_auto_post_cpts', $auto_post_types ?: array( 'post', 'page' ) );
			update_option( 'snipr_afl_ga_enabled', isset( $_POST['ga_enabled'] ) ? '1' : '0' );
			update_option( 'snipr_afl_ga_event', sanitize_key( wp_unslash( $_POST['ga_event'] ?? 'snipr_affiliate_click' ) ) );
			update_option( 'snipr_afl_click_notify_enabled', isset( $_POST['click_notify_enabled'] ) ? '1' : '0' );
			update_option( 'snipr_afl_click_notify_email', sanitize_email( wp_unslash( $_POST['click_notify_email'] ?? '' ) ) );
			update_option( 'snipr_afl_click_notify_throttle', max( 60, (int) ( $_POST['click_notify_throttle'] ?? 300 ) ) );
			update_option( 'snipr_afl_global_webhook', esc_url_raw( wp_unslash( $_POST['global_webhook'] ?? '' ) ) );
			update_option( 'snipr_afl_custom_base_url', esc_url_raw( wp_unslash( $_POST['custom_base_url'] ?? '' ) ) );
			update_option( 'snipr_afl_bookmarklet_label', sanitize_text_field( wp_unslash( $_POST['bookmarklet_label'] ?? '' ) ) );
			$stripe_pk = isset( $_POST['stripe_publishable_key'] ) ? sanitize_text_field( wp_unslash( $_POST['stripe_publishable_key'] ) ) : '';
			update_option( 'snipr_afl_stripe_publishable_key', $stripe_pk );
			$stripe_sk = isset( $_POST['stripe_secret_key'] ) ? sanitize_text_field( wp_unslash( $_POST['stripe_secret_key'] ) ) : '';
			if ( $stripe_sk !== '' ) {
				Snipr_Affiliate_Links_Stripe_Client::store_secret_key( $stripe_sk );
			}
			$stripe_wh = isset( $_POST['stripe_webhook_secret'] ) ? sanitize_text_field( wp_unslash( $_POST['stripe_webhook_secret'] ) ) : '';
			if ( $stripe_wh !== '' ) {
				Snipr_Affiliate_Links_Stripe_Client::store_webhook_secret( $stripe_wh );
			}
			update_option( 'snipr_afl_stripe_default_currency', strtoupper( sanitize_text_field( wp_unslash( $_POST['stripe_default_currency'] ?? 'USD' ) ) ) );
			Snipr_Affiliate_Links_Redirect_Handler::register_rewrite_rules();
			flush_rewrite_rules();
			echo '<div class="notice notice-success"><p>' . esc_html__( 'Settings saved.', 'snipr-affiliate-links' ) . '</p></div>';
		}

		if ( isset( $_GET['test_connection'] ) && check_admin_referer( 'snipr_test_connection' ) ) {
			$test = ( new Snipr_Affiliate_Links_Api_Client() )->test_connection();
			echo '<div class="notice notice-' . esc_attr( $test['ok'] ? 'success' : 'error' ) . '"><p>' . esc_html( $test['message'] ) . '</p></div>';
		}

		$prefix = (string) get_option( 'snipr_afl_url_prefix', 'go' );
		$auto_post_types = self::available_auto_post_types();
		$selected_auto_post_cpts = self::normalized_auto_post_cpts( array_keys( $auto_post_types ) );

		Snipr_Affiliate_Links_Admin_Layout::open(
			array(
				'title'    => __( 'Settings', 'snipr-affiliate-links' ),
				'subtitle' => __( 'Vault — API credentials, defaults, compliance', 'snipr-affiliate-links' ),
				'theme'    => 'vault',
			)
		);

		echo '<form method="post">'; wp_nonce_field( 'snipr_settings_save', 'snipr_settings_nonce' );

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'api-key', 'title' => __( 'Snipr API connection', 'snipr-affiliate-links' ), 'desc' => __( 'Encrypted API key — Pro+ required.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-lock', 'badge' => __( 'Secure', 'snipr-affiliate-links' ) ),
			static function () {
				$masked = (string) get_option( 'snipr_afl_api_key', '' ) ? '••••••••' : '';
				?>
				<div class="snipr-afl-vault-field">
					<label for="api_key"><?php esc_html_e( 'API key', 'snipr-affiliate-links' ); ?></label>
					<input type="password" id="api_key" name="api_key" class="regular-text" placeholder="<?php echo esc_attr( $masked ?: 'sk_live_…' ); ?>" autocomplete="new-password" />
					<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links-settings&test_connection=1' ), 'snipr_test_connection' ) ); ?>"><?php esc_html_e( 'Test connection', 'snipr-affiliate-links' ); ?></a>
				</div>
				<label for="api_base"><?php esc_html_e( 'API base URL', 'snipr-affiliate-links' ); ?></label>
				<input type="url" id="api_base" name="api_base" class="regular-text" value="<?php echo esc_attr( get_option( 'snipr_afl_api_base', 'https://snipr.sh/api' ) ); ?>" />
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'wp-url-prefix', 'title' => __( 'WordPress URL prefix', 'snipr-affiliate-links' ), 'desc' => __( 'Pretty Links style path on your domain.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-admin-site' ),
			static function () use ( $prefix ) {
				echo '<label for="url_prefix">' . esc_html__( 'Prefix', 'snipr-affiliate-links' ) . '</label>';
				echo '<input type="text" id="url_prefix" name="url_prefix" value="' . esc_attr( $prefix ) . '" class="regular-text" />';
				echo '<p class="description">' . esc_html( home_url( '/' . $prefix . '/example-slug' ) ) . '</p>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'utm-defaults', 'title' => __( 'Default UTM parameters', 'snipr-affiliate-links' ), 'desc' => __( 'Applied when link has no per-link UTM.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-tag' ),
			static function () {
				?>
				<div class="snipr-afl-field-grid snipr-afl-field-grid-3">
					<label>utm_source<input name="default_utm_source" value="<?php echo esc_attr( get_option( 'snipr_afl_default_utm_source', '' ) ); ?>" /></label>
					<label>utm_medium<input name="default_utm_medium" value="<?php echo esc_attr( get_option( 'snipr_afl_default_utm_medium', 'affiliate' ) ); ?>" /></label>
					<label>utm_campaign<input name="default_utm_campaign" value="<?php echo esc_attr( get_option( 'snipr_afl_default_utm_campaign', '' ) ); ?>" /></label>
				</div>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'analytics-bridge', 'title' => __( 'Google Analytics & MonsterInsights', 'snipr-affiliate-links' ), 'desc' => __( 'Track outbound pretty-link clicks in GA4 / MonsterInsights.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-chart-line' ),
			static function () {
				$mi = Snipr_Affiliate_Links_Analytics_Bridge::monsterinsights_active();
				?>
				<div class="snipr-afl-toggle-grid">
					<label class="snipr-afl-toggle"><input type="checkbox" name="ga_enabled" value="1" <?php checked( get_option( 'snipr_afl_ga_enabled', '1' ), '1' ); ?> /><span><?php esc_html_e( 'Fire GA events on pretty-link clicks', 'snipr-affiliate-links' ); ?></span></label>
				</div>
				<label><?php esc_html_e( 'Event name', 'snipr-affiliate-links' ); ?><input name="ga_event" value="<?php echo esc_attr( get_option( 'snipr_afl_ga_event', 'snipr_affiliate_click' ) ); ?>" class="regular-text" /></label>
				<?php if ( $mi ) : ?><p class="description"><?php esc_html_e( 'MonsterInsights detected — events will use __gaTracker when available.', 'snipr-affiliate-links' ); ?></p><?php endif; ?>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'redirect-defaults', 'title' => __( 'Redirect defaults', 'snipr-affiliate-links' ), 'desc' => __( 'PrettyLinks-style 301, 302, or 307 for new links.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-randomize' ),
			static function () {
				$rt = (string) get_option( 'snipr_afl_default_redirect', '302' );
				echo '<label for="default_redirect">' . esc_html__( 'Default redirect type', 'snipr-affiliate-links' ) . '</label>';
				echo '<select name="default_redirect" id="default_redirect">';
				foreach ( array( '301', '302', '307' ) as $code ) {
					echo '<option value="' . esc_attr( $code ) . '" ' . selected( $rt, $code, false ) . '>' . esc_html( $code ) . '</option>';
				}
				echo '</select>';
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'autolink-global', 'title' => __( 'Auto-link & automation', 'snipr-affiliate-links' ), 'desc' => __( 'Global toggles for content, Amazon, and auto post links.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-yes-alt' ),
			static function () use ( $auto_post_types, $selected_auto_post_cpts ) {
				?>
				<div class="snipr-afl-toggle-grid">
					<label class="snipr-afl-toggle"><input type="checkbox" name="autolink_enabled" value="1" <?php checked( get_option( 'snipr_afl_autolink_enabled', '1' ), '1' ); ?> /><span><?php esc_html_e( 'Enable auto-linking in content (single + home/archive)', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="autolink_excerpt" value="1" <?php checked( get_option( 'snipr_afl_autolink_excerpt', '0' ), '1' ); ?> /><span><?php esc_html_e( 'Enable auto-linking in excerpts on home/archive', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="autolink_comments" value="1" <?php checked( get_option( 'snipr_afl_autolink_comments', '0' ), '1' ); ?> /><span><?php esc_html_e( 'Enable auto-linking in comment text', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="uncloak_amazon" value="1" <?php checked( get_option( 'snipr_afl_uncloak_amazon', '1' ), '1' ); ?> /><span><?php esc_html_e( 'Global Amazon uncloak', 'snipr-affiliate-links' ); ?></span></label>
					<label class="snipr-afl-toggle"><input type="checkbox" name="auto_post_links" value="1" <?php checked( get_option( 'snipr_afl_auto_post_links', '0' ), '1' ); ?> /><span><?php esc_html_e( 'Auto-create pretty link when publishing posts/pages', 'snipr-affiliate-links' ); ?></span></label>
				</div>
				<fieldset style="margin-top:12px;">
					<legend><strong><?php esc_html_e( 'Auto-create for post types', 'snipr-affiliate-links' ); ?></strong></legend>
					<div class="snipr-afl-toggle-grid" style="margin-top:8px;">
					<?php foreach ( $auto_post_types as $post_type_name => $post_type_obj ) : ?>
						<label class="snipr-afl-toggle">
							<input type="checkbox" name="auto_post_cpts[]" value="<?php echo esc_attr( $post_type_name ); ?>" <?php checked( in_array( $post_type_name, $selected_auto_post_cpts, true ) ); ?> />
							<span><?php echo esc_html( $post_type_obj->labels->singular_name ?: $post_type_obj->label ?: $post_type_name ); ?></span>
						</label>
					<?php endforeach; ?>
					</div>
				</fieldset>
				<label for="disclaimer_text" style="display:block;margin-top:12px;">
					<strong><?php esc_html_e( 'Affiliate disclaimer text', 'snipr-affiliate-links' ); ?></strong>
				</label>
				<textarea id="disclaimer_text" name="disclaimer_text" rows="3" class="large-text" placeholder="<?php esc_attr_e( 'This post may contain affiliate links. We may earn a commission at no extra cost to you.', 'snipr-affiliate-links' ); ?>"><?php echo esc_textarea( (string) get_option( 'snipr_afl_disclaimer_text', 'This post may contain affiliate links. We may earn a commission at no extra cost to you.' ) ); ?></textarea>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'prettypay-global', 'title' => __( 'PrettyPay / Stripe', 'snipr-affiliate-links' ), 'desc' => __( 'Global Stripe defaults for payment links and Buy Button embeds.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-money-alt' ),
			static function () {
				?>
				<div class="snipr-afl-field-grid">
					<label class="snipr-afl-span2"><?php esc_html_e( 'Default publishable key', 'snipr-affiliate-links' ); ?><input type="text" name="stripe_publishable_key" class="large-text" value="<?php echo esc_attr( get_option( 'snipr_afl_stripe_publishable_key', '' ) ); ?>" placeholder="pk_live_…" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Secret key (Checkout Session)', 'snipr-affiliate-links' ); ?><input type="password" name="stripe_secret_key" class="large-text" autocomplete="new-password" placeholder="<?php echo Snipr_Affiliate_Links_Stripe_Client::is_configured() ? esc_attr__( 'Leave blank to keep current', 'snipr-affiliate-links' ) : 'sk_live_…'; ?>" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Webhook signing secret', 'snipr-affiliate-links' ); ?><input type="password" name="stripe_webhook_secret" class="large-text" autocomplete="new-password" placeholder="whsec_…" /></label>
					<label><?php esc_html_e( 'Default currency', 'snipr-affiliate-links' ); ?><input type="text" name="stripe_default_currency" maxlength="3" value="<?php echo esc_attr( get_option( 'snipr_afl_stripe_default_currency', 'USD' ) ); ?>" /></label>
				</div>
				<p class="description"><?php esc_html_e( 'Stripe webhook URL:', 'snipr-affiliate-links' ); ?> <code><?php echo esc_html( Snipr_Affiliate_Links_Stripe_Webhook::endpoint_url() ); ?></code></p>
				<p class="description"><?php esc_html_e( 'Listen for checkout.session.completed to record conversions in Reports.', 'snipr-affiliate-links' ); ?></p>
				<?php
			}
		);

		Snipr_Affiliate_Links_Admin_Layout::section(
			array( 'id' => 'notifications', 'title' => __( 'Click notifications & webhooks', 'snipr-affiliate-links' ), 'desc' => __( 'Pretty Links Pro — email alerts and outbound webhooks.', 'snipr-affiliate-links' ), 'icon' => 'dashicons-email' ),
			static function () {
				?>
				<div class="snipr-afl-field-grid">
					<label class="snipr-afl-toggle"><input type="checkbox" name="click_notify_enabled" value="1" <?php checked( get_option( 'snipr_afl_click_notify_enabled', '0' ), '1' ); ?> /><span><?php esc_html_e( 'Email on link clicks (throttled)', 'snipr-affiliate-links' ); ?></span></label>
					<label><?php esc_html_e( 'Notification email', 'snipr-affiliate-links' ); ?><input type="email" name="click_notify_email" value="<?php echo esc_attr( get_option( 'snipr_afl_click_notify_email', get_option( 'admin_email' ) ) ); ?>" class="regular-text" /></label>
					<label><?php esc_html_e( 'Throttle (seconds)', 'snipr-affiliate-links' ); ?><input type="number" name="click_notify_throttle" min="60" value="<?php echo esc_attr( (string) get_option( 'snipr_afl_click_notify_throttle', 300 ) ); ?>" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Global webhook URL', 'snipr-affiliate-links' ); ?><input type="url" name="global_webhook" class="large-text" value="<?php echo esc_url( get_option( 'snipr_afl_global_webhook', '' ) ); ?>" placeholder="https://hooks.example.com/clicks" /></label>
					<label class="snipr-afl-span2"><?php esc_html_e( 'Custom pretty-link base URL', 'snipr-affiliate-links' ); ?><input type="url" name="custom_base_url" class="large-text" value="<?php echo esc_url( get_option( 'snipr_afl_custom_base_url', '' ) ); ?>" placeholder="<?php echo esc_attr( home_url( '/go/' ) ); ?>" /></label>
					<label><?php esc_html_e( 'Bookmarklet button label', 'snipr-affiliate-links' ); ?><input type="text" name="bookmarklet_label" value="<?php echo esc_attr( get_option( 'snipr_afl_bookmarklet_label', __( 'Create with Snipr', 'snipr-affiliate-links' ) ) ); ?>" /></label>
				</div>
				<?php
			}
		);

		echo '<p class="submit"><button type="submit" class="button button-primary button-hero">' . esc_html__( 'Save settings', 'snipr-affiliate-links' ) . '</button></p></form>';
		Snipr_Affiliate_Links_Admin_Layout::close();
	}

	/** @return array<string,WP_Post_Type> */
	private static function available_auto_post_types(): array {
		$objects = get_post_types(
			array(
				'public'  => true,
				'show_ui' => true,
			),
			'objects'
		);

		unset( $objects['attachment'] );
		return $objects;
	}

	/**
	 * @param array<int,string> $allowed_post_types
	 * @return array<int,string>
	 */
	private static function normalized_auto_post_cpts( array $allowed_post_types ): array {
		$raw = get_option( 'snipr_afl_auto_post_cpts', array( 'post', 'page' ) );
		$selected = is_array( $raw ) ? array_map( 'sanitize_key', $raw ) : array( 'post', 'page' );
		$selected = array_values( array_unique( array_intersect( $selected, $allowed_post_types ) ) );
		return $selected ?: array_values( array_intersect( array( 'post', 'page' ), $allowed_post_types ) );
	}
}
