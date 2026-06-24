<?php
/**
 * Logs template.
 *
 * @var array $logs
 *
 * @package HotPrice
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap hot-price-wrap">
	<h1><?php esc_html_e( 'Hot Price — Logs', 'hot-price' ); ?></h1>

	<table class="widefat striped">
		<thead>
			<tr>
				<th><?php esc_html_e( 'Time (UTC)', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Provider', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Query', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'HTTP', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Results', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Duration (ms)', 'hot-price' ); ?></th>
				<th><?php esc_html_e( 'Error', 'hot-price' ); ?></th>
			</tr>
		</thead>
		<tbody>
		<?php if ( empty( $logs ) ) : ?>
			<tr><td colspan="7"><?php esc_html_e( 'No log entries.', 'hot-price' ); ?></td></tr>
		<?php else : ?>
			<?php foreach ( $logs as $log ) : ?>
				<tr>
					<td><?php echo esc_html( (string) $log['created_at'] ); ?></td>
					<td><?php echo esc_html( (string) $log['provider'] ); ?></td>
					<td><code><?php echo esc_html( substr( (string) $log['query'], 0, 200 ) ); ?></code></td>
					<td><?php echo (int) $log['http_status']; ?></td>
					<td><?php echo (int) $log['result_count']; ?></td>
					<td><?php echo (int) $log['duration_ms']; ?></td>
					<td><?php echo esc_html( (string) ( $log['error'] ?? '' ) ); ?></td>
				</tr>
			<?php endforeach; ?>
		<?php endif; ?>
		</tbody>
	</table>
</div>
