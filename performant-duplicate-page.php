<?php
/**
 * Plugin Name:       Performant Duplicate Page
 * Description:       Copy a post, page or product as a draft in one click. It loads nothing on your site's front end, shows no notices (except when your site can't run it) and changes nothing else.
 * Version:           0.1.0
 * Requires at least: 6.8
 * Requires PHP:      8.0
 * Author:            Performant
 * Author URI:        https://performantweb.com/
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       performant-duplicate-page
 *
 * @package Performant\DuplicatePage
 */

// This file must parse on old PHP so the requirement check can run: no PHP 8 syntax here.

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'PERFDUP_VERSION', '0.1.0' );
define( 'PERFDUP_FILE', __FILE__ );
define( 'PERFDUP_DIR', __DIR__ );

require_once __DIR__ . '/src/Requirements.php';

if ( ! Performant\DuplicatePage\Requirements::are_met( PHP_VERSION, get_bloginfo( 'version' ) ) ) {
	// The message is translated at display time (translations can't load this early), on the Plugins screen only.
	add_action( 'admin_notices', array( 'Performant\\DuplicatePage\\Requirements', 'render_notice' ) );
	return;
}

require_once __DIR__ . '/src/Autoloader.php';
Performant\DuplicatePage\Autoloader::register( __DIR__ . '/src' );

register_activation_hook( __FILE__, array( Performant\DuplicatePage\Plugin::class, 'activate' ) );

add_action( 'plugins_loaded', array( Performant\DuplicatePage\Plugin::class, 'boot' ) );
