<?php
/**
 * Transient-based rate limiter.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Security;

defined( 'ABSPATH' ) || exit;

final class RateLimiter {

	public function check( string $bucket, int $max, int $window_seconds ): bool {
		$key   = 'hot_price_rl_' . md5( $bucket );
		$state = get_transient( $key );

		if ( ! is_array( $state ) || ! isset( $state['count'], $state['reset'] ) ) {
			$state = [
				'count' => 0,
				'reset' => time() + $window_seconds,
			];
		}

		if ( $state['reset'] <= time() ) {
			$state = [
				'count' => 0,
				'reset' => time() + $window_seconds,
			];
		}

		if ( $state['count'] >= $max ) {
			return false;
		}

		++$state['count'];
		set_transient( $key, $state, max( 1, $state['reset'] - time() ) );
		return true;
	}

	public function remaining( string $bucket, int $max ): int {
		$state = get_transient( 'hot_price_rl_' . md5( $bucket ) );
		if ( ! is_array( $state ) || ! isset( $state['count'] ) ) {
			return $max;
		}
		return max( 0, $max - (int) $state['count'] );
	}

	public function reset( string $bucket ): void {
		delete_transient( 'hot_price_rl_' . md5( $bucket ) );
	}
}
