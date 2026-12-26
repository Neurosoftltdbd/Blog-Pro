<?php
/**
 * Indexing Request — automatically and manually notifies Search Engines,
 * Generative Engines (Bing/Copilot/ChatGPT Search via IndexNow), feed/AI
 * aggregators (WebSub / PubSubHubbub), and optional custom webhooks (e.g.
 * Next.js ISR revalidation) whenever content is published or updated.
 *
 * Also serves the IndexNow verification key file virtually at /<key>.txt
 * and refreshes the theme's /sitemap.xml and /llms.txt caches.
 *
 * Lives under: Blog Pro → Indexing Request
 */
if ( ! defined( 'ABSPATH' ) ) exit;

define( 'BLOGPRO_IR_SETTINGS_OPTION', 'blogpro_indexing_request_settings' );
define( 'BLOGPRO_IR_LOG_OPTION',      'blogpro_indexing_request_log' );
define( 'BLOGPRO_IR_KEY_OPTION',      'blogpro_indexnow_key' );

/* ---------------------------------------------------------------------
 * 1. Dashboard Submenu (Blog Pro → Indexing Request)
 * ------------------------------------------------------------------- */

function blogpro_indexing_request_menu() {
	add_submenu_page(
		'blogpro-dashboard',
		__( 'Indexing Request', 'blog-pro' ),
		__( 'Indexing Request', 'blog-pro' ),
		'manage_options',
		'blogpro-indexing-request',
		'blogpro_render_indexing_request_page'
	);
}
add_action( 'admin_menu', 'blogpro_indexing_request_menu', 1000 );

/* ---------------------------------------------------------------------
 * 2. Settings & IndexNow Key Management
 * ------------------------------------------------------------------- */

function blogpro_ir_defaults() {
	return array(
		'auto_submit'     => 1,
		'enable_indexnow' => 1,
		'enable_websub'   => 1,
		'post_types'      => array( 'post', 'page' ),
		'webhooks'        => '',
	);
}

function blogpro_ir_get_settings() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$saved = get_option( BLOGPRO_IR_SETTINGS_OPTION, array() );
	if ( ! is_array( $saved ) ) {
		$saved = array();
	}
	$cache = wp_parse_args( $saved, blogpro_ir_defaults() );
	return $cache;
}

function blogpro_ir_get_indexnow_key() {
	static $cache = null;
	if ( null !== $cache ) {
		return $cache;
	}
	$key = (string) get_option( BLOGPRO_IR_KEY_OPTION, '' );
	if ( ! preg_match( '/^[a-f0-9]{32}$/', $key ) ) {
		$key = strtolower( md5( wp_generate_password( 32, true, true ) . home_url() . microtime( true ) ) );
		update_option( BLOGPRO_IR_KEY_OPTION, $key, false );
	}
	$cache = $key;
	return $cache;
}

function blogpro_ir_regenerate_key() {
	$key = strtolower( md5( wp_generate_password( 32, true, true ) . home_url() . microtime( true ) ) );
	update_option( BLOGPRO_IR_KEY_OPTION, $key, false );
	// Note: the memoized key in blogpro_ir_get_indexnow_key() still holds
	// the pre-regeneration value for the rest of this request; the
	// settings-save flow redirects right after, so the next request
	// picks up the new key. Acceptable and intentional.
	blogpro_ir_register_key_rewrite();
	flush_rewrite_rules( false );
	return $key;
}

function blogpro_ir_get_log() {
	$log = get_option( BLOGPRO_IR_LOG_OPTION, array() );
	return is_array( $log ) ? $log : array();
}

function blogpro_ir_add_log( $service, $urls, $status, $code, $message ) {
	$log = blogpro_ir_get_log();
	array_unshift( $log, array(
		'time'    => time(),
		'service' => (string) $service,
		'urls'    => array_values( array_slice( (array) $urls, 0, 10 ) ),
		'count'   => count( (array) $urls ),
		'status'  => (string) $status, // ok | error | skipped
		'code'    => (int) $code,
		'message' => (string) $message,
	) );
	$log = array_slice( $log, 0, 50 );
	update_option( BLOGPRO_IR_LOG_OPTION, $log, false );
}

/* ---------------------------------------------------------------------
 * 3. Virtual /<key>.txt Endpoint & WebSub RSS <link rel="hub">
 * ------------------------------------------------------------------- */

function blogpro_ir_register_key_rewrite() {
	$key = blogpro_ir_get_indexnow_key();
	add_rewrite_rule( '^' . preg_quote( $key, '/' ) . '\.txt$', 'index.php?blogpro_indexnow_key=1', 'top' );
}
add_action( 'init', 'blogpro_ir_register_key_rewrite' );

add_filter( 'query_vars', function ( $vars ) {
	$vars[] = 'blogpro_indexnow_key';
	return $vars;
} );

function blogpro_ir_maybe_flush_key_rewrite() {
	$key     = blogpro_ir_get_indexnow_key();
	$pattern = '^' . preg_quote( $key, '/' ) . '\.txt$';
	$rules   = blogpro_rewrite_rules_cached();
	if ( ! is_array( $rules ) || ! isset( $rules[ $pattern ] ) ) {
		flush_rewrite_rules( false );
	}
}
add_action( 'wp_loaded', 'blogpro_ir_maybe_flush_key_rewrite' );

add_action( 'parse_request', function ( $wp ) {
	if ( empty( $wp->query_vars['blogpro_indexnow_key'] ) ) {
		return;
	}
	$key = blogpro_ir_get_indexnow_key();
	status_header( 200 );
	header( 'Content-Type: text/plain; charset=utf-8' );
	header( 'Cache-Control: public, max-age=86400' );
	echo $key; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- hex key string.
	exit;
} );

/**
 * Advertise WebSub hub in RSS2 & Atom feeds so Google/AI/news feed
 * consumers subscribe to instant push notifications.
 */
function blogpro_ir_feed_hub_link() {
	$settings = blogpro_ir_get_settings();
	if ( empty( $settings['enable_websub'] ) ) {
		return;
	}
	echo '<atom:link rel="hub" href="https://pubsubhubbub.appspot.com/" />' . "\n";
	echo '<atom:link rel="hub" href="https://pubsubhubbub.superfeedr.com/" />' . "\n";
}
add_action( 'rss2_head', 'blogpro_ir_feed_hub_link' );

function blogpro_ir_atom_hub_link() {
	$settings = blogpro_ir_get_settings();
	if ( empty( $settings['enable_websub'] ) ) {
		return;
	}
	echo '<link rel="hub" href="https://pubsubhubbub.appspot.com/" />' . "\n";
	echo '<link rel="hub" href="https://pubsubhubbub.superfeedr.com/" />' . "\n";
}
add_action( 'atom_head', 'blogpro_ir_atom_hub_link' );

/* ---------------------------------------------------------------------
 * 4. Submission Engines (IndexNow, WebSub, Sitemap/llms, Webhooks)
 * ------------------------------------------------------------------- */

function blogpro_ir_is_local_environment() {
	$host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	return in_array( $host, array( 'localhost', '127.0.0.1', '::1', '' ), true )
		|| (bool) preg_match( '/\.(local|test|localhost)$/i', $host );
}

/**
 * Submit one or more URLs to IndexNow (Bing, Copilot, ChatGPT Search, Yandex, Seznam).
 *
 * @param string[] $urls
 * @param bool     $force_local Allow submitting even when site host looks local.
 * @return array{ok: bool, code: int, message: string}
 */
function blogpro_ir_submit_indexnow( $urls, $force_local = false ) {
	$urls = array_values( array_unique( array_filter( array_map( 'esc_url_raw', (array) $urls ) ) ) );
	// IndexNow requires URLs on the key host — drop anything off-host
	// (manual submissions included) instead of sending doomed URLs.
	$home_host = strtolower( (string) wp_parse_url( home_url(), PHP_URL_HOST ) );
	$urls      = array_values( array_filter( $urls, function ( $u ) use ( $home_host ) {
		return '' !== $home_host && strtolower( (string) wp_parse_url( $u, PHP_URL_HOST ) ) === $home_host;
	} ) );
	if ( empty( $urls ) ) {
		return array( 'ok' => false, 'code' => 0, 'message' => __( 'No valid URLs provided.', 'blog-pro' ) );
	}

	if ( '0' == get_option( 'blog_public', 1 ) ) {
		$msg = __( 'Skipped: Search engines are discouraged in Settings → Reading.', 'blog-pro' );
		blogpro_ir_add_log( 'IndexNow', $urls, 'skipped', 0, $msg );
		return array( 'ok' => false, 'code' => 0, 'message' => $msg );
	}

	if ( ! $force_local && blogpro_ir_is_local_environment() ) {
		$msg = __( 'Skipped on local/dev host (IndexNow requires a publicly reachable domain).', 'blog-pro' );
		blogpro_ir_add_log( 'IndexNow', $urls, 'skipped', 0, $msg );
		return array( 'ok' => false, 'code' => 0, 'message' => $msg );
	}

	$key  = blogpro_ir_get_indexnow_key();
	$host = (string) wp_parse_url( home_url(), PHP_URL_HOST );
	$port = wp_parse_url( home_url(), PHP_URL_PORT );
	if ( $port ) {
		$host .= ':' . (int) $port;
	}

	$payload = array(
		'host'        => $host,
		'key'         => $key,
		'keyLocation' => home_url( '/' . $key . '.txt' ),
		'urlList'     => array_slice( $urls, 0, 10000 ),
	);

	$res = wp_remote_post( 'https://api.indexnow.org/indexnow', array(
		'timeout' => 10,
		'headers' => array( 'Content-Type' => 'application/json; charset=utf-8' ),
		'body'    => wp_json_encode( $payload, JSON_UNESCAPED_SLASHES ),
	) );

	if ( is_wp_error( $res ) ) {
		$msg = $res->get_error_message();
		blogpro_ir_add_log( 'IndexNow', $urls, 'error', 0, $msg );
		return array( 'ok' => false, 'code' => 0, 'message' => $msg );
	}

	$code = (int) wp_remote_retrieve_response_code( $res );
	$ok   = in_array( $code, array( 200, 202 ), true );
	$msg  = $ok
		? sprintf( __( 'Accepted (HTTP %d) — Bing/GE/AI notified.', 'blog-pro' ), $code )
		: sprintf( __( 'HTTP %d: %s', 'blog-pro' ), $code, trim( wp_strip_all_tags( (string) wp_remote_retrieve_body( $res ) ) ) );

	blogpro_ir_add_log( 'IndexNow', $urls, $ok ? 'ok' : 'error', $code, $msg );
	return array( 'ok' => $ok, 'code' => $code, 'message' => $msg );
}

/**
 * Ping WebSub / PubSubHubbub hubs so RSS/Atom & real-time AI/feed crawlers fetch updates immediately.
 *
 * @param string[] $feed_urls
 * @param bool     $force_local
 * @return array{ok: bool, code: int, message: string}
 */
function blogpro_ir_ping_websub( $feed_urls = array(), $force_local = false ) {
	if ( empty( $feed_urls ) ) {
		$feed_urls = array( get_bloginfo( 'rss2_url' ), get_bloginfo( 'atom_url' ) );
	}
	$feed_urls = array_values( array_unique( array_filter( $feed_urls ) ) );

	if ( '0' == get_option( 'blog_public', 1 ) ) {
		$msg = __( 'Skipped: Search engines are discouraged in Settings → Reading.', 'blog-pro' );
		blogpro_ir_add_log( 'WebSub', $feed_urls, 'skipped', 0, $msg );
		return array( 'ok' => false, 'code' => 0, 'message' => $msg );
	}

	if ( ! $force_local && blogpro_ir_is_local_environment() ) {
		$msg = __( 'Skipped on local/dev host (WebSub requires a publicly reachable feed URL).', 'blog-pro' );
		blogpro_ir_add_log( 'WebSub', $feed_urls, 'skipped', 0, $msg );
		return array( 'ok' => false, 'code' => 0, 'message' => $msg );
	}

	$hubs = apply_filters( 'blogpro_ir_websub_hubs', array(
		'https://pubsubhubbub.appspot.com/',
		'https://pubsubhubbub.superfeedr.com/',
	) );

	$any_ok   = false;
	$last_code = 0;
	$notes    = array();

	foreach ( $hubs as $hub ) {
		foreach ( $feed_urls as $furl ) {
			$res = wp_remote_post( $hub, array(
				'timeout' => 6,
				'body'    => array(
					'hub.mode' => 'publish',
					'hub.url'  => $furl,
				),
			) );
			if ( is_wp_error( $res ) ) {
				$notes[] = wp_parse_url( $hub, PHP_URL_HOST ) . ': ' . $res->get_error_message();
				continue;
			}
			$code = (int) wp_remote_retrieve_response_code( $res );
			$last_code = $code;
			if ( $code >= 200 && $code < 300 ) {
				$any_ok = true;
			}
			$notes[] = wp_parse_url( $hub, PHP_URL_HOST ) . ' (HTTP ' . $code . ')';
		}
	}

	$msg = implode( ' · ', array_unique( $notes ) );
	blogpro_ir_add_log( 'WebSub', $feed_urls, $any_ok ? 'ok' : 'error', $last_code, $msg );
	return array( 'ok' => $any_ok, 'code' => $last_code, 'message' => $msg );
}

/**
 * Notify custom GE / AI / Next.js ISR revalidation webhooks configured in settings.
 *
 * @param string[] $urls
 * @param int      $post_id
 * @return void
 */
function blogpro_ir_notify_webhooks( $urls, $post_id = 0 ) {
	$settings = blogpro_ir_get_settings();
	$raw      = trim( (string) $settings['webhooks'] );
	if ( '' === $raw ) {
		return;
	}

	$payload = array(
		'event'     => 'content_published',
		'post_id'   => (int) $post_id,
		'slug'      => $post_id ? (string) get_post_field( 'post_name', $post_id ) : '',
		'urls'      => array_values( (array) $urls ),
		'sitemap'   => home_url( '/sitemap.xml' ),
		'llms_txt'  => home_url( '/llms.txt' ),
		'timestamp' => gmdate( 'c' ),
	);

	foreach ( preg_split( '/\r\n|\r|\n/', $raw ) as $line ) {
		$hook = esc_url_raw( trim( $line ) );
		if ( '' === $hook || ! preg_match( '#^https?://#i', $hook ) ) {
			continue;
		}
		$args = array(
			'timeout'   => 6,
			'sslverify' => ! blogpro_ir_is_local_environment(),
			'headers'   => array( 'Content-Type' => 'application/json; charset=utf-8' ),
			'body'      => wp_json_encode( $payload, JSON_UNESCAPED_SLASHES ),
		);
		// Non-local: wp_safe_remote_post rejects private/link-local hosts,
		// so a saved webhook URL can't be used to probe internal services.
		$res = blogpro_ir_is_local_environment()
			? wp_remote_post( $hook, $args )
			: wp_safe_remote_post( $hook, $args );
		if ( is_wp_error( $res ) ) {
			blogpro_ir_add_log( 'Webhook', array( $hook ), 'error', 0, $res->get_error_message() );
		} else {
			$code = (int) wp_remote_retrieve_response_code( $res );
			$ok   = ( $code >= 200 && $code < 300 );
			blogpro_ir_add_log( 'Webhook', array( $hook ), $ok ? 'ok' : 'error', $code, sprintf( 'HTTP %d', $code ) );
		}
	}
}

/**
 * Refresh theme discovery caches (/sitemap.xml and /llms.txt) and ping enabled engines.
 *
 * @param int  $post_id
 * @param bool $manual
 * @return array
 */
function blogpro_ir_notify_for_post( $post_id, $manual = false ) {
	$post = get_post( $post_id );
	if ( ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
		return array( 'ok' => false, 'message' => __( 'Post is not published.', 'blog-pro' ) );
	}
	if ( ! empty( $post->post_password ) || '1' === get_post_meta( $post_id, '_blogpro_noindex', true ) ) {
		$msg = __( 'Skipped: Post is password-protected or marked _blogpro_noindex.', 'blog-pro' );
		blogpro_ir_add_log( 'Policy', array( get_permalink( $post_id ) ), 'skipped', 0, $msg );
		return array( 'ok' => false, 'message' => $msg );
	}

	// Always refresh sitemap & llms.txt caches first so crawlers see up-to-date data.
	if ( function_exists( 'blogpro_sitemap_clear_cache' ) ) {
		blogpro_sitemap_clear_cache();
	}
	if ( function_exists( 'blogpro_llm_invalidate' ) ) {
		blogpro_llm_invalidate( $post_id );
	}

	$urls = array( get_permalink( $post_id ) );
	// Also notify category archive URLs so hubs update alongside the post.
	if ( 'post' === $post->post_type ) {
		foreach ( wp_get_post_categories( $post_id ) as $cid ) {
			// Thin category archives (<=1 post) are noindexed — don't submit them.
			$term = get_term( $cid );
			if ( ! $term || is_wp_error( $term ) || ( isset( $term->count ) && (int) $term->count <= 1 ) ) {
				continue;
			}
			$clink = get_category_link( $cid );
			if ( $clink && ! is_wp_error( $clink ) ) {
				$urls[] = $clink;
			}
		}
	}

	$settings = blogpro_ir_get_settings();
	$messages = array();
	$any_ok   = false;

	if ( ! empty( $settings['enable_indexnow'] ) ) {
		$r = blogpro_ir_submit_indexnow( $urls, $manual );
		$messages[] = 'IndexNow: ' . $r['message'];
		if ( $r['ok'] ) $any_ok = true;
	}
	if ( ! empty( $settings['enable_websub'] ) ) {
		$r = blogpro_ir_ping_websub( array(), $manual );
		$messages[] = 'WebSub: ' . $r['message'];
		if ( $r['ok'] ) $any_ok = true;
	}
	blogpro_ir_notify_webhooks( $urls, $post_id );

	// Stamp the cooldown only on an accepted ping — stamping failures
	// would suppress legitimate retries for the next 10 minutes.
	if ( $any_ok ) {
		update_post_meta( $post_id, '_blogpro_last_index_ping', time() );
	}

	return array(
		'ok'      => $any_ok,
		'message' => implode( ' | ', $messages ),
	);
}

/* ---------------------------------------------------------------------
 * 5. Automatic Background Scheduling on Publish / Update
 * ------------------------------------------------------------------- */

function blogpro_ir_schedule_on_publish( $post_id, $post, $update ) {
	if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
		return;
	}
	if ( wp_is_post_revision( $post_id ) || ! $post instanceof WP_Post || 'publish' !== $post->post_status ) {
		return;
	}

	$settings = blogpro_ir_get_settings();
	if ( empty( $settings['auto_submit'] ) ) {
		return;
	}
	if ( ! in_array( $post->post_type, (array) $settings['post_types'], true ) ) {
		return;
	}
	if ( ! empty( $post->post_password ) || '1' === get_post_meta( $post_id, '_blogpro_noindex', true ) ) {
		return;
	}

	// Cooldown on updates (10 minutes) so rapid Gutenberg saves don't spam APIs.
	if ( $update ) {
		$last = (int) get_post_meta( $post_id, '_blogpro_last_index_ping', true );
		if ( $last && ( time() - $last ) < 600 ) {
			return;
		}
	}

	// Non-blocking background job (runs 5s after save so post meta is committed).
	if ( ! wp_next_scheduled( 'blogpro_ir_process_post', array( (int) $post_id ) ) ) {
		wp_schedule_single_event( time() + 5, 'blogpro_ir_process_post', array( (int) $post_id ) );
	}
}
add_action( 'save_post', 'blogpro_ir_schedule_on_publish', 30, 3 );

add_action( 'blogpro_ir_process_post', function ( $post_id ) {
	blogpro_ir_notify_for_post( (int) $post_id, false );
} );

/* ---------------------------------------------------------------------
 * 6. Quick "Request Indexing" Row Action on Posts/Pages List
 * ------------------------------------------------------------------- */

function blogpro_ir_row_action( $actions, $post ) {
	if ( ! current_user_can( 'manage_options' ) || 'publish' !== $post->post_status ) {
		return $actions;
	}
	$settings = blogpro_ir_get_settings();
	if ( ! in_array( $post->post_type, (array) $settings['post_types'], true ) ) {
		return $actions;
	}
	$url = wp_nonce_url(
		add_query_arg(
			array(
				'page'             => 'blogpro-indexing-request',
				'blogpro_ir_ping'  => (int) $post->ID,
			),
			admin_url( 'admin.php' )
		),
		'blogpro_ir_ping_' . (int) $post->ID
	);
	$actions['blogpro_ir_ping'] = '<a href="' . esc_url( $url ) . '">' . esc_html__( 'Request Indexing', 'blog-pro' ) . '</a>';
	return $actions;
}
add_filter( 'post_row_actions', 'blogpro_ir_row_action', 10, 2 );
add_filter( 'page_row_actions', 'blogpro_ir_row_action', 10, 2 );

/* ---------------------------------------------------------------------
 * 7. Admin Form Handlers & AJAX Batch Submit
 * ------------------------------------------------------------------- */

function blogpro_ir_handle_admin_actions() {
	if ( ! isset( $_GET['page'] ) || 'blogpro-indexing-request' !== sanitize_key( $_GET['page'] ) ) {
		return;
	}
	if ( ! current_user_can( 'manage_options' ) ) {
		return;
	}

	$base = admin_url( 'admin.php?page=blogpro-indexing-request' );

	// Save settings.
	if ( isset( $_POST['blogpro_ir_save_settings'] ) ) {
		check_admin_referer( 'blogpro_ir_settings', 'blogpro_ir_settings_nonce' );
		$types = isset( $_POST['post_types'] ) ? array_map( 'sanitize_key', (array) wp_unslash( $_POST['post_types'] ) ) : array( 'post' );
		$types = array_values( array_intersect( $types, array( 'post', 'page' ) ) );
		if ( empty( $types ) ) {
			$types = array( 'post' );
		}

		update_option( BLOGPRO_IR_SETTINGS_OPTION, array(
			'auto_submit'     => ! empty( $_POST['auto_submit'] ) ? 1 : 0,
			'enable_indexnow' => ! empty( $_POST['enable_indexnow'] ) ? 1 : 0,
			'enable_websub'   => ! empty( $_POST['enable_websub'] ) ? 1 : 0,
			'post_types'      => $types,
			'webhooks'        => isset( $_POST['webhooks'] ) ? sanitize_textarea_field( wp_unslash( $_POST['webhooks'] ) ) : '',
		), false );

		wp_safe_redirect( add_query_arg( 'ir_msg', 'saved', $base ) );
		exit;
	}

	// Regenerate IndexNow key.
	if ( isset( $_POST['blogpro_ir_regen_key'] ) ) {
		check_admin_referer( 'blogpro_ir_settings', 'blogpro_ir_settings_nonce' );
		blogpro_ir_regenerate_key();
		wp_safe_redirect( add_query_arg( 'ir_msg', 'key_regen', $base ) );
		exit;
	}

	// Manual URL list submission.
	if ( isset( $_POST['blogpro_ir_submit_urls'] ) ) {
		check_admin_referer( 'blogpro_ir_manual', 'blogpro_ir_manual_nonce' );
		$raw_urls = isset( $_POST['manual_urls'] ) ? sanitize_textarea_field( wp_unslash( $_POST['manual_urls'] ) ) : '';
		$urls     = array();
		foreach ( preg_split( '/\r\n|\r|\n/', $raw_urls ) as $line ) {
			$u = esc_url_raw( trim( $line ) );
			if ( '' !== $u && preg_match( '#^https?://#i', $u ) ) {
				$urls[] = $u;
			}
		}
		if ( ! empty( $urls ) ) {
			$settings = blogpro_ir_get_settings();
			if ( ! empty( $settings['enable_indexnow'] ) ) {
				blogpro_ir_submit_indexnow( $urls, true );
			}
			if ( ! empty( $settings['enable_websub'] ) ) {
				blogpro_ir_ping_websub( array(), true );
			}
			blogpro_ir_notify_webhooks( $urls, 0 );
		}
		wp_safe_redirect( add_query_arg( 'ir_msg', empty( $urls ) ? 'no_urls' : 'submitted', $base ) );
		exit;
	}

	// Bulk submit recent/all indexable posts + sitemap/llms refresh.
	if ( isset( $_POST['blogpro_ir_submit_all'] ) ) {
		check_admin_referer( 'blogpro_ir_manual', 'blogpro_ir_manual_nonce' );
		$settings = blogpro_ir_get_settings();
		$posts = get_posts( array(
			'post_type'      => (array) $settings['post_types'],
			'post_status'    => 'publish',
			'has_password'   => false,
			'posts_per_page' => 200,
			'fields'         => 'ids',
			'orderby'        => 'modified',
			'order'          => 'DESC',
		) );
		$urls = array( home_url( '/' ) );
		foreach ( $posts as $pid ) {
			if ( '1' === get_post_meta( $pid, '_blogpro_noindex', true ) ) {
				continue;
			}
			$urls[] = get_permalink( $pid );
		}
		if ( function_exists( 'blogpro_sitemap_clear_cache' ) ) {
			blogpro_sitemap_clear_cache();
		}
		if ( function_exists( 'blogpro_llm_invalidate' ) ) {
			blogpro_llm_invalidate();
		}
		if ( ! empty( $settings['enable_indexnow'] ) ) {
			blogpro_ir_submit_indexnow( $urls, true );
		}
		if ( ! empty( $settings['enable_websub'] ) ) {
			blogpro_ir_ping_websub( array(), true );
		}
		blogpro_ir_notify_webhooks( $urls, 0 );
		wp_safe_redirect( add_query_arg( 'ir_msg', 'submitted_all', $base ) );
		exit;
	}

	// Single post row-action ping.
	if ( isset( $_GET['blogpro_ir_ping'] ) ) {
		$pid = absint( $_GET['blogpro_ir_ping'] );
		check_admin_referer( 'blogpro_ir_ping_' . $pid );
		blogpro_ir_notify_for_post( $pid, true );
		wp_safe_redirect( add_query_arg( 'ir_msg', 'submitted', $base ) );
		exit;
	}

	// Clear log.
	if ( isset( $_GET['blogpro_ir_clear_log'] ) ) {
		check_admin_referer( 'blogpro_ir_clear_log' );
		delete_option( BLOGPRO_IR_LOG_OPTION );
		wp_safe_redirect( add_query_arg( 'ir_msg', 'cleared', $base ) );
		exit;
	}
}
add_action( 'admin_init', 'blogpro_ir_handle_admin_actions' );

/* ---------------------------------------------------------------------
 * 8. Dashboard Page Renderer
 * ------------------------------------------------------------------- */

function blogpro_render_indexing_request_page() {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Not allowed.', 'blog-pro' ) );
	}

	$settings = blogpro_ir_get_settings();
	$key      = blogpro_ir_get_indexnow_key();
	$key_url  = home_url( '/' . $key . '.txt' );
	$log      = blogpro_ir_get_log();
	$base     = admin_url( 'admin.php?page=blogpro-indexing-request' );
	$msg      = isset( $_GET['ir_msg'] ) ? sanitize_key( $_GET['ir_msg'] ) : '';
	?>
	<style>
	.bpir-wrap{ max-width:1120px; }
	.bpir-grid{ display:grid; grid-template-columns:1fr 1fr; gap:16px; margin:16px 0; }
	@media(max-width:900px){ .bpir-grid{ grid-template-columns:1fr; } }
	.bpir-card{ background:#fff; border:1px solid #dcdcde; border-radius:8px; padding:16px 18px; margin-bottom:16px; }
	.bpir-card h2{ margin-top:0; font-size:15px; border-bottom:1px solid #f0f0f1; padding-bottom:8px; }
	.bpir-badge{ display:inline-block; font-size:11px; font-weight:600; text-transform:uppercase; padding:2px 7px; border-radius:4px; color:#fff; }
	.bpir-badge.ok{ background:#008a20; }
	.bpir-badge.error{ background:#d63638; }
	.bpir-badge.skipped{ background:#646970; }
	.bpir-code{ font-family:ui-monospace,SFMono-Regular,Consolas,monospace; background:#f6f7f7; padding:3px 7px; border-radius:4px; font-size:12px; word-break:break-all; }
	.bpir-table{ width:100%; border-collapse:collapse; }
	.bpir-table th, .bpir-table td{ text-align:left; padding:9px 10px; border-bottom:1px solid #f0f0f1; font-size:12.5px; vertical-align:top; }
	.bpir-table th{ background:#f6f7f7; font-weight:600; }
	</style>

	<div class="wrap bpir-wrap">
		<h1><?php esc_html_e( 'Indexing Request — Search, GE & AI Notification', 'blog-pro' ); ?></h1>
		<p class="description">
			<?php esc_html_e( 'Automatically informs Bing / Microsoft Copilot / ChatGPT Search (IndexNow), RSS & AI feed hubs (WebSub), /sitemap.xml, /llms.txt, and optional Next.js/custom webhooks whenever you publish or update content.', 'blog-pro' ); ?>
		</p>

		<?php if ( 'saved' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Indexing settings saved.', 'blog-pro' ); ?></p></div>
		<?php elseif ( 'key_regen' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'IndexNow API key regenerated and rewrite rules flushed.', 'blog-pro' ); ?></p></div>
		<?php elseif ( 'submitted' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Indexing notification dispatched. Check the submission log below for status.', 'blog-pro' ); ?></p></div>
		<?php elseif ( 'submitted_all' === $msg ) : ?>
			<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Batch indexing notification dispatched and sitemap/llms.txt caches refreshed.', 'blog-pro' ); ?></p></div>
		<?php elseif ( 'no_urls' === $msg ) : ?>
			<div class="notice notice-warning is-dismissible"><p><?php esc_html_e( 'Please enter at least one valid http(s) URL.', 'blog-pro' ); ?></p></div>
		<?php elseif ( 'cleared' === $msg ) : ?>
			<div class="notice notice-info is-dismissible"><p><?php esc_html_e( 'Submission log cleared.', 'blog-pro' ); ?></p></div>
		<?php endif; ?>

		<?php if ( '0' == get_option( 'blog_public', 1 ) ) : ?>
			<div class="notice notice-error"><p>
				<strong><?php esc_html_e( 'Search engines are currently blocked!', 'blog-pro' ); ?></strong>
				<?php esc_html_e( '"Discourage search engines from indexing this site" is checked in Settings → Reading, so automatic indexing pings are paused.', 'blog-pro' ); ?>
			</p></div>
		<?php endif; ?>

		<div class="bpir-grid">
			<div class="bpir-card">
				<h2><?php esc_html_e( 'Manual & Bulk Indexing Request', 'blog-pro' ); ?></h2>
				<form method="post" action="<?php echo esc_url( $base ); ?>">
					<?php wp_nonce_field( 'blogpro_ir_manual', 'blogpro_ir_manual_nonce' ); ?>
					<p>
						<label for="bpir-manual-urls"><strong><?php esc_html_e( 'Submit specific URLs (one per line):', 'blog-pro' ); ?></strong></label>
					</p>
					<textarea id="bpir-manual-urls" name="manual_urls" rows="5" class="large-text code" placeholder="<?php echo esc_attr( home_url( '/sample-post/' ) ); ?>"></textarea>
					<p class="description">
						<?php esc_html_e( 'Submits immediately to enabled IndexNow (Bing, Copilot, ChatGPT Search, Yandex), WebSub hubs, and custom webhooks.', 'blog-pro' ); ?>
					</p>
					<p style="display:flex;gap:8px;flex-wrap:wrap;">
						<button type="submit" name="blogpro_ir_submit_urls" value="1" class="button button-primary"><?php esc_html_e( 'Submit URLs Now', 'blog-pro' ); ?></button>
						<button type="submit" name="blogpro_ir_submit_all" value="1" class="button"><?php esc_html_e( 'Submit All Indexable Posts & Refresh Sitemap/llms.txt', 'blog-pro' ); ?></button>
					</p>
				</form>

				<hr style="margin:14px 0;">
				<p class="description" style="margin:0;">
					<strong><?php esc_html_e( 'About Google Indexing:', 'blog-pro' ); ?></strong>
					<?php esc_html_e( 'Google retired its unauthenticated sitemap ping endpoint in 2023. Blog Pro keeps Googlebot & Gemini informed automatically via fresh /sitemap.xml lastmod dates, WebSub RSS push, and /llms.txt. You can also inspect URLs directly in Search Console.', 'blog-pro' ); ?>
					<a href="https://search.google.com/search-console" target="_blank" rel="noopener noreferrer"><?php esc_html_e( 'Google Search Console', 'blog-pro' ); ?> &rarr;</a>
				</p>
			</div>

			<div class="bpir-card">
				<h2><?php esc_html_e( 'Auto-Notification & Protocol Settings', 'blog-pro' ); ?></h2>
				<form method="post" action="<?php echo esc_url( $base ); ?>">
					<?php wp_nonce_field( 'blogpro_ir_settings', 'blogpro_ir_settings_nonce' ); ?>
					<p>
						<label>
							<input type="checkbox" name="auto_submit" value="1" <?php checked( 1, (int) $settings['auto_submit'] ); ?>>
							<strong><?php esc_html_e( 'Automatically notify after publishing or updating content', 'blog-pro' ); ?></strong>
						</label>
						<br><span class="description"><?php esc_html_e( 'Runs asynchronously in WP-Cron (5s after save, 10-min update cooldown) — never slows down saving posts.', 'blog-pro' ); ?></span>
					</p>
					<p>
						<label>
							<input type="checkbox" name="enable_indexnow" value="1" <?php checked( 1, (int) $settings['enable_indexnow'] ); ?>>
							<?php esc_html_e( 'IndexNow (Bing, Microsoft Copilot, ChatGPT Search, Yandex, Seznam)', 'blog-pro' ); ?>
						</label>
					</p>
					<p>
						<label>
							<input type="checkbox" name="enable_websub" value="1" <?php checked( 1, (int) $settings['enable_websub'] ); ?>>
							<?php esc_html_e( 'WebSub / PubSubHubbub (Google/AI real-time RSS & Atom hub push)', 'blog-pro' ); ?>
						</label>
					</p>
					<p>
						<strong><?php esc_html_e( 'Post types:', 'blog-pro' ); ?></strong>&nbsp;
						<label><input type="checkbox" name="post_types[]" value="post" <?php checked( in_array( 'post', (array) $settings['post_types'], true ) ); ?>> <?php esc_html_e( 'Posts', 'blog-pro' ); ?></label>&nbsp;&nbsp;
						<label><input type="checkbox" name="post_types[]" value="page" <?php checked( in_array( 'page', (array) $settings['post_types'], true ) ); ?>> <?php esc_html_e( 'Pages', 'blog-pro' ); ?></label>
					</p>
					<p>
						<label for="bpir-webhooks"><strong><?php esc_html_e( 'Custom Revalidate / GE / AI Webhooks (optional, one URL per line):', 'blog-pro' ); ?></strong></label><br>
						<textarea id="bpir-webhooks" name="webhooks" rows="3" class="large-text code" placeholder="https://your-nextjs-site.com/api/revalidate"><?php echo esc_textarea( $settings['webhooks'] ); ?></textarea>
						<span class="description"><?php esc_html_e( 'Receives a JSON POST with {event, post_id, slug, urls, sitemap, llms_txt, timestamp}.', 'blog-pro' ); ?></span>
					</p>
					<p>
						<strong><?php esc_html_e( 'IndexNow Key:', 'blog-pro' ); ?></strong>
						<span class="bpir-code"><?php echo esc_html( $key ); ?></span><br>
						<span class="description">
							<?php esc_html_e( 'Virtual key file:', 'blog-pro' ); ?>
							<a href="<?php echo esc_url( $key_url ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html( $key_url ); ?></a>
						</span>
					</p>
					<p style="display:flex;gap:8px;flex-wrap:wrap;">
						<button type="submit" name="blogpro_ir_save_settings" value="1" class="button button-primary"><?php esc_html_e( 'Save Settings', 'blog-pro' ); ?></button>
						<button type="submit" name="blogpro_ir_regen_key" value="1" class="button"><?php esc_html_e( 'Regenerate IndexNow Key', 'blog-pro' ); ?></button>
					</p>
				</form>
			</div>
		</div>

		<div class="bpir-card">
			<div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px;">
				<h2 style="margin:0;border:0;padding:0;"><?php esc_html_e( 'Recent Submission Log (last 50)', 'blog-pro' ); ?></h2>
				<?php if ( ! empty( $log ) ) : ?>
					<a href="<?php echo esc_url( wp_nonce_url( add_query_arg( 'blogpro_ir_clear_log', '1', $base ), 'blogpro_ir_clear_log' ) ); ?>" class="button button-small"><?php esc_html_e( 'Clear Log', 'blog-pro' ); ?></a>
				<?php endif; ?>
			</div>
			<table class="bpir-table">
				<thead>
					<tr>
						<th style="width:150px;"><?php esc_html_e( 'Time', 'blog-pro' ); ?></th>
						<th style="width:95px;"><?php esc_html_e( 'Service', 'blog-pro' ); ?></th>
						<th style="width:95px;"><?php esc_html_e( 'Status', 'blog-pro' ); ?></th>
						<th><?php esc_html_e( 'URLs', 'blog-pro' ); ?></th>
						<th><?php esc_html_e( 'Response', 'blog-pro' ); ?></th>
					</tr>
				</thead>
				<tbody>
					<?php if ( empty( $log ) ) : ?>
						<tr><td colspan="5"><?php esc_html_e( 'No indexing requests logged yet.', 'blog-pro' ); ?></td></tr>
					<?php else : ?>
						<?php foreach ( $log as $entry ) : ?>
							<tr>
								<td><?php echo esc_html( wp_date( 'Y-m-d H:i:s', (int) $entry['time'] ) ); ?></td>
								<td><strong><?php echo esc_html( $entry['service'] ); ?></strong></td>
								<td>
									<span class="bpir-badge <?php echo esc_attr( $entry['status'] ); ?>">
										<?php echo esc_html( $entry['status'] ); ?>
									</span>
								</td>
								<td>
									<?php foreach ( (array) $entry['urls'] as $u ) : ?>
										<div class="bpir-code" style="margin-bottom:3px;"><?php echo esc_html( $u ); ?></div>
									<?php endforeach; ?>
									<?php if ( (int) $entry['count'] > count( (array) $entry['urls'] ) ) : ?>
										<span class="description"><?php printf( esc_html__( '+ %d more URLs', 'blog-pro' ), (int) $entry['count'] - count( (array) $entry['urls'] ) ); ?></span>
									<?php endif; ?>
								</td>
								<td><?php echo esc_html( $entry['message'] ); ?></td>
							</tr>
						<?php endforeach; ?>
					<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php
}
