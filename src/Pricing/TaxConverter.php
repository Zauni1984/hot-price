<?php
/**
 * Converts between gross (B2C/consumer) and net (WooCommerce-stored) prices.
 *
 * WooCommerce stores prices net in this project. Competitor prices are typically gross.
 * We use WC_Tax to derive the effective rate per product (tax_class + base location).
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing;

use WC_Tax;

defined( 'ABSPATH' ) || exit;

final class TaxConverter {

	public function rate_for_tax_class( string $tax_class ): float {
		if ( ! class_exists( WC_Tax::class ) ) {
			return 0.0;
		}

		$rates = WC_Tax::get_base_tax_rates( $tax_class );
		if ( empty( $rates ) ) {
			return 0.0;
		}

		$total = 0.0;
		foreach ( $rates as $rate ) {
			$total += (float) ( $rate['rate'] ?? 0 );
		}
		return $total;
	}

	public function gross_to_net( float $gross, string $tax_class ): float {
		$rate = $this->rate_for_tax_class( $tax_class );
		if ( $rate <= 0.0 ) {
			return round( $gross, 6 );
		}
		$factor = 1 + ( $rate / 100 );
		if ( $factor <= 0.0 ) {
			return round( $gross, 6 );
		}
		return round( $gross / $factor, 6 );
	}

	public function net_to_gross( float $net, string $tax_class ): float {
		$rate = $this->rate_for_tax_class( $tax_class );
		if ( $rate <= 0.0 ) {
			return round( $net, 6 );
		}
		return round( $net * ( 1 + ( $rate / 100 ) ), 6 );
	}
}
