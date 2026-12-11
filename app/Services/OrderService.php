<?php
/**
 * app/Services/OrderService.php
 * -----------------------------------------------------------------------------
 * إتمام الطلب داخل Transaction واحدة.
 * -----------------------------------------------------------------------------
 * المبادئ:
 *  1) الأسعار تُقرأ من قاعدة البيانات داخل الـ transaction، لا من الطلب.
 *  2) التحقق من المخزون قبل الحفظ إن كان مُداراً.
 *  3) فشل أي خطوة ⇒ rollback كامل، ولا يبقى طلب جزئي.
 *  4) رقم الطلب يُولّد على الخادم ولا يُقبل من المستخدم.
 */

declare(strict_types=1);

final class OrderService
{
    /** @return array<int,string> */
    public static function statuses(): array
    {
        return ['pending', 'confirmed', 'preparing', 'ready', 'out_for_delivery', 'completed', 'cancelled'];
    }

    /** @return array<string,string> */
    public static function statusLabels(): array
    {
        return [
            'pending'          => 'بانتظار التأكيد',
            'confirmed'        => 'مؤكد',
            'preparing'        => 'قيد التحضير',
            'ready'            => 'جاهز',
            'out_for_delivery' => 'في الطريق',
            'completed'        => 'مكتمل',
            'cancelled'        => 'ملغي',
        ];
    }

    /** @return array<string,string> */
    public static function paymentLabels(): array
    {
        return [
            'cash_on_delivery' => 'الدفع عند الاستلام',
            'pay_in_restaurant' => 'الدفع في المطعم',
        ];
    }

    /**
     * إنشاء طلب من السلة الحالية.
     *
     * @param  array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function placeFromCart(array $data): array
    {
        $lines = CartService::rawLines();

        if ($lines === []) {
            return ['ok' => false, 'message' => 'السلة فارغة.'];
        }

        $name  = clean_text($data['customer_name'] ?? '', 120);
        $phone = clean_text($data['customer_phone'] ?? '', 30);
        $email = strtolower(clean_text($data['customer_email'] ?? '', 190));

        $type = ($data['delivery_type'] ?? '') === 'delivery' ? 'delivery' : 'pickup';

        $address = clean_multiline($data['customer_address'] ?? ($data['address'] ?? ''), 500);
        $notes   = clean_multiline($data['notes'] ?? '', 500);

        $payment = $type === 'delivery' ? 'cash_on_delivery' : 'pay_in_restaurant';

        if (($data['payment_method'] ?? '') === 'cash_on_delivery' && $type === 'pickup') {
            $payment = 'pay_in_restaurant';
        }

        $errors = [];

        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors[] = 'الاسم مطلوب (حرفان على الأقل).';
        }

        if (preg_match('/^\+?[0-9]{9,15}$/', preg_replace('/[^0-9+]/', '', $phone) ?? '') !== 1) {
            $errors[] = 'رقم الجوال غير صحيح.';
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors[] = 'البريد الإلكتروني غير صحيح.';
        }

        if ($type === 'delivery' && mb_strlen($address, 'UTF-8') < 5) {
            $errors[] = 'عنوان التوصيل مطلوب.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'message' => implode(' ', $errors)];
        }

        $couponCode = strtoupper(clean_text($data['coupon_code'] ?? '', 40));

        $pdo = db();

        /* عزل صارم: يمنع سباق المخزون.
           ملاحظة: SET TRANSACTION يجب أن يسبق BEGIN على MySQL/MariaDB،
           وإلا فشلت العبارة بـ "Transaction characteristics can't be changed". */
        try {
            $pdo->exec('SET TRANSACTION ISOLATION LEVEL SERIALIZABLE');
        } catch (Throwable $exception) {
            /* بعض النسخ/المحركات لا تدعم التغيير هنا — نكمل بالمستوى الافتراضي */
            log_exception($exception, 'order_set_isolation');
        }

        $pdo->beginTransaction();

        try {
            /* 1) إعادة حساب كل سطر من قاعدة البيانات */
            $calc = self::recalculate($lines, $type);

            if ($calc['lines'] === 0) {
                throw new RuntimeException('لا توجد منتجات صالحة في الطلب.');
            }

            if (!$calc['meets_minimum']) {
                throw new RuntimeException('الحد الأدنى للطلب ' . format_money((float) $calc['min_order']) . '.');
            }

            /* 2) الكوبون يُقيَّم على الخادم */
            $discount = self::resolveCoupon($couponCode, (float) $calc['subtotal']);
            $discount = round(min(max(0.0, $discount), (float) $calc['subtotal']), 2);

            $subtotal = (float) $calc['subtotal'];
            $taxRate  = (float) $calc['tax_rate'];
            $tax      = round($subtotal * ($taxRate / 100), 2);
            $delivery = (float) $calc['delivery_fee'];
            $total    = round(max(0.0, $subtotal - $discount + $tax + $delivery), 2);

            $orderNumber = self::generateOrderNumber($pdo);

            /* 3) حفظ رأس الطلب */
            $statement = $pdo->prepare(
                'INSERT INTO orders
                    (order_number, customer_id, customer_name, customer_phone, customer_email,
                     customer_address, subtotal, discount, tax_amount, tax_rate, delivery_fee, total,
                     coupon_code, payment_method, payment_status, order_status, notes, source,
                     ip_address, user_agent)
                 VALUES
                    (:order_number, :customer_id, :customer_name, :customer_phone, :customer_email,
                     :address, :subtotal, :discount, :tax, :tax_rate, :delivery, :total,
                     :coupon, :payment, :payment_status, :order_status, :notes, :source,
                     :ip, :ua)'
            );

            $statement->execute([
                ':order_number'   => $orderNumber,
                ':customer_id'    => self::resolveCustomerId($pdo, $name, $phone, $email),
                ':customer_name'  => $name,
                ':customer_phone' => $phone,
                ':customer_email' => $email === '' ? null : $email,
                ':address'        => $type === 'delivery' && $address !== '' ? $address : null,
                ':subtotal'       => $subtotal,
                ':discount'       => $discount,
                ':tax'            => $tax,
                ':tax_rate'       => $taxRate,
                ':delivery'       => $delivery,
                ':total'          => $total,
                ':coupon'         => $discount > 0 ? $couponCode : null,
                ':payment'        => $payment,
                ':payment_status' => 'unpaid',
                ':order_status'   => 'pending',
                ':notes'          => $notes === '' ? null : $notes,
                ':source'         => 'web',
                ':ip'             => client_ip_binary(),
                ':ua'             => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255, 'UTF-8'),
            ]);

            $orderId = (int) $pdo->lastInsertId();

            /* 4) بنود الطلب بأسعارها الفعلية وقت الشراء */
            $insertItem = $pdo->prepare(
                'INSERT INTO order_items
                    (order_id, product_id, product_name, product_image, product_sku,
                     quantity, unit_price, options_price, total, options)
                 VALUES
                    (:order_id, :product_id, :product_name, :product_image, :sku,
                     :quantity, :unit_price, :options_price, :total, :options)'
            );

            foreach ($calc['lines'] as $line) {
                $optionsPrice = 0.0;
                $options = [];

                foreach ($line['options'] as $option) {
                    $optionsPrice += (float) $option['price'];
                    $options[] = [
                        'id'    => (int) $option['id'],
                        'name'  => (string) $option['name'],
                        'type'  => (string) $option['option_type'],
                        'price' => (float) $option['price'],
                    ];
                }

                $unitPrice = (float) $line['price'] + $optionsPrice;
                $quantity  = (int) $line['qty'];

                /* 5) التحقق من المخزون قبل الحفظ */
                if (array_key_exists('stock_qty', $line)) {
                    $stock = $line['stock_qty'];

                    if ($stock !== null && $stock < $quantity) {
                        throw new RuntimeException(
                            'الكمية المتاحة من "' . $line['product_name'] . '" هي '
                            . (int) $stock . ' فقط.'
                        );
                    }
                }

                $insertItem->execute([
                    ':order_id'      => $orderId,
                    ':product_id'    => (int) $line['product_id'],
                    ':product_name'  => (string) $line['product_name'],
                    ':product_image' => (string) ($line['image'] ?? ''),
                    ':sku'           => (string) ($line['sku'] ?? ''),
                    ':quantity'      => $quantity,
                    ':unit_price'    => $unitPrice,
                    ':options_price' => $optionsPrice,
                    ':total'         => round($unitPrice * $quantity, 2),
                    ':options'       => $options === [] ? null : json_encode($options, JSON_UNESCAPED_UNICODE),
                ]);

                /* 6) خصم المخزون المُدار */
                if (array_key_exists('track_stock', $line) && (int) $line['track_stock'] === 1) {
                    $stockUpdate = $pdo->prepare(
                        'UPDATE products SET stock_qty = GREATEST(0, stock_qty - :qty) WHERE id = :id'
                    );
                    $stockUpdate->execute([':qty' => $quantity, ':id' => (int) $line['product_id']]);
                }
            }

            /* 7) سجل النشاط */
            $activity = $pdo->prepare(
                'INSERT INTO activity_log (user_id, action, entity, entity_id, details, ip_address)
                 VALUES (:user_id, :action, :entity, :entity_id, :details, :ip)'
            );
            $activity->execute([
                ':user_id'   => auth_id() ?: null,
                ':action'    => 'order_create',
                ':entity'    => 'orders',
                ':entity_id' => $orderId,
                ':details'   => 'طلب ' . $orderNumber . ' بمبلغ ' . $total,
                ':ip'        => (string) ($_SERVER['REMOTE_ADDR'] ?? ''),
            ]);

            $pdo->commit();

            CartService::clear();

            return [
                'ok'           => true,
                'order_id'     => $orderId,
                'order_number' => $orderNumber,
                'totals'       => [
                    'subtotal' => $subtotal,
                    'discount' => $discount,
                    'tax'      => $tax,
                    'delivery' => $delivery,
                    'total'    => $total,
                ],
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            log_exception($exception, 'order_place');

            $message = $exception instanceof RuntimeException
                ? $exception->getMessage()
                : 'تعذّر إتمام الطلب. حاول مجدداً.';

            return ['ok' => false, 'message' => $message];
        }
    }

    /* ------------------------------------------------------------------ */
    /*  internals                                                         */
    /* ------------------------------------------------------------------ */

    /**
     * إعادة حساب كل سطر من قاعدة البيانات (داخل الـ transaction).
     *
     * @param  array<string,array<string,mixed>> $lines
     * @return array<string,mixed>
     */
    private static function recalculate(array $lines, string $deliveryType = 'pickup'): array
    {
        $result = [];
        $subtotal = 0.0;

        foreach ($lines as $key => $line) {
            $productId = CartService::productIdFromKey((string) $key);

            if ($productId <= 0) {
                continue;
            }

            $product = Product::find($productId);

            if ($product === null
                || $product['status'] !== 'active'
                || (int) $product['is_available'] !== 1) {
                continue;
            }

            $qty = max(1, min(99, (int) ($line['qty'] ?? 1)));

            $options = self::validOptions($productId, $line['options'] ?? []);
            $addons = 0.0;

            foreach ($options as $option) {
                $addons += (float) $option['price'];
            }

            $price = (float) Product::finalPrice($product);

            $entry = [
                'product_id'   => (int) $product['id'],
                'product_name' => (string) $product['name'],
                'sku'          => (string) ($product['sku'] ?? ''),
                'image'        => (string) ($product['image'] ?? ''),
                'price'        => $price,
                'qty'          => $qty,
                'options'      => $options,
                'track_stock'  => (int) ($product['track_stock'] ?? 0),
            ];

            if (array_key_exists('stock_qty', $product)) {
                $entry['stock_qty'] = $product['stock_qty'] === null ? null : (int) $product['stock_qty'];
            }

            $subtotal += ($price + $addons) * $qty;
            $result[] = $entry;
        }

        $subtotal = round($subtotal, 2);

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
            'lines'        => $result,
            'subtotal'     => $subtotal,
            'delivery_fee' => round($deliveryFee, 2),
            'tax_rate'     => max(0.0, min(100.0, setting_float('tax_rate', 0.0))),
            'min_order'    => $minimum,
            'meets_minimum' => $minimum <= 0.0 || $subtotal >= $minimum,
        ];
    }

    /**
     * التأكد أن الخيارات تخص المنتج (server-side validation).
     *
     * @param  array<int,mixed> $requested
     * @return array<int,array<string,mixed>>
     */
    private static function validOptions(int $productId, array $requested): array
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

        $statement = db()->prepare(
            "SELECT id, product_id, name, option_type, price
               FROM product_options
              WHERE id IN ($placeholders) AND product_id = ? AND status = 'active'"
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
            ];
        }

        $ordered = [];

        foreach ($ids as $id) {
            if (isset($map[$id])) {
                $ordered[] = $map[$id];
            }
        }

        return $ordered;
    }

    /**
     * يبحث عن عميل موجود بنفس البريد/الجوال ويربطه، وإلا ينشئ عميلاً جديداً.
     */
    private static function resolveCustomerId(PDO $pdo, string $name, string $phone, string $email): ?int
    {
        try {
            if ($email !== '') {
                $statement = $pdo->prepare('SELECT id FROM customers WHERE email = :e LIMIT 1');
                $statement->execute([':e' => $email]);

                $id = $statement->fetchColumn();

                if ($id !== false) {
                    $update = $pdo->prepare('UPDATE customers SET name = :n, phone = :p WHERE id = :id');
                    $update->execute([':n' => $name, ':p' => $phone, ':id' => (int) $id]);

                    return (int) $id;
                }
            }

            $statement = $pdo->prepare('SELECT id FROM customers WHERE phone = :p LIMIT 1');
            $statement->execute([':p' => $phone]);

            $id = $statement->fetchColumn();

            if ($id !== false) {
                return (int) $id;
            }

            $insert = $pdo->prepare('INSERT INTO customers (name, phone, email) VALUES (:n, :p, :e)');
            $insert->execute([
                ':n' => $name,
                ':p' => $phone,
                ':e' => $email === '' ? null : $email,
            ]);

            return (int) $pdo->lastInsertId();
        } catch (Throwable $exception) {
            log_exception($exception, 'order_resolve_customer');

            return null;
        }
    }

    /**
     * توليد رقم طلب فريد: ORD-YYYYMMDD-XXXXXX
     */
    private static function generateOrderNumber(PDO $pdo): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $candidate = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));

            $statement = $pdo->prepare('SELECT id FROM orders WHERE order_number = :n LIMIT 1');
            $statement->execute([':n' => $candidate]);

            if ($statement->fetchColumn() === false) {
                return $candidate;
            }
        }

        return 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(6)));
    }

    /**
     * مبلغ الخصم من كود الكوبون المخزّن في الإعدادات (بدون جدول كوبونات).
     */
    private static function resolveCoupon(string $code, float $subtotal): float
    {
        $code = strtoupper(trim($code));
        $configured = strtoupper(setting_get('coupon_code', ''));

        if ($code === '' || $configured === '' || !hash_equals($configured, $code)) {
            return 0.0;
        }

        $percent = max(0.0, min(100.0, setting_float('coupon_percent', 0.0)));

        return round($subtotal * ($percent / 100), 2);
    }

    /* ------------------------------------------------------------------ */
    /*  تغيير الحالة (Admin)                                              */
    /* ------------------------------------------------------------------ */

    public static function updateStatus(int $orderId, string $status): bool
    {
        if (!in_array($status, self::statuses(), true)) {
            return false;
        }

        $statement = db()->prepare(
            'UPDATE orders SET order_status = :s, updated_at = NOW() WHERE id = :id'
        );
        $statement->execute([':s' => $status, ':id' => $orderId]);

        log_activity('order_status', 'orders', $orderId, 'تغيير الحالة إلى ' . $status);

        return $statement->rowCount() > 0;
    }

    public static function updatePaymentStatus(int $orderId, string $status): bool
    {
        if (!in_array($status, ['unpaid', 'paid', 'refunded'], true)) {
            return false;
        }

        $statement = db()->prepare(
            'UPDATE orders SET payment_status = :s, updated_at = NOW() WHERE id = :id'
        );
        $statement->execute([':s' => $status, ':id' => $orderId]);

        log_activity('order_payment_status', 'orders', $orderId, 'حالة الدفع: ' . $status);

        return $statement->rowCount() > 0;
    }

    /**
     * طلب واحد مع بنوده.
     *
     * @return array<string,mixed>|null
     */
    public static function findWithItems(int $orderId): ?array
    {
        $statement = db()->prepare(
            'SELECT o.*, c.name AS customer_display_name
               FROM orders o
               LEFT JOIN customers c ON c.id = o.customer_id
              WHERE o.id = :id LIMIT 1'
        );
        $statement->execute([':id' => $orderId]);

        $order = $statement->fetch();

        if ($order === false) {
            return null;
        }

        $items = db()->prepare(
            'SELECT * FROM order_items WHERE order_id = :id ORDER BY id'
        );
        $items->execute([':id' => $orderId]);

        $order['items'] = $items->fetchAll();

        return $order;
    }
}
