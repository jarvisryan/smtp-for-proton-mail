<?php
/**
 * Encryption for SMTP tokens stored in the WordPress options table.
 *
 * @package SMTP_For_Proton_Mail
 */

defined( 'ABSPATH' ) || exit;

/**
 * Encrypts and decrypts plugin secrets using the site's authentication salt.
 */
final class WPSPM_Crypto {
	/**
	 * Encrypt a value.
	 *
	 * @param string $value Plain-text value.
	 * @return string|WP_Error
	 */
	public static function encrypt( $value ) {
		if ( '' === $value ) {
			return '';
		}

		$key = self::key();

		try {
			if ( function_exists( 'sodium_crypto_secretbox' ) ) {
				$nonce  = random_bytes( SODIUM_CRYPTO_SECRETBOX_NONCEBYTES );
				$cipher = sodium_crypto_secretbox( $value, $nonce, $key );

				return 'sodium:' . base64_encode( $nonce . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
			}

			if ( function_exists( 'openssl_encrypt' ) ) {
				$iv     = random_bytes( 12 );
				$tag    = '';
				$cipher = openssl_encrypt( $value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );

				if ( false !== $cipher ) {
					return 'gcm:' . base64_encode( $iv . $tag . $cipher ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode
				}
			}
		} catch ( Exception $exception ) {
			return new WP_Error( 'wpspm_encryption_failed', __( 'The SMTP token could not be encrypted.', 'smtp-for-proton-mail' ) );
		}

		return new WP_Error(
			'wpspm_encryption_unavailable',
			__( 'This server needs the Sodium or OpenSSL PHP extension before an SMTP token can be stored securely.', 'smtp-for-proton-mail' )
		);
	}

	/**
	 * Decrypt a value.
	 *
	 * @param string $stored Encrypted value.
	 * @return string|WP_Error
	 */
	public static function decrypt( $stored ) {
		if ( '' === $stored ) {
			return '';
		}

		$parts = explode( ':', $stored, 2 );

		if ( 2 !== count( $parts ) ) {
			return new WP_Error( 'wpspm_invalid_secret', __( 'The stored SMTP token has an invalid format.', 'smtp-for-proton-mail' ) );
		}

		$decoded = base64_decode( $parts[1], true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode

		if ( false === $decoded ) {
			return new WP_Error( 'wpspm_invalid_secret', __( 'The stored SMTP token could not be decoded.', 'smtp-for-proton-mail' ) );
		}

		$key = self::key();

		try {
			if ( 'sodium' === $parts[0] && function_exists( 'sodium_crypto_secretbox_open' ) ) {
				$nonce_length = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
				$nonce        = substr( $decoded, 0, $nonce_length );
				$cipher       = substr( $decoded, $nonce_length );
				$plain        = sodium_crypto_secretbox_open( $cipher, $nonce, $key );

				if ( false !== $plain ) {
					return $plain;
				}
			}

			if ( 'gcm' === $parts[0] && function_exists( 'openssl_decrypt' ) ) {
				$iv     = substr( $decoded, 0, 12 );
				$tag    = substr( $decoded, 12, 16 );
				$cipher = substr( $decoded, 28 );
				$plain  = openssl_decrypt( $cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag );

				if ( false !== $plain ) {
					return $plain;
				}
			}
		} catch ( Exception $exception ) {
			// Return the same non-sensitive failure shown for authentication errors.
		}

		return new WP_Error(
			'wpspm_decryption_failed',
			__( 'The stored SMTP token could not be decrypted. Re-enter it or configure it in wp-config.php.', 'smtp-for-proton-mail' )
		);
	}

	/**
	 * Derive a fixed-length key without storing another secret.
	 *
	 * @return string
	 */
	private static function key() {
		return hash( 'sha256', 'smtp-for-proton-mail|' . wp_salt( 'auth' ), true );
	}
}
