<?php
/**
 * api/menu.php
 * -----------------------------------------------------------------------------
 * GET /api/menu.php
 *
 * تُغذّي صفحة القائمة (menu.php) وmain.js — مصدر واحد للأطباق والتصنيفات.
 *
 * الاستعلامات المدعومة (كلها اختيارية):
 *   category   slug التصنيف            (مثال: mandi) — 'all' أو فارغ = الكل
 *   q          بحث نصي في الاسم والوصفين
 *   sort       default | price_asc | price_desc | newest | name
 *   featured   1 = الأطباق المميزة فقط
 *   available  1 = المتوفر فقط
 *   min_price / max_price
 *   page       رقم الصفحة (1..)
 *   per_page   عدد النتائج (1..60، افتراضي 24)
 *
 * مثال:
 *   /api/menu.php?category=mandoon&sort=price_asc&per_page=12
 */

declare(strict_types=1);

require_once __DIR__ . '/_bootstrap.php';

api_require_method(['GET', 'OPTIONS']);

/* ---------------------------------------------------------------- الفلاتر */

$categorySlug = api_category_slug();
$search = trim((string) (api_input()['q'] ?? api_input()['search'] ?? ''));
$search = clean_text($search, 120);

/* الترتيب: قائمة بيضاء صريحة — لا تُمرَّر أي قيمة إلى SQL مباشرة */
$allowedSorts = ['default', 'price_asc', 'price_desc', 'newest', 'name'];
$sort = (string) (api_input()['sort'] ?? 'default');
$sort = in_array($sort, $allowedSorts, true) ? $sort : 'default';

$perPage = api_int('per_page', 24) ?? 24;
$perPage = max(1, min(60, $perPage));

$page = api_int('page', 1) ?? 1;
$page = max(1, $page);

$filters = [
    'category' => $categorySlug ?? '',
    'search'   => $search,
    'sort'     => $sort,
    'featured' => api_bool('featured'),
    'available' => api_bool('available'),
    'limit'    => 60,
    'offset'   => 0,
];

$minPrice = api_input()['min_price'] ?? null;
$maxPrice = api_input()['max_price'] ?? null;

if (is_numeric($minPrice)) {
    $filters['min_price'] = (float) $minPrice;
}

if (is_numeric($maxPrice)) {
    $filters['max_price'] = (float) $maxPrice;
}

$total = Product::countMatching($filters);

$offset = ($page - 1) * $perPage;

$filters['limit'] = $perPage;
$filters['offset'] = $offset;

$rows = Product::search($filters);

$products = api_products($rows);
$categories = array_map('api_category', Category::withCounts(true));

/* الفئة النشطة + عدد نتائجها，便于 تمييز الفلترة الحالية */
$activeCategory = null;
$totalForCategory = $total;

if ($categorySlug !== null) {
    $activeCategory = Category::findBySlug($categorySlug);

    if ($activeCategory === null) {
        api_error('التصنيف المطلوب غير موجود.', ['category' => 'قيمة غير معروفة: ' . $categorySlug], 404);
    }

    $totalForCategory = Product::countMatching(['category' => $categorySlug]);
}

api_success(
    'تم جلب بيانات القائمة.',
    [
        'products'   => $products,
        'categories' => $categories,
        'settings'   => api_public_settings(),
        'meta'       => [
            'total'        => $total,
            'page'         => $page,
            'per_page'     => $perPage,
            'pages'        => (int) ceil($total / $perPage),
            'has_more'     => ($offset + count($products)) < $total,
            'sort'         => $sort,
            'search'       => $search,
            'category'     => $categorySlug,
            'category_id'  => $activeCategory['id'] ?? null,
            'category_name' => $activeCategory['name'] ?? null,
            'category_total' => $totalForCategory,
        ],
    ]
);