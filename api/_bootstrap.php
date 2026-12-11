<?php
/**
 * api/_bootstrap.php
 * -----------------------------------------------------------------------------
 * نقطة الدخول الوحيدة لكل نقاط الـ API.
 *
 * المسؤوليات:
 *   1) تحميل التطبيق (config + PDO + Helpers + Models + Services).
 *   2) تثبيت شكل الاستجابة الذي طلبه المستخدم:
 *        نجاح: {"success":true,"message":"…","data":{…}}
 *        فشل : {"success":false,"message":"…","errors":{…}}
 *   3) رؤوس أمان + CORS محلي + Method Guard.
 *   4) CSRF لكل العمليات المغيّرة للحالة.
 *   5) معالج أخطاء واحد: لا يسرّب أي تفاصيل قاعدة بيانات للمتصفح.
 *
 * كل ملف endpoint يستدعي require_once __DIR__ . '/_bootstrap.php'; ويتحقق
 * من طلبه ثم ينهي التنفيذ بـ api_success() أو api_error().
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

require_once BASE_PATH . '/app/bootstrap.php';

/* =============================================================================
 * 1) رؤوس الأمان
 * ========================================================================== */

if (!headers_sent()) {
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: same-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

/* CORS محدود على نطاق التطبيق نفسه فقط (تطوير local) */
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
$appOrigin = rtrim((string) app_config('app.url', ''), '/');

if ($origin !== '' && $appOrigin !== '' && rtrim($origin, '/') === $appOrigin) {
    header('Access-Control-Allow-Origin: ' . $origin);
    header('Access-Control-Allow-Credentials: true');
    header('Vary: Origin');
}

if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) === 'OPTIONS') {
    if (!headers_sent()) {
        http_response_code(204);
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, X-Requested-With, X-CSRF-Token');
        header('Access-Control-Max-Age: 600');
    }

    exit;
}

/* =============================================================================
 * 2) الشكل الموحّد للاستجابة
 * ========================================================================== */

/**
 * استجابة نجاح.
 *
 * @param array<string,mixed> $data
 */
function api_success(string $message = 'تمت العملية بنجاح.', array $data = [], int $status = 200): never
{
    json_response([
        'success' => true,
        'message' => $message,
        'data'    => $data,
    ], $status);
}

/**
 * استجابة فشل (اختيارياً مع تفاصيل الحقول).
 *
 * @param array<string,string> $errors
 */
function api_error(string $message = 'حدث خطأ غير متوقع.', array $errors = [], int $status = 400): never
{
    $payload = [
        'success' => false,
        'message' => $message,
    ];

    if ($errors !== []) {
        $payload['errors'] = $errors;
    }

    json_response($payload, $status);
}

/**
 * نجاح 201 (إنشاء مورد جديد: طلب/حجز/رسالة).
 *
 * @param array<string,mixed> $data
 */
function api_created(string $message, array $data = []): never
{
    api_success($message, $data, 201);
}

/* =============================================================================
 * 3) قراءة الطلب
 * ========================================================================== */

/**
 * كل قيم الطلب: query string + body (JSON أو form) مع أولوية للـ JSON.
 *
 * @return array<string,mixed>
 */
function api_input(): array
{
    static $input = null;

    if ($input === null) {
        $input = array_merge($_GET, request_json());
    }

    return $input;
}

/**
 * قيمة نصية منظّفة.
 */
function api_str(string $key, string $default = '', int $maxLength = 255): string
{
    $value = api_input()[$key] ?? $default;

    return clean_text($value, $maxLength);
}

/**
 * قيمة عددية صحيحة (أو null إن كانت غير صالحة أو غائبة).
 */
function api_int(string $key, ?int $default = null): ?int
{
    if (!isset(api_input()[$key])) {
        return $default;
    }

    $value = api_input()[$key];

    if (is_bool($value) || is_array($value)) {
        return $default;
    }

    $clean = (string) $value;

    return preg_match('/^-?\d+$/', $clean) === 1 ? (int) $clean : $default;
}

/**
 * قيمة منطقية (يقرأ 1/0/true/false/on).
 */
function api_bool(string $key, bool $default = false): bool
{
    $value = api_input()[$key] ?? null;

    if ($value === null) {
        return $default;
    }

    if (is_bool($value)) {
        return $value;
    }

    $clean = strtolower(trim((string) (is_scalar($value) ? $value : '')));

    return in_array($clean, ['1', 'true', 'on', 'yes'], true);
}

/**
 * قيمة category slug صالحة — ترفض أي مدخل غير تصنيفي (SQLi / path traversal).
 */
function api_category_slug(string $key = 'category'): ?string
{
    $value = strtolower(trim((string) (api_input()[$key] ?? '')));

    if ($value === '' || in_array($value, ['all', '0'], true)) {
        return null;
    }

    return preg_match('/^[a-z0-9\-_]{1,140}$/', $value) === 1 ? $value : null;
}

/**
 * قائمة أرقام صحيحة من مصفوفة (option_ids مثلاً) — تتجاهل كل ما ليس رقمًا.
 *
 * @param  mixed        $value
 * @return array<int,int>
 */
function api_int_list(mixed $value): array
{
    if (is_string($value)) {
        $decoded = json_decode($value, true);
        $value = is_array($decoded) ? $decoded : explode(',', $value);
    }

    if (!is_array($value)) {
        return [];
    }

    $out = [];

    foreach ($value as $item) {
        if (is_bool($item) || is_array($item)) {
            continue;
        }

        $clean = (string) $item;

        if (preg_match('/^\d{1,10}$/', $clean) === 1) {
            $out[] = (int) $clean;
        }
    }

    return array_values(array_unique($out));
}

/**
 * تحقق من نوع method أو إيقاف فوراً بـ 405.
 *
 * @param array<int,string> $allowed
 */
function api_require_method(array $allowed): void
{
    $method = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));

    if (!in_array($method, $allowed, true)) {
        if (!headers_sent()) {
            header('Allow: ' . implode(', ', $allowed));
        }

        api_error('طريقة الطلب غير مسموح بها. المسموح: ' . implode('، ', $allowed) . '.', [], 405);
    }
}

/**
 * التحقق من CSRF لكل طلب يغيّر بيانات (POST).
 */
function api_require_csrf(): void
{
    if (!csrf_check()) {
        api_error('انتهت صلاحية الجلسة أو رمز الحماية غير صحيح. حدّث الصفحة وحاول مجدداً.', [
            '_token' => 'رمز CSRF مفقود أو غير مطابق.',
        ], 403);
    }
}

/**
 * حد بسيط لمعدل الطلبات في الجلسة (حماية أساسية من الإساءة).
 */
function api_rate_limit(string $bucket, int $maxPerMinute = 30): void
{
    start_secure_session();

    $now = time();
    $key = 'rl_' . preg_replace('/[^a-z0-9_\-]/i', '', $bucket);
    $hits = $_SESSION['_rate'][$key] ?? [];

    if (!is_array($hits)) {
        $hits = [];
    }

    $hits = array_values(array_filter(
        $hits,
        static fn ($t): bool => is_int($t) && ($now - $t) < 60
    ));

    if (count($hits) >= $maxPerMinute) {
        api_error('محاولات كثيرة في وقت قصير. انتظر قليلاً ثم أعد المحاولة.', [], 429);
    }

    $hits[] = $now;
    $_SESSION['_rate'][$key] = $hits;
}

/* =============================================================================
 * 4) معالج الأخطاء الموحّد (لا تسرّب أخطاء قاعدة البيانات)
 * ========================================================================== */

set_exception_handler(static function (Throwable $exception): void {
    log_exception($exception, 'api');

    $debug = (bool) app_config('app.debug', false);

    /* أخطاء قاعدة البيانات: 500 برسالة عامة + تفاصيل فقط في وضع debug */
    $isDatabase = $exception instanceof PDOException;

    $message = $isDatabase
        ? 'تعذّر الاتصال بقاعدة البيانات حالياً. حاول بعد قليل.'
        : ($debug
            ? $exception->getMessage()
            : 'حدث خطأ غير متوقع في الخادم. حاول مرة أخرى.');

    if (headers_sent()) {
        echo json_encode([
            'success' => false,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE | JSON_SLASHES);

        exit;
    }

    json_response(['success' => false, 'message' => $message], 500);
});

/* =============================================================================
 * 5) الـ serializers (شكل البيانات الموحّد لكل واجهة)
 * ========================================================================== */

/**
 * تحويل صف منتج من قاعدة البيانات إلى صيغة JSON آمنة للواجهة.
 *
 * الحقول المحسوبة تأتي من الخادم دائماً (لا Frontend يحسب أسعاراً):
 *   price        — السعر الأساسي
 *   final_price  — السعر بعد الخصم
 *   discount_percent
 *   url
 *
 * @param  array<string,mixed> $row
 * @return array<string,mixed>
 */
function api_product(array $row): array
{
    $final = Product::finalPrice($row);
    $original = (float) ($row['price'] ?? 0);

    return [
        'id'                => (int) ($row['id'] ?? 0),
        'name'              => (string) ($row['name'] ?? ''),
        'slug'              => (string) ($row['slug'] ?? ''),
        'short_description' => (string) ($row['short_description'] ?? ''),
        'description'       => (string) ($row['description'] ?? ''),
        'category_id'       => (int) ($row['category_id'] ?? 0),
        'category_slug'     => (string) ($row['category_slug'] ?? ''),
        'category_name'     => (string) ($row['category_name'] ?? ''),
        'price'             => $original,
        'final_price'       => $final,
        'discount_percent'  => Product::discountPercent($row),
        'is_featured'       => (int) ($row['is_featured'] ?? 0) === 1,
        'is_available'      => (int) ($row['is_available'] ?? 0) === 1,
        'status'            => (string) ($row['status'] ?? ''),
        'preparation_time'  => (int) ($row['preparation_time'] ?? 0),
        'stock'             => (int) ($row['stock'] ?? 0),
        'rating'            => (float) ($row['rating'] ?? 0),
        'reviews_count'     => (int) ($row['reviews_count'] ?? 0),
        'image'             => image_url((string) ($row['image'] ?? '')),
        'url'               => product_url((string) ($row['slug'] ?? '')),
    ];
}

/**
 * @param  array<int,array<string,mixed>> $rows
 * @return array<int,array<string,mixed>>
 */
function api_products(array $rows): array
{
    return array_values(array_map('api_product', $rows));
}

/**
 * تحويل تصنيف.
 *
 * @param  array<string,mixed> $row
 * @return array<string,mixed>
 */
function api_category(array $row): array
{
    return [
        'id'            => (int) ($row['id'] ?? 0),
        'name'          => (string) ($row['name'] ?? ''),
        'slug'          => (string) ($row['slug'] ?? ''),
        'description'   => (string) ($row['description'] ?? ''),
        'product_count' => (int) ($row['products_count'] ?? $row['product_count'] ?? 0),
        'image'         => image_url((string) ($row['image'] ?? '')),
    ];
}

/**
 * تحويل خيار منتج (سعر الزيادة يأتي من قاعدة البيانات).
 *
 * @param  array<string,mixed> $row
 * @return array<string,mixed>
 */
function api_option(array $row): array
{
    return [
        'id'           => (int) ($row['id'] ?? 0),
        'product_id'   => (int) ($row['product_id'] ?? 0),
        'name'         => (string) ($row['name'] ?? ''),
        'slug'         => (string) ($row['slug'] ?? ''),
        'type'         => (string) ($row['type'] ?? ''),
        'price'        => (float) ($row['price'] ?? 0),
        'is_default'   => (int) ($row['is_default'] ?? 0) === 1,
        'max_select'   => (int) ($row['max_select'] ?? 1),
        'sort_order'   => (int) ($row['sort_order'] ?? 0),
    ];
}

/**
 * إعدادات عامة تُرسل للواجهة (تسميات وطرق تواصل فقط — لا أسرار).
 *
 * @return array<string,mixed>
 */
function api_public_settings(): array
{
    return [
        'restaurant_name'  => shop_setting('restaurant_name', 'مطعم اليمن الأصيل'),
        'tagline'          => shop_setting('tagline'),
        'currency_label'   => shop_setting('currency_label', 'ريال يمني'),
        'phone'            => shop_setting('phone'),
        'whatsapp'         => shop_setting('whatsapp'),
        'email'            => shop_setting('email'),
        'address'          => shop_setting('address'),
        'working_hours'    => shop_setting('working_hours'),
        'delivery_fee'     => (float) shop_setting('delivery_fee', '0'),
        'free_delivery_over' => (float) shop_setting('free_delivery_over', '0'),
        'min_order'        => (float) shop_setting('min_order', '0'),
        'tax_rate'         => (float) shop_setting('tax_rate', '0'),
    ];
}