<?php
/**
 * app/Models/Customer.php
 * -----------------------------------------------------------------------------
 * عملاء المطعم (ينشأون تلقائياً مع الطلب أو الحجز).
 */

declare(strict_types=1);

final class Customer
{
    /** @return array<int,array<string,mixed>> */
    public static function paginate(int $page = 1, int $perPage = 25, string $search = ''): array
    {
        $perPage = max(1, min(100, $perPage));
        $offset = max(0, ($page - 1) * $perPage);
        $search = trim(clean_text($search, 120));

        $where = '1 = 1';
        $params = [];

        if ($search !== '') {
            $where = '(c.name LIKE :s1 OR c.phone LIKE :s2 OR c.email LIKE :s3)';
            $params[':s1'] = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
            $params[':s3'] = '%' . $search . '%';
        }

        try {
            $count = db()->prepare("SELECT COUNT(*) FROM customers c WHERE $where");
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $statement = db()->prepare(
                "SELECT c.*,
                        (SELECT COUNT(*) FROM orders o WHERE o.customer_id = c.id) AS orders_count,
                        (SELECT COALESCE(SUM(o.total), 0) FROM orders o
                          WHERE o.customer_id = c.id AND o.order_status <> 'cancelled') AS orders_total
                   FROM customers c
                  WHERE $where
                  ORDER BY c.created_at DESC
                  LIMIT $perPage OFFSET $offset"
            );
            $statement->execute($params);

            return [
                'items'    => $statement->fetchAll(),
                'total'    => $total,
                'page'     => max(1, $page),
                'per_page' => $perPage,
                'pages'    => max(1, (int) ceil($total / $perPage)),
            ];
        } catch (Throwable $exception) {
            log_exception($exception, 'customer_paginate');

            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 1];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM customers WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'customer_find');

            return null;
        }
    }

    /**
     * إحصائيات العميل: عدد الطلبات وإجمالي الإنفاق.
     *
     * @return array<string,mixed>
     */
    public static function stats(int $customerId): array
    {
        try {
            $statement = db()->prepare(
                "SELECT COUNT(*) AS orders_count,
                        COALESCE(SUM(CASE WHEN order_status <> 'cancelled' THEN total ELSE 0 END), 0) AS spent
                   FROM orders WHERE customer_id = :id"
            );
            $statement->execute([':id' => $customerId]);

            $row = $statement->fetch();

            return [
                'orders' => (int) ($row['orders_count'] ?? 0),
                'spent'  => (float) ($row['spent'] ?? 0),
            ];
        } catch (Throwable $exception) {
            log_exception($exception, 'customer_stats');

            return ['orders' => 0, 'spent' => 0.0];
        }
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data): bool
    {
        $current = self::find($id);

        if ($current === null) {
            return false;
        }

        try {
            $statement = db()->prepare(
                'UPDATE customers SET name = :name, phone = :phone, email = :email,
                        address = :address, notes = :notes
                  WHERE id = :id'
            );

            $email = strtolower(clean_text($data['email'] ?? '', 190));

            $statement->execute([
                ':name'    => clean_text($data['name'] ?? $current['name'], 120),
                ':phone'   => clean_text($data['phone'] ?? $current['phone'], 30),
                ':email'   => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null,
                ':address' => clean_multiline($data['address'] ?? '', 255) ?: null,
                ':notes'   => clean_multiline($data['notes'] ?? '', 2000) ?: null,
                ':id'      => $id,
            ]);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'customer_update');

            return false;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM customers WHERE id = :id');
            $statement->execute([':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'customer_delete');

            return false;
        }
    }
}
