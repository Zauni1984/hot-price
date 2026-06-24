<?php
/**
 * Logger with redaction and rotation.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Support;

defined( 'ABSPATH' ) || exit;

final class Logger {

	private static ?Logger $instance = null;

	private const MAX_BYTES = 5 * 1024 * 1024;

	private string $dir = '';

	private string $file = '';

	public static function instance(): Logger {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		$uploads = wp_upload_dir( null, false );
		if ( ! empty( $uploads['basedir'] ) ) {
			$this->dir  = trailingslashit( $uploads['basedir'] ) . 'hot-price-logs';
			$this->file = $this->dir . '/' . self::filename();
		}
	}

	public function ensure_dir(): void {
		if ( '' === $this->dir || is_dir( $this->dir ) ) {
			return;
		}
		wp_mkdir_p( $this->dir );

		$htaccess = $this->dir . '/.htaccess';
		if ( ! file_exists( $htaccess ) ) {
			@file_put_contents( $htaccess, "Order deny,allow\nDeny from all\n" ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, Generic.PHP.NoSilencedErrors.Discouraged
		}

		$index = $this->dir . '/index.html';
		if ( ! file_exists( $index ) ) {
			@file_put_contents( $index, '' ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, Generic.PHP.NoSilencedErrors.Discouraged
		}
	}

	private static function filename(): string {
		$hash = substr( hash_hmac( 'sha256', 'hot-price-log', wp_salt( 'logged_in' ) ), 0, 12 );
		return "hot-price-{$hash}.log";
	}

	public function info( string $message, array $context = [] ): void {
		$this->write( 'INFO', $message, $context );
	}

	public function warning( string $message, array $context = [] ): void {
		$this->write( 'WARNING', $message, $context );
	}

	public function error( string $message, array $context = [] ): void {
		$this->write( 'ERROR', $message, $context );
	}

	private function write( string $level, string $message, array $context ): void {
		if ( '' === $this->file ) {
			return;
		}

		$this->ensure_dir();
		$this->rotate_if_needed();

		$redacted = $this->redact( $context );
		$line     = sprintf(
			"[%s] %s %s %s\n",
			gmdate( 'Y-m-d H:i:s' ),
			$level,
			$message,
			$redacted ? wp_json_encode( $redacted ) : ''
		);

		@file_put_contents( $this->file, $line, FILE_APPEND | LOCK_EX ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_file_put_contents, Generic.PHP.NoSilencedErrors.Discouraged
	}

	private function rotate_if_needed(): void {
		if ( ! is_file( $this->file ) ) {
			return;
		}
		if ( filesize( $this->file ) < self::MAX_BYTES ) {
			return;
		}
		$rotated = $this->file . '.' . gmdate( 'YmdHis' );
		@rename( $this->file, $rotated ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename, Generic.PHP.NoSilencedErrors.Discouraged
	}

	private function redact( array $context ): array {
		$sensitive = [ 'authorization', 'access_token', 'token', 'client_secret', 'cert_id', 'app_id', 'password', 'api_key' ];
		foreach ( $context as $key => $value ) {
			if ( is_string( $key ) && in_array( strtolower( $key ), $sensitive, true ) ) {
				$context[ $key ] = '***redacted***';
			} elseif ( is_array( $value ) ) {
				$context[ $key ] = $this->redact( $value );
			}
		}
		return $context;
	}
}
