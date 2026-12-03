=== Sutil Chat ===
Contributors: heyrenan
Tags: whatsapp, floating button, chat button, click to chat, analytics
Requires at least: 6.7
Tested up to: 7.1
Requires PHP: 8.1
Stable tag: 1.1.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Lightweight, zero-dependency floating WhatsApp button with live preview, smart page rules, WCAG auto-contrast, and GA4/GTM click tracking.

== Description ==

Sutil Chat adds a clean, accessible floating WhatsApp button to your WordPress site without heavy builders, upsells, or bloated scripts.

Sutil Chat is an independent plugin and is not affiliated with or endorsed by WhatsApp or Meta.

= Features =

* 2 button styles: Icon only and Pill with text, plus optional floating tooltip (hover or always visible)
* 4 one-click starter presets (WhatsApp Green, Support Pill, Midnight Dark, Minimal Clean)
* Real-time Vanilla JS preview in **Settings -> Sutil Chat** with Desktop and Mobile viewports
* Pre-filled message templates with `{page_title}` and `{page_url}` placeholders
* Automatic WCAG relative-luminance contrast for icons and pill labels
* Shape, position, size, margins, z-index, and `prefers-reduced-motion`-safe animations
* Display rules: desktop/mobile toggles, hide for logged-in users, entrance delay, include/exclude IDs, and exclude post types
* Built-in GTM (`dataLayer`), GA4 (`gtag`), and `sutil-chat:click` event tracking
* JSON settings Export/Import and nonce-protected Reset to Defaults
* Clean footprint: single autoloaded option and complete removal on uninstall

= External services =

When a visitor clicks the floating button, their browser opens a `https://wa.me/` link hosted by WhatsApp (Meta) containing the configured phone number and optional pre-filled message. No external scripts are loaded and no data is sent to WhatsApp unless a visitor clicks the button. See [WhatsApp Terms of Service](https://www.whatsapp.com/legal/terms-of-service) and [WhatsApp Privacy Policy](https://www.whatsapp.com/legal/privacy-policy).

== Installation ==

1. Upload the `sutil-chat` folder to `/wp-content/plugins/` or install via the plugin ZIP.
2. Activate the plugin through the **Plugins** menu in WordPress.
3. Open **Settings -> Sutil Chat**, enter your WhatsApp number, and save.

== Frequently Asked Questions ==

= Does Sutil Chat add extra database queries or frontend JavaScript? =
No extra database queries are added because `sutil_chat_settings` is autoloaded. Frontend JavaScript is only enqueued when an entrance delay (> 0s) or click tracking is enabled.

= How should I format the WhatsApp number? =
Enter digits only with country and area code (E.164), such as `5511999999999`. Sutil Chat automatically strips spaces, `+`, and punctuation.

== Screenshots ==

1. Sutil Chat settings page with starter presets, WhatsApp link tester, and live preview.
2. Page targeting rules, mobile live preview, and GA4 / GTM click-tracking settings.
3. Floating Support Pill WhatsApp button rendered cleanly on the frontend.

== Changelog ==

= 1.1.0 =
* Rebranded to **Sutil Chat** (`sutil-chat`) under the Sutil plugin suite.
* Removed the Custom CSS field to comply with WordPress.org arbitrary code guidelines.
* Removed bundled translation files so translations are managed via translate.wordpress.org.

= 1.0.0 =
* Initial public release.
