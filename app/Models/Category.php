<?php
/**
 * app/Models/Category.php
 * -----------------------------------------------------------------------------
 * استعلامات تصنيفات الطعام. كل الاستعلامات Prepared Statements.
 */

declare(strict_types=1);

final class Category
{
    /** @return array<int,array<string,mixed>> */
    public static function all(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM categories';

        if ($activeOnly) {
            $sql .= " WHERE status = 'active'";
        }

        $sql .= ' ORDER BY sort_order ASC, name ASC';

        try {
            return db()->query($sql)->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'category_all');

            return [];
        }
    }

    /**
     * التصنيفات مع عدد المنتجات النشطة فيها.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function withCounts(bool $activeOnly = true): array
    {
        $sql = 'SELECT c.*,
                       (SELECT COUNT(*) FROM products p
                         WHERE p.category_id = c.id
                           AND p.status = \'active\'
                           AND p.is_available = 1) AS products_count
                  FROM categories c';

        if ($activeOnly) {
            $sql .= " WHERE c.status = 'active'";
        }

        $sql .= ' ORDER BY c.sort_order ASC, c.name ASC';

        try {
            return db()->query($sql)->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'category_with_counts');

            return [];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM categories WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'category_find');

            return null;
        }
    }

    /** @return array<string,mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM categories WHERE slug = :slug LIMIT 1');
            $statement->execute([':slug' => $slug]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'category_find_by_slug');

            return null;
        }
    }

    public static function exists(int $id): bool
    {
        return self::find($id) !== null;
    }

    /**
     * تحويل اسم عربي إلى slug: "مندي لحم" => "مندي-لحم"
     */
    public static function slugify(string $value): string
    {
        $value = trim($value);
        $value = preg_replace('/[\s_]+/u', '-', $value) ?? $value;
        $value = preg_replace('/[^\p{L}\p{N}\-]/u', '', $value) ?? $value;
        $value = preg_replace('/-+/u', '-', $value) ?? $value;

        return trim($value, '-');
    }

    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = self::slugify($name);

        if ($base === '') {
            $base = 'category-' . substr(bin2hex(random_bytes(3)), 0, 6);
        }

        $slug = $base;
        $index = 1;

        while (self::slugExists($slug, $ignoreId)) {
            $slug = $base . '-' . (++$index);
        }

        return $slug;
    }

    private static function slugExists(string $slug, ?int $ignoreId = null): bool
    {
        try {
            $sql = 'SELECT id FROM categories WHERE slug = :slug';
            $params = [':slug' => $slug];

            if ($ignoreId !== null && $ignoreId > 0) {
                $sql .= ' AND id <> :id';
                $params[':id'] = $ignoreId;
            }

            $statement = db()->prepare($sql . ' LIMIT 1');
            $statement->execute($params);

            return $statement->fetchColumn() !== false;
        } catch (Throwable $exception) {
            log_exception($exception, 'category_slug_exists');

            return false;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  CRUD (Admin)                                                      */
    /* ------------------------------------------------------------------ */

    /** @param array<string,mixed> $data */
    public static function create(array $data): int
    {
        $slug = self::uniqueSlug((string) ($data['slug'] ?? $data['name'] ?? 'category'));

        $statement = db()->prepare(
            'INSERT INTO categories (name, slug, description, image, sort_order, status)
             VALUES (:name, :slug, :description, :image, :sort_order, :status)'
        );

        $statement->execute([
            ':name'        => clean_text($data['name'] ?? '', 120),
            ':slug'        => $slug,
            ':description' => clean_multiline($data['description'] ?? '', 2000) ?: null,
            ':image'       => clean_text($data['image'] ?? '', 255) ?: null,
            ':sort_order'  => (int) ($data['sort_order'] ?? 0),
            ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                ? (string) $data['status'] : 'active',
        ]);

        return (int) db()->lastInsertId();
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data): bool
    {
        $current = self::find($id);

        if ($current === null) {
            return false;
        }

        $slug = array_key_exists('slug', $data) && $data['slug'] !== ''
            ? self::uniqueSlug((string) $data['slug'], $id)
            : (string) $current['slug'];

        $statement = db()->prepare(
            'UPDATE categories
                SET name = :name, slug = :slug, description = :description,
                    image = :image, sort_order = :sort_order, status = :status
              WHERE id = :id'
        );

        $statement->execute([
            ':name'        => clean_text($data['name'] ?? $current['name'], 120),
            ':slug'        => $slug,
            ':description' => clean_multiline($data['description'] ?? '', 2000) ?: null,
            ':image'       => clean_text($data['image'] ?? '', 255) ?: null,
            ':sort_order'  => (int) ($data['sort_order'] ?? $current['sort_order']),
            ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                ? (string) $data['status'] : (string) $current['status'],
            ':id'          => $id,
        ]);

        return $statement->rowCount() > 0;
    }

    /**
     * حذف تصنيف. products.category_id = ON DELETE SET NULL، فلن يتعطل الحذف.
     */
    public static function delete(int $id): bool
    {
        $statement = db()->prepare('DELETE FROM categories WHERE id = :id');
        $statement->execute([':id' => $id]);

        return $statement->rowCount() > 0;
    }

    /**
     * عدد المنتجات في التصنيف (لمنع حذف تصنيف مشغول إن أردنا).
     */
    public static function productCount(int $id): int
    {
        try {
            $statement = db()->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
            $statement->execute([':id' => $id]);

            return (int) $statement->fetchColumn();
        } catch (Throwable $exception) {
            log_exception($exception, 'category_product_count');

            return 0;
        }
    }
}
