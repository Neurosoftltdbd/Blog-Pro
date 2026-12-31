<?php
/**
 * Atomic fixed-window rate limiter tests (blogpro_rate_limit_allow).
 */

use PHPUnit\Framework\TestCase;

final class RateLimiterTest extends TestCase {

	private $key;

	protected function setUp(): void {
		parent::setUp();
		$this->key = 'phpunit-rl-' . uniqid( '', true );
	}

	protected function tearDown(): void {
		// Clean both possible backends (file counter and transient).
		$file = WP_CONTENT_DIR . '/cache/blogpro-rate/' . md5( $this->key ) . '.json';
		if ( is_file( $file ) ) {
			@unlink( $file );
		}
		delete_transient( 'blogpro_rl_' . md5( $this->key ) );
		parent::tearDown();
	}

	public function test_allows_up_to_limit_then_blocks(): void {
		$limit  = 3;
		$window = 60;

		$this->assertTrue( blogpro_rate_limit_allow( $this->key, $limit, $window ) );
		$this->assertTrue( blogpro_rate_limit_allow( $this->key, $limit, $window ) );
		$this->assertTrue( blogpro_rate_limit_allow( $this->key, $limit, $window ) );

		// Fourth hit within the same window must be rejected.
		$this->assertFalse( blogpro_rate_limit_allow( $this->key, $limit, $window ) );
	}

	public function test_independent_keys_do_not_share_quota(): void {
		$other = $this->key . '-other';

		$this->assertTrue( blogpro_rate_limit_allow( $this->key, 1, 60 ) );
		$this->assertFalse( blogpro_rate_limit_allow( $this->key, 1, 60 ) );
		$this->assertTrue( blogpro_rate_limit_allow( $other, 1, 60 ) );

		$file = WP_CONTENT_DIR . '/cache/blogpro-rate/' . md5( $other ) . '.json';
		if ( is_file( $file ) ) {
			@unlink( $file );
		}
		delete_transient( 'blogpro_rl_' . md5( $other ) );
	}

	public function test_limit_is_at_least_one(): void {
		// Passing 0 must be normalised to 1, not allow unlimited traffic.
		$this->assertTrue( blogpro_rate_limit_allow( $this->key . '-zero', 0, 60 ) );
		$this->assertFalse( blogpro_rate_limit_allow( $this->key . '-zero', 0, 60 ) );

		$file = WP_CONTENT_DIR . '/cache/blogpro-rate/' . md5( $this->key . '-zero' ) . '.json';
		if ( is_file( $file ) ) {
			@unlink( $file );
		}
	}
}
