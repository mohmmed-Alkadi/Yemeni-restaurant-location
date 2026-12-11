<?php
/**
 * menu.php
 * -----------------------------------------------------------------------------
 * صفحة قائمة الطعام.
 *
 *   menu.html  — النسخة الأصلية (محفوظة كما هي، لم تُعدّل)
 *   menu.php   — هذه النسخة، تقرأ من قاعدة البيانات عبر Models
 *
 * التصميم مطابق لملف HTML الأصلي:
 *   - نفس الأقسام والـ classes والـ IDs
 *   - نفس بطاقات الطبق (render_menu_card)
 *   - نموذج الفلترة صار form.get حقيقي إلى menu.php
 *   - الروابط الداخلية أصبحت .php
 *
 * الفلترة تعمل من الخادم (PHP + prepared statements)، وتعمل أيضاً من
 * JavaScript عبر api/menu.php — نفس المصدر في الحالتين.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/bootstrap.php';
require_once INCLUDES_PATH . '/functions.php';

/* ============================================================ 1) المدخلات */

$search = clean_text((string) ($_GET['q'] ?? $_GET['search'] ?? ''), 120);

$categorySlug = strtolower(trim((string) ($_GET['category'] ?? '')));

if ($categorySlug !== '' && !in_array($categorySlug, ['all'], true)
    && preg_match('/^[a-z0-9\-_]{1,140}$/', $categorySlug) !== 1) {
    $categorySlug = '';
}

$sort = (string) ($_GET['sort'] ?? 'default');
$sortMap = [
    'default'    => 'default',
    'price-asc'  => 'price_asc',
    'price-desc' => 'price_desc',
    'popular'    => 'default',   /* الأكثر طلباً = الترتيب الافتراضي (is_featured) */
    'newest'     => 'newest',
    'name'       => 'name',
];
$sort = $sortMap[$sort] ?? 'default';

/* ============================================================== 2) البيانات */

$filters = [
    'category' => $categorySlug === 'all' ? '' : $categorySlug,
    'search'   => $search,
    'sort'     => $sort,
    'limit'    => 60,
    'offset'   => 0,
];

if ($sort === 'default' && (string) ($_GET['sort'] ?? '') === 'popular') {
    $filters['featured'] = true;
}

$products = Product::search($filters);
$total = Product::countMatching($filters);

$categories = categories_with_products();

/* الأطباق مُجمّعة حسب التصنيف — كل تصنيف قسم مستقل (كما في menu.html) */
$groups = group_products_by_category($products, $categories);

$activeCategory = $categorySlug !== '' && $categorySlug !== 'all'
    ? Category::findBySlug($categorySlug)
    : null;

/* رابط "إعادة تعيين" يبقي على الصفحة نفسها */
$resetUrl = url('menu.php');

/* ============================================================== 3) الترويسة */

$description = 'قائمة كاملة من الأطباق اليمنية الأصيلة: المندي، المظبي، المدفون،'
    . ' الفحسة، السلتة، الشفوت، المعصوب، اللحوم، والمشروبات.';

if ($search !== '') {
    $description = 'نتائج البحث عن: ' . $search . ' — أطباق يمنية أصيلة طازجة.';
} elseif ($activeCategory !== null) {
    $description = (string) $activeCategory['name'] . ' — اطّلع على أطباقنا من هذا القسم.';
}

$page = page_meta('menu', 'قائمة الطعام', $description, [
    'og_image' => 'assets/images/category-mandi.webp',
]);

include INCLUDES_PATH . '/header.php';

/* ============================================================== 4) المحتوى */

?>
<main id="main-content">

    <!-- ==================== ترويسة الصفحة ==================== -->
    <section class="page-header" aria-labelledby="page-title">
        <div class="container">
            <?= render_breadcrumb([
                ['label' => 'الرئيسية', 'href' => 'index.php'],
                ['label' => 'قائمة الطعام'],
            ]) ?>

            <h1 id="page-title">
                <?= $activeCategory !== null ? e((string) $activeCategory['name']) : 'قائمة الطعام' ?>
            </h1>
            <p class="page-header__description">
                <?php if ($activeCategory !== null && (string) ($activeCategory['description'] ?? '') !== ''): ?>
                    <?= e((string) $activeCategory['description']) ?>
                <?php else: ?>
                    قائمة كاملة من الأطباق اليمنية الأصيلة، تُحضّر طازجة يومياً. اختر ما لذ وطاب،
                    وأضف أطباقك المفضلة إلى طلبك بسهولة.
                <?php endif; ?>
            </p>
        </div>
    </section>

    <!-- ============================================================
         البحث والتصفية — يعمل من الخادم (GET) ومن JavaScript عبر API
         ============================================================ -->
    <section class="menu-filters-section" aria-labelledby="filters-title">
        <div class="container">

            <h2 class="visually-hidden" id="filters-title">البحث والتصفية</h2>

            <form class="menu-filters" role="search" method="get" action="<?= e(url('menu.php')) ?>">

                <div class="form-field">
                    <label for="filter-search">ابحث عن طبق</label>
                    <input type="search" id="filter-search" name="q" value="<?= e($search) ?>"
                           placeholder="مثال: مندي" autocomplete="off">
                </div>

                <div class="form-field">
                    <label for="filter-category">التصنيف</label>
                    <select id="filter-category" name="category">
                        <option value="">كل التصنيفات</option>
                        <?php foreach ($categories as $category): ?>
                            <?php $slug = (string) $category['slug']; ?>
                            <option value="<?= e($slug) ?>" <?= $slug === $categorySlug ? 'selected' : '' ?>>
                                <?= e((string) $category['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-field">
                    <label for="filter-sort">ترتيب حسب</label>
                    <select id="filter-sort" name="sort">
                        <option value="default" <?= $sort === 'default' ? 'selected' : '' ?>>الترتيب الافتراضي</option>
                        <option value="price-asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>السعر: من الأقل للأعلى</option>
                        <option value="price-desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>السعر: من الأعلى للأقل</option>
                        <option value="popular" <?= (string) ($_GET['sort'] ?? '') === 'popular' ? 'selected' : '' ?>>الأكثر طلباً</option>
                    </select>
                </div>

                <div class="form-field form-field--actions">
                    <button class="btn btn--primary" type="submit">تطبيق</button>
                    <a class="btn btn--ghost" href="<?= e($resetUrl) ?>">إعادة تعيين</a>
                </div>

            </form>
        </div>
    </section>

    <!-- ============================================================
         روابط سريعة للتصنيفات — مراسي داخل الصفحة إلى أقسام التصنيفات
         ============================================================ -->
    <aside class="menu-categories-nav" aria-labelledby="cats-title">
        <div class="container">
            <h2 id="cats-title">أقسام القائمة</h2>
            <ul class="menu-categories-nav__list">
                <?php foreach ($groups as $group): ?>
                    <?php $slug = (string) $group['category']['slug']; ?>
                    <li>
                        <a href="<?= e('#cat-' . ($slug === '__other' ? 'other' : $slug)) ?>">
                            <?= e((string) $group['category']['name']) ?>
                            (<?= count($group['products']) ?>)
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </aside>

    <!-- ============================================================
         الأطباق — قسم لكل تصنيف (نفس بنية menu-section في HTML الأصلي)
         ============================================================ -->
    <?php if ($products === []): ?>
        <section class="menu-section" id="all" aria-labelledby="menu-list-title">
            <div class="container">
                <header class="menu-section__header">
                    <h2 id="menu-list-title">لا توجد نتائج</h2>
                    <p>لم نجد أطباقاً مطابقة لبحثك.</p>
                </header>
                <p class="menu-empty">
                    جرّب كلمة بحث أخرى أو
                    <a href="<?= e($resetUrl) ?>">أعد تعيين الفلترة</a>.
                </p>
            </div>
        </section>
    <?php else: ?>
        <?php foreach ($groups as $group): ?>
            <?php
            $groupCategory = $group['category'];
            $groupSlug = (string) $groupCategory['slug'];
            $anchorId = 'cat-' . ($groupSlug === '__other' ? 'other' : $groupSlug);
            $groupDescription = trim((string) ($groupCategory['description'] ?? ''));
            ?>
            <section class="menu-section" id="<?= e($anchorId) ?>" aria-labelledby="<?= e($anchorId) ?>-title">
                <div class="container">
                    <header class="menu-section__header">
                        <h2 id="<?= e($anchorId) ?>-title"><?= e((string) $groupCategory['name']) ?></h2>
                        <p>
                            <?= $groupDescription !== ''
                                ? e($groupDescription)
                                : e(count($group['products']) . ' طبق متاح.') ?>
                        </p>
                    </header>

                    <ul class="grid grid--cards">
                        <?= render_menu_cards($group['products']) ?>
                    </ul>
                </div>
            </section>
        <?php endforeach; ?>
    <?php endif; ?>

</main>

<?php
/* ============================================================== 5) التذييل */

include INCLUDES_PATH . '/footer.php';