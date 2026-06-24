<?php
/**
 * Plugin Name:       Hot Price for WooCommerce
 * Plugin URI:        https://github.com/zauni1984/hot-price
 * Description:       Fetches competitor prices (free providers: eBay Browse API), suggests or auto-applies new regular and sale prices with start/end dates. GTIN/EAN/SKU/Title matching, variation-aware, net-price aware.
 * Version:           1.0.0
 * Requires at least: 6.3
 * Requires PHP:      8.1
 * Author:            Hot Price
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       hot-price
 * Domain Path:       /languages
 * WC requires at least: 8.0
 * WC tested up to:   9.4
 *
 * @package HotPrice
 */

defined( 'ABSPATH' ) || exit;

if ( defined( 'HOT_PRICE_VERSION' ) ) {
	return;
}

define( 'HOT_PRICE_VERSION', '1.0.0' );
define( 'HOT_PRICE_FILE', __FILE__ );
define( 'HOT_PRICE_PATH', plugin_dir_path( __FILE__ ) );
define( 'HOT_PRICE_URL', plugin_dir_url( __FILE__ ) );
define( 'HOT_PRICE_BASENAME', plugin_basename( __FILE__ ) );
define( 'HOT_PRICE_DB_VERSION', '1.0.0' );

if ( version_compare( PHP_VERSION, '8.1', '<' ) ) {
	add_action(
		'admin_notices',
		static function (): void {
			echo '<div class="notice notice-error"><p>';
			echo esc_html__( 'Hot Price for WooCommerce requires PHP 8.1 or higher.', 'hot-price' );
			echo '</p></div>';
		}
	);
	return;
}

require_once HOT_PRICE_PATH . 'src/Autoloader.php';
\HotPrice\Autoloader::register();

add_action(
	'before_woocommerce_init',
	static function (): void {
		if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	static function (): void {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				static function (): void {
					echo '<div class="notice notice-error"><p>';
					echo esc_html__( 'Hot Price for WooCommerce requires WooCommerce to be active.', 'hot-price' );
					echo '</p></div>';
				}
			);
			return;
		}

		\HotPrice\Plugin::instance()->boot();
	},
	20
);

register_activation_hook( __FILE__, [ \HotPrice\Plugin::class, 'activate' ] );
register_deactivation_hook( __FILE__, [ \HotPrice\Plugin::class, 'deactivate' ] );
