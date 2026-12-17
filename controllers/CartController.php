<?php
/**
 * Cart Controller
 * Handles add, update, remove, clear cart actions for both Registered Customers and Guests.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/CartDAL.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/ProductVariationDAL.php';

$isLoggedIn = anycart_is_customer_logged_in();
$cartDAL = new CartDAL();
$productDAL = new ProductDAL();
$variationDAL = new ProductVariationDAL();
$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
$action = $_POST['action'] ?? $_GET['action'] ?? '';

function cartRedirectWithError(string $message, string $redirect): void
{
    $_SESSION['cart_error'] = $message;
    header('Location: ' . $redirect);
    exit;
}

function validateCartItem(int $productId, int $variationId, int $quantity): array
{
    global $productDAL, $variationDAL;

    $product = $productDAL->getById($productId);
    if (!$product || ($product['status'] ?? '') !== 'active') {
        throw new Exception(t('unavailable'));
    }

    // Check if partner shop/restaurant is closed
    if (!empty($product['supplier_id'])) {
        $db = Database::getInstance();
        if ($db) {
            $sStmt = $db->prepare("SELECT business_name, is_temporarily_closed, opening_time, closing_time FROM suppliers WHERE id = :id LIMIT 1");
            $sStmt->execute([':id' => (int)$product['supplier_id']]);
            $sup = $sStmt->fetch(PDO::FETCH_ASSOC);
            if ($sup && function_exists('anycart_is_partner_open') && !anycart_is_partner_open($sup)) {
                throw new Exception(t('shop_closed_notice'));
            }
        }
    }

    $hasVariations = !empty($product['has_variations']);
    if ($hasVariations && $variationId <= 0) {
        throw new Exception('Please select all product options before adding to cart.');
    }
    if (!$hasVariations && $variationId > 0) {
        $variationId = 0;
    }

    $stock = (int)$product['stock'];
    if ($variationId > 0) {
        $variation = $variationDAL->getVariationById($variationId);
        if (!$variation || (int)$variation['product_id'] !== $productId || $variation['status'] !== 'active') {
            throw new Exception('Selected product variation is not available.');
        }
        $stock = (int)$variation['stock'];
    }

    if ($stock <= 0) {
        throw new Exception(t('out_of_stock'));
    }
    if ($quantity > $stock) {
        throw new Exception('Only ' . $stock . ' item(s) available in stock.');
    }

    return ['product' => $product, 'variation_id' => $variationId];
}

function buildCartAjaxSummary(bool $isLoggedIn, int $userId, CartDAL $cartDAL): array
{
    $cartItems = $isLoggedIn ? $cartDAL->getByUser($userId) : anycart_guest_cart_items();
    $subtotal = 0.0;
    $cartCount = 0;
    foreach ($cartItems as $item) {
        $subtotal += (float)$item['price'] * (int)$item['quantity'];
        $cartCount += (int)$item['quantity'];
    }

    $discount = 0.0;
    if ($isLoggedIn) {
        $appliedCode = $_SESSION['applied_coupon'] ?? '';
        if (!empty($appliedCode)) {
            require_once __DIR__ . '/../dal/CouponDAL.php';
            try {
                $couponDAL = new CouponDAL();
                $result = $couponDAL->validateCoupon($appliedCode, $subtotal);
                if ($result['valid']) {
                    $discount = (float)$result['discount'];
                }
            } catch (Exception $e) {}
        }
    }

    $breakdown = anycart_calculate_delivery_breakdown($cartItems, null, !$isLoggedIn, $subtotal);
    $deliveryFee = (float)$breakdown['delivery_fee'];
    $additionalCharges = (float)$breakdown['additional_charges'];
    $total = max(0, $subtotal - $discount + $deliveryFee + $additionalCharges);

    return [
        'success' => true,
        'subtotal' => $subtotal,
        'discount' => $discount,
        'delivery_fee' => $deliveryFee,
        'additional_charges' => $additionalCharges,
        'total' => $total,
        'count' => $cartCount,
    ];
}

switch ($action) {
    case 'add':
        $productId = (int)($_POST['product_id'] ?? 0);
        $variationId = (int)($_POST['variation_id'] ?? 0);
        $quantity = max(1, (int)($_POST['quantity'] ?? 1));
        $redirect = $_POST['redirect_url'] ?? BASE_URL . 'cart.php';

        if ($productId <= 0) {
            cartRedirectWithError('Invalid product.', $redirect);
        }

        try {
            $validated = validateCartItem($productId, $variationId, $quantity);
            if ($isLoggedIn) {
                $cartDAL->addItem($userId, $productId, $quantity, $validated['variation_id']);
            } else {
                anycart_guest_cart_add($productId, $quantity, $validated['variation_id']);
            }
            if (isset($_SESSION['checkout_selected_items']) && is_array($_SESSION['checkout_selected_items'])) {
                $addedKey = $productId . '_' . (int)$validated['variation_id'];
                if (!in_array($addedKey, $_SESSION['checkout_selected_items'], true)) {
                    $_SESSION['checkout_selected_items'][] = $addedKey;
                }
            }
        } catch (Exception $e) {
            if (!empty($_POST['ajax'])) {
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                exit;
            }
            cartRedirectWithError($e->getMessage(), $redirect);
        }

        if (!empty($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(buildCartAjaxSummary($isLoggedIn, $userId, $cartDAL));
            exit;
        }
        $_SESSION['cart_success'] = t('added_to_cart');
        header('Location: ' . $redirect);
        exit;

    case 'update':
        $productId = (int)($_POST['product_id'] ?? 0);
        $variationId = (int)($_POST['variation_id'] ?? 0);
        $quantity = (int)($_POST['quantity'] ?? 0);

        if ($productId > 0 && $quantity > 0) {
            try {
                $validated = validateCartItem($productId, $variationId, $quantity);
                if ($isLoggedIn) {
                    $cartDAL->updateQuantity($userId, $productId, $quantity, $validated['variation_id']);
                } else {
                    anycart_guest_cart_update($productId, $quantity, $validated['variation_id']);
                }
            } catch (Exception $e) {
                if (isset($_POST['ajax'])) {
                    header('Content-Type: application/json');
                    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
                    exit;
                }
                cartRedirectWithError($e->getMessage(), BASE_URL . 'cart.php');
            }
        } elseif ($productId > 0 && $quantity <= 0) {
            if ($isLoggedIn) {
                $cartDAL->removeItem($userId, $productId, $variationId);
            } else {
                anycart_guest_cart_remove($productId, $variationId);
            }
        }

        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(buildCartAjaxSummary($isLoggedIn, $userId, $cartDAL));
            exit;
        }
        header('Location: ' . BASE_URL . 'cart.php');
        exit;

    case 'remove':
        $productId = (int)($_POST['product_id'] ?? 0);
        $variationId = (int)($_POST['variation_id'] ?? 0);
        if ($productId > 0) {
            if ($isLoggedIn) {
                $cartDAL->removeItem($userId, $productId, $variationId);
            } else {
                anycart_guest_cart_remove($productId, $variationId);
            }
            if (isset($_SESSION['checkout_selected_items']) && is_array($_SESSION['checkout_selected_items'])) {
                $removedKey = $productId . '_' . $variationId;
                $_SESSION['checkout_selected_items'] = array_values(array_filter(
                    $_SESSION['checkout_selected_items'],
                    fn($k) => $k !== $removedKey
                ));
            }
        }
        if (isset($_POST['ajax'])) {
            header('Content-Type: application/json');
            echo json_encode(buildCartAjaxSummary($isLoggedIn, $userId, $cartDAL));
            exit;
        }
        header('Location: ' . BASE_URL . 'cart.php');
        exit;

    case 'sync_selection':
        $rawItems = $_POST['selected_items'] ?? [];
        $selectedKeys = [];
        if (is_array($rawItems)) {
            foreach ($rawItems as $rawKey) {
                $rawKey = trim((string)$rawKey);
                if (preg_match('/^\d+_\d+$/', $rawKey)) {
                    $selectedKeys[] = $rawKey;
                }
            }
        }
        $_SESSION['checkout_selected_items'] = array_values(array_unique($selectedKeys));
        header('Content-Type: application/json');
        echo json_encode(['success' => true, 'count' => count($_SESSION['checkout_selected_items'])]);
        exit;

    case 'clear':
        if ($isLoggedIn) {
            $cartDAL->clearCart($userId);
        } else {
            anycart_guest_cart_clear();
        }
        unset($_SESSION['checkout_selected_items']);
        header('Location: ' . BASE_URL . 'cart.php');
        exit;

    default:
        header('Location: ' . BASE_URL . 'cart.php');
        exit;
}
