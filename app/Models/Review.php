<?php
/**
 * app/Models/Review.php
 * -----------------------------------------------------------------------------
 * تقييمات الزوار: تبدأ pending ولا تظهر في الواجهة إلا بعد الموافقة.
 * -----------------------------------------------------------------------------
 * الحماية من السبام:
 *  1) حد أدنى للمدّة بين تقييمين لنفس الرقم.
 *  2) حفظ IP كـ VARBINARY(16).
 *  3) حد أعلى لعدد التقييمات من نفس الـ IP في الساعة.
 */

declare(strict_types=1);

final class Review
{
    /** @return array<string,string> */
    public static function statuses(): array
    {
        return [
            'pending'  => 'بانتظار المراجعة',
            'approved' => 'منشور',
            'rejected' => 'مرفوض',
        ];
    }

    /**
     * إنشاء تقييم جديد (يعيد دائماً status = pending).
     *
     * @param  array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function create(array $data): array
    {
        $name = clean_text($data['customer_name'] ?? ($data['name'] ?? ''), 120);
        $comment = clean_multiline($data['comment'] ?? ($data['message'] ?? ''), 1000);
        $rating = (int) ($data['rating'] ?? 5);
        $productId = (int) ($data['product_id'] ?? 0);

        $errors = [];

        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors['customer_name'] = 'الاسم مطلوب.';
        }

        if ($rating < 1 || $rating > 5) {
            $errors['rating'] = 'التقييم يجب أن يكون بين 1 و5.';
        }

        if (mb_strlen($comment, 'UTF-8') < 10) {
            $errors['comment'] = 'اكتب رأيك في 10 أحرف على الأقل.';
        }

        if ($productId < 0) {
            $errors['product_id'] = 'التقييم غير صحيح.';
        } elseif ($productId > 0 && !Product::exists($productId)) {
            $errors['product_id'] = 'المنتج غير موجود.';
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => reset($errors)];
        }

        if (!self::canSubmit()) {
            return [
                'ok'      => false,
                'message' => 'لقد أرسلت تقييماً حديثاً. يرجى الانتظار قليلاً قبل إرسال تقييم آخر.',
            ];
        }

        try {
            $statement = db()->prepare(
                'INSERT INTO reviews (customer_name, product_id, rating, comment, status, ip_address)
                 VALUES (:name, :product_id, :rating, :comment, :status, :ip)'
            );

            $statement->execute([
                ':name'       => $name,
                ':product_id' => $productId > 0 ? $productId : null,
                ':rating'     => $rating,
                ':comment'    => $comment,
                ':status'     => 'pending',
                ':ip'         => client_ip_binary(),
            ]);

            $id = (int) db()->lastInsertId();

            log_activity('review_create', 'reviews', $id, 'تقييم جديد من ' . $name);

            return ['ok' => true, 'id' => $id];
        } catch (Throwable $exception) {
            log_exception($exception, 'review_create');

            return ['ok' => false, 'message' => 'تعذّر حفظ التقييم. حاول مجدداً.'];
        }
    }

    /**
     * الحد الأدنى بالدقائق بين تقييمين من نفس الـ IP.
     */
    public const SUBMIT_GAP_MINUTES = 3;

    /**
     * أقصى عدد تقييمات في الساعة من نفس الـ IP.
     */
    public const SUBMIT_HOURLY_LIMIT = 5;

    /**
     * هل يمكن إرسال تقييم جديد من هذا الـ IP؟
     */
    public static function canSubmit(): bool
    {
        try {
            $ip = client_ip_binary();

            $recent = db()->prepare(
                'SELECT COUNT(*) FROM reviews
                  WHERE ip_address = :ip AND created_at >= DATE_SUB(NOW(), INTERVAL 1 HOUR)'
            );
            $recent->execute([':ip' => $ip]);

            if ((int) $recent->fetchColumn() >= self::SUBMIT_HOURLY_LIMIT) {
                return false;
            }

            /* الدقائق منذ آخر تقييم — NULL يعني "لا يوجد أي تقييم" */
            $gap = db()->prepare(
                'SELECT TIMESTAMPDIFF(MINUTE, MAX(created_at), NOW()) AS minutes
                   FROM reviews
                  WHERE ip_address = :ip AND created_at IS NOT NULL'
            );
            $gap->execute([':ip' => $ip]);

            $minutes = $gap->fetchColumn();

            if ($minutes === null || $minutes === false) {
                return true; /* أول تقييم من هذا الـ IP */
            }

            return (int) $minutes >= self::SUBMIT_GAP_MINUTES;
        } catch (Throwable $exception) {
            log_exception($exception, 'review_can_submit');

            return true;
        }
    }

    /**
     * التقييمات المنشورة فقط.
     *
     * @return array<int,array<string,mixed>>
     */
    public static function approved(int $limit = 20, ?int $productId = null): array
    {
        $limit = max(1, min(100, $limit));

        try {
            if ($productId !== null && $productId > 0) {
                $statement = db()->prepare(
                    "SELECT r.*, p.name AS product_name
                       FROM reviews r
                       LEFT JOIN products p ON p.id = r.product_id
                      WHERE r.status = 'approved' AND r.product_id = :pid
                      ORDER BY r.created_at DESC
                      LIMIT $limit"
                );
                $statement->execute([':pid' => $productId]);
            } else {
                $statement = db()->query(
                    "SELECT r.*, p.name AS product_name
                       FROM reviews r
                       LEFT JOIN products p ON p.id = r.product_id
                      WHERE r.status = 'approved'
                      ORDER BY r.created_at DESC
                      LIMIT $limit"
                );
            }

            return $statement->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'review_approved');

            return [];
        }
    }

    /**
     * متوسط التقييم العام.
     */
    public static function averageRating(): float
    {
        try {
            $statement = db()->query(
                "SELECT COALESCE(AVG(rating), 0), COUNT(*) FROM reviews WHERE status = 'approved'"
            );

            $row = $statement->fetch();

            return $row === false ? 0.0 : round((float) $row[0], 2);
        } catch (Throwable $exception) {
            log_exception($exception, 'review_average');

            return 0.0;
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
            $where .= ' AND r.status = :status';
            $params[':status'] = $status;
        }

        $search = trim(clean_text($filters['search'] ?? '', 120));

        if ($search !== '') {
            $where .= ' AND (r.customer_name LIKE :s1 OR r.comment LIKE :s2)';
            $params[':s1'] = '%' . $search . '%';
            $params[':s2'] = '%' . $search . '%';
        }

        try {
            $count = db()->prepare("SELECT COUNT(*) FROM reviews r WHERE $where");
            $count->execute($params);
            $total = (int) $count->fetchColumn();

            $statement = db()->prepare(
                "SELECT r.*, p.name AS product_name
                   FROM reviews r
                   LEFT JOIN products p ON p.id = r.product_id
                  WHERE $where
                  ORDER BY r.created_at DESC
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
            log_exception($exception, 'review_paginate');

            return ['items' => [], 'total' => 0, 'page' => 1, 'per_page' => $perPage, 'pages' => 1];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM reviews WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'review_find');

            return null;
        }
    }

    public static function countByStatus(string $status): int
    {
        try {
            $statement = db()->prepare('SELECT COUNT(*) FROM reviews WHERE status = :s');
            $statement->execute([':s' => $status]);

            return (int) $statement->fetchColumn();
        } catch (Throwable $exception) {
            log_exception($exception, 'review_count_by_status');

            return 0;
        }
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function updateStatus(int $id, string $status): bool
    {
        if (!isset(self::statuses()[$status])) {
            return false;
        }

        $statement = db()->prepare(
            'UPDATE reviews SET status = :s WHERE id = :id'
        );
        $statement->execute([':s' => $status, ':id' => $id]);

        log_activity('review_status', 'reviews', $id, 'الحالة: ' . $status);

        return $statement->rowCount() > 0;
    }

    /** @param array<string,mixed> $data */
    public static function update(int $id, array $data): bool
    {
        $current = self::find($id);

        if ($current === null) {
            return false;
        }

        $rating = max(1, min(5, (int) ($data['rating'] ?? $current['rating'])));

        try {
            $statement = db()->prepare(
                'UPDATE reviews SET customer_name = :name, rating = :rating, comment = :comment WHERE id = :id'
            );

            $statement->execute([
                ':name'    => clean_text($data['customer_name'] ?? $current['customer_name'], 120),
                ':rating'  => $rating,
                ':comment' => clean_multiline($data['comment'] ?? $current['comment'], 1000) ?: null,
                ':id'      => $id,
            ]);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'review_update');

            return false;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM reviews WHERE id = :id');
            $statement->execute([':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'review_delete');

            return false;
        }
    }
}
