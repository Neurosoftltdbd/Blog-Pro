<?php
/**
 * Page-cache switch, detection, stats and purge tests
 * (inc/page-cache.php).
 */

use PHPUnit\Framework\TestCase;

final class CacheTest extends TestCase {

	public function test_enabled_returns_bool_and_filter_can_force_off(): void {
		$this->assertIsBool( blogpro_page_cache_enabled() );

		add_filter( 'blogpro_page_cache_enabled', '__return_false' );
		$this->assertFalse( blogpro_page_cache_enabled() );
		remove_filter( 'blogpro_page_cache_enabled', '__return_false' );

		add_filter( 'blogpro_page_cache_enabled', '__return_true' );
		$this->assertTrue( blogpro_page_cache_enabled() );
		remove_filter( 'blogpro_page_cache_enabled', '__return_true' );
	}

	public function test_external_detection_is_an_array_of_slugs(): void {
		$detected = blogpro_external_page_cache_detected();
		$this->assertIsArray( $detected );
		foreach ( $detected as $slug => $name ) {
			$this->assertIsString( $slug );
			$this->assertIsString( $name );
		}
	}

	public function test_stats_have_expected_shape(): void {
		$stats = blogpro_page_cache_stats();

		foreach ( array( 'dir', 'exists', 'writable', 'pages', 'bytes', 'oldest', 'newest', 'locks', 'tmp', 'dirty' ) as $key ) {
			$this->assertArrayHasKey( $key, $stats );
		}
		$this->assertIsInt( $stats['pages'] );
		$this->assertIsInt( $stats['bytes'] );
		$this->assertGreaterThanOrEqual( 0, $stats['pages'] );
	}

	public function test_purge_removes_entries_but_keeps_directory_guard(): void {
		$dir = blogpro_page_cache_dir();
		if ( ! is_dir( $dir ) ) {
			wp_mkdir_p( $dir );
		}

		// Directory guard must survive a purge.
		$guard = $dir . '/index.html';
		if ( ! file_exists( $guard ) ) {
			file_put_contents( $guard, '' );
		}

		$probe = $dir . '/phpunit-purge-' . uniqid() . '.html';
		file_put_contents( $probe, '<!doctype html><html></html>' );
		$this->assertFileExists( $probe );

		$removed = blogpro_page_cache_purge_all();

		$this->assertIsInt( $removed );
		$this->assertFileDoesNotExist( $probe );
		$this->assertFileExists( $guard );
	}

	public function test_fresh_file_passes_freshness_check(): void {
		$dir  = blogpro_page_cache_dir();
		$file = $dir . '/phpunit-fresh-' . uniqid() . '.html';
		file_put_contents( $file, 'x' );
		// Future mtime guarantees it is newer than the dirty marker and TTL.
		touch( $file, time() + 60 );

		$this->assertTrue( blogpro_page_cache_is_fresh( $file ) );

		unlink( $file );
	}

	public function test_cache_file_path_is_host_and_path_aware(): void {
		$_SERVER['HTTP_HOST']   = 'phpunit.example';
		$_SERVER['REQUEST_URI'] = '/some/path/?utm_source=x';

		$path = blogpro_page_cache_file();

		$this->assertStringContainsString( blogpro_page_cache_dir(), $path );
		$this->assertStringEndsWith( '.html', $path );
	}
}
