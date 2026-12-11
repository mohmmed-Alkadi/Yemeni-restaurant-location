<?php
/**
 * app/Helpers/csrf.php
 * -----------------------------------------------------------------------------
 * حماية CSRF: رمز لكل جلسة + تحقق ثابت الزمن (hash_equals).
 * -----------------------------------------------------------------------------
 * يُستخدم في: csrf_field() داخل كل <form>، و csrf_verify() في أول كل POST.
 */

declare(strict_types=1);

/**
 * رمز CSRF للجلسة الحالية (يُنشأ مرة واحدة).
 */
function csrf_token(): string
{
    start_secure_session();

    if (!isset($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token']) || strlen($_SESSION['_csrf_token']) !== 64) {
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['_csrf_token'];
}

/**
 * حقل مخفي جاهز للإدراج داخل <form>.
 */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e(csrf_token()) . '">';
}

/**
 * قراءة الرمز من الطلب (نموذج أو ترويسة AJAX).
 */
function csrf_token_from_request(): string
{
    /* 1) نموذج HTML عادي */
    $fromPost = $_POST['_token'] ?? null;
    if (is_string($fromPost) && $fromPost !== '') {
        return $fromPost;
    }

    /* 2) ترويسة AJAX: X-CSRF-Token أو X-XSRF-Token */
    foreach (['HTTP_X_CSRF_TOKEN', 'HTTP_X_XSRF_TOKEN'] as $header) {
        $value = $_SERVER[$header] ?? null;

        if (is_string($value) && $value !== '') {
            return $value;
        }
    }

    /* 3) جسم JSON — نستخدم القارئ المخزَّن حتى لا نبتلع php://input */
    $decoded = json_decode(raw_request_body(), true);

    if (is_array($decoded)) {
        foreach (['_token', 'csrf_token'] as $key) {
            $value = $decoded[$key] ?? null;

            if (is_string($value) && $value !== '') {
                return $value;
            }
        }
    }

    return '';
}

/**
 * تحقق من الرمز — ينهي الطلب بـ 403 عند الفشل.
 */
function csrf_verify(?string $token = null): void
{
    start_secure_session();

    $token ??= csrf_token_from_request();

    if ($token === '' || !hash_equals(csrf_token(), $token)) {
        log_security('csrf_failed', [
            'path' => (string) ($_SERVER['SCRIPT_NAME'] ?? ''),
            'ip'   => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]);

        abort(403, 'انتهت صلاحية الجلسة أو رمز الحماية غير صحيح. أعد تحميل الصفحة وحاول مجدداً.');
    }
}

/**
 * تحقق اختياري (يرجع bool بدل الإنهاء).
 */
function csrf_check(?string $token = null): bool
{
    start_secure_session();

    $token ??= csrf_token_from_request();

    return $token !== '' && hash_equals(csrf_token(), $token);
}

/**
 * تدوير الرمز (بعد تسجيل الدخول أو العمليات الحساسة).
 */
function csrf_rotate(): void
{
    start_secure_session();
    $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
}
