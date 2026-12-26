<?php
/**
 * Fast, scalable XML sitemap with Sitemap Index & pagination support.
 * Serves /sitemap.xml (index), /sitemap-posts-{n}.xml chunks, and
 * /sitemap-pages-{n}.xml chunks (homepage + static pages only).
 * Category, tag, and author archives are deliberately excluded:
 * they re-list the same posts under duplicate URLs, so posts and
 * pages are the canonical URL set submitted to search engines.
 * The unnumbered /sitemap-posts.xml and /sitemap-pages.xml URLs
 * alias chunk 1.
 *
 * Posts split into chunks of BLOGPRO_SITEMAP_CHUNK_SIZE URLs and
 * pages into BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE, to prevent PHP memory
 * exhaustion, gateway timeouts, and to comply with search engine
 * crawl guidelines (max 50,000 URLs / 50 MB per file).
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BLOGPRO_SITEMAP_CHUNK_SIZE', 200 );
define( 'BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE', 1000 );

add_filter( 'wp_sitemaps_enabled', '__return_false' );

function blogpro_register_sitemap_rewrite() {
	add_rewrite_rule( '^sitemap\.xml$', 'index.php?blogpro_sitemap=index', 'top' );
	add_rewrite_rule( '^sitemap-posts(?:-([0-9]+))?\.xml$', 'index.php?blogpro_sitemap=posts&blogpro_sitemap_page=$matches[1]', 'top' );
	add_rewrite_rule( '^sitemap-pages(?:-([0-9]+))?\.xml$', 'index.php?blogpro_sitemap=pages&blogpro_sitemap_page=$matches[1]', 'top' );
}
add_action( 'init', 'blogpro_register_sitemap_rewrite' );

function blogpro_sitemap_maybe_flush() {
	$rules = blogpro_rewrite_rules_cached();
	if ( ! is_array( $rules )
		|| ! isset( $rules['^sitemap-posts(?:-([0-9]+))?\.xml$'] )
		|| ! isset( $rules['^sitemap-pages(?:-([0-9]+))?\.xml$'] )
	) {
		flush_rewrite_rules( false );
	}
}
add_action( 'wp_loaded', 'blogpro_sitemap_maybe_flush' );
add_action( 'after_switch_theme', 'blogpro_sitemap_maybe_flush' );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'blogpro_sitemap';
	$vars[] = 'blogpro_sitemap_page';
	return $vars;
} );

/**
 * Meta query that drops posts/pages marked `_blogpro_noindex` from sitemaps.
 * Editors set it with the "Exclude from sitemap" box in the SEO metabox.
 *
 * @return array
 */
function blogpro_sitemap_exclude_meta_query() {
	return array(
		'relation' => 'OR',
		array(
			'key'     => '_blogpro_noindex',
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => '_blogpro_noindex',
			'value'   => '1',
			'compare' => '!=',
		),
	);
}

/**
 * Count of posts that will appear in the sitemap (published, not excluded).
 * Used to size the chunk list, so the index never points at an empty chunk.
 *
 * @return int
 */
function blogpro_sitemap_post_count() {
	$query = new WP_Query( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'has_password'   => false,
		'posts_per_page' => 1,
		'fields'         => 'ids',
		'meta_query'     => blogpro_sitemap_exclude_meta_query(),
	) );
	return (int) $query->found_posts;
}

/**
 * Collects image URLs for a post's <image:image> sitemap entries.
 * Fast & memory-safe: uses the canonical featured image if present,
 * avoiding regex scans across full post content for the majority of posts.
 */
function blogpro_sitemap_images_for_post( $post ) {
	$images = array();

	// 1. Featured image is the canonical image preferred by Google
	if ( has_post_thumbnail( $post ) ) {
		$thumb_id  = get_post_thumbnail_id( $post );
		$thumb_url = wp_get_attachment_image_url( $thumb_id, 'full' );
		if ( $thumb_url ) {
			$images[] = array(
				'loc'   => $thumb_url,
				'title' => get_the_title( $post ),
			);
		}
		return $images; // Fast return: avoids parsing massive post bodies into RAM
	}

	// 2. Fallback: only regex scan post_content if no featured image was set
	if ( ! empty( $post->post_content ) && preg_match_all( '/<img[^>]+src=["\']([^"\']+)["\']/i', $post->post_content, $matches ) ) {
		foreach ( $matches[1] as $src ) {
			$images[] = array( 'loc' => $src );
			if ( count( $images ) >= 5 ) break;
		}
	}

	return $images;
}

/**
 * Invalidate all sitemap transient caches when content changes.
 *
 * Runs at most once per request: a publish fires both
 * transition_post_status and save_post, and a revision/autosave
 * save must not clear (or latch the guard) at all.
 *
 * @param int|\WP_Customize_Manager $post_id Post ID when available.
 */
function blogpro_sitemap_clear_cache( $post_id = 0 ) {
	static $cleared = false;
	if ( $cleared ) {
		return;
	}
	if ( is_numeric( $post_id ) && (int) $post_id > 0 ) {
		$type = get_post_type( (int) $post_id );
		if ( 'revision' === $type || 'autosave' === $type ) {
			return; // Not latched: the real save in this request still clears.
		}
	}
	$cleared = true;

	delete_transient( 'blogpro_sitemap_index_xml' );
	delete_transient( 'blogpro_sitemap_pages_xml' );
	delete_transient( 'blogpro_sitemap_xml' ); // legacy cache key

	$count_posts = blogpro_sitemap_post_count();
	$total_chunks = max( 1, (int) ceil( $count_posts / BLOGPRO_SITEMAP_CHUNK_SIZE ) );
	for ( $i = 1; $i <= $total_chunks + 2; $i++ ) {
		delete_transient( "blogpro_sitemap_posts_{$i}_xml" );
	}

	// Pages chunks: clear by estimate (+2 slack, same as posts)
	// rather than building the entry list on every save.
	$estimate = 1; // Homepage entry.
	$page_counts = wp_count_posts( 'page' );
	if ( is_object( $page_counts ) && isset( $page_counts->publish ) ) {
		$estimate += (int) $page_counts->publish;
	}
	$total_page_chunks = max( 1, (int) ceil( $estimate / BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE ) );
	for ( $i = 1; $i <= $total_page_chunks + 2; $i++ ) {
		delete_transient( "blogpro_sitemap_pages_{$i}_xml" );
	}
}
add_action( 'save_post', 'blogpro_sitemap_clear_cache' );
add_action( 'deleted_post', 'blogpro_sitemap_clear_cache' );
add_action( 'transition_post_status', function( $new_status, $old_status ) {
	if ( 'publish' === $new_status || 'publish' === $old_status ) {
		blogpro_sitemap_clear_cache();
	}
}, 10, 2 );
add_action( 'customize_save_after', 'blogpro_sitemap_clear_cache' );

/**
 * Render the main Sitemap Index (<sitemapindex>).
 */
function blogpro_render_sitemap_index() {
	$cached = get_transient( 'blogpro_sitemap_index_xml' );
	if ( false !== $cached ) {
		echo $cached;
		return;
	}

	$count_posts = blogpro_sitemap_post_count();
	$total_post_sitemaps = max( 1, (int) ceil( $count_posts / BLOGPRO_SITEMAP_CHUNK_SIZE ) );

	ob_start();
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<!-- Sitemap generated by Blog Pro and Developed by Nhrepon.com -->' . "\n";
	echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";

	// Child sitemaps for posts. The lastmod probe must use the exact
	// same filter and ordering as the chunk renderer (excluded posts
	// missing here misaligns the offset), including the ID tiebreak
	// so posts sharing a modified timestamp keep a stable position.
	for ( $page = 1; $page <= $total_post_sitemaps; $page++ ) {
		$latest_in_chunk = get_posts( array(
			'post_type'      => 'post',
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => 1,
			'offset'         => ( $page - 1 ) * BLOGPRO_SITEMAP_CHUNK_SIZE,
			'orderby'        => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
			'fields'         => 'ids',
			'no_found_rows'  => true,
			'meta_query'     => blogpro_sitemap_exclude_meta_query(),
		) );
		$chunk_lastmod = $latest_in_chunk ? get_the_modified_date( 'c', $latest_in_chunk[0] ) : '';

		echo "\t<sitemap>\n";
		echo "\t\t<loc>" . esc_url( home_url( "/sitemap-posts-{$page}.xml" ) ) . "</loc>\n";
		if ( $chunk_lastmod ) {
			echo "\t\t<lastmod>" . esc_html( $chunk_lastmod ) . "</lastmod>\n";
		}
		echo "\t</sitemap>\n";
	}

	// Child sitemaps for pages, chunked like posts. Each chunk's
	// lastmod is the newest entry lastmod inside it.
	$page_entries = blogpro_sitemap_page_entries();
	$total_page_sitemaps = max( 1, (int) ceil( count( $page_entries ) / BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE ) );
	for ( $page = 1; $page <= $total_page_sitemaps; $page++ ) {
		$chunk_entries = array_slice( $page_entries, ( $page - 1 ) * BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE, BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE );
		$chunk_lastmod = '';
		foreach ( $chunk_entries as $entry ) {
			if ( ! empty( $entry['lastmod'] ) && ( '' === $chunk_lastmod || strtotime( $entry['lastmod'] ) > strtotime( $chunk_lastmod ) ) ) {
				$chunk_lastmod = $entry['lastmod'];
			}
		}
		echo "\t<sitemap>\n";
		echo "\t\t<loc>" . esc_url( home_url( "/sitemap-pages-{$page}.xml" ) ) . "</loc>\n";
		if ( $chunk_lastmod ) {
			echo "\t\t<lastmod>" . esc_html( $chunk_lastmod ) . "</lastmod>\n";
		}
		echo "\t</sitemap>\n";
	}

	echo '</sitemapindex>';

	$xml = ob_get_clean();
	set_transient( 'blogpro_sitemap_index_xml', $xml, DAY_IN_SECONDS );
	echo $xml;
}

/**
 * Render Posts sub-sitemap chunk.
 */
function blogpro_render_posts_sitemap( $page_num = 1 ) {
	$page_num  = max( 1, (int) $page_num );
	$cache_key = "blogpro_sitemap_posts_{$page_num}_xml";

	$cached = get_transient( $cache_key );
	if ( false !== $cached ) {
		echo $cached;
		return;
	}

	// Out-of-range chunks are a 404, not an empty 200 that crawlers
	// retry forever — and they must not be cached. The count query
	// mirrors the index, so the index never links here.
	$total_chunks = max( 1, (int) ceil( blogpro_sitemap_post_count() / BLOGPRO_SITEMAP_CHUNK_SIZE ) );
	if ( $page_num > $total_chunks ) {
		status_header( 404 );
		header( 'Cache-Control: no-store' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
		return;
	}

	$offset = ( $page_num - 1 ) * BLOGPRO_SITEMAP_CHUNK_SIZE;
	$posts  = get_posts( array(
		'post_type'      => 'post',
		'post_status'    => 'publish',
		'has_password'   => false,
		'posts_per_page' => BLOGPRO_SITEMAP_CHUNK_SIZE,
		'offset'         => $offset,
		// ID tiebreak: posts sharing a modified timestamp (bulk
		// imports) otherwise shuffle between chunk requests and can
		// land in two chunks or none. Must match the index probe.
		'orderby'        => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
		'no_found_rows'  => true,
		'meta_query'     => blogpro_sitemap_exclude_meta_query(),
	) );

	// Prime attachment caches so the featured-image lookups in the
	// loop below are cache hits instead of ~1 query per post.
	$attachment_ids = array();
	foreach ( $posts as $chunk_post ) {
		if ( has_post_thumbnail( $chunk_post ) ) {
			$attachment_ids[] = get_post_thumbnail_id( $chunk_post );
		}
	}
	if ( $attachment_ids ) {
		$attachment_ids = array_filter( array_unique( $attachment_ids ) );
		if ( function_exists( '_prime_post_caches' ) ) {
			_prime_post_caches( $attachment_ids );
		}
		if ( function_exists( 'update_meta_cache' ) ) {
			update_meta_cache( 'post', $attachment_ids );
		}
	}

	ob_start();
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<!-- Sitemap generated by Blog Pro and Developed by Nhrepon.com -->' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

	foreach ( $posts as $p ) {
		echo "\t<url>\n";
		echo "\t\t<loc>" . esc_url( get_permalink( $p ) ) . "</loc>\n";
		$mod = get_the_modified_date( 'c', $p );
		if ( $mod ) {
			echo "\t\t<lastmod>" . esc_html( $mod ) . "</lastmod>\n";
		}

		$images = blogpro_sitemap_images_for_post( $p );
		if ( ! empty( $images ) ) {
			foreach ( $images as $img ) {
				echo "\t\t<image:image>\n";
				echo "\t\t\t<image:loc>" . esc_url( $img['loc'] ) . "</image:loc>\n";
				if ( ! empty( $img['title'] ) ) {
					echo "\t\t\t<image:title>" . esc_html( $img['title'] ) . "</image:title>\n";
				}
				echo "\t\t</image:image>\n";
			}
		}
		echo "\t</url>\n";
	}

	echo '</urlset>';

	$xml = ob_get_clean();
	set_transient( $cache_key, $xml, DAY_IN_SECONDS );
	echo $xml;
}

/**
 * URL entries for the pages sitemaps: homepage + static pages.
 *
 * Category, tag, and author archives are deliberately excluded:
 * they re-list the same posts under duplicate URLs, diluting crawl
 * budget and inviting duplicate-content signals. Posts and pages
 * are the canonical URL set submitted to search engines.
 *
 * Deduplicated by URL: when the front page is a static page, its
 * permalink is the homepage URL — already the first entry — so it
 * must not be emitted again with a second lastmod. The homepage
 * entry's lastmod is the newest of the latest post modification
 * and the front page's own modification.
 *
 * @return array[] Entries: loc, lastmod, optional image (loc/title).
 */
function blogpro_sitemap_page_entries() {
	$entries = array();
	$seen    = array();

	$add = static function ( $loc, $lastmod = '', $image = null ) use ( &$entries, &$seen ) {
		if ( ! $loc || isset( $seen[ $loc ] ) ) {
			return;
		}
		$seen[ $loc ] = true;
		$entry = array( 'loc' => $loc, 'lastmod' => $lastmod );
		if ( $image ) {
			$entry['image'] = $image;
		}
		$entries[] = $entry;
	};

	// Homepage (with the site logo as its image, when set).
	// get_lastpostmodified() takes a timezone, not a date format —
	// 'gmt' returns 'Y-m-d H:i:s' GMT, which strtotime() turns into
	// the epoch timestamp.
	$last_post_gmt    = get_lastpostmodified( 'gmt' );
	$home_lastmod_ts  = $last_post_gmt ? (int) strtotime( $last_post_gmt ) : 0;
	$front_page_id   = (int) get_option( 'page_on_front' );
	if ( $front_page_id ) {
		$front_modified = (int) get_the_modified_date( 'U', $front_page_id );
		if ( $front_modified ) {
			$home_lastmod_ts = max( $home_lastmod_ts, $front_modified );
		}
	}
	$home_image = null;
	if ( has_custom_logo() ) {
		$logo_url = wp_get_attachment_image_url( get_theme_mod( 'custom_logo' ), 'full' );
		if ( $logo_url ) {
			$home_image = array( 'loc' => $logo_url, 'title' => get_bloginfo( 'name' ) );
		}
	}
	// wp_date (WordPress timezone), not date() (server timezone).
	$add( home_url( '/' ), $home_lastmod_ts ? wp_date( 'c', $home_lastmod_ts ) : '', $home_image );

	// Static pages. Chunked by the renderer, so no count cap here.
	$pages = get_posts( array(
		'post_type'      => 'page',
		'post_status'    => 'publish',
		'has_password'   => false,
		'posts_per_page' => -1,
		'orderby'        => array( 'modified' => 'DESC', 'ID' => 'DESC' ),
		'no_found_rows'  => true,
		'meta_query'     => blogpro_sitemap_exclude_meta_query(),
	) );
	foreach ( $pages as $page ) {
		$add( get_permalink( $page ), get_the_modified_date( 'c', $page ) );
	}

	return $entries;
}

/**
 * Render one Pages sub-sitemap chunk. Out-of-range chunks 404
 * (and are not cached), mirroring the posts renderer.
 *
 * @param int $page_num 1-based chunk number.
 */
function blogpro_render_pages_sitemap( $page_num = 1 ) {
	$page_num  = max( 1, (int) $page_num );
	$cache_key = "blogpro_sitemap_pages_{$page_num}_xml";

	$cached = get_transient( $cache_key );
	if ( false !== $cached ) {
		echo $cached;
		return;
	}

	$entries      = blogpro_sitemap_page_entries();
	$total_chunks = max( 1, (int) ceil( count( $entries ) / BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE ) );
	if ( $page_num > $total_chunks ) {
		status_header( 404 );
		header( 'Cache-Control: no-store' );
		echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
		echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"></urlset>';
		return;
	}

	$chunk = array_slice( $entries, ( $page_num - 1 ) * BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE, BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE );

	ob_start();
	echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
	echo '<!-- Sitemap generated by Blog Pro and Developed by Nhrepon.com -->' . "\n";
	echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";

	foreach ( $chunk as $entry ) {
		echo "\t<url>\n";
		echo "\t\t<loc>" . esc_url( $entry['loc'] ) . "</loc>\n";
		if ( ! empty( $entry['lastmod'] ) ) {
			echo "\t\t<lastmod>" . esc_html( $entry['lastmod'] ) . "</lastmod>\n";
		}
		if ( ! empty( $entry['image'] ) ) {
			echo "\t\t<image:image>\n";
			echo "\t\t\t<image:loc>" . esc_url( $entry['image']['loc'] ) . "</image:loc>\n";
			if ( ! empty( $entry['image']['title'] ) ) {
				echo "\t\t\t<image:title>" . esc_html( $entry['image']['title'] ) . "</image:title>\n";
			}
			echo "\t\t</image:image>\n";
		}
		echo "\t</url>\n";
	}

	echo '</urlset>';

	$xml = ob_get_clean();
	set_transient( $cache_key, $xml, DAY_IN_SECONDS );
	echo $xml;
}

/**
 * Handle sitemap routing on template_redirect (priority 0).
 */
function blogpro_maybe_render_sitemap() {
	$sitemap = get_query_var( 'blogpro_sitemap' );
	$page    = (int) get_query_var( 'blogpro_sitemap_page' );

	// Fallback detection via REQUEST_URI if rewrite rules haven't flushed yet
	if ( ! $sitemap && isset( $_SERVER['REQUEST_URI'] ) ) {
		$path = untrailingslashit( strtok( $_SERVER['REQUEST_URI'], '?' ) );
		if ( preg_match( '#/sitemap\.xml$#i', $path ) ) {
			$sitemap = 'index';
		} elseif ( preg_match( '#/sitemap-posts(?:-([0-9]+))?\.xml$#i', $path, $matches ) ) {
			$sitemap = 'posts';
			$page    = ! empty( $matches[1] ) ? (int) $matches[1] : 1;
		} elseif ( preg_match( '#/sitemap-pages(?:-([0-9]+))?\.xml$#i', $path, $matches ) ) {
			$sitemap = 'pages';
			$page    = ! empty( $matches[1] ) ? (int) $matches[1] : 1;
		}
	}

	if ( '1' === (string) $sitemap ) {
		$sitemap = 'index';
	}

	// Validate before sending headers: an unknown type must fall
	// through to the normal page render untouched — previously the
	// XML Content-Type was already sent, so ?blogpro_sitemap=foo
	// served the homepage as application/xml.
	if ( ! in_array( $sitemap, array( 'index', 'posts', 'pages' ), true ) ) {
		return;
	}

	header( 'Content-Type: application/xml; charset=UTF-8' );
	header( 'Cache-Control: public, max-age=3600' );
	header( 'X-Robots-Tag: noindex' );

	if ( 'index' === $sitemap ) {
		blogpro_render_sitemap_index();
		exit;
	} elseif ( 'posts' === $sitemap ) {
		blogpro_render_posts_sitemap( $page > 0 ? $page : 1 );
		exit;
	} elseif ( 'pages' === $sitemap ) {
		blogpro_render_pages_sitemap( $page > 0 ? $page : 1 );
		exit;
	}
}
// Priority 0: must run BEFORE core's redirect_canonical (default 10)
add_action( 'template_redirect', 'blogpro_maybe_render_sitemap', 0 );