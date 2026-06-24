<?php
/**
 * PSR-4 autoloader for the HotPrice namespace.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice;

defined( 'ABSPATH' ) || exit;

final class Autoloader {

	private const PREFIX  = 'HotPrice\\';
	private const BASEDIR = __DIR__ . '/';

	public static function register(): void {
		spl_autoload_register( [ self::class, 'load' ] );
	}

	public static function load( string $class ): void {
		if ( ! str_starts_with( $class, self::PREFIX ) ) {
			return;
		}

		$relative = substr( $class, strlen( self::PREFIX ) );
		$file     = self::BASEDIR . str_replace( '\\', '/', $relative ) . '.php';

		if ( is_readable( $file ) ) {
			require_once $file;
		}
	}
}
