<?php
/**
 * Pricing strategy interface.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing\Strategies;

defined( 'ABSPATH' ) || exit;

interface StrategyInterface {

	public function key(): string;

	/**
	 * @param array{
	 *   competitor_min_net: float,
	 *   current_regular_net: float,
	 *   current_sale_net: ?float,
	 *   floor_net: float,
	 *   rounding: string,
	 *   undercut_percent: float,
	 *   premium_percent?: float,
	 * } $input
	 */
	public function compute( array $input ): ?float;
}
