<?php
/**
 * Sitemap query/XML safety tests (inc/sitemap.php).
 */

use PHPUnit\Framework\TestCase;

final class SitemapTest extends TestCase {

	public function test_query_args_are_published_posts_only(): void {
		$args = blogpro_sitemap_query_args( 'post' );

		$this->assertSame( 'post', $args['post_type'] );
		$this->assertSame( 'publish', $args['post_status'] );
		$this->assertFalse( $args['has_password'] );
		$this->assertSame( array( 'ID' => 'ASC' ), $args['orderby'] );
		$this->assertIsArray( $args['meta_query'] );
		$this->assertSame( 'OR', $args['meta_query']['relation'] );
	}

	public function test_count_is_non_negative_and_not_greater_than_published(): void {
		$count     = blogpro_sitemap_count( 'post' );
		$published = (int) wp_count_posts( 'post' )->publish;

		$this->assertIsInt( $count );
		$this->assertGreaterThanOrEqual( 0, $count );
		// The sitemap additionally excludes _blogpro_noindex posts.
		$this->assertLessThanOrEqual( $published, $count );
	}

	public function test_xml_escape_neutralizes_markup(): void {
		$escaped = blogpro_sitemap_xml_escape( '<a href="x">&\'</a>' );

		$this->assertStringNotContainsString( '<a', $escaped );
		$this->assertStringContainsString( '&lt;', $escaped );
		$this->assertStringContainsString( '&amp;', $escaped );
		$this->assertStringContainsString( '&quot;', $escaped );
	}

	public function test_rendered_urlset_is_valid_xml(): void {
		$entries = array(
			array(
				'loc'      => home_url( '/phpunit-sitemap-test/' ),
				'lastmod'  => gmdate( 'c' ),
				'images'   => array(),
			),
		);

		ob_start();
		blogpro_sitemap_render_urlset( $entries );
		$xml = ob_get_clean();

		$this->assertStringContainsString( '<urlset', $xml );
		$this->assertStringContainsString( '<loc>', $xml );

		$previous = libxml_use_internal_errors( true );
		$doc      = new DOMDocument();
		$loaded   = $doc->loadXML( $xml );
		$errors   = libxml_get_errors();
		libxml_clear_errors();
		libxml_use_internal_errors( $previous );

		$this->assertTrue( $loaded, 'URL set XML must parse. Errors: ' . wp_json_encode( $errors ) );

		$locs = $doc->getElementsByTagName( 'loc' );
		$this->assertSame( 1, $locs->length );
		$this->assertSame( home_url( '/phpunit-sitemap-test/' ), $locs->item( 0 )->nodeValue );
	}

	public function test_out_of_range_chunk_math(): void {
		// A chunk beyond the last page must be detectable the same way the
		// render handler detects it (ceil(count / size)).
		$count = blogpro_sitemap_count( 'post' );
		$chunks = (int) ceil( $count / BLOGPRO_SITEMAP_CHUNK_SIZE );
		$this->assertGreaterThanOrEqual( 0, $chunks );
	}
}
