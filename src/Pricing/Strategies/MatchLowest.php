<?php
/**
 * Match the lowest competitor price exactly (net).
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing\Strategies;

defined( 'ABSPATH' ) || exit;

final class MatchLowest implements StrategyInterface {

	public function key(): string {
		return 'match_lowest';
	}

	public function compute( array $input ): ?float {
		$competitor = (float) ( $input['competitor_min_net'] ?? 0 );
		if ( $competitor <= 0 ) {
			return null;
		}

		$floor = (float) ( $input['floor_net'] ?? 0 );
		if ( $floor > 0 && $competitor < $floor ) {
			$competitor = $floor;
		}

		$competitor = Rounder::apply( $competitor, (string) ( $input['rounding'] ?? 'none' ) );

		return $competitor > 0 ? round( $competitor, 6 ) : null;
	}
}
