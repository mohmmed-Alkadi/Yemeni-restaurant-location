<?php
/**
 * app/Services/SettingsService.php
 * -----------------------------------------------------------------------------
 * إعدادات الموقع المخزّنة في جدول settings مع كاش داخل الطلب.
 * -----------------------------------------------------------------------------
 * كل القيم تمر عبر clean_text() قبل الاستخدام.
 * القيم غير العامة (is_public = 0) لا تُحمّل هنا إطلاقاً.
 */

declare(strict_types=1);

/** @var array<string,string>|null */
$GLOBALS['__settings_cache'] = null;

/**
 * تحميل كل الإعدادات العامة مرة واحدة (كاش داخل الطلب).
 */
function settings_load_all(): void
{
    if (is_array($GLOBALS['__settings_cache'] ?? null)) {
        return;
    }

    $GLOBALS['__settings_cache'] = [];

    try {
        $statement = db()->query(
            'SELECT setting_key, setting_value FROM settings WHERE is_public = 1'
        );

        foreach ($statement->fetchAll() as $row) {
            $GLOBALS['__settings_cache'][(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
    } catch (Throwable $exception) {
        /* لا نُفشل الصفحة لو لم يتم استيراد seed بعد */
        log_exception($exception, 'settings_load_all');
    }
}

/**
 * قراءة إعداد واحد.
 */
function setting_get(string $key, mixed $default = null): string
{
    settings_load_all();

    $value = $GLOBALS['__settings_cache'][$key] ?? null;

    if ($value === null || $value === '') {
        if ($default === null) {
            return '';
        }

        return is_scalar($default) ? (string) $default : '';
    }

    return $value;
}

/**
 * قراءة إعداد كرقم صحيح.
 */
function setting_int(string $key, int $default = 0): int
{
    $value = setting_get($key, null);

    return $value === null || $value === '' ? $default : (int) $value;
}

/**
 * قراءة إعداد كرقم عشري.
 */
function setting_float(string $key, float $default = 0.0): float
{
    $value = setting_get($key, null);

    return $value === null || $value === '' ? $default : (float) $value;
}

/**
 * قراءة إعداد منطقي.
 */
function setting_bool(string $key, bool $default = false): bool
{
    $value = setting_get($key, null);

    if ($value === null || $value === '') {
        return $default;
    }

    return in_array(strtolower($value), ['1', 'true', 'yes', 'on'], true);
}

/**
 * إضافة/تعديل إعداد (للوحة الإدارة).
 */
function setting_set(string $key, string $value, ?string $group = null, ?string $inputType = null): bool
{
    if (preg_match('/^[a-z0-9_]{2,100}$/', $key) !== 1) {
        return false;
    }

    try {
        $exists = db()->prepare('SELECT id FROM settings WHERE setting_key = :k');
        $exists->execute([':k' => $key]);

        $value = mb_substr((string) $value, 0, 2000, 'UTF-8');

        if ($exists->fetchColumn() !== false) {
            $statement = db()->prepare(
                'UPDATE settings
                    SET setting_value = :v,
                        setting_group = COALESCE(:g, setting_group),
                        input_type    = COALESCE(:t, input_type),
                        updated_by    = :u
                  WHERE setting_key = :k'
            );
            $statement->execute([
                ':v' => $value,
                ':g' => $group === null ? null : clean_text($group, 50),
                ':t' => $inputType === null ? null : clean_text($inputType, 20),
                ':u' => auth_id() ?: null,
                ':k' => $key,
            ]);
        } else {
            $statement = db()->prepare(
                'INSERT INTO settings
                    (setting_key, setting_value, setting_group, input_type, is_public, updated_by)
                 VALUES
                    (:k, :v, :g, :t, 1, :u)'
            );
            $statement->execute([
                ':k' => $key,
                ':v' => $value,
                ':g' => $group === null ? 'general' : clean_text($group, 50),
                ':t' => $inputType === null ? 'text' : clean_text($inputType, 20),
                ':u' => auth_id() ?: null,
            ]);
        }

        settings_cache_flush();

        return true;
    } catch (Throwable $exception) {
        log_exception($exception, 'setting_set');

        return false;
    }
}

/**
 * إعدادات المتجر المستخدمة في الواجهة.
 *
 * @return array<string,mixed>
 */
function shop_settings(): array
{
    return [
        'name'                 => setting_get('restaurant_name', 'مطعم اليمن الأصيل'),
        'tagline'              => setting_get('tagline', 'مطبخ يمني أصيل'),
        'phone'                => setting_get('phone', ''),
        'whatsapp'             => setting_get('whatsapp', ''),
        'email'                => setting_get('email', ''),
        'address'              => setting_get('address', ''),
        'working_hours'        => setting_get('working_hours', ''),
        'currency_label'       => setting_get('currency_label', 'ريال'),
        'delivery_fee'         => setting_float('delivery_fee', 0.0),
        'tax_rate'             => setting_float('tax_rate', 0.0),
        'free_delivery_over'   => setting_float('free_delivery_over', 0.0),
        'min_order'            => setting_float('min_order', 0.0),
        'reservation_max_guests' => setting_int('reservation_max_guests', 20),
        'reservation_slots'    => setting_get('reservation_slots', '12:00,13:00,14:00,19:00,20:00,21:00'),
        'reservation_min_hours' => setting_int('reservation_min_hours', 2),
        'instagram'            => setting_get('instagram_url', '#'),
        'facebook'             => setting_get('facebook_url', '#'),
        'twitter'              => setting_get('twitter_url', '#'),
        'tiktok'               => setting_get('tiktok_url', '#'),
        'whatsapp_link'        => setting_get('whatsapp_url', '#'),
        'hero_countdown_end'   => setting_get('hero_countdown_end', ''),
    ];
}

/**
 * إفراغ الكاش (يُستدعى بعد أي تعديل).
 */
function settings_cache_flush(): void
{
    $GLOBALS['__settings_cache'] = null;
}
