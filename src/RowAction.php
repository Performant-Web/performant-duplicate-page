<?php
/**
 * The "Duplicate" link in the posts, pages and products lists (SPEC §8 F1, §9 component 2).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

use WP_Post;

/**
 * Adds one row action after "Edit", for the rows the user may duplicate. Pages use page_row_actions (WordPress
 * calls that filter for hierarchical types), everything else post_row_actions.
 */
final class RowAction {

	const KEY = 'perfdup_duplicate';

	/**
	 * Hook the two row-action filters. Called from the posts list screen only (see Plugin::boot).
	 */
	public static function register(): void {
		add_filter( 'post_row_actions', array( self::class, 'add' ), 10, 2 );
		add_filter( 'page_row_actions', array( self::class, 'add' ), 10, 2 );
	}

	/**
	 * Add the link to a row, when the current user may duplicate that post.
	 *
	 * @param array<string,string> $actions The row's actions.
	 * @param WP_Post              $post    The row's post.
	 * @return array<string,string>
	 */
	public static function add( array $actions, WP_Post $post ): array {
		if ( ! Permissions::can_duplicate( $post ) ) {
			return $actions;
		}

		return self::insert_after( $actions, 'edit', array( self::KEY => self::link( $post ) ) );
	}

	/**
	 * The anchor. The label names the post, as core's "Edit “title”" label does, for screen readers.
	 *
	 * @param WP_Post $post The post.
	 * @return string
	 */
	private static function link( WP_Post $post ): string {
		/* translators: %s: the post's title. */
		$label = sprintf( __( 'Duplicate &#8220;%s&#8221;', 'performant-duplicate-page' ), _draft_or_post_title( $post ) );

		return sprintf(
			'<a href="%1$s" aria-label="%2$s">%3$s</a>',
			esc_url( Handler::url( $post->ID ) ),
			esc_attr( $label ),
			esc_html__( 'Duplicate', 'performant-duplicate-page' )
		);
	}

	/**
	 * Insert the new actions straight after $after, or at the end when that key is absent.
	 *
	 * @param array<string,string> $actions The actions.
	 * @param string               $after   The key to follow.
	 * @param array<string,string> $added   The actions to insert.
	 * @return array<string,string>
	 */
	private static function insert_after( array $actions, string $after, array $added ): array {
		if ( ! array_key_exists( $after, $actions ) ) {
			return array_merge( $actions, $added );
		}

		$position = (int) array_search( $after, array_keys( $actions ), true ) + 1;

		return array_merge(
			array_slice( $actions, 0, $position, true ),
			$added,
			array_slice( $actions, $position, null, true )
		);
	}
}
