<?php
/**
 * Plugin activator.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Setup;

defined( 'ABSPATH' ) || exit;

/**
 * Activator class.
 */
class Activator {

	/**
	 * Run activation tasks.
	 *
	 * @return void
	 */
	public static function activate() {
		self::create_feeds_directory();
		self::set_default_options();
		self::flush_rewrite_rules();
	}

	/**
	 * Create the feeds directory with protection.
	 *
	 * @return void
	 */
	private static function create_feeds_directory() {
		$feeds_dir = WCTOGPT_FEEDS_DIR;

		if ( ! file_exists( $feeds_dir ) ) {
			wp_mkdir_p( $feeds_dir );
		}

		// Create .htaccess to deny direct access.
		$htaccess_content = "Order deny,allow\nDeny from all";
		$htaccess_file    = $feeds_dir . '.htaccess';

		if ( ! file_exists( $htaccess_file ) ) {
			file_put_contents( $htaccess_file, $htaccess_content );
		}

		// Create index.php for additional protection.
		$index_file = $feeds_dir . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			file_put_contents( $index_file, '<?php // Silence is golden.' );
		}
	}

	/**
	 * Set default options.
	 *
	 * @return void
	 */
	private static function set_default_options() {
		$existing = get_option( 'wctogpt_settings' );

		if ( false === $existing ) {
			$defaults = array(
				'enabled'            => false,
				'schedule'           => 'daily',
				'seller_name'        => get_bloginfo( 'name' ),
				'default_brand'      => '',
				'default_material'   => '',
				'include_categories' => array(),
				'feed_token'         => wp_generate_password( 32, false ),
			);

			update_option( 'wctogpt_settings', $defaults );
		}

		if ( false === get_option( 'wctogpt_generation_status' ) ) {
			update_option( 'wctogpt_generation_status', 'idle' );
		}
	}

	/**
	 * Flush rewrite rules for custom endpoint.
	 *
	 * @return void
	 */
	private static function flush_rewrite_rules() {
		// Schedule flush for init hook.
		add_option( 'wctogpt_flush_rewrite_rules', true );
	}
}
