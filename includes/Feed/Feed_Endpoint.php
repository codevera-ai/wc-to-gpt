<?php
/**
 * Custom endpoint for serving the product feed.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Feed;

defined( 'ABSPATH' ) || exit;

/**
 * Feed Endpoint class.
 */
class Feed_Endpoint {

	/**
	 * Endpoint slug.
	 */
	private const ENDPOINT = 'wc-gpt-feed';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'init', array( $this, 'register_rewrite_rules' ) );
		add_action( 'init', array( $this, 'maybe_flush_rewrite_rules' ) );
		add_filter( 'query_vars', array( $this, 'add_query_vars' ) );
		add_action( 'template_redirect', array( $this, 'handle_feed_request' ) );
	}

	/**
	 * Register custom rewrite rules.
	 *
	 * @return void
	 */
	public function register_rewrite_rules() {
		add_rewrite_rule(
			'^' . self::ENDPOINT . '/products\.jsonl\.gz/?$',
			'index.php?wctogpt_feed=1',
			'top'
		);
	}

	/**
	 * Maybe flush rewrite rules on activation.
	 *
	 * @return void
	 */
	public function maybe_flush_rewrite_rules() {
		if ( get_option( 'wctogpt_flush_rewrite_rules' ) ) {
			flush_rewrite_rules();
			delete_option( 'wctogpt_flush_rewrite_rules' );
		}
	}

	/**
	 * Add custom query vars.
	 *
	 * @param array $vars Existing query vars.
	 * @return array
	 */
	public function add_query_vars( $vars ) {
		$vars[] = 'wctogpt_feed';
		return $vars;
	}

	/**
	 * Handle feed requests.
	 *
	 * @return void
	 */
	public function handle_feed_request() {
		if ( ! get_query_var( 'wctogpt_feed' ) ) {
			return;
		}

		// Validate token.
		if ( ! $this->validate_token() ) {
			$this->send_error( 401, __( 'Invalid or missing access token.', 'wc-to-gpt' ) );
		}

		// Check if feed exists.
		$file_manager = new Feed_File_Manager();
		if ( ! $file_manager->feed_exists() ) {
			$this->send_error( 404, __( 'Feed not found. Please generate the feed first.', 'wc-to-gpt' ) );
		}

		// Serve the file.
		$this->serve_feed( $file_manager->get_feed_path() );
	}

	/**
	 * Validate the access token.
	 *
	 * @return bool
	 */
	private function validate_token() {
		$provided_token = isset( $_GET['token'] ) ? sanitize_text_field( wp_unslash( $_GET['token'] ) ) : '';

		if ( empty( $provided_token ) ) {
			return false;
		}

		$settings     = get_option( 'wctogpt_settings', array() );
		$stored_token = $settings['feed_token'] ?? '';

		if ( empty( $stored_token ) ) {
			return false;
		}

		return hash_equals( $stored_token, $provided_token );
	}

	/**
	 * Send an error response.
	 *
	 * @param int    $code    HTTP status code.
	 * @param string $message Error message.
	 * @return void
	 */
	private function send_error( $code, $message ) {
		status_header( $code );
		header( 'Content-Type: application/json; charset=utf-8' );
		echo wp_json_encode( array( 'error' => $message ) );
		exit;
	}

	/**
	 * Serve the feed file.
	 *
	 * @param string $file_path Path to the feed file.
	 * @return void
	 */
	private function serve_feed( $file_path ) {
		// Set headers.
		header( 'Content-Type: application/gzip' );
		header( 'Content-Disposition: attachment; filename="' . WCTOGPT_FEED_FILENAME . '"' );
		header( 'Content-Length: ' . filesize( $file_path ) );
		header( 'Cache-Control: no-cache, must-revalidate' );
		header( 'Pragma: no-cache' );
		header( 'Expires: 0' );

		// Output file contents using WP_Filesystem.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		WP_Filesystem();
		global $wp_filesystem;

		// Read and output the file.
		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Binary file output
		echo $wp_filesystem->get_contents( $file_path );
		exit;
	}
}
