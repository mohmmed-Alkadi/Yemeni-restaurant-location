<?php
/**
 * app/Models/Setting.php
 * -----------------------------------------------------------------------------
 * CRUD كامل لإعدادات جدول settings (لوحة الإدارة).
 * الدوال المختصرة (setting_get/setting_set) في SettingsService.
 */

declare(strict_types=1);

final class Setting
{
    /**
     * كل الإعدادات مجمّعة حسب المجموعة.
     *
     * @return array<string,array<int,array<string,mixed>>>
     */
    public static function grouped(): array
    {
        try {
            $rows = db()->query(
                'SELECT * FROM settings ORDER BY setting_group ASC, id ASC'
            )->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'setting_grouped');

            return [];
        }

        $grouped = [];

        foreach ($rows as $row) {
            $grouped[(string) ($row['setting_group'] ?: 'general')][] = $row;
        }

        return $grouped;
    }

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        try {
            return db()->query('SELECT * FROM settings ORDER BY setting_group ASC, id ASC')->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'setting_all');

            return [];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM settings WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'setting_find');

            return null;
        }
    }

    /** @return array<string,mixed>|null */
    public static function findByKey(string $key): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM settings WHERE setting_key = :k LIMIT 1');
            $statement->execute([':k' => $key]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'setting_find_by_key');

            return null;
        }
    }

    /**
     * حفظ مجموعة إعدادات من نموذج اللوحة.
     *
     * @param array<string,mixed> $values
     * @return array{ok:bool,saved?:int,message?:string}
     */
    public static function saveMany(array $values): array
    {
        $saved = 0;
        $errors = [];

        try {
            $rows = db()->query('SELECT * FROM settings ORDER BY id')->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'setting_save_many');

            return ['ok' => false, 'message' => 'تعذّر تحميل الإعدادات.'];
        }

        $pdo = db();
        $pdo->beginTransaction();

        try {
            $update = $pdo->prepare(
                'UPDATE settings SET setting_value = :v, updated_by = :u WHERE setting_key = :k'
            );

            foreach ($rows as $row) {
                $key = (string) $row['setting_key'];

                if (!array_key_exists($key, $values)) {
                    continue;
                }

                $value = $values[$key];
                $value = is_scalar($value) ? (string) $value : '';

                /* حدود حسب input_type */
                $type = (string) ($row['input_type'] ?? 'text');

                if ($type === 'number') {
                    if ($value !== '' && !is_numeric($value)) {
                        $errors[$key] = 'قيمة رقمية فقط.';
                        continue;
                    }

                    $value = $value === '' ? '' : (string) (int) $value;
                } elseif ($type === 'email') {
                    $value = strtolower(trim($value));

                    if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                        $errors[$key] = 'بريد إلكتروني غير صحيح.';
                        continue;
                    }
                } elseif ($type === 'url') {
                    $value = trim($value);

                    if ($value !== '' && $value !== '#' && filter_var($value, FILTER_VALIDATE_URL) === false) {
                        $errors[$key] = 'رابط غير صحيح.';
                        continue;
                    }
                } else {
                    $value = mb_substr(trim($value), 0, 2000, 'UTF-8');
                }

                $update->execute([
                    ':v' => $value,
                    ':u' => auth_id() ?: null,
                    ':k' => $key,
                ]);

                $saved++;
            }

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            log_exception($exception, 'setting_save_many');

            return ['ok' => false, 'message' => 'تعذّر حفظ الإعدادات.'];
        }

        settings_cache_flush();

        if ($errors !== []) {
            return ['ok' => false, 'saved' => $saved, 'errors' => $errors, 'message' => reset($errors)];
        }

        log_activity('settings_update', 'settings', null, 'حفظ ' . $saved . ' إعداداً');

        return ['ok' => true, 'saved' => $saved];
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM settings WHERE id = :id');
            $statement->execute([':id' => $id]);

            $deleted = $statement->rowCount() > 0;

            if ($deleted) {
                settings_cache_flush();
            }

            return $deleted;
        } catch (Throwable $exception) {
            log_exception($exception, 'setting_delete');

            return false;
        }
    }
}
