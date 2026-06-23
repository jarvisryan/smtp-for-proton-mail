<?php
/**
 * Administration settings and test-email interface.
 *
 * @package SMTP_For_Proton_Mail
 */

defined( 'ABSPATH' ) || exit;

/**
 * Plugin administration.
 */
final class WPSPM_Admin {
	const PAGE_SLUG = 'smtp-for-proton-mail';

	/**
	 * Register administration hooks.
	 *
	 * @return void
	 */
	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'add_page' ) );
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'enqueue_assets' ) );
		add_action( 'admin_post_wpspm_send_test', array( __CLASS__, 'send_test' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( WPSPM_FILE ), array( __CLASS__, 'action_links' ) );
	}

	/**
	 * Add the settings page.
	 *
	 * @return void
	 */
	public static function add_page() {
		add_options_page(
			__( 'SMTP for Proton Mail', 'smtp-for-proton-mail' ),
			__( 'Proton Mail SMTP', 'smtp-for-proton-mail' ),
			'manage_options',
			self::PAGE_SLUG,
			array( __CLASS__, 'render_page' )
		);
	}

	/**
	 * Register the plugin option and fields.
	 *
	 * @return void
	 */
	public static function register_settings() {
		register_setting(
			'wpspm_settings_group',
			WPSPM_Plugin::OPTION_NAME,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( __CLASS__, 'sanitize_settings' ),
				'default'           => WPSPM_Plugin::defaults(),
			)
		);
	}

	/**
	 * Validate and normalise submitted settings.
	 *
	 * @param mixed $input Raw submitted value.
	 * @return array<string,mixed>
	 */
	public static function sanitize_settings( $input ) {
		$current = WPSPM_Plugin::settings();
		$input   = is_array( $input ) ? $input : array();
		$output  = WPSPM_Plugin::defaults();

		$output['enabled']     = empty( $input['enabled'] ) ? 0 : 1;
		$output['force_from']  = empty( $input['force_from'] ) ? 0 : 1;
		$output['return_path'] = empty( $input['return_path'] ) ? 0 : 1;
		$output['delete_data'] = empty( $input['delete_data'] ) ? 0 : 1;
		$output['from_name']   = isset( $input['from_name'] ) ? sanitize_text_field( wp_unslash( $input['from_name'] ) ) : '';

		$username_constant = defined( 'WPSPM_SMTP_USERNAME' ) && is_string( WPSPM_SMTP_USERNAME ) && '' !== WPSPM_SMTP_USERNAME;
		$token_constant    = defined( 'WPSPM_SMTP_TOKEN' ) && is_string( WPSPM_SMTP_TOKEN ) && '' !== WPSPM_SMTP_TOKEN;

		if ( $username_constant ) {
			$output['smtp_username'] = $current['smtp_username'];
		} else {
			$output['smtp_username'] = isset( $input['smtp_username'] ) ? sanitize_email( wp_unslash( $input['smtp_username'] ) ) : '';
		}

		$output['encrypted_token'] = $current['encrypted_token'];

		if ( ! $token_constant ) {
			if ( ! empty( $input['clear_token'] ) ) {
				$output['encrypted_token'] = '';
			} elseif ( isset( $input['smtp_token'] ) && '' !== trim( wp_unslash( $input['smtp_token'] ) ) ) {
				// SMTP tokens are opaque credentials and must not be altered by text sanitisation.
				$encrypted = WPSPM_Crypto::encrypt( trim( wp_unslash( $input['smtp_token'] ) ) );

				if ( is_wp_error( $encrypted ) ) {
					add_settings_error( WPSPM_Plugin::OPTION_NAME, $encrypted->get_error_code(), $encrypted->get_error_message(), 'error' );
				} else {
					$output['encrypted_token'] = $encrypted;
				}
			}
		}

		$effective_username = $username_constant ? WPSPM_SMTP_USERNAME : $output['smtp_username'];
		$has_token          = $token_constant;

		if ( ! $has_token && '' !== $output['encrypted_token'] ) {
			$stored_token = WPSPM_Crypto::decrypt( $output['encrypted_token'] );
			$has_token    = ! is_wp_error( $stored_token ) && '' !== $stored_token;
		}

		if ( $output['enabled'] && ! is_email( $effective_username ) ) {
			$output['enabled'] = 0;
			add_settings_error(
				WPSPM_Plugin::OPTION_NAME,
				'wpspm_invalid_username',
				__( 'SMTP routing was not enabled because the SMTP username is not a valid email address.', 'smtp-for-proton-mail' ),
				'error'
			);
		}

		if ( $output['enabled'] && ! $has_token ) {
			$output['enabled'] = 0;
			add_settings_error(
				WPSPM_Plugin::OPTION_NAME,
				'wpspm_missing_token',
				__( 'SMTP routing was not enabled because no SMTP token is configured.', 'smtp-for-proton-mail' ),
				'error'
			);
		}

		return $output;
	}

	/**
	 * Load the small admin stylesheet only on this page.
	 *
	 * @param string $hook_suffix Current admin page hook.
	 * @return void
	 */
	public static function enqueue_assets( $hook_suffix ) {
		if ( 'settings_page_' . self::PAGE_SLUG !== $hook_suffix ) {
			return;
		}

		wp_enqueue_style( 'wpspm-admin', WPSPM_URL . 'assets/admin.css', array(), WPSPM_VERSION );
	}

	/**
	 * Render the settings page.
	 *
	 * @return void
	 */
	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}

		$settings       = WPSPM_Plugin::settings();
		$token          = WPSPM_Plugin::token();
		$token_saved    = ! is_wp_error( $token ) && '' !== $token;
		$username_fixed = defined( 'WPSPM_SMTP_USERNAME' ) && is_string( WPSPM_SMTP_USERNAME ) && '' !== WPSPM_SMTP_USERNAME;
		$token_fixed    = defined( 'WPSPM_SMTP_TOKEN' ) && is_string( WPSPM_SMTP_TOKEN ) && '' !== WPSPM_SMTP_TOKEN;
		$notice         = get_transient( 'wpspm_admin_notice_' . get_current_user_id() );

		if ( $notice ) {
			delete_transient( 'wpspm_admin_notice_' . get_current_user_id() );
		}
		?>
		<div class="wrap wpspm-wrap">
			<h1><?php esc_html_e( 'SMTP for Proton Mail', 'smtp-for-proton-mail' ); ?></h1>
			<p class="wpspm-intro"><?php esc_html_e( 'Send WordPress email through Proton Mail SMTP submission using a dedicated token.', 'smtp-for-proton-mail' ); ?></p>

			<?php settings_errors( WPSPM_Plugin::OPTION_NAME ); ?>
			<?php if ( is_array( $notice ) && isset( $notice['type'], $notice['message'] ) ) : ?>
				<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible"><p><?php echo esc_html( $notice['message'] ); ?></p></div>
			<?php endif; ?>

			<div class="wpspm-status <?php echo WPSPM_Plugin::enabled() && WPSPM_Plugin::configured() ? 'is-ready' : 'is-inactive'; ?>">
				<strong><?php esc_html_e( 'Status:', 'smtp-for-proton-mail' ); ?></strong>
				<?php
				if ( WPSPM_Plugin::enabled() && WPSPM_Plugin::configured() ) {
					esc_html_e( 'Enabled and configured', 'smtp-for-proton-mail' );
				} elseif ( WPSPM_Plugin::configured() ) {
					esc_html_e( 'Configured but disabled', 'smtp-for-proton-mail' );
				} else {
					esc_html_e( 'Not configured', 'smtp-for-proton-mail' );
				}
				?>
			</div>

			<div class="wpspm-grid">
				<section class="wpspm-panel">
					<h2><?php esc_html_e( 'Connection settings', 'smtp-for-proton-mail' ); ?></h2>
					<p>
						<?php esc_html_e( 'Generate a dedicated token in Proton Mail under Settings > All settings > IMAP/SMTP > SMTP tokens. Your normal Proton password will not work.', 'smtp-for-proton-mail' ); ?>
					</p>

					<form action="options.php" method="post" autocomplete="off">
						<?php settings_fields( 'wpspm_settings_group' ); ?>
						<table class="form-table" role="presentation">
							<tr>
								<th scope="row"><?php esc_html_e( 'SMTP server', 'smtp-for-proton-mail' ); ?></th>
								<td><code>smtp.protonmail.ch:587</code> &middot; STARTTLS</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpspm-smtp-username"><?php esc_html_e( 'SMTP username', 'smtp-for-proton-mail' ); ?></label></th>
								<td>
									<input id="wpspm-smtp-username" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[smtp_username]" type="email" class="regular-text" value="<?php echo esc_attr( WPSPM_Plugin::username() ); ?>" <?php disabled( $username_fixed ); ?> required>
									<p class="description"><?php esc_html_e( 'The active custom-domain email address paired with the SMTP token.', 'smtp-for-proton-mail' ); ?></p>
									<?php if ( $username_fixed ) : ?><p class="description"><code>WPSPM_SMTP_USERNAME</code> <?php esc_html_e( 'is set in wp-config.php.', 'smtp-for-proton-mail' ); ?></p><?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpspm-smtp-token"><?php esc_html_e( 'SMTP token', 'smtp-for-proton-mail' ); ?></label></th>
								<td>
									<input id="wpspm-smtp-token" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[smtp_token]" type="password" class="regular-text" value="" autocomplete="new-password" <?php disabled( $token_fixed ); ?>>
									<p class="description">
										<?php
										if ( $token_fixed ) {
											esc_html_e( 'The token is supplied by WPSPM_SMTP_TOKEN in wp-config.php.', 'smtp-for-proton-mail' );
										} elseif ( $token_saved ) {
											esc_html_e( 'A token is saved. Leave this blank to keep it, or enter a replacement.', 'smtp-for-proton-mail' );
										} else {
											esc_html_e( 'Paste the SMTP token generated by Proton Mail. It is encrypted before storage.', 'smtp-for-proton-mail' );
										}
										?>
									</p>
									<?php if ( $token_saved && ! $token_fixed ) : ?>
										<label><input type="checkbox" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[clear_token]" value="1"> <?php esc_html_e( 'Remove the saved token', 'smtp-for-proton-mail' ); ?></label>
									<?php endif; ?>
								</td>
							</tr>
							<tr>
								<th scope="row"><label for="wpspm-from-name"><?php esc_html_e( 'From name', 'smtp-for-proton-mail' ); ?></label></th>
								<td><input id="wpspm-from-name" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[from_name]" type="text" class="regular-text" value="<?php echo esc_attr( $settings['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td>
							</tr>
						</table>

						<fieldset class="wpspm-options">
							<legend class="screen-reader-text"><?php esc_html_e( 'Mail options', 'smtp-for-proton-mail' ); ?></legend>
							<label><input type="checkbox" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[force_from]" value="1" <?php checked( $settings['force_from'] ); ?>> <?php esc_html_e( 'Force the From address to match the SMTP username (recommended)', 'smtp-for-proton-mail' ); ?></label>
							<label><input type="checkbox" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[return_path]" value="1" <?php checked( $settings['return_path'] ); ?>> <?php esc_html_e( 'Set the return path to the SMTP username', 'smtp-for-proton-mail' ); ?></label>
							<label><input type="checkbox" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[delete_data]" value="1" <?php checked( $settings['delete_data'] ); ?>> <?php esc_html_e( 'Delete plugin settings and the saved token when uninstalled', 'smtp-for-proton-mail' ); ?></label>
							<label><input type="checkbox" name="<?php echo esc_attr( WPSPM_Plugin::OPTION_NAME ); ?>[enabled]" value="1" <?php checked( $settings['enabled'] ); ?>> <strong><?php esc_html_e( 'Enable Proton Mail SMTP for all wp_mail() email', 'smtp-for-proton-mail' ); ?></strong></label>
						</fieldset>

						<?php submit_button( __( 'Save settings', 'smtp-for-proton-mail' ) ); ?>
					</form>
				</section>

				<aside>
					<section class="wpspm-panel">
						<h2><?php esc_html_e( 'Send a test', 'smtp-for-proton-mail' ); ?></h2>
						<p><?php esc_html_e( 'Sends a plain-text message through WordPress using the saved configuration.', 'smtp-for-proton-mail' ); ?></p>
						<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
							<input type="hidden" name="action" value="wpspm_send_test">
							<?php wp_nonce_field( 'wpspm_send_test' ); ?>
							<label for="wpspm-test-to"><strong><?php esc_html_e( 'Recipient', 'smtp-for-proton-mail' ); ?></strong></label>
							<input id="wpspm-test-to" name="test_to" type="email" class="regular-text" value="<?php echo esc_attr( wp_get_current_user()->user_email ); ?>" required>
							<?php
							$test_button_attributes = WPSPM_Plugin::enabled() && WPSPM_Plugin::configured() ? array() : array( 'disabled' => 'disabled' );
							submit_button( __( 'Send test email', 'smtp-for-proton-mail' ), 'secondary', 'submit', false, $test_button_attributes );
							?>
						</form>
					</section>

					<section class="wpspm-panel">
						<h2><?php esc_html_e( 'Before testing', 'smtp-for-proton-mail' ); ?></h2>
						<ul class="ul-disc">
							<li><?php esc_html_e( 'Use a paid Proton Mail plan and an active custom-domain address.', 'smtp-for-proton-mail' ); ?></li>
							<li><?php esc_html_e( 'Allow outbound TCP connections to port 587 at your web host.', 'smtp-for-proton-mail' ); ?></li>
							<li><?php esc_html_e( 'Configure Proton-provided SPF, DKIM and DMARC records for the domain.', 'smtp-for-proton-mail' ); ?></li>
							<li><?php esc_html_e( 'Deactivate other plugins that take control of wp_mail().', 'smtp-for-proton-mail' ); ?></li>
						</ul>
					</section>
				</aside>
			</div>
		</div>
		<?php
	}

	/**
	 * Send an administrator-requested test message.
	 *
	 * @return void
	 */
	public static function send_test() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die(
				esc_html__( 'You are not allowed to send a test email.', 'smtp-for-proton-mail' ),
				'',
				array( 'response' => 403 )
			);
		}

		check_admin_referer( 'wpspm_send_test' );

		$recipient = isset( $_POST['test_to'] ) ? sanitize_email( wp_unslash( $_POST['test_to'] ) ) : '';
		$redirect  = admin_url( 'options-general.php?page=' . self::PAGE_SLUG );
		$notice    = array(
			'type'    => 'error',
			'message' => __( 'Enter a valid recipient email address.', 'smtp-for-proton-mail' ),
		);

		if ( is_email( $recipient ) && WPSPM_Plugin::enabled() && WPSPM_Plugin::configured() ) {
			$mail_error = null;
			$listener   = static function ( $error ) use ( &$mail_error ) {
				$mail_error = $error;
			};

			add_action( 'wp_mail_failed', $listener );

			$sent = wp_mail(
				$recipient,
				/* translators: %s: Site name. */
				sprintf( __( '[%s] Proton Mail SMTP test', 'smtp-for-proton-mail' ), wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) ),
				__( "This test email was sent by the SMTP for Proton Mail WordPress plugin.\n\nIf you received it, WordPress can submit email through Proton Mail.", 'smtp-for-proton-mail' )
			);

			remove_action( 'wp_mail_failed', $listener );

			if ( $sent ) {
				$notice = array(
					'type'    => 'success',
					/* translators: %s: Test-email recipient address. */
					'message' => sprintf( __( 'The test email was accepted for delivery to %s.', 'smtp-for-proton-mail' ), $recipient ),
				);
			} elseif ( is_wp_error( $mail_error ) ) {
				/* translators: %s: Mailer error message. */
				$notice['message'] = sprintf( __( 'The test failed: %s', 'smtp-for-proton-mail' ), $mail_error->get_error_message() );
			} else {
				$notice['message'] = __( 'The test failed. Confirm the token, sender address and your host\'s outbound port 587 access.', 'smtp-for-proton-mail' );
			}
		}

		set_transient( 'wpspm_admin_notice_' . get_current_user_id(), $notice, MINUTE_IN_SECONDS );
		wp_safe_redirect( $redirect );
		exit;
	}

	/**
	 * Add a direct Settings link on the Plugins screen.
	 *
	 * @param string[] $links Existing links.
	 * @return string[]
	 */
	public static function action_links( $links ) {
		array_unshift(
			$links,
			'<a href="' . esc_url( admin_url( 'options-general.php?page=' . self::PAGE_SLUG ) ) . '">' . esc_html__( 'Settings', 'smtp-for-proton-mail' ) . '</a>'
		);

		return $links;
	}
}
