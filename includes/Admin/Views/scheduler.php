<?php
/**
 * Scheduler tab view.
 *
 * @package WC_To_GPT
 *
 * @var WC_To_GPT\Admin\Admin_Page $this
 */

defined( 'ABSPATH' ) || exit;

$wctogpt_current_schedule = $this->get_setting( 'schedule', 'daily' );
$wctogpt_is_scheduled     = $this->is_cron_scheduled();
$wctogpt_wp_cron_disabled = $this->is_wp_cron_disabled();
?>

<div class="wctogpt-intro">
	<p>
		<?php esc_html_e( 'Configure automatic feed regeneration. The scheduler ensures your product data stays current for ChatGPT.', 'wc-to-gpt' ); ?>
	</p>
</div>

<?php if ( $wctogpt_wp_cron_disabled ) : ?>
	<div class="notice notice-warning inline" style="margin: 0 0 20px;">
		<p>
			<strong><?php esc_html_e( 'Automatic scheduling is disabled.', 'wc-to-gpt' ); ?></strong>
			<?php esc_html_e( 'Your hosting configuration has disabled automatic task scheduling. Contact your host if you need automatic updates.', 'wc-to-gpt' ); ?>
		</p>
	</div>
<?php endif; ?>

<form method="post" action="options.php" class="wctogpt-settings-form">
	<?php settings_fields( 'wctogpt_settings_group' ); ?>

	<!-- Preserve other settings -->
	<input type="hidden" name="wctogpt_settings[enabled]" value="<?php echo esc_attr( $this->get_setting( 'enabled' ) ? '1' : '0' ); ?>">
	<input type="hidden" name="wctogpt_settings[seller_name]" value="<?php echo esc_attr( $this->get_setting( 'seller_name' ) ); ?>">
	<input type="hidden" name="wctogpt_settings[default_brand]" value="<?php echo esc_attr( $this->get_setting( 'default_brand' ) ); ?>">
	<input type="hidden" name="wctogpt_settings[default_material]" value="<?php echo esc_attr( $this->get_setting( 'default_material' ) ); ?>">
	<?php
	$wctogpt_include_categories = $this->get_setting( 'include_categories', array() );
	if ( ! empty( $wctogpt_include_categories ) ) :
		foreach ( $wctogpt_include_categories as $cat_id ) :
			?>
			<input type="hidden" name="wctogpt_settings[include_categories][]" value="<?php echo esc_attr( $cat_id ); ?>">
			<?php
		endforeach;
	endif;
	?>

	<div class="wctogpt-section">
		<h2 class="wctogpt-section-title"><?php esc_html_e( 'Schedule settings', 'wc-to-gpt' ); ?></h2>

		<table class="form-table">
			<tbody>
				<tr>
					<th scope="row">
						<label for="wctogpt_schedule">
							<?php esc_html_e( 'Frequency', 'wc-to-gpt' ); ?>
						</label>
					</th>
					<td>
						<select name="wctogpt_settings[schedule]" id="wctogpt_schedule">
							<option value="hourly" <?php selected( $wctogpt_current_schedule, 'hourly' ); ?>>
								<?php esc_html_e( 'Hourly', 'wc-to-gpt' ); ?>
							</option>
							<option value="twice_daily" <?php selected( $wctogpt_current_schedule, 'twice_daily' ); ?>>
								<?php esc_html_e( 'Twice daily', 'wc-to-gpt' ); ?>
							</option>
							<option value="daily" <?php selected( $wctogpt_current_schedule, 'daily' ); ?>>
								<?php esc_html_e( 'Daily', 'wc-to-gpt' ); ?>
							</option>
							<option value="manual" <?php selected( $wctogpt_current_schedule, 'manual' ); ?>>
								<?php esc_html_e( 'Manual only', 'wc-to-gpt' ); ?>
							</option>
						</select>
						<p class="description">
							<?php esc_html_e( 'How often the feed should be automatically regenerated.', 'wc-to-gpt' ); ?>
						</p>
					</td>
				</tr>
			</tbody>
		</table>

		<?php submit_button(); ?>
	</div>
</form>

<div class="wctogpt-section">
	<h2 class="wctogpt-section-title"><?php esc_html_e( 'Scheduler status', 'wc-to-gpt' ); ?></h2>

	<table class="form-table wctogpt-scheduler-status">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Current schedule', 'wc-to-gpt' ); ?></th>
				<td>
					<span class="wctogpt-stat-value">
						<?php echo esc_html( $this->get_schedule_label( $wctogpt_current_schedule ) ); ?>
					</span>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Status', 'wc-to-gpt' ); ?></th>
				<td>
					<?php if ( 'manual' === $wctogpt_current_schedule ) : ?>
						<span class="wctogpt-status wctogpt-status--idle"><?php esc_html_e( 'Manual', 'wc-to-gpt' ); ?></span>
					<?php elseif ( $wctogpt_is_scheduled ) : ?>
						<span class="wctogpt-status wctogpt-status--complete"><?php esc_html_e( 'Active', 'wc-to-gpt' ); ?></span>
					<?php else : ?>
						<span class="wctogpt-status wctogpt-status--error"><?php esc_html_e( 'Not scheduled', 'wc-to-gpt' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Next run', 'wc-to-gpt' ); ?></th>
				<td>
					<span class="wctogpt-stat-value">
						<?php echo esc_html( $this->get_next_scheduled_run() ); ?>
					</span>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Last generated', 'wc-to-gpt' ); ?></th>
				<td>
					<span class="wctogpt-stat-value">
						<?php echo esc_html( $this->get_last_generated() ); ?>
					</span>
				</td>
			</tr>
			<tr>
				<th scope="row"><?php esc_html_e( 'Auto-scheduling', 'wc-to-gpt' ); ?></th>
				<td>
					<?php if ( $wctogpt_wp_cron_disabled ) : ?>
						<span class="wctogpt-status wctogpt-status--error"><?php esc_html_e( 'Disabled', 'wc-to-gpt' ); ?></span>
					<?php else : ?>
						<span class="wctogpt-status wctogpt-status--complete"><?php esc_html_e( 'Enabled', 'wc-to-gpt' ); ?></span>
					<?php endif; ?>
				</td>
			</tr>
		</tbody>
	</table>
</div>

<div class="wctogpt-section">
	<h2 class="wctogpt-section-title"><?php esc_html_e( 'How scheduling works', 'wc-to-gpt' ); ?></h2>
	<p class="wctogpt-section-description">
		<?php esc_html_e( 'WordPress checks for scheduled tasks when visitors access your site.', 'wc-to-gpt' ); ?>
	</p>
	<ul class="wctogpt-info-list">
		<li><?php esc_html_e( 'On low-traffic sites, tasks may run later than expected.', 'wc-to-gpt' ); ?></li>
		<li><?php esc_html_e( 'Most managed hosts handle this automatically.', 'wc-to-gpt' ); ?></li>
		<li><?php esc_html_e( '"Manual only" means the feed only updates when you regenerate it.', 'wc-to-gpt' ); ?></li>
	</ul>
</div>

<div class="wctogpt-section">
	<h2 class="wctogpt-section-title"><?php esc_html_e( 'Server-level scheduling', 'wc-to-gpt' ); ?></h2>
	<p class="wctogpt-section-description">
		<?php esc_html_e( 'For more reliable timing, you can configure your server to trigger scheduled tasks directly.', 'wc-to-gpt' ); ?>
	</p>

	<table class="form-table">
		<tbody>
			<tr>
				<th scope="row"><?php esc_html_e( 'Scheduler URL', 'wc-to-gpt' ); ?></th>
				<td>
					<div class="wctogpt-feed-url-wrapper">
						<input type="text"
							   id="wctogpt-cron-url"
							   class="regular-text"
							   value="<?php echo esc_attr( site_url( '/wp-cron.php?doing_wp_cron' ) ); ?>"
							   readonly>
						<button type="button" class="button wctogpt-copy-url" data-clipboard-target="#wctogpt-cron-url">
							<?php esc_html_e( 'Copy', 'wc-to-gpt' ); ?>
						</button>
					</div>
				</td>
			</tr>
		</tbody>
	</table>

	<h3 class="wctogpt-section-title"><?php esc_html_e( 'Setup steps', 'wc-to-gpt' ); ?></h3>
	<ol class="wctogpt-info-list">
		<li>
			<?php
			printf(
				/* translators: %s: wp-config.php */
				esc_html__( 'Add to %s:', 'wc-to-gpt' ),
				'<code>wp-config.php</code>'
			);
			?>
			<pre class="wctogpt-code-block">define( 'DISABLE_WP_CRON', true );</pre>
		</li>
		<li><?php esc_html_e( 'In your hosting control panel, create a scheduled task to run every 5 minutes using the URL above.', 'wc-to-gpt' ); ?></li>
	</ol>
</div>
