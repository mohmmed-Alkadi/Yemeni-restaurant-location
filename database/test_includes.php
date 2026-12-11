<?php

declare(strict_types=1);

/**
 * database/test_includes.php
 * -----------------------------------------------------------------------------
 * يتحقق أن includes/header.php و navbar.php و footer.php تُنتج نفس البنية
 * التي في ملفات HTML الأصلية: نفس الـ classes والـ IDs والأزرار والروابط،
 * بدون أخطاء PHP وبدون روابط .html قديمة.
 *
 * لا يغيّر التصميم — الهدف هو تطابق البنية 100%.
 */

require_once __DIR__ . '/../app/bootstrap.php';
require_once INCLUDES_PATH . '/functions.php';

$pass = 0;
$fail = 0;

function check(string $label, bool $ok, string $detail = ''): void
{
    global $pass, $fail;

    if ($ok) {
        $pass++;
        echo "  PASS  $label\n";
        return;
    }

    $fail++;
    echo "  FAIL  $label" . ($detail === '' ? '' : "\n        -> $detail") . "\n";
}

/**
 * يرسم head + navbar فقط (بدون body/footer) لمقارنة الترويسة.
 *
 * @return array{head:string,nav:string,all:string}
 */
function render_top(string $key, string $title, string $desc): array
{
    $page = page_meta($key, $title, $desc);

    ob_start();
    include INCLUDES_PATH . '/header.php';
    $all = (string) ob_get_clean();

    $head = (string) preg_replace('#(?s)<body.*?<nav#', '<nav', $all);
    $nav = (string) preg_match('#(?s)<header class="site-header".*?</header>#', $all, $m) ? $m[0] : '';

    return ['head' => $all, 'nav' => $nav, 'all' => $all];
}

function render_bottom(): string
{
    ob_start();
    include INCLUDES_PATH . '/footer.php';

    return (string) ob_get_clean();
}

/* ========================================================================== */
echo "=== 1) الترويسة: العناصر الأساسية مطابقة للأصل ===\n";

$top = render_top('menu', 'قائمة الطعام', 'تصفح أطباقنا Yemenية.');

$required = [
    '<!DOCTYPE html>',
    '<html lang="ar" dir="rtl">',
    '<meta charset="UTF-8">',
    '<meta name="viewport" content="width=device-width, initial-scale=1.0">',
    'class="skip-link" href="#main-content"',
    'class="site-header" id="top"',
    'class="container site-header__inner"',
    'class="site-brand"',
    'class="site-brand__link"',
    'class="site-brand__logo"',
    'class="site-brand__name"',
    'class="mobile-menu-checkbox" type="checkbox" id="mobile-menu-toggle"',
    'class="mobile-menu-toggle" for="mobile-menu-toggle"',
    'class="primary-nav" id="primary-navigation"',
    'class="primary-nav__list"',
    'class="primary-nav__link is-active"',
    'aria-current="page"',
    'class="site-header__actions"',
    'class="cart-link" type="button" data-cart-toggle',
    'data-cart-count aria-live="polite"',
    'class="cart-link__icon"',
    'class="btn btn--ghost"',
    'class="btn btn--primary"',
    'assets/css/style.css',
];

foreach ($required as $needle) {
    check('contains: ' . $needle, str_contains($top['all'], $needle));
}

echo "\n=== 2) عدد روابط التنقل = 6 كما في الأصل ===\n";

preg_match_all('#<li>\s*<a class="primary-nav__link#', $top['nav'], $m);
check('exactly 6 nav links', count($m[0]) === 6, 'found=' . count($m[0]));

preg_match_all('#<li>\s*<a href="[^"]+"[^>]*>#', $top['nav'], $m2);
check('footer nav has 6 links', substr_count(render_bottom(), '<li><a href=') >= 6);

echo "\n=== 3) حالة is-active لكل صفحة ===\n";

$expectedActive = [
    'home'        => 'الرئيسية',
    'menu'        => 'قائمة الطعام',
    'about'       => 'عن المطعم',
    'reservation' => 'الحجوزات',
    'contact'     => 'تواصل معنا',
];

foreach ($expectedActive as $key => $label) {
    $rendered = render_top($key, $label, 'وصف');

    check("$key -> active on [$label]",
        (bool) preg_match(
            '#<a class="primary-nav__link is-active"\s+href="[^"]+"\s+aria-current="page">\s*' . preg_quote($label, '#') . '</a>#u',
            $rendered['all']
        ),
        'active link not found for ' . $label
    );

    check("$key -> exactly one is-active", substr_count($rendered['nav'], 'is-active') === 1,
        'count=' . substr_count($rendered['nav'], 'is-active'));
}

check('offers never active', !str_contains(render_top('offers', 'العروض', '')['nav'], 'is-active'));

echo "\n=== 4) لا روابط .html قديمة ===\n";

$headerBlock = $top['all'] . render_bottom();

check('no .html href in header/footer', !preg_match('#href="[^"]*\.html#i', $headerBlock),
    implode(', ', array_slice((array) preg_grep('#\.html#i', explode('href=', $headerBlock)), 0, 3)));

foreach (['index.php', 'menu.php', 'about.php', 'reservation.php', 'contact.php'] as $expected) {
    check('links to ' . $expected, str_contains($headerBlock, $expected));
}

echo "\n=== 5) روابط الصور تستخدم البديل المحلي ===\n";

check('no logo.webp reference (missing file)', !str_contains($headerBlock, 'logo.webp'), 'still referencing missing logo.webp');
check('hero-yemeni-food.webp resolves (file exists now)', str_contains($headerBlock, 'hero-yemeni-food.webp'));
/* 3 مرات: favicon في head + شعار الترويسة + شعار التذييل */
check('logo resolves to logo.svg (3 uses)', substr_count($headerBlock, 'assets/images/logo.svg') === 3,
    'count=' . substr_count($headerBlock, 'assets/images/logo.svg'));
check('og:image resolves to hero image, not placeholder', !preg_match('#og:image" content="[^"]*placeholder\.svg#', $top['all']));

echo "\n=== 6) بيانات SEO من settings + meta مفيد للـ JS ===\n";

check('title is "page | site name"', str_contains($top['all'], '<title>قائمة الطعام | مطعم اليمن الأصيل</title>'),
    'title line missing or wrong order');
check('meta description present', (bool) preg_match('#<meta name="description" content="[^"]{10,}">#', $top['all']));
check('meta csrf-token present', (bool) preg_match('#<meta name="csrf-token" content="[a-f0-9]{32,64}">#i', $top['all']));
check('meta api-base present', str_contains($top['all'], '<meta name="api-base" content="'), 'api-base missing');
check('api-base ends with /api', (bool) preg_match('#<meta name="api-base" content="[^"]*/api">#', $top['all']));

echo "\n=== 7) التذييل مطابق للأصل ===\n";

$footer = render_bottom();

$footerRequired = [
    '<footer class="site-footer">',
    'class="container site-footer__inner"',
    'class="site-footer__brand"',
    'class="site-footer__tagline"',
    'class="site-footer__nav"',
    'class="site-footer__title">روابط الموقع',
    'class="site-footer__social"',
    'class="site-footer__title">تابعنا',
    'class="site-footer__contact"',
    'class="site-footer__title">معلومات التواصل',
    'class="site-footer__bottom"',
    'assets/js/main.js',
    '</body>',
    '</html>',
    'href="tel:+966501234567"',
    'href="mailto:info@almonyemen.com"',
    '<address>',
    'class="social-icon"',
];

foreach ($footerRequired as $needle) {
    check('footer contains: ' . $needle, str_contains($footer, $needle));
}

echo "\n=== 8) أيقونات التواصل: 5 أيقونات ===\n";

check('exactly 5 social icons', substr_count($footer, 'class="social-icon"') === 5,
    'count=' . substr_count($footer, 'class="social-icon"'));
check('facebook/wa icons present', str_contains($footer, 'aria-label="تواصل عبر واتساب"'));
check('instagram icon present', str_contains($footer, 'حساب المطعم على إنستغرام'));
check('social links have noopener', substr_count($footer, 'rel="noopener noreferrer"') === 5,
    'count=' . substr_count($footer, 'rel="noopener noreferrer"'));

echo "\n=== 9) لا تحذيرات/أخطاء PHP أثناء الرسم ===\n";

$previous = error_reporting(E_ALL);
ini_set('display_errors', '1');

$noise = [];
set_error_handler(static function (int $no, string $str) use (&$noise): bool {
    /* نحترم @ : الأخطاء المُكبوتة ليست أخطاء حقيقية */
    if ((error_reporting() & $no) === 0) {
        return true;
    }

    $noise[] = $str;
    return true;
});

foreach (['home', 'menu', 'about', 'reservation', 'contact'] as $key) {
    $page = page_meta($key, 'عنوان', 'وصف');
    ob_start();
    include INCLUDES_PATH . '/header.php';
    include INCLUDES_PATH . '/footer.php';
    ob_end_clean();
}

restore_error_handler();
error_reporting($previous);

check('no PHP notices/warnings', $noise === [], implode(' | ', $noise));

echo "\n=== 10) الروابط النشطة صحيحة في صفحات HTML الأصلية ===\n";

$expectations = [
    'index.html'        => 'الرئيسية',
    'menu.html'         => 'قائمة الطعام',
    'about.html'        => 'عن المطعم',
    'reservation.html'  => 'الحجوزات',
    'contact.html'      => 'تواصل معنا',
];

foreach ($expectations as $file => $label) {
    $html = (string) file_get_contents(BASE_PATH . '/' . $file);
    preg_match('#<ul class="primary-nav__list">(.*?)</ul>#s', $html, $m);

    $block = $m[1] ?? '';
    $activeCount = substr_count($block, 'is-active');
    $hasActiveCurrent = str_contains($block, 'aria-current="page"');

    check("$file: exactly one active link", $activeCount === 1, 'count=' . $activeCount);
    check("$file: aria-current on active", $hasActiveCurrent);
    check("$file: active label is [$label]", str_contains($block, 'is-active" href="' ) && str_contains($block, 'aria-current="page">' . $label));
}

echo "\n" . str_repeat('-', 62) . "\n";
printf("PASS: %d   FAIL: %d\n", $pass, $fail);

exit($fail === 0 ? 0 : 1);