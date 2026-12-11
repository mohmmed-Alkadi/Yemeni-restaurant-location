<?php
/**
 * app/Models/Payment.php
 * -----------------------------------------------------------------------------
 * سجلات الدفع (مهيّأة للدفع الإلكتروني).
 * لا يُخزَّن أي بيانات بطاقة؛ يُحفظ معرّف العملية من البوابة فقط.
 */

declare(strict_types=1);

final class Payment
{
    /** @param array<string,mixed>|null $meta */
    public static function create(
        int $orderId,
        string $method = 'online',
        float $amount = 0.0,
        ?string $currency = null,
        ?string $gateway = null,
        ?string $transactionId = null,
        ?array $meta = null
    ): ?int {
        if ($orderId <= 0) {
            return null;
        }

        try {
            $statement = db()->prepare(
                'INSERT INTO payments
                    (order_id, payment_method, payment_status, transaction_id, gateway, amount, currency, meta)
                 VALUES
                    (:order_id, :method, :status, :txn, :gateway, :amount, :currency, :meta)'
            );

            $statement->execute([
                ':order_id' => $orderId,
                ':method'   => $method,
                ':status'   => 'pending',
                ':txn'      => $transactionId,
                ':gateway'  => $gateway,
                ':amount'   => $amount,
                ':currency' => $currency,
                ':meta'     => $meta !== null ? json_encode($meta, JSON_UNESCAPED_UNICODE) : null,
            ]);

            return (int) db()->lastInsertId();
        } catch (Throwable $exception) {
            log_exception($exception, 'payment_create');

            return null;
        }
    }

    public static function markPaid(int $id, ?string $transactionId = null, ?string $gateway = null): bool
    {
        try {
            $statement = db()->prepare(
                'UPDATE payments
                    SET payment_status = :status,
                        transaction_id = COALESCE(:txn, transaction_id),
                        gateway        = COALESCE(:gateway, gateway),
                        paid_at        = NOW()
                  WHERE id = :id'
            );
            $statement->execute([
                ':status'  => 'paid',
                ':txn'     => $transactionId,
                ':gateway' => $gateway,
                ':id'      => $id,
            ]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'payment_mark_paid');

            return false;
        }
    }

    public static function markFailed(int $id, ?string $reason = null): bool
    {
        try {
            $statement = db()->prepare(
                "UPDATE payments SET payment_status = 'failed', failure_reason = :reason WHERE id = :id"
            );
            $statement->execute([':reason' => $reason, ':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'payment_mark_failed');

            return false;
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);
            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'payment_find');

            return null;
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function forOrder(int $orderId): array
    {
        if ($orderId <= 0) {
            return [];
        }

        try {
            $statement = db()->prepare('SELECT * FROM payments WHERE order_id = :id ORDER BY created_at DESC');
            $statement->execute([':id' => $orderId]);

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'payment_for_order');

            return [];
        }
    }
}