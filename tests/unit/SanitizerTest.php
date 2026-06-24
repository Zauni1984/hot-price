<?php
declare(strict_types=1);

namespace HotPrice\Tests\Unit;

use HotPrice\Security\Sanitizer;
use PHPUnit\Framework\TestCase;

final class SanitizerTest extends TestCase {

	public function test_meta_key_strips_special_chars(): void {
		$cleaned = Sanitizer::meta_key( "_gtin'; <script>" );
		$this->assertMatchesRegularExpression( '/^[A-Za-z0-9_\-]+$/', $cleaned );
		$this->assertStringNotContainsString( "'", $cleaned );
		$this->assertStringNotContainsString( '<', $cleaned );
	}

	public function test_marketplace_id_validates(): void {
		$this->assertSame( 'EBAY_DE', Sanitizer::marketplace_id( 'ebay_de' ) );
		$this->assertSame( 'EBAY_GB', Sanitizer::marketplace_id( 'EBAY_GB' ) );
		$this->assertSame( 'EBAY_DE', Sanitizer::marketplace_id( '; rm -rf /' ) );
	}

	public function test_url_rejects_non_http(): void {
		$this->assertSame( '', Sanitizer::url( 'javascript:alert(1)' ) );
		$this->assertSame( '', Sanitizer::url( 'file:///etc/passwd' ) );
		$this->assertSame( 'https://example.com/', Sanitizer::url( 'https://example.com/' ) );
	}

	public function test_percent_is_bounded(): void {
		$this->assertSame( 0.0, Sanitizer::percent( -5 ) );
		$this->assertSame( 100.0, Sanitizer::percent( 250 ) );
		$this->assertEqualsWithDelta( 5.5, Sanitizer::percent( '5.5' ), 0.0001 );
	}
}
