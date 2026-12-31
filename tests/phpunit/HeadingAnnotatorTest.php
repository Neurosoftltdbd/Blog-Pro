<?php
/**
 * Shared heading annotation tests (blogpro_annotate_headings_html).
 */

use PHPUnit\Framework\TestCase;

final class HeadingAnnotatorTest extends TestCase {

	public function test_empty_content_is_returned_unchanged(): void {
		$this->assertSame( '', blogpro_annotate_headings_html( '', array(), 0 ) );
		// Whitespace-only content is returned as-is (trim is only a guard).
		$this->assertSame( '   ', blogpro_annotate_headings_html( '   ', array(), 0 ) );
	}

	public function test_ids_are_injected_in_order(): void {
		$html = '<h2>First Section</h2><p>Body</p><h3>Subsection</h3>';
		$heads = array(
			array( 'id' => 'first-section', 'text' => 'First Section', 'level' => 2 ),
			array( 'id' => 'subsection', 'text' => 'Subsection', 'level' => 3 ),
		);

		$out = blogpro_annotate_headings_html( $html, $heads, 1 );

		$this->assertStringContainsString( 'id="first-section"', $out );
		$this->assertStringContainsString( 'id="subsection"', $out );
		$this->assertStringContainsString( 'scroll-mt-24', $out );
	}

	public function test_existing_ids_are_not_duplicated(): void {
		$html = '<h2>First Section</h2><h3>Subsection</h3>';
		$heads = array(
			array( 'id' => 'first-section', 'text' => 'First Section', 'level' => 2 ),
			array( 'id' => 'subsection', 'text' => 'Subsection', 'level' => 3 ),
		);

		$once  = blogpro_annotate_headings_html( $html, $heads, 1 );
		$twice = blogpro_annotate_headings_html( $once, $heads, 1 );

		$this->assertSame( 1, substr_count( $twice, 'id="first-section"' ) );
		$this->assertSame( 1, substr_count( $twice, 'id="subsection"' ) );
	}

	public function test_headings_inside_nav_are_skipped(): void {
		// In production the heading list is built from the same content
		// excluding skipped <nav>/<details> ranges, so it only contains the
		// annotatable "Real Section" heading.
		$html = '<nav><h2>TOC Title</h2></nav><h2>Real Section</h2>';
		$heads = array(
			array( 'id' => 'real-section', 'text' => 'Real Section', 'level' => 2 ),
		);

		$out = blogpro_annotate_headings_html( $html, $heads, 1 );

		// The nav heading must not receive an id...
		$this->assertDoesNotMatchRegularExpression( '/<nav><h2[^>]*id=/', $out );
		// ...while the real heading is annotated.
		$this->assertMatchesRegularExpression( '/<h2[^>]*id="real-section"/', $out );
	}
}
