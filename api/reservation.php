<?php
/**
 * api/reservation.php
 * -----------------------------------------------------------------------------
 * GET  /api/reservation.php            → المواعيد المتاحة + أنواع الطاولات + المناسبات
 * GET  /api/reservation.php?date=...   → المواعيد المتاحة ليوم محدد
 * POST /api/reservation.php            → إنشاء حجز
 *
 * الحقول (POST):
 *   name, phone, [email], reservation_date, reservation_time,
 *   guests, [table_type], [occasion], [notes]
 *
 * مثال:
 *   {"name":"…","phone":"+966…","reservation_date":"2026-10-12",
 *    "reservation_time":"20:00","guests":4,"occasion":"family"}
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_require_method(['GET', 'POST', 'OPTIONS']);

/* =========================================================== GET: metadata */

if (!is_post()) {
    $date = clean_text((string) (api_input()['date'] ?? ''), 10);

    if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) !== 1) {
        api_error('صيغة التاريخ غير صالحة (المطلوب YYYY-MM-DD).', ['date' => 'قيمة غير صالحة.'], 422);
    }

    /* المواعيد المهيّأة في الإعدادات */
    $allSlots = Reservation::slots();
    $minHours = max(0, (int) shop_setting('reservation_min_hours', '2'));
    $today = date('Y-m-d', time());

    /* ليوم اليوم: نستبعد ما لم يبقَ عليه وقت كافٍ */
    $slots = $allSlots;

    if ($date === '' || $date === $today) {
        $limit = (int) (date('H') + $minHours);
        $slots = array_values(array_filter(
            $allSlots,
            static function (string $slot) use ($limit): bool {
                $hour = (int) substr($slot, 0, 2);

                /* نُبقي المواعيد المسائية فقط، ونستبعد ما لم يتبقَّ عليه وقت كافٍ */
                return $slot >= '12:00' && $hour >= $limit;
            }
        ));
    }

    api_success('تم جلب بيانات الحجز.', [
        'slots'       => $slots,
        'all_slots'   => $allSlots,
        'date'        => $date !== '' ? $date : $today,
        'table_types' => Reservation::tableTypes(),
        'occasions'   => Reservation::occasions(),
        'settings'    => [
            'max_guests'      => (int) shop_setting('reservation_max_guests', '20'),
            'min_hours_ahead' => $minHours,
            'timezone'        => app_config('app.timezone', 'Asia/Aden'),
            'phone'           => shop_setting('phone'),
            'whatsapp'        => shop_setting('whatsapp_url'),
        ],
    ]);
}

/* ========================================================= POST: create */

api_require_csrf();
api_rate_limit('reservation', 8);

$result = Reservation::create([
    'name'             => clean_plain_text((string) (api_input()['name'] ?? ''), 120),
    'phone'            => clean_text((string) (api_input()['phone'] ?? ''), 30),
    'email'            => clean_text((string) (api_input()['email'] ?? ''), 190),
    'reservation_date' => clean_text((string) (api_input()['reservation_date'] ?? ''), 10),
    'reservation_time' => clean_text((string) (api_input()['reservation_time'] ?? ''), 5),
    'guests'           => api_int('guests', 2) ?? 2,
    'table_type'       => clean_text((string) (api_input()['table_type'] ?? 'regular'), 40),
    'occasion'         => clean_text((string) (api_input()['occasion'] ?? ''), 40),
    'notes'            => clean_plain_text((string) (api_input()['notes'] ?? ''), 1000),
]);

if (empty($result['ok'])) {
    $status = isset($result['errors']) && $result['errors'] !== [] ? 422 : 400;

    api_error(
        (string) ($result['message'] ?? 'تعذّر تسجيل الحجز.'),
        (array) ($result['errors'] ?? []),
        $status
    );
}

api_created('تم استلام حجزك بنجاح. سنتواصل معك للتأكيد.', [
    'reservation' => [
        'id'        => (int) ($result['id'] ?? 0),
        'reference' => (string) ($result['reference'] ?? ''),
    ],
    'contact' => [
        'phone'    => shop_setting('phone'),
        'whatsapp' => shop_setting('whatsapp_url'),
    ],
]);