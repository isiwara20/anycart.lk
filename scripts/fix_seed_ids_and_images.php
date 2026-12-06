<?php
/**
 * Fix id=0 suppliers/subcategories after seed, re-link products, fill missing images.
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

function fix_download(string $url, string $dest): bool
{
    $ctx = stream_context_create([
        'http' => ['timeout' => 60, 'header' => "User-Agent: AnyCartSeed/1.0\r\n"],
        'ssl' => ['verify_peer' => false, 'verify_peer_name' => false],
    ]);
    $data = @file_get_contents($url, false, $ctx);
    if ($data === false || strlen($data) < 1000) {
        return false;
    }
    return file_put_contents($dest, $data) !== false;
}

function fix_save_webp(string $src, string $destBase): ?string
{
    $info = @getimagesize($src);
    if (!$info) {
        return null;
    }
    $img = match ($info['mime'] ?? '') {
        'image/jpeg' => @imagecreatefromjpeg($src),
        'image/png' => @imagecreatefrompng($src),
        'image/webp' => @imagecreatefromwebp($src),
        default => null,
    };
    if (!$img) {
        return null;
    }
    $w = imagesx($img);
    $h = imagesy($img);
    $max = 1100;
    if ($w > $max || $h > $max) {
        $ratio = min($max / $w, $max / $h);
        $nw = (int) round($w * $ratio);
        $nh = (int) round($h * $ratio);
        $dst = imagecreatetruecolor($nw, $nh);
        imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
        imagedestroy($img);
        $img = $dst;
    }
    $webp = $destBase . '.webp';
    imagewebp($img, $webp, 80);
    imagedestroy($img);
    return $webp;
}

function pexels(int $id, int $w = 1200): string
{
    return "https://images.pexels.com/photos/{$id}/pexels-photo-{$id}.jpeg?auto=compress&cs=tinysrgb&w={$w}";
}

echo "Fixing suppliers IDs...\n";
$pdo->exec('SET FOREIGN_KEY_CHECKS=0');

// Assign unique supplier IDs by subdomain
$supMap = [
    'freshmart' => 1,
    'greenleaf' => 2,
    'oceancatch' => 3,
    'spiceroute' => 4,
    'bakehouse' => 5,
];
$updSup = $pdo->prepare('UPDATE suppliers SET id = :id WHERE subdomain = :sub');
foreach ($supMap as $sub => $id) {
    $updSup->execute([':id' => $id, ':sub' => $sub]);
    echo "supplier {$sub} -> {$id}\n";
}

// Ensure PK + AI on suppliers
try {
    $pdo->exec('ALTER TABLE suppliers ADD PRIMARY KEY (id)');
} catch (Throwable $e) {
    echo "suppliers PK note: " . $e->getMessage() . "\n";
}
try {
    $pdo->exec('ALTER TABLE suppliers MODIFY id INT NOT NULL AUTO_INCREMENT');
} catch (Throwable $e) {
    echo "suppliers AI note: " . $e->getMessage() . "\n";
}
$pdo->exec('ALTER TABLE suppliers AUTO_INCREMENT = 6');

echo "Fixing subcategory IDs...\n";
$subMap = [
    'rice-grains' => 1,
    'cooking-oil' => 2,
    'daily-essentials' => 3,
    'leafy-greens' => 4,
    'root-vegetables' => 5,
    'fresh-fruit' => 6,
    'seasonal-fruit' => 7,
    'fresh-meat' => 8,
    'fresh-fish' => 9,
    'whole-spices' => 10,
    'spice-powders' => 11,
    'bread-cakes' => 12,
    'buns-pastries' => 13,
];

// First, move zero-id rows to temporary high IDs to avoid collisions, then to final
$tmp = 9000;
$allSubs = $pdo->query('SELECT slug, id FROM subcategories')->fetchAll(PDO::FETCH_ASSOC);
$bySlug = [];
foreach ($allSubs as $row) {
    $bySlug[$row['slug']] = (int)$row['id'];
}

$updSubId = $pdo->prepare('UPDATE subcategories SET id = :nid WHERE slug = :slug');
foreach ($subMap as $slug => $finalId) {
    if (!isset($bySlug[$slug])) {
        continue;
    }
    $tmpId = $tmp++;
    $updSubId->execute([':nid' => $tmpId, ':slug' => $slug]);
}
foreach ($subMap as $slug => $finalId) {
    if (!isset($bySlug[$slug])) {
        continue;
    }
    $updSubId->execute([':nid' => $finalId, ':slug' => $slug]);
    echo "sub {$slug} -> {$finalId}\n";
}

try {
    $pdo->exec('ALTER TABLE subcategories ADD PRIMARY KEY (id)');
} catch (Throwable $e) {
    echo "subcategories PK note: " . $e->getMessage() . "\n";
}
try {
    $pdo->exec('ALTER TABLE subcategories MODIFY id INT NOT NULL AUTO_INCREMENT');
} catch (Throwable $e) {
    echo "subcategories AI note: " . $e->getMessage() . "\n";
}
$pdo->exec('ALTER TABLE subcategories AUTO_INCREMENT = 14');

// Fix categories PK just in case
try {
    $pdo->exec('ALTER TABLE categories ADD PRIMARY KEY (id)');
} catch (Throwable $e) {
}
try {
    $pdo->exec('ALTER TABLE categories MODIFY id INT NOT NULL AUTO_INCREMENT');
} catch (Throwable $e) {
}

echo "Re-linking partner products...\n";
// Map products to partners by name prefix / author keywords
$productLinks = [
    'FreshMart' => 1,
    'Organic Gotukola' => 2,
    'Fresh Mukunuwenna' => 2,
    'Carrot 1kg' => 2,
    'Potato 1kg' => 2,
    'Fresh Tuna' => 3,
    'Prawns' => 3,
    'Chicken Thighs' => 3,
    'Mutton Cubes' => 3,
    'Ceylon Cinnamon' => 4,
    'Black Pepper' => 4,
    'Chili Powder' => 4,
    'Turmeric Powder' => 4,
    'Butter Cake' => 5,
    'Chocolate Muffins' => 5,
    'Fish Buns' => 5,
    'Sandwich Loaf' => 5,
];
$updProdSup = $pdo->prepare('UPDATE products SET supplier_id = :sid, verified_supplier_badge = 1 WHERE name LIKE :name AND (supplier_id IS NULL OR supplier_id = 0)');
foreach ($productLinks as $namePart => $sid) {
    $updProdSup->execute([':sid' => $sid, ':name' => $namePart . '%']);
}

// Fix subcategory links on products by product names
$subLinks = [
    ['like' => '%Rice%', 'sub' => 1],
    ['like' => '%Oil%', 'sub' => 2],
    ['like' => '%Essentials%', 'sub' => 3],
    ['like' => '%Sugar%', 'sub' => 3],
    ['like' => '%Dhal%', 'sub' => 3],
    ['like' => '%Noodles%', 'sub' => 3],
    ['like' => '%Gotukola%', 'sub' => 4],
    ['like' => '%Mukunuwenna%', 'sub' => 4],
    ['like' => '%Carrot%', 'sub' => 5],
    ['like' => '%Potato%', 'sub' => 5],
    ['like' => '%Fruit%', 'sub' => 6],
    ['like' => '%Apple%', 'sub' => 6],
    ['like' => '%Banana%', 'sub' => 7],
    ['like' => '%Chicken%', 'sub' => 8],
    ['like' => '%Mutton%', 'sub' => 8],
    ['like' => '%Tuna%', 'sub' => 9],
    ['like' => '%Prawn%', 'sub' => 9],
    ['like' => '%Cinnamon%', 'sub' => 10],
    ['like' => '%Pepper%', 'sub' => 10],
    ['like' => '%Chili%', 'sub' => 11],
    ['like' => '%Turmeric%', 'sub' => 11],
    ['like' => '%Curry Powder%', 'sub' => 11],
    ['like' => '%Bread%', 'sub' => 12],
    ['like' => '%Cake%', 'sub' => 12],
    ['like' => '%Loaf%', 'sub' => 12],
    ['like' => '%Muffin%', 'sub' => 13],
    ['like' => '%Bun%', 'sub' => 13],
];
$updSubLink = $pdo->prepare('UPDATE products SET subcategory_id = :sub WHERE name LIKE :like');
foreach ($subLinks as $link) {
    $updSubLink->execute([':sub' => $link['sub'], ':like' => $link['like']]);
}

$pdo->exec('SET FOREIGN_KEY_CHECKS=1');

echo "Filling missing images...\n";
$missingImgMap = [
    'Coconut Oil 1L Bottle' => 33783, // may fail - use alternate
    'Sunflower Oil 2L' => 33783,
    'FreshMart Sugar 1kg' => 37347,
    'Potato 1kg' => 144248,
    'Black Pepper Whole 100g' => 41957,
    'Turmeric Powder 200g' => 41956,
];
// Better known-good pexels IDs
$missingImgMap = [
    'Coconut Oil 1L Bottle' => 33783,
    'Sunflower Oil 2L' => 33783,
];

// Use reliable food/grocery IDs
$replacements = [
    'Coconut Oil 1L Bottle' => 7259916, // oil bottle alternative - may fail
];

$alts = [
    'Coconut Oil 1L Bottle' => [4202468, 4198028, 1393382],
    'Sunflower Oil 2L' => [4202468, 4198028, 1393382],
    'FreshMart Sugar 1kg' => [102104, 896923, 1640777],
    'Potato 1kg' => [144248, 2286776, 1435904],
    'Black Pepper Whole 100g' => [2802527, 1340116, 41956],
    'Turmeric Powder 200g' => [1340116, 2802527, 896923],
];

// Also cooking oil + daily essentials subcategories
$subImgFix = [
    'cooking-oil' => [4202468, 1393382, 896923],
    'daily-essentials' => [5632402, 264636, 1640777],
];

$prodDir = $root . '/assets/uploads/products';
$catDir = $root . '/assets/uploads/categories';
$tmpDir = $root . '/assets/uploads/_seed_tmp';
if (!is_dir($tmpDir)) {
    mkdir($tmpDir, 0775, true);
}

$updImg = $pdo->prepare('UPDATE products SET image = :img, images = :imgs WHERE name = :name');
foreach ($alts as $name => $ids) {
    $row = $pdo->prepare('SELECT id, image FROM products WHERE name = :n LIMIT 1');
    $row->execute([':n' => $name]);
    $p = $row->fetch(PDO::FETCH_ASSOC);
    if (!$p) {
        continue;
    }
    if (!empty($p['image'])) {
        continue;
    }
    $savedRel = null;
    foreach ($ids as $pid) {
        $tmp = $tmpDir . '/fix_' . $pid . '.jpg';
        if (!fix_download(pexels((int)$pid), $tmp)) {
            @unlink($tmp);
            continue;
        }
        $base = $prodDir . '/prod_fix_' . (int)$p['id'] . '_' . time();
        $saved = fix_save_webp($tmp, $base);
        @unlink($tmp);
        if ($saved) {
            $savedRel = 'assets/uploads/products/' . basename($saved);
            break;
        }
    }
    if ($savedRel) {
        $updImg->execute([
            ':img' => $savedRel,
            ':imgs' => json_encode([$savedRel]),
            ':name' => $name,
        ]);
        echo "image -> {$name}\n";
    } else {
        echo "image FAIL -> {$name}\n";
    }
}

$updSubImg = $pdo->prepare('UPDATE subcategories SET image = :img WHERE slug = :slug');
foreach ($subImgFix as $slug => $ids) {
    $row = $pdo->prepare('SELECT image FROM subcategories WHERE slug = :s LIMIT 1');
    $row->execute([':s' => $slug]);
    $cur = $row->fetchColumn();
    if ($cur) {
        continue;
    }
    foreach ($ids as $pid) {
        $tmp = $tmpDir . '/subfix_' . $pid . '.jpg';
        if (!fix_download(pexels((int)$pid), $tmp)) {
            @unlink($tmp);
            continue;
        }
        $base = $catDir . '/sub_fix_' . $slug . '_' . time();
        $saved = fix_save_webp($tmp, $base);
        @unlink($tmp);
        if ($saved) {
            $rel = 'assets/uploads/categories/' . basename($saved);
            $updSubImg->execute([':img' => $rel, ':slug' => $slug]);
            echo "sub image -> {$slug}\n";
            break;
        }
    }
}

foreach (glob($tmpDir . '/*') ?: [] as $f) {
    @unlink($f);
}
@rmdir($tmpDir);

echo "\nSummary:\n";
echo "suppliers:\n";
foreach ($pdo->query('SELECT id, business_name, subdomain FROM suppliers ORDER BY id') as $r) {
    echo "  #{$r['id']} {$r['business_name']} ({$r['subdomain']})\n";
}
echo "products by supplier:\n";
foreach ($pdo->query('SELECT COALESCE(supplier_id, "NULL") sid, COUNT(*) c FROM products GROUP BY supplier_id') as $r) {
    echo "  supplier {$r['sid']}: {$r['c']}\n";
}
$withImg = (int)$pdo->query("SELECT COUNT(*) FROM products WHERE image IS NOT NULL AND image <> ''")->fetchColumn();
$total = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
echo "products with images: {$withImg}/{$total}\n";
$subImg = (int)$pdo->query("SELECT COUNT(*) FROM subcategories WHERE image IS NOT NULL AND image <> ''")->fetchColumn();
$subTotal = (int)$pdo->query('SELECT COUNT(*) FROM subcategories')->fetchColumn();
echo "subcategories with images: {$subImg}/{$subTotal}\n";
echo "Done.\n";
