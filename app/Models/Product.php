<?php
/**
 * app/Models/Product.php
 * -----------------------------------------------------------------------------
 * استعلامات المنتجات. السعر المعتمد دائماً من هنا.
 */

declare(strict_types=1);

final class Product
{
    /** @return array<int,array<string,mixed>> */
    public static function all(bool $activeOnly = true): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                  FROM products p
                  LEFT JOIN categories c ON c.id = p.category_id';

        if ($activeOnly) {
            $sql .= " WHERE p.status = 'active'";
        }

        $sql .= ' ORDER BY p.sort_order ASC, p.id ASC';

        try {
            return db()->query($sql)->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'product_all');

            return [];
        }
    }

    /**
     * @param  array<string,mixed> $filters
     *         category (slug|id), search, featured (bool), available (bool),
     *         limit, offset, sort (name|price_asc|price_desc|newest)
     * @return array<int,array<string,mixed>>
     */
    public static function search(array $filters = []): array
    {
        $where = ["p.status = 'active'"];
        $params = [];
        $joins = 'LEFT JOIN categories c ON c.id = p.category_id';

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            if (ctype_digit($category)) {
                $where[] = 'p.category_id = :category_id';
                $params[':category_id'] = (int) $category;
            } else {
                $where[] = 'c.slug = :category_slug';
                $params[':category_slug'] = $category;
            }
        }

        $search = trim(clean_text($filters['search'] ?? '', 120));

        if ($search !== '') {
            $where[] = '(p.name LIKE :search OR p.short_description LIKE :search2 OR p.description LIKE :search3)';
            $params[':search']  = '%' . $search . '%';
            $params[':search2'] = '%' . $search . '%';
            $params[':search3'] = '%' . $search . '%';
        }

        if (!empty($filters['featured'])) {
            $where[] = 'p.is_featured = 1';
        }

        if (!empty($filters['available'])) {
            $where[] = 'p.is_available = 1';
        }

        if (isset($filters['max_price']) && is_numeric($filters['max_price'])) {
            $where[] = 'COALESCE(p.sale_price, p.price) <= :max_price';
            $params[':max_price'] = (float) $filters['max_price'];
        }

        if (isset($filters['min_price']) && is_numeric($filters['min_price'])) {
            $where[] = 'COALESCE(p.sale_price, p.price) >= :min_price';
            $params[':min_price'] = (float) $filters['min_price'];
        }

        $order = match ((string) ($filters['sort'] ?? '')) {
            'price_asc'  => 'COALESCE(p.sale_price, p.price) ASC',
            'price_desc' => 'COALESCE(p.sale_price, p.price) DESC',
            'newest'     => 'p.created_at DESC',
            'name'       => 'p.name ASC',
            default      => 'p.sort_order ASC, p.id ASC',
        };

        $limit = max(1, min(200, (int) ($filters['limit'] ?? 60)));
        $offset = max(0, (int) ($filters['offset'] ?? 0));

        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                  FROM products p
                  ' . $joins . '
                 WHERE ' . implode(' AND ', $where) . '
                 ORDER BY ' . $order . '
                 LIMIT ' . $limit . ' OFFSET ' . $offset;

        try {
            $statement = db()->prepare($sql);
            $statement->execute($params);

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'product_search');

            return [];
        }
    }

    /**
     * عدد النتائج المطابقة (بدون limit).
     *
     * @param array<string,mixed> $filters
     */
    public static function countMatching(array $filters = []): int
    {
        $where = ["p.status = 'active'"];
        $params = [];

        $category = trim((string) ($filters['category'] ?? ''));

        if ($category !== '') {
            if (ctype_digit($category)) {
                $where[] = 'p.category_id = :category_id';
                $params[':category_id'] = (int) $category;
            } else {
                $where[] = 'c.slug = :category_slug';
                $params[':category_slug'] = $category;
            }
        }

        $search = trim(clean_text($filters['search'] ?? '', 120));

        if ($search !== '') {
            $where[] = '(p.name LIKE :s1 OR p.short_description LIKE :s2)';
            $params[':s1'] = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
        }

        if (!empty($filters['featured'])) {
            $where[] = 'p.is_featured = 1';
        }

        if (!empty($filters['available'])) {
            $where[] = 'p.is_available = 1';
        }

        $sql = 'SELECT COUNT(*)
                  FROM products p
                  LEFT JOIN categories c ON c.id = p.category_id
                 WHERE ' . implode(' AND ', $where);

        try {
            $statement = db()->prepare($sql);
            $statement->execute($params);

            return (int) $statement->fetchColumn();
        } catch (Throwable $exception) {
            log_exception($exception, 'product_count_matching');

            return 0;
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare(
                'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                   FROM products p
                   LEFT JOIN categories c ON c.id = p.category_id
                  WHERE p.id = :id LIMIT 1'
            );
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_find');

            return null;
        }
    }

    /**
     * عدة منتجات مرة واحدة (indexed by id) — للسلة.
     *
     * @param  array<int,int> $ids
     * @return array<int,array<string,mixed>>
     */
    public static function findByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_map('intval', $ids)));
        $ids = array_values(array_filter($ids, static fn (int $id): bool => $id > 0));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $statement = db()->prepare(
                "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                   FROM products p
                   LEFT JOIN categories c ON c.id = p.category_id
                  WHERE p.id IN ($placeholders)"
            );
            $statement->execute($ids);

            $map = [];

            foreach ($statement->fetchAll() as $row) {
                $map[(int) $row['id']] = $row;
            }

            return $map;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_find_by_ids');

            return [];
        }
    }

    /** @return array<string,mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        try {
            $statement = db()->prepare(
                'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                   FROM products p
                   LEFT JOIN categories c ON c.id = p.category_id
                  WHERE p.slug = :slug LIMIT 1'
            );
            $statement->execute([':slug' => $slug]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_find_by_slug');

            return null;
        }
    }

    public static function exists(int $id): bool
    {
        try {
            $statement = db()->prepare('SELECT id FROM products WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            return $statement->fetchColumn() !== false;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_exists');

            return false;
        }
    }

    /**
     * السعر النهائي المعتمد: sale_price إن كان موجوداً وأقل من السعر، وإلا price.
     *
     * @param array<string,mixed> $product
     */
    public static function finalPrice(array $product): float
    {
        $price = (float) ($product['price'] ?? 0);
        $sale = $product['sale_price'] ?? null;

        if ($sale !== null && $sale !== '' && (float) $sale > 0 && (float) $sale < $price) {
            return round((float) $sale, 2);
        }

        return round($price, 2);
    }

    /**
     * نسبة الخصم 0-100 (0 = بدون خصم).
     *
     * @param array<string,mixed> $product
     */
    public static function discountPercent(array $product): int
    {
        $price = (float) ($product['price'] ?? 0);
        $final = self::finalPrice($product);

        if ($price <= 0 || $final >= $price) {
            return 0;
        }

        return (int) round((($price - $final) / $price) * 100);
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function featured(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));

        try {
            $statement = db()->prepare(
                "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                   FROM products p
                   LEFT JOIN categories c ON c.id = p.category_id
                  WHERE p.status = 'active'
                    AND p.is_featured = 1
                    AND p.is_available = 1
                  ORDER BY p.sort_order ASC, p.id ASC
                  LIMIT $limit"
            );
            $statement->execute();

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'product_featured');

            return [];
        }
    }

    /**
     * منتجات مشابهة (نفس التصنيف، استثناء المنتج الحالي).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function related(int $productId, int $limit = 4): array
    {
        $limit = max(1, min(24, $limit));

        try {
            $statement = db()->prepare(
                "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                   FROM products p
                   LEFT JOIN categories c ON c.id = p.category_id
                  WHERE p.status = 'active'
                    AND p.is_available = 1
                    AND p.id <> :id
                    AND p.category_id = (SELECT category_id FROM products WHERE id = :id2)
                  ORDER BY RAND()
                  LIMIT $limit"
            );
            $statement->execute([':id' => $productId, ':id2' => $productId]);

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'product_related');

            return [];
        }
    }

    /**
     * @return array<int,array<string,mixed>>
     */
    public static function latest(int $limit = 8): array
    {
        $limit = max(1, min(50, $limit));

        try {
            $statement = db()->prepare(
                "SELECT p.*, c.name AS category_name, c.slug AS category_slug
                   FROM products p
                   LEFT JOIN categories c ON c.id = p.category_id
                  WHERE p.status = 'active' AND p.is_available = 1
                  ORDER BY p.created_at DESC, p.id DESC
                  LIMIT $limit"
            );
            $statement->execute();

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'product_latest');

            return [];
        }
    }

    /* ------------------------------------------------------------------ */
    /*  CRUD (Admin)                                                      */
    /* ------------------------------------------------------------------ */

    /**
     * @param  array<string,mixed> $data
     * @return array{ok:bool,id?:int,message?:string}
     */
    public static function create(array $data): array
    {
        $name = clean_text($data['name'] ?? '', 160);

        if (mb_strlen($name, 'UTF-8') < 2) {
            return ['ok' => false, 'message' => 'اسم المنتج مطلوب.'];
        }

        $slug = ProductOption::uniqueSlugFor($name, null);

        try {
            $statement = db()->prepare(
                'INSERT INTO products
                    (category_id, name, slug, short_description, description,
                     price, sale_price, sku, image, preparation_time,
                     is_featured, is_available, is_spicy, calories,
                     track_stock, stock_qty, sort_order, status)
                 VALUES
                    (:category_id, :name, :slug, :short_description, :description,
                     :price, :sale_price, :sku, :image, :preparation_time,
                     :is_featured, :is_available, :is_spicy, :calories,
                     :track_stock, :stock_qty, :sort_order, :status)'
            );

            $statement->execute([
                ':category_id'       => self::nullableCategoryId($data['category_id'] ?? null),
                ':name'              => $name,
                ':slug'              => $slug,
                ':short_description' => clean_text($data['short_description'] ?? '', 255) ?: null,
                ':description'       => clean_multiline($data['description'] ?? '', 5000) ?: null,
                ':price'             => max(0.0, (float) ($data['price'] ?? 0)),
                ':sale_price'        => self::nullableMoney($data['sale_price'] ?? null),
                ':sku'               => clean_text($data['sku'] ?? '', 40) ?: null,
                ':image'             => clean_text($data['image'] ?? '', 255) ?: null,
                ':preparation_time'  => max(0, min(600, (int) ($data['preparation_time'] ?? 20))),
                ':is_featured'       => !empty($data['is_featured']) ? 1 : 0,
                ':is_available'      => array_key_exists('is_available', $data)
                    ? (!empty($data['is_available']) ? 1 : 0) : 1,
                ':is_spicy'          => !empty($data['is_spicy']) ? 1 : 0,
                ':calories'          => isset($data['calories']) && $data['calories'] !== ''
                    ? max(0, min(9999, (int) $data['calories'])) : null,
                ':track_stock'       => !empty($data['track_stock']) ? 1 : 0,
                ':stock_qty'         => !empty($data['track_stock']) && isset($data['stock_qty'])
                    ? max(0, (int) $data['stock_qty']) : null,
                ':sort_order'        => (int) ($data['sort_order'] ?? 0),
                ':status'            => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : 'active',
            ]);

            $id = (int) db()->lastInsertId();

            log_activity('product_create', 'products', $id, 'إضافة منتج: ' . $name);

            return ['ok' => true, 'id' => $id];
        } catch (Throwable $exception) {
            log_exception($exception, 'product_create');

            return ['ok' => false, 'message' => 'تعذّر حفظ المنتج.'];
        }
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function update(int $id, array $data): bool
    {
        $current = self::find($id);

        if ($current === null) {
            return false;
        }

        $slug = array_key_exists('slug', $data) && $data['slug'] !== ''
            ? ProductOption::uniqueSlugFor((string) $data['slug'], $id)
            : (string) $current['slug'];

        try {
            $statement = db()->prepare(
                'UPDATE products
                    SET category_id = :category_id, name = :name, slug = :slug,
                        short_description = :short_description, description = :description,
                        price = :price, sale_price = :sale_price, sku = :sku, image = :image,
                        preparation_time = :preparation_time, is_featured = :is_featured,
                        is_available = :is_available, is_spicy = :is_spicy, calories = :calories,
                        track_stock = :track_stock, stock_qty = :stock_qty,
                        sort_order = :sort_order, status = :status
                  WHERE id = :id'
            );

            $trackStock = array_key_exists('track_stock', $data)
                ? (!empty($data['track_stock']) ? 1 : 0)
                : (int) ($current['track_stock'] ?? 0);

            $stockQty = array_key_exists('stock_qty', $data)
                ? max(0, (int) $data['stock_qty'])
                : ($current['stock_qty'] === null ? null : (int) $current['stock_qty']);

            $statement->execute([
                ':category_id'       => self::nullableCategoryId($data['category_id'] ?? $current['category_id']),
                ':name'              => clean_text($data['name'] ?? $current['name'], 160),
                ':slug'              => $slug,
                ':short_description' => clean_text($data['short_description'] ?? '', 255) ?: null,
                ':description'       => clean_multiline($data['description'] ?? '', 5000) ?: null,
                ':price'             => max(0.0, (float) ($data['price'] ?? $current['price'])),
                ':sale_price'        => array_key_exists('sale_price', $data)
                    ? self::nullableMoney($data['sale_price'])
                    : self::nullableMoney($current['sale_price']),
                ':sku'               => clean_text($data['sku'] ?? '', 40) ?: null,
                ':image'             => clean_text($data['image'] ?? '', 255) ?: null,
                ':preparation_time'  => max(0, min(600, (int) ($data['preparation_time'] ?? $current['preparation_time']))),
                ':is_featured'       => array_key_exists('is_featured', $data)
                    ? (!empty($data['is_featured']) ? 1 : 0) : (int) $current['is_featured'],
                ':is_available'      => array_key_exists('is_available', $data)
                    ? (!empty($data['is_available']) ? 1 : 0) : (int) $current['is_available'],
                ':is_spicy'          => array_key_exists('is_spicy', $data)
                    ? (!empty($data['is_spicy']) ? 1 : 0) : (int) $current['is_spicy'],
                ':calories'          => isset($data['calories']) && $data['calories'] !== ''
                    ? max(0, min(9999, (int) $data['calories']))
                    : ($current['calories'] === null ? null : (int) $current['calories']),
                ':track_stock'       => $trackStock,
                ':stock_qty'         => $trackStock === 1 ? $stockQty : null,
                ':sort_order'        => (int) ($data['sort_order'] ?? $current['sort_order']),
                ':status'            => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : (string) $current['status'],
                ':id'                => $id,
            ]);

            log_activity('product_update', 'products', $id, 'تعديل منتج');

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_update');

            return false;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM products WHERE id = :id');
            $statement->execute([':id' => $id]);

            $deleted = $statement->rowCount() > 0;

            if ($deleted) {
                log_activity('product_delete', 'products', $id, 'حذف منتج');
            }

            return $deleted;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_delete');

            return false;
        }
    }

    /**
     * تبديل حالة التوفر (AJAX من لوحة الإدارة).
     */
    public static function toggleAvailability(int $id): ?bool
    {
        try {
            $statement = db()->prepare(
                'UPDATE products SET is_available = 1 - is_available WHERE id = :id'
            );
            $statement->execute([':id' => $id]);

            if ($statement->rowCount() === 0) {
                return null;
            }

            $check = db()->prepare('SELECT is_available FROM products WHERE id = :id');
            $check->execute([':id' => $id]);

            return (int) $check->fetchColumn() === 1;
        } catch (Throwable $exception) {
            log_exception($exception, 'product_toggle_availability');

            return null;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  internals                                                         */
    /* ------------------------------------------------------------------ */

    private static function nullableCategoryId(mixed $value): ?int
    {
        if ($value === null || $value === '' || (int) $value <= 0) {
            return null;
        }

        $id = (int) $value;

        return Category::exists($id) ? $id : null;
    }

    private static function nullableMoney(mixed $value): ?float
    {
        if ($value === null || $value === '' || !is_numeric($value)) {
            return null;
        }

        $money = max(0.0, (float) $value);

        return $money > 0 ? round($money, 2) : null;
    }
}
