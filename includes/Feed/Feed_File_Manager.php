<?php
/**
 * Feed file manager for file operations.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Feed;

defined( 'ABSPATH' ) || exit;

/**
 * Feed File Manager class.
 */
class Feed_File_Manager {

	/**
	 * Ensure the feeds directory exists with proper protection.
	 *
	 * @return bool
	 */
	public function ensure_directory_exists() {
		$feeds_dir = WCTOGPT_FEEDS_DIR;

		if ( ! file_exists( $feeds_dir ) ) {
			if ( ! wp_mkdir_p( $feeds_dir ) ) {
				return false;
			}
		}

		// Create .htaccess for Apache.
		$htaccess_file = $feeds_dir . '.htaccess';
		if ( ! file_exists( $htaccess_file ) ) {
			$htaccess_content = "Order deny,allow\nDeny from all";
			file_put_contents( $htaccess_file, $htaccess_content );
		}

		// Create index.php for additional protection.
		$index_file = $feeds_dir . 'index.php';
		if ( ! file_exists( $index_file ) ) {
			file_put_contents( $index_file, '<?php // Silence is golden.' );
		}

		return true;
	}

	/**
	 * Get the feed file path.
	 *
	 * @return string
	 */
	public function get_feed_path() {
		return WCTOGPT_FEEDS_DIR . WCTOGPT_FEED_FILENAME;
	}

	/**
	 * Check if the feed file exists.
	 *
	 * @return bool
	 */
	public function feed_exists() {
		return file_exists( $this->get_feed_path() );
	}

	/**
	 * Get the feed file size.
	 *
	 * @return int|false
	 */
	public function get_feed_size() {
		$path = $this->get_feed_path();
		if ( ! file_exists( $path ) ) {
			return false;
		}
		return filesize( $path );
	}

	/**
	 * Get the feed file contents.
	 *
	 * @return string|false
	 */
	public function get_feed_contents() {
		$path = $this->get_feed_path();
		if ( ! file_exists( $path ) ) {
			return false;
		}
		return file_get_contents( $path );
	}

	/**
	 * Delete the feed file.
	 *
	 * @return bool
	 */
	public function delete_feed() {
		$path = $this->get_feed_path();
		if ( file_exists( $path ) ) {
			return wp_delete_file( $path );
		}
		return true;
	}
}
