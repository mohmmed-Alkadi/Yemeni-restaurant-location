<?php
/**
 * app/Models/User.php
 * -----------------------------------------------------------------------------
 * المستخدمون الإداريون. كلمات المرور تُخزَّن بـ password_hash فقط.
 */

declare(strict_types=1);

final class User
{
    /** @return array<string,string> */
    public static function roles(): array
    {
        return [
            'editor'      => 'محرّر',
            'manager'     => 'مدير',
            'admin'       => 'مدير عام',
            'super_admin' => 'مالك النظام',
        ];
    }

    /** @return array<string,string> */
    public static function statuses(): array
    {
        return [
            'active'   => 'نشط',
            'inactive' => 'معطّل',
        ];
    }

    /** @return array<int,array<string,mixed>> */
    public static function all(): array
    {
        try {
            return db()->query(
                'SELECT id, name, email, role, status, last_login_at, created_at
                   FROM users ORDER BY id'
            )->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'user_all');

            return [];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare(
                'SELECT id, name, email, role, status, last_login_at, created_at FROM users
                  WHERE id = :id LIMIT 1'
            );
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'user_find');

            return null;
        }
    }

    /** @return array<string,mixed>|null */
    public static function findByEmail(string $email): ?array
    {
        try {
            $statement = db()->prepare(
                'SELECT id, name, email, role, status, last_login_at, created_at
                   FROM users WHERE email = :e LIMIT 1'
            );
            $statement->execute([':e' => strtolower(trim($email))]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'user_find_by_email');

            return null;
        }
    }

    public static function emailExists(string $email, ?int $ignoreId = null): bool
    {
        try {
            $sql = 'SELECT id FROM users WHERE email = :e';
            $params = [':e' => strtolower(trim($email))];

            if ($ignoreId !== null && $ignoreId > 0) {
                $sql .= ' AND id <> :id';
                $params[':id'] = $ignoreId;
            }

            $statement = db()->prepare($sql . ' LIMIT 1');
            $statement->execute($params);

            return $statement->fetchColumn() !== false;
        } catch (Throwable $exception) {
            log_exception($exception, 'user_email_exists');

            return false;
        }
    }

    /**
     * عدد المستخدمين النشطين (لمنع حذف/تعطيل آخر super_admin).
     */
    public static function countActiveSuperAdmins(?int $excludeId = null): int
    {
        try {
            $sql = "SELECT COUNT(*) FROM users WHERE role = 'super_admin' AND status = 'active'";
            $params = [];

            if ($excludeId !== null && $excludeId > 0) {
                $sql .= ' AND id <> :id';
                $params[':id'] = $excludeId;
            }

            $statement = db()->prepare($sql);
            $statement->execute($params);

            return (int) $statement->fetchColumn();
        } catch (Throwable $exception) {
            log_exception($exception, 'user_count_super_admins');

            return 0;
        }
    }

    /**
     * @param  array<string,mixed> $data
     * @return array<string,mixed>
     */
    public static function create(array $data): array
    {
        $name = clean_text($data['name'] ?? '', 120);
        $email = strtolower(clean_text($data['email'] ?? '', 190));
        $password = (string) ($data['password'] ?? '');
        $role = in_array($data['role'] ?? '', array_keys(self::roles()), true)
            ? (string) $data['role'] : 'editor';

        $errors = [];

        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors['name'] = 'الاسم مطلوب.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'البريد الإلكتروني غير صحيح.';
        } elseif (self::emailExists($email)) {
            $errors['email'] = 'البريد مستخدم مسبقاً.';
        }

        $strength = self::passwordStrength($password);

        if ($strength['score'] < 3) {
            $errors['password'] = 'كلمة المرور ضعيفة. ' . $strength['hint'];
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => reset($errors)];
        }

        try {
            $statement = db()->prepare(
                'INSERT INTO users (name, email, password, role, status) VALUES (:name, :email, :hash, :role, :status)'
            );

            $statement->execute([
                ':name'   => $name,
                ':email'  => $email,
                ':hash'   => password_hash($password, PASSWORD_DEFAULT),
                ':role'   => $role,
                ':status' => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : 'active',
            ]);

            $id = (int) db()->lastInsertId();

            log_activity('user_create', 'users', $id, 'إضافة مستخدم: ' . $name);

            return ['ok' => true, 'id' => $id];
        } catch (Throwable $exception) {
            log_exception($exception, 'user_create');

            return ['ok' => false, 'message' => 'تعذّر إنشاء المستخدم.'];
        }
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function update(int $id, array $data): array
    {
        $current = self::find($id);

        if ($current === null) {
            return ['ok' => false, 'message' => 'المستخدم غير موجود.'];
        }

        $name = clean_text($data['name'] ?? $current['name'], 120);
        $email = strtolower(clean_text($data['email'] ?? $current['email'], 190));
        $role = in_array($data['role'] ?? '', array_keys(self::roles()), true)
            ? (string) $data['role'] : (string) $current['role'];
        $status = in_array($data['status'] ?? '', ['active', 'inactive'], true)
            ? (string) $data['status'] : (string) $current['status'];

        $errors = [];

        if (mb_strlen($name, 'UTF-8') < 2) {
            $errors['name'] = 'الاسم مطلوب.';
        }

        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'البريد الإلكتروني غير صحيح.';
        } elseif (self::emailExists($email, $id)) {
            $errors['email'] = 'البريد مستخدم مسبقاً.';
        }

        /* لا نسمح بتعطيل/تنزيل آخر super_admin */
        if ($current['role'] === 'super_admin'
            && ($role !== 'super_admin' || $status !== 'active')
            && self::countActiveSuperAdmins($id) === 0) {
            $errors['role'] = 'يجب أن يبقى مالك النظام واحداً نشطاً على الأقل.';
        }

        $password = (string) ($data['password'] ?? '');

        if ($password !== '') {
            $strength = self::passwordStrength($password);

            if ($strength['score'] < 3) {
                $errors['password'] = 'كلمة المرور ضعيفة. ' . $strength['hint'];
            }
        }

        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'message' => reset($errors)];
        }

        try {
            $sql = 'UPDATE users SET name = :name, email = :email, role = :role, status = :status';
            $params = [
                ':name'   => $name,
                ':email'  => $email,
                ':role'   => $role,
                ':status' => $status,
                ':id'     => $id,
            ];

            if ($password !== '') {
                $sql .= ', password = :hash';
                $params[':hash'] = password_hash($password, PASSWORD_DEFAULT);
            }

            $sql .= ' WHERE id = :id';

            $statement = db()->prepare($sql);
            $statement->execute($params);

            log_activity('user_update', 'users', $id, 'تعديل مستخدم: ' . $name);

            return ['ok' => true];
        } catch (Throwable $exception) {
            log_exception($exception, 'user_update');

            return ['ok' => false, 'message' => 'تعذّر حفظ التعديلات.'];
        }
    }

    public static function delete(int $id): bool
    {
        $user = self::find($id);

        if ($user === null) {
            return false;
        }

        if ($user['role'] === 'super_admin' && self::countActiveSuperAdmins($id) === 0) {
            return false;
        }

        try {
            $statement = db()->prepare('DELETE FROM users WHERE id = :id');
            $statement->execute([':id' => $id]);

            $deleted = $statement->rowCount() > 0;

            if ($deleted) {
                log_activity('user_delete', 'users', $id, 'حذف مستخدم: ' . $user['name']);
            }

            return $deleted;
        } catch (Throwable $exception) {
            log_exception($exception, 'user_delete');

            return false;
        }
    }

    /**
     * تقييم قوة كلمة المرور (0-5).
     *
     * @return array{score:int,hint:string}
     */
    public static function passwordStrength(string $password): array
    {
        $length = strlen($password);
        $score = 0;

        if ($length >= 8) {
            $score++;
        }

        if ($length >= 12) {
            $score++;
        }

        if (preg_match('/[a-z]/', $password) === 1 && preg_match('/[A-Z]/', $password) === 1) {
            $score++;
        }

        if (preg_match('/\d/', $password) === 1) {
            $score++;
        }

        if (preg_match('/[^A-Za-z0-9]/', $password) === 1) {
            $score++;
        }

        $score = min(5, max(0, $score));

        $hint = match (true) {
            $length < 8      => 'استخدم 8 أحرف على الأقل.',
            $length < 12     => 'كلمة أطول (12 حرفاً) أفضل.',
            $score < 4       => 'أضف أرقاماً أو رموزاً وحروفاً كبيرة.',
            default          => '',
        };

        return ['score' => $score, 'hint' => $hint];
    }
}
