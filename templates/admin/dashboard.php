<?php
/**
 * Dashboard template.
 *
 * @var int    $pending_count
 * @var int    $products_24h
 * @var string $last_dispatch
 * @var array  $recent_logs
 *
 * @package HotPrice
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap hot-price-wrap">
	<h1><?php esc_html_e( 'Hot Price — Dashboard', 'hot-price' ); ?></h1>

	<div class="hp-tiles">
		<div class="hp-tile">
			<div class="hp-tile-label"><?php esc_html_e( 'Pending suggestions', 'hot-price' ); ?></div>
			<div class="hp-tile-value"><?php echo (int) ( $pending_count ?? 0 ); ?></div>
			<a class="hp-tile-link" href="<?php echo esc_url( admin_url( 'admin.php?page=hot-price-suggestions' ) ); ?>"><?php esc_html_e( 'Review', 'hot-price' ); ?></a>
		</div>
		<div class="hp-tile">
			<div class="hp-tile-label"><?php esc_html_e( 'Products scanned (24h)', 'hot-price' ); ?></div>
			<div class="hp-tile-value"><?php echo (int) ( $products_24h ?? 0 ); ?></div>
		</div>
		<div class="hp-tile">
			<div class="hp-tile-label"><?php esc_html_e( 'Last dispatch', 'hot-price' ); ?></div>
			<div class="hp-tile-value hp-tile-small"><?php echo esc_html( (string) ( $last_dispatch ?? '—' ) ); ?></div>
		</div>
	</div>

	<h2><?php esc_html_e( 'Recent provider calls', 'hot-price' ); ?></h2>
	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Time (UTC)', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Provider', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'HTTP', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Results', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Duration (ms)', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Error', 'hot-price' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( ! empty( $recent_logs ) ) : ?>
			<?php foreach ( $recent_logs as $log ) : ?>
				<tr>
					<td><?php echo esc_html( (string) $log['created_at'] ); ?></td>
					<td><?php echo esc_html( (string) $log['provider'] ); ?></td>
					<td><?php echo (int) $log['http_status']; ?></td>
					<td><?php echo (int) $log['result_count']; ?></td>
					<td><?php echo (int) $log['duration_ms']; ?></td>
					<td><?php echo esc_html( (string) ( $log['error'] ?? '' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		<?php else : ?>
			<tr><td colspan="6"><?php esc_html_e( 'No activity yet.', 'hot-price' ); ?></td></tr>
		<?php endif; ?>
		</tbody>
	</table>
</div>
