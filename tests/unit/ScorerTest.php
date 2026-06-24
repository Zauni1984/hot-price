<?php
declare(strict_types=1);

namespace HotPrice\Tests\Unit;

use HotPrice\Matching\Scorer;
use PHPUnit\Framework\TestCase;

final class ScorerTest extends TestCase {

	public function test_gtin_match_is_perfect(): void {
		$scorer = new Scorer();
		$result = $scorer->score(
			[ 'gtin' => '4006381333931', 'ean' => null, 'mpn' => null, 'sku' => null, 'title' => 'Stabilo Pen' ],
			[ 'gtin' => '4006381333931', 'title' => 'Some title' ]
		);
		$this->assertSame( 100, $result['score'] );
		$this->assertSame( 'gtin', $result['type'] );
	}

	public function test_mpn_match_scores_90(): void {
		$scorer = new Scorer();
		$result = $scorer->score(
			[ 'gtin' => null, 'ean' => null, 'mpn' => 'ABC-123', 'sku' => null, 'title' => 'Whatever' ],
			[ 'mpn' => 'abc 123', 'title' => 'Other' ]
		);
		$this->assertSame( 90, $result['score'] );
		$this->assertSame( 'mpn', $result['type'] );
	}

	public function test_title_only_match_caps_at_60(): void {
		$scorer = new Scorer();
		$result = $scorer->score(
			[ 'gtin' => null, 'ean' => null, 'mpn' => null, 'sku' => null, 'title' => 'Apple iPhone 15 Pro 256GB' ],
			[ 'title' => 'Apple iPhone 15 Pro 256GB Titanium' ]
		);
		$this->assertSame( 'title', $result['type'] );
		$this->assertLessThanOrEqual( 60, $result['score'] );
	}
}
