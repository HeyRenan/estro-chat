# Estro Chat

[![CI](https://github.com/HeyRenan/estro-chat/actions/workflows/ci.yml/badge.svg)](https://github.com/HeyRenan/estro-chat/actions/workflows/ci.yml)
&nbsp;[![License: GPL v2+](https://img.shields.io/badge/license-GPL--2.0--or--later-blue.svg)](LICENSE)
&nbsp;[![WordPress 6.7+](https://img.shields.io/badge/WordPress-6.7%2B-21759b.svg)](https://wordpress.org)
&nbsp;[![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4.svg)](https://php.net)

A lightweight, zero-dependency WordPress floating WhatsApp button with a real-time side-by-side preview, WCAG auto-contrast, smart targeting rules, and GTM/GA4 click tracking.

No jQuery, zero extra database queries (`autoload = true`), zero frontend JS when delay and tracking are off, no upsells, and no bloat.

## Features

- **2 clean button styles**: `Icon only` and `Pill with text`, plus optional floating tooltip (hover/focus or always visible).
- **4 one-click presets**: `WhatsApp Green`, `Support Pill`, `Midnight Dark`, and `Minimal Clean`.
- **Real-time Live Preview**: pure Vanilla JS preview inside **Settings → Estro Chat** with Desktop/Mobile viewport toggle and live "Test WhatsApp link" button.
- **Smart message placeholders**: pre-fill messages with `{page_title}` and `{page_url}` variables.
- **Automatic WCAG contrast**: calculates relative luminance (`2.1`) for crisp icon and pill text on any background color.
- **Appearance & motion controls**: `Round`, `Rounded`, or `Square` shapes; bottom-right or bottom-left positioning; size and edge margins; `Pulse` or `Float` animations respecting `prefers-reduced-motion`.
- **Targeting & visibility rules**: desktop/mobile toggles, hide for logged-in users, entrance delay (`0–30s`), include/exclude by post/page IDs, and exclude by public post types.
- **GA4 & GTM click tracking**: pushes `dataLayer` events, calls `gtag('event', ...)`, and dispatches `estro-chat:click` on `window`.
- **Portable JSON Export & Import**: transfer settings across sites while keeping site-specific post IDs separate.
- **Clean data footprint**: single `estro_chat_settings` option, nonce-protected reset, sanitized Custom CSS, and full cleanup via `uninstall.php`.

## Installation

### From Release ZIP (recommended)

1. Download `estro-chat.zip` from [Releases](https://github.com/HeyRenan/estro-chat/releases).
2. In WordPress admin, go to **Plugins → Add New → Upload Plugin** and activate **Estro Chat**.
3. Configure at **Settings → Estro Chat**.

### Composer

```bash
composer require heyrenan/estro-chat
```

### Manual / Git

```bash
cd wp-content/plugins
git clone https://github.com/HeyRenan/estro-chat.git
```

## Developer Hooks

```php
// Override default settings
add_filter( 'estro_chat_defaults', function ( array $defaults ): array {
    $defaults['bg_color'] = '#2563eb';
    return $defaults;
} );

// Filter resolved options at runtime
add_filter( 'estro_chat_options', function ( array $options ): array {
    return $options;
} );

// Override render visibility conditionally
add_filter( 'estro_chat_should_render', function ( bool $shouldRender, array $options ): bool {
    return $shouldRender;
}, 10, 2 );

// Customize CSS custom properties injected on the frontend
add_filter( 'estro_chat_css_vars', function ( array $vars, array $options ): array {
    $vars['--ec-offset-y'] = '28px';
    return $vars;
}, 10, 2 );

// Customize the generated wa.me URL
add_filter( 'estro_chat_whatsapp_url', function ( string $url, array $options, string $pageTitle, string $pageUrl ): string {
    return $url;
}, 10, 4 );
```

## Development & Tests

```bash
find . -name '*.php' -print0 | xargs -0 -n1 php -l
node --check assets/admin.js
node --check assets/estro-chat.js
php tests/run.php
```

## Estro Suite

Zero-dependency, standalone WordPress plugins crafted with the same live-preview UI, WCAG auto-contrast, and zero-bloat DNA.

| Plugin | Purpose | Repo |
|---|---|---|
| **Estro Login** | Login screen customizer & security hygiene | [HeyRenan/estro-login](https://github.com/HeyRenan/estro-login) |
| **Estro Chat** | Floating WhatsApp button, targeting & GA4/GTM tracking | `heyrenan/estro-chat` |
| **Estro Consent** | Zero-CLS LGPD/GDPR cookie banner & Consent Mode v2 | [HeyRenan/estro-consent](https://github.com/HeyRenan/estro-consent) |

[Contributing](CONTRIBUTING.md) · [Security](SECURITY.md) · [Changelog](CHANGELOG.md)
