# Professional Industrial Product Management
Plugin effect demonstration website: https://www.gmcelltech.com

This plugin was developed during actual operational workflows to address several key challenges:
1. It streamlines the management of product fields in WooCommerce, eliminating unnecessary complexity.
2. It enables the customization of product attribute fields—a vital solution for manufacturing companies that may lack in-house technical staff.
3. It allows for the fully customized design and layout of product detail pages.
4. It facilitates the linking of products with essential assets such as certifications, service offerings, and application scenarios. This significantly enhances internal linking, content connectivity, SEO, and GEO (geographic-based optimization) for corporate websites.
5. It features a robust homepage management system that is entirely configurable; users can create a professional, attractive homepage without writing a single line of code, while ensuring strong content interconnectivity.
6. The entire site is fully responsive (mobile-friendly).
7. It includes a powerful, highly configurable form system that can be deployed anywhere on the site, complete with inquiry tracking and automated email notifications.
8. This plugin is an "out-of-the-box" solution tailored for the websites of manufacturing enterprises—ideal for sectors such as batteries, energy storage, servers, 3C electronics, and household goods.
Future updates will introduce payment integration and AI-powered features, along with a dedicated theme version designed to be ready for immediate use by those with no coding experience.

A WordPress plugin for industrial and manufacturing companies to manage products, certificates, applications, services, FAQ, homepage sections and inquiry forms — without depending on WooCommerce, Elementor, an SEO plugin or a multilingual plugin.

The plugin is designed for B2B manufacturers and trading companies that need a structured product catalog and a configurable company homepage, while keeping full control over data, templates and SEO.

## Features

- **Product catalog** — a dedicated `gm_product` post type (independent from WooCommerce products), product groups (up to three levels), and dynamic product types with reusable technical specification fields.
- **Related content** — certificates (`gm_certificate`), applications (`gm_application`), customization services (`gm_service`) and FAQ (`gm_faq`), with a unified relations service.
- **Homepage builder** — ten admin tabs, eight frontend sections, hero slider, product group tabs, responsive CSS/JS, homepage SEO/Schema and cache support.
- **Inquiry & Forms** — form management, a form builder, template copying, frontend shortcodes and popups, content-level form assignment, inquiry follow-up, SMTP delivery, an asynchronous email queue and logs, and consent-gated visitor tracking.
- **SEO** — per-content SEO fields, canonical/robots controls, Schema output, and adapters for common SEO plugins. The plugin can also output its own SEO tags.
- **URL control** — configurable URL bases with conflict detection.
- **Default templates** — usable without Elementor. Elementor dynamic tags and shortcodes are available as an optional integration.
- **Import / export** — CSV import and export for products.
- **Optional admin credit** — a small “Powered by GMCELL” credit in the admin footer of this plugin's screens. It is **on by default**, can be turned off in the settings, and never appears on the front end. See [Optional credit](#optional-credit).

## Requirements

- WordPress 6.5 or newer
- PHP 8.1 or newer
- MySQL / MariaDB as required by WordPress
- No Composer or build step is required

## Installation

1. Download the release ZIP (`professional-industrial-product-manager-1.1.0.zip`).
2. In WordPress, go to **Plugins → Add New → Upload Plugin**, choose the ZIP and click **Install Now**, then **Activate**.
3. Alternatively, copy the `professional-industrial-product-manager` folder into `wp-content/plugins/` and activate it from the **Plugins** screen.
4. Go to **Product Management → Overview** and confirm the environment check passes.
5. If product or archive URLs return 404, go to **Settings → Permalinks** and click **Save Changes** once.

The plugin does not modify WordPress core, does not overwrite WooCommerce URLs, and keeps business data when deactivated or uninstalled by default.

## Getting started

After activation, the **Product Management** menu contains:

- **Overview** — environment and module status
- **Homepage** — homepage sections, hero slider, product tabs, SEO and Schema
- **Products / Product Groups / Product Types**
- **Applications / Certificates / Services / FAQ**
- **Import / Export**
- **General Settings** — brand name, contact link, mobile sticky actions and the optional credit
- **URL Settings**
- **Inquiry & Forms** — forms, form builder, templates, inquiries, email settings, notifications, email logs, tracking and settings

## Shortcodes

| Shortcode | Purpose |
| --- | --- |
| `[gm_product_title]` | Current product title |
| `[gm_product_field]` | A product field value (see the shortcode attributes in the editor) |
| `[gm_product_specs]` | Product technical specifications |
| `[gm_product_features]` | Product features / selling points |
| `[gm_product_datasheets]` | Product datasheets |
| `[gm_product_relations]` | Related certificates, FAQ, applications and services |
| `[gm_products]` | Product list |
| `[gm_inquiry_form]` | Inquiry form |
| `[gm_inquiry_popup]` | Inquiry form popup trigger |

Shortcode attributes and behavior are documented in the plugin's admin screens and source code.

## Optional credit

The plugin adds a small admin-footer credit:

> Powered by [GMCELL](https://www.gmcelltech.com/)

- It is **enabled by default**.
- It appears **only on this plugin's admin screens**, never on the front end, so it has no SEO impact.
- It can be turned off at **Product Management → General Settings → Credit**.
- Developers can also remove or replace it with a filter:

```php
add_filter( 'gm_product_credit_html', '__return_empty_string' );
```

The credit is optional and is not required for the plugin to function. If you fork or redistribute the plugin, you may keep it, change it, or remove it.

## Privacy and data

- The plugin does **not** send telemetry, usage statistics or remote requests. It does not call an update server.
- Content, settings, inquiries, email logs and tracking data are stored in your WordPress database.
- Uploaded files (for example inquiry attachments and datasheets) are stored in the WordPress uploads directory.
- SMTP credentials are stored in the database; the SMTP password is encrypted with a key derived from your WordPress salts. Use strong, unique salts in `wp-config.php`.
- Visitor tracking is consent-gated and can be disabled. IP addresses can be anonymized after a configurable retention period in the tracking settings.

For security reports, see [SECURITY.md](SECURITY.md).

## Development

- PHP 8.1+; follow WordPress coding standards (escape output, sanitize input, check nonces and capabilities).
- No build step. Run a syntax check on all PHP files:

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
```

- GitHub Actions runs the same PHP lint on pushes and pull requests.
- Translation template: `languages/gm-product-core.pot`. The text domain is `gm-product-core`.

See [CONTRIBUTING.md](CONTRIBUTING.md) for contribution guidelines.

## License

GPL-2.0-or-later. See [LICENSE](LICENSE).

This project is not affiliated with or endorsed by WordPress, WooCommerce, Elementor, or any SEO or multilingual plugin vendor.
