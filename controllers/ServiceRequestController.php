<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ServiceRequestDAL.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL);
    exit;
}

$dal = new ServiceRequestDAL();
$action = $_POST['action'] ?? 'create';
$type = ($_POST['type'] ?? '') === 'send_anything' ? 'send_anything' : 'buy_for_me';
$back = BASE_URL . ($type === 'send_anything' ? 'send-anything.php' : 'buy-for-me.php');

if ($action === 'respond_quotation') {
    $reqNum = trim((string)($_POST['request_number'] ?? ''));
    $decision = ($_POST['decision'] ?? '') === 'approve' ? 'approve' : 'cancel';
    if ($reqNum !== '') {
        $dal->respondQuotation($reqNum, $decision);
        $_SESSION['service_success'] = [
            'request_number' => $reqNum,
            'phone' => '',
            'message' => $decision === 'approve'
                ? 'Quotation approved! AnyCart is now proceeding with your request.'
                : 'Request has been cancelled.',
        ];
    }
    header('Location: ' . $back . '?track=' . urlencode($reqNum));
    exit;
}

$name = trim((string)($_POST['customer_name'] ?? ''));
$phone = trim((string)($_POST['phone'] ?? ''));
$title = trim((string)($_POST['title'] ?? ''));
$details = trim((string)($_POST['details'] ?? ''));
$quantity = max(1, (int)($_POST['quantity'] ?? 1));
$shopName = trim((string)($_POST['shop_name'] ?? ''));
$productUrl = trim((string)($_POST['product_url'] ?? ''));
$pickup = trim((string)($_POST['pickup_address'] ?? ''));
$dropoff = trim((string)($_POST['dropoff_address'] ?? ''));
$locationPin = trim((string)($_POST['location_pin_url'] ?? ''));
$budget = trim((string)($_POST['budget'] ?? ''));
$recipientName = trim((string)($_POST['recipient_name'] ?? ''));
$recipientPhone = trim((string)($_POST['recipient_phone'] ?? ''));
$parcelWeight = trim((string)($_POST['parcel_weight'] ?? ''));
$parcelSize = trim((string)($_POST['parcel_size'] ?? ''));
$isFragile = !empty($_POST['is_fragile']) ? 1 : 0;

$_SESSION['service_form'] = $_POST;

$phoneDigits = preg_replace('/\D+/', '', $phone);
if (str_starts_with($phoneDigits, '94') && strlen($phoneDigits) === 11) {
    $phoneDigits = '0' . substr($phoneDigits, 2);
}

if ($name === '' || !preg_match('/^0[1-9]\d{8}$/', $phoneDigits)) {
    $_SESSION['service_error'] = t('err_invalid_phone');
    header('Location: ' . $back);
    exit;
}

if ($type === 'buy_for_me') {
    if ($title === '' || $dropoff === '' || $locationPin === '') {
        $_SESSION['service_error'] = t('err_required_field');
        header('Location: ' . $back);
        exit;
    }
    if ($budget !== '' && (!is_numeric($budget) || (float)$budget < 0)) {
        $_SESSION['service_error'] = 'Estimated budget must be a valid positive number.';
        header('Location: ' . $back);
        exit;
    }
} else {
    $recDigits = preg_replace('/\D+/', '', $recipientPhone);
    if (str_starts_with($recDigits, '94') && strlen($recDigits) === 11) {
        $recDigits = '0' . substr($recDigits, 2);
    }
    if ($title === '' || $pickup === '' || $dropoff === '' || $recipientName === '' || !preg_match('/^0[1-9]\d{8}$/', $recDigits)) {
        $_SESSION['service_error'] = t('err_required_field');
        header('Location: ' . $back);
        exit;
    }
}

$coords = anycart_parse_location_coords($locationPin);

try {
    $userId = anycart_is_customer_logged_in() ? (int)$_SESSION['user_id'] : null;
    $created = $dal->create([
        'type' => $type,
        'user_id' => $userId,
        'customer_name' => $name,
        'phone' => $phoneDigits,
        'email' => trim((string)($_POST['email'] ?? '')),
        'title' => $title,
        'details' => $details !== '' ? $details : $title,
        'quantity' => $quantity,
        'shop_name' => $shopName,
        'product_url' => $productUrl,
        'pickup_address' => $pickup,
        'dropoff_address' => $dropoff,
        'delivery_lat' => $coords['lat'] ?? null,
        'delivery_lng' => $coords['lng'] ?? null,
        'location_pin_url' => $locationPin,
        'recipient_name' => $recipientName,
        'recipient_phone' => $recipientPhone,
        'parcel_weight' => $parcelWeight,
        'parcel_size' => $parcelSize,
        'is_fragile' => $isFragile,
        'budget' => $budget,
        'preferred_date' => trim((string)($_POST['preferred_date'] ?? '')),
    ]);
    unset($_SESSION['service_form']);
    $_SESSION['service_success'] = [
        'request_number' => $created['request_number'],
        'phone' => $phoneDigits,
    ];
    header('Location: ' . $back . '?track=' . urlencode($created['request_number']));
    exit;
} catch (Throwable $e) {
    $_SESSION['service_error'] = 'We could not save your request. Please try again or contact AnyCart support.';
    header('Location: ' . $back);
    exit;
}
