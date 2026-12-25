<?php
/**
 * Helper for promise tests: finds hooked callbacks that belong to this plugin.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Closure;
use ReflectionFunction;

/**
 * A callback is ours when it is a method of a class in our namespace, or a function or closure
 * defined in the plugin's directory. Anything else (WordPress, WooCommerce, other plugins) is not.
 */
trait PluginCallbacks {

	/**
	 * Callbacks hooked to $hook that belong to this plugin, as "hook@priority" labels.
	 *
	 * @param string $hook Hook name.
	 * @return string[]
	 */
	protected function plugin_callbacks_on( $hook ) {
		global $wp_filter;

		$found = array();
		if ( empty( $wp_filter[ $hook ] ) ) {
			return $found;
		}
		foreach ( $wp_filter[ $hook ]->callbacks as $priority => $callbacks ) {
			foreach ( $callbacks as $callback ) {
				if ( self::is_plugin_callback( $callback['function'] ) ) {
					$found[] = $hook . '@' . $priority;
				}
			}
		}
		return $found;
	}

	/**
	 * Whether one callable is defined by this plugin.
	 *
	 * @param callable $hook_callback The callable as WordPress stores it.
	 * @return bool
	 */
	private static function is_plugin_callback( $hook_callback ) {
		if ( is_array( $hook_callback ) ) {
			$class = is_object( $hook_callback[0] ) ? get_class( $hook_callback[0] ) : (string) $hook_callback[0];
			return 0 === strpos( $class, 'Performant\\DuplicatePage\\' );
		}
		$file = ( new ReflectionFunction( Closure::fromCallable( $hook_callback ) ) )->getFileName();
		return is_string( $file ) && 0 === strpos( $file, PERFDUP_DIR . '/' );
	}
}
