# Contributing

Thank you for helping improve SMTP for Proton Mail.

## Before opening an issue

- Confirm the site meets the requirements in `README.md`.
- Deactivate other SMTP or mail-transport plugins.
- Confirm the host permits outbound TCP connections on port 587.
- Reproduce the problem on a currently supported WordPress version.
- Remove SMTP tokens, email addresses, message content and other personal data from diagnostics.

Use the security process in `SECURITY.md` for vulnerabilities. Do not open a public vulnerability issue.

## Pull requests

1. Create a focused branch from `main`.
2. Keep changes compatible with PHP 7.4 and WordPress 6.2 or later.
3. Follow the WordPress Coding Standards.
4. Add or update documentation for behaviour changes.
5. Run `composer check`.
6. Explain the problem, solution and verification in the pull request.

By contributing, you agree that your work is licensed under GPL-2.0-or-later.
