<?php
/**
 * api/contact.php
 * -----------------------------------------------------------------------------
 * POST /api/contact.php
 *
 * استقبال رسائل نموذج "تواصل معنا".
 *
 * الحقول:
 *   name, email, message, [phone], [subject]
 *
 * subject من قائمة محددة مسبقاً (subjects()) — أي قيمة أخرى تُحوَّل إلى other.
 *
 * مثال:
 *   {"name":"…","email":"…","subject":"reservation","message":"…"}
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_require_method(['POST', 'OPTIONS']);
api_require_csrf();
api_rate_limit('contact', 6);

$result = ContactMessage::create([
    'name'    => clean_plain_text((string) (api_input()['name'] ?? ''), 120),
    'email'   => clean_text((string) (api_input()['email'] ?? ''), 190),
    'phone'   => clean_plain_text((string) (api_input()['phone'] ?? ''), 30),
    'subject' => clean_plain_text((string) (api_input()['subject'] ?? 'other'), 40),
    'message' => clean_plain_text((string) (api_input()['message'] ?? ''), 5000, true),
]);

if (empty($result['ok'])) {
    $status = isset($result['errors']) && $result['errors'] !== [] ? 422 : 400;

    api_error(
        (string) ($result['message'] ?? 'تعذّر إرسال الرسالة.'),
        (array) ($result['errors'] ?? []),
        $status
    );
}

api_created(
    'وصلتنا رسالتك، شكراً لتواصلك معنا. سنرد عليك قريباً.',
    [
        'message_id' => (int) ($result['id'] ?? 0),
        'subjects'   => ContactMessage::subjects(),
        'contact'    => [
            'phone'    => shop_setting('phone'),
            'whatsapp' => shop_setting('whatsapp_url'),
            'email'    => shop_setting('email'),
        ],
    ]
);