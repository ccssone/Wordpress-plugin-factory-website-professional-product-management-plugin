# Security Policy

## Supported versions

| Version | Supported |
| --- | --- |
| 1.1.x | Yes |
| 1.0.x and older | No |

## Reporting a vulnerability

Please report security issues privately to **info@gmcell.net**.

- Use the subject line `Security report: Professional Industrial Product Management`.
- Include the plugin version, WordPress/PHP versions, a clear description of the issue, reproduction steps, and the impact you believe it has.
- Do not open a public GitHub issue for a security report.
- Do not include passwords, customer data or other sensitive information in the report.

We aim to acknowledge reports within 72 hours. We will confirm the issue, prepare a fix, and coordinate disclosure with the reporter.

## Scope

In scope:

- The plugin code in this repository
- The admin screens, REST endpoints, form handling and file uploads provided by the plugin

Out of scope:

- WordPress core, themes and third-party plugins
- Server, hosting, CDN and email provider configuration
- Issues that require an already-compromised administrator account

## Security notes and known limitations

- **Uploaded files** are stored in the WordPress uploads directory. On servers that serve uploads directly, a file URL may be accessible to anyone who knows it. Use server-level protection, a CDN with signed URLs, or a separate private storage bucket if your attachments are confidential.
- **Math captcha** is a basic deterrent against automated submissions, not a replacement for a WAF, rate limiting or an anti-spam service. The plugin also applies submission rate limits and a daily limit.
- **Visitor tracking** is consent-gated in the UI, but the consent flag is asserted by the browser. The tracking REST endpoint is public by design and rate-limited. Do not treat tracking data as authenticated or as an audit log.
- **SMTP connection test** blocks private, loopback and reserved IP addresses by default. For local development, a filter (`gm_inquiry_allow_private_smtp_test`) can allow them; do not enable it on production.
- **IP retention**: stored IP addresses can be anonymized automatically after the retention period configured in the tracking settings. Run the cleanup task regularly (WP-Cron or a system cron).
- **No telemetry**: the plugin does not send usage data or call a remote update server. The only outbound connections are the SMTP connection you configure and any URLs you explicitly add to content.
- **SMTP credentials**: the SMTP password is encrypted with a key derived from the WordPress salts. Use strong, unique salts in `wp-config.php`.

## Disclosure

We will publish a fix and a changelog entry once a report is confirmed and a release is available. Reporters will be credited unless they prefer to remain anonymous.
