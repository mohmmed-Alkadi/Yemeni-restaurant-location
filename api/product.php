<?php
/**
 * api/product.php
 * -----------------------------------------------------------------------------
 * GET /api/product.php?id=12
 * GET /api/product.php?slug=madi-meat
 *
 * تُغذّي صفحة المنتج (product.php) وmain.js.
 *
 * تعيد: بيانات المنتج + خياراته (أحجام/إضافات) مجمّعة حسب النوع + الأطباق
 * المرتبطة + المراجعات المعتمدة + تقييم عام.
 *
 * الخيارات تُقرأ من product_options في قاعدة البيانات — سعر كل خيار هو
 * "زيادة على السعر الأساسي"، والسعر النهائي يعرضه الخادم فقط.
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_require_method(['GET', 'OPTIONS']);

$id = api_int('id');
$slug = clean_text((string) (api_input()['slug'] ?? ''), 140);

/* ------------------------------------------------------------------ البحث */

if ($id === null && $slug === '') {
    api_error('حدّد id أو slug للمنتج المطلوب.', [
        'id'   => 'المعامل id مطلوب.',
        'slug' => 'المعامل slug مطلوب.',
    ], 422);
}

if ($slug !== '' && preg_match('/^[a-z0-9\-_]{1,140}$/i', $slug) !== 1) {
    api_error('صيغة slug غير صالحة.', ['slug' => 'يُسمح بالأحرف اللاتينية والأرقام والشرطة فقط.'], 422);
}

$product = $id !== null ? Product::find($id) : Product::findBySlug($slug);

if ($product === null) {
    api_error('الطبق المطلوب غير موجود.', [], 404);
}

/* لا نكشف المنتجات غير النشطة إلا لأصحاب الصلاحية (لا لوحة إدارة بعد) */
if ((string) $product['status'] !== 'active' && !api_bool('preview')) {
    api_error('الطبق غير متاح حالياً.', [], 404);
}

/* ------------------------------------------------------- الخيارات والتجميع */

$grouped = ProductOption::groupedForProduct((int) $product['id']);

$optionGroups = [];

foreach ($grouped as $type => $options) {
    $optionGroups[] = [
        'type'    => (string) $type,
        'options' => array_map('api_option', $options),
    ];
}

/* ---------------------------------------------------------------rated/reviews */

$reviews = [];
$reviewsForProduct = Review::approved(20, (int) $product['id']);

foreach ($reviewsForProduct as $review) {
    $reviews[] = [
        'id'         => (int) ($review['id'] ?? 0),
        'author'     => (string) ($review['author_name'] ?? ''),
        'rating'     => (int) ($review['rating'] ?? 0),
        'title'      => (string) ($review['title'] ?? ''),
        'comment'    => (string) ($review['comment'] ?? ''),
        'created_at' => (string) ($review['created_at'] ?? ''),
    ];
}

$related = api_products(Product::related((int) $product['id'], 4));

/* sizes: تُعيدها بشكل صريح ليسهل على الواجهة حساب المضاعف
   دون أي ثابت في الجافاسكربت. المضاعف = 1 + (extra_price / base_price). */
$sizes = [];

foreach ($optionGroups as $group) {
    if ($group['type'] !== 'size') {
        continue;
    }

    $base = (float) $product['price'];

    foreach ($group['options'] as $option) {
        $option['multiplier'] = $base > 0
            ? round(1 + ($option['price'] / $base), 2)
            : 1.0;

        $option['final_price'] = round($base + (float) $option['price'], 2);
        $sizes[] = $option;
    }
}

api_success(
    'تم جلب بيانات الطبق.',
    [
        'product'        => api_product($product),
        'option_groups'  => $optionGroups,
        'sizes'          => $sizes,
        'related'        => $related,
        'reviews'        => $reviews,
        'average_rating' => Review::averageRating(),
        'settings'       => api_public_settings(),
    ]
);