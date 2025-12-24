<?php
/**
 * Main plugin class.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT;

use WC_To_GPT\Admin\Admin_Menu;
use WC_To_GPT\Admin\Admin_Assets;
use WC_To_GPT\Admin\Product_Meta_Box;
use WC_To_GPT\Feed\Feed_Endpoint;
use WC_To_GPT\Cron\Cron_Manager;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin singleton class.
 */
class Plugin {

	/**
	 * Single instance of the class.
	 *
	 * @var Plugin|null
	 */
	private static $instance = null;

	/**
	 * Get the singleton instance.
	 *
	 * @return Plugin
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		$this->init_hooks();
	}

	/**
	 * Initialise hooks.
	 *
	 * @return void
	 */
	private function init_hooks() {
		// Admin functionality.
		if ( is_admin() ) {
			new Admin_Menu();
			new Admin_Assets();
			new Product_Meta_Box();
		}

		// Feed endpoint.
		new Feed_Endpoint();

		// Cron scheduling.
		new Cron_Manager();

		// AJAX handlers.
		add_action( 'wp_ajax_wctogpt_regenerate_feed', array( $this, 'ajax_regenerate_feed' ) );
	}

	/**
	 * AJAX handler for manual feed regeneration.
	 *
	 * @return void
	 */
	public function ajax_regenerate_feed() {
		check_ajax_referer( 'wctogpt_regenerate_feed', 'nonce' );

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'wc-to-gpt' ) ) );
		}

		$generator = new Feed\Feed_Generator();
		$result    = $generator->generate();

		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}

		wp_send_json_success(
			array(
				'message'       => __( 'Feed regenerated successfully.', 'wc-to-gpt' ),
				'product_count' => get_option( 'wctogpt_product_count', 0 ),
				'last_generated' => $this->format_last_generated(),
				'file_size'     => $this->get_feed_file_size(),
			)
		);
	}

	/**
	 * Format the last generated timestamp.
	 *
	 * @return string
	 */
	private function format_last_generated() {
		$timestamp = get_option( 'wctogpt_last_generated' );
		if ( ! $timestamp ) {
			return __( 'Never', 'wc-to-gpt' );
		}
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Get the feed file size.
	 *
	 * @return string
	 */
	private function get_feed_file_size() {
		$file_path = WCTOGPT_FEEDS_DIR . WCTOGPT_FEED_FILENAME;
		if ( ! file_exists( $file_path ) ) {
			return __( 'N/A', 'wc-to-gpt' );
		}
		return size_format( filesize( $file_path ) );
	}
}
