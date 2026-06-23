<?php
/**
 * Plugin bootstrap and settings access.
 *
 * @package SMTP_For_Proton_Mail
 */

defined( 'ABSPATH' ) || exit;

/**
 * Main plugin service.
 */
final class WPSPM_Plugin {
	const OPTION_NAME = 'wpspm_settings';

	/**
	 * Start the plugin.
	 *
	 * @return void
	 */
	public static function boot() {
		load_plugin_textdomain( 'smtp-for-proton-mail', false, dirname( plugin_basename( WPSPM_FILE ) ) . '/languages' );

		WPSPM_Mailer::register();

		if ( is_admin() ) {
			WPSPM_Admin::register();
		}
	}

	/**
	 * Set non-secret defaults on first activation.
	 *
	 * @return void
	 */
	public static function activate() {
		if ( false === get_option( self::OPTION_NAME, false ) ) {
			add_option( self::OPTION_NAME, self::defaults(), '', false );
		}
	}

	/**
	 * Get all settings with defaults applied.
	 *
	 * @return array<string,mixed>
	 */
	public static function settings() {
		$value = get_option( self::OPTION_NAME, array() );

		return wp_parse_args( is_array( $value ) ? $value : array(), self::defaults() );
	}

	/**
	 * Default option values.
	 *
	 * @return array<string,mixed>
	 */
	public static function defaults() {
		return array(
			'enabled'         => 0,
			'smtp_username'   => '',
			'encrypted_token' => '',
			'from_name'       => '',
			'force_from'      => 1,
			'return_path'     => 1,
			'delete_data'     => 1,
		);
	}

	/**
	 * Whether SMTP routing is enabled.
	 *
	 * @return bool
	 */
	public static function enabled() {
		$settings = self::settings();

		return ! empty( $settings['enabled'] );
	}

	/**
	 * Get the SMTP username, allowing a wp-config.php override.
	 *
	 * @return string
	 */
	public static function username() {
		if ( defined( 'WPSPM_SMTP_USERNAME' ) && is_string( WPSPM_SMTP_USERNAME ) && '' !== WPSPM_SMTP_USERNAME ) {
			return sanitize_email( WPSPM_SMTP_USERNAME );
		}

		$settings = self::settings();

		return sanitize_email( $settings['smtp_username'] );
	}

	/**
	 * Get the SMTP token, allowing a wp-config.php override.
	 *
	 * @return string|WP_Error
	 */
	public static function token() {
		if ( defined( 'WPSPM_SMTP_TOKEN' ) && is_string( WPSPM_SMTP_TOKEN ) && '' !== WPSPM_SMTP_TOKEN ) {
			return WPSPM_SMTP_TOKEN;
		}

		$settings = self::settings();

		return WPSPM_Crypto::decrypt( (string) $settings['encrypted_token'] );
	}

	/**
	 * Determine whether the plugin has usable credentials.
	 *
	 * @return bool
	 */
	public static function configured() {
		$token = self::token();

		return is_email( self::username() ) && ! is_wp_error( $token ) && '' !== $token;
	}
}
