<?php
/**
 * includes/functions.php
 * -----------------------------------------------------------------------------
 * دوال مشتركة بين صفحات الواجهة (header / navbar / footer / الصفحات).
 *
 * المبدأ: كل صفحة تستدعي
 *     $page = page_meta('menu', 'قائمة الطعام', '...');
 *     include INCLUDES_PATH . '/header.php';
 *     ... محتوى الصفحة ...
 *     include INCLUDES_PATH . '/footer.php';
 *
 * لا يوجد أي منطق قاعدة بيانات هنا — القراءة يتم في الصفحة أو عبر API.
 */

declare(strict_types=1);

/* =============================================================================
 * 1) بيانات الصفحة
 * ========================================================================== */

/**
 * روابط التنقل — مصدر واحد للحقيقة في PHP أيضاً.
 *
 * المفتاح = معرّف الصفحة المستخدم في page_meta() و active_nav().
 *
 * @return array<string,array{label:string,href:string}>
 */
function nav_links(): array
{
    return [
        'home'        => ['label' => 'الرئيسية',    'href' => 'index.php'],
        'menu'        => ['label' => 'قائمة الطعام', 'href' => 'menu.php'],
        'about'       => ['label' => 'عن المطعم',    'href' => 'about.php'],
        'offers'      => ['label' => 'العروض',       'href' => 'index.php#offers'],
        'reservation' => ['label' => 'الحجوزات',     'href' => 'reservation.php'],
        'contact'     => ['label' => 'تواصل معنا',   'href' => 'contact.php'],
    ];
}

/**
 * بيانات ترويسة صفحة: العنوان، الوصف، الصورة، والصفحة النشطة.
 *
 * @param  string               $key          معرّف الصفحة (home|menu|...)
 * @param  string               $title        عنوان <title> بعد اسم المطعم
 * @param  string               $description  وصف الصفحة (meta description)
 * @param  array<string,string> $overrides    قيم إضافية: og_image, og_title, body_class, robots
 * @return array<string,mixed>
 */
function page_meta(string $key, string $title, string $description, array $overrides = []): array
{
    $siteName = shop_setting('restaurant_name', 'مطعم اليمن الأصيل');

    return [
        'key'         => $key,
        'title'       => $title,
        'full_title'  => $title === '' ? $siteName : $title . ' | ' . $siteName,
        'description' => $description,
        'site_name'   => $siteName,
        'active'      => $key,
        'robots'      => (string) ($overrides['robots'] ?? 'index, follow'),
        'og_type'     => (string) ($overrides['og_type'] ?? 'website'),
        'og_image'    => (string) ($overrides['og_image'] ?? 'assets/images/hero-yemeni-food.webp'),
        'canonical'   => (string) ($overrides['canonical'] ?? ($key === 'home' ? 'index.php' : $key . '.php')),
        'body_class'  => (string) ($overrides['body_class'] ?? ''),
    ];
}

/**
 * رابط التنقل النشط (is-active + aria-current) — نفس السلوك في HTML القديم.
 */
function is_nav_active(string $current, string $key): bool
{
    return $key !== 'offers' && $current === $key;
}

/* =============================================================================
 * 2) إعدادات الموقع (من جدول settings)
 * ========================================================================== */

/*
 * shop_setting() و tel_link() و whatsapp_link() معرّفة في
 * app/Helpers/functions.php لأنها يحتاجها الـ API أيضاً.
 */

/**
 * رابط داخلي أم رابط خارجي؟ (لإضافة rel/target بشكل صحيح)
 *
 * @return array{url:string,external:bool}
 */
function link_target(string $url): array
{
    if ($url === '') {
        return ['url' => '#', 'external' => false];
    }

    $external = (bool) preg_match('#^(https?:)?//#i', $url)
        && !str_starts_with($url, (string) app_config('app.url', ''));

    return ['url' => $external ? $url : url($url), 'external' => $external];
}

/* =============================================================================
 * 3) عرض البيانات
 * ========================================================================== */

/**
 * سعر من قاعدة البيانات بصيغة موحّدة.
 */
function price_text(float|int|string|null $amount): string
{
    return format_money((float) ($amount ?? 0));
}

/**
 * سعر المنتج النهائي (sale_price إن كان أقل من price).
 *
 * @param array<string,mixed> $product
 */
function product_price(array $product): float
{
    return Product::finalPrice($product);
}

/**
 * هل المنتج متوفر الآن؟
 *
 * @param array<string,mixed> $product
 */
function product_is_available(array $product): bool
{
    return (int) ($product['is_available'] ?? 0) === 1
        && (string) ($product['status'] ?? '') === 'active';
}

/**
 * نص حالة التوفر (مطابق لعناصر HTML القديمة).
 *
 * @param array<string,mixed> $product
 */
function product_availability_label(array $product): array
{
    if (!product_is_available($product)) {
        return ['class' => 'dish__status--unavailable', 'label' => 'غير متوفر'];
    }

    return ['class' => 'dish__status--available', 'label' => 'متوفر'];
}

/**
 * @param array<string,mixed> $product
 */
function product_availability_class(array $product): string
{
    return product_availability_label($product)['class'];
}

/**
 * @param array<string,mixed> $product
 */
function product_availability_text(array $product): string
{
    return product_availability_label($product)['label'];
}

/**
 * وقت التحضير كنص عربي (fallback عند غياب القيمة).
 *
 * @param array<string,mixed> $product
 */
function preparation_text(array $product): string
{
    $minutes = (int) ($product['preparation_time'] ?? 0);

    if ($minutes <= 0) {
        return '';
    }

    if ($minutes < 60) {
        return $minutes . ' دقيقة';
    }

    $hours = intdiv($minutes, 60);
    $rest = $minutes % 60;

    return $rest === 0
        ? $hours . ' ساعة'
        : $hours . ' ساعة و' . $rest . ' دقيقة';
}

/* =============================================================================
 * 4) بطاقات المنتجات (بنفس الـ classes المستخدمة في HTML القديم)
 * ========================================================================== */

/**
 * بطاقة طبق واحدة — نفس بنية .card--dish في menu.html / index.html.
 *
 /**
 * نجوم التقييم كنص (5 نجوم) — مطابقة لـ index.html.
 */
function rating_stars(float $rating): string
{
    $clamped = max(0.0, min(5.0, $rating));
    $full = (int) floor($clamped);
    $half = ($clamped - $full) >= 0.5 ? 1 : 0;

    $stars = str_repeat('★', $full);

    if ($half === 1 && $full < 5) {
        $stars .= '☆';
    }

    return str_pad($stars, 5, '☆');
}

/**
 * بطاقة طبق — نسخة الصفحة الرئيسية (index).
 *
 * مطابقة حرفياً لبنية index.html:
 *   .card--dish > a.card__media > img
 *   .card__body > h3.card__title / p.card__rating / p.card__price / p.card__meta
 *   button[data-add-to-order]
 *
 * @param array<string,mixed> $product
 */
function render_dish_card(array $product): string
{
    $slug = (string) ($product['slug'] ?? '');
    $name = (string) ($product['name'] ?? '');
    $final = product_price($product);
    $original = (float) ($product['price'] ?? 0);
    $discount = Product::discountPercent($product);
    $rating = (float) ($product['rating'] ?? 0);
    $categorySlug = (string) ($product['category_slug'] ?? '');
    $available = product_is_available($product);
    $preparation = preparation_text($product);

    /* رابط المنتج يشير لنفس الصورة التي يعرضها التصميم */
    $url = product_url($slug);
    $image = image_url((string) ($product['image'] ?? ''));
    $currency = currency_label();

    ob_start();
    ?>
    <li class="card card--dish" data-id="<?= e($slug) ?>" data-category="<?= e($categorySlug) ?>"
        <?= $available ? '' : 'aria-disabled="true"' ?>>
        <a class="card__media" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
            <img src="<?= e($image) ?>" width="480" height="360"
                 alt="<?= e($name) ?>" loading="lazy" decoding="async">
        </a>
        <div class="card__body">
            <h3 class="card__title"><?= e($name) ?></h3>
            <p class="card__rating">
                <span aria-hidden="true"><?= e(rating_stars($rating)) ?></span>
                <span><?= e(number_format($rating, 1)) ?> من 5</span>
            </p>
            <p class="card__price"><span><?= e(number_format($final, 0)) ?></span> <?= e($currency) ?></p>
            <?php if ($preparation !== ''): ?>
                <p class="card__meta">مدة التحضير: <?= e($preparation) ?></p>
            <?php endif; ?>
            <button class="btn btn--primary" type="button" data-add-to-order
                    data-product-id="<?= (int) ($product['id'] ?? 0) ?>"
                    data-product-slug="<?= e($slug) ?>"
                    <?= $available ? '' : 'disabled' ?>>أضف إلى الطلب</button>
        </div>
    </li>
    <?php

    return (string) ob_get_clean();
}

/**
 * بطاقة طبق — نسخة صفحة القائمة (menu).
 *
 * مطابقة حرفياً لبنية menu.html:
 *   .card--dish > article > a.card__media + .card__body
 *   .card__body > h3.card__title / p.card__text / p.dish__status
 *               / p.card__price / .card__actions (رابط + زر)
 *
 * @param array<string,mixed> $product
 */
function render_menu_card(array $product): string
{
    $slug = (string) ($product['slug'] ?? '');
    $name = (string) ($product['name'] ?? '');
    $final = product_price($product);
    $original = (float) ($product['price'] ?? 0);
    $discount = Product::discountPercent($product);
    $categorySlug = (string) ($product['category_slug'] ?? '');
    $available = product_is_available($product);
    $status = product_availability_label($product);
    $short = trim((string) ($product['short_description'] ?? ''));

    $url = product_url($slug);
    $image = image_url((string) ($product['image'] ?? ''));
    $currency = currency_label();

    ob_start();
    ?>
    <li class="card card--dish" data-id="<?= e($slug) ?>" data-category="<?= e($categorySlug) ?>"
        <?= $available ? '' : 'aria-disabled="true"' ?>>
        <article>
            <a class="card__media" href="<?= e($url) ?>" tabindex="-1" aria-hidden="true">
                <img src="<?= e($image) ?>" width="480" height="360"
                     alt="<?= e($name) ?>" loading="lazy" decoding="async">
            </a>
            <div class="card__body">
                <h3 class="card__title"><?= e($name) ?></h3>
                <?php if ($short !== ''): ?>
                    <p class="card__text"><?= e($short) ?></p>
                <?php endif; ?>
                <p class="dish__status <?= e($status['class']) ?>"><?= e($status['label']) ?></p>
                <p class="card__price"><span><?= e(number_format($final, 0)) ?></span> <?= e($currency) ?></p>
                <?php if ($discount > 0): ?>
                    <p class="card__meta"><s><?= e(number_format($original, 0)) ?></s> — خصم <?= $discount ?>%</p>
                <?php endif; ?>
                <div class="card__actions">
                    <a class="btn btn--outline" href="<?= e($url) ?>">عرض التفاصيل</a>
                    <button class="btn btn--primary" type="button" data-add-to-order
                            data-product-id="<?= (int) ($product['id'] ?? 0) ?>"
                            data-product-slug="<?= e($slug) ?>"
                            <?= $available ? '' : 'disabled' ?>>أضف إلى الطلب</button>
                </div>
            </div>
        </article>
    </li>
    <?php

    return (string) ob_get_clean();
}

/**
 * عدة بطاقات دفعة واحدة (نسخة الصفحة الرئيسية).
 *
 * @param array<int,array<string,mixed>> $products
 */
function render_dish_cards(array $products): string
{
    $out = '';

    foreach ($products as $product) {
        $out .= render_dish_card($product);
    }

    return $out;
}

/**
 * عدة بطاقات دفعة واحدة (نسخة صفحة القائمة).
 *
 * @param array<int,array<string,mixed>> $products
 */
function render_menu_cards(array $products): string
{
    $out = '';

    foreach ($products as $product) {
        $out .= render_menu_card($product);
    }

    return $out;
}

/* =============================================================================
 * 5) التصنيفات
 * ========================================================================== */

/**
 * كل التصنيفات النشطة مرتّبة، مع عدد المنتجات.
 *
 * @return array<int,array<string,mixed>>
 */
function all_categories(): array
{
    return Category::withCounts(true);
}

/**
 * التصنيفات التي تملك منتجات متاحة للعرض (للقوائم فقط).
 *
 * @return array<int,array<string,mixed>>
 */
function categories_with_products(): array
{
    return array_values(array_filter(
        all_categories(),
        static fn (array $category): bool => (int) ($category['products_count'] ?? 0) > 0
    ));
}

/**
 * مرساة قسم التصنيف داخل صفحة القائمة (نفس الصفحة).
 */
function category_anchor(array $category): string
{
    return '#cat-' . (string) ($category['slug'] ?? '');
}

/**
 * رابط صفحة القائمة مفلترة على تصنيف (يفتح/يحدّث الصفحة).
 */
function category_filter_url(string $slug): string
{
    return url('menu.php?category=' . rawurlencode($slug));
}

/**
 * تجميع الأطباق حسب التصنيف مع الحفاظ على ترتيب التصنيفات.
 *
 * @param  array<int,array<string,mixed>> $products
 * @param  array<int,array<string,mixed>> $categories
 * @return array<string,array{category:array<string,mixed>,products:array<int,array<string,mixed>>}>
 */
function group_products_by_category(array $products, array $categories): array
{
    $groups = [];

    foreach ($categories as $category) {
        $slug = (string) $category['slug'];

        $groups[$slug] = [
            'category' => $category,
            'products' => [],
        ];
    }

    $other = [];

    foreach ($products as $product) {
        $slug = (string) ($product['category_slug'] ?? '');

        if ($slug !== '' && isset($groups[$slug])) {
            $groups[$slug]['products'][] = $product;
            continue;
        }

        $other[] = $product;
    }

    $groups = array_filter(
        $groups,
        static fn (array $group): bool => $group['products'] !== []
    );

    if ($other !== []) {
        $groups['__other'] = [
            'category' => ['id' => 0, 'name' => 'أطباق أخرى', 'slug' => 'other', 'description' => ''],
            'products' => $other,
        ];
    }

    return $groups;
}

/* =============================================================================
 * 6) Breadcrumb
 * ========================================================================== */

/**
 * مسار تنقل من قطع: ['label'=>..,'href'=>..] — القطعة الأخيرة بلا رابط.
 *
 * @param array<int,array{label:string,href?:string}> $items
 */
function render_breadcrumb(array $items): string
{
    if ($items === []) {
        return '';
    }

    $rows = '';

    foreach ($items as $index => $item) {
        $label = (string) ($item['label'] ?? '');
        $href = (string) ($item['href'] ?? '');
        $isLast = $index === count($items) - 1;

        if ($href === '' || $isLast) {
            $rows .= '<li aria-current="page">' . e($label) . '</li>';
            continue;
        }

        $rows .= '<li><a href="' . e(url($href)) . '">' . e($label) . '</a></li>';
    }

    return '<nav class="breadcrumb" aria-label="مسار التنقل"><ol>' . $rows . '</ol></nav>';
}