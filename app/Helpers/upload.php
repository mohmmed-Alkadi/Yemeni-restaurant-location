<?php
/**
 * app/Helpers/upload.php
 * -----------------------------------------------------------------------------
 * رفع الصور بأمان.
 * -----------------------------------------------------------------------------
 * - Allowed MIME عبر finfo (نوع محتوى حقيقي، لا امتداد فقط)
 * - Allowed extensions (jpg/jpeg/png/webp)
 * - فحص محتوى الملف بصرياً بـ getimagesize()
 * - اسم عشوائي جديد (لا يُستخدم اسم المستخدم)
 * - تخزين خارج اسم تنفيذي PHP
 * - حد حجم مُسار من php.ini ومن الإعدادات
 */

declare(strict_types=1);

final class Uploader
{
    /** @var array<string,string> */
    private array $allowedMime;

    /** @var array<string,string> */
    private array $extensionFor = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    /** @var array<int,string> */
    private array $errors = [];

    private string $directory;

    private int $maxSize;

    /**
     * @param array<string,mixed> $config
     */
    public function __construct(array $config)
    {
        $this->allowedMime = [];
        foreach ($config['upload']['allowed_mime'] ?? [] as $mime) {
            $mime = strtolower(trim($mime));
            if (isset($this->extensionFor[$mime])) {
                $this->allowedMime[$mime] = $this->extensionFor[$mime];
            }
        }

        $this->directory = rtrim($config['upload']['directory'], '/\\');
        $this->maxSize = (int) ($config['upload']['max_size'] ?? 3145728);
    }

    /**
     * يرفع ملفاً واحداً.
     *
     * @param array|null $file  عنصر من $_FILES
     * @param string     $field اسم الحقل (لرسائل الخطأ)
     *
     * @return string|null المسار العمومي للملف أو null عند الفشل
     */
    public function uploadImage(?array $file, string $field = 'image'): ?string
    {
        if ($file === null || !isset($file['error'])) {
            return null;
        }

        $error = (int) $file['error'];

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error !== UPLOAD_ERR_OK) {
            $this->errors[$field] = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'حجم الصورة أكبر من المسموح.',
                UPLOAD_ERR_PARTIAL    => 'لم يكتمل رفع الصورة. حاول مجدداً.',
                UPLOAD_ERR_NO_TMP_DIR => 'خطأ في الخادم أثناء رفع الصورة.',
                UPLOAD_ERR_CANT_WRITE => 'تعذّرت كتابة الصورة على القرص.',
                default               => 'فشل رفع الصورة.',
            };
            return null;
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        $size    = (int) ($file['size'] ?? 0);

        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            $this->errors[$field] = 'ملف الرفع غير صالح.';
            return null;
        }

        /* 1) حد الحجم الخاص بنا */
        if ($size <= 0 || $size > $this->maxSize) {
            $this->errors[$field] = 'حجم الصورة يجب ألا يتجاوز '
                . round($this->maxSize / 1048576, 1) . ' ميجابايت.';
            return null;
        }

        /* 2) نوع المحتوى الحقيقي (finfo) — يتجاهل امتداد المستخدم */
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = strtolower((string) $finfo->file($tmpPath));

        if (!isset($this->allowedMime[$mime])) {
            $this->errors[$field] = 'نوع الملف غير مسموح. الأنواع المقبولة: JPG، PNG، WEBP';
            log_security('upload_rejected_mime', ['field' => $field, 'mime' => $mime]);
            return null;
        }

        /* 3) الصورة صالحة فعلياً */
        $imageInfo = @getimagesize($tmpPath);
        if ($imageInfo === false) {
            $this->errors[$field] = 'الملف ليس صورة صالحة.';
            return null;
        }

        [$width, $height] = $imageInfo;
        if ($width < 100 || $height < 100) {
            $this->errors[$field] = 'أبعاد الصورة صغيرة جداً (الحد الأدنى 100×100 بكسل).';
            return null;
        }

        if ($width > 6000 || $height > 6000) {
            $this->errors[$field] = 'أبعاد الصورة كبيرة جداً (الحد الأقصى 6000 بكسل).';
            return null;
        }

        /* 4) الامتداد يُشتق من نوع المحتوى، لا من اسم المستخدم */
        $extension = $this->allowedMime[$mime];

        /* 5) اسم عشوائي — لا علاقة له بالاسم الأصلي */
        $name = $this->randomName($extension);

        $this->ensureDirectory();

        $destination = $this->directory . DIRECTORY_SEPARATOR . $name;

        if (!@move_uploaded_file($tmpPath, $destination)) {
            $this->errors[$field] = 'تعذّر حفظ الصورة على الخادم.';
            log_line('upload', 'move_uploaded_file failed', [
                'field' => $field,
                'dest'  => basename($destination),
            ]);
            return null;
        }

        @chmod($destination, 0644);

        return 'assets/uploads/' . $name;
    }

    /**
     * حذف صورة مرفوعة سابقاً (داخل uploads فقط).
     */
    public function delete(?string $publicPath): bool
    {
        if ($publicPath === null || $publicPath === '') {
            return false;
        }

        $prefix = 'assets/uploads/';
        if (!str_starts_with($publicPath, $prefix)) {
            return false;
        }

        $name = basename($publicPath);
        $full = $this->directory . DIRECTORY_SEPARATOR . $name;

        $real = realpath($full);
        $realBase = realpath($this->directory);

        if ($real === false || $realBase === false || !str_starts_with($real, $realBase)) {
            return false;
        }

        if (preg_match('/^[a-f0-9]{32}\.(jpg|png|webp)$/', $name) !== 1) {
            return false;
        }

        return @unlink($real);
    }

    /**
     * اسم عشوائي 32 حرف hex + امتداد.
     */
    private function randomName(string $extension): string
    {
        return bin2hex(random_bytes(16)) . '.' . $extension;
    }

    /**
     * ينشئ مجلد الرفع ويضع ملف .htaccess حامي.
     */
    private function ensureDirectory(): void
    {
        if (!is_dir($this->directory)) {
            @mkdir($this->directory, 0755, true);
        }

        $guard = $this->directory . DIRECTORY_SEPARATOR . '.htaccess';
        if (!is_file($guard)) {
            @file_put_contents(
                $guard,
                "Options -Indexes -ExecCGI\n"
                . "<FilesMatch \"\\.(php|phtml|php3|php4|php5|php7|phar|cgi|pl|py|sh)$\">\n"
                . "    Require all denied\n"
                . "</FilesMatch>\n",
                LOCK_EX
            );
        }

        $webConfig = $this->directory . DIRECTORY_SEPARATOR . 'web.config';
        if (is_dir($this->directory) && !is_file($webConfig)) {
            @file_put_contents(
                $webConfig,
                "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<configuration>\n"
                . "  <system.webServer>\n    <security>\n"
                . "      <requestFiltering>\n        <fileExtensions>\n"
                . "          <add fileExtension=\".php\" allowed=\"false\" />\n"
                . "          <add fileExtension=\".phtml\" allowed=\"false\" />\n"
                . "        </fileExtensions>\n      </requestFiltering>\n"
                . "      <handlers accessPolicy=\"Read\" />\n"
                . "    </security>\n  </system.webServer>\n</configuration>\n",
                LOCK_EX
            );
        }
    }

    /** @return array<int,string> */
    public function errors(): array
    {
        return array_values($this->errors);
    }

    public function firstError(): ?string
    {
        return $this->errors === [] ? null : reset($this->errors);
    }

    public function hasError(): bool
    {
        return $this->errors !== [];
    }
}
