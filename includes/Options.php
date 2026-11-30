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

        $size = self::clampInt($input['size'] ?? null, 44, 76, (int) $defaults['size']);
        $offsetX = self::clampInt($input['offset_x'] ?? null, 8, 80, (int) $defaults['offset_x']);
        $offsetY = self::clampInt($input['offset_y'] ?? null, 8, 160, (int) $defaults['offset_y']);
        $zIndex = self::clampInt($input['z_index'] ?? null, 10, 999999, (int) $defaults['z_index']);
        $delaySeconds = self::clampInt($input['delay_seconds'] ?? null, 0, 30, (int) $defaults['delay_seconds']);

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
            'enabled'         => array_key_exists('enabled', $input) ? !empty($input['enabled']) : (bool) $defaults['enabled'],
            'phone'           => self::sanitizePhone(self::scalarString($input['phone'] ?? null)),
            'message'         => mb_substr(sanitize_textarea_field(self::scalarString($input['message'] ?? null)), 0, 500),
            'style'           => $style,
            'button_label'    => mb_substr(sanitize_text_field(self::scalarString($input['button_label'] ?? null)), 0, 40),
            'tooltip_text'    => mb_substr(sanitize_text_field(self::scalarString($input['tooltip_text'] ?? null)), 0, 80),
            'tooltip_always'  => array_key_exists('tooltip_always', $input) ? !empty($input['tooltip_always']) : (bool) $defaults['tooltip_always'],
            'aria_label'      => mb_substr(sanitize_text_field(self::scalarString($input['aria_label'] ?? null)), 0, 80),
            'position'        => $position,
            'shape'           => $shape,
            'bg_color'        => self::normalizeHex(self::scalarString($input['bg_color'] ?? null), (string) $defaults['bg_color']),
            'size'            => $size,
            'offset_x'        => $offsetX,
            'offset_y'        => $offsetY,
            'z_index'         => $zIndex,
            'animation'       => $animation,
            'show_desktop'    => array_key_exists('show_desktop', $input) ? !empty($input['show_desktop']) : (bool) $defaults['show_desktop'],
            'show_mobile'     => array_key_exists('show_mobile', $input) ? !empty($input['show_mobile']) : (bool) $defaults['show_mobile'],
            'delay_seconds'   => $delaySeconds,
            'open_new_tab'    => array_key_exists('open_new_tab', $input) ? !empty($input['open_new_tab']) : (bool) $defaults['open_new_tab'],
            'hide_for_logged' => array_key_exists('hide_for_logged', $input) ? !empty($input['hide_for_logged']) : (bool) $defaults['hide_for_logged'],
            'visibility_mode' => $visibilityMode,
            'visibility_ids'  => implode(', ', $ids),
            'excluded_types'  => $excludedTypes,
            'track_events'    => array_key_exists('track_events', $input) ? !empty($input['track_events']) : (bool) $defaults['track_events'],
            'event_name'      => $eventName,
            'custom_css'      => self::sanitizeCss(self::scalarString($input['custom_css'] ?? null)),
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

    /**
     * Strip HTML tags, comments, and unsafe CSS directives iteratively.
     */
    public static function sanitizeCss(string $css): string
    {
        $clean = mb_substr($css, 0, 10000);
        $stripped = preg_replace('/<script\b[^>]*>[\s\S]*?<\/script>/i', '', $clean);
        if (is_string($stripped)) {
            $clean = $stripped;
        }
        $stripped = preg_replace('/<\/?\s*(?:style|script)\b[^>]*>/i', '', $clean);
        if (is_string($stripped)) {
            $clean = $stripped;
        }
        $stripped = preg_replace('/\/\*[\s\S]*?\*\//', '', $clean);
        if (is_string($stripped)) {
            $clean = $stripped;
        }
        $clean = str_replace('<', '', $clean);

        $pattern = '/<\/?\s*style|javascript\s*:|vbscript\s*:|data\s*:|expression\s*\(|@import\b|-moz-binding\s*:|behavior\s*:/i';

        $decoded = self::decodeCssEscapes($clean);
        if ($decoded !== $clean && preg_match($pattern, $decoded) === 1) {
            $clean = $decoded;
        }

        do {
            $previous = $clean;
            $result = preg_replace($pattern, '', $clean);
            if (!is_string($result)) {
                break;
            }
            $clean = $result;
        } while ($clean !== $previous);

        return trim($clean);
    }

    private static function decodeCssEscapes(string $css): string
    {
        $decoded = preg_replace_callback(
            '/\\\\([0-9a-fA-F]{1,6})\s?/',
            static function (array $m): string {
                $code = (int) hexdec($m[1]);
                if ($code > 0 && $code <= 0x10FFFF && ($code < 0xD800 || $code > 0xDFFF)) {
                    $char = mb_chr($code, 'UTF-8');
                    if (is_string($char)) {
                        return $char;
                    }
                }
                return '';
            },
            $css
        );

        $step = is_string($decoded) ? $decoded : $css;
        $unslashed = preg_replace('/\\\\([^\r\n])/', '$1', $step);

        return is_string($unslashed) ? $unslashed : $step;
    }

    /**
     * Pick light or dark foreground hex color using WCAG 2.1 relative luminance.
     */
    public static function contrastColor(string $hexColor, string $light = '#ffffff', string $dark = '#0f172a'): string
    {
        $expanded = self::normalizeHex($hexColor, '');

        if ($expanded === '') {
            return $dark;
        }

        $clean = ltrim($expanded, '#');
        $channels = [
            hexdec(substr($clean, 0, 2)) / 255,
            hexdec(substr($clean, 2, 2)) / 255,
            hexdec(substr($clean, 4, 2)) / 255,
        ];

        $linear = array_map(
            static fn (float $c): float => $c <= 0.04045 ? $c / 12.92 : (($c + 0.055) / 1.055) ** 2.4,
            $channels
        );

        $luminance = 0.2126 * $linear[0] + 0.7152 * $linear[1] + 0.0722 * $linear[2];

        return $luminance < 0.198 ? $light : $dark;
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

        $int = (int) $str;

        return max($min, min($max, $int));
    }

    private static function scalarString(mixed $value, string $fallback = ''): string
    {
        return is_scalar($value) ? (string) $value : $fallback;
    }

    private static function normalizeHex(string $value, string $fallback): string
    {
        $trimmed = trim($value);
        if ($trimmed !== '' && preg_match('/^([A-Fa-f0-9]{3}|[A-Fa-f0-9]{6})$/', $trimmed) === 1) {
            $trimmed = '#' . $trimmed;
        }

        $sanitized = sanitize_hex_color($trimmed);

        if (!is_string($sanitized) || $sanitized === '') {
            return $fallback;
        }

        $clean = ltrim($sanitized, '#');
        if (strlen($clean) === 3) {
            return strtolower('#' . $clean[0] . $clean[0] . $clean[1] . $clean[1] . $clean[2] . $clean[2]);
        }

        return strtolower($sanitized);
    }
}
