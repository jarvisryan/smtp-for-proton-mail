<?php
/**
 * WordPress PHPMailer configuration.
 *
 * @package SMTP_For_Proton_Mail
 */

defined( 'ABSPATH' ) || exit;

/**
 * Routes wp_mail() through Proton Mail SMTP submission.
 */
final class WPSPM_Mailer {
	/**
	 * Register the PHPMailer hook.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'phpmailer_init', array( __CLASS__, 'configure' ), PHP_INT_MAX );
	}

	/**
	 * Apply Proton Mail submission settings.
	 *
	 * @param PHPMailer\PHPMailer\PHPMailer $phpmailer WordPress mailer instance.
	 * @return void
	 */
	public static function configure( $phpmailer ) {
		if ( ! WPSPM_Plugin::enabled() || ! WPSPM_Plugin::configured() ) {
			return;
		}

		$settings = WPSPM_Plugin::settings();
		$username = WPSPM_Plugin::username();
		$token    = WPSPM_Plugin::token();

		if ( is_wp_error( $token ) ) {
			return;
		}

		$phpmailer->isSMTP();
		$phpmailer->Host          = 'smtp.protonmail.ch';
		$phpmailer->Port          = 587;
		$phpmailer->SMTPSecure    = 'tls';
		$phpmailer->SMTPAutoTLS   = true;
		$phpmailer->SMTPAuth      = true;
		$phpmailer->AuthType      = 'PLAIN';
		$phpmailer->Username      = $username;
		$phpmailer->Password      = $token;
		$phpmailer->Timeout       = (int) apply_filters( 'wpspm_smtp_timeout', 20 );
		$phpmailer->SMTPKeepAlive = false;

		if ( ! empty( $settings['force_from'] ) ) {
			$phpmailer->From = $username;

			if ( '' !== $settings['from_name'] ) {
				$phpmailer->FromName = $settings['from_name'];
			}
		}

		if ( ! empty( $settings['return_path'] ) ) {
			$phpmailer->Sender = $username;
		}
	}
}
