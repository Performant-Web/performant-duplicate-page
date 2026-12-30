<?php
/**
 * Whether a user may duplicate a post (SPEC §9 component 5, §13).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

use WP_Post;

/**
 * One pure decision with no hooks and no output: every entry point (row link, editor entry, handler) asks here.
 */
final class Permissions {

	/**
	 * Statuses with nothing to copy: a trashed post has no edit link, an auto-draft was never saved.
	 */
	const EXCLUDED_STATUSES = array( 'trash', 'auto-draft' );

	/**
	 * May the user duplicate this post?
	 *
	 * @param WP_Post|int $post    The original post, or its id.
	 * @param int|null    $user_id The user; null means the current user.
	 * @return bool
	 */
	public static function can_duplicate( $post, ?int $user_id = null ): bool {
		$post = self::resolve( $post );
		if ( null === $post || self::is_excluded( $post ) ) {
			return false;
		}

		$type = get_post_type_object( $post->post_type );
		if ( null === $type || ! $type->public || ! $type->show_ui ) {
			return false;
		}

		// The Settings → Post types choice is applied here, once, for every entry point (SPEC §8 F10).
		if ( ! Settings::allows_type( $post->post_type ) ) {
			return false;
		}

		$user = $user_id ?? get_current_user_id();

		return user_can( $user, 'edit_post', $post->ID ) && user_can( $user, $type->cap->create_posts );
	}

	/**
	 * The post for an id or object. Id 0 is refused here, because get_post( 0 ) would return the global post.
	 *
	 * @param WP_Post|int $post Post or id.
	 * @return WP_Post|null
	 */
	private static function resolve( $post ): ?WP_Post {
		if ( $post instanceof WP_Post ) {
			return $post;
		}

		return $post > 0 ? get_post( $post ) : null;
	}

	/**
	 * Attachments have their own list and are not copied (SPEC §7 "Not doing").
	 *
	 * @param WP_Post $post The post.
	 * @return bool
	 */
	private static function is_excluded( WP_Post $post ): bool {
		return 'attachment' === $post->post_type || in_array( $post->post_status, self::EXCLUDED_STATUSES, true );
	}
}
