<?php
/**
 * The wp perfdup duplicate command (SPEC §8 F8).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\CliCommand;
use WP_UnitTestCase;

/**
 * Covers CliCommand::run and register.
 */
class CliCommandTest extends WP_UnitTestCase {

	private function user( string $role ): int {
		$id = self::factory()->user->create( array( 'role' => $role ) );
		wp_set_current_user( $id );

		return $id;
	}

	private function snapshot( int $id ): array {
		global $wpdb;
		// phpcs:disable WordPress.DB -- Test reads raw rows.
		return array(
			$wpdb->get_row( $wpdb->prepare( "SELECT * FROM {$wpdb->posts} WHERE ID = %d", $id ), ARRAY_A ),
			$wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $id ), ARRAY_A ),
			$wpdb->get_results( $wpdb->prepare( "SELECT * FROM {$wpdb->term_relationships} WHERE object_id = %d ORDER BY term_taxonomy_id", $id ), ARRAY_A ),
		);
		// phpcs:enable WordPress.DB
	}

	private function count_posts(): int {
		global $wpdb;
		return (int) $wpdb->get_var( "SELECT COUNT(*) FROM {$wpdb->posts}" ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
	}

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

	private function trashed_args(): array {
		return array(
			'post_author' => get_current_user_id(),
			'post_status' => 'trash',
		);
	}

	public function test_two_published_ids_give_two_drafts() {
		$this->user( 'editor' );
		$a = self::factory()->post->create();
		$b = self::factory()->post->create();

		$result = CliCommand::run( array( (string) $a, (string) $b ), false );
		$drafts = $this->drafts();

		$this->assertSame( 0, $result['code'] );
		$this->assertCount( 2, $drafts );
		$this->assertSame(
			array(
				array( 'log', "Created draft {$drafts[0]->ID} from $a." ),
				array( 'log', "Created draft {$drafts[1]->ID} from $b." ),
			),
			$result['lines']
		);
	}

	public function test_porcelain_prints_only_ids() {
		$this->user( 'editor' );
		$a = self::factory()->post->create();
		$b = self::factory()->post->create();

		$result = CliCommand::run( array( (string) $a, (string) $b ), true );
		$drafts = $this->drafts();

		$this->assertSame( array( array( 'log', (string) $drafts[0]->ID ), array( 'log', (string) $drafts[1]->ID ) ), $result['lines'] );
		$this->assertSame( 0, $result['code'] );
	}

	public function test_scheduled_original_gives_draft() {
		$this->user( 'editor' );
		$id = self::factory()->post->create(
			array(
				'post_status' => 'future',
				'post_date'   => gmdate( 'Y-m-d H:i:s', time() + DAY_IN_SECONDS ),
			)
		);

		$result = CliCommand::run( array( (string) $id ), false );

		$this->assertSame( 0, $result['code'] );
		$this->assertCount( 1, $this->drafts() );
	}

	public function test_no_user_is_an_error_and_creates_nothing() {
		wp_set_current_user( 0 );
		$id     = self::factory()->post->create();
		$before = $this->count_posts();

		$result = CliCommand::run( array( (string) $id ), false );

		$this->assertSame( array( array( 'error', 'A user is required. Run the command with --user=<id|login>.' ) ), $result['lines'] );
		$this->assertSame( 1, $result['code'] );
		$this->assertSame( $before, $this->count_posts() );
	}

	public function test_skipped_ids_warn_and_the_rest_are_copied() {
		$this->user( 'author' );
		$mine    = self::factory()->post->create( array( 'post_author' => get_current_user_id() ) );
		$others  = self::factory()->post->create( array( 'post_author' => self::factory()->user->create( array( 'role' => 'editor' ) ) ) );
		$trashed = self::factory()->post->create( $this->trashed_args() );
		$missing = 999999;

		$result = CliCommand::run( array( (string) $missing, (string) $trashed, (string) $others, 'abc', '0', (string) $mine ), false );
		$drafts = $this->drafts();

		$this->assertSame( 1, $result['code'] );
		$this->assertCount( 1, $drafts );
		$this->assertSame(
			array(
				array( 'warning', "Skipped $missing: not found." ),
				array( 'warning', "Skipped $trashed: it is in the trash." ),
				array( 'warning', "Skipped $others: you may not duplicate it." ),
				array( 'warning', 'Skipped abc: not found.' ),
				array( 'warning', 'Skipped 0: not found.' ),
				array( 'log', "Created draft {$drafts[0]->ID} from $mine." ),
			),
			$result['lines']
		);
	}

	public function test_same_id_twice_gives_two_copies() {
		$this->user( 'editor' );
		$id = self::factory()->post->create( array( 'post_name' => 'twice' ) );

		CliCommand::run( array( (string) $id, (string) $id ), false );

		$this->assertSame( array( 'twice-2', 'twice-3' ), wp_list_pluck( $this->drafts(), 'post_name' ) );
	}

	public function test_originals_are_untouched() {
		$this->user( 'editor' );
		$id = self::factory()->post->create();
		update_post_meta( $id, 'k', 'v' );
		$before = $this->snapshot( $id );

		CliCommand::run( array( (string) $id ), false );

		$this->assertSame( $before, $this->snapshot( $id ) );
	}

	public function test_register_adds_no_command_without_wp_cli() {
		$this->assertFalse( defined( 'WP_CLI' ) );
		CliCommand::register();
		$this->assertFalse( class_exists( 'WP_CLI', false ) );
	}
}
