<?php
/**
 * sitemap.php
 * -----------------------------------------------------------------------------
 * خريطة موقع ديناميكية (sitemap.xml) تُبنى من صفحات الموقع.
 *
 * تستنتج الدومين من الطلب الحالي (HTTP_HOST + HTTPS)، لذا لا تحتاج أي نطاق
 * ثابت — تعمل على أي هوست. عند الانتقال إلى نسخ .php للصفحات، فقط أضف/بدّل
 * المسارات في المصفوفة $pages بالأسفل.
 *
 * للاستخدام: أضف رابطها في robots.txt (موجود) وارفع الملف مع الموقع.
 */

declare(strict_types=1);

/* ------------------------------------------------------------------ الأساس */

$scheme = 'http';
$forwarded = (string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '');
if ($forwarded !== '') {
    $scheme = strtolower(trim(explode(',', $forwarded)[0]));
} elseif (
    (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
    || (string) ($_SERVER['SERVER_PORT'] ?? '') === '443'
) {
    $scheme = 'https';
}

$host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');

/* إن وُجدت إعدادات التطبيق (APP_URL) فهي المرجع عند التشغيل المحلي */
$envFile = __DIR__ . '/.env';
if (is_readable($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
        if (preg_match('/^\s*APP_URL\s*=\s*(.+)\s*$/', $line, $m) === 1) {
            $appUrl = trim(trim($m[1]), "\"'");
            if ($appUrl !== '' && PHP_SAPI === 'cli') {
                $scheme = (string) (parse_url($appUrl, PHP_URL_SCHEME) ?: $scheme);
                $host = (string) (parse_url($appUrl, PHP_URL_HOST) ?: $host);
            }
            break;
        }
    }
}

$base = $scheme . '://' . $host;

/* ------------------------------------------------------------------ الصفحات */

/**
 * @var array<int, array{loc:string, priority:string, changefreq:string}>
 */
$pages = [
    ['loc' => 'index.html',       'priority' => '1.0', 'changefreq' => 'weekly'],
    ['loc' => 'menu.html',        'priority' => '0.9', 'changefreq' => 'weekly'],
    ['loc' => 'about.html',       'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => 'reservation.html', 'priority' => '0.8', 'changefreq' => 'monthly'],
    ['loc' => 'contact.html',     'priority' => '0.7', 'changefreq' => 'monthly'],
    ['loc' => 'product.html',     'priority' => '0.6', 'changefreq' => 'monthly'],
];

$lastmod = gmdate('Y-m-d');

header('Content-Type: application/xml; charset=UTF-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach ($pages as $p) {
    echo "  <url>\n";
    echo '    <loc>' . htmlspecialchars($base . '/' . ltrim($p['loc'], '/'), ENT_XML1) . "</loc>\n";
    echo "    <lastmod>{$lastmod}</lastmod>\n";
    echo "    <changefreq>{$p['changefreq']}</changefreq>\n";
    echo "    <priority>{$p['priority']}</priority>\n";
    echo "  </url>\n";
}
echo '</urlset>' . "\n";