<?php
/**
 * Runs when the plugin is deleted: removes its settings, cached menu and saved photos.
 * (Deactivating keeps everything, so reactivating needs no new setup.)
 *
 * @package WebFymt_Online_Ordering
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

delete_option( 'webfymt_settings' );
delete_option( 'webfymt_menu_backup' );
delete_transient( 'webfymt_menu' );
delete_transient( 'webfymt_stats' );

$webfymt_uploads = wp_upload_dir( null, false );
if ( empty( $webfymt_uploads['error'] ) ) {
	$webfymt_dir = trailingslashit( $webfymt_uploads['basedir'] ) . 'webfymt';
	if ( is_dir( $webfymt_dir ) ) {
		foreach ( (array) glob( $webfymt_dir . '/*.webp' ) as $webfymt_file ) {
			wp_delete_file( $webfymt_file );
		}
		global $wp_filesystem;
		if ( ! function_exists( 'WP_Filesystem' ) ) {
			require_once ABSPATH . 'wp-admin/includes/file.php';
		}
		if ( WP_Filesystem() && $wp_filesystem ) {
			$wp_filesystem->rmdir( $webfymt_dir );
		}
	}
}
