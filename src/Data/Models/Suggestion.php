<?php
/**
 * Suggestion model.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Data\Models;

defined( 'ABSPATH' ) || exit;

final class Suggestion {

	public const STATUS_PENDING  = 'pending';
	public const STATUS_APPROVED = 'approved';
	public const STATUS_REJECTED = 'rejected';
	public const STATUS_APPLIED  = 'applied';
	public const STATUS_EXPIRED  = 'expired';

	public function __construct(
		public int $id = 0,
		public int $product_id = 0,
		public int $variation_id = 0,
		public float $current_regular_net = 0.0,
		public ?float $current_sale_net = null,
		public ?float $suggested_regular_net = null,
		public ?float $suggested_sale_net = null,
		public ?string $sale_from = null,
		public ?string $sale_to = null,
		public float $competitor_min_gross = 0.0,
		public float $competitor_min_net = 0.0,
		public array $competitor_sample = [],
		public string $strategy_key = '',
		public string $status = self::STATUS_PENDING,
		public ?string $created_at = null,
		public ?string $decided_at = null,
		public ?int $decided_by = null,
	) {}

	public static function from_row( array $row ): self {
		$sample = [];
		if ( ! empty( $row['competitor_sample_json'] ) ) {
			$decoded = json_decode( (string) $row['competitor_sample_json'], true );
			if ( is_array( $decoded ) ) {
				$sample = $decoded;
			}
		}

		return new self(
			id: (int) ( $row['id'] ?? 0 ),
			product_id: (int) ( $row['product_id'] ?? 0 ),
			variation_id: (int) ( $row['variation_id'] ?? 0 ),
			current_regular_net: (float) ( $row['current_regular_net'] ?? 0 ),
			current_sale_net: isset( $row['current_sale_net'] ) && null !== $row['current_sale_net'] ? (float) $row['current_sale_net'] : null,
			suggested_regular_net: isset( $row['suggested_regular_net'] ) && null !== $row['suggested_regular_net'] ? (float) $row['suggested_regular_net'] : null,
			suggested_sale_net: isset( $row['suggested_sale_net'] ) && null !== $row['suggested_sale_net'] ? (float) $row['suggested_sale_net'] : null,
			sale_from: $row['sale_from'] ?? null,
			sale_to: $row['sale_to'] ?? null,
			competitor_min_gross: (float) ( $row['competitor_min_gross'] ?? 0 ),
			competitor_min_net: (float) ( $row['competitor_min_net'] ?? 0 ),
			competitor_sample: $sample,
			strategy_key: (string) ( $row['strategy_key'] ?? '' ),
			status: (string) ( $row['status'] ?? self::STATUS_PENDING ),
			created_at: $row['created_at'] ?? null,
			decided_at: $row['decided_at'] ?? null,
			decided_by: isset( $row['decided_by'] ) ? (int) $row['decided_by'] : null,
		);
	}

	public function to_row(): array {
		return [
			'product_id'             => $this->product_id,
			'variation_id'           => $this->variation_id,
			'current_regular_net'    => $this->current_regular_net,
			'current_sale_net'       => $this->current_sale_net,
			'suggested_regular_net'  => $this->suggested_regular_net,
			'suggested_sale_net'     => $this->suggested_sale_net,
			'sale_from'              => $this->sale_from,
			'sale_to'                => $this->sale_to,
			'competitor_min_gross'   => $this->competitor_min_gross,
			'competitor_min_net'     => $this->competitor_min_net,
			'competitor_sample_json' => wp_json_encode( $this->competitor_sample ),
			'strategy_key'           => $this->strategy_key,
			'status'                 => $this->status,
			'created_at'             => $this->created_at ?? current_time( 'mysql', true ),
			'decided_at'             => $this->decided_at,
			'decided_by'             => $this->decided_by,
		];
	}
}
