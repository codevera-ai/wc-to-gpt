<?php
/**
 * Logger utility class.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Utilities;

defined( 'ABSPATH' ) || exit;

/**
 * Logger class using WooCommerce logging.
 */
class Logger {

	/**
	 * Log source identifier.
	 */
	private const SOURCE = 'wc-to-gpt';

	/**
	 * WooCommerce logger instance.
	 *
	 * @var \WC_Logger|null
	 */
	private $logger;

	/**
	 * Constructor.
	 */
	public function __construct() {
		if ( function_exists( 'wc_get_logger' ) ) {
			$this->logger = wc_get_logger();
		}
	}

	/**
	 * Log an info message.
	 *
	 * @param string $message The message to log.
	 * @return void
	 */
	public function info( $message ) {
		$this->log( 'info', $message );
	}

	/**
	 * Log a warning message.
	 *
	 * @param string $message The message to log.
	 * @return void
	 */
	public function warning( $message ) {
		$this->log( 'warning', $message );
	}

	/**
	 * Log an error message.
	 *
	 * @param string $message The message to log.
	 * @return void
	 */
	public function error( $message ) {
		$this->log( 'error', $message );
	}

	/**
	 * Log a debug message.
	 *
	 * @param string $message The message to log.
	 * @return void
	 */
	public function debug( $message ) {
		$this->log( 'debug', $message );
	}

	/**
	 * Log a message.
	 *
	 * @param string $level   The log level.
	 * @param string $message The message to log.
	 * @return void
	 */
	private function log( $level, $message ) {
		if ( ! $this->logger ) {
			return;
		}

		$this->logger->log(
			$level,
			$message,
			array( 'source' => self::SOURCE )
		);
	}
}
