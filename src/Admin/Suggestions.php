<?php
/**
 * Suggestions review page.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Admin;

use HotPrice\Data\Models\Suggestion;
use HotPrice\Data\Repository;
use HotPrice\Pricing\TaxConverter;
use HotPrice\Security\Capabilities;
use HotPrice\Security\Nonce;
use HotPrice\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

final class Suggestions {

	public function render(): void {
		$this->maybe_handle_post();

		$repo = new Repository();

		$status = isset( $_GET['status'] ) ? Sanitizer::key( wp_unslash( $_GET['status'] ) ) : 'pending'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$search = isset( $_GET['s'] ) ? Sanitizer::text( wp_unslash( $_GET['s'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page   = isset( $_GET['paged'] ) ? Sanitizer::int_min( wp_unslash( $_GET['paged'] ), 1 ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended

		$result = $repo->list_suggestions(
			[
				'status'   => $status,
				'search'   => $search,
				'page'     => $page,
				'per_page' => 20,
			]
		);

		$rows  = $result['rows'];
		$total = $result['total'];
		$tax   = new TaxConverter();

		require HOT_PRICE_PATH . 'templates/admin/suggestions-list.php';
	}

	private function maybe_handle_post(): void {
		if ( empty( $_POST['hot_price_action'] ) ) {
			return;
		}
		if ( ! Capabilities::user_can_review() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		check_admin_referer( Nonce::ACTION_REVIEW, '_hot_price_nonce' );

		$action = sanitize_key( wp_unslash( (string) $_POST['hot_price_action'] ) );
		$ids    = array_filter( array_map( 'absint', (array) ( $_POST['suggestion_ids'] ?? [] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash

		if ( empty( $ids ) ) {
			return;
		}

		$engine = \HotPrice\Plugin::instance()->container()->get( \HotPrice\Pricing\Engine::class );
		if ( ! $engine instanceof \HotPrice\Pricing\Engine ) {
			return;
		}
		$repo = $engine->repository();

		foreach ( $ids as $id ) {
			$suggestion = $repo->find_suggestion( $id );
			if ( ! $suggestion instanceof Suggestion ) {
				continue;
			}
			if ( 'approve' === $action ) {
				$engine->apply( $suggestion, get_current_user_id() );
			} elseif ( 'reject' === $action ) {
				$engine->reject( $suggestion->id, get_current_user_id() );
			}
		}

		add_action(
			'admin_notices',
			static function (): void {
				echo '<div class="notice notice-success is-dismissible"><p>';
				echo esc_html__( 'Action completed.', 'hot-price' );
				echo '</p></div>';
			}
		);
	}
}
