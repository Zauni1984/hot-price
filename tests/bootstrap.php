<?php
/**
 * PHPUnit bootstrap.
 *
 * Provides minimal WP function stubs so pure-logic classes can be tested without a full WP install.
 *
 * @package HotPrice
 */

declare(strict_types=1);

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}
if ( ! defined( 'HOT_PRICE_VERSION' ) ) {
	define( 'HOT_PRICE_VERSION', '1.0.0' );
}

require_once dirname( __DIR__ ) . '/src/Autoloader.php';
\HotPrice\Autoloader::register();

if ( ! function_exists( 'wc_format_decimal' ) ) {
	function wc_format_decimal( $value, $precision = 6 ) {
		return number_format( (float) $value, (int) $precision, '.', '' );
	}
}

if ( ! function_exists( 'sanitize_text_field' ) ) {
	function sanitize_text_field( $str ) {
		return trim( preg_replace( '/[\r\n\t\0\x0B]/', '', (string) $str ) );
	}
}

if ( ! function_exists( 'sanitize_key' ) ) {
	function sanitize_key( $key ) {
		return preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) );
	}
}

if ( ! function_exists( 'rest_sanitize_boolean' ) ) {
	function rest_sanitize_boolean( $value ) {
		if ( is_string( $value ) && in_array( strtolower( $value ), [ '0', 'false', 'no', 'off', '' ], true ) ) {
			return false;
		}
		return (bool) $value;
	}
}

if ( ! function_exists( 'absint' ) ) {
	function absint( $value ) {
		return abs( (int) $value );
	}
}

if ( ! function_exists( 'esc_url_raw' ) ) {
	function esc_url_raw( $url ) {
		return $url;
	}
}

if ( ! function_exists( 'wp_parse_url' ) ) {
	function wp_parse_url( $url, $component = -1 ) {
		return $component === -1 ? parse_url( $url ) : parse_url( $url, $component );
	}
}

if ( ! class_exists( 'WC_Tax' ) ) {
	class WC_Tax {
		public static array $rates = [];
		public static function get_base_tax_rates( string $tax_class ) {
			return self::$rates[ $tax_class ] ?? [];
		}
	}
}
