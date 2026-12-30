<?php
/**
 * The "Copy to a new draft" link in the admin bar (SPEC §8 F9, §9 component 14).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

use WP_Admin_Bar;
use WP_Post;

/**
 * One top-level node, beside core's "Edit". Hooked on admin_bar_menu only, which runs only when the bar shows
 * (a logged-in user), so a visitor's request runs nothing of ours. No script, no style, no icon (SPEC §6.4).
 */
final class AdminBar {

	const NODE_ID = 'perfdup-copy';

	/**
	 * Priority after core's "Edit" node (80).
	 */
	const PRIORITY = 81;

	/**
	 * Hook the node. Called from Plugin::boot.
	 */
	public static function register(): void {
		add_action( 'admin_bar_menu', array( self::class, 'add_node' ), self::PRIORITY );
	}

	/**
	 * Add the node when the setting is on and the user may copy the post being viewed or edited.
	 *
	 * @param WP_Admin_Bar $bar The admin bar.
	 */
	public static function add_node( WP_Admin_Bar $bar ): void {
		$post = self::current_post();
		if ( null === $post || ! Settings::admin_bar() || ! Permissions::can_duplicate( $post ) ) {
			return;
		}

		$bar->add_node(
			array(
				'id'    => self::NODE_ID,
				'title' => esc_html__( 'Copy to a new draft', 'performant-duplicate-page' ),
				// wp_nonce_url() HTML-escapes the ampersands; the bar escapes the href itself.
				'href'  => esc_url_raw( wp_specialchars_decode( Handler::url( $post->ID ) ) ),
			)
		);
	}

	/**
	 * The single post in view: the queried post on the front end, the edited post on the post edit screen.
	 *
	 * @return WP_Post|null
	 */
	private static function current_post(): ?WP_Post {
		if ( is_admin() ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( null === $screen || 'post' !== $screen->base || 'add' === $screen->action ) {
				return null;
			}
			$post = get_post();
			return $post instanceof WP_Post ? $post : null;
		}

		if ( ! is_singular() ) {
			return null;
		}
		$post = get_queried_object();
		return $post instanceof WP_Post ? $post : null;
	}
}
