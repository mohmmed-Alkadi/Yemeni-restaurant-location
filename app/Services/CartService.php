<?php
/**
 * app/Services/CartService.php
 * -----------------------------------------------------------------------------
 * سلة الطلبات — مخزّنة في الجلسة على الخادم.
 * -----------------------------------------------------------------------------
 * القاعدة الأمنية الأهم: السعر لا يُقرأ من الطلب إطلاقاً.
 * كل حساب يتم عبر Product::price() بعد جلب السطر من قاعدة البيانات.
 */

declare(strict_types=1);

final class CartService
{
    /** @var array<int,array<string,mixed>>|null */
    private static ?array $items = null;

    /* ------------------------------------------------------------------ */
    /*  القراءة                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * عناصر السلة بعد إعادة التحقق من وجودها وحالتها في قاعدة البيانات.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function items(): array
    {
        if (self::$items !== null) {
            return self::$items;
        }

        start_secure_session();

        $raw = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
        $ids = [];

        foreach (array_keys($raw) as $key) {
            $id = self::productIdFromKey((string) $key);
            if ($id > 0) {
                $ids[$id] = $id;
            }
        }

        if ($ids === []) {
            self::$items = [];

            return self::$items;
        }

        $products = Product::findByIds(array_values($ids));
        $items = [];

        foreach ($raw as $key => $line) {
            $key = (string) $key;
            $productId = self::productIdFromKey($key);

            if ($productId <= 0 || !isset($products[$productId])) {
                continue; /* المنتج حُذف أو لم يعد متاحاً */
            }

            $product = $products[$productId];

            if ($product['status'] !== 'active' || (int) $product['is_available'] !== 1) {
                continue;
            }

            $quantity = max(1, min(99, (int) ($line['qty'] ?? 1)));
            $options = self::resolveOptions($productId, $line['options'] ?? []);

            $addons = 0.0;
            foreach ($options as $option) {
                $addons += (float) $option['price'];
            }

            $unit = (float) Product::finalPrice($product);
            $unitTotal = $unit + $addons;

            $items[] = [
                'key'        => $key,
                'product'    => $product,
                'qty'        => $quantity,
                'options'    => $options,
                'option_ids' => array_map(static fn (array $o): int => (int) $o['id'], $options),
                'unit'       => $unit,
                'addons'     => $addons,
                'unit_total' => $unitTotal,
                'line_total' => round($unitTotal * $quantity, 2),
            ];
        }

        self::$items = $items;

        return $items;
    }

    /**
     * استخراج معرّف المنتج من مفتاح السلة: "12|3,4" => 12
     */
    public static function productIdFromKey(string $key): int
    {
        $parts = explode('|', $key);

        return is_numeric($parts[0] ?? null) ? (int) $parts[0] : 0;
    }

    /**
     * التأكد أن الخيارات المرسلة تخص هذا المنتج وتظهر في السلة.
     *
     * @param  array<int,mixed> $requested
     * @return array<int,array<string,mixed>>
     */
    private static function resolveOptions(int $productId, array $requested): array
    {
        $ids = [];

        foreach ($requested as $id) {
            if (is_numeric($id) && (int) $id > 0) {
                $ids[] = (int) $id;
            }
        }

        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        try {
            $statement = db()->prepare(
                "SELECT id, product_id, name, option_type, price, max_select
                   FROM product_options
                  WHERE id IN ($placeholders)
                    AND product_id = ?
                    AND status = 'active'"
            );

            $params = array_values($ids);
            $params[] = $productId;

            $statement->execute($params);

            $map = [];

            foreach ($statement->fetchAll() as $row) {
                $map[(int) $row['id']] = [
                    'id'          => (int) $row['id'],
                    'product_id'  => (int) $row['product_id'],
                    'name'        => (string) $row['name'],
                    'option_type' => (string) $row['option_type'],
                    'price'       => (float) $row['price'],
                    'max_select'  => max(1, (int) $row['max_select']),
                ];
            }

            /* نُعيدها بنفس ترتيب الطلب الذي أرسله المستخدم */
            $ordered = [];

            foreach ($ids as $id) {
                if (isset($map[$id])) {
                    $ordered[] = $map[$id];
                }
            }

            /* خادماً: كل مجموعة خيارات (حسب option_type) لا تتجاوز max_select.
               max_select = 1 تعني اختيار واحد فقط (مثال: حجم واحد). */
            $perType = [];

            foreach ($ordered as $option) {
                $type = $option['option_type'];
                $perType[$type] = ($perType[$type] ?? 0) + 1;

                if ($perType[$type] > $option['max_select']) {
                    log_security('cart_option_group_exceeded', [
                        'product_id'  => $productId,
                        'option_type' => $type,
                    ]);

                    return [];
                }
            }

            return $ordered;
        } catch (Throwable $exception) {
            log_exception($exception, 'cart_resolve_options');

            return [];
        }
    }

    /* ------------------------------------------------------------------ */
    /*  الحسابات                                                          */
    /* ------------------------------------------------------------------ */

    /**
     * السلة الخام من الجلسة (تُستخدم عند إتمام الطلب).
     *
     * @return array<string,array<string,mixed>>
     */
    public static function rawLines(): array
    {
        start_secure_session();

        return is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
    }

    /**
     * إجمالي عدد القطع.
     */
    public static function count(): int
    {
        $count = 0;

        foreach (self::items() as $item) {
            $count += (int) $item['qty'];
        }

        return $count;
    }

    /**
     * عدد المنتجات المختلفة (وليس الإجمالي).
     */
    public static function lineCount(): int
    {
        return count(self::items());
    }

    /**
     * المجاميع النهائية — هذه القيم موثوقة وتُستخدم في الفاتورة.
     *
     * @return array<string,mixed>
     */
    public static function totals(string $deliveryType = 'pickup'): array
    {
        $items = self::items();
        $subtotal = 0.0;

        foreach ($items as $item) {
            $subtotal += (float) $item['line_total'];
        }

        $subtotal = round($subtotal, 2);

        $taxRate = max(0.0, min(100.0, setting_float('tax_rate', 0.0)));
        $tax = round($subtotal * ($taxRate / 100), 2);

        $deliveryFee = 0.0;

        if ($deliveryType === 'delivery') {
            $deliveryFee = max(0.0, setting_float('delivery_fee', 0.0));
            $freeOver = setting_float('free_delivery_over', 0.0);

            if ($freeOver > 0 && $subtotal >= $freeOver) {
                $deliveryFee = 0.0;
            }
        }

        $minimum = max(0.0, setting_float('min_order', 0.0));

        return [
            'subtotal'      => $subtotal,
            'tax'           => $tax,
            'tax_rate'      => $taxRate,
            'delivery_fee'  => round($deliveryFee, 2),
            'delivery_type' => $deliveryType,
            'total'         => round($subtotal + $tax + $deliveryFee, 2),
            'min_order'     => $minimum,
            'meets_minimum' => $minimum <= 0.0 || $subtotal >= $minimum,
            'count'         => self::count(),
            'lines'         => count($items),
        ];
    }

    /* ------------------------------------------------------------------ */
    /*  التعديل                                                          */
    /* ------------------------------------------------------------------ */

/**
     * التحقق الصارم من الخيارات عند الإضافة.
     *
     * على عكس resolveOptions (التي تتسامح عند القراءة)، هنا أي خيار مرسل
     * يجب أن يكون موجوداً وفعّالاً وأن يخص هذا المنتج — وإلا يُرفض الطلب
     * بالكامل حتى لا تُحسب السلة على أساس خيارات غير موجودة.
     *
     * @param  array<int,mixed> $requested
     * @return array<int,int> معرّفات الخيارات بعد الترتيب والتطبيع
     * @throws InvalidArgumentException عند وجود خيار غير صالح
     */
    private static function assertAddableOptions(int $productId, array $requested): array
    {
        $ids = [];

        foreach ($requested as $id) {
            if (!is_numeric($id) || (int) $id <= 0) {
                throw new InvalidArgumentException('معرّف خيار غير صالح.');
            }

            $ids[] = (int) $id;
        }

        $ids = array_values(array_unique($ids));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));

        $statement = db()->prepare(
            "SELECT id, product_id, option_type, max_select, status
               FROM product_options
              WHERE id IN ($placeholders)
                AND product_id = ?"
        );

        $params = array_values($ids);
        $params[] = $productId;
        $statement->execute($params);

        $rows = $statement->fetchAll();

        /* عدد الخيارات المرسلة يجب أن يساوي عدد ما وجدناه في قاعدة البيانات */
        if (count($rows) !== count($ids)) {
            log_security('cart_option_rejected', [
                'product_id' => $productId,
                'requested'  => $ids,
                'found'      => count($rows),
            ]);

            throw new InvalidArgumentException('أحد الخيارات المختارة غير متاح لهذا الطبق.');
        }

        $perType = [];

        foreach ($rows as $row) {
            if ((string) $row['status'] !== 'active') {
                throw new InvalidArgumentException('أحد الخيارات المختارة غير متاح حالياً.');
            }

            $type = (string) $row['option_type'];
            $perType[$type] = ($perType[$type] ?? 0) + 1;

            if ($perType[$type] > max(1, (int) $row['max_select'])) {
                log_security('cart_option_group_exceeded', [
                    'product_id'  => $productId,
                    'option_type' => $type,
                ]);

                throw new InvalidArgumentException('تم تجاوز عدد الخيارات المسموح في مجموعة "' . $type . '".');
            }
        }

        sort($ids);

        return $ids;
    }

    /**
     * إضافة منتج (أو زيادة الكمية).
     *
     * @param  array<int,mixed> $optionIds
     * @throws InvalidArgumentException عند إرسال خيارات غير صالحة
     */
    public static function add(int $productId, int $qty = 1, array $optionIds = []): bool
    {
        start_secure_session();

        $product = Product::find($productId);

        if ($product === null || $product['status'] !== 'active' || (int) $product['is_available'] !== 1) {
            return false;
        }

        $qty = max(1, min(99, $qty));

        /* الخيارات تُتحقق على الخادم بشكل صارم */
        $optionIds = self::assertAddableOptions($productId, $optionIds);

        $key = $productId . '|' . implode(',', $optionIds);

        $_SESSION['cart'] = self::rawLines();
        $existing = (int) ($_SESSION['cart'][$key]['qty'] ?? 0);

        $_SESSION['cart'][$key] = [
            'qty'     => min(99, $existing + $qty),
            'options' => $optionIds,
            'added'   => time(),
        ];

        self::$items = null;

        return true;
    }

    public static function setQuantity(string $key, int $qty): bool
    {
        start_secure_session();

        $lines = self::rawLines();

        if (!isset($lines[$key])) {
            return false;
        }

        if ($qty <= 0) {
            unset($lines[$key]);
        } else {
            $lines[$key]['qty'] = min(99, $qty);
        }

        $_SESSION['cart'] = $lines;
        self::$items = null;

        return true;
    }

    public static function remove(string $key): bool
    {
        start_secure_session();

        $lines = self::rawLines();

        if (!isset($lines[$key])) {
            return false;
        }

        unset($lines[$key]);
        $_SESSION['cart'] = $lines;
        self::$items = null;

        return true;
    }

    public static function clear(): void
    {
        start_secure_session();
        $_SESSION['cart'] = [];
        self::$items = null;
    }

    /**
     * هل المفتاح موجود في السلة الحالية؟
     */
    public static function has(string $key): bool
    {
        return array_key_exists($key, self::rawLines());
    }

    /**
     * إفراغ كاش العناصر (يُستخدم في الاختبارات).
     */
    public static function resetCache(): void
    {
        self::$items = null;
    }
}
