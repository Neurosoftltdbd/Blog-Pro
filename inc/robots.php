<?php
/**
 * Dynamic robots.txt (virtual — no physical file needed, WP serves this
 * at /robots.txt automatically via the `do_robots` hook). Points crawlers
 * at the theme's sitemap and blocks non-content paths.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/**
 * Build the robots.txt content.
 *
 * @param string $output Core's default output.
 * @param bool   $public Whether the site is public.
 * @return string
 */
function blogpro_robots_txt( $output, $public ) {
	if ( '0' == $public ) {
		return "User-agent: *\nDisallow: /\n";
	}

	$lines   = array();
	$lines[] = 'User-agent: *';
	$lines[] = 'Allow: /';
	$lines[] = 'Disallow: /wp-admin/';
	// Search URLs are noindexed via page meta instead of being
	// robot-blocked: a blocked URL's noindex can never be read, so
	// linked search URLs could enter the index URL-only.
	$lines[] = 'Allow: /wp-admin/admin-ajax.php';
	$lines[] = '';
	// Explicit permission for AI answer engines. Being named (rather than
	// inheriting "User-agent: *") is a crawl-intent signal these bots read,
	// and it survives a future tightening of the global rules above.
	$ai_bots = apply_filters( 'blogpro_robots_ai_bots', array(
		'GPTBot',          // OpenAI training + ChatGPT browsing
		'OAI-SearchBot',   // ChatGPT Search
		'ChatGPT-User',    // in-product URL fetches
		'ClaudeBot',       // Anthropic training crawler
		'Claude-User',     // Claude browsing fetches
		'PerplexityBot',
		'Google-Extended', // Gemini / AI Overviews (training only; Googlebot covers indexing)
		'DuckAssistBot',
		'Applebot-Extended',
		'cohere-ai',
		'MistralAI',
	) );
	foreach ( $ai_bots as $bot ) {
		$lines[] = 'User-agent: ' . $bot;
		$lines[] = 'Allow: /';
		// Named groups do not inherit the '*' group's rules, so the
		// wp-admin block must be repeated here.
		$lines[] = 'Disallow: /wp-admin/';
		$lines[] = 'Allow: /wp-admin/admin-ajax.php';
		$lines[] = '';
	}

	// Crawl-delay for aggressive SEO/audit bots that ignore request-rate
	// signals. A 10-second delay keeps server load manageable without
	// blocking them from indexing the site entirely.
	$slow_bots = apply_filters( 'blogpro_robots_slow_bots', array(
		'Bytespider',
		'SemrushBot',
		'AhrefsBot',
		'MJ12bot',
		'DotBot',
		'BLEXBot',
	) );
	foreach ( $slow_bots as $bot ) {
		$lines[] = 'User-agent: ' . $bot;
		$lines[] = 'Allow: /';
		$lines[] = 'Disallow: /wp-admin/';
		$lines[] = 'Allow: /wp-admin/admin-ajax.php';
		$lines[] = 'Crawl-delay: 10';
		$lines[] = '';
	}

	// No "LLMs:" directive here: it is not a recognised robots.txt directive
	// and Google Search Console / PageSpeed flags it as malformed. llms.txt is
	// discovered via <link rel="llms-txt"> and the Link header (seo-meta.php).
	$lines[] = 'Sitemap: ' . home_url( '/sitemap.xml' );

	return implode( "\n", $lines ) . "\n";
}
add_filter( 'robots_txt', 'blogpro_robots_txt', 10, 2 );

/**
 * Serve robots.txt for subdirectory installs.
 *
 * WP core only registers the /robots.txt rewrite rule when the site is
 * installed at the ROOT path (class-wp-rewrite.php: "robots.txt -- only if
 * installed at the root"), so subdirectory installs 404 on /robots.txt.
 * We register our own rewrite rule + query var, and serve the content with
 * proper text/plain + caching headers when the query var is set.
 */
function blogpro_robots_query_var( $vars ) {
	$vars[] = 'blogpro_robots';
	return $vars;
}
add_filter( 'query_vars', 'blogpro_robots_query_var' );

function blogpro_robots_rewrite_rule() {
	add_rewrite_rule( '^robots\.txt$', 'index.php?blogpro_robots=1', 'top' );
}
add_action( 'init', 'blogpro_robots_rewrite_rule' );

function blogpro_serve_robots( $wp ) {
	if ( empty( $wp->query_vars['blogpro_robots'] ) ) {
		return;
	}
	// If a physical robots.txt exists in the site root, let it serve (do not
	// override user-authored content) — LiteSpeed/Nginx may also map it.
	if ( file_exists( ABSPATH . 'robots.txt' ) ) {
		return;
	}

	// Build output defensively: a fatal inside any plugin's robots_txt filter
	// would 500 the request for crawlers (cached browser copies still 200,
	// hiding it). Fall back to a minimal valid file instead.
	$output = '';
	try {
		$output = (string) apply_filters( 'robots_txt', "User-agent: *\nDisallow: /", (bool) get_option( 'blog_public' ) );
	} catch ( \Throwable $e ) {
		$output = '';
	}
	if ( trim( $output ) === '' ) {
		$output = "User-agent: *\nDisallow: /wp-admin/\n";
	}

	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=3600' );
	echo $output; // phpcs:ignore WordPress.Security.EscapeOutput -- robots.txt output, escaped by design.
	exit;
}
add_action( 'parse_request', 'blogpro_serve_robots' );

/**
 * Flush rewrite rules once when the theme is switched/updated, so the
 * robots.txt rule exists without a manual Settings → Permalinks save.
 * Cheap guard: only flushes if the rule marker is missing.
 */
function blogpro_robots_maybe_flush() {
	$rules = get_option( 'rewrite_rules' );
	if ( ! is_array( $rules ) || ! isset( $rules['^robots\.txt$'] ) ) {
		flush_rewrite_rules( false );
	}
}
add_action( 'after_switch_theme', 'blogpro_robots_maybe_flush' );
// Same self-repair on ordinary requests so upgrades that never
// switch theme or save permalinks still register the rule.
add_action( 'wp_loaded', 'blogpro_robots_maybe_flush' );
