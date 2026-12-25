<?php
/**
 * Test-only: the leftover scan of QUALITY §3.1 for tests/e2e/org/lifecycle.spec.ts. Run with
 * `wp eval-file <this file>`, with the plugin inactive or uninstalled: it uses no plugin code.
 *
 * Prints a JSON list of what still carries our prefix, each as `<where>:<name>`: options and network
 * options, user and post meta keys, cron hooks on any site, Action Scheduler groups, tables, and an
 * uploads folder.
 *
 * @package Performant\DuplicatePage
 */

// phpcs:disable WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.NamingConventions.PrefixAllGlobals -- a test-only scan.

global $wpdb;
$perfdup_like  = '%' . $wpdb->esc_like( 'perfdup' ) . '%';
$perfdup_found = array();
$perfdup_scan  = static function ( string $where, string $sql ) use ( $wpdb, &$perfdup_found ) {
	foreach ( (array) $wpdb->get_col( $sql ) as $name ) {
		$perfdup_found[] = $where . ':' . $name;
	}
};

$perfdup_sites = is_multisite() ? get_sites(
	array(
		'fields' => 'ids',
		'number' => 0,
	)
) : array( get_current_blog_id() );
foreach ( $perfdup_sites as $perfdup_site ) {
	if ( is_multisite() ) {
		switch_to_blog( (int) $perfdup_site );
	}
	$perfdup_scan( 'option', $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $perfdup_like ) );
	$perfdup_scan( 'postmeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->postmeta} WHERE meta_key LIKE %s", $perfdup_like ) );
	wp_cache_delete( 'cron', 'options' );
	foreach ( (array) _get_cron_array() as $perfdup_hooks ) {
		foreach ( array_keys( (array) $perfdup_hooks ) as $perfdup_hook ) {
			if ( false !== strpos( (string) $perfdup_hook, 'perfdup' ) ) {
				$perfdup_found[] = 'cron:' . $perfdup_hook;
			}
		}
	}
	// Tables named with this site's prefix: the database also holds other installs' (Plugin Check's `wp_pc_`).
	$perfdup_scan( 'table', $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $wpdb->prefix . 'perfdup' ) . '%' ) );
	$perfdup_groups = $wpdb->prefix . 'actionscheduler_groups';
	if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $perfdup_groups ) ) ) ) {
		$perfdup_scan( 'actionscheduler_group', $wpdb->prepare( "SELECT slug FROM {$perfdup_groups} WHERE slug LIKE %s", $perfdup_like ) );
	}
	if ( is_multisite() ) {
		restore_current_blog();
	}
}
if ( is_multisite() ) {
	$perfdup_scan( 'sitemeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->sitemeta} WHERE meta_key LIKE %s", $perfdup_like ) );
}
$perfdup_scan( 'usermeta', $wpdb->prepare( "SELECT DISTINCT meta_key FROM {$wpdb->usermeta} WHERE meta_key LIKE %s", $perfdup_like ) );
foreach ( (array) glob( wp_upload_dir( null, false )['basedir'] . '/*perfdup*' ) as $perfdup_path ) {
	$perfdup_found[] = 'uploads:' . basename( (string) $perfdup_path );
}

$perfdup_found = array_values( array_unique( $perfdup_found ) );
sort( $perfdup_found );
echo wp_json_encode( $perfdup_found );
