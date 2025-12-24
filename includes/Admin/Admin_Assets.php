<?php
/**
 * Admin assets enqueuing.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Admin Assets class.
 */
class Admin_Assets {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
	}

	/**
	 * Enqueue admin assets.
	 *
	 * @param string $hook The current admin page hook.
	 * @return void
	 */
	public function enqueue_assets( $hook ) {
		// Settings page.
		if ( 'woocommerce_page_wc-to-gpt' === $hook ) {
			wp_enqueue_style(
				'wctogpt-admin',
				WCTOGPT_PLUGIN_URL . 'assets/css/admin.css',
				array(),
				WCTOGPT_VERSION
			);

			wp_enqueue_script(
				'wctogpt-admin',
				WCTOGPT_PLUGIN_URL . 'assets/js/admin.js',
				array( 'jquery' ),
				WCTOGPT_VERSION,
				true
			);

			wp_localize_script(
				'wctogpt-admin',
				'wctogptAdmin',
				array(
					'ajaxUrl'         => admin_url( 'admin-ajax.php' ),
					'regenerateNonce' => wp_create_nonce( 'wctogpt_regenerate_feed' ),
					'strings'         => array(
						'regenerating'  => __( 'Regenerating...', 'wc-to-gpt' ),
						'regenerate'    => __( 'Regenerate feed', 'wc-to-gpt' ),
						'copied'        => __( 'Copied!', 'wc-to-gpt' ),
						'copyFailed'    => __( 'Failed to copy', 'wc-to-gpt' ),
						'error'         => __( 'An error occurred. Please try again.', 'wc-to-gpt' ),
						'allCategories' => __( 'All categories', 'wc-to-gpt' ),
					),
				)
			);
		}

		// Product edit page.
		global $post_type;
		if ( 'product' === $post_type && ( 'post.php' === $hook || 'post-new.php' === $hook ) ) {
			wp_enqueue_style(
				'wctogpt-product-meta',
				WCTOGPT_PLUGIN_URL . 'assets/css/admin.css',
				array(),
				WCTOGPT_VERSION
			);

			wp_enqueue_script(
				'wctogpt-product-meta',
				WCTOGPT_PLUGIN_URL . 'assets/js/admin.js',
				array( 'jquery' ),
				WCTOGPT_VERSION,
				true
			);
		}
	}
}
