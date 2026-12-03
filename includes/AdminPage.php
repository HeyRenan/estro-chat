<?php

declare(strict_types=1);

namespace SutilChat;

if (!defined('ABSPATH')) {
    exit;
}

final class AdminPage
{
    private const PAGE_SLUG = 'sutil-chat';
    private const OPTION_GROUP = 'sutil_chat_settings_group';
    private const RESET_ACTION = 'sutil_chat_reset';

    public function register(): void
    {
        add_action('admin_menu', [$this, 'addSettingsPage']);
        add_action('admin_init', [$this, 'registerSettings']);
        add_action('admin_enqueue_scripts', [$this, 'enqueueAssets']);
        add_action('admin_post_' . self::RESET_ACTION, [$this, 'handleReset']);
        add_filter('plugin_action_links_' . plugin_basename(SUTIL_CHAT_FILE), [$this, 'addActionLink']);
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
            esc_html__('Settings', 'sutil-chat')
        );

        array_unshift($links, $settingsLink);

        return $links;
    }

    public function addSettingsPage(): void
    {
        add_options_page(
            __('Sutil Chat', 'sutil-chat'),
            __('Sutil Chat', 'sutil-chat'),
            'manage_options',
            self::PAGE_SLUG,
            [$this, 'renderPage']
        );
    }

    public function registerSettings(): void
    {
        register_setting(
            self::OPTION_GROUP,
            SUTIL_CHAT_OPTION,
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
            wp_die(esc_html__('Permission denied.', 'sutil-chat'), '', ['response' => 403]);
        }

        check_admin_referer(self::RESET_ACTION);

        update_option(SUTIL_CHAT_OPTION, Options::defaults(), true);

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

        wp_enqueue_style('sutil-chat-admin', SUTIL_CHAT_URL . 'assets/admin.css', [], SUTIL_CHAT_VERSION);
        wp_enqueue_script(
            'sutil-chat-admin',
            SUTIL_CHAT_URL . 'assets/admin.js',
            [],
            SUTIL_CHAT_VERSION,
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
                'label'     => __('WhatsApp Green', 'sutil-chat'),
                'style'     => 'icon',
                'shape'     => 'round',
                'bg_color'  => '#15803d',
                'animation' => 'none',
            ],
            'support-pill' => [
                'label'        => __('Support Pill', 'sutil-chat'),
                'style'        => 'pill',
                'shape'        => 'round',
                'bg_color'     => '#15803d',
                'animation'    => 'pulse',
                'button_label' => __('Chat with us', 'sutil-chat'),
            ],
            'midnight-dark' => [
                'label'     => __('Midnight Dark', 'sutil-chat'),
                'style'     => 'icon',
                'shape'     => 'rounded',
                'bg_color'  => '#0f172a',
                'animation' => 'none',
            ],
            'minimal-clean' => [
                'label'        => __('Minimal Clean', 'sutil-chat'),
                'style'        => 'pill',
                'shape'        => 'rounded',
                'bg_color'     => '#ffffff',
                'animation'    => 'float',
                'button_label' => __('Help?', 'sutil-chat'),
            ],
        ];
    }

    public function renderPage(): void
    {
        if (!current_user_can('manage_options')) {
            return;
        }

        $options = Options::get();
        $siteName = get_bloginfo('name');
        $testUrl = Options::buildWhatsAppUrl($options, $siteName, home_url('/'));
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status flag after nonce-verified redirect.
        $isReset = isset($_GET['reset']) && is_string($_GET['reset']) && sanitize_key(wp_unslash($_GET['reset'])) === '1';

        $styleLabels = [
            'icon' => __('Icon only', 'sutil-chat'),
            'pill' => __('Pill with text', 'sutil-chat'),
        ];

        $postTypes = get_post_types(['public' => true], 'objects');
        unset($postTypes['attachment']);
        ?>
        <div class="wrap sc-admin">
            <div class="sc-topbar">
                <div>
                    <h1><?php esc_html_e('Sutil Chat', 'sutil-chat'); ?></h1>
                    <p class="sc-subtitle"><?php esc_html_e('Configure your floating WhatsApp button, targeting rules, and click tracking in real time.', 'sutil-chat'); ?></p>
                </div>
                <a
                    id="sc_test_link"
                    class="sc-btn-secondary <?php echo $testUrl === '' ? 'is-disabled' : ''; ?>"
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
                    <?php esc_html_e('Test WhatsApp link', 'sutil-chat'); ?> &#8599;
                </a>
            </div>

            <?php if ($isReset) : ?>
                <div class="notice notice-success is-dismissible">
                    <p><?php esc_html_e('Settings restored to defaults.', 'sutil-chat'); ?></p>
                </div>
            <?php endif; ?>

            <div class="sc-grid">
                <div class="sc-controls">
                    <form id="sutil-chat-form" action="<?php echo esc_url(admin_url('options.php')); ?>" method="post">
                        <?php
                        settings_fields(self::OPTION_GROUP);
                        $this->renderPresetsSection();
                        $this->renderWhatsAppSection($options);
                        $this->renderAppearanceSection($options, $styleLabels);
                        $this->renderVisibilitySection($options, $postTypes);
                        $this->renderTrackingSection($options);
                        $this->renderTransferSection();
                        ?>

                        <div class="sc-actions">
                            <?php submit_button(__('Save changes', 'sutil-chat'), 'primary', 'submit', false); ?>
                            <button
                                type="submit"
                                form="sutil-chat-reset-form"
                                class="sc-btn-danger"
                                data-confirm-reset="<?php esc_attr_e('Restore all Sutil Chat settings to defaults?', 'sutil-chat'); ?>"
                            >
                                <?php esc_html_e('Reset to defaults', 'sutil-chat'); ?>
                            </button>
                        </div>
                    </form>

                    <form id="sutil-chat-reset-form" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" method="post">
                        <input type="hidden" name="action" value="<?php echo esc_attr(self::RESET_ACTION); ?>">
                        <?php wp_nonce_field(self::RESET_ACTION); ?>
                    </form>
                </div>

                <?php $this->renderPreviewColumn($options, $styleLabels); ?>
            </div>
        </div>
        <?php
    }

    private function renderPresetsSection(): void
    {
        $presets = self::presets();
        ?>
        <section class="sc-card">
            <h2><?php esc_html_e('Quick Presets', 'sutil-chat'); ?></h2>
            <div class="sc-presets" data-presets="<?php echo esc_attr((string) wp_json_encode($presets)); ?>">
                <?php foreach ($presets as $presetSlug => $preset) : ?>
                    <button type="button" class="sc-preset-btn" data-preset="<?php echo esc_attr($presetSlug); ?>" aria-pressed="false">
                        <span class="sc-preset-swatch" style="--swatch-bg: <?php echo esc_attr((string) $preset['bg_color']); ?>;" aria-hidden="true"></span>
                        <span><?php echo esc_html((string) $preset['label']); ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed> $options
     */
    private function renderWhatsAppSection(array $options): void
    {
        ?>
        <section class="sc-card">
            <h2><?php esc_html_e('WhatsApp & Message', 'sutil-chat'); ?></h2>

            <div class="sc-toggles sc-field">
                <?php $this->renderToggle('enabled', __('Enable floating button on site', 'sutil-chat'), !empty($options['enabled']), 'sc_enabled'); ?>
            </div>

            <div class="sc-field">
                <label class="sc-label" for="sc_phone"><?php esc_html_e('WhatsApp number (with country code)', 'sutil-chat'); ?></label>
                <input
                    type="tel"
                    id="sc_phone"
                    class="sc-input"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[phone]"
                    value="<?php echo esc_attr((string) $options['phone']); ?>"
                    placeholder="<?php esc_attr_e('e.g. 5511999999999', 'sutil-chat'); ?>"
                    inputmode="numeric"
                    maxlength="30"
                >
                <p class="sc-hint"><?php esc_html_e('Digits only with country and area code (E.164), no + or spaces.', 'sutil-chat'); ?></p>
                <p id="sc_phone_warn" class="sc-hint sc-hint--warn" hidden><?php esc_html_e('Short number: make sure to include the country code (e.g. 55 for Brazil).', 'sutil-chat'); ?></p>
            </div>

            <div class="sc-field">
                <label class="sc-label" for="sc_message"><?php esc_html_e('Pre-filled message (optional)', 'sutil-chat'); ?></label>
                <textarea
                    id="sc_message"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[message]"
                    rows="3"
                    class="sc-textarea"
                    maxlength="500"
                    placeholder="<?php esc_attr_e('e.g. Hi! I saw {page_title} ({page_url}) and have a question.', 'sutil-chat'); ?>"
                ><?php echo esc_textarea((string) $options['message']); ?></textarea>
                <div class="sc-chips">
                    <span class="sc-chips__label"><?php esc_html_e('Insert variable:', 'sutil-chat'); ?></span>
                    <button type="button" class="sc-chip" data-insert-token="{page_title}">{page_title}</button>
                    <button type="button" class="sc-chip" data-insert-token="{page_url}">{page_url}</button>
                </div>
            </div>

            <div class="sc-toggles">
                <?php $this->renderToggle('open_new_tab', __('Open WhatsApp in a new tab', 'sutil-chat'), !empty($options['open_new_tab'])); ?>
            </div>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $styleLabels
     */
    private function renderAppearanceSection(array $options, array $styleLabels): void
    {
        $shapeLabels = [
            'round'   => __('Round', 'sutil-chat'),
            'rounded' => __('Rounded', 'sutil-chat'),
            'square'  => __('Square', 'sutil-chat'),
        ];

        $positionLabels = [
            'right' => __('Bottom right', 'sutil-chat'),
            'left'  => __('Bottom left', 'sutil-chat'),
        ];

        $animationLabels = [
            'none'  => __('None', 'sutil-chat'),
            'pulse' => __('Pulse', 'sutil-chat'),
            'float' => __('Float', 'sutil-chat'),
        ];
        ?>
        <section class="sc-card">
            <h2><?php esc_html_e('Appearance', 'sutil-chat'); ?></h2>

            <fieldset class="sc-field sc-fieldset">
                <legend class="sc-label"><?php esc_html_e('Button style', 'sutil-chat'); ?></legend>
                <div class="sc-styles">
                    <?php foreach ($styleLabels as $slug => $label) : ?>
                        <label class="sc-style-option">
                            <input
                                type="radio"
                                name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[style]"
                                value="<?php echo esc_attr($slug); ?>"
                                <?php checked($options['style'], $slug); ?>
                            >
                            <span class="sc-style-box sc-style-box--<?php echo esc_attr($slug); ?>" aria-hidden="true"></span>
                            <span><?php echo esc_html($label); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <div class="sc-field <?php echo $options['style'] !== 'pill' ? 'is-muted' : ''; ?>" data-pill-field>
                <label class="sc-label" for="sc_button_label"><?php esc_html_e('Pill label text', 'sutil-chat'); ?></label>
                <input
                    type="text"
                    id="sc_button_label"
                    class="sc-input"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[button_label]"
                    value="<?php echo esc_attr((string) $options['button_label']); ?>"
                    placeholder="<?php esc_attr_e('e.g. Chat with us', 'sutil-chat'); ?>"
                    maxlength="40"
                >
            </div>

            <div class="sc-field">
                <label class="sc-label" for="sc_tooltip_text"><?php esc_html_e('Floating tooltip (optional)', 'sutil-chat'); ?></label>
                <input
                    type="text"
                    id="sc_tooltip_text"
                    class="sc-input"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[tooltip_text]"
                    value="<?php echo esc_attr((string) $options['tooltip_text']); ?>"
                    placeholder="<?php esc_attr_e('e.g. Need help? Talk to us!', 'sutil-chat'); ?>"
                    maxlength="80"
                >
            </div>

            <div class="sc-toggles sc-field <?php echo trim((string) $options['tooltip_text']) === '' ? 'is-muted' : ''; ?>" data-tooltip-toggle-field>
                <?php $this->renderToggle('tooltip_always', __('Keep tooltip always visible', 'sutil-chat'), !empty($options['tooltip_always']), 'sc_tooltip_always'); ?>
            </div>

            <div class="sc-field">
                <div class="sc-color-control" data-color-control>
                    <label class="sc-label" for="sc_bg_color"><?php esc_html_e('Button color', 'sutil-chat'); ?></label>
                    <div class="sc-color-row">
                        <input
                            type="color"
                            value="<?php echo esc_attr((string) $options['bg_color']); ?>"
                            aria-label="<?php esc_attr_e('Button color picker', 'sutil-chat'); ?>"
                            data-color-swatch
                        >
                        <input
                            type="text"
                            id="sc_bg_color"
                            name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[bg_color]"
                            value="<?php echo esc_attr((string) $options['bg_color']); ?>"
                            aria-label="<?php esc_attr_e('Button color hex value', 'sutil-chat'); ?>"
                            maxlength="7"
                            data-color-hex
                        >
                    </div>
                    <p class="sc-hint"><?php esc_html_e('Icon and text contrast is calculated automatically (WCAG).', 'sutil-chat'); ?></p>
                </div>
            </div>

            <?php
            $this->renderRadioPills('shape', __('Shape', 'sutil-chat'), $shapeLabels, (string) $options['shape']);
            $this->renderRadioPills('position', __('Position', 'sutil-chat'), $positionLabels, (string) $options['position']);
            $this->renderRadioPills('animation', __('Attention animation', 'sutil-chat'), $animationLabels, (string) $options['animation']);

            $this->renderRangeField('size', 'sc_size_val', __('Button size', 'sutil-chat'), (int) $options['size'], 44, 76, 2, 'px');
            ?>

            <div class="sc-range-grid">
                <?php
                $this->renderRangeField('offset_x', 'sc_offset_x_val', __('Horizontal margin', 'sutil-chat'), (int) $options['offset_x'], 8, 80, 2, 'px');
                $this->renderRangeField('offset_y', 'sc_offset_y_val', __('Bottom margin', 'sutil-chat'), (int) $options['offset_y'], 8, 160, 2, 'px');
                ?>
            </div>

            <div class="sc-field">
                <label class="sc-label" for="sc_z_index"><?php esc_html_e('Stack order (z-index)', 'sutil-chat'); ?></label>
                <input
                    type="number"
                    id="sc_z_index"
                    class="sc-input sc-input--short"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[z_index]"
                    value="<?php echo esc_attr((string) $options['z_index']); ?>"
                    min="10"
                    max="999999"
                >
            </div>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, object> $postTypes
     */
    private function renderVisibilitySection(array $options, array $postTypes): void
    {
        $visibilityLabels = [
            'all'     => __('All pages', 'sutil-chat'),
            // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_exclude -- UI option key, not a WP_Query argument.
            'exclude' => __('Exclude IDs', 'sutil-chat'),
            'include' => __('Only specific IDs', 'sutil-chat'),
        ];
        ?>
        <section class="sc-card">
            <h2><?php esc_html_e('Display Rules', 'sutil-chat'); ?></h2>

            <div class="sc-toggles sc-field">
                <?php
                $this->renderToggle('show_desktop', __('Show on desktop', 'sutil-chat'), !empty($options['show_desktop']), 'sc_show_desktop');
                $this->renderToggle('show_mobile', __('Show on mobile', 'sutil-chat'), !empty($options['show_mobile']), 'sc_show_mobile');
                $this->renderToggle('hide_for_logged', __('Hide for logged-in users', 'sutil-chat'), !empty($options['hide_for_logged']));
                ?>
            </div>

            <?php $this->renderRangeField('delay_seconds', 'sc_delay_val', __('Entrance delay', 'sutil-chat'), (int) $options['delay_seconds'], 0, 30, 1, 's'); ?>

            <?php $this->renderRadioPills('visibility_mode', __('Page targeting', 'sutil-chat'), $visibilityLabels, (string) $options['visibility_mode']); ?>

            <div class="sc-field <?php echo $options['visibility_mode'] === 'all' ? 'is-muted' : ''; ?>" data-visibility-ids-field>
                <label class="sc-label" for="sc_visibility_ids"><?php esc_html_e('Post or Page IDs', 'sutil-chat'); ?></label>
                <input
                    type="text"
                    id="sc_visibility_ids"
                    class="sc-input"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[visibility_ids]"
                    value="<?php echo esc_attr((string) $options['visibility_ids']); ?>"
                    placeholder="<?php esc_attr_e('e.g. 12, 48, 105', 'sutil-chat'); ?>"
                >
                <p class="sc-hint"><?php esc_html_e('Comma-separated IDs used when Exclude or Only specific IDs is selected.', 'sutil-chat'); ?></p>
            </div>

            <?php if (!empty($postTypes)) : ?>
                <fieldset class="sc-field sc-fieldset">
                    <legend class="sc-label"><?php esc_html_e('Hide on post types', 'sutil-chat'); ?></legend>
                    <div class="sc-checks">
                        <?php foreach ($postTypes as $typeSlug => $typeObj) : ?>
                            <label class="sc-check">
                                <input
                                    type="checkbox"
                                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[excluded_types][]"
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
        <?php
    }

    /**
     * @param array<string, mixed> $options
     */
    private function renderTrackingSection(array $options): void
    {
        ?>
        <section class="sc-card">
            <h2><?php esc_html_e('Analytics & Accessibility', 'sutil-chat'); ?></h2>

            <div class="sc-toggles sc-field">
                <?php $this->renderToggle('track_events', __('Send click events to GTM (dataLayer) and GA4 (gtag)', 'sutil-chat'), !empty($options['track_events']), 'sc_track_events'); ?>
            </div>

            <div class="sc-field <?php echo empty($options['track_events']) ? 'is-muted' : ''; ?>" data-event-name-field>
                <label class="sc-label" for="sc_event_name"><?php esc_html_e('Event name', 'sutil-chat'); ?></label>
                <input
                    type="text"
                    id="sc_event_name"
                    class="sc-input"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[event_name]"
                    value="<?php echo esc_attr((string) $options['event_name']); ?>"
                    placeholder="whatsapp_click"
                    maxlength="40"
                >
                <p class="sc-hint"><?php esc_html_e('Letters, numbers, and underscores only (GA4 format, e.g. whatsapp_click).', 'sutil-chat'); ?></p>
            </div>

            <div class="sc-field">
                <label class="sc-label" for="sc_aria_label"><?php esc_html_e('Accessible label (aria-label, optional)', 'sutil-chat'); ?></label>
                <input
                    type="text"
                    id="sc_aria_label"
                    class="sc-input"
                    name="<?php echo esc_attr(SUTIL_CHAT_OPTION); ?>[aria_label]"
                    value="<?php echo esc_attr((string) $options['aria_label']); ?>"
                    placeholder="<?php esc_attr_e('e.g. Chat on WhatsApp', 'sutil-chat'); ?>"
                    maxlength="80"
                >
            </div>
        </section>
        <?php
    }

    private function renderTransferSection(): void
    {
        ?>
        <section
            class="sc-card"
            data-transfer
            data-version="<?php echo esc_attr(SUTIL_CHAT_VERSION); ?>"
            data-msg-exported="<?php esc_attr_e('Settings exported to JSON.', 'sutil-chat'); ?>"
            data-msg-imported="<?php esc_attr_e('Settings loaded into preview. Click "Save changes" to apply.', 'sutil-chat'); ?>"
            data-msg-invalid="<?php esc_attr_e('Invalid Sutil Chat JSON file.', 'sutil-chat'); ?>"
        >
            <h2><?php esc_html_e('Export & Import', 'sutil-chat'); ?></h2>
            <p class="sc-transfer-desc"><?php esc_html_e('Transfer appearance, message, and tracking settings between sites. Site-specific post IDs stay separate.', 'sutil-chat'); ?></p>
            <div class="sc-transfer-row">
                <button type="button" class="sc-btn-secondary" data-transfer-export>
                    <?php esc_html_e('Export JSON', 'sutil-chat'); ?>
                </button>
                <button type="button" class="sc-btn-secondary" data-transfer-import>
                    <?php esc_html_e('Import JSON', 'sutil-chat'); ?>
                </button>
                <input type="file" accept="application/json,.json" data-transfer-file hidden>
            </div>
            <p class="sc-transfer-status" data-transfer-status role="status" aria-live="polite" hidden></p>
        </section>
        <?php
    }

    /**
     * @param array<string, mixed>  $options
     * @param array<string, string> $styleLabels
     */
    private function renderPreviewColumn(array $options, array $styleLabels): void
    {
        ?>
        <aside class="sc-preview-col">
            <div class="sc-preview-wrap">
                <div class="sc-preview-head">
                    <div class="sc-preview-head__meta">
                        <strong><?php esc_html_e('Live preview', 'sutil-chat'); ?></strong>
                        <span id="sc_preview_style_badge" class="sc-preview-badge"><?php echo esc_html($styleLabels[(string) $options['style']] ?? (string) $options['style']); ?></span>
                    </div>

                    <div class="sc-preview-modes" role="group" aria-label="<?php esc_attr_e('Preview viewport', 'sutil-chat'); ?>">
                        <button type="button" class="sc-preview-mode" data-preview-mode="desktop" aria-pressed="true">
                            <?php esc_html_e('Desktop', 'sutil-chat'); ?>
                        </button>
                        <button type="button" class="sc-preview-mode" data-preview-mode="mobile" aria-pressed="false">
                            <?php esc_html_e('Mobile', 'sutil-chat'); ?>
                        </button>
                    </div>
                </div>

                <div id="sc_preview_viewport" class="sc-preview-viewport">
                    <div
                        id="sutil-chat-preview"
                        class="sc-preview"
                        data-style-labels="<?php echo esc_attr((string) wp_json_encode($styleLabels)); ?>"
                        data-default-label="<?php esc_attr_e('Chat with us', 'sutil-chat'); ?>"
                        data-msg-disabled="<?php esc_attr_e('Button is currently disabled.', 'sutil-chat'); ?>"
                        data-msg-no-phone="<?php esc_attr_e('Enter a WhatsApp number to show on site.', 'sutil-chat'); ?>"
                        data-msg-hidden-device="<?php esc_attr_e('Hidden on this viewport.', 'sutil-chat'); ?>"
                        aria-hidden="true"
                    >
                        <div class="sc-mock-browser">
                            <div class="sc-mock-bar">
                                <span class="sc-mock-dots"><i></i><i></i><i></i></span>
                                <span class="sc-mock-url"><?php echo esc_html((string) wp_parse_url(home_url('/'), PHP_URL_HOST) ?: 'example.com'); ?></span>
                            </div>
                            <div class="sc-mock-body">
                                <div class="sc-mock-nav">
                                    <span class="sc-mock-brand"></span>
                                    <span class="sc-mock-links"><i></i><i></i><i></i></span>
                                </div>
                                <div class="sc-mock-hero">
                                    <span class="sc-mock-line sc-mock-line--title"></span>
                                    <span class="sc-mock-line sc-mock-line--sub"></span>
                                    <span class="sc-mock-line sc-mock-line--short"></span>
                                </div>
                                <div class="sc-mock-grid">
                                    <div class="sc-mock-card"></div>
                                    <div class="sc-mock-card"></div>
                                </div>
                            </div>
                        </div>

                        <div id="sc_preview_notice" class="sc-preview-notice" hidden></div>

                        <div id="sc_preview_widget" class="sc-widget sc-widget--<?php echo esc_attr((string) $options['position']); ?> sc-widget--<?php echo esc_attr((string) $options['style']); ?>">
                            <span id="sc_preview_tooltip" class="sc-widget__tooltip" <?php echo trim((string) $options['tooltip_text']) === '' ? 'hidden' : ''; ?>>
                                <?php echo esc_html((string) $options['tooltip_text']); ?>
                            </span>
                            <span class="sc-widget__btn">
                                <svg class="sc-widget__icon" viewBox="0 0 24 24" width="24" height="24" fill="currentColor" aria-hidden="true" focusable="false">
                                    <path d="M12.04 2a9.9 9.9 0 0 0-8.57 14.84L2.2 21.8l5.1-1.33A9.9 9.9 0 1 0 12.04 2Zm5.78 14c-.24.68-1.4 1.3-1.94 1.38-.5.07-1.13.1-1.82-.12-.42-.13-.96-.31-1.65-.61-2.9-1.26-4.8-4.18-4.95-4.38-.14-.19-1.18-1.57-1.18-3s.75-2.13 1.01-2.42c.27-.29.58-.36.78-.36h.56c.18 0 .42-.07.66.5.24.58.82 2 .9 2.15.07.15.12.32.02.52-.1.19-.15.32-.29.49-.15.17-.31.38-.44.51-.15.14-.3.3-.13.59.17.29.76 1.25 1.63 2.02 1.12 1 2.07 1.31 2.36 1.46.29.14.46.12.63-.08.17-.19.73-.85.92-1.14.19-.29.39-.24.66-.14.27.1 1.7.8 1.99.95.29.14.48.22.55.34.08.12.08.7-.16 1.38Z"/>
                                </svg>
                                <span id="sc_preview_label" class="sc-widget__label" <?php echo $options['style'] !== 'pill' ? 'hidden' : ''; ?>>
                                    <?php echo esc_html((string) $options['button_label']); ?>
                                </span>
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </aside>
        <?php
    }

    private function renderToggle(string $key, string $label, bool $checked, ?string $id = null): void
    {
        $name = SUTIL_CHAT_OPTION . '[' . $key . ']';
        ?>
        <label class="sc-switch">
            <input type="hidden" name="<?php echo esc_attr($name); ?>" value="0">
            <input
                type="checkbox"
                <?php if ($id !== null) : ?>
                    id="<?php echo esc_attr($id); ?>"
                <?php endif; ?>
                name="<?php echo esc_attr($name); ?>"
                value="1"
                <?php checked($checked); ?>
            >
            <span class="sc-switch__track" aria-hidden="true"></span>
            <span><?php echo esc_html($label); ?></span>
        </label>
        <?php
    }

    /**
     * @param array<string, string> $choices
     */
    private function renderRadioPills(string $key, string $legend, array $choices, string $current): void
    {
        ?>
        <fieldset class="sc-field sc-fieldset">
            <legend class="sc-label"><?php echo esc_html($legend); ?></legend>
            <div class="sc-pills">
                <?php foreach ($choices as $value => $label) : ?>
                    <label class="sc-pill">
                        <input
                            type="radio"
                            name="<?php echo esc_attr(SUTIL_CHAT_OPTION . '[' . $key . ']'); ?>"
                            value="<?php echo esc_attr((string) $value); ?>"
                            <?php checked($current, (string) $value); ?>
                        >
                        <span><?php echo esc_html($label); ?></span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>
        <?php
    }

    private function renderRangeField(
        string $key,
        string $badgeId,
        string $label,
        int $value,
        int $min,
        int $max,
        int $step,
        string $unit
    ): void {
        $id = 'sc_' . $key;
        ?>
        <div class="sc-field">
            <label class="sc-label" for="<?php echo esc_attr($id); ?>">
                <span><?php echo esc_html($label); ?></span>
                <strong id="<?php echo esc_attr($badgeId); ?>" class="sc-range-badge"><?php echo esc_html($value . $unit); ?></strong>
            </label>
            <input
                type="range"
                id="<?php echo esc_attr($id); ?>"
                name="<?php echo esc_attr(SUTIL_CHAT_OPTION . '[' . $key . ']'); ?>"
                min="<?php echo esc_attr((string) $min); ?>"
                max="<?php echo esc_attr((string) $max); ?>"
                step="<?php echo esc_attr((string) $step); ?>"
                value="<?php echo esc_attr((string) $value); ?>"
            >
        </div>
        <?php
    }
}
