<?php
/**
 * app/Models/ProductOption.php
 * -----------------------------------------------------------------------------
 * خيارات وإضافات المنتج (حجم / إضافات / صوص / مشروبات).
 */

declare(strict_types=1);

final class ProductOption
{
    /** @return array<string,array<string,mixed>> */
    public static function types(): array
    {
        return [
            'size'     => 'حجم',
            'extra'    => 'إضافة',
            'sauce'    => 'صوص',
            'drink'    => 'مشروب',
            'quantity' => 'كمية',
        ];
    }

    /**
     * خيارات منتج واحد (نشطة فقط للواجهة العامة).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function forProduct(int $productId, bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM product_options WHERE product_id = :id';

        if ($activeOnly) {
            $sql .= " AND status = 'active'";
        }

        $sql .= ' ORDER BY option_type ASC, sort_order ASC, id ASC';

        try {
            $statement = db()->prepare($sql);
            $statement->execute([':id' => $productId]);

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'product_option_for_product');

            return [];
        }
    }

    /**
     * خيارات منتج مجمّعة حسب النوع (مفيد لبناء واجهة الاختيارات).
     *
     * @return array<string,array<int,array<string,mixed>>>
     */
    public static function groupedForProduct(int $productId): array
    {
        $grouped = [];

        foreach (self::forProduct($productId) as $option) {
            $grouped[(string) $option['option_type']][] = $option;
        }

        return $grouped;
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM product_options WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_option_find');

            return null;
        }
    }

    /**
     * slug فريد داخل جدول معيّن.
     *
     * مهم: يجب تمرير الجدول الصحيح — offers له UNIQUE slug خاص به،
     * والبحث داخل products لا يمنع تكرار الـ slug في offers.
     */
    public static function uniqueSlugFor(
        string $value,
        ?int $ignoreId = null,
        string $table = 'products'
    ): string {
        $base = Category::slugify($value);

        if ($base === '') {
            $base = 'item-' . bin2hex(random_bytes(3));
        }

        $slug = $base;
        $index = 1;

        while (self::slugExists($table, $slug, $ignoreId)) {
            $slug = $base . '-' . (++$index);
        }

        return $slug;
    }

    private static function slugExists(string $table, string $slug, ?int $ignoreId = null): bool
    {
        if (!in_array($table, ['products', 'categories', 'offers'], true)) {
            return false;
        }

        try {
            $sql = "SELECT id FROM `{$table}` WHERE slug = :slug";
            $params = [':slug' => $slug];

            if ($ignoreId !== null && $ignoreId > 0) {
                $sql .= ' AND id <> :id';
                $params[':id'] = $ignoreId;
            }

            $statement = db()->prepare($sql . ' LIMIT 1');
            $statement->execute($params);

            return $statement->fetchColumn() !== false;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_option_slug_exists');

            return false;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  CRUD (Admin)                                                      */
    /* ------------------------------------------------------------------ */

    /** @param array<string,mixed> $data */
    public static function create(int $productId, array $data): bool
    {
        $name = clean_text($data['name'] ?? '', 120);

        if ($name === '' || !Product::exists($productId)) {
            return false;
        }

        try {
            $statement = db()->prepare(
                'INSERT INTO product_options
                    (product_id, name, option_type, price, is_default, max_select, sort_order, status)
                 VALUES
                    (:product_id, :name, :option_type, :price, :is_default, :max_select, :sort_order, :status)'
            );

            $statement->execute([
                ':product_id'  => $productId,
                ':name'        => $name,
                ':option_type' => in_array($data['option_type'] ?? '', array_keys(self::types()), true)
                    ? (string) $data['option_type'] : 'extra',
                ':price'       => max(0.0, (float) ($data['price'] ?? 0)),
                ':is_default'  => !empty($data['is_default']) ? 1 : 0,
                ':max_select'  => max(1, min(20, (int) ($data['max_select'] ?? 1))),
                ':sort_order'  => (int) ($data['sort_order'] ?? 0),
                ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : 'active',
            ]);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_option_create');

            return false;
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
                'UPDATE product_options
                    SET name = :name, option_type = :option_type, price = :price,
                        is_default = :is_default, max_select = :max_select,
                        sort_order = :sort_order, status = :status
                  WHERE id = :id'
            );

            $statement->execute([
                ':name'        => clean_text($data['name'] ?? $current['name'], 120),
                ':option_type' => in_array($data['option_type'] ?? '', array_keys(self::types()), true)
                    ? (string) $data['option_type'] : (string) $current['option_type'],
                ':price'       => max(0.0, (float) ($data['price'] ?? $current['price'])),
                ':is_default'  => array_key_exists('is_default', $data)
                    ? (!empty($data['is_default']) ? 1 : 0) : (int) $current['is_default'],
                ':max_select'  => max(1, min(20, (int) ($data['max_select'] ?? $current['max_select']))),
                ':sort_order'  => (int) ($data['sort_order'] ?? $current['sort_order']),
                ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : (string) $current['status'],
                ':id'          => $id,
            ]);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_option_update');

            return false;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM product_options WHERE id = :id');
            $statement->execute([':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_option_delete');

            return false;
        }
    }
}
