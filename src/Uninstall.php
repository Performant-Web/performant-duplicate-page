<?php
/**
 * Uninstall routine.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Deletes the version and settings options, the only things the plugin stores, on every site (SPEC §14).
 *
 * Copies the plugin made are ordinary posts the user owns: they stay.
 */
final class Uninstall {

	/**
	 * Delete the options on this site, or on every site of a network.
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			self::delete_options();
			return;
		}

		$site_ids = get_sites(
			array(
				'fields' => 'ids',
				'number' => 0,
			)
		);
		foreach ( $site_ids as $site_id ) {
			switch_to_blog( (int) $site_id );
			self::delete_options();
			restore_current_blog();
		}
	}

	/**
	 * Delete the version and the settings on the current site; a missing option is a no-op.
	 */
	private static function delete_options(): void {
		delete_option( Plugin::VERSION_OPTION );
		delete_option( Settings::OPTION );
	}
}
