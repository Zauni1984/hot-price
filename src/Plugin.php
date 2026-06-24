<?php
/**
 * Main plugin bootstrap.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice;

use HotPrice\Admin\Menu;
use HotPrice\Admin\ProductMetabox;
use HotPrice\Admin\Settings;
use HotPrice\Data\Migrator;
use HotPrice\Pricing\Engine;
use HotPrice\Providers\EbayBrowseProvider;
use HotPrice\Providers\ProviderRegistry;
use HotPrice\Queue\Scheduler;
use HotPrice\REST\Controller as RestController;
use HotPrice\Security\Capabilities;
use HotPrice\Support\Container;

defined( 'ABSPATH' ) || exit;

final class Plugin {

	private static ?Plugin $instance = null;

	private Container $container;

	private bool $booted = false;

	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$this->container = new Container();
	}

	public function container(): Container {
		return $this->container;
	}

	public function boot(): void {
		if ( $this->booted ) {
			return;
		}
		$this->booted = true;

		load_plugin_textdomain( 'hot-price', false, dirname( HOT_PRICE_BASENAME ) . '/languages' );

		( new Migrator() )->maybe_upgrade();

		$registry = new ProviderRegistry();
		$registry->register( new EbayBrowseProvider() );
		$registry = apply_filters( 'hot_price/providers', $registry );
		$this->container->set( ProviderRegistry::class, $registry );

		$engine = new Engine( $registry );
		$this->container->set( Engine::class, $engine );

		$scheduler = new Scheduler( $engine );
		$scheduler->hook();
		$this->container->set( Scheduler::class, $scheduler );

		( new RestController( $engine ) )->hook();

		if ( is_admin() ) {
			( new Menu() )->hook();
			( new Settings() )->hook();
			( new ProductMetabox() )->hook();
		}
	}

	public static function activate(): void {
		( new Migrator() )->install();
		( new Capabilities() )->grant_defaults();
		( new Scheduler( new Engine( new ProviderRegistry() ) ) )->schedule_default();
		if ( ! get_option( 'hot_price_settings' ) ) {
			update_option( 'hot_price_settings', self::default_settings(), false );
		}
	}

	public static function deactivate(): void {
		( new Scheduler( new Engine( new ProviderRegistry() ) ) )->unschedule_all();
	}

	public static function default_settings(): array {
		return [
			'general'   => [
				'mode'             => 'suggest',
				'hybrid_threshold' => 15.0,
				'allow_regular'    => false,
				'sale_duration'    => 7,
			],
			'strategy'  => [
				'key'              => 'undercut_by_percent',
				'undercut_percent' => 5.0,
				'min_margin_pct'   => 10.0,
				'cost_meta_key'    => '_wc_cog_cost',
				'floor_absolute'   => 0.0,
				'rounding'         => 'none',
			],
			'matching'  => [
				'gtin_meta_keys'  => [ '_gtin', '_global_unique_id', '_ean', '_barcode' ],
				'brand_meta_key'  => '_brand',
				'min_score'       => 70,
				'title_threshold' => 55,
				'use_sku'         => true,
			],
			'provider'  => [
				'ebay' => [
					'app_id'           => '',
					'cert_id'          => '',
					'marketplace'      => 'EBAY_DE',
					'condition_ids'    => [ 1000, 1500, 2000, 2500, 3000 ],
					'competitor_gross' => true,
					'include_shipping' => true,
					'cache_ttl'        => 6 * HOUR_IN_SECONDS,
				],
			],
			'schedule'  => [
				'frequency'  => 'hourly',
				'batch_size' => 25,
			],
			'security'  => [
				'log_retention_days'        => 30,
				'delete_data_on_uninstall'  => false,
				'roles'                     => [ 'administrator', 'shop_manager' ],
			],
		];
	}

	public static function get_setting( string $group, string $key, mixed $default = null ): mixed {
		$settings = get_option( 'hot_price_settings', self::default_settings() );
		if ( ! is_array( $settings ) ) {
			return $default;
		}
		return $settings[ $group ][ $key ] ?? $default;
	}
}
