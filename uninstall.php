<?php
/**
 * Blog Pro — uninstall cleanup.
 *
 * Runs only when the theme is deleted via wp-admin. Removes the
 * theme's options, analytics table, transients, post/user meta it
 * created, scheduled jobs and full-page cache files. Content posts
 * themselves (including contact submissions) are left untouched —
 * deleting the theme should not destroy editorial content.
 *
 * @package BlogPro
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

global $wpdb;

// Theme options (all are blogpro_-prefixed by convention).
$blogpro_options = $wpdb->get_col( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	"SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",
	$wpdb->esc_like( 'blogpro_' ) . '%'
) );
foreach ( (array) $blogpro_options as $blogpro_option ) {
	delete_option( $blogpro_option );
}

// Analytics data table.
$blogpro_table = $wpdb->prefix . 'blogpro_analytics';
$wpdb->query( "DROP TABLE IF EXISTS {$blogpro_table}" ); // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared, WordPress.DB.DirectDatabaseQuery.DirectQuery

// Theme transients (sitemaps, llms.txt, home sections, analytics keys).
foreach ( array( '_transient_blogpro_', '_transient_timeout_blogpro_', '_transient_bp_an_', '_transient_timeout_bp_an_' ) as $blogpro_prefix ) {
	$wpdb->query( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s",
		$wpdb->esc_like( $blogpro_prefix ) . '%'
	) );
}

// Theme post meta (_blogpro_*) and the author profile-photo user meta.
$wpdb->query( $wpdb->prepare( // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	"DELETE FROM {$wpdb->postmeta} WHERE meta_key LIKE %s",
	$wpdb->esc_like( '_blogpro_' ) . '%'
) );
delete_metadata_by_key( 'user', 'blogpro_profile_photo' );

// Scheduled jobs.
wp_clear_scheduled_hook( 'blogpro_analytics_cleanup' );
wp_clear_scheduled_hook( 'blogpro_ir_process_post' );

// Full-page cache files.
$blogpro_cache_dir = WP_CONTENT_DIR . '/cache/blogpro-pages';
if ( is_dir( $blogpro_cache_dir ) ) {
	$blogpro_files = scandir( $blogpro_cache_dir );
	if ( is_array( $blogpro_files ) ) {
		foreach ( $blogpro_files as $blogpro_file ) {
			if ( '.' === $blogpro_file || '..' === $blogpro_file ) {
				continue;
			}
			$blogpro_path = $blogpro_cache_dir . '/' . $blogpro_file;
			if ( is_file( $blogpro_path ) ) {
				@unlink( $blogpro_path );
			}
		}
	}
	@rmdir( $blogpro_cache_dir );
}
