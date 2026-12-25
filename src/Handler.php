<?php
/**
 * The admin-post action that makes the copy (SPEC §8 F1, F5, F6, §9 component 4, §13).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * One GET action, `perfdup_duplicate`, for logged-in users only (no nopriv hook). Checks, in order:
 * the post exists, the nonce, the capability; then copies and redirects to the new draft's editor.
 */
final class Handler {

	const ACTION = 'perfdup_duplicate';

	/**
	 * Hook the action. Logged-in only: there is no admin_post_nopriv_ hook.
	 */
	public static function register(): void {
		add_action( 'admin_post_' . self::ACTION, array( self::class, 'handle' ) );
	}

	/**
	 * The link that duplicates a post, with its nonce.
	 *
	 * @param int $post_id The original's id.
	 * @return string
	 */
	public static function url( int $post_id ): string {
		return wp_nonce_url(
			admin_url( 'admin-post.php?action=' . self::ACTION . '&post=' . $post_id ),
			self::ACTION . '_' . $post_id
		);
	}

	/**
	 * Handle the request: refuse with WordPress's own error screen, or copy and redirect.
	 */
	public static function handle(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- verified below, once the id is known.
		$id   = isset( $_GET['post'] ) ? absint( wp_unslash( $_GET['post'] ) ) : 0;
		$post = $id > 0 ? get_post( $id ) : null;
		if ( null === $post ) {
			wp_die( esc_html__( 'That item no longer exists.', 'performant-duplicate-page' ), '', array( 'response' => 404 ) );
		}

		$action = self::ACTION . '_' . $id;
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized -- passed only to wp_verify_nonce.
		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, $action ) ) {
			wp_nonce_ays( $action );
		}

		if ( ! Permissions::can_duplicate( $post ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to duplicate this item.', 'performant-duplicate-page' ), '', array( 'response' => 403 ) );
		}

		$new_id = Copier::copy( $post );
		if ( is_wp_error( $new_id ) ) {
			wp_die( esc_html( $new_id->get_error_message() ), '', array( 'response' => 500 ) );
		}

		wp_safe_redirect( (string) get_edit_post_link( $new_id, 'raw' ) );
		exit;
	}
}
