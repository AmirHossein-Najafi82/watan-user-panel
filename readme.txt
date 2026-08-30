=== Watan User Panel ===
Contributors: amirhossein-najafi82
Tags: user dashboard, subscription, tickets, wishlist, rtl
Requires at least: 6.0
Requires PHP: 7.4
Stable tag: 2.0.1
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

A Persian RTL dashboard with subscriptions, movie requests, wishlists, support, announcements, personalization, referrals, and income tools.

== Description ==

Watan User Panel provides an application-style account area and a dedicated management interface for Persian WordPress sites.

Main capabilities:

* Fixed and user-configured subscription plans
* Zibal and Zarinpal payment workflows
* Movie-request quotas and referral-code quotas
* Movie requests, wishlists, tickets, and announcements
* Per-user colors, system font stacks, backgrounds, and SVG icon styles
* Referral attribution, income events, balances, and cashout requests
* Responsive user and administrator interfaces

This public portfolio edition contains no production credentials, user records, or proprietary font binaries.

== Installation ==

1. Upload the `watan-user-panel` directory to `/wp-content/plugins/`.
2. Activate Watan User Panel through the Plugins screen.
3. Review the automatically created panel, login, and subscription pages.
4. Configure plans and custom prices.
5. Configure and test a payment gateway in sandbox mode.

Two sample plans are created on first activation. Review their prices and quotas before production use.

== Frequently Asked Questions ==

= Which shortcodes are available? =

`[watan_auth]`, `[watan_user_panel]`, `[watan_subscription_plans]`, and `[watan_favorite_button]`.

= Does the plugin create movie content? =

No. Movie-specific search and referral tracking expect a public custom post type named `movie`, supplied by the site's theme or content plugin.

= Where are uploaded images stored? =

Avatars and panel backgrounds are validated and stored in public WordPress upload directories. They must not be used for confidential documents.

= Are commercial Persian fonts included? =

No. The public edition uses system font stacks because redistribution rights for the private package's font files were not documented.

== External services ==

The plugin can connect to Zibal or Zarinpal when a customer starts or verifies a payment. The selected provider receives the transaction amount, callback URL, merchant identifier, and its own transaction identifier. Use of a gateway is optional and subject to that provider's terms and privacy policy.

* Zibal: https://zibal.ir/
* Zarinpal: https://www.zarinpal.com/

Chart.js 4.4.4 is loaded from jsDelivr only on the plugin's administrator dashboard. The URL is version-pinned and protected with Subresource Integrity.

* jsDelivr: https://www.jsdelivr.com/terms/
* jsDelivr privacy: https://www.jsdelivr.com/privacy-policy-jsdelivr-net

== Security and privacy ==

State-changing requests use WordPress nonces and authorization checks. Images receive server-side type and size checks. Payment callbacks are bound to their stored transaction and deduplicated before subscription creation.

The plugin stores profile, request, subscription, payment, ticket, notification, referral, income, personalization, and payout data. The site operator is responsible for lawful disclosure, retention, backup, export, and deletion policies.

See `SECURITY.md` in the source repository for private vulnerability reporting.

== Changelog ==

= 2.0.1 =

* Hardened authentication, uploads, payment callbacks, quotas, referral rewards, and cashouts.
* Added bilingual documentation and automated quality/security checks.
* Excluded font binaries without verified redistribution rights.

= 2.0.0 =

* Initial private implementation.
