<?php
/**
 * Admin settings page controller.
 *
 * @package WC_To_GPT
 */

namespace WC_To_GPT\Admin;

defined( 'ABSPATH' ) || exit;

/**
 * Admin Page class.
 */
class Admin_Page {

	/**
	 * Current tab.
	 *
	 * @var string
	 */
	private $current_tab;

	/**
	 * Plugin settings.
	 *
	 * @var array
	 */
	private $settings;

	/**
	 * Constructor.
	 */
	public function __construct() {
		$this->current_tab = isset( $_GET['tab'] ) ? sanitize_key( $_GET['tab'] ) : 'settings';
		$this->settings    = get_option( 'wctogpt_settings', array() );
	}

	/**
	 * Render the admin page.
	 *
	 * @return void
	 */
	public function render() {
		?>
		<div class="wrap wctogpt-admin">
			<div class="wctogpt-header">
				<div class="wctogpt-header-icon">
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
						<circle cx="12" cy="12" r="10"/>
						<path d="M8 12h8"/>
						<path d="M12 8v8"/>
					</svg>
				</div>
				<div class="wctogpt-header-text">
					<h1><?php esc_html_e( 'WC to GPT', 'wc-to-gpt' ); ?></h1>
					<p class="wctogpt-header-tagline">
						<?php esc_html_e( 'Generate a product feed that allows ChatGPT to understand and recommend your products.', 'wc-to-gpt' ); ?>
					</p>
				</div>
			</div>

			<nav class="nav-tab-wrapper">
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-to-gpt&tab=settings' ) ); ?>"
				   class="nav-tab <?php echo 'settings' === $this->current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Settings', 'wc-to-gpt' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-to-gpt&tab=feed-status' ) ); ?>"
				   class="nav-tab <?php echo 'feed-status' === $this->current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Feed status', 'wc-to-gpt' ); ?>
				</a>
				<a href="<?php echo esc_url( admin_url( 'admin.php?page=wc-to-gpt&tab=scheduler' ) ); ?>"
				   class="nav-tab <?php echo 'scheduler' === $this->current_tab ? 'nav-tab-active' : ''; ?>">
					<?php esc_html_e( 'Scheduler', 'wc-to-gpt' ); ?>
				</a>
			</nav>

			<div class="wctogpt-tab-content">
				<?php
				if ( 'feed-status' === $this->current_tab ) {
					$this->render_feed_status_tab();
				} elseif ( 'scheduler' === $this->current_tab ) {
					$this->render_scheduler_tab();
				} else {
					$this->render_settings_tab();
				}
				?>
			</div>
		</div>
		<?php
	}

	/**
	 * Render the settings tab.
	 *
	 * @return void
	 */
	private function render_settings_tab() {
		include WCTOGPT_PLUGIN_DIR . 'includes/Admin/Views/settings.php';
	}

	/**
	 * Render the feed status tab.
	 *
	 * @return void
	 */
	private function render_feed_status_tab() {
		include WCTOGPT_PLUGIN_DIR . 'includes/Admin/Views/feed-status.php';
	}

	/**
	 * Render the scheduler tab.
	 *
	 * @return void
	 */
	private function render_scheduler_tab() {
		include WCTOGPT_PLUGIN_DIR . 'includes/Admin/Views/scheduler.php';
	}

	/**
	 * Get the current settings.
	 *
	 * @return array
	 */
	public function get_settings() {
		return $this->settings;
	}

	/**
	 * Get a specific setting value.
	 *
	 * @param string $key     The setting key.
	 * @param mixed  $default The default value.
	 * @return mixed
	 */
	public function get_setting( $key, $default = '' ) {
		return $this->settings[ $key ] ?? $default;
	}

	/**
	 * Get the feed URL.
	 *
	 * @return string
	 */
	public function get_feed_url() {
		$token = $this->get_setting( 'feed_token', '' );
		return home_url( '/wc-gpt-feed/products.jsonl.gz?token=' . $token );
	}

	/**
	 * Get product categories for the filter dropdown.
	 *
	 * @return array
	 */
	public function get_product_categories() {
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $categories ) ) {
			return array();
		}

		return $categories;
	}

	/**
	 * Get product categories as a hierarchical tree.
	 *
	 * @return array
	 */
	public function get_product_categories_hierarchical() {
		$categories = get_terms(
			array(
				'taxonomy'   => 'product_cat',
				'hide_empty' => false,
				'orderby'    => 'name',
				'order'      => 'ASC',
			)
		);

		if ( is_wp_error( $categories ) || empty( $categories ) ) {
			return array();
		}

		return $this->build_category_tree( $categories );
	}

	/**
	 * Build a hierarchical tree from flat category list.
	 *
	 * @param array $categories Flat list of category objects.
	 * @param int   $parent_id  Parent ID to start from.
	 * @param int   $depth      Current depth level.
	 * @return array
	 */
	private function build_category_tree( $categories, $parent_id = 0, $depth = 0 ) {
		$tree = array();

		foreach ( $categories as $category ) {
			if ( $category->parent === $parent_id ) {
				$category->depth    = $depth;
				$category->children = $this->build_category_tree( $categories, $category->term_id, $depth + 1 );
				$tree[]             = $category;
			}
		}

		return $tree;
	}

	/**
	 * Render category tree as checkboxes.
	 *
	 * @param array $categories         The category tree.
	 * @param array $selected_categories Currently selected category IDs.
	 * @return void
	 */
	public function render_category_checkboxes( $categories, $selected_categories = array() ) {
		if ( empty( $categories ) ) {
			return;
		}

		echo '<ul class="wctogpt-category-list">';
		foreach ( $categories as $category ) {
			$checked  = in_array( $category->term_id, $selected_categories, true ) ? 'checked' : '';
			$has_children = ! empty( $category->children );
			?>
			<li class="wctogpt-category-item" data-name="<?php echo esc_attr( strtolower( $category->name ) ); ?>">
				<label class="wctogpt-category-label">
					<input type="checkbox"
						   name="wctogpt_settings[include_categories][]"
						   value="<?php echo esc_attr( $category->term_id ); ?>"
						   <?php echo esc_attr( $checked ); ?>>
					<span class="wctogpt-category-name"><?php echo esc_html( $category->name ); ?></span>
					<span class="wctogpt-category-count">(<?php echo esc_html( $category->count ); ?>)</span>
				</label>
				<?php
				if ( $has_children ) {
					$this->render_category_checkboxes( $category->children, $selected_categories );
				}
				?>
			</li>
			<?php
		}
		echo '</ul>';
	}

	/**
	 * Get the last generated timestamp formatted.
	 *
	 * @return string
	 */
	public function get_last_generated() {
		$timestamp = get_option( 'wctogpt_last_generated' );
		if ( ! $timestamp ) {
			return __( 'Never', 'wc-to-gpt' );
		}
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Get the current generation status.
	 *
	 * @return string
	 */
	public function get_generation_status() {
		return get_option( 'wctogpt_generation_status', 'idle' );
	}

	/**
	 * Get the product count in the feed.
	 *
	 * @return int
	 */
	public function get_product_count() {
		return (int) get_option( 'wctogpt_product_count', 0 );
	}

	/**
	 * Get the feed file size.
	 *
	 * @return string
	 */
	public function get_file_size() {
		$file_path = WCTOGPT_FEEDS_DIR . WCTOGPT_FEED_FILENAME;
		if ( ! file_exists( $file_path ) ) {
			return __( 'N/A', 'wc-to-gpt' );
		}
		return size_format( filesize( $file_path ) );
	}

	/**
	 * Get the next scheduled cron run.
	 *
	 * @return string
	 */
	public function get_next_scheduled_run() {
		$timestamp = wp_next_scheduled( 'wctogpt_generate_feed' );
		if ( ! $timestamp ) {
			return __( 'Not scheduled', 'wc-to-gpt' );
		}
		return wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $timestamp );
	}

	/**
	 * Check if cron is scheduled.
	 *
	 * @return bool
	 */
	public function is_cron_scheduled() {
		return (bool) wp_next_scheduled( 'wctogpt_generate_feed' );
	}

	/**
	 * Get the schedule label.
	 *
	 * @param string $schedule The schedule key.
	 * @return string
	 */
	public function get_schedule_label( $schedule ) {
		$labels = array(
			'hourly'      => __( 'Hourly', 'wc-to-gpt' ),
			'twice_daily' => __( 'Twice daily', 'wc-to-gpt' ),
			'daily'       => __( 'Daily', 'wc-to-gpt' ),
			'manual'      => __( 'Manual only', 'wc-to-gpt' ),
		);
		return $labels[ $schedule ] ?? $schedule;
	}

	/**
	 * Check if WordPress cron is disabled.
	 *
	 * @return bool
	 */
	public function is_wp_cron_disabled() {
		return defined( 'DISABLE_WP_CRON' ) && DISABLE_WP_CRON;
	}
}
