<?php
/**
 * app/Models/Favorite.php
 * -----------------------------------------------------------------------------
 * المفضلة: منتجات يحفظها العميل المسجّل لوقت لاحق.
 * الجدول: favorites (customer_id, product_id) مع قيد فريد.
 */

declare(strict_types=1);

final class Favorite
{
    public static function isFavorite(int $customerId, int $productId): bool
    {
        if ($customerId <= 0 || $productId <= 0) {
            return false;
        }

        try {
            $statement = db()->prepare(
                'SELECT 1 FROM favorites WHERE customer_id = :c AND product_id = :p LIMIT 1'
            );
            $statement->execute([':c' => $customerId, ':p' => $productId]);

            return (bool) $statement->fetchColumn();
        } catch (Throwable $exception) {
            if (function_exists('log_exception')) {
                log_exception($exception, 'favorite_check');
            }

            return false;
        }
    }

    public static function add(int $customerId, int $productId): bool
    {
        if ($customerId <= 0 || $productId <= 0) {
            return false;
        }

        try {
            $statement = db()->prepare(
                'INSERT IGNORE INTO favorites (customer_id, product_id) VALUES (:c, :p)'
            );
            $statement->execute([':c' => $customerId, ':p' => $productId]);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'favorite_add');

            return false;
        }
    }

    public static function remove(int $customerId, int $productId): bool
    {
        if ($customerId <= 0 || $productId <= 0) {
            return false;
        }

        try {
            $statement = db()->prepare('DELETE FROM favorites WHERE customer_id = :c AND product_id = :p');
            $statement->execute([':c' => $customerId, ':p' => $productId]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'favorite_remove');

            return false;
        }
    }

    public static function toggle(int $customerId, int $productId): bool
    {
        if (self::isFavorite($customerId, $productId)) {
            self::remove($customerId, $productId);

            return false;
        }

        self::add($customerId, $productId);

        return true;
    }

    /** @return array<int,int> */
    public static function ids(int $customerId): array
    {
        if ($customerId <= 0) {
            return [];
        }

        try {
            $statement = db()->prepare('SELECT product_id FROM favorites WHERE customer_id = :c');
            $statement->execute([':c' => $customerId]);

            return array_map('intval', $statement->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $exception) {
            log_exception($exception, 'favorite_ids');

            return [];
        }
    }

    /** @return array<int,array<string,mixed>> */
    public static function products(int $customerId): array
    {
        if ($customerId <= 0) {
            return [];
        }

        try {
            $statement = db()->prepare(
                'SELECT p.*, f.created_at AS favorited_at
                   FROM favorites f
                   INNER JOIN products p ON p.id = f.product_id
                  WHERE f.customer_id = :c
                  ORDER BY f.created_at DESC'
            );
            $statement->execute([':c' => $customerId]);

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'favorite_products');

            return [];
        }
    }
}