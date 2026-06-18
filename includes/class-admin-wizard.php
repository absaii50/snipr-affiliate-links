<?php
/**
 * Dashboard setup wizard UI.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Affiliate_Links_Admin_Wizard {

	public static function handle_actions(): void {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		if ( isset( $_GET['dismiss_setup'] ) && check_admin_referer( 'snipr_dismiss_setup' ) ) {
			Snipr_Affiliate_Links_Setup_Wizard::dismiss();
			self::notice(
				array(
					'ok'      => true,
					'message' => __( 'Setup wizard dismissed.', 'snipr-affiliate-links' ),
				)
			);
		}

		$result = Snipr_Affiliate_Links_Setup_Wizard::handle_request();
		if ( $result ) {
			self::notice( $result );
		}
	}

	public static function render_section(): void {
		if ( ! current_user_can( 'manage_options' ) || Snipr_Affiliate_Links_Setup_Wizard::is_complete() ) {
			return;
		}

		$step   = Snipr_Affiliate_Links_Setup_Wizard::current_step();
		$labels = Snipr_Affiliate_Links_Setup_Wizard::labels();

		Snipr_Affiliate_Links_Admin_Layout::section(
			array(
				'id'    => 'setup-wizard',
				'title' => __( 'Setup wizard', 'snipr-affiliate-links' ),
				'desc'  => __( 'Finish onboarding in five quick steps.', 'snipr-affiliate-links' ),
				'icon'  => 'dashicons-superhero-alt',
				'badge' => __( 'Onboarding', 'snipr-affiliate-links' ),
			),
			static function () use ( $step, $labels ) {
				echo '<div class="snipr-afl-steps">';
				$order = array( 'api', 'prefix', 'notifications', 'autolink', 'first_link', 'done' );
				foreach ( $order as $slug ) {
					$state = 'pending';
					if ( $slug === $step ) {
						$state = 'active';
					} elseif ( array_search( $slug, $order, true ) < array_search( $step, $order, true ) || ( 'done' === $step && 'done' === $slug ) ) {
						$state = 'done';
					}
					echo '<span class="snipr-afl-chip snipr-afl-chip-' . esc_attr( $state ) . '">' . esc_html( $labels[ $slug ] ) . '</span>';
				}
				echo '</div>';

				if ( 'api' === $step ) {
					self::render_api_step();
				} elseif ( 'prefix' === $step ) {
					self::render_prefix_step();
				} elseif ( 'notifications' === $step ) {
					self::render_notifications_step();
				} elseif ( 'autolink' === $step ) {
					self::render_autolink_step();
				} elseif ( 'first_link' === $step ) {
					self::render_first_link_step();
				} else {
					echo '<p>' . esc_html__( 'Everything is configured. You are ready to go.', 'snipr-affiliate-links' ) . '</p>';
				}

				$dismiss = wp_nonce_url( admin_url( 'admin.php?page=snipr-affiliate-links-dashboard&dismiss_setup=1' ), 'snipr_dismiss_setup' );
				echo '<p><a href="' . esc_url( $dismiss ) . '">' . esc_html__( 'Dismiss wizard', 'snipr-affiliate-links' ) . '</a></p>';
			}
		);
	}

	private static function render_api_step(): void {
		echo '<form method="post" class="snipr-afl-setup-form">';
		wp_nonce_field( 'snipr_afl_setup_wizard', 'snipr_setup_nonce' );
		echo '<input type="hidden" name="wizard_step" value="api" />';
		echo '<label for="snipr-setup-api">' . esc_html__( 'Snipr API key', 'snipr-affiliate-links' ) . '</label>';
		echo '<input id="snipr-setup-api" type="password" name="api_key" class="regular-text" placeholder="sk_live_..." autocomplete="new-password" required />';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save API key', 'snipr-affiliate-links' ) . '</button></p>';
		echo '</form>';
	}

	private static function render_prefix_step(): void {
		$prefix = (string) get_option( 'snipr_afl_url_prefix', 'go' );
		echo '<form method="post" class="snipr-afl-setup-form">';
		wp_nonce_field( 'snipr_afl_setup_wizard', 'snipr_setup_nonce' );
		echo '<input type="hidden" name="wizard_step" value="prefix" />';
		echo '<label for="snipr-setup-prefix">' . esc_html__( 'Link prefix', 'snipr-affiliate-links' ) . '</label>';
		echo '<input id="snipr-setup-prefix" type="text" name="url_prefix" class="regular-text" value="' . esc_attr( $prefix ) . '" />';
		echo '<p class="description">' . esc_html( home_url( '/' . trim( $prefix, '/' ) . '/example-slug' ) ) . '</p>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save prefix', 'snipr-affiliate-links' ) . '</button></p>';
		echo '</form>';
	}

	private static function render_notifications_step(): void {
		echo '<form method="post" class="snipr-afl-setup-form">';
		wp_nonce_field( 'snipr_afl_setup_wizard', 'snipr_setup_nonce' );
		echo '<input type="hidden" name="wizard_step" value="notifications" />';
		echo '<label class="snipr-afl-toggle"><input type="checkbox" name="click_notify_enabled" value="1" ' . checked( get_option( 'snipr_afl_click_notify_enabled', '0' ), '1', false ) . ' /> ' . esc_html__( 'Email me when links are clicked', 'snipr-affiliate-links' ) . '</label>';
		echo '<p><label>' . esc_html__( 'Notification email', 'snipr-affiliate-links' ) . '<input type="email" name="click_notify_email" class="regular-text" value="' . esc_attr( get_option( 'snipr_afl_click_notify_email', get_option( 'admin_email' ) ) ) . '" /></label></p>';
		echo '<p><label>' . esc_html__( 'Global webhook URL (optional)', 'snipr-affiliate-links' ) . '<input type="url" name="global_webhook" class="large-text" value="' . esc_url( get_option( 'snipr_afl_global_webhook', '' ) ) . '" /></label></p>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save & continue', 'snipr-affiliate-links' ) . '</button></p></form>';
	}

	private static function render_autolink_step(): void {
		echo '<form method="post" class="snipr-afl-setup-form">';
		wp_nonce_field( 'snipr_afl_setup_wizard', 'snipr_setup_nonce' );
		echo '<input type="hidden" name="wizard_step" value="autolink" />';
		echo '<label class="snipr-afl-toggle"><input type="checkbox" name="autolink_enabled" value="1" ' . checked( get_option( 'snipr_afl_autolink_enabled', '1' ), '1', false ) . ' /> ' . esc_html__( 'Enable keyword auto-linking in posts', 'snipr-affiliate-links' ) . '</label>';
		echo '<p><label>' . esc_html__( 'Affiliate disclaimer (optional)', 'snipr-affiliate-links' ) . '<textarea name="disclaimer_text" rows="2" class="large-text">' . esc_textarea( (string) get_option( 'snipr_afl_disclaimer_text', '' ) ) . '</textarea></label></p>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Save & continue', 'snipr-affiliate-links' ) . '</button></p></form>';
	}

	private static function render_first_link_step(): void {
		echo '<form method="post" class="snipr-afl-setup-form">';
		wp_nonce_field( 'snipr_afl_setup_wizard', 'snipr_setup_nonce' );
		echo '<input type="hidden" name="wizard_step" value="first_link" />';
		echo '<div class="snipr-afl-field-grid">';
		echo '<label>' . esc_html__( 'Title', 'snipr-affiliate-links' ) . '<input type="text" name="title" class="regular-text" placeholder="' . esc_attr__( 'My first link', 'snipr-affiliate-links' ) . '" /></label>';
		echo '<label>' . esc_html__( 'Slug (optional)', 'snipr-affiliate-links' ) . '<input type="text" name="slug" class="regular-text" placeholder="' . esc_attr__( 'summer-sale', 'snipr-affiliate-links' ) . '" /></label>';
		echo '<label class="snipr-afl-span2">' . esc_html__( 'Destination URL', 'snipr-affiliate-links' ) . '<input type="url" name="destination" class="large-text" placeholder="https://example.com/product" required /></label>';
		echo '</div>';
		echo '<p><button type="submit" class="button button-primary">' . esc_html__( 'Create first link', 'snipr-affiliate-links' ) . '</button></p>';
		echo '</form>';
	}

	/**
	 * @param array{ok:bool,message:string} $result
	 */
	private static function notice( array $result ): void {
		$class = $result['ok'] ? 'success' : 'error';
		echo '<div class="notice notice-' . esc_attr( $class ) . ' is-dismissible"><p>' . esc_html( $result['message'] ) . '</p></div>';
	}
}
