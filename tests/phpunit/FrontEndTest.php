<?php
/**
 * Promise P2: nothing of ours on the front end (SPEC §6.4, §12).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

require_once __DIR__ . '/PluginCallbacks.php';

use Performant\DuplicatePage\Plugin;
use WP_UnitTestCase;

/**
 * Runs the front-end hooks and checks that the plugin registered no asset and hooked no markup.
 */
class FrontEndTest extends WP_UnitTestCase {

	use PluginCallbacks;

	public function test_a_front_end_request_registers_and_enqueues_no_asset_of_ours() {
		Plugin::boot();
		$this->go_to( home_url( '/' ) );
		$this->assertFalse( is_admin() );

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Firing core's front-end hooks, as a visitor's page load would.
		do_action( 'wp_enqueue_scripts' );
		do_action( 'wp_print_styles' );
		do_action( 'wp_print_scripts' );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$this->assertSame( array(), $this->our_handles( array_keys( wp_scripts()->registered ) ) );
		$this->assertSame( array(), $this->our_handles( array_keys( wp_styles()->registered ) ) );
		$this->assertSame( array(), $this->our_handles( wp_scripts()->queue ) );
		$this->assertSame( array(), $this->our_handles( wp_styles()->queue ) );
	}

	public function test_no_callback_of_ours_is_hooked_to_the_front_end_markup() {
		Plugin::boot();

		$this->assertSame( array(), $this->plugin_callbacks_on( 'wp_head' ) );
		$this->assertSame( array(), $this->plugin_callbacks_on( 'wp_footer' ) );
		$this->assertSame( array(), $this->plugin_callbacks_on( 'wp_enqueue_scripts' ) );
	}

	public function test_a_logged_in_request_enqueues_none_of_ours() {
		Plugin::boot();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$this->go_to( get_permalink( $id ) );

		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Firing core's front-end hooks.
		do_action( 'wp_enqueue_scripts' );
		require_once ABSPATH . WPINC . '/class-wp-admin-bar.php';
		do_action( 'admin_bar_menu', new \WP_Admin_Bar() );
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound

		$this->assertSame( array(), $this->our_handles( wp_scripts()->queue ) );
		$this->assertSame( array(), $this->our_handles( wp_styles()->queue ) );
	}

	/**
	 * The handles that start with our prefix.
	 *
	 * @param string[] $handles Handle names.
	 * @return string[]
	 */
	private function our_handles( $handles ) {
		$ours = array();
		foreach ( $handles as $handle ) {
			if ( is_string( $handle ) && 0 === strpos( $handle, 'perfdup' ) ) {
				$ours[] = $handle;
			}
		}
		return $ours;
	}
}
