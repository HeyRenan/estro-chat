# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [1.0.0] - 2026-11-27

### Added
- Initial release of Estro Chat (`Options`, `AdminPage`, `ButtonRenderer`).
- Real-time Vanilla JS Live Preview in **Settings → Estro Chat** with Desktop/Mobile viewport switch and live test link.
- Icon-only and Pill styles, optional tooltip (hover/focus or always visible), 4 starter presets, and WCAG 2.1 auto-contrast.
- Pre-filled WhatsApp message builder with `{page_title}` and `{page_url}` placeholders.
- Visibility controls (desktop/mobile, logged-in users, entrance delay, include/exclude IDs, excluded public post types).
- GTM (`dataLayer`), GA4 (`gtag`), and `estro-chat:click` event tracking with zero frontend JS when delay and tracking are disabled.
- JSON Export & Import, sanitized Custom CSS, developer filter hooks, `pt_BR` translations, and CI/Release GitHub workflows.
