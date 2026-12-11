/*!
 * ============================================================================
 *  مطعم اليمن الأصيل — assets/js/main.js
 *  المرحلة الثالثة: JavaScript للواجهة والتفاعل فقط (Vanilla JS)
 * ----------------------------------------------------------------------------
 *  • لا PHP  • لا MySQL  • لا Backend  • لا API  •  لا مكتبات خارجية
 *  • كل الوظائف الأساسية (التنقل، الفلاتر، النماذج) تعمل بـ HTML/CSS وحدهما،
 *    و JavaScript طبقة تحسين فوقها.
 *  • السلة تُحفظ في localStorage فقط (لا بيانات حساسة ولا دفع).
 *  • البيانات التجريبية (MOCK_PRODUCTS / SIZE_MULTIPLIERS / EXTRA_PRICES)
 *    موضوعة في مكان واحد لتسهيل استبدالها ببيانات PHP/MySQL لاحقاً.
 * ============================================================================
 */

(function () {
    'use strict';

    /* =========================================================================
     * 1) الثوابت والبيانات التجريبية
     * ========================================================================= */

    const STORAGE_KEY = 'aly_restaurant_cart_v1';
    const DELIVERY_FEE = 0;               /* مؤقت — الحساب الحقيقي في الخادم */
    const CURRENCY = 'ر.س';
    const MAX_QUANTITY = 99;
    const MIN_QUANTITY = 1;
    const NO_RESULTS_MESSAGE = 'لم نجد أطباقاً مطابقة لبحثك.';
    const CART_EMPTY_MESSAGE = 'سلة الطلبات فارغة.';

    /* التصنيفات — مصدر واحد للحقيقة (تغذّي أزرار الفلترة والـ select معاً)
     *
     * مطابقة تماماً لجدول categories في قاعدة البيانات (16 تصنيفاً نشطاً).
     * تُحقن من الخادم عبر window.RESTAURANT.categories وقت التشغيل،
     * وهذه النسخة تعمل كقيمة احتياطية فقط قبل تحميله.
     * 'all' عنصر واجهة فقط وليس تصنيفاً في قاعدة البيانات. */
    const CATEGORIES = [
        { value: 'all', label: 'الكل' },
        { value: 'appetizers', label: 'المقبلات' },
        { value: 'salads', label: 'السلطات' },
        { value: 'breakfast', label: 'الفطور' },
        { value: 'saltah', label: 'السلتة' },
        { value: 'fahsa', label: 'الفحسة' },
        { value: 'shafot', label: 'الشفوت' },
        { value: 'maassob', label: 'المعصوب' },
        { value: 'traditional', label: 'الأكلات الشعبية' },
        { value: 'mandi', label: 'المندي' },
        { value: 'madhbi', label: 'المظبي' },
        { value: 'madoon', label: 'المدفون' },
        { value: 'meats', label: 'اللحوم' },
        { value: 'chicken', label: 'الدجاج' },
        { value: 'fish', label: 'الأسماك' },
        { value: 'drinks', label: 'المشروبات' },
        { value: 'desserts', label: 'الحلويات' }
    ];

    /* خيارات الحجم والإضافات في صفحة المنتج (تُستبدل بأسعار الخادم لاحقاً) */
    const SIZE_MULTIPLIERS = { regular: 1, large: 1.5, family: 2 };
    const SIZE_LABELS = {
        regular: 'حجم عادي',
        large: 'حجم كبير',
        family: 'حجم عائلي'
    };
    const EXTRA_PRICES = {
        'extra-rice': 15,
        'extra-salad': 10,
        'extra-sauce': 5,
        'extra-coffee': 8
    };

    const DAY_IN_MS = 86400000;

        /* بيانات تجريبية مولَّدة من بطاقات HTML نفسها (48 طبقاً + 3 عروض).
       تُستبدل لاحقاً ببيانات PHP/MySQL عبر fetch/JSON دون تغيير باقي الكود. */
  const MOCK_PRODUCTS = Object.freeze({
    "arabic-salad": {
      id: "arabic-salad",
      name: "سلطة عربية",
      price: 25,
      category: "salads",
      categoryLabel: "السلطات",
      image: "assets/images/dish-arabic-salad.webp",
      shortDescription: "خضار مشوية مع حمص وطماطم وصلصة لبن.",
      longDescription: "سلطة طازجة من الخضار الموسمية مع زيت الزيتون والليمون والبهارات اليمنية.",
      ingredients: [
        "خضار طازجة",
        "زيت زيتون",
        "ليمون",
        "ملح وبهارات",
        "نعناع (حسب الطبق)",
        "صنوبر",
      ],
      status: "available",
    },
    "arseeya": {
      id: "arseeya",
      name: "عرسية",
      price: 25,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/sweet-arseeya.webp",
      shortDescription: "أرز بالحليب مع التمر وماء الورد.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "breakfast-thawr": {
      id: "breakfast-thawr",
      name: "فطور يمني شامل",
      price: 35,
      category: "breakfast",
      categoryLabel: "الفطور",
      image: "assets/images/dish-breakfast-thawr.webp",
      shortDescription: "تمر، خبز يمني، بيض، لبن وقهوة يمنية في طبق واحد.",
      longDescription: "فطور يمني تقليدي يُقدَّم مع الخبز الساخن والطحينة والبيض.",
      ingredients: [
        "بيض",
        "خبز يمني",
        "طحينة",
        "بصل",
        "زيت",
        "ملح وبهارات",
      ],
      status: "available",
    },
    "chicken-charcoal": {
      id: "chicken-charcoal",
      name: "دجاج مشوي على الفحم",
      price: 70,
      category: "chicken",
      categoryLabel: "الدجاج",
      image: "assets/images/dish-chicken-charcoal.webp",
      shortDescription: "نصف دجاجة مشوية على الفحم مع_power بهارات وقدونس.",
      longDescription: "دجاج طازج مشوي ببطء مع الطماطم والبصل والبهارات اليمنية، يُقدَّم ساخناً مع الأرز البسمتي وصلصة الطحينة.",
      ingredients: [
        "دجاج طازج",
        "أرز بسمتي",
        "بهارات الفلفل اليماني",
        "ثوم مجفف",
        "طماطم وبصل",
        "زيت وليمون",
      ],
      status: "available",
    },
    "chicken-wings": {
      id: "chicken-wings",
      name: "أجنحة دجاج مقرمشة",
      price: 50,
      category: "chicken",
      categoryLabel: "الدجاج",
      image: "assets/images/dish-chicken-wings.webp",
      shortDescription: "ست قطع أجنحة مقرمشة مع صوص الفلفل اليماني.",
      longDescription: "دجاج طازج مشوي ببطء مع الطماطم والبصل والبهارات اليمنية، يُقدَّم ساخناً مع الأرز البسمتي وصلصة الطحينة.",
      ingredients: [
        "دجاج طازج",
        "أرز بسمتي",
        "بهارات الفلفل اليماني",
        "ثوم مجفف",
        "طماطم وبصل",
        "زيت وليمون",
      ],
      status: "available",
    },
    "crispy-chicken": {
      id: "crispy-chicken",
      name: "دجاج مقرمش",
      price: 65,
      category: "appetizers",
      categoryLabel: "المقبلات",
      image: "assets/images/dish-crispy-chicken.webp",
      shortDescription: "قطع دجاج مقرمشة مع صلصة الثوم والبقدونس.",
      longDescription: "مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.",
      ingredients: [
        "مكونات المقبلات",
        "زيت زيتون",
        "ليمون",
        "فلفل اليماني",
        "ملح",
        "خبز مقلي (حسب الطبق)",
      ],
      status: "available",
    },
    "dates-walnut": {
      id: "dates-walnut",
      name: "تمر وجوز",
      price: 25,
      category: "appetizers",
      categoryLabel: "المقبلات",
      image: "assets/images/sweet-dates-walnut.webp",
      shortDescription: "تمر برحي محشو بالجوز ومغموس بالقشطة.",
      longDescription: "مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.",
      ingredients: [
        "مكونات المقبلات",
        "زيت زيتون",
        "ليمون",
        "فلفل اليماني",
        "ملح",
        "خبز مقلي (حسب الطبق)",
      ],
      status: "available",
    },
    "eggs-spiced": {
      id: "eggs-spiced",
      name: "بيض بالبهارات",
      price: 30,
      category: "breakfast",
      categoryLabel: "الفطور",
      image: "assets/images/dish-eggs-spiced.webp",
      shortDescription: "بيض مسلوق مع بهارات وبصل وطماطم.",
      longDescription: "فطور يمني تقليدي يُقدَّم مع الخبز الساخن والطحينة والبيض.",
      ingredients: [
        "بيض",
        "خبز يمني",
        "طحينة",
        "بصل",
        "زيت",
        "ملح وبهارات",
      ],
      status: "available",
    },
    "eggs-tahini": {
      id: "eggs-tahini",
      name: "بيض مقلي بالطحينة",
      price: 20,
      category: "breakfast",
      categoryLabel: "الفطور",
      image: "assets/images/dish-eggs-tahini.webp",
      shortDescription: "بيض مقلي مقرمش يُقدَّم مع طحينة وخبز طازج.",
      longDescription: "فطور يمني تقليدي يُقدَّم مع الخبز الساخن والطحينة والبيض.",
      ingredients: [
        "بيض",
        "خبز يمني",
        "طحينة",
        "بصل",
        "زيت",
        "ملح وبهارات",
      ],
      status: "available",
    },
    "fahsa-chicken": {
      id: "fahsa-chicken",
      name: "فحسة دجاج",
      price: 40,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-fahsa-chicken.webp",
      shortDescription: "دجاج مهروس مع المسخن والبصل، طعام شتوي دافئ.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "fahsa-meat": {
      id: "fahsa-meat",
      name: "فحسة يمنية",
      price: 45,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-fahsa.webp",
      shortDescription: "لحم مهروس يُطبخ على نار هادئة مع المسخن ومرق مركز.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "fatteh-dates": {
      id: "fatteh-dates",
      name: "فتة يمنية بالتمر",
      price: 25,
      category: "desserts",
      categoryLabel: "الحلويات",
      image: "assets/images/dish-fatteh-dates.webp",
      shortDescription: "خبز مقرمش مع تمر وطحينة وبهارات دافئة.",
      longDescription: "حلوى يمنية أصيلة تُحضَّر في نهاية الوجبة، مع القهوة اليمنية.",
      ingredients: [
        "مكونات الحلوى",
        "دقيق",
        "سكر",
        "حليب",
        "سمن",
        "ماء ورد",
      ],
      status: "available",
    },
    "fatteh-meat": {
      id: "fatteh-meat",
      name: "فتة لحم بالخبز",
      price: 75,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-fatteh-meat.webp",
      shortDescription: "خبز مقرمش مع لحم مطبوخ وصلصة الطحينة والليمون.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "fattoush": {
      id: "fattoush",
      name: "سلطة فتوش",
      price: 30,
      category: "salads",
      categoryLabel: "السلطات",
      image: "assets/images/dish-fattoush.webp",
      shortDescription: "خضار طازجة مع خبز مقرمش ودبس الرمان.",
      longDescription: "سلطة طازجة من الخضار الموسمية مع زيت الزيتون والليمون والبهارات اليمنية.",
      ingredients: [
        "خضار طازجة",
        "زيت زيتون",
        "ليمون",
        "ملح وبهارات",
        "نعناع (حسب الطبق)",
        "صنوبر",
      ],
      status: "available",
    },
    "fish-lemon": {
      id: "fish-lemon",
      name: "فيليه سمك بالليمون",
      price: 75,
      category: "fish",
      categoryLabel: "الأسماك",
      image: "assets/images/dish-fish-lemon.webp",
      shortDescription: "فيليه سمك طازج مشوي مع الليمون والطحينة.",
      longDescription: "سمك طازج يُشوى أو يُقلى حسب الوصفة، مع الثوم وزيت الزيتون والليمون والبقدونس، ويُقدَّم مع خبز أو أرز.",
      ingredients: [
        "سمك طازج",
        "أرز أو خبز",
        "ثوم وزيت زيتون",
        "ليمون وبقدونس",
        "فلفل وطماطم",
        "ملح البحر",
      ],
      status: "available",
    },
    "french-fries": {
      id: "french-fries",
      name: "بطاطس مقرمشة",
      price: 20,
      category: "appetizers",
      categoryLabel: "المقبلات",
      image: "assets/images/dish-french-fries.webp",
      shortDescription: "بطاطس مقلية مقرمشة مع كاتشب أو طحينة.",
      longDescription: "مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.",
      ingredients: [
        "مكونات المقبلات",
        "زيت زيتون",
        "ليمون",
        "فلفل اليماني",
        "ملح",
        "خبز مقلي (حسب الطبق)",
      ],
      status: "available",
    },
    "grilled-fish": {
      id: "grilled-fish",
      name: "سمك مشوي",
      price: 80,
      category: "fish",
      categoryLabel: "الأسماك",
      image: "assets/images/dish-grilled-fish.webp",
      shortDescription: "سمك كامل يُشوى على الفحم مع خضار مشوية.",
      longDescription: "سمك طازج يُشوى أو يُقلى حسب الوصفة، مع الثوم وزيت الزيتون والليمون والبقدونس، ويُقدَّم مع خبز أو أرز.",
      ingredients: [
        "سمك طازج",
        "أرز أو خبز",
        "ثوم وزيت زيتون",
        "ليمون وبقدونس",
        "فلفل وطماطم",
        "ملح البحر",
      ],
      status: "available",
    },
    "grilled-meat": {
      id: "grilled-meat",
      name: "لحم مشوي",
      price: 110,
      category: "meats",
      categoryLabel: "اللحوم",
      image: "assets/images/dish-grilled-meat.webp",
      shortDescription: "قطع لحم شاورما مشوية على الفحم مع بهارات وبصل.",
      longDescription: "لحم طازج يُشوى أو يُطهى ببطء مع بهارات يمنية أصيلة، ويُقدَّم مع الأرز البسمتي وقليل من الليمون.",
      ingredients: [
        "لحم بقري أو غنم طازج",
        "أرز بسمتي",
        "ثوم مجفف",
        "زيت زيتون",
        "ملح وبهارات",
        "ليمون",
      ],
      status: "available",
    },
    "hummus": {
      id: "hummus",
      name: "حمص بالطحينة",
      price: 25,
      category: "appetizers",
      categoryLabel: "المقبلات",
      image: "assets/images/dish-hummus.webp",
      shortDescription: "حمص كريمي مع طحينة وزيت زيتون وحبة البركة.",
      longDescription: "مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.",
      ingredients: [
        "مكونات المقبلات",
        "زيت زيتون",
        "ليمون",
        "فلفل اليماني",
        "ملح",
        "خبز مقلي (حسب الطبق)",
      ],
      status: "available",
    },
    "kebab-yemeni": {
      id: "kebab-yemeni",
      name: "كباب يمني",
      price: 80,
      category: "meats",
      categoryLabel: "اللحوم",
      image: "assets/images/dish-kebab-yemeni.webp",
      shortDescription: "لحم مفروم بالبهارات يُشوى على الفحم ويُقدَّم مع خبز التنور.",
      longDescription: "لحم طازج يُشوى أو يُطهى ببطء مع بهارات يمنية أصيلة، ويُقدَّم مع الأرز البسمتي وقليل من الليمون.",
      ingredients: [
        "لحم بقري أو غنم طازج",
        "أرز بسمتي",
        "ثوم مجفف",
        "زيت زيتون",
        "ملح وبهارات",
        "ليمون",
      ],
      status: "available",
    },
    "kunafa": {
      id: "kunafa",
      name: "كنافة يمنية",
      price: 30,
      category: "desserts",
      categoryLabel: "الحلويات",
      image: "assets/images/sweet-kunafa.webp",
      shortDescription: "كنافة بالجبن مع القطر والفانيلا والفستق الحلبي.",
      longDescription: "حلوى يمنية أصيلة تُحضَّر في نهاية الوجبة، مع القهوة اليمنية.",
      ingredients: [
        "مكونات الحلوى",
        "دقيق",
        "سكر",
        "حليب",
        "سمن",
        "ماء ورد",
      ],
      status: "available",
    },
    "lentil-soup": {
      id: "lentil-soup",
      name: "شوربة عدس يمنية",
      price: 25,
      category: "appetizers",
      categoryLabel: "المقبلات",
      image: "assets/images/dish-lentil-soup.webp",
      shortDescription: "عدس مطبوخ بالبهارات مع البصل ودهن العسل.",
      longDescription: "مقبلات خفيفة تُقدَّم في بداية الجلسة، مناسبة للمشاركة مع الأطباق الرئيسية.",
      ingredients: [
        "مكونات المقبلات",
        "زيت زيتون",
        "ليمون",
        "فلفل اليماني",
        "ملح",
        "خبز مقلي (حسب الطبق)",
      ],
      status: "available",
    },
    "maassob-chicken": {
      id: "maassob-chicken",
      name: "معصوب دجاج",
      price: 50,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-maassob-chicken.webp",
      shortDescription: "أرز بسمتي بالدجاج مع بصل مجفف وصلصة السمسم.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "maassob-meat": {
      id: "maassob-meat",
      name: "معصوب لحم",
      price: 65,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-maassob-meat.webp",
      shortDescription: "أرز بسمتي باللحم مع الزبيبوجوز الهند وصلصة السمسم.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "madhbi-chicken": {
      id: "madhbi-chicken",
      name: "مظبي دجاج",
      price: 50,
      category: "madhbi",
      categoryLabel: "المظبي",
      image: "assets/images/dish-madhbi-chicken.webp",
      shortDescription: "دجاج يُشوى على الحطب مع بهارات الفلفل اليماني والبخار المتصاعد.",
      longDescription: "يُشوى الدجاج أو اللحم على الحطب داخل الفرن الأرضي مع بهارات الفلفل اليماني والثوم المجفف حتى يتشرب النكهة بعمق، ثم يُقدَّم مع الأرز البسمتي والبخار المتصاعد.",
      ingredients: [
        "دجاج أو لحم",
        "حطب للفرن الأرضي",
        "بهارات الفلفل اليماني",
        "أرز بسمتي",
        "بصل وطماطم",
        "ملح وزيت",
      ],
      status: "available",
    },
    "madhbi-fish": {
      id: "madhbi-fish",
      name: "مظبي سمك",
      price: 70,
      category: "madhbi",
      categoryLabel: "المظبي",
      image: "assets/images/dish-madhbi-fish.webp",
      shortDescription: "فيليه سمك طازج مشوي على الحطب مع بصل وطماطم.",
      longDescription: "يُشوى الدجاج أو اللحم على الحطب داخل الفرن الأرضي مع بهارات الفلفل اليماني والثوم المجفف حتى يتشرب النكهة بعمق، ثم يُقدَّم مع الأرز البسمتي والبخار المتصاعد.",
      ingredients: [
        "دجاج أو لحم",
        "حطب للفرن الأرضي",
        "بهارات الفلفل اليماني",
        "أرز بسمتي",
        "بصل وطماطم",
        "ملح وزيت",
      ],
      status: "unavailable",
    },
    "madhbi-meat": {
      id: "madhbi-meat",
      name: "مظبي لحم",
      price: 75,
      category: "madhbi",
      categoryLabel: "المظبي",
      image: "assets/images/dish-madhbi-meat.webp",
      shortDescription: "قطع لحم طرية تُشوى على الحطب وتُقدَّم مع خبز التنور.",
      longDescription: "يُشوى الدجاج أو اللحم على الحطب داخل الفرن الأرضي مع بهارات الفلفل اليماني والثوم المجفف حتى يتشرب النكهة بعمق، ثم يُقدَّم مع الأرز البسمتي والبخار المتصاعد.",
      ingredients: [
        "دجاج أو لحم",
        "حطب للفرن الأرضي",
        "بهارات الفلفل اليماني",
        "أرز بسمتي",
        "بصل وطماطم",
        "ملح وزيت",
      ],
      status: "available",
    },
    "madi-chicken": {
      id: "madi-chicken",
      name: "مندي دجاج",
      price: 65,
      category: "mandi",
      categoryLabel: "المندي",
      image: "assets/images/dish-mandi-chicken.webp",
      shortDescription: "دجاج مندي طري مع أرز بسمتي بالبهارات اليمانية.",
      longDescription: "يبدأ تجهيز المندي من الساعات الأولى من الصباح، يُتبَّل اللحم بالثوم والزعتر والهيل ثم يُشوى على الفحم في فرن أرضي حتى ينضج ببطء ويحتفظ بعصير اللحم، بينما يُطهى الأرز بالبخار في قدر منفصل. يُقدَّم الطبق ساخناً مع صلصة الطحينة والليمون.",
      ingredients: [
        "لحم أو دجاج طازج",
        "أرز بسمتي",
        "ثوم مجفف وزعتر بري",
        "هيل أسود وفلفل يماني",
        "زيت زيتون",
        "ملح وليمون طازج",
      ],
      status: "available",
    },
    "madi-lamb": {
      id: "madi-lamb",
      name: "مندي ضأن",
      price: 120,
      category: "mandi",
      categoryLabel: "المندي",
      image: "assets/images/dish-mandi-lamb.webp",
      shortDescription: "قطع ضأن فاخرة تُشوى ببطيء وتُقدَّم مع الأرز والصوص.",
      longDescription: "يبدأ تجهيز المندي من الساعات الأولى من الصباح، يُتبَّل اللحم بالثوم والزعتر والهيل ثم يُشوى على الفحم في فرن أرضي حتى ينضج ببطء ويحتفظ بعصير اللحم، بينما يُطهى الأرز بالبخار في قدر منفصل. يُقدَّم الطبق ساخناً مع صلصة الطحينة والليمون.",
      ingredients: [
        "لحم أو دجاج طازج",
        "أرز بسمتي",
        "ثوم مجفف وزعتر بري",
        "هيل أسود وفلفل يماني",
        "زيت زيتون",
        "ملح وليمون طازج",
      ],
      status: "available",
    },
    "madi-meat": {
      id: "madi-meat",
      name: "مندي لحم",
      price: 85,
      category: "mandi",
      categoryLabel: "المندي",
      image: "assets/images/dish-mandi-meat.webp",
      shortDescription: "لحم بقري يُشوى على الفحم مع أرز بسمتي وبخار الفلفل اليماني.",
      longDescription: "يبدأ تجهيز المندي من الساعات الأولى من الصباح، يُتبَّل اللحم بالثوم والزعتر والهيل ثم يُشوى على الفحم في فرن أرضي حتى ينضج ببطء ويحتفظ بعصير اللحم، بينما يُطهى الأرز بالبخار في قدر منفصل. يُقدَّم الطبق ساخناً مع صلصة الطحينة والليمون.",
      ingredients: [
        "لحم أو دجاج طازج",
        "أرز بسمتي",
        "ثوم مجفف وزعتر بري",
        "هيل أسود وفلفل يماني",
        "زيت زيتون",
        "ملح وليمون طازج",
      ],
      status: "available",
    },
    "madoon-chicken": {
      id: "madoon-chicken",
      name: "مدفون دجاج",
      price: 70,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-madoon-chicken.webp",
      shortDescription: "دجاج مدفون ببطء مع أرز وخضار مطبوخة في الفرن الأرضي.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "madoon-meat": {
      id: "madoon-meat",
      name: "مدفون لحم",
      price: 95,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-madoon-meat.webp",
      shortDescription: "لحم يُدفن في حفرة الأرض مع البهارات ويُقدَّم ساخناً.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "mango-juice": {
      id: "mango-juice",
      name: "عصير مانجو طازج",
      price: 25,
      category: "drinks",
      categoryLabel: "المشروبات",
      image: "assets/images/drink-mango-juice.webp",
      shortDescription: "مانجو طبيعي 100% بدون سكر مضاف.",
      longDescription: "مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.",
      ingredients: [
        "مكونات المشروب",
        "ماء",
        "سكر",
        "ثلج",
        "حبوب محمصة",
        "عسل (حسب المشروب)",
      ],
      status: "available",
    },
    "matbaj-chicken": {
      id: "matbaj-chicken",
      name: "متبل دجاج",
      price: 35,
      category: "meats",
      categoryLabel: "اللحوم",
      image: "assets/images/dish-matbaj-chicken.webp",
      shortDescription: "دجاج مشوي مع الطماطم والبهارات الحارة وزيت الزيتون.",
      longDescription: "لحم طازج يُشوى أو يُطهى ببطء مع بهارات يمنية أصيلة، ويُقدَّم مع الأرز البسمتي وقليل من الليمون.",
      ingredients: [
        "لحم بقري أو غنم طازج",
        "أرز بسمتي",
        "ثوم مجفف",
        "زيت زيتون",
        "ملح وبهارات",
        "ليمون",
      ],
      status: "available",
    },
    "offer-family": {
      id: "offer-family",
      name: "العرض العائلي",
      price: 125,
      category: "offers",
      categoryLabel: "العروض",
      image: "assets/images/offer-family.webp",
      shortDescription: "",
      longDescription: "عرض لفترة محدودة يشمل عدة أصناف مختارة من أفضل أطباقنا.",
      ingredients: [
        "مكونات العرض",
        "أرز بسمتي",
        "مشروبات",
        "مقبلات وسلطات",
        "بهارات يمنية",
        "ثوم وزيت",
      ],
      status: "available",
    },
    "offer-group": {
      id: "offer-group",
      name: "عرض المندي الجماعي",
      price: 199,
      category: "offers",
      categoryLabel: "العروض",
      image: "assets/images/offer-group.webp",
      shortDescription: "",
      longDescription: "عرض لفترة محدودة يشمل عدة أصناف مختارة من أفضل أطباقنا.",
      ingredients: [
        "مكونات العرض",
        "أرز بسمتي",
        "مشروبات",
        "مقبلات وسلطات",
        "بهارات يمنية",
        "ثوم وزيت",
      ],
      status: "available",
    },
    "offer-lunch": {
      id: "offer-lunch",
      name: "عرض الغداء",
      price: 75,
      category: "offers",
      categoryLabel: "العروض",
      image: "assets/images/offer-lunch.webp",
      shortDescription: "",
      longDescription: "عرض لفترة محدودة يشمل عدة أصناف مختارة من أفضل أطباقنا.",
      ingredients: [
        "مكونات العرض",
        "أرز بسمتي",
        "مشروبات",
        "مقبلات وسلطات",
        "بهارات يمنية",
        "ثوم وزيت",
      ],
      status: "available",
    },
    "saltah-chicken": {
      id: "saltah-chicken",
      name: "سلتة دجاج",
      price: 35,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-saltah-chicken.webp",
      shortDescription: "دجاج ببطء مع الخضار والمقبلات والطماطم.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "saltah-meat": {
      id: "saltah-meat",
      name: "سلتة يمنية",
      price: 40,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-saltah.webp",
      shortDescription: "لحم يُطبخ ببطء مع الخضار والمقبلات، طبق العائلات الأول.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "shafot-chicken": {
      id: "shafot-chicken",
      name: "شفوت دجاج",
      price: 70,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-shafot.webp",
      shortDescription: "دجاج مشوي ببطء مع طماطم وبصل وبهارات يمنية أصيلة.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "shafot-meat": {
      id: "shafot-meat",
      name: "شفوت لحم",
      price: 95,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-shafot-meat.webp",
      shortDescription: "قطع لحم طرية تُشوى في الفرن الأرضي حتى النضج الكامل.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "srimp": {
      id: "srimp",
      name: "جمبري مقرمش",
      price: 95,
      category: "fish",
      categoryLabel: "الأسماك",
      image: "assets/images/dish-srimp.webp",
      shortDescription: "جمبري طازج مقرمش مع صلصة الثوم والليمون.",
      longDescription: "سمك طازج يُشوى أو يُقلى حسب الوصفة، مع الثوم وزيت الزيتون والليمون والبقدونس، ويُقدَّم مع خبز أو أرز.",
      ingredients: [
        "سمك طازج",
        "أرز أو خبز",
        "ثوم وزيت زيتون",
        "ليمون وبقدونس",
        "فلفل وطماطم",
        "ملح البحر",
      ],
      status: "available",
    },
    "tea-milk": {
      id: "tea-milk",
      name: "شاي بلبن",
      price: 15,
      category: "drinks",
      categoryLabel: "المشروبات",
      image: "assets/images/drink-tea-milk.webp",
      shortDescription: "شاي أحمر بالحليب على الطريقة اليمنية التقليدية.",
      longDescription: "مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.",
      ingredients: [
        "مكونات المشروب",
        "ماء",
        "سكر",
        "ثلج",
        "حبوب محمصة",
        "عسل (حسب المشروب)",
      ],
      status: "available",
    },
    "traditional-platter": {
      id: "traditional-platter",
      name: "طبق الأكلات الشعبية",
      price: 90,
      category: "traditional",
      categoryLabel: "الأكلات الشعبية",
      image: "assets/images/dish-traditional-platter.webp",
      shortDescription: "تشكيلة من الأطباق البيوتية اليمنية في طبق واحد.",
      longDescription: "من الأطباق الشعبية اليمنية الأصيلة، تُحضَّر بطريقة تقليدية على نار هادئة مع البصل والطماطم والبهارات، وتحمل نكهة بيتية لا تُقاوم.",
      ingredients: [
        "مكونات الطبق الشعبية",
        "أرز بسمتي",
        "بصل وطماطم",
        "بهارات يمنية",
        "مرق اللحم",
        "زيت وليمون",
      ],
      status: "available",
    },
    "yemeni-coffee": {
      id: "yemeni-coffee",
      name: "قهوة يمنية",
      price: 15,
      category: "drinks",
      categoryLabel: "المشروبات",
      image: "assets/images/drink-yemeni-coffee.webp",
      shortDescription: "قهوة يمنية محمّصة بالهيل مع زبادي، تُقدَّم ساخنة.",
      longDescription: "مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.",
      ingredients: [
        "مكونات المشروب",
        "ماء",
        "سكر",
        "ثلج",
        "حبوب محمصة",
        "عسل (حسب المشروب)",
      ],
      status: "available",
    },
    "yemeni-salad": {
      id: "yemeni-salad",
      name: "سلطة يمنية",
      price: 25,
      category: "salads",
      categoryLabel: "السلطات",
      image: "assets/images/dish-yemeni-salad.webp",
      shortDescription: "خضار طازجة مع بقدونس وليمون وصلصة بيضاء.",
      longDescription: "سلطة طازجة من الخضار الموسمية مع زيت الزيتون والليمون والبهارات اليمنية.",
      ingredients: [
        "خضار طازجة",
        "زيت زيتون",
        "ليمون",
        "ملح وبهارات",
        "نعناع (حسب الطبق)",
        "صنوبر",
      ],
      status: "available",
    },
    "yogurt": {
      id: "yogurt",
      name: "زبادي يمني",
      price: 15,
      category: "drinks",
      categoryLabel: "المشروبات",
      image: "assets/images/drink-yogurt.webp",
      shortDescription: "زبادي طبيعي بارد مع العسل والمكسرات.",
      longDescription: "مشروب من المشروبات الساخنة والباردة، يُحضَّر يومياً.",
      ingredients: [
        "مكونات المشروب",
        "ماء",
        "سكر",
        "ثلج",
        "حبوب محمصة",
        "عسل (حسب المشروب)",
      ],
      status: "available",
    },
    "zalabiya": {
      id: "zalabiya",
      name: "زلابية",
      price: 20,
      category: "desserts",
      categoryLabel: "الحلويات",
      image: "assets/images/sweet-zalabiya.webp",
      shortDescription: "زلابية مقرمشة مغموسة بالقطر مع قليل من الليمون.",
      longDescription: "حلوى يمنية أصيلة تُحضَّر في نهاية الوجبة، مع القهوة اليمنية.",
      ingredients: [
        "مكونات الحلوى",
        "دقيق",
        "سكر",
        "حليب",
        "سمن",
        "ماء ورد",
      ],
      status: "available",
    },
  });

    /* =========================================================================
     * 2) أدوات مساعدة عامة
     * ========================================================================= */

    const $ = (selector, context) => (context || document).querySelector(selector);
    const $$ = (selector, context) =>
        Array.prototype.slice.call((context || document).querySelectorAll(selector));

    /* يدعم عنصراً واحداً أو قائمة عناصر (NodeList / Array) */
    const on = (target, event, handler, options) => {
        if (!target) return;
        if (typeof target.addEventListener === 'function') {
            target.addEventListener(event, handler, options);
            return;
        }
        if (typeof target.length === 'number') {
            Array.prototype.slice.call(target)
                .forEach((element) => on(element, event, handler, options));
        }
    };

    const clamp = (value, min, max) => Math.min(Math.max(value, min), max);

    const prefersReducedMotion = () =>
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* أرقام لاتينية وفواصل Thousands — مطابقة لتنسيق الأسعار في HTML */
    const formatNumber = (value) => Number(value || 0).toLocaleString('en-US');

    const formatPrice = (value) => formatNumber(value) + ' ' + CURRENCY;

    /* تحويل "8,500 ريال" إلى 8500 */
    const parsePrice = (text) => {
        const digits = String(text || '').replace(/[^\d]/g, '');
        return digits ? parseInt(digits, 10) : 0;
    };

    /* تطبيع النص العربي للبحث: حذف التشكيل وتوحيد الألف والياء والتاء المربوطة */
    const normalizeText = (text) => String(text || '')
        .toLowerCase()
        .replace(/[\u0610-\u061A\u064B-\u065F\u0670\u06D6-\u06ED]/g, '')
        .replace(/[\u0622\u0623\u0625\u0627]/g, '\u0627')
        .replace(/\u0649/g, '\u064A')
        .replace(/\u0629/g, '\u0647')
        .replace(/\u0640/g, '')
        .replace(/\s+/g, ' ')
        .trim();

    /* دمج العمليات في إطار واحد لتقليل تعديلات DOM.
       نستخدم requestAnimationFrame مع شبكة أمان عبر setTimeout حتى لا يتعطّل
       السلوك في التبويبات الخلفية أو عند خنق rAF من المتصفح. */
    const rafThrottle = (callback) => {
        let scheduled = false;
        return function throttled() {
            if (scheduled) return;
            scheduled = true;
            let finished = false;
            const run = () => {
                if (finished) return;
                finished = true;
                scheduled = false;
                callback();
            };
            if (typeof window.requestAnimationFrame === 'function') {
                window.requestAnimationFrame(run);
            }
            window.setTimeout(run, 60);
        };
    };

    const debounce = (callback, wait) => {
        let timer = null;
        return function debounced() {
            const context = this;
            const args = arguments;
            window.clearTimeout(timer);
            timer = window.setTimeout(() => callback.apply(context, args), wait);
        };
    };

    const escapeHtml = (value) =>
        String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');

    const todayISO = () => {
        const now = new Date();
        const offset = now.getTimezoneOffset();
        return new Date(now.getTime() - offset * 60000).toISOString().slice(0, 10);
    };

    /* =========================================================================
     * 3) Toast — إشعارات صغيرة (بديل alert)
     * ========================================================================= */

    const Toast = {
        host: null,
        timers: new WeakMap(),

        ensureHost() {
            if (this.host && document.body.contains(this.host)) return this.host;
            this.host = document.createElement('div');
            this.host.className = 'toast-host';
            this.host.setAttribute('role', 'status');
            this.host.setAttribute('aria-live', 'polite');
            document.body.appendChild(this.host);
            return this.host;
        },

        /**
         * showToast('تمت إضافة مندي لحم إلى الطلب.', 'success')
         * الأنواع: success | error | info
         */
        show(message, type, duration) {
            if (!message) return null;
            const kind = ['success', 'error', 'info'].indexOf(type) > -1 ? type : 'info';
            const host = this.ensureHost();

            const toast = document.createElement('div');
            toast.className = 'toast toast--' + kind;
            toast.setAttribute('role', kind === 'error' ? 'alert' : 'status');

            const icon = document.createElement('span');
            icon.className = 'toast__icon';
            icon.setAttribute('aria-hidden', 'true');
            icon.textContent = kind === 'success' ? '✓' : kind === 'error' ? '!' : 'i';

            const text = document.createElement('p');
            text.className = 'toast__text';
            text.textContent = message;

            const close = document.createElement('button');
            close.className = 'toast__close';
            close.type = 'button';
            close.setAttribute('aria-label', 'إغلاق الإشعار');
            close.textContent = '×';

            on(close, 'click', () => this.dismiss(toast));

            toast.appendChild(icon);
            toast.appendChild(text);
            toast.appendChild(close);
            host.appendChild(toast);

            /* إظهار بعد إطار واحد لتشغيل الانتقال */
            window.requestAnimationFrame(() => toast.classList.add('is-visible'));

            const ms = duration || 3600;
            const timer = window.setTimeout(() => this.dismiss(toast), ms);
            this.timers.set(toast, timer);
            return toast;
        },

        dismiss(toast) {
            if (!toast || !toast.parentNode) return;
            const timer = this.timers.get(toast);
            if (timer) window.clearTimeout(timer);
            toast.classList.remove('is-visible');
            window.setTimeout(() => {
                if (toast.parentNode) toast.parentNode.removeChild(toast);
            }, 260);
        }
    };

    const showToast = (message, type, duration) => Toast.show(message, type, duration);
    /* متاح لبقية الوحدات (مثل زر «فاجئني») */
    window.showToast = showToast;

    /* =========================================================================
     * 4) التخزين المحلي — السلة فقط (لا كلمات مرور ولا دفع)
     * ========================================================================= */

    const Storage = {
        isAvailable() {
            try {
                const probe = '__aly_probe__';
                window.localStorage.setItem(probe, '1');
                window.localStorage.removeItem(probe);
                return true;
            } catch (error) {
                return false;
            }
        },

        read(key, fallback) {
            try {
                const raw = window.localStorage.getItem(key);
                return raw ? JSON.parse(raw) : fallback;
            } catch (error) {
                return fallback;
            }
        },

        write(key, value) {
            try {
                window.localStorage.setItem(key, JSON.stringify(value));
                return true;
            } catch (error) {
                showToast('تعذّر حفظ السلة في هذا المتصفح.', 'error');
                return false;
            }
        },

        remove(key) {
            try {
                window.localStorage.removeItem(key);
            } catch (error) {
                /* تجاهل */
            }
        }
    };

    /* =========================================================================
     * 5) Cart — بنية العنصر: { id, name, price, quantity, image, options }
     * ========================================================================= */

    const Cart = {
        items: [],
        subscribers: [],

        /* مفتاح يميّز نفس الطبق بخيارات مختلفة */
        keyOf(item) {
            return item.id + '|' + (item.options || []).join('|');
        },

        sanitize(raw) {
            if (!raw || typeof raw !== 'object') return null;
            const id = String(raw.id || '').trim();
            if (!id) return null;
            return {
                id: id,
                name: String(raw.name || id),
                price: Math.max(0, parseInt(raw.price, 10) || 0),
                quantity: clamp(parseInt(raw.quantity, 10) || MIN_QUANTITY,
                    MIN_QUANTITY, MAX_QUANTITY),
                image: String(raw.image || ''),
                options: Array.isArray(raw.options) ? raw.options.map(String) : []
            };
        },

        load() {
            const raw = Storage.read(STORAGE_KEY, []);
            this.items = (Array.isArray(raw) ? raw : [])
                .map((entry) => this.sanitize(entry))
                .filter(Boolean);
            return this.items;
        },

        subscribe(callback) {
            if (typeof callback === 'function') this.subscribers.push(callback);
        },

        emit() {
            this.subscribers.forEach((callback) => {
                try {
                    callback(this.items);
                } catch (error) {
                    /* لا نكسر بقية المشتركين */
                }
            });
        },

        persist() {
            Storage.write(STORAGE_KEY, this.items);
            this.emit();
        },

        add(item, quantity) {
            const clean = this.sanitize(item);
            if (!clean) return false;

            const amount = clamp(parseInt(quantity, 10) || 1, MIN_QUANTITY, MAX_QUANTITY);
            const key = this.keyOf(clean);
            const existing = this.items.find((entry) => this.keyOf(entry) === key);

            if (existing) {
                existing.quantity = clamp(existing.quantity + amount,
                    MIN_QUANTITY, MAX_QUANTITY);
            } else {
                clean.quantity = amount;
                this.items.push(clean);
            }
            this.persist();
            return true;
        },

        setQuantity(key, quantity) {
            const entry = this.items.find((item) => this.keyOf(item) === key);
            if (!entry) return false;
            const amount = parseInt(quantity, 10);
            if (!amount || amount < MIN_QUANTITY) {
                this.remove(key);
                return true;
            }
            entry.quantity = clamp(amount, MIN_QUANTITY, MAX_QUANTITY);
            this.persist();
            return true;
        },

        changeQuantity(key, delta) {
            const entry = this.items.find((item) => this.keyOf(item) === key);
            if (!entry) return false;
            return this.setQuantity(key, entry.quantity + delta);
        },

        remove(key) {
            const before = this.items.length;
            this.items = this.items.filter((item) => this.keyOf(item) !== key);
            if (this.items.length !== before) this.persist();
            return before !== this.items.length;
        },

        clear() {
            if (!this.items.length) return;
            this.items = [];
            this.persist();
        },

        count() {
            return this.items.reduce((total, item) => total + item.quantity, 0);
        },

        subtotal() {
            return this.items.reduce((total, item) => total + item.price * item.quantity, 0);
        },

        total() {
            return this.subtotal() + DELIVERY_FEE;
        }
    };

    /* =========================================================================
     * 6) إدارة الطبقات (Overlay): السلة + معرض الصور
     * ========================================================================= */

    const Overlay = {
        stack: [],
        lockedScroll: false,

        isOpen(element) {
            return !!element && !element.hidden;
        },

        open(element) {
            if (!element || this.isOpen(element)) return;
            element.hidden = false;
            this.stack.push(element);
            document.body.classList.add('has-overlay');
            element.dispatchEvent(new CustomEvent('overlay:open', { bubbles: true }));
        },

        close(element) {
            if (!this.isOpen(element)) return;
            element.hidden = true;
            this.stack = this.stack.filter((item) => item !== element);
            if (!this.stack.length) document.body.classList.remove('has-overlay');
            element.dispatchEvent(new CustomEvent('overlay:close', { bubbles: true }));
        },

        closeTop() {
            const top = this.stack[this.stack.length - 1];
            if (top) this.close(top);
        },

        closeAll() {
            this.stack.slice().forEach((element) => this.close(element));
        },

        isTop(element) {
            return this.stack[this.stack.length - 1] === element;
        },

        /* حصر التنقل بالـ Tab داخل الطبقة المفتوحة */
        trap(event, element) {
            if (event.key !== 'Tab' || !this.isTop(element)) return;
            const focusable = $$(
                'a[href], button:not([disabled]), input:not([disabled]), ' +
                'select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])',
                element
            ).filter((node) => node.offsetParent !== null || node === document.activeElement);

            if (!focusable.length) return;
            const first = focusable[0];
            const last = focusable[focusable.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        },

        init() {
            on(document, 'keydown', (event) => {
                if (!this.stack.length) return;
                if (event.key === 'Escape' || event.key === 'Esc') {
                    event.preventDefault();
                    this.closeTop();
                    return;
                }
                this.trap(event, this.stack[this.stack.length - 1]);
            });
        }
    };

    /* =========================================================================
     * 7) الكمية والأسعار (مشتركة بين صفحة المنتج والسلة)
     * ========================================================================= */

    const Quantity = {
        read(input) {
            if (!input) return MIN_QUANTITY;
            const max = parseInt(input.getAttribute('max'), 10) || MAX_QUANTITY;
            return clamp(parseInt(input.value, 10) || MIN_QUANTITY, MIN_QUANTITY, max);
        },

        set(input, value) {
            if (!input) return MIN_QUANTITY;
            const max = parseInt(input.getAttribute('max'), 10) || MAX_QUANTITY;
            const next = clamp(parseInt(value, 10) || MIN_QUANTITY, MIN_QUANTITY, max);
            input.value = next;
            return next;
        },

        step(input, delta) {
            return this.set(input, this.read(input) + delta);
        },

        /* لفّ حقل موجود داخل أزرار + / − */
        enhance(input) {
            if (!input || input.dataset.quantityEnhanced === 'true') return null;
            input.dataset.quantityEnhanced = 'true';

            const wrapper = document.createElement('div');
            wrapper.className = 'quantity-control';
            input.parentNode.insertBefore(wrapper, input);

            const decrease = this.button('−', 'تقليل الكمية', () => this.step(input, -1));
            const increase = this.button('+', 'زيادة الكمية', () => this.step(input, 1));

            wrapper.appendChild(decrease);
            wrapper.appendChild(input);
            wrapper.appendChild(increase);

            input.classList.add('quantity-control__input');
            on(input, 'change', () => this.set(input, input.value));
            on(input, 'blur', () => this.set(input, input.value));

            return wrapper;
        },

        button(symbol, label, handler) {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'quantity-control__button';
            button.textContent = symbol;
            button.setAttribute('aria-label', label);
            on(button, 'click', handler);
            return button;
        }
    };

    /* =========================================================================
     * 8) قراءة بيانات البطاقة من DOM (اسم + سعر + صورة)
     * ========================================================================= */

    const DishCard = {
        read(card) {
            if (!card) return null;
            const id = card.dataset.id;
            if (!id) return null;

            const nameNode = $('.card__title', card);
            const priceNode = $('.card__price strong', card) ||
                $('.card__price span', card);
            const imageNode = $('img', card);

            return {
                id: id,
                name: nameNode ? nameNode.textContent.trim() : id,
                price: priceNode ? parsePrice(priceNode.textContent) : 0,
                image: imageNode ? imageNode.getAttribute('src') || '' : '',
                options: []
            };
        }
    };

    /* =========================================================================
     * 9) واجهة السلة — Drawer (تُبنى مرة واحدة عبر JS لتجنّب تكرار الكود)
     * ========================================================================= */

    const CartDrawer = {
        element: null,
        backdrop: null,
        itemsHost: null,
        subtotalNode: null,
        deliveryNode: null,
        totalNode: null,
        orderType: 'delivery',

        deliveryFee() {
            return this.orderType === 'pickup' ? 0 : DELIVERY_FEE;
        },

        nameValue() {
            const input = this.element ? $('[data-order-name]', this.element) : null;
            return input ? input.value.trim() : '';
        },

        notesValue() {
            const input = this.element ? $('[data-order-notes]', this.element) : null;
            return input ? input.value.trim() : '';
        },

        template() {
            return '' +
                '<div class="cart-backdrop" data-cart-backdrop hidden></div>' +
                '<aside class="cart-drawer" id="cart-drawer" role="dialog" ' +
                'aria-modal="true" aria-labelledby="cart-drawer-title" hidden>' +
                '  <header class="cart-drawer__header">' +
                '    <h2 class="cart-drawer__title" id="cart-drawer-title">سلة الطلبات</h2>' +
                '    <button class="cart-drawer__close" type="button" data-cart-close ' +
                'aria-label="إغلاق السلة">&#10005;</button>' +
                '  </header>' +
                '  <div class="cart-drawer__body" data-cart-items></div>' +
                '  <footer class="cart-drawer__footer">' +
                '    <p class="cart-drawer__line">' +
                '      <span>المجموع الفرعي</span>' +
                '      <strong data-cart-subtotal>0</strong>' +
                '    </p>' +
                '    <p class="cart-drawer__line">' +
                '      <span data-cart-delivery-label>رسوم التوصيل</span>' +
                '      <strong data-cart-delivery>' + formatNumber(DELIVERY_FEE) + '</strong>' +
                '    </p>' +
                '    <p class="cart-drawer__line cart-drawer__line--total">' +
                '      <span>الإجمالي</span>' +
                '      <strong data-cart-total>0</strong>' +
                '    </p>' +
                '    <div class="cart-drawer__meta">' +
                '      <label class="cart-field"><span>الاسم</span>' +
                '        <input type="text" data-order-name placeholder="اسمك الكريم" autocomplete="name">' +
                '      </label>' +
                '      <fieldset class="cart-otypes">' +
                '        <legend>طريقة الاستلام</legend>' +
                '        <label><input type="radio" name="order-type" value="delivery" data-order-type checked> توصيل</label>' +
                '        <label><input type="radio" name="order-type" value="pickup" data-order-type> استلام من الفرع</label>' +
                '      </fieldset>' +
                '      <label class="cart-field"><span>ملاحظات</span>' +
                '        <textarea data-order-notes rows="2" placeholder="أي تفاصيل إضافية (اختياري)"></textarea>' +
                '      </label>' +
                '    </div>' +
                '    <button class="btn btn--primary cart-drawer__checkout" type="button" ' +
                'data-cart-checkout>إتمام الطلب</button>' +
                '    <button class="btn btn--ghost cart-drawer__clear" type="button" ' +
                'data-cart-clear>تفريغ السلة</button>' +
                '    <p class="cart-drawer__note">' +
                'رسوم التوصيل ' + formatNumber(DELIVERY_FEE) +
                ' في هذه النسخة التجريبية — سيُحسب لاحقاً في الخادم.' +
                '    </p>' +
                '  </footer>' +
                '</aside>';
        },

        build() {
            if (this.element) return this.element;
            const holder = document.createElement('div');
            holder.innerHTML = this.template();
            this.backdrop = $('[data-cart-backdrop]', holder);
            this.element = $('#cart-drawer', holder);
            document.body.appendChild(this.backdrop);
            document.body.appendChild(this.element);

            this.itemsHost = $('[data-cart-items]', this.element);
            this.subtotalNode = $('[data-cart-subtotal]', this.element);
            this.deliveryNode = $('[data-cart-delivery]', this.element);
            this.totalNode = $('[data-cart-total]', this.element);
            return this.element;
        },

        open() {
            this.build();
            this.render();
            Overlay.open(this.element);
            const closeButton = $('[data-cart-close]', this.element);
            if (closeButton) closeButton.focus();
        },

        close() {
            Overlay.close(this.element);
            const toggle = $('[data-cart-toggle]');
            if (toggle) toggle.focus();
        },

        emptyTemplate() {
            return '<p class="cart-empty">' + CART_EMPTY_MESSAGE + '</p>';
        },

        rowTemplate(item, key) {
            const unit = formatPrice(item.price);
            const total = formatPrice(item.price * item.quantity);
            const options = (item.options && item.options.length)
                ? '<span class="cart-item__options">' + escapeHtml(item.options.join(' • ')) +
                  '</span>'
                : '';
            const image = item.image
                ? '<img class="cart-item__image" src="' + escapeHtml(item.image) +
                  '" alt="" width="72" height="72" loading="lazy" decoding="async">'
                : '<span class="cart-item__image cart-item__image--empty" aria-hidden="true">' +
                  '🍽</span>';

            return '' +
                '<li class="cart-item" data-cart-key="' + escapeHtml(key) + '">' +
                '  ' + image +
                '  <div class="cart-item__body">' +
                '    <h3 class="cart-item__name">' + escapeHtml(item.name) + '</h3>' +
                options +
                '    <p class="cart-item__price">' + unit + '</p>' +
                '    <div class="cart-item__controls">' +
                '      <div class="quantity-control quantity-control--sm">' +
                '        <button class="quantity-control__button" type="button" ' +
                'data-cart-decrease aria-label="تقليل كمية ' + escapeHtml(item.name) + '">−</button>' +
                '        <input class="quantity-control__input" type="number" ' +
                'value="' + item.quantity + '" min="' + MIN_QUANTITY + '" max="' + MAX_QUANTITY +
                '" step="1" data-cart-quantity ' +
                'aria-label="كمية ' + escapeHtml(item.name) + '">' +
                '        <button class="quantity-control__button" type="button" ' +
                'data-cart-increase aria-label="زيادة كمية ' + escapeHtml(item.name) + '">+</button>' +
                '      </div>' +
                '      <p class="cart-item__total" data-cart-line-total>' + total + '</p>' +
                '      <button class="cart-item__remove" type="button" data-cart-remove ' +
                'aria-label="حذف ' + escapeHtml(item.name) + ' من السلة">حذف</button>' +
                '    </div>' +
                '  </div>' +
                '</li>';
        },

        render() {
            if (!this.element) return;
            if (!Cart.items.length) {
                this.itemsHost.innerHTML = this.emptyTemplate();
            } else {
                this.itemsHost.innerHTML = '<ul class="cart-list">' +
                    Cart.items.map((item) => this.rowTemplate(item, Cart.keyOf(item))).join('') +
                    '</ul>';
            }
            const delivery = this.deliveryFee();
            const subtotal = Cart.subtotal();
            const deliveryLabel = $('[data-cart-delivery-label]', this.element);
            if (deliveryLabel) {
                deliveryLabel.textContent = this.orderType === 'pickup' ? 'استلام من الفرع' : 'رسوم التوصيل';
            }
            this.subtotalNode.textContent = formatPrice(subtotal);
            this.deliveryNode.textContent = formatPrice(delivery);
            this.totalNode.textContent = formatPrice(subtotal + delivery);
            const empty = !Cart.items.length;
            $('.cart-drawer__checkout', this.element).disabled = empty;
            $('.cart-drawer__clear', this.element).disabled = empty;
        }
    };

    /* رقم واتساب المطعم: يُقرأ من أول رابط tel في الصفحة، وإلا الافتراضي. */
    function sitePhone() {
        const tel = document.querySelector('a[href^="tel:"]');
        if (tel) {
            const digits = String(tel.getAttribute('href') || '').replace(/[^0-9]/g, '');
            if (digits) return digits;
        }
        return '966501234567';
    }

    /* يبني رابط واتساب يحمل ملخّص الطلب كاملاً (بنود + مجموع + بيانات العميل). */
    function whatsappOrderUrl() {
        const rows = Cart.items.map((item, index) =>
            (index + 1) + ') ' + item.name + ' × ' + item.quantity +
            ' — ' + formatPrice(item.price * item.quantity)
        );
        const subtotal = Cart.subtotal();
        const delivery = (typeof CartDrawer !== 'undefined' && CartDrawer.deliveryFee)
            ? CartDrawer.deliveryFee() : DELIVERY_FEE;
        const orderType = (typeof CartDrawer !== 'undefined') ? CartDrawer.orderType : 'delivery';
        const name = (typeof CartDrawer !== 'undefined' && CartDrawer.nameValue) ? CartDrawer.nameValue() : '';
        const notes = (typeof CartDrawer !== 'undefined' && CartDrawer.notesValue) ? CartDrawer.notesValue() : '';

        let message = 'مرحباً، أرغب بتأكيد الطلب:';
        if (name) message += '\nالاسم: ' + name;
        message += '\nطريقة الاستلام: ' + (orderType === 'pickup' ? 'استلام من الفرع' : 'توصيل');
        message += '\n\n' + rows.join('\n');
        message += '\n\nالمجموع الفرعي: ' + formatPrice(subtotal);
        if (delivery > 0) message += '\nرسوم التوصيل: ' + formatPrice(delivery);
        message += '\nالإجمالي: ' + formatPrice(subtotal + delivery);
        if (notes) message += '\n\nملاحظات: ' + notes;

        return 'https://wa.me/' + sitePhone() + '?text=' + encodeURIComponent(message);
    }

    function initCart() {
        const toggle = $('[data-cart-toggle]');
        const hasBadges = $$('[data-cart-count]').length > 0;
        if (!toggle && !hasBadges) return;

        Cart.load();

        /* تحديث كل الأرقام في الصفحات */
        const syncBadges = () => {
            const count = Cart.count();
            $$('[data-cart-count]').forEach((node) => {
                node.textContent = formatNumber(count);
                const link = node.closest('[data-cart-toggle]') || node.closest('.cart-link');
                if (link) {
                    if (count > 0) link.classList.add('has-items');
                    else link.classList.remove('has-items');
                    link.setAttribute('aria-label',
                        'سلة الطلبات' + (count > 0 ? ' — ' + count + ' عنصر' : ''));
                }
            });
        };

        Cart.subscribe(() => {
            syncBadges();
            CartDrawer.render();
        });

        if (toggle) {
            CartDrawer.build();
            on(toggle, 'click', () => CartDrawer.open());
            on(CartDrawer.element, 'click', (event) => {
                if (event.target.closest('[data-cart-close]')) {
                    CartDrawer.close();
                    return;
                }

                const row = event.target.closest('[data-cart-key]');
                const key = row ? row.dataset.cartKey : null;

                if (event.target.closest('[data-cart-increase]') && key) {
                    Cart.changeQuantity(key, 1);
                    return;
                }
                if (event.target.closest('[data-cart-decrease]') && key) {
                    const entry = Cart.items.find((item) => Cart.keyOf(item) === key);
                    if (entry && entry.quantity <= MIN_QUANTITY) {
                        Cart.remove(key);
                        showToast('تم حذف ' + entry.name + ' من السلة.', 'info');
                    } else {
                        Cart.changeQuantity(key, -1);
                    }
                    return;
                }
                if (event.target.closest('[data-cart-remove]') && key) {
                    const entry = Cart.items.find((item) => Cart.keyOf(item) === key);
                    Cart.remove(key);
                    if (entry) showToast('تم حذف ' + entry.name + ' من السلة.', 'info');
                    return;
                }
                if (event.target.closest('[data-cart-clear]')) {
                    const count = Cart.count();
                    Cart.clear();
                    showToast(count ? 'تم تفريغ السلة.' : 'السلة فارغة بالفعل.', 'info');
                    return;
                }
                if (event.target.closest('[data-cart-checkout]')) {
                    if (!Cart.count()) {
                        showToast('السلة فارغة — أضف طبقاً أولاً.', 'error');
                    } else {
                        window.open(whatsappOrderUrl(), '_blank', 'noopener');
                    }
                }
            });

            /* تغيير الكمية يدوياً + البقاء على التركيز */
            on(CartDrawer.itemsHost, 'change', (event) => {
                const input = event.target.closest('[data-cart-quantity]');
                const row = input && input.closest('[data-cart-key]');
                if (!row) return;
                Cart.setQuantity(row.dataset.cartKey, input.value);
            });

            on(CartDrawer.element, 'change', (event) => {
                const radio = event.target.closest('[data-order-type]');
                if (radio && radio.checked) {
                    CartDrawer.orderType = radio.value;
                    CartDrawer.render();
                }
            });

            on(CartDrawer.backdrop, 'click', () => CartDrawer.close());

            on(document, 'overlay:close', (event) => {
                if (event.target === CartDrawer.element) {
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
            on(document, 'overlay:open', (event) => {
                if (event.target === CartDrawer.element) {
                    toggle.setAttribute('aria-expanded', 'true');
                }
            });
        }

        syncBadges();
    }

    /* =========================================================================
     * 10) قائمة الهاتف — CSS موجود مسبقاً، وJavaScript يضيف الإغلاق الذكي
     * ========================================================================= */

    function initMobileMenu() {
        const checkbox = $('#mobile-menu-toggle');
        const nav = $('#primary-navigation');
        const header = $('.site-header__inner');
        if (!checkbox || !nav || !header) return;

        const mobileQuery = window.matchMedia('(max-width: 1024px)');

        const isOpen = () => checkbox.checked;

        const setOpen = (open) => {
            if (checkbox.checked === open) return;
            checkbox.checked = open;
            checkbox.setAttribute('aria-expanded', open ? 'true' : 'false');
        };

        const close = () => {
            setOpen(false);
            checkbox.blur();
        };

        checkbox.setAttribute('aria-expanded', isOpen() ? 'true' : 'false');

        on(checkbox, 'change', () => {
            checkbox.setAttribute('aria-expanded', isOpen() ? 'true' : 'false');
        });

        /* إغلاق عند اختيار رابط من القائمة */
        on(nav, 'click', (event) => {
            if (event.target.closest('a') && mobileQuery.matches) close();
        });

        /* إغلاق عند الضغط خارج القائمة */
        on(document, 'pointerdown', (event) => {
            if (!isOpen() || !mobileQuery.matches) return;
            if (header.contains(event.target)) return;
            close();
        });

        /* Escape + اختصارات لوحة المفاتيح */
        on(document, 'keydown', (event) => {
            if (!isOpen()) return;
            if (event.key === 'Escape' || event.key === 'Esc') {
                event.preventDefault();
                close();
                return;
            }
            if (event.key === 'ArrowDown' && event.target === checkbox) {
                event.preventDefault();
                const firstLink = $('a', nav);
                if (firstLink) firstLink.focus();
            }
        });

        /* إغلاق تلقائي عند التحويل إلى عرض سطح المكتب */
        const onBreakpoint = () => {
            if (!mobileQuery.matches) setOpen(false);
        };
        if (typeof mobileQuery.addEventListener === 'function') {
            mobileQuery.addEventListener('change', onBreakpoint);
        } else if (typeof mobileQuery.addListener === 'function') {
            mobileQuery.addListener(onBreakpoint);
        }
    }

    /* =========================================================================
     * 11) حالة الـ Header عند التمرير
     * ========================================================================= */

    function initHeaderScroll() {
        const header = $('.site-header');
        if (!header) return;

        const update = rafThrottle(() => {
            header.classList.toggle('is-scrolled', window.pageYOffset > 30);
        });

        on(window, 'scroll', update, { passive: true });
        update();
    }

    /* =========================================================================
     * 12) تمرير سلس للروابط الداخلية (مع مراعاة الـ Header الثابت)
     * ========================================================================= */

    function initSmoothScroll() {
        on(document, 'click', (event) => {
            if (event.defaultPrevented || event.button !== 0) return;
            if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

            const link = event.target.closest('a[href]');
            if (!link) return;

            const href = link.getAttribute('href') || '';
            if (!href || href === '#') return;

            let target = null;
            let hash = '';

            if (href.charAt(0) === '#') {
                hash = href.slice(1);
                target = document.getElementById(hash);
            } else if (href.indexOf('#') > -1 && link.origin === window.location.origin &&
                link.pathname === window.location.pathname) {
                hash = href.slice(href.indexOf('#') + 1);
                target = document.getElementById(hash);
            }

            if (!target) return;

            event.preventDefault();
            target.scrollIntoView({
                behavior: prefersReducedMotion() ? 'auto' : 'smooth',
                block: 'start'
            });

            if (hash) {
                try {
                    window.history.replaceState(null, '', '#' + encodeURIComponent(hash));
                } catch (error) {
                    /* بعض المتصفحات تمنع replaceState على file:// */
                }
            }

            if (!target.hasAttribute('tabindex')) target.setAttribute('tabindex', '-1');
            target.focus({ preventScroll: true });
        });
    }

    /* =========================================================================
     * 13) فلترة وبحث صفحة القائمة
     * ========================================================================= */

    function initMenuFilters() {
        const filtersSection = $('.menu-filters-section');
        const cards = $$('.card--dish[data-id]');
        if (!filtersSection || !cards.length) return;

        const searchInput = $('#filter-search');
        const categorySelect = $('#filter-category');
        const sortSelect = $('#filter-sort');
        const sections = $$('.menu-section');
        const quickLinks = $$('.menu-categories-nav a[href^="#"]');

        const state = { category: 'all', search: '', sort: 'default' };
        const haystacks = new Map();
        let emptyMessage = null;

        /* نصوص البحث تُحسب مرة واحدة لكل بطاقة (سرعة) */
        const categoryLabels = {};
        CATEGORIES.forEach((category) => { categoryLabels[category.value] = category.label; });

        cards.forEach((card) => {
            const name = $('.card__title', card);
            const text = $('.card__text', card);
            const categoryLabel = categoryLabels[card.dataset.category] || '';
            haystacks.set(card, normalizeText(
                (name ? name.textContent : '') + ' ' +
                (text ? text.textContent : '') + ' ' +
                categoryLabel + ' ' + (card.dataset.category || '')
            ));
        });

        /* التصنيفات الفعلية الموجودة فقط (حتى لا يظهر تصنيف بلا أطباق)
           «all» تبقى دائماً، والباقي يُعرض فقط إن كان له أطباق على الصفحة */
        const presentCategories = new Set(
            Array.prototype.map.call(cards, (card) => card.dataset.category)
        );
        const usableCategories = CATEGORIES.filter(
            (category) => category.value === 'all' || presentCategories.has(category.value)
        );

        /* عدّاد الأطباق لكل تصنيف (يظهر على كل شريحة) */
        const counts = {};
        cards.forEach((card) => {
            const key = card.dataset.category;
            counts[key] = (counts[key] || 0) + 1;
        });

        /* التصنيف الافتراضي: «المندي» (أول الأطباق الرئيسية) بدل «الكل» لتصغير الصفحة فورًا */
        const firstRealCategory = usableCategories.filter((c) => c.value !== 'all')[0];
        state.category = presentCategories.has('mandi') ? 'mandi'
            : (firstRealCategory ? firstRealCategory.value : 'all');

        /* مجموعات التصنيفات المنطقية (الترتيب نفسه الذي تظهر به الأقسام) */
        const CATEGORY_GROUPS = [
            { label: 'مقبلات وفطور', values: ['appetizers', 'salads', 'breakfast'] },
            { label: 'أطباق تقليدية', values: ['saltah', 'fahsa', 'shafot', 'maassob', 'traditional'] },
            { label: 'أطباق رئيسية', values: ['mandi', 'madhbi', 'madoon', 'meats', 'chicken', 'fish'] },
            { label: 'مشروبات وحلويات', values: ['drinks', 'desserts'] }
        ];

        const labelOf = {};
        CATEGORIES.forEach((category) => { labelOf[category.value] = category.label; });
        const usableValues = usableCategories.map((category) => category.value);

        /* الشريط الوحيد للتصنيفات: مجموعات + شرائح + عدّادات داخل .menu-categories-nav__list
           (كان هناك شريط روابط ثانٍ؛ يستبدله هذا عند تشغيل JS، ويبقى كوسيلة احتياطية) */
        const catsNav = $('.menu-categories-nav');
        const catsList = $('.menu-categories-nav__list');

        const makeChip = (value, label) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'menu-cat-chip menu-filter-button';
            button.dataset.category = value;
            button.setAttribute('aria-pressed', 'false');
            button.appendChild(document.createTextNode(label));
            const badge = document.createElement('span');
            badge.className = 'menu-cat-chip__count';
            badge.textContent = value === 'all' ? cards.length : (counts[value] || 0);
            button.appendChild(badge);
            return button;
        };

        if (catsList) {
            catsList.textContent = '';

            /* «الكل» أولاً */
            const allItem = document.createElement('li');
            allItem.appendChild(makeChip('all', labelOf.all || 'الكل'));
            catsList.appendChild(allItem);

            /* المجموعات المنطقية */
            const grouped = new Set(['all']);
            CATEGORY_GROUPS.forEach((group) => {
                const values = group.values.filter((value) => usableValues.indexOf(value) > -1);
                if (!values.length) return;
                const groupItem = document.createElement('li');
                groupItem.className = 'menu-cat-group';
                const groupLabel = document.createElement('span');
                groupLabel.className = 'menu-cat-group__label';
                groupLabel.textContent = group.label;
                groupItem.appendChild(groupLabel);
                values.forEach((value) => {
                    groupItem.appendChild(makeChip(value, labelOf[value] || value));
                    grouped.add(value);
                });
                catsList.appendChild(groupItem);
            });

            /* أي تصنيف لم يُدرج في مجموعة (احتياطي) */
            usableCategories.forEach((category) => {
                if (grouped.has(category.value)) return;
                const item = document.createElement('li');
                item.appendChild(makeChip(category.value, category.label));
                catsList.appendChild(item);
            });

            /* شريحة مختصرة للعروض (تفتح قسم العروض) دون تكرارها مع الأطباق */
            const offersItem = document.createElement('li');
            offersItem.className = 'menu-cat-chip--offers';
            offersItem.innerHTML =
                '<a class="menu-cat-chip menu-cat-chip--offer" href="index.html#offers">العروض</a>';
            catsList.appendChild(offersItem);
        }

        const bringActiveIntoView = () => {
            if (!catsList) return;
            const active = catsList.querySelector('.menu-cat-chip.is-active');
            if (active && active.scrollIntoView) {
                try { active.scrollIntoView({ inline: 'center', block: 'nearest' }); }
                catch (error) { /* تجاهل */ }
            }
        };

        on(catsList || catsNav || filtersSection, 'click', (event) => {
            const button = event.target.closest('.menu-cat-chip[data-category]');
            if (!button) return;
            state.category = button.dataset.category;
            if (categorySelect) categorySelect.value = state.category;
            apply();
            bringActiveIntoView();
        });

        /* مزامنة الـ select مع نفس القائمة */
        if (categorySelect) {
            categorySelect.innerHTML = usableCategories.map((category) =>
                '<option value="' + category.value + '">' + category.label + '</option>'
            ).join('');
            categorySelect.value = state.category;
            on(categorySelect, 'change', () => {
                state.category = categorySelect.value;
                apply();
            });
        }

        /* البحث الفوري */
        if (searchInput) {
            const runSearch = rafThrottle(() => {
                state.search = normalizeText(searchInput.value);
                apply();
            });
            on(searchInput, 'input', runSearch);
            on(searchInput, 'search', runSearch);
        }

        /* الترتيب */
        if (sortSelect) {
            on(sortSelect, 'change', () => {
                state.sort = sortSelect.value;
                apply();
            });
        }

        /* روابط الأقسام السريعة: إن كان القسم مخفياً نعود لـ "الكل" */
        on(quickLinks, 'click', (event) => {
            const link = event.target.closest('a');
            const target = link ? document.getElementById(link.hash.slice(1)) : null;
            if (!target || target.hidden) {
                state.category = 'all';
                if (categorySelect) categorySelect.value = 'all';
                apply();
            }
        });

        /* رسالة "لا نتائج" */
        emptyMessage = document.createElement('p');
        emptyMessage.className = 'menu-empty';
        emptyMessage.setAttribute('role', 'status');
        emptyMessage.setAttribute('aria-live', 'polite');
        emptyMessage.textContent = NO_RESULTS_MESSAGE;
        emptyMessage.hidden = true;
        const anchor = $('.menu-categories-nav');
        if (anchor) anchor.parentNode.insertBefore(emptyMessage, anchor);
        else filtersSection.parentNode.appendChild(emptyMessage);

function sortCards() {
            if (state.sort === 'popular') {
                sections.forEach((section) => {
                    const list = $('ul', section);
                    if (!list) return;
                    const rows = $$('.card--dish', list);
                    rows.sort((first, second) =>
                        popularityOf(second.dataset.id) - popularityOf(first.dataset.id));
                    rows.forEach((row) => list.appendChild(row));
                });
                return;
            }

            if (state.sort === 'name-asc') {
                sections.forEach((section) => {
                    const list = $('ul', section);
                    if (!list) return;
                    const rows = $$('.card--dish', list);
                    rows.sort((first, second) => {
                        const a = ($('.card__title', first) || {}).textContent || '';
                        const b = ($('.card__title', second) || {}).textContent || '';
                        return a.trim().localeCompare(b.trim(), 'ar');
                    });
                    rows.forEach((row) => list.appendChild(row));
                });
                return;
            }

            if (state.sort === 'price-asc' || state.sort === 'price-desc') {
                const direction = state.sort === 'price-asc' ? 1 : -1;
                sections.forEach((section) => {
                    const list = $('ul', section);
                    if (!list) return;
                    const rows = $$('.card--dish', list);
                    rows.sort((first, second) => {
                        const a = parsePrice(first.dataset.price ||
                            (DishCard.read(first) || {}).price || 0);
                        const b = parsePrice(second.dataset.price ||
                            (DishCard.read(second) || {}).price || 0);
                        return (a - b) * direction;
                    });
                    rows.forEach((row) => list.appendChild(row));
                });
            }
        }

        function apply() {
            let visibleCount = 0;

            cards.forEach((card) => {
                const matchesCategory = state.category === 'all' ||
                    card.dataset.category === state.category;
                const matchesSearch = !state.search ||
                    haystacks.get(card).indexOf(state.search) > -1;
                const visible = matchesCategory && matchesSearch;
                card.hidden = !visible;
                if (visible) visibleCount += 1;
            });

            sections.forEach((section) => {
                section.hidden = !section.querySelector('.card--dish:not([hidden])');
            });

            sortCards();

            if (emptyMessage) emptyMessage.hidden = visibleCount > 0;

            $$('.menu-filter-button').forEach((button) => {
                const active = button.dataset.category === state.category;
                button.classList.toggle('is-active', active);
                button.setAttribute('aria-pressed', active ? 'true' : 'false');
            });

            const total = cards.length;
            if (searchInput) {
                searchInput.setAttribute('aria-describedby', 'menu-results-count');
            }
            let counter = document.getElementById('menu-results-count');
            if (!counter) {
                counter = document.createElement('p');
                counter.id = 'menu-results-count';
                counter.className = 'menu-results-count';
                counter.setAttribute('aria-live', 'polite');
                filtersSection.appendChild(counter);
            }
            counter.textContent = 'عدد الأطباق المعروضة: ' + visibleCount + ' من ' + total;
        }

        apply();
        bringActiveIntoView();
    }

    /* =========================================================================
     * 14) صفحة المنتج: قراءة المعرف من الرابط + الكمية + الإضافة للسلة
     * ========================================================================= */

    function initProductDetails() {
        const section = $('#product');
        if (!section) return;

        const params = new URLSearchParams(window.location.search);
        const requestedId = params.get('id');
        const product = requestedId ? MOCK_PRODUCTS[requestedId] : null;

        if (requestedId && !product) {
            showToast('تعذّر العثور على بيانات هذا الطبق في النسخة التجريبية.', 'error', 5000);
        } else if (product) {
            renderProduct(product);
        }

        const dishInput = $('input[name="dish_id"]');
        const dish = dishInput ? MOCK_PRODUCTS[dishInput.value] : null;
        const quantityInput = $('#quantity');

        if (quantityInput) Quantity.enhance(quantityInput);

        const form = $('.order-form');
        if (form) {
            on(form, 'submit', (event) => {
                event.preventDefault();
                const id = ($('input[name="dish_id"]', form) || {}).value;
                const current = MOCK_PRODUCTS[id] || dish;
                if (!current) {
                    showToast('تعذّر تحديد الطبق. حاول مرة أخرى.', 'error');
                    return;
                }

                const sizeInput = $('input[name="size"]:checked', form);
                const size = sizeInput ? sizeInput.value : 'regular';
                const extras = $$('input[name="extras[]"]:checked', form).map((input) => {
                    const label = $('label[for="' + input.id + '"]', form);
                    return {
                        value: input.value,
                        label: label ? label.textContent.trim() : input.value
                    };
                });

                const extrasTotal = extras.reduce(
                    (sum, extra) => sum + (EXTRA_PRICES[extra.value] || 0), 0);
                const unitPrice = Math.round(
                    current.price * (SIZE_MULTIPLIERS[size] || 1) + extrasTotal);

                const options = [SIZE_LABELS[size] || SIZE_LABELS.regular].concat(
                    extras.map((extra) => extra.label));

                const quantity = Quantity.read(quantityInput);

                Cart.add({
                    id: current.id,
                    name: current.name,
                    price: unitPrice,
                    image: current.image,
                    options: options
                }, quantity);

                showToast('تمت إضافة ' + current.name + ' إلى الطلب.', 'success');
            });
        }
    }

    function renderProduct(product) {
        const section = $('#product');
        section.dataset.productId = product.id;

        const title = $('#product-title');
        if (title) title.textContent = product.name;

        const image = $('.product__image');
        if (image) {
            image.setAttribute('src', product.image);
            image.setAttribute('alt', product.name);
        }

        const categoryLink = $('.product__category a');
        if (categoryLink) {
            categoryLink.textContent = product.categoryLabel;
            categoryLink.setAttribute('href', 'menu.html#' + product.category);
        }

        const priceNode = $('.product__price-value');
        if (priceNode) priceNode.textContent = formatNumber(product.price);

        const shortDescription = $('.product__short-description');
        if (shortDescription) shortDescription.textContent = product.shortDescription;

        const longDescription = $('.product__description p');
        if (longDescription) longDescription.textContent = product.longDescription;

        const ingredientList = $('.product__ingredients ul');
        if (ingredientList) {
            ingredientList.innerHTML = product.ingredients
                .map((item) => '<li>' + escapeHtml(item) + '</li>').join('');
        }

        const dishInput = $('input[name="dish_id"]');
        if (dishInput) dishInput.value = product.id;

        const nameInput = $('input[name="dish_name"]');
        if (nameInput) nameInput.value = product.name;

        const crumb = $('.breadcrumb [aria-current="page"]');
        if (crumb) crumb.textContent = product.name;

        const thumbs = $$('.product__thumbs img');
        thumbs.forEach((thumb, index) => {
            thumb.setAttribute('alt', product.name + ' — صورة ' + (index + 2));
        });

        document.title = product.name + ' | مطعم اليمن الأصيل';
    }

    /* =========================================================================
     * 15) أزرار "أضف إلى الطلب" و"اطلب العرض" (تفويض الأحداث)
     * ========================================================================= */

    const POPULARITY_KEY = 'aly_restaurant_popularity_v1';
    function popularityMap() {
        try { return JSON.parse(localStorage.getItem(POPULARITY_KEY)) || {}; }
        catch (error) { return {}; }
    }
    function bumpPopularity(id) {
        if (!id) return;
        const map = popularityMap();
        map[id] = (map[id] || 0) + 1;
        try { localStorage.setItem(POPULARITY_KEY, JSON.stringify(map)); } catch (error) { /* تجاهل */ }
    }
    function popularityOf(id) {
        return popularityMap()[id] || 0;
    }

    function initAddToCart() {
        on(document, 'click', (event) => {
            const button = event.target.closest('[data-add-to-order], [data-order-offer]');
            if (!button) return;

            const card = button.closest('[data-id]');
            const dish = DishCard.read(card);
            if (!dish) {
                showToast('تعذّر قراءة بيانات الطبق.', 'error');
                return;
            }

            const quantityInput = Quantity.read($('#quantity'));
            const amount = card === card.closest('#product') ? quantityInput : 1;

            Cart.add(dish, amount);
            bumpPopularity(dish.id || (card && card.dataset ? card.dataset.id : ''));
            showToast('تمت إضافة ' + dish.name + ' إلى الطلب.', 'success');
        });
    }

    /* =========================================================================
     * 16) التحقق من النماذج (واجهة فقط — لا إرسال لأي خادم)
     * ========================================================================= */

    const Validator = {
        errorNode(input) {
            const id = input.id + '-error';
            let node = document.getElementById(id);
            if (!node) {
                node = document.createElement('p');
                node.className = 'field-error';
                node.id = id;
                node.setAttribute('role', 'alert');
                const field = input.closest('.form-field') || input.parentNode;
                field.appendChild(node);
            }
            return node;
        },

        fail(input, message) {
            const node = this.errorNode(input);
            node.textContent = message;
            input.setAttribute('aria-invalid', 'true');
            const described = (input.getAttribute('aria-describedby') || '').trim();
            if (described.indexOf(node.id) === -1) {
                input.setAttribute('aria-describedby',
                    described ? described + ' ' + node.id : node.id);
            }
            return false;
        },

        pass(input) {
            const node = document.getElementById(input.id + '-error');
            if (node) node.textContent = '';
            input.removeAttribute('aria-invalid');
            return true;
        },

        required(input, label) {
            const value = String(input.value || '').trim();
            if (!value) return this.fail(input, label + ' مطلوب.');
            return this.pass(input);
        },

        minLength(input, label, length) {
            const value = String(input.value || '').trim();
            if (value.length < length) {
                return this.fail(input, label + ' يجب أن يكون ' + length + ' أحرف على الأقل.');
            }
            return this.pass(input);
        },

        email(input, label) {
            const value = String(input.value || '').trim();
            if (!value) return this.fail(input, label + ' مطلوب.');
            const valid = /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value);
            if (!valid) return this.fail(input, 'صيغة البريد الإلكتروني غير صحيحة.');
            return this.pass(input);
        },

        optionalEmail(input, label) {
            const value = String(input.value || '').trim();
            if (!value) return this.pass(input);
            if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(value)) {
                return this.fail(input, 'صيغة البريد الإلكتروني غير صحيحة.');
            }
            return this.pass(input);
        },

        phone(input, label) {
            const value = String(input.value || '').trim();
            if (!value) return this.fail(input, label + ' مطلوب.');
            const digits = value.replace(/[^\d]/g, '');
            if (digits.length < 9 || digits.length > 15) {
                return this.fail(input, 'أدخل رقم هاتف صحيح (9 أرقام على الأقل).');
            }
            return this.pass(input);
        },

        optionalPhone(input, label) {
            const value = String(input.value || '').trim();
            if (!value) return this.pass(input);
            return this.phone(input, label);
        },

        numberRange(input, label, min, max) {
            const value = parseInt(input.value, 10);
            if (isNaN(value)) return this.fail(input, label + ' مطلوب.');
            if (value < min || value > max) {
                return this.fail(input, label + ' يجب أن يكون بين ' + min + ' و ' + max + '.');
            }
            return this.pass(input);
        },

        notPastDate(input, label) {
            const value = String(input.value || '').trim();
            if (!value) return this.fail(input, label + ' مطلوب.');
            const today = todayISO();
            if (value < today) return this.fail(input, label + ' لا يمكن أن يكون في الماضي.');
            return this.pass(input);
        },

        timeRange(input, label, from, to) {
            const value = String(input.value || '').trim();
            if (!value) return this.fail(input, label + ' مطلوب.');
            if (value < from || value > to) {
                return this.fail(input, label + ' يجب أن يكون بين ' + from + ' و ' + to + '.');
            }
            return this.pass(input);
        },

        checked(input, message) {
            if (!input.checked) return this.fail(input, message);
            return this.pass(input);
        },

        successPanel(form, title, message) {
            let panel = form.parentNode.querySelector('.form-success');
            if (!panel) {
                panel = document.createElement('div');
                panel.className = 'form-success';
                panel.setAttribute('role', 'status');
                panel.setAttribute('tabindex', '-1');
                form.parentNode.insertBefore(panel, form);
            }
            panel.innerHTML =
                '<p class="form-success__title">' + escapeHtml(title) + '</p>' +
                '<p class="form-success__text">' + escapeHtml(message) + '</p>';
            panel.focus();
            return panel;
        }
    };

    function initReservationForm() {
        const form = $('.reservation-form');
        if (!form) return;

        const nameInput = $('#guest-name');
        const phoneInput = $('#guest-phone');
        const emailInput = $('#guest-email');
        const guestsInput = $('#guests-count');
        const dateInput = $('#reservation-date');
        const timeInput = $('#reservation-time');
        const agreeInput = $('#agree-notice');

        /* الحد الأدنى للتاريخ = اليوم (لا يمكن اختيار تاريخ ماضٍ) */
        if (dateInput) {
            dateInput.setAttribute('min', todayISO());
            if (!dateInput.value) dateInput.value = todayISO();
        }

        /* التحقق الفوري بعد مغادرة الحقل */
        const liveChecks = [
            [nameInput, () => Validator.minLength(nameInput, 'الاسم', 3)],
            [phoneInput, () => Validator.phone(phoneInput, 'رقم الهاتف')],
            [emailInput, () => Validator.optionalEmail(emailInput, 'البريد الإلكتروني')]
        ];
        liveChecks.forEach((pair) => {
            const input = pair[0];
            if (input) on(input, 'blur', pair[1]);
        });

        on(form, 'submit', (event) => {
            event.preventDefault();

            const checks = [
                Validator.minLength(nameInput, 'الاسم', 3),
                Validator.phone(phoneInput, 'رقم الهاتف'),
                Validator.optionalEmail(emailInput, 'البريد الإلكتروني'),
                Validator.numberRange(guestsInput, 'عدد الأشخاص', 1, 30),
                Validator.notPastDate(dateInput, 'تاريخ الحجز'),
                Validator.timeRange(timeInput, 'وقت الحجز', '10:00', '23:00'),
                Validator.checked(agreeInput, 'يجب الموافقة على سياسة الحجز.')
            ];

            if (checks.indexOf(false) > -1) {
                showToast('يرجى تصحيح الحقول المطلوبة قبل الإرسال.', 'error');
                const firstInvalid = $('.reservation-form [aria-invalid="true"]', form);
                if (firstInvalid) firstInvalid.focus();
                return;
            }

            Validator.successPanel(
                form,
                'تم إرسال طلب الحجز بنجاح.',
                'نسخة تجريبية للواجهة فقط: لم يتم حفظ الحجز في قاعدة بيانات، ' +
                'وسيتم الربط مع PHP/MySQL في المرحلة الرابعة.'
            );
            showToast('تم إرسال طلب الحجز بنجاح.', 'success');
            /* لا نفرّغ الحقول: نحافظ على بيانات المستخدم ونترك رسالة النجاح ظاهرة */
        });

        on(form, 'reset', () => {
            window.setTimeout(() => {
                $$('.field-error', form).forEach((node) => { node.textContent = ''; });
                $$('[aria-invalid]', form).forEach((node) => node.removeAttribute('aria-invalid'));
                const panel = form.parentNode.querySelector('.form-success');
                if (panel) panel.remove();
            }, 0);
        });
    }

    function initContactForm() {
        const form = $('.contact-form');
        if (!form) return;

        const nameInput = $('#contact-name');
        const emailInput = $('#contact-email');
        const phoneInput = $('#contact-phone');
        const subjectInput = $('#contact-subject');
        const messageInput = $('#contact-message');

        on(nameInput, 'blur', () => Validator.minLength(nameInput, 'الاسم', 3));
        on(emailInput, 'blur', () => Validator.email(emailInput, 'البريد الإلكتروني'));
        on(messageInput, 'blur', () => Validator.minLength(messageInput, 'الرسالة', 10));

        on(form, 'submit', (event) => {
            event.preventDefault();

            const checks = [
                Validator.minLength(nameInput, 'الاسم', 3),
                Validator.email(emailInput, 'البريد الإلكتروني'),
                Validator.optionalPhone(phoneInput, 'رقم الهاتف'),
                Validator.required(subjectInput, 'الموضوع'),
                Validator.minLength(messageInput, 'الرسالة', 10)
            ];

            if (checks.indexOf(false) > -1) {
                showToast('يرجى تصحيح الحقول المطلوبة قبل الإرسال.', 'error');
                const firstInvalid = $('.contact-form [aria-invalid="true"]', form);
                if (firstInvalid) firstInvalid.focus();
                return;
            }

            Validator.successPanel(
                form,
                'تم استلام رسالتك بنجاح.',
                'نسخة تجريبية للواجهة فقط: لم يتم إرسال أي بيانات إلى خادم، ' +
                'وسيتم ربط النموذج بـ PHP في المرحلة الرابعة.'
            );
            showToast('تم استلام رسالتك بنجاح.', 'success');
            /* لا نفرّغ الحقول: نحافظ على بيانات المستخدم ونترك رسالة النجاح ظاهرة */
        });

        on(form, 'reset', () => {
            window.setTimeout(() => {
                $$('.field-error', form).forEach((node) => { node.textContent = ''; });
                $$('[aria-invalid]', form).forEach((node) => node.removeAttribute('aria-invalid'));
                const panel = form.parentNode.querySelector('.form-success');
                if (panel) panel.remove();
            }, 0);
        });
    }

    /* =========================================================================
     * 17) معرض الصور (Lightbox) + صورة المنتج
     * ========================================================================= */

    const Lightbox = {
        element: null,
        captionNode: null,
        counterNode: null,
        items: [],
        index: 0,

        build() {
            if (this.element) return this.element;
            const holder = document.createElement('div');
            holder.innerHTML = '' +
                '<div class="lightbox" id="gallery-lightbox" role="dialog" aria-modal="true" ' +
                'aria-label="عرض الصورة" hidden>' +
                '  <button class="lightbox__close" type="button" data-lightbox-close ' +
                'aria-label="إغلاق الصورة (Esc)">&#10005;</button>' +
                '  <button class="lightbox__nav lightbox__nav--prev" type="button" ' +
                'data-lightbox-prev aria-label="الصورة السابقة">&#8594;</button>' +
                '  <figure class="lightbox__figure">' +
                '    <img class="lightbox__image" src="" alt="">' +
                '    <figcaption class="lightbox__caption"></figcaption>' +
                '  </figure>' +
                '  <button class="lightbox__nav lightbox__nav--next" type="button" ' +
                'data-lightbox-next aria-label="الصورة التالية">&#8592;</button>' +
                '  <p class="lightbox__counter" aria-live="polite"></p>' +
                '</div>';
            this.element = $('#gallery-lightbox', holder);
            document.body.appendChild(this.element);
            this.captionNode = $('.lightbox__caption', this.element);
            this.counterNode = $('.lightbox__counter', this.element);

            on(this.element, 'click', (event) => {
                if (event.target.closest('[data-lightbox-close]')) {
                    this.close();
                } else if (event.target.closest('[data-lightbox-prev]')) {
                    this.step(-1);
                } else if (event.target.closest('[data-lightbox-next]')) {
                    this.step(1);
                } else if (event.target === this.element ||
                    event.target.classList.contains('lightbox__figure')) {
                    this.close();
                }
            });

            on(document, 'keydown', (event) => {
                if (!Overlay.isOpen(this.element)) return;
                const rtl = document.documentElement.getAttribute('dir') === 'rtl';
                const nextKey = rtl ? 'ArrowLeft' : 'ArrowRight';
                const prevKey = rtl ? 'ArrowRight' : 'ArrowLeft';
                if (event.key === nextKey) this.step(1);
                if (event.key === prevKey) this.step(-1);
            });

            return this.element;
        },

        open(items, index) {
            this.build();
            this.items = items;
            this.index = clamp(index || 0, 0, items.length - 1);
            this.paint();
            Overlay.open(this.element);
            const closeButton = $('[data-lightbox-close]', this.element);
            if (closeButton) closeButton.focus();
        },

        close() {
            Overlay.close(this.element);
        },

        step(delta) {
            if (!this.items.length) return;
            this.index = (this.index + delta + this.items.length) % this.items.length;
            this.paint();
        },

        paint() {
            const item = this.items[this.index];
            if (!item) return;
            const image = $('.lightbox__image', this.element);
            image.setAttribute('src', item.src);
            image.setAttribute('alt', item.alt || '');
            this.captionNode.textContent = item.caption || '';
            this.counterNode.textContent = (this.index + 1) + ' / ' + this.items.length;

            const multiple = this.items.length > 1;
            $('[data-lightbox-prev]', this.element).hidden = !multiple;
            $('[data-lightbox-next]', this.element).hidden = !multiple;
            this.counterNode.hidden = !multiple;
        }
    };

    function initGallery() {
        /* معرض الصفحة الرئيسية */
        const galleryItems = $$('.gallery__item');
        if (galleryItems.length) {
            const items = [];
            galleryItems.forEach((item) => {
                const image = $('img', item);
                const caption = $('figcaption', item);
                const figure = $('figure', item);
                if (!image) return;

                const entry = {
                    src: image.getAttribute('src'),
                    alt: image.getAttribute('alt') || '',
                    caption: caption ? caption.textContent.trim() : ''
                };
                items.push(entry);

                if (figure) {
                    figure.setAttribute('tabindex', '0');
                    figure.setAttribute('role', 'button');
                    figure.setAttribute('aria-haspopup', 'dialog');
                    figure.setAttribute('aria-label',
                        'عرض الصورة بحجم كبير: ' + (entry.caption || entry.alt));
                    const activate = (event) => {
                        event.preventDefault();
                        Lightbox.open(items, items.indexOf(entry));
                    };
                    on(figure, 'click', activate);
                    on(figure, 'keydown', (event) => {
                        if (event.key === 'Enter' || event.key === ' ') activate(event);
                    });
                }
            });
        }

        /* صورة المنتج الرئيسية + الصور المصغرة */
        const productImage = $('.product__image');
        if (productImage) {
            const thumbs = $$('.product__thumbs img').map((thumb) => ({
                src: thumb.getAttribute('src'),
                alt: thumb.getAttribute('alt') || '',
                caption: thumb.getAttribute('alt') || ''
            }));
            const main = {
                src: productImage.getAttribute('src'),
                alt: productImage.getAttribute('alt') || '',
                caption: productImage.getAttribute('alt') || ''
            };
            const items = [main].concat(thumbs);
            const open = () => Lightbox.open(items, 0);
            productImage.setAttribute('role', 'button');
            productImage.setAttribute('tabindex', '0');
            productImage.setAttribute('aria-haspopup', 'dialog');
            productImage.setAttribute('aria-label', 'تكبير صورة الطبق');
            on(productImage, 'click', open);
            on(productImage, 'keydown', (event) => {
                if (event.key === 'Enter' || event.key === ' ') {
                    event.preventDefault();
                    open();
                }
            });
        }
    }

    /* =========================================================================
     * 18) تقييم النجوم (تجريبي — لا يُحفظ)
     * ========================================================================= */

    function initReviewForm() {
        const form = $('[data-review-form]');
        if (!form) return;

        const group = $('[data-star-rating]', form);
        const output = $('[data-review-output]', form);
        if (!group) return;

        const labels = $$('label', group);
        const valueOf = (label) => parseInt((label.getAttribute('for') || '').split('-')[1], 10) || 0;

        const paint = (value) => {
            labels.forEach((label) => {
                label.classList.toggle('is-filled', valueOf(label) <= value);
            });
        };

        labels.forEach((label) => {
            on(label, 'mouseenter', () => paint(valueOf(label)));
            on(label, 'click', () => {
                const value = valueOf(label);
                paint(value);
                if (output) output.textContent = 'اخترت ' + value + ' من 5';
            });
        });

        on(group, 'mouseleave', () => {
            const checked = $('input:checked', group);
            paint(checked ? parseInt(checked.value, 10) : 0);
        });

        on(form, 'submit', (event) => {
            event.preventDefault();
            const checked = $('input:checked', group);
            if (!checked) {
                showToast('اختر تقييماً من 1 إلى 5 نجوم أولاً.', 'error');
                const first = $('input', group);
                if (first) first.focus();
                return;
            }
            showToast('شكراً لك! تم عرض تقييمك في هذه النسخة التجريبية فقط.', 'success');
            if (output) {
                output.textContent = 'تقييمك: ' + checked.value + ' من 5 — ' +
                    'شكراً لك (نسخة تجريبية، لم يُحفظ في قاعدة بيانات).';
            }
        });
    }

    /* =========================================================================
     * 19) العد التنازلي للعروض — التاريخ من data-countdown-end
     * ========================================================================= */

    function initCountdowns() {
        const nodes = $$('[data-countdown-end]');
        if (!nodes.length) return;

        nodes.forEach((node) => {
            const time = $('[data-countdown-time]', node);
            if (time) time.setAttribute('dir', 'auto');
        });

        const finish = (node) => {
            const time = $('[data-countdown-time]', node);
            const label = $('.offer-countdown__label', node);
            if (label) label.textContent = '';
            if (time) time.textContent = 'انتهى العرض';
            node.classList.add('is-expired');
        };

        const tick = () => {
            const now = Date.now();
            let active = 0;

            nodes.forEach((node) => {
                if (node.classList.contains('is-expired')) return;
                const end = new Date(node.dataset.countdownEnd).getTime();
                const time = $('[data-countdown-time]', node);
                if (isNaN(end)) {
                    if (time) time.textContent = '--:--:--';
                    return;
                }

                const remaining = end - now;
                if (remaining <= 0) {
                    finish(node);
                    return;
                }

                active += 1;
                const totalSeconds = Math.floor(remaining / 1000);
                const days = Math.floor(totalSeconds / 86400);
                const hours = Math.floor((totalSeconds % 86400) / 3600);
                const minutes = Math.floor((totalSeconds % 3600) / 60);
                const seconds = totalSeconds % 60;
                const pad = (value) => String(value).padStart(2, '0');
                const clock = pad(hours) + ':' + pad(minutes) + ':' + pad(seconds);
                if (time) {
                    time.textContent = days > 0 ? days + ' يوم ' + clock : clock;
                }
            });

            if (!active) window.clearInterval(interval);
        };

        const interval = window.setInterval(tick, 1000);
        tick();
    }

    /* =========================================================================
     * 20) ظهور العناصر عند التمرير (IntersectionObserver)
     * ========================================================================= */

    function initScrollReveal() {
        if (!('IntersectionObserver' in window) || prefersReducedMotion()) return;

        const selector = [
            '.section__header', '.card--dish', '.card--offer', '.card--testimonial',
            '.gallery__item', '.why-us__item', '.story__item', '.contact-card',
            '.testimonial', '.map-section', '.menu-section .menu-section__header',
            '.reservation-aside', '.product__media', '.product__details'
        ].join(', ');

        const targets = $$(selector);
        if (!targets.length) return;

        document.documentElement.classList.add('has-reveal');
        targets.forEach((target) => target.setAttribute('data-reveal', ''));

        const revealAll = () => {
            targets.forEach((target) => target.classList.add('is-revealed'));
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-revealed');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -60px 0px' });

        targets.forEach((target) => observer.observe(target));

        /* شبكة أمان: بعد 4 ثوانٍ نكشف كل ما لم يظهر */
        window.setTimeout(revealAll, 4000);
    }

    /* =========================================================================
     * 21) زر العودة للأعلى
     * ========================================================================= */

    function initBackToTop() {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'back-to-top';
        button.setAttribute('aria-label', 'العودة إلى أعلى الصفحة');
        button.setAttribute('title', 'العودة إلى أعلى الصفحة');
        button.innerHTML = '<span aria-hidden="true">&#8593;</span>';
        button.hidden = true;
        document.body.appendChild(button);

        const update = rafThrottle(() => {
            button.hidden = window.pageYOffset < 500;
        });

        on(window, 'scroll', update, { passive: true });
        on(button, 'click', () => {
            window.scrollTo({ top: 0, behavior: prefersReducedMotion() ? 'auto' : 'smooth' });
            const skipLink = $('.skip-link');
            const brand = $('.site-brand__link');
            const focusTarget = skipLink || brand;
            if (focusTarget) {
                window.setTimeout(() => focusTarget.focus({ preventScroll: true }), 320);
            }
        });

        update();
    }

    /* =========================================================================
     * 22) الرابط النشط أثناء التمرير
     * ========================================================================= */

    function initActiveNav() {
        const links = $$('a[href*="#"]').filter((link) => {
            const hash = link.hash;
            if (!hash || hash === '#') return false;
            if (!link.host || link.host !== window.location.host) return false;
            return link.pathname === window.location.pathname;
        });

        if (!links.length) return;

        const targets = [];
        links.forEach((link) => {
            const target = document.getElementById(link.hash.slice(1));
            if (target && targets.indexOf(target) === -1) targets.push(target);
        });
        if (!targets.length || !('IntersectionObserver' in window)) return;

        const linkFor = new Map();
        links.forEach((link) => {
            const target = document.getElementById(link.hash.slice(1));
            if (target && !linkFor.has(target)) linkFor.set(target, link);
        });

        let current = null;
        const setActive = (target) => {
            if (!target || target === current) return;
            current = target;
            linkFor.forEach((link, mapped) => {
                const active = mapped === target;
                link.classList.toggle('is-active', active);
                if (active) link.setAttribute('aria-current', 'true');
                else link.removeAttribute('aria-current');
            });
        };

        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) setActive(entry.target);
            });
        }, { rootMargin: '-45% 0px -50% 0px', threshold: 0 });

        targets.forEach((target) => observer.observe(target));
    }

    /* =========================================================================
     * 23) التشغيل
     * ========================================================================= */

    function init() {
        document.documentElement.classList.add('has-js');

        Overlay.init();
        initMobileMenu();
        initHeaderScroll();
        initSmoothScroll();
        initCart();
        initAddToCart();
        initMenuFilters();
        initProductDetails();
        initGallery();
        initReviewForm();
        initReservationForm();
        initContactForm();
        initCountdowns();
        initScrollReveal();
        initBackToTop();
        initActiveNav();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }

    /* إتاحة السلة لبقية الطبقات (مثل زر "أضف للسلة" من المفضّلة) */
    window.AlyCart = Cart;
})();


/*!
 * ============================================================================
 *  WOW LAYER — لمسات تفاعلية لافتة للزبائن (طبقة تحسين مستقلة فوق main.js)
 *  • شريط تقدّم التمرير
 *  • توهّج متحرك + بقعة ضوء تتبع الفأرة في قسم المقدمة
 *  • ميلان ثلاثي الأبعاد على بطاقات الأطباق
 *  • عدّاد تصاعدي لأرقام المقدمة
 *  • أزرار عائمة (واتساب + اتصال)
 *  كلها تُحقَن ديناميكياً ولا تعتمد على أي مكتبة خارجية.
 * ============================================================================
 */
(function () {
    'use strict';

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    /* 1) شريط تقدّم التمرير */
    function initProgressBar() {
        const bar = document.createElement('div');
        bar.className = 'wow-progress';
        bar.setAttribute('aria-hidden', 'true');
        document.body.appendChild(bar);

        let ticking = false;

        function update() {
            const root = document.documentElement;
            const max = root.scrollHeight - root.clientHeight;
            let progress = max > 0 ? root.scrollTop / max : 0;
            progress = Math.min(Math.max(progress, 0), 1);
            bar.style.transform = 'scaleX(' + progress + ')';
            ticking = false;
        }

        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });

        window.addEventListener('resize', update, { passive: true });
        update();
    }

    /* 2) توهّج + بقعة ضوء داخل قسم المقدمة */
    function initHeroFx() {
        const hero = document.querySelector('.hero');
        if (!hero) return;

        if (!hero.querySelector('.hero__aurora')) {
            const aurora = document.createElement('div');
            aurora.className = 'hero__aurora';
            aurora.setAttribute('aria-hidden', 'true');
            hero.insertBefore(aurora, hero.firstChild);
        }

        if (reduced) {
            hero.style.setProperty('--wow-mx', '50%');
            hero.style.setProperty('--wow-my', '50%');
            return;
        }

        if (!hero.querySelector('.hero__spotlight')) {
            const spot = document.createElement('div');
            spot.className = 'hero__spotlight';
            spot.setAttribute('aria-hidden', 'true');
            hero.insertBefore(spot, hero.firstChild);
        }

        hero.addEventListener('mousemove', function (event) {
            const rect = hero.getBoundingClientRect();
            if (!rect.width || !rect.height) return;
            hero.style.setProperty('--wow-mx', ((event.clientX - rect.left) / rect.width * 100) + '%');
            hero.style.setProperty('--wow-my', ((event.clientY - rect.top) / rect.height * 100) + '%');
        }, { passive: true });

        const touch = function () {
            hero.style.setProperty('--wow-mx', '50%');
            hero.style.setProperty('--wow-my', '50%');
        };
        hero.addEventListener('touchstart', touch, { passive: true });
        hero.addEventListener('touchmove', touch, { passive: true });
    }

    /* 3) ميلان ثلاثي الأبعاد ولمعة على بطاقات الأطباق (تفويض على مستوى المستند) */
    function initTilt() {
        if (reduced) return;

        const cards = document.querySelectorAll('.card--dish');
        Array.prototype.forEach.call(cards, function (card) {
            const img = card.querySelector('.card__media img');
            if (img) {
                img.classList.add('wow-tilt-img');
            }
        });

        if (!finePointer) return;

        document.addEventListener('mousemove', function (event) {
            const target = event.target;
            if (!target || !target.closest) return;
            const card = target.closest('.card--dish');
            if (!card) return;

            const rect = card.getBoundingClientRect();
            if (!rect.width || !rect.height) return;

            const px = (event.clientX - rect.left) / rect.width;
            const py = (event.clientY - rect.top) / rect.height;
            const rotateY = (px - 0.5) * 10;
            const rotateX = (0.5 - py) * 8;

            card.classList.add('wow-tilting');
            card.style.transform =
                'perspective(900px) rotateX(' + rotateX.toFixed(2) + 'deg) rotateY(' + rotateY.toFixed(2) + 'deg) translateY(-3px)';

            if (!card.__wowGlare) {
                const glare = document.createElement('span');
                glare.className = 'card__glare';
                card.appendChild(glare);
                card.__wowGlare = glare;
            }

            card.style.setProperty('--wow-gx', (event.clientX - rect.left) / rect.width * 100 + '%');
            card.style.setProperty('--wow-gy', ((event.clientY - rect.top) / rect.height * 100) + '%');
        }, { passive: true });
    }

    function resetTilt(card) {
        card.style.transform = '';
        card.classList.remove('wow-tilting');
    }

    function initTiltReset() {
        if (reduced || !finePointer) return;
        document.addEventListener('mouseout', function (event) {
            const target = event.target;
            if (!target || !target.closest) return;
            const card = target.closest('.card--dish');
            if (!card) return;
            if (event.relatedTarget && card.contains(event.relatedTarget)) return;
            resetTilt(card);
        }, { passive: true });
    }

    /* 4) عدّاد تصاعدي للأرقام في قسم المقدمة */
    function initCounters() {
        const stats = document.querySelectorAll('.hero__stats strong');
        if (!stats.length) return;

        if (reduced || !('IntersectionObserver' in window)) return;

        const container = stats[0].closest('.hero__stats') || stats[0];
        let started = false;

        const observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting && !started) {
                    started = true;
                    observer.disconnect();
                    stats.forEach(countUp);
                }
            });
        }, { threshold: 0.4 });

        observer.observe(container);
    }

    function countUp(el) {
        const raw = el.textContent;
        const match = raw.match(/^([^\d]*)(\d+(?:[.,]\d+)?)(\D*)$/);
        if (!match) return;

        const prefix = match[1];
        const suffix = match[3];
        const target = parseFloat(match[2].replace(',', '.'));
        const decimals = (match[2].split(/[.,]/)[1] || '').length;
        const duration = 1400;
        const start = performance.now();

        function tick(now) {
            const progress = Math.min((now - start) / duration, 1);
            const eased = 1 - Math.pow(1 - progress, 3);
            el.textContent = prefix + (target * eased).toFixed(decimals) + suffix;
            if (progress < 1) {
                window.requestAnimationFrame(tick);
            } else {
                el.textContent = prefix + target.toFixed(decimals) + suffix;
            }
        }

        window.requestAnimationFrame(tick);
    }

    /* 5) أزرار عائمة لافتة: واتساب + اتصال */
    const ICON_WHATSAPP = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm0 1.8c2.16 0 4.19.84 5.72 2.37a8.06 8.06 0 0 1 2.37 5.73c0 4.47-3.64 8.11-8.12 8.11a8.1 8.1 0 0 1-4.13-1.13l-.3-.18-3.12.82.83-3.04-.19-.31a8.06 8.06 0 0 1-1.24-4.31c0-4.47 3.64-8.1 8.13-8.1zm-3.6 4.2c-.17 0-.44.06-.67.31-.23.25-.88.86-.88 2.1s.9 2.44 1.03 2.6c.13.17 1.77 2.7 4.28 3.79.6.26 1.06.41 1.42.53.6.19 1.14.16 1.57.1.48-.07 1.48-.6 1.69-1.18.21-.58.21-1.08.15-1.18-.06-.1-.23-.16-.48-.29-.25-.12-1.48-.73-1.71-.81-.23-.09-.4-.13-.56.12-.17.25-.64.81-.79.98-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.39.11-.51.11-.11.25-.29.37-.43.13-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.4-.42-.56-.43-.14 0-.31-.01-.48-.01z"/></svg>';
    const ICON_CALL = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.62 10.79a15.46 15.46 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.05-.24 11.4 11.4 0 0 0 3.57.57 1 1 0 0 1 1 1V20a1 1 0 0 1-1 1A17 17 0 0 1 3 4a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1 11.4 11.4 0 0 0 .57 3.57 1 1 0 0 1-.25 1.05l-2.2 2.17z"/></svg>';
    const ICON_ARROW_UP = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 19V5"/><path d="M6 11l6-6 6 6"/></svg>';

    function initFloatingActions() {
        if (document.querySelector('.wow-fab')) return;

        const telLink = document.querySelector('a[href^="tel:"]');
        const waLink = document.querySelector('a[href*="wa.me"], a[href*="whatsapp"]');
        const telHref = telLink ? telLink.getAttribute('href') : 'tel:+966501234567';
        const waHref = waLink ? waLink.getAttribute('href') : 'https://wa.me/966501234567';

        const dock = document.createElement('div');
        dock.className = 'wow-fab';
        dock.setAttribute('aria-label', 'تواصل سريع');

        const wa = document.createElement('a');
        wa.className = 'wow-fab__btn wow-fab__btn--wa';
        wa.href = waHref;
        wa.target = '_blank';
        wa.rel = 'noopener noreferrer';
        wa.setAttribute('aria-label', 'تواصل عبر واتساب');
        wa.innerHTML = ICON_WHATSAPP;

        const call = document.createElement('a');
        call.className = 'wow-fab__btn wow-fab__btn--call';
        call.href = telHref;
        call.setAttribute('aria-label', 'اتصل بنا');
        call.innerHTML = ICON_CALL;

        dock.appendChild(wa);
        dock.appendChild(call);

        const top = document.createElement('button');
        top.type = 'button';
        top.className = 'wow-fab__btn wow-fab__btn--top';
        top.setAttribute('aria-label', 'العودة إلى الأعلى');
        top.setAttribute('title', 'العودة إلى الأعلى');
        top.innerHTML = ICON_ARROW_UP;

        top.addEventListener('click', () => {
            const reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
            window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
        });

        let ticking = false;
        const syncTop = () => {
            const y = window.pageYOffset || document.documentElement.scrollTop || 0;
            top.classList.toggle('is-visible', y > 480);
            ticking = false;
        };
        window.addEventListener('scroll', () => {
            if (!ticking) { ticking = true; window.requestAnimationFrame(syncTop); }
        }, { passive: true });
        syncTop();

        dock.appendChild(top);

        document.body.appendChild(dock);
    }

    function boot() {
        initProgressBar();
        initHeroFx();
        initTilt();
        initTiltReset();
        initCounters();
        initFloatingActions();
    }

    ready(boot);
})();


/*!
 * ============================================================================
 *  WOW LAYER 2 — سلة طائرة + شرر + بطاقة "طبق اليوم" الدوّارة
 *  تفاعلات إضافية تُحقَن تلقائياً ولا تعتمد على أي مكتبة خارجية.
 * ============================================================================
 */
(function () {
    'use strict';

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function cartTarget() {
        return document.querySelector('[data-cart-toggle]') || document.querySelector('.cart-link');
    }

    function bounce(el) {
        if (!el) return;
        el.classList.remove('wow-bounce');
        void el.offsetWidth;
        el.classList.add('wow-bounce');
    }

    /* صور تطير نحو أيقونة السلة + شرر */
    function flyToCart(sourceImg, target) {
        if (!sourceImg || !target) return;

        var s = sourceImg.getBoundingClientRect();
        var t = target.getBoundingClientRect();
        if (!s.width || !t.width) return;

        var size = Math.min(s.width, s.height, 72);
        var clone = document.createElement('img');
        clone.className = 'wow-flyer';
        clone.src = sourceImg.currentSrc || sourceImg.src;
        clone.alt = '';
        clone.setAttribute('aria-hidden', 'true');
        clone.style.left = (s.left + s.width / 2 - size / 2) + 'px';
        clone.style.top = (s.top + s.height / 2 - size / 2) + 'px';
        clone.style.width = size + 'px';
        clone.style.height = size + 'px';
        document.body.appendChild(clone);
        void clone.offsetWidth;

        var dx = (t.left + t.width / 2) - (s.left + s.width / 2);
        var dy = (t.top + t.height / 2) - (s.top + s.height / 2);
        var endScale = Math.max(0.18, 22 / size);

        window.requestAnimationFrame(function () {
            clone.style.transform = 'translate(' + dx + 'px,' + dy + 'px) scale(' + endScale + ')';
            clone.style.opacity = '0.2';
        });

        window.setTimeout(function () {
            clone.remove();
            bounce(target);
        }, 880);
    }

    function sparkle(origin) {
        var r = origin.getBoundingClientRect();
        var cx = r.left + r.width / 2;
        var cy = r.top + r.height / 2;
        var colors = ['#C8912F', '#14574A', '#E7C87E', '#2A7A68'];
        var count = 10;

        for (var i = 0; i < count; i++) {
            (function (index) {
                var dot = document.createElement('span');
                dot.className = 'wow-spark';
                dot.setAttribute('aria-hidden', 'true');
                dot.style.left = cx + 'px';
                dot.style.top = cy + 'px';
                dot.style.background = colors[index % colors.length];
                document.body.appendChild(dot);
                void dot.offsetWidth;

                var angle = (Math.PI * 2) * (index / count) + Math.random() * 0.5;
                var dist = 40 + Math.random() * 55;
                var fx = Math.cos(angle) * dist;
                var fy = Math.sin(angle) * dist;

                window.requestAnimationFrame(function () {
                    dot.style.transform = 'translate(' + fx + 'px,' + fy + 'px) scale(.35)';
                    dot.style.opacity = '0';
                });

                window.setTimeout(function () {
                    dot.remove();
                }, 760);
            })(i);
        }
    }

    function initFlyingCart() {
        document.addEventListener('click', function (event) {
            var trigger = event.target && event.target.closest
                ? event.target.closest('[data-add-to-order]')
                : null;
            if (!trigger) return;

            var target = cartTarget();
            if (reduced) {
                bounce(target);
                return;
            }

            var card = trigger.closest('.card');
            var img = card ? card.querySelector('.card__media img, img') : null;
            flyToCart(img, target);
            sparkle(trigger);
        }, true);
    }

    /* بطاقة "طبق اليوم" الدوّارة */
    function collectDishesData() {
        var cards = document.querySelectorAll('.card--dish');
        var seen = {};
        var items = [];

        Array.prototype.forEach.call(cards, function (card) {
            var id = card.getAttribute('data-id');
            if (!id || seen[id]) return;

            var img = card.querySelector('.card__media img, img');
            var nameEl = card.querySelector('.card__title');
            if (!img || !nameEl) return;

            seen[id] = 1;
            var link = card.querySelector('.card__media[href], a[href]');
            var priceEl = card.querySelector('.card__price');

            items.push({
                src: img.currentSrc || img.src,
                alt: img.getAttribute('alt') || nameEl.textContent.trim(),
                name: nameEl.textContent.trim(),
                price: priceEl ? priceEl.textContent.replace(/\s+/g, ' ').trim() : '',
                href: link ? link.getAttribute('href') : '#'
            });
        });

        return items;
    }

    function initDishOfDay() {
        var dishes = collectDishesData();
        if (dishes.length < 2) return;

        var DURATION = 5500;
        var index = 0;
        var timer = null;
        var box = document.createElement('aside');
        box.className = 'wow-daily';
        box.setAttribute('aria-label', 'طبق اليوم');

        var thumb = document.createElement('img');
        thumb.className = 'wow-daily__thumb';
        thumb.alt = '';
        thumb.loading = 'lazy';

        var body = document.createElement('div');
        body.className = 'wow-daily__body';

        var label = document.createElement('span');
        label.className = 'wow-daily__label';
        var dot = document.createElement('span');
        dot.className = 'wow-daily__dot';
        label.appendChild(dot);
        label.appendChild(document.createTextNode('طبق اليوم'));

        var name = document.createElement('span');
        name.className = 'wow-daily__name';

        var price = document.createElement('span');
        price.className = 'wow-daily__price';

        body.appendChild(label);
        body.appendChild(name);
        body.appendChild(price);

        var cta = document.createElement('a');
        cta.className = 'wow-daily__cta';
        cta.textContent = 'اطلبه الآن';

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'wow-daily__close';
        close.setAttribute('aria-label', 'إغلاق بطاقة طبق اليوم');
        close.innerHTML = '&times;';

        var progress = document.createElement('span');
        progress.className = 'wow-daily__progress';

        box.appendChild(thumb);
        box.appendChild(body);
        box.appendChild(cta);
        box.appendChild(close);
        box.appendChild(progress);

        function render(i) {
            var dish = dishes[i % dishes.length];
            thumb.src = dish.src;
            thumb.alt = dish.alt;
            name.textContent = dish.name;
            price.textContent = dish.price;
            cta.href = dish.href;

            progress.classList.remove('is-running');
            void progress.offsetWidth;
            progress.style.animationDuration = DURATION + 'ms';
            progress.classList.add('is-running');
        }

        function advance() {
            box.classList.add('is-swapping');
            window.setTimeout(function () {
                index = (index + 1) % dishes.length;
                render(index);
                box.classList.remove('is-swapping');
            }, 340);
        }

        render(0);

        if (!reduced) {
            timer = window.setInterval(advance, DURATION);
            box.addEventListener('mouseenter', function () {
                if (timer) {
                    window.clearInterval(timer);
                    timer = null;
                }
            });
            box.addEventListener('mouseleave', function () {
                if (!timer) {
                    timer = window.setInterval(advance, DURATION);
                }
            });
        }

        close.addEventListener('click', function () {
            if (timer) window.clearInterval(timer);
            box.remove();
        });

        document.body.appendChild(box);
    }

    ready(function () {
        initFlyingCart();
        initDishOfDay();
    });
})();


/*!
 * ============================================================================
 *  WOW LAYER 3 — احتفال بالنماذج + Parallax للمقدمة + شريط عروض عائم
 * ============================================================================
 */
(function () {
    'use strict';

    var reduced = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    /* 1) قصاصات احتفال متساقطة (بلا مكتبات) */
    function confetti(x, y) {
        if (reduced) return;

        var colors = ['#C8912F', '#14574A', '#E7C87E', '#2A7A68', '#B8860B', '#F7F1E5'];
        var total = 80;

        for (var i = 0; i < total; i++) {
            (function () {
                var piece = document.createElement('span');
                piece.className = 'wow-confetti';
                piece.setAttribute('aria-hidden', 'true');
                piece.style.width = (6 + Math.random() * 8) + 'px';
                piece.style.height = (8 + Math.random() * 10) + 'px';
                piece.style.background = colors[(Math.random() * colors.length) | 0];
                piece.style.left = (x + (Math.random() - 0.5) * 50) + 'px';
                piece.style.top = (y + (Math.random() - 0.5) * 24) + 'px';
                document.body.appendChild(piece);

                var dx = (Math.random() - 0.5) * window.innerWidth * 0.75;
                var dy = (Math.random() * 0.5 + 0.55) * window.innerHeight * 0.85;
                var rot = (Math.random() - 0.5) * 1440;
                var duration = 1500 + Math.random() * 1200;

                if (piece.animate) {
                    var animation = piece.animate([
                        { transform: 'translate(0,0) rotate(0deg)', opacity: 1 },
                        { transform: 'translate(' + dx + 'px,' + dy + 'px) rotate(' + rot + 'deg)', opacity: 0 }
                    ], { duration: duration, easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'forwards' });
                    animation.onfinish = function () { piece.remove(); };
                } else {
                    piece.style.transition = 'transform 1.8s ease-out, opacity 1.8s ease-out';
                    window.requestAnimationFrame(function () {
                        piece.style.transform = 'translate(' + dx + 'px,' + dy + 'px) rotate(' + rot + 'deg)';
                        piece.style.opacity = '0';
                    });
                    window.setTimeout(function () { piece.remove(); }, 2000);
                }
            })();
        }
    }

    function initConfettiOnSuccess() {
        if (reduced || typeof MutationObserver === 'undefined' || !document.body) return;

        var observer = new MutationObserver(function (mutations) {
            for (var i = 0; i < mutations.length; i++) {
                var added = mutations[i].addedNodes;
                for (var j = 0; j < added.length; j++) {
                    var node = added[j];
                    if (node.nodeType === 1 && node.classList && node.classList.contains('form-success')) {
                        var rect = node.getBoundingClientRect();
                        confetti(window.innerWidth / 2, rect.top + Math.max(0, rect.height / 2));
                        return;
                    }
                }
            }
        });

        observer.observe(document.body, { childList: true, subtree: true });
    }

    /* 2) حركة Parallax خفيفة لصورة المقدمة أثناء التمرير */
    function initHeroParallax() {
        if (reduced) return;

        var hero = document.querySelector('.hero');
        var img = hero ? hero.querySelector('.hero__media img') : null;
        if (!hero || !img) return;

        var ticking = false;
        var lastShift = null;

        function update() {
            var rect = hero.getBoundingClientRect();
            if (rect.bottom > 0 && rect.top < window.innerHeight) {
                var progress = (window.innerHeight - rect.top) / (window.innerHeight + rect.height);
                progress = Math.min(Math.max(progress, 0), 1);
                var shift = Math.round((progress - 0.5) * 26);
                if (shift !== lastShift) {
                    img.style.transform = 'translate3d(0,' + shift + 'px,0) scale(1.06)';
                    lastShift = shift;
                }
            }
            ticking = false;
        }

        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });

        update();
    }

    /* 3) شريط عروض عائم أسفل الترويسة */
    function initOfferTicker() {
        var offers = document.querySelectorAll('.card--offer');
        if (!offers.length) return;

        var messages = [];
        Array.prototype.forEach.call(offers, function (card) {
            var nameEl = card.querySelector('.card__title');
            if (!nameEl) return;
            var priceEl = card.querySelector('.card__price');
            var price = priceEl ? priceEl.textContent.replace(/\s+/g, ' ').trim() : '';
            messages.push(nameEl.textContent.trim() + (price ? ' — ' + price : ''));
        });

        if (!messages.length) return;
        messages.unshift('توصيل مجاني للطلبات فوق 150 ر.س');

        var box = document.createElement('div');
        box.className = 'wow-ticker';
        box.setAttribute('role', 'status');

        var badge = document.createElement('span');
        badge.className = 'wow-ticker__badge';
        badge.textContent = 'عروض';

        var text = document.createElement('span');
        text.className = 'wow-ticker__text';

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'wow-ticker__close';
        close.setAttribute('aria-label', 'إغلاق شريط العروض');
        close.innerHTML = '&times;';

        box.appendChild(badge);
        box.appendChild(text);
        box.appendChild(close);
        document.body.appendChild(box);

        var index = 0;
        text.textContent = messages[0];

        function swap(next) {
            text.classList.add('is-swapping');
            window.setTimeout(function () {
                text.textContent = messages[next % messages.length];
                text.classList.remove('is-swapping');
            }, 300);
        }

        var rotate = window.setInterval(function () {
            index++;
            swap(index);
        }, 4200);

        function dismiss() {
            window.clearInterval(rotate);
            box.classList.add('is-hiding');
            window.setTimeout(function () { box.remove(); }, 450);
        }

        close.addEventListener('click', dismiss);
        window.setTimeout(dismiss, 15000);
    }

ready(function () {
        initHeroParallax();
        /* شريط العروض العائم القديم مُستبدَل بشريط الإعلانات المتحرّك العلوي */
        initConfettiOnSuccess();
    });
})();


/*!
 * ============================================================================
 *  WOW LAYER 4 — الوضع الليلي (تبديل + حفظ في المتصفح)
 * ============================================================================
 */
(function () {
    'use strict';

    var KEY = 'aly_theme';

    var SUN = '<svg class="theme-toggle__sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="4.2"/><path d="M12 2.2v3M12 18.8v3M4.4 4.4l2.1 2.1M17.5 17.5l2.1 2.1M2.2 12h3M18.8 12h3M4.4 19.6l2.1-2.1M17.5 6.5l2.1-2.1"/></svg>';
    var MOON = '<svg class="theme-toggle__moon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20.5 14.2A8.4 8.4 0 0 1 9.8 3.5a8.4 8.4 0 1 0 10.7 10.7Z"/></svg>';

    function current() {
        return document.documentElement.getAttribute('data-theme') === 'dark' ? 'dark' : 'light';
    }

    function apply(theme) {
        document.documentElement.setAttribute('data-theme', theme);
        try { localStorage.setItem(KEY, theme); } catch (e) { }
        var btn = document.querySelector('.theme-toggle');
        if (btn) btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
    }

    function initThemeToggle() {
        var actions = document.querySelector('.site-header__actions');
        if (!actions || actions.querySelector('.theme-toggle')) return;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'theme-toggle';
        btn.setAttribute('aria-label', 'تبديل الوضع الليلي');
        btn.setAttribute('title', 'الوضع الليلي');
        btn.setAttribute('aria-pressed', current() === 'dark' ? 'true' : 'false');
        btn.innerHTML = SUN + MOON;

        btn.addEventListener('click', function () {
            apply(current() === 'dark' ? 'light' : 'dark');
        });

        actions.insertBefore(btn, actions.firstChild);
    }

    /* الوضع الليلي التلقائي: يتبع تفضيل النظام ما لم يخترْ الزائر يدوياً. */
    function followSystem() {
        try {
            var mq = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)');
            if (!mq) return;
            var onChange = function (event) {
                if (localStorage.getItem(KEY)) return;
                var theme = event.matches ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', theme);
                var btn = document.querySelector('.theme-toggle');
                if (btn) btn.setAttribute('aria-pressed', theme === 'dark' ? 'true' : 'false');
            };
            if (mq.addEventListener) mq.addEventListener('change', onChange);
            else if (mq.addListener) mq.addListener(onChange);
        } catch (e) { }
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initThemeToggle);
    } else {
        initThemeToggle();
    }
    followSystem();
})();


/*!
 * ============================================================================
 *  WOW LAYER 5 — طلب واتساب من بطاقة الطبق + مؤثر صوتي + مفتاح الكتم
 * ============================================================================
 */
(function () {
    'use strict';

    var PHONE = '966501234567';
    var tel = document.querySelector('a[href^="tel:"]');
    if (tel) {
        var digits = String(tel.getAttribute('href') || '').replace(/[^0-9]/g, '');
        if (digits) PHONE = digits;
    }

    var ICON_WA = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38a9.9 9.9 0 0 0 4.79 1.22h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2zm0 1.8c2.16 0 4.19.84 5.72 2.37a8.06 8.06 0 0 1 2.37 5.73c0 4.47-3.64 8.11-8.12 8.11a8.1 8.1 0 0 1-4.13-1.13l-.3-.18-3.12.82.83-3.04-.19-.31a8.06 8.06 0 0 1-1.24-4.31c0-4.47 3.64-8.1 8.13-8.1zm-3.6 4.2c-.17 0-.44.06-.67.31-.23.25-.88.86-.88 2.1s.9 2.44 1.03 2.6c.13.17 1.77 2.7 4.28 3.79.6.26 1.06.41 1.42.53.6.19 1.14.16 1.57.1.48-.07 1.48-.6 1.69-1.18.21-.58.21-1.08.15-1.18-.06-.1-.23-.16-.48-.29-.25-.12-1.48-.73-1.71-.81-.23-.09-.4-.13-.56.12-.17.25-.64.81-.79.98-.14.17-.29.19-.54.06-.25-.12-1.05-.39-2-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.39.11-.51.11-.11.25-.29.37-.43.13-.14.17-.25.25-.41.08-.17.04-.31-.02-.43-.06-.12-.56-1.35-.77-1.85-.2-.48-.4-.42-.56-.43-.14 0-.31-.01-.48-.01z"/></svg>';
    var ICON_SOUND_ON = '<svg class="sound-toggle__on" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h3l4 3.5V5.5L7 9H4z"/><path d="M15 9.5a3.5 3.5 0 0 1 0 5"/><path d="M17.5 7a6.5 6.5 0 0 1 0 10"/></svg>';
    var ICON_SOUND_OFF = '<svg class="sound-toggle__off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 9v6h3l4 3.5V5.5L7 9H4z"/><path d="M16 9.5l4 5M20 9.5l-4 5"/></svg>';

    var KEY_SOUND = 'aly_sound';
    var audioCtx = null;

    function isMuted() {
        try { return localStorage.getItem(KEY_SOUND) === 'off'; } catch (e) { return false; }
    }

    function playChime() {
        if (isMuted()) return;
        try {
            var AC = window.AudioContext || window.webkitAudioContext;
            if (!AC) return;
            audioCtx = audioCtx || new AC();
            if (audioCtx.state === 'suspended') audioCtx.resume();
            var now = audioCtx.currentTime;
            [880, 1318.5].forEach(function (freq, index) {
                var osc = audioCtx.createOscillator();
                var gain = audioCtx.createGain();
                var at = now + index * 0.08;
                osc.type = 'sine';
                osc.frequency.value = freq;
                gain.gain.setValueAtTime(0.0001, at);
                gain.gain.exponentialRampToValueAtTime(0.11, at + 0.012);
                gain.gain.exponentialRampToValueAtTime(0.0001, at + 0.19);
                osc.connect(gain);
                gain.connect(audioCtx.destination);
                osc.start(at);
                osc.stop(at + 0.21);
            });
        } catch (e) { }
    }

    function initDishWhatsapp() {
        var cards = document.querySelectorAll('.card--dish');
        if (!cards.length) return;
        Array.prototype.forEach.call(cards, function (card) {
            var actions = card.querySelector('.card__actions');
            if (!actions || actions.querySelector('.card__wa')) return;

            var nameEl = card.querySelector('.card__title');
            var priceEl = card.querySelector('.card__price span') || card.querySelector('.card__price');
            var name = nameEl ? nameEl.textContent.trim() : '';
            var price = priceEl ? priceEl.textContent.trim() : '';
            if (!name) return;

            var message = 'مرحباً، أرغب بطلب: ' + name + (price ? ' (' + price + ' ر.س)' : '');
            var link = document.createElement('a');
            link.className = 'card__wa';
            link.href = 'https://wa.me/' + PHONE + '?text=' + encodeURIComponent(message);
            link.target = '_blank';
            link.rel = 'noopener noreferrer';
            link.setAttribute('aria-label', 'اطلب ' + name + ' عبر واتساب');
            link.setAttribute('title', 'اطلب عبر واتساب');
            link.innerHTML = ICON_WA;
            actions.appendChild(link);
        });
    }

    function initSoundToggle() {
        var actions = document.querySelector('.site-header__actions');
        if (!actions || actions.querySelector('.sound-toggle')) return;

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'sound-toggle';
        btn.setAttribute('aria-label', 'تشغيل أو كتم المؤثر الصوتي');
        btn.setAttribute('title', 'المؤثر الصوتي');
        btn.innerHTML = ICON_SOUND_ON + ICON_SOUND_OFF;

        function sync() {
            var muted = isMuted();
            btn.classList.toggle('is-muted', muted);
            btn.setAttribute('aria-pressed', muted ? 'true' : 'false');
        }
        sync();

        btn.addEventListener('click', function () {
            try { localStorage.setItem(KEY_SOUND, isMuted() ? 'on' : 'off'); } catch (e) { }
            sync();
        });

        var themeBtn = actions.querySelector('.theme-toggle');
        if (themeBtn) actions.insertBefore(btn, themeBtn.nextSibling);
        else actions.insertBefore(btn, actions.firstChild);
    }

    function initAddToCartSound() {
        document.addEventListener('click', function (event) {
            if (event.target.closest && event.target.closest('[data-add-to-order]')) playChime();
        }, true);
    }

    function start() {
        initDishWhatsapp();
        initSoundToggle();
        initAddToCartSound();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();


/*!
 * ============================================================================
 *  WOW LAYER 6 — المفضلة (زر القلب + حفظ في المتصفح)
 * ============================================================================
 */
(function () {
    'use strict';

    var KEY = 'aly_favs';

    function read() {
        try { return JSON.parse(localStorage.getItem(KEY)) || []; } catch (e) { return []; }
    }
    function write(list) {
        try { localStorage.setItem(KEY, JSON.stringify(list)); } catch (e) { }
    }
    function indexOf(id) { return read().indexOf(id); }
    function toggle(id) {
        var list = read();
        var at = list.indexOf(id);
        if (at > -1) { list.splice(at, 1); } else { list.push(id); }
        write(list);
        return at === -1;
    }

    var HEART = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20s-7-4.35-9.5-8.5C.9 8.6 2.4 5 6 5c2 0 3.3 1.1 4 2 .7-.9 2-2 4-2 3.6 0 5.1 3.6 3.5 6.5C19 15.65 12 20 12 20z"/></svg>';

    function init() {
        var cards = document.querySelectorAll('.card--dish[data-id]');
        if (!cards.length) return;

        Array.prototype.forEach.call(cards, function (card) {
            if (card.querySelector('.fav-toggle')) return;
            var id = card.dataset.id;
            if (!id) return;

            var btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'fav-toggle';
            btn.innerHTML = HEART;

            var active = indexOf(id) > -1;
            btn.classList.toggle('is-active', active);
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.setAttribute('aria-label', active ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة');
            btn.setAttribute('title', 'المفضلة');

            btn.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();
                var on = toggle(id);
                btn.classList.toggle('is-active', on);
                btn.setAttribute('aria-pressed', on ? 'true' : 'false');
                btn.setAttribute('aria-label', on ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة');
            });

            card.appendChild(btn);
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();

/*!
 * ============================================================================
 *  WOW LAYER 7 — لمسات تجربة المستخدم
 *  • زر «فاجئني» (طبق عشوائي) + زر طباعة القائمة
 *  • شارة «مفتوح الآن / مغلق» محسوبة من أوقات العمل
 *  • بديل آمن للصور المفقودة (لا أيقونة صورة مكسورة)
 * ============================================================================
 */
(function () {
    'use strict';

    var PLACEHOLDER = 'data:image/svg+xml;charset=UTF-8,' + encodeURIComponent(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 48 36">' +
        '<rect width="48" height="36" fill="#F6EFE2"/>' +
        '<path d="M8 20h32a16 10 0 0 1-32 0Z" fill="#EAD9A8" stroke="#C68A50" stroke-width="1.4"/>' +
        '<path d="M12 15c3-3 9-3 12 0M30 15c2-2 6-1 6 1" fill="none" stroke="#C68A50" stroke-width="1.4" stroke-linecap="round"/>' +
        '<circle cx="24" cy="27" r="2.4" fill="#A5642D"/></svg>'
    );

    function randomOf(list) {
        return list[Math.floor(Math.random() * list.length)];
    }

    /* ---------- بديل الصور المفقودة ---------- */
    function initImageFallback() {
        document.addEventListener('error', function (event) {
            var img = event.target;
            if (!img || img.tagName !== 'IMG' || img.dataset.fb === '1') return;
            img.dataset.fb = '1';
            img.classList.add('img--fallback');
            img.removeAttribute('srcset');
            img.src = PLACEHOLDER;
        }, true);
    }

    /* ---------- شريط أدوات سريع فوق شبكة الأطباق ---------- */
    function buildQuickbar(cards) {
        var grid = cards[0].closest('.grid--cards');
        if (!grid || grid.previousElementSibling && grid.previousElementSibling.classList.contains('dish-quickbar')) {
            return null;
        }

        var bar = document.createElement('div');
        bar.className = 'dish-quickbar';
        bar.setAttribute('role', 'group');
        bar.setAttribute('aria-label', 'أدوات سريعة للأطباق');

        var surprise = document.createElement('button');
        surprise.type = 'button';
        surprise.className = 'quick-btn quick-btn--surprise';
        surprise.innerHTML = '<span aria-hidden="true">🎲</span> فاجئني';
        surprise.setAttribute('title', 'اختر لي طبقاً عشوائياً');

        var print = document.createElement('button');
        print.type = 'button';
        print.className = 'quick-btn quick-btn--print';
        print.innerHTML = '<span aria-hidden="true">🖨️</span> طباعة القائمة';
        print.setAttribute('title', 'طباعة هذه القائمة');

        bar.appendChild(surprise);
        bar.appendChild(print);
        grid.parentNode.insertBefore(bar, grid);
        return { bar: bar, surprise: surprise, print: print, grid: grid };
    }

    function runSurprise(grid) {
        var pool = Array.prototype.filter.call(
            grid.querySelectorAll('.card--dish[data-id]'),
            function (card) { return card.offsetParent !== null; }
        );
        if (!pool.length) {
            pool = Array.prototype.slice.call(grid.querySelectorAll('.card--dish[data-id]'));
        }
        if (!pool.length) return;

        var card = randomOf(pool);
        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
        card.classList.remove('is-spotlight');
        /* إعادة تشغيل الحركة */
        void card.offsetWidth;
        card.classList.add('is-spotlight');
        setTimeout(function () { card.classList.remove('is-spotlight'); }, 2600);

        var titleEl = card.querySelector('.card__title');
        if (titleEl && typeof window.showToast === 'function') {
            window.showToast('اقتراحنا لك: ' + titleEl.textContent.trim(), 'info', 3600);
        }
    }

    function initQuickbar() {
        var cards = document.querySelectorAll('.card--dish[data-id]');
        if (!cards.length) return;
        var built = buildQuickbar(cards);
        if (!built) return;

        built.surprise.addEventListener('click', function () { runSurprise(built.grid); });
        built.print.addEventListener('click', function () { window.print(); });
    }

    /* ---------- شارة مفتوح/مغلق ---------- */
    /* السبت-الخميس 10:00-23:00، الجمعة 14:00-23:00 */
    function openWindow(day) {
        return day === 5 ? { open: 14 * 60, close: 23 * 60 } : { open: 10 * 60, close: 23 * 60 };
    }

    function formatClock(minutes) {
        var h = Math.floor(minutes / 60);
        var m = minutes % 60;
        var period = h >= 12 ? 'م' : 'ص';
        var h12 = h % 12 === 0 ? 12 : h % 12;
        return h12 + ':' + (m < 10 ? '0' + m : m) + ' ' + period;
    }

    function statusText(now) {
        var day = now.getDay();
        var mins = now.getHours() * 60 + now.getMinutes();
        var win = openWindow(day);
        if (mins >= win.open && mins < win.close) {
            return { open: true, text: 'مفتوح الآن', detail: 'يغلق ' + formatClock(win.close) };
        }
        var next = win;
        var label = 'اليوم';
        if (mins >= win.close) {
            var nextDay = (day + 1) % 7;
            next = openWindow(nextDay);
            label = 'غداً';
        }
        return { open: false, text: 'مغلق حالياً', detail: 'يفتح ' + label + ' ' + formatClock(next.open) };
    }

    function initOpenStatus() {
        var lists = document.querySelectorAll('.site-footer__contact ul, .contact-card__hours');
        if (!lists.length) return;

        var state = statusText(new Date());
        Array.prototype.forEach.call(lists, function (list) {
            if (!list || list.querySelector('.open-status')) return;
            var li = document.createElement('li');
            li.className = 'open-status ' + (state.open ? 'is-open' : 'is-closed');
            li.innerHTML = '<span class="open-status__dot" aria-hidden="true"></span>' +
                '<span class="open-status__text">' + state.text + '</span>' +
                '<span class="open-status__detail">' + state.detail + '</span>';
            list.appendChild(li);
        });
    }

    function start() {
        initImageFallback();
        initQuickbar();
        initOpenStatus();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', start);
    } else {
        start();
    }
})();


/*!
 * ============================================================================
 *  شريط الإعلانات المتحرّك (Announce Marquee) — أعلى الموقع، بلا مكتبات
 * ============================================================================
 */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function collect() {
        var messages = [];

        var telLink = document.querySelector('a[href^="tel:"]');
        if (telLink) {
            var tel = telLink.textContent.replace(/\s+/g, ' ').trim();
            if (tel) messages.push('للحجز والطلب: ' + tel);
        }

        var offers = document.querySelectorAll('.card--offer .card__title');
        Array.prototype.forEach.call(offers, function (nameEl) {
            var card = nameEl.closest('.card--offer');
            var priceEl = card ? card.querySelector('.card__price') : null;
            var price = priceEl ? priceEl.textContent.replace(/\s+/g, ' ').trim() : '';
            messages.push(nameEl.textContent.trim() + (price ? ' — ' + price : ''));
        });

        messages.push('توصيل مجاني للطلبات فوق 150 ر.س');
        return messages;
    }

    function buildNote(text) {
        var span = document.createElement('span');
        span.className = 'announce-marquee__item';
        span.textContent = text;
        return span;
    }

    function initAnnounceMarquee() {
        if (document.querySelector('.announce-marquee')) return;

        var header = document.querySelector('.site-header');
        if (!header || !header.parentNode) return;

        var messages = collect();
        if (!messages.length) return;

        var bar = document.createElement('div');
        bar.className = 'announce-marquee';
        bar.setAttribute('role', 'region');
        bar.setAttribute('aria-label', 'إعلانات وعروض المطعم');

        var track = document.createElement('div');
        track.className = 'announce-marquee__track';

        for (var pass = 0; pass < 2; pass++) {
            var group = document.createElement('div');
            group.className = 'announce-marquee__group';
            if (pass === 1) group.setAttribute('aria-hidden', 'true');
            for (var i = 0; i < messages.length; i++) {
                group.appendChild(buildNote(messages[i]));
            }
            track.appendChild(group);
        }

        var close = document.createElement('button');
        close.type = 'button';
        close.className = 'announce-marquee__close';
        close.setAttribute('aria-label', 'إغلاق شريط الإعلانات');
        close.innerHTML = '&times;';
        close.addEventListener('click', function () {
            if (bar.parentNode) bar.parentNode.removeChild(bar);
        });

        bar.appendChild(track);
        bar.appendChild(close);
        header.parentNode.insertBefore(bar, header);
    }

    ready(initAnnounceMarquee);
})();


/* ==========================================================================
   OFFERS CAROUSEL — سحب أفقي + تقدّم تلقائي + أسهم ونقاط
   ========================================================================== */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function initOffersCarousel() {
        var root = document.querySelector('[data-offers-carousel]');
        if (!root) return;

        var track = root.querySelector('.offers-track');
        if (!track) return;

        root.setAttribute('role', 'group');
        root.setAttribute('aria-roledescription', 'carousel');
        root.setAttribute('aria-label', 'عروض اليوم');

        var slides = Array.prototype.slice.call(track.children);
        if (slides.length < 2) return;

        var reduce = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        var current = 0;
        var timer = null;
        var paused = false;

        var nav = document.createElement('div');
        nav.className = 'offers-nav';

        var prevBtn = document.createElement('button');
        prevBtn.type = 'button';
        prevBtn.className = 'offers-nav__btn offers-nav__btn--prev';
        prevBtn.setAttribute('aria-label', 'العرض السابق');
        prevBtn.innerHTML = '&#8249;';

        var dots = document.createElement('div');
        dots.className = 'offers-nav__dots';
        dots.setAttribute('role', 'tablist');
        dots.setAttribute('aria-label', 'التنقل بين العروض');

        var nextBtn = document.createElement('button');
        nextBtn.type = 'button';
        nextBtn.className = 'offers-nav__btn offers-nav__btn--next';
        nextBtn.setAttribute('aria-label', 'العرض التالي');
        nextBtn.innerHTML = '&#8250;';

        var dotEls = slides.map(function (slide, i) {
            var dot = document.createElement('button');
            dot.type = 'button';
            dot.className = 'offers-nav__dot';
            dot.setAttribute('role', 'tab');
            dot.setAttribute('aria-label', 'الانتقال إلى العرض ' + (i + 1));
            dot.addEventListener('click', function () { goTo(i, true); });
            dots.appendChild(dot);
            return dot;
        });

        nav.appendChild(prevBtn);
        nav.appendChild(dots);
        nav.appendChild(nextBtn);
        root.appendChild(nav);

        function setActive(i) {
            current = i;
            dotEls.forEach(function (dot, idx) {
                dot.classList.toggle('is-active', idx === i);
                dot.setAttribute('aria-selected', idx === i ? 'true' : 'false');
            });
        }

        function goTo(i, user) {
            if (i < 0) i = slides.length - 1;
            if (i >= slides.length) i = 0;

            var target = slides[i];
            var tRect = track.getBoundingClientRect();
            var sRect = target.getBoundingClientRect();
            var delta = (sRect.left - tRect.left) - (track.clientWidth - sRect.width) / 2;

            track.scrollBy({
                left: delta,
                behavior: (reduce ? 'auto' : 'smooth')
            });
            setActive(i);
            if (user) { stopAuto(); startAuto(); }
        }

        var scrollTimer = null;
        var raf = null;

        function syncActive() {
            var tRect = track.getBoundingClientRect();
            var center = tRect.left + tRect.width / 2;
            var best = 0;
            var bestD = Infinity;
            slides.forEach(function (s, i) {
                var r = s.getBoundingClientRect();
                var d = Math.abs((r.left + r.width / 2) - center);
                if (d < bestD) { bestD = d; best = i; }
            });
            setActive(best);
        }

        track.addEventListener('scroll', function () {
            if (reduce) return;
            stopAuto();
            if (scrollTimer) clearTimeout(scrollTimer);
            scrollTimer = setTimeout(function () {
                if (!paused) startAuto();
            }, 2500);
            if (raf) return;
            raf = requestAnimationFrame(function () {
                raf = null;
                syncActive();
            });
        });

        prevBtn.addEventListener('click', function () { goTo(current - 1, true); });
        nextBtn.addEventListener('click', function () { goTo(current + 1, true); });

        /* سحب بالماوس (Drag) — اللمس مدعوم أصلاً عبر التمرير */
        var dragging = false;
        var moved = false;
        var startX = 0;
        var startScroll = 0;
        var pointerId = null;

        track.addEventListener('pointerdown', function (e) {
            if (e.pointerType === 'touch' || e.button !== 0) return;
            dragging = true;
            moved = false;
            startX = e.clientX;
            startScroll = track.scrollLeft;
            pointerId = e.pointerId;
            track.classList.add('is-dragging');
            stopAuto();
        });

        track.addEventListener('pointermove', function (e) {
            if (!dragging) return;
            var delta = e.clientX - startX;
            if (!moved && Math.abs(delta) > 6) {
                moved = true;
                try { track.setPointerCapture(pointerId); } catch (error) { /* تجاهل */ }
            }
            if (moved) {
                track.scrollLeft = startScroll - delta;
                e.preventDefault();
            }
        });

        function endDrag() {
            if (!dragging) return;
            dragging = false;
            track.classList.remove('is-dragging');
            try { if (pointerId !== null) track.releasePointerCapture(pointerId); } catch (error) { /* تجاهل */ }
            pointerId = null;
            syncActive();
            if (!paused) startAuto();
        }

        track.addEventListener('pointerup', endDrag);
        track.addEventListener('pointercancel', endDrag);

        track.addEventListener('click', function (e) {
            if (moved) {
                e.preventDefault();
                e.stopPropagation();
                moved = false;
            }
        }, true);

        track.addEventListener('dragstart', function (e) { e.preventDefault(); });

        root.addEventListener('mouseenter', function () { paused = true; });
        root.addEventListener('mouseleave', function () { paused = false; });
        root.addEventListener('focusin', function () { paused = true; });
        root.addEventListener('focusout', function () { paused = false; });

        root.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft') { goTo(current + 1, true); e.preventDefault(); }
            if (e.key === 'ArrowRight') { goTo(current - 1, true); e.preventDefault(); }
        });

        function startAuto() {
            if (reduce || paused || timer) return;
            timer = setInterval(function () {
                goTo(current + 1, false);
            }, 5000);
        }

        function stopAuto() {
            if (timer) { clearInterval(timer); timer = null; }
        }

        setActive(0);
        startAuto();
    }

    ready(initOffersCarousel);
})();


/* ==========================================================================
   MENU ORGANIZE — عدّاد الأطباق + تتبّع القسم الحالي أثناء التمرير
   ========================================================================== */
(function () {
    'use strict';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function arabicCount(n) {
        return n + ' ' + (n === 1 ? 'طبق' : 'أطباق');
    }

    function initMenuLayout() {
        var sections = Array.prototype.slice.call(document.querySelectorAll('.menu-section'));
        if (!sections.length) return;

        var navLinks = Array.prototype.slice.call(
            document.querySelectorAll('.menu-categories-nav__list a[href^="#"]')
        );

        /* 1) عدّاد الأطباق لكل قسم + داخل روابط الأقسام */
        sections.forEach(function (section) {
            var count = section.querySelectorAll('.card--dish').length;

            var header = section.querySelector('.menu-section__header');
            if (header && !header.querySelector('.menu-section__count')) {
                var badge = document.createElement('span');
                badge.className = 'menu-section__count';
                badge.textContent = arabicCount(count);
                header.appendChild(badge);
            }

            var link = document.querySelector('.menu-categories-nav__list a[href="#' + section.id + '"]');
            if (link && !link.querySelector('.menu-cat-count')) {
                var dot = document.createElement('span');
                dot.className = 'menu-cat-count';
                dot.textContent = count;
                link.appendChild(dot);
            }
        });

        /* 2) تمييز القسم الحالي أثناء التمرير */
        if (navLinks.length) {
            var ticking = false;

            var update = function () {
                ticking = false;
                var root = getComputedStyle(document.documentElement);
                var headerHeight = parseInt(root.getPropertyValue('--header-height'), 10);
                if (isNaN(headerHeight)) headerHeight = 80;
                var navEl = document.querySelector('.menu-categories-nav');
                var navHeight = navEl ? navEl.offsetHeight : 48;
                var offset = headerHeight + navHeight + 12;

                var currentId = null;
                sections.forEach(function (section) {
                    if (section.hidden) return;
                    if (section.getBoundingClientRect().top <= offset) currentId = section.id;
                });

                navLinks.forEach(function (link) {
                    var id = link.getAttribute('href').slice(1);
                    link.classList.toggle('is-active', id === currentId);
                });
            };

            window.addEventListener('scroll', function () {
                if (ticking) return;
                ticking = true;
                requestAnimationFrame(update);
            }, { passive: true });
            window.addEventListener('resize', update);
            update();
        }

        /* 3) زر "تصفية" لا يعيد تحميل الصفحة (الفلترة فورية أصلاً) */
        var form = document.querySelector('.menu-filters');
        if (form) {
            form.addEventListener('submit', function (event) {
                event.preventDefault();
                var firstVisible = document.querySelector('.menu-section:not([hidden])');
                if (firstVisible) {
                    firstVisible.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            });
        }

        /* 4) قياس ارتفاع شريط الأقسام اللاصق لضبط مسافة التوقف عنده */
        var navBar = document.querySelector('.menu-categories-nav');
        if (navBar) {
            var setNavHeight = function () {
                document.documentElement.style.setProperty(
                    '--menu-nav-h', navBar.offsetHeight + 'px');
            };
            setNavHeight();
            window.addEventListener('resize', setNavHeight);
            window.addEventListener('load', setNavHeight);
        }

        /* 5) شرائح التصنيف + شارة "الأكثر طلباً" على البطاقات */
        var CAT_LABELS = {
            appetizers: 'المقبلات', salads: 'السلطات', breakfast: 'الفطور',
            saltah: 'السلتة', fahsa: 'الفحسة', shafot: 'الشفوت', maassob: 'المعصوب',
            traditional: 'الأكلات الشعبية', mandi: 'المندي', madhbi: 'المظبي',
            madoon: 'المدفون', meats: 'اللحوم', chicken: 'الدجاج', fish: 'الأسماك',
            drinks: 'المشروبات', desserts: 'الحلويات'
        };

        var popularity = {};
        try {
            popularity = JSON.parse(localStorage.getItem('aly_restaurant_popularity_v1')) || {};
        } catch (error) { popularity = {}; }

        var ranked = Object.keys(popularity)
            .sort(function (a, b) { return popularity[b] - popularity[a]; })
            .filter(function (id) { return popularity[id] > 0; })
            .slice(0, 3);

        document.querySelectorAll('.card--dish[data-id]').forEach(function (card) {
            var body = card.querySelector('.card__body');
            var label = CAT_LABELS[card.dataset.category];
            if (body && label && !body.querySelector('.dish-card__cat')) {
                var chip = document.createElement('span');
                chip.className = 'dish-card__cat';
                chip.textContent = label;
                body.insertBefore(chip, body.firstChild);
            }
            if (ranked.indexOf(card.dataset.id) > -1 && !card.querySelector('.dish-card__best')) {
                var best = document.createElement('span');
                best.className = 'dish-card__best';
                best.textContent = 'الأكثر طلباً';
                var media = card.querySelector('.card__media');
                if (media) media.appendChild(best);
            }
        });

        /* 6) ميزة المقارنة بين الأطباق */
        var selectable = document.querySelectorAll('.card--dish[data-id]');
        if (selectable.length) {
            var compareState = [];

            var tray = document.createElement('div');
            tray.className = 'compare-tray';
            tray.hidden = true;
            tray.innerHTML =
                '<div class="compare-tray__list" data-compare-list></div>' +
                '<div class="compare-tray__actions">' +
                '  <button class="btn btn--primary" type="button" data-compare-open disabled>قارن</button>' +
                '  <button class="btn btn--ghost" type="button" data-compare-clear>إفراغ</button>' +
                '  <button class="compare-tray__close" type="button" data-compare-hide aria-label="إغلاق شريط المقارنة">&times;</button>' +
                '</div>';
            document.body.appendChild(tray);

            var modal = document.createElement('div');
            modal.className = 'compare-modal';
            modal.hidden = true;
            modal.innerHTML =
                '<div class="compare-modal__backdrop" data-compare-close></div>' +
                '<div class="compare-modal__panel" role="dialog" aria-modal="true" aria-label="مقارنة الأطباق">' +
                '  <header class="compare-modal__head">' +
                '    <h2>مقارنة الأطباق</h2>' +
                '    <button type="button" class="compare-modal__x" data-compare-close aria-label="إغلاق">&times;</button>' +
                '  </header>' +
                '  <div class="compare-modal__body" data-compare-body></div>' +
                '</div>';
            document.body.appendChild(modal);

            var listHost = tray.querySelector('[data-compare-list]');
            var openBtn = tray.querySelector('[data-compare-open]');
            var bodyHost = modal.querySelector('[data-compare-body]');

            var info = function (card) {
                var title = card.querySelector('.card__title');
                var price = card.querySelector('.card__price');
                var status = card.querySelector('.dish__status');
                var img = card.querySelector('.card__media img');
                return {
                    id: card.dataset.id,
                    name: title ? title.textContent.trim() : card.dataset.id,
                    price: price ? price.textContent.replace(/\s+/g, ' ').trim() : '-',
                    category: CAT_LABELS[card.dataset.category] || '-',
                    status: status ? status.textContent.trim() : '-',
                    image: img ? img.getAttribute('src') : ''
                };
            };

            var syncTray = function () {
                tray.hidden = compareState.length === 0;
                openBtn.disabled = compareState.length < 2;
                listHost.innerHTML = compareState.map(function (item) {
                    return '<span class="compare-chip">' + item.name +
                        '<button type="button" data-compare-remove="' + item.id +
                        '" aria-label="إزالة ' + item.name + '">&times;</button></span>';
                }).join('');
            };

            var syncButtons = function () {
                document.querySelectorAll('.compare-toggle').forEach(function (btn) {
                    var active = compareState.some(function (item) {
                        return item.id === btn.dataset.compareId;
                    });
                    btn.classList.toggle('is-selected', active);
                    btn.setAttribute('aria-pressed', active ? 'true' : 'false');
                    btn.textContent = active ? 'محدد ✓' : 'قارن';
                });
            };

            var toggle = function (card) {
                var id = card.dataset.id;
                var index = compareState.findIndex(function (item) { return item.id === id; });
                if (index > -1) {
                    compareState.splice(index, 1);
                } else {
                    if (compareState.length >= 3) {
                        if (typeof window.showToast === 'function') {
                            window.showToast('يمكن مقارنة 3 أطباق كحد أقصى.', 'info');
                        }
                        return;
                    }
                    compareState.push(info(card));
                }
                syncTray();
                syncButtons();
            };

            document.querySelectorAll('.card--dish[data-id] .card__actions').forEach(function (actions) {
                var card = actions.closest('.card--dish');
                if (!card || actions.querySelector('.compare-toggle')) return;
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn--ghost compare-toggle';
                btn.dataset.compareId = card.dataset.id;
                btn.setAttribute('aria-pressed', 'false');
                btn.textContent = 'قارن';
                actions.appendChild(btn);
            });

            document.addEventListener('click', function (event) {
                var toggleBtn = event.target.closest('.compare-toggle');
                if (toggleBtn) {
                    toggle(toggleBtn.closest('.card--dish'));
                    return;
                }
                if (event.target.closest('[data-compare-clear]')) {
                    compareState = [];
                    syncTray();
                    syncButtons();
                    return;
                }
                if (event.target.closest('[data-compare-hide]')) {
                    compareState = [];
                    syncTray();
                    syncButtons();
                    return;
                }
                var removeBtn = event.target.closest('[data-compare-remove]');
                if (removeBtn) {
                    var rid = removeBtn.dataset.compareRemove;
                    compareState = compareState.filter(function (item) { return item.id !== rid; });
                    syncTray();
                    syncButtons();
                    return;
                }
                if (event.target.closest('[data-compare-open]')) {
                    bodyHost.innerHTML = '<table class="compare-table"><thead><tr>' +
                        '<th>الطبق</th><th>التصنيف</th><th>السعر</th><th>الحالة</th></tr></thead><tbody>' +
                        compareState.map(function (item) {
                            return '<tr>' +
                                '<td>' + (item.image ? '<img src="' + item.image + '" alt="" width="40" height="40" loading="lazy">' : '') + item.name + '</td>' +
                                '<td>' + item.category + '</td>' +
                                '<td>' + item.price + '</td>' +
                                '<td>' + item.status + '</td>' +
                                '</tr>';
                        }).join('') + '</tbody></table>';
                    modal.hidden = false;
                    var x = modal.querySelector('.compare-modal__x');
                    if (x) x.focus();
                    return;
                }
                if (event.target.closest('[data-compare-close]')) {
                    modal.hidden = true;
                }
            });

            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && !modal.hidden) modal.hidden = true;
            });
        }
    }

    ready(initMenuLayout);
})();


/*!
 * ============================================================================
 *  DATA LAYER — المفضّلة + مشاركة الطبق + شوهد مؤخرًا + مزامنة القائمة
 *  + اقتراحات البحث الفورية
 *  كل التفاعلات محلية (localStorage) ولا تعتمد على أي مكتبة خارجية.
 * ============================================================================
 */
(function () {
    'use strict';

    var FAV_KEY = 'aly_favorites_v1';
    var RECENT_KEY = 'aly_recently_viewed_v1';
    var MAX_RECENT = 6;
    var MAX_SUGGEST = 8;

    var HEART = '<svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5C7 16.9 3.5 13.9 3.5 10.2 3.5 7.4 5.6 5.4 8.2 5.4c1.6 0 3 .8 3.8 2 .8-1.2 2.2-2 3.8-2 2.6 0 4.7 2 4.7 4.8 0 3.7-3.5 6.7-8.5 10.3Z"/></svg>';

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function on(target, type, handler) {
        if (target) target.addEventListener(type, handler);
    }

    function $(selector, scope) {
        return (scope || document).querySelector(selector);
    }

    function $$(selector, scope) {
        return Array.prototype.slice.call((scope || document).querySelectorAll(selector));
    }

    function readJSON(key, fallback) {
        try {
            var raw = window.localStorage.getItem(key);
            return raw ? JSON.parse(raw) : fallback;
        } catch (error) {
            return fallback;
        }
    }

    function writeJSON(key, value) {
        try {
            window.localStorage.setItem(key, JSON.stringify(value));
            return true;
        } catch (error) {
            return false;
        }
    }

    function toast(message, type) {
        if (typeof window.showToast === 'function') window.showToast(message, type);
    }

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function numberFrom(text) {
        if (text == null) return 0;
        var normalized = String(text).replace(/[\u0660-\u0669]/g, function (digit) {
            return String(digit.charCodeAt(0) - 0x0660);
        });
        var match = normalized.match(/[0-9]+(?:\.[0-9]+)?/);
        return match ? parseFloat(match[0]) : 0;
    }

    function productHref(id) {
        return 'product.html?id=' + encodeURIComponent(id);
    }

    function itemFromCard(card) {
        if (!card || !card.dataset.id) return null;
        var nameNode = $('.card__title', card);
        var priceNode = $('.card__price', card);
        var imageNode = $('img', card);
        return {
            id: card.dataset.id,
            name: nameNode ? nameNode.textContent.trim() : card.dataset.id,
            price: priceNode ? numberFrom(priceNode.textContent) : 0,
            image: imageNode ? (imageNode.getAttribute('src') || '') : ''
        };
    }

    /* =========================================================================
     * المفضّلة (Favorites)
     * ========================================================================= */

    var favorites = readJSON(FAV_KEY, []);
    if (!Array.isArray(favorites)) favorites = [];
    favorites = favorites.filter(function (entry) { return entry && entry.id; });

    var favDrawer = null;
    var favCountNode = null;

    function isFavorite(id) {
        return favorites.some(function (entry) { return entry.id === id; });
    }

    function saveFavorites() {
        writeJSON(FAV_KEY, favorites);
    }

    function syncHeartButtons() {
        $$('[data-favorite-id]').forEach(function (button) {
            var active = isFavorite(button.dataset.favoriteId);
            button.classList.toggle('is-selected', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
            var label = active ? 'إزالة من المفضّلة' : 'إضافة إلى المفضّلة';
            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);
        });
    }

    function updateFavCount() {
        if (!favCountNode) return;
        var total = favorites.length;
        favCountNode.textContent = String(total);
        favCountNode.hidden = total === 0;
        var toggle = $('.fav-header-btn');
        if (toggle) toggle.setAttribute('aria-label', 'المفضّلة (' + total + ')');
    }

    function toggleFavorite(item) {
        if (!item || !item.id) return;
        if (isFavorite(item.id)) {
            favorites = favorites.filter(function (entry) { return entry.id !== item.id; });
            toast('أُزيل ' + item.name + ' من المفضّلة.', 'info');
        } else {
            favorites.unshift({
                id: item.id, name: item.name, price: item.price, image: item.image
            });
            toast('أُضيف ' + item.name + ' إلى المفضّلة.', 'success');
        }
        saveFavorites();
        syncHeartButtons();
        updateFavCount();
        renderFavList();
    }

    function buildFavToggle() {
        var actions = $('.site-header__actions');
        if (!actions || actions.querySelector('.fav-header-btn')) return;
        var button = document.createElement('button');
        button.type = 'button';
        button.className = 'fav-header-btn';
        button.setAttribute('aria-label', 'المفضّلة');
        button.setAttribute('title', 'المفضّلة');
        button.innerHTML = HEART +
            '<span class="fav-header-btn__count" data-fav-count hidden>0</span>';
        favCountNode = $('[data-fav-count]', button);
        on(button, 'click', openFavDrawer);
        actions.insertBefore(button, actions.firstChild);
    }

    function buildFavDrawer() {
        favDrawer = document.createElement('div');
        favDrawer.className = 'fav-drawer';
        favDrawer.hidden = true;
        favDrawer.innerHTML =
            '<div class="fav-drawer__backdrop" data-fav-close></div>' +
            '<aside class="fav-drawer__panel" role="dialog" aria-modal="true" aria-label="قائمة المفضّلة">' +
            '  <header class="fav-drawer__head">' +
            '    <h2>المفضّلة</h2>' +
            '    <button type="button" class="fav-drawer__x" data-fav-close aria-label="إغلاق">&times;</button>' +
            '  </header>' +
            '  <div class="fav-drawer__body" data-fav-body></div>' +
            '  <footer class="fav-drawer__foot">' +
            '    <button type="button" class="btn btn--ghost" data-fav-clear>تفريغ الكل</button>' +
            '    <a class="btn btn--outline" href="menu.html">تصفّح القائمة</a>' +
            '  </footer>' +
            '</aside>';
        document.body.appendChild(favDrawer);
    }

    function renderFavList() {
        var body = favDrawer ? $('[data-fav-body]', favDrawer) : null;
        if (!body) return;
        if (!favorites.length) {
            body.innerHTML = '<p class="fav-drawer__empty">لا توجد أطباق في المفضّلة بعد. ' +
                'اضغط على ♥ في أي طبق لإضافته.</p>';
            return;
        }
        body.innerHTML = favorites.map(function (entry) {
            return '<div class="fav-item">' +
                '<a class="fav-item__media" href="' + productHref(entry.id) + '">' +
                (entry.image
                    ? '<img src="' + escapeHtml(entry.image) +
                      '" alt="" width="56" height="56" loading="lazy">'
                    : '') +
                '</a>' +
                '<div class="fav-item__info">' +
                '  <a class="fav-item__name" href="' + productHref(entry.id) + '">' +
                     escapeHtml(entry.name) + '</a>' +
                '  <span class="fav-item__price">' + entry.price + ' ر.س</span>' +
                '</div>' +
                '<div class="fav-item__actions">' +
                '  <button type="button" class="btn btn--primary fav-item__add" data-fav-add="' +
                     escapeHtml(entry.id) + '">أضف للسلة</button>' +
                '  <button type="button" class="fav-item__remove" data-fav-remove="' +
                     escapeHtml(entry.id) + '" aria-label="إزالة">&times;</button>' +
                '</div>' +
                '</div>';
        }).join('');
    }

    function openFavDrawer() {
        if (!favDrawer) return;
        renderFavList();
        favDrawer.hidden = false;
        document.documentElement.classList.add('is-drawer-open');
        var closeButton = $('.fav-drawer__x', favDrawer);
        if (closeButton) closeButton.focus();
    }

    function closeFavDrawer() {
        if (!favDrawer) return;
        favDrawer.hidden = true;
        document.documentElement.classList.remove('is-drawer-open');
    }

    function initFavorites() {
        buildFavToggle();
        buildFavDrawer();
        updateFavCount();

        $$('.card--dish[data-id]').forEach(function (card) {
            if (card.querySelector('[data-favorite-id]')) return;
            var button = document.createElement('button');
            button.type = 'button';
            button.className = 'fav-heart';
            button.dataset.favoriteId = card.dataset.id;
            button.setAttribute('aria-pressed', 'false');
            button.innerHTML = HEART;
            on(button, 'click', function () { toggleFavorite(itemFromCard(card)); });
            card.appendChild(button);
        });

        /* أزرار القلب المُنشأة ديناميكيًا (صفحة المنتج) تُزامن لاحقًا */
        syncHeartButtons();

        on(document, 'click', function (event) {
            var addButton = event.target.closest('[data-fav-add]');
            if (addButton) {
                var entry = favorites.filter(function (item) {
                    return item.id === addButton.dataset.favAdd;
                })[0];
                if (entry && window.AlyCart && typeof window.AlyCart.add === 'function') {
                    window.AlyCart.add({
                        id: entry.id, name: entry.name, price: entry.price,
                        image: entry.image, options: []
                    }, 1);
                    toast('تمت إضافة ' + entry.name + ' إلى الطلب.', 'success');
                }
                return;
            }

            var removeButton = event.target.closest('[data-fav-remove]');
            if (removeButton) {
                favorites = favorites.filter(function (item) {
                    return item.id !== removeButton.dataset.favRemove;
                });
                saveFavorites();
                syncHeartButtons();
                updateFavCount();
                renderFavList();
                return;
            }

            if (event.target.closest('[data-fav-clear]')) {
                favorites = [];
                saveFavorites();
                syncHeartButtons();
                updateFavCount();
                renderFavList();
                return;
            }

            if (event.target.closest('[data-fav-close]')) closeFavDrawer();
        });

        on(document, 'keydown', function (event) {
            if (event.key === 'Escape' && favDrawer && !favDrawer.hidden) closeFavDrawer();
        });
    }

    /* =========================================================================
     * مشاركة الطبق + شوهد مؤخرًا (صفحة المنتج)
     * ========================================================================= */

    var recent = readJSON(RECENT_KEY, []);
    if (!Array.isArray(recent)) recent = [];

    function currentProduct() {
        var section = $('#product');
        if (!section) return null;
        var titleNode = $('#product-title');
        var priceNode = $('.product__price-value');
        var imageNode = $('.product__image');
        return {
            id: section.dataset.productId || '',
            name: titleNode ? titleNode.textContent.trim() : document.title,
            price: priceNode ? numberFrom(priceNode.textContent) : 0,
            image: imageNode ? (imageNode.getAttribute('src') || '') : ''
        };
    }

    function copyText(text) {
        function fallback() {
            try {
                var area = document.createElement('textarea');
                area.value = text;
                area.setAttribute('readonly', '');
                area.style.position = 'fixed';
                area.style.top = '-1000px';
                document.body.appendChild(area);
                area.select();
                document.execCommand('copy');
                document.body.removeChild(area);
                toast('تم نسخ رابط الطبق.', 'success');
            } catch (error) {
                toast('تعذّر نسخ الرابط.', 'error');
            }
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(function () {
                toast('تم نسخ رابط الطبق.', 'success');
            }).catch(fallback);
        } else {
            fallback();
        }
    }

    function shareProduct(item) {
        var url = window.location.href;
        if (navigator.share) {
            navigator.share({
                title: item.name + ' | مطعم اليمن الأصيل',
                text: 'جرّب ' + item.name + ' في مطعم اليمن الأصيل',
                url: url
            }).catch(function () { /* أُلغيت المشاركة */ });
            return;
        }
        copyText(url);
    }

    function pushRecentlyViewed(item) {
        if (!item || !item.id) return;
        recent = recent.filter(function (entry) { return entry.id !== item.id; });
        recent.unshift({
            id: item.id, name: item.name, price: item.price, image: item.image
        });
        recent = recent.slice(0, MAX_RECENT);
        writeJSON(RECENT_KEY, recent);
    }

    function renderRecentlyViewed() {
        var section = $('#product');
        if (!section) return;
        var currentId = section.dataset.productId;
        var list = recent.filter(function (entry) {
            return entry.id && entry.id !== currentId;
        });
        var host = $('#recently-viewed');

        if (!list.length) {
            if (host) host.parentNode.removeChild(host);
            return;
        }

        if (!host) {
            host = document.createElement('section');
            host.className = 'recently-viewed';
            host.id = 'recently-viewed';
            host.setAttribute('aria-label', 'أطباق شاهدتها مؤخرًا');
            section.parentNode.insertBefore(host, section.nextSibling);
        }

        host.innerHTML =
            '<div class="container">' +
            '  <header class="section__header"><h2 class="section__title">شاهدت مؤخرًا</h2></header>' +
            '  <ul class="recently-viewed__list">' +
            list.map(function (entry) {
                return '<li class="recently-viewed__item">' +
                    '<a href="' + productHref(entry.id) + '">' +
                    (entry.image
                        ? '<img src="' + escapeHtml(entry.image) +
                          '" alt="" width="72" height="72" loading="lazy">'
                        : '') +
                    '<span class="recently-viewed__name">' + escapeHtml(entry.name) + '</span>' +
                    '<span class="recently-viewed__price">' + entry.price + ' ر.س</span>' +
                    '</a></li>';
            }).join('') +
            '  </ul>' +
            '</div>';
    }

    function initProductTools() {
        var section = $('#product');
        if (!section) return;
        var item = currentProduct();

        var details = $('.product__details');
        var titleNode = $('#product-title');

        if (details && !details.querySelector('.product__share')) {
            var shareButton = document.createElement('button');
            shareButton.type = 'button';
            shareButton.className = 'btn btn--outline product__share';
            shareButton.textContent = 'مشاركة الطبق';
            on(shareButton, 'click', function () { shareProduct(item); });
            if (titleNode) titleNode.insertAdjacentElement('afterend', shareButton);
            else details.appendChild(shareButton);
        }

        if (item.id && !document.querySelector('[data-favorite-id="' + item.id + '"]')) {
            var favoriteButton = document.createElement('button');
            favoriteButton.type = 'button';
            favoriteButton.className = 'fav-heart fav-heart--inline';
            favoriteButton.dataset.favoriteId = item.id;
            favoriteButton.setAttribute('aria-pressed', 'false');
            favoriteButton.innerHTML = HEART;
            on(favoriteButton, 'click', function () { toggleFavorite(item); });
            var anchorNode = $('.product__share') || $('#product-title');
            if (anchorNode) anchorNode.insertAdjacentElement('afterend', favoriteButton);
            else details.appendChild(favoriteButton);
        }

        syncHeartButtons();
        pushRecentlyViewed(item);
        renderRecentlyViewed();
    }

    /* =========================================================================
     * مزامنة فلاتر وبحث القائمة مع الرابط (روابط قابلة للمشاركة + الرجوع/التقدّم)
     * ========================================================================= */

    function initMenuUrlSync() {
        var search = $('#filter-search');
        var sort = $('#filter-sort');
        if (!search) return;
        var categoryButtons = $$('.menu-filter-button');
        if (!categoryButtons.length) return;

        var applying = false;

        function activeCategory() {
            var active = categoryButtons.filter(function (button) {
                return button.classList.contains('is-active');
            })[0];
            return active ? active.dataset.category : '';
        }

        function applyFromUrl() {
            var params = new URLSearchParams(window.location.search);
            applying = true;

            var query = params.get('q') || '';
            if (search.value !== query) {
                search.value = query;
                search.dispatchEvent(new Event('input', { bubbles: true }));
            }

            var category = params.get('cat') || '';
            if (category && category !== activeCategory()) {
                var button = categoryButtons.filter(function (item) {
                    return item.dataset.category === category;
                })[0];
                if (button) button.click();
            }

            var order = params.get('sort') || '';
            if (order && sort && sort.value !== order) {
                sort.value = order;
                sort.dispatchEvent(new Event('change', { bubbles: true }));
            }

            applying = false;
        }

        function writeUrl() {
            if (applying) return;
            var params = new URLSearchParams(window.location.search);
            var query = search.value.trim();
            if (query) params.set('q', query); else params.delete('q');
            var category = activeCategory();
            if (category && category !== 'all') params.set('cat', category);
            else params.delete('cat');
            if (sort && sort.value && sort.value !== 'default') params.set('sort', sort.value);
            else params.delete('sort');

            var qs = params.toString();
            var url = window.location.pathname + (qs ? '?' + qs : '') + window.location.hash;
            try {
                window.history.replaceState(null, '', url);
            } catch (error) { /* بعض المتصفحات تمنع replaceState على file:// */ }
        }

        on(search, 'input', writeUrl);
        if (sort) on(sort, 'change', writeUrl);
        on(document, 'click', function (event) {
            if (event.target.closest('.menu-filter-button')) setTimeout(writeUrl, 0);
        });
        window.addEventListener('popstate', applyFromUrl);

        applyFromUrl();
    }

    /* =========================================================================
     * اقتراحات البحث الفورية + اختصار لوحة المفاتيح "/"
     * ========================================================================= */

    function initSearchSuggest() {
        var search = $('#filter-search');
        if (!search) return;
        var index = $$('.card--dish[data-id]').map(function (card) {
            var item = itemFromCard(card);
            if (!item) return null;
            var text = $('.card__text', card);
            return {
                name: item.name, price: item.price, image: item.image, href: productHref(item.id),
                haystack: (item.name + ' ' + (text ? text.textContent : '')).toLowerCase()
            };
        }).filter(Boolean);
        if (!index.length) return;

        /* اختصار "/" للتركيز على البحث */
        on(document, 'keydown', function (event) {
            if (event.key !== '/' || event.ctrlKey || event.metaKey || event.altKey) return;
            var target = event.target;
            var tag = target && target.tagName ? target.tagName.toLowerCase() : '';
            if (tag === 'input' || tag === 'textarea' || tag === 'select' ||
                (target && target.isContentEditable)) return;
            event.preventDefault();
            search.focus();
            if (search.select) search.select();
        });

        var box = document.createElement('div');
        box.className = 'search-suggest';
        box.id = 'search-suggest';
        box.hidden = true;
        box.setAttribute('role', 'listbox');

        search.setAttribute('role', 'combobox');
        search.setAttribute('aria-expanded', 'false');
        search.setAttribute('aria-controls', 'search-suggest');
        search.setAttribute('aria-autocomplete', 'list');
        search.setAttribute('aria-haspopup', 'listbox');

        var field = search.closest('.form-field') || search.parentNode;
        field.classList.add('search-suggest-host');
        field.appendChild(box);

        var results = [];
        var activeIndex = -1;

        function close() {
            box.hidden = true;
            search.setAttribute('aria-expanded', 'false');
            activeIndex = -1;
        }

        function render() {
            if (!results.length) {
                box.innerHTML = '<p class="search-suggest__empty">لا نتائج مطابقة.</p>';
                box.hidden = false;
                search.setAttribute('aria-expanded', 'true');
                return;
            }
            box.innerHTML = results.map(function (result, index) {
                return '<a class="search-suggest__item' +
                    (index === activeIndex ? ' is-active' : '') +
                    '" role="option" aria-selected="' + (index === activeIndex) + '" href="' +
                    result.href + '">' +
                    (result.image
                        ? '<img src="' + escapeHtml(result.image) +
                          '" alt="" width="40" height="40" loading="lazy">'
                        : '') +
                    '<span class="search-suggest__name">' + escapeHtml(result.name) + '</span>' +
                    '<span class="search-suggest__price">' + result.price + ' ر.س</span>' +
                    '</a>';
            }).join('');
            box.hidden = false;
            search.setAttribute('aria-expanded', 'true');
        }

        function update() {
            var query = search.value.trim().toLowerCase();
            if (!query) { close(); return; }
            results = index.filter(function (result) {
                return result.haystack.indexOf(query) > -1;
            }).slice(0, MAX_SUGGEST);
            activeIndex = -1;
            render();
        }

        on(search, 'input', update);
        on(search, 'focus', function () { if (search.value.trim()) update(); });

        on(search, 'keydown', function (event) {
            if (box.hidden && event.key === 'ArrowDown' && search.value.trim()) {
                update();
                return;
            }
            if (box.hidden) return;
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                activeIndex = Math.min(activeIndex + 1, results.length - 1);
                render();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                activeIndex = Math.max(activeIndex - 1, 0);
                render();
            } else if (event.key === 'Enter') {
                if (activeIndex > -1 && results[activeIndex]) {
                    event.preventDefault();
                    window.location.href = results[activeIndex].href;
                }
            } else if (event.key === 'Escape') {
                close();
            }
        });

        on(document, 'click', function (event) {
            if (!box.hidden && !event.target.closest('.search-suggest') && event.target !== search) {
                close();
            }
        });
    }

    ready(function () {
        initFavorites();
        initProductTools();
        initMenuUrlSync();
        initSearchSuggest();
    });
})();


/*!
 * ============================================================================
 *  WOW LAYER 4 — شاشة افتتاحية أنيقة + هالة ذهبية حول المؤشر + غبار ذهبي
 *  كلها تُحقَن تلقائياً، وتحترم prefers-reduced-motion واللمس (بلا أجهزة دقيقة).
 * ============================================================================
 */
(function () {
    'use strict';

    var mq = window.matchMedia ? function (q) { return window.matchMedia(q).matches; } : function () { return false; };
    var reduce = mq('(prefers-reduced-motion: reduce)');
    var canHover = mq('(hover: hover) and (pointer: fine)');

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    /* ----------------------------------------------------------------------
     * 1) شاشة افتتاحية (Preloader) — تظهر مرة واحدة لكل جلسة تصفح
     * -------------------------------------------------------------------- */
    function initPreloader() {
        if (reduce || !document.body) return;

        var SEEN = 'aly_intro_seen_v1';
        try {
            if (window.sessionStorage.getItem(SEEN)) return;
            window.sessionStorage.setItem(SEEN, '1');
        } catch (error) { /* تجاهل */ }

        var overlay = document.createElement('div');
        overlay.className = 'wow-preloader';
        overlay.setAttribute('role', 'presentation');
        overlay.innerHTML =
            '<div class="wow-preloader__inner">' +
            '  <img class="wow-preloader__emblem" src="assets/images/qamariya.svg" alt="" width="220" height="120" decoding="async">' +
            '  <p class="wow-preloader__brand">مطعم اليمن الأصيل</p>' +
            '  <span class="wow-preloader__bar" aria-hidden="true"></span>' +
            '  <span class="wow-preloader__tag">نُحضّر لك أصالة اليمن…</span>' +
            '</div>';

        document.documentElement.classList.add('wow-loading');
        document.body.appendChild(overlay);

        var finished = false;
        function finish() {
            if (finished) return;
            finished = true;
            overlay.classList.add('is-hidden');
            document.documentElement.classList.remove('wow-loading');
            window.setTimeout(function () {
                if (overlay && overlay.parentNode) overlay.parentNode.removeChild(overlay);
            }, 800);
        }

        var minDelay = window.setTimeout(finish, 1150);
        if (document.readyState === 'complete') {
            window.setTimeout(finish, 1400);
        } else {
            window.addEventListener('load', function () {
                window.setTimeout(finish, 900);
            });
        }
        window.setTimeout(function () {  /* صمام أمان */
            window.clearTimeout(minDelay);
            finish();
        }, 4500);
    }

    /* ----------------------------------------------------------------------
     * 2) هالة ذهبية تلاحق المؤشر (أجهزة سطح المكتب فقط)
     * -------------------------------------------------------------------- */
    function initCursorAura() {
        if (reduce || !canHover || !document.body) return;

        var glow = document.createElement('div');
        glow.className = 'wow-cursor-glow';
        glow.setAttribute('aria-hidden', 'true');

        var ring = document.createElement('div');
        ring.className = 'wow-cursor-ring';
        ring.setAttribute('aria-hidden', 'true');

        document.body.appendChild(glow);
        document.body.appendChild(ring);

        var mx = window.innerWidth / 2;
        var my = window.innerHeight / 2;
        var gx = mx;
        var gy = my;
        var shown = false;

        function show() {
            if (shown) return;
            shown = true;
            glow.classList.add('is-visible');
            ring.classList.add('is-visible');
        }

        function hide() {
            shown = false;
            glow.classList.remove('is-visible');
            ring.classList.remove('is-visible');
        }

        document.addEventListener('pointermove', function (event) {
            if (event.pointerType === 'touch') return;
            mx = event.clientX;
            my = event.clientY;
            show();
            ring.style.transform = 'translate3d(' + mx + 'px,' + my + 'px,0)';
        }, { passive: true });

        document.documentElement.addEventListener('mouseleave', hide);
        document.documentElement.addEventListener('mouseenter', show);
        window.addEventListener('blur', hide);

        document.addEventListener('pointerover', function (event) {
            var target = event.target;
            var interactive = target && event.target.closest
                ? event.target.closest('a, button, input, select, textarea, [role="button"], .card, .btn')
                : null;
            ring.classList.toggle('is-hover', !!interactive);
            glow.classList.toggle('is-hover', !!interactive);
        }, { passive: true });

        (function loop() {
            gx += (mx - gx) * 0.16;
            gy += (my - gy) * 0.16;
            glow.style.transform = 'translate3d(' + gx + 'px,' + gy + 'px,0)';
            window.requestAnimationFrame(loop);
        })();
    }

    /* ----------------------------------------------------------------------
     * 3) غبار ذهبي هادئ يتصاعد داخل قسم المقدمة
     * -------------------------------------------------------------------- */
    function initHeroDust() {
        if (reduce) return;

        var hero = document.querySelector('.hero');
        if (!hero || hero.querySelector('.wow-dust')) return;

        var layer = document.createElement('div');
        layer.className = 'wow-dust';
        layer.setAttribute('aria-hidden', 'true');

        var count = window.innerWidth < 768 ? 12 : 22;
        var fragment = document.createDocumentFragment();

        for (var i = 0; i < count; i++) {
            var dot = document.createElement('span');
            dot.className = 'wow-dust__dot';
            var size = 3 + Math.random() * 6;
            dot.style.width = size.toFixed(1) + 'px';
            dot.style.height = size.toFixed(1) + 'px';
            dot.style.left = (Math.random() * 100).toFixed(2) + '%';
            dot.style.setProperty('--drift', ((Math.random() * 70) - 35).toFixed(0) + 'px');
            dot.style.animationDuration = (9 + Math.random() * 11).toFixed(1) + 's';
            dot.style.animationDelay = (-Math.random() * 16).toFixed(1) + 's';
            dot.style.opacity = (0.2 + Math.random() * 0.5).toFixed(2);
            fragment.appendChild(dot);
        }

        layer.appendChild(fragment);
        hero.appendChild(layer);
    }

    ready(function () {
        initPreloader();
        initCursorAura();
        initHeroDust();
    });
})();


/*!
 * ============================================================================
 *  WOW LAYER 5 — لوحة أوامر سريعة (Ctrl/⌘ + K) + سرّ مخفي + انتقالات الصفحات
 *  أنماط 2026: تنقّل بلمسة واحدة، وتفاعل قابل للمشاركة، وانتقالات أصلية بين الصفحات.
 * ============================================================================
 */
(function () {
    'use strict';

    var mq = window.matchMedia ? function (q) { return window.matchMedia(q).matches; } : function () { return false; };
    var reduce = mq('(prefers-reduced-motion: reduce)');

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    function $(sel, root) { return (root || document).querySelector(sel); }
    function $$(sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); }

    /* تطبيع النص العربي: إزالة التشكيل وتوحيد الحروف */
    function normalize(text) {
        return String(text || '')
            .toLowerCase()
            .replace(/[\u064B-\u0652\u0670\u0640]/g, '')
            .replace(/[أإآٱ]/g, 'ا')
            .replace(/ى/g, 'ي')
            .replace(/ؤ/g, 'و')
            .replace(/ئ/g, 'ي')
            .replace(/ة/g, 'ه')
            .replace(/\s+/g, ' ')
            .trim();
    }

    /* ----------------------------------------------------------------------
     * 1) لوحة الأوامر السريعة
     * -------------------------------------------------------------------- */
    function collectItems() {
        var items = [];
        var seen = {};

        function push(type, label, href, action) {
            var key = type + '|' + label + '|' + (href || action || '');
            if (seen[key]) return;
            seen[key] = 1;
            items.push({ type: type, label: label, href: href || '', action: action || '' });
        }

        $$('.primary-nav a[href]').forEach(function (a) {
            var label = (a.textContent || '').replace(/\s+/g, ' ').trim();
            if (label) push('صفحة', label, a.getAttribute('href'));
        });

        $$('.site-footer a[href]').forEach(function (a) {
            var label = (a.textContent || '').replace(/\s+/g, ' ').trim();
            if (label && label.length < 40 && a.getAttribute('href').indexOf('#') !== 0) {
                push('رابط', label, a.getAttribute('href'));
            }
        });

        $$('.card--dish').forEach(function (card) {
            var nameEl = card.querySelector('.card__title');
            var img = card.querySelector('.card__media img, img');
            var link = card.querySelector('.card__media[href]') || card.querySelector('a[href]');
            var label = nameEl ? nameEl.textContent.replace(/\s+/g, ' ').trim() : (img ? img.getAttribute('alt') : '');
            if (label && link) push('طبق', label, link.getAttribute('href'));
        });

        var telLink = $('a[href^="tel:"]');
        var waLink = $('a[href*="wa.me"], a[href*="whatsapp"]');
        push('إجراء', 'اتصل بنا', telLink ? telLink.getAttribute('href') : 'tel:+966501234567');
        push('إجراء', 'تواصل عبر واتساب', waLink ? waLink.getAttribute('href') : 'https://wa.me/966501234567');
        push('إجراء', 'حجز طاولة', 'reservation.html');
        push('إجراء', 'تبديل الوضع الليلي / النهاري', '', 'theme');
        push('إجراء', 'العودة إلى أعلى الصفحة', '', 'top');

        return items;
    }

    function runAction(action) {
        if (action === 'theme') {
            var btn = $('.theme-toggle');
            if (btn) btn.click();
        } else if (action === 'top') {
            window.scrollTo({ top: 0, behavior: reduce ? 'auto' : 'smooth' });
        }
    }

    function initCommandPalette() {
        if (document.querySelector('.wow-cmd')) return;

        var allItems = collectItems();
        var triggerAdded = false;

        var overlay = document.createElement('div');
        overlay.className = 'wow-cmd';
        overlay.setAttribute('hidden', '');
        overlay.innerHTML =
            '<div class="wow-cmd__backdrop" data-cmd-close></div>' +
            '<div class="wow-cmd__panel" role="dialog" aria-modal="true" aria-label="البحث السريع والأوامر">' +
            '  <div class="wow-cmd__head">' +
            '    <span class="wow-cmd__icon" aria-hidden="true">' +
            '      <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>' +
            '    </span>' +
            '    <input class="wow-cmd__input" type="text" autocomplete="off" spellcheck="false"' +
            '           placeholder="ابحث عن طبق أو صفحة…" aria-label="ابحث عن طبق أو صفحة">' +
            '    <kbd class="wow-cmd__kbd">ESC</kbd>' +
            '  </div>' +
            '  <ul class="wow-cmd__list" role="listbox" aria-label="النتائج"></ul>' +
            '  <p class="wow-cmd__empty" hidden>لا توجد نتائج مطابقة.</p>' +
            '  <div class="wow-cmd__foot"><span>↑ ↓ للتنقل</span><span>Enter للفتح</span><span>Ctrl/⌘ + K</span></div>' +
            '</div>';

        document.body.appendChild(overlay);

        var input = $('.wow-cmd__input', overlay);
        var list = $('.wow-cmd__list', overlay);
        var empty = $('.wow-cmd__empty', overlay);
        var active = 0;
        var results = [];

        function highlight(label, query) {
            var nLabel = label;
            var nQuery = normalize(query);
            if (!nQuery) return document.createTextNode(label);
            var idx = normalize(label).indexOf(nQuery);
            if (idx < 0) return document.createTextNode(label);
            var frag = document.createDocumentFragment();
            frag.appendChild(document.createTextNode(label.slice(0, idx)));
            var mark = document.createElement('mark');
            mark.textContent = label.slice(idx, idx + query.length);
            frag.appendChild(mark);
            frag.appendChild(document.createTextNode(label.slice(idx + query.length)));
            return frag;
        }

        function render(query) {
            var nQuery = normalize(query);
            results = allItems.filter(function (item) {
                return !nQuery || normalize(item.label).indexOf(nQuery) >= 0 || normalize(item.type).indexOf(nQuery) >= 0;
            }).slice(0, 40);

            list.innerHTML = '';
            active = 0;
            empty.hidden = results.length > 0;

            results.forEach(function (item, index) {
                var li = document.createElement('li');
                li.className = 'wow-cmd__item';
                li.setAttribute('role', 'option');
                if (index === active) li.classList.add('is-active');

                var badge = document.createElement('span');
                badge.className = 'wow-cmd__badge wow-cmd__badge--' + (item.type === 'طبق' ? 'dish' : item.type === 'إجراء' ? 'action' : 'page');
                badge.textContent = item.type;

                var text = document.createElement('span');
                text.className = 'wow-cmd__label';
                text.appendChild(highlight(item.label, query));

                li.appendChild(badge);
                li.appendChild(text);

                li.addEventListener('mousemove', function () {
                    if (active !== index) {
                        active = index;
                        syncActive();
                    }
                });
                li.addEventListener('click', function () { choose(index); });

                list.appendChild(li);
            });
        }

        function syncActive() {
            $$('.wow-cmd__item', list).forEach(function (li, index) {
                li.classList.toggle('is-active', index === active);
            });
            var node = list.children[active];
            if (node && node.scrollIntoView) node.scrollIntoView({ block: 'nearest' });
        }

        function choose(index) {
            var item = results[index];
            if (!item) return;
            close();
            if (item.action) {
                runAction(item.action);
            } else if (item.href) {
                window.location.href = item.href;
            }
        }

        function open() {
            render('');
            overlay.removeAttribute('hidden');
            document.documentElement.classList.add('wow-cmd-open');
            window.requestAnimationFrame(function () { input.focus(); });
        }

        function close() {
            overlay.setAttribute('hidden', '');
            document.documentElement.classList.remove('wow-cmd-open');
            input.value = '';
        }

        function isOpen() { return !overlay.hasAttribute('hidden'); }

        input.addEventListener('input', function () { render(input.value); });

        overlay.addEventListener('click', function (event) {
            if (event.target.closest('[data-cmd-close]')) close();
        });

        input.addEventListener('keydown', function (event) {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                if (results.length) { active = (active + 1) % results.length; syncActive(); }
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                if (results.length) { active = (active - 1 + results.length) % results.length; syncActive(); }
            } else if (event.key === 'Enter') {
                event.preventDefault();
                choose(active);
            } else if (event.key === 'Escape') {
                event.preventDefault();
                close();
            }
        });

        document.addEventListener('keydown', function (event) {
            var key = (event.key || '').toLowerCase();
            if ((event.ctrlKey || event.metaKey) && key === 'k') {
                event.preventDefault();
                isOpen() ? close() : open();
                return;
            }
            if (key === 'escape' && isOpen()) close();
        });

        /* زر ظاهر في الترويسة لإتاحة الوصول للوحة */
        var actions = $('.site-header__actions');
        if (actions && !actions.querySelector('.wow-cmd-trigger')) {
            var trigger = document.createElement('button');
            trigger.type = 'button';
            trigger.className = 'wow-cmd-trigger';
            trigger.setAttribute('aria-label', 'البحث السريع (Ctrl + K)');
            trigger.setAttribute('title', 'البحث السريع — Ctrl + K');
            trigger.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.2-3.2"/></svg>';
            trigger.addEventListener('click', open);
            actions.insertBefore(trigger, actions.firstChild);
            triggerAdded = true;
        }

        void triggerAdded;
    }

    /* ----------------------------------------------------------------------
     * 2) سرّ مخفي: اكتب KODER / YEMEN لتحصل على مفاجأة مرئية
     * -------------------------------------------------------------------- */
    function burstConfetti() {
        if (reduce) return;
        var colors = ['#C8912F', '#EAD9A8', '#14574A', '#C9A24B', '#F5E6BE'];
        var originX = window.innerWidth / 2;
        var originY = window.innerHeight * 0.28;

        for (var i = 0; i < 90; i++) {
            (function () {
                var piece = document.createElement('span');
                piece.className = 'wow-secret-piece';
                piece.setAttribute('aria-hidden', 'true');
                piece.style.background = colors[(Math.random() * colors.length) | 0];
                piece.style.width = (5 + Math.random() * 8) + 'px';
                piece.style.height = (8 + Math.random() * 10) + 'px';
                piece.style.left = (originX + (Math.random() - 0.5) * 60) + 'px';
                piece.style.top = (originY + (Math.random() - 0.5) * 30) + 'px';
                document.body.appendChild(piece);

                var dx = (Math.random() - 0.5) * window.innerWidth * 0.8;
                var dy = (Math.random() * 0.6 + 0.5) * window.innerHeight * 0.85;
                var rot = (Math.random() - 0.5) * 1440;
                var dur = 1500 + Math.random() * 1300;

                if (piece.animate) {
                    var anim = piece.animate([
                        { transform: 'translate(0,0) rotate(0)', opacity: 1 },
                        { transform: 'translate(' + dx + 'px,' + dy + 'px) rotate(' + rot + 'deg)', opacity: 0 }
                    ], { duration: dur, easing: 'cubic-bezier(.2,.7,.3,1)', fill: 'forwards' });
                    anim.onfinish = function () { piece.remove(); };
                } else {
                    piece.style.transition = 'transform 1.9s ease-out, opacity 1.9s ease-out';
                    window.requestAnimationFrame(function () {
                        piece.style.transform = 'translate(' + dx + 'px,' + dy + 'px) rotate(' + rot + 'deg)';
                        piece.style.opacity = '0';
                    });
                    window.setTimeout(function () { piece.remove(); }, 2100);
                }
            })();
        }
    }

    function initSecret() {
        var secret = 'yemen';
        var buffer = '';

        document.addEventListener('keydown', function (event) {
            var tag = (event.target && event.target.tagName) || '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || (event.target && event.target.isContentEditable)) return;
            if (event.key.length !== 1) return;

            buffer = (buffer + event.key.toLowerCase()).slice(-secret.length);
            if (buffer === secret) {
                buffer = '';
                burstConfetti();
                if (typeof window.showToast === 'function') {
                    window.showToast('🎉 مفاجأة! اذكر «YEMEN» عند الطلب واحصل على خصم 10٪.', 'success', 6000);
                }
            }
        });
    }

    ready(function () {
        initCommandPalette();
        initSecret();
    });
})();


/*!
 * ============================================================================
 *  REFINED AESTHETIC LAYER — صقل بصري متقدّم
 *  - وسم الأطباق الساخنة لتأثير البخار في CSS.
 *  - إطلاق حركة دخول المقدمة (hero-ready) بعد أول رسم.
 *  - نبضة رقم السلة عند تغيّره.
 *  لا يعيد بناء أي نظام قائم، ويحترم prefers-reduced-motion.
 * ============================================================================
 */
(function () {
    'use strict';

    var doc = document.documentElement;
    var reduce = window.matchMedia ? window.matchMedia('(prefers-reduced-motion: reduce)').matches : false;

    function ready(fn) {
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', fn);
        } else {
            fn();
        }
    }

    /* الأطباق الباردة لا تحتاج تأثير البخار */
    function tagHotDishes() {
        var cold = { drinks: 1, salads: 1, desserts: 1 };
        var cards = document.querySelectorAll('.card--dish[data-category]');
        Array.prototype.forEach.call(cards, function (card) {
            var category = card.getAttribute('data-category');
            if (category && !cold[category]) {
                card.classList.add('is-hot');
            }
        });
    }

    /* إطلاق حركة المقدمة بعد أول رسم لضمان تشغيل الانتقال */
    function startHero() {
        window.requestAnimationFrame(function () {
            window.requestAnimationFrame(function () {
                doc.classList.add('hero-ready');
            });
        });
        /* شبكة أمان في حال تأخّر الرسم */
        window.setTimeout(function () {
            doc.classList.add('hero-ready');
        }, 900);
    }

    /* نبضة رقم السلة عند تغيّر العدد */
    function initCountPop() {
        var node = document.querySelector('[data-cart-count]');
        if (!node || reduce || typeof MutationObserver === 'undefined') return;

        var observer = new MutationObserver(function () {
            node.classList.remove('is-pop');
            void node.offsetWidth;
            node.classList.add('is-pop');
        });

        observer.observe(node, { childList: true, characterData: true, subtree: true });
    }

    /* بارالاكس الطبقات الزخرفية: يضبط --aly-par لكل قسم حسب موضعه في الشاشة */
    function initDecorParallax() {
        if (reduce) return;

        var fine = window.matchMedia ? window.matchMedia('(max-width: 900px)').matches : false;
        if (fine) return;

        var sections = document.querySelectorAll('.section');
        if (!sections.length) return;

        var ticking = false;

        function update() {
            var vh = window.innerHeight || 0;
            Array.prototype.forEach.call(sections, function (section) {
                var rect = section.getBoundingClientRect();
                if (rect.bottom < 0 || rect.top > vh) return;
                var progress = (vh - rect.top) / (vh + rect.height);
                progress = Math.min(Math.max(progress, 0), 1);
                var offset = (progress - 0.5) * -22;
                section.style.setProperty('--aly-par', offset.toFixed(1));
            });
            ticking = false;
        }

        window.addEventListener('scroll', function () {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });

        window.addEventListener('resize', update, { passive: true });
        update();
    }

    /* فواصل زخرفية متحركة بين بعض أقسام الصفحة الرئيسية (لا تُنشئ أقسامًا جديدة) */
    function initDecorativeDividers() {
        var sections = document.querySelectorAll('section.gallery, section.testimonials');
        if (!sections.length) return;

        var created = [];

        Array.prototype.forEach.call(sections, function (section) {
            var prev = section.previousElementSibling;
            if (prev && prev.classList && prev.classList.contains('aly-divider')) return;

            var divider = document.createElement('div');
            divider.className = 'aly-divider';
            divider.setAttribute('aria-hidden', 'true');
            divider.innerHTML = '<span class="aly-divider__mark"></span>';
            section.parentNode.insertBefore(divider, section);
            created.push(divider);
        });

        if (!created.length) return;

        if (reduce || !('IntersectionObserver' in window)) {
            created.forEach(function (divider) {
                divider.classList.add('is-visible');
            });
            return;
        }

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                observer.unobserve(entry.target);
            });
        }, { threshold: 0.35 });

        created.forEach(function (divider) {
            observer.observe(divider);
        });
    }

    ready(function () {
        try {
            if (reduce) {
                doc.classList.add('hero-ready');
            } else {
                startHero();
            }
            tagHotDishes();
            initCountPop();
            initDecorParallax();
            initDecorativeDividers();
        } catch (error) {
            doc.classList.add('hero-ready');
        }
    });
})();
