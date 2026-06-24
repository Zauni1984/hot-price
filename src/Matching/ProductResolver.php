<?php
/**
 * Resolves identifiers (GTIN/EAN/SKU/title) for products and variations.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Matching;

use HotPrice\Plugin;
use HotPrice\Security\Sanitizer;
use WC_Product;
use WC_Product_Variable;
use WC_Product_Variation;

defined( 'ABSPATH' ) || exit;

final class ProductResolver {

	/**
	 * @return array{
	 *   product_id:int,
	 *   variation_id:int,
	 *   gtin:?string,
	 *   ean:?string,
	 *   mpn:?string,
	 *   sku:?string,
	 *   brand:?string,
	 *   title:string,
	 *   tax_class:string,
	 *   currency:string
	 * }
	 */
	public function resolve( WC_Product $product ): array {
		$is_variation = $product instanceof WC_Product_Variation;
		$parent       = null;

		if ( $is_variation ) {
			$parent = wc_get_product( $product->get_parent_id() );
		}

		$meta_keys = Sanitizer::meta_key_list( Plugin::get_setting( 'matching', 'gtin_meta_keys', [ '_gtin', '_global_unique_id', '_ean', '_barcode' ] ) );
		$brand_key = (string) Plugin::get_setting( 'matching', 'brand_meta_key', '_brand' );
		$use_sku   = (bool) Plugin::get_setting( 'matching', 'use_sku', true );

		$gtin = $this->first_meta( $product, $meta_keys );
		if ( '' === $gtin && $parent ) {
			$gtin = $this->first_meta( $parent, $meta_keys );
		}

		$ean = $this->first_meta( $product, [ '_ean' ] );
		if ( '' === $ean && $parent ) {
			$ean = $this->first_meta( $parent, [ '_ean' ] );
		}

		$mpn = $this->first_meta( $product, [ '_mpn', '_manufacturer_part_number' ] );
		if ( '' === $mpn && $parent ) {
			$mpn = $this->first_meta( $parent, [ '_mpn', '_manufacturer_part_number' ] );
		}

		$brand = '' !== $brand_key ? (string) $product->get_meta( $brand_key ) : '';
		if ( '' === $brand && $parent && '' !== $brand_key ) {
			$brand = (string) $parent->get_meta( $brand_key );
		}

		$sku = $use_sku ? (string) $product->get_sku() : '';

		$title = $product->get_name();
		if ( $is_variation && $product instanceof WC_Product_Variation ) {
			$attributes = $product->get_attributes();
			if ( ! empty( $attributes ) ) {
				$title .= ' ' . implode( ' ', array_filter( array_map( 'strval', $attributes ) ) );
			}
			if ( $parent ) {
				$title = $parent->get_name() . ' ' . $title;
			}
		}

		return [
			'product_id'   => $is_variation ? (int) $product->get_parent_id() : (int) $product->get_id(),
			'variation_id' => $is_variation ? (int) $product->get_id() : 0,
			'gtin'         => '' !== $gtin ? $gtin : null,
			'ean'          => '' !== $ean ? $ean : null,
			'mpn'          => '' !== $mpn ? $mpn : null,
			'sku'          => '' !== $sku ? $sku : null,
			'brand'        => '' !== $brand ? $brand : null,
			'title'        => trim( $title ),
			'tax_class'    => (string) $product->get_tax_class(),
			'currency'     => get_woocommerce_currency(),
		];
	}

	private function first_meta( WC_Product $product, array $keys ): string {
		foreach ( $keys as $key ) {
			$value = (string) $product->get_meta( $key );
			$value = trim( $value );
			if ( '' !== $value ) {
				return $value;
			}
		}
		return '';
	}

	/**
	 * Iterates all scannable products and variations.
	 *
	 * @return iterable<WC_Product>
	 */
	public function iterate( int $batch_size = 25 ): iterable {
		$paged = 1;
		while ( true ) {
			$ids = wc_get_products(
				[
					'limit'   => $batch_size,
					'page'    => $paged,
					'status'  => 'publish',
					'type'    => [ 'simple', 'variable' ],
					'return'  => 'ids',
					'orderby' => 'ID',
					'order'   => 'ASC',
				]
			);
			if ( empty( $ids ) ) {
				break;
			}
			foreach ( $ids as $id ) {
				$product = wc_get_product( $id );
				if ( ! $product instanceof WC_Product ) {
					continue;
				}
				if ( '1' === (string) $product->get_meta( '_hot_price_exclude' ) ) {
					continue;
				}
				if ( $product instanceof WC_Product_Variable ) {
					foreach ( $product->get_children() as $child_id ) {
						$variation = wc_get_product( $child_id );
						if ( $variation instanceof WC_Product_Variation && 'publish' === $variation->get_status() && '1' !== (string) $variation->get_meta( '_hot_price_exclude' ) ) {
							yield $variation;
						}
					}
					continue;
				}
				yield $product;
			}
			++$paged;
		}
	}
}
