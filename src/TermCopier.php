<?php
/**
 * Copies the terms of every taxonomy of a post type to the copy (SPEC §8 F3, §9 component 8).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Writes term IDs, never names, so no term is created. The original is only read (SPEC §6.1).
 */
final class TermCopier {

	/**
	 * Copy the terms of each taxonomy of the original's post type.
	 *
	 * Every taxonomy is written, even an empty one, so the copy ends with exactly the original's
	 * terms (wp_insert_post may have given the draft a default category).
	 *
	 * @param int $from Original post id.
	 * @param int $to   New post id.
	 * @return bool False when a write failed, so the caller can roll back; true when there is nothing to copy.
	 */
	public static function copy( int $from, int $to ): bool {
		$post_type = get_post_type( $from );
		if ( false === $post_type ) {
			return false;
		}

		foreach ( get_object_taxonomies( $post_type ) as $taxonomy ) {
			if ( ! self::copy_taxonomy( $from, $to, $taxonomy ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * Copy one taxonomy's term IDs from the original to the copy.
	 *
	 * @param int    $from     Original post id.
	 * @param int    $to       New post id.
	 * @param string $taxonomy Taxonomy name.
	 * @return bool False when reading or writing the terms failed.
	 */
	private static function copy_taxonomy( int $from, int $to, string $taxonomy ): bool {
		$ids = wp_get_object_terms( $from, $taxonomy, array( 'fields' => 'ids' ) );
		if ( is_wp_error( $ids ) ) {
			return false;
		}

		$result = wp_set_object_terms( $to, array_map( 'intval', $ids ), $taxonomy );

		return ! is_wp_error( $result );
	}
}
