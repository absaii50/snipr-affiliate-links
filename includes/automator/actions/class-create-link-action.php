<?php
/**
 * Action: Create a Snipr link.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Automator_Create_Link_Action extends \Uncanny_Automator\Recipe\Action {

	protected function setup_action(): void {
		$this->set_integration( 'SNIPR' );
		$this->set_action_code( 'SNIPR_CREATE_LINK' );
		$this->set_action_meta( 'SNIPR_DESTINATION' );
		$this->set_requires_user( false );
		$this->set_sentence( esc_attr_x( 'Create a Snipr link pointing to {{a URL:%1$s}}', 'Uncanny Automator', 'snipr-affiliate-links' ) );
		$this->set_readable_sentence( esc_attr_x( 'Create a Snipr link pointing to {{a URL}}', 'Uncanny Automator', 'snipr-affiliate-links' ) );
		$this->set_options_callback( array( $this, 'load_options' ) );
	}

	/** @return array<string,mixed> */
	public function load_options(): array {
		return array(
			'options' => array(
				array(
					'option_code' => 'SNIPR_DESTINATION',
					'label'       => esc_attr__( 'Destination URL', 'snipr-affiliate-links' ),
					'input_type'  => 'url',
					'required'    => true,
				),
				array(
					'option_code' => 'SNIPR_LINK_TITLE',
					'label'       => esc_attr__( 'Title (optional)', 'snipr-affiliate-links' ),
					'input_type'  => 'text',
				),
				array(
					'option_code' => 'SNIPR_LINK_SLUG',
					'label'       => esc_attr__( 'Slug (optional)', 'snipr-affiliate-links' ),
					'input_type'  => 'text',
				),
			),
		);
	}

	/**
	 * @param mixed $user_id
	 * @param mixed $action_data
	 * @param mixed $recipe_id
	 * @param mixed $args
	 * @param mixed $parsed
	 */
	public function process_action( $user_id, $action_data, $recipe_id, $args, $parsed ): void {
		$destination = isset( $parsed['SNIPR_DESTINATION'] ) ? esc_url_raw( (string) $parsed['SNIPR_DESTINATION'] ) : '';
		if ( ! $destination ) {
			$this->add_log_error( 'Missing destination URL' );
			return;
		}
		$result = Snipr_Affiliate_Links_Sync_Service::create(
			array(
				'destination' => $destination,
				'title'       => isset( $parsed['SNIPR_LINK_TITLE'] ) ? sanitize_text_field( (string) $parsed['SNIPR_LINK_TITLE'] ) : '',
				'slug'        => isset( $parsed['SNIPR_LINK_SLUG'] ) ? sanitize_title( (string) $parsed['SNIPR_LINK_SLUG'] ) : '',
				'enabled'     => true,
				'nofollow'    => true,
			)
		);
		if ( empty( $result['ok'] ) ) {
			$this->add_log_error( (string) ( $result['message'] ?? 'Create failed' ) );
		}
	}
}
