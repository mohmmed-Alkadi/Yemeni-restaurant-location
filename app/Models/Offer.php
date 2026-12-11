<?php
/**
 * app/Models/Offer.php
 * -----------------------------------------------------------------------------
 * العروض وتواريخ انتهائها (data-countdown-end في الواجهة).
 */

declare(strict_types=1);

final class Offer
{
    /** @return array<int,array<string,mixed>> */
    public static function all(bool $activeOnly = true): array
    {
        $sql = 'SELECT o.*, p.name AS product_name, p.slug AS product_slug,
                       p.image AS product_image, p.price AS product_price
                  FROM offers o
                  LEFT JOIN products p ON p.id = o.product_id';

        if ($activeOnly) {
            $sql .= " WHERE o.status = 'active'";
        }

        $sql .= ' ORDER BY o.end_date IS NULL DESC, o.end_date ASC, o.id DESC';

        try {
            return db()->query($sql)->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'offer_all');

            return [];
        }
    }

    /**
     * العروض السارية الآن (ضمن فترة البداية والنهاية).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function current(): array
    {
        try {
            $statement = db()->query(
                "SELECT o.*, p.name AS product_name, p.slug AS product_slug,
                        p.image AS product_image, p.price AS product_price
                   FROM offers o
                   LEFT JOIN products p ON p.id = o.product_id
                  WHERE o.status = 'active'
                    AND (o.start_date IS NULL OR o.start_date <= CURDATE())
                    AND (o.end_date   IS NULL OR o.end_date   >= CURDATE())
                  ORDER BY o.end_date IS NULL DESC, o.end_date ASC, o.id DESC"
            );

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'offer_current');

            return [];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM offers WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'offer_find');

            return null;
        }
    }

    /** @return array<string,mixed>|null */
    public static function findBySlug(string $slug): ?array
    {
        try {
            $statement = db()->prepare(
                'SELECT o.*, p.name AS product_name, p.price AS product_price
                   FROM offers o
                   LEFT JOIN products p ON p.id = o.product_id
                  WHERE o.slug = :slug LIMIT 1'
            );
            $statement->execute([':slug' => $slug]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'offer_find_by_slug');

            return null;
        }
    }

    /**
     * السعر النهائي للعرض.
     *
     * - إذا حُفظ السعر في offers.price (عرض مجمّع) فهو المرجع.
     * - وإلا يُحسب من سعر المنتج المرتبط بعد تطبيق الخصم.
     *
     * @param array<string,mixed> $offer
     */
    public static function finalPrice(array $offer): float
    {
        $own = isset($offer['price']) ? (float) $offer['price'] : 0.0;

        if ($own > 0.0) {
            return $own;
        }

        if (isset($offer['product_price']) && $offer['product_price'] !== null) {
            return self::applyDiscount($offer, (float) $offer['product_price']);
        }

        return 0.0;
    }

    /**
     * السعر قبل الخصم (لعرض "قبل/بعد" إن توفّر).
     *
     * @param array<string,mixed> $offer
     */
    public static function originalPrice(array $offer): ?float
    {
        $own = isset($offer['original_price']) ? (float) $offer['original_price'] : 0.0;

        if ($own > 0.0) {
            return $own;
        }

        return isset($offer['product_price']) && $offer['product_price'] !== null
            ? (float) $offer['product_price']
            : null;
    }

    /**
     * السعر بعد تطبيق العرض على منتج.
     *
     * @param  array<string,mixed> $offer
     * @param  float                $price
     */
    public static function applyDiscount(array $offer, float $price): float
    {
        if ($price <= 0) {
            return 0.0;
        }

        $value = (float) $offer['discount_value'];

        $result = ($offer['discount_type'] ?? 'percent') === 'fixed'
            ? $price - $value
            : $price - ($price * ($value / 100));

        return round(max(0.0, $result), 2);
    }

    /**
     * نص الوصف %.
     *
     * @param array<string,mixed> $offer
     */
    public static function discountLabel(array $offer): string
    {
        $value = (float) $offer['discount_value'];

        return ($offer['discount_type'] ?? 'percent') === 'fixed'
            ? 'خصم ' . format_money($value)
            : 'خصم ' . (int) round($value) . '%';
    }

    /* ------------------------------------------------------------------ */
    /*  CRUD (Admin)                                                      */
    /* ------------------------------------------------------------------ */

    /** @param array<string,mixed> $data */
    public static function create(array $data): array
    {
        $title = clean_text($data['title'] ?? '', 160);

        if (mb_strlen($title, 'UTF-8') < 2) {
            return ['ok' => false, 'message' => 'عنوان العرض مطلوب.'];
        }

        try {
            $statement = db()->prepare(
                'INSERT INTO offers
                    (title, slug, description, image, price, original_price,
                     discount_type, discount_value,
                     start_date, end_date, product_id, status)
                 VALUES
                    (:title, :slug, :description, :image, :price, :original_price,
                     :discount_type, :discount_value,
                     :start_date, :end_date, :product_id, :status)'
            );

            $statement->execute([
                ':title'          => $title,
                ':slug'           => ProductOption::uniqueSlugFor($title, null, 'offers'),
                ':description'    => clean_multiline($data['description'] ?? '', 5000) ?: null,
                ':image'          => clean_text($data['image'] ?? '', 255) ?: null,
                ':price'          => self::nullableAmount($data['price'] ?? null),
                ':original_price' => self::nullableAmount($data['original_price'] ?? null),
                ':discount_type'  => ($data['discount_type'] ?? '') === 'fixed' ? 'fixed' : 'percent',
                ':discount_value' => max(0.0, (float) ($data['discount_value'] ?? 0)),
                ':start_date'     => self::nullableDate($data['start_date'] ?? null),
                ':end_date'       => self::nullableDate($data['end_date'] ?? null),
                ':product_id'     => self::nullableProductId($data['product_id'] ?? null),
                ':status'         => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : 'active',
            ]);

            $id = (int) db()->lastInsertId();

            log_activity('offer_create', 'offers', $id, 'إضافة عرض: ' . $title);

            return ['ok' => true, 'id' => $id];
        } catch (Throwable $exception) {
            log_exception($exception, 'offer_create');

            return ['ok' => false, 'message' => 'تعذّر حفظ العرض.'];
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
                'UPDATE offers
                    SET title = :title, description = :description, image = :image,
                        price = :price, original_price = :original_price,
                        discount_type = :discount_type, discount_value = :discount_value,
                        start_date = :start_date, end_date = :end_date,
                        product_id = :product_id, status = :status
                  WHERE id = :id'
            );

            $statement->execute([
                ':title'          => clean_text($data['title'] ?? $current['title'], 160),
                ':description'    => clean_multiline($data['description'] ?? '', 5000) ?: null,
                ':image'          => clean_text($data['image'] ?? '', 255) ?: null,
                ':price'          => array_key_exists('price', $data)
                    ? self::nullableAmount($data['price']) : $current['price'],
                ':original_price' => array_key_exists('original_price', $data)
                    ? self::nullableAmount($data['original_price']) : $current['original_price'],
                ':discount_type'  => in_array($data['discount_type'] ?? '', ['percent', 'fixed'], true)
                    ? (string) $data['discount_type'] : (string) $current['discount_type'],
                ':discount_value' => max(0.0, (float) ($data['discount_value'] ?? $current['discount_value'])),
                ':start_date'     => array_key_exists('start_date', $data)
                    ? self::nullableDate($data['start_date']) : $current['start_date'],
                ':end_date'       => array_key_exists('end_date', $data)
                    ? self::nullableDate($data['end_date']) : $current['end_date'],
                ':product_id'     => array_key_exists('product_id', $data)
                    ? self::nullableProductId($data['product_id']) : $current['product_id'],
                ':status'         => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : (string) $current['status'],
                ':id'             => $id,
            ]);

            log_activity('offer_update', 'offers', $id, 'تعديل عرض');

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'offer_update');

            return false;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM offers WHERE id = :id');
            $statement->execute([':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'offer_delete');

            return false;
        }
    }

    private static function nullableDate(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', (string) $value);

        return $parsed === false ? null : $parsed->format('Y-m-d');
    }

    private static function nullableProductId(mixed $value): ?int
    {
        if ($value === null || $value === '' || (int) $value <= 0) {
            return null;
        }

        $id = (int) $value;

        return Product::exists($id) ? $id : null;
    }

    /** مبلغ اختياري: NULL إذا كان فارغاً أو سالباً. */
    private static function nullableAmount(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        $amount = (float) $value;

        return $amount > 0 ? round($amount, 2) : null;
    }
}
