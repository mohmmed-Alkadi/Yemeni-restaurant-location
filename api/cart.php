<?php
/**
 * api/cart.php
 * -----------------------------------------------------------------------------
 * POST /api/cart.php
 *
 * السلة في هذه المرحلة تُحفظ في جلسة الخادم (Session) عبر CartService،
 * بينما الواجهة تحتفظ بنسخة mirror في localStorage للعرض الفوري فقط.
 * المصدر المرجعي للأسعار هو الخادم دائماً.
 *
 * العمليات (body/action):
 *   get     — إرجاع السلة مع المجاميع
 *   add     — product_id, quantity, option_ids[]
 *   update  — key, quantity
 *   remove  — key
 *   clear   — تفريغ السلة
 *
 * مثال:
 *   {"action":"add","product_id":12,"quantity":2,"option_ids":[45,46]}
 *
 * كل الطلبات تتطلب CSRF.
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_require_method(['POST', 'OPTIONS']);
api_require_csrf();
api_rate_limit('cart', 90);

$action = strtolower(trim((string) (api_input()['action'] ?? 'get')));

$deliveryType = (string) (api_input()['delivery_type'] ?? 'pickup');
$deliveryType = $deliveryType === 'delivery' ? 'delivery' : 'pickup';

/**
 * يبني الحمولة الموحّدة للسلة التي تستهلكها الواجهة.
 *
 * @return array<string,mixed>
 */
function cart_payload(string $deliveryType): array
{
    $totals = CartService::totals($deliveryType);

    return [
        'items'         => CartService::items(),
        'count'         => CartService::count(),
        'line_count'    => CartService::lineCount(),
        'totals'        => $totals,
        'delivery_type' => $deliveryType,
        'settings'      => [
            'delivery_fee'       => (float) shop_setting('delivery_fee', '0'),
            'free_delivery_over' => (float) shop_setting('free_delivery_over', '0'),
            'min_order'          => (float) shop_setting('min_order', '0'),
            'currency_label'     => shop_setting('currency_label', 'ريال يمني'),
        ],
    ];
}

switch ($action) {
    /* ------------------------------------------------------------ get */
    case 'get':
        api_success('تم جلب السلة.', cart_payload($deliveryType));

        // no break — api_success تنهي التنفيذ

    /* ------------------------------------------------------------ add */
    case 'add': {
        $productId = api_int('product_id');

        if ($productId === null || $productId <= 0) {
            api_error('حدّد الطبق المطلوب.', ['product_id' => 'رقم الطبق مطلوب.'], 422);
        }

        $quantity = api_int('quantity', 1) ?? 1;
        $quantity = max(1, min(99, $quantity));

        $optionIds = api_int_list(api_input()['option_ids'] ?? []);

        try {
            $ok = CartService::add($productId, $quantity, $optionIds);
        } catch (InvalidArgumentException $exception) {
            api_error($exception->getMessage(), ['option_ids' => 'راجع الخيارات المختارة.'], 422);
        }

        if (!$ok) {
            api_error('تعذّر إضافة الطبق إلى السلة. تحقّق من التوفر والخيارات.', [], 422);
        }

        api_success('تمت إضافة الطبق إلى السلة.', cart_payload($deliveryType));
    }

    /* --------------------------------------------------------- update */
    case 'update': {
        $key = clean_text((string) (api_input()['key'] ?? ''), 190);

        if ($key === '' || !CartService::has($key)) {
            api_error('عنصر السلة غير موجود.', ['key' => 'مفتاح غير صالح.'], 404);
        }

        $quantity = api_int('quantity', 1) ?? 1;
        $quantity = max(0, min(99, $quantity));

        /* الكمية 0 تعني حذف */
        if ($quantity === 0) {
            CartService::remove($key);
            api_success('تم حذف الطبق من السلة.', cart_payload($deliveryType));
        }

        if (!CartService::setQuantity($key, $quantity)) {
            api_error('تعذّر تحديث الكمية.', [], 422);
        }

        api_success('تم تحديث الكمية.', cart_payload($deliveryType));
    }

    /* --------------------------------------------------------- remove */
    case 'remove': {
        $key = clean_text((string) (api_input()['key'] ?? ''), 190);

        if ($key === '' || !CartService::remove($key)) {
            api_error('عنصر السلة غير موجود.', ['key' => 'مفتاح غير صالح.'], 404);
        }

        api_success('تم حذف الطبق من السلة.', cart_payload($deliveryType));
    }

    /* ---------------------------------------------------------- clear */
    case 'clear':
        CartService::clear();
        api_success('تم تفريغ السلة.', cart_payload($deliveryType));

    /* -------------------------------------------------------- unknown */
    default:
        api_error('عملية غير معروفة.', ['action' => 'المسموح: get, add, update, remove, clear.'], 422);
}