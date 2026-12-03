<?php
/**
 * Plugin Name:       Sutil Chat
 * Plugin URI:        https://github.com/HeyRenan/sutil-chat
 * Description:       Lightweight, zero-dependency floating WhatsApp button with live preview, smart page rules, WCAG auto-contrast, and GA4/GTM click tracking.
 * Version:           1.1.0
 * Requires at least: 6.7
 * Requires PHP:      8.1
 * Author:            Renan Cordeiro
 * Author URI:        https://github.com/HeyRenan
 * License:           GPL-2.0-or-later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       sutil-chat
 */

declare(strict_types=1);

if (!defined('ABSPATH')) {
    exit;
}

define('SUTIL_CHAT_VERSION', '1.1.0');
define('SUTIL_CHAT_FILE', __FILE__);
define('SUTIL_CHAT_DIR', plugin_dir_path(__FILE__));
define('SUTIL_CHAT_URL', plugin_dir_url(__FILE__));
define('SUTIL_CHAT_OPTION', 'sutil_chat_settings');

require_once SUTIL_CHAT_DIR . 'includes/Styles.php';
require_once SUTIL_CHAT_DIR . 'includes/Options.php';
require_once SUTIL_CHAT_DIR . 'includes/AdminPage.php';
require_once SUTIL_CHAT_DIR . 'includes/ButtonRenderer.php';

register_activation_hook(__FILE__, static function (): void {
    if (get_option(SUTIL_CHAT_OPTION, null) === null) {
        add_option(SUTIL_CHAT_OPTION, SutilChat\Options::defaults(), '', true);
    }
});

(new SutilChat\AdminPage())->register();
(new SutilChat\ButtonRenderer())->register();
