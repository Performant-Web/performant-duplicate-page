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

	/**
	 * The other tests call BulkAction::register() themselves, so they do not see the wiring in Plugin.
	 */
	public function test_plugin_hooks_register_on_the_edit_screen() {
		$this->assertNotFalse( has_action( 'load-edit.php', array( BulkAction::class, 'register' ) ) );
	}

	public function test_absent_on_the_trash_view() {
		$this->assertArrayNotHasKey( BulkAction::KEY, $this->menu( 'post', 'editor', 'trash' ) );
	}

	/**
	 * Queries the bulk-actions menu costs with our filter on, minus the same render with it off.
	 * The filter runs inside WP_List_Table::bulk_actions(), so that is the call measured.
	 *
	 * @return int
	 */
	private function queries_added_by_the_menu(): int {
		remove_all_filters( 'bulk_actions-edit-post' );
		list( $without ) = $this->render_bulk_menu();

		BulkAction::register();
		list( $with, $html ) = $this->render_bulk_menu();
		remove_all_filters( 'bulk_actions-edit-post' );
		remove_all_filters( 'handle_bulk_actions-edit-post' );

		$this->assertStringContainsString( BulkAction::KEY, $html, 'The filter must run inside the measured render.' );

		return $with - $without;
	}

	/**
	 * Render the bulk-actions select the way a fresh request does: a new table, and an empty object
	 * cache, so per-post reads that our filter makes are counted rather than served from cache.
	 *
	 * @return array{0:int,1:string} The queries the render made, and its HTML.
	 */
	private function render_bulk_menu(): array {
		global $wpdb;
		wp_cache_flush();
		$table = _get_list_table( 'WP_Posts_List_Table', array( 'screen' => 'edit-post' ) );
		$table->prepare_items();

		$start = $wpdb->num_queries;
		ob_start();
		$table->bulk_actions( 'top' );
		$html = ob_get_clean();

		return array( $wpdb->num_queries - $start, $html );
	}

	/**
	 * SPEC §10: no queries per row beyond the one capability check. The added queries must not
	 * change between 1 row and 50 rows, and the check itself is at most one query.
	 */
	public function test_fifty_rows_add_no_queries_beyond_the_check() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		set_current_screen( 'edit-post' );
		$_REQUEST = array( 'post_type' => 'post' );

		self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$one_row = $this->queries_added_by_the_menu();

		self::factory()->post->create_many( 49, array( 'post_status' => 'publish' ) );
		$fifty_rows = $this->queries_added_by_the_menu();

		$this->assertSame( $one_row, $fifty_rows, 'Queries the menu adds must not grow with the rows.' );
		$this->assertLessThanOrEqual( 1, $fifty_rows, 'The capability check is at most one query.' );
	}
}
