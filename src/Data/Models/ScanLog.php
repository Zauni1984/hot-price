<?php
/**
 * Scan log entry.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Data\Models;

defined( 'ABSPATH' ) || exit;

final class ScanLog {

	public function __construct(
		public int $id = 0,
		public string $provider = '',
		public string $query = '',
		public int $http_status = 0,
		public int $result_count = 0,
		public int $duration_ms = 0,
		public ?string $error = null,
		public ?string $created_at = null,
	) {}

	public function to_row(): array {
		return [
			'provider'     => $this->provider,
			'query'        => $this->query,
			'http_status'  => $this->http_status,
			'result_count' => $this->result_count,
			'duration_ms'  => $this->duration_ms,
			'error'        => $this->error,
			'created_at'   => $this->created_at ?? current_time( 'mysql', true ),
		];
	}
}
