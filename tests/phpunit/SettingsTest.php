<?php
/**
 * The settings option, its sanitising and its screen wiring (SPEC §8 F10).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Settings;
use WP_UnitTestCase;

/**
 * Covers Settings: defaults, sanitiser, the "all types" rule, and the save path's guards.
 */
class SettingsTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		Settings::register_setting();
	}

	public function tear_down() {
		unregister_post_type( 'perfdup_late' );
		unregister_setting( Settings::PAGE, Settings::OPTION );
		parent::tear_down();
	}

	public function test_defaults_with_no_stored_option() {
		$this->assertSame( 'draft', Settings::status() );
		$this->assertSame( '(Copy)', Settings::suffix() );
		$this->assertTrue( Settings::allows_type( 'post' ) );
		$this->assertTrue( Settings::allows_type( 'page' ) );
		$this->assertFalse( Settings::allows_type( 'attachment' ) );
		$this->assertTrue( Settings::admin_bar() );
	}

	public function test_status_is_only_draft_or_pending() {
		foreach ( array( 'publish', 'future', 'private', '' ) as $status ) {
			$this->assertSame( 'draft', Settings::sanitize( array( 'status' => $status ) )['status'], $status );
		}
		$this->assertSame( 'pending', Settings::sanitize( array( 'status' => 'pending' ) )['status'] );
	}

	public function test_suffix_is_trimmed_to_forty_plain_characters() {
		$this->assertSame( str_repeat( 'a', 40 ), Settings::sanitize( array( 'suffix' => str_repeat( 'a', 60 ) ) )['suffix'] );
		$this->assertSame( 'Copy', Settings::sanitize( array( 'suffix' => '<b>Copy</b>' ) )['suffix'] );
		$this->assertSame( '', Settings::sanitize( array( 'suffix' => '' ) )['suffix'] );
	}

	public function test_post_types_keep_only_editable_types() {
		register_post_type( 'perfdup_hidden', array( 'public' => false ) );
		$out = Settings::sanitize( array( 'post_types' => array( 'post', 'attachment', 'perfdup_hidden', 'nope' ) ) );
		unregister_post_type( 'perfdup_hidden' );
		$this->assertSame( array( 'post' ), $out['post_types'] );
	}

	public function test_all_types_ticked_leaves_the_key_out() {
		$out = Settings::sanitize( array( 'post_types' => Settings::editable_types() ) );
		$this->assertArrayNotHasKey( 'post_types', $out );
	}

	public function test_a_type_registered_later_is_allowed_when_the_key_is_left_out() {
		update_option( Settings::OPTION, Settings::sanitize( array( 'post_types' => Settings::editable_types() ) ) );
		register_post_type(
			'perfdup_late',
			array(
				'public'  => true,
				'show_ui' => true,
			)
		);
		$this->assertTrue( Settings::allows_type( 'perfdup_late' ) );
	}

	public function test_an_empty_stored_list_allows_no_type() {
		update_option( Settings::OPTION, Settings::sanitize( array( 'post_types' => array( '' ) ) ) );
		$this->assertFalse( Settings::allows_type( 'post' ) );
		$this->assertFalse( Settings::allows_type( 'page' ) );
	}

	public function test_an_editor_cannot_save_and_a_wrong_nonce_fails() {
		$this->assertFalse( user_can( self::factory()->user->create( array( 'role' => 'editor' ) ), 'manage_options' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
		$this->assertFalse( wp_verify_nonce( 'wrong', Settings::PAGE . '-options' ) );
		$this->assertSame( 1, wp_verify_nonce( wp_create_nonce( Settings::PAGE . '-options' ), Settings::PAGE . '-options' ) );
	}

	public function test_saving_through_the_setting_sanitises_and_autoloads() {
		update_option(
			Settings::OPTION,
			array(
				'status'    => 'publish',
				'admin_bar' => '1',
			)
		);
		$this->assertSame( 'draft', get_option( Settings::OPTION )['status'] );
		$this->assertArrayHasKey( Settings::OPTION, wp_load_alloptions( true ) );
	}

	public function test_get_adds_no_queries_once_options_are_loaded() {
		global $wpdb;
		update_option( Settings::OPTION, array( 'status' => 'pending' ) );
		wp_load_alloptions( true );
		get_option( Settings::OPTION );
		$start = $wpdb->num_queries;
		Settings::get();
		Settings::status();
		$this->assertSame( $start, $wpdb->num_queries );
	}

	public function test_reading_unsaved_settings_adds_no_query() {
		global $wpdb;
		delete_option( Settings::OPTION );
		wp_load_alloptions( true );
		wp_cache_delete( 'notoptions', 'options' );
		$start = $wpdb->num_queries;
		Settings::status();
		Settings::allows_type( 'post' );
		Settings::admin_bar();
		Settings::is_saved();
		$this->assertSame( $start, $wpdb->num_queries, 'a missing option must not cost a query on a request without an object cache' );
	}

	public function test_is_saved_follows_the_stored_option() {
		$this->assertFalse( Settings::is_saved() );
		update_option( Settings::OPTION, array( 'status' => 'pending' ) );
		$this->assertTrue( Settings::is_saved() );
	}
}
