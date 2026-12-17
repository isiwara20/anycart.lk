<?php
/**
 * Order Controller
 * Handles order placement from checkout form
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/CartDAL.php';
require_once __DIR__ . '/../dal/CouponDAL.php';
require_once __DIR__ . '/../dal/PointsDAL.php';
require_once __DIR__ . '/../helpers/payment.php';
require_once __DIR__ . '/../services/AsyncMailQueue.php';

function order_norm_sl_phone(string $phone): string
{
    $d = preg_replace('/\D+/', '', $phone);
    if (str_starts_with($d, '94') && strlen($d) === 11) {
        $d = '0' . substr($d, 2);
    }
    return $d;
}

function order_valid_sl_phone(string $phone): bool
{
    $d = order_norm_sl_phone($phone);
    return (bool)preg_match('/^0[1-9]\d{8}$/', $d);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . 'checkout.php');
    exit;
}

$isLoggedIn = anycart_is_customer_logged_in();
$isGuest = !$isLoggedIn;
$userId = $isLoggedIn ? (int)$_SESSION['user_id'] : null;

try {

$orderDAL = new OrderDAL();

// Prevent duplicate order submission on multiple clicks
$submissionToken = trim((string)($_POST['submission_token'] ?? ''));
if ($submissionToken !== '') {
    $existingOrder = $orderDAL->getBySubmissionToken($submissionToken);
    if ($existingOrder) {
        $_SESSION['last_order_id'] = (int)$existingOrder['id'];
        $_SESSION['last_order_number'] = $existingOrder['order_number'];
        $_SESSION['order_success_token'] = bin2hex(random_bytes(16));
        header('Location: ' . BASE_URL . 'order-success.php?order=' . urlencode($existingOrder['order_number']));
        exit;
    }
} else {
    $submissionToken = bin2hex(random_bytes(16));
}

// Get cart items
$cartDAL = new CartDAL();
$cartItems = $isLoggedIn ? $cartDAL->getByUser($userId) : anycart_guest_cart_items();

$hasSelectedSubset = false;
if (!empty($_SESSION['checkout_selected_items']) && is_array($_SESSION['checkout_selected_items'])) {
    $selectedMap = array_flip($_SESSION['checkout_selected_items']);
    $filteredItems = array_values(array_filter($cartItems, function ($item) use ($selectedMap) {
        $key = (int)$item['product_id'] . '_' . (int)($item['variation_id'] ?? 0);
        return isset($selectedMap[$key]);
    }));
    if (!empty($filteredItems)) {
        $cartItems = $filteredItems;
        $hasSelectedSubset = true;
    }
}

if (empty($cartItems)) {
    header('Location: ' . BASE_URL . 'cart.php');
    exit;
}

// Calculate totals
$subtotal = 0.0;
foreach ($cartItems as $item) {
    $subtotal += (float)$item['price'] * (int)$item['quantity'];
}

// Coupon discount (registered customers only)
$discount = 0.0;
$couponCode = '';
if ($isLoggedIn) {
    $couponCode = $_SESSION['applied_coupon'] ?? '';
    if (!empty($couponCode)) {
        $couponDAL = new CouponDAL();
        $result = $couponDAL->validateCoupon($couponCode, $subtotal);
        if ($result['valid']) {
            $discount = (float)$result['discount'];
            // Increment coupon usage
            $couponDAL->incrementUsage($result['coupon']['id']);
        }
    }
}

// Delivery fee from country
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
require_once __DIR__ . '/../dal/ShippingRatesDAL.php';
$settingsDAL = new SiteSettingsDAL();
$shippingDAL = new ShippingRatesDAL();
$shippingCountry = strtoupper(trim($_POST['shipping_country'] ?? ShippingRatesDAL::SRI_LANKA_CODE));

// Generate order number
$orderNumber = 'AB' . date('ymd') . strtoupper(substr(uniqid(), -4));

// Get form data
$fullName = trim($_POST['full_name'] ?? '');
$email = trim($_POST['email'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$altPhone = trim($_POST['alt_phone'] ?? '');
$district = trim($_POST['district'] ?? '');
$city = trim($_POST['city'] ?? '');
$postalCode = trim($_POST['postal_code'] ?? '');
$address1 = trim($_POST['address_1'] ?? '');
$address2 = trim($_POST['address_2'] ?? '');
$notes = trim($_POST['notes'] ?? '');
$locationPinInput = trim($_POST['location_pin_url'] ?? '');
$latInput = isset($_POST['delivery_lat']) && is_numeric($_POST['delivery_lat']) ? (float)$_POST['delivery_lat'] : null;
$lngInput = isset($_POST['delivery_lng']) && is_numeric($_POST['delivery_lng']) ? (float)$_POST['delivery_lng'] : null;
$deliveryMethod = $_POST['delivery_method'] ?? 'deniyaya_local';
$paymentMethod = $_POST['payment_method'] ?? 'cod';
$savedAddressId = $_POST['saved_address_id'] ?? 'new';

// If using a saved address (registered customers only)
if ($isLoggedIn && $savedAddressId !== 'new' && !empty($savedAddressId)) {
    require_once __DIR__ . '/../dal/AddressDAL.php';
    $addressDAL = new AddressDAL();
    $savedAddr = $addressDAL->getById((int)$savedAddressId, $userId);
    if ($savedAddr) {
        $shippingCountry = ShippingRatesDAL::SRI_LANKA_CODE;
        $district = $savedAddr['district'] ?? '';
        $city = $savedAddr['city'] ?? '';
        $postalCode = $savedAddr['postal_code'] ?? '';
        $address1 = $savedAddr['address'];
        $address2 = '';
        if (empty($phone) && !empty($savedAddr['phone'])) {
            $phone = $savedAddr['phone'];
        }
    }
} elseif ($isLoggedIn) {
    // New address entered - always save to address book for registered customers
    if (!empty($address1)) {
        try {
            require_once __DIR__ . '/../dal/AddressDAL.php';
            $addressDAL = new AddressDAL();
            $addressDAL->create($userId, [
                'label' => 'Home',
                'full_name' => $fullName,
                'phone' => $phone,
                'address' => $address1 . (!empty($address2) ? ', ' . $address2 : ''),
                'city' => $city,
                'district' => $district,
                'postal_code' => $postalCode,
                'is_default' => 0
            ]);
        } catch (Exception $e) {
            // Don't block order if address save fails
        }
    }
}

// Validate required fields
if (empty($fullName) || empty($phone) || empty($district) || empty($city) || empty($address1)) {
    $_SESSION['checkout_error'] = 'Please fill all required fields.';
    header('Location: ' . BASE_URL . 'checkout.php');
    exit;
}

if (!order_valid_sl_phone($phone)) {
    $_SESSION['checkout_error'] = t('err_invalid_phone');
    header('Location: ' . BASE_URL . 'checkout.php');
    exit;
}

$coords = anycart_parse_location_coords($locationPinInput, $latInput, $lngInput);
if ($isGuest) {
    if (!order_valid_sl_phone($altPhone)) {
        $_SESSION['checkout_error'] = t('err_invalid_phone');
        header('Location: ' . BASE_URL . 'checkout.php');
        exit;
    }
    if (order_norm_sl_phone($phone) === order_norm_sl_phone($altPhone)) {
        $_SESSION['checkout_error'] = t('err_phones_must_differ');
        header('Location: ' . BASE_URL . 'checkout.php');
        exit;
    }
    if ($locationPinInput === '' && $coords === null) {
        $_SESSION['checkout_error'] = t('err_location_required');
        header('Location: ' . BASE_URL . 'checkout.php');
        exit;
    }
} elseif ($altPhone !== '' && !order_valid_sl_phone($altPhone)) {
    $_SESSION['checkout_error'] = t('err_invalid_phone');
    header('Location: ' . BASE_URL . 'checkout.php');
    exit;
}

// Distance calculation & Deniyaya 10 KM coverage / delivery breakdown
$deliveryCfg = anycart_delivery_config();
$distanceKm = null;
if ($coords !== null) {
    $distanceKm = anycart_haversine_km(
        (float)$deliveryCfg['ref_lat'],
        (float)$deliveryCfg['ref_lng'],
        (float)$coords['lat'],
        (float)$coords['lng']
    );
    if ($locationPinInput === '') {
        $locationPinInput = 'https://maps.google.com/?q=' . $coords['lat'] . ',' . $coords['lng'];
    }
} elseif (isset($_POST['delivery_distance_km']) && is_numeric($_POST['delivery_distance_km'])) {
    $distanceKm = (float)$_POST['delivery_distance_km'];
}

$additionalCharges = 0.0;
if ($shippingCountry === ShippingRatesDAL::SRI_LANKA_CODE) {
    $breakdown = anycart_calculate_delivery_breakdown($cartItems, $distanceKm, $isGuest, $subtotal);
    if (!$breakdown['within_coverage']) {
        $_SESSION['checkout_error'] = t('delivery_out_of_range');
        header('Location: ' . BASE_URL . 'checkout.php');
        exit;
    }
    $deliveryFee = (float)$breakdown['delivery_fee'];
    $additionalCharges = (float)$breakdown['additional_charges'];
} else {
    $deliveryFee = $shippingDAL->calculateFee($shippingCountry, $subtotal);
}

$total = round(max(0.0, $subtotal - $discount + $deliveryFee + $additionalCharges), 2);
$pointsToEarn = $isLoggedIn ? PointsDAL::calculatePoints($total) : 0;

// Create order
$paymentStatus = ($paymentMethod === 'cod') ? 'pending' : 'pending';

$orderId = (int)$orderDAL->createOrder([
    ':order_number' => $orderNumber,
    ':user_id' => $userId,
    ':full_name' => $fullName,
    ':email' => $email,
    ':phone' => order_norm_sl_phone($phone),
    ':shipping_country' => $shippingCountry,
    ':district' => $district,
    ':city' => $city,
    ':postal_code' => $postalCode,
    ':address_1' => $address1,
    ':address_2' => $address2,
    ':notes' => $notes,
    ':subtotal' => $subtotal,
    ':discount' => $discount,
    ':delivery_fee' => $deliveryFee,
    ':total' => $total,
    ':coupon_code' => $couponCode ?: null,
    ':delivery_method' => $deliveryMethod,
    ':payment_method' => $paymentMethod,
    ':payment_status' => $paymentStatus,
    ':order_status' => 'pending',
    ':points_earned' => $pointsToEarn
]);

$orderDAL->updateExtendedFields($orderId, [
    'is_guest' => $isGuest ? 1 : 0,
    'alt_phone' => $altPhone !== '' ? order_norm_sl_phone($altPhone) : null,
    'delivery_lat' => $coords['lat'] ?? null,
    'delivery_lng' => $coords['lng'] ?? null,
    'location_pin_url' => $locationPinInput !== '' ? $locationPinInput : null,
    'delivery_distance_km' => $distanceKm,
    'additional_charges' => $additionalCharges,
    'submission_token' => $submissionToken,
]);

// Add order items
foreach ($cartItems as $item) {
    $orderDAL->addOrderItem(
        $orderId,
        $item['product_id'],
        $item['name'],
        $item['price'],
        $item['quantity'],
        !empty($item['variation_id']) ? (int)$item['variation_id'] : null,
        $item['variation_label'] ?? null
    );
}

// Store order info in session for payment/success pages
$_SESSION['last_order_id'] = $orderId;
$_SESSION['last_order_number'] = $orderNumber;

// Card / online payment — redirect to gateway selection (no stock/emails yet)
if ($paymentMethod === 'card') {
    $_SESSION['payment_order_id'] = $orderId;
    $_SESSION['payment_base_amount'] = $total;
    $_SESSION['payment_amount'] = $total;
    unset($_SESSION['payment_gateway'], $_SESSION['payment_surcharge']);
    $_SESSION['payment_info'] = [
        'fname' => explode(' ', $fullName)[0],
        'lname' => explode(' ', $fullName, 2)[1] ?? '',
        'email' => $email,
        'phone' => $phone
    ];
    $_SESSION['payment_address'] = [
        'line1' => $address1,
        'city' => $city,
        'district' => $district,
    ];
    header('Location: ' . BASE_URL . 'payment.php');
    exit;
}

// For COD orders: process stock, send emails, award points immediately
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/ProductVariationDAL.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
$productDAL = new ProductDAL();
$variationDAL = new ProductVariationDAL();
$lowStockProducts = [];
$lowStockThreshold = 5;

try {
    $settingsDAL = new SiteSettingsDAL();
    $threshold = $settingsDAL->get('low_stock_threshold', '5');
    $lowStockThreshold = (int)$threshold;
} catch (Exception $e) {}

foreach ($cartItems as $item) {
    if (!empty($item['variation_id'])) {
        $variationDAL->decrementVariationStock((int)$item['variation_id'], (int)$item['quantity']);
        $variation = $variationDAL->getVariationById((int)$item['variation_id']);
        $product = $productDAL->getById($item['product_id']);
    } else {
        $productDAL->decrementStock($item['product_id'], $item['quantity']);
        $product = $productDAL->getById($item['product_id']);
    }
    if ($product && $product['stock'] < $lowStockThreshold) {
        $lowStockProducts[] = $product;
    }
}

// Queue emails/SMS/invoice in background so checkout responds instantly
$orderIdCopy = (int)$orderId;
$orderNumberCopy = $orderNumber;
$fullNameCopy = $fullName;
$phoneCopy = $phone;
$emailCopy = $email;
$totalCopy = $total;
$cartItemsCopy = $cartItems;
$lowStockCopy = $lowStockProducts;

AsyncMailQueue::add(function () use ($lowStockCopy) {
    if (!empty($lowStockCopy)) {
        lumak_send_low_stock_alert($lowStockCopy);
        ezymart_sms_notify_admin_low_stock($lowStockCopy);
    }
});
AsyncMailQueue::add(function () use ($orderNumberCopy, $fullNameCopy, $phoneCopy, $emailCopy, $totalCopy, $cartItemsCopy) {
    lumak_send_new_order_notification($orderNumberCopy, $fullNameCopy, $phoneCopy, $emailCopy, $totalCopy, $cartItemsCopy);
    ezymart_sms_notify_admin_new_order($orderNumberCopy, $fullNameCopy, $totalCopy);
});
AsyncMailQueue::add(function () use ($phoneCopy, $orderNumberCopy, $totalCopy) {
    ezymart_sms_notify_order_placed($phoneCopy, $orderNumberCopy, $totalCopy);
});
AsyncMailQueue::add(function () use ($orderIdCopy) {
    lumak_invoice_try_auto_send($orderIdCopy, 'order_placed');
});

// COD: Award points (registered users), clear cart, redirect to success
if ($isLoggedIn && $pointsToEarn > 0) {
    $pointsDAL = new PointsDAL();
    $pointsDAL->addPoints($userId, $pointsToEarn, "Order #$orderNumber", $orderId);
}

if ($isLoggedIn) {
    if ($hasSelectedSubset) {
        foreach ($cartItems as $item) {
            $cartDAL->removeItem($userId, (int)$item['product_id'], (int)($item['variation_id'] ?? 0));
        }
    } else {
        $cartDAL->clearCart($userId);
    }
    unset($_SESSION['applied_coupon']);
} else {
    if ($hasSelectedSubset) {
        foreach ($cartItems as $item) {
            anycart_guest_cart_remove((int)$item['product_id'], (int)($item['variation_id'] ?? 0));
        }
    } else {
        anycart_guest_cart_clear();
    }
    $_SESSION['last_guest_order'] = [
        'order_number' => $orderNumber,
        'phone' => order_norm_sl_phone($phone),
        'total' => $total,
        'created_at' => date('Y-m-d H:i:s'),
    ];
}
unset($_SESSION['checkout_selected_items']);
$_SESSION['order_success_token'] = bin2hex(random_bytes(16));

header('Location: ' . BASE_URL . 'order-success.php?order=' . urlencode($orderNumber));
AsyncMailQueue::flushAfterRedirect();
exit;

} catch (Throwable $e) {
    error_log('OrderController error: ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    $_SESSION['checkout_error'] = 'Unable to place your order. Please try again or contact support.';
    header('Location: ' . BASE_URL . 'checkout.php');
    exit;
}
