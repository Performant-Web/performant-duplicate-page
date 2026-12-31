<?php
/**
 * The copy's status comes from Settings, and no stored value can make a public one (SPEC §6.2, F10).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\BulkAction;
use Performant\DuplicatePage\CliCommand;
use Performant\DuplicatePage\Copier;
use Performant\DuplicatePage\Handler;
use Performant\DuplicatePage\Settings;
use WP_UnitTestCase;

/**
 * Covers the copy's status through every entry point: row link, bulk, WP-CLI.
 */
class CopyStatusTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down() {
		delete_option( Settings::OPTION );
		unset( $_GET, $_REQUEST );
		parent::tear_down();
	}

	/**
	 * Originals in each status a copy can start from.
	 *
	 * @return array<string,array{0:string,1:array<string,string>}>
	 */
	public function originals(): array {
		return array(
			'published' => array( 'publish', array() ),
			'scheduled' => array( 'future', array( 'post_date' => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ) ) ),
			'private'   => array( 'private', array() ),
		);
	}

	/**
	 * Every entry point copies a published, scheduled or private original as pending.
	 *
	 * @dataProvider originals
	 * @param string               $status The original's status.
	 * @param array<string,string> $extra  Extra post fields for the original.
	 */
	public function test_pending_setting_applies_to_every_entry_point( string $status, array $extra ) {
		update_option( Settings::OPTION, array( 'status' => 'pending' ) );

		$ids = array();
		foreach ( range( 1, 3 ) as $i ) {
			$ids[] = self::factory()->post->create( array_merge( array( 'post_status' => $status ), $extra ) );
		}

		// Row link.
		$_GET = array(
			'post'     => (string) $ids[0],
			'_wpnonce' => wp_create_nonce( 'perfdup_duplicate_' . $ids[0] ),
		);
		$this->assertNotNull( $this->handler_copy() );

		// Bulk.
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bulk-posts' );
		$this->bulk( array( $ids[1] ) );

		// WP-CLI.
		CliCommand::run( array( (string) $ids[2] ), false );

		$copies = $this->new_copies( $ids );
		$this->assertCount( 3, $copies );
		foreach ( $copies as $copy ) {
			$post = get_post( $copy );
			$this->assertSame( 'pending', $post->post_status, "copy of a $status original" );
			$this->assertSame( '0000-00-00 00:00:00', $post->post_date_gmt, 'no scheduled date is carried' );
		}
	}

	/**
	 * Values a stored option must never produce, even if forced past the sanitiser.
	 *
	 * @return array<string,array{0:string}>
	 */
	public function forbidden_statuses(): array {
		return array(
			'publish' => array( 'publish' ),
			'future'  => array( 'future' ),
			'private' => array( 'private' ),
		);
	}

	/**
	 * A stored public status, forced past the sanitiser, still makes a draft.
	 *
	 * @dataProvider forbidden_statuses
	 * @param string $forced The status forced into the option.
	 */
	public function test_forced_public_status_falls_back_to_draft( string $forced ) {
		update_option( Settings::OPTION, array( 'status' => $forced ) );
		$id   = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$copy = Copier::copy( get_post( $id ) );

		$this->assertSame( 'draft', get_post( $copy )->post_status );
	}

	/**
	 * Run Handler::handle and return the id of the copy it redirected to.
	 *
	 * @return int|null
	 * @throws \Exception When Handler dies for a reason other than the redirect.
	 */
	private function handler_copy() {
		$location = null;
		$stop     = static function ( $to ) use ( &$location ) {
			$location = $to;
			throw new \Exception( 'redirect' );
		};
		add_filter( 'wp_redirect', $stop );
		try {
			Handler::handle();
		} catch ( \Exception $e ) {
			if ( 'redirect' !== $e->getMessage() ) {
				throw $e;
			}
		} finally {
			remove_filter( 'wp_redirect', $stop );
		}

		if ( null === $location ) {
			return null;
		}
		parse_str( (string) wp_parse_url( $location, PHP_URL_QUERY ), $query );

		return isset( $query['post'] ) ? (int) $query['post'] : null;
	}

	/**
	 * Run the bulk action on the given posts, stopping at its redirect.
	 *
	 * @param int[] $ids Ticked post ids.
	 * @throws \Exception When the action fails for a reason other than the redirect.
	 */
	private function bulk( array $ids ): void {
		$stop = static function () {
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
	}

	/**
	 * Every draft or pending post that is not one of the originals.
	 *
	 * @param int[] $originals Original ids.
	 * @return int[]
	 */
	private function new_copies( array $originals ): array {
		$copies = get_posts(
			array(
				'post_status'      => array( 'pending', 'draft' ),
				'posts_per_page'   => -1,
				'fields'           => 'ids',
				'exclude'          => $originals,
				'suppress_filters' => true,
			)
		);

		return array_map( 'intval', $copies );
	}
}
