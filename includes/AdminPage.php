<?php

declare(strict_types=1);

namespace EstroChat;

if (!defined('ABSPATH')) {
    exit;
}

final class AdminPage
{
    private const PAGE_SLUG = 'estro-chat';
    private const OPTION_GROUP = 'estro_chat_settings_group';
    private const RESET_ACTION = 'estro_chat_reset';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addSettingsPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('admin_post_' . self::RESET_ACTION, [$this, 'handleReset']);
        add_filter('plugin_action_links_' . plugin_basename(ESTRO_CHAT_FILE), [$this, 'addActionLink']);
    }

    /**
     * @param array<int, string> $links
     * @return array<int, string>
     */
    public function addActionLink(array $links): array
    {
        $url = admin_url('options-general.php?page=' . self::PAGE_SLUG);
        $settingsLink = sprintf(
            '<a href="%s">%s</a>',
            esc_url($url),
            esc_html__('Settings', 'estro-chat')
        );

        array_unshift($links, $settingsLink);

        return $links;
    }

    public function addSettingsPage(): void
    {
        add_options_page(
            __('Estro Chat', 'estro-chat'),
            __('Estro Chat', 'estro-chat'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            ESTRO_CHAT_OPTION,
            [
                'type'              => 'array',
                'sanitize_callback' => [Options::class, 'sanitize'],
                'default'           => Options::defaults(),
            ]
        );
    }

    public function handleReset(): void
    {
        if (!current_user_can('manage_options')) {
            wp_die(esc_html__('Permission denied.', 'estro-chat'), '', ['response' => 403]);
        }

        check_admin_referer(self::RESET_ACTION);

        update_option(ESTRO_CHAT_OPTION, Options::defaults(), true);

        $redirectUrl = add_query_arg(
            'reset',
            '1',
            admin_url('options-general.php?page=' . self::PAGE_SLUG)
        );

        wp_safe_redirect($redirectUrl);
        exit;
    }

    public function enqueueAssets(string $hook): void
    {
        if ($hook !== 'settings_page_' . self::PAGE_SLUG) {
            return;
        }

        wp_enqueue_style('estro-chat-admin', ESTRO_CHAT_URL . 'assets/admin.css', [], ESTRO_CHAT_VERSION);
        wp_enqueue_script(
            'estro-chat-admin',
            ESTRO_CHAT_URL . 'assets/admin.js',
            [],
            ESTRO_CHAT_VERSION,
            [
                'in_footer' => true,
                'strategy'  => 'defer',
            ]
        );
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public static function presets(): array
    {
        return [
            'whatsapp-green' => [
                'label'     => __('WhatsApp Green', 'estro-chat'),
                'style'     => 'icon',
                'shape'     => 'round',
                'bg_color'  => '#15803d',
                'animation' => 'none',
            ],
            'support-pill' => [
                'label'        => __('Support Pill', 'estro-chat'),
                'style'        => 'pill',
                'shape'        => 'round',
                'bg_color'     => '#15803d',
                'animation'    => 'pulse',
                'button_label' => __('Chat with us', 'estro-chat'),
            ],
            'midnight-dark' => [
                'label'     => __('Midnight Dark', 'estro-chat'),
                'style'     => 'icon',
                'shape'     => 'rounded',
                'bg_color'  => '#0f172a',
                'animation' => 'none',
            ],
            'minimal-clean' => [
                'label'        => __('Minimal Clean', 'estro-chat'),
                'style'        => 'pill',
                'shape'        => 'rounded',
                'bg_color'     => '#ffffff',
                'animation'    => 'float',
                'button_label' => __('Help?', 'estro-chat'),
            ],
        ];
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $options = Options::get();
        $presets = self::presets();
        $siteName = get_bloginfo('name');
        $testUrl = Options::buildWhatsAppUrl($options, $siteName, home_url('/'));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after nonce-verified redirect.
        $isReset = isset($_GET['reset']) && is_string($_GET['reset']) && sanitize_key(wp_unslash($_GET['reset'])) === '1';

        $styleLabels = [
            'icon' => __('Icon only', 'estro-chat'),
            'pill' => __('Pill with text', 'estro-chat'),
        ];

        $shapeLabels = [
            'round'   => __('Round', 'estro-chat'),
            'rounded' => __('Rounded', 'estro-chat'),
            'square'  => __('Square', 'estro-chat'),
        ];

        $positionLabels = [
            'right' => __('Bottom right', 'estro-chat'),
            'left'  => __('Bottom left', 'estro-chat'),
        ];

        $animationLabels = [
            'none'  => __('None', 'estro-chat'),
            'pulse' => __('Pulse', 'estro-chat'),
            'float' => __('Float', 'estro-chat'),
        ];

        $visibilityLabels = [
            'all'     => __('All pages', 'estro-chat'),
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- UI option key, not a WP_Query argument.
            'exclude' => __('Exclude IDs', 'estro-chat'),
            'include' => __('Only specific IDs', 'estro-chat'),
        ];

        $postTypes = get_post_types(['public' => true], 'objects');
        unset($postTypes['attachment']);
        ?>
        <div class="wrap ec-admin">
            <div class="ec-topbar">
                <div>
                    <h1><?php esc_html_e('Estro Chat', 'estro-chat'); ?></h1>
                    <p class="ec-subtitle"><?php esc_html_e('Configure your floating WhatsApp button, targeting rules, and click tracking in real time.', 'estro-chat'); ?></p>
                </div>
                <a
                    id="ec_test_link"
                    class="ec-btn-secondary <?php echo $testUrl === '' ? 'is-disabled' : ''; ?>"
                    <?php if ($testUrl !== '') : ?>
                        href="<?php echo esc_url($testUrl); ?>"
                    <?php else : ?>
                        aria-disabled="true"
                        tabindex="-1"
                    <?php endif; ?>
                    target="_blank"
                    rel="noopener noreferrer"
                    data-site-name="<?php echo esc_attr($siteName); ?>"
                    data-site-url="<?php echo esc_url(home_url('/')); ?>"
                >
                    <?php esc_html_e('Test WhatsApp link', 'estro-chat'); ?> &#8599;
                </a>
            </div>

            <?php if ($isReset) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings restored to defaults.', 'estro-chat'); ?></p>
                </div>
            <?php endif; ?>

            <div class="ec-grid">
                <div class="ec-controls">
                    <form id="estro-chat-form" action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
                        <?php settings_fields(self::OPTION_GROUP); ?>

                        <section class="ec-card">
                            <h2><?php esc_html_e('Quick Presets', 'estro-chat'); ?></h2>
                            <div class="ec-presets" data-presets="<?php echo esc_attr((string) wp_json_encode($presets)); ?>">
                                <?php foreach ($presets as $presetSlug => $preset) : ?>
                                    <button type="button" class="ec-preset-btn" data-preset="<?php echo esc_attr($presetSlug); ?>" aria-pressed="false">
                                        <span class="ec-preset-swatch" style="--swatch-bg: <?php echo esc_attr((string) $preset['bg_color']); ?>;" aria-hidden="true"></span>
                                        <span><?php echo esc_html((string) $preset['label']); ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </section>

                        <section class="ec-card">
                            <h2><?php esc_html_e('WhatsApp & Message', 'estro-chat'); ?></h2>

                            <div class="ec-toggles ec-field">
                                <label class="ec-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[enabled]" value="0">
                                    <input
                                        type="checkbox"
                                        id="ec_enabled"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[enabled]"
                                        value="1"
                                        <?php checked(!empty($options['enabled'])); ?>
                                    >
                                    <span class="ec-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Enable floating button on site', 'estro-chat'); ?></span>
                                </label>
                            </div>

                            <div class="ec-field">
                                <label class="ec-label" for="ec_phone"><?php esc_html_e('WhatsApp number (with country code)', 'estro-chat'); ?></label>
                                <input
                                    type="tel"
                                    id="ec_phone"
                                    class="ec-input"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[phone]"
                                    value="<?php echo esc_attr((string) $options['phone']); ?>"
                                    placeholder="<?php esc_attr_e('e.g. 5511999999999', 'estro-chat'); ?>"
                                    inputmode="numeric"
                                    maxlength="30"
                                >
                                <p class="ec-hint"><?php esc_html_e('Digits only with country and area code (E.164), no + or spaces.', 'estro-chat'); ?></p>
                                <p id="ec_phone_warn" class="ec-hint ec-hint--warn" hidden><?php esc_html_e('Short number: make sure to include the country code (e.g. 55 for Brazil).', 'estro-chat'); ?></p>
                            </div>

                            <div class="ec-field">
                                <label class="ec-label" for="ec_message"><?php esc_html_e('Pre-filled message (optional)', 'estro-chat'); ?></label>
                                <textarea
                                    id="ec_message"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[message]"
                                    rows="3"
                                    class="ec-textarea"
                                    maxlength="500"
                                    placeholder="<?php esc_attr_e('e.g. Hi! I saw {page_title} ({page_url}) and have a question.', 'estro-chat'); ?>"
                                ><?php echo esc_textarea((string) $options['message']); ?></textarea>
                                <div class="ec-chips">
                                    <span class="ec-chips__label"><?php esc_html_e('Insert variable:', 'estro-chat'); ?></span>
                                    <button type="button" class="ec-chip" data-insert-token="{page_title}">{page_title}</button>
                                    <button type="button" class="ec-chip" data-insert-token="{page_url}">{page_url}</button>
                                </div>
                            </div>

                            <div class="ec-toggles">
                                <label class="ec-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[open_new_tab]" value="0">
                                    <input
                                        type="checkbox"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[open_new_tab]"
                                        value="1"
                                        <?php checked(!empty($options['open_new_tab'])); ?>
                                    >
                                    <span class="ec-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Open WhatsApp in a new tab', 'estro-chat'); ?></span>
                                </label>
                            </div>
                        </section>

                        <section class="ec-card">
                            <h2><?php esc_html_e('Appearance', 'estro-chat'); ?></h2>

                            <fieldset class="ec-field ec-fieldset">
                                <legend class="ec-label"><?php esc_html_e('Button style', 'estro-chat'); ?></legend>
                                <div class="ec-styles">
                                    <?php foreach ($styleLabels as $slug => $label) : ?>
                                        <label class="ec-style-option">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[style]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['style'], $slug); ?>
                                            >
                                            <span class="ec-style-box ec-style-box--<?php echo esc_attr($slug); ?>" aria-hidden="true"></span>
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <div class="ec-field <?php echo $options['style'] !== 'pill' ? 'is-muted' : ''; ?>" data-pill-field>
                                <label class="ec-label" for="ec_button_label"><?php esc_html_e('Pill label text', 'estro-chat'); ?></label>
                                <input
                                    type="text"
                                    id="ec_button_label"
                                    class="ec-input"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[button_label]"
                                    value="<?php echo esc_attr((string) $options['button_label']); ?>"
                                    placeholder="<?php esc_attr_e('e.g. Chat with us', 'estro-chat'); ?>"
                                    maxlength="40"
                                >
                            </div>

                            <div class="ec-field">
                                <label class="ec-label" for="ec_tooltip_text"><?php esc_html_e('Floating tooltip (optional)', 'estro-chat'); ?></label>
                                <input
                                    type="text"
                                    id="ec_tooltip_text"
                                    class="ec-input"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[tooltip_text]"
                                    value="<?php echo esc_attr((string) $options['tooltip_text']); ?>"
                                    placeholder="<?php esc_attr_e('e.g. Need help? Talk to us!', 'estro-chat'); ?>"
                                    maxlength="80"
                                >
                            </div>

                            <div class="ec-toggles ec-field <?php echo trim((string) $options['tooltip_text']) === '' ? 'is-muted' : ''; ?>" data-tooltip-toggle-field>
                                <label class="ec-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[tooltip_always]" value="0">
                                    <input
                                        type="checkbox"
                                        id="ec_tooltip_always"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[tooltip_always]"
                                        value="1"
                                        <?php checked(!empty($options['tooltip_always'])); ?>
                                    >
                                    <span class="ec-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Keep tooltip always visible', 'estro-chat'); ?></span>
                                </label>
                            </div>

                            <div class="ec-field">
                                <div class="ec-color-control" data-color-control>
                                    <label class="ec-label" for="ec_bg_color"><?php esc_html_e('Button color', 'estro-chat'); ?></label>
                                    <div class="ec-color-row">
                                        <input
                                            type="color"
                                            value="<?php echo esc_attr((string) $options['bg_color']); ?>"
                                            aria-label="<?php esc_attr_e('Button color picker', 'estro-chat'); ?>"
                                            data-color-swatch
                                        >
                                        <input
                                            type="text"
                                            id="ec_bg_color"
                                            name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[bg_color]"
                                            value="<?php echo esc_attr((string) $options['bg_color']); ?>"
                                            aria-label="<?php esc_attr_e('Button color hex value', 'estro-chat'); ?>"
                                            maxlength="7"
                                            data-color-hex
                                        >
                                    </div>
                                    <p class="ec-hint"><?php esc_html_e('Icon and text contrast is calculated automatically (WCAG).', 'estro-chat'); ?></p>
                                </div>
                            </div>

                            <fieldset class="ec-field ec-fieldset">
                                <legend class="ec-label"><?php esc_html_e('Shape', 'estro-chat'); ?></legend>
                                <div class="ec-pills">
                                    <?php foreach ($shapeLabels as $slug => $label) : ?>
                                        <label class="ec-pill">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[shape]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['shape'], $slug); ?>
                                            >
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <fieldset class="ec-field ec-fieldset">
                                <legend class="ec-label"><?php esc_html_e('Position', 'estro-chat'); ?></legend>
                                <div class="ec-pills">
                                    <?php foreach ($positionLabels as $slug => $label) : ?>
                                        <label class="ec-pill">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[position]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['position'], $slug); ?>
                                            >
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <fieldset class="ec-field ec-fieldset">
                                <legend class="ec-label"><?php esc_html_e('Attention animation', 'estro-chat'); ?></legend>
                                <div class="ec-pills">
                                    <?php foreach ($animationLabels as $slug => $label) : ?>
                                        <label class="ec-pill">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[animation]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['animation'], $slug); ?>
                                            >
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <div class="ec-field">
                                <label class="ec-label" for="ec_size">
                                    <span><?php esc_html_e('Button size', 'estro-chat'); ?></span>
                                    <strong id="ec_size_val" class="ec-range-badge"><?php echo esc_html((string) $options['size']); ?>px</strong>
                                </label>
                                <input
                                    type="range"
                                    id="ec_size"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[size]"
                                    min="44"
                                    max="76"
                                    step="2"
                                    value="<?php echo esc_attr((string) $options['size']); ?>"
                                >
                            </div>

                            <div class="ec-range-grid">
                                <div class="ec-field">
                                    <label class="ec-label" for="ec_offset_x">
                                        <span><?php esc_html_e('Horizontal margin', 'estro-chat'); ?></span>
                                        <strong id="ec_offset_x_val" class="ec-range-badge"><?php echo esc_html((string) $options['offset_x']); ?>px</strong>
                                    </label>
                                    <input
                                        type="range"
                                        id="ec_offset_x"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[offset_x]"
                                        min="8"
                                        max="80"
                                        step="2"
                                        value="<?php echo esc_attr((string) $options['offset_x']); ?>"
                                    >
                                </div>

                                <div class="ec-field">
                                    <label class="ec-label" for="ec_offset_y">
                                        <span><?php esc_html_e('Bottom margin', 'estro-chat'); ?></span>
                                        <strong id="ec_offset_y_val" class="ec-range-badge"><?php echo esc_html((string) $options['offset_y']); ?>px</strong>
                                    </label>
                                    <input
                                        type="range"
                                        id="ec_offset_y"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[offset_y]"
                                        min="8"
                                        max="160"
                                        step="2"
                                        value="<?php echo esc_attr((string) $options['offset_y']); ?>"
                                    >
                                </div>
                            </div>

                            <div class="ec-field">
                                <label class="ec-label" for="ec_z_index"><?php esc_html_e('Stack order (z-index)', 'estro-chat'); ?></label>
                                <input
                                    type="number"
                                    id="ec_z_index"
                                    class="ec-input ec-input--short"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[z_index]"
                                    value="<?php echo esc_attr((string) $options['z_index']); ?>"
                                    min="10"
                                    max="999999"
                                >
                            </div>
                        </section>

                        <section class="ec-card">
                            <h2><?php esc_html_e('Display Rules', 'estro-chat'); ?></h2>

                            <div class="ec-toggles ec-field">
                                <label class="ec-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[show_desktop]" value="0">
                                    <input
                                        type="checkbox"
                                        id="ec_show_desktop"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[show_desktop]"
                                        value="1"
                                        <?php checked(!empty($options['show_desktop'])); ?>
                                    >
                                    <span class="ec-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Show on desktop', 'estro-chat'); ?></span>
                                </label>

                                <label class="ec-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[show_mobile]" value="0">
                                    <input
                                        type="checkbox"
                                        id="ec_show_mobile"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[show_mobile]"
                                        value="1"
                                        <?php checked(!empty($options['show_mobile'])); ?>
                                    >
                                    <span class="ec-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Show on mobile', 'estro-chat'); ?></span>
                                </label>

                                <label class="ec-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[hide_for_logged]" value="0">
                                    <input
                                        type="checkbox"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[hide_for_logged]"
                                        value="1"
                                        <?php checked(!empty($options['hide_for_logged'])); ?>
                                    >
                                    <span class="ec-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Hide for logged-in users', 'estro-chat'); ?></span>
                                </label>
                            </div>

                            <div class="ec-field">
                                <label class="ec-label" for="ec_delay_seconds">
                                    <span><?php esc_html_e('Entrance delay', 'estro-chat'); ?></span>
                                    <strong id="ec_delay_val" class="ec-range-badge"><?php echo esc_html((string) $options['delay_seconds']); ?>s</strong>
                                </label>
                                <input
                                    type="range"
                                    id="ec_delay_seconds"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[delay_seconds]"
                                    min="0"
                                    max="30"
                                    step="1"
                                    value="<?php echo esc_attr((string) $options['delay_seconds']); ?>"
                                >
                            </div>

                            <fieldset class="ec-field ec-fieldset">
                                <legend class="ec-label"><?php esc_html_e('Page targeting', 'estro-chat'); ?></legend>
                                <div class="ec-pills">
                                    <?php foreach ($visibilityLabels as $slug => $label) : ?>
                                        <label class="ec-pill">
                                            <input
                                                type="radio"
                                                name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[visibility_mode]"
                                                value="<?php echo esc_attr($slug); ?>"
                                                <?php checked($options['visibility_mode'], $slug); ?>
                                            >
                                            <span><?php echo esc_html($label); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </fieldset>

                            <div class="ec-field <?php echo $options['visibility_mode'] === 'all' ? 'is-muted' : ''; ?>" data-visibility-ids-field>
                                <label class="ec-label" for="ec_visibility_ids"><?php esc_html_e('Post or Page IDs', 'estro-chat'); ?></label>
                                <input
                                    type="text"
                                    id="ec_visibility_ids"
                                    class="ec-input"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[visibility_ids]"
                                    value="<?php echo esc_attr((string) $options['visibility_ids']); ?>"
                                    placeholder="<?php esc_attr_e('e.g. 12, 48, 105', 'estro-chat'); ?>"
                                >
                                <p class="ec-hint"><?php esc_html_e('Comma-separated IDs used when Exclude or Only specific IDs is selected.', 'estro-chat'); ?></p>
                            </div>

                            <?php if (!empty($postTypes)) : ?>
                                <fieldset class="ec-field ec-fieldset">
                                    <legend class="ec-label"><?php esc_html_e('Hide on post types', 'estro-chat'); ?></legend>
                                    <div class="ec-checks">
                                        <?php foreach ($postTypes as $typeSlug => $typeObj) : ?>
                                            <label class="ec-check">
                                                <input
                                                    type="checkbox"
                                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[excluded_types][]"
                                                    value="<?php echo esc_attr((string) $typeSlug); ?>"
                                                    <?php checked(in_array((string) $typeSlug, (array) $options['excluded_types'], true)); ?>
                                                >
                                                <span><?php echo esc_html((string) ($typeObj->labels->singular_name ?? $typeSlug)); ?></span>
                                            </label>
                                        <?php endforeach; ?>
                                    </div>
                                </fieldset>
                            <?php endif; ?>
                        </section>

                        <section class="ec-card">
                            <h2><?php esc_html_e('Analytics & Accessibility', 'estro-chat'); ?></h2>

                            <div class="ec-toggles ec-field">
                                <label class="ec-switch">
                                    <input type="hidden" name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[track_events]" value="0">
                                    <input
                                        type="checkbox"
                                        id="ec_track_events"
                                        name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[track_events]"
                                        value="1"
                                        <?php checked(!empty($options['track_events'])); ?>
                                    >
                                    <span class="ec-switch__track" aria-hidden="true"></span>
                                    <span><?php esc_html_e('Send click events to GTM (dataLayer) and GA4 (gtag)', 'estro-chat'); ?></span>
                                </label>
                            </div>

                            <div class="ec-field <?php echo empty($options['track_events']) ? 'is-muted' : ''; ?>" data-event-name-field>
                                <label class="ec-label" for="ec_event_name"><?php esc_html_e('Event name', 'estro-chat'); ?></label>
                                <input
                                    type="text"
                                    id="ec_event_name"
                                    class="ec-input"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[event_name]"
                                    value="<?php echo esc_attr((string) $options['event_name']); ?>"
                                    placeholder="whatsapp_click"
                                    maxlength="40"
                                >
                                <p class="ec-hint"><?php esc_html_e('Letters, numbers, and underscores only (GA4 format, e.g. whatsapp_click).', 'estro-chat'); ?></p>
                            </div>

                            <div class="ec-field">
                                <label class="ec-label" for="ec_aria_label"><?php esc_html_e('Accessible label (aria-label, optional)', 'estro-chat'); ?></label>
                                <input
                                    type="text"
                                    id="ec_aria_label"
                                    class="ec-input"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[aria_label]"
                                    value="<?php echo esc_attr((string) $options['aria_label']); ?>"
                                    placeholder="<?php esc_attr_e('e.g. Chat on WhatsApp', 'estro-chat'); ?>"
                                    maxlength="80"
                                >
                            </div>
                        </section>

                        <section class="ec-card">
                            <h2><?php esc_html_e('Custom CSS', 'estro-chat'); ?></h2>
                            <div class="ec-field">
                                <label class="screen-reader-text" for="ec_custom_css"><?php esc_html_e('Custom CSS', 'estro-chat'); ?></label>
                                <textarea
                                    id="ec_custom_css"
                                    name="<?php echo esc_attr(ESTRO_CHAT_OPTION); ?>[custom_css]"
                                    rows="4"
                                    class="ec-code"
                                    placeholder=".estro-chat__btn { box-shadow: ... }"
                                ><?php echo esc_textarea((string) $options['custom_css']); ?></textarea>
                            </div>
                        </section>

                        <section
                            class="ec-card"
                            data-transfer
                            data-version="<?php echo esc_attr(ESTRO_CHAT_VERSION); ?>"
                            data-msg-exported="<?php esc_attr_e('Settings exported to JSON.', 'estro-chat'); ?>"
                            data-msg-imported="<?php esc_attr_e('Settings loaded into preview. Click "Save changes" to apply.', 'estro-chat'); ?>"
                            data-msg-invalid="<?php esc_attr_e('Invalid Estro Chat JSON file.', 'estro-chat'); ?>"
                        >
                            <h2><?php esc_html_e('Export & Import', 'estro-chat'); ?></h2>
                            <p class="ec-transfer-desc"><?php esc_html_e('Transfer appearance, message, and tracking settings between sites. Site-specific post IDs stay separate.', 'estro-chat'); ?></p>
                            <div class="ec-transfer-row">
                                <button type="button" class="ec-btn-secondary" data-transfer-export>
                                    <?php esc_html_e('Export JSON', 'estro-chat'); ?>
                                </button>
                                <button type="button" class="ec-btn-secondary" data-transfer-import>
                                    <?php esc_html_e('Import JSON', 'estro-chat'); ?>
                                </button>
                                <input type="file" accept="application/json,.json" data-transfer-file hidden>
                            </div>
                            <p class="ec-transfer-status" data-transfer-status role="status" aria-live="polite" hidden></p>
                        </section>

                        <div class="ec-actions">
                            <?php submit_button(__('Save changes', 'estro-chat'), 'primary', 'submit', false); ?>
                            <button
                                type="submit"
                                form="estro-chat-reset-form"
                                class="ec-btn-danger"
                                data-confirm-reset="<?php esc_attr_e('Restore all Estro Chat settings to defaults?', 'estro-chat'); ?>"
                            >
                                <?php esc_html_e('Reset to defaults', 'estro-chat'); ?>
                            </button>
                        </div>
                    </form>

                    <form id="estro-chat-reset-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                        <input type="hidden" name="action" value="<?php echo esc_attr(self::RESET_ACTION); ?>">
                        <?php wp_nonce_field(self::RESET_ACTION); ?>
                    </form>
                </div>

                <aside class="ec-preview-col">
                    <div class="ec-preview-wrap">
                        <div class="ec-preview-head">
                            <div class="ec-preview-head__meta">
                                <strong><?php esc_html_e('Live preview', 'estro-chat'); ?></strong>
                                <span id="ec_preview_style_badge" class="ec-preview-badge"><?php echo esc_html($styleLabels[(string) $options['style']] ?? (string) $options['style']); ?></span>
                            </div>

                            <div class="ec-preview-modes" role="group" aria-label="<?php esc_attr_e('Preview viewport', 'estro-chat'); ?>">
                                <button type="button" class="ec-preview-mode" data-preview-mode="desktop" aria-pressed="true">
                                    <?php esc_html_e('Desktop', 'estro-chat'); ?>
                                </button>
                                <button type="button" class="ec-preview-mode" data-preview-mode="mobile" aria-pressed="false">
                                    <?php esc_html_e('Mobile', 'estro-chat'); ?>
                                </button>
                            </div>
                        </div>

                        <div id="ec_preview_viewport" class="ec-preview-viewport">
                            <div
                                id="estro-chat-preview"
                                class="ec-preview"
                                data-style-labels="<?php echo esc_attr((string) wp_json_encode($styleLabels)); ?>"
                                data-default-label="<?php esc_attr_e('Chat with us', 'estro-chat'); ?>"
                                data-msg-disabled="<?php esc_attr_e('Button is currently disabled.', 'estro-chat'); ?>"
                                data-msg-no-phone="<?php esc_attr_e('Enter a WhatsApp number to show on site.', 'estro-chat'); ?>"
                                data-msg-hidden-device="<?php esc_attr_e('Hidden on this viewport.', 'estro-chat'); ?>"
                                aria-hidden="true"
                            >
                                <div class="ec-mock-browser">
                                    <div class="ec-mock-bar">
                                        <span class="ec-mock-dots"><i></i><i></i><i></i></span>
                                        <span class="ec-mock-url"><?php echo esc_html((string) wp_parse_url(home_url('/'), PHP_URL_HOST) ?: 'example.com'); ?></span>
                                    </div>
                                    <div class="ec-mock-body">
                                        <div class="ec-mock-nav">
                                            <span class="ec-mock-brand"></span>
                                            <span class="ec-mock-links"><i></i><i></i><i></i></span>
                                        </div>
                                        <div class="ec-mock-hero">
                                            <span class="ec-mock-line ec-mock-line--title"></span>
                                            <span class="ec-mock-line ec-mock-line--sub"></span>
                                            <span class="ec-mock-line ec-mock-line--short"></span>
                                        </div>
                                        <div class="ec-mock-grid">
                                            <div class="ec-mock-card"></div>
                                            <div class="ec-mock-card"></div>
                                        </div>
                                    </div>
                                </div>

                                <div id="ec_preview_notice" class="ec-preview-notice" hidden></div>

                                <div id="ec_preview_widget" class="ec-widget ec-widget--<?php echo esc_attr((string) $options['position']); ?> ec-widget--<?php echo esc_attr((string) $options['style']); ?>">
                                    <span id="ec_preview_tooltip" class="ec-widget__tooltip" <?php echo trim((string) $options['tooltip_text']) === '' ? 'hidden' : ''; ?>>
                                        <?php echo esc_html((string) $options['tooltip_text']); ?>
                                    </span>
                                    <span class="ec-widget__btn">
                                        <svg class="ec-widget__icon" viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true" focusable="false">
                                            <path d="M12.04 2a9.9 9.9 0 0 0-8.57 14.84L2.2 21.8l5.1-1.33A9.9 9.9 0 1 0 12.04 2Zm5.78 14c-.24.68-1.4 1.3-1.94 1.38-.5.07-1.13.1-1.82-.12-.42-.13-.96-.31-1.65-.61-2.9-1.26-4.8-4.18-4.95-4.38-.14-.19-1.18-1.57-1.18-3s.75-2.13 1.01-2.42c.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.66.5.24.58.82 2 .9 2.15.07.15.12.32.02.52-.1.19-.15.32-.29.49-.15.17-.31.38-.44.51-.15.14-.3.3-.13.59.17.29.76 1.25 1.63 2.02 1.12 1 2.07 1.31 2.36 1.46.29.14.46.12.63-.08.17-.19.73-.85.92-1.14.19-.29.39-.24.66-.14.27.1 1.7.8 1.99.95.29.14.48.22.55.34.08.12.08.7-.16 1.38Z"/>
                                        </svg>
                                        <span id="ec_preview_label" class="ec-widget__label" <?php echo $options['style'] !== 'pill' ? 'hidden' : ''; ?>>
                                            <?php echo esc_html((string) $options['button_label']); ?>
                                        </span>
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </aside>
            </div>
        </div>
        <?php
    }
}
