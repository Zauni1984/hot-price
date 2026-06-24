<?php
/**
 * Admin menu registration and page routing.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Admin;

use HotPrice\Security\Capabilities;
use HotPrice\Security\Nonce;

defined( 'ABSPATH' ) || exit;

final class Menu {

	public const SLUG_DASHBOARD   = 'hot-price';
	public const SLUG_SUGGESTIONS = 'hot-price-suggestions';
	public const SLUG_SETTINGS    = 'hot-price-settings';
	public const SLUG_LOGS        = 'hot-price-logs';
	public const SLUG_TOOLS       = 'hot-price-tools';

	public function hook(): void {
		add_action( 'admin_menu', [ $this, 'register' ] );
		add_action( 'admin_enqueue_scripts', [ $this, 'enqueue' ] );
	}

	public function register(): void {
		add_menu_page(
			__( 'Hot Price', 'hot-price' ),
			__( 'Hot Price', 'hot-price' ),
			Capabilities::REVIEW,
			self::SLUG_DASHBOARD,
			[ $this, 'render_dashboard' ],
			'dashicons-tag',
			58
		);

		add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Dashboard', 'hot-price' ),
			__( 'Dashboard', 'hot-price' ),
			Capabilities::REVIEW,
			self::SLUG_DASHBOARD,
			[ $this, 'render_dashboard' ]
		);

		add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Suggestions', 'hot-price' ),
			__( 'Suggestions', 'hot-price' ),
			Capabilities::REVIEW,
			self::SLUG_SUGGESTIONS,
			[ $this, 'render_suggestions' ]
		);

		add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Settings', 'hot-price' ),
			__( 'Settings', 'hot-price' ),
			Capabilities::MANAGE,
			self::SLUG_SETTINGS,
			[ $this, 'render_settings' ]
		);

		add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Logs', 'hot-price' ),
			__( 'Logs', 'hot-price' ),
			Capabilities::MANAGE,
			self::SLUG_LOGS,
			[ $this, 'render_logs' ]
		);

		add_submenu_page(
			self::SLUG_DASHBOARD,
			__( 'Tools', 'hot-price' ),
			__( 'Tools', 'hot-price' ),
			Capabilities::MANAGE,
			self::SLUG_TOOLS,
			[ $this, 'render_tools' ]
		);
	}

	public function enqueue( string $hook ): void {
		if ( ! str_contains( (string) $hook, 'hot-price' ) ) {
			return;
		}

		wp_enqueue_style(
			'hot-price-admin',
			HOT_PRICE_URL . 'assets/css/admin.css',
			[],
			HOT_PRICE_VERSION
		);

		wp_enqueue_script(
			'hot-price-admin',
			HOT_PRICE_URL . 'assets/js/admin.js',
			[ 'wp-i18n', 'wp-api-fetch' ],
			HOT_PRICE_VERSION,
			true
		);

		wp_localize_script(
			'hot-price-admin',
			'HotPriceAdmin',
			[
				'restBase' => esc_url_raw( rest_url( 'hot-price/v1' ) ),
				'nonce'    => Nonce::create( 'wp_rest' ),
				'currency' => get_woocommerce_currency_symbol(),
				'i18n'     => [
					'confirmReject'   => __( 'Reject this suggestion?', 'hot-price' ),
					'confirmApprove'  => __( 'Apply this suggestion to the product price?', 'hot-price' ),
					'confirmRollback' => __( 'Roll back all applied price changes within the selected window?', 'hot-price' ),
					'genericError'    => __( 'Request failed.', 'hot-price' ),
				],
			]
		);
	}

	public function render_dashboard(): void {
		if ( ! Capabilities::user_can_review() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		( new Dashboard() )->render();
	}

	public function render_suggestions(): void {
		if ( ! Capabilities::user_can_review() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		( new Suggestions() )->render();
	}

	public function render_settings(): void {
		if ( ! Capabilities::user_can_manage() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		( new Settings() )->render();
	}

	public function render_logs(): void {
		if ( ! Capabilities::user_can_manage() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		( new Logs() )->render();
	}

	public function render_tools(): void {
		if ( ! Capabilities::user_can_manage() ) {
			wp_die( esc_html__( 'Insufficient capability.', 'hot-price' ) );
		}
		( new Tools() )->render();
	}
}
