<?php
/**
 * Snipr Links — Uncanny Automator integration bootstrap.
 */

defined( 'ABSPATH' ) || exit;

add_action(
	'automator_add_integration',
	static function (): void {
		if ( ! class_exists( '\Uncanny_Automator\Integration' ) ) {
			return;
		}
		$base = SNIPR_AFL_PATH . 'includes/automator/';
		require_once $base . 'class-snipr-integration.php';
		require_once $base . 'triggers/class-link-clicked-trigger.php';
		require_once $base . 'triggers/class-link-created-trigger.php';
		require_once $base . 'actions/class-create-link-action.php';
		new Snipr_Automator_Integration();
	}
);
