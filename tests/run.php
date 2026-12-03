<?php

declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

use SutilChat\AdminPage;
use SutilChat\ButtonRenderer;
use SutilChat\Options;
use SutilChat\Styles;

$assertions = 0;

function sc_assert(bool $condition, string $message): void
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
sc_assert($defaults['enabled'] === true, 'default enabled is true');
sc_assert($defaults['style'] === 'icon', 'default style is icon');
sc_assert($defaults['bg_color'] === '#15803d', 'default bg_color is #15803d');
sc_assert($defaults['track_events'] === true, 'default track_events is true');

$partialSaved = Options::sanitize(['phone' => '5511999999999']);
sc_assert(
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
]);

sc_assert($sanitized['phone'] === '551199999123499', 'phone strips leading zeros, non-digits, and caps at 15 chars');
sc_assert(!str_contains($sanitized['message'], '<script>'), 'message strips script tags');
sc_assert($sanitized['style'] === 'icon', 'non-scalar style falls back to icon');
sc_assert(mb_strlen($sanitized['button_label']) === 40, 'button_label capped at 40 chars');
sc_assert(!str_contains($sanitized['tooltip_text'], '<b>') && mb_strlen($sanitized['tooltip_text']) === 80, 'tooltip_text strips HTML and caps at 80 chars');
sc_assert($sanitized['aria_label'] === 'Talk', 'aria_label strips HTML');
sc_assert($sanitized['position'] === 'right', 'invalid position falls back to right');
sc_assert($sanitized['shape'] === 'rounded', 'valid shape preserved');
sc_assert($sanitized['bg_color'] === '#00ff00', '3-char hex expands to 6-char hex');
sc_assert($sanitized['size'] === 76, 'size clamped to max 76');
sc_assert($sanitized['offset_x'] === 8, 'offset_x clamped to min 8');
sc_assert($sanitized['offset_y'] === 160, 'offset_y clamped to max 160');
sc_assert($sanitized['z_index'] === 9990, 'empty z_index falls back to 9990');
sc_assert($sanitized['animation'] === 'pulse', 'valid animation preserved');
sc_assert($sanitized['show_mobile'] === false, 'show_mobile false preserved');
sc_assert($sanitized['delay_seconds'] === 0, 'negative delay_seconds clamps to min 0');
sc_assert($sanitized['open_new_tab'] === false, 'open_new_tab false preserved');
sc_assert($sanitized['hide_for_logged'] === true, 'hide_for_logged true preserved');
sc_assert($sanitized['visibility_ids'] === '12, 48, 105', 'visibility_ids rejects negative/dirty tokens and deduplicates');
sc_assert($sanitized['excluded_types'] === ['product', 'badtype'], 'excluded_types sanitized and deduplicated');
sc_assert($sanitized['event_name'] === 'wa_click_1', 'event_name normalized to GA4-safe identifier');
sc_assert(Options::sanitize(['event_name' => '!!!'])['event_name'] === 'whatsapp_click', 'empty sanitized event_name falls back to default');
sc_assert(!array_key_exists('custom_css', $sanitized), 'custom_css option is removed');

// 2. Iterative CSS var sanitization against nested/comment/escape bypasses in Styles::buildInlineVars()
$cssBypass = '/* comment */ <style> @\69mport url(x); javajavascript:script:alert(1) expreexpression(ssion(1) behavbehavior:ior:url(x) -moz-bind-moz-binding:ing:url(x) data:text/html 56px;}<script>';
$cleanCss = Styles::buildInlineVars('.sutil-chat', ['--sc-size' => $cssBypass]);
sc_assert(stripos($cleanCss, 'javascript:') === false, 'buildInlineVars blocks nested javascript:');
sc_assert(stripos($cleanCss, 'expression(') === false, 'buildInlineVars blocks nested expression(');
sc_assert(stripos($cleanCss, 'behavior:') === false, 'buildInlineVars blocks nested behavior:');
sc_assert(stripos($cleanCss, '-moz-binding:') === false, 'buildInlineVars blocks nested -moz-binding:');
sc_assert(stripos($cleanCss, 'data:') === false, 'buildInlineVars blocks data:');
sc_assert(stripos($cleanCss, '@import') === false, 'buildInlineVars blocks CSS hex-escaped @import');
sc_assert(stripos($cleanCss, '</style') === false && !str_contains($cleanCss, '<'), 'buildInlineVars strips < and style tags');
sc_assert(str_contains($cleanCss, '--sc-size:'), 'buildInlineVars preserves valid custom property key');

// 3. WCAG 2.1 contrast calculation
sc_assert(Options::contrastColor('#15803d') === '#ffffff', 'deep WhatsApp green gets white foreground');
sc_assert(Options::contrastColor('#25d366') === '#0f172a', 'bright WhatsApp green gets dark foreground');
sc_assert(Options::contrastColor('#0f172a') === '#ffffff', 'dark bg gets white foreground');
sc_assert(Options::contrastColor('#ffffff') === '#0f172a', 'white bg gets dark foreground');
sc_assert(Options::contrastColor('#fff') === '#0f172a', '3-char hex expands properly');
sc_assert(Options::contrastColor('invalid') === '#0f172a', 'invalid hex falls back safely');

// 4. WhatsApp URL builder + placeholders + filter
sc_assert(Options::buildWhatsAppUrl(['phone' => '']) === '', 'empty phone produces empty URL');
sc_assert(
    Options::buildWhatsAppUrl(['phone' => '+55 11 98888-7777', 'message' => '']) === 'https://wa.me/5511988887777',
    'plain phone produces clean wa.me URL'
);
$builtUrl = Options::buildWhatsAppUrl(
    ['phone' => '5511988887777', 'message' => "Hi from {page_title}\n({page_url})"],
    'Pricing & Plans',
    'https://example.test/pricing/'
);
sc_assert(
    $builtUrl === 'https://wa.me/5511988887777?text=Hi%20from%20Pricing%20%26%20Plans%20%28https%3A%2F%2Fexample.test%2Fpricing%2F%29',
    'buildWhatsAppUrl normalizes line breaks, substitutes placeholders, and rawurlencodes text'
);

$GLOBALS['sc_test_filters']['sutil_chat_whatsapp_url'][] = static fn (string $u): string => $u . '&source=test';
sc_assert(str_ends_with(Options::buildWhatsAppUrl(['phone' => '5511999999999']), '&source=test'), 'sutil_chat_whatsapp_url filter applies');
$GLOBALS['sc_test_filters'] = [];

// 5. Options filters (`sutil_chat_defaults`, `sutil_chat_options`)
$GLOBALS['sc_test_filters']['sutil_chat_defaults'][] = static function (array $d): array {
    $d['bg_color'] = '#2563eb';
    return $d;
};
sc_assert(Options::defaults()['bg_color'] === '#2563eb', 'sutil_chat_defaults filter applies');
$GLOBALS['sc_test_filters'] = [];

$GLOBALS['sc_test_options'] = [];
$missingOpts = Options::get();
sc_assert($missingOpts['enabled'] === true && $missingOpts['show_desktop'] === true && $missingOpts['show_mobile'] === true && $missingOpts['open_new_tab'] === true && $missingOpts['track_events'] === true, 'Options::get preserves default true booleans when option is missing');

$GLOBALS['sc_test_options'][SUTIL_CHAT_OPTION] = ['phone' => '5511999999999'];
$GLOBALS['sc_test_filters']['sutil_chat_options'][] = static function (array $o): array {
    $o['bg_color'] = '<script>';
    return $o;
};
$filteredOpts = Options::get();
sc_assert($filteredOpts['bg_color'] === '#15803d', 'Options::get re-sanitizes filtered output');
$GLOBALS['sc_test_filters'] = [];

// 6. ButtonRenderer::shouldRender rules
$renderer = new ButtonRenderer();
$baseOpts = array_merge(Options::defaults(), ['phone' => '5511999999999']);

sc_assert($renderer->shouldRender($baseOpts) === true, 'renders when enabled with phone');
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['enabled' => false])) === false, 'hidden when disabled');
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['phone' => ''])) === false, 'hidden when phone empty');
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['show_desktop' => false, 'show_mobile' => false])) === false, 'hidden when both viewports disabled');

$GLOBALS['sc_test_is_admin'] = true;
sc_assert($renderer->shouldRender($baseOpts) === false, 'hidden in wp-admin');
$GLOBALS['sc_test_is_admin'] = false;

$GLOBALS['sc_test_is_logged_in'] = true;
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['hide_for_logged' => true])) === false, 'hidden for logged-in users when enabled');
$GLOBALS['sc_test_is_logged_in'] = false;

$GLOBALS['sc_test_is_singular'] = true;
$GLOBALS['sc_test_post_type'] = 'product';
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['excluded_types' => ['product']])) === false, 'hidden on excluded post type');
$GLOBALS['sc_test_post_type'] = 'page';

$GLOBALS['sc_test_queried_object'] = new WP_Post(42, 'page');
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'exclude', 'visibility_ids' => '10, 42'])) === false, 'exclude IDs hides matching page');
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'include', 'visibility_ids' => '10, 42'])) === true, 'include IDs allows matching page');
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'include', 'visibility_ids' => '10, 99'])) === false, 'include IDs hides non-matching page');
$GLOBALS['sc_test_queried_object'] = (object) ['term_id' => 42];
sc_assert($renderer->shouldRender(array_merge($baseOpts, ['visibility_mode' => 'exclude', 'visibility_ids' => '10, 42'])) === true, 'exclude post ID 42 does not hide taxonomy term ID 42');
$GLOBALS['sc_test_queried_object'] = null;
$GLOBALS['sc_test_queried_id'] = 0;
$GLOBALS['sc_test_is_singular'] = false;

$GLOBALS['sc_test_filters']['sutil_chat_should_render'][] = static fn (): bool => false;
sc_assert($renderer->shouldRender($baseOpts) === false, 'sutil_chat_should_render filter overrides visibility');
$GLOBALS['sc_test_filters'] = [];

// 7. Enqueue assets (CSS vars, evil filter blocking, conditional zero-JS) + renderButton HTML
$GLOBALS['sc_test_enqueued_styles'] = [];
$GLOBALS['sc_test_enqueued_scripts'] = [];
$GLOBALS['sc_test_inline_styles'] = [];
$GLOBALS['sc_test_options'][SUTIL_CHAT_OPTION] = [
    'enabled'       => true,
    'phone'         => '5511999999999',
    'show_desktop'  => true,
    'show_mobile'   => true,
    'delay_seconds' => 0,
    'track_events'  => false,
    'bg_color'      => '#25d366',
];
$renderer->enqueueAssets();
sc_assert(isset($GLOBALS['sc_test_enqueued_styles']['sutil-chat-styles']), 'CSS enqueued');
sc_assert(!isset($GLOBALS['sc_test_enqueued_scripts']['sutil-chat-script']), 'zero frontend JS when delay=0 and track_events=false');
sc_assert(str_contains($GLOBALS['sc_test_inline_styles']['sutil-chat-styles'] ?? '', '--sc-fg: #0f172a'), 'bright green gets dark foreground var');

$GLOBALS['sc_test_enqueued_scripts'] = [];
$GLOBALS['sc_test_options'][SUTIL_CHAT_OPTION] = [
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
$GLOBALS['sc_test_filters']['sutil_chat_css_vars'][] = static function (array $vars): array {
    $vars['evil-key'] = 'bad';
    $vars['--sc-size'] = '60px;}</style><script>alert(1)</script>';
    return $vars;
};
$renderer->enqueueAssets();
$inlineCss = $GLOBALS['sc_test_inline_styles']['sutil-chat-styles'] ?? '';
sc_assert(str_starts_with($inlineCss, '.sutil-chat{'), 'CSS custom vars scoped to .sutil-chat');
sc_assert(isset($GLOBALS['sc_test_enqueued_scripts']['sutil-chat-script']), 'JS enqueued when delay > 0 or track_events enabled');
sc_assert(!str_contains($inlineCss, 'evil-key'), 'invalid CSS var keys dropped');
sc_assert(stripos($inlineCss, '</style') === false, 'CSS var values cannot break out of style tag');
$GLOBALS['sc_test_filters'] = [];

ob_start();
$renderer->renderNoscriptFallback();
$noscriptHeadHtml = ob_get_clean();
sc_assert(str_contains($noscriptHeadHtml, '<noscript><style>.sutil-chat--delayed{'), 'delay noscript fallback rendered in wp_head');

$GLOBALS['sc_test_is_singular'] = false;
$GLOBALS['wp'] = (object) ['request' => 'pricing'];
$GLOBALS['sc_test_document_title'] = 'Plans &#8211; Demo &amp; Co';
$GLOBALS['sc_test_options'][SUTIL_CHAT_OPTION]['message'] = 'Page: {page_title} ({page_url})';
ob_start();
$renderer->renderButton();
$buttonHtml = ob_get_clean();
unset($GLOBALS['wp']);
sc_assert(str_contains($buttonHtml, 'sutil-chat--left'), 'left position class rendered');
sc_assert(str_contains($buttonHtml, 'sutil-chat--pill'), 'pill style class rendered');
sc_assert(str_contains($buttonHtml, 'sutil-chat--anim-float'), 'float animation class rendered');
sc_assert(str_contains($buttonHtml, 'sutil-chat--hide-mobile'), 'hide-mobile class rendered');
sc_assert(str_contains($buttonHtml, 'sutil-chat--tooltip-always'), 'tooltip-always class rendered');
sc_assert(str_contains($buttonHtml, 'sutil-chat--delayed') && str_contains($buttonHtml, 'data-delay="3"') && !str_contains($buttonHtml, 'aria-hidden="true" data-track'), 'delay class and attribute rendered without aria-hidden wrapper trap');
sc_assert(!str_contains($buttonHtml, '<noscript><style>'), 'button HTML in body does not emit raw noscript style');
sc_assert(str_contains($buttonHtml, 'data-track="1"') && str_contains($buttonHtml, 'data-event="wa_lead"'), 'tracking attributes rendered');
sc_assert(str_contains($buttonHtml, '<span id="sutil-chat-tooltip" role="tooltip" class="sutil-chat__tooltip">Online now</span>'), 'tooltip role and id rendered');
sc_assert(str_contains($buttonHtml, 'aria-describedby="sutil-chat-tooltip"'), 'button references tooltip via aria-describedby');
sc_assert(str_contains($buttonHtml, '<span class="sutil-chat__label">Talk &amp; &quot;Buy&quot;</span>'), 'pill label escaped and rendered');
sc_assert(str_contains($buttonHtml, 'aria-label="Talk &amp; &quot;Buy&quot; — WhatsApp"'), 'pill default aria-label includes WhatsApp context');
sc_assert(str_contains($buttonHtml, rawurlencode('Plans – Demo & Co')), 'document title HTML entities decoded before URL encoding');
sc_assert(str_contains($buttonHtml, rawurlencode('https://example.test/pricing')), 'non-singular resolveCurrentUrl uses wp->request without query strings');
sc_assert(str_contains($buttonHtml, 'target="_blank" rel="noopener noreferrer"'), 'new tab attributes rendered');

// 8. AdminPage capability guard + render + presets validation + composer.json
$admin = new AdminPage();
$GLOBALS['sc_test_can_manage'] = false;
ob_start();
$admin->renderPage();
sc_assert(ob_get_clean() === '', 'unauthorized user gets empty renderPage output');

$GLOBALS['sc_test_can_manage'] = true;
$GLOBALS['sc_test_post_types'] = [
    'post'       => (object) ['labels' => (object) ['singular_name' => 'Post']],
    'page'       => (object) ['labels' => (object) ['singular_name' => 'Page']],
    'attachment' => (object) ['labels' => (object) ['singular_name' => 'Media']],
];
ob_start();
$admin->renderPage();
$adminHtml = ob_get_clean();
sc_assert(str_contains($adminHtml, 'id="sutil-chat-preview"'), 'authorized render includes live preview');
sc_assert(str_contains($adminHtml, 'data-transfer-export') && str_contains($adminHtml, 'data-transfer-import'), 'authorized render includes Export & Import controls');
sc_assert(!str_contains($adminHtml, 'custom_css'), 'authorized render omits removed Custom CSS field');
sc_assert(!str_contains($adminHtml, 'value="attachment"'), 'attachment post type excluded from checkboxes');

$composer = json_decode((string) file_get_contents(dirname(__DIR__) . '/composer.json'), true);
sc_assert(is_array($composer) && ($composer['name'] ?? '') === 'heyrenan/sutil-chat' && ($composer['type'] ?? '') === 'wordpress-plugin', 'composer.json defines heyrenan/sutil-chat wordpress-plugin package');

$presets = AdminPage::presets();
sc_assert(count($presets) === 4, '4 curated presets defined');
foreach ($presets as $slug => $preset) {
    sc_assert(!empty($preset['label']), "preset {$slug} has label");
    sc_assert(in_array($preset['style'], Options::STYLES, true), "preset {$slug} valid style");
    sc_assert(in_array($preset['shape'], Options::SHAPES, true), "preset {$slug} valid shape");
    sc_assert(in_array($preset['animation'], Options::ANIMATIONS, true), "preset {$slug} valid animation");
    sc_assert(sanitize_hex_color($preset['bg_color']) !== null, "preset {$slug} valid bg_color");
}

// 9. Text domain audit & Styles helper
$builtCss = Styles::buildInlineVars('.sutil-chat', ['--sc-bg' => '#15803d', 'evil-key' => '1', '--sc-size' => '56px;</style>']);
sc_assert(
    str_starts_with($builtCss, '.sutil-chat{--sc-bg: #15803d;--sc-size: 56px;}')
    && !str_contains($builtCss, 'evil-key')
    && stripos($builtCss, '</style') === false,
    'Styles::buildInlineVars scopes valid vars and strips unsafe payloads'
);

sc_assert(!is_dir(dirname(__DIR__) . '/languages'), 'bundled languages directory removed for translate.wordpress.org');

$phpFiles = glob(dirname(__DIR__) . '/includes/*.php') ?: [];
sc_assert(count($phpFiles) >= 4, 'includes directory contains plugin classes');
foreach ($phpFiles as $file) {
    $src = (string) file_get_contents($file);
    sc_assert(!str_contains($src, "'estro-chat'"), basename($file) . ' does not reference legacy text domain');
    preg_match_all("/(?:__|esc_html__|esc_attr__|esc_html_e|esc_attr_e)\(\s*'((?:[^'\\\\]|\\\\.)*)'\s*,\s*'([^']+)'\s*\)/", $src, $matches);
    sc_assert(count($matches[2]) > 0 || basename($file) === 'Options.php' || basename($file) === 'Styles.php', basename($file) . ' i18n scan ran');
    foreach ($matches[2] as $domain) {
        sc_assert($domain === 'sutil-chat', 'i18n call in ' . basename($file) . " uses sutil-chat text domain (got {$domain})");
    }
}

echo "OK: {$assertions} assertions passed.\n";
