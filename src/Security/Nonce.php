<?php
/**
 * Nonce helpers.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Security;

defined( 'ABSPATH' ) || exit;

final class Nonce {

	public const ACTION_ADMIN     = 'hot_price/admin';
	public const ACTION_REVIEW    = 'hot_price/review';
	public const ACTION_SCAN      = 'hot_price/scan';
	public const ACTION_TOOLS     = 'hot_price/tools';
	public const ACTION_METABOX   = 'hot_price/metabox';

	public static function field( string $action ): void {
		wp_nonce_field( $action, '_hot_price_nonce' );
	}

	public static function verify_request( string $action ): bool {
		$nonce = isset( $_REQUEST['_hot_price_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_REQUEST['_hot_price_nonce'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return '' !== $nonce && (bool) wp_verify_nonce( $nonce, $action );
	}

	public static function create( string $action ): string {
		return wp_create_nonce( $action );
	}
}
