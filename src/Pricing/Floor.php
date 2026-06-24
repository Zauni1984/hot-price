<?php
/**
 * Computes a price floor (net) based on cost meta and min margin, or an absolute floor.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing;

use WC_Product;

defined( 'ABSPATH' ) || exit;

final class Floor {

	public function net_floor( WC_Product $product, float $min_margin_pct, string $cost_meta_key, float $absolute ): float {
		$candidates = [];

		if ( '' !== $cost_meta_key ) {
			$cost = (float) $product->get_meta( $cost_meta_key );
			if ( $cost > 0 && $min_margin_pct > 0 ) {
				$candidates[] = round( $cost * ( 1 + ( $min_margin_pct / 100 ) ), 6 );
			} elseif ( $cost > 0 ) {
				$candidates[] = round( $cost, 6 );
			}
		}

		if ( $absolute > 0 ) {
			$candidates[] = round( $absolute, 6 );
		}

		if ( empty( $candidates ) ) {
			return 0.0;
		}

		return (float) max( $candidates );
	}
}
