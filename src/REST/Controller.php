<?php
/**
 * REST endpoints used by the admin UI.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\REST;

use HotPrice\Pricing\Engine;
use HotPrice\Providers\EbayBrowseProvider;
use HotPrice\Providers\ProviderRegistry;
use HotPrice\Queue\Scheduler;
use HotPrice\Security\Capabilities;
use HotPrice\Security\RateLimiter;
use HotPrice\Security\Sanitizer;
use WC_Product;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

defined( 'ABSPATH' ) || exit;

final class Controller {

	public function __construct( private Engine $engine ) {}

	public function hook(): void {
		add_action( 'rest_api_init', [ $this, 'register_routes' ] );
	}

	public function register_routes(): void {
		$namespace = 'hot-price/v1';

		register_rest_route(
			$namespace,
			'/suggestion/(?P<id>\d+)/approve',
			[
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => [ $this, 'approve' ],
				'permission_callback' => [ $this, 'require_review_cap' ],
				'args'                => [
					'id' => [ 'validate_callback' => static fn( $v ): bool => is_numeric( $v ) && (int) $v > 0 ],
				],
			]
		);

		register_rest_route(
			$namespace,
			'/suggestion/(?P<id>\d+)/reject',
			[
				'methods'             => WP_REST_Server::EDITABLE,
				'callback'            => [ $this, 'reject' ],
				'permission_callback' => [ $this, 'require_review_cap' ],
				'args'                => [
					'id' => [ 'validate_callback' => static fn( $v ): bool => is_numeric( $v ) && (int) $v > 0 ],
				],
			]
		);

		register_rest_route(
			$namespace,
			'/scan',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'scan_product' ],
				'permission_callback' => [ $this, 'require_manage_cap' ],
				'args'                => [
					'product_id' => [ 'required' => true, 'validate_callback' => static fn( $v ): bool => is_numeric( $v ) && (int) $v > 0 ],
				],
			]
		);

		register_rest_route(
			$namespace,
			'/ebay/test',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'test_ebay' ],
				'permission_callback' => [ $this, 'require_manage_cap' ],
			]
		);

		register_rest_route(
			$namespace,
			'/dispatch',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'force_dispatch' ],
				'permission_callback' => [ $this, 'require_manage_cap' ],
			]
		);

		register_rest_route(
			$namespace,
			'/rollback',
			[
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => [ $this, 'rollback' ],
				'permission_callback' => [ $this, 'require_manage_cap' ],
				'args'                => [
					'hours' => [ 'default' => 24, 'validate_callback' => static fn( $v ): bool => is_numeric( $v ) && (int) $v > 0 && (int) $v <= 168 ],
				],
			]
		);
	}

	public function require_manage_cap(): bool|WP_Error {
		if ( ! Capabilities::user_can_manage() ) {
			return new WP_Error( 'rest_forbidden', __( 'Insufficient capability.', 'hot-price' ), [ 'status' => rest_authorization_required_code() ] );
		}
		return true;
	}

	public function require_review_cap(): bool|WP_Error {
		if ( ! Capabilities::user_can_review() ) {
			return new WP_Error( 'rest_forbidden', __( 'Insufficient capability.', 'hot-price' ), [ 'status' => rest_authorization_required_code() ] );
		}
		return true;
	}

	public function approve( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$limiter = new RateLimiter();
		if ( ! $limiter->check( 'rest_approve_' . get_current_user_id(), 60, MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', __( 'Slow down.', 'hot-price' ), [ 'status' => 429 ] );
		}

		$id        = (int) $request['id'];
		$repo      = $this->engine->repository();
		$suggestion = $repo->find_suggestion( $id );
		if ( ! $suggestion ) {
			return new WP_Error( 'not_found', __( 'Suggestion not found.', 'hot-price' ), [ 'status' => 404 ] );
		}

		$ok = $this->engine->apply( $suggestion, get_current_user_id() );
		if ( ! $ok ) {
			return new WP_Error( 'apply_failed', __( 'Could not apply suggestion.', 'hot-price' ), [ 'status' => 500 ] );
		}
		return rest_ensure_response( [ 'ok' => true ] );
	}

	public function reject( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$id = (int) $request['id'];
		$ok = $this->engine->reject( $id, get_current_user_id() );
		if ( ! $ok ) {
			return new WP_Error( 'reject_failed', __( 'Could not reject.', 'hot-price' ), [ 'status' => 500 ] );
		}
		return rest_ensure_response( [ 'ok' => true ] );
	}

	public function scan_product( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		$limiter = new RateLimiter();
		if ( ! $limiter->check( 'rest_scan_' . get_current_user_id(), 30, MINUTE_IN_SECONDS ) ) {
			return new WP_Error( 'rate_limited', __( 'Slow down.', 'hot-price' ), [ 'status' => 429 ] );
		}

		$product_id = (int) $request['product_id'];
		$product    = wc_get_product( $product_id );
		if ( ! $product instanceof WC_Product ) {
			return new WP_Error( 'not_found', __( 'Product not found.', 'hot-price' ), [ 'status' => 404 ] );
		}

		$id = $this->engine->scan( $product );
		return rest_ensure_response(
			[
				'ok'            => true,
				'suggestion_id' => $id,
			]
		);
	}

	public function test_ebay( WP_REST_Request $request ): WP_REST_Response|WP_Error {
		unset( $request );
		$registry = new ProviderRegistry();
		$registry->register( new EbayBrowseProvider() );
		$provider = $registry->get( 'ebay' );
		if ( ! $provider instanceof EbayBrowseProvider ) {
			return new WP_Error( 'no_provider', 'ebay provider missing', [ 'status' => 500 ] );
		}
		$result = $provider->test_connection();
		return rest_ensure_response( $result );
	}

	public function force_dispatch( WP_REST_Request $request ): WP_REST_Response {
		unset( $request );
		$scheduler = new Scheduler( $this->engine );
		$scheduler->dispatch();
		return rest_ensure_response( [ 'ok' => true ] );
	}

	public function rollback( WP_REST_Request $request ): WP_REST_Response {
		$hours = Sanitizer::int_min( $request['hours'] ?? 24, 1 );
		$repo  = $this->engine->repository();
		$count = $repo->rollback_applied( $hours );
		do_action( 'hot_price/rollback', $hours, $count );
		return rest_ensure_response( [ 'ok' => true, 'count' => $count ] );
	}
}
