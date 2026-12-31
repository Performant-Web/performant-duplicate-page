<?php
/**
 * "Duplicate" in the posts list's Bulk Actions menu (SPEC §8 F7, §9 component 11).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Adds the menu entry and handles it for the list's post type only. Each ticked post is checked with
 * Permissions and copied with Copier; nothing is said about the ones skipped (SPEC §6.5).
 */
final class BulkAction {

	const KEY = 'perfdup_duplicate';

	/**
	 * Hook the two filters for the type of the list being shown. Called on load-edit.php only.
	 */
	public static function register(): void {
		$type = self::list_type();
		add_filter( 'bulk_actions-edit-' . $type, array( self::class, 'add' ) );
		add_filter( 'handle_bulk_actions-edit-' . $type, array( self::class, 'handle' ), 10, 3 );
	}

	/**
	 * Add the entry, when the user can create posts of the list's type. Not on the Trash view.
	 *
	 * @param array<string,string> $actions The menu entries.
	 * @return array<string,string>
	 */
	public static function add( array $actions ): array {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads which list is shown; nothing is changed.
		if ( isset( $_REQUEST['post_status'] ) && 'trash' === $_REQUEST['post_status'] ) {
			return $actions;
		}

		$type = get_post_type_object( self::list_type() );
		if ( null === $type || ! $type->public || ! $type->show_ui || ! Settings::allows_type( $type->name ) || ! current_user_can( $type->cap->create_posts ) ) {
			return $actions;
		}

		$actions[ self::KEY ] = __( 'Duplicate', 'performant-duplicate-page' );

		return $actions;
	}

	/**
	 * Copy the ticked posts, then redirect the user to the list of drafts. Redirects and exits for our action
	 * (wp_safe_redirect, as Handler does), so core's own redirect is never reached.
	 *
	 * @param string $sendback The URL WordPress would redirect to.
	 * @param string $action   The chosen bulk action.
	 * @param int[]  $ids      The ticked post ids.
	 * @return string Only for other plugins' actions, which get $sendback back unchanged.
	 */
	public static function handle( $sendback, $action, $ids ) {
		if ( self::KEY !== $action ) {
			return $sendback;
		}

		check_admin_referer( 'bulk-posts' );

		$type = self::list_type();
		foreach ( (array) $ids as $id ) {
			$post = get_post( absint( $id ) );
			if ( null === $post || $post->post_type !== $type || ! Permissions::can_duplicate( $post ) ) {
				continue;
			}

			$new_id = Copier::copy( $post );
			if ( is_wp_error( $new_id ) ) {
				wp_die( esc_html( $new_id->get_error_message() ), '', array( 'response' => 500 ) );
			}
		}

		wp_safe_redirect(
			add_query_arg(
				array(
					'post_type'   => $type,
					'post_status' => 'draft',
				),
				admin_url( 'edit.php' )
			)
		);
		exit;
	}

	/**
	 * The post type of the list: edit.php defaults to posts.
	 *
	 * @return string
	 */
	private static function list_type(): string {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Reads which list is shown; the handler checks the nonce.
		$type = isset( $_REQUEST['post_type'] ) ? sanitize_key( wp_unslash( $_REQUEST['post_type'] ) ) : 'post';

		return '' === $type ? 'post' : $type;
	}
}
