<?php
/**
 * Feed status tab view.
 *
 * @package WC_To_GPT
 *
 * @var WC_To_GPT\Admin\Admin_Page $this
 */

defined( 'ABSPATH' ) || exit;

$wctogpt_status         = $this->get_generation_status();
$wctogpt_product_count  = $this->get_product_count();
$wctogpt_is_enabled     = $this->get_setting( 'enabled' );
$wctogpt_last_generated = get_option( 'wctogpt_last_generated' );
$wctogpt_has_generated  = ! empty( $wctogpt_last_generated );
?>

<div class="wctogpt-intro">
	<p>
		<?php esc_html_e( 'Monitor your product feed and access the URL to provide to OpenAI.', 'wc-to-gpt' ); ?>
	</p>
</div>

<?php if ( ! $wctogpt_is_enabled ) : ?>
	<div class="notice notice-warning inline" style="margin: 0 0 20px;">
		<p><?php esc_html_e( 'Feed generation is currently disabled. Enable it in the Settings tab.', 'wc-to-gpt' ); ?></p>
	</div>
<?php endif; ?>

<div class="wctogpt-feed-status">
	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'Current status', 'wc-to-gpt' ); ?></h2>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row"><?php esc_html_e( 'Status', 'wc-to-gpt' ); ?></th>
					<td>
						<span class="wctogpt-status wctogpt-status--<?php echo esc_attr( $wctogpt_status ); ?>">
							<?php
							switch ( $wctogpt_status ) {
								case 'generating':
									esc_html_e( 'Generating', 'wc-to-gpt' );
									break;
								case 'complete':
									esc_html_e( 'Complete', 'wc-to-gpt' );
									break;
								case 'error':
									esc_html_e( 'Error', 'wc-to-gpt' );
									break;
								default:
									esc_html_e( 'Idle', 'wc-to-gpt' );
							}
							?>
						</span>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Last generated', 'wc-to-gpt' ); ?></th>
					<td>
						<span id="wctogpt-last-generated" class="wctogpt-stat-value"><?php echo esc_html( $this->get_last_generated() ); ?></span>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Products', 'wc-to-gpt' ); ?></th>
					<td>
						<span id="wctogpt-product-count" class="wctogpt-stat-value"><?php echo esc_html( number_format_i18n( $wctogpt_product_count ) ); ?></span>
						<?php if ( 0 === $wctogpt_product_count && $wctogpt_has_generated ) : ?>
							<p class="description wctogpt-zero-products-warning">
								<?php esc_html_e( 'No products were included. Check that your products are published and match the selected categories in Settings.', 'wc-to-gpt' ); ?>
							</p>
						<?php endif; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'File size', 'wc-to-gpt' ); ?></th>
					<td>
						<span id="wctogpt-file-size" class="wctogpt-stat-value"><?php echo esc_html( $this->get_file_size() ); ?></span>
					</td>
				</tr>
			</tbody>
		</table>
	</div>

	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'Feed URL', 'wc-to-gpt' ); ?></h2>
		<p class="wctogpt-section-description">
			<?php esc_html_e( 'Provide this URL to OpenAI. Keep it private as it contains your access token.', 'wc-to-gpt' ); ?>
		</p>

		<div class="wctogpt-feed-url-wrapper">
			<input type="text"
				   id="wctogpt-feed-url"
				   class="large-text"
				   value="<?php echo esc_url( $this->get_feed_url() ); ?>"
				   readonly>
			<button type="button" class="button wctogpt-copy-url" data-clipboard-target="#wctogpt-feed-url">
				<?php esc_html_e( 'Copy', 'wc-to-gpt' ); ?>
			</button>
		</div>
	</div>

	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'Manual regeneration', 'wc-to-gpt' ); ?></h2>
		<p class="wctogpt-section-description">
			<?php esc_html_e( 'Regenerate the feed immediately without waiting for the next scheduled update.', 'wc-to-gpt' ); ?>
		</p>

		<div class="wctogpt-regenerate-wrapper">
			<button type="button" id="wctogpt-regenerate" class="button button-primary">
				<?php esc_html_e( 'Regenerate feed', 'wc-to-gpt' ); ?>
			</button>
			<span id="wctogpt-regenerate-message" class="wctogpt-message"></span>
		</div>
	</div>
</div>
