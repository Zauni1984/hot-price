<?php
/**
 * Tools page template.
 *
 * @package HotPrice
 */

use HotPrice\Security\Nonce;

defined( 'ABSPATH' ) || exit;
?>
<div class="wrap hot-price-wrap">
	<h1><?php esc_html_e( 'Hot Price — Tools', 'hot-price' ); ?></h1>

	<form method="post" action="">
		<?php Nonce::field( Nonce::ACTION_TOOLS ); ?>
		<h2><?php esc_html_e( 'Dispatch', 'hot-price' ); ?></h2>
		<p><?php esc_html_e( 'Enqueue a scan for all eligible products and variations now.', 'hot-price' ); ?></p>
		<p><button type="submit" name="hot_price_tool_action" value="dispatch" class="button button-primary"><?php esc_html_e( 'Run scan dispatch now', 'hot-price' ); ?></button></p>

		<hr/>

		<h2><?php esc_html_e( 'Rollback applied changes', 'hot-price' ); ?></h2>
		<p><label><?php esc_html_e( 'Within the last', 'hot-price' ); ?> <input type="number" name="rollback_hours" value="24" min="1" max="168" /> <?php esc_html_e( 'hours', 'hot-price' ); ?></label></p>
		<p><button type="submit" name="hot_price_tool_action" value="rollback" class="button"><?php esc_html_e( 'Roll back', 'hot-price' ); ?></button></p>

		<hr/>

		<h2><?php esc_html_e( 'Purge old scan logs', 'hot-price' ); ?></h2>
		<p><?php esc_html_e( 'Deletes logs older than the configured retention period.', 'hot-price' ); ?></p>
		<p><button type="submit" name="hot_price_tool_action" value="purge_logs" class="button"><?php esc_html_e( 'Purge now', 'hot-price' ); ?></button></p>
	</form>
</div>
