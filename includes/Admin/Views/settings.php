<?php
/**
 * Settings tab view.
 *
 * @package WC_To_GPT
 *
 * @var WC_To_GPT\Admin\Admin_Page $this
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="wctogpt-intro">
	<p>
		<?php esc_html_e( 'Configure your product feed settings below. This plugin generates a JSONL feed that follows the OpenAI Product Feed Specification, allowing ChatGPT to understand and recommend your products to customers.', 'wc-to-gpt' ); ?>
	</p>
</div>

<form method="post" action="options.php" class="wctogpt-settings-form">
	<?php settings_fields( 'wctogpt_settings_group' ); ?>

	<!-- Preserve schedule setting from scheduler tab -->
	<input type="hidden" name="wctogpt_settings[schedule]" value="<?php echo esc_attr( $this->get_setting( 'schedule', 'daily' ) ); ?>">

	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'General settings', 'wc-to-gpt' ); ?></h2>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<label for="wctogpt_enabled">
							<?php esc_html_e( 'Enable feed', 'wc-to-gpt' ); ?>
						</label>
					</th>
					<td>
						<label>
							<input type="checkbox"
								   name="wctogpt_settings[enabled]"
								   id="wctogpt_enabled"
								   value="1"
								   <?php checked( $this->get_setting( 'enabled' ) ); ?>>
							<?php esc_html_e( 'Enable feed generation', 'wc-to-gpt' ); ?>
						</label>
						<p class="description">
							<?php esc_html_e( 'When enabled, the plugin will generate a product feed file that can be accessed via the feed URL.', 'wc-to-gpt' ); ?>
						</p>
					</td>
				</tr>

				<tr>
					<th scope="row">
						<?php esc_html_e( 'Categories', 'wc-to-gpt' ); ?>
					</th>
					<td>
						<?php
						$wctogpt_categories          = $this->get_product_categories_hierarchical();
						$wctogpt_selected_categories = $this->get_setting( 'include_categories', array() );
						$wctogpt_selected_count      = count( $wctogpt_selected_categories );
						?>
						<div class="wctogpt-category-picker">
							<div class="wctogpt-category-picker-header">
								<input type="text"
									   id="wctogpt-category-search"
									   class="wctogpt-category-search"
									   placeholder="<?php esc_attr_e( 'Search categories...', 'wc-to-gpt' ); ?>">
								<span class="wctogpt-category-selected-count">
									<?php
									if ( $wctogpt_selected_count > 0 ) {
										printf(
											/* translators: %d: number of selected categories */
											esc_html( _n( '%d selected', '%d selected', $wctogpt_selected_count, 'wc-to-gpt' ) ),
											(int) $wctogpt_selected_count
										);
									} else {
										esc_html_e( 'All categories', 'wc-to-gpt' );
									}
									?>
								</span>
							</div>
							<div class="wctogpt-category-picker-actions">
								<button type="button" class="button-link wctogpt-select-all"><?php esc_html_e( 'Select all', 'wc-to-gpt' ); ?></button>
								<span class="wctogpt-action-separator">|</span>
								<button type="button" class="button-link wctogpt-deselect-all"><?php esc_html_e( 'Deselect all', 'wc-to-gpt' ); ?></button>
								<span class="wctogpt-action-separator">|</span>
								<button type="button" class="button-link wctogpt-expand-all"><?php esc_html_e( 'Expand all', 'wc-to-gpt' ); ?></button>
								<span class="wctogpt-action-separator">|</span>
								<button type="button" class="button-link wctogpt-collapse-all"><?php esc_html_e( 'Collapse all', 'wc-to-gpt' ); ?></button>
							</div>
							<div class="wctogpt-category-picker-body">
								<?php
								if ( ! empty( $wctogpt_categories ) ) {
									$this->render_category_checkboxes( $wctogpt_categories, $wctogpt_selected_categories );
								} else {
									echo '<p class="wctogpt-no-categories">' . esc_html__( 'No product categories found.', 'wc-to-gpt' ) . '</p>';
								}
								?>
							</div>
							<div class="wctogpt-category-no-results" style="display: none;">
								<?php esc_html_e( 'No categories match your search.', 'wc-to-gpt' ); ?>
							</div>
						</div>
						<p class="description">
							<?php esc_html_e( 'Select which categories to include. Leave all unchecked to include all.', 'wc-to-gpt' ); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>
	</div>

	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'Seller information', 'wc-to-gpt' ); ?></h2>
		<p class="wctogpt-section-description">
			<?php esc_html_e( 'Identifies your shop in the feed.', 'wc-to-gpt' ); ?>
		</p>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<label for="wctogpt_seller_name">
							<?php esc_html_e( 'Seller name', 'wc-to-gpt' ); ?>
						</label>
					</th>
					<td>
						<input type="text"
							   name="wctogpt_settings[seller_name]"
							   id="wctogpt_seller_name"
							   class="regular-text"
							   value="<?php echo esc_attr( $this->get_setting( 'seller_name', get_bloginfo( 'name' ) ) ); ?>">
						<p class="description">
							<?php esc_html_e( 'Your business name as it should appear in ChatGPT.', 'wc-to-gpt' ); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>
	</div>

	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'Default product attributes', 'wc-to-gpt' ); ?></h2>
		<p class="wctogpt-section-description">
			<?php esc_html_e( 'Fallback values when products do not have these fields set.', 'wc-to-gpt' ); ?>
		</p>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<label for="wctogpt_default_brand">
							<?php esc_html_e( 'Default brand', 'wc-to-gpt' ); ?>
						</label>
					</th>
					<td>
						<input type="text"
							   name="wctogpt_settings[default_brand]"
							   id="wctogpt_default_brand"
							   class="regular-text"
							   value="<?php echo esc_attr( $this->get_setting( 'default_brand' ) ); ?>"
							   placeholder="<?php esc_attr_e( 'e.g. Your Brand Name', 'wc-to-gpt' ); ?>">
					</td>
				</tr>

				<tr>
					<th scope="row">
						<label for="wctogpt_default_material">
							<?php esc_html_e( 'Default material', 'wc-to-gpt' ); ?>
						</label>
					</th>
					<td>
						<input type="text"
							   name="wctogpt_settings[default_material]"
							   id="wctogpt_default_material"
							   class="regular-text"
							   value="<?php echo esc_attr( $this->get_setting( 'default_material' ) ); ?>"
							   placeholder="<?php esc_attr_e( 'e.g. Cotton, Steel, Wood', 'wc-to-gpt' ); ?>">
					</td>
				</tr>
			</tbody>
		</table>
	</div>

	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'Security', 'wc-to-gpt' ); ?></h2>
		<p class="wctogpt-section-description">
			<?php esc_html_e( 'The feed is protected by an access token.', 'wc-to-gpt' ); ?>
		</p>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<?php esc_html_e( 'Access token', 'wc-to-gpt' ); ?>
					</th>
					<td>
						<div class="wctogpt-token-row">
							<code class="wctogpt-token"><?php echo esc_html( $this->get_setting( 'feed_token' ) ); ?></code>
							<label>
								<input type="checkbox"
									   name="wctogpt_settings[regenerate_token]"
									   value="1">
								<?php esc_html_e( 'Regenerate on save', 'wc-to-gpt' ); ?>
							</label>
						</div>
						<p class="description">
							<?php esc_html_e( 'Keep this private. If compromised, regenerate it.', 'wc-to-gpt' ); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>
	</div>

	<?php submit_button(); ?>
</form>
