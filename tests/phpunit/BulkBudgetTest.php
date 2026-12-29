<?php
/**
 * Query budget and edge cases of a bulk Duplicate run (SPEC §10 v0.2, §12 v0.2 edge cases, §15 item 5).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\BulkAction;
use Performant\DuplicatePage\Copier;
use Performant\DuplicatePage\Permissions;
use WP_UnitTestCase;

/**
 * Covers the query count of a 20-post run, the time of a 100-post run and the edge cases in SPEC §12.
 */
class BulkBudgetTest extends WP_UnitTestCase {

	const POSTS_IN_BATCH = 20;

	public function set_up() {
		parent::set_up();
		$_REQUEST = array();
	}

	public function tear_down() {
		$_REQUEST = array();
		parent::tear_down();
	}

	/**
	 * Sign in as a user and give the request the bulk nonce the list would send.
	 *
	 * @param string $role The role to sign in as.
	 */
	private function sign_in( string $role ): void {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bulk-posts' );
	}

	/**
	 * A published post with a number of meta rows and tags, the shape SPEC §10 measures.
	 *
	 * @param int    $meta_rows The meta rows to add.
	 * @param int    $tags      The tags to attach.
	 * @param int    $author    The author id; 0 is the current user.
	 * @param string $title     The title.
	 * @return int The post id.
	 */
	private function make_post( int $meta_rows, int $tags, int $author = 0, string $title = 'Post' ): int {
		$id = self::factory()->post->create(
			array(
				'post_title'  => $title,
				'post_status' => 'publish',
				'post_author' => $author,
			)
		);
		for ( $i = 0; $i < $meta_rows; $i++ ) {
			add_post_meta( $id, 'key_' . $i, 'value ' . $i );
		}
		wp_set_object_terms( $id, self::factory()->tag->create_many( $tags ), 'post_tag' );

		return $id;
	}

	/**
	 * How many queries the callable sends to the database.
	 *
	 * @param callable $work The work to count.
	 * @return int
	 */
	private function queries( callable $work ): int {
		global $wpdb;
		$start = $wpdb->num_queries;
		$work();

		return $wpdb->num_queries - $start;
	}

	/**
	 * How many posts of any status exist.
	 *
	 * @return int
	 */
	private function count_all(): int {
		return count(
			get_posts(
				array(
					'numberposts' => -1,
					'post_status' => 'any',
				)
			)
		);
	}

	/**
	 * The drafts, oldest first.
	 *
	 * @return \WP_Post[]
	 */
	private function drafts(): array {
		return get_posts(
			array(
				'post_status' => 'draft',
				'numberposts' => -1,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
	}

	/**
	 * Run the bulk handler and return the redirect it sends: the handler redirects and exits, so the redirect is stopped here.
	 *
	 * @param int[] $ids The ticked post ids.
	 * @return string
	 * @throws \Exception When the handler dies for a reason other than the redirect this helper stops.
	 */
	private function run_bulk( array $ids ): string {
		$redirected = '';
		$stop       = static function ( $location ) use ( &$redirected ) {
			$redirected = $location;
			throw new \Exception( 'redirect' );
		};
		add_filter( 'wp_redirect', $stop );
		try {
			BulkAction::handle( 'sendback', 'perfdup_duplicate', $ids );
		} catch ( \Exception $e ) {
			if ( 'redirect' !== $e->getMessage() ) {
				throw $e;
			}
		} finally {
			remove_filter( 'wp_redirect', $stop );
		}

		return $redirected;
	}

	public function test_twenty_posts_stay_within_the_per_post_budget() {
		$this->sign_in( 'editor' );
		$ids = array();
		for ( $i = 0; $i < self::POSTS_IN_BATCH; $i++ ) {
			$ids[] = $this->make_post( 100, 5, 0, 'Batch ' . $i );
		}
		$alone = $this->make_post( 100, 5, 0, 'Alone' );

		$single = $this->queries(
			function () use ( $alone ) {
				Copier::copy( get_post( $alone ) );
			}
		);
		$check  = $this->queries(
			function () use ( $alone ) {
				Permissions::can_duplicate( $alone );
			}
		);
		$bulk   = $this->queries(
			function () use ( $ids ) {
				$this->run_bulk( $ids );
			}
		);

		$allowed = self::POSTS_IN_BATCH * ( $single + $check );
		fwrite( STDERR, sprintf( "\n20-post bulk: %d queries; one copy %d; one check %d; allowed %d\n", $bulk, $single, $check, $allowed ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		$this->assertCount( self::POSTS_IN_BATCH + 1, $this->drafts(), 'Every ticked post should have one copy.' );
		$this->assertLessThanOrEqual(
			$allowed,
			$bulk,
			sprintf( 'Bulk total %d; one copy alone %d; one capability check %d; allowed %d.', $bulk, $single, $check, $allowed )
		);
	}

	public function test_a_run_where_every_post_is_skipped_creates_nothing() {
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$ids   = array(
			$this->make_post( 0, 0, $admin, 'Theirs 1' ),
			$this->make_post( 0, 0, $admin, 'Theirs 2' ),
		);
		$this->sign_in( 'author' );
		$before = $this->count_all();

		$url = $this->run_bulk( $ids );

		$this->assertSame( $before, $this->count_all() );
		$this->assertSame( array(), $this->drafts() );
		$this->assertStringContainsString( 'post_status=draft', $url );
	}

	public function test_two_posts_with_five_thousand_meta_rows_copy_every_row() {
		$this->sign_in( 'editor' );
		$ids = array(
			$this->make_post( 5000, 0, 0, 'Big A' ),
			$this->make_post( 5000, 0, 0, 'Big B' ),
		);

		$this->run_bulk( $ids );

		$copies = $this->drafts();
		$this->assertCount( 2, $copies );
		foreach ( $copies as $index => $copy ) {
			$this->assertEquals(
				get_post_meta( $ids[ $index ] ),
				get_post_meta( $copy->ID ),
				'The copy of post ' . $ids[ $index ] . ' should carry the same meta as the original.'
			);
		}
	}

	public function test_a_hundred_posts_run_and_their_time_is_recorded() {
		$this->sign_in( 'editor' );
		$ids = array();
		for ( $i = 0; $i < 100; $i++ ) {
			$ids[] = $this->make_post( 100, 5, 0, 'Lab ' . $i );
		}

		$started = microtime( true );
		$this->run_bulk( $ids );
		$seconds = microtime( true ) - $started;

		// STDERR, not output: PHPUnit fails a test that prints, and the PR quotes this number (SPEC §15 item 5).
		fwrite( STDERR, sprintf( "\n100-post bulk run: %.2f s\n", $seconds ) ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite
		$this->assertCount( 100, $this->drafts() );
		$this->assertLessThan( 15.0, $seconds, 'SPEC §15 item 5: 15 s or more needs the 50-post limit.' );
	}
}
