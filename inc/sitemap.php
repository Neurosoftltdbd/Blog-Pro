<?php
/**
 * Blog Pro XML sitemap. Include this file from the theme's functions.php.
 * Routes: /sitemap.xml, /sitemap-posts-N.xml, /sitemap-pages-N.xml.
 */
if (!defined('ABSPATH')) { exit; }

if (!defined('BLOGPRO_SITEMAP_CHUNK_SIZE')) define('BLOGPRO_SITEMAP_CHUNK_SIZE', 200);
if (!defined('BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE')) define('BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE', 1000);

add_filter('wp_sitemaps_enabled', '__return_false');

function blogpro_register_sitemap_rewrite() {
    add_rewrite_rule('^sitemap\.xml$', 'index.php?blogpro_sitemap=index', 'top');
    add_rewrite_rule('^sitemap-posts(?:-([0-9]+))?\.xml$', 'index.php?blogpro_sitemap=posts&blogpro_sitemap_page=$matches[1]', 'top');
    add_rewrite_rule('^sitemap-pages(?:-([0-9]+))?\.xml$', 'index.php?blogpro_sitemap=pages&blogpro_sitemap_page=$matches[1]', 'top');
}
add_action('init', 'blogpro_register_sitemap_rewrite');

add_filter('query_vars', function ($vars) {
    $vars[] = 'blogpro_sitemap';
    $vars[] = 'blogpro_sitemap_page';
    return $vars;
});

// Flush once after switching themes, after init has registered the rules.
add_action('after_switch_theme', function () {
    blogpro_register_sitemap_rewrite();
    flush_rewrite_rules(false);
});

function blogpro_sitemap_exclude_meta_query() {
    return array(
        'relation' => 'OR',
        array('key' => '_blogpro_noindex', 'compare' => 'NOT EXISTS'),
        array('key' => '_blogpro_noindex', 'value' => '1', 'compare' => '!='),
    );
}

function blogpro_sitemap_query_args($type, $limit = -1, $offset = 0, $fields = 'ids') {
    return array(
        'post_type' => $type,
        'post_status' => 'publish',
        'has_password' => false,
        'posts_per_page' => $limit,
        'offset' => $offset,
        'orderby' => array('ID' => 'ASC'),
        'fields' => $fields,
        'no_found_rows' => true,
        'suppress_filters' => false,
        'meta_query' => blogpro_sitemap_exclude_meta_query(),
    );
}

function blogpro_sitemap_count($type) {
    $args = blogpro_sitemap_query_args($type, 1);
    $args['no_found_rows'] = false;
    $q = new WP_Query($args);
    return (int) $q->found_posts;
}

function blogpro_sitemap_version() {
    $version = get_option('blogpro_sitemap_version', '1');
    return (string) $version;
}

function blogpro_sitemap_cache_key($name) {
    return 'bp_sm_' . md5(blogpro_sitemap_version() . ':' . $name);
}

function blogpro_sitemap_invalidate() {
    static $done = false;
    if ($done) return;
    $done = true;
    update_option('blogpro_sitemap_version', (string) microtime(true), false);
    // Purge sitemap paths in external page caches (LiteSpeed/CDN) separately.
}

add_action('save_post', function ($post_id) {
    if (wp_is_post_revision($post_id) || wp_is_post_autosave($post_id)) return;
    if (in_array(get_post_type($post_id), array('post', 'page'), true)) {
        blogpro_sitemap_invalidate();
    }
}, 20);
add_action('before_delete_post', function ($post_id) {
    if (in_array(get_post_type($post_id), array('post', 'page'), true)) blogpro_sitemap_invalidate();
});
add_action('trashed_post', 'blogpro_sitemap_invalidate');
add_action('untrashed_post', 'blogpro_sitemap_invalidate');
add_action('customize_save_after', 'blogpro_sitemap_invalidate');
add_action('updated_post_meta', function ($meta_id, $post_id, $key) {
    if (in_array($key, array('_blogpro_noindex', '_thumbnail_id'), true)) blogpro_sitemap_invalidate();
}, 10, 3);
add_action('added_post_meta', function ($meta_id, $post_id, $key) {
    if (in_array($key, array('_blogpro_noindex', '_thumbnail_id'), true)) blogpro_sitemap_invalidate();
}, 10, 3);
add_action('deleted_post_meta', function ($meta_ids, $post_id, $key) {
    if (in_array($key, array('_blogpro_noindex', '_thumbnail_id'), true)) blogpro_sitemap_invalidate();
}, 10, 3);
add_action('update_option_page_on_front', 'blogpro_sitemap_invalidate');
add_action('update_option_show_on_front', 'blogpro_sitemap_invalidate');
add_action('update_option_permalink_structure', 'blogpro_sitemap_invalidate');

function blogpro_sitemap_xml_escape($value) {
    return htmlspecialchars((string) $value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function blogpro_sitemap_modified($post_id) {
    $value = get_post_modified_time('c', true, $post_id);
    return $value ? $value : '';
}

function blogpro_sitemap_images_for_post($post_id) {
    $images = array();
    $thumb = get_post_thumbnail_id($post_id);
    if ($thumb) {
        $url = wp_get_attachment_image_url($thumb, 'full');
        if ($url) $images[] = array('loc' => $url, 'title' => get_the_title($post_id));
    }
    return $images;
}

function blogpro_sitemap_post_ids($page) {
    $args = blogpro_sitemap_query_args('post', BLOGPRO_SITEMAP_CHUNK_SIZE, ($page - 1) * BLOGPRO_SITEMAP_CHUNK_SIZE);
    return get_posts($args);
}

function blogpro_sitemap_page_entries() {
    $entries = array();
    $home = home_url('/');
    $home_ts = 0;
    $latest = get_lastpostmodified('gmt');
    if ($latest) $home_ts = strtotime($latest . ' UTC');
    $front_id = (int) get_option('page_on_front');
    if ($front_id && get_post_status($front_id) === 'publish') {
        $front_ts = (int) get_post_modified_time('U', true, $front_id);
        $home_ts = max($home_ts, $front_ts);
    }
    $entries[] = array('loc' => $home, 'lastmod' => $home_ts ? gmdate('c', $home_ts) : '');
    $ids = get_posts(blogpro_sitemap_query_args('page'));
    foreach ($ids as $id) {
        $url = get_permalink($id);
        if (!$url || untrailingslashit($url) === untrailingslashit($home)) continue;
        $entries[] = array('loc' => $url, 'lastmod' => blogpro_sitemap_modified($id));
    }
    return $entries;
}

function blogpro_sitemap_max_lastmod($entries) {
    $max = 0;
    foreach ($entries as $entry) {
        if (!empty($entry['lastmod'])) {
            $time = strtotime($entry['lastmod']);
            if ($time && $time > $max) $max = $time;
        }
    }
    return $max ? gmdate('c', $max) : '';
}

function blogpro_sitemap_post_entries($page) {
    $entries = array();
    foreach (blogpro_sitemap_post_ids($page) as $id) {
        $entries[] = array('loc' => get_permalink($id), 'lastmod' => blogpro_sitemap_modified($id), 'images' => blogpro_sitemap_images_for_post($id));
    }
    return $entries;
}

function blogpro_sitemap_render_urlset($entries) {
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">' . "\n";
    foreach ($entries as $entry) {
        if (empty($entry['loc'])) continue;
        echo "  <url><loc>" . blogpro_sitemap_xml_escape($entry['loc']) . '</loc>';
        if (!empty($entry['lastmod'])) echo '<lastmod>' . blogpro_sitemap_xml_escape($entry['lastmod']) . '</lastmod>';
        if (!empty($entry['images'])) {
            foreach ($entry['images'] as $img) {
                echo '<image:image><image:loc>' . blogpro_sitemap_xml_escape($img['loc']) . '</image:loc>';
                if (!empty($img['title'])) echo '<image:title>' . blogpro_sitemap_xml_escape($img['title']) . '</image:title>';
                echo '</image:image>';
            }
        }
        echo "</url>\n";
    }
    echo '</urlset>';
}

function blogpro_sitemap_render_index() {
    $count = blogpro_sitemap_count('post');
    $pages = blogpro_sitemap_page_entries();
    $post_chunks = (int) ceil($count / BLOGPRO_SITEMAP_CHUNK_SIZE);
    $page_chunks = (int) ceil(count($pages) / BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE);
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    for ($i = 1; $i <= $post_chunks; $i++) {
        $entries = blogpro_sitemap_post_entries($i);
        blogpro_sitemap_index_entry(home_url('/sitemap-posts-' . $i . '.xml'), blogpro_sitemap_max_lastmod($entries));
    }
    for ($i = 1; $i <= $page_chunks; $i++) {
        $chunk = array_slice($pages, ($i - 1) * BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE, BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE);
        blogpro_sitemap_index_entry(home_url('/sitemap-pages-' . $i . '.xml'), blogpro_sitemap_max_lastmod($chunk));
    }
    echo '</sitemapindex>';
}

function blogpro_sitemap_index_entry($url, $lastmod) {
    echo '<sitemap><loc>' . blogpro_sitemap_xml_escape($url) . '</loc>';
    if ($lastmod) echo '<lastmod>' . blogpro_sitemap_xml_escape($lastmod) . '</lastmod>';
    echo "</sitemap>\n";
}

function blogpro_maybe_render_sitemap() {
    $type = get_query_var('blogpro_sitemap');
    $raw_page = get_query_var('blogpro_sitemap_page');
    if (!$type && isset($_SERVER['REQUEST_URI'])) {
        $path = parse_url(wp_unslash($_SERVER['REQUEST_URI']), PHP_URL_PATH);
        if (preg_match('~/sitemap\.xml$~', $path)) $type = 'index';
        elseif (preg_match('~/sitemap-(posts|pages)(?:-([0-9]+))?\.xml$~', $path, $m)) {
            $type = $m[1];
            $raw_page = isset($m[2]) ? $m[2] : '1';
        }
    }
    if (!in_array($type, array('index', 'posts', 'pages'), true)) return;
    if ($type !== 'index' && ($raw_page === '' || $raw_page === null)) $raw_page = '1';
    if ($type !== 'index' && (!ctype_digit((string) $raw_page) || (int) $raw_page < 1)) {
        status_header(404);
        exit;
    }
    $page = $type === 'index' ? 1 : (int) $raw_page;
    $name = $type . ':' . $page;
    $key = blogpro_sitemap_cache_key($name);
    $cached = get_transient($key);
    if ($cached === false) {
        if ($type === 'posts') {
            $count = blogpro_sitemap_count('post');
            if ($page > (int) ceil($count / BLOGPRO_SITEMAP_CHUNK_SIZE)) { status_header(404); exit; }
        } elseif ($type === 'pages') {
            $pages = blogpro_sitemap_page_entries();
            if ($page > (int) ceil(count($pages) / BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE)) { status_header(404); exit; }
        }
        ob_start();
        if ($type === 'index') blogpro_sitemap_render_index();
        elseif ($type === 'posts') blogpro_sitemap_render_urlset(blogpro_sitemap_post_entries($page));
        else blogpro_sitemap_render_urlset(array_slice($pages, ($page - 1) * BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE, BLOGPRO_SITEMAP_PAGES_CHUNK_SIZE));
        $cached = ob_get_clean();
        set_transient($key, $cached, DAY_IN_SECONDS);
    }
    header('Content-Type: application/xml; charset=UTF-8');
    header('Cache-Control: public, max-age=3600');
    header('X-Robots-Tag: noindex');
    echo $cached;
    exit;
}
add_action('template_redirect', 'blogpro_maybe_render_sitemap', 0);
