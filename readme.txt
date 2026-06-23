=== SMTP for Proton Mail ===
Contributors: community
Tags: smtp, email, proton mail, wp mail, mail
Requires at least: 6.2
Tested up to: 7.0
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Routes WordPress email through Proton Mail's official SMTP submission service using a dedicated SMTP token.

== Description ==

SMTP for Proton Mail configures WordPress's built-in PHPMailer instance to submit email through `smtp.protonmail.ch` on port 587 with STARTTLS.

Features include:

* Dedicated Proton SMTP-token authentication
* Encrypted token storage
* Optional `wp-config.php` credential constants
* From-address and return-path alignment
* Administrator test-email tool
* No message or recipient logging
* Optional settings deletion during uninstall

This plugin requires a paid Proton Mail plan, an active custom-domain address and a generated SMTP token. A normal Proton password will not work. Your host must allow outbound connections on TCP port 587.

This is an independent community project and is not developed, sponsored, endorsed or supported by Proton AG. Proton Mail is a trade mark of Proton AG.

== Installation ==

1. Upload the `smtp-for-proton-mail` directory to `/wp-content/plugins/`, or install the release ZIP in WordPress.
2. Activate the plugin through the Plugins screen.
3. In Proton Mail, open Settings > All settings > IMAP/SMTP > SMTP tokens.
4. Generate a token for an active custom-domain address.
5. In WordPress, open Settings > Proton Mail SMTP and enter the generated username and token.
6. Enable SMTP, save and send a test email.

For production sites, credentials can be placed in `wp-config.php`:

`define( 'WPSPM_SMTP_USERNAME', 'wordpress@example.org' );`

`define( 'WPSPM_SMTP_TOKEN', 'generated-smtp-token' );`

== Frequently Asked Questions ==

= Can I use my normal Proton Mail password? =

No. Generate a dedicated SMTP token in Proton Mail and use the paired custom-domain email address as the username.

= Can I use a free Proton Mail account or an @proton.me address? =

Proton documents SMTP submission as available on paid Proton Mail plans for custom-domain addresses.

= Does this use Proton Mail Bridge? =

No. Bridge provides local services for desktop mail clients. This plugin uses Proton's hosted SMTP submission endpoint intended for business applications and devices, including WordPress.

= Why does the connection time out? =

The web host may block outbound port 587. Ask the host to allow STARTTLS connections to `smtp.protonmail.ch:587`.

= Does a successful test guarantee delivery to the inbox? =

No. It confirms that WordPress handed the message to the mail transport. Configure Proton's SPF, DKIM and DMARC records and follow good sending practices.

= Are emails end-to-end encrypted? =

No. Proton states that messages sent through SMTP submission are not end-to-end encrypted, although transport encryption and Proton's storage protections still apply.

== Changelog ==

= 1.0.0 =

* Initial public release.
