<?php
/**
 * Promise P4: no notices, ads or redirects from activation (SPEC §6.5, §12); the only notice is the unmet-requirements error.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

require_once __DIR__ . '/PluginCallbacks.php';

use Performant\DuplicatePage\Plugin;
use WP_UnitTestCase;

/**
 * Checks that no admin notice hook is ours and that activation leaves no redirect or other trace.
 */
class NoticesTest extends WP_UnitTestCase {

	use PluginCallbacks;

	public function test_no_notice_callback_of_ours_after_boot() {
		Plugin::boot();

		$this->assert_no_notice_callbacks();
	}

	public function test_no_notice_callback_of_ours_after_activation() {
		Plugin::boot();
		Plugin::activate();

		$this->assert_no_notice_callbacks();
	}

	public function test_activation_sets_no_redirect_transient_or_option() {
		global $wpdb;
		delete_option( 'perfdup_version' );

		Plugin::activate();

		$this->assertFalse( get_transient( 'perfdup_activation_redirect' ) );
		// phpcs:ignore WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.DirectDatabaseQuery -- Looks for any stored trace, transients included; the table name is core's.
		$rows = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", '%' . $wpdb->esc_like( 'perfdup' ) . '%' ) );
		$this->assertSame( array( 'perfdup_version' ), $rows );
	}

	public function test_unmet_requirements_notice_shows_on_the_plugins_screen_only() {
		set_current_screen( 'plugins' );
		$output = $this->render_notice_with_old_versions();
		$this->assertStringContainsString( 'data-perfdup-notice', $output );
		$this->assertStringContainsString( 'needs PHP 8.0', $output );

		set_current_screen( 'dashboard' );
		$this->assertSame( '', $this->render_notice_with_old_versions() );
	}

	public function test_met_requirements_print_no_notice() {
		set_current_screen( 'plugins' );
		ob_start();
		\Performant\DuplicatePage\Requirements::render_notice();
		$this->assertSame( '', ob_get_clean() );
	}

	private function render_notice_with_old_versions() {
		ob_start();
		\Performant\DuplicatePage\Requirements::render_notice( '7.4.33' );
		return ob_get_clean();
	}

	private function assert_no_notice_callbacks() {
		foreach ( array( 'admin_notices', 'network_admin_notices', 'all_admin_notices' ) as $hook ) {
			$this->assertSame( array(), $this->plugin_callbacks_on( $hook ), $hook );
		}
	}
}
