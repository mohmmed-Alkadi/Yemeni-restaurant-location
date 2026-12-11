<?php
/**
 * app/Models/Gallery.php
 * -----------------------------------------------------------------------------
 * صور معرض المطعم.
 */

declare(strict_types=1);

final class Gallery
{
    /** @return array<int,array<string,mixed>> */
    public static function all(bool $activeOnly = true): array
    {
        $sql = 'SELECT * FROM gallery';

        if ($activeOnly) {
            $sql .= " WHERE status = 'active'";
        }

        $sql .= ' ORDER BY sort_order ASC, id ASC';

        try {
            return db()->query($sql)->fetchAll();
        } catch (Throwable $exception) {
            log_exception($exception, 'gallery_all');

            return [];
        }
    }

    /** @return array<string,mixed>|null */
    public static function find(int $id): ?array
    {
        try {
            $statement = db()->prepare('SELECT * FROM gallery WHERE id = :id LIMIT 1');
            $statement->execute([':id' => $id]);

            $row = $statement->fetch();

            return $row === false ? null : $row;
        } catch (Throwable $exception) {
            log_exception($exception, 'gallery_find');

            return null;
        }
    }

    /** @param array<string,mixed> $data */
    public static function create(array $data): bool
    {
        $title = clean_text($data['title'] ?? '', 160);
        $image = clean_text($data['image'] ?? '', 255);

        if ($title === '' || $image === '') {
            return false;
        }

        try {
            $statement = db()->prepare(
                'INSERT INTO gallery (title, image, description, sort_order, status)
                 VALUES (:title, :image, :description, :sort_order, :status)'
            );

            $statement->execute([
                ':title'       => $title,
                ':image'       => $image,
                ':description' => clean_text($data['description'] ?? '', 255) ?: null,
                ':sort_order'  => (int) ($data['sort_order'] ?? 0),
                ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : 'active',
            ]);

            log_activity('gallery_create', 'gallery', (int) db()->lastInsertId(), 'إضافة صورة: ' . $title);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'gallery_create');

            return false;
        }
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
                'UPDATE gallery
                    SET title = :title, image = :image, description = :description,
                        sort_order = :sort_order, status = :status
                  WHERE id = :id'
            );

            $statement->execute([
                ':title'       => clean_text($data['title'] ?? $current['title'], 160),
                ':image'       => clean_text($data['image'] ?? $current['image'], 255),
                ':description' => clean_text($data['description'] ?? '', 255) ?: null,
                ':sort_order'  => (int) ($data['sort_order'] ?? $current['sort_order']),
                ':status'      => in_array($data['status'] ?? '', ['active', 'inactive'], true)
                    ? (string) $data['status'] : (string) $current['status'],
                ':id'          => $id,
            ]);

            return true;
        } catch (Throwable $exception) {
            log_exception($exception, 'gallery_update');

            return false;
        }
    }

    public static function delete(int $id): bool
    {
        try {
            $statement = db()->prepare('DELETE FROM gallery WHERE id = :id');
            $statement->execute([':id' => $id]);

            return $statement->rowCount() > 0;
        } catch (Throwable $exception) {
            log_exception($exception, 'gallery_delete');

            return false;
        }
    }
}
