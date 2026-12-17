<?php
$pageTitle = "Your Cart - AnyCart";
require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../dal/CartDAL.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/CouponDAL.php';

$isLoggedIn = anycart_is_customer_logged_in();
$savedSelectionMap = (isset($_SESSION['checkout_selected_items']) && is_array($_SESSION['checkout_selected_items']))
    ? array_flip($_SESSION['checkout_selected_items'])
    : null;
$cartItems = [];
$cartCount = 0;
$subtotal = 0;
$discount = 0;
$couponMessage = '';
$couponError = '';
$appliedCode = $isLoggedIn ? ($_SESSION['applied_coupon'] ?? '') : '';

if ($isLoggedIn) {
    try {
        $cartDAL = new CartDAL();
        $cartItems = $cartDAL->getByUser($_SESSION['user_id']);
        $cartCount = count($cartItems);
        foreach ($cartItems as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
    } catch (Exception $e) {
        $cartItems = [];
    }
} else {
    $cartItems = anycart_guest_cart_items();
    $cartCount = count($cartItems);
    foreach ($cartItems as $item) {
        $subtotal += $item['price'] * $item['quantity'];
    }
}

// Handle coupon apply/remove (registered customers only)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['coupon_action'])) {
    if (!$isLoggedIn) {
        $couponError = t('promo_guest_message');
    } elseif ($_POST['coupon_action'] === 'apply') {
        $code = trim($_POST['promo_code'] ?? '');
        if (!empty($code)) {
            try {
                $couponDAL = new CouponDAL();
                $result = $couponDAL->validateCoupon($code, $subtotal);
                if ($result['valid']) {
                    $_SESSION['applied_coupon'] = strtoupper($code);
                    $appliedCode = strtoupper($code);
                    $couponMessage = $result['message'];
                } else {
                    $couponError = $result['message'];
                }
            } catch (Exception $e) {
                $couponError = 'Error applying coupon.';
            }
        }
    } elseif ($_POST['coupon_action'] === 'remove') {
        unset($_SESSION['applied_coupon']);
        $appliedCode = '';
    }
}

// Calculate discount if coupon is applied (registered customers only)
if ($isLoggedIn && !empty($appliedCode) && $subtotal > 0) {
    try {
        $couponDAL = new CouponDAL();
        $result = $couponDAL->validateCoupon($appliedCode, $subtotal);
        if ($result['valid']) {
            $discount = $result['discount'];
        } else {
            unset($_SESSION['applied_coupon']);
            $appliedCode = '';
        }
    } catch (Exception $e) {}
}

// Delivery fee & additional charges from Deniyaya pricing rules
$deliveryBreakdown = anycart_calculate_delivery_breakdown($cartItems, null, !$isLoggedIn, (float)$subtotal);
$deliveryFee = (float)$deliveryBreakdown['delivery_fee'];
$additionalCharges = (float)$deliveryBreakdown['additional_charges'];
$total = max(0, $subtotal - $discount + $deliveryFee + $additionalCharges);

// Get random products for "You May Also Like"
try {
    $productDAL = new ProductDAL();
    $featuredProducts = $productDAL->getActive();
    shuffle($featuredProducts);
    $featuredProducts = array_slice($featuredProducts, 0, 5);
} catch (Exception $e) {
    $featuredProducts = [];
}
?>

<style>
.cart-section { padding: 30px 0 60px; overflow-x: hidden; max-width: 100vw; background: linear-gradient(180deg, var(--purple-soft, #FFFCFA) 0%, #fff 140px); }
.cart-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 28px; }
.cart-header h1 { font-size: 1.6rem; font-weight: 700; color: var(--purple-dark, var(--cl-gold-hover)); }
.cart-header h1 span { font-weight: 400; color: #888; font-size: 1rem; }
.continue-shopping { font-size: 13px; color: var(--purple-dark, var(--cl-gold-hover)); text-decoration: none; font-weight: 500; display: flex; align-items: center; gap: 6px; }
.continue-shopping:hover { color: var(--purple-primary, var(--cl-gold)); }

.cart-layout { display: grid; grid-template-columns: 1fr 340px; gap: 30px; align-items: start; }

/* Cart Table */
.cart-table-wrap { background: #fff; border: 1px solid #e8dcf8; border-radius: 14px; overflow: hidden; max-height: 700px; overflow-y: auto; box-shadow: 0 4px 20px rgba(0, 65, 168, 0.06); }
.cart-table-wrap::-webkit-scrollbar { width: 5px; }
.cart-table-wrap::-webkit-scrollbar-thumb { background: #d4c4f5; border-radius: 5px; }
.cart-table-wrap::-webkit-scrollbar-thumb:hover { background: var(--purple-primary, var(--cl-gold)); }
.cart-table { width: 100%; border-collapse: collapse; table-layout: fixed; }
.cart-table thead th { background: linear-gradient(135deg, var(--cl-gold-hover), var(--cl-gold)); color: #fff; padding: 14px 18px; font-size: 12px; font-weight: 600; text-align: left; text-transform: uppercase; letter-spacing: 0.5px; position: sticky; top: 0; z-index: 2; }
.cart-table thead th:nth-child(1) { width: 46px; text-align: center; padding: 14px 8px; }
.cart-table thead th:nth-child(2) { width: 38%; }
.cart-table thead th:nth-child(3) { width: 17%; }
.cart-table thead th:nth-child(4) { width: 17%; }
.cart-table thead th:nth-child(5) { width: 16%; }
.cart-table thead th:nth-child(6) { width: 8%; }
.cart-select-cell { text-align: center; padding: 18px 8px !important; }
.cart-checkbox { width: 18px; height: 18px; accent-color: #16a34a; cursor: pointer; vertical-align: middle; }
.cart-table tbody tr.cart-row-unselected { opacity: 0.55; }
.btn-checkout.disabled, .btn-checkout:disabled { opacity: 0.5; cursor: not-allowed; transform: none !important; box-shadow: none !important; }
.cart-table tbody td { padding: 18px; border-bottom: 1px solid #FFF6F2; vertical-align: middle; }
.cart-table tbody tr:last-child td { border-bottom: none; }
.cart-table tbody tr:hover { background: var(--purple-soft, #FFFCFA); }

.cart-product { display: flex; align-items: center; gap: 14px; }
.cart-product-img { width: 70px; height: 70px; border-radius: 10px; object-fit: cover; border: 1px solid #e8dcf8; background: #FFFCFA; }
.cart-product-info h4 { font-size: 13px; font-weight: 600; color: #333; margin-bottom: 3px; line-height: 1.4; }
.cart-product-info h4 a { color: #333; text-decoration: none; }
.cart-product-info h4 a:hover { color: var(--purple-primary, var(--cl-gold)); }
.cart-product-info .cart-author { font-size: 11px; color: #888; }
.cart-product-info .cart-stock { font-size: 11px; color: #16a34a; font-weight: 500; margin-top: 3px; }

.cart-price { font-size: 14px; font-weight: 600; color: var(--purple-dark, var(--cl-gold-hover)); }
.cart-price .old-price { display: block; font-size: 11px; color: #bbb; text-decoration: line-through; font-weight: 400; }
.cart-price .discount-tag { display: inline-block; background: #16a34a; color: #fff; padding: 2px 6px; border-radius: 4px; font-size: 9px; font-weight: 700; margin-top: 3px; }

/* Quantity Controls */
.cart-qty { display: inline-flex; align-items: center; border: 1.5px solid #e8dcf8; border-radius: 8px; overflow: hidden; }
.cart-qty form { display: inline-flex; margin: 0; padding: 0; }
.cart-qty button { width: 32px; height: 32px; border: none; background: var(--purple-soft, #FFFCFA); cursor: pointer; font-size: 14px; font-weight: 600; color: var(--purple-dark, var(--cl-gold-hover)); display: flex; align-items: center; justify-content: center; }
.cart-qty button:hover { background: linear-gradient(135deg, var(--cl-gold-hover), var(--cl-gold)); color: #fff; }
.cart-qty span { width: 36px; text-align: center; font-size: 13px; font-weight: 600; color: var(--purple-dark, var(--cl-gold-hover)); line-height: 32px; }

.cart-total-price { font-size: 14px; font-weight: 700; color: var(--purple-dark, var(--cl-gold-hover)); }
.cart-remove-btn { background: none; border: none; color: #ccc; font-size: 18px; cursor: pointer; transition: color 0.2s; padding: 6px; }
.cart-remove-btn:hover { color: #ef4444; }

.clear-cart-btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; background: #fff; border: 1px solid #e8dcf8; border-radius: 8px; font-size: 12px; font-weight: 500; color: #666; cursor: pointer; margin-top: 16px; font-family: 'Poppins', sans-serif; transition: all 0.2s; text-decoration: none; }
.clear-cart-btn:hover { border-color: #ef4444; color: #ef4444; }

/* Order Summary */
.order-summary { background: #fff; border: 1px solid #e8dcf8; border-radius: 14px; padding: 28px; position: sticky; top: 130px; box-shadow: 0 4px 20px rgba(0, 65, 168, 0.06); }
.order-summary h3 { font-size: 16px; font-weight: 700; color: var(--purple-dark, var(--cl-gold-hover)); margin-bottom: 20px; padding-bottom: 14px; border-bottom: 1px solid #FFF6F2; }
.summary-row { display: flex; justify-content: space-between; align-items: center; padding: 10px 0; font-size: 13px; }
.summary-row span { color: #666; }
.summary-row strong { color: var(--purple-dark, var(--cl-gold-hover)); }
.summary-row.discount strong { color: #16a34a; }
.summary-row.total { border-top: 1.5px solid var(--purple-dark, var(--cl-gold-hover)); margin-top: 10px; padding-top: 14px; }
.summary-row.total span { font-size: 15px; font-weight: 600; color: var(--purple-dark, var(--cl-gold-hover)); }
.summary-row.total strong { font-size: 20px; font-weight: 800; color: var(--purple-dark, var(--cl-gold-hover)); }
.summary-points { font-size: 11px; color: #888; margin-top: 8px; text-align: center; }

.btn-checkout { display: flex; align-items: center; justify-content: center; gap: 10px; width: 100%; padding: 15px; background: linear-gradient(135deg, var(--cl-gold-hover), var(--cl-gold)); color: #fff; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; margin-top: 18px; font-family: 'Poppins', sans-serif; transition: all 0.3s; text-decoration: none; }
.btn-checkout:hover { background: linear-gradient(135deg, var(--cl-gold), var(--cl-gold-hover)); box-shadow: 0 6px 20px rgba(0, 82, 212, 0.25); transform: translateY(-1px); }
.btn-checkout i { background: rgba(255,255,255,0.15); padding: 5px 8px; border-radius: 6px; }

.btn-whatsapp-checkout { display: flex; align-items: center; justify-content: center; gap: 8px; width: 100%; padding: 13px; background: #fff; color: #25d366; border: 1.5px solid #25d366; border-radius: 10px; font-size: 13px; font-weight: 600; cursor: pointer; margin-top: 10px; font-family: 'Poppins', sans-serif; transition: all 0.3s; text-decoration: none; }
.btn-whatsapp-checkout:hover { background: #25d366; color: #fff; }

/* Promo Code */
.promo-section { margin-top: 22px; padding-top: 18px; border-top: 1px solid #FFF6F2; }
.promo-section h4 { font-size: 13px; font-weight: 600; color: var(--purple-dark, var(--cl-gold-hover)); margin-bottom: 10px; }
.promo-input { display: flex; gap: 8px; }
.promo-input input { flex: 1; padding: 10px 14px; border: 1.5px solid #e8dcf8; border-radius: 8px; font-size: 12px; font-family: 'Poppins', sans-serif; outline: none; }
.promo-input input:focus { border-color: var(--purple-primary, var(--cl-gold)); box-shadow: 0 0 0 3px rgba(0, 82, 212, 0.1); }
.promo-input button { padding: 10px 18px; background: var(--purple-lavender, #FFF6F2); color: var(--purple-dark, var(--cl-gold-hover)); border: none; border-radius: 8px; font-size: 12px; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; }
.promo-input button:hover { background: linear-gradient(135deg, var(--cl-gold-hover), var(--cl-gold)); color: #fff; }

/* Trust Badges in Summary */
.checkout-trust { margin-top: 22px; padding-top: 18px; border-top: 1px solid #FFF6F2; }
.checkout-trust-item {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 12px 0;
}
.checkout-trust-item:not(:last-child) {
    border-bottom: 1px solid #f8f4ff;
}
.checkout-trust-item i {
    font-size: 16px;
    color: var(--purple-primary, var(--cl-gold));
    width: 38px;
    height: 38px;
    min-width: 38px;
    border-radius: 10px;
    background: var(--purple-lavender, #FFF6F2);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.checkout-trust-item > div {
    flex: 1;
    min-width: 0;
    line-height: 1.4;
}
.checkout-trust-item div strong {
    display: block;
    font-size: 12px;
    font-weight: 600;
    color: var(--purple-dark, var(--cl-gold-hover));
    margin-bottom: 2px;
}
.checkout-trust-item div span {
    display: block;
    font-size: 11px;
    color: #888;
}

/* Empty Cart */
.empty-cart { text-align: center; padding: 60px 20px; }
.empty-cart i { font-size: 4rem; color: #d4c4f5; margin-bottom: 16px; }
.empty-cart h3 { color: var(--purple-dark, var(--cl-gold-hover)); font-size: 18px; margin-bottom: 8px; }
.empty-cart p { color: #888; font-size: 13px; margin-bottom: 20px; }
.empty-cart a { display: inline-flex; align-items: center; gap: 8px; padding: 12px 24px; background: linear-gradient(135deg, var(--cl-gold-hover), var(--cl-gold)); color: #fff; border-radius: 10px; font-size: 13px; font-weight: 600; text-decoration: none; }
.empty-cart a:hover { background: linear-gradient(135deg, var(--cl-gold), var(--cl-gold-hover)); box-shadow: 0 6px 20px rgba(0, 82, 212, 0.25); }

/* Responsive */
@media (max-width: 992px) { .cart-layout { grid-template-columns: 1fr; } .order-summary { position: static; } .cart-suggestions-grid { grid-template-columns: repeat(3, 1fr); } }
@media (max-width: 768px) {
.cart-section .container { padding: 0 12px; max-width: 100%; }
.cart-section { padding: 20px 0 40px; }
.cart-table-wrap { max-height: none; overflow-y: visible; border: none; border-radius: 0; background: transparent; }
.cart-table { table-layout: auto; }
.cart-table thead { display: none; }
.cart-table, .cart-table tbody { display: block; width: 100%; }
.cart-table tbody tr { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; padding: 14px; margin-bottom: 12px; background: #fff; border: 1px solid #eee; border-radius: 12px; position: relative; }
.cart-table tbody td { display: block; padding: 0; border: none; }
.cart-table tbody td:nth-child(1) { width: auto; padding: 0 !important; }
.cart-table tbody td:nth-child(2) { flex: 1; min-width: calc(100% - 36px); }
.cart-product { gap: 12px; }
.cart-product-img { width: 55px; height: 55px; min-width: 55px; }
.cart-product-info h4 { font-size: 12px; }
.cart-product-info .cart-author { font-size: 10px; }
.cart-table tbody td:nth-child(3) { order: 2; font-size: 13px; }
.cart-table tbody td:nth-child(4) { order: 3; }
.cart-table tbody td:nth-child(5) { order: 4; margin-left: auto; font-size: 13px; font-weight: 700; }
.cart-table tbody td:nth-child(6) { order: 5; position: absolute; top: 12px; right: 12px; }
.cart-qty button { width: 28px; height: 28px; font-size: 12px; }
.cart-qty span { width: 30px; font-size: 12px; line-height: 28px; }
.cart-header { flex-direction: column; align-items: flex-start; gap: 8px; }
.cart-header h1 { font-size: 1.3rem; }
.order-summary { border-radius: 12px; padding: 20px; }
.btn-checkout { font-size: 13px; padding: 13px; }
.btn-whatsapp-checkout { font-size: 12px; padding: 11px; }
.promo-input { flex-direction: column; }
.promo-input input { width: 100%; }
.promo-input button { width: 100%; }
.cart-suggestions { display: none; }
.clear-cart-btn { font-size: 11px; padding: 8px 14px; }
}
@media (max-width: 480px) {
.cart-section .container { padding: 0 8px; }
.cart-product-img { width: 48px; height: 48px; min-width: 48px; }
.cart-product-info h4 { font-size: 11px; }
.cart-price { font-size: 12px; }
.cart-total-price { font-size: 12px; }
.order-summary { padding: 16px; }
.order-summary h3 { font-size: 14px; }
.summary-row { font-size: 12px; }
.summary-row.total strong { font-size: 17px; }
}

/* You May Also Like - Cart Page */
.cart-suggestions { padding: 0 0 60px; }
.cart-suggestions-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 22px; }
.cart-suggestions-header h2 { font-size: 1.3rem; font-weight: 700; color: var(--purple-dark, var(--cl-gold-hover)); }
.cart-view-all { font-size: 13px; font-weight: 600; color: var(--cl-gold); text-decoration: none; display: flex; align-items: center; gap: 5px; }
.cart-view-all:hover { color: var(--cl-gold-hover); }
.cart-suggestions-grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 16px; }
.cart-suggest-card { background: #fff; border: 1px solid #e8dcf8; border-radius: 12px; overflow: hidden; transition: all 0.25s; }
.cart-suggest-card:hover { transform: translateY(-4px); box-shadow: 0 8px 24px rgba(0, 65, 168, 0.1); border-color: #d4c4f5; }
.cart-suggest-link { text-decoration: none; color: inherit; display: block; }
.cart-suggest-img { position: relative; width: 100%; height: 160px; background: #FFFCFA; display: flex; align-items: center; justify-content: center; overflow: hidden; }
.cart-suggest-img img { width: 100%; height: 100%; object-fit: cover; }
.cart-suggest-badge { position: absolute; top: 10px; left: 10px; padding: 3px 8px; border-radius: 4px; font-size: 9px; font-weight: 700; color: #fff; }
.cart-suggest-badge.bestseller { background: linear-gradient(135deg, var(--cl-gold-hover), var(--cl-gold)); }
.cart-suggest-badge.discount { background: #16a34a; }
.cart-suggest-body { padding: 14px; }
.cart-suggest-body h4 { font-size: 12px; font-weight: 600; color: #333; margin-bottom: 6px; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; }
.cart-suggest-stars { color: #f5a623; font-size: 10px; margin-bottom: 8px; }
.cart-suggest-price { display: flex; align-items: baseline; gap: 8px; }
.cart-suggest-price .current { font-size: 14px; font-weight: 700; color: var(--purple-dark, var(--cl-gold-hover)); }
.cart-suggest-price .old { font-size: 11px; color: #bbb; text-decoration: line-through; }
.cart-suggest-action { padding: 0 14px 14px; }
.cart-suggest-btn { display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; padding: 9px; background: #fff; color: var(--purple-primary, var(--cl-gold)); border: 1.5px solid #e8dcf8; border-radius: 8px; font-family: 'Poppins', sans-serif; font-size: 11px; font-weight: 600; cursor: pointer; transition: all 0.2s; }
.cart-suggest-btn:hover { background: linear-gradient(135deg, var(--cl-gold-hover), var(--cl-gold)); color: #fff; border-color: var(--cl-gold); }
</style>

<!-- Breadcrumb -->
<div class="product-page-breadcrumb">
    <div class="container">
        <a href="<?php echo BASE_URL; ?>"><?php echo htmlspecialchars(t('home')); ?></a>
        <span class="separator"><i class="fas fa-chevron-right"></i></span>
        <span><?php echo htmlspecialchars(t('cart')); ?></span>
    </div>
</div>

<section class="cart-section">
    <div class="container">
        <div class="cart-header">
            <h1><?php echo htmlspecialchars(t('your_cart')); ?> <span>(<?php echo $cartCount; ?>)</span></h1>
            <a href="<?php echo BASE_URL; ?>shop.php" class="continue-shopping">
                <i class="fas fa-arrow-left"></i> <?php echo htmlspecialchars(t('continue_shopping')); ?>
            </a>
        </div>

        <?php if (empty($cartItems)): ?>
        <div class="empty-cart">
            <i class="fas fa-shopping-cart"></i>
            <h3><?php echo htmlspecialchars(t('cart_empty')); ?></h3>
            <p><?php echo htmlspecialchars(t('cart_empty_desc')); ?></p>
            <a href="<?php echo BASE_URL; ?>shop.php"><i class="fas fa-store"></i> <?php echo htmlspecialchars(t('browse_products')); ?></a>
        </div>
        <?php else: ?>
        <div class="cart-layout">
            <!-- Cart Items -->
            <div>
                <div class="cart-table-wrap">
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th><input type="checkbox" id="cartSelectAll" class="cart-checkbox" checked title="Select All"></th>
                                <th><?php echo htmlspecialchars(t('product_col')); ?></th>
                                <th><?php echo htmlspecialchars(t('price')); ?></th>
                                <th><?php echo htmlspecialchars(t('quantity')); ?></th>
                                <th><?php echo htmlspecialchars(t('total_col')); ?></th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cartItems as $item):
                                $variationId = (int)($item['variation_id'] ?? 0);
                                $cartLineKey = $item['product_id'] . '_' . $variationId;
                                $isItemSelected = ($savedSelectionMap === null) ? true : isset($savedSelectionMap[$cartLineKey]);
                                $itemTotal = $item['price'] * $item['quantity'];
                                $discount = ($item['original_price'] && $item['original_price'] > $item['price']) 
                                    ? round((($item['original_price'] - $item['price']) / $item['original_price']) * 100) : 0;
                                $itemWeightKg = isset($item['weight_kg']) && is_numeric($item['weight_kg']) ? (float)$item['weight_kg'] : 0.5;
                                $chargeType = strtolower(trim((string)($item['category_charge_type'] ?? '')));
                                $nameLower = strtolower((string)($item['name'] ?? ''));
                                $catLower = strtolower((string)($item['category_name'] ?? ''));
                                if ($chargeType === '' && strpos($nameLower, 'gas') !== false || strpos($catLower, 'gas') !== false) {
                                    $chargeType = 'gas';
                                } elseif ($chargeType === '' && (strpos($nameLower, 'cement') !== false || strpos($catLower, 'cement') !== false)) {
                                    $chargeType = 'cement';
                                }
                            ?>
                            <tr class="cart-item-row<?php echo $isItemSelected ? '' : ' cart-row-unselected'; ?>" data-line-key="<?php echo htmlspecialchars($cartLineKey); ?>" data-price="<?php echo (float)$item['price']; ?>" data-weight-kg="<?php echo $itemWeightKg; ?>" data-charge-type="<?php echo htmlspecialchars($chargeType); ?>">
                                <td class="cart-select-cell">
                                    <input type="checkbox" class="cart-checkbox cart-item-checkbox" value="<?php echo htmlspecialchars($cartLineKey); ?>" <?php echo $isItemSelected ? 'checked' : ''; ?> aria-label="Select <?php echo htmlspecialchars($item['name']); ?>">
                                </td>
                                <td>
                                    <div class="cart-product">
                                        <?php if ($item['image']): ?>
                                        <img src="<?php echo htmlspecialchars(media_image_url($item['image'])); ?>" alt="" class="cart-product-img">
                                        <?php else: ?>
                                        <div class="cart-product-img" style="display:flex; align-items:center; justify-content:center; color:#ccc; font-size:1.5rem;"><i class="fas fa-tshirt"></i></div>
                                        <?php endif; ?>
                                        <div class="cart-product-info">
                                            <h4><a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo htmlspecialchars($item['slug']); ?>"><?php echo htmlspecialchars($item['name']); ?></a></h4>
                                            <?php if (!empty($item['variation_label'])): ?>
                                            <span class="cart-author" style="color:var(--cl-gold); font-weight:600;"><?php echo htmlspecialchars($item['variation_label']); ?></span>
                                            <?php endif; ?>
                                            <span class="cart-author">by <?php echo htmlspecialchars($item['author']); ?></span>
                                            <div class="cart-stock"><i class="fas fa-check-circle"></i> In Stock</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <div class="cart-price" data-price-id="<?php echo $cartLineKey; ?>" data-price="<?php echo $item['price']; ?>">
                                        <?php echo format_price($item['price']); ?>
                                        <?php if ($item['original_price'] && $item['original_price'] > $item['price']): ?>
                                        <span class="old-price"><?php echo format_price($item['original_price']); ?></span>
                                        <span class="discount-tag"><?php echo $discount; ?>% OFF</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="cart-qty">
                                        <button type="button" onclick="updateCartQty(<?php echo $item['product_id']; ?>, <?php echo $variationId; ?>, parseInt(document.getElementById('qty-<?php echo $cartLineKey; ?>').value) - 1)">-</button>
                                        <input type="number" id="qty-<?php echo $cartLineKey; ?>" value="<?php echo $item['quantity']; ?>" min="1" readonly style="width:35px; border:none; text-align:center; font-weight:700; font-size:14px; background:transparent;">
                                        <button type="button" onclick="updateCartQty(<?php echo $item['product_id']; ?>, <?php echo $variationId; ?>, parseInt(document.getElementById('qty-<?php echo $cartLineKey; ?>').value) + 1)">+</button>
                                    </div>
                                </td>
                                <td>
                                    <span class="cart-total-price" data-total-id="<?php echo $cartLineKey; ?>"><?php echo format_price($itemTotal); ?></span>
                                </td>
                                <td>
                                    <form action="<?php echo BASE_URL; ?>controllers/CartController.php" method="POST" style="display:inline;">
                                        <input type="hidden" name="action" value="remove">
                                        <input type="hidden" name="product_id" value="<?php echo $item['product_id']; ?>">
                                        <input type="hidden" name="variation_id" value="<?php echo $variationId; ?>">
                                        <button type="submit" class="cart-remove-btn" title="Remove"><i class="fas fa-trash-alt"></i></button>
                                    </form>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <form action="<?php echo BASE_URL; ?>controllers/CartController.php" method="POST" style="display:inline;">
                    <input type="hidden" name="action" value="clear">
                    <button type="submit" class="clear-cart-btn" onclick="return confirm('<?php echo htmlspecialchars(t('clear_cart'), ENT_QUOTES); ?>?')">
                        <i class="fas fa-trash"></i> <?php echo htmlspecialchars(t('clear_cart')); ?>
                    </button>
                </form>
            </div>

            <!-- Order Summary -->
            <div class="order-summary">
                <h3><?php echo htmlspecialchars(t('order_summary')); ?></h3>
                <div class="summary-row">
                    <span><?php echo htmlspecialchars(t('subtotal')); ?> (<span id="cartSelectedCount"><?php echo $cartCount; ?></span>)</span>
                    <strong class="cart-subtotal-value"><?php echo format_price($subtotal); ?></strong>
                </div>
                <?php if ($discount > 0): ?>
                <div class="summary-row discount">
                    <span><?php echo htmlspecialchars(t('applicable_discounts')); ?></span>
                    <strong>- <?php echo format_price($discount); ?></strong>
                </div>
                <?php endif; ?>
                <?php if ($deliveryFee == 0): ?>
                <div class="summary-row discount">
                    <span><?php echo htmlspecialchars(t('delivery_fee')); ?></span>
                    <strong class="cart-delivery-value"><?php echo htmlspecialchars(t('free')); ?></strong>
                </div>
                <?php else: ?>
                <div class="summary-row">
                    <span><?php echo htmlspecialchars(t('delivery_fee')); ?></span>
                    <strong class="cart-delivery-value"><?php echo format_price($deliveryFee); ?></strong>
                </div>
                <?php endif; ?>
                <?php if ($additionalCharges > 0): ?>
                <div class="summary-row">
                    <span><?php echo htmlspecialchars(t('additional_charges')); ?></span>
                    <strong class="cart-additional-value"><?php echo format_price($additionalCharges); ?></strong>
                </div>
                <?php endif; ?>
                <p style="font-size:11px; color:#64748b; margin:2px 0 10px;"><i class="fas fa-map-marker-alt" style="color:#F1592A;"></i> <?php echo htmlspecialchars(t('delivery_10km_notice')); ?></p>
                <div class="summary-row total">
                    <span><?php echo htmlspecialchars(t('final_total')); ?></span>
                    <strong class="cart-total-value"><?php echo format_price($total); ?></strong>
                </div>

                <form id="proceedCheckoutForm" action="<?php echo BASE_URL; ?>checkout.php" method="POST" data-turbo="false" style="margin:0;">
                    <div id="proceedCheckoutInputs"></div>
                    <button type="submit" class="btn-checkout" id="btnProceedCheckout">
                        <?php echo htmlspecialchars(t('proceed_to_checkout')); ?> <i class="fas fa-arrow-right"></i>
                    </button>
                </form>
                <p id="cartSelectWarning" style="display:none;color:#dc2626;font-size:12px;margin-top:8px;text-align:center;font-weight:500;">Please select at least one item to proceed to checkout.</p>

                <?php if ($isLoggedIn): ?>
                <div class="promo-section">
                    <h4>Have a Promo Code?</h4>
                    <?php if ($couponMessage): ?>
                    <div style="background:#ecfdf5; color:#16a34a; padding:8px 12px; border-radius:6px; font-size:11px; margin-bottom:10px;">
                        <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($couponMessage); ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($couponError): ?>
                    <div style="background:#fef2f2; color:#dc2626; padding:8px 12px; border-radius:6px; font-size:11px; margin-bottom:10px;">
                        <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($couponError); ?>
                    </div>
                    <?php endif; ?>
                    <?php if ($appliedCode): ?>
                    <div style="display:flex; align-items:center; justify-content:space-between; background:var(--purple-lavender, #FFF6F2); padding:10px 14px; border-radius:8px; border:1px solid #e8dcf8;">
                        <span style="font-size:12px; font-weight:600; color:var(--purple-dark, var(--cl-gold-hover));"><i class="fas fa-tag"></i> <?php echo htmlspecialchars($appliedCode); ?></span>
                        <form method="POST" style="display:inline;">
                            <input type="hidden" name="coupon_action" value="remove">
                            <button type="submit" style="background:none; border:none; color:#ef4444; font-size:12px; cursor:pointer; font-weight:500;">Remove</button>
                        </form>
                    </div>
                    <?php else: ?>
                    <form method="POST">
                        <input type="hidden" name="coupon_action" value="apply">
                        <div class="promo-input">
                            <input type="text" name="promo_code" placeholder="Enter promo code" style="text-transform:uppercase;">
                            <button type="submit">Apply</button>
                        </div>
                    </form>
                    <?php endif; ?>
                </div>
                <?php else: ?>
                <div class="promo-section">
                    <p style="font-size:12px;color:#64748b;margin:0;"><i class="fas fa-tag" style="color:#F1592A;"></i> <?php echo htmlspecialchars(t('promo_guest_message')); ?> <a href="<?php echo BASE_URL; ?>login.php?redirect=<?php echo urlencode(BASE_URL . 'cart.php'); ?>" style="color:#F1592A;font-weight:600;"><?php echo htmlspecialchars(t('register_login')); ?></a></p>
                </div>
                <?php endif; ?>

                <div class="checkout-trust">
                    <div class="checkout-trust-item">
                        <i class="fas fa-shield-alt"></i>
                        <div><strong>Secure Payments</strong><span>100% safe & secure</span></div>
                    </div>
                    <div class="checkout-trust-item">
                        <i class="fas fa-headset"></i>
                        <div><strong>Customer Support</strong><span>We're here to help</span></div>
                    </div>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>

<!-- Hidden form for quantity updates -->
<form id="cartUpdateForm" action="<?php echo BASE_URL; ?>controllers/CartController.php" method="POST" style="display:none;">
    <input type="hidden" name="action" value="update" id="cartUpdateAction">
    <input type="hidden" name="product_id" value="" id="cartUpdateProductId">
    <input type="hidden" name="variation_id" value="0" id="cartUpdateVariationId">
    <input type="hidden" name="quantity" value="" id="cartUpdateQuantity">
</form>

<!-- You May Also Like -->
<?php if (!empty($featuredProducts)): ?>
<section class="cart-suggestions">
    <div class="container">
        <div class="cart-suggestions-header">
            <h2>You May Also Like</h2>
            <a href="<?php echo BASE_URL; ?>shop.php" class="cart-view-all">View All <i class="fas fa-arrow-right"></i></a>
        </div>
        <div class="cart-suggestions-grid">
            <?php foreach ($featuredProducts as $fp): 
                $fpDiscount = ($fp['original_price'] && $fp['original_price'] > $fp['price']) ? round((($fp['original_price'] - $fp['price']) / $fp['original_price']) * 100) : 0;
            ?>
            <div class="cart-suggest-card">
                <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo htmlspecialchars($fp['slug']); ?>" class="cart-suggest-link">
                    <div class="cart-suggest-img">
                        <?php if ($fp['image']): ?>
                        <img src="<?php echo htmlspecialchars(media_image_url($fp['image'])); ?>" alt="">
                        <?php else: ?>
                        <i class="fas fa-tshirt" style="font-size:2.5rem; color:#ddd;"></i>
                        <?php endif; ?>
                        <?php if ($fp['featured']): ?>
                        <span class="cart-suggest-badge bestseller">Bestseller</span>
                        <?php elseif ($fpDiscount >= 10): ?>
                        <span class="cart-suggest-badge discount"><?php echo $fpDiscount; ?>% OFF</span>
                        <?php endif; ?>
                    </div>
                    <div class="cart-suggest-body">
                        <h4><?php echo htmlspecialchars($fp['name']); ?></h4>
                        <div class="cart-suggest-stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star-half-alt"></i>
                        </div>
                        <div class="cart-suggest-price">
                            <span class="current"><?php echo format_price($fp['price']); ?></span>
                            <?php if ($fp['original_price'] && $fp['original_price'] > $fp['price']): ?>
                            <span class="old"><?php echo format_price($fp['original_price']); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </a>
                <div class="cart-suggest-action">
                    <form action="<?php echo BASE_URL; ?>controllers/CartController.php" method="POST">
                        <input type="hidden" name="action" value="add">
                        <input type="hidden" name="product_id" value="<?php echo $fp['id']; ?>">
                        <input type="hidden" name="quantity" value="1">
                        <input type="hidden" name="redirect_url" value="<?php echo BASE_URL; ?>cart.php">
                        <button type="submit" class="cart-suggest-btn"><i class="fas fa-shopping-cart"></i> Add to Cart</button>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<script>
var cartDeliveryCfg = <?php echo json_encode(anycart_delivery_config()); ?>;
var cartIsGuest = <?php echo $isLoggedIn ? 'false' : 'true'; ?>;
var cartDiscount = <?php echo (float)$discount; ?>;

function formatCartMoney(amount) {
    if (typeof formatStorePrice === 'function') return formatStorePrice(amount);
    return 'LKR ' + Number(amount).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
}

function recalculateCartSummary() {
    var checkboxes = document.querySelectorAll('.cart-item-checkbox');
    var selectAll = document.getElementById('cartSelectAll');
    var selectedCount = 0;
    var subtotal = 0;
    var totalWeightKg = 0;
    var gasUnits = 0;
    var cementUnits = 0;

    checkboxes.forEach(function(cb) {
        var row = cb.closest('tr');
        if (!row) return;
        if (cb.checked) {
            row.classList.remove('cart-row-unselected');
            selectedCount++;
            var key = row.getAttribute('data-line-key');
            var price = parseFloat(row.getAttribute('data-price') || '0');
            var qtyInput = document.getElementById('qty-' + key);
            var qty = qtyInput ? Math.max(1, parseInt(qtyInput.value || '1', 10)) : 1;
            subtotal += price * qty;

            var weightKg = parseFloat(row.getAttribute('data-weight-kg') || '0.5');
            totalWeightKg += weightKg * qty;
            var chargeType = row.getAttribute('data-charge-type') || '';
            if (chargeType === 'gas') gasUnits += qty;
            else if (chargeType === 'cement') cementUnits += qty;
        } else {
            row.classList.add('cart-row-unselected');
        }
    });

    if (selectAll) {
        selectAll.checked = checkboxes.length > 0 && selectedCount === checkboxes.length;
        selectAll.indeterminate = selectedCount > 0 && selectedCount < checkboxes.length;
    }

    var deliveryFee = 0;
    var additionalCharges = 0;
    if (selectedCount > 0) {
        deliveryFee = Number(cartDeliveryCfg.tier1_fee || 200);
        if (cartIsGuest) {
            deliveryFee += Number(cartDeliveryCfg.guest_extra_fee || 0);
        } else {
            deliveryFee = Math.max(0, deliveryFee - Number(cartDeliveryCfg.registered_discount_fee || 0));
            var freeT = Number(cartDeliveryCfg.free_delivery_threshold || 0);
            if (freeT > 0 && subtotal >= freeT) deliveryFee = 0;
        }

        var weightThreshold = Number(cartDeliveryCfg.weight_threshold_kg || 5);
        if (totalWeightKg > weightThreshold) {
            additionalCharges += Math.ceil(totalWeightKg - weightThreshold) * Number(cartDeliveryCfg.weight_extra_per_kg || 0);
        }
        additionalCharges += gasUnits * Number(cartDeliveryCfg.gas_surcharge || 0);
        additionalCharges += cementUnits * Number(cartDeliveryCfg.cement_surcharge || 0);
    }

    var appliedDiscount = selectedCount > 0 ? cartDiscount : 0;
    var finalTotal = selectedCount > 0 ? Math.max(0, subtotal - appliedDiscount + deliveryFee + additionalCharges) : 0;

    var countEl = document.getElementById('cartSelectedCount');
    if (countEl) countEl.textContent = selectedCount;

    document.querySelectorAll('.cart-subtotal-value').forEach(function(el) {
        el.textContent = formatCartMoney(subtotal);
    });
    document.querySelectorAll('.cart-delivery-value').forEach(function(el) {
        el.textContent = (selectedCount > 0 && deliveryFee === 0) ? 'FREE' : formatCartMoney(deliveryFee);
    });
    document.querySelectorAll('.cart-additional-value').forEach(function(el) {
        el.textContent = formatCartMoney(additionalCharges);
    });
    document.querySelectorAll('.cart-total-value').forEach(function(el) {
        el.textContent = formatCartMoney(finalTotal);
    });

    var btn = document.getElementById('btnProceedCheckout');
    var warn = document.getElementById('cartSelectWarning');
    if (btn) {
        btn.disabled = selectedCount === 0;
        btn.classList.toggle('disabled', selectedCount === 0);
    }
    if (warn && selectedCount > 0) {
        warn.style.display = 'none';
    }
}

var CART_SELECTION_STORAGE_KEY = 'anycart_cart_selected_state';

function loadCartSelectionState() {
    try {
        var raw = localStorage.getItem(CART_SELECTION_STORAGE_KEY);
        if (!raw) return null;
        var parsed = JSON.parse(raw);
        return (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? parsed : null;
    } catch (e) {
        return null;
    }
}

function saveCartSelectionState(syncServer) {
    var state = {};
    var selectedKeys = [];
    document.querySelectorAll('.cart-item-checkbox').forEach(function(cb) {
        state[cb.value] = !!cb.checked;
        if (cb.checked) selectedKeys.push(cb.value);
    });
    try {
        localStorage.setItem(CART_SELECTION_STORAGE_KEY, JSON.stringify(state));
    } catch (e) {}

    if (syncServer) {
        var body = new URLSearchParams();
        body.append('action', 'sync_selection');
        selectedKeys.forEach(function(k) {
            body.append('selected_items[]', k);
        });
        fetch('<?php echo BASE_URL; ?>controllers/CartController.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString(),
            credentials: 'same-origin',
            keepalive: true
        }).catch(function() {});
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var savedState = loadCartSelectionState();
    var hasSessionSelection = <?php echo $savedSelectionMap !== null ? 'true' : 'false'; ?>;
    if (!hasSessionSelection && savedState) {
        document.querySelectorAll('.cart-item-checkbox').forEach(function(cb) {
            if (Object.prototype.hasOwnProperty.call(savedState, cb.value)) {
                cb.checked = !!savedState[cb.value];
            }
        });
        saveCartSelectionState(true);
    } else {
        saveCartSelectionState(false);
    }

    var selectAll = document.getElementById('cartSelectAll');
    if (selectAll) {
        selectAll.addEventListener('change', function() {
            var checked = this.checked;
            document.querySelectorAll('.cart-item-checkbox').forEach(function(cb) {
                cb.checked = checked;
            });
            saveCartSelectionState(true);
            recalculateCartSummary();
        });
    }

    document.querySelectorAll('.cart-item-checkbox').forEach(function(cb) {
        cb.addEventListener('change', function() {
            saveCartSelectionState(true);
            recalculateCartSummary();
        });
    });

    var checkoutForm = document.getElementById('proceedCheckoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', function(e) {
            var container = document.getElementById('proceedCheckoutInputs');
            var warn = document.getElementById('cartSelectWarning');
            container.innerHTML = '';
            var checkedBoxes = document.querySelectorAll('.cart-item-checkbox:checked');
            if (checkedBoxes.length === 0) {
                e.preventDefault();
                if (warn) warn.style.display = 'block';
                return;
            }
            checkedBoxes.forEach(function(cb) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'selected_items[]';
                input.value = cb.value;
                container.appendChild(input);
            });
        });
    }

    recalculateCartSummary();
});

function updateCartQty(productId, variationId, newQty) {
    if (newQty < 1) newQty = 1;
    variationId = variationId || 0;
    var lineKey = productId + '_' + variationId;
    
    fetch('<?php echo BASE_URL; ?>controllers/CartController.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=update&product_id=' + productId + '&variation_id=' + variationId + '&quantity=' + newQty + '&ajax=1'
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data.success) {
            var qtyInput = document.getElementById('qty-' + lineKey);
            if (qtyInput) qtyInput.value = newQty;
            
            var priceEl = document.querySelector('[data-price-id="' + lineKey + '"]');
            var totalEl = document.querySelector('[data-total-id="' + lineKey + '"]');
            if (priceEl && totalEl) {
                var price = parseFloat(priceEl.getAttribute('data-price'));
                totalEl.textContent = formatCartMoney(price * newQty);
            }
            recalculateCartSummary();
        }
    });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
