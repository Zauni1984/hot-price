<?php
/**
 * Psychological-price rounding helper.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing\Strategies;

defined( 'ABSPATH' ) || exit;

final class Rounder {

	public static function apply( float $value, string $mode ): float {
		if ( $value <= 0 ) {
			return $value;
		}

		switch ( $mode ) {
			case 'psych_95':
				$int = (int) floor( $value );
				if ( $int < 1 ) {
					return $value;
				}
				return $int - 0.05;
			case 'psych_99':
				$int = (int) floor( $value );
				if ( $int < 1 ) {
					return $value;
				}
				return $int - 0.01;
			case 'nearest_int':
				return (float) round( $value );
			case 'none':
			default:
				return $value;
		}
	}
}
