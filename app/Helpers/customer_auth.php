<?php
/**
 * app/Helpers/customer_auth.php
 * -----------------------------------------------------------------------------
 * جلسة عميل المطعم (منفصلة تماماً عن جلسة لوحة التحكم auth.php).
 * تسمح بتسجيل الدخول للعميل أو المتابعة كزائر (بدون حساب).
 */

declare(strict_types=1);

function customer_start(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    if (function_exists('start_secure_session')) {
        start_secure_session();
    } else {
        @session_start();
    }
}

/** @param array<string,mixed> $c */
function customer_login(array $c): void
{
    customer_start();

    $_SESSION['customer_id'] = (int) ($c['id'] ?? 0);
    $_SESSION['customer_name'] = (string) ($c['name'] ?? '');
    $_SESSION['customer_phone'] = (string) ($c['phone'] ?? '');
    $_SESSION['customer_email'] = (string) ($c['email'] ?? '');
}

function customer_logout(): void
{
    customer_start();

    unset(
        $_SESSION['customer_id'],
        $_SESSION['customer_name'],
        $_SESSION['customer_phone'],
        $_SESSION['customer_email']
    );
}

function customer_id(): int
{
    customer_start();

    return (int) ($_SESSION['customer_id'] ?? 0);
}

function customer_check(): bool
{
    return customer_id() > 0;
}

/** @return array<string,mixed>|null */
function customer_data(): ?array
{
    $id = customer_id();

    if ($id <= 0) {
        return null;
    }

    if (class_exists('Customer')) {
        return Customer::find($id);
    }

    try {
        $statement = db()->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
        $statement->execute([':id' => $id]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    } catch (Throwable $exception) {
        if (function_exists('log_exception')) {
            log_exception($exception, 'customer_data');
        }

        return null;
    }
}