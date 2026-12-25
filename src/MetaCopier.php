<?php
/**
 * Copies post meta exactly from one post to another (SPEC §8 F3, §9 component 7).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Reads the original's meta once and writes it to the copy. The original is only read (SPEC §6.1).
 */
final class MetaCopier {

	/**
	 * Keys that belong to the original's editing or URL history, never to the copy.
	 * `_wp_old_date` would redirect the original's old dated URLs to the copy.
	 */
	const DEFAULT_SKIP_KEYS = array( '_edit_lock', '_edit_last', '_wp_old_slug', '_wp_old_date' );

	/**
	 * Copy all meta from one post to another.
	 *
	 * @param int $from Original post id.
	 * @param int $to   New post id.
	 * @return bool False when a write failed, so the caller can roll back.
	 */
	public static function copy( int $from, int $to ): bool {
		global $wpdb;

		$skip = self::skip_keys( $from, $to );

		// One query for every row, in meta_id order, so multi-value keys keep their order.
		// phpcs:disable WordPress.DB -- One prepared read of the original's meta; WP's meta API has no single-query read of every row.
		$rows = $wpdb->get_results(
			$wpdb->prepare( "SELECT meta_key, meta_value FROM {$wpdb->postmeta} WHERE post_id = %d ORDER BY meta_id", $from )
		);
		// phpcs:enable WordPress.DB

		foreach ( (array) $rows as $row ) {
			if ( in_array( $row->meta_key, $skip, true ) ) {
				continue;
			}

			// add_post_meta unslashes its input; slash so backslashes in JSON survive.
			if ( false === add_post_meta( $to, $row->meta_key, wp_slash( maybe_unserialize( $row->meta_value ) ) ) ) {
				return false;
			}
		}

		return true;
	}

	/**
	 * The keys not to copy: the defaults, as changed by the developer filter.
	 *
	 * @param int $from Original post id.
	 * @param int $to   New post id.
	 * @return string[]
	 */
	private static function skip_keys( int $from, int $to ): array {
		$keys = apply_filters( 'perfdup_skip_meta_keys', self::DEFAULT_SKIP_KEYS, $from, $to );

		return is_array( $keys ) ? $keys : self::DEFAULT_SKIP_KEYS;
	}
}
