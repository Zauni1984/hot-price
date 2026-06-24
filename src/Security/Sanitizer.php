<?php
/**
 * Centralised sanitization helpers.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Security;

defined( 'ABSPATH' ) || exit;

final class Sanitizer {

	public static function text( mixed $value ): string {
		return sanitize_text_field( (string) $value );
	}

	public static function decimal( mixed $value, int $precision = 6 ): float {
		if ( is_string( $value ) ) {
			$value = wc_format_decimal( $value, $precision );
		}
		$float = (float) $value;
		if ( ! is_finite( $float ) ) {
			return 0.0;
		}
		return round( $float, $precision );
	}

	public static function percent( mixed $value ): float {
		$float = self::decimal( $value, 4 );
		if ( $float < 0.0 ) {
			$float = 0.0;
		}
		if ( $float > 100.0 ) {
			$float = 100.0;
		}
		return $float;
	}

	public static function int_min( mixed $value, int $min = 0 ): int {
		$int = absint( $value );
		return $int < $min ? $min : $int;
	}

	public static function bool( mixed $value ): bool {
		return (bool) rest_sanitize_boolean( $value );
	}

	public static function key( mixed $value ): string {
		return sanitize_key( (string) $value );
	}

	public static function meta_key( mixed $value ): string {
		$value = (string) $value;
		$value = preg_replace( '/[^A-Za-z0-9_\-]/', '', $value ) ?? '';
		return substr( $value, 0, 191 );
	}

	/**
	 * @param array<int|string, mixed> $list
	 * @return list<string>
	 */
	public static function meta_key_list( mixed $list ): array {
		if ( is_string( $list ) ) {
			$list = preg_split( '/[\s,]+/', $list ) ?: [];
		}
		if ( ! is_array( $list ) ) {
			return [];
		}
		$out = [];
		foreach ( $list as $item ) {
			$clean = self::meta_key( $item );
			if ( '' !== $clean ) {
				$out[] = $clean;
			}
		}
		return array_values( array_unique( $out ) );
	}

	public static function url( mixed $value ): string {
		$url = esc_url_raw( (string) $value );
		if ( '' === $url ) {
			return '';
		}
		$parts = wp_parse_url( $url );
		if ( ! is_array( $parts ) || empty( $parts['scheme'] ) || ! in_array( strtolower( $parts['scheme'] ), [ 'http', 'https' ], true ) ) {
			return '';
		}
		return $url;
	}

	public static function marketplace_id( mixed $value ): string {
		$value = strtoupper( self::text( $value ) );
		return preg_match( '/^EBAY_[A-Z]{2,5}$/', $value ) ? $value : 'EBAY_DE';
	}

	public static function mode( mixed $value ): string {
		$value = (string) $value;
		return in_array( $value, [ 'suggest', 'auto', 'hybrid' ], true ) ? $value : 'suggest';
	}

	public static function strategy_key( mixed $value ): string {
		$value = (string) $value;
		return in_array( $value, [ 'undercut_by_percent', 'match_lowest', 'premium_above' ], true ) ? $value : 'undercut_by_percent';
	}

	public static function rounding( mixed $value ): string {
		$value = (string) $value;
		return in_array( $value, [ 'none', 'psych_95', 'psych_99', 'nearest_int' ], true ) ? $value : 'none';
	}

	public static function frequency( mixed $value ): string {
		$value = (string) $value;
		return in_array( $value, [ 'hourly', 'twicedaily', 'daily', 'weekly' ], true ) ? $value : 'daily';
	}
}
