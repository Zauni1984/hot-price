<?php
/**
 * Settings page (Settings API + tabbed UI).
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Admin;

use HotPrice\Plugin;
use HotPrice\Providers\EbayBrowseProvider;
use HotPrice\Queue\Scheduler;
use HotPrice\Security\Capabilities;
use HotPrice\Security\Nonce;
use HotPrice\Security\Sanitizer;

defined( 'ABSPATH' ) || exit;

final class Settings {

	public const OPTION_KEY = 'hot_price_settings';
	public const PAGE_SLUG  = 'hot-price-settings';

	public function hook(): void {
		add_action( 'admin_init', [ $this, 'register' ] );
		add_action( 'admin_post_hot_price_save_settings', [ $this, 'save' ] );
		add_action( 'admin_post_hot_price_save_ebay_creds', [ $this, 'save_ebay_creds' ] );
	}

	public function register(): void {
		register_setting(
			'hot_price_settings_group',
			self::OPTION_KEY,
			[
				'type'              => 'array',
				'sanitize_callback' => [ $this, 'sanitize' ],
				'default'           => Plugin::default_settings(),
			]
		);
	}

	public function render(): void {
		$active_tab = isset( $_GET['tab'] ) ? Sanitizer::key( wp_unslash( $_GET['tab'] ) ) : 'general'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$valid      = [ 'general', 'strategy', 'matching', 'provider_ebay', 'schedule', 'security' ];
		if ( ! in_array( $active_tab, $valid, true ) ) {
			$active_tab = 'general';
		}

		$settings = get_option( self::OPTION_KEY, Plugin::default_settings() );
		if ( ! is_array( $settings ) ) {
			$settings = Plugin::default_settings();
		}

		$ebay_provider = new EbayBrowseProvider();
		$ebay_creds    = $ebay_provider->credentials();

		require HOT_PRICE_PATH . 'templates/admin/settings.php';
	}

	public function save(): void {
		if ( ! Capabilities::user_can_manage() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		check_admin_referer( Nonce::ACTION_ADMIN, '_hot_price_nonce' );

		$input = isset( $_POST['hot_price'] ) && is_array( $_POST['hot_price'] ) ? wp_unslash( $_POST['hot_price'] ) : []; // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash, WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$clean = $this->sanitize( $input );

		update_option( self::OPTION_KEY, $clean, false );

		( new Scheduler( \HotPrice\Plugin::instance()->container()->get( \HotPrice\Pricing\Engine::class ) ?? new \HotPrice\Pricing\Engine( new \HotPrice\Providers\ProviderRegistry() ) ) )->reschedule_from_settings();

		wp_safe_redirect( add_query_arg(
			[
				'page'    => self::PAGE_SLUG,
				'tab'     => Sanitizer::key( $_POST['active_tab'] ?? 'general' ), // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.MissingUnslash
				'updated' => '1',
			],
			admin_url( 'admin.php' )
		) );
		exit;
	}

	public function save_ebay_creds(): void {
		if ( ! Capabilities::user_can_manage() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		check_admin_referer( Nonce::ACTION_ADMIN, '_hot_price_nonce' );

		$app_id  = isset( $_POST['app_id'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['app_id'] ) ) : '';
		$cert_id = isset( $_POST['cert_id'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['cert_id'] ) ) : '';

		if ( '' !== $app_id && '' !== $cert_id ) {
			( new EbayBrowseProvider() )->update_credentials( $app_id, $cert_id );
			delete_option( 'hot_price_ebay_token' );
		}

		wp_safe_redirect( add_query_arg(
			[
				'page'         => self::PAGE_SLUG,
				'tab'          => 'provider_ebay',
				'creds_saved'  => '1',
			],
			admin_url( 'admin.php' )
		) );
		exit;
	}

	public function sanitize( mixed $input ): array {
		$input = is_array( $input ) ? $input : [];

		$general = $input['general'] ?? [];
		$general = [
			'mode'             => Sanitizer::mode( $general['mode'] ?? 'suggest' ),
			'hybrid_threshold' => Sanitizer::decimal( $general['hybrid_threshold'] ?? 15, 2 ),
			'allow_regular'    => Sanitizer::bool( $general['allow_regular'] ?? false ),
			'sale_duration'    => Sanitizer::int_min( $general['sale_duration'] ?? 7, 1 ),
		];

		$strategy = $input['strategy'] ?? [];
		$strategy = [
			'key'              => Sanitizer::strategy_key( $strategy['key'] ?? 'undercut_by_percent' ),
			'undercut_percent' => Sanitizer::percent( $strategy['undercut_percent'] ?? 5 ),
			'min_margin_pct'   => Sanitizer::percent( $strategy['min_margin_pct'] ?? 10 ),
			'cost_meta_key'    => Sanitizer::meta_key( $strategy['cost_meta_key'] ?? '_wc_cog_cost' ),
			'floor_absolute'   => Sanitizer::decimal( $strategy['floor_absolute'] ?? 0, 2 ),
			'rounding'         => Sanitizer::rounding( $strategy['rounding'] ?? 'none' ),
		];

		$matching = $input['matching'] ?? [];
		$matching = [
			'gtin_meta_keys'  => Sanitizer::meta_key_list( $matching['gtin_meta_keys'] ?? [] ),
			'brand_meta_key'  => Sanitizer::meta_key( $matching['brand_meta_key'] ?? '_brand' ),
			'min_score'       => min( 100, Sanitizer::int_min( $matching['min_score'] ?? 70, 0 ) ),
			'title_threshold' => min( 100, Sanitizer::int_min( $matching['title_threshold'] ?? 55, 0 ) ),
			'use_sku'         => Sanitizer::bool( $matching['use_sku'] ?? true ),
		];

		$ebay = $input['provider']['ebay'] ?? [];
		$ebay = [
			'app_id'           => '', // stored separately encrypted
			'cert_id'          => '', // stored separately encrypted
			'marketplace'      => Sanitizer::marketplace_id( $ebay['marketplace'] ?? 'EBAY_DE' ),
			'condition_ids'    => array_values( array_filter( array_map( 'absint', (array) ( $ebay['condition_ids'] ?? [ 1000 ] ) ) ) ),
			'competitor_gross' => Sanitizer::bool( $ebay['competitor_gross'] ?? true ),
			'include_shipping' => Sanitizer::bool( $ebay['include_shipping'] ?? true ),
			'cache_ttl'        => Sanitizer::int_min( $ebay['cache_ttl'] ?? ( 6 * HOUR_IN_SECONDS ), 60 ),
		];

		$schedule = $input['schedule'] ?? [];
		$schedule = [
			'frequency'  => Sanitizer::frequency( $schedule['frequency'] ?? 'hourly' ),
			'batch_size' => min( 500, Sanitizer::int_min( $schedule['batch_size'] ?? 25, 1 ) ),
		];

		$security = $input['security'] ?? [];
		$security = [
			'log_retention_days'       => min( 3650, Sanitizer::int_min( $security['log_retention_days'] ?? 30, 1 ) ),
			'delete_data_on_uninstall' => Sanitizer::bool( $security['delete_data_on_uninstall'] ?? false ),
			'roles'                    => array_values( array_filter( array_map( 'sanitize_key', (array) ( $security['roles'] ?? [ 'administrator', 'shop_manager' ] ) ) ) ),
		];

		return [
			'general'  => $general,
			'strategy' => $strategy,
			'matching' => $matching,
			'provider' => [ 'ebay' => $ebay ],
			'schedule' => $schedule,
			'security' => $security,
		];
	}
}
