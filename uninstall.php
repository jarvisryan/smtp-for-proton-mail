<?php
/**
 * Remove plugin data when the administrator has opted in to deletion.
 *
 * @package SMTP_For_Proton_Mail
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

$settings = get_option( 'wpspm_settings', array() );

if ( is_array( $settings ) && ! empty( $settings['delete_data'] ) ) {
	delete_option( 'wpspm_settings' );
}
