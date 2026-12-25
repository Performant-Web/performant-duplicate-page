<?php
/**
 * Copying never flushes rewrite rules (SPEC §6.3, pain P1).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Copier;
use WP_UnitTestCase;

/**
 * Watches the rewrite_rules option.
 */
class FlushTest extends WP_UnitTestCase {

	public function test_copy_does_not_touch_rewrite_rules() {
		$id = self::factory()->post->create( array( 'post_status' => 'publish' ) );
		update_option( 'rewrite_rules', array( 'a' => 'b' ) );
		$writes = 0;
		add_action(
			'update_option_rewrite_rules',
			function () use ( &$writes ) {
				++$writes;
			}
		);

		Copier::copy( get_post( $id ) );

		$this->assertSame( 0, $writes );
		$this->assertSame( array( 'a' => 'b' ), get_option( 'rewrite_rules' ) );
	}
}
