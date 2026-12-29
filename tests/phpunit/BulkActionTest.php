<?php
/**
 * The bulk Duplicate handler (SPEC §8 F7).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\BulkAction;
use WP_UnitTestCase;

/**
 * Covers BulkAction::handle: what is copied, what is skipped, and what is never touched.
 */
class BulkActionTest extends WP_UnitTestCase {

	use PluginCallbacks;

	public function set_up() {
		parent::set_up();
		$_REQUEST = array( '_wpnonce' => wp_create_nonce( 'bulk-posts' ) );
	}

	public function tear_down() {
		$_REQUEST = array();
		parent::tear_down();
	}

	private function user( string $role ): int {
		$id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $id );
		$_REQUEST['_wpnonce'] = wp_create_nonce( 'bulk-posts' );

		return $id;
	}

	private function count_posts(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

	/**
	 * The drafts, oldest first.
	 *
	 * @return \WP_Post[]
	 */
	private function drafts(): array {
		return get_posts(
			array(
				'post_status' => 'draft',
				'numberposts' => -1,
				'orderby'     => 'ID',
				'order'       => 'ASC',
			)
		);
	}

	/**
	 * Run the handler and return where it sent the user: the redirect location, or the value handle() returned
	 * when it did not redirect (another plugin's action).
	 *
	 * @param int[]  $ids    The ticked post ids.
	 * @param string $action The chosen bulk action.
	 * @return string
	 * @throws \Exception When the handler dies for a reason other than the redirect this helper stops.
	 */
	private function bulk( array $ids, string $action = 'perfdup_duplicate' ): string {
		$redirected = null;
		$stop       = static function ( $location ) use ( &$redirected ) {
			$redirected = $location;
			throw new \Exception( 'redirect' );
		};
		add_filter( 'wp_redirect', $stop );
		$this->redirect_host_checks = 0;
		$count                      = function ( $hosts ) {
			++$this->redirect_host_checks;
			return $hosts;
		};
		add_filter( 'allowed_redirect_hosts', $count );

		$returned = 'sendback';
		try {
			$returned = BulkAction::handle( 'sendback', $action, $ids );
		} catch ( \Exception $e ) {
			if ( 'redirect' !== $e->getMessage() ) {
				throw $e;
			}
		} finally {
			remove_filter( 'wp_redirect', $stop );
			remove_filter( 'allowed_redirect_hosts', $count );
		}

		return $redirected ?? $returned;
	}

	/**
	 * How many times WordPress checked a redirect's host during the last bulk() run: only wp_safe_redirect does.
	 *
	 * @var int
	 */
	private $redirect_host_checks = 0;

	public function test_bulk_run_redirects_with_wp_safe_redirect_to_the_draft_list() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );

		$location = $this->bulk( array( $id ) );

		$this->assertSame( admin_url( 'edit.php?post_type=post&post_status=draft' ), $location );
		$this->assertGreaterThan( 0, $this->redirect_host_checks, 'The redirect must go through wp_safe_redirect.' );
	}

	public function test_three_posts_give_three_drafts_and_the_draft_list_url() {
		$this->user( 'editor' );
		$ids = array();
		foreach ( array( 'A', 'B', 'C' ) as $title ) {
			$ids[] = self::factory()->post->create(
				array(
					'post_title'  => $title,
					'post_status' => 'publish',
				)
			);
		}

		$url = $this->bulk( $ids );

		$this->assertSame( array( 'A (Copy)', 'B (Copy)', 'C (Copy)' ), wp_list_pluck( $this->drafts(), 'post_title' ) );
		$this->assertStringContainsString( 'edit.php', $url );
		$this->assertStringContainsString( 'post_status=draft', $url );
		$this->assertStringContainsString( 'post_type=post', $url );
	}

	public function test_author_copies_own_posts_and_skips_others() {
		$author = $this->user( 'author' );
		$own    = self::factory()->post->create(
			array(
				'post_author' => $author,
				'post_status' => 'publish',
			)
		);
		$other  = self::factory()->post->create(
			array(
				'post_author' => self::factory()->user->create( array( 'role' => 'editor' ) ),
				'post_status' => 'publish',
			)
		);

		$this->bulk( array( $other, $own ) );

		$this->assertCount( 1, $this->drafts() );
	}

	public function test_subscriber_hand_built_request_creates_nothing() {
		$editor = self::factory()->user->create( array( 'role' => 'editor' ) );
		$id     = self::factory()->post->create(
			array(
				'post_author' => $editor,
				'post_status' => 'publish',
			)
		);
		$this->user( 'subscriber' );
		$before = $this->count_posts();

		$this->bulk( array( $id ) );

		$this->assertSame( $before, $this->count_posts() );
		$this->assertCount( 0, $this->drafts() );
	}

	public function test_empty_selection_creates_nothing_and_returns_the_draft_list() {
		$this->user( 'editor' );
		self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$before = $this->count_posts();

		$url = $this->bulk( array() );

		$this->assertSame( $before, $this->count_posts() );
		$this->assertStringContainsString( 'edit.php', $url );
		$this->assertStringContainsString( 'post_status=draft', $url );
		foreach ( array( 'admin_notices', 'network_admin_notices', 'all_admin_notices' ) as $hook ) {
			$this->assertSame( array(), $this->plugin_callbacks_on( $hook ), $hook );
		}
	}

	public function test_trashed_post_is_skipped() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'trash' ) );

		$this->bulk( array( $id ) );

		$this->assertCount( 0, $this->drafts() );
	}

	public function test_post_of_another_type_is_skipped() {
		$this->user( 'editor' );
		$page = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$this->bulk( array( $page ) );

		$drafts = get_posts(
			array(
				'post_type'   => 'page',
				'post_status' => 'draft',
			)
		);
		$this->assertSame( array(), $drafts );
	}

	public function test_missing_nonce_is_refused_and_creates_nothing() {
		$this->assert_refused_without_a_draft( null );
	}

	public function test_wrong_nonce_is_refused_and_creates_nothing() {
		$this->assert_refused_without_a_draft( 'wrong' );
	}

	/**
	 * Run the handler with the given nonce (null: none) and assert check_admin_referer stopped it.
	 *
	 * @param string|null $nonce The nonce to send, or null to send none.
	 */
	private function assert_refused_without_a_draft( $nonce ): void {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		unset( $_REQUEST['_wpnonce'] );
		if ( null !== $nonce ) {
			$_REQUEST['_wpnonce'] = $nonce;
		}
		add_filter( 'wp_die_handler', array( $this, 'die_handler' ) );

		$died = false;
		try {
			$this->bulk( array( $id ) );
		} catch ( \Exception $e ) {
			$died = 'die' === $e->getMessage();
		}
		remove_filter( 'wp_die_handler', array( $this, 'die_handler' ) );

		$this->assertTrue( $died, 'check_admin_referer must stop the request.' );
		$this->assertCount( 0, $this->drafts() );
	}

	public function test_other_action_returns_sendback_and_creates_nothing() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );

		$this->assertSame( 'sendback', $this->bulk( array( $id ), 'trash' ) );
		$this->assertCount( 0, $this->drafts() );
	}

	public function test_failure_on_second_dies_500_keeps_first_and_skips_rest() {
		$this->user( 'editor' );
		$ids = array();
		for ( $i = 0; $i < 3; $i++ ) {
			$id    = self::factory()->post->create( array( 'post_status' => 'publish' ) );
			$ids[] = $id;
			update_post_meta( $id, 'k', 'v' );
		}
		$calls = 0;
		add_filter(
			'add_post_metadata',
			static function ( $check, $object_id, $key ) use ( &$calls ) {
				return 'k' === $key && ++$calls >= 2 ? false : $check;
			},
			10,
			3
		);
		add_filter( 'wp_die_handler', array( $this, 'die_handler' ) );

		$code = null;
		try {
			$this->bulk( $ids );
		} catch ( \Exception $e ) {
			$code = $e->getCode();
		}

		$this->assertSame( 500, $code );
		$this->assertCount( 1, $this->drafts() );
	}

	public function test_no_notice_and_no_rewrite_write() {
		$this->user( 'editor' );
		$id      = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		$rewrite = did_action( 'update_option_rewrite_rules' );

		$this->bulk( array( $id ) );

		$this->assertSame( $rewrite, did_action( 'update_option_rewrite_rules' ) );
		foreach ( array( 'admin_notices', 'network_admin_notices', 'all_admin_notices' ) as $hook ) {
			$this->assertSame( array(), $this->plugin_callbacks_on( $hook ), $hook );
		}
	}

	/**
	 * A wp_die handler that throws, carrying the response code.
	 */
	public function die_handler() {
		return static function ( $message, $title, $args ) {
			throw new \Exception( 'die', (int) ( $args['response'] ?? 500 ) );
		};
	}
}
