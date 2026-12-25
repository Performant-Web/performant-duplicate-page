<?php
/**
 * Meta copy fidelity (SPEC §8 F3, §6).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\MetaCopier;
use WP_UnitTestCase;

/**
 * Covers MetaCopier::copy.
 */
class MetaCopyTest extends WP_UnitTestCase {

	private function pair(): array {
		return array( self::factory()->post->create(), self::factory()->post->create() );
	}

	public function test_values_are_identical_after_copy() {
		list( $a, $b ) = $this->pair();
		$values        = array(
			'_arr'            => array(
				'x' => array( 1, 'two\\three' ),
				'y' => 'z',
			),
			'_json'           => '{"a":"quote \" and \\\\u00e9"}',
			'_elementor_data' => '[{"id":"1","settings":{"html":"<a href=\"x\">\\\\n</a>","t":"caf\\u00e9"}}]',
			'_big'            => str_repeat( 'a\\"', 350000 ),
		);
		foreach ( $values as $k => $v ) {
			add_post_meta( $a, $k, wp_slash( $v ) );
		}

		$this->assertTrue( MetaCopier::copy( $a, $b ) );

		foreach ( $values as $k => $v ) {
			$this->assertSame( $v, get_post_meta( $b, $k, true ), $k );
			$this->assertSame( get_post_meta( $a, $k, true ), get_post_meta( $b, $k, true ) );
		}
	}

	public function test_multi_value_key_keeps_order() {
		list( $a, $b ) = $this->pair();
		foreach ( array( 'three', 'one', 'two' ) as $v ) {
			add_post_meta( $a, '_multi', $v );
		}
		MetaCopier::copy( $a, $b );
		$this->assertSame( array( 'three', 'one', 'two' ), get_post_meta( $b, '_multi', false ) );
	}

	public function test_default_skip_list() {
		list( $a, $b ) = $this->pair();
		foreach ( array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date', '_keep' ) as $k ) {
			update_post_meta( $a, $k, 'v' );
		}
		MetaCopier::copy( $a, $b );
		foreach ( array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' ) as $k ) {
			$this->assertSame( array(), get_post_meta( $b, $k, false ), $k );
		}
		$this->assertSame( 'v', get_post_meta( $b, '_keep', true ) );
	}

	public function test_filter_adds_keys() {
		list( $a, $b ) = $this->pair();
		update_post_meta( $a, '_secret', 'v' );
		update_post_meta( $a, '_edit_lock', 'v' );
		$add = static function ( $keys ) {
			$keys[] = '_secret';
			return $keys;
		};
		add_filter( 'perfdup_skip_meta_keys', $add );
		MetaCopier::copy( $a, $b );
		remove_filter( 'perfdup_skip_meta_keys', $add );
		$this->assertSame( array(), get_post_meta( $b, '_secret', false ) );
		$this->assertSame( array(), get_post_meta( $b, '_edit_lock', false ) );
	}

	public function test_non_array_filter_falls_back_to_defaults() {
		list( $a, $b ) = $this->pair();
		update_post_meta( $a, '_edit_lock', 'v' );
		update_post_meta( $a, '_keep', 'v' );
		$bad = static function () {
			return 'nope';
		};
		add_filter( 'perfdup_skip_meta_keys', $bad );
		MetaCopier::copy( $a, $b );
		remove_filter( 'perfdup_skip_meta_keys', $bad );
		$this->assertSame( array(), get_post_meta( $b, '_edit_lock', false ) );
		$this->assertSame( 'v', get_post_meta( $b, '_keep', true ) );
	}

	public function test_original_rows_unchanged() {
		global $wpdb;
		list( $a, $b ) = $this->pair();
		update_post_meta( $a, '_x', array( 'k' => 'v\\w' ) );
		add_post_meta( $a, '_y', 'one' );
		add_post_meta( $a, '_y', 'two' );
		$sql    = $wpdb->prepare( "SELECT meta_id, meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $a ); // phpcs:ignore WordPress.DB
		$before = $wpdb->get_results( $sql ); // phpcs:ignore WordPress.DB
		MetaCopier::copy( $a, $b );
		$this->assertEquals( $before, $wpdb->get_results( $sql ) ); // phpcs:ignore WordPress.DB
	}

	public function test_many_rows_use_one_read_query() {
		global $wpdb;
		list( $a, $b ) = $this->pair();
		$rows          = array();
		for ( $i = 0; $i < 5000; $i++ ) {
			$rows[] = $wpdb->prepare( '(%d, %s, %s)', $a, 'k' . $i, 'v' . $i );
		}
		// phpcs:disable WordPress.DB
		$wpdb->query( "INSERT INTO {$wpdb->postmeta} (post_id, meta_key, meta_value) VALUES " . implode( ',', $rows ) );
		// phpcs:enable WordPress.DB

		$reads = 0;
		$count = static function ( $query ) use ( &$reads ) {
			if ( 0 === stripos( ltrim( $query ), 'SELECT' ) ) {
				++$reads;
			}
			return $query;
		};
		add_filter( 'query', $count );
		MetaCopier::copy( $a, $b );
		remove_filter( 'query', $count );

		$this->assertSame( 'v4999', get_post_meta( $b, 'k4999', true ) );
		// One read for the original's meta; add_post_meta may read nothing else (non-unique add).
		$this->assertSame( 1, $reads );
	}
}
