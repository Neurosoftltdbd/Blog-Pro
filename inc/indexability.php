<?php
/**
 * Central indexability / link-graph eligibility rules.
 *
 * Before this module the same "should this post be indexed?" decision was
 * encoded separately in the sitemap meta query, the robots context check
 * and the internal-linking query. They happened to agree, but a new
 * exclusion (or a new post type) could easily be added to one place and
 * missed in the others. All modules now read the rules from here:
 *
 * - blogpro_post_is_indexable()  — robots/canonical-level indexing decision
 * - blogpro_indexable_meta_query() — SQL equivalent for bulk queries
 * - blogpro_post_is_linkable()   — indexable AND allowed in the internal
 *                                  link graph / reports
 *
 * The sitemap is intentionally narrower than indexing: by product decision
 * it contains only posts and pages (see inc/sitemap.php). A product or
 * other public CPT can be indexable (robots) without being in the sitemap.
 *
 * @package BlogPro
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post meta key used to force a single post/page out of indexing,
 * the sitemap and the internal-link graph.
 *
 * @return string
 */
function blogpro_noindex_meta_key() {
	return (string) apply_filters( 'blogpro_noindex_meta_key', '_blogpro_noindex' );
}

/**
 * Post types that participate in the theme's internal link graph and the
 * Link Report. The XML sitemap keeps its own narrower post/page list in
 * inc/sitemap.php by explicit product decision.
 *
 * @return string[]
 */
function blogpro_indexable_post_types() {
	$types = array( 'post', 'page' );
	return array_values( (array) apply_filters( 'blogpro_indexable_post_types', $types ) );
}

/**
 * Whether a post is allowed to be indexed at all.
 *
 * Rules (all must pass):
 *  - resolves to a real post;
 *  - published (or already handled by the caller for previews);
 *  - not password protected;
 *  - post type is public;
 *  - no `_blogpro_noindex` override.
 *
 * This is the per-post counterpart of blogpro_indexable_meta_query().
 *
 * @param int|WP_Post|null $post Post ID or object. Defaults to current post.
 * @return bool
 */
function blogpro_post_is_indexable( $post = null ) {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	$indexable = true;

	if ( 'publish' !== $post->post_status ) {
		$indexable = false;
	}

	if ( post_password_required( $post ) ) {
		$indexable = false;
	}

	$type_object = get_post_type_object( $post->post_type );
	if ( ! $type_object || empty( $type_object->public ) ) {
		$indexable = false;
	}

	if ( '1' === (string) get_post_meta( $post->ID, blogpro_noindex_meta_key(), true ) ) {
		$indexable = false;
	}

	/**
	 * Final indexing decision for a single post.
	 *
	 * @param bool    $indexable Current decision.
	 * @param WP_Post $post      Post being evaluated.
	 */
	return (bool) apply_filters( 'blogpro_post_is_indexable', $indexable, $post );
}

/**
 * SQL meta-query fragment equivalent to the `_blogpro_noindex` check in
 * blogpro_post_is_indexable(). Use inside WP_Query args for bulk listings
 * (sitemap, internal-link rulebook, reports) so the rule is not copied.
 *
 * @return array
 */
function blogpro_indexable_meta_query() {
	$key = blogpro_noindex_meta_key();

	return array(
		'relation' => 'OR',
		array(
			'key'     => $key,
			'compare' => 'NOT EXISTS',
		),
		array(
			'key'     => $key,
			'value'   => '1',
			'compare' => '!=',
		),
	);
}

/**
 * Whether a post may be used as an internal-link target/source in the
 * theme's link graph. Indexable plus an allowed content type.
 *
 * @param int|WP_Post|null $post Post ID or object.
 * @return bool
 */
function blogpro_post_is_linkable( $post = null ) {
	$post = get_post( $post );
	if ( ! $post instanceof WP_Post ) {
		return false;
	}

	$linkable = blogpro_post_is_indexable( $post )
		&& in_array( $post->post_type, blogpro_indexable_post_types(), true );

	/**
	 * Whether a post participates in internal linking / link reports.
	 *
	 * @param bool    $linkable Current decision.
	 * @param WP_Post $post     Post being evaluated.
	 */
	return (bool) apply_filters( 'blogpro_post_is_linkable', $linkable, $post );
}
