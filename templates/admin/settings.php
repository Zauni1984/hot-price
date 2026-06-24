<?php
/**
 * Settings tabbed UI.
 *
 * @var string $active_tab
 * @var array  $settings
 * @var array  $ebay_creds
 *
 * @package HotPrice
 */

use HotPrice\Admin\Menu;
use HotPrice\Security\Nonce;

defined( 'ABSPATH' ) || exit;

$tabs = [
	'general'       => __( 'General', 'hot-price' ),
	'strategy'      => __( 'Strategy', 'hot-price' ),
	'matching'      => __( 'Matching', 'hot-price' ),
	'provider_ebay' => __( 'Provider: eBay', 'hot-price' ),
	'schedule'      => __( 'Schedule', 'hot-price' ),
	'security'      => __( 'Security & Privacy', 'hot-price' ),
];
?>
<div class="wrap hot-price-wrap">
	<h1><?php esc_html_e( 'Hot Price — Settings', 'hot-price' ); ?></h1>

	<?php if ( isset( $_GET['updated'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'Settings saved.', 'hot-price' ); ?></p></div>
	<?php endif; ?>
	<?php if ( isset( $_GET['creds_saved'] ) ) : // phpcs:ignore WordPress.Security.NonceVerification.Recommended ?>
		<div class="notice notice-success is-dismissible"><p><?php esc_html_e( 'eBay credentials saved.', 'hot-price' ); ?></p></div>
	<?php endif; ?>

	<h2 class="nav-tab-wrapper">
		<?php foreach ( $tabs as $slug => $label ) : ?>
			<a href="<?php echo esc_url( admin_url( 'admin.php?page=' . Menu::SLUG_SETTINGS . '&tab=' . $slug ) ); ?>"
				class="nav-tab <?php echo $active_tab === $slug ? 'nav-tab-active' : ''; ?>">
				<?php echo esc_html( $label ); ?>
			</a>
		<?php endforeach; ?>
	</h2>

	<?php if ( 'provider_ebay' === $active_tab ) : ?>
		<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post" autocomplete="off">
			<input type="hidden" name="action" value="hot_price_save_ebay_creds" />
			<?php Nonce::field( Nonce::ACTION_ADMIN ); ?>
			<h2><?php esc_html_e( 'API credentials', 'hot-price' ); ?></h2>
			<p class="description"><?php esc_html_e( 'Credentials are stored encrypted (AES-256-GCM) using WordPress salts.', 'hot-price' ); ?></p>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hp_app_id"><?php esc_html_e( 'App ID (Client ID)', 'hot-price' ); ?></label></th>
					<td><input type="text" id="hp_app_id" name="app_id" value="<?php echo esc_attr( (string) $ebay_creds['app_id'] ); ?>" class="regular-text" autocomplete="off" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_cert_id"><?php esc_html_e( 'Cert ID (Client Secret)', 'hot-price' ); ?></label></th>
					<td><input type="password" id="hp_cert_id" name="cert_id" value="<?php echo esc_attr( (string) $ebay_creds['cert_id'] ); ?>" class="regular-text" autocomplete="off" /></td>
				</tr>
			</table>
			<?php submit_button( __( 'Save credentials', 'hot-price' ) ); ?>
		</form>
		<p>
			<button type="button" class="button" id="hp-test-ebay"><?php esc_html_e( 'Test connection', 'hot-price' ); ?></button>
			<span id="hp-test-ebay-result"></span>
		</p>
	<?php endif; ?>

	<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
		<input type="hidden" name="action" value="hot_price_save_settings" />
		<input type="hidden" name="active_tab" value="<?php echo esc_attr( $active_tab ); ?>" />
		<?php Nonce::field( Nonce::ACTION_ADMIN ); ?>

		<?php if ( 'general' === $active_tab ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Mode', 'hot-price' ); ?></th>
					<td>
						<?php
						$mode = (string) ( $settings['general']['mode'] ?? 'suggest' );
						foreach ( [ 'suggest' => __( 'Suggestions (review queue)', 'hot-price' ), 'auto' => __( 'Automatic', 'hot-price' ), 'hybrid' => __( 'Hybrid (auto up to threshold)', 'hot-price' ) ] as $value => $label ) :
							?>
							<label style="display:block">
								<input type="radio" name="hot_price[general][mode]" value="<?php echo esc_attr( $value ); ?>" <?php checked( $mode, $value ); ?> />
								<?php echo esc_html( $label ); ?>
							</label>
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_hybrid_threshold"><?php esc_html_e( 'Hybrid threshold (%)', 'hot-price' ); ?></label></th>
					<td><input type="number" step="0.01" min="0" max="100" id="hp_hybrid_threshold" name="hot_price[general][hybrid_threshold]" value="<?php echo esc_attr( (string) ( $settings['general']['hybrid_threshold'] ?? 15 ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Allow changing the regular price', 'hot-price' ); ?></th>
					<td><label><input type="checkbox" name="hot_price[general][allow_regular]" value="1" <?php checked( ! empty( $settings['general']['allow_regular'] ) ); ?> /> <?php esc_html_e( 'When disabled, the plugin only creates sale prices.', 'hot-price' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_sale_duration"><?php esc_html_e( 'Sale duration (days)', 'hot-price' ); ?></label></th>
					<td><input type="number" min="1" max="365" id="hp_sale_duration" name="hot_price[general][sale_duration]" value="<?php echo esc_attr( (string) ( $settings['general']['sale_duration'] ?? 7 ) ); ?>" /></td>
				</tr>
			</table>
		<?php endif; ?>

		<?php if ( 'strategy' === $active_tab ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Strategy', 'hot-price' ); ?></th>
					<td>
						<select name="hot_price[strategy][key]">
							<?php
							$current = (string) ( $settings['strategy']['key'] ?? 'undercut_by_percent' );
							foreach ( [ 'undercut_by_percent' => __( 'Undercut by percent', 'hot-price' ), 'match_lowest' => __( 'Match lowest', 'hot-price' ), 'premium_above' => __( 'Stay above lowest', 'hot-price' ) ] as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $current, $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_undercut_percent"><?php esc_html_e( 'Undercut / premium percent', 'hot-price' ); ?></label></th>
					<td><input type="number" step="0.01" min="0" max="100" id="hp_undercut_percent" name="hot_price[strategy][undercut_percent]" value="<?php echo esc_attr( (string) ( $settings['strategy']['undercut_percent'] ?? 5 ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_min_margin"><?php esc_html_e( 'Minimum margin (%)', 'hot-price' ); ?></label></th>
					<td><input type="number" step="0.01" min="0" max="100" id="hp_min_margin" name="hot_price[strategy][min_margin_pct]" value="<?php echo esc_attr( (string) ( $settings['strategy']['min_margin_pct'] ?? 10 ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_cost_meta_key"><?php esc_html_e( 'Cost meta key', 'hot-price' ); ?></label></th>
					<td>
						<input type="text" id="hp_cost_meta_key" name="hot_price[strategy][cost_meta_key]" value="<?php echo esc_attr( (string) ( $settings['strategy']['cost_meta_key'] ?? '_wc_cog_cost' ) ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Product meta key that holds the net cost (used for the floor).', 'hot-price' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_floor_absolute"><?php esc_html_e( 'Absolute floor (net)', 'hot-price' ); ?></label></th>
					<td><input type="number" step="0.01" min="0" id="hp_floor_absolute" name="hot_price[strategy][floor_absolute]" value="<?php echo esc_attr( (string) ( $settings['strategy']['floor_absolute'] ?? 0 ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Rounding', 'hot-price' ); ?></th>
					<td>
						<select name="hot_price[strategy][rounding]">
							<?php
							$rounding = (string) ( $settings['strategy']['rounding'] ?? 'none' );
							foreach ( [ 'none' => __( 'None', 'hot-price' ), 'psych_95' => __( '.95 endings', 'hot-price' ), 'psych_99' => __( '.99 endings', 'hot-price' ), 'nearest_int' => __( 'Nearest integer', 'hot-price' ) ] as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $rounding, $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
			</table>
		<?php endif; ?>

		<?php if ( 'matching' === $active_tab ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hp_gtin_keys"><?php esc_html_e( 'GTIN meta keys (in priority order)', 'hot-price' ); ?></label></th>
					<td>
						<input type="text" id="hp_gtin_keys" name="hot_price[matching][gtin_meta_keys]" class="regular-text" value="<?php echo esc_attr( implode( ', ', (array) ( $settings['matching']['gtin_meta_keys'] ?? [] ) ) ); ?>" />
						<p class="description"><?php esc_html_e( 'Comma-separated. Example: _gtin, _global_unique_id, _ean, _barcode', 'hot-price' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_brand_meta"><?php esc_html_e( 'Brand meta key', 'hot-price' ); ?></label></th>
					<td><input type="text" id="hp_brand_meta" name="hot_price[matching][brand_meta_key]" class="regular-text" value="<?php echo esc_attr( (string) ( $settings['matching']['brand_meta_key'] ?? '_brand' ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_min_score"><?php esc_html_e( 'Minimum match score', 'hot-price' ); ?></label></th>
					<td><input type="number" min="0" max="100" id="hp_min_score" name="hot_price[matching][min_score]" value="<?php echo esc_attr( (string) ( $settings['matching']['min_score'] ?? 70 ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Use SKU for matching', 'hot-price' ); ?></th>
					<td><label><input type="checkbox" name="hot_price[matching][use_sku]" value="1" <?php checked( ! empty( $settings['matching']['use_sku'] ) ); ?> /></label></td>
				</tr>
			</table>
		<?php endif; ?>

		<?php if ( 'provider_ebay' === $active_tab ) : ?>
			<h2><?php esc_html_e( 'Provider behaviour', 'hot-price' ); ?></h2>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hp_marketplace"><?php esc_html_e( 'Marketplace', 'hot-price' ); ?></label></th>
					<td>
						<select id="hp_marketplace" name="hot_price[provider][ebay][marketplace]">
							<?php
							$marketplace = (string) ( $settings['provider']['ebay']['marketplace'] ?? 'EBAY_DE' );
							foreach ( [ 'EBAY_DE', 'EBAY_AT', 'EBAY_CH', 'EBAY_GB', 'EBAY_US', 'EBAY_FR', 'EBAY_IT', 'EBAY_ES', 'EBAY_NL' ] as $marketplace_id ) :
								?>
								<option value="<?php echo esc_attr( $marketplace_id ); ?>" <?php selected( $marketplace, $marketplace_id ); ?>><?php echo esc_html( $marketplace_id ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_conditions"><?php esc_html_e( 'Condition IDs', 'hot-price' ); ?></label></th>
					<td>
						<input type="text" id="hp_conditions" name="hot_price[provider][ebay][condition_ids]" value="<?php echo esc_attr( implode( ',', (array) ( $settings['provider']['ebay']['condition_ids'] ?? [ 1000 ] ) ) ); ?>" class="regular-text" />
						<p class="description"><?php esc_html_e( 'Comma-separated. 1000=New, 1500=NewOther, 2000=Refurbished, 3000=Used, etc.', 'hot-price' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Competitor price is gross (B2C)', 'hot-price' ); ?></th>
					<td><label><input type="checkbox" name="hot_price[provider][ebay][competitor_gross]" value="1" <?php checked( ! empty( $settings['provider']['ebay']['competitor_gross'] ) ); ?> /> <?php esc_html_e( 'Engine converts to net using WC tax rates per product class.', 'hot-price' ); ?></label></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Include shipping in comparison', 'hot-price' ); ?></th>
					<td><label><input type="checkbox" name="hot_price[provider][ebay][include_shipping]" value="1" <?php checked( ! empty( $settings['provider']['ebay']['include_shipping'] ) ); ?> /></label></td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_cache_ttl"><?php esc_html_e( 'Cache TTL (seconds)', 'hot-price' ); ?></label></th>
					<td><input type="number" min="60" id="hp_cache_ttl" name="hot_price[provider][ebay][cache_ttl]" value="<?php echo esc_attr( (string) ( $settings['provider']['ebay']['cache_ttl'] ?? ( 6 * HOUR_IN_SECONDS ) ) ); ?>" /></td>
				</tr>
			</table>
		<?php endif; ?>

		<?php if ( 'schedule' === $active_tab ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Frequency', 'hot-price' ); ?></th>
					<td>
						<select name="hot_price[schedule][frequency]">
							<?php
							$frequency = (string) ( $settings['schedule']['frequency'] ?? 'hourly' );
							foreach ( [ 'hourly' => __( 'Hourly', 'hot-price' ), 'twicedaily' => __( 'Twice daily', 'hot-price' ), 'daily' => __( 'Daily', 'hot-price' ), 'weekly' => __( 'Weekly', 'hot-price' ) ] as $value => $label ) :
								?>
								<option value="<?php echo esc_attr( $value ); ?>" <?php selected( $frequency, $value ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="hp_batch_size"><?php esc_html_e( 'Batch size per dispatch', 'hot-price' ); ?></label></th>
					<td><input type="number" min="1" max="500" id="hp_batch_size" name="hot_price[schedule][batch_size]" value="<?php echo esc_attr( (string) ( $settings['schedule']['batch_size'] ?? 25 ) ); ?>" /></td>
				</tr>
			</table>
		<?php endif; ?>

		<?php if ( 'security' === $active_tab ) : ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><label for="hp_log_retention"><?php esc_html_e( 'Log retention (days)', 'hot-price' ); ?></label></th>
					<td><input type="number" min="1" max="3650" id="hp_log_retention" name="hot_price[security][log_retention_days]" value="<?php echo esc_attr( (string) ( $settings['security']['log_retention_days'] ?? 30 ) ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Delete all plugin data on uninstall', 'hot-price' ); ?></th>
					<td><label><input type="checkbox" name="hot_price[security][delete_data_on_uninstall]" value="1" <?php checked( ! empty( $settings['security']['delete_data_on_uninstall'] ) ); ?> /> <?php esc_html_e( 'Irreversible. Off by default.', 'hot-price' ); ?></label></td>
				</tr>
			</table>
		<?php endif; ?>

		<?php submit_button( __( 'Save settings', 'hot-price' ) ); ?>
	</form>
</div>
