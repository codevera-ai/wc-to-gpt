<?php
/**
 * Plugin configuration constants.
 *
 * @package WC_To_GPT
 */

defined( 'ABSPATH' ) || exit;

define( 'WCTOGPT_VERSION', '1.0.0' );
define( 'WCTOGPT_PLUGIN_FILE', dirname( __DIR__ ) . '/wc-to-gpt.php' );
define( 'WCTOGPT_PLUGIN_DIR', plugin_dir_path( WCTOGPT_PLUGIN_FILE ) );
define( 'WCTOGPT_PLUGIN_URL', plugin_dir_url( WCTOGPT_PLUGIN_FILE ) );
define( 'WCTOGPT_FEEDS_DIR', WCTOGPT_PLUGIN_DIR . 'feeds/' );
define( 'WCTOGPT_FEED_FILENAME', 'products.jsonl.gz' );
define( 'WCTOGPT_BATCH_SIZE', 50 );
define( 'WCTOGPT_DESCRIPTION_MAX_LENGTH', 5000 );
