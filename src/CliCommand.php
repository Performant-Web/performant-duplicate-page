<?php
/**
 * The wp perfdup duplicate command (SPEC §8 F8, §9 component 12).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Copies posts from the command line. The logic is in run(), which returns the lines to print and an exit code,
 * so it can be tested without WP-CLI.
 */
final class CliCommand {

	/**
	 * Register the command, only when running under WP-CLI, so a page load does nothing (SPEC §10).
	 */
	public static function register(): void {
		if ( defined( 'WP_CLI' ) && WP_CLI ) {
			\WP_CLI::add_command( 'perfdup duplicate', array( self::class, 'duplicate' ) );
		}
	}

	/**
	 * Duplicates posts as drafts.
	 *
	 * ## OPTIONS
	 *
	 * <id>...
	 * : One or more post ids to duplicate.
	 *
	 * [--porcelain]
	 * : Print only the new post ids, one per line.
	 *
	 * ## EXAMPLES
	 *
	 *     wp perfdup duplicate 12 34 --user=admin
	 *
	 * @param string[]             $args       The ids.
	 * @param array<string,string> $assoc_args The flags.
	 */
	public static function duplicate( array $args, array $assoc_args = array() ): void {
		$result = self::run( $args, ! empty( $assoc_args['porcelain'] ) );
		foreach ( $result['lines'] as list( $type, $text ) ) {
			if ( 'warning' === $type ) {
				\WP_CLI::warning( $text );
			} elseif ( 'error' === $type ) {
				\WP_CLI::error( $text, false );
			} else {
				\WP_CLI::log( $text );
			}
		}
		if ( 0 !== $result['code'] ) {
			\WP_CLI::halt( $result['code'] );
		}
	}

	/**
	 * Copy each id in order.
	 *
	 * @param string[] $ids       The ids as typed.
	 * @param bool     $porcelain Print only new ids.
	 * @return array{lines: array<int,array{0:string,1:string}>, code: int}
	 */
	public static function run( array $ids, bool $porcelain ): array {
		if ( 0 === get_current_user_id() ) {
			return array(
				'lines' => array( array( 'error', 'A user is required. Run the command with --user=<id|login>.' ) ),
				'code'  => 1,
			);
		}

		$lines = array();
		$code  = 0;
		foreach ( $ids as $id ) {
			$id     = (string) $id;
			$result = self::copy_one( $id );
			if ( is_int( $result ) ) {
				$lines[] = array( 'log', $porcelain ? (string) $result : "Created draft $result from $id." );
			} else {
				$lines[] = array( 'warning', "Skipped $id: $result" );
				$code    = 1;
			}
		}

		return array(
			'lines' => $lines,
			'code'  => $code,
		);
	}

	/**
	 * Copy one post.
	 *
	 * @param string $id The id as typed.
	 * @return int|string The new id, or the reason it was skipped.
	 */
	private static function copy_one( string $id ) {
		$post = ctype_digit( $id ) && (int) $id > 0 ? get_post( (int) $id ) : null;
		if ( null === $post ) {
			return 'not found.';
		}
		if ( 'trash' === $post->post_status ) {
			return 'it is in the trash.';
		}
		if ( ! Settings::allows_type( $post->post_type ) ) {
			return 'its post type is not enabled in Settings → Duplicate Page.';
		}
		if ( ! Permissions::can_duplicate( $post ) ) {
			return 'you may not duplicate it.';
		}

		$new_id = Copier::copy( $post );

		return is_wp_error( $new_id ) ? $new_id->get_error_message() : $new_id;
	}
}
