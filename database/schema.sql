-- =============================================================================
--  database/schema.sql
--  مطعم اليمن الأصيل — مخطط قاعدة البيانات
--  MySQL 8+ / MariaDB 10.4+  |  InnoDB  |  utf8mb4 / utf8mb4_unicode_ci
-- =============================================================================
--
--  الاستيراد (حدّد القاعدة بنفسك — لا يحتوي الملف على USE):
--      mysql -u root -p restaurant_db < database/schema.sql
--
--  إن كانت القاعدة غير موجودة، أنشئها أولاً:
--      mysql -u root -p -e "CREATE DATABASE restaurant_db
--          CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
--      أو اضبط DB_DATABASE في .env وسيُنشئها config/database.php تلقائياً.
--
--  تحذير: الملف يستخدم DROP TABLE IF EXISTS — الاستيراد يمسح الجداول.
--  ثم استورد بيانات البداية:
--      mysql -u root -p restaurant_db < database/seed.sql
--
--  كل الجداول: ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
--  ترتيب الإنشاء يحترم المفاتيح الأجنبية (FK).
-- =============================================================================

SET NAMES utf8mb4;
SET time_zone = '+03:00';
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

-- التوقيع: منع تعديل بيانات الجدول يدوياً خارج التطبيق
SET @OLD_FOREIGN_KEY_CHECKS = @@FOREIGN_KEY_CHECKS;

-- =============================================================================
--  1) users — المستخدمون الإداريون
-- =============================================================================

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id`            INT UNSIGNED    NOT NULL AUTO_INCREMENT,
    `name`          VARCHAR(120)    NOT NULL,
    `email`         VARCHAR(190)    NOT NULL,
    `password`      VARCHAR(255)    NOT NULL COMMENT 'password_hash() — لا يُخزن كنص صريح',
    `role`          ENUM('super_admin','admin','manager','editor')
                                    NOT NULL DEFAULT 'editor',
    `status`        ENUM('active','inactive')
                                    NOT NULL DEFAULT 'active',
    `last_login_at` DATETIME        NULL DEFAULT NULL,
    `created_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`    TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP
                                    ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='المستخدمون الإداريون';

-- =============================================================================
--  2) customers — عملاء المطعم
-- =============================================================================

DROP TABLE IF EXISTS `customers`;
CREATE TABLE `customers` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(120)  NOT NULL,
    `phone`      VARCHAR(30)   NOT NULL,
    `email`      VARCHAR(190)  NULL DEFAULT NULL,
    `address`    VARCHAR(255)  NULL DEFAULT NULL,
    `notes`      TEXT          NULL DEFAULT NULL,
    `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_customers_phone` (`phone`),
    KEY `idx_customers_name` (`name`),
    KEY `idx_customers_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='عملاء المطعم';

-- =============================================================================
--  3) categories — تصنيفات الطعام
-- =============================================================================

DROP TABLE IF EXISTS `categories`;
CREATE TABLE `categories` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`        VARCHAR(120)  NOT NULL,
    `slug`        VARCHAR(140)  NOT NULL,
    `description` TEXT          NULL DEFAULT NULL,
    `image`       VARCHAR(255)  NULL DEFAULT NULL,
    `sort_order`  SMALLINT      NOT NULL DEFAULT 0,
    `status`      ENUM('active','inactive')
                                NOT NULL DEFAULT 'active',
    `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_slug` (`slug`),
    KEY `idx_categories_status_sort` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='تصنيفات الطعام';

-- =============================================================================
--  4) products — المنتجات
-- =============================================================================

DROP TABLE IF EXISTS `products`;
CREATE TABLE `products` (
    `id`                INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `category_id`       INT UNSIGNED   NULL DEFAULT NULL
                        COMMENT 'NULL = غير مصنّف',
    `name`              VARCHAR(160)   NOT NULL,
    `slug`              VARCHAR(180)   NOT NULL,
    `short_description` VARCHAR(255)   NULL DEFAULT NULL,
    `description`       TEXT           NULL DEFAULT NULL,
    `price`             DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `sale_price`        DECIMAL(10,2)  NULL DEFAULT NULL
                        COMMENT 'السعر بعد الخصم؛ NULL = بدون خصم',
    `sku`               VARCHAR(40)    NULL DEFAULT NULL,
    `image`             VARCHAR(255)   NULL DEFAULT NULL,
    `preparation_time`  SMALLINT UNSIGNED NOT NULL DEFAULT 20
                        COMMENT 'بالدقائق',
    `track_stock`       TINYINT(1)     NOT NULL DEFAULT 0
                        COMMENT '1 = تُدار الكمية المخزنية',
    `stock_qty`         INT            NULL DEFAULT NULL
                        COMMENT 'NULL = مخزون غير مُدار',
    `is_featured`       TINYINT(1)     NOT NULL DEFAULT 0,
    `is_available`      TINYINT(1)     NOT NULL DEFAULT 1,
    `is_spicy`          TINYINT(1)     NOT NULL DEFAULT 0,
    `calories`          SMALLINT UNSIGNED NULL DEFAULT NULL,
    `sort_order`        SMALLINT       NOT NULL DEFAULT 0,
    `status`            ENUM('active','inactive')
                                       NOT NULL DEFAULT 'active',
    `created_at`        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`        TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                       ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_slug` (`slug`),
    KEY `idx_products_category` (`category_id`),
    KEY `idx_products_status_available` (`status`, `is_available`),
    KEY `idx_products_featured` (`is_featured`, `status`),
    KEY `idx_products_price` (`price`),
    KEY `idx_products_sort` (`sort_order`),
    CONSTRAINT `fk_products_category`
        FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='منتجات القائمة';

-- =============================================================================
--  5) product_options — خيارات المنتج (حجم / إضافات / صوص ...)
-- =============================================================================

DROP TABLE IF EXISTS `product_options`;
CREATE TABLE `product_options` (
    `id`          INT UNSIGNED          NOT NULL AUTO_INCREMENT,
    `product_id`  INT UNSIGNED          NOT NULL,
    `name`        VARCHAR(120)          NOT NULL,
    `option_type` ENUM('size','extra','sauce','drink','quantity')
                                     NOT NULL DEFAULT 'extra',
    `price`       DECIMAL(10,2)         NOT NULL DEFAULT 0.00
                  COMMENT 'سعر إضافي؛ 0 = بدون زيادة',
    `is_default`  TINYINT(1)            NOT NULL DEFAULT 0,
    `max_select`  TINYINT UNSIGNED      NOT NULL DEFAULT 1
                  COMMENT 'الحد الأقصى للاختيار داخل نفس النوع',
    `sort_order`  SMALLINT              NOT NULL DEFAULT 0,
    `status`      ENUM('active','inactive')
                                     NOT NULL DEFAULT 'active',
    `created_at`  TIMESTAMP             NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP             NOT NULL DEFAULT CURRENT_TIMESTAMP
                                     ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_options_product` (`product_id`, `status`, `sort_order`),
    KEY `idx_options_type` (`option_type`),
    CONSTRAINT `fk_options_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='خيارات وإضافات المنتج';

-- =============================================================================
--  6) offers — العروض
-- =============================================================================

DROP TABLE IF EXISTS `offers`;
CREATE TABLE `offers` (
    `id`             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `title`          VARCHAR(160)   NOT NULL,
    `slug`           VARCHAR(180)   NOT NULL,
    `description`    TEXT           NULL DEFAULT NULL,
    `image`          VARCHAR(255)   NULL DEFAULT NULL,
    `price`          DECIMAL(10,2)  NULL DEFAULT NULL
                     COMMENT 'سعر العرض النهائي (للعروض المجمّعة). NULL = يُحسب من المنتج المرتبط',
    `original_price` DECIMAL(10,2)  NULL DEFAULT NULL
                     COMMENT 'السعر قبل الخصم — للعرض التوضيحي فقط',
    `discount_type`  ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    `discount_value` DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `start_date`     DATE           NULL DEFAULT NULL,
    `end_date`       DATE           NULL DEFAULT NULL
                     COMMENT 'يُستخدم كـ data-countdown-end في الواجهة',
    `product_id`     INT UNSIGNED   NULL DEFAULT NULL
                     COMMENT 'اختياري: عرض مرتبط بمنتج',
    `status`         ENUM('active','inactive')
                                      NOT NULL DEFAULT 'active',
    `created_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                      ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_offers_slug` (`slug`),
    KEY `idx_offers_status_dates` (`status`, `start_date`, `end_date`),
    KEY `idx_offers_product` (`product_id`),
    CONSTRAINT `fk_offers_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='عروض المطعم';

-- =============================================================================
--  7) gallery — معرض الصور
-- =============================================================================

DROP TABLE IF EXISTS `gallery`;
CREATE TABLE `gallery` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `title`       VARCHAR(160)  NOT NULL,
    `image`       VARCHAR(255)  NOT NULL,
    `description` VARCHAR(255)  NULL DEFAULT NULL,
    `sort_order`  SMALLINT      NOT NULL DEFAULT 0,
    `status`      ENUM('active','inactive')
                                NOT NULL DEFAULT 'active',
    `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_gallery_status_sort` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='صور معرض المطعم';

-- =============================================================================
--  8) customers — (مُعرّف مسبقاً) ثم الطلبات
-- =============================================================================

DROP TABLE IF EXISTS `orders`;
CREATE TABLE `orders` (
    `id`              INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `order_number`    VARCHAR(24)    NOT NULL COMMENT 'ORD-2026-000001',
    `customer_id`     INT UNSIGNED   NULL DEFAULT NULL,
    `customer_name`   VARCHAR(120)   NOT NULL,
    `customer_phone`  VARCHAR(30)    NOT NULL,
    `customer_email`  VARCHAR(190)   NULL DEFAULT NULL,
    `customer_address` VARCHAR(255)  NULL DEFAULT NULL,
    `subtotal`        DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `discount`        DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `tax_amount`      DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `tax_rate`        DECIMAL(5,2)   NOT NULL DEFAULT 0.00,
    `delivery_fee`    DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `total`           DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `coupon_code`     VARCHAR(40)    NULL DEFAULT NULL,
    `payment_method`  ENUM('cash_on_delivery','pay_in_restaurant','online')
                                       NOT NULL DEFAULT 'cash_on_delivery',
    `payment_status`  ENUM('unpaid','paid','refunded')
                                       NOT NULL DEFAULT 'unpaid',
    `order_status`    ENUM('pending','confirmed','preparing','ready',
                            'out_for_delivery','completed','cancelled')
                                       NOT NULL DEFAULT 'pending',
    `notes`           VARCHAR(500)   NULL DEFAULT NULL,
    `source`          VARCHAR(20)    NOT NULL DEFAULT 'web',
    `ip_address`      VARBINARY(16)  NULL DEFAULT NULL,
    `user_agent`      VARCHAR(255)   NULL DEFAULT NULL,
    `created_at`      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                       ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_orders_number` (`order_number`),
    KEY `idx_orders_customer` (`customer_id`),
    KEY `idx_orders_status` (`order_status`),
    KEY `idx_orders_created` (`created_at`),
    KEY `idx_orders_phone` (`customer_phone`),
    CONSTRAINT `fk_orders_customer`
        FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='الطلبات';

-- =============================================================================
--  9) order_items — تفاصيل الطلب
-- =============================================================================

DROP TABLE IF EXISTS `order_items`;
CREATE TABLE `order_items` (
    `id`           INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `order_id`     INT UNSIGNED   NOT NULL,
    `product_id`   INT UNSIGNED   NULL DEFAULT NULL,
    `product_name` VARCHAR(160)   NOT NULL COMMENT 'نسخة زمنية من الاسم',
    `product_image` VARCHAR(255)  NULL DEFAULT NULL,
    `quantity`     SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `unit_price`   DECIMAL(10,2)  NOT NULL DEFAULT 0.00 COMMENT 'السعر من الخادم',
    `total`        DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `options_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00
                   COMMENT 'مجموع أسعار الخيارات المختارة',
    `options`      TEXT           NULL DEFAULT NULL
                   COMMENT 'JSON: [{"id":..,"name":..,"type":..,"price":..}]',
    `product_sku`  VARCHAR(40)    NULL DEFAULT NULL,
    `notes`        VARCHAR(500)   NULL DEFAULT NULL,
    `created_at`   TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_items_order` (`order_id`),
    KEY `idx_items_product` (`product_id`),
    CONSTRAINT `fk_items_order`
        FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_items_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='بنود الطلب';

-- =============================================================================
--  10) reservations — الحجوزات
-- =============================================================================

DROP TABLE IF EXISTS `reservations`;
CREATE TABLE `reservations` (
    `id`              INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `reference`       VARCHAR(20)   NOT NULL DEFAULT '' COMMENT 'RSV-xxxxxx',
    `customer_id`     INT UNSIGNED  NULL DEFAULT NULL,
    `name`            VARCHAR(120)  NOT NULL,
    `phone`           VARCHAR(30)   NOT NULL,
    `email`           VARCHAR(190)  NULL DEFAULT NULL,
    `reservation_date` DATE         NOT NULL,
    `reservation_time` TIME         NOT NULL,
    `guests`          TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `table_type`      ENUM('regular','family','private','outdoor')
                                   NOT NULL DEFAULT 'regular',
    `occasion`        VARCHAR(40)   NULL DEFAULT NULL,
    `notes`           VARCHAR(1000) NULL DEFAULT NULL,
    `status`          ENUM('pending','confirmed','completed','cancelled')
                                   NOT NULL DEFAULT 'pending',
    `admin_notes`     VARCHAR(500)  NULL DEFAULT NULL,
    `created_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_reservations_reference` (`reference`),
    KEY `idx_reservations_date` (`reservation_date`),
    KEY `idx_reservations_status` (`status`),
    KEY `idx_reservations_phone` (`phone`),
    KEY `idx_reservations_customer` (`customer_id`),
    CONSTRAINT `fk_reservations_customer`
        FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='حجوزات الطاولات';

-- =============================================================================
--  11) reviews — التقييمات (تبدأ pending ولا تظهر إلا بعد الموافقة)
-- =============================================================================

DROP TABLE IF EXISTS `reviews`;
CREATE TABLE `reviews` (
    `id`             INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `customer_name`  VARCHAR(120)   NOT NULL,
    `customer_id`    INT UNSIGNED   NULL DEFAULT NULL,
    `product_id`     INT UNSIGNED   NULL DEFAULT NULL,
    `rating`         TINYINT UNSIGNED NOT NULL DEFAULT 5,
    `comment`        VARCHAR(1000)  NULL DEFAULT NULL,
    `status`         ENUM('pending','approved','rejected')
                                    NOT NULL DEFAULT 'pending',
    `ip_address`     VARBINARY(16)  NULL DEFAULT NULL,
    `created_at`     TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_reviews_status` (`status`, `created_at`),
    KEY `idx_reviews_product` (`product_id`, `status`),
    KEY `idx_reviews_customer` (`customer_id`),
    CONSTRAINT `chk_reviews_rating` CHECK (`rating` BETWEEN 1 AND 5),
    CONSTRAINT `fk_reviews_customer`
        FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_reviews_product`
        FOREIGN KEY (`product_id`) REFERENCES `products` (`id`)
        ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='تقييمات الزوار';

-- =============================================================================
--  12) contact_messages — رسائل نموذج التواصل
-- =============================================================================

DROP TABLE IF EXISTS `contact_messages`;
CREATE TABLE `contact_messages` (
    `id`         INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `name`       VARCHAR(120)  NOT NULL,
    `email`      VARCHAR(190)  NOT NULL,
    `phone`      VARCHAR(30)   NULL DEFAULT NULL,
    `subject`    VARCHAR(60)   NOT NULL DEFAULT 'other',
    `message`    TEXT          NOT NULL,
    `status`     ENUM('new','read','replied','archived')
                                NOT NULL DEFAULT 'new',
    `ip_address` VARBINARY(16) NULL DEFAULT NULL,
    `created_at` TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_messages_status` (`status`, `created_at`),
    KEY `idx_messages_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='رسائل نموذج التواصل';

-- =============================================================================
--  13) settings — إعدادات الموقع (key/value)
-- =============================================================================

DROP TABLE IF EXISTS `settings`;
CREATE TABLE `settings` (
    `id`            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `setting_key`   VARCHAR(100)   NOT NULL,
    `setting_value` TEXT           NULL DEFAULT NULL,
    `setting_group` VARCHAR(50)    NOT NULL DEFAULT 'general',
    `label`         VARCHAR(150)   NULL DEFAULT NULL COMMENT 'عنوان الحقل في لوحة الإدارة',
    `input_type`    VARCHAR(20)    NOT NULL DEFAULT 'text'
                    COMMENT 'text | textarea | number | email | url | color',
    `is_public`     TINYINT(1)     NOT NULL DEFAULT 1
                    COMMENT '0 = لا يُقرأ في الواجهة العامة',
    `updated_by`    INT UNSIGNED   NULL DEFAULT NULL,
    `updated_at`    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP
                                   ON UPDATE CURRENT_TIMESTAMP,
    `created_at`    TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_settings_key` (`setting_key`),
    KEY `idx_settings_group` (`setting_group`),
    KEY `idx_settings_public` (`is_public`),
    CONSTRAINT `fk_settings_user`
        FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='إعدادات الموقع القابلة للتعديل من اللوحة';

-- =============================================================================
--  14) activity_log — سجل إجراءات الإدارة (متوافق مع Phase 1 البسيط)
-- =============================================================================

DROP TABLE IF EXISTS `activity_log`;
CREATE TABLE `activity_log` (
    `id`         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id`    INT UNSIGNED    NULL DEFAULT NULL,
    `action`     VARCHAR(60)     NOT NULL,
    `entity`     VARCHAR(60)     NULL DEFAULT NULL,
    `entity_id`  INT UNSIGNED    NULL DEFAULT NULL,
    `details`    VARCHAR(500)    NULL DEFAULT NULL,
    `ip_address` VARCHAR(45)     NULL DEFAULT NULL,
    `created_at` TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_log_user` (`user_id`),
    KEY `idx_log_entity` (`entity`, `entity_id`),
    KEY `idx_log_created` (`created_at`),
    CONSTRAINT `fk_log_user`
        FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
        ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='سجل إجراءات الإدارة';

SET FOREIGN_KEY_CHECKS = @OLD_FOREIGN_KEY_CHECKS;

-- =============================================================================
--  ملاحظات
--  - كل الأسعار DECIMAL(10,2) وتُخزَّن بلا رمز عملة (الرمز في طبقة العرض).
--  - order_items.unit_price هو السعر المعتمد من الخادم وقت إنشاء الطلب، ولا
--    يُؤخذ من المتصفح إطلاقاً.
--  - reviews.ip_address من نوع VARBINARY(16) لتخزين INET6_ATON بسلامة.
-- =============================================================================

-- =============================================================================
--  13) favorites
-- =============================================================================

DROP TABLE IF EXISTS `favorites`;
CREATE TABLE `favorites` (
    `id`          INT UNSIGNED  NOT NULL AUTO_INCREMENT,
    `customer_id` INT UNSIGNED  NOT NULL,
    `product_id`  INT UNSIGNED  NOT NULL,
    `created_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_favorites_customer_product` (`customer_id`, `product_id`),
    KEY `idx_favorites_customer` (`customer_id`),
    KEY `idx_favorites_product` (`product_id`),
    CONSTRAINT `fk_favorites_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_favorites_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Favorites for registered customers';

-- =============================================================================
--  14) payments
-- =============================================================================

DROP TABLE IF EXISTS `payments`;
CREATE TABLE `payments` (
    `id`              INT UNSIGNED   NOT NULL AUTO_INCREMENT,
    `order_id`        INT UNSIGNED   NOT NULL,
    `payment_method`  ENUM('cash_on_delivery','pay_in_restaurant','online') NOT NULL DEFAULT 'online',
    `payment_status`  ENUM('pending','paid','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
    `transaction_id`  VARCHAR(120)    NULL DEFAULT NULL,
    `gateway`         VARCHAR(40)     NULL DEFAULT NULL,
    `amount`          DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    `currency`        VARCHAR(10)     NULL DEFAULT NULL,
    `paid_at`         DATETIME        NULL DEFAULT NULL,
    `failure_reason`  VARCHAR(255)    NULL DEFAULT NULL,
    `meta`            TEXT            NULL DEFAULT NULL,
    `created_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`      TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_payments_order` (`order_id`),
    KEY `idx_payments_status` (`payment_status`),
    KEY `idx_payments_txn` (`transaction_id`),
    CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
  COMMENT='Payment records (prepared for online payment)';

