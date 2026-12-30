<?php
/**
 * The Duplicate link in the posts and pages lists (SPEC §8 F1, F5, §10).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\RowAction;
use Performant\DuplicatePage\Settings;
use WP_Post;
use WP_UnitTestCase;

/**
 * Covers RowAction: who sees the link, where it sits, what it points at, and what it costs in queries.
 */
class RowActionTest extends WP_UnitTestCase {

	const PLAIN_TYPE = 'perfdup_plain';

	public function set_up() {
		parent::set_up();
		// A public type with a list screen but no editor support: its posts have a title only.
		register_post_type(
			self::PLAIN_TYPE,
			array(
				'public'   => true,
				'show_ui'  => true,
				'supports' => array( 'title' ),
			)
		);
	}

	public function tear_down() {
		unregister_post_type( self::PLAIN_TYPE );
		parent::tear_down();
	}

	/**
	 * Register the filters, then ask WordPress for a row's actions as the given user would see them.
	 *
	 * @param WP_Post $post The row's post.
	 * @param int     $user The viewer.
	 * @return array<string,string>
	 */
	private function row_actions( WP_Post $post, int $user ): array {
		RowAction::register();
		wp_set_current_user( $user );
		$actions = array(
			'edit'  => '<a>Edit</a>',
			'trash' => '<a>Trash</a>',
		);

		if ( 'page' === $post->post_type ) {
			return apply_filters( 'page_row_actions', $actions, $post ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's row-actions filter.
		}

		return apply_filters( 'post_row_actions', $actions, $post ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's row-actions filter.
	}

	private function editor(): int {
		return self::factory()->user->create( array( 'role' => 'editor' ) );
	}

	public function test_editor_sees_the_link_on_a_page() {
		$page = self::factory()->post->create_and_get(
			array(
				'post_type'   => 'page',
				'post_status' => 'publish',
			)
		);
		$this->assertArrayHasKey( RowAction::KEY, $this->row_actions( $page, $this->editor() ) );
	}

	public function test_editor_sees_the_link_on_a_post() {
		$post = self::factory()->post->create_and_get( array( 'post_status' => 'publish' ) );
		$this->assertArrayHasKey( RowAction::KEY, $this->row_actions( $post, $this->editor() ) );
	}

	public function test_link_sits_between_edit_and_trash() {
		$post = self::factory()->post->create_and_get( array( 'post_status' => 'publish' ) );
		$this->assertSame(
			array( 'edit', RowAction::KEY, 'trash' ),
			array_keys( $this->row_actions( $post, $this->editor() ) )
		);
	}

	public function test_author_sees_the_link_on_their_own_post_only() {
		$author = self::factory()->user->create( array( 'role' => 'author' ) );
		$own    = self::factory()->post->create_and_get(
			array(
				'post_author' => $author,
				'post_status' => 'publish',
			)
		);
		$other  = self::factory()->post->create_and_get(
			array(
				'post_author' => $this->editor(),
				'post_status' => 'publish',
			)
		);

		$this->assertArrayHasKey( RowAction::KEY, $this->row_actions( $own, $author ) );
		$this->assertArrayNotHasKey( RowAction::KEY, $this->row_actions( $other, $author ) );
	}

	public function test_editor_sees_the_link_on_a_type_without_editor_support() {
		$post = self::factory()->post->create_and_get(
			array(
				'post_type'   => self::PLAIN_TYPE,
				'post_status' => 'publish',
			)
		);

		$this->assertArrayHasKey( RowAction::KEY, $this->row_actions( $post, $this->editor() ) );
	}

	public function test_no_link_on_a_trashed_post() {
		$post = self::factory()->post->create_and_get( array( 'post_status' => 'trash' ) );
		$this->assertArrayNotHasKey( RowAction::KEY, $this->row_actions( $post, $this->editor() ) );
	}

	public function test_no_link_for_a_type_that_is_not_public() {
		register_post_type(
			'perfdup_hidden',
			array(
				'public'  => false,
				'show_ui' => true,
			)
		);
		$post = self::factory()->post->create_and_get(
			array(
				'post_type'   => 'perfdup_hidden',
				'post_status' => 'publish',
			)
		);

		$actions = $this->row_actions( $post, $this->editor() );
		unregister_post_type( 'perfdup_hidden' );

		$this->assertArrayNotHasKey( RowAction::KEY, $actions );
	}

	public function test_the_link_nonce_verifies_for_that_post() {
		$post  = self::factory()->post->create_and_get( array( 'post_status' => 'publish' ) );
		$html  = $this->row_actions( $post, $this->editor() )[ RowAction::KEY ];
		$href  = html_entity_decode( preg_match( '/href="([^"]+)"/', $html, $m ) ? $m[1] : '' );
		$query = array();
		parse_str( (string) wp_parse_url( $href, PHP_URL_QUERY ), $query );

		$this->assertSame( (string) $post->ID, $query['post'] );
		$this->assertNotFalse( wp_verify_nonce( $query['_wpnonce'], 'perfdup_duplicate_' . $post->ID ) );
		$this->assertFalse( wp_verify_nonce( $query['_wpnonce'], 'perfdup_duplicate_' . ( $post->ID + 1 ) ) );
	}

	public function test_link_text_and_label() {
		$post = self::factory()->post->create_and_get(
			array(
				'post_title'  => 'Quote "me"',
				'post_status' => 'publish',
			)
		);
		$html = $this->row_actions( $post, $this->editor() )[ RowAction::KEY ];

		$this->assertStringContainsString( '>Duplicate</a>', $html );
		// Core labels its own row links with the title as WordPress displays it, so the label does the same.
		$label = esc_attr( sprintf( 'Duplicate &#8220;%s&#8221;', _draft_or_post_title( $post ) ) );
		$this->assertStringContainsString( 'aria-label="' . $label . '"', $html );
	}

	/**
	 * SPEC §10: the list adds no queries per row beyond the capability checks.
	 */
	public function test_fifty_rows_add_no_queries_beyond_the_checks() {
		// With the settings saved they are read from the autoloaded options, as on a real site: no query per row.
		update_option( Settings::OPTION, array( 'post_types' => array( 'post' ) ) );
		$editor = $this->editor();
		wp_set_current_user( $editor );
		$rows = array_map( 'get_post', self::factory()->post->create_many( 50, array( 'post_status' => 'publish' ) ) );

		RowAction::register();
		$with_filter = $this->filter_rows( $rows );

		remove_all_filters( 'post_row_actions' );
		$without_filter = $this->filter_rows( $rows );

		$this->assertSame( $without_filter, $with_filter );
	}

	/**
	 * Run the row filter over every row and count the queries it made.
	 *
	 * @param WP_Post[] $rows The rows.
	 * @return int
	 */
	private function filter_rows( array $rows ): int {
		global $wpdb;
		$start = $wpdb->num_queries;
		foreach ( $rows as $post ) {
			apply_filters( 'post_row_actions', array( 'edit' => '' ), $post ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Core's row-actions filter.
		}

		return $wpdb->num_queries - $start;
	}
}
