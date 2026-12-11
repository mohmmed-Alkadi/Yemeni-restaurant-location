<?php
/**
 * includes/footer.php
 * -----------------------------------------------------------------------------
 * التذييل المشترك + سكربت main.js + إغلاق document.
 *
 * نفس بنية HTML الأصلي تماماً (.site-footer، .site-footer__nav، SVGSocial…)،
 * مع تحويل بيانات التواصل إلى مصدر واحد من جدول settings.
 */

declare(strict_types=1);

if (!defined('BASE_PATH')) {
    exit('Direct access denied.');
}

require_once INCLUDES_PATH . '/functions.php';

$siteName = shop_setting('restaurant_name', 'مطعم اليمن الأصيل');
$phone = shop_setting('phone', '+966501234567');
$email = shop_setting('email', 'info@almonyemen.com');
$address = shop_setting('address', 'العلا، المملكة العربية السعودية');
$workingHours = shop_setting('working_hours', 'السبت - الخميس: 12:00 م - 11:00 م');
$whatsapp = shop_setting('whatsapp', '966501234567');

$assetVersion = (string) app_config('app.version', '1.0.0');

/* روابط التواصل: تُقرأ من الإعدادات، ومع ذلك تبقى الأيقونات ظاهرة كما في التصميم */
$socialHrefs = [
    'facebook'  => shop_setting('facebook_url', '#'),
    'instagram' => shop_setting('instagram_url', '#'),
    'twitter'   => shop_setting('twitter_url', '#'),
    'tiktok'    => shop_setting('tiktok_url', '#'),
];

/* أيقونات SVG — نفس رموز HTML الأصلي */
$socialIcons = [
    'facebook' => [
        'label' => 'صفحة المطعم على فيسبوك',
        'svg' => '<path d="M22 12.06C22 6.5 17.52 2 12 2S2 6.5 2 12.06c0 5 3.66 9.15 8.44 9.94v-7.03H7.9v-2.91h2.54V9.85c0-2.52 1.49-3.91 3.77-3.91 1.09 0 2.24.2 2.24.2v2.46h-1.26c-1.24 0-1.63.78-1.63 1.57v1.89h2.78l-.45 2.91h-2.33V22c4.78-.79 8.44-4.94 8.44-9.94Z"/>',
        'fill' => true,
    ],
    'instagram' => [
        'label' => 'حساب المطعم على إنستغرام',
        'svg' => '<rect x="3" y="3" width="18" height="18" rx="5"/><circle cx="12" cy="12" r="4"/><circle cx="17.2" cy="6.8" r="1.1" fill="currentColor" stroke="none"/>',
        'fill' => false,
    ],
    'twitter' => [
        'label' => 'حساب المطعم على إكس (تويتر)',
        'svg' => '<path d="M17.53 3h3.04l-6.63 7.58L21.75 21h-6.1l-4.78-6.25L5.4 21H2.36l7.09-8.1L2.25 3h6.26l4.32 5.71L17.53 3Zm-1.07 16.15h1.69L7.62 4.76H5.81l10.65 14.39Z"/>',
        'fill' => true,
    ],
    'tiktok' => [
        'label' => 'حساب المطعم على تيك توك',
        'svg' => '<path d="M16.6 2h-2.9v13.2a2.5 2.5 0 1 1-2.5-2.5c.24 0 .47.04.7.11V9.7a5.6 5.6 0 1 0 4.6 5.5V8.9a6.4 6.4 0 0 0 3.8 1.24V7.2a3.6 3.6 0 0 1-3.7-3.6V2Z"/>',
        'fill' => true,
    ],
];

$waLink = shop_setting('whatsapp_url', '');
if ($waLink === '') {
    $waLink = whatsapp_link($whatsapp);
}

?>
    <footer class="site-footer">
        <div class="container site-footer__inner">

            <div class="site-footer__brand">
                <img src="<?= e(logo_image()) ?>" width="64" height="64"
                     alt="شعار <?= e($siteName) ?>" loading="lazy" decoding="async">
                <p class="site-footer__tagline">
                    مطبخ يمني أصيل يقدّم المندي والمظبي والفحسة والسلتة وأطباقاً شعبية بنكهة لا تُنسى.
                </p>
            </div>

            <nav class="site-footer__nav" aria-label="روابط الموقع في التذييل">
                <h2 class="site-footer__title">روابط الموقع</h2>
                <ul>
                    <?php foreach (nav_links() as $navItem): ?>
                        <li><a href="<?= e(url($navItem['href'])) ?>"><?= e($navItem['label']) ?></a></li>
                    <?php endforeach; ?>
                </ul>
            </nav>

            <div class="site-footer__social">
                <h2 class="site-footer__title">تابعنا</h2>
                <ul>
                    <?php foreach ($socialIcons as $network => $icon): ?>
                        <?php
                        $href = $socialHrefs[$network] ?? '#';
                        $href = trim($href) === '' ? '#' : $href;
                        ?>
                        <li>
                            <a href="<?= e($href) ?>" rel="noopener noreferrer"
                               aria-label="<?= e($icon['label']) ?>">
                                <svg class="social-icon" viewBox="0 0 24 24"
                                     <?= $icon['fill'] ? 'fill="currentColor"' : 'fill="none" stroke="currentColor" stroke-width="1.8"' ?>
                                     aria-hidden="true" focusable="false"><?= $icon['svg'] ?></svg>
                            </a>
                        </li>
                    <?php endforeach; ?>

                    <?php if ($waLink !== ''): ?>
                        <li>
                            <a href="<?= e($waLink) ?>" rel="noopener noreferrer"
                               aria-label="تواصل عبر واتساب">
                                <svg class="social-icon" viewBox="0 0 24 24" fill="currentColor"
                                     aria-hidden="true" focusable="false"><path d="M12.04 2C6.6 2 2.2 6.4 2.2 11.84c0 1.74.46 3.44 1.32 4.94L2 22.5l5.85-1.53a9.8 9.8 0 0 0 4.19.94h.01c5.43 0 9.84-4.4 9.84-9.84 0-2.63-1.02-5.1-2.88-6.96A9.77 9.77 0 0 0 12.04 2Zm0 17.9h-.01a8.1 8.1 0 0 1-4.14-1.13l-.3-.18-3.08.8.82-3-.19-.31a8.06 8.06 0 0 1-1.24-4.32c0-4.48 3.66-8.13 8.15-8.13a8.1 8.1 0 0 1 8.13 8.14c0 4.48-3.66 8.13-8.14 8.13Zm4.46-6.1c-.24-.13-1.45-.72-1.68-.8-.22-.08-.39-.12-.55.12-.16.25-.63.8-.77.97-.14.16-.28.18-.53.06-.24-.12-1.03-.38-1.96-1.21-.72-.65-1.21-1.45-1.35-1.7-.14-.24-.01-.37.11-.5.11-.11.25-.28.37-.42.12-.14.16-.25.24-.41.08-.17.04-.31-.02-.43-.06-.12-.55-1.33-.75-1.82-.2-.47-.4-.4-.55-.41h-.47c-.16 0-.43.06-.65.31-.22.24-.85.83-.85 2.03s.87 2.35.99 2.51c.12.17 1.72 2.62 4.16 3.67.58.25 1.04.4 1.39.51.59.19 1.12.16 1.54.1.47-.07 1.45-.6 1.65-1.17.2-.58.2-1.07.14-1.17-.06-.1-.22-.17-.46-.29Z"/></svg>
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="site-footer__contact">
                <h2 class="site-footer__title">معلومات التواصل</h2>
                <ul>
                    <?php if (tel_link($phone) !== ''): ?>
                        <li><a href="tel:<?= e(tel_link($phone)) ?>" dir="ltr"><?= e($phone) ?></a></li>
                    <?php endif; ?>
                    <?php if ($email !== ''): ?>
                        <li><a href="mailto:<?= e($email) ?>" dir="ltr"><?= e($email) ?></a></li>
                    <?php endif; ?>
                    <?php if ($address !== ''): ?>
                        <li>
                            <address><?= e($address) ?></address>
                        </li>
                    <?php endif; ?>
                    <?php if ($workingHours !== ''): ?>
                        <li><?= e($workingHours) ?></li>
                    <?php endif; ?>
                </ul>
            </div>

        </div>

        <div class="site-footer__bottom">
            <p>&copy; <?= e(date('Y')) ?> <?= e($siteName) ?>. جميع الحقوق محفوظة.</p>
        </div>
    </footer>

    <!-- JavaScript للواجهة فقط -->
    <script src="<?= e(url('assets/js/main.js')) ?>?v=<?= e($assetVersion) ?>" defer></script>

</body>
</html>