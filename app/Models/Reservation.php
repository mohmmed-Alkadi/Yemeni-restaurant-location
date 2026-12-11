<?php
/**
 * app/Models/Reservation.php
 * -----------------------------------------------------------------------------
 * حجوزات الطاولات: التحقق من التوفر + منع الحجز المتكرر لنفس الرقم.
 */

declare(strict_types=1);

final class Reservation
{
    /** @return array<string,string> */
    public static function tableTypes(): array
    {
        return [
            'regular' => 'طاولة عادية',
            'family'  => 'طاولة عائلية',
            'private' => 'جناح خاص',
            'outdoor' => 'جلس خارجي',
        ];
    }

    /** @return array<string,string> */
    public static function statuses(): array
    {
        return [
            'pending'   => 'بانتظار التأكيد',
            'confirmed' => 'مؤكد',
            'completed' => 'مكتمل',
            'cancelled' => 'ملغي',
        ];
    }

    /** @return array<string,string> */
    public static function occasions(): array
    {
        return [
            'normal'   => 'زيارة عادية',
            'family'   => 'لقاء عائلي',
            'birthday' => 'عيد ميلاد',
            'wedding'  => 'مناسبة زواج',
            'business' => 'اجتماع عمل',
            'iftar'    => 'إفطار',
        ];
    }

    /**
     * @param  array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function create(array $data): array
    {
        $name  = clean_text($data['name'] ?? '', 120);
        $phone = clean_text($data['phone'] ?? '', 30);
        $email = strtolower(clean_text($data['email'] ?? '', 190));
        $date  = (string) ($data['reservation_date'] ?? '');
        $time  = substr((string) ($data['reservation_time'] ?? ''), 0, 5);
        $guests = (int) ($data['guests'] ?? 1);

        $tableType = in_array($data['table_type'] ?? '', array_keys(self::tableTypes()), true)
            ? (string) $data['table_type'] : 'regular';

        $occasion = in_array($data['occasion'] ?? '', array_keys(self::occasions()), true)
            ? (string) $data['occasion'] : null;

        $notes = clean_multiline($data['notes'] ?? '', 1000);

        $errors = [];

        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors['name'] = 'الاسم مطلوب.';
        }

        if (preg_match('/^\+?[0-9]{9,15}$/', preg_replace('/[^0-9+]/', '', $phone) ?? '') !== 1) {
            $errors['phone'] = 'رقم الجوال غير صحيح.';
        }

        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'البريد الإلكتروني غير صحيح.';
        }

        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);

        if ($parsedDate === false || $parsedDate->format('Y-m-d') !== $date) {
            $errors['reservation_date'] = 'التاريخ غير صحيح.';
        }

        $timezone = new DateTimeZone((string) app_config('app.timezone', 'Asia/Aden'));
        $today    = new DateTimeImmutable('today', $timezone);
        $minHours = max(0, setting_int('reservation_min_hours', 2));
        $earliest = $minHours > 0 ? $today->modify('+' . $minHours . ' hours') : $today;

        $maxDays = 90;

        if (!isset($errors['reservation_date']) && $parsedDate !== false) {
            $midnight = new DateTimeImmutable($date . ' 00:00:00', $timezone);

            if ($midnight < $today) {
                $errors['reservation_date'] = 'لا يمكن الحجز في تاريخ ماضٍ.';
            } elseif ($midnight > $today->modify('+' . $maxDays . ' days')) {
                $errors['reservation_date'] = 'أبعد تاريخ للحجز ' . $maxDays . ' يوماً.';
            } else {
                $slots = self::slots();

                if ($slots !== [] && !in_array($time, $slots, true)) {
                    $errors['reservation_time'] = 'الوقت المختار غير متاح.';
                }

                if ($minHours > 0 && $date === $today->format('Y-m-d')) {
                    $requested = new DateTimeImmutable($date . ' ' . $time . ':00', $timezone);

                    if ($requested < $earliest) {
                        $errors['reservation_time'] = 'أقرب وقت للحجز بعد ' . $earliest->format('H:i') . '.';
                    }
                }
            }
        }

        if ($time === '' || preg_match('/^\d{2}:\d{2}$/', $time) !== 1) {
            $errors['reservation_time'] = 'الوقت غير صحيح.';
        }

        $maxGuests = max(1, setting_int('reservation_max_guests', 20));

        if ($guests < 1 || $guests > $maxGuests) {
            $errors['guests'] = 'عدد الضيوف يجب أن يكون بين 1 و' . $maxGuests . '.';
        }

        /* منع الحجز المكرر: الفحص يعتمد على الهاتف والموعد فقط،
           ولا يجب أن يشترط وجود ملاحظات. */
        if (self::hasPendingForPhone($phone, $date, $time)) {
            $errors['reservation_date'] = 'لديك حجز بنفس الرقم في هذا الموعد. تواصل معنا لتأكيده.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => reset($errors)];
        }

        $reference = self::generateReference();

        try {
            $statement = db()->prepare(
                'INSERT INTO reservations
                    (reference, name, phone, email, reservation_date, reservation_time,
                     guests, table_type, occasion, notes, status)
                 VALUES
                    (:reference, :name, :phone, :email, :date, :time,
                     :guests, :table_type, :occasion, :notes, :status)'
            );

            $statement->execute([
                ':reference'  => $reference,
                ':name'       => $name,
                ':phone'      => $phone,
                ':email'      => $email !== '' ? $email : null,
                ':date'       => $date,
                ':time'       => $time . ':00',
                ':guests'     => $guests,
                ':table_type' => $tableType,
                ':occasion'   => $occasion,
                ':notes'      => $notes === '' ? null : $notes,
                ':status'     => 'pending',
            ]);

            $id = (int) db()->lastInsertId();

            return ['ok' => true, 'id' => $id, 'reference' => $reference];
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_create');

            return ['ok' => false, 'message' => 'تعذّر حفظ الحجز. حاول مجدداً.'];
        }
    }

    /**
     * أوقات الحجز المتاحة من الإعدادات.
     *
     * @return array<int,string> HH:MM
     */
    public static function slots(): array
    {
        $raw = setting_get('reservation_slots', '12:00,13:00,14:00,19:00,20:00,21:00');
        $slots = [];

        foreach (explode(',', $raw) as $item) {
            $item = trim($item);

            if (preg_match('/^\d{2}:\d{2}$/', $item) === 1) {
                $slots[] = $item;
            }
        }

        return $slots;
    }

    /**
     * @param  array<string,mixed> $filters
     * @return array<string,mixed>
     */
    public static function paginate(array $filters = []): array
    {
        $page = max(1, (int) ($filters['page'] ?? 1));
        $perPage = max(1, min(100, (int) ($filters['per_page'] ?? 20)));
        $offset = ($page - 1) * $perPage;

        $where = '1 = 1';
        $params = [];

        $status = (string) ($filters['status'] ?? '');

        if ($status !== '' && isset(self::statuses()[$status])) {
            $where .= ' AND status = :status';
            $params[':status'] = $status;
        }

        $date = (string) ($filters['date'] ?? '');

        if ($date !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1) {
            $where .= ' AND reservation_date = :date';
            $params[':date'] = $date;
        }

        $search = trim(clean_text($filters['search'] ?? '', 120));

        if ($search !== '') {
            $where .= ' AND (name LIKE :s1 OR phone LIKE :s2 OR reference LIKE :s3)';
            $params[':s1'] = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
            $params[':s3'] = '%' . $search . '%';
        }

        try {
            $count = db()->prepare("SELECT COUNT(*) FROM reservations WHERE $where");
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $statement = db()->prepare(
                "SELECT * FROM reservations
                  WHERE $where
                  ORDER BY reservation_date DESC, reservation_time DESC, id DESC
                  LIMIT $perPage OFFSET $offset"
            );
            $statement->execute($params);

            return [
                'items'    => $statement->fetchAll(),
                'total'    => $total,
                'page'     => $page,
                'per_page' => $perPage,
                'pages'    => max(1, (int) ceil($total / $perPage)),
            ];
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_paginate');

            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 1];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM reservations WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_find');

            return null;
        }
    }

    /**
     * الحجوزات القادمة اليوم (لوحة الإدارة).
     *
     * @return array<int,array<string,mixed>>
     */
    public static function today(int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));

        try {
            $statement = db()->prepare(
                "SELECT * FROM reservations
                  WHERE reservation_date = CURDATE()
                    AND status IN ('pending', 'confirmed')
                  ORDER BY reservation_time ASC
                  LIMIT $limit"
            );
            $statement->execute();

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_today');

            return [];
        }
    }

    public static function countByStatus(string $status): int
    {
        try {
            $statement = db()->prepare(
                'SELECT COUNT(*) FROM reservations WHERE status = :s'
            );
            $statement->execute([':s' => $status]);

            return (int) $statement->fetchColumn();
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_count_by_status');

            return 0;
        }
    }

    public static function updateStatus(int $id, string $status): bool
    {
        if (!isset(self::statuses()[$status])) {
            return false;
        }

        $statement = db()->prepare(
            'UPDATE reservations SET status = :s, updated_at = NOW() WHERE id = :id'
        );
        $statement->execute([':s' => $status, ':id' => $id]);

        log_activity('reservation_status', 'reservations', $id, 'الحالة: ' . $status);

        return $statement->rowCount() > 0;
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
                'UPDATE reservations
                    SET name = :name, phone = :phone, email = :email,
                        reservation_date = :date, reservation_time = :time,
                        guests = :guests, table_type = :table_type,
                        occasion = :occasion, notes = :notes,
                        status = :status, admin_notes = :admin_notes
                  WHERE id = :id'
            );

            $time = substr((string) ($data['reservation_time'] ?? $current['reservation_time']), 0, 5);

            $statement->execute([
                ':name'        => clean_text($data['name'] ?? $current['name'], 120),
                ':phone'       => clean_text($data['phone'] ?? $current['phone'], 30),
                ':email'       => self::nullableEmail($data['email'] ?? $current['email']),
                ':date'        => (string) ($data['reservation_date'] ?? substr((string) $current['reservation_date'], 0, 10)),
                ':time'        => $time . ':00',
                ':guests'      => max(1, min(setting_int('reservation_max_guests', 20), (int) ($data['guests'] ?? $current['guests']))),
                ':table_type'  => in_array($data['table_type'] ?? '', array_keys(self::tableTypes()), true)
                    ? (string) $data['table_type'] : (string) $current['table_type'],
                ':occasion'    => in_array($data['occasion'] ?? '', array_keys(self::occasions()), true)
                    ? (string) $data['occasion'] : null,
                ':notes'       => clean_multiline($data['notes'] ?? '', 1000) ?: null,
                ':status'      => isset(self::statuses()[$data['status'] ?? ''])
                    ? (string) $data['status'] : (string) $current['status'],
                ':admin_notes' => clean_multiline($data['admin_notes'] ?? '', 500) ?: null,
                ':id'          => $id,
            ]);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_update');

            return false;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM reservations WHERE id = :id');
            $statement->execute([':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_delete');

            return false;
        }
    }

    /* ------------------------------------------------------------------ */
    /*  internals                                                         */
    /* ------------------------------------------------------------------ */

    private static function generateReference(): string
    {
        for ($attempt = 0; $attempt < 8; $attempt++) {
            $candidate = 'RSV-' . strtoupper(bin2hex(random_bytes(3)));

            $statement = db()->prepare(
                'SELECT id FROM reservations WHERE reference = :r LIMIT 1'
            );
            $statement->execute([':r' => $candidate]);

            if ($statement->fetchColumn() === false) {
                return $candidate;
            }
        }

        return 'RSV-' . strtoupper(bin2hex(random_bytes(5)));
    }

    private static function hasPendingForPhone(string $phone, string $date, string $time): bool
    {
        try {
            $statement = db()->prepare(
                "SELECT id FROM reservations
                  WHERE phone = :p
                    AND reservation_date = :d
                    AND reservation_time = :t
                    AND status IN ('pending', 'confirmed')
                  LIMIT 1"
            );
            $statement->execute([
                ':p' => $phone,
                ':d' => $date,
                ':t' => $time . ':00',
            ]);

            return $statement->fetchColumn() !== false;
        } catch (Throwable $exception) {
            log_exception($exception, 'reservation_duplicate_check');

            return false;
        }
    }

    private static function nullableEmail(mixed $value): ?string
    {
        $email = strtolower(clean_text((string) ($value ?? ''), 190));

        return $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false ? $email : null;
    }
}
