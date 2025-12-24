<?php
/**
 * Product meta box for per-product feed controls.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Product Meta Box class.
 */
class Product_Meta_Box {

	/**
	 * Meta key prefix.
	 */
	private const META_PREFIX = '_wctogpt_';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_product_data_tabs', array( $this, 'add_product_tab' ) );
		add_action( 'woocommerce_product_data_panels', array( $this, 'render_product_panel' ) );
		add_action( 'woocommerce_process_product_meta', array( $this, 'save_product_meta' ) );
	}

	/**
	 * Add custom tab to product data panel.
	 *
	 * @param array $tabs Existing tabs.
	 * @return array
	 */
	public function add_product_tab( $tabs ) {
		$tabs['wctogpt'] = array(
			'label'    => __( 'ChatGPT feed', 'wc-to-gpt' ),
			'target'   => 'wctogpt_product_data',
			'class'    => array( 'show_if_simple', 'show_if_variable' ),
			'priority' => 80,
		);

		return $tabs;
	}

	/**
	 * Render the product data panel.
	 *
	 * @return void
	 */
	public function render_product_panel() {
		global $post;

		$product_id = $post->ID;
		$settings   = get_option( 'wctogpt_settings', array() );

		// Add nonce field for security.
		wp_nonce_field( 'wctogpt_save_product_meta', 'wctogpt_product_meta_nonce' );
		?>
		<div id="wctogpt_product_data" class="panel woocommerce_options_panel wctogpt-product-panel">
			<div class="wctogpt-panel-intro">
				<p>
					<?php esc_html_e( 'Configure how this product appears in your ChatGPT product feed. Fields left empty will use the default values from your plugin settings or fall back to standard product data.', 'wc-to-gpt' ); ?>
				</p>
			</div>

			<div class="options_group">
				<p class="wctogpt-group-title"><?php esc_html_e( 'Feed inclusion', 'wc-to-gpt' ); ?></p>
				<?php
				woocommerce_wp_checkbox(
					array(
						'id'          => self::META_PREFIX . 'exclude',
						'label'       => __( 'Exclude from feed', 'wc-to-gpt' ),
						'description' => __( 'Tick this box to prevent this product from appearing in the ChatGPT feed. Useful for products you do not want to be discoverable via AI assistants, such as discontinued items or internal products.', 'wc-to-gpt' ),
						'value'       => get_post_meta( $product_id, self::META_PREFIX . 'exclude', true ),
					)
				);
				?>
			</div>

			<div class="options_group">
				<p class="wctogpt-group-title"><?php esc_html_e( 'Product description', 'wc-to-gpt' ); ?></p>
				<p class="form-field">
					<label for="<?php echo esc_attr( self::META_PREFIX ); ?>custom_description">
						<?php esc_html_e( 'Custom feed description', 'wc-to-gpt' ); ?>
						<span class="wctogpt-char-counter">0/5000</span>
					</label>
					<textarea
						id="wctogpt_custom_description"
						name="<?php echo esc_attr( self::META_PREFIX ); ?>custom_description"
						rows="5"
						maxlength="5000"
						placeholder="<?php esc_attr_e( 'Leave empty to use the standard product description', 'wc-to-gpt' ); ?>"
						style="width: 100%;"
					><?php echo esc_textarea( get_post_meta( $product_id, self::META_PREFIX . 'custom_description', true ) ); ?></textarea>
					<span class="description">
						<?php esc_html_e( 'Write a description specifically for the ChatGPT feed. This should be clear, factual, and help AI understand your product. If left empty, the standard product description will be used. Maximum 5000 characters. Avoid marketing speak and focus on product features, specifications, and use cases.', 'wc-to-gpt' ); ?>
					</span>
				</p>
			</div>

			<div class="options_group">
				<p class="wctogpt-group-title"><?php esc_html_e( 'Product identifiers', 'wc-to-gpt' ); ?></p>
				<p class="wctogpt-group-description">
					<?php esc_html_e( 'At least one identifier (GTIN, MPN, or SKU) is required for a product to appear in the feed. If neither GTIN nor MPN is set, the product SKU will be used automatically.', 'wc-to-gpt' ); ?>
				</p>
				<?php
				woocommerce_wp_text_input(
					array(
						'id'          => self::META_PREFIX . 'gtin',
						'label'       => __( 'GTIN', 'wc-to-gpt' ),
						'placeholder' => __( 'e.g. 0012345678905', 'wc-to-gpt' ),
						'description' => __( 'Global Trade Item Number. This includes UPC (12 digits), EAN (13 digits), ISBN (10 or 13 digits), or ITF-14 (14 digits). Enter the barcode number found on your product packaging.', 'wc-to-gpt' ),
						'desc_tip'    => true,
						'value'       => get_post_meta( $product_id, self::META_PREFIX . 'gtin', true ),
					)
				);

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_PREFIX . 'mpn',
						'label'       => __( 'MPN', 'wc-to-gpt' ),
						'placeholder' => __( 'e.g. ABC-12345', 'wc-to-gpt' ),
						'description' => __( 'Manufacturer Part Number. A unique code assigned by the manufacturer to identify this specific product. If not set, the product SKU will be used as a fallback.', 'wc-to-gpt' ),
						'desc_tip'    => true,
						'value'       => get_post_meta( $product_id, self::META_PREFIX . 'mpn', true ),
					)
				);
				?>
			</div>

			<div class="options_group">
				<p class="wctogpt-group-title"><?php esc_html_e( 'Product attributes', 'wc-to-gpt' ); ?></p>
				<p class="wctogpt-group-description">
					<?php
					printf(
						/* translators: %s: link to settings page */
						esc_html__( 'Override the default values set in your %s. Leave empty to use the defaults.', 'wc-to-gpt' ),
						'<a href="' . esc_url( admin_url( 'admin.php?page=wc-to-gpt' ) ) . '">' . esc_html__( 'plugin settings', 'wc-to-gpt' ) . '</a>'
					);
					?>
				</p>
				<?php
				$default_brand = ! empty( $settings['default_brand'] )
					/* translators: %s: default brand name */
					? sprintf( __( 'Default: %s', 'wc-to-gpt' ), $settings['default_brand'] )
					: __( 'No default set', 'wc-to-gpt' );

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_PREFIX . 'brand',
						'label'       => __( 'Brand', 'wc-to-gpt' ),
						'placeholder' => $default_brand,
						'description' => __( 'The brand or manufacturer name for this product. This helps customers identify products by brand when using ChatGPT.', 'wc-to-gpt' ),
						'desc_tip'    => true,
						'value'       => get_post_meta( $product_id, self::META_PREFIX . 'brand', true ),
					)
				);

				$default_material = ! empty( $settings['default_material'] )
					/* translators: %s: default material name */
					? sprintf( __( 'Default: %s', 'wc-to-gpt' ), $settings['default_material'] )
					: __( 'No default set', 'wc-to-gpt' );

				woocommerce_wp_text_input(
					array(
						'id'          => self::META_PREFIX . 'material',
						'label'       => __( 'Material', 'wc-to-gpt' ),
						'placeholder' => $default_material,
						'description' => __( 'The primary material this product is made from. For products with multiple materials, list the main one or separate with commas (e.g. "Cotton, Polyester").', 'wc-to-gpt' ),
						'desc_tip'    => true,
						'value'       => get_post_meta( $product_id, self::META_PREFIX . 'material', true ),
					)
				);
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Save product meta.
	 *
	 * @param int $product_id The product ID.
	 * @return void
	 */
	public function save_product_meta( $product_id ) {
		// Verify nonce.
		if ( ! isset( $_POST['wctogpt_product_meta_nonce'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['wctogpt_product_meta_nonce'] ) ), 'wctogpt_save_product_meta' ) ) {
			return;
		}

		// Verify this is not an autosave.
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}

		// Check permissions.
		if ( ! current_user_can( 'edit_product', $product_id ) ) {
			return;
		}

		// Save exclude checkbox.
		$exclude = isset( $_POST[ self::META_PREFIX . 'exclude' ] ) ? 'yes' : '';
		update_post_meta( $product_id, self::META_PREFIX . 'exclude', $exclude );

		// Save custom description.
		if ( isset( $_POST[ self::META_PREFIX . 'custom_description' ] ) ) {
			$description = sanitize_textarea_field( wp_unslash( $_POST[ self::META_PREFIX . 'custom_description' ] ) );
			$description = mb_substr( $description, 0, WCTOGPT_DESCRIPTION_MAX_LENGTH );
			update_post_meta( $product_id, self::META_PREFIX . 'custom_description', $description );
		}

		// Save text fields.
		$text_fields = array( 'gtin', 'mpn', 'brand', 'material' );
		foreach ( $text_fields as $field ) {
			$key = self::META_PREFIX . $field;
			if ( isset( $_POST[ $key ] ) ) {
				$value = sanitize_text_field( wp_unslash( $_POST[ $key ] ) );
				update_post_meta( $product_id, $key, $value );
			}
		}
	}
}
