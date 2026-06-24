<?php
/**
 * Suggestions list template.
 *
 * @var list<\HotPrice\Data\Models\Suggestion> $rows
 * @var int $total
 * @var string $status
 * @var string $search
 * @var int $page
 * @var \HotPrice\Pricing\TaxConverter $tax
 *
 * @package HotPrice
 */

use HotPrice\Security\Nonce;

defined( 'ABSPATH' ) || exit;

$status_options = [
	'pending'  => __( 'Pending', 'hot-price' ),
	'approved' => __( 'Approved', 'hot-price' ),
	'applied'  => __( 'Applied', 'hot-price' ),
	'rejected' => __( 'Rejected', 'hot-price' ),
	'expired'  => __( 'Expired', 'hot-price' ),
	'all'      => __( 'All', 'hot-price' ),
];
$total_pages = (int) ceil( max( 1, (int) ( $total ?? 0 ) ) / 20 );
?>
<div class="wrap hot-price-wrap">
	<h1><?php esc_html_e( 'Hot Price — Suggestions', 'hot-price' ); ?></h1>

	<form method="get" action="">
		<input type="hidden" name="page" value="hot-price-suggestions" />
		<select name="status">
			<?php foreach ( $status_options as $value => $label ) : ?>
				<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $status, $value ); ?>><?php echo esc_html( $label ); ?></option>
			<?php endforeach; ?>
		</select>
		<input type="search" name="s" value="<?php echo esc_attr( $search ); ?>" placeholder="<?php esc_attr_e( 'Search product…', 'hot-price' ); ?>" />
		<?php submit_button( __( 'Filter', 'hot-price' ), 'secondary', '', false ); ?>
	</form>

	<form method="post" action="">
		<?php Nonce::field( Nonce::ACTION_REVIEW ); ?>
		<table class="wp-list-table widefat striped">
			<thead>
				<tr>
					<td class="check-column"><input type="checkbox" id="hp-select-all" /></td>
					<th><?php esc_html_e( 'Product', 'hot-price' ); ?></th>
					<th><?php esc_html_e( 'Current (net)', 'hot-price' ); ?></th>
					<th><?php esc_html_e( 'Suggested (net)', 'hot-price' ); ?></th>
					<th><?php esc_html_e( 'Competitor min (gross / net)', 'hot-price' ); ?></th>
					<th><?php esc_html_e( 'Diff %', 'hot-price' ); ?></th>
					<th><?php esc_html_e( 'Sale window', 'hot-price' ); ?></th>
					<th><?php esc_html_e( 'Status', 'hot-price' ); ?></th>
					<th><?php esc_html_e( 'Actions', 'hot-price' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr><td colspan="9"><?php esc_html_e( 'No suggestions.', 'hot-price' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $rows as $row ) :
					$product_id      = $row->variation_id ? $row->variation_id : $row->product_id;
					$product         = wc_get_product( $product_id );
					$title           = $product ? $product->get_name() : sprintf( __( 'Product #%d', 'hot-price' ), $product_id );
					$edit_link       = $product ? get_edit_post_link( $row->product_id ) : '#';
					$suggested_net   = $row->suggested_sale_net ?? $row->suggested_regular_net;
					$diff_pct        = $row->current_regular_net > 0 && null !== $suggested_net ? ( ( $row->current_regular_net - $suggested_net ) / $row->current_regular_net ) * 100 : 0;
					?>
					<tr>
						<th class="check-column"><input type="checkbox" name="suggestion_ids[]" value="<?php echo (int) $row->id; ?>" /></th>
						<td>
							<strong><a href="<?php echo esc_url( (string) $edit_link ); ?>"><?php echo esc_html( $title ); ?></a></strong>
							<?php if ( $row->variation_id ) : ?>
								<br/><small><?php esc_html_e( 'Variation', 'hot-price' ); ?> #<?php echo (int) $row->variation_id; ?></small>
							<?php endif; ?>
						</td>
						<td><?php echo wp_kses_post( wc_price( $row->current_regular_net ) ); ?>
							<?php if ( null !== $row->current_sale_net ) : ?>
								<br/><small><?php esc_html_e( 'Sale:', 'hot-price' ); ?> <?php echo wp_kses_post( wc_price( $row->current_sale_net ) ); ?></small>
							<?php endif; ?>
						</td>
						<td>
							<?php if ( null !== $suggested_net ) : ?>
								<?php echo wp_kses_post( wc_price( (float) $suggested_net ) ); ?>
								<?php if ( null !== $row->suggested_sale_net ) : ?>
									<br/><small><?php esc_html_e( 'Sale', 'hot-price' ); ?></small>
								<?php endif; ?>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td>
							<?php echo wp_kses_post( wc_price( $row->competitor_min_gross ) ); ?>
							<br/><small><?php echo wp_kses_post( wc_price( $row->competitor_min_net ) ); ?></small>
						</td>
						<td><?php echo esc_html( number_format_i18n( $diff_pct, 2 ) ); ?>%</td>
						<td>
							<?php if ( $row->sale_from ) : ?>
								<?php echo esc_html( (string) $row->sale_from ); ?>
								<br/><small><?php echo esc_html( (string) ( $row->sale_to ?? '' ) ); ?></small>
							<?php else : ?>
								—
							<?php endif; ?>
						</td>
						<td><span class="hp-status hp-status-<?php echo esc_attr( $row->status ); ?>"><?php echo esc_html( $row->status ); ?></span></td>
						<td>
							<?php if ( 'pending' === $row->status ) : ?>
								<button type="button" class="button button-primary hp-act-approve" data-id="<?php echo (int) $row->id; ?>"><?php esc_html_e( 'Approve', 'hot-price' ); ?></button>
								<button type="button" class="button hp-act-reject" data-id="<?php echo (int) $row->id; ?>"><?php esc_html_e( 'Reject', 'hot-price' ); ?></button>
							<?php else : ?>
								<small><?php echo esc_html( (string) ( $row->decided_at ?? '' ) ); ?></small>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>

		<p>
			<select name="hot_price_action">
				<option value=""><?php esc_html_e( 'Bulk action…', 'hot-price' ); ?></option>
				<option value="approve"><?php esc_html_e( 'Approve', 'hot-price' ); ?></option>
				<option value="reject"><?php esc_html_e( 'Reject', 'hot-price' ); ?></option>
			</select>
			<?php submit_button( __( 'Apply', 'hot-price' ), 'secondary', '', false ); ?>
		</p>
	</form>

	<?php if ( $total_pages > 1 ) : ?>
		<div class="tablenav">
			<div class="tablenav-pages">
				<?php
				echo wp_kses_post(
					paginate_links(
						[
							'base'      => add_query_arg( 'paged', '%#%' ),
							'format'    => '',
							'total'     => $total_pages,
							'current'   => max( 1, (int) $page ),
							'prev_text' => __( '«', 'hot-price' ),
							'next_text' => __( '»', 'hot-price' ),
						]
					) ?? ''
				);
				?>
			</div>
		</div>
	<?php endif; ?>
</div>
