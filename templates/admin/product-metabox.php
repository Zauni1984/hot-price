<?php
/**
 * Product edit screen metabox template.
 *
 * @var \WP_Post $post
 * @var bool $exclude
 * @var array $override
 * @var array $snapshots
 *
 * @package HotPrice
 */

use HotPrice\Security\Nonce;

defined( 'ABSPATH' ) || exit;

wp_nonce_field( Nonce::ACTION_METABOX, '_hot_price_metabox_nonce' );
?>
<p>
	<label>
		<input type="checkbox" name="hot_price_exclude" value="1" <?php checked( ! empty( $exclude ) ); ?> />
		<?php esc_html_e( 'Exclude from Hot Price', 'hot-price' ); ?>
	</label>
</p>
<p>
	<label><?php esc_html_e( 'Override undercut %', 'hot-price' ); ?><br/>
		<input type="number" step="0.01" min="0" max="100" name="hot_price_override_undercut" value="<?php echo esc_attr( (string) ( $override['undercut'] ?? '' ) ); ?>" class="widefat" />
	</label>
</p>
<p>
	<label><?php esc_html_e( 'Override floor (net)', 'hot-price' ); ?><br/>
		<input type="number" step="0.01" min="0" name="hot_price_override_floor" value="<?php echo esc_attr( (string) ( $override['floor'] ?? '' ) ); ?>" class="widefat" />
	</label>
</p>
<p>
	<button type="button" class="button" id="hp-scan-now" data-product="<?php echo (int) $post->ID; ?>"><?php esc_html_e( 'Scan now', 'hot-price' ); ?></button>
	<span id="hp-scan-now-result"></span>
</p>
<?php if ( ! empty( $snapshots ) ) : ?>
	<h4><?php esc_html_e( 'Latest snapshots', 'hot-price' ); ?></h4>
	<ul style="margin:0 0 0 1em;list-style:disc;">
		<?php foreach ( $snapshots as $snapshot ) : ?>
			<li>
				<?php echo wp_kses_post( wc_price( $snapshot->price_gross ) ); ?>
				<small>(<?php echo esc_html( $snapshot->match_type ); ?> @ <?php echo (int) $snapshot->match_score; ?>)</small>
				<?php if ( $snapshot->url ) : ?>
					<a href="<?php echo esc_url( $snapshot->url ); ?>" target="_blank" rel="noopener noreferrer">↗</a>
				<?php endif; ?>
			</li>
		<?php endforeach; ?>
	</ul>
<?php endif; ?>
