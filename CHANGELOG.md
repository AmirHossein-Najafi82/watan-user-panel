# Changelog

All notable changes to this project are documented here.

## [2.0.1] - 2026-08-31

### Security

- Added login and registration rate limiting with generic authentication errors.
- Added strict mobile, email, and password validation for registration and profile updates.
- Hardened avatar and background uploads with real image, size, MIME, dimension, pixel, random-name, and contained-deletion checks.
- Bound payment callbacks to stored gateway identifiers and added atomic, idempotent payment finalization.
- Added a unique subscription payment identifier to prevent duplicate grants.
- Made movie-request and referral-code quota consumption atomic, with rollback on failed record creation.
- Added database-level deduplication for referral income events and transactional-style reward ordering.
- Added atomic cashout balance reservation, rejection refunds, and backward-compatible conditional settlement for legacy pending requests.
- Restricted referral cookies and favorite/referral inputs to valid values.
- Removed anonymous AJAX registrations for authenticated-only income events.
- Replaced unsafe remote payment calls with the WordPress Safe HTTP API and TLS verification.
- Added Subresource Integrity to the pinned Chart.js dependency.
- Stopped frontend requests and upgrades from forcibly republishing or overwriting existing plugin pages.

### Fixed

- Prevented the custom-pricing form from carrying or unintentionally replacing payment gateway configuration.
- Added server-side ticket validation and protected closed tickets from replies.
- Added strict request-status and subscription-date validation.
- Avoided orphan tickets when initial-message creation fails.
- Avoided string-built image HTML in upload previews.

### Documentation

- Added English-first and Persian documentation, security policies, WordPress readme, repository metadata, and CI.
- Excluded third-party font binaries whose public redistribution rights could not be verified; replaced them with system font stacks.

## [2.0.0]

- Initial private Watan Film implementation with user dashboard, subscriptions, payments, requests, wishlists, tickets, announcements, personalization, referrals, income, and administration.
