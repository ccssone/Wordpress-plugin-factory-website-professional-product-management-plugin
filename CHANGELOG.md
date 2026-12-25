# Changelog

All notable changes to Professional Industrial Product Management are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project follows [Semantic Versioning](https://semver.org/).

## [1.1.0] - 2026-12-25

### Security

- Inquiry uploads: rate limiting now happens before file validation; failed submissions clean up uploaded files; a submission can attach at most five files.
- Tracking REST endpoint: added a rate limit (300 requests per 5 minutes per IP) and stricter sanitization/length limits for URL, referrer and UTM fields.
- Daily submission limit now counts by IP first, then falls back to the visitor ID, making it harder to bypass with a client-chosen visitor ID.
- Math captcha lifetime shortened from 2 hours to 30 minutes.
- CSV exports and imports: cells beginning with `=`, `+`, `-`, `@` or a tab are prefixed with an apostrophe to prevent spreadsheet formula injection; product CSV imports are limited to `.csv` files and a maximum size.
- Email subjects are stripped of CR/LF characters to prevent header injection; multiple admin recipients are now handled correctly.
- SMTP test connection blocks private, loopback and reserved IP addresses (SSRF protection); a filter is available for local test environments.
- Inquiry email log ownership is verified against the submission before showing log details.
- Tracking cookies set `Secure` when the site uses HTTPS.
- Datasheet attachments require the `edit_post` capability for the attachment.
- Database migration on admin init now requires `manage_options`.
- Uninstall cleanup removes the plugin's custom tables, capabilities and prefixed options/transients when data removal is explicitly enabled, and anonymizes stored IP addresses according to the retention setting.

### Added

- Optional admin-footer credit (“Powered by GMCELL”), enabled by default, visible only on this plugin's admin screens, and removable in **Product Management → General Settings** or via the `gm_product_credit_html` filter.

### Changed

- Rebranded and generalized for open-source distribution, based on internal version 1.13.8.
- Replaced company-specific URLs, email addresses, sample content and defaults with generic placeholders.
- Updated `readme.txt`, translation template and plugin headers for the public release.

### Removed

- Company-specific branding and sample data from the distributed plugin.

## [1.0.0] - 2026-12-15

### Added

- First open-source release, based on internal version 1.13.0.
- De-branded, generalized package for public distribution.
- Product catalog, product groups, product types, certificates, applications, services, FAQ, homepage sections, inquiry forms, SEO fields, URL settings and CSV import/export.
