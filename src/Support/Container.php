<?php
/**
 * Lightweight DI container.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Support;

defined( 'ABSPATH' ) || exit;

final class Container {

	/** @var array<string, mixed> */
	private array $bindings = [];

	public function set( string $id, mixed $value ): void {
		$this->bindings[ $id ] = $value;
	}

	public function get( string $id ): mixed {
		return $this->bindings[ $id ] ?? null;
	}

	public function has( string $id ): bool {
		return array_key_exists( $id, $this->bindings );
	}
}
