<?php
/**
 * app/Helpers/validation.php
 * -----------------------------------------------------------------------------
 * التحقق من المدخلات على الخادم — هذا هو المرجع النهائي.
 * -----------------------------------------------------------------------------
 * الاستخدام:
 *     $v = new Validator($_POST);
 *     $v->required('guest_name', 'الاسم')->min('guest_name', 3, 'الاسم قصير جداً');
 *     $v->phone('guest_phone', 'رقم الجوال');
 *     $v->date('reservation_date', 'التاريخ', 'today');
 *     if ($v->fails()) { ... $v->errors() ... }
 */

declare(strict_types=1);

final class Validator
{
    /** @var array<string,string> */
    private array $errors = [];

    /** @var array<string,mixed> */
    private array $input;

    public function __construct(array $input)
    {
        $this->input = $input;
    }

    /* ------------------------------------------------------------------ */
    /*  الوصول    */
    /* ------------------------------------------------------------------ */

    public function value(string $field): mixed
    {
        return $this->input[$field] ?? null;
    }

    public function string(string $field, int $max = 255): string
    {
        return clean_text($this->input[$field] ?? '', $max);
    }

    public function text(string $field, int $max = 2000): string
    {
        return clean_multiline($this->input[$field] ?? '', $max);
    }

    public function int(string $field, int $default = 0): int
    {
        $raw = $this->input[$field] ?? null;
        return is_scalar($raw) && $raw !== '' ? (int) $raw : $default;
    }

    public function float(string $field, float $default = 0.0): float
    {
        $raw = $this->input[$field] ?? null;
        return is_scalar($raw) && $raw !== '' ? (float) $raw : $default;
    }

    /** @return array<int,string> */
    public function array(string $field): array
    {
        $raw = $this->input[$field] ?? [];

        if (is_array($raw)) {
            return array_values(array_filter(array_map(
                static fn ($item) => is_scalar($item) ? (string) $item : '',
                $raw
            ), static fn ($item) => $item !== ''));
        }

        if ($raw === null || $raw === '') {
            return [];
        }

        return [(string) $raw];
    }

    public function bool(string $field): bool
    {
        $raw = $this->input[$field] ?? null;
        return in_array((string) $raw, ['1', 'on', 'true', 'yes'], true);
    }

    /* ------------------------------------------------------------------ */
    /*  القواعد    */
    /* ------------------------------------------------------------------ */

    public function required(string $field, string $label): self
    {
        $raw = $this->input[$field] ?? null;

        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return $this->addError($field, $label . ' مطلوب.');
        }

        if (is_array($raw) && $raw === []) {
            return $this->addError($field, $label . ' مطلوب.');
        }

        return $this;
    }

    public function min(string $field, int $length, ?string $label = null, bool $multiline = false): self
    {
        $value = $multiline ? $this->text($field) : $this->string($field);
        $name = $label ?? $field;

        if ($value === '') {
            return $this;
        }

        if (mb_strlen($value, 'UTF-8') < $length) {
            return $this->addError($field, $name . ' يجب ألا يقل عن ' . $length . ' أحرف.');
        }

        return $this;
    }

    public function max(string $field, int $length, ?string $label = null, bool $multiline = false): self
    {
        $value = $multiline ? $this->text($field) : $this->string($field);
        $name = $label ?? $field;

        if (mb_strlen($value, 'UTF-8') > $length) {
            return $this->addError($field, $name . ' يجب ألا يتجاوز ' . $length . ' حرفاً.');
        }

        return $this;
    }

    public function email(string $field, ?string $label = null, bool $required = true): self
    {
        $value = strtolower($this->string($field, 190));
        $name = $label ?? 'البريد الإلكتروني';

        if ($value === '') {
            return $required ? $this->addError($field, $name . ' مطلوب.') : $this;
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            return $this->addError($field, 'صيغة البريد الإلكتروني غير صحيحة.');
        }

        return $this;
    }

    /**
     * هاتف سعودي/دولي: أرقام فقط مع + مسافات شرطات.
     * يقبل: 0501234567 / +966 50 123 4567 / 00966-501234567
     */
    public function phone(string $field, ?string $label = null, bool $required = true): self
    {
        $value = $this->string($field, 30);
        $name = $label ?? 'رقم الجوال';

        if ($value === '') {
            return $required ? $this->addError($field, $name . ' مطلوب.') : $this;
        }

        $digits = preg_replace('/[^0-9+]/', '', $value) ?? '';

        if (preg_match('/^\+?[0-9]{9,15}$/', $digits) !== 1) {
            return $this->addError($field, 'رقم الجوال غير صحيح. مثال: 050 123 4567');
        }

        return $this;
    }

    /**
     * @param int|null $min
     * @param int|null $max
     */
    public function range(string $field, ?int $min, ?int $max, string $label): self
    {
        $raw = $this->input[$field] ?? null;

        if ($raw === null || $raw === '') {
            return $this;
        }

        if (!is_numeric($raw)) {
            return $this->addError($field, $label . ' يجب أن يكون رقماً.');
        }

        $value = (int) $raw;

        if ($min !== null && $value < $min) {
            return $this->addError($field, $label . ' يجب ألا يقل عن ' . $min . '.');
        }

        if ($max !== null && $value > $max) {
            return $this->addError($field, $label . ' يجب ألا يتجاوز ' . $max . '.');
        }

        return $this;
    }

    /**
     * مبلغ مالي غير سالب.
     */
    public function money(string $field, string $label, float $max = 999999.99): self
    {
        $raw = $this->input[$field] ?? null;

        if ($raw === null || $raw === '') {
            return $this;
        }

        $value = filter_var($raw, FILTER_VALIDATE_FLOAT);

        if ($value === false || $value < 0 || $value > $max) {
            return $this->addError($field, $label . ' غير صحيح.');
        }

        return $this;
    }

    /**
     * تاريخ Y-m-d.
     *
     * @param string $min 'today' | 'tomorrow' | Y-m-d
     * @param string $max 'today' | Y-m-d
     */
    public function date(string $field, string $label, ?string $min = null, ?string $max = null): self
    {
        $value = $this->string($field, 10);

        if ($value === '') {
            return $this;
        }

        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            return $this->addError($field, $label . ' غير صحيح.');
        }

        if ($min !== null) {
            $limit = match ($min) {
                'today'     => new DateTimeImmutable('today'),
                'tomorrow'  => new DateTimeImmutable('tomorrow'),
                default     => DateTimeImmutable::createFromFormat('!Y-m-d', $min) ?: null,
            };

            if ($limit !== null && $parsed < $limit) {
                return $this->addError($field, $label . ' يجب أن يكون في المستقبل أو اليوم.');
            }
        }

        if ($max !== null) {
            $limit = match ($max) {
                'today' => new DateTimeImmutable('today'),
                default => DateTimeImmutable::createFromFormat('!Y-m-d', $max) ?: null,
            };

            if ($limit !== null && $parsed > $limit) {
                return $this->addError($field, $label . ' يجب ألا يكون بعد ' . $limit->format('Y-m-d') . '.');
            }
        }

        return $this;
    }

    /**
     * وقت H:i أو H:i:s.
     */
    public function time(string $field, string $label, ?string $min = null, ?string $max = null): self
    {
        $value = $this->string($field, 8);

        if ($value === '') {
            return $this;
        }

        $parsed = DateTimeImmutable::createFromFormat('!H:i', $value)
            ?: DateTimeImmutable::createFromFormat('!H:i:s', $value);

        if ($parsed === false) {
            return $this->addError($field, $label . ' غير صحيح.');
        }

        $normalized = $parsed->format('H:i');

        if ($min !== null && $normalized < substr($min, 0, 5)) {
            return $this->addError($field, $label . ' يجب أن يكون بعد ' . substr($min, 0, 5) . '.');
        }

        if ($max !== null && $normalized > substr($max, 0, 5)) {
            return $this->addError($field, $label . ' يجب أن يكون قبل ' . substr($max, 0, 5) . '.');
        }

        return $this;
    }

    /**
     * قيمة من قائمة مسموحة (_ENUM-like).
     *
     * @param array<int,string> $allowed
     */
    public function in(string $field, array $allowed, string $label, bool $required = false): self
    {
        $value = $this->string($field, 60);

        if ($value === '') {
            return $required ? $this->addError($field, $label . ' مطلوب.') : $this;
        }

        if (!in_array($value, $allowed, true)) {
            return $this->addError($field, $label . ' غير صحيح.');
        }

        return $this;
    }

    /**
     * عدد صحيح موجود فعلاً في قاعدة البيانات + حالته.
     */
    public function exists(string $field, string $table, string $label, string $extraSql = ''): self
    {
        $id = $this->int($field);

        if ($id <= 0) {
            return $this->addError($field, $label . ' غير موجود.');
        }

        if (!preg_match('/^[a-z_]+$/', $table)) {
            return $this->addError($field, $label . ' غير موجود.');
        }

        try {
            $sql = "SELECT COUNT(*) FROM `{$table}` WHERE id = :id" . ($extraSql !== '' ? ' AND ' . $extraSql : '');
            $statement = db()->prepare($sql);
            $statement->execute([':id' => $id]);

            if ((int) $statement->fetchColumn() === 0) {
                return $this->addError($field, $label . ' غير موجود.');
            }
        } catch (Throwable $exception) {
            log_exception($exception, 'validator_exists');
            return $this->addError($field, $label . ' غير موجود.');
        }

        return $this;
    }

    public function same(string $field, string $otherField, string $label): self
    {
        if ($this->string($field) !== $this->string($otherField)) {
            return $this->addError($field, $label . ' غير متطابقين.');
        }

        return $this;
    }

    public function slug(string $field, string $label, bool $required = true): self
    {
        $value = strtolower($this->string($field, 190));
        $value = preg_replace('/[^a-z0-9\-_]+/', '-', $value) ?? '';
        $value = trim(preg_replace('/-+/', '-', $value) ?? '', '-');

        if ($value === '') {
            return $required ? $this->addError($field, $label . ' مطلوب.') : $this;
        }

        $this->input[$field] = $value;

        return $this;
    }

    public function unique(string $field, string $table, string $label, ?int $ignoreId = null): self
    {
        $value = $this->string($field, 190);

        if ($value === '' || preg_match('/^[a-z_]+$/', $table) !== 1) {
            return $this;
        }

        try {
            $sql = "SELECT COUNT(*) FROM `{$table}` WHERE {$field} = :value";
            $params = [':value' => $value];

            if ($ignoreId !== null && $ignoreId > 0) {
                $sql .= ' AND id <> :id';
                $params[':id'] = $ignoreId;
            }

            $statement = db()->prepare($sql);
            $statement->execute($params);

            if ((int) $statement->fetchColumn() > 0) {
                return $this->addError($field, $label . ' مستخدم مسبقاً.');
            }
        } catch (Throwable $exception) {
            log_exception($exception, 'validator_unique');
        }

        return $this;
    }

    public function addError(string $field, string $message): self
    {
        if (!isset($this->errors[$field])) {
            $this->errors[$field] = $message;
        }

        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    public function passes(): bool
    {
        return $this->errors === [];
    }

    /** @return array<string,string> */
    public function errors(): array
    {
        return $this->errors;
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : reset($this->errors);
    }

    public function hasError(string $field): bool
    {
        return isset($this->errors[$field]);
    }
}
