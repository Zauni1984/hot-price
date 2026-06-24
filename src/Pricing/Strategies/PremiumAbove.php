<?php
/**
 * Stay X% above the lowest competitor.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing\Strategies;

defined( 'ABSPATH' ) || exit;

final class PremiumAbove implements StrategyInterface {

	public function key(): string {
		return 'premium_above';
	}

	public function compute( array $input ): ?float {
		$competitor = (float) ( $input['competitor_min_net'] ?? 0 );
		if ( $competitor <= 0 ) {
			return null;
		}

		$premium = max( 0.0, (float) ( $input['premium_percent'] ?? 0 ) );
		$target  = $competitor * ( 1 + ( $premium / 100 ) );
		$floor   = (float) ( $input['floor_net'] ?? 0 );
		if ( $floor > 0 && $target < $floor ) {
			$target = $floor;
		}

		$target = Rounder::apply( $target, (string) ( $input['rounding'] ?? 'none' ) );

		return $target > 0 ? round( $target, 6 ) : null;
	}
}
