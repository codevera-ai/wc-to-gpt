<?php
/**
 * Admin menu registration.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Admin Menu class.
 */
class Admin_Menu {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'admin_menu', array( $this, 'register_menu' ) );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
	}

	/**
	 * Register the admin menu under WooCommerce.
	 *
	 * @return void
	 */
	public function register_menu() {
		add_submenu_page(
			'woocommerce',
			__( 'WC to GPT', 'wc-to-gpt' ),
			__( 'WC to GPT', 'wc-to-gpt' ),
			'manage_woocommerce',
			'wc-to-gpt',
			array( $this, 'render_page' )
		);
	}

	/**
	 * Register settings.
	 *
	 * @return void
	 */
	public function register_settings() {
		register_setting(
			'wctogpt_settings_group',
			'wctogpt_settings',
			array(
				'type'              => 'array',
				'sanitize_callback' => array( $this, 'sanitize_settings' ),
			)
		);
	}

	/**
	 * Sanitize settings before saving.
	 *
	 * @param array $input The input values.
	 * @return array
	 */
	public function sanitize_settings( $input ) {
		$sanitized = array();

		$sanitized['enabled'] = ! empty( $input['enabled'] );

		$valid_schedules       = array( 'hourly', 'twice_daily', 'daily', 'manual' );
		$sanitized['schedule'] = in_array( $input['schedule'] ?? '', $valid_schedules, true )
			? $input['schedule']
			: 'daily';

		$sanitized['seller_name']      = sanitize_text_field( $input['seller_name'] ?? '' );
		$sanitized['default_brand']    = sanitize_text_field( $input['default_brand'] ?? '' );
		$sanitized['default_material'] = sanitize_text_field( $input['default_material'] ?? '' );

		$sanitized['include_categories'] = array_map(
			'absint',
			(array) ( $input['include_categories'] ?? array() )
		);

		// Preserve existing token or generate new one.
		$existing_settings      = get_option( 'wctogpt_settings', array() );
		$sanitized['feed_token'] = $existing_settings['feed_token'] ?? wp_generate_password( 32, false );

		// Regenerate token if requested.
		if ( ! empty( $input['regenerate_token'] ) ) {
			$sanitized['feed_token'] = wp_generate_password( 32, false );
		}

		return $sanitized;
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public function render_page() {
		$admin_page = new Admin_Page();
		$admin_page->render();
	}
}
