<?php
/**
 * eBay Browse API provider (OAuth client-credentials).
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Providers;

use HotPrice\Matching\QueryBuilder;
use HotPrice\Plugin;
use HotPrice\Support\Encryption;
use HotPrice\Support\Logger;

defined( 'ABSPATH' ) || exit;

final class EbayBrowseProvider extends AbstractProvider {

	private const TOKEN_URL  = 'https://api.ebay.com/identity/v1/oauth2/token';
	private const SEARCH_URL = 'https://api.ebay.com/buy/browse/v1/item_summary/search';
	private const SCOPE      = 'https://api.ebay.com/oauth/api_scope';

	public function key(): string {
		return 'ebay';
	}

	public function label(): string {
		return __( 'eBay Browse API', 'hot-price' );
	}

	public function is_configured(): bool {
		$creds = $this->credentials();
		return '' !== $creds['app_id'] && '' !== $creds['cert_id'];
	}

	protected function allowed_hosts(): array {
		return [ 'api.ebay.com' ];
	}

	public function search( array $identity ): array {
		if ( ! $this->is_configured() ) {
			return [];
		}

		$settings    = (array) Plugin::get_setting( 'provider', 'ebay', [] );
		$marketplace = isset( $settings['marketplace'] ) ? (string) $settings['marketplace'] : 'EBAY_DE';
		$conditions  = isset( $settings['condition_ids'] ) ? (array) $settings['condition_ids'] : [ 1000 ];
		$cache_ttl   = isset( $settings['cache_ttl'] ) ? (int) $settings['cache_ttl'] : 6 * HOUR_IN_SECONDS;

		$daily_bucket = 'ebay_daily_' . gmdate( 'Y-m-d' );
		if ( ! $this->limiter->check( $daily_bucket, 4500, DAY_IN_SECONDS ) ) {
			Logger::instance()->warning( 'ebay daily quota guard tripped' );
			return [];
		}

		$builder = new QueryBuilder();
		$built   = $builder->build_ebay( $identity );

		$cache_key = 'ebay/' . md5( $marketplace . '/' . wp_json_encode( $built ) );
		$cached    = $this->cache->get( $cache_key );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$token = $this->access_token();
		if ( '' === $token ) {
			return [];
		}

		$query = [];
		if ( ! empty( $built['params']['gtin'] ) ) {
			$query['gtin'] = $built['params']['gtin'];
		}
		if ( ! empty( $built['params']['mpn'] ) ) {
			$query['mpn'] = $built['params']['mpn'];
		}
		if ( empty( $query ) ) {
			$query['q'] = $built['fallback_keyword'];
		}

		$filter = 'buyingOptions:{FIXED_PRICE}';
		if ( ! empty( $conditions ) ) {
			$conditions  = array_map( 'absint', $conditions );
			$conditions  = array_filter( $conditions );
			$filter     .= ',conditionIds:{' . implode( '|', $conditions ) . '}';
		}
		$query['filter'] = $filter;
		$query['limit']  = 25;

		$url = add_query_arg( $query, self::SEARCH_URL );

		$attempt = 0;
		$max     = 3;
		$result  = [];
		while ( $attempt < $max ) {
			++$attempt;

			$response = $this->request(
				$url,
				[
					'headers' => [
						'Authorization'              => 'Bearer ' . $token,
						'Accept'                     => 'application/json',
						'X-EBAY-C-MARKETPLACE-ID'    => $marketplace,
						'X-EBAY-C-ENDUSERCTX'        => 'contextualLocation=country=' . substr( $marketplace, -2 ),
					],
				]
			);

			if ( 200 === $response['status'] ) {
				$result = $this->parse_items( $response['body'] );
				$this->log( wp_json_encode( $query ) ?: '', 200, count( $result ), $response['duration_ms'], null );
				break;
			}

			if ( 401 === $response['status'] ) {
				delete_option( 'hot_price_ebay_token' );
				$token = $this->access_token( true );
				if ( '' === $token ) {
					$this->log( wp_json_encode( $query ) ?: '', 401, 0, $response['duration_ms'], 'token refresh failed' );
					break;
				}
				continue;
			}

			if ( 429 === $response['status'] || $response['status'] >= 500 ) {
				$this->log( wp_json_encode( $query ) ?: '', $response['status'], 0, $response['duration_ms'], $response['error'] );
				usleep( (int) ( ( 2 ** $attempt ) * 200000 ) );
				continue;
			}

			$this->log( wp_json_encode( $query ) ?: '', $response['status'], 0, $response['duration_ms'], $response['error'] );
			break;
		}

		$this->cache->set( $cache_key, $result, $cache_ttl );
		return $result;
	}

	/**
	 * @return array{app_id:string, cert_id:string}
	 */
	public function credentials(): array {
		$stored     = get_option( 'hot_price_ebay_credentials', [] );
		$encryption = new Encryption();
		return [
			'app_id'  => is_array( $stored ) && isset( $stored['app_id'] ) ? $encryption->decrypt( (string) $stored['app_id'] ) : '',
			'cert_id' => is_array( $stored ) && isset( $stored['cert_id'] ) ? $encryption->decrypt( (string) $stored['cert_id'] ) : '',
		];
	}

	public function update_credentials( string $app_id, string $cert_id ): void {
		$encryption = new Encryption();
		update_option(
			'hot_price_ebay_credentials',
			[
				'app_id'  => $encryption->encrypt( $app_id ),
				'cert_id' => $encryption->encrypt( $cert_id ),
			],
			false
		);
	}

	public function access_token( bool $force = false ): string {
		$cached = get_option( 'hot_price_ebay_token', [] );
		if ( ! $force && is_array( $cached ) && ! empty( $cached['access_token'] ) && isset( $cached['expires_at'] ) && $cached['expires_at'] > time() + 60 ) {
			return (string) $cached['access_token'];
		}

		$creds = $this->credentials();
		if ( '' === $creds['app_id'] || '' === $creds['cert_id'] ) {
			return '';
		}

		$basic = base64_encode( $creds['app_id'] . ':' . $creds['cert_id'] ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode

		$response = $this->request(
			self::TOKEN_URL,
			[
				'method'  => 'POST',
				'headers' => [
					'Authorization' => 'Basic ' . $basic,
					'Content-Type'  => 'application/x-www-form-urlencoded',
				],
				'body'    => 'grant_type=client_credentials&scope=' . rawurlencode( self::SCOPE ),
			]
		);

		if ( 200 !== $response['status'] ) {
			Logger::instance()->error( 'ebay token failed', [ 'status' => $response['status'] ] );
			return '';
		}

		$decoded = json_decode( $response['body'], true );
		if ( ! is_array( $decoded ) || empty( $decoded['access_token'] ) || empty( $decoded['expires_in'] ) ) {
			return '';
		}

		$token = (string) $decoded['access_token'];
		update_option(
			'hot_price_ebay_token',
			[
				'access_token' => $token,
				'expires_at'   => time() + (int) $decoded['expires_in'],
			],
			false
		);

		return $token;
	}

	public function test_connection(): array {
		$token = $this->access_token( true );
		if ( '' === $token ) {
			return [
				'ok'      => false,
				'message' => __( 'Token request failed — check App ID and Cert ID.', 'hot-price' ),
			];
		}
		return [
			'ok'      => true,
			'message' => __( 'Connection OK.', 'hot-price' ),
		];
	}

	/**
	 * @return list<array{external_id:string, title:string, url:string, price_gross:float, currency:string, shipping_gross:?float, gtin:?string, ean:?string, mpn:?string, sku:?string}>
	 */
	private function parse_items( string $body ): array {
		$decoded = json_decode( $body, true );
		if ( ! is_array( $decoded ) || empty( $decoded['itemSummaries'] ) || ! is_array( $decoded['itemSummaries'] ) ) {
			return [];
		}

		$items = [];
		foreach ( $decoded['itemSummaries'] as $item ) {
			if ( ! is_array( $item ) ) {
				continue;
			}
			$price = $item['price'] ?? null;
			if ( ! is_array( $price ) || ! isset( $price['value'] ) ) {
				continue;
			}

			$shipping_gross = null;
			if ( isset( $item['shippingOptions'][0]['shippingCost']['value'] ) ) {
				$shipping_gross = (float) $item['shippingOptions'][0]['shippingCost']['value'];
			}

			$items[] = [
				'external_id'    => (string) ( $item['itemId'] ?? '' ),
				'title'          => (string) ( $item['title'] ?? '' ),
				'url'            => (string) ( $item['itemWebUrl'] ?? '' ),
				'price_gross'    => (float) $price['value'],
				'currency'       => (string) ( $price['currency'] ?? 'EUR' ),
				'shipping_gross' => $shipping_gross,
				'gtin'           => (string) ( $item['gtin'] ?? '' ) ?: null,
				'ean'            => null,
				'mpn'            => (string) ( $item['mpn'] ?? '' ) ?: null,
				'sku'            => null,
			];
		}
		return $items;
	}
}
