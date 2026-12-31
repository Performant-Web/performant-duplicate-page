<?php
/**
 * The post-types setting applies to every entry point (SPEC §8 F10).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\BulkAction;
use Performant\DuplicatePage\CliCommand;
use Performant\DuplicatePage\EditorMenu;
use Performant\DuplicatePage\Handler;
use Performant\DuplicatePage\RowAction;
use Performant\DuplicatePage\Settings;
use WP_UnitTestCase;

/**
 * With post_types saved as ['page'], posts get no entry point and no copy.
 */
class PostTypesSettingTest extends WP_UnitTestCase {

	public function set_up() {
		parent::set_up();
		delete_option( Settings::OPTION );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'administrator' ) ) );
	}

	public function tear_down() {
		delete_option( Settings::OPTION );
		unset( $_GET, $_REQUEST, $GLOBALS['current_screen'], $GLOBALS['post'] );
		wp_dequeue_script( EditorMenu::HANDLE );
		wp_deregister_script( EditorMenu::HANDLE );
		parent::tear_down();
	}

	private function pages_only(): void {
		update_option( Settings::OPTION, array( 'post_types' => array( 'page' ) ) );
	}

	private function count_posts(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	private function row_has_link( string $type ): bool {
		$post = get_post( self::factory()->post->create( array( 'post_type' => $type ) ) );
		$out  = RowAction::add( array(), $post );

		return array() !== $out;
	}

	private function bulk_has_entry( string $type ): bool {
		$_REQUEST = array( 'post_type' => $type );

		return isset( BulkAction::add( array() )[ BulkAction::KEY ] );
	}

	private function editor_enqueued( string $type ): bool {
		$id = self::factory()->post->create( array( 'post_type' => $type ) );
		set_current_screen( $type );
		get_current_screen()->is_block_editor( true );
		$GLOBALS['post'] = get_post( $id ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited
		EditorMenu::enqueue();

		return wp_script_is( EditorMenu::HANDLE, 'enqueued' );
	}

	public function test_row_link_follows_the_setting() {
		$this->pages_only();
		$this->assertTrue( $this->row_has_link( 'page' ) );
		$this->assertFalse( $this->row_has_link( 'post' ) );
	}

	public function test_bulk_entry_follows_the_setting() {
		$this->pages_only();
		$this->assertTrue( $this->bulk_has_entry( 'page' ) );
		$this->assertFalse( $this->bulk_has_entry( 'post' ) );
	}

	public function test_editor_entry_follows_the_setting() {
		$this->pages_only();
		$this->assertFalse( $this->editor_enqueued( 'post' ) );
		$this->assertTrue( $this->editor_enqueued( 'page' ) );
	}

	public function test_unsaved_option_offers_every_type() {
		$this->assertTrue( $this->row_has_link( 'post' ) );
		$this->assertTrue( $this->row_has_link( 'page' ) );
		$this->assertTrue( $this->bulk_has_entry( 'post' ) );
	}

	public function test_hand_built_handler_request_creates_nothing() {
		$this->pages_only();
		$id     = self::factory()->post->create();
		$_GET   = array(
			'post'     => (string) $id,
			'_wpnonce' => wp_create_nonce( 'perfdup_duplicate_' . $id ),
		);
		$status = null;
		$before = $this->count_posts();
		$die    = static function () use ( &$status ) {
			return static function ( $message, $title, $args ) use ( &$status ) {
				$status = (int) ( $args['response'] ?? 500 );
				throw new \Exception( 'die' );
			};
		};
		add_filter( 'wp_die_handler', $die );
		try {
			Handler::handle();
		} catch ( \Exception $e ) {
			$this->assertSame( 'die', $e->getMessage() );
		}
		remove_filter( 'wp_die_handler', $die );

		$this->assertSame( 403, $status );
		$this->assertSame( $before, $this->count_posts() );
	}

	public function test_forged_bulk_request_creates_nothing() {
		$this->pages_only();
		$id                   = self::factory()->post->create();
		$_REQUEST             = array( 'post_type' => 'post' );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bulk-posts' );
		$before               = $this->count_posts();
		add_filter(
			'wp_redirect',
			static function () {
				throw new \Exception( 'redirect' );
			}
		);
		try {
			BulkAction::handle( '', BulkAction::KEY, array( $id ) );
		} catch ( \Exception $e ) {
			$this->assertSame( 'redirect', $e->getMessage() );
		}

		$this->assertSame( $before, $this->count_posts() );
	}

	public function test_cli_skips_a_type_that_is_not_enabled() {
		$this->pages_only();
		$id     = self::factory()->post->create();
		$before = $this->count_posts();
		$result = CliCommand::run( array( (string) $id ), false );

		$this->assertSame( 1, $result['code'] );
		$this->assertSame( 'warning', $result['lines'][0][0] );
		$this->assertStringContainsString( 'its post type is not enabled in Settings', $result['lines'][0][1] );
		$this->assertSame( $before, $this->count_posts() );
	}
}
