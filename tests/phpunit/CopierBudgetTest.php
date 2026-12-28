<?php
/**
 * Time of one duplicate on the large fixtures (SPEC §10, §12, §15 item 5).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Copier;
use WP_Error;
use WP_UnitTestCase;

/**
 * Times Copier::copy on the SPEC §10 large fixture and on the SPEC §12 five-thousand-meta-row case.
 *
 * The times are recorded, never asserted on a pull request (QUALITY §5 item 3). A test fails only when the copy fails.
 */
class CopierBudgetTest extends WP_UnitTestCase {

	/**
	 * The post with 100 meta rows and 5 terms (SPEC §10).
	 *
	 * @var int
	 */
	private $large;

	/**
	 * The post with 5,000 meta rows (SPEC §12 edge case).
	 *
	 * @var int
	 */
	private $huge;

	public function set_up() {
		parent::set_up();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );

		$this->large = $this->make_post( 100, 5, 'Large' );
		$this->huge  = $this->make_post( 5000, 0, 'Huge' );
	}

	/**
	 * A published post with a number of meta rows and tags.
	 *
	 * @param int    $meta_rows The meta rows to add.
	 * @param int    $tags      The tags to attach.
	 * @param string $title     The title.
	 * @return int The post id.
	 */
	private function make_post( int $meta_rows, int $tags, string $title ): int {
		$id = self::factory()->post->create(
			array(
				'post_title'  => $title,
				'post_status' => 'publish',
			)
		);
		for ( $i = 0; $i < $meta_rows; $i++ ) {
			add_post_meta( $id, 'key_' . $i, 'value ' . $i );
		}
		if ( $tags > 0 ) {
			wp_set_object_terms( $id, self::factory()->tag->create_many( $tags ), 'post_tag' );
		}

		return $id;
	}

	/**
	 * Copy the post, time the copy, and return the copy's id or the error.
	 *
	 * @param int    $id    The original's id.
	 * @param string $label The label written to STDERR.
	 * @return int|WP_Error
	 */
	private function timed_copy( int $id, string $label ) {
		$started = microtime( true );
		$result  = Copier::copy( get_post( $id ) );
		$seconds = microtime( true ) - $started;

		// STDERR, not output: PHPUnit fails a test that prints, and the PR quotes these numbers (SPEC §15 item 5).
		fwrite( STDERR, sprintf( "\n%s: %.4f s\n", $label, $seconds ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite

		return $result;
	}

	public function test_one_copy_of_a_hundred_meta_rows_and_five_terms_is_recorded() {
		$copy = $this->timed_copy( $this->large, 'one copy, 100 meta / 5 terms' );

		$this->assertIsInt( $copy, 'The copy should succeed.' );
		$this->assertCount( count( get_post_meta( $this->large ) ), get_post_meta( $copy ), 'The copy should carry the meta keys of the original.' );
		$this->assertCount( 5, wp_get_post_terms( $copy, 'post_tag' ), 'The copy should carry the 5 tags of the original.' );
	}

	public function test_one_copy_of_five_thousand_meta_rows_is_recorded() {
		$copy = $this->timed_copy( $this->huge, 'one copy, 5,000 meta' );

		$this->assertIsInt( $copy, 'The copy should succeed.' );
		$this->assertCount( count( get_post_meta( $this->huge ) ), get_post_meta( $copy ), 'The copy should carry the meta keys of the original.' );
	}
}
