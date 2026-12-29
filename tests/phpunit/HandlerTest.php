<?php
/**
 * Handler behaviour (SPEC §8 F1, F5, F6).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

require_once __DIR__ . '/PluginCallbacks.php';

use Performant\DuplicatePage\Handler;
use WP_UnitTestCase;
use WPDieException;

/**
 * Covers Handler::handle and Handler::url.
 */
class HandlerTest extends WP_UnitTestCase {

	use PluginCallbacks;

	/**
	 * The message of the last wp_die call, as the die handler saw it.
	 *
	 * @var string
	 */
	private string $die_message = '';

	private function count_posts(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * Run the handler; return the die status, or the redirect location.
	 *
	 * @param array<string,mixed> $get Query args.
	 */
	private function run_handler( array $get ) {
		$_GET     = $get;
		$location = null;
		add_filter(
			'wp_redirect',
			static function ( $to ) use ( &$location ) {
				$location = $to;
				throw new WPDieException( 'redirect' );
			}
		);
		add_filter( 'wp_die_handler', array( $this, 'die_handler' ) );
		try {
			Handler::handle();
		} catch ( WPDieException $e ) {
			return null !== $location ? $location : $e->getCode();
		}
		return null;
	}

	private function refused( int $user, int $expected, ?int $nonce_for, ?int $post = null ) {
		$id = $post ?? self::factory()->post->create( array( 'post_author' => $this->author_id ) );
		wp_set_current_user( $user );
		$get = array( 'post' => (string) $id );
		if ( null !== $nonce_for ) {
			$get['_wpnonce'] = wp_create_nonce( 'perfdup_duplicate_' . ( 0 === $nonce_for ? $id : $nonce_for ) );
		}
		$before = $this->count_posts();
		$this->assertSame( $expected, $this->run_handler( $get ) );
		$this->assertSame( $before, $this->count_posts() );
	}

	/**
	 * A wp_die handler that throws, carrying the response code.
	 */
	public function die_handler() {
		return function ( $message, $title, $args ) {
			$this->die_message = (string) $message;
			throw new WPDieException( 'die', (int) ( $args['response'] ?? 500 ) );
		};
	}

	/**
	 * The author who owns the posts the refusal tests try to copy.
	 *
	 * @var int
	 */
	private int $author_id = 0;

	/**
	 * Query args for a request.
	 *
	 * @param int    $id    Post id.
	 * @param string $nonce Nonce.
	 * @return array<string,string>
	 */
	private function args( int $id, string $nonce ): array {
		return array(
			'post'     => (string) $id,
			'_wpnonce' => $nonce,
		);
	}

	public function set_up() {
		parent::set_up();
		$this->author_id = self::factory()->user->create( array( 'role' => 'author' ) );
	}

	public function tear_down() {
		unregister_post_type( 'perfdup_private' );
		unregister_post_type( 'perfdup_no_ui' );
		parent::tear_down();
	}

	public function test_no_nonce() {
		$this->refused( self::factory()->user->create( array( 'role' => 'editor' ) ), 403, null );
	}

	public function test_wrong_nonce() {
		$id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$before = $this->count_posts();
		$this->assertSame( 403, $this->run_handler( $this->args( $id, 'nope' ) ) );
		$this->assertSame( $before, $this->count_posts() );
	}

	public function test_nonce_for_another_post() {
		$other = self::factory()->post->create();
		$this->refused( self::factory()->user->create( array( 'role' => 'editor' ) ), 403, $other );
	}

	public function test_subscriber_with_own_nonce() {
		$this->refused( self::factory()->user->create( array( 'role' => 'subscriber' ) ), 403, 0 );
	}

	public function test_author_on_anothers_post() {
		$this->refused( self::factory()->user->create( array( 'role' => 'author' ) ), 403, 0 );
	}

	public function test_administrator_on_a_non_public_type_is_refused() {
		register_post_type(
			'perfdup_private',
			array(
				'public'  => false,
				'show_ui' => true,
			)
		);
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$id    = self::factory()->post->create(
			array(
				'post_type'   => 'perfdup_private',
				'post_author' => $this->author_id,
			)
		);

		$this->refused( $admin, 403, 0, $id );
	}

	public function test_administrator_on_a_type_without_admin_ui_is_refused() {
		register_post_type(
			'perfdup_no_ui',
			array(
				'public'  => true,
				'show_ui' => false,
			)
		);
		$admin = self::factory()->user->create( array( 'role' => 'administrator' ) );
		$id    = self::factory()->post->create(
			array(
				'post_type'   => 'perfdup_no_ui',
				'post_author' => $this->author_id,
			)
		);

		$this->refused( $admin, 403, 0, $id );
	}

	public function test_unknown_post() {
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$before = $this->count_posts();
		$this->assertSame( 404, $this->run_handler( array( 'post' => '999999' ) ) );
		$this->assertSame( 404, $this->run_handler( array( 'post' => 'abc' ) ) );
		$this->assertSame( $before, $this->count_posts() );
	}

	public function test_editor_is_redirected_to_the_new_draft() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$location = $this->run_handler( $this->args( $id, wp_create_nonce( 'perfdup_duplicate_' . $id ) ) );

		$drafts = get_posts(
			array(
				'post_status' => 'draft',
				'numberposts' => -1,
			)
		);
		$this->assertCount( 1, $drafts );
		$this->assertSame( get_edit_post_link( $drafts[0]->ID, 'raw' ), $location );
	}

	public function test_insert_failure_shows_500_and_leaves_no_post() {
		$id = self::factory()->post->create();
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		add_filter( 'wp_insert_post_empty_content', '__return_true' );
		$before = $this->count_posts();

		$this->assertSame( 500, $this->run_handler( $this->args( $id, wp_create_nonce( 'perfdup_duplicate_' . $id ) ) ) );

		$this->assertSame( $before, $this->count_posts() );
	}

	public function test_meta_failure_shows_500_copy_error_and_leaves_no_post() {
		$id = self::factory()->post->create();
		update_post_meta( $id, 'k', 'v' );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		add_filter( 'add_post_metadata', '__return_false' );
		$before = $this->count_posts();

		$this->assertSame( 500, $this->run_handler( $this->args( $id, wp_create_nonce( 'perfdup_duplicate_' . $id ) ) ) );

		$this->assertSame( 'The copy could not be created.', $this->die_message );
		$this->assertSame( $before, $this->count_posts() );
	}

	public function test_successful_copy_adds_no_notice_and_writes_no_rewrite_rules() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		wp_set_current_user( self::factory()->user->create( array( 'role' => 'editor' ) ) );
		$rewrites_before = did_action( 'update_option_rewrite_rules' );

		$location = $this->run_handler( $this->args( $id, wp_create_nonce( 'perfdup_duplicate_' . $id ) ) );

		$this->assertIsString( $location );
		$this->assertSame( $rewrites_before, did_action( 'update_option_rewrite_rules' ) );
		foreach ( array( 'admin_notices', 'network_admin_notices', 'all_admin_notices' ) as $hook ) {
			$this->assertSame( array(), $this->plugin_callbacks_on( $hook ), $hook );
		}
	}

	public function test_url_carries_action_post_and_nonce() {
		$url = Handler::url( 5 );
		$this->assertStringContainsString( 'admin-post.php?action=perfdup_duplicate&amp;post=5', $url );
		$this->assertStringContainsString( '_wpnonce=', $url );
	}
}
