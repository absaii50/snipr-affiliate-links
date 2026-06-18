<?php
/**
 * Trigger: A Snipr pretty link is clicked.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Automator_Link_Clicked_Trigger extends \Uncanny_Automator\Recipe\Trigger {

	protected function setup_trigger(): void {
		$this->set_integration( 'SNIPR' );
		$this->set_trigger_code( 'SNIPR_LINK_CLICKED' );
		$this->set_trigger_meta( 'SNIPR_LINK_SLUG' );
		$this->set_sentence( esc_attr_x( 'A {{Snipr link:%1$s}} is clicked', 'Uncanny Automator', 'snipr-affiliate-links' ) );
		$this->set_readable_sentence( esc_attr_x( 'A {{Snipr link}} is clicked', 'Uncanny Automator', 'snipr-affiliate-links' ) );
		$this->add_action( 'snipr_afl_automator_click', 10, 2 );
	}

	/**
	 * @param mixed $link_id
	 * @param mixed $data
	 */
	public function validate_trigger( $link_id, $data ): bool {
		if ( ! is_array( $data ) || empty( $data['slug'] ) ) {
			return false;
		}
		$selected = $this->get_meta( 'SNIPR_LINK_SLUG' );
		if ( $selected && '-1' !== $selected && $selected !== $data['slug'] ) {
			return false;
		}
		return true;
	}

	/**
	 * @param mixed $link_id
	 * @param mixed $data
	 */
	public function prepare_to_run( $link_id, $data ): void {
		if ( ! is_array( $data ) ) {
			return;
		}
		$this->set_user_id( get_current_user_id() );
		$this->set_trigger_meta_value( 'SNIPR_LINK_SLUG', (string) ( $data['slug'] ?? '' ) );
		$this->set_trigger_meta_value( 'SNIPR_LINK_TITLE', (string) ( $data['title'] ?? '' ) );
		$this->set_trigger_meta_value( 'SNIPR_CLICK_SOURCE', (string) ( $data['source'] ?? '' ) );
		$this->set_trigger_meta_value( 'SNIPR_WP_URL', (string) ( $data['wp_url'] ?? '' ) );
	}
}
