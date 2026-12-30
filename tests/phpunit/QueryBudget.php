<?php
/**
 * Counts the queries of one request for the SPEC §10 budget, leaving out WooCommerce's own reads.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

/**
 * Reads whose call stack goes through WooCommerce's plugin folder are listed apart and never asserted on:
 * they come from WooCommerce's hooks on the post and term APIs, not from this plugin (SPEC §10, §11).
 */
final class QueryBudget {

	/**
	 * The database tables whose writes count as writes.
	 *
	 * @var string[]
	 */
	private $tables;

	/**
	 * How many INSERT, UPDATE or DELETE statements on those tables ran.
	 *
	 * @var int
	 */
	public $writes = 0;

	/**
	 * Reads that count against the budget.
	 *
	 * @var string[]
	 */
	public $reads = array();

	/**
	 * Reads made by WooCommerce, listed in the failure message only.
	 *
	 * @var string[]
	 */
	public $woocommerce_reads = array();

	/**
	 * Start counting the writes to these tables.
	 *
	 * @param string[] $tables The tables whose writes count as writes.
	 */
	public function __construct( array $tables ) {
		$this->tables = $tables;
	}

	/**
	 * The `query` filter: sorts each statement into a write, a read of ours or a read of WooCommerce's.
	 *
	 * @param string $sql The statement.
	 * @return string The statement, unchanged.
	 */
	public function count( $sql ) {
		// SPEC §10: a write is an INSERT, UPDATE or DELETE on the meta or term tables; every other query is a read.
		if ( preg_match( '/^\s*(?:INSERT\s+INTO|UPDATE|DELETE\s+FROM)\s+`?(\w+)`?/i', $sql, $m ) && in_array( $m[1], $this->tables, true ) ) {
			++$this->writes;
		} elseif ( self::from_woocommerce() ) {
			$this->woocommerce_reads[] = $sql;
		} else {
			$this->reads[] = $sql;
		}

		return $sql;
	}

	/**
	 * The failure message: the total, our reads, then WooCommerce's reads under their own heading.
	 *
	 * @param int $total The queries the request sent.
	 * @return string
	 */
	public function report( int $total ): string {
		return sprintf(
			"Total %d, writes %d, reads %d:\n%s\n\nWooCommerce's reads (not counted), %d:\n%s",
			$total,
			$this->writes,
			count( $this->reads ),
			implode( "\n", $this->reads ),
			count( $this->woocommerce_reads ),
			implode( "\n", $this->woocommerce_reads )
		);
	}

	/**
	 * Whether a frame of the current call stack is in WooCommerce's plugin folder.
	 *
	 * @return bool
	 */
	private static function from_woocommerce(): bool {
		$folder = WP_PLUGIN_DIR . '/woocommerce/';
		foreach ( debug_backtrace( DEBUG_BACKTRACE_IGNORE_ARGS ) as $frame ) { // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_debug_backtrace -- the frames are the point: they say who sent the read.
			if ( isset( $frame['file'] ) && 0 === strpos( $frame['file'], $folder ) ) {
				return true;
			}
		}

		return false;
	}
}
