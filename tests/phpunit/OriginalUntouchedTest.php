<?php
/**
 * The original is never written to (SPEC §6.1, pain P3).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\BulkAction;
use Performant\DuplicatePage\Copier;
use WP_UnitTestCase;

/**
 * Compares the original's rows before and after a copy.
 */
class OriginalUntouchedTest extends WP_UnitTestCase {

	private function snapshot( int $id ): array {
		global $wpdb;
		// phpcs:disable WordPress.DB -- Test reads raw rows.
		return array(
			$wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A ),
			$wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $id ), ARRAY_A ),
			$wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->term_relationships} WHERE object_id = %d ORDER BY term_taxonomy_id", $id ), ARRAY_A ),
		);
		// phpcs:enable WordPress.DB
	}

	public function test_original_rows_identical_after_copy() {
		foreach ( array( 'publish', 'future', 'private' ) as $status ) {
			$args = array( 'post_status' => $status );
			if ( 'future' === $status ) {
				$args['post_date'] = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
			}
			$id = self::factory()->post->create( $args );
			update_post_meta( $id, 'k', 'v' );
			wp_set_object_terms( $id, self::factory()->tag->create_many( 2 ), 'post_tag' );
			$before = $this->snapshot( $id );

			Copier::copy( get_post( $id ) );

			$this->assertSame( $before, $this->snapshot( $id ), $status );
		}
	}

	public function test_original_rows_identical_after_bulk_run() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bulk-posts' );
		$ids                  = array();
		foreach ( array( 'publish', 'future', 'private' ) as $status ) {
			$args = array( 'post_status' => $status );
			if ( 'future' === $status ) {
				$args['post_date'] = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
			}
			$id = self::factory()->post->create( $args );
			update_post_meta( $id, 'k', 'v' );
			wp_set_object_terms( $id, self::factory()->tag->create_many( 2 ), 'post_tag' );
			$ids[ $id ] = $this->snapshot( $id );
		}

		// The handler redirects and exits; stop the redirect so the test can read the originals after the run.
		$stop = static function () {
			throw new \Exception( 'redirect' );
		};
		add_filter( 'wp_redirect', $stop );
		try {
			BulkAction::handle( 'x', 'perfdup_duplicate', array_keys( $ids ) );
		} catch ( \Exception $e ) {
			if ( 'redirect' !== $e->getMessage() ) {
				throw $e;
			}
		} finally {
			remove_filter( 'wp_redirect', $stop );
		}

		foreach ( $ids as $id => $before ) {
			$this->assertSame( $before, $this->snapshot( $id ) );
		}
	}
}
