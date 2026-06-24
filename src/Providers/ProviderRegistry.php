<?php
/**
 * Provider registry.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Providers;

defined( 'ABSPATH' ) || exit;

final class ProviderRegistry {

	/** @var array<string, ProviderInterface> */
	private array $providers = [];

	public function register( ProviderInterface $provider ): void {
		$this->providers[ $provider->key() ] = $provider;
	}

	public function get( string $key ): ?ProviderInterface {
		return $this->providers[ $key ] ?? null;
	}

	/**
	 * @return array<string, ProviderInterface>
	 */
	public function all(): array {
		$out = [];
		foreach ( $this->providers as $key => $provider ) {
			if ( $provider->is_configured() ) {
				$out[ $key ] = $provider;
			}
		}
		return $out;
	}
}
