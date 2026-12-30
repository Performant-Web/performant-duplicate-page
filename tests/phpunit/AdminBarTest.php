<?php
/**
 * The admin bar node (SPEC §8 F9, §9 component 14).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\AdminBar;
use Performant\DuplicatePage\Handler;
use Performant\DuplicatePage\Permissions;
use Performant\DuplicatePage\Settings;
use WP_Admin_Bar;
use WP_UnitTestCase;

/**
 * Covers AdminBar: where the node shows, for whom, and what it costs.
 */
class AdminBarTest extends WP_UnitTestCase {

	public function tear_down() {
		unset( $GLOBALS['current_screen'], $GLOBALS['post'] );
		parent::tear_down();
	}

	private function user( string $role ): int {
		$id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $id );
		return $id;
	}

	private function node( string $url ): ?object {
		$this->go_to( $url );
		return $this->build_bar();
	}

	private function build_bar(): ?object {
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
		$bar = new WP_Admin_Bar();
		AdminBar::add_node( $bar );
		$node = $bar->get_node( AdminBar::NODE_ID );
		return $node ? $node : null;
	}

	private function edit_screen( int $post_id ): ?object {
		set_current_screen( 'post' );
		$GLOBALS['post'] = get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		return $this->build_bar();
	}

	public function test_node_on_a_single_post_and_a_page() {
		$this->user( 'editor' );
		$post = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$args = array(
			'post_status' => 'publish',
			'post_type'   => 'page',
		);
		$page = self::factory()->post->create( $args );

		foreach ( array( $post, $page ) as $id ) {
			$node = $this->node( get_permalink( $id ) );
			$this->assertNotNull( $node );
			$this->assertSame( 'Copy to a new draft', $node->title );
			$this->assertSame( esc_url_raw( wp_specialchars_decode( Handler::url( $id ) ) ), $node->href );
		}
	}

	public function test_node_on_the_post_edit_screen() {
		$this->user( 'editor' );
		$id   = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$node = $this->edit_screen( $id );
		$this->assertNotNull( $node );
		$this->assertSame( esc_url_raw( wp_specialchars_decode( Handler::url( $id ) ) ), $node->href );
	}

	public function test_no_node_on_another_screen_or_when_not_saved() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		set_current_screen( 'edit-post' );
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		$this->assertNull( $this->build_bar() );

		set_current_screen( 'post' );
		get_current_screen()->action = 'add';
		$this->assertNull( $this->build_bar() );
	}

	public function test_no_node_for_an_author_on_another_users_post() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$this->user( 'author' );
		$this->assertNull( $this->node( get_permalink( $id ) ) );
	}

	public function test_no_node_on_archives_and_the_posts_list() {
		$this->user( 'editor' );
		$cat  = self::factory()->category->create();
		$args = array(
			'post_status'   => 'publish',
			'post_category' => array( $cat ),
		);
		self::factory()->post->create( $args );
		$this->assertNull( $this->node( get_category_link( $cat ) ) );

		update_option( 'show_on_front', 'posts' );
		$this->assertNull( $this->node( home_url( '/' ) ) );
	}

	public function test_no_node_when_the_setting_is_off() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		update_option( Settings::OPTION, array( 'admin_bar' => false ) );
		$this->assertNull( $this->node( get_permalink( $id ) ) );
	}

	public function test_no_node_for_a_visitor() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		wp_set_current_user( 0 );
		$this->assertNull( $this->node( get_permalink( $id ) ) );
	}

	public function test_no_node_on_a_trashed_post() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		wp_trash_post( $id );
		$this->assertNull( $this->edit_screen( $id ) );
	}

	public function test_no_query_beyond_can_duplicate() {
		global $wpdb;
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		update_option( Settings::OPTION, array( 'admin_bar' => true ) );
		$this->go_to( get_permalink( $id ) );
		$post = get_post( $id );
		Settings::admin_bar(); // Warm the option, as an admin request has it loaded.

		$before = $wpdb->num_queries;
		Permissions::can_duplicate( $post );
		$bare = $wpdb->num_queries - $before;

		$before = $wpdb->num_queries;
		$this->build_bar();
		$ours = $wpdb->num_queries - $before;

		$this->assertLessThanOrEqual( $bare, $ours );
	}
}
