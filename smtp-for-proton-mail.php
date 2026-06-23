<?php
/**
 * Plugin Name:       SMTP for Proton Mail
 * Description:       Routes WordPress email through Proton Mail SMTP submission using a dedicated SMTP token.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      7.4
 * Author:            Community Contributors
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       smtp-for-proton-mail
 * Domain Path:       /languages
 * Update URI:        false
 *
 * @package SMTP_For_Proton_Mail
 */

defined( 'ABSPATH' ) || exit;

define( 'WPSPM_VERSION', '1.0.0' );
define( 'WPSPM_FILE', __FILE__ );
define( 'WPSPM_PATH', plugin_dir_path( __FILE__ ) );
define( 'WPSPM_URL', plugin_dir_url( __FILE__ ) );

require_once WPSPM_PATH . 'includes/class-wpspm-crypto.php';
require_once WPSPM_PATH . 'includes/class-wpspm-plugin.php';
require_once WPSPM_PATH . 'includes/class-wpspm-mailer.php';
require_once WPSPM_PATH . 'includes/class-wpspm-admin.php';

register_activation_hook( __FILE__, array( 'WPSPM_Plugin', 'activate' ) );

add_action( 'plugins_loaded', array( 'WPSPM_Plugin', 'boot' ) );
