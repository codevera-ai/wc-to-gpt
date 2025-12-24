<?php
/**
 * Plugin Name: WC to GPT
 * Plugin URI: https://codevera.ai
 * Description: Generates ChatGPT-compatible product feeds following OpenAI's Product Feed Specification.
 * Version: 1.0.0
 * Author: Codevera
 * Author URI: https://codevera.ai
 * License: GPL-2.0+
 * License URI: http://www.gnu.org/licenses/gpl-2.0.txt
 * Text Domain: wc-to-gpt
 * Domain Path: /languages
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * WC requires at least: 7.0
 * WC tested up to: 9.0
 *
 * @package WC_To_GPT
 */

defined( 'ABSPATH' ) || exit;

// Include config constants.
require_once plugin_dir_path( __FILE__ ) . 'config/config.php';

// Include autoloader.
require_once plugin_dir_path( __FILE__ ) . 'includes/Autoloader.php';

// Register autoloader.
WC_To_GPT\Autoloader::register();

/**
 * Check dependencies before initialising.
 *
 * @return void
 */
function wctogpt_init() {
	if ( ! WC_To_GPT\Core\Dependency_Checker::check() ) {
		return;
	}

	WC_To_GPT\Plugin::get_instance();
}
add_action( 'plugins_loaded', 'wctogpt_init' );

/**
 * Plugin activation hook.
 *
 * @return void
 */
function wctogpt_activate() {
	WC_To_GPT\Setup\Activator::activate();
}
register_activation_hook( __FILE__, 'wctogpt_activate' );

/**
 * Plugin deactivation hook.
 *
 * @return void
 */
function wctogpt_deactivate() {
	WC_To_GPT\Setup\Deactivator::deactivate();
}
register_deactivation_hook( __FILE__, 'wctogpt_deactivate' );
