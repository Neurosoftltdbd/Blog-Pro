<?php
/**
 * Force WebP serving across WordPress's core image functions.
 *
 * Every core image API (wp_get_attachment_image, the_post_thumbnail,
 * wp_get_attachment_image_url, get_the_post_thumbnail_url, etc.) flows
 * through the wp_get_attachment_image_src filter, so intercepting it here
 * swaps every returned URL to the WebP equivalent (or master WebP)
 * created by inc/media-optimize.php.
 *
 * This only rewrites the URL. It never deletes or renames anything, and it
 * silently falls back to the original file when no WebP exists
 * (older uploads without WebP, native .webp attachments, non-image files).
 *
 * Master existence comes from the attachment-meta variant manifest
 * (inc/media-optimize.php) when present — one postmeta read, primed by
 * the object cache — and specific-size twins are memoized per stem, so
 * repeated calls for the same attachment do no disk stats.
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_filter( 'wp_get_attachment_image_src', 'blogpro_force_webp_src', 10, 4 );

function blogpro_force_webp_src( $image, $attachment_id, $size, $icon ) {
	// $image = array( url, width, height, is_intermediate ) or false.
	if ( ! $image || empty( $image[0] ) ) return $image;

	// Already a WebP URL: nothing to do. Library is WebP-only, so this is the normal case.
	$url = $image[0];
	if ( preg_match( '/\.webp$/i', $url ) ) return $image;

	// Static caches: resolve attachment paths/masters once per attachment
	// per request, and specific-size twins once per (attachment, stem).
	static $blogpro_webp_cache = array();
	static $blogpro_webp_stem  = array();

	if ( ! array_key_exists( $attachment_id, $blogpro_webp_cache ) ) {
		$file = get_attached_file( $attachment_id );
		if ( ! $file ) {
			$blogpro_webp_cache[ $attachment_id ] = false;
		} else {
			$dir    = pathinfo( $file, PATHINFO_DIRNAME );
			$stem   = pathinfo( $file, PATHINFO_FILENAME );
			$master = $dir . '/' . $stem . '.webp';

			// Prefer the manifest written by blogpro_webp_sources().
			$manifest = get_post_meta( $attachment_id, '_blogpro_webp_manifest', true );
			if ( is_array( $manifest ) && isset( $manifest['full'] ) ) {
				$has_master = ! empty( $manifest['full'] );
			} else {
				$has_master = ( file_exists( $master ) && filesize( $master ) > 0 );
			}

			$blogpro_webp_cache[ $attachment_id ] = $has_master
				? array( 'dir' => $dir, 'stem' => $stem, 'master' => $master )
				: false;
		}
	}

	$cached = $blogpro_webp_cache[ $attachment_id ];
	if ( ! $cached ) return $image;

	$url_path = parse_url( $url, PHP_URL_PATH );
	$url_file = wp_basename( $url_path );
	$url_stem = pathinfo( $url_file, PATHINFO_FILENAME );
	$url_ext  = pathinfo( $url_file, PATHINFO_EXTENSION );

	if ( ! in_array( strtolower( $url_ext ), array( 'jpg', 'jpeg', 'png', 'gif' ), true ) ) {
		return $image;
	}

	// 1. If a matching WebP exists for this specific size (e.g. image-480x320.webp or image.webp), use it.
	$stem_key = $attachment_id . '|' . $url_stem;
	if ( ! array_key_exists( $stem_key, $blogpro_webp_stem ) ) {
		$specific_webp = $cached['dir'] . '/' . $url_stem . '.webp';
		$blogpro_webp_stem[ $stem_key ] = ( file_exists( $specific_webp ) && filesize( $specific_webp ) > 0 );
	}
	if ( $blogpro_webp_stem[ $stem_key ] ) {
		$image[0] = str_replace( $url_file, $url_stem . '.webp', $url );
		return $image;
	}

	// 2. Otherwise fall back to the attachment's master WebP.
	$image[0] = str_replace( $url_file, $cached['stem'] . '.webp', $url );
	return $image;
}
