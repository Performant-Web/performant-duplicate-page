<?php
/**
 * Uninstall routine.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Deletes the version option, the only thing the plugin stores, on every site (SPEC §14).
 *
 * Copies the plugin made are ordinary posts the user owns: they stay.
 */
final class Uninstall {

	/**
	 * Delete the version option on this site, or on every site of a network.
	 */
	public static function run(): void {
		if ( ! is_multisite() ) {
			delete_option( Plugin::VERSION_OPTION );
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
			delete_option( Plugin::VERSION_OPTION );
			restore_current_blog();
		}
	}
}
