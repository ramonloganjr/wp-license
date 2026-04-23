<p align="center">
  <img src="assets/ramonloganjr-header.png" alt="Dev & License Status" width="480" />
</p>

<h1 align="center">Dev & License Status</h1>

<p align="center">
  Modular, enterprise-grade WordPress plugin for domain-bound license verification,<br/>
  developer attribution, and plugin lifecycle monitoring.
</p>

<p align="center">
  <img src="https://img.shields.io/badge/version-3.0.0-blue" alt="Version 3.0.0" />
  <img src="https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white" alt="PHP 7.4+" />
  <img src="https://img.shields.io/badge/WordPress-5.0%2B-21759B?logo=wordpress&logoColor=white" alt="WordPress 5.0+" />
  <img src="https://img.shields.io/badge/license-proprietary-lightgrey" alt="License" />
</p>

---

## Overview

Dev & License Status provides WordPress site owners with a secure, domain-bound license key system paired with developer contact information and automated email notifications on plugin deactivation or removal. The codebase is organized into five single-responsibility modules loaded through a central bootstrap file.

---

## Features

### License Management
- Generates a cryptographically unique UUID4 license key on first activation, bound to the site domain
- Idempotent activation -- subsequent activations preserve existing keys without regeneration
- License key and domain displayed in both the admin dashboard and frontend shortcode

### Developer Contact
- Interactive call-to-action elements for website, email, and phone
- Each CTA uses a distinct WordPress Dashicon for visual differentiation
- Reusable module shared between admin and frontend output

### Lifecycle Monitoring
- Sends plain-text email notifications on plugin deactivation and uninstall
- Notification body includes client domain and license key
- Failed email sends are logged to the WordPress error log with event context

### Admin Dashboard
- Dedicated "Dev Info" page in the WordPress admin sidebar
- Card-based layout with brand header, contact links, and client information
- Styles scoped exclusively to the plugin page to avoid conflicts

### Frontend Shortcode
- `[developer_contacts]` renders brand header, contact section, and license details on any page or post

### Security
- ABSPATH direct-access guard on every PHP file
- Late escaping of all dynamic output using `esc_html()`, `esc_url()`, and `esc_attr()`
- Email body content sanitized with `esc_url()` to prevent header injection

### Responsive Design
- Breakpoints at 782px (tablet) and 480px (mobile)
- Single-column restack with proportional font and padding adjustments

### Internationalization
- All user-facing strings wrapped with `esc_html__()` using the `dev-license-status` text domain
- Text domain loaded on `plugins_loaded` hook

---

## Tech Stack

<table>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/PHP-777BB4?logo=php&logoColor=white" alt="PHP" /></td>
    <td>Core plugin language</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/WordPress-21759B?logo=wordpress&logoColor=white" alt="WordPress" /></td>
    <td>Plugin platform, hooks, options API, and mail system</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/CSS3-1572B6?logo=css3&logoColor=white" alt="CSS3" /></td>
    <td>Responsive admin and frontend styles</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/Composer-885630?logo=composer&logoColor=white" alt="Composer" /></td>
    <td>Dependency management</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/PHPUnit-3776AB?logo=php&logoColor=white" alt="PHPUnit" /></td>
    <td>Unit testing framework</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/Eris-PBT-E67E22" alt="Eris" /></td>
    <td>Property-based testing (100+ iterations per property)</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/Brain_Monkey-2C3E50?logo=php&logoColor=white" alt="Brain Monkey" /></td>
    <td>WordPress function mocking for isolated tests</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/Google_Fonts-4285F4?logo=googlefonts&logoColor=white" alt="Google Fonts" /></td>
    <td>Roboto typeface (weights 400, 700)</td>
  </tr>
  <tr>
    <td align="center"><img src="https://img.shields.io/badge/Dashicons-21759B?logo=wordpress&logoColor=white" alt="Dashicons" /></td>
    <td>Icon system for CTA elements</td>
  </tr>
</table>

---

## Requirements

| Dependency | Minimum Version |
|---|---|
| WordPress | 5.0 |
| PHP | 7.4 |

---

## Installation

1. Download the latest `dev-license-status.zip` from the releases page.
2. In WordPress admin, navigate to **Plugins > Add New > Upload Plugin**.
3. Upload the ZIP file and click **Install Now**.
4. Click **Activate Plugin**.

On first activation the plugin will:
- Generate a UUID4 license key and store it in the options table
- Capture the site domain via `site_url()`
- Register the **Dev Info** admin menu item

---

## Usage

### Admin Dashboard

Navigate to **Dev Info** in the WordPress admin sidebar to view:
- Brand header
- Developer contact links (website, email, phone)
- Client information with registered domain and license key

### Frontend Shortcode

Add to any page or post:

```
[developer_contacts]
```

---

## Architecture

```
dev-license-status/
  developer-license.php          Bootstrap, constants, module loading, hooks
  uninstall.php                   Standalone uninstall handler
  includes/
    license.php                   License key generation and retrieval
    cta.php                       Developer contact CTA rendering
    lifecycle.php                 Deactivation and uninstall email notifications
    admin.php                     Admin menu, page rendering, style enqueue
    shortcode.php                 [developer_contacts] frontend output
  assets/
    admin-style.css               Admin dashboard responsive styles
    style.css                     Frontend shortcode responsive styles
    ramonloganjr-header.png       Brand header image
  languages/                      Translation files (.pot/.po/.mo)
```

All functions, option keys, and hook callbacks use the `dev_license_` prefix to avoid namespace collisions.

---

## Lifecycle Notifications

| Event | Trigger | Email Subject |
|---|---|---|
| Deactivation | Plugin deactivated via admin | Plugin "Dev & License Status" Deactivated on {domain} |
| Uninstall | Plugin deleted via admin | Plugin "Dev & License Status" Uninstalled on {domain} |

All notification emails are sent as `text/plain; charset=UTF-8`. The body includes the client domain (sanitized) and license key. Failed sends are logged with `error_log()`.

---

## Uninstall Behavior

When the plugin is deleted through the WordPress admin:

1. A notification email is sent to the developer with the client domain and license key.
2. Both stored options (`dev_license_check_license_code` and `dev_license_check_client_domain`) are removed from the database.

The uninstall handler is a standalone file executed directly by WordPress -- it does not depend on the bootstrap.

---

## Testing

```bash
# Install dev dependencies
composer install

# Run the full test suite
vendor/bin/phpunit

# Run unit tests only
vendor/bin/phpunit --testsuite Unit

# Run property-based tests only
vendor/bin/phpunit --testsuite Property
```

### Test Suite

| Suite | Tests | Description |
|---|---|---|
| Unit | CTA rendering | Verifies link protocols, target attributes, dashicon classes |
| Unit | Admin menu registration | Verifies menu title, icon, position, capability |
| Unit | Module integrity | Smoke tests for file existence, constants, plugin header |
| Property | Activation idempotency | Pre-stored keys remain unchanged after re-activation |
| Property | HTML escaping | Special characters are properly escaped in rendered output |
| Property | Display completeness | Domain and license key appear in admin and shortcode output |
| Property | Conditional enqueue | Styles load only on the plugin admin page |
| Property | Email subject | Subject contains event type and client domain |
| Property | Email body | Body contains sanitized domain and license key |
| Property | Failure logging | `error_log()` called with domain and event on mail failure |

Each property-based test runs a minimum of 100 iterations with randomized inputs.

---

## License

See [LICENSE](LICENSE) for details.

---

<p align="center">
  <strong>Ramon Logan Jr.</strong><br/>
  <a href="https://www.ramonloganjr.com/">www.ramonloganjr.com</a>
</p>
