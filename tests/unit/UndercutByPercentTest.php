<?php
declare(strict_types=1);

namespace HotPrice\Tests\Unit;

use HotPrice\Pricing\Strategies\UndercutByPercent;
use PHPUnit\Framework\TestCase;

final class UndercutByPercentTest extends TestCase {

	public function test_simple_undercut(): void {
		$strategy = new UndercutByPercent();
		$result   = $strategy->compute(
			[
				'competitor_min_net'  => 100.0,
				'current_regular_net' => 120.0,
				'current_sale_net'    => null,
				'floor_net'           => 0.0,
				'rounding'            => 'none',
				'undercut_percent'    => 5.0,
			]
		);
		$this->assertNotNull( $result );
		$this->assertEqualsWithDelta( 95.0, $result, 0.001 );
	}

	public function test_floor_caps_result(): void {
		$strategy = new UndercutByPercent();
		$result   = $strategy->compute(
			[
				'competitor_min_net'  => 100.0,
				'current_regular_net' => 120.0,
				'current_sale_net'    => null,
				'floor_net'           => 97.0,
				'rounding'            => 'none',
				'undercut_percent'    => 5.0,
			]
		);
		$this->assertEqualsWithDelta( 97.0, $result, 0.001 );
	}

	public function test_zero_competitor_returns_null(): void {
		$strategy = new UndercutByPercent();
		$result   = $strategy->compute(
			[
				'competitor_min_net'  => 0.0,
				'current_regular_net' => 50.0,
				'current_sale_net'    => null,
				'floor_net'           => 0.0,
				'rounding'            => 'none',
				'undercut_percent'    => 5.0,
			]
		);
		$this->assertNull( $result );
	}

	public function test_psych_95_rounding(): void {
		$strategy = new UndercutByPercent();
		$result   = $strategy->compute(
			[
				'competitor_min_net'  => 100.0,
				'current_regular_net' => 120.0,
				'current_sale_net'    => null,
				'floor_net'           => 0.0,
				'rounding'            => 'psych_95',
				'undercut_percent'    => 5.0,
			]
		);
		$this->assertEqualsWithDelta( 94.95, (float) $result, 0.001 );
	}
}
