# Security Policy

English | [فارسی](SECURITY.fa.md)

## Supported versions

Only the latest release in this repository receives security fixes.

## Reporting a vulnerability

Do not disclose a suspected vulnerability in a public issue. Use the repository's **Security → Report a vulnerability** workflow and GitHub Private Vulnerability Reporting.

Include the WordPress, PHP, plugin, theme, and relevant gateway versions; reproducible steps; expected impact; and a non-destructive proof of concept. Never include production credentials, merchant identifiers, personal data, or complete payment records.

We aim to acknowledge a report within seven days. Investigation and remediation time depend on severity and complexity.

## Scope

Examples of in-scope issues include:

- Authentication, authorization, or account-isolation bypass
- Unauthorized access to payments, subscriptions, requests, tickets, income, or payout data
- Payment-callback forgery or duplicate subscription grants
- Quota, referral-reward, cashout, or balance race conditions
- Unsafe upload, path traversal, or file execution
- SQL injection, cross-site scripting, CSRF, SSRF, and sensitive-data exposure

Issues caused solely by WordPress core, a theme, another plugin, a payment provider, or web-server configuration should normally be reported upstream unless this plugin introduces or amplifies the issue.

## Secure deployment

- Keep WordPress, PHP, themes, and plugins supported and updated.
- Grant `manage_options` only to trusted administrators and protect their accounts with strong authentication.
- Use HTTPS for the site and verify that PHP validates remote TLS certificates.
- Enter merchant identifiers only in WordPress administration; never commit environment-specific values.
- Test payment callbacks in gateway sandbox mode before enabling production transactions.
- Ensure WordPress cron runs reliably so subscription roles remain synchronized.
- Avatar and background directories are public media locations. Do not use them for confidential material.
- Add only fonts and assets whose redistribution rights are documented.
- Define retention, backup, incident-response, and user-data export/deletion procedures.

## Operational limitations

The plugin validates and deduplicates referral completion events, but business-grade fraud detection may require additional signals, monitoring, and manual review. A successful technical event should not be treated as proof of legitimate human engagement without an appropriate anti-fraud policy.

Payment merchant identifiers are operational configuration, not private signing keys; nevertheless, they should be handled as environment-specific data and kept out of public commits.
