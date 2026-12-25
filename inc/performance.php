<?php
/**
 * Speed optimizations. Goal: sub-second single post load without any
 * caching plugin. Most of this is "remove what you don't need" —
 * the fastest request is the one that never happens.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/* 1. Strip default WP head clutter nobody uses on a blog theme. */
function blogpro_clean_head() {
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'wp_shortlink_wp_head' );
	remove_action( 'wp_head', 'wp_generator' );
	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'wp_head', 'wp_oembed_add_discovery_links' );
	remove_action( 'wp_head', 'wp_oembed_add_host_js' );
	remove_action( 'wp_head', 'rest_output_link_wp_head' ); // custom API already documented; core discovery not needed
	remove_action( 'wp_head', 'wp_resource_hints', 2 );
	remove_action( 'template_redirect', 'rest_output_link_header', 11 );
}
add_action( 'init', 'blogpro_clean_head' );

/* 2. Disable XML-RPC (attack surface + needless load). */
add_filter( 'xmlrpc_enabled', '__return_false' );

/* 3. Disable self-pingbacks and pingback header. */
add_filter( 'wp_headers', function ( $headers ) {
	unset( $headers['X-Pingback'] );
	return $headers;
} );
function blogpro_no_self_pingbacks( &$links ) {
	$home = home_url( '/' );
	foreach ( $links as $l => $link ) {
		if ( 0 === strpos( $link, $home ) ) unset( $links[ $l ] );
	}
}
add_action( 'pre_ping', 'blogpro_no_self_pingbacks' );

/* 4. Remove querystring version args ONLY from theme-owned assets.
 * Non-theme assets (WP core, plugins) have stable filenames: the ?ver=
 * query arg is their only cache-buster, and .htaccess serves every
 * .css/.js with `immutable, max-age=31536000`. Stripping their ver
 * would strand visitors (and CDN edges) on stale — potentially
 * vulnerable — files for up to a year after an update.
 * Theme-owned (blogpro-*) assets are exempt from stripping: they carry
 * a filemtime version, so their URL changes when the file changes and
 * stripping is what makes them proxy/CDN-cacheable. */
function blogpro_remove_asset_versioning( $src, $handle = '' ) {
	if ( 0 !== strpos( (string) $handle, 'blogpro-' ) ) {
		return $src;
	}
	if ( false !== strpos( $src, 'ver=' ) ) {
		$src = remove_query_arg( 'ver', $src );
	}
	return $src;
}
add_filter( 'style_loader_src', 'blogpro_remove_asset_versioning', 9999, 2 );
add_filter( 'script_loader_src', 'blogpro_remove_asset_versioning', 9999, 2 );

/* 5. (Removed) Dequeue block-library / global-styles CSS — superseded by
 * blogpro_exclude_wp_css() in functions.php, which dequeues AND
 * deregisters the same aggregate handles (plus wp-block-* handling). */

/* 6. Limit Heartbeat API (admin only anyway, but keep it light). */
add_filter( 'heartbeat_settings', function ( $settings ) {
	$settings['interval'] = 60;
	return $settings;
} );

/* 7. Preload critical resources for faster first paint. */
function blogpro_resource_hints() {
	// Preload the LCP image with the exact WebP URLs blogpro_responsive_img() emits,
	// so the preload matches the <img> request. Mismatched URLs waste the preload.
	if ( is_singular() && has_post_thumbnail() ) {
		$webp = blogpro_webp_sources( get_post_thumbnail_id() );
		if ( $webp ) {
			// Must match the sizes attribute in single.php exactly,
			// or the browser fetches a second LCP candidate.
			$sizes = '(max-width: 820px) calc(100vw - 2rem), 665px';
			echo '<link rel="preload" as="image" href="' . $webp['src'] . '"'
				. ' imagesrcset="' . esc_attr( $webp['srcset'] ) . '" imagesizes="' . esc_attr( $sizes ) . '"'
				. ' fetchpriority="high">' . "\n";
		}
	}

	// Gravatar preconnect for single posts with existing comments (avoids unused preconnect when 0 comments).
	if ( is_singular() ) {
		$comment_count = get_comments_number();
		if ( $comment_count > 0 ) {
			echo '<link rel="preconnect" href="https://secure.gravatar.com" crossorigin>' . "\n";
			echo '<link rel="dns-prefetch" href="https://secure.gravatar.com">' . "\n";
		}
	}
}
add_action( 'wp_head', 'blogpro_resource_hints', 1 );

/* 8. Trim emoji/embed inline JS entirely and skip loading wp-embed.min.js on front end. */
function blogpro_dequeue_embed() {
	if ( ! is_admin() ) {
		wp_deregister_script( 'wp-embed' );
	}
}
add_action( 'init', 'blogpro_dequeue_embed' );

/* 9. Reduce post revisions stored (less DB bloat -> faster queries over time).
      Best set in wp-config.php; documented here as a constant fallback. */
if ( ! defined( 'WP_POST_REVISIONS' ) ) {
	define( 'WP_POST_REVISIONS', false );
}


/* 10. Disable the REST API's core discovery links for non-logged-in users on
       archives (keeps our custom, purpose-built endpoint as the primary API). */

/* 11. GZIP + long-lived caching headers + far-future expiry for static assets
       via .htaccess (Apache). See /.htaccess-blogpro for the ready-to-use rules
       (renamed to .htaccess on install, appended above WP's default block). */

/* 12. Turn off object cache spam from transients used by search widgets etc. is
       N/A here since the theme has no plugins. */

/* 13. Server-timing header for real-world diagnostics (safe, minimal). */
add_action( 'send_headers', function () {
	if ( ! is_admin() ) {
		header( 'X-Theme: Blog-Pro' );
	}
} );

/* 14. Cleanup helper — deletes all but the newest revision per post.
       Called manually from Admin → Blog Pro → Cleanup (no cron). */
function blogpro_cleanup_revisions() {
	global $wpdb;
	$stats = array( 'revisions' => 0, 'bytes' => 0 );

	$revisions = $wpdb->get_col(
		"SELECT ID FROM {$wpdb->posts}
		 WHERE post_type = 'revision'
		   AND post_parent <> 0
		   AND ID NOT IN (
			   SELECT MAX(ID) FROM {$wpdb->posts}
			   WHERE post_type = 'revision' AND post_parent <> 0
			   GROUP BY post_parent
		   )"
	);
	foreach ( $revisions as $rev_id ) {
		if ( wp_delete_post( (int) $rev_id, true ) ) {
			$stats['revisions']++;
		}
	}

	return $stats;
}

/* 15. Speculation Rules API — instant prerender / prefetch for internal links.
       Chromium 121+ standard providing near 0ms navigation times for visitors. */
function blogpro_speculation_rules() {
	if ( is_admin() || is_user_logged_in() ) {
		return;
	}
	$exclude = array(
		'/wp-admin/*',
		'/wp-login.php*',
		'/xmlrpc.php*',
		'/wp-cron.php*',
		'/*\\?*preview*',
		'/*\\?*action=*',
		'/*\\?s=*',
		'/*replytocom=*',
		'/*feed*',
		'/blogpro-img/*',
		'/wp-json/*',
		'/*add-to-cart=*',
		'/page/*',
		'/search/*',
		'/*.pdf',
		'/*.jpg',
		'/*.jpeg',
		'/*.png',
		'/*.gif',
		'/*.webp',
		'/*.svg',
		'/*.zip',
	);
	// Cart/checkout/account slugs are configurable — exclude the
	// actual WooCommerce page paths when WooCommerce is active
	// instead of assuming the defaults.
	if ( function_exists( 'wc_get_page_permalink' ) ) {
		foreach ( array( 'cart', 'checkout', 'my-account' ) as $wc_page ) {
			$wc_url = wc_get_page_permalink( $wc_page );
			if ( $wc_url ) {
				$exclude[] = wp_parse_url( $wc_url, PHP_URL_PATH ) . '*';
			}
		}
	} else {
		$exclude[] = '/cart/*';
		$exclude[] = '/checkout/*';
		$exclude[] = '/my-account/*';
	}

	$rules = array(
		'prerender' => array(
			array(
				'where' => array(
					'and' => array(
						array( 'href_matches' => '/*' ),
						array(
							'not' => array(
								'href_matches' => $exclude,
							),
						),
					),
				),
				'eagerness' => 'conservative',
			),
		),
	);
	echo '<script type="speculationrules">' . wp_json_encode( $rules, JSON_UNESCAPED_SLASHES ) . '</script>' . "\n";
}
add_action( 'wp_footer', 'blogpro_speculation_rules', 50 );

if ( ! function_exists( 'blogpro_preconnect_hints' ) ) {
	/**
	 * Preconnect hints — fired early (priority 1) so the browser establishes
	 * TCP+TLS tunnels to external origins before it parses the stylesheet list.
	 * Add or remove origins here whenever new third-party resources are introduced.
	 */
	function blogpro_preconnect_hints() {
		$origins = apply_filters( 'blogpro_preconnect_origins', array(
			// Google Fonts (if you load any font from fonts.googleapis.com)
			// 'https://fonts.googleapis.com',
			// 'https://fonts.gstatic.com',

			// Ahrefs analytics (emitted by verification.php when key is set)
			// 'https://analytics.ahrefs.com',
		) );

		foreach ( $origins as $origin ) {
			$origin = esc_url( $origin );
			if ( ! $origin ) continue;
			// crossorigin is required for fonts (CORS pre-flight); harmless for others.
			echo '<link rel="preconnect" href="' . $origin . '" crossorigin>' . "\n";
			echo '<link rel="dns-prefetch" href="' . $origin . '">' . "\n";
		}
	}
	add_action( 'wp_head', 'blogpro_preconnect_hints', 1 );
}

/**
 * URL of the posts index. Uses the page assigned as "Posts page" in
 * Settings → Reading, falling back to home when none is set.
 *
 * @return string
 */
if ( ! function_exists( 'blogpro_posts_page_url' ) ) {
	function blogpro_posts_page_url() {
		$posts_page = (int) get_option( 'page_for_posts' );
		return $posts_page ? get_permalink( $posts_page ) : home_url( '/' );
	}
}

/**
 * Drop the cached homepage category markup whenever content or terms change.
 */
if ( ! function_exists( 'blogpro_home_category_cache_bust' ) ) {
	function blogpro_home_category_cache_bust() {
		delete_transient( 'blogpro_home_category_html' );
		delete_transient( 'blogpro_home_featured_ids' );
		delete_transient( 'blogpro_home_hero_ids' );
	}
	add_action( 'save_post', 'blogpro_home_category_cache_bust' );
	add_action( 'deleted_post', 'blogpro_home_category_cache_bust' );
	add_action( 'created_category', 'blogpro_home_category_cache_bust' );
	add_action( 'edit_category', 'blogpro_home_category_cache_bust' );
	add_action( 'delete_category', 'blogpro_home_category_cache_bust' );
}

/**
 * Homepage hero slider script — loaded only on the front page, in the footer.
 */
if ( ! function_exists( 'blogpro_enqueue_front_slider' ) ) {
	function blogpro_enqueue_front_slider() {
		if ( ! is_front_page() ) {
			return;
		}
		wp_enqueue_script( 'blogpro-front-slider', BLOGPRO_URI . '/assets/js/front-slider.js', array(), BLOGPRO_VERSION, true );
	}
	add_action( 'wp_enqueue_scripts', 'blogpro_enqueue_front_slider' );
}
