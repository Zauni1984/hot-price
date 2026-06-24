<?php
/**
 * Namespaced transient wrapper.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Support;

defined( 'ABSPATH' ) || exit;

final class Cache {

	private const PREFIX = 'hot_price_';

	public function get( string $key ): mixed {
		$value = get_transient( self::PREFIX . md5( $key ) );
		return false === $value ? null : $value;
	}

	public function set( string $key, mixed $value, int $ttl ): void {
		set_transient( self::PREFIX . md5( $key ), $value, max( 0, $ttl ) );
	}

	public function delete( string $key ): void {
		delete_transient( self::PREFIX . md5( $key ) );
	}
}
