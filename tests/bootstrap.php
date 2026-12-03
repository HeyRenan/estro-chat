<?php

declare(strict_types=1);

define('ABSPATH', __DIR__ . '/../');
define('SUTIL_CHAT_VERSION', '1.1.0');
define('SUTIL_CHAT_FILE', dirname(__DIR__) . '/sutil-chat.php');
define('SUTIL_CHAT_DIR', dirname(__DIR__) . '/');
define('SUTIL_CHAT_URL', 'https://example.test/wp-content/plugins/sutil-chat/');
define('SUTIL_CHAT_OPTION', 'sutil_chat_settings');

$GLOBALS['sc_test_options'] = [];
$GLOBALS['sc_test_actions'] = [];
$GLOBALS['sc_test_filters'] = [];
$GLOBALS['sc_test_enqueued_styles'] = [];
$GLOBALS['sc_test_enqueued_scripts'] = [];
$GLOBALS['sc_test_inline_styles'] = [];
$GLOBALS['sc_test_can_manage'] = true;
$GLOBALS['sc_test_is_admin'] = false;
$GLOBALS['sc_test_is_logged_in'] = false;
$GLOBALS['sc_test_is_singular'] = false;
$GLOBALS['sc_test_post_type'] = 'page';
$GLOBALS['sc_test_queried_object'] = null;
$GLOBALS['sc_test_is_search'] = false;
$GLOBALS['sc_test_search_link'] = 'https://example.test/?s=demo';

class WP_Post
{
    public int $ID;
    public string $post_type;

    public function __construct(int $id, string $postType = 'page')
    {
        $this->ID = $id;
        $this->post_type = $postType;
    }
}
$GLOBALS['sc_test_document_title'] = 'Contact Page';
$GLOBALS['sc_test_permalink'] = 'https://example.test/contact/';
$GLOBALS['sc_test_post_types'] = [];

function apply_filters(string $hook, mixed $value, mixed ...$args): mixed
{
    foreach ($GLOBALS['sc_test_filters'][$hook] ?? [] as $callback) {
        $value = $callback($value, ...$args);
    }

    return $value;
}

function add_action(string $hook, callable|array $callback, int $priority = 10, int $args = 1): bool
{
    $GLOBALS['sc_test_actions'][$hook][] = $callback;
    return true;
}

function add_filter(string $hook, callable|array $callback, int $priority = 10, int $args = 1): bool
{
    $GLOBALS['sc_test_filters'][$hook][] = $callback;
    return true;
}

function plugin_basename(string $file): string
{
    return 'sutil-chat/sutil-chat.php';
}

function get_option(string $name, mixed $default = false): mixed
{
    return array_key_exists($name, $GLOBALS['sc_test_options'])
        ? $GLOBALS['sc_test_options'][$name]
        : $default;
}

function update_option(string $name, mixed $value, string|bool|null $autoload = null): bool
{
    $GLOBALS['sc_test_options'][$name] = $value;
    return true;
}

function absint(mixed $maybeint): int
{
    return abs((int) $maybeint);
}

function sanitize_hex_color(string $color): ?string
{
    $color = trim($color);
    if ($color === '') {
        return '';
    }
    return preg_match('|^#([A-Fa-f0-9]{3}){1,2}$|', $color) ? $color : null;
}

function sanitize_text_field(string $str): string
{
    return trim(strip_tags($str));
}

function sanitize_textarea_field(string $str): string
{
    return trim(strip_tags($str));
}

function sanitize_key(string $key): string
{
    return (string) preg_replace('/[^a-z0-9_\-]/', '', strtolower($key));
}

function wp_unslash(string|array $value): string|array
{
    return is_array($value) ? array_map('wp_unslash', $value) : stripslashes($value);
}

function wp_parse_url(string $url, int $component = -1): mixed
{
    return parse_url($url, $component);
}

function wp_strip_all_tags(string $text, bool $remove_breaks = false): string
{
    $text = (string) preg_replace('@<(script|style)[^>]*?>.*?</\\1>@si', '', $text);
    $text = strip_tags($text);
    return $remove_breaks ? trim((string) preg_replace('/[\r\n\t ]+/', ' ', $text)) : trim($text);
}

function __(string $text, string $domain = 'default'): string
{
    return $text;
}

function esc_html__(string $text, string $domain = 'default'): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr__(string $text, string $domain = 'default'): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_html_e(string $text, string $domain = 'default'): void
{
    echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr_e(string $text, string $domain = 'default'): void
{
    echo htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_html(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_attr(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function esc_url(string $url): string
{
    $stripped = (string) preg_replace('/%0[ad]/i', '', $url);
    return htmlspecialchars($stripped, ENT_QUOTES, 'UTF-8');
}

function esc_textarea(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
}

function home_url(string $path = ''): string
{
    return 'https://example.test/' . ltrim($path, '/');
}

function admin_url(string $path = ''): string
{
    return 'https://example.test/wp-admin/' . ltrim($path, '/');
}

function get_bloginfo(string $show = '', string $filter = 'raw'): string
{
    return $show === 'name' ? 'Example Site' : 'Example';
}

function is_admin(): bool
{
    return $GLOBALS['sc_test_is_admin'];
}

function is_user_logged_in(): bool
{
    return $GLOBALS['sc_test_is_logged_in'];
}

function is_singular(): bool
{
    return $GLOBALS['sc_test_is_singular'];
}

function get_post_type(int|object|null $post = null): string|false
{
    if ($post instanceof WP_Post) {
        return $post->post_type;
    }
    return $GLOBALS['sc_test_post_type'];
}

function get_queried_object(): ?object
{
    return $GLOBALS['sc_test_queried_object'];
}

function get_queried_object_id(): int
{
    return (int) ($GLOBALS['sc_test_queried_id'] ?? 0);
}

function is_search(): bool
{
    return $GLOBALS['sc_test_is_search'];
}

function get_search_link(): string
{
    return (string) $GLOBALS['sc_test_search_link'];
}

function wp_get_document_title(): string
{
    return (string) $GLOBALS['sc_test_document_title'];
}

function get_permalink(int|object|null $post = null): string|false
{
    return $GLOBALS['sc_test_permalink'];
}

/**
 * @return array<string, object>
 */
function get_post_types(array $args = [], string $output = 'names'): array
{
    return $GLOBALS['sc_test_post_types'];
}

function wp_enqueue_style(string $handle, string $src = '', array $deps = [], string|bool|null $ver = false): void
{
    $GLOBALS['sc_test_enqueued_styles'][$handle] = $src;
}

function wp_enqueue_script(string $handle, string $src = '', array $deps = [], string|bool|null $ver = false, array|bool $args = []): void
{
    $GLOBALS['sc_test_enqueued_scripts'][$handle] = $src;
}

function wp_add_inline_style(string $handle, string $data): bool
{
    $GLOBALS['sc_test_inline_styles'][$handle] = $data;
    return true;
}

function current_user_can(string $capability): bool
{
    return $GLOBALS['sc_test_can_manage'];
}

function wp_json_encode(mixed $data): string|false
{
    return json_encode($data);
}

function checked(mixed $checked, mixed $current = true, bool $display = true): string
{
    $result = (string) $checked === (string) $current ? " checked='checked'" : '';
    if ($display) {
        echo $result;
    }
    return $result;
}

function settings_fields(string $optionGroup): void
{
    echo '<input type="hidden" name="option_page" value="' . esc_attr($optionGroup) . '">';
}

function submit_button(string $text = 'Save Changes', string $type = 'primary', string $name = 'submit', bool $wrap = true): void
{
    echo '<button type="submit">' . esc_html($text) . '</button>';
}

function wp_nonce_field(string|int $action = -1, string $name = '_wpnonce', bool $referer = true, bool $display = true): string
{
    $field = '<input type="hidden" name="' . esc_attr($name) . '" value="testnonce">';
    if ($display) {
        echo $field;
    }
    return $field;
}

require_once dirname(__DIR__) . '/includes/Styles.php';
require_once dirname(__DIR__) . '/includes/Options.php';
require_once dirname(__DIR__) . '/includes/AdminPage.php';
require_once dirname(__DIR__) . '/includes/ButtonRenderer.php';
