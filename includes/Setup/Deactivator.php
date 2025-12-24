<?php
/**
 * Plugin deactivator.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Setup;

use WC_To_GPT\Cron\Cron_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Deactivator class.
 */
class Deactivator {

	/**
	 * Run deactivation tasks.
	 *
	 * @return void
	 */
	public static function deactivate() {
		// Clear scheduled cron events.
		wp_clear_scheduled_hook( Cron_Manager::CRON_HOOK );

		// Flush rewrite rules.
		flush_rewrite_rules();
	}
}
