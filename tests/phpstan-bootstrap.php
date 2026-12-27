<?php
/**
 * Constants PHPStan can't see (defined by WordPress at runtime).
 *
 * @package Performant\DuplicatePage
 */

define( 'WP_UNINSTALL_PLUGIN', 'performant-duplicate-page/performant-duplicate-page.php' );

if ( ! class_exists( 'WP_CLI' ) ) {
	/**
	 * The parts of WP-CLI the plugin calls, for static analysis only.
	 */
	class WP_CLI { // phpcs:ignore
		public static function add_command( string $name, $callable ): void {} // phpcs:ignore
		public static function log( string $message ): void {} // phpcs:ignore
		public static function warning( string $message ): void {} // phpcs:ignore
		public static function error( string $message, $exit = true ): void {} // phpcs:ignore
		public static function halt( int $code ): void {} // phpcs:ignore
	}
}
