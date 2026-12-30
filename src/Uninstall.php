<?php
/**
 * Uninstall routine.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Deletes the options the plugin stores, on every site (SPEC §14).
 *
 * Copies the plugin made are ordinary posts the user owns: they stay.
 */
final class Uninstall {

	/**
	 * Delete the version and settings options on this site, or on every site of a network.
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
	 * Delete the plugin's options on the current site. Deleting an option that was never saved does nothing.
	 */
	private static function delete_options(): void {
		delete_option( Plugin::VERSION_OPTION );
		delete_option( Settings::OPTION );
	}
}
