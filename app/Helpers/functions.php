<?php
/**
 * app/Helpers/functions.php
 * -----------------------------------------------------------------------------
 * دوال مساعدة عامة: الإخراج الآمن، الروابط، الجلسات، Flash، التنسيق، والسجلات.
 */

declare(strict_types=1);

/* إعدادات التطبيق — تُحمَّل مرة واحدة عبر app_config() ولا تتكرر آثارها الجانبية */
$GLOBALS['config'] = app_config();

/* =============================================================================
 * 1) الإخراج الآمن (XSS)
 * ========================================================================== */

/**
 * يهرّب أي نص قبل 출력 في HTML.
 */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * يهرّب نصاً لاستخدامه داخل JavaScript أو سمة data-*.
 */
function json_attr(mixed $value): string
{
    $encoded = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    return e($encoded === false ? '' : $encoded);
}

/**
* يصدّر JSON للردود (AJAX).
 */
function json_response(array $payload, int $status = 200): never
{
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: no-store');
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* =============================================================================
 * 2) الروابط والمسارات
 * ========================================================================== */

/**
 * يبني رابطاً مطلقاً على أساس APP_URL.
 */
function url(string $path = ''): string
{
    $base = $GLOBALS['config']['app']['url'] ?? '';
    $path = ltrim($path, '/');
    return $path === '' ? $base : $base . '/' . $path;
}

/**
 * رابط داخل مجلد application (admin).
 */
function admin_url(string $path = ''): string
{
    return url('admin/' . ltrim($path, '/'));
}

/**
 * المسار العمودي لصفحة المنتج من slug.
 */
function product_url(string $slug): string
{
    return url('product.php?slug=' . rawurlencode($slug));
}

/**
 * هل الطلب الحالي على HTTPS؟
 */
function is_https(): bool
{
    if (($_SERVER['HTTPS'] ?? '') !== '' && strtolower((string) $_SERVER['HTTPS']) !== 'off') {
        return true;
    }

    if (strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https') {
        return true;
    }

    return (int) ($_SERVER['SERVER_PORT'] ?? 80) === 443;
}

/**
 * عنوان IP الحقيقي كـ ثنائي (16 بايت) للتخزين الآمن.
 */
function client_ip_binary(): ?string
{
    $candidates = [
        $_SERVER['HTTP_CF_CONNECTING_IP'] ?? null,
        $_SERVER['HTTP_X_FORWARDED_FOR'] ?? null,
        $_SERVER['REMOTE_ADDR'] ?? null,
    ];

    foreach ($candidates as $candidate) {
        if (!is_string($candidate) || $candidate === '') {
            continue;
        }

        $ip = trim(explode(',', $candidate)[0]);
        if (filter_var($ip, FILTER_VALIDATE_IP) !== false) {
            return inet_pton($ip) ?: null;
        }
    }

    return null;
}

/**
 * هل الطلب من نوع POST؟
 */
function is_post(): bool
{
    return strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'POST';
}

/**
 * هل الطلب من نوع AJAX؟
 */
function is_ajax(): bool
{
    return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
}

/**
 * قراءة JSON من جسم الطلب (AJAX).
 */
/**
 * جسم الطلب الخام (قابل للقراءة مرة واحدة فقط في الطلب).
 *
 * php://input لا يمكن إعادة قراءته، لذا نخزّنه مؤقتاً حتى تستخدمه
 * csrf_token_from_request() وrequest_json() دون أن تبتلع إحداهما الأخرى.
 */
function raw_request_body(): string
{
    static $body = null;

    if ($body === null) {
        $raw = file_get_contents('php://input');

        $body = is_string($raw) ? $raw : '';
    }

    return $body;
}

/**
 * يقرأ الحقول من JSON أو من POST.
 *
 * @return array<string,mixed>
 */
function request_json(): array
{
    $raw = raw_request_body();

    if ($raw === '') {
        return $_POST;
    }

    $decoded = json_decode($raw, true);

    return is_array($decoded) ? $decoded : $_POST;
}

/* =============================================================================
 * 3) الجلسات
 * ========================================================================== */

/**
 * يهيّئ الجلسة بإعدادات آمنة (قبل أي إخراج).
 *
 * ملاحظة: إعدادات الـ ini والكوكيز تفشل إن كان قد أُرسل أي output مسبقاً.
 * في سكربتات CLI (أدوات وفحوص) يحدث هذا، فنتخطى تلك الإعدادات بدل رمي استثناء.
 */
function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    /** @var array<string,mixed> $config */
    $config = app_config();
    $session = $config['session'];

    if (!is_dir((string) $session['save_path'])) {
        @mkdir((string) $session['save_path'], 0775, true);
    }

    $canConfigure = !headers_sent();

    if ($canConfigure) {
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.gc_maxlifetime', (string) $session['lifetime']);

        session_name((string) $session['name']);

        $params = [
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => is_https(),
            'httponly' => true,
            'samesite' => 'Lax',
        ];

        if (PHP_VERSION_ID >= 70300) {
            session_set_cookie_params($params);
        } else {
            session_set_cookie_params(0, '/', '', (bool) $params['secure'], true);
        }
    }

    /* لا حاجة للكوكيز في CLI — الجلسة داخل العملية فقط */
    @session_save_path((string) $session['save_path']);

    if (!@session_start()) {
        /* تعذّر بدء الجلسة — يستمر الموقع بدونها، ونسجّل السبب بدل إخفائه */
        $reason = session_status() === PHP_SESSION_NONE
            ? 'انتهت الجلسة أو تعذّر فتح مجلد الحفظ.'
            : 'حالة الجلسة غير معروفة.';

        log_exception(new RuntimeException('تعذّر بدء الجلسة: ' . $reason), 'session_start');

        return;
    }

    if (!isset($_SESSION['_created_at'])) {
        $_SESSION['_created_at'] = time();
        session_regenerate_id(true);
    } elseif (time() - (int) $_SESSION['_created_at'] > 1800) {
        /* تدوير معرّف الجلسة كل 30 دقيقة */
        session_regenerate_id(true);
        $_SESSION['_created_at'] = time();
    }

    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    if (!isset($_SESSION['_flash'])) {
        $_SESSION['_flash'] = [];
    }
}

/**
 * يقرأ وقراءة واستهلاك قيمة flash.
 */
function flash(string $key, ?string $default = null): ?string
{
    $value = $_SESSION['_flash'][$key] ?? $default;
    unset($_SESSION['_flash'][$key]);

    return is_string($value) ? $value : $default;
}

/**
 * تخزين قيمة flash للصفحة التالية.
 */
function flash_set(string $key, string $message): void
{
    $_SESSION['_flash'][$key] = $message;
}

/* ملاحظة: دوال CSRF موجودة في app/Helpers/csrf.php */

/* =============================================================================
 * 4) طلب HTTP / قرارات
 * ========================================================================== */

/**
 * ينهي الطلب برمز حالة مع صفحة خطأ.
 */
function abort(int $status, string $message = ''): never
{
    if (function_exists('is_ajax') && is_ajax()) {
        json_response(['ok' => false, 'message' => $message], $status);
    }

    $page = match ($status) {
        403 => '403.php',
        404 => '404.php',
        500 => '500.php',
        default => '500.php',
    };

    $file = BASE_PATH . DIRECTORY_SEPARATOR . $page;

    if (!headers_sent()) {
        http_response_code($status);
    }

    if (is_file($file)) {
        $GLOBALS['__error_status'] = $status;
        $GLOBALS['__error_message'] = $message;
        require $file;
        exit;
    }

    echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8">'
       . '<title>' . $status . '</title><h1>' . $status . '</h1><p>' . e($message) . '</p></html>';
    exit;
}

/**
 * تحويل وتحديث (PRG pattern) لتفادي تكرار الإرسال.
 */
function redirect(string $path, int $status = 302): never
{
    if (!headers_sent()) {
        header('Location: ' . (str_starts_with($path, 'http') ? $path : url($path)), true, $status);
    }

    exit;
}

/**
* يحوّل الأرقام إلى نص عربي مقروء.
 */
function redirect_back(string $fallback = 'index.php'): never
{
    $referer = (string) ($_SERVER['HTTP_REFERER'] ?? '');

    if ($referer !== '' && str_starts_with($referer, (string) ($GLOBALS['config']['app']['url'] ?? ''))) {
        redirect($referer);
    }

    redirect($fallback);
}

/* =============================================================================
 * 6) التنسيق
 * ========================================================================== */

/**
 * تنسيق المبلغ بدون كسور غير ضرورية + فواصل عربية.
 */
function format_money(float|int|string|null $amount, bool $withCurrency = true): string
{
    $value = round((float) ($amount ?? 0), 2);

    $isWhole = abs($value - round($value)) < 0.001;
    $number = $isWhole
        ? number_format($value, 0, '.', ',')
        : number_format($value, 2, '.', ',');

    return $withCurrency ? $number . ' ' . currency_label() : $number;
}

/**
 * رمز العملة من الإعدادات.
 */
function currency_label(): string
{
    return setting_get('currency_label', 'ريال');
}

/**
 * تنظيف نص: تقليم + ضغط المسافات + إزالة المحارف التحكم.
 */
function clean_text(mixed $value, int $maxLength = 255): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $text = (string) $value;
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
    $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
    $text = trim($text);

    if ($maxLength > 0) {
        $text = mb_substr($text, 0, $maxLength, 'UTF-8');
    }

    return $text;
}

/**
 * نص متعدد الأسطر (يحافظ على أسطر جديدة مع حد أقصى للطول).
 */
function clean_multiline(mixed $value, int $maxLength = 2000): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $text = (string) $value;
    $text = str_replace(["\r\n", "\r"], "\n", $text);
    $text = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $text) ?? '';
    $text = preg_replace('/[ \t]+/u', ' ', $text) ?? $text;
    $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;
    $text = trim($text);

    if ($maxLength > 0) {
        $text = mb_substr($text, 0, $maxLength, 'UTF-8');
    }

    return $text;
}

/**
 * نص عادي مُنقّى من أي HTML (حماية إضافية ضد XSS المخزَّن).
 *
 * المستخدَم في رسائل التواصل وملاحظات الحجز وأسماء الزوار — الحقول التي
 * لا يجب أن تحتوي وسوماً. الإخراج يبقى من-responsibility عبر e() أيضاً،
 * لكن التنظيف هنا يضمن أن البيانات المحفوظة نفسها نظيفة.
 */
function clean_plain_text(mixed $value, int $maxLength = 5000, bool $keepNewlines = false): string
{
    if (!is_scalar($value)) {
        return '';
    }

    $text = (string) $value;

    /* إزالة كتل script/style كاملةً مع محتواها */
    $text = preg_replace('#<\s*(script|style|iframe|object|embed)\b[^>]*>.*?<\s*/\s*\1\s*>#is', ' ', $text) ?? $text;

    /* إزالة الوسوم الباقية */
    $text = strip_tags($text);

    /* فك ترميز الكيانات ثم إزالة أي وسم نتج عنها (حماية من &lt;script&gt;) */
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $text = preg_replace('#<\s*/?\s*[a-z][^>]*>#is', '', $text) ?? $text;
    $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

    if ($keepNewlines) {
        $text = clean_multiline($text, $maxLength);

        return $text;
    }

    return clean_text($text, $maxLength);
}

/**
 * تاريخ ميلادي بصيغة عربية مقروءة.
 */
function format_date(?string $date, bool $withTime = false): string
{
    if ($date === null || $date === '' || str_starts_with($date, '0000')) {
        return '—';
    }

    $timestamp = strtotime($date);
    if ($timestamp === false) {
        return '—';
    }

    $months = [
        1 => 'يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو',
        'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر',
    ];

    $out = (int) date('j', $timestamp) . ' ' . $months[(int) date('n', $timestamp)] . ' ' . date('Y', $timestamp);

    if ($withTime) {
        $out .= ' — ' . date('H:i', $timestamp);
    }

    return $out;
}

/**
 * تنسيق وقت 12 ساعة بالعربية.
 */
function format_time(?string $time): string
{
    if ($time === null || $time === '') {
        return '—';
    }

    $timestamp = strtotime($time);
    if ($timestamp === false) {
        return '—';
    }

    $suffix = date('a', $timestamp) === 'AM' ? 'صباحاً' : 'مساءً';

    return date('g:i', $timestamp) . ' ' . $suffix;
}

/**
 * المسار العام لصورة (يضمن Assets prefix).
 */
function asset_url(?string $path): string
{
    $path = trim((string) $path);

    if ($path === '') {
        return url('assets/images/placeholder.svg');
    }

    if (preg_match('#^(https?:)?//#i', $path) === 1) {
        return $path;
    }

    return url($path);
}

/**
 * الصورة البديلة المحلية (SVG داخل المشروع — لا روابط خارجية).
 */
function placeholder_image(): string
{
    return url('assets/images/placeholder.svg');
}

/**
 * صورة الشعار، مع بديل محلي عند غياب logo.webp.
 */
function logo_image(): string
{
    return image_url('assets/images/logo.webp', 'assets/images/logo.svg');
}

/**
 * يحلّ مسار صورة إلى رابط صالح.
 *
 * السلوك:
 *   1) روابط http/https تُعاد كما هي (مصادر خارجية موثوقة فقط).
 *   2) مسار محلي موجود على القرص  -> يُستخدم كما هو.
 *   3) مسار محلي غير موجود        -> نجرّب امتدادات بديلة (.jpg / .png / .webp / .svg).
 *   4) لا شيء موجود               -> الصورة البديلة المحلية.
 *
 * الفائدة: استبدال الصور لاحقاً لا يحتاج أي تعديل كود ولا تعديل قاعدة البيانات.
 * يكفي وضع الملف الحقيقي على نفس المسار (أو بامتداد آخر) ليعمل تلقائياً.
 *
 * @param string|null $path      المسار المخزّن في قاعدة البيانات
 * @param string      $altLogo   مسار بديل للشعار (لأنه ليس صورة طبق)
 */
function image_url(?string $path, string $altLogo = ''): string
{
    /** @var array<string,string> $cache */
    static $cache = [];

    $path = trim((string) $path);

    if ($path === '') {
        return placeholder_image();
    }

    if (isset($cache[$path])) {
        return $cache[$path];
    }

    /* رابط خارجي: يُترك كما هو */
    if (preg_match('#^(https?:)?//#i', $path) === 1) {
        return $cache[$path] = $path;
    }

    /* مسار مطلق داخل المشروع: نحوّله إلى نسبي أولاً */
    $base = (string) app_config('app.url', '');
    if ($base !== '' && str_starts_with($path, $base)) {
        $path = (string) preg_replace('#^' . preg_quote($base, '#') . '/#', '', $path);
    }

    $path = '/' . ltrim($path, '/');

    /* الملف موجود: استخدمه */
    if (is_file(BASE_PATH . $path)) {
        return $cache[$path] = url(ltrim($path, '/'));
    }

    /* جرّب امتدادات بديلة بنفس الاسم (jpg/png/webp/svg) */
    $extension = strtolower((string) pathinfo($path, PATHINFO_EXTENSION));
    $basePath  = substr($path, 0, -strlen($extension));

    if ($extension !== '') {
        foreach (['webp', 'jpg', 'jpeg', 'png', 'svg'] as $candidate) {
            if ($candidate === $extension) {
                continue;
            }

            $try = $basePath . $candidate;

            if (is_file(BASE_PATH . $try)) {
                return $cache[$path] = url(ltrim($try, '/'));
            }
        }
    }

    /* الشعار له بديل خاص */
    if ($altLogo !== '') {
        return $cache[$path] = image_url($altLogo);
    }

    return $cache[$path] = placeholder_image();
}

/**
 * نص بديل تلقائي عند غياب الصورة.
 */
function image_or_placeholder(?string $path, string $alt = '', string $altLogo = ''): string
{
    return '<img src="' . e(image_url($path, $altLogo)) . '" alt="' . e($alt) . '" loading="lazy" decoding="async">';
}

/* =============================================================================
 * 7) السجلات
 * ========================================================================== */

/**
 * يكتب سطراً في ملف سجل.
 */
function log_line(string $channel, string $message, array $context = []): void
{
    $dir = $GLOBALS['config']['paths']['logs'] ?? (STORAGE_PATH . '/logs');

    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }

    $line = sprintf(
        "[%s] %s: %s%s\n",
        date('Y-m-d H:i:s'),
        $channel,
        $message,
        $context === [] ? '' : ' | ' . json_encode($context, JSON_UNESCAPED_UNICODE)
    );

    @file_put_contents($dir . DIRECTORY_SEPARATOR . $channel . '.log', $line, FILE_APPEND | LOCK_EX);
}

/**
* يسجّل محاولة هجوم/محاولة فاشلة.
 */
function log_security(string $event, array $context = []): void
{
    log_line('security', $event, $context);
}

/**
 * يسجّل خطأ غير متوقع.
 */
function log_exception(Throwable $exception, string $where = ''): void
{
log_line('app', ($where !== '' ? $where . ': ' : '') . get_class($exception) . ' — ' . $exception->getMessage(), [
        'file'  => $exception->getFile(),
        'line'  => $exception->getLine(),
        'trace' => mb_substr($exception->getTraceAsString(), 0, 900, 'UTF-8'),
    ]);
}

/* =============================================================================
 * 9) إعدادات الموقع (من جدول settings) — تستخدمها الواجهة والـ API معاً
 * ========================================================================== */

/**
 * إعداد من جدول settings مع قيمة بديلة.
 *
 * @param  callable $defaultFactory تُستدعى فقط عند غياب الإعداد،
 *                                  فتسمح بقراءة جدول settings عند أول طلب فقط.
 */
function shop_setting(string $key, mixed $default = ''): string
{
    $value = trim((string) setting_get($key, ''));

    if ($value !== '') {
        return $value;
    }

    return is_callable($default)
        ? (string) $default()
        : (string) $default;
}

/**
 * رقم هاتف صالح للرابط tel: (يحتفظ بالصفر الدولي).
 */
function tel_link(?string $phone): string
{
    $clean = preg_replace('/[^\d+]/', '', (string) $phone) ?? '';

    return $clean === '' ? '' : $clean;
}

/**
 * رابط واتساب بصيغة دولية بدون رموز.
 */
function whatsapp_link(?string $whatsapp): string
{
    $digits = preg_replace('/\D/', '', (string) $whatsapp) ?? '';

    return $digits === '' ? '' : 'https://wa.me/' . $digits;
}
