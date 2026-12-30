<?php
/**
 * Copier behaviour (SPEC §8 F1, F3, F6).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Copier;
use Performant\DuplicatePage\Settings;
use WP_UnitTestCase;

/**
 * Covers Copier::copy.
 */
class CopierTest extends WP_UnitTestCase {

	const PLAIN_TYPE = 'perfdup_plain';

	public function set_up() {
		parent::set_up();
		// A public type with a list screen but no editor support: its posts have a title only.
		register_post_type(
			self::PLAIN_TYPE,
			array(
				'public'   => true,
				'show_ui'  => true,
				'supports' => array( 'title' ),
			)
		);
	}

	public function tear_down() {
		unregister_post_type( self::PLAIN_TYPE );
		parent::tear_down();
	}

	private function copy( int $id ) {
		return Copier::copy( get_post( $id ) );
	}

	public function test_page_copy_fields() {
		$user   = self::factory()->user->create( array( 'role' => 'editor' ) );
		$parent = self::factory()->post->create( array( 'post_type' => 'page' ) );
		$id     = self::factory()->post->create(
			array(
				'post_type'      => 'page',
				'post_title'     => 'About',
				'post_parent'    => $parent,
				'menu_order'     => 7,
				'post_content'   => 'Body',
				'post_excerpt'   => 'Short',
				'comment_status' => 'closed',
				'ping_status'    => 'closed',
			)
		);
		update_post_meta( $id, '_wp_page_template', 'wide.php' );
		wp_set_current_user( $user );

		$copy = $this->copy( $id );
		$post = get_post( $copy );

		$this->assertSame( 'page', $post->post_type );
		$this->assertSame( 'draft', $post->post_status );
		$this->assertSame( 'About (Copy)', $post->post_title );
		$this->assertSame( $parent, (int) $post->post_parent );
		$this->assertSame( 7, (int) $post->menu_order );
		$this->assertSame( 'Body', $post->post_content );
		$this->assertSame( 'Short', $post->post_excerpt );
		$this->assertSame( 'closed', $post->comment_status );
		$this->assertSame( 'closed', $post->ping_status );
		$this->assertSame( 'wide.php', get_post_meta( $copy, '_wp_page_template', true ) );
		$this->assertSame( $user, (int) $post->post_author );
	}

	public function test_non_published_originals_give_undated_drafts() {
		foreach ( array( 'future', 'private', 'pending' ) as $status ) {
			$args = array( 'post_status' => $status );
			if ( 'future' === $status ) {
				$args['post_date'] = gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS );
			}
			$post = get_post( $this->copy( self::factory()->post->create( $args ) ) );
			$this->assertSame( 'draft', $post->post_status, $status );
			$this->assertSame( '0000-00-00 00:00:00', $post->post_date_gmt, $status );
		}
	}

	public function test_slugs_count_up() {
		$id = self::factory()->post->create(
			array(
				'post_title' => 'Hello',
				'post_name'  => 'hello',
			)
		);
		$this->assertSame( 'hello-2', get_post( $this->copy( $id ) )->post_name );
		$this->assertSame( 'hello-3', get_post( $this->copy( $id ) )->post_name );
	}

	public function test_title_with_quotes_and_emoji_survives() {
		$title = 'It\'s "quoted" \\ 🎉';
		$id    = self::factory()->post->create( array( 'post_title' => wp_slash( $title ) ) );
		$this->assertSame( $title . ' (Copy)', get_post( $this->copy( $id ) )->post_title );
	}

	public function test_empty_post_copies() {
		$id = self::factory()->post->create(
			array(
				'post_title'   => '',
				'post_content' => '',
			)
		);
		$this->assertIsInt( $this->copy( $id ) );
	}

	public function test_filters_and_action() {
		$id    = self::factory()->post->create();
		$calls = array();
		add_filter( 'perfdup_copy_title', fn() => 'Custom' );
		add_action(
			'perfdup_post_copied',
			function ( $copied, $orig ) use ( &$calls ) {
				$calls[] = array( $copied, $orig );
			},
			10,
			2
		);

		$new = $this->copy( $id );

		$this->assertSame( 'Custom', get_post( $new )->post_title );
		$this->assertSame( array( array( $new, $id ) ), $calls );
	}

	public function test_meta_failure_rolls_back() {
		$id = self::factory()->post->create();
		update_post_meta( $id, 'k', 'v' );
		$args   = array(
			'post_type'   => 'post',
			'post_status' => 'any',
			'numberposts' => -1,
			'fields'      => 'ids',
		);
		$before = count( get_posts( $args ) );
		add_filter( 'add_post_metadata', '__return_false' );

		$result = $this->copy( $id );

		remove_filter( 'add_post_metadata', '__return_false' );
		$this->assertWPError( $result );
		$this->assertSame( 'perfdup_copy_failed', $result->get_error_code() );
		$after = count( get_posts( $args ) );
		$this->assertSame( $before, $after );
	}

	public function test_featured_image_stays_the_same_attachment() {
		$id         = self::factory()->post->create();
		$attachment = self::factory()->attachment->create_object( 'image.jpg', 0, array( 'post_mime_type' => 'image/jpeg' ) );
		set_post_thumbnail( $id, $attachment );
		$before = (int) wp_count_posts( 'attachment' )->inherit;

		$copy = $this->copy( $id );

		$this->assertSame( $attachment, get_post_thumbnail_id( $copy ) );
		$this->assertSame( $before, (int) wp_count_posts( 'attachment' )->inherit );
	}

	public function test_type_without_editor_support_copies_as_a_draft() {
		$id   = self::factory()->post->create(
			array(
				'post_type'    => self::PLAIN_TYPE,
				'post_status'  => 'publish',
				'post_title'   => 'Plain',
				'post_content' => '',
			)
		);
		$copy = get_post( $this->copy( $id ) );

		$this->assertSame( self::PLAIN_TYPE, $copy->post_type );
		$this->assertSame( 'draft', $copy->post_status );
		$this->assertSame( 'Plain (Copy)', $copy->post_title );
		$this->assertSame( '', $copy->post_content );
	}

	public function test_unsaved_settings_keep_the_translated_copy_title() {
		delete_option( Settings::OPTION );
		$id = self::factory()->post->create( array( 'post_title' => 'Plain' ) );
		$this->assertSame( 'Plain (Copy)', get_post( $this->copy( $id ) )->post_title );
	}

	public function test_saved_suffix_is_added_after_a_space() {
		update_option( Settings::OPTION, array( 'suffix' => 'v2' ) );
		$id = self::factory()->post->create( array( 'post_title' => 'Plain' ) );
		$this->assertSame( 'Plain v2', get_post( $this->copy( $id ) )->post_title );
	}

	public function test_saved_empty_suffix_keeps_the_original_title() {
		update_option( Settings::OPTION, array( 'suffix' => '' ) );
		$id = self::factory()->post->create( array( 'post_title' => 'Plain' ) );
		$this->assertSame( 'Plain', get_post( $this->copy( $id ) )->post_title );
	}

	public function test_saved_suffix_keeps_quotes_and_emoji() {
		update_option( Settings::OPTION, array( 'suffix' => '"v2" 🎉' ) );
		$title = 'It\'s "quoted" \\ 🎉';
		$id    = self::factory()->post->create( array( 'post_title' => wp_slash( $title ) ) );
		$this->assertSame( $title . ' "v2" 🎉', get_post( $this->copy( $id ) )->post_title );
	}

	public function test_copy_title_filter_runs_after_the_suffix() {
		update_option( Settings::OPTION, array( 'suffix' => 'v2' ) );
		add_filter(
			'perfdup_copy_title',
			static function ( $title ) {
				return strtoupper( $title );
			}
		);
		$id = self::factory()->post->create( array( 'post_title' => 'Plain' ) );
		$this->assertSame( 'PLAIN V2', get_post( $this->copy( $id ) )->post_title );
		remove_all_filters( 'perfdup_copy_title' );
	}

	public function test_query_budget() {
		global $wpdb;
		$id = self::factory()->post->create();
		for ( $i = 0; $i < 100; $i++ ) {
			add_post_meta( $id, 'key_' . $i, 'v' );
		}
		wp_set_object_terms( $id, self::factory()->tag->create_many( 5 ), 'post_tag' );

		$tables = array( $wpdb->postmeta, $wpdb->terms, $wpdb->term_taxonomy, $wpdb->term_relationships );
		$budget = new QueryBudget( $tables );
		add_filter( 'query', array( $budget, 'count' ) );
		$start = $wpdb->num_queries;
		$this->copy( $id );
		$total = $wpdb->num_queries - $start;
		remove_filter( 'query', array( $budget, 'count' ) );

		// SPEC §10: 41 reads measured, mostly core's own (wp_insert_post, slug checks, term API); 45 leaves headroom.
		$this->assertLessThanOrEqual( 45, count( $budget->reads ), $budget->report( $total ) );
	}
}
