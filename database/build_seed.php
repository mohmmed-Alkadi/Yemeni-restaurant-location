<?php
/**
 * database/build_seed.php
 * -----------------------------------------------------------------------------
 * مولّد seed.sql — PHP 8.2 + PDO.
 * -----------------------------------------------------------------------------
 * التشغيل (من مجلد المشروع):
 *     php database/build_seed.php
 *
 * يقرأ المنتجات من assets/js/main.js (MOCK_PRODUCTS) عبر مُحلّل خاص، ثم:
 *   1) ينظّف جداول المحتوى.
 *   2) يعبّئها (تصنيفات، منتجات، خيارات، عروض، معرض، إعدادات، مدير).
 *   3) يصدّر المحتوى إلى database/seed.sql.
 *
 * كلمات المرور تُولّد بـ password_hash() ولا تُكتب يدوياً.
 * -----------------------------------------------------------------------------
 */

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

const OUT_FILE = __DIR__ . '/seed.sql';

/* =============================================================================
 *  1) مُحلّل كائنات JavaScript (بدون eval)
 * ========================================================================== */

/**
 * مُحلّل小型 يدعم: كائنات، مصفوفات، نصوص مفردة/مزدوجة، أرقام، true/false/null،
 * مفاتيح بدون علامات اقتباس، تعليقات // و /* *\/ ، و trailing commas.
 */
final class JsObjectReader
{
    private string $src;
    private int $len;
    private int $pos = 0;

    public function __construct(string $src)
    {
        $this->src = $src;
        $this->len  = strlen($src);
    }

    public function parse(): mixed
    {
        $this->skipTrivia();

        return $this->parseValue();
    }

    /**
     * يستخرج نص كائن Balanced من موضع بداية '{'.
     *
     * يجرّب كل مواضع الـ anchor بالترتيب حتى ينجح أول تطابق صحيح — 파일
     * قد يذكر الاسم في تعليق قبل التصريح الفعلي.
     */
    public static function extractLiteral(string $source, string $anchor, string $open = '{'): string
    {
        $offset = 0;
        $errors = [];

        while (($anchorPos = strpos($source, $anchor, $offset)) !== false) {
            try {
                return self::extractFrom($source, $anchorPos, $anchor, $open);
            } catch (RuntimeException $exception) {
                $errors[] = $exception->getMessage();
                $offset = $anchorPos + strlen($anchor);
            }
        }

        throw new RuntimeException(
            'تعذّر استخراج ' . $open . ' بعد "' . $anchor . '"'
            . ($errors === [] ? '' : ' — ' . implode(' | ', $errors))
        );
    }

    private static function extractFrom(
        string $source,
        int $anchorPos,
        string $anchor,
        string $open
    ): string {
        $start = strpos($source, $open, $anchorPos);

        if ($start === false) {
            throw new RuntimeException('لا ' . $open . ' بعد "' . $anchor . '"');
        }

        $depth = 0;
        $quote = null;
        $len   = strlen($source);

        for ($i = $start; $i < $len; $i++) {
            $ch = $source[$i];

            if ($quote !== null) {
                if ($ch === '\\') {
                    $i++;
                    continue;
                }

                if ($ch === $quote) {
                    $quote = null;
                }

                continue;
            }

            if ($ch === '"' || $ch === "'") {
                $quote = $ch;
                continue;
            }

            if ($ch === '/' && ($source[$i + 1] ?? '') === '/') {
                $newline = strpos($source, "\n", $i);
                $i = $newline === false ? $len : $newline;
                continue;
            }

            if ($ch === '/' && ($source[$i + 1] ?? '') === '*') {
                $close = strpos($source, '*/', $i + 2);
                $i = $close === false ? $len : $close + 1;
                continue;
            }

            if ($ch === '{') {
                $depth++;
            } elseif ($ch === '}') {
                $depth--;

                if ($depth === 0) {
                    return substr($source, $start, $i - $start + 1);
                }
            }
        }

        throw new RuntimeException('كائن JS غير مكتمل بعد "' . $anchor . '"');
    }

    private function skipTrivia(): void
    {
        while ($this->pos < $this->len) {
            $ch = $this->src[$this->pos];

            if ($ch === ' ' || $ch === "\t" || $ch === "\n" || $ch === "\r") {
                $this->pos++;
                continue;
            }

            if ($ch === '/' && ($this->src[$this->pos + 1] ?? '') === '/') {
                $newline = strpos($this->src, "\n", $this->pos);
                $this->pos = $newline === false ? $this->len : $newline + 1;
                continue;
            }

            if ($ch === '/' && ($this->src[$this->pos + 1] ?? '') === '*') {
                $close = strpos($this->src, '*/', $this->pos + 2);
                $this->pos = $close === false ? $this->len : $close + 2;
                continue;
            }

            return;
        }
    }

    private function parseValue(): mixed
    {
        $this->skipTrivia();

        $ch = $this->src[$this->pos] ?? '';

        return match ($ch) {
            '{'       => $this->parseObject(),
            '['       => $this->parseArray(),
            '"', "'"  => $this->parseString(),
            default   => $this->parseScalar(),
        };
    }

    /** @return array<string,mixed> */
    private function parseObject(): array
    {
        $result = [];
        $this->pos++; /* { */

        while (true) {
            $this->skipTrivia();

            $ch = $this->src[$this->pos] ?? '';

            if ($ch === '') {
                throw new RuntimeException('كائن JS غير مغلق');
            }

            if ($ch === '}') {
                $this->pos++;
                break;
            }

            $key = $this->parseKey();

            $this->skipTrivia();

            if (($this->src[$this->pos] ?? '') !== ':') {
                throw new RuntimeException('مفتاح بلا ":" عند ' . $this->pos . ' — ' . $key);
            }

            $this->pos++;
            $result[$key] = $this->parseValue();

            $this->skipTrivia();

            $next = $this->src[$this->pos] ?? '';

            if ($next === ',') {
                $this->pos++;
                continue;
            }

            if ($next === '}') {
                $this->pos++;
                break;
            }

            throw new RuntimeException('فاصل غير متوقع "' . $next . '" عند ' . $this->pos);
        }

        return $result;
    }

    /** @return array<int,mixed> */
    private function parseArray(): array
    {
        $result = [];
        $this->pos++; /* [ */

        while (true) {
            $this->skipTrivia();

            $ch = $this->src[$this->pos] ?? '';

            if ($ch === '') {
                throw new RuntimeException('مصفوفة JS غير مغلقة');
            }

            if ($ch === ']') {
                $this->pos++;
                break;
            }

            $result[] = $this->parseValue();

            $this->skipTrivia();

            $next = $this->src[$this->pos] ?? '';

            if ($next === ',') {
                $this->pos++;
                continue;
            }

            if ($next === ']') {
                $this->pos++;
                break;
            }

            throw new RuntimeException('فاصل غير متوقع "' . $next . '" عند ' . $this->pos);
        }

        return $result;
    }

    private function parseKey(): string
    {
        $ch = $this->src[$this->pos] ?? '';

        if ($ch === '"' || $ch === "'") {
            return $this->parseString();
        }

        $start = $this->pos;

        while ($this->pos < $this->len) {
            $c = $this->src[$this->pos];

            if (preg_match('/[A-Za-z0-9_$]/', $c) !== 1) {
                break;
            }

            $this->pos++;
        }

        if ($start === $this->pos) {
            throw new RuntimeException('مفتاح فارغ عند ' . $this->pos);
        }

        return substr($this->src, $start, $this->pos - $start);
    }

    private function parseString(): string
    {
        $quote = $this->src[$this->pos];
        $this->pos++;
        $out = '';

        while ($this->pos < $this->len) {
            $ch = $this->src[$this->pos];

            if ($ch === '\\') {
                $next = $this->src[$this->pos + 1] ?? '';

                $out .= match ($next) {
                    'n'  => "\n",
                    't'  => "\t",
                    'r'  => "\r",
                    '0'  => "\0",
                    'u'  => $this->parseUnicodeEscape(),
                    default => $next,
                };

                $this->pos += 2;
                continue;
            }

            if ($ch === $quote) {
                $this->pos++;
                return $out;
            }

            $out .= $ch;
            $this->pos++;
        }

        throw new RuntimeException('نص JS غير مغلق');
    }

    private function parseUnicodeEscape(): string
    {
        $hex = substr($this->src, $this->pos + 2, 4);

        if (preg_match('/^[0-9a-fA-F]{4}$/', $hex) !== 1) {
            $this->pos += 2;
            return '';
        }

        $this->pos += 6;

        return mb_chr((int) hexdec($hex), 'UTF-8') ?: '';
    }

    private function parseScalar(): mixed
    {
        $start = $this->pos;

        while ($this->pos < $this->len) {
            $c = $this->src[$this->pos];

            if ($c === ',' || $c === '}' || $c === ']' || $c === ':'
                || $c === ' ' || $c === "\n" || $c === "\t" || $c === "\r") {
                break;
            }

            $this->pos++;
        }

        $token = trim(substr($this->src, $start, $this->pos - $start));

        return match (strtolower($token)) {
            'true'  => true,
            'false' => false,
            'null'  => null,
            default => is_numeric($token) ? $token + 0 : $token,
        };
    }
}

$js = (string) file_get_contents(BASE_PATH . '/assets/js/main.js');
$literal = JsObjectReader::extractLiteral($js, 'const MOCK_PRODUCTS');

/** @var array<string,array<string,mixed>> $products */
$products = (new JsObjectReader($literal))->parse();

if ($products === []) {
    fwrite(STDERR, "FAIL: فشل تحليل MOCK_PRODUCTS\n");
    exit(1);
}

$offersMock = [];
$dishesMock = [];

foreach ($products as $key => $product) {
    $slug = (string) ($product['id'] ?? $key);

    if (($product['category'] ?? '') === 'offers') {
        $offersMock[$slug] = $product;
        continue;
    }

    $dishesMock[$slug] = $product;
}

echo 'Parsed: ' . count($products) . ' entries '
    . '(' . count($dishesMock) . ' dishes + ' . count($offersMock) . " offers)\n";

/* =============================================================================
 *  2) التصنيفات
 * ========================================================================== */

$categories = [
    ['slug' => 'mandi',       'name' => 'المندي',          'desc' => 'مندي على الطريقة اليمنية الأصيلة، يُطهى ببطء على الحطب.', 'sort' => 10],
    ['slug' => 'madhbi',      'name' => 'المظبي',          'desc' => 'مظبي يُدفن في الأرض حتى ينضج بعمق ونكهة لا تُنسى.',   'sort' => 20],
    ['slug' => 'madoon',      'name' => 'المدفون',         'desc' => 'أطباق مدفونة في الحفرة بالطريقة التقليدية.',        'sort' => 30],
    ['slug' => 'fahsa',       'name' => 'الفحسة',          'desc' => 'فحسة يمنية بمكونات طازجة ومكونات مجففة.',           'sort' => 40],
    ['slug' => 'saltah',      'name' => 'السلتة',          'desc' => 'سلتة يمنية بطعم لا يُقاوم، تُقدَّم ساخنة.',          'sort' => 50],
    ['slug' => 'shafot',      'name' => 'الشفوت',          'desc' => 'شفوت على الطريقة اليمنية التقليدية.',                'sort' => 60],
    ['slug' => 'maassob',     'name' => 'المعصوب',         'desc' => 'معصوب يمني أصيل مع صوص السمك والبهارات.',          'sort' => 70],
    ['slug' => 'meats',       'name' => 'اللحوم',          'desc' => 'لحوم مشوية ومطبوخة بطرق يمنية متنوعة.',            'sort' => 80],
    ['slug' => 'chicken',     'name' => 'الدجاج',          'desc' => 'دجاج مشوي ومقرمش على مشاوي الفحم.',                'sort' => 90],
    ['slug' => 'fish',        'name' => 'الأسماك',         'desc' => 'سمك وجبري طازج بأسلوب الساحل اليمني.',              'sort' => 100],
    ['slug' => 'traditional', 'name' => 'الأكلات الشعبية', 'desc' => 'أكلات يمنية شعبية تُروى من جيل إلى جيل.',            'sort' => 110],
    ['slug' => 'breakfast',   'name' => 'الفطور',          'desc' => 'بداية يوم يمنية دافئة بنكهة الأصالة.',              'sort' => 120],
    ['slug' => 'appetizers',  'name' => 'المقبلات',        'desc' => 'بدايات شهية تفتح الشهية.',                          'sort' => 130],
    ['slug' => 'salads',      'name' => 'السلطات',         'desc' => 'سلطات طازجة تُحضّر يومياً.',                       'sort' => 140],
    ['slug' => 'drinks',      'name' => 'المشروبات',       'desc' => 'قهوة يمنية ومشروبات طازجة منوعة.',                 'sort' => 150],
    ['slug' => 'desserts',    'name' => 'الحلويات',        'desc' => 'حلويات شهية تُختم بها الوجبة.',                     'sort' => 160],
];

/* قسم "الأطباق الرئيسية" في index.html و menu.html ليس تصنيفاً بل
   واجهة للاختيارات المميزة، ويمثَّل في قاعدة البيانات بـ is_featured = 1. */

$categoryOf = [
    /* مندي */
    'madi-meat'    => 'mandi',
    'madi-chicken' => 'mandi',
    'madi-lamb'    => 'mandi',
    /* مظبي */
    'madhbi-meat'    => 'madhbi',
    'madhbi-chicken' => 'madhbi',
    'madhbi-fish'    => 'madhbi',
    /* مدفون */
    'madoon-meat'    => 'madoon',
    'madoon-chicken' => 'madoon',
    /* فحسة */
    'fahsa-meat'    => 'fahsa',
    'fahsa-chicken' => 'fahsa',
    /* سلتة */
    'saltah-meat'    => 'saltah',
    'saltah-chicken' => 'saltah',
    /* شفوت */
    'shafot-meat'    => 'shafot',
    'shafot-chicken' => 'shafot',
    /* معصوب */
    'maassob-meat'    => 'maassob',
    'maassob-chicken' => 'maassob',
    /* لحوم */
    'kebab-yemeni'   => 'meats',
    'grilled-meat'   => 'meats',
    'fatteh-meat'    => 'meats',
    /* دجاج */
    'chicken-wings'    => 'chicken',
    'chicken-charcoal' => 'chicken',
    'crispy-chicken'   => 'chicken',
    'matbaj-chicken'   => 'chicken',
    /* أسماك */
    'fish-lemon'   => 'fish',
    'grilled-fish' => 'fish',
    'srimp'        => 'fish',
    /* أكلات شعبية */
    'traditional-platter' => 'traditional',
    'lentil-soup'         => 'traditional',
    /* فطور */
    'breakfast-thawr' => 'breakfast',
    'eggs-spiced'     => 'breakfast',
    'eggs-tahini'     => 'breakfast',
    /* مقشّات */
    'hummus'       => 'appetizers',
    'french-fries' => 'appetizers',
    'dates-walnut' => 'appetizers',
    /* سلطات */
    'yemeni-salad' => 'salads',
    'arabic-salad' => 'salads',
    'fattoush'     => 'salads',
    /* مشروبات */
    'yemeni-coffee' => 'drinks',
    'tea-milk'      => 'drinks',
    'mango-juice'   => 'drinks',
    'yogurt'        => 'drinks',
    /* حلويات */
    'kunafa'       => 'desserts',
    'zalabiya'     => 'desserts',
    'fatteh-dates' => 'desserts',
    'arseeya'      => 'desserts',
];
$featured = ['madi-meat', 'madhbi-chicken', 'shafot-chicken', 'fahsa-meat', 'saltah-meat'];

$prepByCategory = [
    'mandi' => 45, 'madhbi' => 50, 'madoon' => 55, 'fahsa' => 25,
    'saltah' => 30, 'shafot' => 35, 'maassob' => 20, 'meats' => 35,
    'chicken' => 25, 'fish' => 30, 'traditional' => 40, 'breakfast' => 20,
    'appetizers' => 15, 'salads' => 10, 'drinks' => 5, 'desserts' => 15,
];

/* =============================================================================
 *  3) التنظيف والتعبئة
 * ========================================================================== */

$pdo = db();

/* نقّح جداول المحتوى (الترتيب يحترم المفاتيح الأجنبية) */
foreach ([
    'order_items', 'orders', 'product_options', 'reviews', 'reservations',
    'contact_messages', 'products', 'offers', 'categories', 'gallery',
    'customers', 'settings', 'activity_log',
] as $table) {
    $pdo->exec('DELETE FROM `' . $table . '`');
}

echo "Content tables cleared.\n";

/* --- التصنيفات --- */
$insertCategory = $pdo->prepare(
    "INSERT INTO categories (name, slug, description, image, sort_order, status)
     VALUES (:name, :slug, :description, NULL, :sort_order, 'active')"
);

$categoryIds = [];

foreach ($categories as $category) {
    $insertCategory->execute([
        ':name'        => $category['name'],
        ':slug'        => $category['slug'],
        ':description' => $category['desc'],
        ':sort_order'  => $category['sort'],
    ]);

    $categoryIds[$category['slug']] = (int) $pdo->lastInsertId();
}

echo 'Categories: ' . count($categoryIds) . "\n";

/* --- المنتجات --- */
$insertProduct = $pdo->prepare(
    "INSERT INTO products
        (category_id, name, slug, short_description, description, price, sale_price,
         sku, image, preparation_time, is_featured, is_available, is_spicy, calories,
         track_stock, stock_qty, sort_order, status)
     VALUES
        (:category_id, :name, :slug, :short_description, :description, :price, NULL,
         :sku, :image, :preparation_time, :is_featured, :is_available, :is_spicy, NULL,
         0, NULL, :sort_order, 'active')"
);

$productIds = [];
$sortOrder  = 0;
$missingMap = [];

foreach ($dishesMock as $slug => $product) {
    if (!isset($categoryOf[$slug])) {
        $missingMap[] = $slug;
        continue;
    }

    $ingredients = $product['ingredients'] ?? [];
    $ingredients = is_array($ingredients) ? $ingredients : [];

    $description = trim((string) ($product['longDescription'] ?? ''));

    if ($ingredients !== []) {
        $description .= "\n\nالمكونات:\n- " . implode("\n- ", array_map(
            static fn (mixed $item): string => (string) $item,
            $ingredients
        ));
    }

    $short = trim((string) ($product['shortDescription'] ?? ''));

    if ($short === '') {
        $short = mb_substr($description, 0, 120, 'UTF-8');
    }

    $category = $categoryOf[$slug];

    $insertProduct->execute([
        ':category_id'       => $categoryIds[$category],
        ':name'              => (string) $product['name'],
        ':slug'              => $slug,
        ':short_description' => mb_substr($short, 0, 255, 'UTF-8'),
        ':description'       => $description,
        ':price'             => round((float) $product['price'], 2),
        ':sku'               => strtoupper($slug),
        ':image'             => (string) $product['image'],
        ':preparation_time'  => $prepByCategory[$category] ?? 25,
        ':is_featured'       => in_array($slug, $featured, true) ? 1 : 0,
        ':is_available'      => ($product['status'] ?? 'available') === 'available' ? 1 : 0,
        ':is_spicy'          => in_array($slug, ['kebab-yemeni', 'matbaj-chicken', 'srimp'], true) ? 1 : 0,
        ':sort_order'        => $sortOrder += 10,
    ]);

    $productIds[$slug] = (int) $pdo->lastInsertId();
}

echo 'Products: ' . count($productIds) . "\n";

if ($missingMap !== []) {
    echo '  [تحذير] بدون تصنيف: ' . implode(', ', $missingMap) . "\n";
}

/* --- خيارات المنتجات --- */
$insertOption = $pdo->prepare(
    "INSERT INTO product_options
        (product_id, name, option_type, price, is_default, max_select, sort_order, status)
     VALUES
        (:product_id, :name, :option_type, :price, :is_default, :max_select, :sort_order, 'active')"
);

$optionsCount = 0;

/* أحجام الأطباق الرئيسية: max_select = 1 يمنع اختيار حجمين معاً على الخادم.
   عمود price في product_options يخزن زيادة على السعر الأساسي (وليس السعر النهائي):
   regular 1×  -> زيادة 0
   large   1.5× -> زيادة base × 0.5
   family  2×   -> زيادة base × 1.0
   وهذا مطابق تماماً لـ SIZE_MULTIPLIERS في assets/js/main.js
   (regular: 1, large: 1.5, family: 2). */
$sizeCategories = ['mandi', 'madhbi', 'madoon', 'fahsa', 'saltah', 'shafot', 'maassob'];

/* معامل كل حجم كما هو في main.js */
$sizeMultipliers = [
    1 => ['name' => 'حجم عادي',  'multiplier' => 1.0],
    2 => ['name' => 'حجم كبير',  'multiplier' => 1.5],
    3 => ['name' => 'حجم عائلي', 'multiplier' => 2.0],
];

foreach ($productIds as $slug => $id) {
    if (!in_array($categoryOf[$slug], $sizeCategories, true)) {
        continue;
    }

    $base = (float) $dishesMock[$slug]['price'];

    foreach ($sizeMultipliers as $sortOrder => $size) {
        $surcharge = round($base * ($size['multiplier'] - 1.0), 2);

        $insertOption->execute([
            ':product_id' => $id,
            ':name'       => $size['name'],
            ':option_type' => 'size',
            ':price'      => $surcharge,
            ':is_default' => $sortOrder === 1 ? 1 : 0,
            ':max_select' => 1,
            ':sort_order' => $sortOrder,
        ]);

        $optionsCount++;
    }
}

/* الإضافات — نفس EXTRA_PRICES في main.js.
   max_select هنا = أقصى عدد إضافات يمكن اختيارها معاً لنفس المنتج،
   فمجموعة الإضافات تسمح باختيار متعدد (بخلاف مجموعة الحجم). */
$extras = [
    'أرز إضافي'   => 1500,
    'سلطة إضافية' => 1000,
    'صوص إضافي'   => 500,
    'قهوة إضافية' => 800,
];

$extrasLimit = count($extras);
$extraCategories = ['mandi', 'madhbi', 'madoon', 'fahsa', 'saltah', 'shafot', 'maassob', 'meats'];

foreach ($productIds as $slug => $id) {
    if (!in_array($categoryOf[$slug], $extraCategories, true)) {
        continue;
    }

    $order = 10;

    foreach ($extras as $label => $price) {
        $insertOption->execute([
            ':product_id'  => $id,
            ':name'        => $label,
            ':option_type' => 'extra',
            ':price'       => (float) $price,
            ':is_default'  => 0,
            ':max_select'  => $extrasLimit,
            ':sort_order'  => $order++,
        ]);

        $optionsCount++;
    }
}

echo "Options: $optionsCount\n";

/* --- العروض --- */
$offerItems = [
    'offer-family' => ['مندي لحم', 'أرز بسمتي', 'سلطة عربية', 'قهوة يمنية أو عصير'],
    'offer-group'  => ['مندي ضأن', 'أرز بسمتي', 'مقبلات وسلطات', 'قهوة يمنية'],
    'offer-lunch'  => ['مظبي دجاج', 'سلطة يمنية', 'شوربة عدس', 'تمر وجوز'],
];

/* السعر النهائي موجود في MOCK_PRODUCTS؛ السعر قبل الخصم مُشتق بأرقام مستقيمة */
$offerOriginal = [
    'offer-family' => 16000,
    'offer-group'  => 22000,
    'offer-lunch'  => 8000,
];

$insertOffer = $pdo->prepare(
    "INSERT INTO offers
        (title, slug, description, image, price, original_price,
         discount_type, discount_value, start_date, end_date, product_id, status)
     VALUES
        (:title, :slug, :description, :image, :price, :original_price,
         'fixed', :discount_value, :start_date, :end_date, NULL, 'active')"
);

$endDate = date('Y-m-d', strtotime('+30 days'));

foreach ($offerItems as $slug => $items) {
    $product = $offersMock[$slug] ?? null;

    if ($product === null) {
        echo '  [تحذير] عرض مفقود من MOCK_PRODUCTS: ' . $slug . "\n";
        continue;
    }

    $price    = (float) $product['price'];
    $original = (float) ($offerOriginal[$slug] ?? 0);

    if ($original <= $price) {
        $original = 0.0;
    }

    $description = trim((string) ($product['longDescription'] ?? ''))
        . "\n\nيشمل العرض:\n- " . implode("\n- ", $items);

    $insertOffer->execute([
        ':title'          => (string) $product['name'],
        ':slug'           => $slug,
        ':description'    => $description,
        ':image'          => (string) $product['image'],
        ':price'          => round($price, 2),
        ':original_price' => $original > 0 ? $original : null,
        ':discount_value' => $original > 0 ? round($original - $price, 2) : 0.00,
        ':start_date'     => date('Y-m-d'),
        ':end_date'       => $endDate,
    ]);
}

echo 'Offers: ' . count($offerItems) . "\n";

/* --- المعرض --- */
$gallery = [
    ['gallery-seating',  'الجلسات الداخلية المكيّفة', 'الجلسات الداخلية المكيّفة مع طاولات مريحة.', 10],
    ['gallery-front',   'واجهة المطعم من الخارج',   'واجهة المطعم من الخارج في المساء.',           20],
    ['gallery-kitchen', 'مطبخ المطعم أثناء التحضير', 'مطبخ المطعم أثناء تحضير الأطباق.',             30],
    ['gallery-dishes',  'أطباقنا على الطاولة',       'أطباقنا على الطاولة بعد التقديم.',             40],
];

$insertGallery = $pdo->prepare(
    "INSERT INTO gallery (title, image, description, sort_order, status)
     VALUES (:title, :image, :description, :sort_order, 'active')"
);

foreach ($gallery as $item) {
    $insertGallery->execute([
        ':title'       => $item[1],
        ':image'       => 'assets/images/' . $item[0] . '.webp',
        ':description' => $item[2],
        ':sort_order'  => $item[3],
    ]);
}

echo 'Gallery: ' . count($gallery) . "\n";

/* --- الإعدادات --- */
$settings = [
    ['key' => 'restaurant_name', 'value' => 'مطعم اليمن الأصيل',                  'group' => 'general',      'label' => 'اسم المطعم',            'type' => 'text'],
    ['key' => 'tagline',         'value' => 'مطبخ يمني أصيل — مندي ومظبي وفحسة', 'group' => 'general',      'label' => 'الشعار',                'type' => 'text'],
    ['key' => 'currency_label',  'value' => 'ر.س',                          'group' => 'general',      'label' => 'رمز العملة',            'type' => 'text'],
    ['key' => 'phone',           'value' => '+966501234567',                      'group' => 'contact',      'label' => 'رقم الهاتف',            'type' => 'text'],
    ['key' => 'whatsapp',        'value' => '966501234567',                       'group' => 'contact',      'label' => 'رقم واتساب',            'type' => 'text'],
    ['key' => 'whatsapp_url',    'value' => 'https://wa.me/966501234567',         'group' => 'contact',      'label' => 'رابط واتساب',           'type' => 'url'],
    ['key' => 'email',           'value' => 'info@almonyemen.com',                'group' => 'contact',      'label' => 'البريد الإلكتروني',     'type' => 'email'],
    ['key' => 'address',         'value' => 'العلا، المملكة العربية السعودية',    'group' => 'contact',      'label' => 'العنوان',               'type' => 'text'],
    ['key' => 'working_hours',   'value' => 'السبت - الخميس: 12:00 م - 11:00 م',  'group' => 'contact',      'label' => 'ساعات العمل',           'type' => 'text'],

    ['key' => 'delivery_fee',    'value' => '5',    'group' => 'orders', 'label' => 'رسوم التوصيل',              'type' => 'number'],
    ['key' => 'free_delivery_over', 'value' => '150', 'group' => 'orders', 'label' => 'توصيل مجاني فوق',           'type' => 'number'],
    ['key' => 'min_order',       'value' => '30',   'group' => 'orders', 'label' => 'الحد الأدنى للطلب',         'type' => 'number'],
    ['key' => 'tax_rate',        'value' => '0',      'group' => 'orders', 'label' => 'نسبة الضريبة %',            'type' => 'number'],
    ['key' => 'coupon_code',     'value' => '',       'group' => 'orders', 'label' => 'كود الخصم',                 'type' => 'text'],
    ['key' => 'coupon_percent',  'value' => '0',      'group' => 'orders', 'label' => 'نسبة الخصم %',              'type' => 'number'],

    ['key' => 'reservation_max_guests', 'value' => '20', 'group' => 'reservations', 'label' => 'أقصى عدد ضيوف', 'type' => 'number'],
    ['key' => 'reservation_min_hours',  'value' => '2',  'group' => 'reservations', 'label' => 'أقل مهلة قبل الحجز (ساعات)', 'type' => 'number'],
    ['key' => 'reservation_slots', 'value' => '12:00,13:00,14:00,19:00,20:00,21:00', 'group' => 'reservations', 'label' => 'أوقات الحجز', 'type' => 'text'],

    ['key' => 'hero_countdown_end', 'value' => date('Y-m-d', strtotime('+7 days')) . ' 23:59:59', 'group' => 'general', 'label' => 'نهاية عدّاد الصفحة الرئيسية', 'type' => 'text'],

    ['key' => 'instagram_url', 'value' => 'https://instagram.com/', 'group' => 'social', 'label' => 'إنستغرام', 'type' => 'url'],
    ['key' => 'facebook_url',  'value' => 'https://facebook.com/',  'group' => 'social', 'label' => 'فيسبوك',   'type' => 'url'],
    ['key' => 'twitter_url',   'value' => 'https://twitter.com/',   'group' => 'social', 'label' => 'تويتر',    'type' => 'url'],
    ['key' => 'tiktok_url',    'value' => 'https://tiktok.com/',    'group' => 'social', 'label' => 'تيك توك',  'type' => 'url'],
];

$insertSetting = $pdo->prepare(
    'INSERT INTO settings (setting_key, setting_value, setting_group, label, input_type, is_public)
     VALUES (:k, :v, :g, :l, :t, 1)'
);

foreach ($settings as $setting) {
    $insertSetting->execute([
        ':k' => $setting['key'],
        ':v' => $setting['value'],
        ':g' => $setting['group'],
        ':l' => $setting['label'],
        ':t' => $setting['type'],
    ]);
}

echo 'Settings: ' . count($settings) . "\n";

/* --- مستخدم المدير ---
 * لا تُحفظ أي بيانات اعتماد داخل المستودع.
 * عيّن SEED_ADMIN_EMAIL و SEED_ADMIN_PASSWORD في البيئة قبل التشغيل.
 */
$adminEmail    = trim((string) getenv('SEED_ADMIN_EMAIL'));
$adminPassword = (string) getenv('SEED_ADMIN_PASSWORD');

if ($adminEmail === '' || $adminPassword === '') {
    echo "Admin user skipped: set SEED_ADMIN_EMAIL and SEED_ADMIN_PASSWORD to create it.\n";
} else {
    $exists = $pdo->prepare('SELECT id FROM users WHERE email = :e');
    $exists->execute([':e' => $adminEmail]);

    if ($exists->fetchColumn() === false) {
        $insertUser = $pdo->prepare(
            "INSERT INTO users (name, email, password, role, status)
             VALUES (:n, :e, :h, 'super_admin', 'active')"
        );

        $insertUser->execute([
            ':n' => 'مدير النظام',
            ':e' => $adminEmail,
            ':h' => password_hash($adminPassword, PASSWORD_DEFAULT),
        ]);

        echo "Admin user created: $adminEmail\n";
    } else {
        echo "Admin user exists: $adminEmail\n";
    }
}

/* =============================================================================
 *  4) تصدير seed.sql
 * ========================================================================== */

function export_sql(PDO $pdo, string $table, array $skipColumns = []): string
{
    $rows = $pdo->query('SELECT * FROM `' . $table . '`')->fetchAll();

    if ($rows === []) {
        return '';
    }

    $lines = [];

    foreach ($rows as $row) {
        $columns = array_values(array_diff(array_keys($row), $skipColumns));
        $values  = [];

        foreach ($columns as $column) {
            $value = $row[$column];

            if ($value === null) {
                $values[] = 'NULL';
            } elseif (is_int($value) || is_float($value)) {
                $values[] = (string) $value;
            } else {
                $values[] = $pdo->quote((string) $value);
            }
        }

        $lines[] = 'INSERT INTO `' . $table . '` (`' . implode('`, `', $columns) . '`)' . "\n"
            . 'VALUES (' . implode(', ', $values) . ');';
    }

    return implode("\n", $lines) . "\n";
}

/**
 * تصدير users بشكل آمن للتكرار: لا يمسّ المستخدمين الموجودين،
 * ولا يدرج صفاً جديداً إلا إذا كان البريد غير مستخدم.
 */
function export_users_guarded(PDO $pdo): string
{
    $rows = $pdo->query('SELECT * FROM `users`')->fetchAll();

    if ($rows === []) {
        return '';
    }

    $lines = [];

    foreach ($rows as $row) {
        unset($row['id'], $row['last_login_at']);

        $columns = array_keys($row);
        $values  = [];

        foreach ($columns as $column) {
            $value = $row[$column];

            if ($value === null) {
                $values[] = 'NULL';
            } elseif (is_int($value) || is_float($value)) {
                $values[] = (string) $value;
            } else {
                $values[] = $pdo->quote((string) $value);
            }
        }

        $email = $pdo->quote((string) $row['email']);

        $lines[] = 'INSERT INTO `users` (`' . implode('`, `', $columns) . '`)' . "\n"
            . 'SELECT ' . implode(', ', $values) . "\n"
            . ' WHERE NOT EXISTS (SELECT 1 FROM `users` WHERE `email` = ' . $email . ');';
    }

    return implode("\n", $lines) . "\n";
}

/** جداول المحتوى التي يُفرَّغ contents قبل كل استيراد (يحترم المفاتيح الأجنبية). */
$contentTables = [
    'order_items', 'orders', 'product_options', 'reviews', 'reservations',
    'contact_messages', 'products', 'offers', 'categories', 'gallery',
    'customers', 'settings',
];

$truncateLines = '';

foreach ($contentTables as $table) {
    $truncateLines .= 'DELETE FROM `' . $table . '`;' . "\n";
}

$databaseName = (string) app_config('database.database', 'restaurant_db');

$header = <<<SQL
-- =============================================================================
--  database/seed.sql
--  مطعم اليمن الأصيل — بيانات البداية
--  MySQL 8+ / MariaDB 10.4+  |  utf8mb4 / utf8mb4_unicode_ci
-- =============================================================================
--
--  الاستيراد (حدّد القاعدة بنفسك — لا يحتوي الملف على USE):
--      mysql -u USER -p {$databaseName} < database/seed.sql
--      mariadb -u USER -p {$databaseName} < database/seed.sql
--
--  مولَّد بواسطة: php database/build_seed.php
--  الأسعار بالريال اليمني بدون فاصلة عشرية.
--
--  حساب المدير: يُنشأ عبر build_seed.php بعد ضبط
--  SEED_ADMIN_EMAIL و SEED_ADMIN_PASSWORD في البيئة.
--
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

SQL;

$header = str_replace('{$databaseName}', $databaseName, $header);

$body = 'SET FOREIGN_KEY_CHECKS = 0;' . "\n\n"
    . '-- تصفير جداول المحتوى: يجعل الاستيراد قابلاً للتكرار بلا تكرار بيانات.' . "\n"
    . '-- (جدول users لا يُفرَّغ — انظر قسم users أدناه)' . "\n"
    . $truncateLines . "\n"
    . "SET FOREIGN_KEY_CHECKS = 1;\n\n";

foreach (['categories', 'products', 'product_options', 'offers', 'gallery', 'settings'] as $table) {
    $section = export_sql($pdo, $table);

    if ($section === '') {
        continue;
    }

    $body .= '-- ---------------------------------------------------------------------------' . "\n"
        . '--  ' . $table . ' (' . substr_count($section, 'INSERT INTO') . ' rows)' . "\n"
        . '-- ---------------------------------------------------------------------------' . "\n"
        . $section . "\n";
}

/* المستخدمون — إدراج محمي بالبريد، لا يستبدل حسابات موجودة */
$usersSection = export_users_guarded($pdo);

if ($usersSection !== '') {
    $body .= '-- ---------------------------------------------------------------------------' . "\n"
        . '--  users (' . substr_count($usersSection, 'INSERT INTO') . ' rows)' . "\n"
        . '--  يُنشأ المستخدم فقط إذا لم يكن البريد مستخدماً. غيّر كلمة المرور فوراً.' . "\n"
        . '-- ---------------------------------------------------------------------------' . "\n"
        . $usersSection . "\n";
}

file_put_contents(OUT_FILE, $header . "\n" . $body);

echo "\nWrote: " . OUT_FILE . "\n";
echo 'Size: ' . number_format((int) filesize(OUT_FILE)) . " bytes\n";
echo "Done.\n";
