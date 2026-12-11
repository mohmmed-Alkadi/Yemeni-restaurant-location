<?php
/**
 * config/database.php
 * -----------------------------------------------------------------------------
 * اتصال PDO بقاعدة البيانات (Singleton)
 * -----------------------------------------------------------------------------
 * - PDO فقط
 * - ERRMODE_EXCEPTION
 * - utf8mb4 / utf8mb4_unicode_ci
 * - لا تُعرض تفاصيل الاتصال للزائر (يُسجَّل الخطأ فقط)
 */

declare(strict_types=1);

/** @var array<string,mixed> $config */
$config = app_config();

$GLOBALS['__db_config'] = $config['database'];

/**
 * Singleton: اتصال واحد فقط لكل الطلب.
 */
function db(): PDO
{
    static $pdo = null;

    if ($pdo instanceof PDO) {
        return $pdo;
    }

    /** @var array<string,mixed> $settings */
    $settings = $GLOBALS['__db_config'] ?? [];

    $host = $settings['host'] ?? '127.0.0.1';
    $port = $settings['port'] ?? 3306;
    $database = $settings['database'] ?? 'restaurant_db';
    $charset = $settings['charset'] ?? 'utf8mb4';
    $collation = $settings['collation'] ?? 'utf8mb4_unicode_ci';
    $username = $settings['username'] ?? '';
    $password = $settings['password'] ?? '';

    if ($username === '') {
        throw new RuntimeException(
            'لم يتم ضبط بيانات قاعدة البيانات. تأكد من وجود ملف .env وعدم تجاوزه إلى .env.example'
        );
    }

    /* الاتصال بدون تحديد قاعدة بيانات أولاً حتى نتحقق من اسم القاعدة */
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, (int) $port, $charset);
    $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, (int) $port, $database, $charset);

    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
        PDO::ATTR_STRINGIFY_FETCHES  => false,
        PDO::ATTR_PERSISTENT         => false,
    ];

    try {
        try {
            $pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $exception) {
            /* 1049 = Unknown database: نحاول إنشاء القاعدة ثم نعيد الاتصال */
            $errorInfo = $exception->errorInfo;
            $driverCode = is_array($errorInfo) ? (int) ($errorInfo[1] ?? 0) : 0;

            if ($driverCode !== 1049) {
                throw $exception;
            }

            /* اسم القاعدة والقيم النصية تُحصر بنمط صارم قبل وضعها في DDL
               (quote() في MySQL يُنتج تنصيصاً مزدوجاً لا يقيّم معرّفاً) */
            if (preg_match('/^[A-Za-z0-9_]+$/', $database) !== 1) {
                throw new RuntimeException('اسم قاعدة البيانات يحتوي على أحرف غير مسموحة.');
            }

            if (preg_match('/^[A-Za-z0-9_]+$/', $charset) !== 1
                || preg_match('/^[A-Za-z0-9_]+$/', $collation) !== 1) {
                throw new RuntimeException('قيمة CHARSET أو COLLATE غير صالحة.');
            }

            $serverPdo = new PDO($serverDsn, $username, $password, $options);
            $serverPdo->exec(
                'CREATE DATABASE IF NOT EXISTS `' . $database . '` '
                . 'DEFAULT CHARACTER SET ' . $charset . ' COLLATE ' . $collation
            );
            unset($serverPdo);

            $pdo = new PDO($dsn, $username, $password, $options);
        }

        /* ضمان ترميز الجلسة حتى لو اختلف إعدادات الخادم */
        $pdo->exec("SET NAMES {$charset} COLLATE {$collation}");
        $pdo->exec("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ENGINE_SUBSTITUTION'");
    } catch (PDOException $exception) {
        db_log_failure($exception, $host, $port, $database);
        throw $exception;
    }

    return $pdo;
}

/**
 * يسجّل فشل الاتصال في ملف السجلات دون كشفه للزائر.
 */
function db_log_failure(Throwable $exception, string $host, int $port, string $database): void
{
    $logFile = (STORAGE_PATH . DIRECTORY_SEPARATOR . 'logs' . DIRECTORY_SEPARATOR . 'database.log');

    if (!is_dir(dirname($logFile))) {
        @mkdir(dirname($logFile), 0775, true);
    }

    $line = sprintf(
        "[%s] PDO connection failed: %s | host=%s port=%d db=%s | %s:%d\n",
        date('Y-m-d H:i:s'),
        $exception->getMessage(),
        $host,
        $port,
        $database,
        $exception->getFile(),
        $exception->getLine()
    );

    @file_put_contents($logFile, $line, FILE_APPEND | LOCK_EX);
}

/**
 * فحوص الاتصال — تستخدمها صفحة Diagnostics وفي الاختبارات.
 *
 * @return array<string,mixed>
 */
function db_check(): array
{
    try {
        $pdo = db();
        $row = $pdo->query(
            'SELECT VERSION() AS version, @@character_set_server AS charset, '
            . '@@collation_server AS collation, @@default_storage_engine AS engine'
        )->fetch();

        return [
            'connected' => true,
            'message' => 'الاتصال ناجح',
            'version' => $row['version'] ?? 'unknown',
            'charset' => $row['charset'] ?? 'unknown',
            'collation' => $row['collation'] ?? 'unknown',
            'engine' => $row['engine'] ?? 'unknown',
        ];
    } catch (Throwable $exception) {
        return [
            'connected' => false,
            'message' => 'تعذّر الاتصال بقاعدة البيانات',
            'detail' => $exception->getMessage(),
        ];
    }
}
