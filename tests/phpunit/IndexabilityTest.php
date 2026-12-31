<?php
/**
 * Tests for the centralized indexability / link-graph rules
 * (inc/indexability.php) and their consumers.
 */

use PHPUnit\Framework\TestCase;

final class IndexabilityTest extends TestCase {

	/** @var int[] */
	private $post_ids = array();

	protected function setUp(): void {
		parent::setUp();
		// Throwaway posts must not schedule external indexing pings.
		remove_action( 'save_post', 'blogpro_ir_schedule_on_publish', 30 );
	}

	protected function tearDown(): void {
		foreach ( $this->post_ids as $id ) {
			wp_clear_scheduled_hook( 'blogpro_ir_process_post', array( $id ) );
			wp_delete_post( $id, true );
		}
		parent::tearDown();
	}

	private function create_post( array $args = array() ): int {
		$id = wp_insert_post(
			wp_parse_args(
				$args,
				array(
					'post_type'    => 'post',
					'post_status'  => 'publish',
					'post_title'   => 'PHPUnit Indexability ' . uniqid(),
					'post_content' => '<p>Sample test content.</p>',
					'post_name'    => 'phpunit-index-' . uniqid(),
				)
			),
			true
		);
		if ( is_wp_error( $id ) ) {
			$this->fail( 'Could not create test post: ' . $id->get_error_message() );
		}
		$this->post_ids[] = (int) $id;
		return (int) $id;
	}

	public function test_meta_key_is_stable(): void {
		$this->assertSame( '_blogpro_noindex', blogpro_noindex_meta_key() );
	}

	public function test_published_post_is_indexable(): void {
		$id = $this->create_post();
		$this->assertTrue( blogpro_post_is_indexable( $id ) );
	}

	public function test_draft_is_not_indexable(): void {
		$id = $this->create_post( array( 'post_status' => 'draft' ) );
		$this->assertFalse( blogpro_post_is_indexable( $id ) );
	}

	public function test_password_protected_is_not_indexable(): void {
		$id = $this->create_post( array( 'post_password' => 'secret' ) );
		$this->assertFalse( blogpro_post_is_indexable( $id ) );
	}

	public function test_noindex_meta_excludes_post(): void {
		$id = $this->create_post();
		$this->assertTrue( blogpro_post_is_indexable( $id ) );

		update_post_meta( $id, '_blogpro_noindex', '1' );
		$this->assertFalse( blogpro_post_is_indexable( $id ) );

		delete_post_meta( $id, '_blogpro_noindex' );
		$this->assertTrue( blogpro_post_is_indexable( $id ) );
	}

	public function test_published_page_is_indexable(): void {
		$id = $this->create_post( array( 'post_type' => 'page' ) );
		$this->assertTrue( blogpro_post_is_indexable( $id ) );
	}

	public function test_invalid_post_is_not_indexable(): void {
		$this->assertFalse( blogpro_post_is_indexable( 0 ) );
		$this->assertFalse( blogpro_post_is_indexable( 99999999 ) );
	}

	public function test_meta_query_matches_noindex_rule(): void {
		$query = blogpro_indexable_meta_query();
		$this->assertSame( 'OR', $query['relation'] );
		$keys = array_column( $query, 'key' );
		$this->assertContains( '_blogpro_noindex', $keys );
	}

	public function test_linkable_types_include_post_and_page(): void {
		$types = blogpro_indexable_post_types();
		$this->assertContains( 'post', $types );
		$this->assertContains( 'page', $types );

		$id = $this->create_post();
		$this->assertTrue( blogpro_post_is_linkable( $id ) );
	}

	public function test_filter_can_override_decision(): void {
		$id = $this->create_post();
		add_filter( 'blogpro_post_is_indexable', '__return_false' );
		$this->assertFalse( blogpro_post_is_indexable( $id ) );
		remove_filter( 'blogpro_post_is_indexable', '__return_false' );
	}
}
