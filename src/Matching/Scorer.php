<?php
/**
 * Scores how well a competitor item matches our product identity.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Matching;

defined( 'ABSPATH' ) || exit;

final class Scorer {

	/**
	 * @param array{gtin:?string, ean:?string, mpn:?string, sku:?string, title:string} $identity
	 * @param array{gtin?:?string, ean?:?string, mpn?:?string, sku?:?string, title?:string} $candidate
	 * @return array{score:int, type:string}
	 */
	public function score( array $identity, array $candidate ): array {
		if ( ! empty( $identity['gtin'] ) && ! empty( $candidate['gtin'] ) && $this->normalise( (string) $identity['gtin'] ) === $this->normalise( (string) $candidate['gtin'] ) ) {
			return [
				'score' => 100,
				'type'  => 'gtin',
			];
		}
		if ( ! empty( $identity['ean'] ) && ! empty( $candidate['ean'] ) && $this->normalise( (string) $identity['ean'] ) === $this->normalise( (string) $candidate['ean'] ) ) {
			return [
				'score' => 100,
				'type'  => 'ean',
			];
		}
		if ( ! empty( $identity['mpn'] ) && ! empty( $candidate['mpn'] ) && $this->normalise( (string) $identity['mpn'] ) === $this->normalise( (string) $candidate['mpn'] ) ) {
			return [
				'score' => 90,
				'type'  => 'mpn',
			];
		}
		if ( ! empty( $identity['sku'] ) && ! empty( $candidate['sku'] ) && $this->normalise( (string) $identity['sku'] ) === $this->normalise( (string) $candidate['sku'] ) ) {
			return [
				'score' => 70,
				'type'  => 'sku',
			];
		}

		$candidate_title = (string) ( $candidate['title'] ?? '' );
		if ( '' === $candidate_title || '' === $identity['title'] ) {
			return [
				'score' => 0,
				'type'  => 'title',
			];
		}

		$similarity = 0;
		similar_text( mb_strtolower( $identity['title'] ), mb_strtolower( $candidate_title ), $similarity );

		return [
			'score' => (int) min( 60, max( 0, round( $similarity * 0.6 ) ) ),
			'type'  => 'title',
		];
	}

	private function normalise( string $value ): string {
		return strtolower( preg_replace( '/[^A-Za-z0-9]/', '', $value ) ?? '' );
	}
}
