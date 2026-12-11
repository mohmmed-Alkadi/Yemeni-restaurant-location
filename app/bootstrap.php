<?php
/**
 * app/bootstrap.php
 * -----------------------------------------------------------------------------
 * نقطة التحميل المركزية للتطبيق:
 *   1) تعريف BASE_PATH.
 *   2) تحميل الإعدادات (config) واتصال قاعدة البيانات (database).
 *   3) تحميل كل الـ Helpers.
 *   4) تحميل كل الـ Models والـ Services.
 *   5) بدء الجلسة الآمنة في سياق الويب.
 *
 * كل صفحة وكل نقطة API تبدأ بـ:
 *     require_once __DIR__ . '/app/bootstrap.php';
 */

declare(strict_types=1);

/* ---------------------------------------------------------------------------
 * 1) المسارات
 * ------------------------------------------------------------------------- */

if (!defined('BASE_PATH')) {
    define('BASE_PATH', dirname(__DIR__));
}

/* ---------------------------------------------------------------------------
 * 2) الإعدادات + قاعدة البيانات
 * ------------------------------------------------------------------------- */

require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/config/database.php';

/* ---------------------------------------------------------------------------
 * 3) الـ Helpers
 * ------------------------------------------------------------------------- */

require_once __DIR__ . '/Helpers/functions.php';
require_once __DIR__ . '/Helpers/auth.php';
require_once __DIR__ . '/Helpers/csrf.php';
require_once __DIR__ . '/Helpers/validation.php';
require_once __DIR__ . '/Helpers/upload.php';
require_once __DIR__ . '/Helpers/view.php';
require_once __DIR__ . '/Helpers/customer_auth.php';

/* ---------------------------------------------------------------------------
 * 4) الـ Models والـ Services
 * ------------------------------------------------------------------------- */

foreach (glob(__DIR__ . '/Models/*.php') ?: [] as $model) {
    require_once $model;
}

foreach (glob(__DIR__ . '/Services/*.php') ?: [] as $service) {
    require_once $service;
}

/* ---------------------------------------------------------------------------
 * 5) الجلسة (ويب فقط)
 * ------------------------------------------------------------------------- */

if (PHP_SAPI !== 'cli' && function_exists('start_secure_session')) {
    start_secure_session();
}