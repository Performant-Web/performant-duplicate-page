<?php
/**
 * Uninstall: deletes the version and settings options on every site; copies stay (SPEC §14).
 *
 * @package Performant\DuplicatePage
 */

// This file must parse on old PHP, as the bootstrap does: no PHP 8 syntax here.

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

require_once __DIR__ . '/src/Requirements.php';

// The classes below use PHP 8 syntax. Below the requirements the plugin never ran, so there is nothing to delete.
if ( ! Performant\DuplicatePage\Requirements::are_met( PHP_VERSION, get_bloginfo( 'version' ) ) ) {
	return;
}

require_once __DIR__ . '/src/Plugin.php';
require_once __DIR__ . '/src/Settings.php';
require_once __DIR__ . '/src/Uninstall.php';

Performant\DuplicatePage\Uninstall::run();
