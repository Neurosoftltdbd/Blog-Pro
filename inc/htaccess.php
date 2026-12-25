<?php
/**
 * Writes the theme's performance rules (gzip compression, far-future
 * browser caching, security headers) into the site's root .htaccess on
 * activation, and cleanly removes them if the theme is switched away
 * from. Uses WordPress core's own insert_with_markers() — the same safe
 * mechanism WP uses for its own rewrite rules — so it won't clobber
 * anything else in the file, and it silently does nothing on servers
 * that don't use Apache (Nginx, LiteSpeed in Nginx-compat mode, etc.)
 * since .htaccess has no effect there anyway.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BLOGPRO_HTACCESS_MARKER', 'Blog Pro Performance' );

function blogpro_htaccess_rules() {
	$rules = array();

	// Force HTTPS only if site is configured with HTTPS (prevents breaking localhost / HTTP staging)
	if ( is_ssl() || 0 === strpos( home_url(), 'https://' ) ) {
		$rules[] = '<IfModule mod_rewrite.c>';
		$rules[] = "\tRewriteEngine On";
		$rules[] = "\tRewriteCond %{HTTPS} !=on";
		$rules[] = "\tRewriteCond %{HTTP:X-Forwarded-Proto} !https";
		$rules[] = "\tRewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]";
		$rules[] = '</IfModule>';
		$rules[] = '';
	}

	$rules = array_merge( $rules, array(
		'<IfModule mod_deflate.c>',
		"\tAddOutputFilterByType DEFLATE text/html text/plain text/xml text/css text/javascript",
		"\tAddOutputFilterByType DEFLATE application/javascript application/x-javascript application/json",
		"\tAddOutputFilterByType DEFLATE image/svg+xml application/xml application/rss+xml",
		'</IfModule>',
		'',
		'<IfModule mod_expires.c>',
		"\tExpiresActive On",
		"\tExpiresByType image/jpg \"access plus 1 year\"",
		"\tExpiresByType image/jpeg \"access plus 1 year\"",
		"\tExpiresByType image/png \"access plus 1 year\"",
		"\tExpiresByType image/webp \"access plus 1 year\"",
		"\tExpiresByType image/svg+xml \"access plus 1 year\"",
		"\tExpiresByType video/mp4 \"access plus 1 year\"",
		"\tExpiresByType text/css \"access plus 1 month\"",
		"\tExpiresByType application/javascript \"access plus 1 month\"",
		"\tExpiresByType font/woff2 \"access plus 1 year\"",
		"\tExpiresByType text/html \"access plus 0 seconds\"",
		'</IfModule>',
		'',
		'<IfModule mod_headers.c>',
		"\t<FilesMatch \"\\.(jpg|jpeg|png|webp|svg|css|js|woff2|mp4)$\">",
		"\t\tHeader set Cache-Control \"public, max-age=31536000, immutable\"",
		"\t</FilesMatch>",
		"\tHeader set X-Content-Type-Options \"nosniff\"",
		"\tHeader set Referrer-Policy \"strict-origin-when-cross-origin\"",
		// Strict-Transport-Security: tells browsers to always use HTTPS for 1 year.
		// No preload: it is hard to walk back and can break HTTP-only subdomains.
		// Set on the HTTPS response itself (expr=%{HTTPS} == 'on'), not via
		// env=HTTPS: the HTTP->HTTPS 301 redirect below has no HSTS (browsers
		// only store HSTS from HTTPS responses), so seeding on the redirect
		// would leave the header dead for the primary first-connection path.
		"\tHeader always set Strict-Transport-Security \"max-age=31536000; includeSubDomains\" \"expr=%{HTTPS} == 'on'\"",
		// X-Frame-Options: prevents clickjacking and is a positive trust
		// signal in Google's quality algorithms.
		"\tHeader set X-Frame-Options \"SAMEORIGIN\"",
		// Permissions-Policy: opt out of browser features this site doesn't
		// use. Reduces attack surface and is a Lighthouse security audit pass.
		"\tHeader set Permissions-Policy \"camera=(), microphone=(), geolocation=(), payment=(), usb=()\"",
		'</IfModule>',
		'',
		'<IfModule mod_mime.c>',
		"	AddType image/webp .webp",
		"	AddType font/woff2 .woff2",
		'</IfModule>',
	) );

	/**
	 * Filter the rules block so feature modules (e.g. inc/video-optimize.php)
	 * can append their own directives without editing this list.
	 *
	 * @param string[] $rules
	 */
	return apply_filters( 'blogpro_htaccess_rules', $rules );
}

function blogpro_get_htaccess_path() {
	if ( ! function_exists( 'get_home_path' ) ) {
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}
	return get_home_path() . '.htaccess';
}

function blogpro_write_htaccess_rules() {
	// Only makes sense on Apache/LiteSpeed running in Apache-compat mode.
	if ( isset( $_SERVER['SERVER_SOFTWARE'] ) && stripos( $_SERVER['SERVER_SOFTWARE'], 'nginx' ) !== false ) {
		return;
	}
	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}

	$path = blogpro_get_htaccess_path();

	// insert_with_markers() creates the file if missing, and is safe to
	// call repeatedly — it replaces only the content between its own
	// BEGIN/END marker comments, leaving everything else untouched.
	if ( is_writable( dirname( $path ) ) && ( ! file_exists( $path ) || is_writable( $path ) ) ) {
		if ( ! insert_with_markers( $path, BLOGPRO_HTACCESS_MARKER, blogpro_htaccess_rules() ) ) {
			error_log( '[Blog Pro] Failed to write performance rules to ' . $path ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}

function blogpro_remove_htaccess_rules() {
	// Mirror the write path's server guard: never create an inert
	// .htaccess on Nginx hosts.
	if ( isset( $_SERVER['SERVER_SOFTWARE'] ) && stripos( $_SERVER['SERVER_SOFTWARE'], 'nginx' ) !== false ) {
		return;
	}
	if ( ! function_exists( 'insert_with_markers' ) ) {
		require_once ABSPATH . 'wp-admin/includes/misc.php';
	}
	$path = blogpro_get_htaccess_path();
	if ( file_exists( $path ) && is_writable( $path ) ) {
		if ( ! insert_with_markers( $path, BLOGPRO_HTACCESS_MARKER, array() ) ) {
			error_log( '[Blog Pro] Failed to remove performance rules from ' . $path ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log
		}
	}
}
