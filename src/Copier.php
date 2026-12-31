<?php
/**
 * Creates the draft copy of a post (SPEC §8 F1, F3, F6, §9 component 6).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

use WP_Error;
use WP_Post;

/**
 * Inserts the draft, then calls MetaCopier and TermCopier. It assumes Permissions has passed.
 * The original is only read (SPEC §6.1); no rewrite rules are flushed (SPEC §6.3).
 */
final class Copier {

	/**
	 * Copy a post as a draft, or as pending when the owner chose it in Settings.
	 *
	 * @param WP_Post $original The saved original.
	 * @return int|WP_Error New post id, or the error; a failed copy leaves no post behind.
	 */
	public static function copy( WP_Post $original ) {
		$new_id = wp_insert_post( wp_slash( self::postarr( $original ) ), true );
		if ( is_wp_error( $new_id ) ) {
			return $new_id;
		}
		if ( ! MetaCopier::copy( $original->ID, $new_id ) || ! TermCopier::copy( $original->ID, $new_id ) ) {
			wp_delete_post( $new_id, true );
			return new WP_Error( 'perfdup_copy_failed', __( 'The copy could not be created.', 'performant-duplicate-page' ) );
		}

		do_action( 'perfdup_post_copied', $new_id, $original->ID );

		return $new_id;
	}

	/**
	 * The fields of the new post. No date is passed, so a scheduled original's date is not carried.
	 *
	 * @param WP_Post $original The original.
	 * @return array<string,mixed>
	 */
	private static function postarr( WP_Post $original ): array {
		$postarr = array(
			'post_type'             => $original->post_type,
			'post_status'           => self::status(),
			'post_author'           => get_current_user_id(),
			'post_title'            => self::title( $original ),
			'post_content'          => $original->post_content,
			'post_excerpt'          => $original->post_excerpt,
			'post_password'         => $original->post_password,
			'comment_status'        => $original->comment_status,
			'ping_status'           => $original->ping_status,
			'menu_order'            => $original->menu_order,
			'post_parent'           => $original->post_parent,
			'post_content_filtered' => $original->post_content_filtered,
		);

		if ( '' !== $original->post_name ) {
			// Asked as if published: a draft's slug is returned unchanged, but F3 wants the "-2" slug.
			$postarr['post_name'] = wp_unique_post_slug( $original->post_name, 0, 'publish', $original->post_type, $original->post_parent );
		}

		return $postarr;
	}

	/**
	 * The copy's status: draft, or pending when the owner chose it. Anything else is a draft (SPEC §6.2).
	 *
	 * @return string
	 */
	private static function status(): string {
		$status = Settings::status();

		return in_array( $status, array( 'draft', 'pending' ), true ) ? $status : 'draft';
	}

	/**
	 * The copy's title, as changed by the developer filter. Until the owner saves settings, the translated
	 * " (Copy)" text is kept, so existing translations still apply.
	 *
	 * @param WP_Post $original The original.
	 * @return string
	 */
	private static function title( WP_Post $original ): string {
		if ( Settings::is_saved() ) {
			$suffix = Settings::suffix();
			$title  = '' === $suffix ? $original->post_title : $original->post_title . ' ' . $suffix;
		} else {
			/* translators: %s: the original post's title. */
			$title = sprintf( __( '%s (Copy)', 'performant-duplicate-page' ), $original->post_title );
		}
		$title = apply_filters( 'perfdup_copy_title', $title, $original );

		return is_string( $title ) ? $title : '';
	}
}
