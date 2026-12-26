<?php
/**
 * Dynamic robots.txt — WP core serves this at /robots.txt via the
 * `do_robots` hook + `robots_txt` filter. We add sitemap discovery,
 * block non-content paths, and name the AI/slow crawlers.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

/** User-agent groups: label => list of bot names. */
function blogpro_robots_groups() {
	return apply_filters( 'blogpro_robots_groups', array(
		'ai' => array(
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
		),
		'slow' => array(
			'Bytespider',
			'SemrushBot',
			'AhrefsBot',
			'MJ12bot',
			'DotBot',
			'BLEXBot',
		),
	) );
}

/**
 * Build the robots.txt content.
 *
 * @param string $output Core's default output.
 * @param bool   $public Whether the site is public.
 * @return string
 */
function blogpro_robots_txt( $output, $public ) {
	if ( ! $public ) {
		return "User-agent: *\nDisallow: /\n";
	}

	$groups = blogpro_robots_groups();
	$lines  = array(
		'User-agent: *',
		'Allow: /',
		'Disallow: /wp-admin/',
		// Search URLs are noindexed via page meta instead of being
		// robot-blocked: a blocked URL's noindex can never be read, so
		// linked search URLs could enter the index URL-only.
		'Allow: /wp-admin/admin-ajax.php',
		'',
	);

	// Named groups do NOT inherit the '*' group, so /wp-admin must be
	// repeated inside each. AI bots get plain allow; slow/aggressive
	// audit bots additionally get a crawl-delay.
	foreach ( $groups as $kind => $bots ) {
		foreach ( $bots as $bot ) {
			$lines[] = 'User-agent: ' . $bot;
			$lines[] = 'Allow: /';
			$lines[] = 'Disallow: /wp-admin/';
			$lines[] = 'Allow: /wp-admin/admin-ajax.php';
			if ( 'slow' === $kind ) {
				$lines[] = 'Crawl-delay: 10';
			}
			$lines[] = '';
		}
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
 * installed at the ROOT path, so subdirectory installs 404 on it. We
 * register our own rule and serve the same filtered content with proper
 * headers. A physical robots.txt in the site root always wins.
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
	// A physical robots.txt in the site root wins (user-authored content).
	if ( file_exists( ABSPATH . 'robots.txt' ) ) {
		return;
	}

	// Build defensively: a fatal inside any plugin's robots_txt filter would
	// 500 the request for crawlers. Fall back to a minimal valid file.
	try {
		$output = (string) apply_filters( 'robots_txt', "User-agent: *\nDisallow: /", (bool) get_option( 'blog_public' ) );
	} catch ( \Throwable $e ) {
		$output = '';
	}
	if ( '' === trim( $output ) ) {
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
 * Flush rewrite rules once so the subdirectory robots.txt rule exists
 * without a manual Settings → Permalinks save. Only fires when the rule
 * marker is missing.
 */
function blogpro_robots_maybe_flush() {
	$rules = blogpro_rewrite_rules_cached();
	if ( ! is_array( $rules ) || ! isset( $rules['^robots\.txt$'] ) ) {
		flush_rewrite_rules( false );
	}
}
add_action( 'after_switch_theme', 'blogpro_robots_maybe_flush' );
// Self-repair on ordinary requests so upgrades that never switch theme
// or save permalinks still register the rule.
add_action( 'wp_loaded', 'blogpro_robots_maybe_flush' );
