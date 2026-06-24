<?php
/**
 * Logs viewer.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Admin;

use HotPrice\Data\Repository;

defined( 'ABSPATH' ) || exit;

final class Logs {

	public function render(): void {
		$logs = ( new Repository() )->recent_logs( 200 );
		require HOT_PRICE_PATH . 'templates/admin/logs.php';
	}
}
