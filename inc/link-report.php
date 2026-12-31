<?php
/**
 * Site-wide Internal Link Report.
 *
 * The per-post SEO checker scores one article; this screen answers the
 * catalogue-level questions that matter for crawling/indexing at scale:
 *   - Orphan posts/pages (no incoming internal links from content or menus)
 *   - Posts with too few outgoing internal links
 *   - Old, deep posts with almost no incoming links
 *   - Broken internal links (reuses the Link Checker's HTTP-verified report)
 *   - Repetitive / generic anchor text
 *
 * The graph is built in small AJAX batches (keyset pagination) so a
 * 1,000+ post catalogue never runs one giant request. Intermediate state
 * lives in a short-lived transient; the finished report is one autoload=no
 * option. All actions are administrator-only and nonce-protected.
 *
 * @package BlogPro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BLOGPRO_LR_OPTION', 'blogpro_link_report_v1' );
define( 'BLOGPRO_LR_SCAN_TRANSIENT', 'blogpro_lr_scan' );
define( 'BLOGPRO_LR_URLMAP_TRANSIENT', 'blogpro_lr_urlmap' );
define( 'BLOGPRO_LR_BATCH', 40 );

/* ---------------------------------------------------------------------
 * Menu
 * ------------------------------------------------------------------- */

/**
 * Register the Link Report submenu.
 */
function blogpro_lr_menu() {
	add_submenu_page(
		'blogpro-dashboard',
		__( 'Link Report', 'blog-pro' ),
		__( 'Link Report', 'blog-pro' ),
		'manage_options',
		'blogpro-link-report',
		'blogpro_render_link_report_page'
	);
}
add_action( 'admin_menu', 'blogpro_lr_menu', 1001 );

/* ---------------------------------------------------------------------
 * Storage / state
 * ------------------------------------------------------------------- */

/**
 * Stored report (empty array when no scan has finished).
 *
 * @return array
 */
function blogpro_lr_get_report() {
	$report = get_option( BLOGPRO_LR_OPTION, array() );
	return is_array( $report ) ? $report : array();
}

/**
 * Fresh scanner state.
 *
 * @param int $total Total published posts+pages to scan.
 * @return array
 */
function blogpro_lr_fresh_state( $total = 0 ) {
	if ( ! $total ) {
		$counts = wp_count_posts( 'post' );
		$pages  = wp_count_posts( 'page' );
		$total  = (int) $counts->publish + (int) $pages->publish;
	}

	return array(
		'running'   => 1,
		'started'   => time(),
		'last_id'   => 0,
		'scanned'   => 0,
		'total'     => (int) $total,
		'incoming'  => array(), // target_id => array(source_id => 1)
		'outgoing'  => array(), // source_id => array(target_id => 1)
		'meta'      => array(), // id => array(title,type,date)
		'anchors'   => array(), // hash => array(anchor,target,count)
		'generic'   => array(), // anchor => count
	);
}

/* ---------------------------------------------------------------------
 * URL → post ID map
 * ------------------------------------------------------------------- */

/**
 * Normalize a URL path for map lookups (strip trailing slash + fragment).
 *
 * @param string $path Raw path.
 * @return string
 */
function blogpro_lr_normalize_path( $path ) {
	$path = (string) $path;
	$path = strtok( $path, '?' );
	$path = rtrim( $path, '/' );
	return $path;
}

/**
 * Build a path/query map of every published post/page to its ID.
 *
 * One pass with primed caches; cached in a transient for the scan window.
 *
 * @return array
 */
function blogpro_lr_build_url_map() {
	$types = array_values( array_filter( (array) blogpro_indexable_post_types(), 'post_type_exists' ) );
	if ( empty( $types ) ) {
		$types = array( 'post', 'page' );
	}

	$ids = get_posts(
		array(
			'post_type'        => $types,
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);

	if ( $ids ) {
		_prime_post_caches( $ids, false, false );
	}

	$map       = array();
	$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home_base = $home_path && '/' !== $home_path ? rtrim( $home_path, '/' ) : '';

	foreach ( $ids as $id ) {
		$permalink = get_permalink( $id );
		$path      = (string) wp_parse_url( $permalink, PHP_URL_PATH );
		if ( '' !== $path ) {
			$norm = blogpro_lr_normalize_path( $path );
			$map[ $norm ] = $id;
			// Subdirectory installs: also key the path relative to home.
			if ( $home_base && 0 === strpos( $norm, $home_base ) ) {
				$relative = substr( $norm, strlen( $home_base ) );
				$map[ '' === $relative ? '/' : $relative ] = $id;
			}
		}
		$map[ 'p:' . $id ] = $id;
	}

	set_transient( BLOGPRO_LR_URLMAP_TRANSIENT, $map, HOUR_IN_SECONDS );
	return $map;
}

/**
 * Resolve an internal href to a published post/page ID.
 *
 * @param string $href Raw href.
 * @param array  $map  URL map.
 * @return int 0 when it does not resolve to a content post.
 */
function blogpro_lr_resolve_target( $href, $map ) {
	$href = trim( html_entity_decode( (string) $href, ENT_QUOTES, 'UTF-8' ) );
	if ( '' === $href || '#' === $href ) {
		return 0;
	}

	// Query-string forms (?p=123, ?page_id=123, ?attachment_id=123).
	if ( preg_match( '/[?&](?:p|page_id|attachment_id)=(\d+)/', $href, $qm ) ) {
		$id = (int) $qm[1];
		return isset( $map[ 'p:' . $id ] ) ? $id : 0;
	}

	$home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$host      = strtolower( (string) wp_parse_url( $href, PHP_URL_HOST ) );

	if ( $host && $host !== $home_host && preg_replace( '/^www\./', '', $host ) !== preg_replace( '/^www\./', '', $home_host ) ) {
		return 0; // external
	}

	// Root-relative or path-relative URL.
	if ( ! $host ) {
		$absolute = home_url( '/' ) . ltrim( $href, '/' );
	} else {
		$absolute = $href;
	}

	$path = (string) wp_parse_url( $absolute, PHP_URL_PATH );
	$norm = blogpro_lr_normalize_path( $path );

	if ( isset( $map[ $norm ] ) ) {
		return (int) $map[ $norm ];
	}

	// Subdirectory home: strip the base and retry.
	$home_path = (string) wp_parse_url( home_url( '/' ), PHP_URL_PATH );
	$home_base = $home_path && '/' !== $home_path ? rtrim( $home_path, '/' ) : '';
	if ( $home_base && 0 === strpos( $norm, $home_base ) ) {
		$relative = substr( $norm, strlen( $home_base ) );
		$relative = '' === $relative ? '/' : $relative;
		if ( isset( $map[ $relative ] ) ) {
			return (int) $map[ $relative ];
		}
	}

	// Rewrite-aware fallback (returns 0 for archives/categories).
	$resolved = url_to_postid( $absolute );
	if ( $resolved && isset( $map[ 'p:' . $resolved ] ) ) {
		return (int) $resolved;
	}

	return 0;
}

/* ---------------------------------------------------------------------
 * Batch scanner
 * ------------------------------------------------------------------- */

/**
 * Extract anchors from raw post content.
 *
 * @param string $content Raw post_content.
 * @return array[] Each item: array( 'href' => string, 'text' => string ).
 */
function blogpro_lr_extract_anchors( $content ) {
	$out = array();
	if ( false === stripos( $content, '<a ' ) && false === stripos( $content, '<a>' ) ) {
		return $out;
	}

	if ( ! preg_match_all( '~<a\b([^>]*)>(.*?)</a>~is', $content, $matches, PREG_SET_ORDER ) ) {
		return $out;
	}

	foreach ( $matches as $m ) {
		$attrs = $m[1];
		$inner = $m[2];

		if ( ! preg_match( '~\bhref\s*=\s*(?:"([^"]*)"|\'([^\']*)\'|([^\s>]+))~i', $attrs, $hm ) ) {
			continue;
		}
		$href = isset( $hm[1] ) && '' !== $hm[1] ? $hm[1] : ( isset( $hm[2] ) && '' !== $hm[2] ? $hm[2] : ( $hm[3] ?? '' ) );
		$text = trim( (string) preg_replace( '/\s+/u', ' ', wp_strip_all_tags( $inner ) ) );

		$out[] = array(
			'href' => html_entity_decode( (string) $href, ENT_QUOTES, 'UTF-8' ),
			'text' => $text,
		);
	}

	return $out;
}

/**
 * Process one keyset batch of posts into scanner state.
 *
 * Pure-ish: reads posts via $wpdb and mutates the passed state array; no
 * HTTP or option/transient writes, so it can be unit/integration tested.
 *
 * @param array $state      Current scanner state.
 * @param array $map        URL → post ID map.
 * @param int   $batch_size Rows per batch.
 * @return array { $state, $done, $rows }
 */
function blogpro_lr_process_batch( $state, $map, $batch_size ) {
	global $wpdb;

	$types = array_values( array_filter( (array) blogpro_indexable_post_types(), 'post_type_exists' ) );
	if ( empty( $types ) ) {
		$types = array( 'post', 'page' );
	}
	$placeholders = implode( ',', array_fill( 0, count( $types ), '%s' ) );

	// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- $placeholders is generated from a whitelisted type list.
	$rows = $wpdb->get_results(
		$wpdb->prepare(
			"SELECT ID, post_title, post_type, post_date, post_content
			 FROM {$wpdb->posts}
			 WHERE post_status = 'publish'
			   AND post_type IN ( {$placeholders} )
			   AND ID > %d
			 ORDER BY ID ASC
			 LIMIT %d",
			array_merge( $types, array( (int) $state['last_id'], (int) $batch_size ) )
		),
		ARRAY_A
	);
	// phpcs:enable

	if ( null === $rows ) {
		return array( $state, false, array(), true );
	}

	$generic_words = array(
		'click here', 'read more', 'learn more', 'this', 'here', 'link', 'more', 'continue reading', 'read this',
	);

	foreach ( $rows as $row ) {
		$source_id = (int) $row['ID'];
		$state['last_id'] = $source_id;
		++$state['scanned'];

		$state['meta'][ $source_id ] = array(
			'title' => $row['post_title'] ? $row['post_title'] : __( '(Untitled)', 'blog-pro' ),
			'type'  => $row['post_type'],
			'date'  => $row['post_date'],
		);

		if ( ! isset( $state['incoming'][ $source_id ] ) ) {
			$state['incoming'][ $source_id ] = array();
		}
		if ( ! isset( $state['outgoing'][ $source_id ] ) ) {
			$state['outgoing'][ $source_id ] = array();
		}

		// Include render-time auto internal links (not stored in content).
		$link_html = blogpro_lr_expand_content( $row['post_content'], $source_id );

		foreach ( blogpro_lr_extract_anchors( $link_html ) as $anchor ) {
			$href = $anchor['href'];

			// Skip non-navigational schemes and pure fragments.
			if ( preg_match( '/^(?:mailto|tel|sms|javascript|data):/i', $href ) ) {
				continue;
			}
			if ( '' === $href || '#' === $href || 0 === strpos( $href, '#' ) ) {
				continue;
			}

			$target_id = blogpro_lr_resolve_target( $href, $map );
			if ( ! $target_id || $target_id === $source_id ) {
				continue;
			}

			$state['outgoing'][ $source_id ][ $target_id ] = 1;
			if ( ! isset( $state['incoming'][ $target_id ] ) ) {
				$state['incoming'][ $target_id ] = array();
			}
			$state['incoming'][ $target_id ][ $source_id ] = 1;

			// Anchor-text aggregation (repetition / generic labels).
			$anchor_text = mb_substr( $anchor['text'], 0, 120 );
			if ( '' !== $anchor_text ) {
				$norm = mb_strtolower( preg_replace( '/\s+/u', ' ', $anchor_text ) );
				$key  = md5( $target_id . '|' . $norm );
				if ( isset( $state['anchors'][ $key ] ) ) {
					++$state['anchors'][ $key ]['count'];
				} else {
					$state['anchors'][ $key ] = array(
						'anchor' => $anchor_text,
						'target' => $target_id,
						'count'  => 1,
					);
				}
				if ( in_array( $norm, $generic_words, true ) ) {
					$state['generic'][ $norm ] = ( $state['generic'][ $norm ] ?? 0 ) + 1;
				}
			}
		}
	}

	$done = count( $rows ) < $batch_size;
	return array( $state, $done, $rows, false );
}

/**
 * Recreate the link-bearing HTML a visitor/crawler receives.
 *
 * Internal links are NOT stored in post_content: the theme injects auto
 * and manual links at render time (inc/internal-linking.php, hooked to
 * the_content). Scanning raw content would therefore report almost every
 * post as an orphan. This runs the same rulebook + apply pipeline the
 * front end uses, without the rest of the_content chrome (TOC/share/etc).
 *
 * @param string $content Raw post_content.
 * @param int    $post_id Post ID.
 * @return string HTML including injected internal anchors.
 */
function blogpro_lr_expand_content( $content, $post_id ) {
	if ( ! function_exists( 'blogpro_il_settings' ) || ! function_exists( 'blogpro_il_apply_links' ) ) {
		return $content;
	}

	$settings = blogpro_il_settings( $post_id );
	$rules    = array();

	if ( ! empty( $settings['rules'] ) && is_array( $settings['rules'] ) ) {
		foreach ( $settings['rules'] as $rule ) {
			$rule['manual'] = true;
			$rules[]        = $rule;
		}
	}

	if ( ! empty( $settings['auto'] ) && function_exists( 'blogpro_il_auto_rules' ) ) {
		foreach ( blogpro_il_auto_rules( $post_id ) as $rule ) {
			$rule['manual'] = false;
			$rules[]        = $rule;
		}
	}

	if ( empty( $rules ) ) {
		return $content;
	}

	usort(
		$rules,
		function ( $a, $b ) {
			$len = mb_strlen( (string) $b['phrase'] ) <=> mb_strlen( (string) $a['phrase'] );
			return 0 !== $len ? $len : ( (int) ( $b['manual'] ?? 0 ) <=> (int) ( $a['manual'] ?? 0 ) );
		}
	);

	$max = function_exists( 'blogpro_internal_links_max' ) ? blogpro_internal_links_max( $post_id ) : 3;

	// The linker's deterministic placement seed reads the queried object.
	// During an admin/AJAX batch that is 0; temporarily set it so the
	// report's graph matches what the front-end renders for this post.
	global $wp_query;
	$prev_qid = isset( $wp_query->queried_object_id ) ? (int) $wp_query->queried_object_id : 0;
	if ( $wp_query instanceof WP_Query ) {
		$wp_query->queried_object_id = (int) $post_id;
	}

	$html = blogpro_il_apply_links( $content, $rules, $max );

	if ( $wp_query instanceof WP_Query ) {
		$wp_query->queried_object_id = $prev_qid;
	}

	return $html;
}

/**
 * AJAX: scan one batch.
 */
function blogpro_lr_ajax_scan_batch() {
	check_ajax_referer( 'blogpro_link_report', 'nonce' );
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_send_json_error( array( 'message' => __( 'Permission denied.', 'blog-pro' ) ), 403 );
	}

	@set_time_limit( 120 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged

	$state = get_transient( BLOGPRO_LR_SCAN_TRANSIENT );
	if ( ! is_array( $state ) || empty( $state['running'] ) ) {
		$state = blogpro_lr_fresh_state();
	}

	$map = get_transient( BLOGPRO_LR_URLMAP_TRANSIENT );
	if ( ! is_array( $map ) || empty( $map ) ) {
		$map = blogpro_lr_build_url_map();
	}

	$batch_size = (int) apply_filters( 'blogpro_lr_batch_size', BLOGPRO_LR_BATCH );
	$batch_size = max( 5, min( 100, $batch_size ) );

	list( $state, $done, $rows, $db_error ) = blogpro_lr_process_batch( $state, $map, $batch_size );

	if ( $db_error ) {
		wp_send_json_error( array( 'message' => __( 'Database error while scanning.', 'blog-pro' ) ), 500 );
	}

	if ( $done ) {
		$report = blogpro_lr_finalize( $state );
		delete_transient( BLOGPRO_LR_SCAN_TRANSIENT );
		delete_transient( BLOGPRO_LR_URLMAP_TRANSIENT );
		wp_send_json_success(
			array(
				'done'    => true,
				'scanned' => (int) $report['totals']['posts'],
				'total'   => (int) $state['total'],
				'report'  => array(
					'orphans' => $report['totals']['orphans'],
					'low_out' => $report['totals']['low_out'],
					'deep'    => $report['totals']['deep'],
					'broken'  => $report['totals']['broken'],
				),
			)
		);
	}

	set_transient( BLOGPRO_LR_SCAN_TRANSIENT, $state, HOUR_IN_SECONDS );

	wp_send_json_success(
		array(
			'done'    => false,
			'scanned' => (int) $state['scanned'],
			'total'   => (int) $state['total'],
		)
	);
}
add_action( 'wp_ajax_blogpro_lr_scan_batch', 'blogpro_lr_ajax_scan_batch' );

/**
 * Add navigation-menu + logo links to the incoming graph, then compile
 * the final report rows and persist them.
 *
 * @param array $state Scanner state.
 * @return array Finished report.
 */
function blogpro_lr_finalize( $state ) {
	// Menu items are posts (nav_menu_item) with an object-id meta.
	$menu_items = get_posts(
		array(
			'post_type'      => 'nav_menu_item',
			'post_status'    => 'publish',
			'posts_per_page' => -1,
			'fields'         => 'ids',
			'no_found_rows'  => true,
		)
	);
	foreach ( $menu_items as $menu_id ) {
		$type = get_post_meta( $menu_id, '_menu_item_type', true );
		if ( 'post_type' !== $type ) {
			continue;
		}
		$object_id = (int) get_post_meta( $menu_id, '_menu_item_object_id', true );
		if ( $object_id ) {
			if ( ! isset( $state['incoming'][ $object_id ] ) ) {
				$state['incoming'][ $object_id ] = array();
			}
			$state['incoming'][ $object_id ]['menu'] = 1;
		}
	}

	// The site logo links to the front page on every page.
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id ) {
		if ( ! isset( $state['incoming'][ $front_id ] ) ) {
			$state['incoming'][ $front_id ] = array();
		}
		$state['incoming'][ $front_id ]['logo'] = 1;
	}

	$all_ids = get_posts(
		array(
			'post_type'        => blogpro_indexable_post_types(),
			'post_status'      => 'publish',
			'posts_per_page'   => -1,
			'fields'           => 'ids',
			'no_found_rows'    => true,
			'suppress_filters' => true,
		)
	);

	$orphans = array();
	$low_out = array();
	$deep    = array();
	$now     = time();

	foreach ( $all_ids as $id ) {
		$id       = (int) $id;
		$meta     = $state['meta'][ $id ] ?? array(
			'title' => get_the_title( $id ),
			'type'  => get_post_type( $id ),
			'date'  => get_post_field( 'post_date', $id ),
		);
		$in_count = isset( $state['incoming'][ $id ] ) ? count( $state['incoming'][ $id ] ) : 0;
		$out_count = isset( $state['outgoing'][ $id ] ) ? count( $state['outgoing'][ $id ] ) : 0;

		$row = array(
			'id'    => $id,
			'title' => $meta['title'],
			'type'  => $meta['type'],
			'date'  => $meta['date'] ? mysql2date( 'Y-m-d', $meta['date'], false ) : '',
			'in'    => $in_count,
			'out'   => $out_count,
			'url'   => get_permalink( $id ),
			'edit'  => get_edit_post_link( $id, 'raw' ),
		);

		if ( 0 === $in_count ) {
			$orphans[] = $row;
		}
		// "Weak outlinks" and "deep archive" are article-quality signals;
		// utility pages (Contact, Home, Blog) are not expected to carry
		// content links, so they are excluded from those two lists. They
		// still appear in Orphans if nothing links to them.
		$is_article = 'post' === $row['type'];
		if ( $is_article && $out_count < 3 ) {
			$low_out[] = $row;
		}
		$age_days = $meta['date'] ? ( $now - strtotime( $meta['date'] ) ) / DAY_IN_SECONDS : 0;
		if ( $is_article && $in_count <= 2 && $age_days >= 180 ) {
			$deep[] = $row;
		}
	}

	// Newest orphans/deep first is more actionable than ID order.
	usort( $orphans, 'blogpro_lr_sort_by_date_desc' );
	usort( $low_out, 'blogpro_lr_sort_by_out_asc' );
	usort( $deep, 'blogpro_lr_sort_by_date_asc' );

	// Repetitive anchors: same anchor text → same target from many posts.
	$anchors = array_values( $state['anchors'] );
	usort(
		$anchors,
		function ( $a, $b ) {
			return (int) $b['count'] <=> (int) $a['count'];
		}
	);
	$anchors = array_filter(
		$anchors,
		function ( $a ) {
			return (int) $a['count'] >= 2;
		}
	);
	$anchors = array_slice( $anchors, 0, 100 );
	foreach ( $anchors as $i => $a ) {
		$anchors[ $i ]['target_title'] = get_the_title( (int) $a['target'] ) ?: __( '(Deleted content)', 'blog-pro' );
	}

	// Broken internal links from the Link Checker's HTTP-verified report.
	$broken = array();
	if ( defined( 'BLOGPRO_LC_REPORT_OPTION' ) ) {
		$lc = get_option( BLOGPRO_LC_REPORT_OPTION, array() );
		if ( is_array( $lc ) && ! empty( $lc['links'] ) && is_array( $lc['links'] ) ) {
			foreach ( $lc['links'] as $link ) {
				if ( ! is_array( $link ) ) {
					continue;
				}
				if ( ( $link['scope'] ?? '' ) !== 'internal' || ( $link['status'] ?? '' ) !== 'broken' ) {
					continue;
				}
				$broken[] = array(
					'post_id'    => (int) ( $link['post_id'] ?? 0 ),
					'post_title' => (string) ( $link['post_title'] ?? '' ),
					'edit'       => ! empty( $link['post_id'] ) ? get_edit_post_link( (int) $link['post_id'], 'raw' ) : '',
					'href'       => (string) ( $link['raw_href'] ?? $link['url'] ?? '' ),
					'anchor'     => (string) ( $link['anchor_text'] ?? '' ),
					'issue'      => (string) ( $link['issue'] ?? '' ),
				);
				if ( count( $broken ) >= 300 ) {
					break;
				}
			}
		}
	}

	$report = array(
		'version'    => 1,
		'scanned_at' => time(),
		'totals'     => array(
			'posts'   => count( $all_ids ),
			'orphans' => count( $orphans ),
			'low_out' => count( $low_out ),
			'deep'    => count( $deep ),
			'broken'  => count( $broken ),
			'anchors' => count( $anchors ),
		),
		'orphans'    => array_slice( $orphans, 0, 500 ),
		'low_out'    => array_slice( $low_out, 0, 500 ),
		'deep'       => array_slice( $deep, 0, 300 ),
		'broken'     => $broken,
		'anchors'    => $anchors,
	);

	update_option( BLOGPRO_LR_OPTION, $report, false );
	return $report;
}

/**
 * Sort callback: newer date first.
 *
 * @param array $a Row.
 * @param array $b Row.
 * @return int
 */
function blogpro_lr_sort_by_date_desc( $a, $b ) {
	return strcmp( (string) ( $b['date'] ?? '' ), (string) ( $a['date'] ?? '' ) );
}

/**
 * Sort callback: oldest date first (deep archive).
 *
 * @param array $a Row.
 * @param array $b Row.
 * @return int
 */
function blogpro_lr_sort_by_date_asc( $a, $b ) {
	return strcmp( (string) ( $a['date'] ?? '' ), (string) ( $b['date'] ?? '' ) );
}

/**
 * Sort callback: fewest outgoing links first.
 *
 * @param array $a Row.
 * @param array $b Row.
 * @return int
 */
function blogpro_lr_sort_by_out_asc( $a, $b ) {
	if ( (int) $a['out'] === (int) $b['out'] ) {
		return strcmp( (string) ( $b['date'] ?? '' ), (string) ( $a['date'] ?? '' ) );
	}
	return (int) $a['out'] <=> (int) $b['out'];
}

/* ---------------------------------------------------------------------
 * Admin page
 * ------------------------------------------------------------------- */

/**
 * Render the Link Report screen.
 */
function blogpro_render_link_report_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$report  = blogpro_lr_get_report();
	$has     = ! empty( $report['totals'] );
	$scanned = $has ? (int) ( $report['totals']['posts'] ?? 0 ) : 0;
	?>
	<div class="wrap blogpro-lr-wrap">
		<h1><?php esc_html_e( 'Internal Link Report', 'blog-pro' ); ?></h1>
		<p><?php esc_html_e( 'Catalogue-level internal-link health: orphan content, weak linking, deep underlinked articles, broken internal links and repetitive anchor text. The scan runs in small batches and never changes your content.', 'blog-pro' ); ?></p>

		<div class="blogpro-lr-scan card" style="max-width:900px;padding:18px 20px;margin:16px 0;">
			<div style="display:flex;align-items:center;gap:12px;flex-wrap:wrap;">
				<button type="button" class="button button-primary" id="blogpro-lr-start">
					<?php echo $has ? esc_html__( 'Re-scan all content', 'blog-pro' ) : esc_html__( 'Start link scan', 'blog-pro' ); ?>
				</button>
				<span id="blogpro-lr-status" class="description" style="margin:0;">
					<?php
					if ( $has ) {
						printf(
							/* translators: %s: human time diff. */
							esc_html__( 'Last scan: %s ago.', 'blog-pro' ),
							esc_html( human_time_diff( (int) ( $report['scanned_at'] ?? time() ) ) )
						);
					} else {
						esc_html_e( 'No scan yet.', 'blog-pro' );
					}
					?>
				</span>
			</div>
			<div id="blogpro-lr-progress-wrap" style="display:none;margin-top:14px;">
				<div style="background:#f0f0f1;border-radius:999px;height:10px;overflow:hidden;">
					<div id="blogpro-lr-bar" style="background:#4f46e5;height:100%;width:0%;transition:width .2s;"></div>
				</div>
				<p id="blogpro-lr-progress-text" class="description" style="margin:6px 0 0;">0%</p>
			</div>
		</div>

		<?php if ( $has ) : ?>
			<?php blogpro_lr_render_summary( $report ); ?>
			<?php blogpro_lr_render_orphans( $report ); ?>
			<?php blogpro_lr_render_low_out( $report ); ?>
			<?php blogpro_lr_render_deep( $report ); ?>
			<?php blogpro_lr_render_broken( $report ); ?>
			<?php blogpro_lr_render_anchors( $report ); ?>
		<?php endif; ?>
	</div>

	<script>
	(function () {
		var nonce = <?php echo wp_json_encode( wp_create_nonce( 'blogpro_link_report' ) ); ?>;
		var ajaxUrl = <?php echo wp_json_encode( admin_url( 'admin-ajax.php' ) ); ?>;
		var btn = document.getElementById( 'blogpro-lr-start' );
		var statusEl = document.getElementById( 'blogpro-lr-status' );
		var wrap = document.getElementById( 'blogpro-lr-progress-wrap' );
		var bar = document.getElementById( 'blogpro-lr-bar' );
		var text = document.getElementById( 'blogpro-lr-progress-text' );
		var running = false;

		function setProgress( scanned, total ) {
			var pct = total > 0 ? Math.min( 100, Math.round( scanned / total * 100 ) ) : 0;
			bar.style.width = pct + '%';
			text.textContent = scanned + ' / ' + total + ' (' + pct + '%)';
		}

		function batch() {
			var body = new URLSearchParams( { action: 'blogpro_lr_scan_batch', nonce: nonce } );
			return fetch( ajaxUrl, { method: 'POST', credentials: 'same-origin', body: body } )
				.then( function ( r ) { return r.json(); } )
				.then( function ( res ) {
					if ( ! res || ! res.success ) {
						throw new Error( ( res && res.data && res.data.message ) || 'Scan failed' );
					}
					var d = res.data;
					setProgress( d.scanned, d.total );
					if ( d.done ) {
						text.textContent = '<?php echo esc_js( __( 'Scan complete — reloading report…', 'blog-pro' ) ); ?>';
						window.setTimeout( function () { window.location.reload(); }, 700 );
						return;
					}
					return batch();
				} );
		}

		if ( btn ) {
			btn.addEventListener( 'click', function () {
				if ( running ) return;
				running = true;
				btn.disabled = true;
				wrap.style.display = 'block';
				statusEl.textContent = '<?php echo esc_js( __( 'Scanning in batches — keep this tab open…', 'blog-pro' ) ); ?>';
				batch().catch( function ( err ) {
					running = false;
					btn.disabled = false;
					statusEl.textContent = err.message || 'Scan failed. Please try again.';
				} );
			} );
		}

		// Client-side table filters.
		document.querySelectorAll( '[data-lr-filter]' ).forEach( function ( input ) {
			var table = document.getElementById( input.getAttribute( 'data-lr-filter' ) );
			if ( ! table ) return;
			input.addEventListener( 'input', function () {
				var q = input.value.trim().toLowerCase();
				table.querySelectorAll( 'tbody tr' ).forEach( function ( tr ) {
					tr.style.display = ! q || tr.textContent.toLowerCase().indexOf( q ) > -1 ? '' : 'none';
				} );
			} );
		} );

		// Client-side CSV export (UTF-8 BOM so Excel reads accents).
		document.querySelectorAll( '[data-lr-csv]' ).forEach( function ( button ) {
			button.addEventListener( 'click', function () {
				var table = document.getElementById( button.getAttribute( 'data-lr-csv' ) );
				if ( ! table ) return;
				var rows = [];
				table.querySelectorAll( 'tr' ).forEach( function ( tr ) {
					var cells = [];
					tr.querySelectorAll( 'th,td' ).forEach( function ( cell ) {
						var v = cell.getAttribute( 'data-csv' );
						if ( v === null ) v = cell.textContent.trim().replace( /\s+/g, ' ' );
						v = v.replace( /"/g, '""' );
						cells.push( '"' + v + '"' );
					} );
					rows.push( cells.join( ',' ) );
				} );
				var blob = new Blob( [ '﻿' + rows.join( '\r\n' ) ], { type: 'text/csv;charset=utf-8;' } );
				var url = URL.createObjectURL( blob );
				var a = document.createElement( 'a' );
				a.href = url;
				a.download = button.getAttribute( 'data-lr-name' ) || 'link-report.csv';
				document.body.appendChild( a );
				a.click();
				document.body.removeChild( a );
				URL.revokeObjectURL( url );
			} );
		} );
	})();
	</script>
	<?php
}

/**
 * Summary stat cards.
 *
 * @param array $report Report.
 */
function blogpro_lr_render_summary( $report ) {
	$t = $report['totals'];
	$cards = array(
		array( (int) $t['posts'], __( 'Content scanned', 'blog-pro' ), '#4f46e5' ),
		array( (int) $t['orphans'], __( 'Orphans (0 incoming)', 'blog-pro' ), ( $t['orphans'] ? '#b32d2e' : '#0a6b2b' ) ),
		array( (int) $t['low_out'], __( 'Weak outlinks (<3)', 'blog-pro' ), ( $t['low_out'] ? '#9a6700' : '#0a6b2b' ) ),
		array( (int) $t['deep'], __( 'Deep & underlinked', 'blog-pro' ), '#9a6700' ),
		array( (int) $t['broken'], __( 'Broken internal links', 'blog-pro' ), ( $t['broken'] ? '#b32d2e' : '#0a6b2b' ) ),
		array( (int) $t['anchors'], __( 'Repetitive anchors', 'blog-pro' ), '#4f46e5' ),
	);
	echo '<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:12px;margin:18px 0;max-width:1100px;">';
	foreach ( $cards as $card ) {
		echo '<div style="background:#fff;border:1px solid #dcdcde;border-radius:12px;padding:14px 16px;">'
			. '<div style="font-size:26px;font-weight:800;color:' . esc_attr( $card[2] ) . ';line-height:1.1;">' . (int) $card[0] . '</div>'
			. '<div style="color:#50575e;font-size:12.5px;margin-top:4px;">' . esc_html( $card[1] ) . '</div>'
			. '</div>';
	}
	echo '</div>';
}

/**
 * Generic table card wrapper with filter + CSV.
 *
 * @param string $id        Table id.
 * @param string $title     Heading.
 * @param string $intro     Description.
 * @param array  $rows      Rows.
 * @param array  $headings  Column headings.
 * @param callable $render  Row renderer receiving the row.
 * @param string $csv_name  CSV file name.
 */
function blogpro_lr_render_table_card( $id, $title, $intro, $rows, $headings, $render, $csv_name ) {
	$count = count( $rows );
	?>
	<div class="card" style="max-width:1200px;padding:18px 20px;margin:16px 0;">
		<div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;flex-wrap:wrap;">
			<div>
				<h2 style="margin:0 0 4px;"><?php echo esc_html( $title ); ?> <span class="count">(<?php echo (int) $count; ?>)</span></h2>
				<p class="description" style="margin:0 0 10px;max-width:760px;"><?php echo esc_html( $intro ); ?></p>
			</div>
			<?php if ( $count ) : ?>
				<div style="display:flex;gap:8px;flex-wrap:wrap;">
					<input type="search" class="regular-text" data-lr-filter="<?php echo esc_attr( $id ); ?>" placeholder="<?php esc_attr_e( 'Filter…', 'blog-pro' ); ?>" style="width:160px;">
					<button type="button" class="button" data-lr-csv="<?php echo esc_attr( $id ); ?>" data-lr-name="<?php echo esc_attr( $csv_name ); ?>"><?php esc_html_e( 'Export CSV', 'blog-pro' ); ?></button>
				</div>
			<?php endif; ?>
		</div>
		<?php if ( ! $count ) : ?>
			<p style="color:#0a6b2b;font-weight:600;margin:8px 0 0;">✓ <?php esc_html_e( 'Nothing here. Nice.', 'blog-pro' ); ?></p>
		<?php else : ?>
			<div style="max-height:520px;overflow:auto;border:1px solid #e2e4e7;border-radius:10px;">
				<table class="widefat striped" id="<?php echo esc_attr( $id ); ?>" style="border:0;">
					<thead style="position:sticky;top:0;z-index:1;">
						<tr>
							<?php foreach ( $headings as $heading ) : ?>
								<th style="background:#f6f7f7;"><?php echo esc_html( $heading ); ?></th>
							<?php endforeach; ?>
						</tr>
					</thead>
					<tbody>
						<?php foreach ( $rows as $row ) {
							call_user_func( $render, $row );
						} ?>
					</tbody>
				</table>
			</div>
		<?php endif; ?>
	</div>
	<?php
}

/**
 * Orphans table.
 *
 * @param array $report Report.
 */
function blogpro_lr_render_orphans( $report ) {
	blogpro_lr_render_table_card(
		'blogpro-lr-orphans',
		__( 'Orphan content (no incoming links)', 'blog-pro' ),
		__( 'These posts/pages are not linked from any other content or menu. Search engines and visitors can only reach them via sitemap or direct URL — add contextual links from related articles or hub pages.', 'blog-pro' ),
		$report['orphans'] ?? array(),
		array( __( 'Title', 'blog-pro' ), __( 'Type', 'blog-pro' ), __( 'Date', 'blog-pro' ), __( 'Actions', 'blog-pro' ) ),
		function ( $row ) {
			echo '<tr>'
				. '<td><a href="' . esc_url( (string) $row['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $row['title'] ) . '</a></td>'
				. '<td>' . esc_html( $row['type'] ) . '</td>'
				. '<td>' . esc_html( $row['date'] ) . '</td>'
				. '<td>' . ( ! empty( $row['edit'] ) ? '<a class="button button-small" href="' . esc_url( (string) $row['edit'] ) . '">' . esc_html__( 'Edit', 'blog-pro' ) . '</a>' : '' ) . '</td>'
				. '</tr>';
		},
		'blogpro-orphans.csv'
	);
}

/**
 * Low-outlink table.
 *
 * @param array $report Report.
 */
function blogpro_lr_render_low_out( $report ) {
	blogpro_lr_render_table_card(
		'blogpro-lr-low-out',
		__( 'Posts with fewer than 3 outgoing internal links', 'blog-pro' ),
		__( 'Internal links distribute relevance and keep readers exploring. Add links to related articles, pillar pages and product roundups where genuinely useful.', 'blog-pro' ),
		$report['low_out'] ?? array(),
		array( __( 'Title', 'blog-pro' ), __( 'Out links', 'blog-pro' ), __( 'In links', 'blog-pro' ), __( 'Date', 'blog-pro' ), __( 'Actions', 'blog-pro' ) ),
		function ( $row ) {
			echo '<tr>'
				. '<td><a href="' . esc_url( (string) $row['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $row['title'] ) . '</a></td>'
				. '<td><strong>' . (int) $row['out'] . '</strong></td>'
				. '<td>' . (int) $row['in'] . '</td>'
				. '<td>' . esc_html( $row['date'] ) . '</td>'
				. '<td>' . ( ! empty( $row['edit'] ) ? '<a class="button button-small" href="' . esc_url( (string) $row['edit'] ) . '">' . esc_html__( 'Edit', 'blog-pro' ) . '</a>' : '' ) . '</td>'
				. '</tr>';
		},
		'blogpro-low-outlinks.csv'
	);
}

/**
 * Deep underlinked archive table.
 *
 * @param array $report Report.
 */
function blogpro_lr_render_deep( $report ) {
	blogpro_lr_render_table_card(
		'blogpro-lr-deep',
		__( 'Old posts buried deep (180+ days, ≤2 incoming links)', 'blog-pro' ),
		__( 'Older articles with almost no internal links are the most likely to be skipped by crawlers. Link to them from fresh content, category hubs or updated roundups.', 'blog-pro' ),
		$report['deep'] ?? array(),
		array( __( 'Title', 'blog-pro' ), __( 'In links', 'blog-pro' ), __( 'Out links', 'blog-pro' ), __( 'Date', 'blog-pro' ), __( 'Actions', 'blog-pro' ) ),
		function ( $row ) {
			echo '<tr>'
				. '<td><a href="' . esc_url( (string) $row['url'] ) . '" target="_blank" rel="noopener">' . esc_html( $row['title'] ) . '</a></td>'
				. '<td><strong>' . (int) $row['in'] . '</strong></td>'
				. '<td>' . (int) $row['out'] . '</td>'
				. '<td>' . esc_html( $row['date'] ) . '</td>'
				. '<td>' . ( ! empty( $row['edit'] ) ? '<a class="button button-small" href="' . esc_url( (string) $row['edit'] ) . '">' . esc_html__( 'Edit', 'blog-pro' ) . '</a>' : '' ) . '</td>'
				. '</tr>';
		},
		'blogpro-deep-underlinked.csv'
	);
}

/**
 * Broken internal links table (sourced from Link Checker).
 *
 * @param array $report Report.
 */
function blogpro_lr_render_broken( $report ) {
	$broken = $report['broken'] ?? array();
	$checker_url = admin_url( 'admin.php?page=blogpro-link-checker' );

	blogpro_lr_render_table_card(
		'blogpro-lr-broken',
		__( 'Broken internal links', 'blog-pro' ),
		__( 'HTTP-verified broken internal links from the Link Checker report. Fix the href or remove the link. Run Blog Pro → Link Checker for the full external-link audit.', 'blog-pro' ),
		$broken,
		array( __( 'Source post', 'blog-pro' ), __( 'Broken URL', 'blog-pro' ), __( 'Anchor', 'blog-pro' ), __( 'Issue', 'blog-pro' ), __( 'Actions', 'blog-pro' ) ),
		function ( $row ) {
			echo '<tr>'
				. '<td>' . esc_html( $row['post_title'] ) . '</td>'
				. '<td style="max-width:320px;word-break:break-all;"><code>' . esc_html( $row['href'] ) . '</code></td>'
				. '<td>' . esc_html( $row['anchor'] ) . '</td>'
				. '<td>' . esc_html( $row['issue'] ) . '</td>'
				. '<td>' . ( $row['edit'] ? '<a class="button button-small" href="' . esc_url( $row['edit'] ) . '">' . esc_html__( 'Fix', 'blog-pro' ) . '</a>' : '' ) . '</td>'
				. '</tr>';
		},
		'blogpro-broken-internal.csv'
	);

	if ( empty( $broken ) ) {
		echo '<p style="max-width:1200px;"><a class="button" href="' . esc_url( $checker_url ) . '">' . esc_html__( 'Open Link Checker', 'blog-pro' ) . '</a></p>';
	}
}

/**
 * Repetitive anchors table.
 *
 * @param array $report Report.
 */
function blogpro_lr_render_anchors( $report ) {
	blogpro_lr_render_table_card(
		'blogpro-lr-anchors',
		__( 'Repetitive anchor text', 'blog-pro' ),
		__( 'The same anchor text pointing to the same target from many posts can look manipulative and wastes context. Vary anchors naturally and avoid generic labels like “click here”.', 'blog-pro' ),
		$report['anchors'] ?? array(),
		array( __( 'Anchor text', 'blog-pro' ), __( 'Points to', 'blog-pro' ), __( 'Occurrences', 'blog-pro' ) ),
		function ( $row ) {
			$target = get_permalink( (int) $row['target'] );
			echo '<tr>'
				. '<td>' . esc_html( $row['anchor'] ) . '</td>'
				. '<td>' . ( $target ? '<a href="' . esc_url( $target ) . '" target="_blank" rel="noopener">' . esc_html( $row['target_title'] ) . '</a>' : esc_html( $row['target_title'] ) ) . '</td>'
				. '<td><strong>' . (int) $row['count'] . '</strong></td>'
				. '</tr>';
		},
		'blogpro-anchor-text.csv'
	);
}
