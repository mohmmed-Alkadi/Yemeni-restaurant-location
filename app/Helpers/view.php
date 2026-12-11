<?php
/**
 * app/Helpers/view.php
 * -----------------------------------------------------------------------------
 * محرك عرض بسيط: view() / partial() / section buffer + data passed safely.
 */

declare(strict_types=1);

/**
 * يرسم قالباً داخل app/Views مع استخراج المتغيرات.
 *
 * مثال: view('menu', ['categories' => $rows])
 */
function view(string $template, array $data = []): void
{
    echo render($template, $data);
}

/**
 * يرسم قالباً ويعيد النص (بدون طباعة مباشرة).
 */
function render(string $template, array $data = []): string
{
    $file = resolve_view($template);

    extract($data, EXTR_SKIP);

    ob_start();
    require $file;

    return (string) ob_get_clean();
}

/**
 * يرسم جزئياً (partial) — نفس الفكرة.
 */
function partial(string $template, array $data = []): void
{
    echo render($template, $data);
}

/**
 * يبحث عن ملف القالب: app/Views/{name}.php
 */
function resolve_view(string $template): string
{
    $template = str_replace(['..', "\0"], '', $template);
    $template = preg_replace('/[^A-Za-z0-9_\-\/]/', '', $template) ?? '';
    $file = APP_PATH . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR
        . str_replace('/', DIRECTORY_SEPARATOR, $template) . '.php';

    if (!is_file($file)) {
        throw new RuntimeException('القالب غير موجود: ' . $template);
    }

    return $file;
}

/* =============================================================================
 *  Sections (للصفحات التي تحتاج تخصيص الـ head / body)
 * ========================================================================== */

/** @var array<string,string> */
$GLOBALS['__sections'] = [];

/**
 * يضيف محتوى إلى قسم مسمّى (head, extra_css, extra_js, breadcrumb, jsonld).
 */
function section(string $name, string $content): void
{
    $GLOBALS['__sections'][$name] = ($GLOBALS['__sections'][$name] ?? '') . $content;
}

/**
 * يقرأ محتوى قسم.
 */
function section_get(string $name): string
{
    return (string) ($GLOBALS['__sections'][$name] ?? '');
}

/**
 * هل القسم موجود؟
 */
function section_has(string $name): bool
{
    return !empty($GLOBALS['__sections'][$name]);
}
