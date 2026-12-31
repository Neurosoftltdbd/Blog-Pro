<?php
/**
 * Blog Pro theme bootstrap.
 * Loads all functionality modules. Kept plugin-free by design.
 *
 * Copyright (C) 2026 Nur Hossain Repon, nhrepon (https://nhrepon.com)
 *
 * This program is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License as published by the Free Software
 * Foundation; either version 2 of the License, or (at your option) any later
 * version.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BLOGPRO_VERSION', wp_get_theme()->get( 'Version' ) ?: '1.1.0' );
define( 'BLOGPRO_DIR', get_template_directory() );
define( 'BLOGPRO_URI', get_template_directory_uri() );

/* Remove default canonical tag */
add_action('init', function() {
    remove_action('wp_head', 'rel_canonical');
});

add_filter('wp_revisions_to_keep', '__return_false', 10, 2);

/* ---------------------------------------------------------------------
 * 1. Theme setup
 * ------------------------------------------------------------------- */
function blogpro_setup() {
    load_theme_textdomain( 'blog-pro', BLOGPRO_DIR . '/languages' );

    add_theme_support( 'title-tag' );
    add_theme_support( 'post-thumbnails' );
    add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script', 'navigation-widgets' ) );
    add_theme_support( 'custom-logo', array( 'height' => 60, 'width' => 200, 'flex-height' => true, 'flex-width' => true ) );
    add_theme_support( 'automatic-feed-links' );
    add_theme_support( 'responsive-embeds' );
    add_theme_support( 'align-wide' );

    register_nav_menus( array(
        'primary' => __( 'Primary Menu', 'blog-pro' ),
        'footer'  => __( 'Footer Menu', 'blog-pro' ),
    ) );
}
add_action( 'after_setup_theme', 'blogpro_setup' );

/* ---------------------------------------------------------------------
 * 2. Load feature modules
 * ------------------------------------------------------------------- */
require BLOGPRO_DIR . '/inc/inc.php';

/* ---------------------------------------------------------------------
 * 3. Assets — minimal, deferred, no external dependencies
 * ------------------------------------------------------------------- */

// ------------------------------------------------------------
// Limit srcset to images no larger than the rendered width
function blogpro_limit_srcset( $sources, $size_array, $image_src, $image_meta, $attachment_id ) {
    if ( empty( $size_array[0] ) || empty( $sources ) || ! is_array( $sources ) ) {
        return $sources;
    }
    $max_width = (int) $size_array[0]; // width the image will be displayed at
    foreach ( $sources as $key => $src ) {
        if ( isset( $src['value'] ) && $src['value'] > $max_width ) {
            unset( $sources[ $key ] );
        }
    }
    return $sources;
}
add_filter( 'wp_calculate_image_srcset', 'blogpro_limit_srcset', 10, 5 );

// ------------------------------------------------------------
// Defer Tailwind CSS – load it non‑blocking
function blogpro_assets() {
    // style.css (~1 KiB) stays inlined (see blogpro_inline_styles).
    // The Tailwind bundle is a real enqueued stylesheet: at ~185 KB
    // minified (~25 KB gzip) it must be browser/CDN-cacheable across
    // pages instead of re-downloaded inline on every view. Versioned
    // by filemtime so theme updates bust the cache.
    $tw_file = BLOGPRO_DIR . '/assets/css/tailwind.css';
    $tw_ver  = file_exists( $tw_file ) ? (string) filemtime( $tw_file ) : BLOGPRO_VERSION;
    wp_enqueue_style( 'blogpro-tailwind', BLOGPRO_URI . '/assets/css/tailwind.css', array(), $tw_ver );

    // Article-body CSS (typography plugin + .entry-content, ~2/3 of
    // the bundle) is only needed on singular views and is not
    // above-the-fold critical: load it deferred (media=print swap,
    // see the style_loader_tag filter below) and not at all elsewhere.
    if ( is_singular() ) {
        $twc_file = BLOGPRO_DIR . '/assets/css/tailwind-content.css';
        if ( file_exists( $twc_file ) ) {
            wp_enqueue_style( 'blogpro-tailwind-content', BLOGPRO_URI . '/assets/css/tailwind-content.css', array( 'blogpro-tailwind' ), (string) filemtime( $twc_file ), 'print' );
        }
    }

    wp_enqueue_script( 'blogpro-main', BLOGPRO_URI . '/assets/js/main.js', array(), BLOGPRO_VERSION, true );
    wp_script_add_data( 'blogpro-main', 'defer', true );

    // Front-end JS configuration (live search endpoint + translatable labels).
    wp_localize_script(
        'blogpro-main',
        'BlogPro',
        array(
            'restSearch'  => esc_url_raw( rest_url( 'wp/v2/search' ) ),
            'searchMin'   => 2,
            'searching'   => __( 'Searching…', 'blog-pro' ),
            'noSuggest'   => __( 'No quick matches. Press Enter for the full results page.', 'blog-pro' ),
            'allResults'  => __( 'See all results', 'blog-pro' ),
            'copySection' => __( 'Copy link to this section', 'blog-pro' ),
            'copied'      => __( 'Section link copied', 'blog-pro' ),
            'copyFailed'  => __( 'Could not copy link', 'blog-pro' ),
            'searchOpen'  => __( 'Open search', 'blog-pro' ),
            'searchClose' => __( 'Close search', 'blog-pro' ),
        )
    );

    if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
        wp_enqueue_script( 'comment-reply' );
    }
}
add_action( 'wp_enqueue_scripts', 'blogpro_assets' );

/* Deferred swap for the content stylesheet: media=print keeps it off
 * the render-blocking path; onload flips it to all. Noscript gets a
 * plain stylesheet link (same URL, versioned identically). */
add_filter( 'style_loader_tag', function ( $tag, $handle ) {
	if ( 'blogpro-tailwind-content' === $handle ) {
		$tag = str_replace( "media='print'", "media='print' onload=\"this.media='all'\"", $tag );
	}
	return $tag;
}, 10, 2 );

add_action( 'wp_head', function () {
	if ( ! is_singular() ) return;
	$twc_file = BLOGPRO_DIR . '/assets/css/tailwind-content.css';
	if ( ! file_exists( $twc_file ) ) return;
	$twc_ver = (string) filemtime( $twc_file );
	echo '<noscript><link rel="stylesheet" href="' . esc_url( BLOGPRO_URI . '/assets/css/tailwind-content.css?ver=' . $twc_ver ) . '"></noscript>' . "\n";
}, 8 );

/**
 * Neutralize spreadsheet formula injection in CSV export cells: a
 * leading =, +, -, @, tab or CR makes Excel/Sheets evaluate the
 * cell as a formula. Prefix such values with a single quote.
 *
 * @param mixed $value Cell value.
 * @return string
 */
function blogpro_csv_safe( $value ) {
	$value = (string) $value;
	// Spreadsheet apps skip leading whitespace/tabs before evaluating a
	// formula, so check the first significant character, not byte 0.
	$probe = ltrim( $value, " \t\r\n" );
	if ( '' !== $probe && false !== strpos( "=+-@|%", $probe[0] ) ) {
		$value = "'" . $value;
	}
	return $value;
}

/**
 * Cached rewrite_rules option: six modules check "is my rule flushed?"
 * on wp_loaded; without an object cache each re-read + unserialized the
 * large rules array. One fetch per request.
 *
 * @return array|false
 */
function blogpro_rewrite_rules_cached() {
	static $rules = null;
	if ( null === $rules ) {
		$rules = get_option( 'rewrite_rules' );
	}
	return $rules;
}

/**
 * Atomic fixed-window rate limiter (read-modify-write under flock).
 *
 * WP transients have no compare-and-swap: concurrent bursts all read
 * the same counter before any write lands, overshooting the limit.
 * A tiny JSON counter file per key, incremented under an exclusive
 * lock, makes the check-and-increment atomic on a single host (the
 * deployment model this theme targets) and cheaper than two DB option
 * writes per hit. Falls back to the transient read/set when the cache
 * dir is not writable (still better than nothing).
 *
 * @param string $key    Limiter identity (already scoped, e.g. per-IP hash).
 * @param int    $limit  Max hits allowed per window (>=1).
 * @param int    $window Window length in seconds.
 * @return bool True when this hit is within the limit (and counted).
 */
function blogpro_rate_limit_allow( $key, $limit, $window ) {
	$limit  = max( 1, (int) $limit );
	$window = max( 1, (int) $window );
	$dir    = '';
	if ( defined( 'WP_CONTENT_DIR' ) ) {
		$dir = WP_CONTENT_DIR . '/cache/blogpro-rate';
		if ( ! is_dir( $dir ) ) {
			@mkdir( $dir, 0775, true ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_mkdir
		}
	}

	if ( '' === $dir || ! is_dir( $dir ) || ! is_writable( $dir ) ) {
		$tkey   = 'blogpro_rl_' . md5( $key );
		$count  = (int) get_transient( $tkey );
		if ( $count >= $limit ) return false;
		set_transient( $tkey, $count + 1, $window );
		return true;
	}

	// Hourly sweep of expired counter files keeps the dir from growing
	// unbounded on busy sites (stat of one marker file per hit).
	$sweep = $dir . '/.sweep';
	$sweep_mtime = @filemtime( $sweep ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_filemtime
	if ( false === $sweep_mtime || $sweep_mtime < time() - HOUR_IN_SECONDS ) {
		@touch( $sweep ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_touch
		foreach ( (array) @glob( $dir . '/*.json' ) as $old ) { // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_glob
			$json = @file_get_contents( $old ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged
			$data = $json ? json_decode( $json, true ) : null;
			if ( ! is_array( $data ) || empty( $data['reset'] ) || (int) $data['reset'] < time() ) {
				@unlink( $old ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_unlink
			}
		}
	}

	$file = $dir . '/' . md5( $key ) . '.json';
	$fh   = @fopen( $file, 'c+' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_read_fopen
	if ( ! $fh ) {
		$tkey   = 'blogpro_rl_' . md5( $key );
		$count  = (int) get_transient( $tkey );
		if ( $count >= $limit ) return false;
		set_transient( $tkey, $count + 1, $window );
		return true;
	}

	$allowed = false;
	$locked  = flock( $fh, LOCK_EX );
	if ( $locked ) {
		$raw  = stream_get_contents( $fh );
		$data = $raw ? json_decode( $raw, true ) : null;
		$now  = time();
		if ( ! is_array( $data ) || empty( $data['reset'] ) || (int) $data['reset'] <= $now ) {
			$data = array( 'count' => 0, 'reset' => $now + $window );
		}
		if ( (int) $data['count'] < $limit ) {
			$data['count'] = (int) $data['count'] + 1;
			$allowed       = true;
		}
		rewind( $fh );
		ftruncate( $fh, 0 );
		fwrite( $fh, wp_json_encode( $data ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		fflush( $fh );
		flock( $fh, LOCK_UN );
	}
	fclose( $fh );

	// Lock failure is vanishingly rare; fail open rather than dropping
	// legitimate contact submissions / analytics hits.
	return $locked ? $allowed : true;
}

/* ------------------------------------------------------------
 * Exclude WordPress core CSS on the front end.
 *
 * This theme is styled entirely with Tailwind (enqueued as the
 * blogpro-tailwind stylesheet), so core's stylesheets — the block
 * library, the per-block wp-block-* styles, and global styles —
 * only fight it. They are unlayered, which outranks Tailwind's
 * layered CSS at any specificity: core's table rules alone forced
 * border-collapse:collapse, .5em cell padding, and
 * overflow-wrap:anywhere on fixed-layout cells (words breaking
 * mid-character on mobile). Whatever core styled that post
 * content still needs is reimplemented in input.css (.entry-content
 * covers tables, embeds, galleries, columns, buttons, quotes…).
 *
 * Priority 100 so this runs after core enqueues the block assets
 * for the queried post (wp_enqueue_scripts, priority 10). Handles
 * are deregistered, not just dequeued, so a block style re-enqueued
 * during rendering cannot come back. Front end only — the editor
 * keeps its core CSS. The admin bar stylesheet is deliberately
 * kept: without it the logged-in admin bar renders unstyled.
 *
 * Global styles need the extra step below: core hooks
 * wp_enqueue_global_styles to wp_footer as well, and what it
 * enqueues there is captured and hoisted into <head>,
 * resurrecting the handle after the sweep above. Unhooking it at
 * init (before either action fires) ends that loop.
 * ------------------------------------------------------------ */
add_action(
	'init',
	static function () {
		remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
		remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	}
);
function blogpro_exclude_wp_css() {
	$explicit = array( 'global-styles', 'classic-theme-styles', 'wp-block-library', 'wp-block-library-theme', 'wp-img-auto-sizes-contain' );
	foreach ( $explicit as $handle ) {
		wp_dequeue_style( $handle );
		wp_deregister_style( $handle );
	}
	// Per-block wp-block-* styles are deliberately KEPT: they are tiny,
	// only load for blocks actually in use, and carry the per-block
	// utility styling (custom palette colors, font-size tokens,
	// is-style-* variants) that input.css does not fully re-implement.
	// Removing the aggregate handles above handles the core-CSS conflict;
	// sweeping every wp-block-* handle would break block pages that use
	// custom colors/fonts from the editor.
}
add_action( 'wp_enqueue_scripts', 'blogpro_exclude_wp_css', 100 );

/* Inline style.css (~1 KiB) directly into <head>. The Tailwind bundle
 * is enqueued as a real stylesheet in blogpro_assets() so it stays
 * cacheable across pages (see there). */
function blogpro_inline_styles() {
    $style_file = BLOGPRO_DIR . '/style.css';
    if ( file_exists( $style_file ) ) {
        $css = file_get_contents( $style_file );
        // Strip the file-header comment (not needed in inline output).
        $css = preg_replace( '/\/\*[\s\S]*?\*\//', '', $css, 1 );
        $css = trim( $css );
        if ( $css ) {
            echo '<style id="blogpro-style-inline">' . $css . "</style>\n";
        }
    }
}
add_action( 'wp_head', 'blogpro_inline_styles', 7 );


/* Add defer/async attributes generically for any future scripts flagged this way. */
function blogpro_script_attributes( $tag, $handle, $src ) {
    if ( wp_scripts()->get_data( $handle, 'defer' ) ) {
        $tag = str_replace( ' src', ' defer src', $tag );
    }
    if ( wp_scripts()->get_data( $handle, 'async' ) ) {
        $tag = str_replace( ' src', ' async src', $tag );
    }
    return $tag;
}
add_filter( 'script_loader_tag', 'blogpro_script_attributes', 10, 3 );

/* ---------------------------------------------------------------------
 * 4. Excerpt tuning
 * ------------------------------------------------------------------- */
add_filter( 'excerpt_length', function () { return 30; } );
add_filter( 'excerpt_more', function () { return '&hellip;'; } );

/* ---------------------------------------------------------------------
 * 5. Flush rewrite rules on activation/deactivation (needed for /sitemap.xml)
 * ------------------------------------------------------------------- */
function blogpro_activate() {
    blogpro_register_sitemap_rewrite();
    flush_rewrite_rules();
    blogpro_write_htaccess_rules();
}
add_action( 'after_switch_theme', 'blogpro_activate' );

function blogpro_deactivate() {
    flush_rewrite_rules();
    blogpro_remove_htaccess_rules();
}
add_action( 'switch_theme', 'blogpro_deactivate' );

// Disable block-based widget editor
add_filter( 'use_widgets_block_editor', '__return_false' );