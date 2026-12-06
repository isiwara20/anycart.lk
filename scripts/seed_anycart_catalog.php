<?php
/**
 * Reset & seed AnyCart catalog:
 * - delete products + partners
 * - refresh category/subcategory images
 * - add verified partners with storefronts
 * - add AnyCart + partner products with images
 *
 * Run: php scripts/seed_anycart_catalog.php
 */
declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/config/database.php';

$pdo = Database::getInstance();
if (!$pdo instanceof PDO) {
    fwrite(STDERR, "DB connection failed\n");
    exit(1);
}

@set_time_limit(0);
@ini_set('memory_limit', '512M');

$uploads = [
    'categories' => $root . '/assets/uploads/categories',
    'products' => $root . '/assets/uploads/products',
    'suppliers' => $root . '/assets/uploads/suppliers',
    'tmp' => $root . '/assets/uploads/_seed_tmp',
];
foreach ($uploads as $dir) {
    if (!is_dir($dir)) {
        mkdir($dir, 0775, true);
    }
}

function seed_slug(string $text): string
{
    $slug = strtolower(trim($text));
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'item';
}

function seed_download(string $url, string $dest): bool
{
    $ctx = stream_context_create([
        'http' => [
            'timeout' => 60,
            'header' => "User-Agent: AnyCartSeed/1.0\r\n",
        ],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $data = @file_get_contents($url, false, $ctx);
    if ($data === false || strlen($data) < 1000) {
        return false;
    }
    return file_put_contents($dest, $data) !== false;
}

function seed_save_image(string $srcPath, string $destBaseNoExt, int $max = 1200): ?string
{
    if (!is_file($srcPath)) {
        return null;
    }
    $info = @getimagesize($srcPath);
    if (!$info) {
        return null;
    }
    switch ($info['mime'] ?? '') {
        case 'image/jpeg':
            $img = @imagecreatefromjpeg($srcPath);
            break;
        case 'image/png':
            $img = @imagecreatefrompng($srcPath);
            break;
        case 'image/webp':
            $img = @imagecreatefromwebp($srcPath);
            break;
        default:
            return null;
    }
    if (!$img) {
        return null;
    }

    $w = imagesx($img);
    $h = imagesy($img);
    if ($w > $max || $h > $max) {
        $ratio = min($max / $w, $max / $h);
        $nw = (int) round($w * $ratio);
        $nh = (int) round($h * $ratio);
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $dst;
    }

    $webp = $destBaseNoExt . '.webp';
    if (function_exists('imagewebp') && @imagewebp($img, $webp, 80)) {
        imagedestroy($img);
        return $webp;
    }
    $jpg = $destBaseNoExt . '.jpg';
    imagejpeg($img, $jpg, 85);
    imagedestroy($img);
    return $jpg;
}

function seed_fetch_asset(string $url, string $outDir, string $prefix): ?string
{
    global $uploads;
    $tmp = $uploads['tmp'] . '/' . $prefix . '_' . bin2hex(random_bytes(4)) . '.jpg';
    if (!seed_download($url, $tmp)) {
        @unlink($tmp);
        echo "  ! download failed: {$prefix}\n";
        return null;
    }
    $dest = $outDir . '/' . $prefix . '_' . time() . '_' . substr(bin2hex(random_bytes(3)), 0, 6);
    $saved = seed_save_image($tmp, $dest, 1100);
    @unlink($tmp);
    if (!$saved) {
        echo "  ! convert failed: {$prefix}\n";
        return null;
    }
    // relative web path
    $rel = 'assets/uploads/' . basename($outDir) . '/' . basename($saved);
    echo "  + {$rel}\n";
    return $rel;
}

function pexels(int $id, int $w = 1200): string
{
    return "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&w={$w}";
}

echo "=== AnyCart catalog seed ===\n";

/* Ensure AUTO_INCREMENT PKs (prevents id=0 inserts) */
foreach (['categories', 'subcategories', 'suppliers', 'products'] as $table) {
    try {
        $pdo->exec("ALTER TABLE {$table} ADD PRIMARY KEY (id)");
    } catch (Throwable $e) {
    }
    try {
        $pdo->exec("ALTER TABLE {$table} MODIFY id INT NOT NULL AUTO_INCREMENT");
    } catch (Throwable $e) {
    }
}

/* ------------------------------------------------------------------ */
/* 1) Clear existing products & partners                              */
/* ------------------------------------------------------------------ */
echo "Clearing products & partners...\n";
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');
foreach ([
    'product_variations',
    'product_variation_options',
    'mega_deals',
    'restock_notifications',
    'reviews',
    'cart',
    'wishlist',
] as $table) {
    try {
        $pdo->exec("DELETE FROM {$table}");
    } catch (Throwable $e) {
        // ignore missing tables
    }
}
$pdo->exec('DELETE FROM products');
try {
    $pdo->exec('DELETE FROM supplier_settlements');
    $pdo->exec('DELETE FROM supplier_adjustments');
} catch (Throwable $e) {
}
$pdo->exec('DELETE FROM suppliers');
$pdo->exec('SET FOREIGN_KEY_CHECKS=1');
echo "Cleared.\n";

/* ------------------------------------------------------------------ */
/* 2) Categories + images                                             */
/* ------------------------------------------------------------------ */
$categories = [
    ['name' => 'Groceries', 'slug' => 'groceries', 'desc' => 'Rice, oils, pantry staples and daily essentials', 'sort' => 1, 'img' => 264636],
    ['name' => 'Vegetables', 'slug' => 'vegetables', 'desc' => 'Fresh leafy greens and everyday vegetables', 'sort' => 2, 'img' => 1435904],
    ['name' => 'Fruits', 'slug' => 'fruits', 'desc' => 'Seasonal and everyday fresh fruit', 'sort' => 3, 'img' => 1132047],
    ['name' => 'Meat & Fish', 'slug' => 'meat-fish', 'desc' => 'Fresh meat, chicken and seafood', 'sort' => 4, 'img' => 128408],
    ['name' => 'Spices', 'slug' => 'spices', 'desc' => 'Ceylon spices, powders and blends', 'sort' => 5, 'img' => 2802527],
    ['name' => 'Bakery', 'slug' => 'bakery', 'desc' => 'Bread, buns, cakes and bakery fresh items', 'sort' => 6, 'img' => 1775043],
];

echo "Updating categories...\n";
$catIds = [];
$updCat = $pdo->prepare('UPDATE categories SET name=:n, description=:d, image=:i, sort_order=:s, status="active" WHERE slug=:slug');
$insCat = $pdo->prepare('INSERT INTO categories (name, slug, description, image, sort_order, status) VALUES (:n,:slug,:d,:i,:s,"active")');
$findCat = $pdo->prepare('SELECT id FROM categories WHERE slug=:slug LIMIT 1');

foreach ($categories as $c) {
    $imgPath = seed_fetch_asset(pexels((int)$c['img']), $uploads['categories'], 'cat_' . $c['slug']);
    $findCat->execute([':slug' => $c['slug']]);
    $row = $findCat->fetch(PDO::FETCH_ASSOC);
    $params = [
        ':n' => $c['name'],
        ':slug' => $c['slug'],
        ':d' => $c['desc'],
        ':i' => $imgPath,
        ':s' => $c['sort'],
    ];
    if ($row) {
        $updCat->execute($params);
        $catIds[$c['slug']] = (int)$row['id'];
    } else {
        $insCat->execute($params);
        $catIds[$c['slug']] = (int)$pdo->lastInsertId();
    }
    echo "Category {$c['name']} #{$catIds[$c['slug']]}\n";
}

/* ------------------------------------------------------------------ */
/* 3) Subcategories + images                                          */
/* ------------------------------------------------------------------ */
$subcategories = [
    ['cat' => 'groceries', 'name' => 'Rice & Grains', 'slug' => 'rice-grains', 'img' => 4110256, 'sort' => 1],
    ['cat' => 'groceries', 'name' => 'Cooking Oil', 'slug' => 'cooking-oil', 'img' => 33783, 'sort' => 2],
    ['cat' => 'groceries', 'name' => 'Daily Essentials', 'slug' => 'daily-essentials', 'img' => 37347, 'sort' => 3],
    ['cat' => 'vegetables', 'name' => 'Leafy Greens', 'slug' => 'leafy-greens', 'img' => 1656663, 'sort' => 1],
    ['cat' => 'vegetables', 'name' => 'Root Vegetables', 'slug' => 'root-vegetables', 'img' => 2286776, 'sort' => 2],
    ['cat' => 'fruits', 'name' => 'Fresh Fruit', 'slug' => 'fresh-fruit', 'img' => 1132047, 'sort' => 1],
    ['cat' => 'fruits', 'name' => 'Seasonal Fruit', 'slug' => 'seasonal-fruit', 'img' => 109274, 'sort' => 2],
    ['cat' => 'meat-fish', 'name' => 'Fresh Meat', 'slug' => 'fresh-meat', 'img' => 65175, 'sort' => 1],
    ['cat' => 'meat-fish', 'name' => 'Fresh Fish', 'slug' => 'fresh-fish', 'img' => 128408, 'sort' => 2],
    ['cat' => 'spices', 'name' => 'Whole Spices', 'slug' => 'whole-spices', 'img' => 2802527, 'sort' => 1],
    ['cat' => 'spices', 'name' => 'Spice Powders', 'slug' => 'spice-powders', 'img' => 1340116, 'sort' => 2],
    ['cat' => 'bakery', 'name' => 'Bread & Cakes', 'slug' => 'bread-cakes', 'img' => 1775043, 'sort' => 1],
    ['cat' => 'bakery', 'name' => 'Buns & Pastries', 'slug' => 'buns-pastries', 'img' => 2067396, 'sort' => 2],
];

echo "Updating subcategories...\n";
$subIds = [];
$findSub = $pdo->prepare('SELECT id FROM subcategories WHERE slug=:slug LIMIT 1');
$updSub = $pdo->prepare('UPDATE subcategories SET category_id=:cid, name=:n, description=:d, image=:i, sort_order=:s, status="active" WHERE slug=:slug');
$insSub = $pdo->prepare('INSERT INTO subcategories (category_id, name, slug, description, image, sort_order, status) VALUES (:cid,:n,:slug,:d,:i,:s,"active")');

foreach ($subcategories as $s) {
    $cid = $catIds[$s['cat']] ?? null;
    if (!$cid) {
        continue;
    }
    $imgPath = seed_fetch_asset(pexels((int)$s['img']), $uploads['categories'], 'sub_' . $s['slug']);
    $params = [
        ':cid' => $cid,
        ':n' => $s['name'],
        ':slug' => $s['slug'],
        ':d' => $s['name'] . ' from trusted AnyCart partners',
        ':i' => $imgPath,
        ':s' => $s['sort'],
    ];
    $findSub->execute([':slug' => $s['slug']]);
    $row = $findSub->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $updSub->execute($params);
        $subIds[$s['slug']] = (int)$row['id'];
    } else {
        $insSub->execute($params);
        $subIds[$s['slug']] = (int)$pdo->lastInsertId();
    }
    echo "Subcategory {$s['name']} #{$subIds[$s['slug']]}\n";
}

/* ------------------------------------------------------------------ */
/* 4) Partners                                                        */
/* ------------------------------------------------------------------ */
echo "Creating partners...\n";
$passwordHash = password_hash('Partner@123', PASSWORD_DEFAULT);

$partners = [
    [
        'code' => 'SL-SUP-2001',
        'business' => 'FreshMart Colombo',
        'full' => 'Nimal Perera',
        'email' => 'freshmart@anycart.lk',
        'phone' => '0771002001',
        'address' => '42 Galle Road, Colombo 03',
        'district' => 'Colombo',
        'subdomain' => 'freshmart',
        'hours' => 'Mon–Sun 8:00 AM – 9:00 PM',
        'logo' => 264636,
        'theme' => ['#F1592A', '#D4471B', '#1E1510'],
    ],
    [
        'code' => 'SL-SUP-2002',
        'business' => 'GreenLeaf Organics',
        'full' => 'Sajith Fernando',
        'email' => 'greenleaf@anycart.lk',
        'phone' => '0771002002',
        'address' => '18 Station Road, Nugegoda',
        'district' => 'Colombo',
        'subdomain' => 'greenleaf',
        'hours' => 'Mon–Sat 7:00 AM – 8:00 PM',
        'logo' => 1656663,
        'theme' => ['#2E7D32', '#43A047', '#1B5E20'],
    ],
    [
        'code' => 'SL-SUP-2003',
        'business' => 'OceanCatch Seafood',
        'full' => 'Ruwan Silva',
        'email' => 'oceancatch@anycart.lk',
        'phone' => '0771002003',
        'address' => 'Negombo Fish Market Road, Negombo',
        'district' => 'Gampaha',
        'subdomain' => 'oceancatch',
        'hours' => 'Daily 6:00 AM – 7:00 PM',
        'logo' => 128408,
        'theme' => ['#0277BD', '#0288D1', '#01579B'],
    ],
    [
        'code' => 'SL-SUP-2004',
        'business' => 'SpiceRoute Lanka',
        'full' => 'Chamari Jayasuriya',
        'email' => 'spiceroute@anycart.lk',
        'phone' => '0771002004',
        'address' => 'Kandy Road, Matale',
        'district' => 'Matale',
        'subdomain' => 'spiceroute',
        'hours' => 'Mon–Sat 9:00 AM – 6:00 PM',
        'logo' => 2802527,
        'theme' => ['#C62828', '#E53935', '#4E342E'],
    ],
    [
        'code' => 'SL-SUP-2005',
        'business' => 'BakeHouse Express',
        'full' => 'Dilani Wickramasinghe',
        'email' => 'bakehouse@anycart.lk',
        'phone' => '0771002005',
        'address' => '7 Church Street, Dehiwala',
        'district' => 'Colombo',
        'subdomain' => 'bakehouse',
        'hours' => 'Daily 6:30 AM – 8:30 PM',
        'logo' => 1775043,
        'theme' => ['#EF6C00', '#FB8C00', '#3E2723'],
    ],
];

$insPartner = $pdo->prepare('INSERT INTO suppliers (
    supplier_code, type, full_name, business_name, email, phone, password,
    address, district, logo, header_logo, footer_logo,
    bank_name, bank_branch, bank_account_holder, bank_account_number,
    status, verified_at, subdomain, subdomain_status, opening_hours,
    theme_primary, theme_accent, theme_dark
) VALUES (
    :code, "business", :full, :biz, :email, :phone, :pass,
    :addr, :district, :logo, :logo2, :logo3,
    "Commercial Bank", "Colombo", :holder, :acc,
    "verified", NOW(), :sub, "active", :hours,
    :tp, :ta, :td
)');

$partnerIds = [];
foreach ($partners as $p) {
    $logo = seed_fetch_asset(pexels((int)$p['logo'], 800), $uploads['suppliers'], 'logo_' . $p['subdomain']);
    $insPartner->execute([
        ':code' => $p['code'],
        ':full' => $p['full'],
        ':biz' => $p['business'],
        ':email' => $p['email'],
        ':phone' => $p['phone'],
        ':pass' => $passwordHash,
        ':addr' => $p['address'],
        ':district' => $p['district'],
        ':logo' => $logo,
        ':logo2' => $logo,
        ':logo3' => $logo,
        ':holder' => $p['full'],
        ':acc' => '8' . substr(preg_replace('/\D+/', '', $p['phone']) ?: '771002000', 0, 11),
        ':sub' => $p['subdomain'],
        ':hours' => $p['hours'],
        ':tp' => $p['theme'][0],
        ':ta' => $p['theme'][1],
        ':td' => $p['theme'][2],
    ]);
    $partnerIds[$p['subdomain']] = (int)$pdo->lastInsertId();
    echo "Partner {$p['business']} #{$partnerIds[$p['subdomain']]}\n";
}

/* ------------------------------------------------------------------ */
/* 5) Products                                                        */
/* ------------------------------------------------------------------ */
echo "Creating products...\n";

$insProduct = $pdo->prepare('INSERT INTO products (
    category_id, subcategory_id, supplier_id, name, slug, description, details,
    price, original_price, cost_price, stock, image, images, author,
    status, approval_status, featured, sort_order, verified_supplier_badge
) VALUES (
    :cid, :sid, :sup, :name, :slug, :desc, :details,
    :price, :orig, :cost, :stock, :image, :images, :author,
    "active", "approved", :featured, :sort, :badge
)');

$usedSlugs = [];
$sort = 0;

$addProduct = function (array $p) use ($pdo, $insProduct, $uploads, &$usedSlugs, &$sort, $catIds, $subIds) {
    $sort++;
    $slug = seed_slug($p['name']);
    $base = $slug;
    $n = 1;
    while (isset($usedSlugs[$slug])) {
        $slug = $base . '-' . $n;
        $n++;
    }
    $usedSlugs[$slug] = true;

    $cid = $catIds[$p['cat']] ?? null;
    $subId = isset($p['sub']) ? ($subIds[$p['sub']] ?? null) : null;
    if (!$cid) {
        echo "  skip (no category): {$p['name']}\n";
        return;
    }

    $main = seed_fetch_asset(pexels((int)$p['img']), $uploads['products'], 'prod_' . $slug);
    $gallery = [];
    if ($main) {
        $gallery[] = $main;
    }
    if (!empty($p['img2'])) {
        $g2 = seed_fetch_asset(pexels((int)$p['img2']), $uploads['products'], 'gal_' . $slug);
        if ($g2) {
            $gallery[] = $g2;
        }
    }

    $price = (float)$p['price'];
    $orig = isset($p['orig']) ? (float)$p['orig'] : null;
    $insProduct->execute([
        ':cid' => $cid,
        ':sid' => $subId,
        ':sup' => $p['supplier'] ?? null,
        ':name' => $p['name'],
        ':slug' => $slug,
        ':desc' => $p['desc'],
        ':details' => $p['details'] ?? $p['desc'],
        ':price' => $price,
        ':orig' => $orig,
        ':cost' => round($price * 0.72, 2),
        ':stock' => $p['stock'] ?? 50,
        ':image' => $main,
        ':images' => $gallery ? json_encode($gallery) : null,
        ':author' => $p['author'] ?? 'AnyCart',
        ':featured' => !empty($p['featured']) ? 1 : 0,
        ':sort' => $sort,
        ':badge' => !empty($p['supplier']) ? 1 : 0,
    ]);
    echo "Product {$p['name']} #{$pdo->lastInsertId()}\n";
};

// AnyCart platform products (no supplier)
$anycartProducts = [
    ['name' => 'Keeri Samba Rice 5kg', 'cat' => 'groceries', 'sub' => 'rice-grains', 'price' => 2450, 'orig' => 2690, 'img' => 4110256, 'img2' => 1640777, 'featured' => 1, 'desc' => 'Premium Keeri Samba rice for everyday Sri Lankan meals.', 'stock' => 80],
    ['name' => 'White Nadu Rice 10kg', 'cat' => 'groceries', 'sub' => 'rice-grains', 'price' => 2890, 'orig' => 3150, 'img' => 4110255, 'featured' => 1, 'desc' => 'Family pack white nadu rice, clean and ready to cook.', 'stock' => 60],
    ['name' => 'Coconut Oil 1L Bottle', 'cat' => 'groceries', 'sub' => 'cooking-oil', 'price' => 1250, 'orig' => 1390, 'img' => 33783, 'featured' => 1, 'desc' => 'Pure coconut oil for cooking and traditional recipes.', 'stock' => 100],
    ['name' => 'Sunflower Oil 2L', 'cat' => 'groceries', 'sub' => 'cooking-oil', 'price' => 1680, 'img' => 33783, 'desc' => 'Light sunflower cooking oil for frying and daily use.', 'stock' => 70],
    ['name' => 'AnyCart Daily Essentials Pack', 'cat' => 'groceries', 'sub' => 'daily-essentials', 'price' => 1990, 'orig' => 2290, 'img' => 5632402, 'featured' => 1, 'desc' => 'Handy pack of pantry essentials for your weekly shop.', 'stock' => 40],
    ['name' => 'Fresh Mixed Fruit Box 2kg', 'cat' => 'fruits', 'sub' => 'fresh-fruit', 'price' => 1450, 'orig' => 1650, 'img' => 1132047, 'img2' => 109274, 'featured' => 1, 'desc' => 'Seasonal mixed fruit box curated by AnyCart.', 'stock' => 35],
    ['name' => 'Red Apples 1kg', 'cat' => 'fruits', 'sub' => 'fresh-fruit', 'price' => 980, 'img' => 102104, 'desc' => 'Crisp red apples, perfect for snacking and desserts.', 'stock' => 55],
    ['name' => 'Banana Bunch (~1kg)', 'cat' => 'fruits', 'sub' => 'seasonal-fruit', 'price' => 320, 'img' => 2872755, 'desc' => 'Fresh local bananas, ripe and ready to eat.', 'stock' => 90],
    ['name' => 'AnyCart Ceylon Curry Powder 250g', 'cat' => 'spices', 'sub' => 'spice-powders', 'price' => 450, 'img' => 1340116, 'featured' => 1, 'desc' => 'House-blended Ceylon curry powder for home cooking.', 'stock' => 120],
    ['name' => 'Soft White Bread Loaf', 'cat' => 'bakery', 'sub' => 'bread-cakes', 'price' => 220, 'img' => 1775043, 'desc' => 'Fresh soft white bread for breakfast and sandwiches.', 'stock' => 75],
];

foreach ($anycartProducts as $p) {
    $p['supplier'] = null;
    $p['author'] = 'AnyCart';
    $addProduct($p);
}

// Partner products
$partnerProducts = [
    // FreshMart
    ['supplier' => $partnerIds['freshmart'], 'author' => 'FreshMart Colombo', 'name' => 'FreshMart Basmati Rice 1kg', 'cat' => 'groceries', 'sub' => 'rice-grains', 'price' => 780, 'img' => 4110256, 'desc' => 'Aromatic basmati rice from FreshMart Colombo.', 'stock' => 45],
    ['supplier' => $partnerIds['freshmart'], 'author' => 'FreshMart Colombo', 'name' => 'FreshMart Sugar 1kg', 'cat' => 'groceries', 'sub' => 'daily-essentials', 'price' => 320, 'img' => 37347, 'desc' => 'Fine white sugar for tea and cooking.', 'stock' => 100],
    ['supplier' => $partnerIds['freshmart'], 'author' => 'FreshMart Colombo', 'name' => 'FreshMart Dhal 500g', 'cat' => 'groceries', 'sub' => 'daily-essentials', 'price' => 390, 'img' => 1640777, 'featured' => 1, 'desc' => 'Clean red dhal, ready for polos and dals.', 'stock' => 80],
    ['supplier' => $partnerIds['freshmart'], 'author' => 'FreshMart Colombo', 'name' => 'FreshMart Instant Noodles Pack', 'cat' => 'groceries', 'sub' => 'daily-essentials', 'price' => 560, 'img' => 1907227, 'desc' => 'Family pack of instant noodles.', 'stock' => 60],

    // GreenLeaf
    ['supplier' => $partnerIds['greenleaf'], 'author' => 'GreenLeaf Organics', 'name' => 'Organic Gotukola Bunch', 'cat' => 'vegetables', 'sub' => 'leafy-greens', 'price' => 120, 'img' => 1656663, 'featured' => 1, 'desc' => 'Fresh organic gotukola from GreenLeaf.', 'stock' => 40],
    ['supplier' => $partnerIds['greenleaf'], 'author' => 'GreenLeaf Organics', 'name' => 'Fresh Mukunuwenna Pack', 'cat' => 'vegetables', 'sub' => 'leafy-greens', 'price' => 100, 'img' => 1656666, 'desc' => 'Local leafy greens, harvested daily.', 'stock' => 50],
    ['supplier' => $partnerIds['greenleaf'], 'author' => 'GreenLeaf Organics', 'name' => 'Carrot 1kg', 'cat' => 'vegetables', 'sub' => 'root-vegetables', 'price' => 380, 'img' => 143133, 'featured' => 1, 'desc' => 'Crisp fresh carrots for salads and curries.', 'stock' => 70],
    ['supplier' => $partnerIds['greenleaf'], 'author' => 'GreenLeaf Organics', 'name' => 'Potato 1kg', 'cat' => 'vegetables', 'sub' => 'root-vegetables', 'price' => 290, 'img' => 144248, 'desc' => 'Farm-fresh potatoes for everyday cooking.', 'stock' => 85],

    // OceanCatch
    ['supplier' => $partnerIds['oceancatch'], 'author' => 'OceanCatch Seafood', 'name' => 'Fresh Tuna Steaks 500g', 'cat' => 'meat-fish', 'sub' => 'fresh-fish', 'price' => 1850, 'orig' => 2100, 'img' => 128408, 'featured' => 1, 'desc' => 'Fresh tuna steaks cleaned and packed by OceanCatch.', 'stock' => 25],
    ['supplier' => $partnerIds['oceancatch'], 'author' => 'OceanCatch Seafood', 'name' => 'Prawns 500g', 'cat' => 'meat-fish', 'sub' => 'fresh-fish', 'price' => 2200, 'img' => 725991, 'desc' => 'Fresh prawns, ideal for curries and fries.', 'stock' => 20],
    ['supplier' => $partnerIds['oceancatch'], 'author' => 'OceanCatch Seafood', 'name' => 'Chicken Thighs 1kg', 'cat' => 'meat-fish', 'sub' => 'fresh-meat', 'price' => 1450, 'img' => 65175, 'featured' => 1, 'desc' => 'Fresh chicken thighs, cleaned and chilled.', 'stock' => 40],
    ['supplier' => $partnerIds['oceancatch'], 'author' => 'OceanCatch Seafood', 'name' => 'Mutton Cubes 500g', 'cat' => 'meat-fish', 'sub' => 'fresh-meat', 'price' => 2650, 'img' => 618775, 'desc' => 'Fresh mutton cubes for traditional curries.', 'stock' => 18],

    // SpiceRoute
    ['supplier' => $partnerIds['spiceroute'], 'author' => 'SpiceRoute Lanka', 'name' => 'Ceylon Cinnamon Quills 100g', 'cat' => 'spices', 'sub' => 'whole-spices', 'price' => 890, 'orig' => 990, 'img' => 2802527, 'featured' => 1, 'desc' => 'True Ceylon cinnamon quills from Matale.', 'stock' => 60],
    ['supplier' => $partnerIds['spiceroute'], 'author' => 'SpiceRoute Lanka', 'name' => 'Black Pepper Whole 100g', 'cat' => 'spices', 'sub' => 'whole-spices', 'price' => 520, 'img' => 41957, 'desc' => 'Aromatic whole black peppercorns.', 'stock' => 70],
    ['supplier' => $partnerIds['spiceroute'], 'author' => 'SpiceRoute Lanka', 'name' => 'Chili Powder 250g', 'cat' => 'spices', 'sub' => 'spice-powders', 'price' => 380, 'img' => 1340116, 'desc' => 'Hot chili powder for Sri Lankan cooking.', 'stock' => 90],
    ['supplier' => $partnerIds['spiceroute'], 'author' => 'SpiceRoute Lanka', 'name' => 'Turmeric Powder 200g', 'cat' => 'spices', 'sub' => 'spice-powders', 'price' => 340, 'img' => 41956, 'featured' => 1, 'desc' => 'Bright turmeric powder, finely milled.', 'stock' => 95],

    // BakeHouse
    ['supplier' => $partnerIds['bakehouse'], 'author' => 'BakeHouse Express', 'name' => 'Butter Cake Slice Box', 'cat' => 'bakery', 'sub' => 'bread-cakes', 'price' => 650, 'img' => 291528, 'featured' => 1, 'desc' => 'Soft butter cake slices from BakeHouse Express.', 'stock' => 30],
    ['supplier' => $partnerIds['bakehouse'], 'author' => 'BakeHouse Express', 'name' => 'Chocolate Muffins (4pcs)', 'cat' => 'bakery', 'sub' => 'buns-pastries', 'price' => 480, 'img' => 2067396, 'desc' => 'Fresh chocolate muffins, pack of four.', 'stock' => 35],
    ['supplier' => $partnerIds['bakehouse'], 'author' => 'BakeHouse Express', 'name' => 'Fish Buns (6pcs)', 'cat' => 'bakery', 'sub' => 'buns-pastries', 'price' => 540, 'img' => 209206, 'featured' => 1, 'desc' => 'Classic Sri Lankan fish buns, freshly baked.', 'stock' => 40],
    ['supplier' => $partnerIds['bakehouse'], 'author' => 'BakeHouse Express', 'name' => 'Sandwich Loaf Wholemeal', 'cat' => 'bakery', 'sub' => 'bread-cakes', 'price' => 280, 'img' => 1775043, 'desc' => 'Wholemeal sandwich loaf for healthy breakfasts.', 'stock' => 50],
];

foreach ($partnerProducts as $p) {
    $addProduct($p);
}

/* cleanup tmp */
foreach (glob($uploads['tmp'] . '/*') ?: [] as $f) {
    @unlink($f);
}
@rmdir($uploads['tmp']);

$counts = [
    'categories' => (int)$pdo->query('SELECT COUNT(*) FROM categories')->fetchColumn(),
    'subcategories' => (int)$pdo->query('SELECT COUNT(*) FROM subcategories')->fetchColumn(),
    'suppliers' => (int)$pdo->query('SELECT COUNT(*) FROM suppliers')->fetchColumn(),
    'products' => (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn(),
    'products_with_image' => (int)$pdo->query("SELECT COUNT(*) FROM products WHERE image IS NOT NULL AND image <> ''")->fetchColumn(),
    'cats_with_image' => (int)$pdo->query("SELECT COUNT(*) FROM categories WHERE image IS NOT NULL AND image <> ''")->fetchColumn(),
    'subs_with_image' => (int)$pdo->query("SELECT COUNT(*) FROM subcategories WHERE image IS NOT NULL AND image <> ''")->fetchColumn(),
];

echo "\n=== Done ===\n";
foreach ($counts as $k => $v) {
    echo "{$k}: {$v}\n";
}
echo "Partner login password for all seeded partners: Partner@123\n";
