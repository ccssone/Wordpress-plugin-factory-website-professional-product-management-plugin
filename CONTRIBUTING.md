# Contributing

Thank you for considering a contribution to Professional Industrial Product Management.

## Ways to contribute

- Report bugs or request features by opening an issue.
- Improve the documentation, translations or default templates.
- Submit a pull request with a focused bug fix or feature.

For security issues, **do not open a public issue**. Follow [SECURITY.md](SECURITY.md) instead.

## Development setup

Requirements:

- PHP 8.1 or newer
- A WordPress 6.5+ development site (optional for PHP-only work)

No Composer or build step is required. To run the syntax check:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

The same check runs in GitHub Actions on push and pull requests.

## Coding standards

- Follow WordPress coding standards: escape output, sanitize input, check nonces and capabilities, and use the `gm-product-core` text domain.
- Target PHP 8.1+ and WordPress 6.5+.
- Keep the plugin independent of WooCommerce, Elementor, SEO and multilingual plugins; optional integrations must remain optional.
- Do not add company-specific branding, URLs, email addresses or sample content.
- Do not add telemetry, remote calls or an update server.
- Do not commit secrets, credentials, database dumps or customer data.
- Keep changes focused. Update `CHANGELOG.md` for user-visible changes and `languages/gm-product-core.pot` when adding translatable strings.

## Pull request process

1. Fork the repository and create a topic branch.
2. Make your change and run the syntax check.
3. If your change affects admin screens or forms, describe the manual checks you performed in the pull request.
4. Open a pull request with a clear description and, where possible, screenshots.
5. A maintainer will review the change. Please be responsive to review comments.

## License

By contributing, you agree that your contributions are licensed under the GPL-2.0-or-later license.
