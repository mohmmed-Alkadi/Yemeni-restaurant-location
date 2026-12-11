<?php

declare(strict_types=1);

/**
 * database/test_images.php
 * فحص نظام الصور البديلة (لا روابط خارجية، وقابل للاستبدال لاحقاً).
 */

require_once __DIR__ . '/../app/bootstrap.php';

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
    echo "  FAIL  $label" . ($detail === '' ? '' : "  -> $detail") . "\n";
}

echo "=== 1) الملفات البديلة موجودة ===\n";

check('placeholder.svg on disk', is_file(BASE_PATH . '/assets/images/placeholder.svg'));
check('logo.svg on disk', is_file(BASE_PATH . '/assets/images/logo.svg'));

$placeholder = placeholder_image();
$logo = logo_image();
$ownHost = (string) parse_url((string) app_config('app.url', ''), PHP_URL_HOST);

printf("        placeholder: %s\n        logo: %s\n        own host: %s\n", $placeholder, $logo, $ownHost);

check('placeholder is served by this app', (string) parse_url($placeholder, PHP_URL_HOST) === $ownHost, $placeholder);
check('logo is served by this app', (string) parse_url($logo, PHP_URL_HOST) === $ownHost, $logo);
check('placeholder points to the svg', str_ends_with($placeholder, 'assets/images/placeholder.svg'));
check('logo is the local svg', str_ends_with($logo, 'assets/images/logo.svg'));

echo "\n=== 2) المسار الفارغ/null يرجع البديل ===\n";

check('empty string', image_url('') === $placeholder);
check('null', image_url(null) === $placeholder);
check('whitespace', image_url('   ') === $placeholder);

echo "\n=== 3) صورة غير موجودة ترجع البديل ===\n";

$missing = image_url('assets/images/dish-mandi-meat.webp');
printf("        dish-mandi-meat.webp -> %s\n", $missing);

check('missing dish -> placeholder', $missing === $placeholder);

echo "\n=== 4) الشعار يرجع logo.svg ===\n";

check('missing logo -> logo.svg', $logo === url('assets/images/logo.svg'), $logo);

echo "\n=== 5) روابط خارجية تُترك كما هي ===\n";

$external = 'https://cdn.example.com/dish.jpg';
check('external kept', image_url($external) === $external);

$protocolRelative = '//cdn.example.com/dish.jpg';
check('protocol-relative kept', image_url($protocolRelative) === $protocolRelative);

echo "\n=== 6) لا روابط خارجية عشوائية في ملفات المشروع ===\n";

$forbidden = 0;
$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator(BASE_PATH, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $file) {
    if (!$file->isFile()) {
        continue;
    }

    $name = $file->getFilename();
    $ext = strtolower($file->getExtension());

    if (!in_array($ext, ['php', 'html', 'js', 'css', 'sql'], true)) {
        continue;
    }

    /* ملفات السجلات والاختبارات ليست واجهة المستخدم */
    if (str_contains($name, 'test_') || str_contains($name, 'build_seed') || str_contains($name, 'verify_seed')) {
        continue;
    }

    $path = str_replace('\\', '/', $file->getPathname());
    $contents = (string) file_get_contents($path);

    /* نبحث عن img src يشير لمصدر صور خارجي */
    if (preg_match_all('#<img[^>]+src=["\'](https?:)?//[^"\']+["\']#i', $contents, $m) > 0) {
        foreach ($m[0] as $hit) {
            echo "        $path: $hit\n";
            $forbidden++;
        }
    }
}

check('no external <img src> in shipped files', $forbidden === 0, "found=$forbidden");

echo "\n=== 7) كل صور قاعدة البيانات تُحلّ إلى رابط صالح ===\n";

$pdo = db();
$rows = $pdo->query('SELECT slug, image FROM products')->fetchAll();

$broken = 0;
$placeholderHits = 0;

foreach ($rows as $row) {
    $resolved = image_url((string) $row['image']);

    if ($resolved === '') {
        echo "        {$row['slug']}: empty\n";
        $broken++;
        continue;
    }

    if ($resolved === $placeholder) {
        $placeholderHits++;
    }
}

printf("        products=%d  resolved-to-placeholder=%d  broken=%d\n",
    count($rows), $placeholderHits, $broken);

check('no product resolves to empty', $broken === 0);
check('all 45 products currently fall back', $placeholderHits === 45, "hits=$placeholderHits");

echo "\n=== 8) الاستبدال لاحقاً يعمل بلا تعديل كود ===\n";

/* نحاكي إضافة الصورة الحقيقية بنفس المسار-but بامتداد مختلف */
$probeDir = BASE_PATH . '/assets/images';
$probePath = $probeDir . '/dish-mandi-meat.jpg';

$before = image_url('assets/images/dish-mandi-meat.webp');
file_put_contents($probePath, 'fake-jpeg-bytes');
clearstatcache();
$after = image_url('assets/images/dish-mandi-meat.webp');

check('before install -> placeholder', $before === $placeholder, $before);
check('after install with .jpg -> uses .jpg', str_ends_with($after, 'assets/images/dish-mandi-meat.jpg'), $after);

unlink($probePath);
clearstatcache();

$restored = image_url('assets/images/dish-mandi-meat.webp');
check('after removal -> placeholder again', $restored === $placeholder, $restored);

echo "\n=== 9) سلامة ملف SVG ===\n";

$svg = (string) file_get_contents(BASE_PATH . '/assets/images/placeholder.svg');
check('svg is valid utf-8', mb_check_encoding($svg, 'UTF-8'));
check('svg has no external ref', !preg_match('#(xlink:href|href)="https?://#i', $svg));
check('svg has no script', !preg_match('#<script#i', $svg));

echo "\n" . str_repeat('-', 60) . "\n";
printf("PASS: %d   FAIL: %d\n", $pass, $fail);

exit($fail === 0 ? 0 : 1);