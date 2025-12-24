<?php
/**
 * Cron schedule management.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Cron;

defined( 'ABSPATH' ) || exit;

/**
 * Cron Manager class.
 */
class Cron_Manager {

	/**
	 * Cron hook name.
	 */
	public const CRON_HOOK = 'wctogpt_regenerate_feed';

	/**
	 * Schedule mapping.
	 */
	private const SCHEDULE_MAP = array(
		'hourly'      => 'hourly',
		'twice_daily' => 'twicedaily',
		'daily'       => 'daily',
	);

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( self::CRON_HOOK, array( $this, 'run_feed_generation' ) );
		add_action( 'update_option_wctogpt_settings', array( $this, 'reschedule_on_settings_change' ), 10, 2 );

		// Schedule on init if needed.
		add_action( 'init', array( $this, 'maybe_schedule' ) );
	}

	/**
	 * Maybe schedule the cron job.
	 *
	 * @return void
	 */
	public function maybe_schedule() {
		$settings = get_option( 'wctogpt_settings', array() );

		// Don't schedule if disabled or manual only.
		if ( empty( $settings['enabled'] ) || 'manual' === ( $settings['schedule'] ?? '' ) ) {
			$this->unschedule();
			return;
		}

		// Check if already scheduled.
		if ( wp_next_scheduled( self::CRON_HOOK ) ) {
			return;
		}

		// Schedule based on settings.
		$this->schedule( $settings['schedule'] );
	}

	/**
	 * Schedule the cron job.
	 *
	 * @param string $schedule The schedule frequency.
	 * @return void
	 */
	public function schedule( $schedule ) {
		$recurrence = self::SCHEDULE_MAP[ $schedule ] ?? 'daily';

		wp_schedule_event( time(), $recurrence, self::CRON_HOOK );
	}

	/**
	 * Unschedule the cron job.
	 *
	 * @return void
	 */
	public function unschedule() {
		$timestamp = wp_next_scheduled( self::CRON_HOOK );
		if ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::CRON_HOOK );
		}
	}

	/**
	 * Reschedule when settings change.
	 *
	 * @param mixed $old_value Old option value.
	 * @param mixed $new_value New option value.
	 * @return void
	 */
	public function reschedule_on_settings_change( $old_value, $new_value ) {
		$old_schedule = $old_value['schedule'] ?? 'daily';
		$new_schedule = $new_value['schedule'] ?? 'daily';
		$old_enabled  = ! empty( $old_value['enabled'] );
		$new_enabled  = ! empty( $new_value['enabled'] );

		// If schedule or enabled state changed, reschedule.
		if ( $old_schedule !== $new_schedule || $old_enabled !== $new_enabled ) {
			$this->unschedule();

			if ( $new_enabled && 'manual' !== $new_schedule ) {
				$this->schedule( $new_schedule );
			}
		}
	}

	/**
	 * Run the feed generation.
	 *
	 * @return void
	 */
	public function run_feed_generation() {
		$settings = get_option( 'wctogpt_settings', array() );

		// Double-check enabled state.
		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$generator = new \WC_To_GPT\Feed\Feed_Generator();
		$generator->generate();
	}
}
