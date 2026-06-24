<?php
/**
 * Hot Price pricing engine.
 *
 * Coordinates: resolve identity -> query providers -> score & filter results ->
 * convert gross-to-net -> compute suggestion via strategy -> persist & optionally apply.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Pricing;

use HotPrice\Data\Models\PriceSnapshot;
use HotPrice\Data\Models\Suggestion;
use HotPrice\Data\Repository;
use HotPrice\Matching\ProductResolver;
use HotPrice\Matching\Scorer;
use HotPrice\Plugin;
use HotPrice\Pricing\Strategies\MatchLowest;
use HotPrice\Pricing\Strategies\PremiumAbove;
use HotPrice\Pricing\Strategies\StrategyInterface;
use HotPrice\Pricing\Strategies\UndercutByPercent;
use HotPrice\Providers\ProviderRegistry;
use HotPrice\Support\Logger;
use WC_Product;
use WC_Product_Variable;
use WC_Product_Variation;

defined( 'ABSPATH' ) || exit;

final class Engine {

	private Repository $repo;
	private ProductResolver $resolver;
	private TaxConverter $tax;
	private Floor $floor;
	private Scorer $scorer;

	/** @var array<string, StrategyInterface> */
	private array $strategies;

	public function __construct( private ProviderRegistry $registry ) {
		$this->repo     = new Repository();
		$this->resolver = new ProductResolver();
		$this->tax      = new TaxConverter();
		$this->floor    = new Floor();
		$this->scorer   = new Scorer();

		$strategies = [
			new UndercutByPercent(),
			new MatchLowest(),
			new PremiumAbove(),
		];
		foreach ( $strategies as $strategy ) {
			$this->strategies[ $strategy->key() ] = $strategy;
		}
	}

	public function repository(): Repository {
		return $this->repo;
	}

	public function resolver(): ProductResolver {
		return $this->resolver;
	}

	public function registry(): ProviderRegistry {
		return $this->registry;
	}

	public function scan( WC_Product $product ): ?int {
		$identity = $this->resolver->resolve( $product );

		if ( '1' === (string) $product->get_meta( '_hot_price_exclude' ) ) {
			return null;
		}

		$min_score = (int) Plugin::get_setting( 'matching', 'min_score', 70 );
		$providers = $this->registry->all();
		if ( empty( $providers ) ) {
			return null;
		}

		$all_items = [];
		foreach ( $providers as $provider ) {
			try {
				$items = $provider->search( $identity );
			} catch ( \Throwable $e ) {
				Logger::instance()->error( 'provider exception', [ 'provider' => $provider->key(), 'message' => $e->getMessage() ] );
				continue;
			}

			foreach ( $items as $item ) {
				$score = $this->scorer->score( $identity, $item );
				if ( $score['score'] < $min_score ) {
					continue;
				}

				$snapshot = new PriceSnapshot(
					product_id: $identity['product_id'],
					variation_id: $identity['variation_id'],
					provider: $provider->key(),
					external_id: (string) ( $item['external_id'] ?? '' ),
					title: (string) ( $item['title'] ?? '' ),
					url: (string) ( $item['url'] ?? '' ),
					price_gross: (float) ( $item['price_gross'] ?? 0 ),
					currency: (string) ( $item['currency'] ?? $identity['currency'] ),
					shipping_gross: isset( $item['shipping_gross'] ) ? (float) $item['shipping_gross'] : null,
					match_score: $score['score'],
					match_type: $score['type'],
				);

				$this->repo->insert_snapshot( $snapshot );
				$all_items[] = $snapshot;
			}
		}

		if ( empty( $all_items ) ) {
			return null;
		}

		$ebay_settings    = (array) Plugin::get_setting( 'provider', 'ebay', [ 'include_shipping' => true ] );
		$include_shipping = (bool) ( $ebay_settings['include_shipping'] ?? true );

		$effective_gross_values = array_map(
			static function ( PriceSnapshot $s ) use ( $include_shipping ): float {
				return $s->price_gross + ( $include_shipping && $s->shipping_gross ? $s->shipping_gross : 0 );
			},
			$all_items
		);
		$min_gross = (float) min( $effective_gross_values );

		$min_net = $this->tax->gross_to_net( $min_gross, $identity['tax_class'] );

		$current_regular_net = (float) $product->get_regular_price();
		$current_sale_net    = $product->get_sale_price() ? (float) $product->get_sale_price() : null;

		$strategy_key  = (string) Plugin::get_setting( 'strategy', 'key', 'undercut_by_percent' );
		$strategy      = $this->strategies[ $strategy_key ] ?? $this->strategies['undercut_by_percent'];
		$undercut      = (float) Plugin::get_setting( 'strategy', 'undercut_percent', 5.0 );
		$cost_meta_key = (string) Plugin::get_setting( 'strategy', 'cost_meta_key', '_wc_cog_cost' );
		$min_margin    = (float) Plugin::get_setting( 'strategy', 'min_margin_pct', 10.0 );
		$abs_floor     = (float) Plugin::get_setting( 'strategy', 'floor_absolute', 0.0 );
		$rounding      = (string) Plugin::get_setting( 'strategy', 'rounding', 'none' );

		$override = $product->get_meta( '_hot_price_override' );
		if ( is_array( $override ) ) {
			if ( isset( $override['undercut'] ) ) {
				$undercut = (float) $override['undercut'];
			}
			if ( isset( $override['floor'] ) ) {
				$abs_floor = (float) $override['floor'];
			}
		}

		$floor_net = $this->floor->net_floor( $product, $min_margin, $cost_meta_key, $abs_floor );

		$target_net = $strategy->compute(
			[
				'competitor_min_net'  => $min_net,
				'current_regular_net' => $current_regular_net,
				'current_sale_net'    => $current_sale_net,
				'floor_net'           => $floor_net,
				'rounding'            => $rounding,
				'undercut_percent'    => $undercut,
				'premium_percent'     => $undercut,
			]
		);

		if ( null === $target_net || $target_net <= 0 ) {
			Logger::instance()->info( 'no actionable target', [ 'product_id' => $identity['product_id'], 'variation_id' => $identity['variation_id'] ] );
			return null;
		}

		$allow_regular   = (bool) Plugin::get_setting( 'general', 'allow_regular', false );
		$sale_duration   = max( 1, (int) Plugin::get_setting( 'general', 'sale_duration', 7 ) );
		$is_below_regular = $target_net < $current_regular_net;

		$suggestion = new Suggestion(
			product_id: $identity['product_id'],
			variation_id: $identity['variation_id'],
			current_regular_net: $current_regular_net,
			current_sale_net: $current_sale_net,
			competitor_min_gross: $min_gross,
			competitor_min_net: $min_net,
			competitor_sample: $this->sample_for_persistence( $all_items ),
			strategy_key: $strategy->key(),
			status: Suggestion::STATUS_PENDING,
		);

		if ( $is_below_regular ) {
			$suggestion->suggested_sale_net = $target_net;
			$start_ts                       = strtotime( 'tomorrow 00:00:00', current_time( 'timestamp', true ) );
			if ( false === $start_ts ) {
				$start_ts = time();
			}
			$suggestion->sale_from = gmdate( 'Y-m-d H:i:s', $start_ts );
			$suggestion->sale_to   = gmdate( 'Y-m-d H:i:s', $start_ts + ( $sale_duration * DAY_IN_SECONDS ) );
		} elseif ( $allow_regular ) {
			$suggestion->suggested_regular_net = $target_net;
		} else {
			Logger::instance()->info( 'target above regular and allow_regular disabled', [ 'product_id' => $identity['product_id'] ] );
			return null;
		}

		$existing = $this->repo->find_pending_for_product( $identity['product_id'], $identity['variation_id'] );
		if ( $existing ) {
			$this->repo->update_suggestion_status( $existing->id, Suggestion::STATUS_EXPIRED );
		}

		$id = $this->repo->insert_suggestion( $suggestion );

		$mode             = (string) Plugin::get_setting( 'general', 'mode', 'suggest' );
		$hybrid_threshold = (float) Plugin::get_setting( 'general', 'hybrid_threshold', 15.0 );

		$diff_pct = $current_regular_net > 0 && null !== $target_net
			? abs( ( $current_regular_net - $target_net ) / $current_regular_net ) * 100
			: 0.0;

		if ( 'auto' === $mode || ( 'hybrid' === $mode && $diff_pct <= $hybrid_threshold ) ) {
			$saved = $this->repo->find_suggestion( $id );
			if ( $saved ) {
				$this->apply( $saved, null );
			}
		}

		return $id;
	}

	public function apply( Suggestion $suggestion, ?int $user_id ): bool {
		$product = $suggestion->variation_id
			? wc_get_product( $suggestion->variation_id )
			: wc_get_product( $suggestion->product_id );

		if ( ! $product instanceof WC_Product ) {
			return false;
		}

		update_post_meta( $product->get_id(), '_hot_price_previous_regular', (string) $product->get_regular_price() );
		update_post_meta( $product->get_id(), '_hot_price_previous_sale', (string) $product->get_sale_price() );
		update_post_meta( $product->get_id(), '_hot_price_previous_sale_from', (string) $product->get_date_on_sale_from() );
		update_post_meta( $product->get_id(), '_hot_price_previous_sale_to', (string) $product->get_date_on_sale_to() );

		if ( null !== $suggestion->suggested_regular_net && $suggestion->suggested_regular_net > 0 ) {
			$product->set_regular_price( (string) $suggestion->suggested_regular_net );
		}

		if ( null !== $suggestion->suggested_sale_net && $suggestion->suggested_sale_net > 0 ) {
			$product->set_sale_price( (string) $suggestion->suggested_sale_net );

			if ( $suggestion->sale_from ) {
				$product->set_date_on_sale_from( strtotime( $suggestion->sale_from . ' UTC' ) ?: null );
			}
			if ( $suggestion->sale_to ) {
				$product->set_date_on_sale_to( strtotime( $suggestion->sale_to . ' UTC' ) ?: null );
			}
		}

		$product->save();

		if ( $product instanceof WC_Product_Variation ) {
			$parent_id = $product->get_parent_id();
			if ( $parent_id ) {
				WC_Product_Variable::sync( $parent_id );
				wc_delete_product_transients( $parent_id );
			}
		}

		$this->repo->update_suggestion_status( $suggestion->id, Suggestion::STATUS_APPLIED, $user_id );

		do_action( 'hot_price/applied', $suggestion, $product );

		return true;
	}

	public function reject( int $suggestion_id, ?int $user_id ): bool {
		$suggestion = $this->repo->find_suggestion( $suggestion_id );
		if ( ! $suggestion ) {
			return false;
		}
		$this->repo->update_suggestion_status( $suggestion->id, Suggestion::STATUS_REJECTED, $user_id );
		do_action( 'hot_price/rejected', $suggestion );
		return true;
	}

	/**
	 * @param list<PriceSnapshot> $snapshots
	 * @return list<array<string, mixed>>
	 */
	private function sample_for_persistence( array $snapshots ): array {
		usort(
			$snapshots,
			static fn( PriceSnapshot $a, PriceSnapshot $b ): int => $a->price_gross <=> $b->price_gross
		);

		$out = [];
		foreach ( array_slice( $snapshots, 0, 10 ) as $snapshot ) {
			$out[] = [
				'provider'       => $snapshot->provider,
				'external_id'    => $snapshot->external_id,
				'title'          => $snapshot->title,
				'url'            => $snapshot->url,
				'price_gross'    => $snapshot->price_gross,
				'currency'       => $snapshot->currency,
				'shipping_gross' => $snapshot->shipping_gross,
				'match_score'    => $snapshot->match_score,
				'match_type'     => $snapshot->match_type,
			];
		}
		return $out;
	}
}
