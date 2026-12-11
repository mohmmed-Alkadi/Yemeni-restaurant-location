<?php
/**
 * app/Helpers/auth.php
 * -----------------------------------------------------------------------------
 * المصادقة والصلاحيات على مستوى الخادم (PHP Sessions)
 * -----------------------------------------------------------------------------
 * - تسجيل الدخول بـ password_verify()
 * - requireAdmin()  : يمنع الوصول لغير المسجلين
 * - requireRole()   : يمنع الوصول لغير المخوّلين
 * - تجديد معرّف الجلسة بعد الدخول لمنع Session Fixation
 */

declare(strict_types=1);

/** الأدوار مرتبة تنازلياً بالأعلى صلاحية */
const AUTH_ROLES = [
    'editor'    => 1,
    'manager'   => 2,
    'admin'     => 3,
    'super_admin' => 4,
];

/** البريد الذي لا يُسمح بتسجيله (حماية إضافية) */
const AUTH_BANNED_EMAILS = [];

/**
 * بصمة المتصفح — طبقة إضافية فوق الجلسة (ليست بديلاً عن password_verify).
 */
function auth_fingerprint(): string
{
    $parts = [
        $_SERVER['HTTP_USER_AGENT'] ?? '',
        $_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '',
    ];

    return hash('sha256', implode('|', $parts));
}

/**
 * هل المستخدم مسجّل دخول؟
 *
 * @return array<string,mixed>|null
 */
function auth_user(): ?array
{
    static $cached = false;
    static $user = null;

    if ($cached === true) {
        return $user;
    }

    $cached = true;

    if (empty($_SESSION['auth_user_id']) || !is_numeric($_SESSION['auth_user_id'])) {
        return null;
    }

    if (($_SESSION['auth_fingerprint'] ?? '') !== auth_fingerprint()) {
        auth_logout();
        return null;
    }

    try {
        $pdo = db();
        $statement = $pdo->prepare(
            'SELECT id, name, email, role, status, last_login_at, created_at
             FROM users WHERE id = :id LIMIT 1'
        );
        $statement->execute([':id' => (int) $_SESSION['auth_user_id']]);
        $row = $statement->fetch();

        if ($row === false || $row['status'] !== 'active') {
            auth_logout();
            return null;
        }

        $user = $row;
    } catch (Throwable $exception) {
        log_exception($exception, 'auth_user');
        $user = null;
    }

    return $user;
}

/**
 * معرّف المستخدم الحالي أو 0.
 */
function auth_id(): int
{
    $user = auth_user();
    return $user === null ? 0 : (int) $user['id'];
}

/**
 * اسم المستخدم الحالي.
 */
function auth_name(): string
{
    $user = auth_user();
    return $user === null ? '' : (string) $user['name'];
}

/**
 * هل المستخدم مسجّل دخول؟
 */
function auth_check(): bool
{
    return auth_user() !== null;
}

/**
 * هل المستخدم يملك الدور المطلوب؟
 */
function auth_has_role(string $role): bool
{
    $user = auth_user();

    if ($user === null) {
        return false;
    }

    $current = (string) $user['role'];
    $need = AUTH_ROLES[$role] ?? 99;
    $have = AUTH_ROLES[$current] ?? 0;

    return $have >= $need;
}

/**
 * تسجيل الدخول. يعيد رسالة الخطأ أو null عند النجاح.
 */
function auth_attempt(string $email, string $password): ?string
{
    $email = strtolower(clean_text($email, 190));

    if ($email === '' || $password === '') {
        return 'أدخل البريد الإلكتروني وكلمة المرور.';
    }

    if (in_array($email, AUTH_BANNED_EMAILS, true)) {
        log_security('auth_banned_attempt', ['email' => $email]);
        return 'بيانات الدخول غير صحيحة.';
    }

    try {
        $pdo = db();
        $statement = $pdo->prepare(
            'SELECT id, name, email, password, role, status FROM users WHERE email = :email LIMIT 1'
        );
        $statement->execute([':email' => $email]);
        $user = $statement->fetch();
    } catch (Throwable $exception) {
        log_exception($exception, 'auth_attempt');
        return 'تعذّر التحقق من البيانات الآن. حاول لاحقاً.';
    }

    /* رسالة موحّدة حتى لا نكشف أي الحقلين خاطئ */
    $generic = 'بيانات الدخول غير صحيحة.';

    if ($user === false) {
        /* تنفيذ hash وهمي لتوحيد زمن الاستجابة */
        password_verify($password, '$2y$12$usesomesillystringfore.HASHtoavoidtimingleakszzzzzzzzzzzz');
        log_security('auth_unknown_email', ['email' => $email]);
        return $generic;
    }

    if (!password_verify($password, (string) $user['password'])) {
        log_security('auth_wrong_password', ['user_id' => (int) $user['id']]);
        return $generic;
    }

    if ($user['status'] !== 'active') {
        return 'هذا الحساب معطّل. راجع مدير النظام.';
    }

    if (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
        try {
            $rehash = db()->prepare('UPDATE users SET password = :hash WHERE id = :id');
            $rehash->execute([
                ':hash' => password_hash($password, PASSWORD_DEFAULT),
                ':id'   => (int) $user['id'],
            ]);
        } catch (Throwable $exception) {
            log_exception($exception, 'auth_rehash');
        }
    }

    start_secure_session();
    session_regenerate_id(true);

    $_SESSION['auth_user_id']       = (int) $user['id'];
    $_SESSION['auth_fingerprint']   = auth_fingerprint();
    $_SESSION['auth_time']          = time();

    try {
        $update = db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $update->execute([':id' => (int) $user['id']]);
        log_activity('login', 'users', (int) $user['id'], 'تسجيل دخول ناجح');
    } catch (Throwable $exception) {
        log_exception($exception, 'auth_attempt_update');
    }

    log_security('auth_login_ok', ['user_id' => (int) $user['id']]);

    return null;
}

/**
 * تسجيل الخروج وتدمير الجلسة.
 */
function auth_logout(): void
{
    start_secure_session();

    $userId = (int) ($_SESSION['auth_user_id'] ?? 0);

    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $params['path'],
            'domain'   => $params['domain'],
            'secure'   => (bool) $params['secure'],
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
    }

    session_destroy();

    if ($userId > 0) {
        log_security('auth_logout', ['user_id' => $userId]);
    }
}

/**
 * حارس صفحات الإدارة — يُستدعى أول سطر في كل صفحة admin.
 */
function require_admin(): void
{
    start_secure_session();

    if (!auth_check()) {
        if (is_ajax()) {
            json_response(['ok' => false, 'message' => 'انتهت الجلسة، أعد تسجيل الدخول.'], 401);
        }

        $target = basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
        $_SESSION['_intended'] = $target;
        flash_set('admin_login', 'سجّل الدخول للوصول إلى لوحة الإدارة.');

        redirect('login.php');
    }
}

/**
 * حارس الصلاحيات — أدوار محددة.
 *
 * @param string|array<int,string> $roles
 */
function require_role(string|array $roles): void
{
    require_admin();

    $roles = is_array($roles) ? $roles : [$roles];
    $allowed = false;

    foreach ($roles as $role) {
        if (auth_has_role($role)) {
            $allowed = true;
            break;
        }
    }

    if (!$allowed) {
        log_security('auth_role_denied', [
            'user_id' => auth_id(),
            'need'    => implode(',', $roles),
            'has'     => (string) (auth_user()['role'] ?? ''),
        ]);

        abort(403, 'ليست لديك صلاحية للوصول إلى هذه الصفحة.');
    }
}

/**
 * تسجيل إجراء في سجل النشاط.
 */
function log_activity(string $action, ?string $entity = null, ?int $entityId = null, ?string $details = null): void
{
    try {
        $statement = db()->prepare(
            'INSERT INTO activity_log (user_id, action, entity, entity_id, details, ip_address)
             VALUES (:user_id, :action, :entity, :entity_id, :details, :ip)'
        );

        $statement->execute([
            ':user_id'   => auth_id() ?: null,
            ':action'    => $action,
            ':entity'    => $entity,
            ':entity_id' => $entityId,
            ':details'   => $details === null ? null : mb_substr($details, 0, 500, 'UTF-8'),
            ':ip'        => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
        ]);
    } catch (Throwable $exception) {
        log_exception($exception, 'log_activity');
    }
}
