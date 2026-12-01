<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use EstroChat\AdminPage;
use EstroChat\ButtonRenderer;
use EstroChat\Options;
use EstroChat\Styles;

$assertions = 0;

function ec_assert(bool $condition, string $message): void
{
    global $assertions;
    $assertions++;
    if (!$condition) {
        fwrite(STDERR, "FAIL: {$message}\n");
        exit(1);
    }
}

// 1. Defaults & sanitization clamps + phone + hex expansion + ID lists + excluded types
$defaults = Options::defaults();
ec_assert($defaults['enabled'] === true, 'default enabled is true');
ec_assert($defaults['style'] === 'icon', 'default style is icon');
ec_assert($defaults['bg_color'] === '#15803d', 'default bg_color is #15803d');
ec_assert($defaults['track_events'] === true, 'default track_events is true');

$partialSaved = Options::sanitize(['phone' => '5511999999999']);
ec_assert(
    $partialSaved['enabled'] === true
    && $partialSaved['show_desktop'] === true
    && $partialSaved['show_mobile'] === true
    && $partialSaved['open_new_tab'] === true
    && $partialSaved['track_events'] === true,
    'partial option array preserves true defaults'
);

$sanitized = Options::sanitize([
    'enabled'         => 1,
    'phone'           => '00 +55 (11) 99999-1234 ext 999',
    'message'         => '<script>alert(1)</script>Hi {page_title}',
    'style'           => ['array-attack'],
    'button_label'    => str_repeat('x', 60),
    'tooltip_text'    => '<b>Help</b> ' . str_repeat('y', 100),
    'tooltip_always'  => 1,
    'aria_label'      => '<i>Talk</i>',
    'position'        => 'invalid',
    'shape'           => 'rounded',
    'bg_color'        => '#0f0',
    'size'            => 120,
    'offset_x'        => 2,
    'offset_y'        => 999,
    'z_index'         => '',
    'animation'       => 'pulse',
    'show_desktop'    => 1,
    'show_mobile'     => 0,
    'delay_seconds'   => -5,
    'open_new_tab'    => 0,
    'hide_for_logged' => 1,
    'visibility_mode' => 'exclude',
    'visibility_ids'  => '12, abc, -5, 12abc, 12, 48; 105',
    'excluded_types'  => ['product', 'BAD TYPE!', 'product'],
    'track_events'    => 1,
    'event_name'      => 'WA-Click 1!',
    'custom_css'      => '</style><script>alert(1)</script>@import url(x); .estro-chat > .estro-chat__btn { opacity: 0.9; }',
]);

ec_assert($sanitized['phone'] === '551199999123499', 'phone strips leading zeros, non-digits, and caps at 15 chars');
ec_assert(!str_contains($sanitized['message'], '<script>'), 'message strips script tags');
ec_assert($sanitized['style'] === 'icon', 'non-scalar style falls back to icon');
ec_assert(mb_strlen($sanitized['button_label']) === 40, 'button_label capped at 40 chars');
ec_assert(!str_contains($sanitized['tooltip_text'], '<b>') && mb_strlen($sanitized['tooltip_text']) === 80, 'tooltip_text strips HTML and caps at 80 chars');
ec_assert($sanitized['aria_label'] === 'Talk', 'aria_label strips HTML');
ec_assert($sanitized['position'] === 'right', 'invalid position falls back to right');
ec_assert($sanitized['shape'] === 'rounded', 'valid shape preserved');
ec_assert($sanitized['bg_color'] === '#00ff00', '3-char hex expands to 6-char hex');
ec_assert($sanitized['size'] === 76, 'size clamped to max 76');
ec_assert($sanitized['offset_x'] === 8, 'offset_x clamped to min 8');
ec_assert($sanitized['offset_y'] === 160, 'offset_y clamped to max 160');
ec_assert($sanitized['z_index'] === 9990, 'empty z_index falls back to 9990');
ec_assert($sanitized['animation'] === 'pulse', 'valid animation preserved');
ec_assert($sanitized['show_mobile'] === false, 'show_mobile false preserved');
ec_assert($sanitized['delay_seconds'] === 0, 'negative delay_seconds clamps to min 0');
ec_assert($sanitized['open_new_tab'] === false, 'open_new_tab false preserved');
ec_assert($sanitized['hide_for_logged'] === true, 'hide_for_logged true preserved');
ec_assert($sanitized['visibility_ids'] === '12, 48, 105', 'visibility_ids rejects negative/dirty tokens and deduplicates');
ec_assert($sanitized['excluded_types'] === ['product', 'badtype'], 'excluded_types sanitized and deduplicated');
ec_assert($sanitized['event_name'] === 'wa_click_1', 'event_name normalized to GA4-safe identifier');
ec_assert(Options::sanitize(['event_name' => '!!!'])['event_name'] === 'whatsapp_click', 'empty sanitized event_name falls back to default');
ec_assert(stripos($sanitized['custom_css'], '</style') === false && stripos($sanitized['custom_css'], '@import') === false, 'custom_css strips unsafe tags and @import');
ec_assert(str_contains($sanitized['custom_css'], '.estro-chat > .estro-chat__btn'), 'custom_css preserves child combinator >');

// 2. Iterative CSS sanitization against nested/comment/escape bypasses
$cssBypass = '/* comment */ <style> @\69mport url(x); javajavascript:script:alert(1) expreexpression(ssion(1) behavbehavior:ior:url(x) -moz-bind-moz-binding:ing:url(x) data:text/html .estro-chat > .estro-chat__btn { border-radius: 8px; }';
$cleanCss = Options::sanitizeCss($cssBypass);
ec_assert(stripos($cleanCss, 'javascript:') === false, 'iterative sanitizeCss blocks nested javascript:');
ec_assert(stripos($cleanCss, 'expression(') === false, 'iterative sanitizeCss blocks nested expression(');
ec_assert(stripos($cleanCss, 'behavior:') === false, 'iterative sanitizeCss blocks nested behavior:');
ec_assert(stripos($cleanCss, '-moz-binding:') === false, 'iterative sanitizeCss blocks nested -moz-binding:');
ec_assert(stripos($cleanCss, 'data:') === false, 'sanitizeCss blocks data:');
ec_assert(stripos($cleanCss, '@import') === false, 'sanitizeCss blocks CSS hex-escaped @import');
ec_assert(!str_contains($cleanCss, '<'), 'sanitizeCss strips < angle bracket');
ec_assert(str_contains($cleanCss, '.estro-chat > .estro-chat__btn { border-radius: 8px; }'), 'sanitizeCss preserves valid CSS and >');

// 3. WCAG 2.1 contrast calculation
ec_assert(Options::contrastColor('#15803d') === '#ffffff', 'deep WhatsApp green gets white foreground');
ec_assert(Options::contrastColor('#25d366') === '#0f172a', 'bright WhatsApp green gets dark foreground');
ec_assert(Options::contrastColor('#0f172a') === '#ffffff', 'dark bg gets white foreground');
ec_assert(Options::contrastColor('#ffffff') === '#0f172a', 'white bg gets dark foreground');
ec_assert(Options::contrastColor('#fff') === '#0f172a', '3-char hex expands properly');
ec_assert(Options::contrastColor('invalid') === '#0f172a', 'invalid hex falls back safely');

// 4. WhatsApp URL builder + placeholders + filter
ec_assert(Options::buildWhatsAppUrl(['phone' => '']) === '', 'empty phone produces empty URL');
ec_assert(
    Options::buildWhatsAppUrl(['phone' => '+55 11 98888-7777', 'message' => '']) === 'https://wa.me/5511988887777',
    'plain phone produces clean wa.me URL'
);
$builtUrl = Options::buildWhatsAppUrl(
    ['phone' => '5511988887777', 'message' => "Hi from {page_title}\n({page_url})"],
    'Pricing & Plans',
    'https://example.test/pricing/'
);
ec_assert(
    $builtUrl === 'https://wa.me/5511988887777?text=Hi%20from%20Pricing%20%26%20Plans%20%28https%3A%2F%2Fexample.test%2Fpricing%2F%29',
    'buildWhatsAppUrl normalizes line breaks, substitutes placeholders, and rawurlencodes text'
);

$GLOBALS['ec_test_filters']['estro_chat_whatsapp_url'][] = static fn (string $u): string => $u . '&source=test';
ec_assert(str_ends_with(Options::buildWhatsAppUrl(['phone' => '5511999999999']), '&source=test'), 'estro_chat_whatsapp_url filter applies');
$GLOBALS['ec_test_filters'] = [];

// 5. Options filters (`estro_chat_defaults`, `estro_chat_options`)
$GLOBALS['ec_test_filters']['estro_chat_defaults'][] = static function (array $d): array {
    $d['bg_color'] = '#2563eb';
    return $d;
};
ec_assert(Options::defaults()['bg_color'] === '#2563eb', 'estro_chat_defaults filter applies');
$GLOBALS['ec_test_filters'] = [];

$GLOBALS['ec_test_options'] = [];
$missingOpts = Options::get();
ec_assert($missingOpts['enabled'] === true && $missingOpts['show_desktop'] === true && $missingOpts['show_mobile'] === true && $missingOpts['open_new_tab'] === true && $missingOpts['track_events'] === true, 'Options::get preserves default true booleans when option is missing');

$GLOBALS['ec_test_options'][ESTRO_CHAT_OPTION] = ['phone' => '5511999999999'];
$GLOBALS['ec_test_filters']['estro_chat_options'][] = static function (array $o): array {
    $o['bg_color'] = '<script>';
    return $o;
};
$filteredOpts = Options::get();
ec_assert($filteredOpts['bg_color'] === '#15803d', 'Options::get re-sanitizes filtered output');
$GLOBALS['ec_test_filters'] = [];

// 6. ButtonRenderer::shouldRender rules
$renderer = new ButtonRenderer();
$baseOpts = array_merge(Options::defaults(), ['phone' => '5511999999999']);

ec_assert($renderer->shouldRender($baseOpts) === true, 'renders when enabled with phone');
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['enabled' => false])) === false, 'hidden when disabled');
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['phone' => ''])) === false, 'hidden when phone empty');
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['show_desktop' => false, 'show_mobile' => false])) === false, 'hidden when both viewports disabled');

$GLOBALS['ec_test_is_admin'] = true;
ec_assert($renderer->shouldRender($baseOpts) === false, 'hidden in wp-admin');
$GLOBALS['ec_test_is_admin'] = false;

$GLOBALS['ec_test_is_logged_in'] = true;
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['hide_for_logged' => true])) === false, 'hidden for logged-in users when enabled');
$GLOBALS['ec_test_is_logged_in'] = false;

$GLOBALS['ec_test_is_singular'] = true;
$GLOBALS['ec_test_post_type'] = 'product';
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['excluded_types' => ['product']])) === false, 'hidden on excluded post type');
$GLOBALS['ec_test_post_type'] = 'page';

$GLOBALS['ec_test_queried_object'] = new WP_Post(42, 'page');
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'exclude', 'visibility_ids' => '10, 42'])) === false, 'exclude IDs hides matching page');
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'include', 'visibility_ids' => '10, 42'])) === true, 'include IDs allows matching page');
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'include', 'visibility_ids' => '10, 99'])) === false, 'include IDs hides non-matching page');
$GLOBALS['ec_test_queried_object'] = (object) ['term_id' => 42];
ec_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'exclude', 'visibility_ids' => '10, 42'])) === true, 'exclude post ID 42 does not hide taxonomy term ID 42');
$GLOBALS['ec_test_queried_object'] = null;
$GLOBALS['ec_test_queried_id'] = 0;
$GLOBALS['ec_test_is_singular'] = false;

$GLOBALS['ec_test_filters']['estro_chat_should_render'][] = static fn (): bool => false;
ec_assert($renderer->shouldRender($baseOpts) === false, 'estro_chat_should_render filter overrides visibility');
$GLOBALS['ec_test_filters'] = [];

// 7. Enqueue assets (CSS vars, evil filter blocking, conditional zero-JS) + renderButton HTML
$GLOBALS['ec_test_enqueued_styles'] = [];
$GLOBALS['ec_test_enqueued_scripts'] = [];
$GLOBALS['ec_test_inline_styles'] = [];
$GLOBALS['ec_test_options'][ESTRO_CHAT_OPTION] = [
    'enabled'       => true,
    'phone'         => '5511999999999',
    'show_desktop'  => true,
    'show_mobile'   => true,
    'delay_seconds' => 0,
    'track_events'  => false,
    'bg_color'      => '#25d366',
];
$renderer->enqueueAssets();
ec_assert(isset($GLOBALS['ec_test_enqueued_styles']['estro-chat-styles']), 'CSS enqueued');
ec_assert(!isset($GLOBALS['ec_test_enqueued_scripts']['estro-chat-script']), 'zero frontend JS when delay=0 and track_events=false');
ec_assert(str_contains($GLOBALS['ec_test_inline_styles']['estro-chat-styles'] ?? '', '--ec-fg: #0f172a'), 'bright green gets dark foreground var');

$GLOBALS['ec_test_enqueued_scripts'] = [];
$GLOBALS['ec_test_options'][ESTRO_CHAT_OPTION] = [
    'enabled'        => true,
    'phone'          => '5511999999999',
    'style'          => 'pill',
    'button_label'   => 'Talk & "Buy"',
    'tooltip_text'   => 'Online now',
    'tooltip_always' => true,
    'position'       => 'left',
    'animation'      => 'float',
    'delay_seconds'  => 3,
    'open_new_tab'   => true,
    'track_events'   => true,
    'event_name'     => 'wa_lead',
    'show_desktop'   => true,
    'show_mobile'    => false,
];
$GLOBALS['ec_test_filters']['estro_chat_css_vars'][] = static function (array $vars): array {
    $vars['evil-key'] = 'bad';
    $vars['--ec-size'] = '60px;}</style><script>alert(1)</script>';
    return $vars;
};
$renderer->enqueueAssets();
$inlineCss = $GLOBALS['ec_test_inline_styles']['estro-chat-styles'] ?? '';
ec_assert(str_starts_with($inlineCss, '.estro-chat{'), 'CSS custom vars scoped to .estro-chat');
ec_assert(isset($GLOBALS['ec_test_enqueued_scripts']['estro-chat-script']), 'JS enqueued when delay > 0 or track_events enabled');
ec_assert(!str_contains($inlineCss, 'evil-key'), 'invalid CSS var keys dropped');
ec_assert(stripos($inlineCss, '</style') === false, 'CSS var values cannot break out of style tag');
$GLOBALS['ec_test_filters'] = [];

ob_start();
$renderer->renderNoscriptFallback();
$noscriptHeadHtml = ob_get_clean();
ec_assert(str_contains($noscriptHeadHtml, '<noscript><style>.estro-chat--delayed{'), 'delay noscript fallback rendered in wp_head');

$GLOBALS['ec_test_is_singular'] = false;
$GLOBALS['wp'] = (object) ['request' => 'pricing'];
$GLOBALS['ec_test_document_title'] = 'Plans &#8211; Demo &amp; Co';
$GLOBALS['ec_test_options'][ESTRO_CHAT_OPTION]['message'] = 'Page: {page_title} ({page_url})';
ob_start();
$renderer->renderButton();
$buttonHtml = ob_get_clean();
unset($GLOBALS['wp']);
ec_assert(str_contains($buttonHtml, 'estro-chat--left'), 'left position class rendered');
ec_assert(str_contains($buttonHtml, 'estro-chat--pill'), 'pill style class rendered');
ec_assert(str_contains($buttonHtml, 'estro-chat--anim-float'), 'float animation class rendered');
ec_assert(str_contains($buttonHtml, 'estro-chat--hide-mobile'), 'hide-mobile class rendered');
ec_assert(str_contains($buttonHtml, 'estro-chat--tooltip-always'), 'tooltip-always class rendered');
ec_assert(str_contains($buttonHtml, 'estro-chat--delayed') && str_contains($buttonHtml, 'data-delay="3"') && !str_contains($buttonHtml, 'aria-hidden="true" data-track'), 'delay class and attribute rendered without aria-hidden wrapper trap');
ec_assert(!str_contains($buttonHtml, '<noscript><style>'), 'button HTML in body does not emit raw noscript style');
ec_assert(str_contains($buttonHtml, 'data-track="1"') && str_contains($buttonHtml, 'data-event="wa_lead"'), 'tracking attributes rendered');
ec_assert(str_contains($buttonHtml, '<span id="estro-chat-tooltip" role="tooltip" class="estro-chat__tooltip">Online now</span>'), 'tooltip role and id rendered');
ec_assert(str_contains($buttonHtml, 'aria-describedby="estro-chat-tooltip"'), 'button references tooltip via aria-describedby');
ec_assert(str_contains($buttonHtml, '<span class="estro-chat__label">Talk &amp; &quot;Buy&quot;</span>'), 'pill label escaped and rendered');
ec_assert(str_contains($buttonHtml, 'aria-label="Talk &amp; &quot;Buy&quot; — WhatsApp"'), 'pill default aria-label includes WhatsApp context');
ec_assert(str_contains($buttonHtml, rawurlencode('Plans – Demo & Co')), 'document title HTML entities decoded before URL encoding');
ec_assert(str_contains($buttonHtml, rawurlencode('https://example.test/pricing')), 'non-singular resolveCurrentUrl uses wp->request without query strings');
ec_assert(str_contains($buttonHtml, 'target="_blank" rel="noopener noreferrer"'), 'new tab attributes rendered');

// 8. AdminPage capability guard + render + presets validation + composer.json
$admin = new AdminPage();
$GLOBALS['ec_test_can_manage'] = false;
ob_start();
$admin->renderPage();
ec_assert(ob_get_clean() === '', 'unauthorized user gets empty renderPage output');

$GLOBALS['ec_test_can_manage'] = true;
$GLOBALS['ec_test_post_types'] = [
    'post'       => (object) ['labels' => (object) ['singular_name' => 'Post']],
    'page'       => (object) ['labels' => (object) ['singular_name' => 'Page']],
    'attachment' => (object) ['labels' => (object) ['singular_name' => 'Media']],
];
ob_start();
$admin->renderPage();
$adminHtml = ob_get_clean();
ec_assert(str_contains($adminHtml, 'id="estro-chat-preview"'), 'authorized render includes live preview');
ec_assert(str_contains($adminHtml, 'data-transfer-export') && str_contains($adminHtml, 'data-transfer-import'), 'authorized render includes Export & Import controls');
ec_assert(!str_contains($adminHtml, 'value="attachment"'), 'attachment post type excluded from checkboxes');

$composer = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);
ec_assert(is_array($composer) && ($composer['name'] ?? '') === 'heyrenan/estro-chat' && ($composer['type'] ?? '') === 'wordpress-plugin', 'composer.json defines heyrenan/estro-chat wordpress-plugin package');

$presets = AdminPage::presets();
ec_assert(count($presets) === 4, '4 curated presets defined');
foreach ($presets as $slug => $preset) {
    ec_assert(!empty($preset['label']), "preset {$slug} has label");
    ec_assert(in_array($preset['style'], Options::STYLES, true), "preset {$slug} valid style");
    ec_assert(in_array($preset['shape'], Options::SHAPES, true), "preset {$slug} valid shape");
    ec_assert(in_array($preset['animation'], Options::ANIMATIONS, true), "preset {$slug} valid animation");
    ec_assert(sanitize_hex_color($preset['bg_color']) !== null, "preset {$slug} valid bg_color");
}

// 9. Translation parity & Styles helper
$builtCss = Styles::buildInlineVars('.estro-chat', ['--ec-bg' => '#15803d', 'evil-key' => '1'], '/* c */ .a > .b { color: red; }');
ec_assert(
    str_starts_with($builtCss, '.estro-chat{--ec-bg: #15803d;}')
    && !str_contains($builtCss, 'evil-key')
    && str_contains($builtCss, '.a > .b { color: red; }'),
    'Styles::buildInlineVars scopes valid vars and appends sanitized custom CSS'
);

$l10n = require dirname(__DIR__) . '/languages/estro-chat-pt_BR.l10n.php';
$messages = $l10n['messages'] ?? [];
$potContent = (string) file_get_contents(dirname(__DIR__) . '/languages/estro-chat.pot');
ec_assert(is_array($messages) && count($messages) > 0, 'l10n file uses WP 6.5+ top-level messages array');
$phpFiles = [
    dirname(__DIR__) . '/includes/AdminPage.php',
    dirname(__DIR__) . '/includes/ButtonRenderer.php',
];
foreach ($phpFiles as $file) {
    $src = (string) file_get_contents($file);
    preg_match_all("/(?:__|esc_html__|esc_attr__|esc_html_e|esc_attr_e)\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*,\s*'estro-chat'\s*\)/", $src, $matches);
    foreach ($matches[1] as $msgid) {
        $normalized = str_replace("\\'", "'", $msgid);
        $potEscaped = str_replace('"', '\"', $normalized);
        ec_assert(
            isset($messages[$normalized]) && is_string($messages[$normalized]) && $messages[$normalized] !== '',
            "pt_BR translation missing or non-string key: {$normalized}"
        );
        ec_assert(
            str_contains($potContent, "msgid \"{$potEscaped}\""),
            "POT file missing msgid: {$normalized}"
        );
    }
}

echo "OK: {$assertions} assertions passed.\n";
