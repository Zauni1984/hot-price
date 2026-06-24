<?php
/**
 * Admin Tools page.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Admin;

use HotPrice\Security\Capabilities;
use HotPrice\Security\Nonce;

defined( 'ABSPATH' ) || exit;

final class Tools {

	public function render(): void {
		$this->maybe_handle_post();
		require HOT_PRICE_PATH . 'templates/admin/tools.php';
	}

	private function maybe_handle_post(): void {
		if ( empty( $_POST['hot_price_tool_action'] ) ) {
			return;
		}
		if ( ! Capabilities::user_can_manage() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		check_admin_referer( Nonce::ACTION_TOOLS, '_hot_price_nonce' );

		$action = sanitize_key( wp_unslash( (string) $_POST['hot_price_tool_action'] ) );
		$engine = \HotPrice\Plugin::instance()->container()->get( \HotPrice\Pricing\Engine::class );
		if ( ! $engine instanceof \HotPrice\Pricing\Engine ) {
			return;
		}

		switch ( $action ) {
			case 'dispatch':
				( new \HotPrice\Queue\Scheduler( $engine ) )->dispatch();
				break;
			case 'purge_logs':
				$days = (int) ( \HotPrice\Plugin::get_setting( 'security', 'log_retention_days', 30 ) );
				$engine->repository()->purge_old_logs( $days );
				break;
			case 'rollback':
				$hours = isset( $_POST['rollback_hours'] ) ? absint( wp_unslash( (string) $_POST['rollback_hours'] ) ) : 24;
				$engine->repository()->rollback_applied( max( 1, min( 168, $hours ) ) );
				break;
		}

		add_action(
			'admin_notices',
			static function (): void {
				echo '<div class="notice notice-success is-dismissible"><p>';
				echo esc_html__( 'Tool action completed.', 'hot-price' );
				echo '</p></div>';
			}
		);
	}
}
