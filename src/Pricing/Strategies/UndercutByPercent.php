<?php
/**
 * Undercut the lowest competitor (net) by a configurable percent.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing\Strategies;

defined( 'ABSPATH' ) || exit;

final class UndercutByPercent implements StrategyInterface {

	public function key(): string {
		return 'undercut_by_percent';
	}

	public function compute( array $input ): ?float {
		$competitor = (float) ( $input['competitor_min_net'] ?? 0 );
		if ( $competitor <= 0 ) {
			return null;
		}

		$undercut = max( 0.0, (float) ( $input['undercut_percent'] ?? 0 ) );
		$target   = $competitor * ( 1 - ( $undercut / 100 ) );
		$floor    = (float) ( $input['floor_net'] ?? 0 );

		if ( $floor > 0 && $target < $floor ) {
			$target = $floor;
		}

		$target = Rounder::apply( $target, (string) ( $input['rounding'] ?? 'none' ) );

		return $target > 0 ? round( $target, 6 ) : null;
	}
}
