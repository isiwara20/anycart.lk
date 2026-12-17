<?php
/**
 * Guest Cart Helper
 * Allows guests to add, update, remove, and checkout without logging in.
 * Promotional discounts (mega_deals) are NEVER applied to guest carts.
 */

require_once __DIR__ . '/../config/database.php';

function anycart_is_customer_logged_in(): bool
{
    return isset($_SESSION['logged_in'])
        && $_SESSION['logged_in'] === true
        && empty($_SESSION['is_admin'])
        && !empty($_SESSION['user_id']);
}

function anycart_enable_guest_mode(): void
{
    $_SESSION['guest_mode'] = true;
}

function anycart_guest_cart_add(int $productId, int $quantity = 1, int $variationId = 0): void
{
    anycart_enable_guest_mode();
    if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = [];
    }
    $key = $productId . ':' . max(0, $variationId);
    $current = (int)($_SESSION['guest_cart'][$key]['quantity'] ?? 0);
    $_SESSION['guest_cart'][$key] = [
        'product_id' => $productId,
        'variation_id' => max(0, $variationId),
        'quantity' => $current + max(1, $quantity),
    ];
}

function anycart_guest_cart_update(int $productId, int $quantity, int $variationId = 0): void
{
    if (!isset($_SESSION['guest_cart']) || !is_array($_SESSION['guest_cart'])) {
        $_SESSION['guest_cart'] = [];
    }
    $key = $productId . ':' . max(0, $variationId);
    if ($quantity <= 0) {
        unset($_SESSION['guest_cart'][$key]);
        return;
    }
    $_SESSION['guest_cart'][$key] = [
        'product_id' => $productId,
        'variation_id' => max(0, $variationId),
        'quantity' => $quantity,
    ];
}

function anycart_guest_cart_remove(int $productId, int $variationId = 0): void
{
    $key = $productId . ':' . max(0, $variationId);
    unset($_SESSION['guest_cart'][$key]);
}

function anycart_guest_cart_clear(): void
{
    $_SESSION['guest_cart'] = [];
}

function anycart_guest_cart_count(): int
{
    $total = 0;
    foreach (($_SESSION['guest_cart'] ?? []) as $entry) {
        $total += max(0, (int)($entry['quantity'] ?? 0));
    }
    return $total;
}

function anycart_resolve_guest_regular_price(float $sellingPrice, ?float $originalPrice): float
{
    if ($originalPrice !== null && $originalPrice > $sellingPrice && $originalPrice > 0) {
        return $originalPrice;
    }
    return $sellingPrice;
}

/**
 * Hydrate guest cart items from DB using regular selling prices (never promo prices).
 */
function anycart_guest_cart_items(): array
{
    $raw = $_SESSION['guest_cart'] ?? [];
    if (empty($raw) || !is_array($raw)) {
        return [];
    }

    $db = Database::getInstance();
    if (!$db) {
        return [];
    }

    $items = [];
    $stmt = $db->prepare("
        SELECT p.id AS product_id, p.name, p.slug, p.image, p.author, p.price AS selling_price,
               p.original_price, p.stock AS product_stock, p.has_variations, p.weight_kg,
               p.category_charge_type, c.name AS category_name,
               md.original_price AS deal_original_price,
               pv.price AS var_price, pv.stock AS var_stock, pv.options_label AS variation_label, pv.sku AS variation_sku
        FROM products p
        LEFT JOIN categories c ON c.id = p.category_id
        LEFT JOIN mega_deals md ON md.product_id = p.id AND md.status = 'active'
            AND (md.start_date IS NULL OR md.start_date <= CURDATE())
            AND (md.end_date IS NULL OR md.end_date >= CURDATE())
        LEFT JOIN product_variations pv ON pv.id = :vid AND :vid2 > 0
        WHERE p.id = :pid AND p.status = 'active'
        LIMIT 1
    ");

    foreach ($raw as $key => $entry) {
        $pid = (int)($entry['product_id'] ?? 0);
        $vid = max(0, (int)($entry['variation_id'] ?? 0));
        $qty = max(1, (int)($entry['quantity'] ?? 1));
        if ($pid <= 0) {
            continue;
        }
        $stmt->execute([':pid' => $pid, ':vid' => $vid, ':vid2' => $vid]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            continue;
        }
        $baseOrig = $row['deal_original_price'] !== null ? (float)$row['deal_original_price'] : ($row['original_price'] !== null ? (float)$row['original_price'] : null);
        $regularProdPrice = anycart_resolve_guest_regular_price((float)$row['selling_price'], $baseOrig);
        $price = ($vid > 0 && $row['var_price'] !== null) ? (float)$row['var_price'] : $regularProdPrice;
        $stock = ($vid > 0 && $row['var_stock'] !== null) ? (int)$row['var_stock'] : (int)$row['product_stock'];
        $items[] = [
            'product_id' => $pid,
            'variation_id' => $vid,
            'quantity' => $qty,
            'name' => $row['name'],
            'slug' => $row['slug'],
            'image' => $row['image'],
            'author' => $row['author'],
            'price' => $price,
            'original_price' => $regularProdPrice,
            'stock' => $stock,
            'has_variations' => $row['has_variations'],
            'variation_label' => $row['variation_label'] ?? null,
            'variation_sku' => $row['variation_sku'] ?? null,
            'weight_kg' => (float)($row['weight_kg'] ?? 0.5),
            'category_charge_type' => $row['category_charge_type'] ?? 'none',
            'category_name' => $row['category_name'] ?? '',
        ];
    }
    return $items;
}
