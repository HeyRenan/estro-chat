<?php
/**
 * Plugin Name:       Estro Chat
 * Plugin URI:        https://github.com/HeyRenan/estro-chat
 * Description:       Lightweight, zero-dependency floating WhatsApp button with live preview, smart page rules, WCAG auto-contrast, and GA4/GTM click tracking.
 * Version:           1.0.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Renan Cordeiro
 * Author URI:        https://github.com/HeyRenan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       estro-chat
 * Domain Path:       /languages
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('ESTRO_CHAT_VERSION', '1.0.0');
define('ESTRO_CHAT_FILE', __FILE__);
define('ESTRO_CHAT_DIR', plugin_dir_path(__FILE__));
define('ESTRO_CHAT_URL', plugin_dir_url(__FILE__));
define('ESTRO_CHAT_OPTION', 'estro_chat_settings');

require_once ESTRO_CHAT_DIR . 'includes/Styles.php';
require_once ESTRO_CHAT_DIR . 'includes/Options.php';
require_once ESTRO_CHAT_DIR . 'includes/AdminPage.php';
require_once ESTRO_CHAT_DIR . 'includes/ButtonRenderer.php';

register_activation_hook(__FILE__, static function (): void {
    if (get_option(ESTRO_CHAT_OPTION, null) === null) {
        add_option(ESTRO_CHAT_OPTION, EstroChat\Options::defaults(), '', true);
    }
});

add_action('init', static function (): void {
    if (is_textdomain_loaded('estro-chat')) {
        return;
    }

    $locale = sanitize_file_name(determine_locale());
    if (defined('WP_LANG_DIR')) {
        $langDir = WP_LANG_DIR . '/plugins/estro-chat-' . $locale;
        if (is_readable($langDir . '.l10n.php') || is_readable($langDir . '.mo')) {
            return;
        }
    }

    $l10nFile = ESTRO_CHAT_DIR . 'languages/estro-chat-' . $locale . '.l10n.php';
    if (is_readable($l10nFile)) {
        load_textdomain('estro-chat', $l10nFile, $locale);
    }
});

(new EstroChat\AdminPage())->register();
(new EstroChat\ButtonRenderer())->register();
