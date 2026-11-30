<?php

declare(strict_types=1);

namespace EstroChat;

if (!defined('ABSPATH')) {
    exit;
}

final class ButtonRenderer
{
    public function register(): void
    {
        add_action('wp_head', [$this, 'renderNoscriptFallback']);
        add_action('wp_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('wp_footer', [$this, 'renderButton']);
    }

    public function renderNoscriptFallback(): void
    {
        $options = Options::get();

        if (!$this->shouldRender($options) || (int) $options['delay_seconds'] <= 0) {
            return;
        }

        echo "<noscript><style>.estro-chat--delayed{opacity:1;visibility:visible;pointer-events:auto;transform:none;}</style></noscript>\n";
    }

    /**
     * Determine whether the floating button should render for the current request.
     *
     * @param array<string, mixed>|null $options
     */
    public function shouldRender(?array $options = null): bool
    {
        $options ??= Options::get();
        $shouldRender = true;
        $currentPostId = $this->resolveCurrentPostId();

        if (is_admin() || empty($options['enabled'])) {
            $shouldRender = false;
        } elseif (Options::sanitizePhone((string) ($options['phone'] ?? '')) === '') {
            $shouldRender = false;
        } elseif (empty($options['show_desktop']) && empty($options['show_mobile'])) {
            $shouldRender = false;
        } elseif (!empty($options['hide_for_logged']) && is_user_logged_in()) {
            $shouldRender = false;
        } elseif (
            is_singular()
            && !empty($options['excluded_types'])
            && in_array((string) get_post_type($currentPostId > 0 ? $currentPostId : null), (array) $options['excluded_types'], true)
        ) {
            $shouldRender = false;
        } else {
            $mode = (string) ($options['visibility_mode'] ?? 'all');
            $ids = Options::parseIdList((string) ($options['visibility_ids'] ?? ''));

            if ($mode === 'exclude' && $currentPostId > 0 && in_array($currentPostId, $ids, true)) {
                $shouldRender = false;
            } elseif ($mode === 'include' && ($currentPostId === 0 || !in_array($currentPostId, $ids, true))) {
                $shouldRender = false;
            }
        }

        return (bool) apply_filters('estro_chat_should_render', $shouldRender, $options);
    }

    public function enqueueAssets(): void
    {
        $options = Options::get();

        if (!$this->shouldRender($options)) {
            return;
        }

        wp_enqueue_style(
            'estro-chat-styles',
            ESTRO_CHAT_URL . 'assets/estro-chat.css',
            [],
            ESTRO_CHAT_VERSION
        );

        $bg = (string) $options['bg_color'];
        $fg = Options::contrastColor($bg);
        $border = $fg === '#ffffff' ? 'rgb(255 255 255 / 0.16)' : 'rgb(15 23 42 / 0.12)';

        $vars = [
            '--ec-bg'       => $bg,
            '--ec-fg'       => $fg,
            '--ec-border'   => $border,
            '--ec-size'     => ((int) $options['size']) . 'px',
            '--ec-radius'   => Options::shapeRadius((string) $options['shape']),
            '--ec-offset-x' => ((int) $options['offset_x']) . 'px',
            '--ec-offset-y' => ((int) $options['offset_y']) . 'px',
            '--ec-z-index'  => (string) ((int) $options['z_index']),
        ];

        $filteredVars = apply_filters('estro_chat_css_vars', $vars, $options);
        if (is_array($filteredVars)) {
            $vars = $filteredVars;
        }

        $declarations = '';
        foreach ($vars as $prop => $val) {
            if (!is_string($prop) || !preg_match('/^--[a-zA-Z0-9-]+$/', $prop) || !is_scalar($val)) {
                continue;
            }
            $safeVal = str_replace(['<', '>', '{', '}', ';'], '', Options::sanitizeCss((string) $val));
            if ($safeVal !== '') {
                $declarations .= $prop . ': ' . $safeVal . ';';
            }
        }

        $inlineCss = '.estro-chat{' . $declarations . '}';

        if (!empty($options['custom_css'])) {
            $inlineCss .= "\n" . Options::sanitizeCss((string) $options['custom_css']);
        }

        wp_add_inline_style('estro-chat-styles', $inlineCss);

        if ((int) $options['delay_seconds'] > 0 || !empty($options['track_events'])) {
            wp_enqueue_script(
                'estro-chat-script',
                ESTRO_CHAT_URL . 'assets/estro-chat.js',
                [],
                ESTRO_CHAT_VERSION,
                [
                    'in_footer' => true,
                    'strategy'  => 'defer',
                ]
            );
        }
    }

    public function renderButton(): void
    {
        $options = Options::get();

        if (!$this->shouldRender($options)) {
            return;
        }

        $pageTitle = html_entity_decode(wp_get_document_title(), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $pageUrl = $this->resolveCurrentUrl();
        $url = Options::buildWhatsAppUrl($options, $pageTitle, $pageUrl);

        if ($url === '') {
            return;
        }

        $style = (string) $options['style'];
        $position = (string) $options['position'];
        $animation = (string) $options['animation'];
        $delay = (int) $options['delay_seconds'];
        $tooltip = trim((string) $options['tooltip_text']);
        $buttonLabel = trim((string) $options['button_label']);
        if ($buttonLabel === '') {
            $buttonLabel = __('Chat with us', 'estro-chat');
        }

        $ariaLabel = trim((string) $options['aria_label']);
        if ($ariaLabel === '') {
            if ($style === 'pill') {
                $ariaLabel = stripos($buttonLabel, 'whatsapp') === false
                    /* translators: %s: button label text. */
                    ? sprintf(__('%s — WhatsApp', 'estro-chat'), $buttonLabel)
                    : $buttonLabel;
            } else {
                $ariaLabel = __('Chat on WhatsApp', 'estro-chat');
            }
        }

        $classes = [
            'estro-chat',
            'estro-chat--' . $position,
            'estro-chat--' . $style,
        ];

        if ($animation !== 'none') {
            $classes[] = 'estro-chat--anim-' . $animation;
        }
        if (empty($options['show_desktop'])) {
            $classes[] = 'estro-chat--hide-desktop';
        }
        if (empty($options['show_mobile'])) {
            $classes[] = 'estro-chat--hide-mobile';
        }
        if ($tooltip !== '' && !empty($options['tooltip_always'])) {
            $classes[] = 'estro-chat--tooltip-always';
        }
        if ($delay > 0) {
            $classes[] = 'estro-chat--delayed';
        }

        $hasDelay = $delay > 0;
        $hasTrack = !empty($options['track_events']);
        $openNewTab = !empty($options['open_new_tab']);
        ?>
        <div
            class="<?php echo esc_attr(implode(' ', $classes)); ?>"
            data-estro-chat
            <?php if ($hasDelay) : ?>
                data-delay="<?php echo esc_attr((string) $delay); ?>"
            <?php endif; ?>
            <?php if ($hasTrack) : ?>
                data-track="1"
                data-event="<?php echo esc_attr((string) $options['event_name']); ?>"
                data-phone="<?php echo esc_attr((string) $options['phone']); ?>"
            <?php endif; ?>
        ><?php if ($tooltip !== '') : ?><span id="estro-chat-tooltip" role="tooltip" class="estro-chat__tooltip"><?php echo esc_html($tooltip); ?></span><?php endif; ?><a
                class="estro-chat__btn"
                href="<?php echo esc_url($url); ?>"
                aria-label="<?php echo esc_attr($ariaLabel); ?>"
                <?php if ($tooltip !== '') : ?>
                    aria-describedby="estro-chat-tooltip"
                <?php endif; ?>
                <?php if ($openNewTab) : ?>
                    target="_blank" rel="noopener noreferrer"
                <?php endif; ?>
            ><svg class="estro-chat__icon" viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12.04 2a9.9 9.9 0 0 0-8.57 14.84L2.2 21.8l5.1-1.33A9.9 9.9 0 1 0 12.04 2Zm5.78 14c-.24.68-1.4 1.3-1.94 1.38-.5.07-1.13.1-1.82-.12-.42-.13-.96-.31-1.65-.61-2.9-1.26-4.8-4.18-4.95-4.38-.14-.19-1.18-1.57-1.18-3s.75-2.13 1.01-2.42c.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.66.5.24.58.82 2 .9 2.15.07.15.12.32.02.52-.1.19-.15.32-.29.49-.15.17-.31.38-.44.51-.15.14-.3.3-.13.59.17.29.76 1.25 1.63 2.02 1.12 1 2.07 1.31 2.36 1.46.29.14.46.12.63-.08.17-.19.73-.85.92-1.14.19-.29.39-.24.66-.14.27.1 1.7.8 1.99.95.29.14.48.22.55.34.08.12.08.7-.16 1.38Z"/></svg><?php if ($style === 'pill') : ?><span class="estro-chat__label"><?php echo esc_html($buttonLabel); ?></span><?php endif; ?></a></div>
        <?php
    }

    private function resolveCurrentPostId(): int
    {
        if (function_exists('get_queried_object')) {
            $queried = get_queried_object();
            if ($queried instanceof \WP_Post) {
                return (int) $queried->ID;
            }
            if ($queried !== null) {
                return 0;
            }
        }

        return (int) get_queried_object_id();
    }

    private function resolveCurrentUrl(): string
    {
        if (is_singular()) {
            $postId = $this->resolveCurrentPostId();
            $permalink = get_permalink($postId > 0 ? $postId : null);
            if (is_string($permalink) && $permalink !== '') {
                return $permalink;
            }
        }

        if (function_exists('is_search') && is_search() && function_exists('get_search_link')) {
            $searchUrl = get_search_link();
            if (is_string($searchUrl) && $searchUrl !== '') {
                return $searchUrl;
            }
        }

        global $wp;
        if (is_object($wp) && isset($wp->request) && is_string($wp->request) && $wp->request !== '') {
            return home_url('/' . ltrim($wp->request, '/'));
        }

        if (isset($_SERVER['REQUEST_URI']) && is_string($_SERVER['REQUEST_URI'])) {
            $uri = sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI']));
            $query = wp_parse_url($uri, PHP_URL_QUERY);
            if (is_string($query) && $query !== '') {
                return home_url('/?' . $query);
            }
        }

        return home_url('/');
    }
}
