-- =============================================================================
--  database/seed.sql
--  مطعم اليمن الأصيل — بيانات البداية
--  MySQL 8+ / MariaDB 10.4+  |  utf8mb4 / utf8mb4_unicode_ci
-- =============================================================================
--
--  الاستيراد (حدّد القاعدة بنفسك — لا يحتوي الملف على USE):
--      mysql -u USER -p restaurant_db < database/seed.sql
--      mariadb -u USER -p restaurant_db < database/seed.sql
--
--  مولَّد بواسطة: php database/build_seed.php
--  الأسعار بالريال السعودي (ر.س).
--
--  حساب المدير غير مُضمَّن في هذا الملف لأسباب أمنية.
--  أنشئه عبر: php database/build_seed.php
--  بعد ضبط SEED_ADMIN_EMAIL و SEED_ADMIN_PASSWORD في البيئة.
--
-- =============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

SET FOREIGN_KEY_CHECKS = 0;

-- تصفير جداول المحتوى: يجعل الاستيراد قابلاً للتكرار بلا تكرار بيانات.
-- (جدول users لا يُفرَّغ — انظر قسم users أدناه)
DELETE FROM `order_items`;
DELETE FROM `orders`;
DELETE FROM `product_options`;
DELETE FROM `reviews`;
DELETE FROM `reservations`;
DELETE FROM `contact_messages`;
DELETE FROM `products`;
DELETE FROM `offers`;
DELETE FROM `categories`;
DELETE FROM `gallery`;
DELETE FROM `customers`;
DELETE FROM `settings`;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------------
--  categories (16 rows)
-- ---------------------------------------------------------------------------
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (33, 'المندي', 'mandi', 'مندي على الطريقة اليمنية الأصيلة، يُطهى ببطء على الحطب.', NULL, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (34, 'المظبي', 'madhbi', 'مظبي يُدفن في الأرض حتى ينضج بعمق ونكهة لا تُنسى.', NULL, 20, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (35, 'المدفون', 'madoon', 'أطباق مدفونة في الحفرة بالطريقة التقليدية.', NULL, 30, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (36, 'الفحسة', 'fahsa', 'فحسة يمنية بمكونات طازجة ومكونات مجففة.', NULL, 40, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (37, 'السلتة', 'saltah', 'سلتة يمنية بطعم لا يُقاوم، تُقدَّم ساخنة.', NULL, 50, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (38, 'الشفوت', 'shafot', 'شفوت على الطريقة اليمنية التقليدية.', NULL, 60, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (39, 'المعصوب', 'maassob', 'معصوب يمني أصيل مع صوص السمك والبهارات.', NULL, 70, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (40, 'اللحوم', 'meats', 'لحوم مشوية ومطبوخة بطرق يمنية متنوعة.', NULL, 80, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (41, 'الدجاج', 'chicken', 'دجاج مشوي ومقرمش على مشاوي الفحم.', NULL, 90, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (42, 'الأسماك', 'fish', 'سمك وجبري طازج بأسلوب الساحل اليمني.', NULL, 100, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (43, 'الأكلات الشعبية', 'traditional', 'أكلات يمنية شعبية تُروى من جيل إلى جيل.', NULL, 110, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (44, 'الفطور', 'breakfast', 'بداية يوم يمنية دافئة بنكهة الأصالة.', NULL, 120, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (45, 'المقبلات', 'appetizers', 'بدايات شهية تفتح الشهية.', NULL, 130, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (46, 'السلطات', 'salads', 'سلطات طازجة تُحضّر يومياً.', NULL, 140, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (47, 'المشروبات', 'drinks', 'قهوة يمنية ومشروبات طازجة منوعة.', NULL, 150, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `categories` (`id`, `name`, `slug`, `description`, `image`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (48, 'الحلويات', 'desserts', 'حلويات شهية تُختم بها الوجبة.', NULL, 160, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');

-- ---------------------------------------------------------------------------
--  products (45 rows)
-- ---------------------------------------------------------------------------
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (93, 46, 'سلطة عربية', 'arabic-salad', 'خضار مشوية مع حمص وطماطم وصلصة لبن.', 'سلطة طازجة من الخضار الموسمية مع زيت الزيتون والليمون والبهارات اليمنية.\n\nالمكونات:\n- خضار طازجة\n- زيت زيتون\n- ليمون\n- ملح وبهارات\n- نعناع (حسب الطبق)\n- صنوبر', '25.00', NULL, 'ARABIC-SALAD', 'assets/images/dish-arabic-salad.webp', 10, 0, NULL, 0, 1, 0, NULL, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (94, 48, 'عرسية', 'arseeya', 'أرز بالحليب مع التمر وماء الورد.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '25.00', NULL, 'ARSEEYA', 'assets/images/sweet-arseeya.webp', 15, 0, NULL, 0, 1, 0, NULL, 20, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (95, 44, 'فطور يمني شامل', 'breakfast-thawr', 'تمر، خبز يمني، بيض، لبن وقهوة يمنية في طبق واحد.', 'فطور يمني تقليدي يُقدَّم مع الخبز الساخن والطحينة والبيض.\n\nالمكونات:\n- بيض\n- خبز يمني\n- طحينة\n- بصل\n- زيت\n- ملح وبهارات', '35.00', NULL, 'BREAKFAST-THAWR', 'assets/images/dish-breakfast-thawr.webp', 20, 0, NULL, 0, 1, 0, NULL, 30, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (96, 41, 'دجاج مشوي على الفحم', 'chicken-charcoal', 'نصف دجاجة مشوية على الفحم مع_power بهارات وقدونس.', 'دجاج طازج مشوي ببطء مع الطماطم والبصل والبهارات اليمنية، يُقدَّم ساخناً مع الأرز البسمتي وصلصة الطحينة.\n\nالمكونات:\n- دجاج طازج\n- أرز بسمتي\n- بهارات الفلفل اليماني\n- ثوم مجفف\n- طماطم وبصل\n- زيت وليمون', '70.00', NULL, 'CHICKEN-CHARCOAL', 'assets/images/dish-chicken-charcoal.webp', 25, 0, NULL, 0, 1, 0, NULL, 40, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (97, 41, 'أجنحة دجاج مقرمشة', 'chicken-wings', 'ست قطع أجنحة مقرمشة مع صوص الفلفل اليماني.', 'دجاج طازج مشوي ببطء مع الطماطم والبصل والبهارات اليمنية، يُقدَّم ساخناً مع الأرز البسمتي وصلصة الطحينة.\n\nالمكونات:\n- دجاج طازج\n- أرز بسمتي\n- بهارات الفلفل اليماني\n- ثوم مجفف\n- طماطم وبصل\n- زيت وليمون', '50.00', NULL, 'CHICKEN-WINGS', 'assets/images/dish-chicken-wings.webp', 25, 0, NULL, 0, 1, 0, NULL, 50, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (98, 41, 'دجاج مقرمش', 'crispy-chicken', 'قطع دجاج مقرمشة مع صلصة الثوم والبقدونس.', 'مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.\n\nالمكونات:\n- مكونات المقبلات\n- زيت زيتون\n- ليمون\n- فلفل اليماني\n- ملح\n- خبز مقلي (حسب الطبق)', '65.00', NULL, 'CRISPY-CHICKEN', 'assets/images/dish-crispy-chicken.webp', 25, 0, NULL, 0, 1, 0, NULL, 60, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (99, 45, 'تمر وجوز', 'dates-walnut', 'تمر برحي محشو بالجوز ومغموس بالقشطة.', 'مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.\n\nالمكونات:\n- مكونات المقبلات\n- زيت زيتون\n- ليمون\n- فلفل اليماني\n- ملح\n- خبز مقلي (حسب الطبق)', '25.00', NULL, 'DATES-WALNUT', 'assets/images/sweet-dates-walnut.webp', 15, 0, NULL, 0, 1, 0, NULL, 70, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (100, 44, 'بيض بالبهارات', 'eggs-spiced', 'بيض مسلوق مع بهارات وبصل وطماطم.', 'فطور يمني تقليدي يُقدَّم مع الخبز الساخن والطحينة والبيض.\n\nالمكونات:\n- بيض\n- خبز يمني\n- طحينة\n- بصل\n- زيت\n- ملح وبهارات', '30.00', NULL, 'EGGS-SPICED', 'assets/images/dish-eggs-spiced.webp', 20, 0, NULL, 0, 1, 0, NULL, 80, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (101, 44, 'بيض مقلي بالطحينة', 'eggs-tahini', 'بيض مقلي مقرمش يُقدَّم مع طحينة وخبز طازج.', 'فطور يمني تقليدي يُقدَّم مع الخبز الساخن والطحينة والبيض.\n\nالمكونات:\n- بيض\n- خبز يمني\n- طحينة\n- بصل\n- زيت\n- ملح وبهارات', '20.00', NULL, 'EGGS-TAHINI', 'assets/images/dish-eggs-tahini.webp', 20, 0, NULL, 0, 1, 0, NULL, 90, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (102, 36, 'فحسة دجاج', 'fahsa-chicken', 'دجاج مهروس مع المسخن والبصل، طعام شتوي دافئ.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '40.00', NULL, 'FAHSA-CHICKEN', 'assets/images/dish-fahsa-chicken.webp', 25, 0, NULL, 0, 1, 0, NULL, 100, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (103, 36, 'فحسة يمنية', 'fahsa-meat', 'لحم مهروس يُطبخ على نار هادئة مع المسخن ومرق مركز.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '45.00', NULL, 'FAHSA-MEAT', 'assets/images/dish-fahsa.webp', 25, 0, NULL, 1, 1, 0, NULL, 110, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (104, 48, 'فتة يمنية بالتمر', 'fatteh-dates', 'خبز مقرمش مع تمر وطحينة وبهارات دافئة.', 'حلوى يمنية أصيلة تُحضَّر في نهاية الوجبة، مع القهوة اليمنية.\n\nالمكونات:\n- مكونات الحلوى\n- دقيق\n- سكر\n- حليب\n- سمن\n- ماء ورد', '25.00', NULL, 'FATTEH-DATES', 'assets/images/dish-fatteh-dates.webp', 15, 0, NULL, 0, 1, 0, NULL, 120, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (105, 40, 'فتة لحم بالخبز', 'fatteh-meat', 'خبز مقرمش مع لحم مطبوخ وصلصة الطحينة والليمون.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '75.00', NULL, 'FATTEH-MEAT', 'assets/images/dish-fatteh-meat.webp', 35, 0, NULL, 0, 1, 0, NULL, 130, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (106, 46, 'سلطة فتوش', 'fattoush', 'خضار طازجة مع خبز مقرمش ودبس الرمان.', 'سلطة طازجة من الخضار الموسمية مع زيت الزيتون والليمون والبهارات اليمنية.\n\nالمكونات:\n- خضار طازجة\n- زيت زيتون\n- ليمون\n- ملح وبهارات\n- نعناع (حسب الطبق)\n- صنوبر', '30.00', NULL, 'FATTOUSH', 'assets/images/dish-fattoush.webp', 10, 0, NULL, 0, 1, 0, NULL, 140, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (107, 42, 'فيليه سمك بالليمون', 'fish-lemon', 'فيليه سمك طازج مشوي مع الليمون والطحينة.', 'سمك طازج يُشوى أو يُقلى حسب الوصفة، مع الثوم وزيت الزيتون والليمون والبقدونس، ويُقدَّم مع خبز أو أرز.\n\nالمكونات:\n- سمك طازج\n- أرز أو خبز\n- ثوم وزيت زيتون\n- ليمون وبقدونس\n- فلفل وطماطم\n- ملح البحر', '75.00', NULL, 'FISH-LEMON', 'assets/images/dish-fish-lemon.webp', 30, 0, NULL, 0, 1, 0, NULL, 150, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (108, 45, 'بطاطس مقرمشة', 'french-fries', 'بطاطس مقلية مقرمشة مع كاتشب أو طحينة.', 'مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.\n\nالمكونات:\n- مكونات المقبلات\n- زيت زيتون\n- ليمون\n- فلفل اليماني\n- ملح\n- خبز مقلي (حسب الطبق)', '20.00', NULL, 'FRENCH-FRIES', 'assets/images/dish-french-fries.webp', 15, 0, NULL, 0, 1, 0, NULL, 160, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (109, 42, 'سمك مشوي', 'grilled-fish', 'سمك كامل يُشوى على الفحم مع خضار مشوية.', 'سمك طازج يُشوى أو يُقلى حسب الوصفة، مع الثوم وزيت الزيتون والليمون والبقدونس، ويُقدَّم مع خبز أو أرز.\n\nالمكونات:\n- سمك طازج\n- أرز أو خبز\n- ثوم وزيت زيتون\n- ليمون وبقدونس\n- فلفل وطماطم\n- ملح البحر', '80.00', NULL, 'GRILLED-FISH', 'assets/images/dish-grilled-fish.webp', 30, 0, NULL, 0, 1, 0, NULL, 170, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (110, 40, 'لحم مشوي', 'grilled-meat', 'قطع لحم شاورما مشوية على الفحم مع بهارات وبصل.', 'لحم طازج يُشوى أو يُطهى ببطء مع بهارات يمنية أصيلة، ويُقدَّم مع الأرز البسمتي وقليل من الليمون.\n\nالمكونات:\n- لحم بقري أو غنم طازج\n- أرز بسمتي\n- ثوم مجفف\n- زيت زيتون\n- ملح وبهارات\n- ليمون', '110.00', NULL, 'GRILLED-MEAT', 'assets/images/dish-grilled-meat.webp', 35, 0, NULL, 0, 1, 0, NULL, 180, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (111, 45, 'حمص بالطحينة', 'hummus', 'حمص كريمي مع طحينة وزيت زيتون وحبة البركة.', 'مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.\n\nالمكونات:\n- مكونات المقبلات\n- زيت زيتون\n- ليمون\n- فلفل اليماني\n- ملح\n- خبز مقلي (حسب الطبق)', '25.00', NULL, 'HUMMUS', 'assets/images/dish-hummus.webp', 15, 0, NULL, 0, 1, 0, NULL, 190, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (112, 40, 'كباب يمني', 'kebab-yemeni', 'لحم مفروم بالبهارات يُشوى على الفحم ويُقدَّم مع خبز التنور.', 'لحم طازج يُشوى أو يُطهى ببطء مع بهارات يمنية أصيلة، ويُقدَّم مع الأرز البسمتي وقليل من الليمون.\n\nالمكونات:\n- لحم بقري أو غنم طازج\n- أرز بسمتي\n- ثوم مجفف\n- زيت زيتون\n- ملح وبهارات\n- ليمون', '80.00', NULL, 'KEBAB-YEMENI', 'assets/images/dish-kebab-yemeni.webp', 35, 0, NULL, 0, 1, 1, NULL, 200, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (113, 48, 'كنافة يمنية', 'kunafa', 'كنافة بالجبن مع القطر والفانيلا والفستق الحلبي.', 'حلوى يمنية أصيلة تُحضَّر في نهاية الوجبة، مع القهوة اليمنية.\n\nالمكونات:\n- مكونات الحلوى\n- دقيق\n- سكر\n- حليب\n- سمن\n- ماء ورد', '30.00', NULL, 'KUNAFA', 'assets/images/sweet-kunafa.webp', 15, 0, NULL, 0, 1, 0, NULL, 210, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (114, 43, 'شوربة عدس يمنية', 'lentil-soup', 'عدس مطبوخ بالبهارات مع البصل ودهن العسل.', 'مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.\n\nالمكونات:\n- مكونات المقبلات\n- زيت زيتون\n- ليمون\n- فلفل اليماني\n- ملح\n- خبز مقلي (حسب الطبق)', '25.00', NULL, 'LENTIL-SOUP', 'assets/images/dish-lentil-soup.webp', 40, 0, NULL, 0, 1, 0, NULL, 220, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (115, 39, 'معصوب دجاج', 'maassob-chicken', 'أرز بسمتي بالدجاج مع بصل مجفف وصلصة السمسم.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '50.00', NULL, 'MAASSOB-CHICKEN', 'assets/images/dish-maassob-chicken.webp', 20, 0, NULL, 0, 1, 0, NULL, 230, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (116, 39, 'معصوب لحم', 'maassob-meat', 'أرز بسمتي باللحم مع الزبيبوجوز الهند وصلصة السمسم.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '65.00', NULL, 'MAASSOB-MEAT', 'assets/images/dish-maassob-meat.webp', 20, 0, NULL, 0, 1, 0, NULL, 240, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (117, 34, 'مظبي دجاج', 'madhbi-chicken', 'دجاج يُشوى على الحطب مع بهارات الفلفل اليماني والبخار المتصاعد.', 'يُشوى الدجاج أو اللحم على الحطب داخل الفرن الأرضي مع بهارات الفلفل اليماني والثوم المجفف حتى يتشرب النكهة بعمق، ثم يُقدَّم مع الأرز البسمتي والبخار المتصاعد.\n\nالمكونات:\n- دجاج أو لحم\n- حطب للفرن الأرضي\n- بهارات الفلفل اليماني\n- أرز بسمتي\n- بصل وطماطم\n- ملح وزيت', '50.00', NULL, 'MADHBI-CHICKEN', 'assets/images/dish-madhbi-chicken.webp', 50, 0, NULL, 1, 1, 0, NULL, 250, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (118, 34, 'مظبي سمك', 'madhbi-fish', 'فيليه سمك طازج مشوي على الحطب مع بصل وطماطم.', 'يُشوى الدجاج أو اللحم على الحطب داخل الفرن الأرضي مع بهارات الفلفل اليماني والثوم المجفف حتى يتشرب النكهة بعمق، ثم يُقدَّم مع الأرز البسمتي والبخار المتصاعد.\n\nالمكونات:\n- دجاج أو لحم\n- حطب للفرن الأرضي\n- بهارات الفلفل اليماني\n- أرز بسمتي\n- بصل وطماطم\n- ملح وزيت', '70.00', NULL, 'MADHBI-FISH', 'assets/images/dish-madhbi-fish.webp', 50, 0, NULL, 0, 0, 0, NULL, 260, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (119, 34, 'مظبي لحم', 'madhbi-meat', 'قطع لحم طرية تُشوى على الحطب وتُقدَّم مع خبز التنور.', 'يُشوى الدجاج أو اللحم على الحطب داخل الفرن الأرضي مع بهارات الفلفل اليماني والثوم المجفف حتى يتشرب النكهة بعمق، ثم يُقدَّم مع الأرز البسمتي والبخار المتصاعد.\n\nالمكونات:\n- دجاج أو لحم\n- حطب للفرن الأرضي\n- بهارات الفلفل اليماني\n- أرز بسمتي\n- بصل وطماطم\n- ملح وزيت', '75.00', NULL, 'MADHBI-MEAT', 'assets/images/dish-madhbi-meat.webp', 50, 0, NULL, 0, 1, 0, NULL, 270, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (120, 33, 'مندي دجاج', 'madi-chicken', 'دجاج مندي طري مع أرز بسمتي بالبهارات اليمانية.', 'يبدأ تجهيز المندي من الساعات الأولى من الصباح، يُتبَّل اللحم بالثوم والزعتر والهيل ثم يُشوى على الفحم في فرن أرضي حتى ينضج ببطء ويحتفظ بعصير اللحم، بينما يُطهى الأرز بالبخار في قدر منفصل. يُقدَّم الطبق ساخناً مع صلصة الطحينة والليمون.\n\nالمكونات:\n- لحم أو دجاج طازج\n- أرز بسمتي\n- ثوم مجفف وزعتر بري\n- هيل أسود وفلفل يماني\n- زيت زيتون\n- ملح وليمون طازج', '65.00', NULL, 'MADI-CHICKEN', 'assets/images/dish-mandi-chicken.webp', 45, 0, NULL, 0, 1, 0, NULL, 280, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (121, 33, 'مندي ضأن', 'madi-lamb', 'قطع ضأن فاخرة تُشوى ببطيء وتُقدَّم مع الأرز والصوص.', 'يبدأ تجهيز المندي من الساعات الأولى من الصباح، يُتبَّل اللحم بالثوم والزعتر والهيل ثم يُشوى على الفحم في فرن أرضي حتى ينضج ببطء ويحتفظ بعصير اللحم، بينما يُطهى الأرز بالبخار في قدر منفصل. يُقدَّم الطبق ساخناً مع صلصة الطحينة والليمون.\n\nالمكونات:\n- لحم أو دجاج طازج\n- أرز بسمتي\n- ثوم مجفف وزعتر بري\n- هيل أسود وفلفل يماني\n- زيت زيتون\n- ملح وليمون طازج', '120.00', NULL, 'MADI-LAMB', 'assets/images/dish-mandi-lamb.webp', 45, 0, NULL, 0, 1, 0, NULL, 290, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (122, 33, 'مندي لحم', 'madi-meat', 'لحم بقري يُشوى على الفحم مع أرز بسمتي وبخار الفلفل اليماني.', 'يبدأ تجهيز المندي من الساعات الأولى من الصباح، يُتبَّل اللحم بالثوم والزعتر والهيل ثم يُشوى على الفحم في فرن أرضي حتى ينضج ببطء ويحتفظ بعصير اللحم، بينما يُطهى الأرز بالبخار في قدر منفصل. يُقدَّم الطبق ساخناً مع صلصة الطحينة والليمون.\n\nالمكونات:\n- لحم أو دجاج طازج\n- أرز بسمتي\n- ثوم مجفف وزعتر بري\n- هيل أسود وفلفل يماني\n- زيت زيتون\n- ملح وليمون طازج', '85.00', NULL, 'MADI-MEAT', 'assets/images/dish-mandi-meat.webp', 45, 0, NULL, 1, 1, 0, NULL, 300, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (123, 35, 'مدفون دجاج', 'madoon-chicken', 'دجاج مدفون ببطء مع أرز وخضار مطبوخة في الفرن الأرضي.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '70.00', NULL, 'MADOON-CHICKEN', 'assets/images/dish-madoon-chicken.webp', 55, 0, NULL, 0, 1, 0, NULL, 310, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (124, 35, 'مدفون لحم', 'madoon-meat', 'لحم يُدفن في حفرة الأرض مع البهارات ويُقدَّم ساخناً.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '95.00', NULL, 'MADOON-MEAT', 'assets/images/dish-madoon-meat.webp', 55, 0, NULL, 0, 1, 0, NULL, 320, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (125, 47, 'عصير مانجو طازج', 'mango-juice', 'مانجو طبيعي 100% بدون سكر مضاف.', 'مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.\n\nالمكونات:\n- مكونات المشروب\n- ماء\n- سكر\n- ثلج\n- حبوب محمصة\n- عسل (حسب المشروب)', '25.00', NULL, 'MANGO-JUICE', 'assets/images/drink-mango-juice.webp', 5, 0, NULL, 0, 1, 0, NULL, 330, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (126, 40, 'متبل دجاج', 'matbaj-chicken', 'دجاج مشوي مع الطماطم والبهارات الحارة وزيت الزيتون.', 'لحم طازج يُشوى أو يُطهى ببطء مع بهارات يمنية أصيلة، ويُقدَّم مع الأرز البسمتي وقليل من الليمون.\n\nالمكونات:\n- لحم بقري أو غنم طازج\n- أرز بسمتي\n- ثوم مجفف\n- زيت زيتون\n- ملح وبهارات\n- ليمون', '35.00', NULL, 'MATBAJ-CHICKEN', 'assets/images/dish-matbaj-chicken.webp', 35, 0, NULL, 0, 1, 1, NULL, 340, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (127, 37, 'سلتة دجاج', 'saltah-chicken', 'دجاج ببطء مع الخضار والمقبلات والطماطم.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '35.00', NULL, 'SALTAH-CHICKEN', 'assets/images/dish-saltah-chicken.webp', 30, 0, NULL, 0, 1, 0, NULL, 350, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (128, 37, 'سلتة يمنية', 'saltah-meat', 'لحم يُطبخ ببطء مع الخضار والمقبلات، طبق العائلات الأول.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '40.00', NULL, 'SALTAH-MEAT', 'assets/images/dish-saltah.webp', 30, 0, NULL, 1, 1, 0, NULL, 360, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (129, 38, 'شفوت دجاج', 'shafot-chicken', 'دجاج مشوي ببطء مع طماطم وبصل وبهارات يمنية أصيلة.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '70.00', NULL, 'SHAFOT-CHICKEN', 'assets/images/dish-shafot.webp', 35, 0, NULL, 1, 1, 0, NULL, 370, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (130, 38, 'شفوت لحم', 'shafot-meat', 'قطع لحم طرية تُشوى في الفرن الأرضي حتى النضج الكامل.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '95.00', NULL, 'SHAFOT-MEAT', 'assets/images/dish-shafot-meat.webp', 35, 0, NULL, 0, 1, 0, NULL, 380, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (131, 42, 'جمبري مقرمش', 'srimp', 'جمبري طازج مقرمش مع صلصة الثوم والليمون.', 'سمك طازج يُشوى أو يُقلى حسب الوصفة، مع الثوم وزيت الزيتون والليمون والبقدونس، ويُقدَّم مع خبز أو أرز.\n\nالمكونات:\n- سمك طازج\n- أرز أو خبز\n- ثوم وزيت زيتون\n- ليمون وبقدونس\n- فلفل وطماطم\n- ملح البحر', '95.00', NULL, 'SRIMP', 'assets/images/dish-srimp.webp', 30, 0, NULL, 0, 1, 1, NULL, 390, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (132, 47, 'شاي بلبن', 'tea-milk', 'شاي أحمر بالحليب على الطريقة اليمنية التقليدية.', 'مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.\n\nالمكونات:\n- مكونات المشروب\n- ماء\n- سكر\n- ثلج\n- حبوب محمصة\n- عسل (حسب المشروب)', '15.00', NULL, 'TEA-MILK', 'assets/images/drink-tea-milk.webp', 5, 0, NULL, 0, 1, 0, NULL, 400, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (133, 43, 'طبق الأكلات الشعبية', 'traditional-platter', 'تشكيلة من الأطباق البيوتية اليمنية في طبق واحد.', 'من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.\n\nالمكونات:\n- مكونات الطبق الشعبية\n- أرز بسمتي\n- بصل وطماطم\n- بهارات يمنية\n- مرق اللحم\n- زيت وليمون', '90.00', NULL, 'TRADITIONAL-PLATTER', 'assets/images/dish-traditional-platter.webp', 40, 0, NULL, 0, 1, 0, NULL, 410, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (134, 47, 'قهوة يمنية', 'yemeni-coffee', 'قهوة يمنية محمّصة بالهيل مع زبادي، تُقدَّم ساخنة.', 'مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.\n\nالمكونات:\n- مكونات المشروب\n- ماء\n- سكر\n- ثلج\n- حبوب محمصة\n- عسل (حسب المشروب)', '15.00', NULL, 'YEMENI-COFFEE', 'assets/images/drink-yemeni-coffee.webp', 5, 0, NULL, 0, 1, 0, NULL, 420, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (135, 46, 'سلطة يمنية', 'yemeni-salad', 'خضار طازجة مع بقدونس وليمون وصلصة بيضاء.', 'سلطة طازجة من الخضار الموسمية مع زيت الزيتون والليمون والبهارات اليمنية.\n\nالمكونات:\n- خضار طازجة\n- زيت زيتون\n- ليمون\n- ملح وبهارات\n- نعناع (حسب الطبق)\n- صنوبر', '25.00', NULL, 'YEMENI-SALAD', 'assets/images/dish-yemeni-salad.webp', 10, 0, NULL, 0, 1, 0, NULL, 430, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (136, 47, 'زبادي يمني', 'yogurt', 'زبادي طبيعي بارد مع العسل والمكسرات.', 'مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.\n\nالمكونات:\n- مكونات المشروب\n- ماء\n- سكر\n- ثلج\n- حبوب محمصة\n- عسل (حسب المشروب)', '15.00', NULL, 'YOGURT', 'assets/images/drink-yogurt.webp', 5, 0, NULL, 0, 1, 0, NULL, 440, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `short_description`, `description`, `price`, `sale_price`, `sku`, `image`, `preparation_time`, `track_stock`, `stock_qty`, `is_featured`, `is_available`, `is_spicy`, `calories`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (137, 48, 'زلابية', 'zalabiya', 'زلابية مقرمشة مغموسة بالقطر مع قليل من الليمون.', 'حلوى يمنية أصيلة تُحضَّر في نهاية الوجبة، مع القهوة اليمنية.\n\nالمكونات:\n- مكونات الحلوى\n- دقيق\n- سكر\n- حليب\n- سمن\n- ماء ورد', '20.00', NULL, 'ZALABIYA', 'assets/images/sweet-zalabiya.webp', 15, 0, NULL, 0, 1, 0, NULL, 450, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');

-- ---------------------------------------------------------------------------
--  product_options (128 rows)
-- ---------------------------------------------------------------------------
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (225, 102, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (226, 102, 'حجم كبير', 'size', '20.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (227, 102, 'حجم عائلي', 'size', '40.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (228, 103, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (229, 103, 'حجم كبير', 'size', '22.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (230, 103, 'حجم عائلي', 'size', '45.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (231, 115, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (232, 115, 'حجم كبير', 'size', '25.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (233, 115, 'حجم عائلي', 'size', '50.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (234, 116, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (235, 116, 'حجم كبير', 'size', '32.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (236, 116, 'حجم عائلي', 'size', '65.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (237, 117, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (238, 117, 'حجم كبير', 'size', '25.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (239, 117, 'حجم عائلي', 'size', '50.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (240, 118, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (241, 118, 'حجم كبير', 'size', '35.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (242, 118, 'حجم عائلي', 'size', '70.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (243, 119, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (244, 119, 'حجم كبير', 'size', '37.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (245, 119, 'حجم عائلي', 'size', '75.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (246, 120, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (247, 120, 'حجم كبير', 'size', '32.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (248, 120, 'حجم عائلي', 'size', '65.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (249, 121, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (250, 121, 'حجم كبير', 'size', '60.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (251, 121, 'حجم عائلي', 'size', '120.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (252, 122, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (253, 122, 'حجم كبير', 'size', '42.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (254, 122, 'حجم عائلي', 'size', '85.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (255, 123, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (256, 123, 'حجم كبير', 'size', '35.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (257, 123, 'حجم عائلي', 'size', '70.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (258, 124, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (259, 124, 'حجم كبير', 'size', '47.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (260, 124, 'حجم عائلي', 'size', '95.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (261, 127, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (262, 127, 'حجم كبير', 'size', '17.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (263, 127, 'حجم عائلي', 'size', '35.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (264, 128, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (265, 128, 'حجم كبير', 'size', '20.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (266, 128, 'حجم عائلي', 'size', '40.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (267, 129, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (268, 129, 'حجم كبير', 'size', '35.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (269, 129, 'حجم عائلي', 'size', '70.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (270, 130, 'حجم عادي', 'size', '0.00', 1, 1, 1, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (271, 130, 'حجم كبير', 'size', '47.50.00', 0, 1, 2, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (272, 130, 'حجم عائلي', 'size', '95.00', 0, 1, 3, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (273, 102, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (274, 102, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (275, 102, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (276, 102, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (277, 103, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (278, 103, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (279, 103, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (280, 103, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (281, 105, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (282, 105, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (283, 105, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (284, 105, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (285, 110, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (286, 110, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (287, 110, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (288, 110, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (289, 112, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (290, 112, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (291, 112, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (292, 112, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (293, 115, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (294, 115, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (295, 115, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (296, 115, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (297, 116, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (298, 116, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (299, 116, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (300, 116, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (301, 117, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (302, 117, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (303, 117, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (304, 117, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (305, 118, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (306, 118, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (307, 118, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (308, 118, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (309, 119, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (310, 119, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (311, 119, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (312, 119, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (313, 120, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (314, 120, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (315, 120, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (316, 120, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (317, 121, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (318, 121, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (319, 121, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (320, 121, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (321, 122, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (322, 122, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (323, 122, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (324, 122, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (325, 123, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (326, 123, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (327, 123, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (328, 123, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (329, 124, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (330, 124, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (331, 124, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (332, 124, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (333, 126, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (334, 126, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (335, 126, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (336, 126, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (337, 127, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (338, 127, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (339, 127, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (340, 127, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (341, 128, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (342, 128, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (343, 128, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (344, 128, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (345, 129, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (346, 129, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (347, 129, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (348, 129, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (349, 130, 'أرز إضافي', 'extra', '15.00', 0, 4, 10, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (350, 130, 'سلطة إضافية', 'extra', '10.00', 0, 4, 11, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (351, 130, 'صوص إضافي', 'extra', '5.00', 0, 4, 12, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `product_options` (`id`, `product_id`, `name`, `option_type`, `price`, `is_default`, `max_select`, `sort_order`, `status`, `created_at`, `updated_at`)
VALUES (352, 130, 'قهوة إضافية', 'extra', '8.00', 0, 4, 13, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');

-- ---------------------------------------------------------------------------
--  offers (3 rows)
-- ---------------------------------------------------------------------------
INSERT INTO `offers` (`id`, `title`, `slug`, `description`, `image`, `price`, `original_price`, `discount_type`, `discount_value`, `start_date`, `end_date`, `product_id`, `status`, `created_at`, `updated_at`)
VALUES (9, 'العرض العائلي', 'offer-family', 'عرض لفترة محدودة يشمل عدة أصناف مختارة من أفضل أطباقنا.\n\nيشمل العرض:\n- مندي لحم\n- أرز بسمتي\n- سلطة عربية\n- قهوة يمنية أو عصير', 'assets/images/offer-family.webp', '125.00', '160.00', 'fixed', '35.00', '2026-10-05', '2026-11-04', NULL, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `offers` (`id`, `title`, `slug`, `description`, `image`, `price`, `original_price`, `discount_type`, `discount_value`, `start_date`, `end_date`, `product_id`, `status`, `created_at`, `updated_at`)
VALUES (10, 'عرض المندي الجماعي', 'offer-group', 'عرض لفترة محدودة يشمل عدة أصناف مختارة من أفضل أطباقنا.\n\nيشمل العرض:\n- مندي ضأن\n- أرز بسمتي\n- مقبلات وسلطات\n- قهوة يمنية', 'assets/images/offer-group.webp', '199.00', '220.00', 'fixed', '21.00', '2026-10-05', '2026-11-04', NULL, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `offers` (`id`, `title`, `slug`, `description`, `image`, `price`, `original_price`, `discount_type`, `discount_value`, `start_date`, `end_date`, `product_id`, `status`, `created_at`, `updated_at`)
VALUES (11, 'عرض الغداء', 'offer-lunch', 'عرض لفترة محدودة يشمل عدة أصناف مختارة من أفضل أطباقنا.\n\nيشمل العرض:\n- مظبي دجاج\n- سلطة يمنية\n- شوربة عدس\n- تمر وجوز', 'assets/images/offer-lunch.webp', '75.00', '80.00', 'fixed', '5.00', '2026-10-05', '2026-11-04', NULL, 'active', '2026-10-05 00:21:23', '2026-10-05 00:21:23');

-- ---------------------------------------------------------------------------
--  gallery (4 rows)
-- ---------------------------------------------------------------------------
INSERT INTO `gallery` (`id`, `title`, `image`, `description`, `sort_order`, `status`, `created_at`)
VALUES (9, 'الجلسات الداخلية المكيّفة', 'assets/images/gallery-seating.webp', 'الجلسات الداخلية المكيّفة مع طاولات مريحة.', 10, 'active', '2026-10-05 00:21:23');
INSERT INTO `gallery` (`id`, `title`, `image`, `description`, `sort_order`, `status`, `created_at`)
VALUES (10, 'واجهة المطعم من الخارج', 'assets/images/gallery-front.webp', 'واجهة المطعم من الخارج في المساء.', 20, 'active', '2026-10-05 00:21:23');
INSERT INTO `gallery` (`id`, `title`, `image`, `description`, `sort_order`, `status`, `created_at`)
VALUES (11, 'مطبخ المطعم أثناء التحضير', 'assets/images/gallery-kitchen.webp', 'مطبخ المطعم أثناء تحضير الأطباق.', 30, 'active', '2026-10-05 00:21:23');
INSERT INTO `gallery` (`id`, `title`, `image`, `description`, `sort_order`, `status`, `created_at`)
VALUES (12, 'أطباقنا على الطاولة', 'assets/images/gallery-dishes.webp', 'أطباقنا على الطاولة بعد التقديم.', 40, 'active', '2026-10-05 00:21:23');

-- ---------------------------------------------------------------------------
--  settings (23 rows)
-- ---------------------------------------------------------------------------
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (47, 'restaurant_name', 'مطعم اليمن الأصيل', 'general', 'اسم المطعم', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (48, 'tagline', 'مطبخ يمني أصيل — مندي ومظبي وفحسة', 'general', 'الشعار', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (49, 'currency_label', 'ر.س', 'general', 'رمز العملة', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (50, 'phone', '+966501234567', 'contact', 'رقم الهاتف', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (51, 'whatsapp', '966501234567', 'contact', 'رقم واتساب', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (52, 'whatsapp_url', 'https://wa.me/966501234567', 'contact', 'رابط واتساب', 'url', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (53, 'email', 'info@almonyemen.com', 'contact', 'البريد الإلكتروني', 'email', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (54, 'address', 'العلا، المملكة العربية السعودية', 'contact', 'العنوان', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (55, 'working_hours', 'السبت - الخميس: 12:00 م - 11:00 م', 'contact', 'ساعات العمل', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (56, 'delivery_fee', '5', 'orders', 'رسوم التوصيل', 'number', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (57, 'free_delivery_over', '150', 'orders', 'توصيل مجاني فوق', 'number', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (58, 'min_order', '30', 'orders', 'الحد الأدنى للطلب', 'number', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (59, 'tax_rate', '0', 'orders', 'نسبة الضريبة %', 'number', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (60, 'coupon_code', '', 'orders', 'كود الخصم', 'text', 1, NULL, '2026-10-05 00:21:23', '2026-10-05 00:21:23');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (61, 'coupon_percent', '0', 'orders', 'نسبة الخصم %', 'number', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (62, 'reservation_max_guests', '20', 'reservations', 'أقصى عدد ضيوف', 'number', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (63, 'reservation_min_hours', '2', 'reservations', 'أقل مهلة قبل الحجز (ساعات)', 'number', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (64, 'reservation_slots', '12:00,13:00,14:00,19:00,20:00,21:00', 'reservations', 'أوقات الحجز', 'text', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (65, 'hero_countdown_end', '2026-10-12 23:59:59', 'general', 'نهاية عدّاد الصفحة الرئيسية', 'text', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (66, 'instagram_url', 'https://instagram.com/', 'social', 'إنستغرام', 'url', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (67, 'facebook_url', 'https://facebook.com/', 'social', 'فيسبوك', 'url', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (68, 'twitter_url', 'https://twitter.com/', 'social', 'تويتر', 'url', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');
INSERT INTO `settings` (`id`, `setting_key`, `setting_value`, `setting_group`, `label`, `input_type`, `is_public`, `updated_by`, `updated_at`, `created_at`)
VALUES (69, 'tiktok_url', 'https://tiktok.com/', 'social', 'تيك توك', 'url', 1, NULL, '2026-10-05 00:21:24', '2026-10-05 00:21:24');

-- ---------------------------------------------------------------------------
--  users
--  لا يُضمَّن أي حساب أو كلمة مرور افتراضية في هذا الملف.
--  أنشئ المدير عبر build_seed.php مع متغيرات SEED_ADMIN_*.
-- ---------------------------------------------------------------------------

