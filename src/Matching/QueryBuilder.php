<?php
/**
 * Builds provider-specific search queries from a resolved product identity.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Matching;

defined( 'ABSPATH' ) || exit;

final class QueryBuilder {

	/**
	 * @param array{gtin:?string, ean:?string, mpn:?string, sku:?string, brand:?string, title:string} $identity
	 * @return array{primary:string, params:array<string,string>, fallback_keyword:string}
	 */
	public function build_ebay( array $identity ): array {
		$params  = [];
		$primary = '';

		if ( ! empty( $identity['gtin'] ) ) {
			$params['gtin'] = (string) $identity['gtin'];
			$primary        = 'gtin:' . $identity['gtin'];
		} elseif ( ! empty( $identity['ean'] ) ) {
			$params['gtin'] = (string) $identity['ean'];
			$primary        = 'ean:' . $identity['ean'];
		} elseif ( ! empty( $identity['mpn'] ) ) {
			$params['mpn'] = (string) $identity['mpn'];
			$primary       = 'mpn:' . $identity['mpn'];
		}

		$keyword = trim( ( $identity['brand'] ?? '' ) . ' ' . ( $identity['title'] ?? '' ) );
		$keyword = preg_replace( '/\s+/', ' ', $keyword ) ?? '';

		if ( '' === $primary ) {
			$primary = 'q:' . $keyword;
		}

		return [
			'primary'          => $primary,
			'params'           => $params,
			'fallback_keyword' => $keyword,
		];
	}
}
