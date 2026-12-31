<?php
/**
 * Plugin entry point.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Wires the components together on plugins_loaded. Components are added as they're built (SPEC §9, ROADMAP).
 *
 * The only stored data is the version (SPEC §14). It is written on activation and corrected when the Plugins screen loads,
 * never on a front-end, REST, cron or other admin request, so those pay no extra query (SPEC §10).
 */
final class Plugin {

	const VERSION_OPTION = 'perfdup_version';

	/**
	 * Whether boot() has run.
	 *
	 * @var bool
	 */
	private static bool $booted = false;

	/**
	 * Hook everything up, once.
	 */
	public static function boot(): void {
		if ( self::$booted ) {
			return;
		}
		self::$booted = true;

		// The option is not autoloaded, so reading it costs a query: do it on the Plugins screen, not on every admin request.
		add_action( 'load-plugins.php', array( self::class, 'check_version' ) );
		Handler::register();
		// The settings screen and the setting: admin only, nothing on the front end (SPEC §9).
		Settings::register();
		CliCommand::register();
		// The admin bar node: admin_bar_menu fires only for logged-in users, so visitors run none of it (SPEC §6.4).
		AdminBar::register();
		// Product rules exist only when WooCommerce is active; without it, products are plain posts (SPEC §9).
		if ( class_exists( 'WooCommerce' ) ) {
			ProductRules::register();
		}
		// The row link is needed on the posts list screens only: edit.php, for every type (SPEC §9).
		add_action( 'load-edit.php', array( RowAction::class, 'register' ) );
		add_action( 'load-edit.php', array( BulkAction::class, 'register' ) );
		// The editor entry is needed on the post editor screens only: post.php and post-new.php (SPEC §9).
		add_action( 'load-post.php', array( EditorMenu::class, 'register' ) );
		add_action( 'load-post-new.php', array( EditorMenu::class, 'register' ) );

		/**
		 * Fires once the plugin has booted.
		 */
		do_action( 'perfdup_loaded' );
	}

	/**
	 * Activation: store the version. Nothing else changes, and nothing redirects (SPEC §6.5).
	 */
	public static function activate(): void {
		self::store_version();
	}

	/**
	 * On the Plugins screen, bring a stale stored version up to date after an upgrade. Multisite sites that
	 * were never activated on their own get their option the first time someone opens their Plugins screen.
	 */
	public static function check_version(): void {
		if ( get_option( self::VERSION_OPTION ) !== PERFDUP_VERSION ) {
			self::store_version();
		}
	}

	/**
	 * Write the version with autoload off: it is read only in admin, so it stays out of every page's options load.
	 */
	private static function store_version(): void {
		update_option( self::VERSION_OPTION, PERFDUP_VERSION, false );
	}
}
