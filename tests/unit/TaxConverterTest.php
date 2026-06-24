<?php
declare(strict_types=1);

namespace HotPrice\Tests\Unit;

use HotPrice\Pricing\TaxConverter;
use PHPUnit\Framework\TestCase;
use WC_Tax;

final class TaxConverterTest extends TestCase {

	protected function setUp(): void {
		WC_Tax::$rates = [
			'' => [
				[ 'rate' => 19.0 ],
			],
			'reduced-rate' => [
				[ 'rate' => 7.0 ],
			],
		];
	}

	public function test_gross_to_net_with_standard_rate(): void {
		$converter = new TaxConverter();
		$net       = $converter->gross_to_net( 119.0, '' );
		$this->assertEqualsWithDelta( 100.0, $net, 0.0001 );
	}

	public function test_net_to_gross_with_reduced_rate(): void {
		$converter = new TaxConverter();
		$gross     = $converter->net_to_gross( 100.0, 'reduced-rate' );
		$this->assertEqualsWithDelta( 107.0, $gross, 0.0001 );
	}

	public function test_zero_rate_passthrough(): void {
		$converter = new TaxConverter();
		$this->assertEqualsWithDelta( 50.0, $converter->gross_to_net( 50.0, 'zero-rate' ), 0.0001 );
	}
}
