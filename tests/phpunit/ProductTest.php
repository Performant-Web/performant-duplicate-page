<?php
/**
 * WooCommerce product copies: the copy has an empty SKU, the original keeps its own (SPEC §8 F4, §9 component 9).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage\Tests;

use Performant\DuplicatePage\Copier;
use Performant\DuplicatePage\ProductRules;
use WC_Product_Simple;
use WC_Product_Variable;
use WC_Product_Variation;
use WP_UnitTestCase;

/**
 * Covers ProductRules. The tests that need WooCommerce skip when it is not active (WOOCOMMERCE=on).
 */
class ProductTest extends WP_UnitTestCase {

	/**
	 * Whether this test registered a 'product' post type, so tear_down knows to remove it.
	 *
	 * @var bool
	 */
	private $registered_product_type = false;

	public function set_up() {
		parent::set_up();
		if ( ! post_type_exists( 'product' ) ) {
			register_post_type( 'product', array( 'public' => true ) );
			$this->registered_product_type = true;
		}
	}

	public function tear_down() {
		if ( $this->registered_product_type ) {
			unregister_post_type( 'product' );
		}
		parent::tear_down();
	}

	/**
	 * Skip the test unless WooCommerce is active.
	 */
	private function require_woocommerce(): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			$this->markTestSkipped( 'WooCommerce is not active (WOOCOMMERCE=on).' );
		}
	}

	public function test_skip_list_gets_sku_for_products_only() {
		$product = self::factory()->post->create( array( 'post_type' => 'product' ) );
		$page    = self::factory()->post->create( array( 'post_type' => 'page' ) );

		$this->assertContains( '_sku', ProductRules::skip_sku_meta( array(), $product, 0 ) );
		$this->assertSame( array( '_edit_lock' ), ProductRules::skip_sku_meta( array( '_edit_lock' ), $page, 0 ) );
	}

	public function test_product_copy_has_no_sku_and_the_original_keeps_it() {
		ProductRules::register();
		$original = self::factory()->post->create( array( 'post_type' => 'product' ) );
		add_post_meta( $original, '_sku', 'ABC' );

		$copy = Copier::copy( get_post( $original ) );

		$this->assertSame( '', get_post_meta( $copy, '_sku', true ) );
		$this->assertSame( 'ABC', get_post_meta( $original, '_sku', true ) );
	}

	public function test_hooks_are_registered_only_with_woocommerce() {
		$registered = has_filter( 'perfdup_skip_meta_keys', array( ProductRules::class, 'skip_sku_meta' ) ) !== false;

		$this->assertSame( class_exists( 'WooCommerce' ), $registered );
	}

	public function test_simple_product_copy_is_a_draft_with_empty_sku() {
		$this->require_woocommerce();
		$product = new WC_Product_Simple();
		$product->set_name( 'Shirt' );
		$product->set_sku( 'ABC' );
		$product->set_status( 'publish' );
		$original = $product->save();

		$copy = get_post( Copier::copy( get_post( $original ) ) );

		$this->assertSame( 'draft', $copy->post_status );
		$this->assertSame( '', wc_get_product( $copy->ID )->get_sku() );
		$this->assertSame( 'ABC', wc_get_product( $original )->get_sku() );
		// WooCommerce looks SKUs up in this table, so a stale 'ABC' row for the copy would still clash.
		$this->assertContains( $this->lookup_sku( $copy->ID ), array( '', null ) );
		$this->assertSame( 'ABC', $this->lookup_sku( $original ) );
	}

	public function test_variable_product_copy_has_no_variations() {
		$this->require_woocommerce();
		$parent = new WC_Product_Variable();
		$parent->set_name( 'Shirt' );
		$parent->set_sku( 'PARENT' );
		$parent->set_status( 'publish' );
		$original = $parent->save();
		foreach ( array( 'V1', 'V2' ) as $sku ) {
			$variation = new WC_Product_Variation();
			$variation->set_parent_id( $original );
			$variation->set_sku( $sku );
			$variation->set_status( 'publish' );
			$variation->save();
		}

		$copy = Copier::copy( get_post( $original ) );

		$this->assertSame( array(), $this->variation_ids( $copy ) );
		$this->assertCount( 2, $this->variation_ids( $original ) );
		$this->assertSame( 'PARENT', wc_get_product( $original )->get_sku() );
	}

	/**
	 * A product's SKU in wc_product_meta_lookup, or null when it has no row.
	 *
	 * @param int $product_id The product id.
	 * @return string|null
	 */
	private function lookup_sku( int $product_id ) {
		global $wpdb;
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery -- a test reading WooCommerce's lookup table directly.
		return $wpdb->get_var( $wpdb->prepare( "SELECT sku FROM {$wpdb->prefix}wc_product_meta_lookup WHERE product_id = %d", $product_id ) );
	}

	/**
	 * The variation posts under a product, in any status.
	 *
	 * @param int $product_id The product id.
	 * @return int[]
	 */
	private function variation_ids( int $product_id ): array {
		return get_posts(
			array(
				'post_type'   => 'product_variation',
				'post_parent' => $product_id,
				'post_status' => 'any',
				'numberposts' => -1,
				'fields'      => 'ids',
			)
		);
	}
}
