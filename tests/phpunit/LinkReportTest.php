<?php
/**
 * Link Report scanner primitives + one controlled batch graph test
 * (inc/link-report.php).
 */

use PHPUnit\Framework\TestCase;

final class LinkReportTest extends TestCase {

	/** @var int[] */
	private $post_ids = array();

	protected function setUp(): void {
		parent::setUp();
		remove_action( 'save_post', 'blogpro_ir_schedule_on_publish', 30 );
	}

	protected function tearDown(): void {
		foreach ( $this->post_ids as $id ) {
			wp_clear_scheduled_hook( 'blogpro_ir_process_post', array( $id ) );
			wp_delete_post( $id, true );
		}
		parent::tearDown();
	}

	public function test_extract_anchors_reads_href_and_text(): void {
		$html = '<p>Read <a href="https://example.com/a">Article A</a> and <a href="/local/b">Article B</a>.</p>';
		$anchors = blogpro_lr_extract_anchors( $html );

		$this->assertCount( 2, $anchors );
		$this->assertSame( 'https://example.com/a', $anchors[0]['href'] );
		$this->assertSame( 'Article A', $anchors[0]['text'] );
		$this->assertSame( '/local/b', $anchors[1]['href'] );
	}

	public function test_extract_anchors_handles_single_quotes_and_empty(): void {
		$html    = "<a href='/single'>Single</a><a href=\"/double\">Double</a>";
		$anchors = blogpro_lr_extract_anchors( $html );
		$this->assertCount( 2, $anchors );
		$this->assertSame( '/single', $anchors[0]['href'] );

		$this->assertSame( array(), blogpro_lr_extract_anchors( '<p>No links here.</p>' ) );
	}

	public function test_normalize_path_strips_query_and_trailing_slash(): void {
		$this->assertSame( '/a/b', blogpro_lr_normalize_path( '/a/b/' ) );
		$this->assertSame( '/a', blogpro_lr_normalize_path( '/a?x=1&y=2' ) );
	}

	public function test_resolve_target_internal_external_and_fragment(): void {
		$map = array(
			'/sample-post' => 123,
			'p:123'        => 123,
		);

		$permalink = home_url( '/sample-post/' );
		$this->assertSame( 123, blogpro_lr_resolve_target( $permalink, $map ) );
		$this->assertSame( 123, blogpro_lr_resolve_target( '/sample-post/', $map ) );
		$this->assertSame( 123, blogpro_lr_resolve_target( home_url( '/?p=123' ), $map ) );

		$this->assertSame( 0, blogpro_lr_resolve_target( 'https://external.example.org/x', $map ) );
		$this->assertSame( 0, blogpro_lr_resolve_target( '#section', $map ) );
		$this->assertSame( 0, blogpro_lr_resolve_target( 'mailto:a@b.com', $map ) );
	}

	public function test_process_batch_builds_incoming_and_outgoing_edges(): void {
		$slug_a = 'lr-graph-a-' . uniqid();
		$slug_b = 'lr-graph-b-' . uniqid();

		$id_b = wp_insert_post(
			array(
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'LR Graph B ' . uniqid(),
				'post_name'    => $slug_b,
				'post_content' => '<p>B body.</p>',
			),
			true
		);
		$id_a = wp_insert_post(
			array(
				'post_type'    => 'post',
				'post_status'  => 'publish',
				'post_title'   => 'LR Graph A ' . uniqid(),
				'post_name'    => $slug_a,
				'post_content' => '<p>A links to <a href="' . get_permalink( $id_b ) . '">B article</a>.</p>',
			),
			true
		);
		$this->post_ids[] = (int) $id_a;
		$this->post_ids[] = (int) $id_b;
		$this->assertFalse( is_wp_error( $id_a ) );
		$this->assertFalse( is_wp_error( $id_b ) );

		// B links back to A so both directions are exercised.
		wp_update_post(
			array(
				'ID'           => $id_b,
				'post_content' => '<p>B links back to <a href="' . get_permalink( $id_a ) . '">A article</a>.</p>',
			)
		);

		$map   = blogpro_lr_build_url_map();
		$state = blogpro_lr_fresh_state();
		// Start just before our new IDs so the batch covers them.
		$state['last_id'] = min( $id_a, $id_b ) - 1;

		list( $state, $done, $rows, $db_error ) = blogpro_lr_process_batch( $state, $map, 50 );

		$this->assertFalse( $db_error );
		$this->assertGreaterThanOrEqual( 2, $state['scanned'] );
		$this->assertArrayHasKey( $id_b, $state['outgoing'][ $id_a ] ?? array() );
		$this->assertArrayHasKey( $id_a, $state['incoming'][ $id_b ] ?? array() );
		$this->assertArrayHasKey( $id_a, $state['outgoing'][ $id_b ] ?? array() );
		$this->assertArrayHasKey( $id_b, $state['incoming'][ $id_a ] ?? array() );
	}
}
