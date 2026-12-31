<?php
/**
 * Pure formatting helpers: CSV formula injection guard and ISO duration.
 */

use PHPUnit\Framework\TestCase;

final class FormattingTest extends TestCase {

	public function test_csv_safe_prefixes_formula_triggers(): void {
		$triggers = array( '=1+1', '+1+1', '-1+1', '@SUM(A1)', '|1', '%1' );
		foreach ( $triggers as $value ) {
			$safe = blogpro_csv_safe( $value );
			$this->assertStringStartsWith( "'", $safe, "Trigger '{$value}' must be prefixed." );
		}
	}

	public function test_csv_safe_handles_leading_whitespace(): void {
		$this->assertStringStartsWith( "'", blogpro_csv_safe( "  =cmd|' /c" ) );
		$this->assertStringStartsWith( "'", blogpro_csv_safe( "\t+1" ) );
	}

	public function test_csv_safe_leaves_normal_text_untouched(): void {
		$this->assertSame( 'Hello world', blogpro_csv_safe( 'Hello world' ) );
		$this->assertSame( '12345', blogpro_csv_safe( '12345' ) );
	}

	public function test_human_duration_formats_parts(): void {
		$this->assertSame( '1 hr 30 min', blogpro_howto_human_duration( 'PT1H30M' ) );
		$this->assertSame( '45 min', blogpro_howto_human_duration( 'PT45M' ) );
		$this->assertSame( '20 sec', blogpro_howto_human_duration( 'PT20S' ) );
		$this->assertSame( '1 hr 2 min 3 sec', blogpro_howto_human_duration( 'PT1H2M3S' ) );
	}

	public function test_human_duration_rejects_garbage(): void {
		$this->assertSame( '', blogpro_howto_human_duration( 'not-a-duration' ) );
		$this->assertSame( '', blogpro_howto_human_duration( 'P1D' ) ); // days unsupported by the parser
	}
}
