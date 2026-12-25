<?php
/**
 * WooCommerce products: the copy gets no SKU, so it never clashes with the original (SPEC §8 F4, §9 component 9).
 *
 * @package Performant\DuplicatePage
 */

namespace Performant\DuplicatePage;

/**
 * Keeps `_sku` out of the copy's meta, then clears the SKU through WooCommerce's own API after the copy is made.
 * The second step matters: WooCommerce keeps its lookup table (wc_product_meta_lookup) in step with the SKU only
 * when a product is saved through its CRUD, so a raw meta write would leave a stale lookup row.
 * Only registered when WooCommerce is active (Plugin::boot). The original is only read (SPEC §6.1).
 */
final class ProductRules {

	const POST_TYPE = 'product';

	/**
	 * Hook the two steps. Called only when WooCommerce is active.
	 */
	public static function register(): void {
		add_filter( 'perfdup_skip_meta_keys', array( self::class, 'skip_sku_meta' ), 10, 2 );
		add_action( 'perfdup_post_copied', array( self::class, 'blank_sku' ), 10, 2 );
	}

	/**
	 * Add `_sku` to the keys not copied, for products only.
	 *
	 * @param string[]|mixed $keys The keys not to copy, so far.
	 * @param int            $from The original's id.
	 * @return string[]|mixed
	 */
	public static function skip_sku_meta( $keys, int $from ) {
		if ( ! is_array( $keys ) || ! self::is_product( $from ) ) {
			return $keys;
		}

		$keys[] = '_sku';

		return $keys;
	}

	/**
	 * Save the copy with an empty SKU, through WooCommerce, so its lookup table agrees. The copy stays a draft.
	 *
	 * @param int $new_id      The copy's id.
	 * @param int $original_id The original's id.
	 */
	public static function blank_sku( int $new_id, int $original_id ): void {
		if ( ! function_exists( 'wc_get_product' ) || ! self::is_product( $original_id ) ) {
			return;
		}

		$product = wc_get_product( $new_id );
		if ( ! $product ) {
			return;
		}

		$product->set_sku( '' );
		$product->save();
	}

	/**
	 * Whether a post is a WooCommerce product.
	 *
	 * @param int $post_id The post id.
	 * @return bool
	 */
	private static function is_product( int $post_id ): bool {
		return self::POST_TYPE === get_post_type( $post_id );
	}
}
