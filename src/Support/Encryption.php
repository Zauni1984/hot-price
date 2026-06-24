<?php
/**
 * AES-256-GCM encryption helper for secrets.
 *
 * Key material is derived from WordPress salts so each install has a unique key without
 * forcing the operator to manage another secret. If openssl is unavailable, falls back
 * to plain base64 (with a leading marker) so that calling code still works — but secrets
 * stored that way are NOT secure. The fallback path is logged so operators can react.
 *
 * @package HotPrice
 */

declare(strict_types=1);

namespace HotPrice\Support;

defined( 'ABSPATH' ) || exit;

final class Encryption {

	private const PREFIX_GCM   = 'hpg1:';
	private const PREFIX_PLAIN = 'hpp1:';

	public function encrypt( string $plaintext ): string {
		if ( '' === $plaintext ) {
			return '';
		}

		if ( ! function_exists( 'openssl_encrypt' ) ) {
			Logger::instance()->warning( 'openssl missing; secret stored unencrypted' );
			return self::PREFIX_PLAIN . base64_encode( $plaintext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		$key = $this->key();
		$iv  = random_bytes( 12 );
		$tag = '';

		$ciphertext = openssl_encrypt( $plaintext, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag, '', 16 );
		if ( false === $ciphertext ) {
			Logger::instance()->warning( 'openssl_encrypt failed' );
			return self::PREFIX_PLAIN . base64_encode( $plaintext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		return self::PREFIX_GCM . base64_encode( $iv . $tag . $ciphertext ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
	}

	public function decrypt( string $payload ): string {
		if ( '' === $payload ) {
			return '';
		}

		if ( str_starts_with( $payload, self::PREFIX_PLAIN ) ) {
			$decoded = base64_decode( substr( $payload, strlen( self::PREFIX_PLAIN ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
			return false === $decoded ? '' : $decoded;
		}

		if ( ! str_starts_with( $payload, self::PREFIX_GCM ) ) {
			return '';
		}

		$raw = base64_decode( substr( $payload, strlen( self::PREFIX_GCM ) ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode
		if ( false === $raw || strlen( $raw ) < 28 ) {
			return '';
		}

		$iv         = substr( $raw, 0, 12 );
		$tag        = substr( $raw, 12, 16 );
		$ciphertext = substr( $raw, 28 );

		$plain = openssl_decrypt( $ciphertext, 'aes-256-gcm', $this->key(), OPENSSL_RAW_DATA, $iv, $tag );
		return false === $plain ? '' : $plain;
	}

	private function key(): string {
		$material = wp_salt( 'auth' ) . wp_salt( 'secure_auth' );
		return hash( 'sha256', 'hot-price/' . $material, true );
	}
}
