<?php
/**
 * includes/header.php
 * -----------------------------------------------------------------------------
 * ترويسة الصفحة المشتركة: <head> كامل + <body> + الترويسة والتنقل.
 *
 * يقرأ من متغيّر $page (-array) الذي تنتجه page_meta()، ويحمّل navbar.php.
 * لا يغيّر التصميم ولا الـ classes ولا الـ IDs ولا ترتيب العناصر.
 *
 * الاستخدام في أي صفحة:
 *     $page = page_meta('menu', 'قائمة الطعام', 'وصف الصفحة…');
 *     include INCLUDES_PATH . '/header.php';
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    exit('Direct access denied.');
}

if (!is_array($page ?? null)) {
    exit('header.php requires $page from page_meta().');
}

require_once INCLUDES_PATH . '/functions.php';

$pageActive = (string) $page['active'];
$page_active = $pageActive;

/* إعدادات تُستخدم في الترويسة والتذييل */
$siteName = shop_setting('restaurant_name', 'مطعم اليمن الأصيل');
$tagline = shop_setting('tagline', 'مطبخ يمني أصيل');
$phone = shop_setting('phone', '+966501234567');
$email = shop_setting('email', 'info@almonyemen.com');
$address = shop_setting('address', 'العلا، المملكة العربية السعودية');
$workingHours = shop_setting('working_hours', 'السبت - الخميس: 12:00 م - 11:00 م');
$whatsapp = shop_setting('whatsapp', '966501234567');

$assetVersion = (string) app_config('app.version', '1.0.0');

?><!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <!-- الوضع الليلي: تطبيق مبكر لمنع الوميض قبل الرسم -->
    <script>
        (function () {
            try {
                var t = localStorage.getItem('aly_theme');
                if (t !== 'dark' && t !== 'light') {
                    t = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                }
                document.documentElement.setAttribute('data-theme', t);
            } catch (e) { }
        })();
    </script>

    <!-- ==================== SEO ==================== -->
    <title><?= e($page['full_title']) ?></title>
    <meta name="description" content="<?= e($page['description']) ?>">
    <meta name="robots" content="<?= e($page['robots']) ?>">

    <!-- Open Graph -->
    <meta property="og:type" content="<?= e($page['og_type']) ?>">
    <meta property="og:locale" content="ar_SA">
    <meta property="og:site_name" content="<?= e($siteName) ?>">
    <meta property="og:title" content="<?= e($page['title'] === '' ? $siteName : $page['title']) ?>">
    <meta property="og:description" content="<?= e($page['description']) ?>">
    <meta property="og:image" content="<?= e(image_url((string) $page['og_image'])) ?>">
    <link rel="canonical" href="<?= e(url((string) $page['canonical'])) ?>">

    <!-- Twitter -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= e($page['title'] === '' ? $siteName : $page['title']) ?>">
    <meta name="twitter:description" content="<?= e($page['description']) ?>">
    <meta name="twitter:image" content="<?= e(image_url((string) $page['og_image'])) ?>">
    <meta name="theme-color" content="#A5642D">

    <link rel="icon" href="<?= e(logo_image()) ?>" type="image/svg+xml">

    <!-- الخطوط: preconnect + تحميل غير حاجب عبر <link> بدل @import -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap">

    <!-- المرحلة الثانية: CSS -->
    <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>?v=<?= e($assetVersion) ?>">

    <!-- رمز CSRF لكل طلبات POST (AJAX) — تُقرأ منه main.js -->
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <!-- رابط الـ API/menu المستخدم من main.js كبديل وحيد عن MOCK_PRODUCTS -->
    <meta name="api-base" content="<?= e(url('api')) ?>">
</head>

<body<?= $page['body_class'] !== '' ? ' class="' . e($page['body_class']) . '"' : '' ?>>
    <a class="skip-link" href="#main-content">تخطي إلى المحتوى الرئيسي</a>

<?php require INCLUDES_PATH . '/navbar.php'; ?>