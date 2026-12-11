<?php
/**
 * app/Models/Order.php
 * -----------------------------------------------------------------------------
 * استعلامات الطلبات للوحة الإدارة وللعملاء.
 * كتابة الطلب نفسه في OrderService (لأنها تحتاج Transaction).
 */

declare(strict_types=1);

final class Order
{
    /**
     * طلبات مع pagination + فلاتر.
     *
     * @param  array<string,mixed> $filters
     *         status, payment, search, date_from, date_to, page, per_page
     * @return array<string,mixed>
     */
    public static function paginate(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 20)));
        $offset = ($page - 1) * $perPage;

        $where = '1 = 1';
        $params = [];

        $status = (string) ($filters['status'] ?? '');

        if ($status !== '' && in_array($status, OrderService::statuses(), true)) {
            $where .= ' AND o.order_status = :status';
            $params[':status'] = $status;
        }

        $payment = (string) ($filters['payment'] ?? '');

        if ($payment !== '' && in_array($payment, ['unpaid', 'paid', 'refunded'], true)) {
            $where .= ' AND o.payment_status = :payment';
            $params[':payment'] = $payment;
        }

        $search = trim(clean_text($filters['search'] ?? '', 120));

        if ($search !== '') {
            $where .= ' AND (o.order_number LIKE :s1 OR o.customer_name LIKE :s2 OR o.customer_phone LIKE :s3)';
            $params[':s1'] = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
            $params[':s3'] = '%' . $search . '%';
        }

        $dateFrom = self::validDate($filters['date_from'] ?? null);

        if ($dateFrom !== null) {
            $where .= ' AND DATE(o.created_at) >= :date_from';
            $params[':date_from'] = $dateFrom;
        }

        $dateTo = self::validDate($filters['date_to'] ?? null);

        if ($dateTo !== null) {
            $where .= ' AND DATE(o.created_at) <= :date_to';
            $params[':date_to'] = $dateTo;
        }

        try {
            $count = db()->prepare("SELECT COUNT(*) FROM orders o WHERE $where");
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $statement = db()->prepare(
                "SELECT o.*,
                        (SELECT COUNT(*) FROM order_items i WHERE i.order_id = o.id) AS items_count
                   FROM orders o
                  WHERE $where
                  ORDER BY o.created_at DESC
                  LIMIT $perPage OFFSET $offset"
            );
            $statement->execute($params);

            return [
                'items'    => $statement->fetchAll(),
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => max(1, (int) ceil($total / $perPage)),
            ];
        } catch (Throwable $exception) {
            log_exception($exception, 'order_paginate');

            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 1];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'order_find');

            return null;
        }
    }

    /** @return array<string,mixed>|null */
    public static function findByNumber(string $number): ?array
    {
        try {
            $statement = db()->prepare(
                'SELECT * FROM orders WHERE order_number = :n LIMIT 1'
            );
            $statement->execute([':n' => $number]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'order_find_by_number');

            return null;
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function items(int $orderId): array
    {
        try {
            $statement = db()->prepare(
                'SELECT * FROM order_items WHERE order_id = :id ORDER BY id'
            );
            $statement->execute([':id' => $orderId]);

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'order_items');

            return [];
        }
    }

    /**
     * عدد الطلبات بحالة معينة (للوحة المعلومات).
     *
     * @return array<string,int>
     */
    public static function statusCounts(): array
    {
        $counts = array_fill_keys(OrderService::statuses(), 0);

        try {
            $rows = db()->query(
                'SELECT order_status, COUNT(*) AS c FROM orders GROUP BY order_status'
            )->fetchAll();

            foreach ($rows as $row) {
                $counts[(string) $row['order_status']] = (int) $row['c'];
            }

            return $counts;
        } catch (Throwable $exception) {
            log_exception($exception, 'order_status_counts');

            return $counts;
        }
    }

    /**
     * طلبات العميل (لتتبع طلبه بعد الشراء).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function forCustomer(string $phone, int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));

        try {
            $statement = db()->prepare(
                "SELECT id, order_number, order_status, payment_status, total, created_at
                   FROM orders
                  WHERE customer_phone = :phone
                  ORDER BY created_at DESC
                  LIMIT $limit"
            );
            $statement->execute([':phone' => clean_text($phone, 30)]);

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'order_for_customer');

            return [];
        }
    }

    /**
     * حذف طلب (لن تُستخدم في الإنتاج إلا للأرشفة).
     */
    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM orders WHERE id = :id');
            $statement->execute([':id' => $id]);

            $deleted = $statement->rowCount() > 0;

            if ($deleted) {
                log_activity('order_delete', 'orders', $id, 'حذف طلب');
            }

            return $deleted;
        } catch (Throwable $exception) {
            log_exception($exception, 'order_delete');

            return false;
        }
    }

    private static function validDate(mixed $value): ?string
    {
        if ($value === null || $value === '' || !is_scalar($value)) {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);

        return $parsed === false ? null : $parsed->format('Y-m-d');
    }
}
