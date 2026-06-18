<?php
/**
 * Uncanny Automator integration definition.
 */

defined( 'ABSPATH' ) || exit;

class Snipr_Automator_Integration extends \Uncanny_Automator\Integration {

	protected function setup(): void {
		$this->set_integration( 'SNIPR' );
		$this->set_name( 'Snipr Links' );
		$this->set_icon_url( SNIPR_AFL_URL . 'assets/images/snipr-mark.svg' );
	}

	protected function load_triggers(): void {
		new Snipr_Automator_Link_Clicked_Trigger();
		new Snipr_Automator_Link_Created_Trigger();
	}

	protected function load_actions(): void {
		new Snipr_Automator_Create_Link_Action();
	}
}
