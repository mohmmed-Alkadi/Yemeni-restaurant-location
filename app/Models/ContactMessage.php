<?php
/**
 * app/Models/ContactMessage.php
 * -----------------------------------------------------------------------------
 * رسائل نموذج التواصل.
 */

declare(strict_types=1);

final class ContactMessage
{
    /** @return array<string,string> */
    public static function subjects(): array
    {
        return [
            'reservation' => 'استفسار عن حجز',
            'menu'        => 'استفسار عن القائمة',
            'delivery'    => 'التوصيل',
            'complaint'   => 'شكوى أو اقتراح',
            'careers'     => 'التوظيف',
            'other'       => 'موضوع آخر',
        ];
    }

    /** @return array<string,string> */
    public static function statuses(): array
    {
        return [
            'new'      => 'جديدة',
            'read'     => 'مقروءة',
            'replied'  => 'تم الرد',
            'archived' => 'مؤرشفة',
        ];
    }

    /**
     * @param  array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function create(array $data): array
    {
        $name    = clean_text($data['name'] ?? '', 120);
        $email   = strtolower(clean_text($data['email'] ?? '', 190));
        $phone   = clean_text($data['phone'] ?? '', 30);
        $message = clean_multiline($data['message'] ?? '', 5000);

        $subject = in_array($data['subject'] ?? '', array_keys(self::subjects()), true)
            ? (string) $data['subject'] : 'other';

        $errors = [];

        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors['name'] = 'الاسم مطلوب.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'البريد الإلكتروني غير صحيح.';
        }

        if ($phone !== '' && preg_match('/^\+?[0-9]{9,15}$/', preg_replace('/[^0-9+]/', '', $phone) ?? '') !== 1) {
            $errors['phone'] = 'رقم الجوال غير صحيح.';
        }

        if (mb_strlen($message, 'UTF-8') < 10) {
            $errors['message'] = 'اكتب رسالتك في 10 أحرف على الأقل.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => reset($errors)];
        }

        /* حد بسيطة لمنع الإغراق بالنماذج */
        if (self::recentCount(client_ip_binary()) >= 5) {
            return ['ok' => false, 'message' => 'أرسلت عدة رسائل للتو. حاول بعد قليل.'];
        }

        try {
            $statement = db()->prepare(
                'INSERT INTO contact_messages (name, email, phone, subject, message, status, ip_address)
                 VALUES (:name, :email, :phone, :subject, :message, :status, :ip)'
            );

            $statement->execute([
                ':name'    => $name,
                ':email'   => $email,
                ':phone'   => $phone === '' ? null : $phone,
                ':subject' => $subject,
                ':message' => $message,
                ':status'  => 'new',
                ':ip'      => client_ip_binary(),
            ]);

            $id = (int) db()->lastInsertId();

            log_activity('contact_create', 'contact_messages', $id, 'رسالة من ' . $name);

            return ['ok' => true, 'id' => $id];
        } catch (Throwable $exception) {
            log_exception($exception, 'contact_create');

            return ['ok' => false, 'message' => 'تعذّر إرسال الرسالة. حاول مجدداً.'];
        }
    }

    private static function recentCount(string $ip): int
    {
        try {
            $statement = db()->prepare(
                'SELECT COUNT(*) FROM contact_messages
                  WHERE ip_address = :ip AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
            );
            $statement->execute([':ip' => $ip]);

            return (int) $statement->fetchColumn();
        } catch (Throwable $exception) {
            log_exception($exception, 'contact_recent_count');

            return 0;
        }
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

        $search = trim(clean_text($filters['search'] ?? '', 120));

        if ($search !== '') {
            $where .= ' AND (name LIKE :s1 OR email LIKE :s2 OR message LIKE :s3)';
            $params[':s1'] = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
            $params[':s3'] = '%' . $search . '%';
        }

        try {
            $count = db()->prepare("SELECT COUNT(*) FROM contact_messages WHERE $where");
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $statement = db()->prepare(
                "SELECT * FROM contact_messages
                  WHERE $where
                  ORDER BY created_at DESC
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
            log_exception($exception, 'contact_paginate');

            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 1];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM contact_messages WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'contact_find');

            return null;
        }
    }

    /** @param array<string,mixed> $data */
    public static function updateStatus(int $id, string $status): bool
    {
        if (!isset(self::statuses()[$status])) {
            return false;
        }

        $statement = db()->prepare(
            'UPDATE contact_messages SET status = :s WHERE id = :id'
        );
        $statement->execute([':s' => $status, ':id' => $id]);

        log_activity('contact_status', 'contact_messages', $id, 'الحالة: ' . $status);

        return $statement->rowCount() > 0;
    }

    public static function countByStatus(string $status): int
    {
        try {
            $statement = db()->prepare('SELECT COUNT(*) FROM contact_messages WHERE status = :s');
            $statement->execute([':s' => $status]);

            return (int) $statement->fetchColumn();
        } catch (Throwable $exception) {
            log_exception($exception, 'contact_count_by_status');

            return 0;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM contact_messages WHERE id = :id');
            $statement->execute([':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'contact_delete');

            return false;
        }
    }
}
