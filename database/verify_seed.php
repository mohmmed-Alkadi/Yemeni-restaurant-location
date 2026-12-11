<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';

$pdo = db();

echo "=== 1) ROW COUNTS ===\n";

foreach ([
    'categories', 'products', 'product_options', 'offers',
    'gallery', 'settings', 'users',
] as $table) {
    printf("  %-18s %d\n", $table, (int) $pdo->query("SELECT COUNT(*) FROM `$table`")->fetchColumn());
}

echo "\n=== 2) PRODUCTS PER CATEGORY ===\n";

$rows = $pdo->query(
    "SELECT c.slug, c.name, c.sort_order, COUNT(p.id) AS n
       FROM categories c
       LEFT JOIN products p ON p.category_id = c.id
      GROUP BY c.id, c.slug, c.name, c.sort_order
      ORDER BY c.sort_order"
)->fetchAll();

$total = 0;

foreach ($rows as $row) {
    printf("  %-14s %-18s %d\n", $row['slug'], $row['name'], (int) $row['n']);
    $total += (int) $row['n'];
}

printf("  %-33s %d\n", 'TOTAL', $total);

$unmapped = (int) $pdo->query('SELECT COUNT(*) FROM products WHERE category_id IS NULL')->fetchColumn();
echo "  unmapped products: $unmapped\n";

echo "\n=== 3) UNIQUE SLUGS (must be 0) ===\n";

foreach (['categories', 'products', 'offers'] as $table) {
    $n = (int) $pdo->query(
        "SELECT COUNT(*) FROM (SELECT slug FROM `$table` GROUP BY slug HAVING COUNT(*) > 1) t"
    )->fetchColumn();

    printf("  %-14s %d\n", $table, $n);
}

echo "\n=== 4) PRODUCTS MISSING CRITICAL FIELDS (must be 0) ===\n";

$n = (int) $pdo->query(
    "SELECT COUNT(*) FROM products
      WHERE name = '' OR slug = '' OR price <= 0 OR image IS NULL OR image = ''
         OR short_description IS NULL OR description IS NULL OR status <> 'active'"
)->fetchColumn();
echo "  products: $n\n";

$n = (int) $pdo->query(
    "SELECT COUNT(*) FROM offers
      WHERE title = '' OR slug = '' OR price IS NULL OR price <= 0 OR end_date IS NULL"
)->fetchColumn();
echo "  offers  : $n\n";

echo "\n=== 5) AVAILABILITY / FEATURED / SPICY ===\n";

foreach ([
    'is_available = 0' => 'unavailable',
    'is_featured = 1'  => 'featured',
    'is_spicy = 1'     => 'spicy',
] as $cond => $label) {
    $list = $pdo->query("SELECT slug FROM products WHERE $cond ORDER BY slug")
        ->fetchAll(PDO::FETCH_COLUMN);

    printf("  %-14s %d  %s\n", $label, count($list), implode(', ', $list));
}

echo "\n=== 6) OFFERS ===\n";

foreach ($pdo->query('SELECT slug, title, price, original_price, discount_type, discount_value, start_date, end_date FROM offers ORDER BY id')->fetchAll() as $o) {
    printf(
        "  %-13s %-22s price=%-9s was=%-9s %s %s  %s -> %s\n",
        $o['slug'],
        $o['title'],
        number_format((float) $o['price'], 0),
        $o['original_price'] === null ? '-' : number_format((float) $o['original_price'], 0),
        $o['discount_type'],
        number_format((float) $o['discount_value'], 0),
        $o['start_date'],
        $o['end_date']
    );
}

echo "\n=== 7) OPTIONS SANITY ===\n";

$n = (int) $pdo->query("SELECT COUNT(*) FROM product_options WHERE price < 0")->fetchColumn();
echo "  negative prices : $n\n";

$n = (int) $pdo->query('SELECT COUNT(*) FROM product_options WHERE max_select < 1')->fetchColumn();
echo "  max_select < 1 : $n\n";

$n = (int) $pdo->query(
    "SELECT COUNT(*) FROM (
        SELECT product_id, option_type FROM product_options
         GROUP BY product_id, option_type
        HAVING COUNT(*) > 4 OR MAX(max_select) < 1 OR MAX(max_select) > COUNT(*)
     ) t"
)->fetchColumn();
echo "  malformed option groups (must be 0): $n\n";

echo "\n  group shapes (option_type / options-in-group / max_select / products):\n";

foreach ($pdo->query(
    'SELECT option_type, n_opts, max_select, COUNT(*) AS products
       FROM (
           SELECT product_id, option_type, COUNT(*) AS n_opts, MAX(max_select) AS max_select
             FROM product_options GROUP BY product_id, option_type
       ) g
      GROUP BY option_type, n_opts, max_select
      ORDER BY option_type, n_opts'
)->fetchAll() as $g) {
    printf(
        "    %-8s group=%-3d max_select=%-3d products=%d\n",
        $g['option_type'],
        (int) $g['n_opts'],
        (int) $g['max_select'],
        (int) $g['products']
    );
}

echo "\n  sample (madi-meat):\n";

$pid = (int) $pdo->query("SELECT id FROM products WHERE slug = 'madi-meat'")->fetchColumn();

$st = $pdo->prepare('SELECT name, option_type, price, is_default, max_select FROM product_options WHERE product_id = :id ORDER BY option_type, sort_order');
$st->execute([':id' => $pid]);

foreach ($st->fetchAll() as $o) {
    printf("    %-16s %-8s %8s  default=%d max=%d\n", $o['name'], $o['option_type'], number_format((float) $o['price'], 0), (int) $o['is_default'], (int) $o['max_select']);
}

echo "\n=== 8) SIZE OPTION MATH (multipliers from main.js: 1, 1.5, 2) ===\n";

/* كل طبق له 3 أحجام: الزيادة = base × (multiplier − 1) */
$sizeSql = "SELECT o.name, o.price, p.slug, p.price AS base
              FROM product_options o
              JOIN products p ON p.id = o.product_id
             WHERE o.option_type = 'size'
               AND p.slug IN ('madi-meat', 'madoon-chicken', 'shafot-lamb')
             ORDER BY p.slug, o.sort_order";

$expectedMultipliers = ['حجم عادي' => 1.0, 'حجم كبير' => 1.5, 'حجم عائلي' => 2.0];
$sizeProblems = 0;

foreach ($pdo->query($sizeSql) as $r) {
    $label  = (string) $r['name'];
    $base   = (float) $r['base'];
    $actual = round($base + (float) $r['price'], 2);
    $mult   = $expectedMultipliers[$label] ?? null;

    if ($mult === null) {
        printf("  %-18s %-12s UNKNOWN SIZE LABEL\n", $r['slug'], $label);
        $sizeProblems++;
        continue;
    }

    $expected = round($base * $mult, 2);
    $ok = abs($actual - $expected) < 0.01;

    if (!$ok) {
        $sizeProblems++;
    }

    printf(
        "  %-18s %-12s base=%-8s surcharge=%-8s total=%-9s expected=%-9s %s\n",
        $r['slug'],
        $label,
        number_format($base, 0),
        number_format((float) $r['price'], 0),
        number_format($actual, 0),
        number_format($expected, 0),
        $ok ? 'OK' : 'MISMATCH'
    );
}

printf("  size math problems: %d\n", $sizeProblems);

/* كل طبق مؤهل يجب أن يملك الأحجام الثلاثة */
$needSizes = "SELECT COUNT(*) FROM products p
               WHERE p.category_id IN (
                     SELECT id FROM categories WHERE slug IN
                     ('mandi','madhbi','madoon','fahsa','saltah','shafot','maassob'))
                 AND (SELECT COUNT(*) FROM product_options o
                       WHERE o.product_id = p.id AND o.option_type = 'size' AND o.status = 'active') <> 3";

$wrongCount = (int) $pdo->query($needSizes)->fetchColumn();
printf("  products without exactly 3 sizes: %d\n", $wrongCount);

$familyCount = (int) $pdo->query(
    "SELECT COUNT(*) FROM product_options WHERE option_type = 'size' AND name = 'حجم عائلي'"
)->fetchColumn();
printf("  family size options: %d\n", $familyCount);

echo "\n=== 9) ADMIN HASH ===\n";

$u = $pdo->query("SELECT email, role, status, password FROM users LIMIT 1")->fetch();

if ($u === false) {
    echo "  no admin user found (seed intentionally omits it).\n";
} else {
    printf("  %s / %s / %s\n", $u['email'], $u['role'], $u['status']);
    printf("  hash algo: %s\n", password_get_info($u['password'])['algoName']);

    $seedPassword = (string) getenv('SEED_ADMIN_PASSWORD');

    if ($seedPassword === '') {
        echo "  password check skipped: set SEED_ADMIN_PASSWORD to verify.\n";
    } else {
        var_dump(password_verify($seedPassword, $u['password']));
    }

    var_dump(password_verify('wrong-password', $u['password']));
}

echo "\n=== 10) SETTINGS ===\n";

foreach ($pdo->query('SELECT setting_key, setting_value FROM settings ORDER BY setting_group, setting_key')->fetchAll() as $s) {
    printf("  %-24s %s\n", $s['setting_key'], $s['setting_value']);
}

echo "\n=== 11) ARABIC ROUND-TRIP (no mojibake) ===\n";

$bad = $pdo->query(
    "SELECT slug, name FROM products
      WHERE name LIKE '%Ã%' OR name LIKE '%â€%' OR description LIKE '%Ã%'
         OR name REGEXP '[\\x00-\\x08\\x0B\\x0C\\x0E-\\x1F]'"
)->fetchAll();

echo '  products with suspicious bytes: ' . count($bad) . "\n";

$badCat = $pdo->query(
    "SELECT slug FROM categories WHERE description LIKE '%Ã%' OR description LIKE '%â€%'"
)->fetchAll();
echo '  categories with suspicious bytes: ' . count($badCat) . "\n";

foreach ($badCat as $b) {
    echo '    -> ' . $b['slug'] . PHP_EOL;
}

echo "\nDONE\n";
