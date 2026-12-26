<?php
/**
 * Progressive Web App (PWA) integration – manifest, service worker,
 * offline support, and install prompt. No external libraries.
 *
 * Serves /manifest.json and /sw.js via rewrite rules, enqueues
 * registration script, and provides theme-color meta.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Register rewrite rules for PWA assets.
 */
function blogpro_pwa_rewrite_rules() {
	add_rewrite_rule( '^manifest\.json$', 'index.php?blogpro_pwa_manifest=1', 'top' );
	add_rewrite_rule( '^sw\.js$', 'index.php?blogpro_pwa_sw=1', 'top' );
}
add_action( 'init', 'blogpro_pwa_rewrite_rules' );

/**
 * Add query vars for PWA handlers.
 */
add_filter( 'query_vars', function( $vars ) {
	$vars[] = 'blogpro_pwa_manifest';
	$vars[] = 'blogpro_pwa_sw';
	return $vars;
} );

/**
 * Serve manifest.json dynamically.
 */
function blogpro_pwa_serve_manifest() {
	if ( ! get_query_var( 'blogpro_pwa_manifest' ) ) return;

	header( 'Content-Type: application/json; charset=UTF-8' );
	header( 'Cache-Control: public, max-age=86400' );

	$site_name   = get_bloginfo( 'name' );
	$description = get_bloginfo( 'description' );
	$theme_color = get_theme_mod( 'pwa_theme_color', '#1a1a2e' );
	$bg_color    = get_theme_mod( 'pwa_background_color', '#ffffff' );
	$start_url   = home_url( '/' );
	$icon_192    = get_site_icon_url( 192 );
	$icon_512    = get_site_icon_url( 512 );

	// Fallback icons if no site icon.
	if ( ! $icon_192 ) {
		$icon_192 = get_template_directory_uri() . '/assets/images/icon.png';
		$icon_512 = get_template_directory_uri() . '/assets/images/icon.png';
	}

	$icon_ext   = strtolower( pathinfo( wp_parse_url( $icon_512, PHP_URL_PATH ) ?: '', PATHINFO_EXTENSION ) );
	$icon_types = array(
		'png'  => 'image/png',
		'jpg'  => 'image/jpeg',
		'jpeg' => 'image/jpeg',
		'svg'  => 'image/svg+xml',
		'webp' => 'image/webp',
	);
	$icon_type  = $icon_types[ $icon_ext ] ?? 'image/png';

	$manifest = array(
		'name'             => $site_name,
		'short_name'       => substr( $site_name, 0, 12 ),
		'description'      => $description,
		'start_url'        => $start_url,
		'display'          => 'standalone',
		'orientation'      => 'portrait',
		'theme_color'      => $theme_color,
		'background_color' => $bg_color,
		'icons'            => array(
			array(
				'src'   => $icon_192,
				'sizes' => '192x192',
				'type'  => $icon_type,
			),
			array(
				'src'   => $icon_512,
				'sizes' => '512x512',
				'type'  => $icon_type,
			),
		),
	);

	// Allow filtering.
	$manifest = apply_filters( 'blogpro_pwa_manifest', $manifest );

	echo wp_json_encode( $manifest );
	exit;
}
add_action( 'template_redirect', 'blogpro_pwa_serve_manifest', 1 );

/**
 * Serve sw.js — conservative runtime cache: navigations are
 * network-first (HTML always fresh, cache as offline fallback),
 * same-origin static assets are cache-first. Keyed by theme
 * version so updates roll the cache.
 */
function blogpro_pwa_serve_sw() {
	if ( ! get_query_var( 'blogpro_pwa_sw' ) ) return;

	header( 'Content-Type: application/javascript; charset=UTF-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'Service-Worker-Allowed: ' . ( wp_parse_url( home_url( '/' ), PHP_URL_PATH ) ?: '/' ) );

	$cache_name = 'blogpro-' . ( defined( 'BLOGPRO_VERSION' ) ? BLOGPRO_VERSION : '1' );
	// Static JS template with one interpolated cache name.
	echo "var CACHE_NAME = '" . esc_js( $cache_name ) . "';\n";
	?>
var STATIC_EXT = /\.(?:css|js|woff2?|png|jpe?g|webp|svg|gif|ico)$/i;
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) {
	e.waitUntil(
		caches.keys().then(function (keys) {
			return Promise.all(keys.map(function (k) { return k === CACHE_NAME ? null : caches.delete(k); }));
		}).then(function () { return self.clients.claim(); })
	);
});
self.addEventListener('fetch', function (e) {
	var req = e.request;
	if (req.method !== 'GET') return;
	var url;
	try { url = new URL(req.url); } catch (err) { return; }
	if (url.origin !== self.location.origin) return;
	if (url.pathname.indexOf('/wp-admin/') !== -1 || url.pathname.indexOf('/wp-json/') !== -1) return;
	if (req.mode === 'navigate') {
		e.respondWith(
			fetch(req).then(function (res) {
				var copy = res.clone();
				caches.open(CACHE_NAME).then(function (c) { c.put(req, copy); });
				return res;
			}).catch(function () { return caches.match(req); })
		);
		return;
	}
	if (STATIC_EXT.test(url.pathname)) {
		e.respondWith(
			caches.match(req).then(function (hit) {
				if (hit) return hit;
				return fetch(req).then(function (res) {
					var copy = res.clone();
					caches.open(CACHE_NAME).then(function (c) { c.put(req, copy); });
					return res;
				});
			})
		);
	}
});
<?php
	exit;
}
add_action( 'template_redirect', 'blogpro_pwa_serve_sw', 1 );

/** Register the service worker (front end only, secure contexts). */
function blogpro_pwa_register_sw() {
	if ( is_admin() ) return;
	echo '<script>if("serviceWorker" in navigator){window.addEventListener("load",function(){navigator.serviceWorker.register(' . wp_json_encode( esc_url_raw( home_url( '/sw.js' ) ) ) . ').catch(function(){});});}</script>' . "\n";
}
add_action( 'wp_footer', 'blogpro_pwa_register_sw', 50 );

/** Self-repair rewrite rules after upgrades (same pattern as sitemap). */
function blogpro_pwa_maybe_flush() {
	$rules = blogpro_rewrite_rules_cached();
	if ( ! is_array( $rules )
		|| ! isset( $rules['^manifest\.json$'] )
		|| ! isset( $rules['^sw\.js$'] )
	) {
		flush_rewrite_rules( false );
	}
}
add_action( 'wp_loaded', 'blogpro_pwa_maybe_flush' );

