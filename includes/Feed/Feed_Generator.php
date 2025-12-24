<?php
/**
 * Feed generator for creating JSONL product feeds.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Feed;

use WC_To_GPT\Utilities\Logger;

defined( 'ABSPATH' ) || exit;

/**
 * Feed Generator class.
 */
class Feed_Generator {

	/**
	 * Product mapper instance.
	 *
	 * @var Product_Mapper
	 */
	private $mapper;

	/**
	 * Logger instance.
	 *
	 * @var Logger
	 */
	private $logger;

	/**
	 * Plugin settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Count of products in feed.
	 *
	 * @var int
	 */
	private $product_count = 0;

	/**
	 * Skipped products for logging.
	 *
	 * @var array
	 */
	private $skipped_products = array();

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->mapper   = new Product_Mapper();
		$this->logger   = new Logger();
		$this->settings = get_option( 'wctogpt_settings', array() );
	}

	/**
	 * Generate the product feed.
	 *
	 * @return bool|\WP_Error True on success, WP_Error on failure.
	 */
	public function generate() {
		// Check if enabled.
		if ( empty( $this->settings['enabled'] ) ) {
			return new \WP_Error( 'feed_disabled', __( 'Feed generation is disabled.', 'wc-to-gpt' ) );
		}

		// Set status to generating.
		update_option( 'wctogpt_generation_status', 'generating' );

		try {
			$this->product_count    = 0;
			$this->skipped_products = array();

			// Ensure feeds directory exists.
			$file_manager = new Feed_File_Manager();
			if ( ! $file_manager->ensure_directory_exists() ) {
				throw new \Exception( __( 'Could not create feeds directory.', 'wc-to-gpt' ) );
			}

			// Open gzip stream.
			$temp_file = WCTOGPT_FEEDS_DIR . 'products.temp.jsonl.gz';
			$handle    = gzopen( $temp_file, 'wb9' );

			if ( ! $handle ) {
				throw new \Exception( __( 'Could not open feed file for writing.', 'wc-to-gpt' ) );
			}

			// Process products in batches.
			$offset = 0;
			do {
				$products = $this->get_products_batch( $offset );
				$count    = count( $products );

				foreach ( $products as $product ) {
					$this->process_product( $product, $handle );
				}

				$offset += WCTOGPT_BATCH_SIZE;

			} while ( $count === WCTOGPT_BATCH_SIZE );

			// Close the stream.
			gzclose( $handle );

			// Rename temp file to final file using WP_Filesystem.
			require_once ABSPATH . 'wp-admin/includes/file.php';
			WP_Filesystem();
			global $wp_filesystem;

			$final_file = WCTOGPT_FEEDS_DIR . WCTOGPT_FEED_FILENAME;
			if ( file_exists( $final_file ) ) {
				wp_delete_file( $final_file );
			}
			$wp_filesystem->move( $temp_file, $final_file, true );

			// Update options.
			update_option( 'wctogpt_last_generated', time() );
			update_option( 'wctogpt_generation_status', 'complete' );
			update_option( 'wctogpt_product_count', $this->product_count );

			// Log skipped products.
			if ( ! empty( $this->skipped_products ) ) {
				$this->logger->info(
					sprintf(
						'Feed generated with %d products. %d products skipped.',
						$this->product_count,
						count( $this->skipped_products )
					)
				);
			}

			return true;

		} catch ( \Exception $e ) {
			update_option( 'wctogpt_generation_status', 'error' );
			$this->logger->error( 'Feed generation failed: ' . $e->getMessage() );
			return new \WP_Error( 'generation_failed', $e->getMessage() );
		}
	}

	/**
	 * Get a batch of products to process.
	 *
	 * @param int $offset The offset for pagination.
	 * @return \WC_Product[]
	 */
	private function get_products_batch( $offset ) {
		$args = array(
			'status'  => 'publish',
			'limit'   => WCTOGPT_BATCH_SIZE,
			'offset'  => $offset,
			'orderby' => 'ID',
			'order'   => 'ASC',
			'type'    => array( 'simple', 'variable' ),
		);

		// Filter by categories if set.
		$include_categories = $this->settings['include_categories'] ?? array();
		if ( ! empty( $include_categories ) ) {
			// Convert category IDs to slugs (wc_get_products expects slugs).
			$category_slugs = array();
			foreach ( $include_categories as $cat_id ) {
				$term = get_term( absint( $cat_id ), 'product_cat' );
				if ( $term && ! is_wp_error( $term ) ) {
					$category_slugs[] = $term->slug;
				}
			}
			if ( ! empty( $category_slugs ) ) {
				$args['category'] = $category_slugs;
			}
		}

		return wc_get_products( $args );
	}

	/**
	 * Process a single product.
	 *
	 * @param \WC_Product $product The product.
	 * @param resource    $handle  The file handle.
	 * @return void
	 */
	private function process_product( $product, $handle ) {
		if ( $product->is_type( 'variable' ) ) {
			$this->process_variable_product( $product, $handle );
		} else {
			$this->process_simple_product( $product, $handle );
		}
	}

	/**
	 * Process a simple product.
	 *
	 * @param \WC_Product $product The product.
	 * @param resource    $handle  The file handle.
	 * @return void
	 */
	private function process_simple_product( $product, $handle ) {
		$data = $this->mapper->map( $product );

		if ( null === $data ) {
			$this->skipped_products[] = array(
				'id'     => $product->get_id(),
				'name'   => $product->get_name(),
				'reason' => 'excluded_or_missing_identifiers',
			);
			return;
		}

		$this->write_line( $handle, $data );
		$this->product_count++;
	}

	/**
	 * Process a variable product.
	 *
	 * @param \WC_Product $product The product.
	 * @param resource    $handle  The file handle.
	 * @return void
	 */
	private function process_variable_product( $product, $handle ) {
		$variations = $product->get_children();

		if ( empty( $variations ) ) {
			// Fallback to processing as simple product.
			$this->process_simple_product( $product, $handle );
			return;
		}

		$variation_count = 0;

		foreach ( $variations as $variation_id ) {
			$variation = wc_get_product( $variation_id );

			if ( ! $variation || ! $variation->is_purchasable() ) {
				continue;
			}

			$data = $this->mapper->map_variation( $variation, $product );

			if ( null === $data ) {
				$this->skipped_products[] = array(
					'id'     => $variation_id,
					'name'   => $variation->get_name(),
					'reason' => 'excluded_or_missing_identifiers',
				);
				continue;
			}

			$this->write_line( $handle, $data );
			$this->product_count++;
			$variation_count++;
		}

		// If no variations were added, try to add the parent.
		if ( 0 === $variation_count ) {
			$this->process_simple_product( $product, $handle );
		}
	}

	/**
	 * Write a JSONL line to the file.
	 *
	 * @param resource $handle The file handle.
	 * @param array    $data   The data to write.
	 * @return void
	 */
	private function write_line( $handle, $data ) {
		$json = wp_json_encode( $data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		gzwrite( $handle, $json . "\n" );
	}
}
