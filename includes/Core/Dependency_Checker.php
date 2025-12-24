<?php
/**
 * Dependency checker for required plugins.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Dependency Checker class.
 */
class Dependency_Checker {

	/**
	 * Check if all dependencies are met.
	 *
	 * @return bool
	 */
	public static function check() {
		if ( ! self::is_woocommerce_active() ) {
			add_action( 'admin_notices', array( self::class, 'woocommerce_missing_notice' ) );
			return false;
		}

		return true;
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @return bool
	 */
	private static function is_woocommerce_active() {
		return class_exists( 'WooCommerce' );
	}

	/**
	 * Display admin notice when WooCommerce is not active.
	 *
	 * @return void
	 */
	public static function woocommerce_missing_notice() {
		?>
		<div class="notice notice-error">
			<p>
				<?php
				printf(
					/* translators: %s: WooCommerce */
					esc_html__( 'WC to GPT requires %s to be installed and active.', 'wc-to-gpt' ),
					'<strong>WooCommerce</strong>'
				);
				?>
			</p>
		</div>
		<?php
	}
}
