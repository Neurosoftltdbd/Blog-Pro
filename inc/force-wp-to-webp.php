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
 */
if ( ! defined( 'ABSPATH' ) ) exit;

add_filter( 'wp_get_attachment_image_src', 'blogpro_force_webp_src', 10, 4 );

function blogpro_force_webp_src( $image, $attachment_id, $size, $icon ) {
	// $image = array( url, width, height, is_intermediate ) or false.
	if ( ! $image || empty( $image[0] ) ) return $image;

	// Already a WebP URL: nothing to do. Library is WebP-only, so this is the normal case.
	$url = $image[0];
	if ( preg_match( '/\.webp$/i', $url ) ) return $image;

	// Static cache: resolve attachment paths and master WebP once per attachment per request.
	static $blogpro_webp_cache = array();

	if ( ! array_key_exists( $attachment_id, $blogpro_webp_cache ) ) {
		$file = get_attached_file( $attachment_id );
		if ( ! $file ) {
			$blogpro_webp_cache[ $attachment_id ] = false;
		} else {
			$dir    = pathinfo( $file, PATHINFO_DIRNAME );
			$stem   = pathinfo( $file, PATHINFO_FILENAME );
			$master = $dir . '/' . $stem . '.webp';
			$blogpro_webp_cache[ $attachment_id ] = array(
				'dir'    => $dir,
				'stem'   => $stem,
				'master' => ( file_exists( $master ) && filesize( $master ) > 0 ) ? $master : false,
			);
		}
	}

	$cached = $blogpro_webp_cache[ $attachment_id ];
	if ( ! $cached || ! $cached['master'] ) return $image;

	$url_path = parse_url( $url, PHP_URL_PATH );
	$url_file = wp_basename( $url_path );
	$url_stem = pathinfo( $url_file, PATHINFO_FILENAME );
	$url_ext  = pathinfo( $url_file, PATHINFO_EXTENSION );

	if ( ! in_array( strtolower( $url_ext ), array( 'jpg', 'jpeg', 'png', 'gif' ), true ) ) {
		return $image;
	}

	// 1. If a matching WebP exists for this specific size (e.g. image-480x320.webp or image.webp), use it.
	$specific_webp = $cached['dir'] . '/' . $url_stem . '.webp';
	if ( file_exists( $specific_webp ) && filesize( $specific_webp ) > 0 ) {
		$image[0] = str_replace( $url_file, $url_stem . '.webp', $url );
		return $image;
	}

	// 2. Otherwise fall back to the attachment's master WebP.
	$image[0] = str_replace( $url_file, $cached['stem'] . '.webp', $url );
	return $image;
}
