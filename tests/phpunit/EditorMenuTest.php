<?php
/**
 * The Duplicate entry in the block editor's post menu (SPEC §8 F2, §9).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\EditorMenu;
use Performant\DuplicatePage\Handler;
use WP_UnitTestCase;

/**
 * Covers EditorMenu: where the script is enqueued, and where it is not.
 */
class EditorMenuTest extends WP_UnitTestCase {

	public function tear_down() {
		unset( $GLOBALS['current_screen'], $GLOBALS['post'] );
		wp_dequeue_script( EditorMenu::HANDLE );
		wp_deregister_script( EditorMenu::HANDLE );
		remove_all_filters( 'use_block_editor_for_post' );
		parent::tear_down();
	}

	/**
	 * Set the screen and global post, run the hook's callback as the given user.
	 *
	 * @param string   $screen  A screen id such as 'post' or 'edit-post'.
	 * @param int|null $post_id The post being edited, if any.
	 * @param int      $user    The user.
	 * @param bool     $block   Whether the screen is the block editor.
	 */
	private function enqueue_on( string $screen, ?int $post_id, int $user, bool $block = true ): void {
		wp_set_current_user( $user );
		set_current_screen( $screen );
		get_current_screen()->is_block_editor( $block );
		$GLOBALS['post'] = null === $post_id ? null : get_post( $post_id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		EditorMenu::enqueue();
	}

	private function editor(): int {
		return self::factory()->user->create( array( 'role' => 'editor' ) );
	}

	public function test_enqueued_with_the_inline_url_on_a_block_editor_post_screen() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$this->enqueue_on( 'post', $id, $this->editor() );

		$this->assertTrue( wp_script_is( EditorMenu::HANDLE, 'enqueued' ) );
		$before = wp_scripts()->get_data( EditorMenu::HANDLE, 'before' );
		$this->assertStringContainsString( wp_json_encode( wp_specialchars_decode( Handler::url( $id ) ) ), implode( '', (array) $before ) );
		$this->assertSame( 1, wp_scripts()->registered[ EditorMenu::HANDLE ]->extra['group'] );
	}

	public function test_not_enqueued_in_the_classic_editor() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$this->enqueue_on( 'post', $id, $this->editor(), false );
		$this->assertFalse( wp_script_is( EditorMenu::HANDLE, 'enqueued' ) );
	}

	public function test_not_enqueued_in_the_site_editor() {
		$this->enqueue_on( 'site-editor', null, $this->editor() );
		$this->assertFalse( wp_script_is( EditorMenu::HANDLE, 'enqueued' ) );
	}

	public function test_not_enqueued_on_the_posts_list() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$this->enqueue_on( 'edit-post', $id, $this->editor() );
		$this->assertFalse( wp_script_is( EditorMenu::HANDLE, 'enqueued' ) );
	}

	public function test_not_enqueued_on_the_front_end() {
		wp_set_current_user( $this->editor() );
		EditorMenu::enqueue();
		$this->assertFalse( wp_script_is( EditorMenu::HANDLE, 'enqueued' ) );
	}

	public function test_not_enqueued_for_an_auto_draft() {
		$id = self::factory()->post->create( array( 'post_status' => 'auto-draft' ) );
		$this->enqueue_on( 'post', $id, $this->editor() );
		$this->assertFalse( wp_script_is( EditorMenu::HANDLE, 'enqueued' ) );
	}

	public function test_not_enqueued_for_an_author_on_anothers_post() {
		$id     = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$this->enqueue_on( 'post', $id, $author );
		$this->assertFalse( wp_script_is( EditorMenu::HANDLE, 'enqueued' ) );
	}
}
