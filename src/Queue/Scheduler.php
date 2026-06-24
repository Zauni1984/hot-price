<?php
/**
 * Schedules and executes scan jobs.
 *
 * Uses Action Scheduler when available (bundled with WC), falls back to WP-Cron.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Queue;

use HotPrice\Plugin;
use HotPrice\Pricing\Engine;

defined( 'ABSPATH' ) || exit;

final class Scheduler {

	public const HOOK_DISPATCH = 'hot_price/scan_dispatch';
	public const HOOK_SCAN     = 'hot_price/scan_product';

	public function __construct( private Engine $engine ) {}

	public function hook(): void {
		add_action( self::HOOK_DISPATCH, [ $this, 'dispatch' ] );
		add_action( self::HOOK_SCAN, [ $this, 'run_single' ] );
		add_filter( 'cron_schedules', [ $this, 'cron_schedules' ] );
	}

	public function cron_schedules( array $schedules ): array {
		if ( ! isset( $schedules['weekly'] ) ) {
			$schedules['weekly'] = [
				'interval' => WEEK_IN_SECONDS,
				'display'  => __( 'Once Weekly', 'hot-price' ),
			];
		}
		return $schedules;
	}

	public function schedule_default(): void {
		if ( ! wp_next_scheduled( self::HOOK_DISPATCH ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', self::HOOK_DISPATCH );
		}
	}

	public function unschedule_all(): void {
		$timestamp = wp_next_scheduled( self::HOOK_DISPATCH );
		while ( $timestamp ) {
			wp_unschedule_event( $timestamp, self::HOOK_DISPATCH );
			$timestamp = wp_next_scheduled( self::HOOK_DISPATCH );
		}

		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::HOOK_DISPATCH );
			as_unschedule_all_actions( self::HOOK_SCAN );
		}
	}

	public function reschedule_from_settings(): void {
		$this->unschedule_all();
		$frequency = (string) Plugin::get_setting( 'schedule', 'frequency', 'hourly' );
		$valid     = [ 'hourly', 'twicedaily', 'daily', 'weekly' ];
		if ( ! in_array( $frequency, $valid, true ) ) {
			$frequency = 'hourly';
		}
		wp_schedule_event( time() + MINUTE_IN_SECONDS, $frequency, self::HOOK_DISPATCH );
	}

	public function dispatch(): void {
		update_option( 'hot_price_last_dispatch', current_time( 'mysql', true ), false );

		$batch_size = max( 1, (int) Plugin::get_setting( 'schedule', 'batch_size', 25 ) );
		$count      = 0;
		foreach ( $this->engine->resolver()->iterate( $batch_size ) as $product ) {
			if ( function_exists( 'as_enqueue_async_action' ) ) {
				as_enqueue_async_action( self::HOOK_SCAN, [ (int) $product->get_id() ], 'hot-price' );
			} else {
				wp_schedule_single_event( time() + 5 + $count, self::HOOK_SCAN, [ (int) $product->get_id() ] );
			}
			++$count;
			if ( $count >= 500 ) {
				break;
			}
		}
	}

	public function run_single( int $product_id ): void {
		$product = wc_get_product( $product_id );
		if ( ! $product ) {
			return;
		}
		$this->engine->scan( $product );
	}
}
