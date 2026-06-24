<?php
/**
 * Provider interface.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Providers;

defined( 'ABSPATH' ) || exit;

interface ProviderInterface {

	public function key(): string;

	public function label(): string;

	public function is_configured(): bool;

	/**
	 * @param array{
	 *   product_id:int,
	 *   variation_id:int,
	 *   gtin:?string,
	 *   ean:?string,
	 *   mpn:?string,
	 *   sku:?string,
	 *   brand:?string,
	 *   title:string,
	 *   tax_class:string,
	 *   currency:string
	 * } $identity
	 * @return list<array{
	 *   external_id:string,
	 *   title:string,
	 *   url:string,
	 *   price_gross:float,
	 *   currency:string,
	 *   shipping_gross:?float,
	 *   gtin:?string,
	 *   ean:?string,
	 *   mpn:?string,
	 *   sku:?string
	 * }>
	 */
	public function search( array $identity ): array;
}
