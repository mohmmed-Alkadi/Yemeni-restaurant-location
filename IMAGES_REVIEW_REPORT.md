# تقرير إصلاح صور الأطعمة

**التاريخ:** 2026-10-09

## الملخّص
- عدد ملفات الصور: **78** (كلها موجودة، **لا روابط معطلة**).
- الصور مرتبطة بالأطباق **صراحةً بالمعرّف** (`product.image` حسب `id`) في القائمة والعروض والسلة والبحث — فلا خلط عند التصفية/الفرز.
- اكتُشفت **9 مجموعات صور مكرّرة بالبايت**، أغلبها تعرض **طبقًا مختلفًا تمامًا** عن الطبق المطلوب.
- المصدر الأصلي للصور (Openverse) اختير **آليًا بالعنوان دون معاينة بصرية**، وهذا سبب الخلل (معترف به في `assets/images/ATTRIBUTIONS.md`).

> **قيد مهم:** الأداة الحالية لا تستطيع **رؤية الصور** للتأكد البصري من التطابق. لذلك لم أختر صورًا بديلة «مطابقة» قد تكون خاطئة مجددًا، بل أزلت الصور المضلّلة ووضعت بديلًا أنيقًا محايدًا، وأدرجت الأطباق للمراجعة/الاعتماد البشري.

## أولًا: المكرّرات المؤكدة (نفس الملف لأطباق مختلفة)
| الصورة المشتركة | الأطباق | الحكم |
|---|---|---|
| `dish-fahsa-chicken` = `dish-saltah-chicken` | فحسة دجاج / سلتة دجاج | خاطئ |
| `dish-fatteh-meat` = `dish-saltah` = `dish-shafot-meat` | فتة لحم / سلتة / شفوت لحم | خاطئ |
| `dish-fattoush` = `dish-shafot` | سلطة فتوش / شفوت دجاج | خاطئ |
| `dish-hummus` = `dish-matbaj-chicken` | حمص / متبل دجاج | خاطئ |
| `dish-mandi-chicken` = `dish-mandi-meat` | مندي دجاج / مندي لحم | خاطئ |
| `dish-fatteh-dates` = `sweet-dates-walnut` | فتة بالتمر / تمر وجوز | خاطئ |
| `sweet-kunafa` = `sweet-zalabiya` | كنافة / زلابية | خاطئ |
| `category-main-dishes` = `category-traditional` | بطاقتا تصنيف | مؤقت |
| `category-mandi` = `hero-yemeni-food` | بطاقة مندي / الهيرو | مكرر |

## ثانيًا: ما تم تنفيذه فعليًا
1. نسخة احتياطية كاملة للملفات الأصلية في **`_image_backups/`** (18 ملفًا) — لم يُحذف أي أصل.
2. استبدال **18 ملفًا** ببديل مؤقت أنيق (نفس تصميم `placeholder.svg`: إطار ذهبي + طبق + نص «صورة غير متوفرة») مُحوّل إلى `.webp` بنفس الاسم والمقاس، حتى يمكن لاحقًا وضع الصورة الحقيقية على نفس المسار بلا أي تعديل كود:
   - أطباق: `dish-saltah`, `dish-fahsa`, `dish-fahsa-chicken`, `dish-saltah-chicken`, `dish-fatteh-meat`, `dish-fatteh-dates`, `dish-shafot`, `dish-shafot-meat`, `dish-matbaj-chicken`, `dish-mandi-chicken`, `dish-madhbi-meat`.
   - حلويات/مشروبات: `sweet-zalabiya`, `drink-mango-juice`.
   - تصنيفات/صفحات: `category-traditional`, `category-mandi`, `category-drinks`, `quality-spices`, `offer-lunch`.
3. التأكد من وجود **بديل تلقائي عند فشل التحميل** (موجود مسبقًا: `initImageFallback()` في `assets/js/main.js:4070` — يلتقط أي خطأ تحميل ويضع صورة بديلة)، فالآن لا تظهر صورة مكسورة أو فراغ.
4. توثيق كل ذلك في `assets/images/ATTRIBUTIONS.md`.

## ثالثًا: ما يحتاج اعتماد الإدارة (صور رسمية)
الملفات الثمانية عشر أعلاه، إضافةً إلى المشكوك فيها:
`dish-hummus`, `dish-fattoush`, `dish-arabic-salad`, `dish-maassob-chicken`, `dish-maassob-meat`, `dish-kebab-yemeni`, `dish-grilled-meat`.

## رابعًا: كيف تستبدل بصورة رسمية
- ضع الصورة الحقيقية بنفس اسم الملف ومسار `assets/images/` (مثل `assets/images/dish-saltah.webp`) وستُعرض تلقائيًا.
- للاسترجاع: انسخ من `_image_backups/` إلى `assets/images/`.
- المقاسات الحالية: صور القائمة `480×360`، التصنيفات/الهيرو `800×600` (نسبة 4:3 مع `object-fit: cover`).
