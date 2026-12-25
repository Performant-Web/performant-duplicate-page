<?php
/**
 * Who may duplicate which post (SPEC §7, §8 F5, §13).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Permissions;
use WP_UnitTestCase;

/**
 * Covers Permissions::can_duplicate: the capability rules and the post types and statuses that are never copied.
 */
class PermissionsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();

		register_post_type(
			'perfdup_private',
			array(
				'public'  => false,
				'show_ui' => true,
			)
		);
		register_post_type(
			'perfdup_hidden',
			array(
				'public'  => true,
				'show_ui' => false,
			)
		);
		register_post_type(
			'perfdup_nocreate',
			array(
				'public'       => true,
				'show_ui'      => true,
				'capabilities' => array(
					'create_posts' => 'do_not_allow',
				),
				'map_meta_cap' => true,
			)
		);
	}

	public function tear_down() {
		unregister_post_type( 'perfdup_private' );
		unregister_post_type( 'perfdup_hidden' );
		unregister_post_type( 'perfdup_nocreate' );

		parent::tear_down();
	}

	public function test_an_administrator_may_duplicate_any_users_post() {
		$admin  = $this->user( 'administrator' );
		$author = $this->user( 'author' );
		$post   = $this->post_by( $author );

		$this->assertTrue( Permissions::can_duplicate( $post, $admin ) );
	}

	public function test_an_editor_may_duplicate_others_posts() {
		$editor = $this->user( 'editor' );
		$post   = $this->post_by( $this->user( 'author' ) );

		$this->assertTrue( Permissions::can_duplicate( $post, $editor ) );
	}

	public function test_an_author_may_duplicate_their_own_post_but_not_another_authors() {
		$author  = $this->user( 'author' );
		$own     = $this->post_by( $author );
		$not_own = $this->post_by( $this->user( 'author' ) );

		$this->assertTrue( Permissions::can_duplicate( $own, $author ) );
		$this->assertFalse( Permissions::can_duplicate( $not_own, $author ) );
	}

	public function test_a_contributor_may_not_duplicate_their_own_published_post() {
		$contributor = $this->user( 'contributor' );
		$post        = $this->post_by( $contributor );

		$this->assertFalse( Permissions::can_duplicate( $post, $contributor ) );
	}

	public function test_a_subscriber_may_not_duplicate_any_post() {
		$subscriber = $this->user( 'subscriber' );
		$post       = $this->factory()->post->create( array( 'post_status' => 'publish' ) );

		$this->assertFalse( Permissions::can_duplicate( $post, $subscriber ) );
	}

	public function test_a_trashed_post_and_an_auto_draft_may_not_be_duplicated() {
		$admin   = $this->user( 'administrator' );
		$trashed = $this->factory()->post->create( array( 'post_status' => 'trash' ) );
		$auto    = $this->factory()->post->create( array( 'post_status' => 'auto-draft' ) );

		$this->assertFalse( Permissions::can_duplicate( $trashed, $admin ) );
		$this->assertFalse( Permissions::can_duplicate( $auto, $admin ) );
	}

	public function test_an_attachment_may_not_be_duplicated() {
		$admin      = $this->user( 'administrator' );
		$attachment = $this->factory()->attachment->create_object( 'image.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );

		$this->assertFalse( Permissions::can_duplicate( $attachment, $admin ) );
	}

	public function test_a_registered_type_that_is_not_public_may_not_be_duplicated() {
		$admin = $this->user( 'administrator' );
		$post  = $this->published_of_type( 'perfdup_private' );

		$this->assertFalse( Permissions::can_duplicate( $post, $admin ) );
	}

	public function test_a_public_type_without_an_admin_list_may_not_be_duplicated() {
		$admin = $this->user( 'administrator' );
		$post  = $this->published_of_type( 'perfdup_hidden' );

		$this->assertFalse( Permissions::can_duplicate( $post, $admin ) );
	}

	public function test_a_user_who_cannot_create_posts_of_the_type_may_not_duplicate_it() {
		$admin = $this->user( 'administrator' );
		$post  = $this->published_of_type( 'perfdup_nocreate' );

		// The administrator can edit the post, so only the create_posts check is what refuses the copy.
		$this->assertTrue( user_can( $admin, 'edit_post', $post ) );
		$this->assertFalse( Permissions::can_duplicate( $post, $admin ) );
	}

	public function test_an_editor_may_duplicate_a_page_a_private_post_and_a_password_protected_post() {
		$editor   = $this->user( 'editor' );
		$page     = $this->published_of_type( 'page' );
		$private  = $this->factory()->post->create( array( 'post_status' => 'private' ) );
		$password = $this->factory()->post->create(
			array(
				'post_status'   => 'publish',
				'post_password' => 'secret',
			)
		);

		$this->assertTrue( Permissions::can_duplicate( $page, $editor ) );
		$this->assertTrue( Permissions::can_duplicate( $private, $editor ) );
		$this->assertTrue( Permissions::can_duplicate( $password, $editor ) );
	}

	public function test_a_missing_post_may_not_be_duplicated() {
		$admin = $this->user( 'administrator' );

		$this->assertFalse( Permissions::can_duplicate( 999999, $admin ) );
		$this->assertFalse( Permissions::can_duplicate( 0, $admin ) );
	}

	public function test_a_null_user_means_the_current_user() {
		$editor = $this->user( 'editor' );
		$post   = $this->factory()->post->create( array( 'post_status' => 'publish' ) );

		wp_set_current_user( $editor );
		$this->assertTrue( Permissions::can_duplicate( $post ) );

		wp_set_current_user( 0 );
		$this->assertFalse( Permissions::can_duplicate( $post ) );
	}

	/**
	 * A new user with the given role.
	 *
	 * @param string $role Role name.
	 * @return int
	 */
	private function user( string $role ): int {
		return $this->factory()->user->create( array( 'role' => $role ) );
	}

	/**
	 * A published post of the given type, by the default author.
	 *
	 * @param string $type Post type.
	 * @return int
	 */
	private function published_of_type( string $type ): int {
		return $this->factory()->post->create(
			array(
				'post_type'   => $type,
				'post_status' => 'publish',
			)
		);
	}

	/**
	 * A published post written by the given user.
	 *
	 * @param int $author_id Author id.
	 * @return int
	 */
	private function post_by( int $author_id ): int {
		return $this->factory()->post->create(
			array(
				'post_author' => $author_id,
				'post_status' => 'publish',
			)
		);
	}
}
