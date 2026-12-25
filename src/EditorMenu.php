<?php
/**
 * The "Duplicate" entry in the block editor's post options menu (SPEC §8 F2, §9 component 3).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Enqueues one small script on the post editor screen, for posts the user may duplicate. Nothing loads in the
 * classic editor, the site editor, the widgets editor or on the front end.
 */
final class EditorMenu {

	const HANDLE = 'perfdup-editor';

	/**
	 * Hook the enqueue. Called from the post editor screens only (see Plugin::boot).
	 */
	public static function register(): void {
		add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue' ) );
	}

	/**
	 * Enqueue the script with the duplicate URL, when this is a block-editor post screen and the user may duplicate.
	 */
	public static function enqueue(): void {
		$screen = get_current_screen();
		if ( null === $screen || 'post' !== $screen->base || ! $screen->is_block_editor() ) {
			return;
		}

		$post = get_post();
		if ( null === $post || ! Permissions::can_duplicate( $post ) ) {
			return;
		}

		wp_enqueue_script(
			self::HANDLE,
			plugins_url( 'assets/editor.js', PERFDUP_FILE ),
			array( 'wp-plugins', 'wp-editor', 'wp-element', 'wp-i18n' ),
			PERFDUP_VERSION,
			true
		);
		// wp_nonce_url() HTML-escapes the ampersands; the script navigates to the URL, so it needs them plain.
		$url = esc_url_raw( wp_specialchars_decode( Handler::url( $post->ID ) ) );
		wp_add_inline_script(
			self::HANDLE,
			'var perfdupEditor = ' . wp_json_encode( array( 'url' => $url ) ) . ';',
			'before'
		);
		wp_set_script_translations( self::HANDLE, 'performant-duplicate-page' );
	}
}
