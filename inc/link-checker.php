<?php
/**
 * Link Checker — audits internal and external links across published posts
 * and pages for broken targets, redirects, malformed/empty hrefs, mixed-content
 * HTTP URLs, leaked localhost/dev URLs, broken fragment anchors, and missing
 * link text.
 *
 * Results are stored with autoload=false and surfaced under:
 *   Blog Pro → Link Checker
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BLOGPRO_LC_REPORT_OPTION',  'blogpro_link_checker_report' );
define( 'BLOGPRO_LC_IGNORED_OPTION', 'blogpro_link_checker_ignored' );

/* ---------------------------------------------------------------------
 * 1. Dashboard Submenu (Blog Pro → Link Checker)
 * ------------------------------------------------------------------- */

function blogpro_link_checker_menu() {
	add_submenu_page(
		'blogpro-dashboard',
		__( 'Link Checker', 'blog-pro' ),
		__( 'Link Checker', 'blog-pro' ),
		'manage_options',
		'blogpro-link-checker',
		'blogpro_render_link_checker_page'
	);
}
add_action( 'admin_menu', 'blogpro_link_checker_menu', 1000 );

/* ---------------------------------------------------------------------
 * 2. Storage Helpers
 * ------------------------------------------------------------------- */

function blogpro_lc_get_report() {
	$default = array(
		'scanned_at'   => 0,
		'posts_count'  => 0,
		'links'        => array(), // list of link occurrence arrays
		'url_cache'    => array(), // url => check result array
		'pending_urls' => array(), // unique URLs waiting for HTTP check
	);
	$stored = get_option( BLOGPRO_LC_REPORT_OPTION, array() );
	if ( ! is_array( $stored ) ) {
		return $default;
	}
	return wp_parse_args( $stored, $default );
}

function blogpro_lc_save_report( $report ) {
	update_option( BLOGPRO_LC_REPORT_OPTION, $report, false );
}

function blogpro_lc_get_ignored() {
	$ignored = get_option( BLOGPRO_LC_IGNORED_OPTION, array() );
	return is_array( $ignored ) ? $ignored : array();
}

function blogpro_lc_post_types() {
	$types = apply_filters( 'blogpro_link_checker_post_types', array( 'post', 'page' ) );
	return array_values( array_filter( (array) $types, 'post_type_exists' ) );
}

/* ---------------------------------------------------------------------
 * 3. URL Classification & Link Extraction
 * ------------------------------------------------------------------- */

/**
 * Normalize a host string (strip port and leading www.) for internal comparison.
 *
 * @param string $host
 * @return string
 */
function blogpro_lc_norm_host( $host ) {
	$host = strtolower( trim( (string) $host ) );
	if ( 0 === strpos( $host, 'www.' ) ) {
		$host = substr( $host, 4 );
	}
	return $host;
}

/**
 * Resolve a raw href against a base post URL.
 *
 * @param string $href
 * @param string $base_url
 * @return string
 */
function blogpro_lc_resolve_url( $href, $base_url ) {
	$href = trim( html_entity_decode( (string) $href, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $href ) {
		return '';
	}
	if ( preg_match( '#^https?://#i', $href ) ) {
		return $href;
	}
	if ( 0 === strpos( $href, '//' ) ) {
		$scheme = wp_parse_url( home_url(), PHP_URL_SCHEME ) ?: 'https';
		return $scheme . ':' . $href;
	}
	if ( '#' === $href[0] ) {
		$base_no_frag = strtok( $base_url, '#' );
		return $base_no_frag . $href;
	}
	if ( '?' === $href[0] ) {
		$base_no_query = strtok( strtok( $base_url, '#' ), '?' );
		return $base_no_query . $href;
	}

	$home_parts = wp_parse_url( home_url( '/' ) );
	$origin     = ( $home_parts['scheme'] ?? 'https' ) . '://' . ( $home_parts['host'] ?? '' );
	if ( ! empty( $home_parts['port'] ) ) {
		$origin .= ':' . (int) $home_parts['port'];
	}

	if ( '/' === $href[0] ) {
		return $origin . $href;
	}

	// Relative path (e.g. "guide/" or "../other/"): resolve against base path.
	$base_parts = wp_parse_url( $base_url );
	$base_path  = isset( $base_parts['path'] ) ? $base_parts['path'] : '/';
	$dir        = preg_replace( '#/[^/]*$#', '/', $base_path );
	$combined   = $dir . $href;

	$segments = array();
	foreach ( explode( '/', $combined ) as $seg ) {
		if ( '' === $seg || '.' === $seg ) {
			continue;
		}
		if ( '..' === $seg ) {
			array_pop( $segments );
		} else {
			$segments[] = $seg;
		}
	}

	return $origin . '/' . implode( '/', $segments );
}

/**
 * Determine whether a resolved URL belongs to this WordPress site.
 *
 * @param string $url
 * @return bool
 */
function blogpro_lc_is_internal_url( $url ) {
	$site_host = blogpro_lc_norm_host( wp_parse_url( home_url(), PHP_URL_HOST ) );
	$url_host  = blogpro_lc_norm_host( wp_parse_url( $url, PHP_URL_HOST ) );
	if ( '' === $url_host ) {
		return true;
	}
	return $url_host === $site_host;
}

/**
 * Collect valid anchor IDs present in a post's content / theme blocks.
 *
 * @param int    $post_id
 * @param string $content
 * @return array<string, true>
 */
function blogpro_lc_post_anchor_ids( $post_id, $content ) {
	$ids = array(
		'main'          => true,
		'comments'      => true,
		'respond'       => true,
		'key-takeaways' => true,
		'sources'       => true,
	);
	if ( preg_match_all( '/\bid\s*=\s*(["\'])([^"\']+)\1/i', (string) $content, $m ) ) {
		foreach ( $m[2] as $id ) {
			$ids[ $id ] = true;
		}
	}
	if ( function_exists( 'blogpro_toc_headings' ) ) {
		foreach ( blogpro_toc_headings( $post_id ) as $head ) {
			if ( ! empty( $head['id'] ) ) {
				$ids[ $head['id'] ] = true;
			}
		}
	}
	return $ids;
}

/**
 * Extract links from a post's content and theme Sources metabox.
 *
 * @param WP_Post $post
 * @return array<int, array>
 */
function blogpro_lc_extract_post_links( $post ) {
	$post_id   = (int) $post->ID;
	$permalink = get_permalink( $post_id );
	$content   = (string) $post->post_content;
	$anchors   = blogpro_lc_post_anchor_ids( $post_id, $content );
	$site_host = blogpro_lc_norm_host( wp_parse_url( home_url(), PHP_URL_HOST ) );
	$site_ssl  = is_ssl() || 0 === stripos( home_url(), 'https://' );
	$is_local_site = in_array( $site_host, array( 'localhost', '127.0.0.1', '::1' ), true )
		|| (bool) preg_match( '/\.(local|test|localhost)$/i', $site_host );

	$raw_links = array();

	if ( preg_match_all( '/<a\b([^>]*)>(.*?)<\/a>/is', $content, $matches, PREG_SET_ORDER ) ) {
		foreach ( $matches as $m ) {
			$attrs = $m[1];
			$inner = $m[2];
			$href  = '';
			if ( preg_match( '/\bhref\s*=\s*(["\'])(.*?)\1/is', $attrs, $hm ) ) {
				$href = trim( $hm[2] );
			} elseif ( preg_match( '/\bhref\s*=\s*([^\s>]+)/is', $attrs, $hm ) ) {
				$href = trim( $hm[1] );
			}

			$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( html_entity_decode( $inner, ENT_QUOTES, 'UTF-8' ) ) ) );
			if ( '' === $text && preg_match( '/\balt\s*=\s*(["\'])([^"\']+)\1/i', $inner, $am ) ) {
				$text = '[' . trim( $am[2] ) . ']';
			}
			if ( '' === $text && preg_match( '/\baria-label\s*=\s*(["\'])([^"\']+)\1/i', $attrs, $al ) ) {
				$text = '[' . trim( $al[2] ) . ']';
			}

			$raw_links[] = array(
				'href'   => $href,
				'text'   => $text,
				'attrs'  => $attrs,
				'source' => 'content',
			);
		}
	}

	if ( function_exists( 'blogpro_sources_for_post' ) ) {
		foreach ( blogpro_sources_for_post( $post_id ) as $src ) {
			$raw_links[] = array(
				'href'   => $src['url'],
				'text'   => $src['label'],
				'attrs'  => '',
				'source' => 'sources',
			);
		}
	}

	$extracted = array();
	foreach ( $raw_links as $item ) {
		$raw_href = trim( html_entity_decode( (string) $item['href'], ENT_QUOTES, 'UTF-8' ) );

		// Skip valid non-HTTP action links.
		if ( preg_match( '/^(mailto:|tel:|sms:)/i', $raw_href ) ) {
			continue;
		}

		$base = array(
			'post_id'     => $post_id,
			'post_title'  => get_the_title( $post_id ) ?: __( '(Untitled)', 'blog-pro' ),
			'post_type'   => $post->post_type,
			'source'      => $item['source'],
			'raw_href'    => $raw_href,
			'url'         => $raw_href,
			'anchor_text' => $item['text'],
			'scope'       => 'internal',
			'status'      => 'pending', // ok | broken | redirect | warning | pending
			'http_code'   => 0,
			'issue'       => '',
			'final_url'   => '',
			'warnings'    => array(),
		);

		// Static issue: empty or placeholder "#" or javascript: link.
		if ( '' === $raw_href || '#' === $raw_href ) {
			$base['status'] = 'broken';
			$base['issue']  = '' === $raw_href ? __( 'Empty href attribute', 'blog-pro' ) : __( 'Placeholder "#" link', 'blog-pro' );
			$extracted[]    = $base;
			continue;
		}
		if ( 0 === stripos( $raw_href, 'javascript:' ) ) {
			$base['status'] = 'warning';
			$base['issue']  = __( 'JavaScript pseudo-URL in link', 'blog-pro' );
			$extracted[]    = $base;
			continue;
		}
		if ( preg_match( '/\s/', $raw_href ) ) {
			$base['status'] = 'broken';
			$base['issue']  = __( 'Malformed URL (contains whitespace)', 'blog-pro' );
			$extracted[]    = $base;
			continue;
		}

		$resolved    = blogpro_lc_resolve_url( $raw_href, $permalink );
		$base['url'] = $resolved;
		$parts       = wp_parse_url( $resolved );

		if ( ! $parts || empty( $parts['scheme'] ) || empty( $parts['host'] ) || ! in_array( strtolower( $parts['scheme'] ), array( 'http', 'https' ), true ) ) {
			$base['status'] = 'broken';
			$base['issue']  = __( 'Invalid or unsupported URL scheme', 'blog-pro' );
			$extracted[]    = $base;
			continue;
		}

		$is_internal   = blogpro_lc_is_internal_url( $resolved );
		$base['scope'] = $is_internal ? 'internal' : 'external';
		$link_host     = blogpro_lc_norm_host( $parts['host'] );

		// Static warnings (still run live status check unless fatal).
		if ( $site_ssl && 'http' === strtolower( $parts['scheme'] ) ) {
			$base['warnings'][] = __( 'Insecure http:// URL on HTTPS site', 'blog-pro' );
		}
		if ( ! $is_local_site && ( in_array( $link_host, array( 'localhost', '127.0.0.1', '::1' ), true ) || preg_match( '/\.(local|test|localhost)$/i', $link_host ) ) ) {
			$base['status'] = 'broken';
			$base['issue']  = __( 'Local/development URL leaked into live content', 'blog-pro' );
			$extracted[]    = $base;
			continue;
		}
		if ( '' === $item['text'] ) {
			$base['warnings'][] = __( 'Missing anchor text / accessible label', 'blog-pro' );
		}

		// Same-page fragment check.
		if ( '#' === $raw_href[0] ) {
			$frag = ltrim( $raw_href, '#' );
			if ( '' !== $frag && ! isset( $anchors[ $frag ] ) ) {
				$base['status'] = 'warning';
				$base['issue']  = sprintf( __( 'Anchor "#%s" not found in post headings/IDs', 'blog-pro' ), $frag );
			} else {
				$base['status']    = ! empty( $base['warnings'] ) ? 'warning' : 'ok';
				$base['http_code'] = 200;
				$base['issue']     = $base['warnings'] ? implode( '; ', $base['warnings'] ) : '';
			}
			$extracted[] = $base;
			continue;
		}

		// Fast internal resolution inside WordPress before any HTTP loopback.
		if ( $is_internal ) {
			$fast = blogpro_lc_check_internal_fast( $resolved, $post_id );
			if ( null !== $fast ) {
				$base['status']    = $fast['status'];
				$base['http_code'] = $fast['http_code'];
				$base['final_url'] = $fast['final_url'];
				$base['issue']     = $fast['issue'];
				if ( 'ok' === $base['status'] && ! empty( $base['warnings'] ) ) {
					$base['status'] = 'warning';
					$base['issue']  = implode( '; ', $base['warnings'] );
				} elseif ( ! empty( $base['warnings'] ) && $base['issue'] ) {
					$base['issue'] .= '; ' . implode( '; ', $base['warnings'] );
				}
				$extracted[] = $base;
				continue;
			}
		}

		$extracted[] = $base;
	}

	return $extracted;
}

/* ---------------------------------------------------------------------
 * 4. Internal Fast-Path & Live HTTP Verification
 * ------------------------------------------------------------------- */

/**
 * Resolve internal WordPress links (posts, pages, uploads, homepage, terms)
 * without HTTP loopback overhead. Returns null when HTTP check is needed.
 *
 * @param string $url
 * @param int    $source_post_id
 * @return array|null
 */
function blogpro_lc_check_internal_fast( $url, $source_post_id = 0 ) {
	$url_no_frag = strtok( $url, '#' );
	$clean_url   = strtok( $url_no_frag, '?' );
	$home        = trailingslashit( home_url( '/' ) );

	if ( trailingslashit( $clean_url ) === $home ) {
		return array( 'status' => 'ok', 'http_code' => 200, 'final_url' => '', 'issue' => '' );
	}

	// Media / upload file check directly on disk.
	$uploads = wp_upload_dir();
	if ( ! empty( $uploads['baseurl'] ) && ! empty( $uploads['basedir'] ) ) {
		$baseurl_path = (string) wp_parse_url( $uploads['baseurl'], PHP_URL_PATH );
		$url_path     = (string) wp_parse_url( $clean_url, PHP_URL_PATH );
		if ( '' !== $baseurl_path && 0 === strpos( $url_path, $baseurl_path ) ) {
			$rel  = rawurldecode( substr( $url_path, strlen( $baseurl_path ) ) );
			$file = wp_normalize_path( $uploads['basedir'] . $rel );
			// Containment: resolve ".." segments and require the result to
			// stay inside uploads/ — otherwise an author-crafted href like
			// /uploads/../../wp-config.php turns this admin scan into a
			// file-existence oracle for arbitrary paths.
			$real_base = realpath( wp_normalize_path( $uploads['basedir'] ) );
			$real_file = $real_base ? realpath( $file ) : false;
			if ( $real_file && 0 === strpos( wp_normalize_path( $real_file ), wp_normalize_path( $real_base ) ) ) {
				return array( 'status' => 'ok', 'http_code' => 200, 'final_url' => '', 'issue' => '' );
			}
			return array(
				'status'    => 'broken',
				'http_code' => 404,
				'final_url' => '',
				'issue'     => __( 'Uploaded file not found on disk (404)', 'blog-pro' ),
			);
		}
	}

	// Post / Page permalink resolution (keep query string for ?p=123 plain permalinks).
	$target_id = url_to_postid( $url_no_frag );
	if ( $target_id > 0 ) {
		$target_status = get_post_status( $target_id );
		if ( 'publish' !== $target_status ) {
			return array(
				'status'    => 'broken',
				'http_code' => 404,
				'final_url' => '',
				'issue'     => sprintf( __( 'Target post #%d is %s (not published)', 'blog-pro' ), $target_id, $target_status ?: 'missing' ),
			);
		}

		// Fragment check on target post if URL includes #anchor.
		$frag = (string) wp_parse_url( $url, PHP_URL_FRAGMENT );
		if ( '' !== $frag ) {
			$target_post = get_post( $target_id );
			$anchors     = $target_post ? blogpro_lc_post_anchor_ids( $target_id, (string) $target_post->post_content ) : array();
			if ( ! isset( $anchors[ $frag ] ) ) {
				return array(
					'status'    => 'warning',
					'http_code' => 200,
					'final_url' => '',
					'issue'     => sprintf( __( 'Target post exists, but anchor "#%s" was not found', 'blog-pro' ), $frag ),
				);
			}
		}

		$canonical = get_permalink( $target_id );
		if ( $canonical && trailingslashit( strtok( $canonical, '?' ) ) !== trailingslashit( $clean_url ) ) {
			return array(
				'status'    => 'redirect',
				'http_code' => 301,
				'final_url' => $canonical,
				'issue'     => __( 'Internal URL redirects to canonical permalink', 'blog-pro' ),
			);
		}

		if ( $source_post_id && $target_id === (int) $source_post_id && '' === $frag ) {
			return array(
				'status'    => 'warning',
				'http_code' => 200,
				'final_url' => '',
				'issue'     => __( 'Self-referencing link to current post', 'blog-pro' ),
			);
		}

		return array( 'status' => 'ok', 'http_code' => 200, 'final_url' => '', 'issue' => '' );
	}

	return null;
}

/**
 * Perform a live HTTP check (HEAD with GET fallback, manual redirect trace).
 *
 * @param string $url
 * @return array{status: string, http_code: int, final_url: string, issue: string, checked_at: int}
 */
function blogpro_lc_check_url_http( $url ) {
	$check_target = strtok( $url, '#' );
	if ( ! preg_match( '#^https?://#i', $check_target ) ) {
		return array(
			'status'     => 'broken',
			'http_code'  => 0,
			'final_url'  => '',
			'issue'      => __( 'Invalid HTTP URL', 'blog-pro' ),
			'checked_at' => time(),
		);
	}

	$is_internal = blogpro_lc_is_internal_url( $check_target );
	$site_host   = blogpro_lc_norm_host( wp_parse_url( home_url(), PHP_URL_HOST ) );
	// Only a genuinely local/dev install (localhost / .local / .test) may
	// probe its own host with the non-safe transports. On any real site,
	// every hop — including same-hostname hops, which could resolve to
	// loopback/private IPs behind a reverse proxy — goes through the
	// wp_safe_remote_* variants so redirects cannot bounce the checker
	// into the private/reserved network (SSRF via author-controlled URLs).
	$is_local_site = in_array( $site_host, array( 'localhost', '127.0.0.1', '::1' ), true )
		|| (bool) preg_match( '/\.(local|test|localhost)$/i', $site_host );
	$base_args   = array(
		'timeout'     => $is_internal ? 4 : 6,
		'redirection' => 0,
		'sslverify'   => $is_local_site ? (bool) apply_filters( 'https_local_ssl_verify', false ) : true,
		'user-agent'  => 'BlogProLinkChecker/1.0 (+' . home_url( '/' ) . ')',
	);

	$current       = $check_target;
	$first_code    = 0;
	$hops          = 0;
	$max_hops      = 5;
	$final_code    = 0;
	$error_message = '';

	while ( $hops <= $max_hops ) {
		// Per-hop transport: only a local/dev install uses the regular
		// API (its own host may be loopback). Every other deployment
		// uses the safe variants on every hop so redirects cannot bounce
		// the checker into the private/reserved network (SSRF).
		$hop_args     = $base_args;
		$hop_args['timeout']   = $is_internal ? 4 : 6;

		$res  = $is_local_site ? wp_remote_head( $current, $hop_args ) : wp_safe_remote_head( $current, $hop_args );
		$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );

		// Many CDNs/servers block HEAD (400/403/405/501) or fail TLS handshake differently; verify with lightweight GET.
		if ( is_wp_error( $res ) || in_array( $code, array( 400, 403, 405, 501 ), true ) || 0 === $code ) {
			$get_args    = $hop_args;
			$get_args['limit_response_size'] = 32768;
			$res  = $is_local_site ? wp_remote_get( $current, $get_args ) : wp_safe_remote_get( $current, $get_args );
			$code = is_wp_error( $res ) ? 0 : (int) wp_remote_retrieve_response_code( $res );
		}

		if ( is_wp_error( $res ) ) {
			$error_message = $res->get_error_message();
			break;
		}

		if ( 0 === $first_code ) {
			$first_code = $code;
		}
		$final_code = $code;

		if ( $code >= 300 && $code < 400 ) {
			$loc = wp_remote_retrieve_header( $res, 'location' );
			if ( is_array( $loc ) ) {
				$loc = reset( $loc );
			}
			if ( ! $loc ) {
				break;
			}
			$next = blogpro_lc_resolve_url( (string) $loc, $current );
			if ( ! preg_match( '#^https?://#i', $next ) || $next === $current ) {
				break;
			}
			$current = $next;
			$hops++;
			continue;
		}

		break;
	}

	if ( '' !== $error_message ) {
		return array(
			'status'     => 'broken',
			'http_code'  => 0,
			'final_url'  => '',
			'issue'      => sprintf( __( 'Connection error: %s', 'blog-pro' ), $error_message ),
			'checked_at' => time(),
		);
	}

	if ( $hops > $max_hops ) {
		return array(
			'status'     => 'broken',
			'http_code'  => $final_code,
			'final_url'  => $current,
			'issue'      => __( 'Too many redirects (> 5 hops)', 'blog-pro' ),
			'checked_at' => time(),
		);
	}

	if ( $final_code >= 400 || 0 === $final_code ) {
		$status = in_array( $final_code, array( 401, 403, 429 ), true ) ? 'warning' : 'broken';
		$label  = ( 403 === $final_code || 401 === $final_code )
			? sprintf( __( 'HTTP %d (blocked / bot-protected — verify manually)', 'blog-pro' ), $final_code )
			: ( 429 === $final_code
				? __( 'HTTP 429 (rate limited by target server)', 'blog-pro' )
				: sprintf( __( 'HTTP %d error', 'blog-pro' ), $final_code ) );

		return array(
			'status'     => $status,
			'http_code'  => $final_code,
			'final_url'  => $current !== $check_target ? $current : '',
			'issue'      => $label,
			'checked_at' => time(),
		);
	}

	if ( $hops > 0 && $first_code >= 300 && $first_code < 400 ) {
		return array(
			'status'     => 'redirect',
			'http_code'  => $first_code,
			'final_url'  => $current,
			'issue'      => sprintf( __( 'Redirects (HTTP %1$d → %2$d)', 'blog-pro' ), $first_code, $final_code ),
			'checked_at' => time(),
		);
	}

	return array(
		'status'     => 'ok',
		'http_code'  => $final_code,
		'final_url'  => '',
		'issue'      => '',
		'checked_at' => time(),
	);
}

/**
 * Merge a URL HTTP result into all matching link occurrences in $links.
 *
 * @param array  $links
 * @param string $url
 * @param array  $res
 * @return array
 */
function blogpro_lc_apply_url_result( $links, $url, $res ) {
	foreach ( $links as $i => $row ) {
		if ( $row['url'] !== $url || 'pending' !== $row['status'] ) {
			continue;
		}
		$row['status']    = $res['status'];
		$row['http_code'] = $res['http_code'];
		$row['final_url'] = $res['final_url'];
		$row['issue']     = $res['issue'];

		if ( ! empty( $row['warnings'] ) ) {
			if ( 'ok' === $row['status'] ) {
				$row['status'] = 'warning';
				$row['issue']  = implode( '; ', $row['warnings'] );
			} elseif ( $row['issue'] ) {
				$row['issue'] .= '; ' . implode( '; ', $row['warnings'] );
			}
		}
		$links[ $i ] = $row;
	}
	return $links;
}

/* ---------------------------------------------------------------------
 * 5. AJAX Batch Scan + Single Re-Check + Ignore + CSV Export
 * ------------------------------------------------------------------- */

function blogpro_lc_ajax_guard() {
	check_ajax_referer( 'blogpro_link_checker', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( __( 'Permission denied.', 'blog-pro' ), 403 );
	}
}

function blogpro_lc_ajax_start() {
	blogpro_lc_ajax_guard();

	// Cursor pagination: return one bounded chunk of IDs at a time
	// instead of every published ID in a single response. The JS
	// interleaves fetch/scan and the report resets only on chunk 0.
	$offset = isset( $_POST['offset'] ) ? absint( $_POST['offset'] ) : 0;
	$chunk  = 250;
	$query  = new WP_Query( array(
		'post_type'      => blogpro_lc_post_types(),
		'post_status'    => 'publish',
		'posts_per_page' => $chunk,
		'offset'         => $offset,
		'fields'         => 'ids',
		'orderby'        => 'ID',
		'order'          => 'ASC',
	) );
	$ids   = array_map( 'intval', $query->posts );
	$total = (int) $query->found_posts;

	if ( 0 === $offset ) {
		blogpro_lc_save_report( array(
			'scanned_at'   => time(),
			'posts_count'  => $total,
			'links'        => array(),
			'url_cache'    => array(),
			'pending_urls' => array(),
		) );
	}

	wp_send_json_success( array(
		'post_ids'    => $ids,
		'posts_count' => $total,
		'next_offset' => $offset + count( $ids ),
		'done'        => ( $offset + count( $ids ) ) >= $total,
	) );
}
add_action( 'wp_ajax_blogpro_lc_start', 'blogpro_lc_ajax_start' );

function blogpro_lc_ajax_scan_posts() {
	blogpro_lc_ajax_guard();

	$raw_ids = isset( $_POST['post_ids'] ) ? json_decode( wp_unslash( $_POST['post_ids'] ), true ) : array(); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
	if ( ! is_array( $raw_ids ) ) {
		wp_send_json_error( __( 'Invalid post batch.', 'blog-pro' ) );
	}
	$batch_ids = array_slice( array_filter( array_map( 'absint', $raw_ids ) ), 0, 25 );
	$report    = blogpro_lc_get_report();
	$pending   = array_flip( $report['pending_urls'] );

	if ( $batch_ids ) {
		$posts = get_posts( array(
			'post_type'      => blogpro_lc_post_types(),
			'post_status'    => 'publish',
			'post__in'       => $batch_ids,
			'posts_per_page' => count( $batch_ids ),
			'no_found_rows'  => true,
		) );
		foreach ( $posts as $post ) {
			foreach ( blogpro_lc_extract_post_links( $post ) as $link ) {
				if ( 'pending' === $link['status'] ) {
					$pending[ $link['url'] ] = true;
				}
				$report['links'][] = $link;
			}
		}
	}

	$report['pending_urls'] = array_keys( $pending );
	blogpro_lc_save_report( $report );

	wp_send_json_success( array(
		'extracted_links' => count( $report['links'] ),
		'pending_urls'    => count( $report['pending_urls'] ),
	) );
}
add_action( 'wp_ajax_blogpro_lc_scan_posts', 'blogpro_lc_ajax_scan_posts' );

function blogpro_lc_ajax_check_urls() {
	blogpro_lc_ajax_guard();

	$report = blogpro_lc_get_report();
	$batch  = array_splice( $report['pending_urls'], 0, 5 );

	// Time budget: stop after ~8s and hand the unchecked remainder
	// back to the pending queue instead of risking a PHP timeout.
	$started = microtime( true );
	$checked = 0;
	foreach ( $batch as $url ) {
		if ( $checked > 0 && ( microtime( true ) - $started ) > 8 ) {
			break;
		}
		if ( isset( $report['url_cache'][ $url ] ) ) {
			$res = $report['url_cache'][ $url ];
		} else {
			$res = blogpro_lc_check_url_http( $url );
			$report['url_cache'][ $url ] = $res;
		}
		$report['links'] = blogpro_lc_apply_url_result( $report['links'], $url, $res );
		$checked++;
	}
	if ( $checked < count( $batch ) ) {
		$report['pending_urls'] = array_merge( array_slice( $batch, $checked ), $report['pending_urls'] );
	}

	$report['scanned_at'] = time();
	blogpro_lc_save_report( $report );

	wp_send_json_success( array(
		'checked'   => $checked,
		'remaining' => count( $report['pending_urls'] ),
	) );
}
add_action( 'wp_ajax_blogpro_lc_check_urls', 'blogpro_lc_ajax_check_urls' );

function blogpro_lc_ajax_recheck_url() {
	blogpro_lc_ajax_guard();

	$url = isset( $_POST['url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['url'] ) ) ) : '';
	if ( '' === $url || ! preg_match( '#^https?://#i', $url ) ) {
		wp_send_json_error( __( 'Invalid URL.', 'blog-pro' ) );
	}

	$report = blogpro_lc_get_report();
	$res    = blogpro_lc_is_internal_url( $url ) ? blogpro_lc_check_internal_fast( $url ) : null;
	if ( null === $res ) {
		$res = blogpro_lc_check_url_http( $url );
	}
	$report['url_cache'][ $url ] = $res;

	foreach ( $report['links'] as $i => $row ) {
		if ( $row['url'] !== $url ) {
			continue;
		}
		$row['status']    = $res['status'];
		$row['http_code'] = $res['http_code'];
		$row['final_url'] = $res['final_url'];
		$row['issue']     = $res['issue'];
		if ( ! empty( $row['warnings'] ) ) {
			if ( 'ok' === $row['status'] ) {
				$row['status'] = 'warning';
				$row['issue']  = implode( '; ', $row['warnings'] );
			} elseif ( $row['issue'] ) {
				$row['issue'] .= '; ' . implode( '; ', $row['warnings'] );
			}
		}
		$report['links'][ $i ] = $row;
	}

	blogpro_lc_save_report( $report );
	wp_send_json_success( $res );
}
add_action( 'wp_ajax_blogpro_lc_recheck_url', 'blogpro_lc_ajax_recheck_url' );

function blogpro_lc_ajax_toggle_ignore() {
	blogpro_lc_ajax_guard();

	$url    = isset( $_POST['url'] ) ? trim( sanitize_text_field( wp_unslash( $_POST['url'] ) ) ) : '';
	$ignore = ! empty( $_POST['ignore'] );
	if ( '' === $url ) {
		wp_send_json_error( __( 'Missing URL.', 'blog-pro' ) );
	}

	$ignored = blogpro_lc_get_ignored();
	if ( $ignore ) {
		$ignored[ $url ] = time();
	} else {
		unset( $ignored[ $url ] );
	}
	update_option( BLOGPRO_LC_IGNORED_OPTION, $ignored, false );

	wp_send_json_success( array( 'ignored' => $ignore ) );
}
add_action( 'wp_ajax_blogpro_lc_toggle_ignore', 'blogpro_lc_ajax_toggle_ignore' );

function blogpro_lc_handle_csv_export() {
	if ( ! isset( $_GET['page'], $_GET['blogpro_lc_export'] ) || 'blogpro-link-checker' !== sanitize_key( $_GET['page'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Permission denied.', 'blog-pro' ) );
	}
	check_admin_referer( 'blogpro_lc_export' );

	$report  = blogpro_lc_get_report();
	$ignored = blogpro_lc_get_ignored();

	header( 'Content-Type: text/csv; charset=utf-8' );
	header( 'Content-Disposition: attachment; filename="blogpro-link-report-' . gmdate( 'Y-m-d' ) . '.csv"' );

	$out = fopen( 'php://output', 'w' );
	fputcsv( $out, array( 'Post ID', 'Post Title', 'Scope', 'Source', 'Status', 'HTTP Code', 'URL', 'Anchor Text', 'Issue', 'Redirect Target' ) );
	foreach ( $report['links'] as $row ) {
		if ( isset( $ignored[ $row['url'] ] ) ) {
			continue;
		}
		fputcsv( $out, array_map( 'blogpro_csv_safe', array(
			$row['post_id'],
			$row['post_title'],
			$row['scope'],
			$row['source'],
			$row['status'],
			$row['http_code'],
			$row['url'],
			$row['anchor_text'],
			$row['issue'],
			$row['final_url'],
		) ) );
	}
	fclose( $out );
	exit;
}
add_action( 'admin_init', 'blogpro_lc_handle_csv_export' );

/* ---------------------------------------------------------------------
 * 6. Dashboard Page Renderer
 * ------------------------------------------------------------------- */

function blogpro_lc_summary( $links, $ignored ) {
	$sum = array(
		'total'    => 0,
		'internal' => 0,
		'external' => 0,
		'ok'       => 0,
		'broken'   => 0,
		'redirect' => 0,
		'warning'  => 0,
		'pending'  => 0,
		'ignored'  => 0,
	);
	foreach ( $links as $row ) {
		$sum['total']++;
		if ( 'internal' === $row['scope'] ) {
			$sum['internal']++;
		} else {
			$sum['external']++;
		}
		if ( isset( $ignored[ $row['url'] ] ) ) {
			$sum['ignored']++;
			continue;
		}
		$st = $row['status'];
		if ( isset( $sum[ $st ] ) ) {
			$sum[ $st ]++;
		}
	}
	$sum['issues'] = $sum['broken'] + $sum['redirect'] + $sum['warning'];
	return $sum;
}

function blogpro_render_link_checker_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'blog-pro' ) );
	}

	$report  = blogpro_lc_get_report();
	$ignored = blogpro_lc_get_ignored();
	$links   = $report['links'];
	$sum     = blogpro_lc_summary( $links, $ignored );

	$filter = isset( $_GET['filter'] ) ? sanitize_key( $_GET['filter'] ) : 'issues';
	$scope  = isset( $_GET['scope'] ) ? sanitize_key( $_GET['scope'] ) : 'all';
	$search = isset( $_GET['s'] ) ? trim( sanitize_text_field( wp_unslash( $_GET['s'] ) ) ) : '';
	$paged  = max( 1, isset( $_GET['paged'] ) ? absint( $_GET['paged'] ) : 1 );
	$per_page = 40;

	$filtered = array();
	foreach ( $links as $row ) {
		$is_ignored = isset( $ignored[ $row['url'] ] );
		if ( 'ignored' === $filter ) {
			if ( ! $is_ignored ) continue;
		} elseif ( $is_ignored ) {
			continue;
		} elseif ( 'issues' === $filter ) {
			if ( ! in_array( $row['status'], array( 'broken', 'redirect', 'warning' ), true ) ) continue;
		} elseif ( 'all' !== $filter ) {
			if ( $row['status'] !== $filter ) continue;
		}

		if ( 'internal' === $scope && 'internal' !== $row['scope'] ) continue;
		if ( 'external' === $scope && 'external' !== $row['scope'] ) continue;

		if ( '' !== $search ) {
			$hay = strtolower( $row['url'] . ' ' . $row['post_title'] . ' ' . $row['anchor_text'] . ' ' . $row['issue'] );
			if ( false === strpos( $hay, strtolower( $search ) ) ) continue;
		}
		$filtered[] = $row;
	}

	// Sort broken first, then redirects, then warnings, then ok.
	$rank = array( 'broken' => 0, 'redirect' => 1, 'warning' => 2, 'pending' => 3, 'ok' => 4 );
	usort( $filtered, function ( $a, $b ) use ( $rank ) {
		$ra = $rank[ $a['status'] ] ?? 5;
		$rb = $rank[ $b['status'] ] ?? 5;
		return $ra !== $rb ? ( $ra <=> $rb ) : ( $b['post_id'] <=> $a['post_id'] );
	} );

	$total_filtered = count( $filtered );
	$total_pages    = max( 1, (int) ceil( $total_filtered / $per_page ) );
	$paged          = min( $paged, $total_pages );
	$rows           = array_slice( $filtered, ( $paged - 1 ) * $per_page, $per_page );
	$nonce          = wp_create_nonce( 'blogpro_link_checker' );
	$base_url       = admin_url( 'admin.php?page=blogpro-link-checker' );
	?>
	<style>
	.bplc-wrap{ max-width:1180px; }
	.bplc-stats{ display:grid; grid-template-columns:repeat(auto-fit,minmax(140px,1fr)); gap:12px; margin:16px 0; }
	.bplc-stat{ background:#fff; border:1px solid #dcdcde; border-radius:8px; padding:12px 14px; }
	.bplc-stat .v{ font-size:24px; font-weight:700; line-height:1.2; }
	.bplc-stat .k{ font-size:12px; color:#646970; margin-top:3px; }
	.bplc-stat.is-bad .v{ color:#d63638; }
	.bplc-stat.is-warn .v{ color:#c77700; }
	.bplc-stat.is-ok .v{ color:#008a20; }
	.bplc-toolbar{ display:flex; flex-wrap:wrap; align-items:center; justify-content:space-between; gap:12px; margin:14px 0; }
	.bplc-progress{ display:none; max-width:600px; margin:12px 0; background:#fff; border:1px solid #dcdcde; border-radius:8px; padding:12px 14px; }
	.bplc-bar-bg{ background:#e5e5e5; border-radius:6px; height:12px; overflow:hidden; }
	.bplc-bar{ background:#2271b1; height:100%; width:0%; transition:width .2s; }
	.bplc-card{ background:#fff; border:1px solid #dcdcde; border-radius:8px; overflow:hidden; margin-top:12px; }
	.bplc-table{ width:100%; border-collapse:collapse; }
	.bplc-table th, .bplc-table td{ text-align:left; padding:10px 12px; border-bottom:1px solid #f0f0f1; font-size:13px; vertical-align:top; }
	.bplc-table th{ background:#f6f7f7; font-weight:600; }
	.bplc-table tr:hover td{ background:#f9f9fb; }
	.bplc-badge{ display:inline-block; font-size:11px; font-weight:600; text-transform:uppercase; padding:2px 7px; border-radius:4px; color:#fff; }
	.bplc-badge.broken{ background:#d63638; }
	.bplc-badge.redirect{ background:#2271b1; }
	.bplc-badge.warning{ background:#c77700; }
	.bplc-badge.ok{ background:#008a20; }
	.bplc-badge.pending{ background:#646970; }
	.bplc-scope{ display:inline-block; font-size:11px; font-weight:600; padding:2px 6px; border-radius:4px; background:#f0f0f1; color:#3c434a; }
	.bplc-scope.external{ background:#ede9fe; color:#5b21b6; }
	.bplc-scope.internal{ background:#e0f2fe; color:#0369a1; }
	.bplc-url{ word-break:break-all; font-family:ui-monospace,SFMono-Regular,Consolas,monospace; font-size:12px; }
	.bplc-sub{ font-size:12px; color:#646970; margin-top:3px; }
	.bplc-actions{ display:flex; gap:8px; flex-wrap:wrap; margin-top:4px; }
	</style>

	<div class="wrap bplc-wrap">
		<h1><?php esc_html_e( 'Link Checker', 'blog-pro' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Scans all published posts and pages for broken internal/external links, redirect chains, insecure HTTP URLs, localhost leaks, broken anchors, and missing link labels.', 'blog-pro' ); ?>
			<?php if ( $report['scanned_at'] ) : ?>
				<strong><?php printf( esc_html__( 'Last scan: %s ago.', 'blog-pro' ), esc_html( human_time_diff( (int) $report['scanned_at'], time() ) ) ); ?></strong>
			<?php endif; ?>
		</p>

		<div class="bplc-stats">
			<div class="bplc-stat"><div class="v"><?php echo (int) $sum['total']; ?></div><div class="k"><?php esc_html_e( 'Total links', 'blog-pro' ); ?> (<?php echo (int) $sum['internal']; ?> <?php esc_html_e( 'in', 'blog-pro' ); ?> / <?php echo (int) $sum['external']; ?> <?php esc_html_e( 'out', 'blog-pro' ); ?>)</div></div>
			<div class="bplc-stat is-bad"><div class="v"><?php echo (int) $sum['broken']; ?></div><div class="k"><?php esc_html_e( 'Broken', 'blog-pro' ); ?></div></div>
			<div class="bplc-stat"><div class="v"><?php echo (int) $sum['redirect']; ?></div><div class="k"><?php esc_html_e( 'Redirects', 'blog-pro' ); ?></div></div>
			<div class="bplc-stat is-warn"><div class="v"><?php echo (int) $sum['warning']; ?></div><div class="k"><?php esc_html_e( 'Warnings', 'blog-pro' ); ?></div></div>
			<div class="bplc-stat is-ok"><div class="v"><?php echo (int) $sum['ok']; ?></div><div class="k"><?php esc_html_e( 'Healthy', 'blog-pro' ); ?></div></div>
			<div class="bplc-stat"><div class="v"><?php echo (int) $report['posts_count']; ?></div><div class="k"><?php esc_html_e( 'Posts / pages audited', 'blog-pro' ); ?></div></div>
		</div>

		<div class="bplc-toolbar">
			<div style="display:flex;gap:8px;flex-wrap:wrap;align-items:center;">
				<button type="button" id="bplc-start-scan" class="button button-primary">
					<?php echo $report['scanned_at'] ? esc_html__( 'Run Full Link Scan', 'blog-pro' ) : esc_html__( 'Start Link Scan', 'blog-pro' ); ?>
				</button>
				<?php if ( ! empty( $links ) ) : ?>
					<a class="button" href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'blogpro_lc_export', '1', $base_url ), 'blogpro_lc_export' ) ); ?>">
						<?php esc_html_e( 'Export CSV', 'blog-pro' ); ?>
					</a>
				<?php endif; ?>
			</div>

			<form method="get" action="<?php echo esc_url( admin_url( 'admin.php' ) ); ?>" style="display:flex;gap:6px;align-items:center;">
				<input type="hidden" name="page" value="blogpro-link-checker">
				<input type="hidden" name="filter" value="<?php echo esc_attr( $filter ); ?>">
				<select name="scope" onchange="this.form.submit()">
					<option value="all" <?php selected( $scope, 'all' ); ?>><?php esc_html_e( 'Internal & External', 'blog-pro' ); ?></option>
					<option value="internal" <?php selected( $scope, 'internal' ); ?>><?php esc_html_e( 'Internal only', 'blog-pro' ); ?></option>
					<option value="external" <?php selected( $scope, 'external' ); ?>><?php esc_html_e( 'External only', 'blog-pro' ); ?></option>
				</select>
				<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Filter URL, post, issue…', 'blog-pro' ); ?>" class="regular-text" style="width:220px;">
				<button type="submit" class="button"><?php esc_html_e( 'Filter', 'blog-pro' ); ?></button>
			</form>
		</div>

		<div id="bplc-progress" class="bplc-progress">
			<div class="bplc-bar-bg"><div id="bplc-bar" class="bplc-bar"></div></div>
			<p id="bplc-status" style="margin:8px 0 0;font-size:13px;"></p>
		</div>

		<ul class="subsubsub">
			<?php
			$tabs = array(
				'issues'   => sprintf( __( 'All Issues (%d)', 'blog-pro' ), $sum['issues'] ),
				'broken'   => sprintf( __( 'Broken (%d)', 'blog-pro' ), $sum['broken'] ),
				'redirect' => sprintf( __( 'Redirects (%d)', 'blog-pro' ), $sum['redirect'] ),
				'warning'  => sprintf( __( 'Warnings (%d)', 'blog-pro' ), $sum['warning'] ),
				'ok'       => sprintf( __( 'Healthy (%d)', 'blog-pro' ), $sum['ok'] ),
				'all'      => sprintf( __( 'All Active (%d)', 'blog-pro' ), $sum['total'] - $sum['ignored'] ),
				'ignored'  => sprintf( __( 'Ignored (%d)', 'blog-pro' ), $sum['ignored'] ),
			);
			$tab_keys = array_keys( $tabs );
			$last_key = end( $tab_keys );
			foreach ( $tabs as $k => $label ) :
				$url = add_query_arg( array( 'filter' => $k, 'scope' => $scope, 's' => $search ), $base_url );
				?>
				<li>
					<a href="<?php echo esc_url( $url ); ?>" class="<?php echo $filter === $k ? 'current' : ''; ?>"><?php echo esc_html( $label ); ?></a><?php echo $k !== $last_key ? ' |' : ''; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<div class="clear"></div>

		<div class="bplc-card">
			<table class="bplc-table">
				<thead>
					<tr>
						<th style="width:110px;"><?php esc_html_e( 'Status', 'blog-pro' ); ?></th>
						<th><?php esc_html_e( 'Target URL & Issue', 'blog-pro' ); ?></th>
						<th style="width:180px;"><?php esc_html_e( 'Anchor Text', 'blog-pro' ); ?></th>
						<th style="width:240px;"><?php esc_html_e( 'Found In', 'blog-pro' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $links ) ) : ?>
						<tr><td colspan="4"><?php esc_html_e( 'No scan results yet. Click "Start Link Scan" above to analyze internal and external links.', 'blog-pro' ); ?></td></tr>
					<?php elseif ( empty( $rows ) ) : ?>
						<tr><td colspan="4"><?php esc_html_e( 'No links match the selected filter.', 'blog-pro' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $rows as $row ) :
							$is_ignored = isset( $ignored[ $row['url'] ] );
							?>
							<tr data-url="<?php echo esc_attr( $row['url'] ); ?>">
								<td>
									<span class="bplc-badge <?php echo esc_attr( $row['status'] ); ?>">
										<?php echo esc_html( $row['status'] ); ?>
										<?php if ( $row['http_code'] ) : ?>
											(<?php echo (int) $row['http_code']; ?>)
										<?php endif; ?>
									</span>
									<div style="margin-top:5px;">
										<span class="bplc-scope <?php echo esc_attr( $row['scope'] ); ?>"><?php echo esc_html( $row['scope'] ); ?></span>
									</div>
								</td>
								<td>
									<div class="bplc-url">
										<?php if ( preg_match( '#^https?://#i', $row['url'] ) ) : ?>
											<a href="<?php echo esc_url( $row['url'] ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $row['url'] ); ?></a>
										<?php else : ?>
											<?php echo esc_html( $row['raw_href'] ?: '(empty)' ); ?>
										<?php endif; ?>
									</div>
									<?php if ( $row['issue'] ) : ?>
										<div class="bplc-sub"><strong><?php echo esc_html( $row['issue'] ); ?></strong></div>
									<?php endif; ?>
									<?php if ( $row['final_url'] ) : ?>
										<div class="bplc-sub">&rarr; <span class="bplc-url"><?php echo esc_html( $row['final_url'] ); ?></span></div>
									<?php endif; ?>
									<div class="bplc-actions">
										<?php if ( preg_match( '#^https?://#i', $row['url'] ) ) : ?>
											<button type="button" class="button-link bplc-recheck" data-url="<?php echo esc_attr( $row['url'] ); ?>"><?php esc_html_e( 'Re-check', 'blog-pro' ); ?></button>
											<span>|</span>
										<?php endif; ?>
										<button type="button" class="button-link bplc-ignore" data-url="<?php echo esc_attr( $row['url'] ); ?>" data-ignore="<?php echo $is_ignored ? '0' : '1'; ?>">
											<?php echo $is_ignored ? esc_html__( 'Unignore', 'blog-pro' ) : esc_html__( 'Ignore URL', 'blog-pro' ); ?>
										</button>
									</div>
								</td>
								<td>
									<?php echo $row['anchor_text'] ? esc_html( $row['anchor_text'] ) : '<em style="color:#b32d2e;">' . esc_html__( '(no text)', 'blog-pro' ) . '</em>'; ?>
									<div class="bplc-sub"><?php echo 'sources' === $row['source'] ? esc_html__( 'Sources metabox', 'blog-pro' ) : esc_html__( 'Post content', 'blog-pro' ); ?></div>
								</td>
								<td>
									<a href="<?php echo esc_url( get_edit_post_link( $row['post_id'] ) ?: '#' ); ?>"><strong><?php echo esc_html( $row['post_title'] ); ?></strong></a>
									<div class="bplc-sub">
										<a href="<?php echo esc_url( get_edit_post_link( $row['post_id'] ) ?: '#' ); ?>"><?php esc_html_e( 'Edit', 'blog-pro' ); ?></a> |
										<a href="<?php echo esc_url( get_permalink( $row['post_id'] ) ); ?>" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'View', 'blog-pro' ); ?></a>
									</div>
								</td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>

		<?php if ( $total_pages > 1 ) : ?>
			<div class="tablenav">
				<div class="tablenav-pages">
					<?php
					echo wp_kses_post( paginate_links( array(
						'base'    => add_query_arg( array( 'filter' => $filter, 'scope' => $scope, 's' => $search, 'paged' => '%#%' ), $base_url ),
						'format'  => '',
						'current' => $paged,
						'total'   => $total_pages,
					) ) );
					?>
				</div>
			</div>
		<?php endif; ?>
	</div>

	<script>
	(function () {
		var ajaxUrl  = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		var nonce    = <?php echo wp_json_encode( $nonce ); ?>;
		var startBtn = document.getElementById('bplc-start-scan');
		var progWrap = document.getElementById('bplc-progress');
		var progBar  = document.getElementById('bplc-bar');
		var statusEl = document.getElementById('bplc-status');
		var running  = false;

		function postAjax(action, extra) {
			var body = new URLSearchParams();
			body.set('action', action);
			body.set('nonce', nonce);
			if (extra) {
				Object.keys(extra).forEach(function (k) { body.set(k, extra[k]); });
			}
			return fetch(ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body })
				.then(function (r) { return r.json(); })
				.then(function (j) {
					if (!j || !j.success) {
						throw new Error((j && j.data) ? j.data : 'Request failed');
					}
					return j.data;
				});
		}

		if (startBtn) {
			startBtn.addEventListener('click', function () {
				if (running) return;
				running = true;
				startBtn.disabled = true;
				progWrap.style.display = 'block';
				progBar.style.width = '5%';
				statusEl.textContent = <?php echo wp_json_encode( __( 'Collecting published posts & pages…', 'blog-pro' ) ); ?>;

				var totalPosts = 0;
				var scannedPosts = 0;
				var totalPendingUrls = 0;
				var startOffset = 0;
				var scanDone = false;

				function fetchNextIdChunk() {
					return postAjax('blogpro_lc_start', { offset: startOffset }).then(function (data) {
						totalPosts = data.posts_count || 0;
						startOffset = data.next_offset || startOffset;
						scanDone = !!data.done;
						if (!totalPosts) {
							statusEl.textContent = <?php echo wp_json_encode( __( 'No published posts or pages found.', 'blog-pro' ) ); ?>;
							running = false;
							startBtn.disabled = false;
							return null;
						}
						return scanIds(data.post_ids || []);
					});
				}

				function scanIds(ids) {
					if (!ids.length) {
						return scanDone ? checkNextUrlBatch() : fetchNextIdChunk();
					}
					var batch = ids.splice(0, 20);
					return postAjax('blogpro_lc_scan_posts', { post_ids: JSON.stringify(batch) }).then(function (data) {
						scannedPosts += batch.length;
						totalPendingUrls = data.pending_urls || 0;
						var pct = Math.min(45, Math.round((scannedPosts / Math.max(1, totalPosts)) * 45));
						progBar.style.width = pct + '%';
						statusEl.textContent = 'Extracted links from ' + scannedPosts + ' / ' + totalPosts + ' posts (' + data.extracted_links + ' links found)…';
						return scanIds(ids);
					});
				}

				fetchNextIdChunk().catch(function (err) {
					statusEl.textContent = 'Error: ' + err.message;
					running = false;
					startBtn.disabled = false;
				});

				function checkNextUrlBatch() {
					if (!totalPendingUrls) {
						progBar.style.width = '100%';
						statusEl.textContent = <?php echo wp_json_encode( __( 'Scan complete! Reloading report…', 'blog-pro' ) ); ?>;
						window.location.reload();
						return;
					}
					return postAjax('blogpro_lc_check_urls').then(function (data) {
						var rem = data.remaining || 0;
						var done = Math.max(0, totalPendingUrls - rem);
						var pct = 45 + Math.round((done / totalPendingUrls) * 55);
						progBar.style.width = Math.min(99, pct) + '%';
						statusEl.textContent = 'Verifying external/live URLs: ' + done + ' / ' + totalPendingUrls + ' checked…';
						if (rem > 0) {
							return checkNextUrlBatch();
						}
						progBar.style.width = '100%';
						statusEl.textContent = <?php echo wp_json_encode( __( 'Scan complete! Reloading report…', 'blog-pro' ) ); ?>;
						window.location.reload();
					});
				}
			});
		}

		document.querySelectorAll('.bplc-recheck').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var url = btn.getAttribute('data-url');
				btn.disabled = true;
				btn.textContent = <?php echo wp_json_encode( __( 'Checking…', 'blog-pro' ) ); ?>;
				postAjax('blogpro_lc_recheck_url', { url: url }).then(function () {
					window.location.reload();
				}).catch(function (err) {
					btn.disabled = false;
					btn.textContent = <?php echo wp_json_encode( __( 'Re-check', 'blog-pro' ) ); ?>;
					alert(err.message);
				});
			});
		});

		document.querySelectorAll('.bplc-ignore').forEach(function (btn) {
			btn.addEventListener('click', function () {
				var url = btn.getAttribute('data-url');
				var ig  = btn.getAttribute('data-ignore');
				btn.disabled = true;
				postAjax('blogpro_lc_toggle_ignore', { url: url, ignore: ig }).then(function () {
					window.location.reload();
				}).catch(function (err) {
					btn.disabled = false;
					alert(err.message);
				});
			});
		});
	})();
	</script>
	<?php
}
