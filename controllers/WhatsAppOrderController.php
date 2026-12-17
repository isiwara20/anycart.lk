<?php
/**
 * WhatsApp Order Controller
 * Creates an order in the database for Guest or Registered customers when placing an order via WhatsApp.
 * Enforces 2 phone numbers (for guests), Deniyaya 10 KM radius, accurate delivery/weight/category pricing,
 * duplicate submission prevention, and zero promotional discounts for guests.
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/CartDAL.php';
require_once __DIR__ . '/../dal/CouponDAL.php';
require_once __DIR__ . '/../dal/PointsDAL.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
require_once __DIR__ . '/../services/AsyncMailQueue.php';
require_once __DIR__ . '/../helpers/whatsapp.php';

function anycart_norm_sl_phone(string $phone): string
{
    $d = preg_replace('/\D+/', '', $phone);
    if (str_starts_with($d, '94') && strlen($d) === 11) {
        $d = '0' . substr($d, 2);
    }
    return $d;
}

function anycart_valid_sl_phone(string $phone): bool
{
    $d = anycart_norm_sl_phone($phone);
    return (bool)preg_match('/^0[1-9]\d{8}$/', $d);
}

try {
    header('Content-Type: application/json; charset=utf-8');

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        echo json_encode(['success' => false, 'error' => 'Invalid request.']);
        exit;
    }

    $isLoggedIn = anycart_is_customer_logged_in();
    $userId = $isLoggedIn ? (int)$_SESSION['user_id'] : null;
    $isGuest = !$isLoggedIn;

    $orderDAL = new OrderDAL();
    $cartDAL = new CartDAL();
    $settingsDAL = new SiteSettingsDAL();

    // Prevent duplicate order submission on multiple clicks
    $submissionToken = trim((string)($_POST['submission_token'] ?? ''));
    if ($submissionToken !== '') {
        $existingOrder = $orderDAL->getBySubmissionToken($submissionToken);
        if ($existingOrder) {
            $existingItems = $orderDAL->getOrderItems($existingOrder['id']);
            $existingAddr = trim(implode(', ', array_filter([
                $existingOrder['address_1'] ?? '',
                $existingOrder['address_2'] ?? '',
                $existingOrder['city'] ?? '',
                $existingOrder['district'] ?? '',
            ])));
            $msg = ezymart_whatsapp_order_message(
                $existingOrder['order_number'],
                $existingOrder['full_name'],
                $existingOrder['phone'],
                $existingOrder['email'] ?? '',
                $existingAddr,
                array_map(fn($it) => [
                    'name' => $it['product_name'],
                    'price' => $it['price'],
                    'quantity' => $it['quantity'],
                    'variation_label' => $it['variation_label'] ?? null,
                ], $existingItems),
                (float)$existingOrder['total'],
                [
                    'alt_phone' => $existingOrder['alt_phone'] ?? '',
                    'location_pin_url' => $existingOrder['location_pin_url'] ?? '',
                    'subtotal' => (float)$existingOrder['subtotal'],
                    'delivery_fee' => (float)$existingOrder['delivery_fee'],
                    'additional_charges' => (float)($existingOrder['additional_charges'] ?? 0),
                    'discount' => (float)$existingOrder['discount'],
                ]
            );
            $urls = ezymart_whatsapp_open_urls($msg);
            echo json_encode([
                'success' => true,
                'duplicate_prevented' => true,
                'order_number' => $existingOrder['order_number'],
                'order_id' => (int)$existingOrder['id'],
                'whatsapp_url' => $urls['web'],
                'whatsapp_app_url' => $urls['app'],
                'whatsapp_api_url' => $urls['api'],
                'whatsapp_message' => $msg,
            ]);
            exit;
        }
    } else {
        $submissionToken = bin2hex(random_bytes(16));
    }

    // Load cart items (regular prices only for guests; promo prices allowed for registered users)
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
        echo json_encode(['success' => false, 'error' => t('cart_empty')]);
        exit;
    }

    // Form fields
    $fullName = trim((string)($_POST['full_name'] ?? ''));
    $email = trim((string)($_POST['email'] ?? ''));
    $phone = trim((string)($_POST['phone'] ?? ''));
    $altPhone = trim((string)($_POST['alt_phone'] ?? ''));
    $district = trim((string)($_POST['district'] ?? 'Matara'));
    $city = trim((string)($_POST['city'] ?? 'Deniyaya'));
    $postalCode = trim((string)($_POST['postal_code'] ?? '81500'));
    $address1 = trim((string)($_POST['address_1'] ?? ''));
    $address2 = trim((string)($_POST['address_2'] ?? ''));
    $notes = trim((string)($_POST['notes'] ?? ''));
    $locationPinInput = trim((string)($_POST['location_pin_url'] ?? ''));
    $latInput = isset($_POST['delivery_lat']) && is_numeric($_POST['delivery_lat']) ? (float)$_POST['delivery_lat'] : null;
    $lngInput = isset($_POST['delivery_lng']) && is_numeric($_POST['delivery_lng']) ? (float)$_POST['delivery_lng'] : null;
    $savedAddressId = $_POST['saved_address_id'] ?? 'new';

    if ($isLoggedIn && $savedAddressId !== 'new' && !empty($savedAddressId)) {
        require_once __DIR__ . '/../dal/AddressDAL.php';
        $addressDAL = new AddressDAL();
        $savedAddr = $addressDAL->getById((int)$savedAddressId, $userId);
        if ($savedAddr) {
            $district = $savedAddr['district'] ?? $district;
            $city = $savedAddr['city'] ?? $city;
            $postalCode = $savedAddr['postal_code'] ?? $postalCode;
            $address1 = $savedAddr['address'];
            $address2 = '';
            if ($phone === '' && !empty($savedAddr['phone'])) {
                $phone = $savedAddr['phone'];
            }
        }
    }

    // Field validation
    $fieldErrors = [];
    if ($fullName === '') {
        $fieldErrors['full_name'] = t('err_required_field');
    }
    if (!anycart_valid_sl_phone($phone)) {
        $fieldErrors['phone'] = t('err_invalid_phone');
    }
    if ($isGuest) {
        if (!anycart_valid_sl_phone($altPhone)) {
            $fieldErrors['alt_phone'] = t('err_invalid_phone');
        } elseif (anycart_norm_sl_phone($phone) === anycart_norm_sl_phone($altPhone)) {
            $fieldErrors['alt_phone'] = t('err_phones_must_differ');
        }
    } elseif ($altPhone !== '' && !anycart_valid_sl_phone($altPhone)) {
        $fieldErrors['alt_phone'] = t('err_invalid_phone');
    }

    if ($address1 === '') {
        $fieldErrors['address_1'] = t('err_required_field');
    }

    $coords = anycart_parse_location_coords($locationPinInput, $latInput, $lngInput);
    if ($isGuest && $locationPinInput === '' && $coords === null) {
        $fieldErrors['location_pin_url'] = t('err_location_required');
    }

    if (!empty($fieldErrors)) {
        echo json_encode([
            'success' => false,
            'error' => reset($fieldErrors),
            'field_errors' => $fieldErrors,
        ]);
        exit;
    }

    // Distance calculation & 10 KM Deniyaya coverage enforcement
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

    $breakdown = anycart_calculate_delivery_breakdown(
        $cartItems,
        $distanceKm,
        $isGuest,
        0.0
    );

    if (!$breakdown['within_coverage']) {
        echo json_encode([
            'success' => false,
            'out_of_range' => true,
            'distance_km' => $breakdown['distance_km'],
            'error' => t('delivery_out_of_range'),
        ]);
        exit;
    }

    // Subtotal
    $subtotal = 0.0;
    foreach ($cartItems as $item) {
        $subtotal += (float)$item['price'] * (int)$item['quantity'];
    }

    // Recompute breakdown with subtotal (for registered free threshold if configured)
    $breakdown = anycart_calculate_delivery_breakdown(
        $cartItems,
        $distanceKm,
        $isGuest,
        $subtotal
    );

    // Discounts: NEVER applied for guests!
    $discount = 0.0;
    $couponCode = '';
    if ($isLoggedIn) {
        $couponCode = $_SESSION['applied_coupon'] ?? '';
        if ($couponCode !== '') {
            $couponDAL = new CouponDAL();
            $result = $couponDAL->validateCoupon($couponCode, $subtotal);
            if ($result['valid']) {
                $discount = (float)$result['discount'];
                $couponDAL->incrementUsage($result['coupon']['id']);
            }
        }
    }

    $deliveryFee = (float)$breakdown['delivery_fee'];
    $additionalCharges = (float)$breakdown['additional_charges'];
    $total = round(max(0.0, $subtotal - $discount + $deliveryFee + $additionalCharges), 2);
    $pointsToEarn = $isLoggedIn ? PointsDAL::calculatePoints($total) : 0;

    $orderNumber = 'WA' . date('ymd') . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));

    $orderId = (int)$orderDAL->createOrder([
        ':order_number' => $orderNumber,
        ':user_id' => $userId,
        ':full_name' => $fullName,
        ':email' => $email,
        ':phone' => anycart_norm_sl_phone($phone),
        ':shipping_country' => 'LK',
        ':district' => $district ?: 'Matara',
        ':city' => $city ?: 'Deniyaya',
        ':postal_code' => $postalCode ?: '81500',
        ':address_1' => $address1,
        ':address_2' => $address2,
        ':notes' => $notes,
        ':subtotal' => $subtotal,
        ':discount' => $discount,
        ':delivery_fee' => $deliveryFee,
        ':total' => $total,
        ':coupon_code' => $couponCode,
        ':delivery_method' => 'deniyaya_local',
        ':payment_method' => 'whatsapp',
        ':payment_status' => 'pending',
        ':order_status' => 'pending',
        ':points_earned' => $pointsToEarn,
    ]);

    $orderDAL->updateExtendedFields($orderId, [
        'is_guest' => $isGuest ? 1 : 0,
        'alt_phone' => $altPhone !== '' ? anycart_norm_sl_phone($altPhone) : null,
        'delivery_lat' => $coords['lat'] ?? null,
        'delivery_lng' => $coords['lng'] ?? null,
        'location_pin_url' => $locationPinInput !== '' ? $locationPinInput : null,
        'delivery_distance_km' => $breakdown['distance_km'],
        'additional_charges' => $additionalCharges,
        'submission_token' => $submissionToken,
    ]);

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

    // Deduct stock
    require_once __DIR__ . '/../dal/ProductDAL.php';
    require_once __DIR__ . '/../dal/ProductVariationDAL.php';
    $productDAL = new ProductDAL();
    $variationDAL = new ProductVariationDAL();
    foreach ($cartItems as $item) {
        if (!empty($item['variation_id'])) {
            $variationDAL->decrementVariationStock((int)$item['variation_id'], (int)$item['quantity']);
        } else {
            $productDAL->decrementStock($item['product_id'], $item['quantity']);
        }
    }

    // Clear cart (only ordered items when a subset was selected)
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
            'phone' => anycart_norm_sl_phone($phone),
            'total' => $total,
            'created_at' => date('Y-m-d H:i:s'),
        ];
    }
    unset($_SESSION['checkout_selected_items']);

    $_SESSION['last_order_id'] = $orderId;
    $_SESSION['last_order_number'] = $orderNumber;
    $_SESSION['order_success_token'] = bin2hex(random_bytes(16));

    $addressLine = trim(implode(', ', array_filter([$address1, $address2, $city, $district])));
    $whatsappMessage = ezymart_whatsapp_order_message(
        $orderNumber,
        $fullName,
        anycart_norm_sl_phone($phone),
        $email,
        $addressLine,
        $cartItems,
        $total,
        [
            'alt_phone' => $altPhone !== '' ? anycart_norm_sl_phone($altPhone) : '',
            'location_pin_url' => $locationPinInput,
            'subtotal' => $subtotal,
            'delivery_fee' => $deliveryFee,
            'additional_charges' => $additionalCharges,
            'discount' => $discount,
        ]
    );
    $whatsappUrls = ezymart_whatsapp_open_urls($whatsappMessage);

    AsyncMailQueue::add(function () use ($orderNumber, $fullName, $phone, $email, $total, $cartItems) {
        lumak_send_new_order_notification($orderNumber, $fullName, $phone, $email, $total, $cartItems, ['whatsapp' => true]);
    });

    AsyncMailQueue::sendResponse([
        'success' => true,
        'order_number' => $orderNumber,
        'order_id' => $orderId,
        'primary_phone' => anycart_norm_sl_phone($phone),
        'subtotal' => $subtotal,
        'delivery_fee' => $deliveryFee,
        'additional_charges' => $additionalCharges,
        'discount' => $discount,
        'total' => $total,
        'whatsapp_url' => $whatsappUrls['web'],
        'whatsapp_app_url' => $whatsappUrls['app'],
        'whatsapp_api_url' => $whatsappUrls['api'],
        'whatsapp_message' => $whatsappMessage,
    ]);
    AsyncMailQueue::flush();
    exit;
} catch (Throwable $e) {
    error_log('WhatsApp order error: ' . $e->getMessage());
    if (!headers_sent()) {
        header('Content-Type: application/json; charset=utf-8');
    }
    echo json_encode(['success' => false, 'error' => 'Server error. Please try again.']);
}
