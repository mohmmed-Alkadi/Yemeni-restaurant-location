<?php
/**
 * includes/navbar.php
 * -----------------------------------------------------------------------------
 * قائمة التنقل الرئيسية — نفس بنية HTML الأصلي تماماً:
 *   .site-header > .container.site-header__inner > .site-brand
 *   + قائمة الهاتف (checkbox + label، تعمل بلا JavaScript)
 *   + nav#primary-navigation > ul.primary-nav__list
 *
 * لا يُغيّر التصميم ولا الـ classes ولا الـ IDs — فقط حالة "is-active".
 *
 * المتغيّرات المطلوبة:
 *   $page_active  — معرّف الصفحة النشطة (home|menu|about|reservation|contact)
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    exit('Direct access denied.');
}

$page_active = (string) ($page_active ?? '');

?>
<header class="site-header" id="top">
    <div class="container site-header__inner">

        <!-- الشعار واسم المطعم -->
        <div class="site-brand">
            <a class="site-brand__link" href="<?= e(url('index.php')) ?>"
               aria-label="<?= e(shop_setting('restaurant_name', 'مطعم اليمن الأصيل')) ?> - الصفحة الرئيسية">
                <img class="site-brand__logo" src="<?= e(logo_image()) ?>" width="72" height="72"
                     alt="شعار <?= e(shop_setting('restaurant_name', 'مطعم اليمن الأصيل')) ?>">
                <span class="site-brand__name">
                    <strong><?= e(shop_setting('restaurant_name', 'مطعم اليمن الأصيل')) ?></strong>
                    <small><?= e(shop_setting('tagline', 'مطبخ يمني أصيل')) ?></small>
                </span>
            </a>
        </div>

        <!-- قائمة الهاتف: تعمل بالكامل عبر CSS دون JavaScript
             (checkbox مخفي + label). يمكن استبدالها بزر حقيقي عند إضافة JavaScript لاحقاً. -->
        <input class="mobile-menu-checkbox" type="checkbox" id="mobile-menu-toggle"
               aria-controls="primary-navigation">
        <label class="mobile-menu-toggle" for="mobile-menu-toggle">
            <span>القائمة</span>
        </label>

        <!-- روابط التنقل الرئيسية -->
        <nav class="primary-nav" id="primary-navigation" aria-label="التنقل الرئيسي">
            <ul class="primary-nav__list">
                <?php foreach (nav_links() as $navKey => $navItem): ?>
                    <?php
                    $active = is_nav_active($page_active, $navKey);
                    $href = url($navItem['href']);
                    ?>
                    <li>
                        <a class="primary-nav__link<?= $active ? ' is-active' : '' ?>"
                           href="<?= e($href) ?>"
                            <?= $active ? 'aria-current="page"' : '' ?>><?= e($navItem['label']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        </nav>

        <!-- أزرار الإجراءات -->
        <div class="site-header__actions">
            <button class="cart-link" type="button" data-cart-toggle aria-expanded="false" aria-controls="cart-drawer" aria-label="سلة الطلبات">
                <svg class="cart-link__icon" viewBox="0 0 24 24" fill="none"
                     stroke="currentColor" stroke-width="1.7" stroke-linecap="round"
                     stroke-linejoin="round" aria-hidden="true" focusable="false">
                    <path d="M2.5 3h2.2l2.5 11.4a1.6 1.6 0 0 0 1.6 1.3h8.6a1.6 1.6 0 0 0 1.6-1.25L21 7.2H6.1"/>
                    <circle cx="9.5" cy="20" r="1.5"/>
                    <circle cx="17.5" cy="20" r="1.5"/>
                </svg>
                <span class="cart-link__count" data-cart-count aria-live="polite">0</span>
            </button>
            <a class="btn btn--ghost" href="<?= e(url('contact.php')) ?>">اتصل بنا</a>
            <a class="btn btn--primary" href="<?= e(url('menu.php')) ?>">اطلب الآن</a>
        </div>

    </div>
</header>