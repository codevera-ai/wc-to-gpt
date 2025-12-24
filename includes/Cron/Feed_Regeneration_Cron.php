<?php
/**
 * Feed regeneration cron handler.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Cron;

defined( 'ABSPATH' ) || exit;

/**
 * Feed Regeneration Cron class.
 *
 * This class provides an alternative implementation using Action Scheduler
 * if available, falling back to wp_cron.
 */
class Feed_Regeneration_Cron {

	/**
	 * Action Scheduler group.
	 */
	private const AS_GROUP = 'wctogpt';

	/**
	 * Action Scheduler action name.
	 */
	private const AS_ACTION = 'wctogpt_as_regenerate_feed';

	/**
	 * Check if Action Scheduler is available.
	 *
	 * @return bool
	 */
	public static function is_action_scheduler_available() {
		return function_exists( 'as_schedule_recurring_action' );
	}

	/**
	 * Schedule feed regeneration with Action Scheduler.
	 *
	 * @param string $schedule The schedule frequency.
	 * @return bool
	 */
	public static function schedule_with_action_scheduler( $schedule ) {
		if ( ! self::is_action_scheduler_available() ) {
			return false;
		}

		// Unschedule any existing.
		self::unschedule_action_scheduler();

		// Map schedule to interval in seconds.
		$intervals = array(
			'hourly'      => HOUR_IN_SECONDS,
			'twice_daily' => 12 * HOUR_IN_SECONDS,
			'daily'       => DAY_IN_SECONDS,
		);

		$interval = $intervals[ $schedule ] ?? DAY_IN_SECONDS;

		as_schedule_recurring_action(
			time(),
			$interval,
			self::AS_ACTION,
			array(),
			self::AS_GROUP
		);

		return true;
	}

	/**
	 * Unschedule Action Scheduler tasks.
	 *
	 * @return void
	 */
	public static function unschedule_action_scheduler() {
		if ( ! self::is_action_scheduler_available() ) {
			return;
		}

		as_unschedule_all_actions( self::AS_ACTION, array(), self::AS_GROUP );
	}

	/**
	 * Register the Action Scheduler action callback.
	 *
	 * @return void
	 */
	public static function register_action_scheduler_callback() {
		if ( ! self::is_action_scheduler_available() ) {
			return;
		}

		add_action( self::AS_ACTION, array( self::class, 'run_regeneration' ) );
	}

	/**
	 * Run the regeneration task.
	 *
	 * @return void
	 */
	public static function run_regeneration() {
		$settings = get_option( 'wctogpt_settings', array() );

		if ( empty( $settings['enabled'] ) ) {
			return;
		}

		$generator = new \WC_To_GPT\Feed\Feed_Generator();
		$generator->generate();
	}
}
