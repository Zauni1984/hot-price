<?php
/**
 * Shared HTTP/cache/log/rate-limit infrastructure for providers.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Providers;

use HotPrice\Data\Models\ScanLog;
use HotPrice\Data\Repository;
use HotPrice\Security\RateLimiter;
use HotPrice\Support\Cache;
use HotPrice\Support\Logger;
use WP_Error;

defined( 'ABSPATH' ) || exit;

abstract class AbstractProvider implements ProviderInterface {

	protected Cache $cache;
	protected RateLimiter $limiter;
	protected Repository $repo;

	public function __construct() {
		$this->cache   = new Cache();
		$this->limiter = new RateLimiter();
		$this->repo    = new Repository();
	}

	abstract public function key(): string;

	abstract public function label(): string;

	abstract public function is_configured(): bool;

	/**
	 * @param array<string, mixed> $args
	 * @return array{status:int, body:string, error:?string, duration_ms:int}
	 */
	protected function request( string $url, array $args = [] ): array {
		$defaults = [
			'method'      => 'GET',
			'timeout'     => 8,
			'redirection' => 2,
			'sslverify'   => true,
			'headers'     => [],
		];
		$args = wp_parse_args( $args, $defaults );

		if ( ! $this->host_is_allowed( $url ) ) {
			return [
				'status'      => 0,
				'body'        => '',
				'error'       => 'host not allowed',
				'duration_ms' => 0,
			];
		}

		$start    = microtime( true );
		$response = wp_remote_request( $url, $args );
		$duration = (int) round( ( microtime( true ) - $start ) * 1000 );

		if ( $response instanceof WP_Error ) {
			Logger::instance()->error( 'http error', [ 'provider' => $this->key(), 'message' => $response->get_error_message() ] );
			return [
				'status'      => 0,
				'body'        => '',
				'error'       => $response->get_error_message(),
				'duration_ms' => $duration,
			];
		}

		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = (string) wp_remote_retrieve_body( $response );

		if ( strlen( $body ) > 1048576 ) {
			$body = substr( $body, 0, 1048576 );
		}

		return [
			'status'      => $status,
			'body'        => $body,
			'error'       => null,
			'duration_ms' => $duration,
		];
	}

	protected function log( string $query, int $status, int $result_count, int $duration_ms, ?string $error ): void {
		$this->repo->insert_log(
			new ScanLog(
				provider: $this->key(),
				query: $query,
				http_status: $status,
				result_count: $result_count,
				duration_ms: $duration_ms,
				error: $error,
			)
		);
	}

	abstract protected function allowed_hosts(): array;

	protected function host_is_allowed( string $url ): bool {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		if ( ! is_string( $host ) ) {
			return false;
		}
		return in_array( strtolower( $host ), array_map( 'strtolower', $this->allowed_hosts() ), true );
	}
}
