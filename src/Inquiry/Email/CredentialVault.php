<?php
/**
 * SMTP 凭据加密。
 *
 * 密钥来自站点 wp-config.php 的 AUTH_KEY / SECURE_AUTH_KEY；
 * 数据库泄露时密文不可直接使用，后台读取接口也从不返回明文。
 *
 * @package GMProductCore
 */

namespace GMProductCore\Inquiry\Email;

defined( 'ABSPATH' ) || exit;

/**
 * 对称加密工具。
 */
final class CredentialVault {

	/**
	 * 加密前缀，便于识别格式与未来升级。
	 */
	private const PREFIX = 'gm1:';

	/**
	 * 加密。
	 *
	 * @param string $plain 明文。
	 */
	public static function encrypt( string $plain ): string {
		if ( '' === $plain ) {
			return '';
		}

		$key = self::key();

		if ( function_exists( 'sodium_crypto_secretbox' ) ) {
			$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$cipher = sodium_crypto_secretbox( $plain, $nonce, $key );

			return self::PREFIX . 's1:' . base64_encode( $nonce . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
		}

		if ( function_exists( 'openssl_encrypt' ) ) {
			$iv     = random_bytes( 12 );
			$tag    = '';
			$cipher = openssl_encrypt( $plain, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );

			if ( false !== $cipher ) {
				return self::PREFIX . 'o1:' . base64_encode( $iv . $tag . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			}
		}

		// 极端降级：不静默丢密码，但用非常弱的方式保存会误导用户，所以这里直接拒绝。
		return '';
	}

	/**
	 * 解密。
	 *
	 * @param string $stored 密文。
	 */
	public static function decrypt( string $stored ): string {
		if ( '' === $stored ) {
			return '';
		}

		if ( ! str_starts_with( $stored, self::PREFIX ) ) {
			return '';
		}

		$payload = substr( $stored, strlen( self::PREFIX ) );
		$key     = self::key();

		if ( str_starts_with( $payload, 's1:' ) ) {
			$raw = base64_decode( substr( $payload, 3 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

			if ( false === $raw || strlen( $raw ) <= SODIUM_CRYPTO_SECRETBOX_NONCEBYTES || ! function_exists( 'sodium_crypto_secretbox_open' ) ) {
				return '';
			}

			$nonce  = substr( $raw, 0, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$cipher = substr( $raw, SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
			$plain  = sodium_crypto_secretbox_open( $cipher, $nonce, $key );

			return false !== $plain ? $plain : '';
		}

		if ( str_starts_with( $payload, 'o1:' ) ) {
			$raw = base64_decode( substr( $payload, 3 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

			if ( false === $raw || strlen( $raw ) < 29 ) {
				return '';
			}

			$iv     = substr( $raw, 0, 12 );
			$tag    = substr( $raw, 12, 16 );
			$cipher = substr( $raw, 28 );
			$plain  = openssl_decrypt( $cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );

			return false !== $plain ? $plain : '';
		}

		return '';
	}

	/**
	 * 是否已配置加密能力。
	 */
	public static function available(): bool {
		return function_exists( 'sodium_crypto_secretbox' ) || function_exists( 'openssl_encrypt' );
	}

	/**
	 * 32 字节密钥。
	 */
	private static function key(): string {
		$salt = ( defined( 'AUTH_KEY' ) ? AUTH_KEY : '' ) . ( defined( 'SECURE_AUTH_KEY' ) ? SECURE_AUTH_KEY : '' ) . ( defined( 'NONCE_KEY' ) ? NONCE_KEY : '' ) . 'gm-inquiry-email';

		return hash( 'sha256', $salt, true );
	}
}
