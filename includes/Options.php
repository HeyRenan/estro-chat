<?php

declare(strict_types=1);

namespace EstroChat;

if (!defined('ABSPATH')) {
    exit;
}

final class Options
{
    public const STYLES = ['icon', 'pill'];
    public const POSITIONS = ['right', 'left'];
    public const SHAPES = ['round', 'rounded', 'square'];
    public const ANIMATIONS = ['none', 'pulse', 'float'];
    public const VISIBILITY_MODES = ['all', 'exclude', 'include'];

    /**
     * Return default plugin options.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        $base = [
            'enabled'         => true,
            'phone'           => '',
            'message'         => '',
            'style'           => 'icon',
            'button_label'    => '',
            'tooltip_text'    => '',
            'tooltip_always'  => false,
            'aria_label'      => '',
            'position'        => 'right',
            'shape'           => 'round',
            'bg_color'        => '#15803d',
            'size'            => 56,
            'offset_x'        => 20,
            'offset_y'        => 20,
            'z_index'         => 9990,
            'animation'       => 'none',
            'show_desktop'    => true,
            'show_mobile'     => true,
            'delay_seconds'   => 0,
            'open_new_tab'    => true,
            'hide_for_logged' => false,
            'visibility_mode' => 'all',
            'visibility_ids'  => '',
            'excluded_types'  => [],
            'track_events'    => true,
            'event_name'      => 'whatsapp_click',
            'custom_css'      => '',
        ];

        $filtered = apply_filters('estro_chat_defaults', $base);

        return is_array($filtered) ? array_merge($base, $filtered) : $base;
    }

    /**
     * Retrieve sanitized plugin options merged with defaults.
     *
     * @return array<string, mixed>
     */
    public static function get(): array
    {
        $saved = get_option(ESTRO_CHAT_OPTION, null);
        $options = (is_array($saved) && $saved !== []) ? self::sanitize($saved) : self::defaults();
        $filtered = apply_filters('estro_chat_options', $options);

        if (is_array($filtered) && $filtered !== $options) {
            return self::sanitize($filtered);
        }

        return $options;
    }

    /**
     * Sanitize and normalize plugin options.
     *
     * @return array<string, mixed>
     */
    public static function sanitize(mixed $input): array
    {
        $defaults = self::defaults();

        if (!is_array($input)) {
            return $defaults;
        }

        $style = self::sanitizeEnum($input['style'] ?? null, self::STYLES, (string) $defaults['style']);
        $position = self::sanitizeEnum($input['position'] ?? null, self::POSITIONS, (string) $defaults['position']);
        $shape = self::sanitizeEnum($input['shape'] ?? null, self::SHAPES, (string) $defaults['shape']);
        $animation = self::sanitizeEnum($input['animation'] ?? null, self::ANIMATIONS, (string) $defaults['animation']);
        $visibilityMode = self::sanitizeEnum(
            $input['visibility_mode'] ?? null,
            self::VISIBILITY_MODES,
            (string) $defaults['visibility_mode']
        );

        $ids = self::parseIdList(self::scalarString($input['visibility_ids'] ?? null));
        $excludedTypes = [];
        if (isset($input['excluded_types']) && is_array($input['excluded_types'])) {
            foreach ($input['excluded_types'] as $type) {
                $slug = sanitize_key(self::scalarString($type));
                if ($slug !== '') {
                    $excludedTypes[] = $slug;
                }
            }
            $excludedTypes = array_values(array_unique($excludedTypes));
        }

        $rawEvent = strtolower(self::scalarString($input['event_name'] ?? null));
        $eventName = (string) preg_replace('/[^a-z0-9_]+/', '_', $rawEvent);
        $eventName = (string) preg_replace('/^[^a-z]+/', '', $eventName);
        $eventName = trim(mb_substr($eventName, 0, 40), '_');
        if ($eventName === '') {
            $eventName = (string) $defaults['event_name'];
        }

        return [
            'enabled'         => self::sanitizeBool($input, 'enabled', (bool) $defaults['enabled']),
            'phone'           => self::sanitizePhone(self::scalarString($input['phone'] ?? null)),
            'message'         => self::sanitizeTextarea($input['message'] ?? null, 500),
            'style'           => $style,
            'button_label'    => self::sanitizeText($input['button_label'] ?? null, 40),
            'tooltip_text'    => self::sanitizeText($input['tooltip_text'] ?? null, 80),
            'tooltip_always'  => self::sanitizeBool($input, 'tooltip_always', (bool) $defaults['tooltip_always']),
            'aria_label'      => self::sanitizeText($input['aria_label'] ?? null, 80),
            'position'        => $position,
            'shape'           => $shape,
            'bg_color'        => Styles::normalizeHex(self::scalarString($input['bg_color'] ?? null), (string) $defaults['bg_color']),
            'size'            => self::clampInt($input['size'] ?? null, 44, 76, (int) $defaults['size']),
            'offset_x'        => self::clampInt($input['offset_x'] ?? null, 8, 80, (int) $defaults['offset_x']),
            'offset_y'        => self::clampInt($input['offset_y'] ?? null, 8, 160, (int) $defaults['offset_y']),
            'z_index'         => self::clampInt($input['z_index'] ?? null, 10, 999999, (int) $defaults['z_index']),
            'animation'       => $animation,
            'show_desktop'    => self::sanitizeBool($input, 'show_desktop', (bool) $defaults['show_desktop']),
            'show_mobile'     => self::sanitizeBool($input, 'show_mobile', (bool) $defaults['show_mobile']),
            'delay_seconds'   => self::clampInt($input['delay_seconds'] ?? null, 0, 30, (int) $defaults['delay_seconds']),
            'open_new_tab'    => self::sanitizeBool($input, 'open_new_tab', (bool) $defaults['open_new_tab']),
            'hide_for_logged' => self::sanitizeBool($input, 'hide_for_logged', (bool) $defaults['hide_for_logged']),
            'visibility_mode' => $visibilityMode,
            'visibility_ids'  => implode(', ', $ids),
            'excluded_types'  => $excludedTypes,
            'track_events'    => self::sanitizeBool($input, 'track_events', (bool) $defaults['track_events']),
            'event_name'      => $eventName,
            'custom_css'      => Styles::sanitizeCss(self::scalarString($input['custom_css'] ?? null)),
        ];
    }

    /**
     * Normalize phone number to E.164 digits only (max 15 digits, no leading zeros).
     */
    public static function sanitizePhone(string $raw): string
    {
        $digits = ltrim((string) preg_replace('/\D+/', '', $raw), '0');

        return substr($digits, 0, 15);
    }

    /**
     * Parse comma/space-separated positive integer IDs.
     *
     * @return array<int, int>
     */
    public static function parseIdList(string $raw): array
    {
        $parts = preg_split('/[\s,;]+/', trim($raw)) ?: [];
        $ids = [];

        foreach ($parts as $part) {
            if ($part === '' || !ctype_digit($part)) {
                continue;
            }
            $id = (int) $part;
            if ($id > 0) {
                $ids[] = $id;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * Build the wa.me URL with optional {page_title} and {page_url} placeholders.
     *
     * @param array<string, mixed> $options
     */
    public static function buildWhatsAppUrl(array $options, string $pageTitle = '', string $pageUrl = ''): string
    {
        $phone = self::sanitizePhone(self::scalarString($options['phone'] ?? null));
        if ($phone === '') {
            return '';
        }

        $url = 'https://wa.me/' . $phone;
        $message = trim(self::scalarString($options['message'] ?? null));

        if ($message !== '') {
            $normalized = trim((string) preg_replace('/[\r\n]+/', ' ', $message));
            $resolved = strtr($normalized, [
                '{page_title}' => $pageTitle,
                '{page_url}'   => $pageUrl,
            ]);
            $url .= '?text=' . rawurlencode($resolved);
        }

        return (string) apply_filters('estro_chat_whatsapp_url', $url, $options, $pageTitle, $pageUrl);
    }

    /**
     * Resolve CSS border-radius value for a button shape preset.
     */
    public static function shapeRadius(string $shape): string
    {
        return match ($shape) {
            'rounded' => '14px',
            'square'  => '4px',
            default   => '999px',
        };
    }

    public static function sanitizeCss(string $css): string
    {
        return Styles::sanitizeCss($css);
    }

    public static function contrastColor(string $hexColor, string $light = '#ffffff', string $dark = '#0f172a'): string
    {
        return Styles::contrastColor($hexColor, $light, $dark);
    }

    /**
     * @param array<mixed, mixed> $input
     */
    private static function sanitizeBool(array $input, string $key, bool $default): bool
    {
        return array_key_exists($key, $input) ? !empty($input[$key]) : $default;
    }

    private static function sanitizeText(mixed $value, int $maxLen): string
    {
        return mb_substr(sanitize_text_field(self::scalarString($value)), 0, $maxLen);
    }

    private static function sanitizeTextarea(mixed $value, int $maxLen): string
    {
        return mb_substr(sanitize_textarea_field(self::scalarString($value)), 0, $maxLen);
    }

    /**
     * @param array<int, string> $allowed
     */
    private static function sanitizeEnum(mixed $value, array $allowed, string $fallback): string
    {
        $candidate = self::scalarString($value, $fallback);

        return in_array($candidate, $allowed, true) ? $candidate : $fallback;
    }

    private static function clampInt(mixed $value, int $min, int $max, int $fallback): int
    {
        if (!is_scalar($value)) {
            return $fallback;
        }

        $str = trim((string) $value);
        if ($str === '' || !is_numeric($str)) {
            return $fallback;
        }

        return max($min, min($max, (int) $str));
    }

    private static function scalarString(mixed $value, string $fallback = ''): string
    {
        return is_scalar($value) ? (string) $value : $fallback;
    }
}
