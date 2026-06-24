<?php
/**
 * Price snapshot model.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Data\Models;

defined( 'ABSPATH' ) || exit;

final class PriceSnapshot {

	public function __construct(
		public int $id = 0,
		public int $product_id = 0,
		public int $variation_id = 0,
		public string $provider = '',
		public string $external_id = '',
		public string $title = '',
		public string $url = '',
		public float $price_gross = 0.0,
		public string $currency = 'EUR',
		public ?float $shipping_gross = null,
		public int $match_score = 0,
		public string $match_type = 'title',
		public ?string $fetched_at = null,
	) {}

	public function to_row(): array {
		return [
			'product_id'     => $this->product_id,
			'variation_id'   => $this->variation_id,
			'provider'       => $this->provider,
			'external_id'    => $this->external_id,
			'title'          => $this->title,
			'url'            => $this->url,
			'price_gross'    => $this->price_gross,
			'currency'       => $this->currency,
			'shipping_gross' => $this->shipping_gross,
			'match_score'    => $this->match_score,
			'match_type'     => $this->match_type,
			'fetched_at'     => $this->fetched_at ?? current_time( 'mysql', true ),
		];
	}

	public static function from_row( array $row ): self {
		return new self(
			id: (int) ( $row['id'] ?? 0 ),
			product_id: (int) ( $row['product_id'] ?? 0 ),
			variation_id: (int) ( $row['variation_id'] ?? 0 ),
			provider: (string) ( $row['provider'] ?? '' ),
			external_id: (string) ( $row['external_id'] ?? '' ),
			title: (string) ( $row['title'] ?? '' ),
			url: (string) ( $row['url'] ?? '' ),
			price_gross: (float) ( $row['price_gross'] ?? 0 ),
			currency: (string) ( $row['currency'] ?? 'EUR' ),
			shipping_gross: isset( $row['shipping_gross'] ) && null !== $row['shipping_gross'] ? (float) $row['shipping_gross'] : null,
			match_score: (int) ( $row['match_score'] ?? 0 ),
			match_type: (string) ( $row['match_type'] ?? 'title' ),
			fetched_at: $row['fetched_at'] ?? null,
		);
	}
}
