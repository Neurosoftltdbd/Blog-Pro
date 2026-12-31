<?php
/**
 * Test bootstrap.
 *
 * This suite runs against a real local WordPress + database (the same
 * XAMPP install used for manual smoke tests). It loads wp-load.php so all
 * theme functions and hooks are available, then runs ordinary PHPUnit
 * test cases — there is no separate WP test database requirement.
 *
 * Override the WordPress location with the WP_TEST_WP_ROOT env var when
 * the theme is symlinked or copied outside the standard layout.
 *
 * @package BlogPro
 */

declare( strict_types=1 );

// WordPress 6.x on PHP 8.2 emits core deprecations (e.g. null to ltrim)
// that are unrelated to the theme; keep test output focused.
error_reporting( E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED );
ini_set( 'display_errors', '0' );

$wp_root = getenv( 'WP_TEST_WP_ROOT' );

if ( ! $wp_root || ! is_file( rtrim( $wp_root, '/\\' ) . '/wp-load.php' ) ) {
	// Walk up from tests/ until wp-load.php is found (theme lives at
	// wp-content/themes/blog-pro/tests in a standard install).
	$dir = __DIR__;
	for ( $i = 0; $i < 8; $i++ ) {
		if ( is_file( $dir . '/wp-load.php' ) ) {
			$wp_root = $dir;
			break;
		}
		$parent = dirname( $dir );
		if ( $parent === $dir ) {
			break;
		}
		$dir = $parent;
	}
}

$wp_load = rtrim( (string) $wp_root, '/\\' ) . '/wp-load.php';

if ( ! is_file( $wp_load ) ) {
	fwrite(
		STDERR,
		"Could not locate wp-load.php. Set WP_TEST_WP_ROOT to your WordPress root.\n"
	);
	exit( 1 );
}

// Load admin-only theme modules (link report, admin tools, SEO checker).
if ( ! defined( 'WP_ADMIN' ) ) {
	define( 'WP_ADMIN', true );
}

require_once $wp_load;

// Re-assert after wp-config's wp_debug_mode() may have changed the level.
error_reporting( E_ALL & ~E_DEPRECATED & ~E_USER_DEPRECATED );

if ( ! function_exists( 'blogpro_post_is_indexable' ) ) {
	fwrite( STDERR, "Blog Pro theme functions were not loaded. Is the theme active?\n" );
	exit( 1 );
}
