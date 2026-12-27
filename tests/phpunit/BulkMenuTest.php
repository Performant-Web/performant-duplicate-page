<?php
/**
 * The Duplicate entry in the Bulk Actions menu (SPEC §8 F7, §10).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\BulkAction;
use WP_UnitTestCase;

/**
 * Covers who sees the entry, and what the menu costs in queries.
 */
class BulkMenuTest extends WP_UnitTestCase {

	public function tear_down() {
		$_REQUEST = array();
		remove_all_filters( 'bulk_actions-edit-post' );
		parent::tear_down();
	}

	/**
	 * The menu for a list of $type as $role would see it.
	 *
	 * @param string $type Post type.
	 * @param string $role The viewer's role.
	 * @param string $status Optional post_status.
	 * @return array<string,string>
	 */
	private function menu( string $type, string $role, string $status = '' ): array {
		wp_set_current_user( self::factory()->user->create( array( 'role' => $role ) ) );
		$_REQUEST = array( 'post_type' => $type );
		if ( '' !== $status ) {
			$_REQUEST['post_status'] = $status;
		}
		BulkAction::register();

		return apply_filters( 'bulk_actions-edit-' . $type, array() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound,WordPress.NamingConventions.ValidHookName.UseUnderscores -- Core's filter.
	}

	public function test_present_for_editor_on_posts_pages_and_custom_type() {
		register_post_type(
			'perfdup_book',
			array(
				'public'  => true,
				'show_ui' => true,
			)
		);
		foreach ( array( 'post', 'page', 'perfdup_book' ) as $type ) {
			$this->assertArrayHasKey( BulkAction::KEY, $this->menu( $type, 'editor' ), $type );
			remove_all_filters( 'bulk_actions-edit-' . $type );
			remove_all_filters( 'handle_bulk_actions-edit-' . $type );
		}
		unregister_post_type( 'perfdup_book' );
	}

	public function test_absent_for_contributor_on_pages() {
		$this->assertArrayNotHasKey( BulkAction::KEY, $this->menu( 'page', 'contributor' ) );
		remove_all_filters( 'bulk_actions-edit-page' );
	}

	public function test_absent_for_a_type_that_is_not_public() {
		register_post_type(
			'perfdup_hidden',
			array(
				'public'  => false,
				'show_ui' => true,
			)
		);
		$menu = $this->menu( 'perfdup_hidden', 'editor' );
		remove_all_filters( 'bulk_actions-edit-perfdup_hidden' );
		unregister_post_type( 'perfdup_hidden' );

		$this->assertArrayNotHasKey( BulkAction::KEY, $menu );
	}

	public function test_absent_on_the_trash_view() {
		$this->assertArrayNotHasKey( BulkAction::KEY, $this->menu( 'post', 'editor', 'trash' ) );
	}

	/**
	 * SPEC §10: no queries per row beyond the one capability check.
	 */
	public function test_fifty_rows_add_no_queries_beyond_the_check() {
		global $wpdb;
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		self::factory()->post->create_many( 50, array( 'post_status' => 'publish' ) );
		set_current_screen( 'edit-post' );
		$_REQUEST = array( 'post_type' => 'post' );

		$render = function () use ( $wpdb ) {
			$table = _get_list_table( 'WP_Posts_List_Table', array( 'screen' => 'edit-post' ) );
			$table->prepare_items();
			$start = $wpdb->num_queries;
			ob_start();
			$table->display_rows();
			ob_end_clean();
			return $wpdb->num_queries - $start;
		};

		$without = $render();
		BulkAction::register();
		$with = $render();

		$this->assertSame( $without, $with );
	}
}
