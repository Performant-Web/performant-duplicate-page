<?php
/**
 * A copy made on a subsite of a network stays on that subsite (SPEC §11, §7, §12).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Copier;
use Performant\DuplicatePage\Permissions;
use WP_UnitTestCase;

/**
 * Covers per-site copies on a network. Runs in bin/check's "PHPUnit multisite" run only.
 *
 * @group ms-required
 */
class MultisiteTest extends WP_UnitTestCase {

	const GENRE = 'perfdup_genre';

	public function set_up() {
		parent::set_up();
		register_taxonomy( self::GENRE, 'page' );
	}

	public function tear_down() {
		unregister_taxonomy( self::GENRE );
		parent::tear_down();
	}

	/**
	 * Skip unless the suite runs as a network.
	 */
	private function require_multisite() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
	}

	/**
	 * Make sure the taxonomy is attached to pages on the current site (it is per-site state after a switch).
	 */
	private function ensure_genre_on_pages() {
		if ( ! taxonomy_exists( self::GENRE ) ) {
			register_taxonomy( self::GENRE, 'page' );
		}
	}

	/**
	 * A page with meta and a term, created on the given subsite.
	 *
	 * @param int $blog_id The subsite.
	 * @return int The page id, on that subsite.
	 */
	private function subsite_page( int $blog_id ): int {
		switch_to_blog( $blog_id );
		$this->ensure_genre_on_pages();
		$term = self::factory()->term->create( array( 'taxonomy' => self::GENRE ) );
		$page = self::factory()->post->create(
			array(
				'post_type'  => 'page',
				'post_title' => 'Subsite page',
			)
		);
		update_post_meta( $page, '_wp_page_template', 'wide.php' );
		wp_set_object_terms( $page, array( $term ), self::GENRE );
		restore_current_blog();

		return $page;
	}

	public function test_copy_on_subsite_exists_only_on_that_subsite() {
		$this->require_multisite();
		$blog = self::factory()->blog->create();
		$user = self::factory()->user->create( array( 'role' => 'editor' ) );
		add_user_to_blog( $blog, $user, 'editor' );
		$page = $this->subsite_page( $blog );

		wp_set_current_user( $user );
		switch_to_blog( $blog );
		$this->ensure_genre_on_pages();
		$copy = Copier::copy( get_post( $page ) );
		$post = get_post( $copy );

		$this->assertSame( 'page', $post->post_type );
		$this->assertSame( 'draft', $post->post_status );
		$this->assertSame( 'wide.php', get_post_meta( $copy, '_wp_page_template', true ) );
		$this->assertCount( 1, wp_get_object_terms( $copy, self::GENRE ) );
		restore_current_blog();

		switch_to_blog( get_main_site_id() );
		$on_main_site = get_posts(
			array(
				'post_type'   => 'any',
				'post_status' => 'any',
				'title'       => 'Subsite page (Copy)',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
		restore_current_blog();

		$this->assertSame( array(), $on_main_site, 'The copy must not exist on the main site.' );
	}

	public function test_main_site_post_count_is_unchanged_by_subsite_copy() {
		$this->require_multisite();
		$blog = self::factory()->blog->create();
		$user = self::factory()->user->create( array( 'role' => 'editor' ) );
		add_user_to_blog( $blog, $user, 'editor' );
		$page = $this->subsite_page( $blog );

		$before = (array) wp_count_posts( 'page' );
		wp_set_current_user( $user );
		switch_to_blog( $blog );
		Copier::copy( get_post( $page ) );
		restore_current_blog();

		$this->assertSame( $before, (array) wp_count_posts( 'page' ) );
	}

	public function test_main_site_editor_without_a_subsite_role_cannot_duplicate_there() {
		$this->require_multisite();
		$blog = self::factory()->blog->create();
		$page = $this->subsite_page( $blog );
		// Editor on the main site only: no role on the subsite.
		$main_editor = self::factory()->user->create( array( 'role' => 'editor' ) );

		switch_to_blog( $blog );
		$allowed = Permissions::can_duplicate( $page, $main_editor );
		restore_current_blog();

		$this->assertFalse( $allowed );
	}
}
