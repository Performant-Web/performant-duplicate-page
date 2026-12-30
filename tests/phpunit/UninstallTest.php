<?php
/**
 * Uninstall: the version option goes, the copies stay (SPEC §14, §12 P6).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Copier;
use Performant\DuplicatePage\Plugin;
use Performant\DuplicatePage\Settings;
use Performant\DuplicatePage\Uninstall;
use WP_UnitTestCase;

/**
 * Covers Uninstall::run and the uninstall.php entry point.
 */
class UninstallTest extends WP_UnitTestCase {

	public function test_uninstall_leaves_no_perfdup_option_and_keeps_copies() {
		$user = self::factory()->user->create( array( 'role' => 'editor' ) );
		wp_set_current_user( $user );
		$original = self::factory()->post->create( array( 'post_title' => 'Kept' ) );
		$copy     = Copier::copy( get_post( $original ) );
		Plugin::activate();

		Uninstall::run();

		$this->assertSame( array(), $this->perfdup_option_names() );
		$this->assertIsInt( $copy );
		$this->assertSame( 'draft', get_post_status( $copy ) );
		$this->assertSame( 'publish', get_post_status( $original ) );
	}

	public function test_uninstall_removes_the_settings_option_too() {
		update_option( Settings::OPTION, array( 'post_types' => array( 'post' ) ), false );
		Plugin::activate();

		Uninstall::run();

		$this->assertSame( array(), $this->perfdup_option_names() );
	}

	public function test_uninstall_with_no_saved_settings_still_removes_the_version() {
		Plugin::activate();
		$this->assertFalse( get_option( Settings::OPTION, false ) );

		Uninstall::run();

		$this->assertFalse( get_option( Plugin::VERSION_OPTION ) );
		$this->assertSame( array(), $this->perfdup_option_names() );
	}

	public function test_multisite_uninstall_removes_the_settings_on_every_site() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
		$second = self::factory()->blog->create();
		update_option( Settings::OPTION, array( 'post_types' => array( 'post' ) ), false );
		switch_to_blog( $second );
		update_option( Settings::OPTION, array( 'post_types' => array( 'page' ) ), false );
		restore_current_blog();

		Uninstall::run();

		$this->assertFalse( get_option( Settings::OPTION, false ) );
		switch_to_blog( $second );
		$left = get_option( Settings::OPTION, false );
		restore_current_blog();
		$this->assertFalse( $left );
	}

	public function test_uninstall_php_runs_the_routine() {
		Plugin::activate();
		if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
			define( 'WP_UNINSTALL_PLUGIN', 'performant-duplicate-page/performant-duplicate-page.php' ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedConstantFound -- Core's constant, as uninstall_plugin() defines it.
		}

		include dirname( __DIR__, 2 ) . '/uninstall.php';

		$this->assertFalse( get_option( Plugin::VERSION_OPTION ) );
	}

	public function test_multisite_uninstall_removes_the_option_on_every_site() {
		if ( ! is_multisite() ) {
			$this->markTestSkipped( 'Multisite only.' );
		}
		$second = self::factory()->blog->create();
		update_option( Plugin::VERSION_OPTION, PERFDUP_VERSION, false );
		switch_to_blog( $second );
		update_option( Plugin::VERSION_OPTION, PERFDUP_VERSION, false );
		restore_current_blog();

		Uninstall::run();

		$this->assertFalse( get_option( Plugin::VERSION_OPTION ) );
		switch_to_blog( $second );
		$left = get_option( Plugin::VERSION_OPTION );
		restore_current_blog();
		$this->assertFalse( $left );
	}

	/**
	 * Every option whose name starts with perfdup_, read from the table.
	 *
	 * @return string[]
	 */
	private function perfdup_option_names() {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Only the options table shows every row a stray write would leave; the table name is core's.
		return $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_name", $wpdb->esc_like( 'perfdup_' ) . '%' ) );
	}
}
