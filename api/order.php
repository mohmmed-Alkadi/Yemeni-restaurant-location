<?php
/**
 * api/order.php
 * -----------------------------------------------------------------------------
 * POST /api/order.php
 *
 * استلام الطلب النهائي. لا يثق بأي سعر يرسله المتصفح:
 * يُعيد الخادم قراءة الخيارات والأسعار من قاعدة البيانات، ثم يحسب
 * subtotal / discount / delivery_fee / total داخل Transaction واحدة
 * (COMMIT أوROLLBACK) — هذا مضمون داخل OrderService.
 *
 * الحقول المطلوبة:
 *   customer_name, customer_phone, [customer_email], delivery_type
 *   [customer_address]  — إجباري مع delivery
 *   [notes], [coupon_code]
 *   [client_token]      — لمنع الإرسال المزدوج (idempotency)
 *
 * مثال:
 *   {"customer_name":"…","customer_phone":"+966…","delivery_type":"pickup",
 *    "client_token":"a3f1c8e2"}
 *
 * لا يوجد أي دفع إلكتروني في هذه المرحلة — الدفع نقداً فقط.
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_require_method(['POST', 'OPTIONS']);
api_require_csrf();
api_rate_limit('order', 12);

$clientToken = clean_text((string) (api_input()['client_token'] ?? ''), 64);

/* ------------------------------------------------- 1) منع الإرسال المزدوج */

if ($clientToken !== '' && preg_match('/^[a-f0-9]{8,64}$/i', $clientToken) === 1) {
    start_secure_session();

    $done = $_SESSION['_orders_done'] ?? [];

    if (!is_array($done)) {
        $done = [];
    }

    if (isset($done[$clientToken])) {
        $previous = $done[$clientToken];

        /* نفس الطلب أُرسل قبل قليل → نُرجع نفس النتيجة بدل إنشاء طلب ثانٍ */
        api_success('تم استلام طلبك مسبقاً.', [
            'order'          => $previous,
            'duplicate'      => true,
            'order_number'   => (string) ($previous['order_number'] ?? ''),
        ]);
    }
}

/* --------------------------------------------------------- 2) السلة فارغة؟ */

if (CartService::lineCount() === 0) {
    api_error('سلة الطلبات فارغة. أضف أطباقاً قبل إتمام الطلب.', [], 422);
}

/* ------------------------------------------------------- 3) تنفيذ الطلب */

$deliveryType = (string) (api_input()['delivery_type'] ?? 'pickup');
$deliveryType = $deliveryType === 'delivery' ? 'delivery' : 'pickup';

$result = OrderService::placeFromCart([
    'customer_name'    => clean_plain_text((string) (api_input()['customer_name'] ?? ''), 120),
    'customer_phone'   => clean_text((string) (api_input()['customer_phone'] ?? ''), 30),
    'customer_email'   => clean_text((string) (api_input()['customer_email'] ?? ''), 190),
    'customer_address' => clean_plain_text((string) (api_input()['customer_address'] ?? ''), 500),
    'delivery_type'    => $deliveryType,
    'payment_method'   => 'cash_on_delivery',
    'coupon_code'      => clean_text((string) (api_input()['coupon_code'] ?? ''), 40),
    'notes'            => clean_plain_text((string) (api_input()['notes'] ?? ''), 500),
]);

if (empty($result['ok'])) {
    api_error((string) ($result['message'] ?? 'تعذّر تنفيذ الطلب.'), [], 422);
}

/* ------------------------------------------- 4) حفظ النتيجة لمنع التكرار */

$orderNumber = (string) ($result['order_number'] ?? '');
$totals = (array) ($result['totals'] ?? []);

$response = [
    'order'        => [
        'id'             => (int) ($result['order_id'] ?? 0),
        'order_number'   => $orderNumber,
        'subtotal'       => (float) ($totals['subtotal'] ?? 0),
        'discount'       => (float) ($totals['discount'] ?? 0),
        'tax_amount'     => (float) ($totals['tax'] ?? 0),
        'delivery_fee'   => (float) ($totals['delivery'] ?? 0),
        'total'          => (float) ($totals['total'] ?? 0),
        'delivery_type'  => $deliveryType,
        'payment_method' => $deliveryType === 'delivery' ? 'cash_on_delivery' : 'pay_in_restaurant',
        'order_status'   => 'pending',
    ],
    'duplicate'     => false,
    'order_number'  => $orderNumber,
    'contact'       => [
        'phone'    => shop_setting('phone'),
        'whatsapp' => shop_setting('whatsapp_url'),
    ],
];

if ($clientToken !== '' && preg_match('/^[a-f0-9]{8,64}$/i', $clientToken) === 1) {
    start_secure_session();

    $done = $_SESSION['_orders_done'] ?? [];
    $done[$clientToken] = $response['order'];

    /* نحتفظ بآخر 20 طلباً فقط */
    if (count($done) > 20) {
        $done = array_slice($done, -20, null, true);
    }

    $_SESSION['_orders_done'] = $done;
}

api_created(
    'تم استلام طلبك بنجاح. سنتواصل معك لتأكيد الطلب.',
    $response
);