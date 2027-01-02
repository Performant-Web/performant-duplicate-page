<?php
/**
 * Keeps the readme's quoted error messages in step with the code.
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use WP_UnitTestCase;

/**
 * Covers readme.txt against src/.
 */
class ReadmeTest extends WP_UnitTestCase {

	private const OWNED = array(
		'Sorry, you are not allowed to duplicate this item.',
		'That item no longer exists.',
		'The copy could not be created.',
	);

	private function read( string $path ): string {
		return (string) file_get_contents( PERFDUP_DIR . '/' . $path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- A local file.
	}

	public function test_readme_quotes_every_message_verbatim() {
		$readme = $this->read( 'readme.txt' );
		foreach ( array_merge( self::OWNED, array( 'The link you followed has expired.' ) ) as $message ) {
			$this->assertStringContainsString( $message, $readme );
		}
	}

	public function test_plugin_owned_messages_still_exist_in_src() {
		$code = $this->read( 'src/Handler.php' ) . $this->read( 'src/Copier.php' );
		foreach ( self::OWNED as $message ) {
			$this->assertStringContainsString( $message, $code );
		}
	}

	public function test_expired_link_message_is_cores() {
		$this->expectException( \WPDieException::class );
		$this->expectExceptionMessage( 'The link you followed has expired.' );
		wp_nonce_ays( 'x' );
	}
}
