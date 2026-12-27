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

	private function bulk( array $ids, string $action = 'perfdup_duplicate' ) {
		return BulkAction::handle( 'sendback', $action, $ids );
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

	public function test_missing_and_wrong_nonce_create_nothing() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		add_filter( 'wp_die_handler', array( $this, 'die_handler' ) );

		foreach ( array( null, 'wrong' ) as $nonce ) {
			unset( $_REQUEST['_wpnonce'] );
			if ( null !== $nonce ) {
				$_REQUEST['_wpnonce'] = $nonce;
			}
			try {
				$this->bulk( array( $id ) );
			} catch ( \Exception $e ) {
				$this->assertSame( 'die', $e->getMessage() );
			}
		}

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
