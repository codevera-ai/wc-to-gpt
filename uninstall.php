<?php
/**
 * Uninstall script.
 *
 * @package WC_To_GPT
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// Delete options.
delete_option( 'wctogpt_settings' );
delete_option( 'wctogpt_last_generated' );
delete_option( 'wctogpt_generation_status' );
delete_option( 'wctogpt_product_count' );
delete_option( 'wctogpt_flush_rewrite_rules' );

// Delete product meta.
global $wpdb;
$wpdb->query(
	$wpdb->prepare( "DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", '_wctogpt_%' )
);

// Delete feeds directory using WP_Filesystem.
require_once ABSPATH . 'wp-admin/includes/file.php';

// Initialise the WP filesystem.
if ( ! WP_Filesystem() ) {
	// Fallback if WP_Filesystem fails to initialise.
	return;
}

global $wp_filesystem;

$wctogpt_feeds_dir = plugin_dir_path( __FILE__ ) . 'feeds/';
if ( $wp_filesystem->is_dir( $wctogpt_feeds_dir ) ) {
	$wctogpt_files = $wp_filesystem->dirlist( $wctogpt_feeds_dir, false, false );
	if ( ! empty( $wctogpt_files ) ) {
		foreach ( $wctogpt_files as $wctogpt_file => $wctogpt_file_info ) {
			$wctogpt_file_path = $wctogpt_feeds_dir . $wctogpt_file;
			if ( 'f' === $wctogpt_file_info['type'] ) {
				wp_delete_file( $wctogpt_file_path );
			}
		}
	}
	$wp_filesystem->rmdir( $wctogpt_feeds_dir );
}

// Clear any scheduled events.
wp_clear_scheduled_hook( 'wctogpt_regenerate_feed' );
