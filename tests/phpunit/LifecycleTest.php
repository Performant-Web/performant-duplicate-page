<?php
/**
 * Install and upgrade: the version option (SPEC §14, §6.8).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Plugin;
use WP_UnitTestCase;

/**
 * Covers perfdup_version: written on activation, corrected when the Plugins screen loads, and the only option we store.
 */
class LifecycleTest extends WP_UnitTestCase {

	public function test_activation_stores_the_version_with_autoload_off() {
		delete_option( 'perfdup_version' );

		Plugin::activate();

		$this->assertSame( PERFDUP_VERSION, get_option( 'perfdup_version' ) );
		$this->assertContains( $this->autoload_of( 'perfdup_version' ), array( 'no', 'off', 'auto-off' ) );
	}

	public function test_after_activation_the_only_perfdup_option_is_the_version() {
		delete_option( 'perfdup_version' );

		Plugin::activate();

		$this->assertSame( array( 'perfdup_version' ), $this->perfdup_option_names() );
	}

	public function test_the_version_check_runs_on_the_plugins_screen_only() {
		Plugin::boot();

		$this->assertNotFalse( has_action( 'load-plugins.php', array( Plugin::class, 'check_version' ) ) );
		// The option is not autoloaded, so reading it on every admin request would cost a query on every admin screen (SPEC §10).
		$this->assertFalse( has_action( 'admin_init', array( Plugin::class, 'check_version' ) ) );
	}

	public function test_the_version_check_updates_a_stale_version() {
		update_option( 'perfdup_version', '0.0.1', false );

		// Called directly: firing the screen's hook would also run core's update check, which goes out to WordPress.org.
		Plugin::check_version();

		$this->assertSame( PERFDUP_VERSION, get_option( 'perfdup_version' ) );
		$this->assertContains( $this->autoload_of( 'perfdup_version' ), array( 'no', 'off', 'auto-off' ) );
	}

	public function test_a_front_end_request_leaves_a_stale_version_alone() {
		update_option( 'perfdup_version', '0.0.1', false );
		Plugin::boot();
		$this->go_to( home_url( '/' ) );

		// Core's front-end hooks, as a visitor's page load fires them. Output is discarded: the markup is not under test here.
		ob_start();
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's front-end hooks.
		do_action( 'wp_enqueue_scripts' );
		do_action( 'wp_head' );
		do_action( 'wp_footer' );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		ob_end_clean();

		$this->assertFalse( is_admin() );
		$this->assertSame( '0.0.1', get_option( 'perfdup_version' ) );
	}

	/**
	 * The autoload value stored in the options table for one option.
	 *
	 * @param string $name Option name.
	 * @return string
	 */
	private function autoload_of( $name ) {
		global $wpdb;

		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- The test reads the stored autoload flag, which get_option() does not expose; the table name is core's.
		return (string) $wpdb->get_var( $wpdb->prepare( "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s", $name ) );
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
