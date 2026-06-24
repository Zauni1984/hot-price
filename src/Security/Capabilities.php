<?php
/**
 * Custom capabilities for Hot Price.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Security;

defined( 'ABSPATH' ) || exit;

final class Capabilities {

	public const MANAGE = 'hot_price_manage';
	public const REVIEW = 'hot_price_review';

	public function grant_defaults(): void {
		$roles = [ 'administrator', 'shop_manager' ];

		foreach ( $roles as $role_name ) {
			$role = get_role( $role_name );
			if ( ! $role ) {
				continue;
			}
			$role->add_cap( self::MANAGE );
			$role->add_cap( self::REVIEW );
		}
	}

	public static function user_can_manage(): bool {
		return current_user_can( self::MANAGE );
	}

	public static function user_can_review(): bool {
		return current_user_can( self::REVIEW );
	}
}
