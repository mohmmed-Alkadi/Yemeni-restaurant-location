<?php
/**
 * config/config.php
 * -----------------------------------------------------------------------------
 * إعدادات التطبيق العامة + قارئ .env
 * -----------------------------------------------------------------------------
 * كل بيانات الاتصال تُقرأ من ملف .env خارج المجلد العام، ولا تُكتب أي كلمة
 * مرور داخل ملفات PHP.
 */

declare(strict_types=1);

/* ---------------------------------------------------------------------------
 * 0) المُحمِّل (idempotent) وملف الإعدادات
 * ------------------------------------------------------------------------- */

/**
 * يعيد إعدادات التطبيق، ويحمّل config.php مرة واحدة فقط مهما تكرر الاستدعاء.
 *
 * الاستخدام:
 *     app_config();            // المصفوفة كاملة
 *     app_config('app.url');   // قيمة واحدة
 *
 * هذا يمنع خطأ "Constant already defined" وخطأ "require_once يعيد true"
 * عندما يُحمَّل config.php أكثر من مرة في الطلب نفسه.
 */
function app_config(?string $key = null, mixed $default = null): mixed
{
    if (!isset($GLOBALS['__app_config']) || !is_array($GLOBALS['__app_config'])) {
        require_once __DIR__ . '/config.php';
    }

    /** @var array<string,mixed> $config */
    $config = $GLOBALS['__app_config'] ?? [];

    if ($key === null) {
        return $config;
    }

    $value = $config;

    foreach (explode('.', $key) as $segment) {
        if (!is_array($value) || !array_key_exists($segment, $value)) {
            return $default;
        }

        $value = $value[$segment];
    }

    return $value;
}

/* إن كان الملف مُحمَّلاً مسبقاً فلا تُعد تعريف الثوابت ولا إعادة القراءة */
if (isset($GLOBALS['__app_config']) && is_array($GLOBALS['__app_config'])) {
    return $GLOBALS['__app_config'];
}

/* ---------------------------------------------------------------------------
 * 1) المسارات الأساسية
 * ------------------------------------------------------------------------- */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

define('CONFIG_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'config');
define('APP_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'app');
define('INCLUDES_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'includes');
define('DATABASE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'database');
define('STORAGE_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'storage');
define('ASSETS_PATH', BASE_PATH . DIRECTORY_SEPARATOR . 'assets');
define('UPLOADS_PATH', ASSETS_PATH . DIRECTORY_SEPARATOR . 'uploads');

/* ---------------------------------------------------------------------------
 * 2) قراءة ملف .env (بدون مكتبة خارجية)
 * ------------------------------------------------------------------------- */

/**
 * يحمّل ملف .env مرة واحدة ويعيده كمصفوفة.
 *
 * @return array<string,string>
 */
function load_env_file(string $file): array
{
    static $cached = null;
    static $loadedPath = null;

    if ($cached !== null && $loadedPath === $file) {
        return $cached;
    }

    $values = [];

    if (is_readable($file)) {
        $lines = file($file, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines !== false) {
            foreach ($lines as $line) {
                $line = trim($line);

                if ($line === '' || str_starts_with($line, '#')) {
                    continue;
                }

                $position = strpos($line, '=');
                if ($position === false) {
                    continue;
                }

                $key = trim(substr($line, 0, $position));
                $value = trim(substr($line, $position + 1));

                /* إزالة علامات الاقتباس إن وُجدت */
                if (strlen($value) >= 2) {
                    $first = $value[0];
                    $last = $value[strlen($value) - 1];
                    if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                        $value = substr($value, 1, -1);
                    }
                }

                if ($key !== '') {
                    $values[$key] = $value;
                }
            }
        }
    }

    $cached = $values;
    $loadedPath = $file;

    return $values;
}

/**
 * يقرأ قيمة من .env أو من متغيرات البيئة الفعلية.
 */
function env(string $key, mixed $default = null): mixed
{
    static $file = null;

    if ($file === null) {
        $file = load_env_file(BASE_PATH . DIRECTORY_SEPARATOR . '.env');
    }

    if (array_key_exists($key, $file) && $file[$key] !== '') {
        return $file[$key];
    }

    $real = getenv($key);
    if ($real !== false && $real !== '') {
        return $real;
    }

    return $default;
}

/**
 * يقرأ قيمة كـ int مع حد أدنى/أقصى.
 */
function env_int(string $key, int $default = 0, ?int $min = null, ?int $max = null): int
{
    $value = env($key, null);
    $int = ($value === null || $value === '') ? $default : (int) $value;

    if ($min !== null && $int < $min) {
        return $min;
    }

    if ($max !== null && $int > $max) {
        return $max;
    }

    return $int;
}

/**
 * يقرأ قيمة منطقية (true / 1 / yes / on).
 */
function env_bool(string $key, bool $default = false): bool
{
    $value = env($key, null);

    if ($value === null || $value === '') {
        return $default;
    }

    if (is_bool($value)) {
        return $value;
    }

    return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
}

/* ---------------------------------------------------------------------------
 * 3) إعدادات التطبيق
 * ------------------------------------------------------------------------- */

/** @var array<string,mixed> */
$config = [
    'app' => [
        'name' => 'مطعم اليمن الأصيل',
        'env' => (string) env('APP_ENV', 'production'),
        'debug' => env_bool('APP_DEBUG', false),
        'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
        'timezone' => (string) env('APP_TIMEZONE', 'Asia/Aden'),
        'version' => '1.0.0',
        'charset' => 'UTF-8',
    ],

    'database' => [
        'host' => (string) env('DB_HOST', '127.0.0.1'),
        'port' => env_int('DB_PORT', 3306, 1, 65535),
        'database' => (string) env('DB_DATABASE', 'restaurant_db'),
        'username' => (string) env('DB_USERNAME', ''),
        'password' => (string) env('DB_PASSWORD', ''),
        'charset' => (string) env('DB_CHARSET', 'utf8mb4'),
        'collation' => (string) env('DB_COLLATION', 'utf8mb4_unicode_ci'),
    ],

    'session' => [
        'name' => (string) env('SESSION_NAME', 'aly_restaurant_session'),
        'lifetime' => env_int('SESSION_LIFETIME', 7200, 300, 604800),
        'save_path' => STORAGE_PATH . DIRECTORY_SEPARATOR . 'sessions',
    ],

    'upload' => [
        'max_size' => env_int('UPLOAD_MAX_SIZE', 3145728, 1024, 20971520),
        'allowed_mime' => array_filter(array_map(
            'trim',
            explode(',', (string) env('UPLOAD_ALLOWED_MIME', 'image/jpeg,image/png,image/webp'))
        )),
        'directory' => UPLOADS_PATH,
        'public_path' => 'assets/uploads',
    ],

    'paths' => [
        'base' => BASE_PATH,
        'app' => APP_PATH,
        'includes' => INCLUDES_PATH,
        'database' => DATABASE_PATH,
        'storage' => STORAGE_PATH,
        'logs' => STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs',
        'uploads' => UPLOADS_PATH,
    ],
];

/* بيئة الإنتاج لا تعرض الأخطاء أبداً */
if ($config['app']['env'] === 'production') {
    $config['app']['debug'] = false;
}

date_default_timezone_set($config['app']['timezone']);

if ($config['app']['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('log_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}

if (!is_dir($config['paths']['logs'])) {
    @mkdir($config['paths']['logs'], 0775, true);
}

ini_set('error_log', $config['paths']['logs'] . DIRECTORY_SEPARATOR . 'php-error.log');

/* تخزين مؤقت للإعدادات: يتيح استدعاء app_config() و require متكرر بأمان */
$GLOBALS['__app_config'] = $config;
$GLOBALS['config'] = $config;

return $config;
