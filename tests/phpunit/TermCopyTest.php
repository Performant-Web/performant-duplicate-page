<?php
/**
 * Term copy fidelity (SPEC §8 F3, §7 format).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\TermCopier;
use WP_UnitTestCase;

/**
 * Covers TermCopier::copy.
 */
class TermCopyTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		register_taxonomy( 'perfdup_genre', 'post' );
	}

	public function tear_down() {
		unregister_taxonomy( 'perfdup_genre' );
		parent::tear_down();
	}

	private function pair(): array {
		return array( self::factory()->post->create(), self::factory()->post->create() );
	}

	private function term_ids( int $post_id, string $taxonomy ): array {
		$ids = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
		sort( $ids );
		return array_map( 'intval', $ids );
	}

	public function test_every_taxonomy_term_appears_on_copy_by_id() {
		list( $a, $b ) = $this->pair();
		$cats          = self::factory()->category->create_many( 2 );
		$tags          = self::factory()->tag->create_many( 3 );
		$genre         = self::factory()->term->create( array( 'taxonomy' => 'perfdup_genre' ) );
		wp_set_object_terms( $a, $cats, 'category' );
		wp_set_object_terms( $a, $tags, 'post_tag' );
		wp_set_object_terms( $a, array( $genre ), 'perfdup_genre' );
		set_post_format( $a, 'gallery' );

		$this->assertTrue( TermCopier::copy( $a, $b ) );

		$this->assertSame( $this->term_ids( $a, 'category' ), $this->term_ids( $b, 'category' ) );
		$this->assertSame( $this->term_ids( $a, 'post_tag' ), $this->term_ids( $b, 'post_tag' ) );
		$this->assertSame( $this->term_ids( $a, 'perfdup_genre' ), $this->term_ids( $b, 'perfdup_genre' ) );
		$this->assertSame( array( 'post-format-gallery' ), array_column( get_the_terms( $b, 'post_format' ), 'slug' ) );
	}

	public function test_empty_taxonomy_clears_default_category_on_copy() {
		list( $a, $b ) = $this->pair();
		// The factory gives the copy the default category; the original has none, so the copy must have none.
		wp_set_object_terms( $a, array(), 'category' );
		$this->assertNotEmpty( $this->term_ids( $b, 'category' ) );

		$this->assertTrue( TermCopier::copy( $a, $b ) );

		$this->assertSame( array(), $this->term_ids( $b, 'category' ) );
	}

	public function test_post_type_without_taxonomies_writes_nothing() {
		register_post_type( 'perfdup_bare', array( 'taxonomies' => array() ) );
		$a      = self::factory()->post->create( array( 'post_type' => 'perfdup_bare' ) );
		$b      = self::factory()->post->create( array( 'post_type' => 'perfdup_bare' ) );
		$before = wp_count_terms( array( 'taxonomy' => 'category' ) );

		$this->assertTrue( TermCopier::copy( $a, $b ) );

		$this->assertSame( $before, wp_count_terms( array( 'taxonomy' => 'category' ) ) );
		unregister_post_type( 'perfdup_bare' );
	}

	public function test_original_terms_and_term_counts_are_unchanged() {
		list( $a, $b ) = $this->pair();
		$cats          = self::factory()->category->create_many( 2 );
		wp_set_object_terms( $a, $cats, 'category' );
		$terms_before = $this->term_ids( $a, 'category' );
		$count_before = wp_count_terms( array( 'taxonomy' => 'category' ) );

		TermCopier::copy( $a, $b );

		$this->assertSame( $terms_before, $this->term_ids( $a, 'category' ) );
		$this->assertSame( $count_before, wp_count_terms( array( 'taxonomy' => 'category' ) ) );
	}

	public function test_no_new_term_is_created() {
		list( $a, $b ) = $this->pair();
		wp_set_object_terms( $a, array( 'alpha', 'beta' ), 'post_tag' );
		$before = wp_count_terms( array( 'taxonomy' => 'post_tag' ) );

		TermCopier::copy( $a, $b );

		$this->assertSame( $before, wp_count_terms( array( 'taxonomy' => 'post_tag' ) ) );
	}
}
