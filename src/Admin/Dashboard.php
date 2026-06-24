<?php
/**
 * Dashboard renderer.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Admin;

use HotPrice\Data\Repository;

defined( 'ABSPATH' ) || exit;

final class Dashboard {

	public function render(): void {
		$repo            = new Repository();
		$pending_count   = $repo->count_pending();
		$products_24h    = $repo->count_snapshots_since( gmdate( 'Y-m-d H:i:s', time() - DAY_IN_SECONDS ) );
		$last_dispatch   = get_option( 'hot_price_last_dispatch', '—' );
		$recent_logs     = $repo->recent_logs( 10 );

		require HOT_PRICE_PATH . 'templates/admin/dashboard.php';
	}
}
