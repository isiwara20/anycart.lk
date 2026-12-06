<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ServiceRequestDAL.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL);
    exit;
}

$type = ($_POST['type'] ?? '') === 'send_anything' ? 'send_anything' : 'buy_for_me';
$back = BASE_URL . ($type === 'send_anything' ? 'send-anything.php' : 'buy-for-me.php');

$name = trim($_POST['customer_name'] ?? '');
$phone = trim($_POST['phone'] ?? '');
$title = trim($_POST['title'] ?? '');
$details = trim($_POST['details'] ?? '');
$pickup = trim($_POST['pickup_address'] ?? '');
$dropoff = trim($_POST['dropoff_address'] ?? '');
$budgetExtra = trim($_POST['details_budget'] ?? '');

$_SESSION['service_form'] = [
    'customer_name' => $name,
    'phone' => $phone,
    'email' => trim($_POST['email'] ?? ''),
    'title' => $title,
    'details' => $details,
    'pickup_address' => $pickup,
    'dropoff_address' => $dropoff,
    'budget' => trim($_POST['budget'] ?? ''),
    'details_budget' => $budgetExtra,
    'preferred_date' => trim($_POST['preferred_date'] ?? ''),
];

if ($name === '' || $phone === '' || $title === '') {
    $_SESSION['service_error'] = 'Please enter your name, phone number, and what you need.';
    header('Location: ' . $back);
    exit;
}
if ($type === 'send_anything' && ($pickup === '' || $dropoff === '')) {
    $_SESSION['service_error'] = 'Please enter both the pickup address and the drop-off address.';
    header('Location: ' . $back);
    exit;
}
if ($type === 'buy_for_me' && $details === '') {
    $_SESSION['service_error'] = 'Please describe the product you want AnyCart to buy.';
    header('Location: ' . $back);
    exit;
}

if ($type === 'buy_for_me') {
    $quantity = trim($_POST['budget'] ?? '');
    $budgetLine = $budgetExtra !== '' ? $budgetExtra : $quantity;
    $detailsText = $details;
    if ($quantity !== '') {
        $detailsText = "Quantity: {$quantity}\n" . $detailsText;
    }
} else {
    $budgetLine = '';
    $detailsText = $details !== '' ? $details : $title;
}

try {
    $userId = (!empty($_SESSION['logged_in']) && !empty($_SESSION['user_id'])) ? (int)$_SESSION['user_id'] : null;
    $created = (new ServiceRequestDAL())->create([
        'type' => $type,
        'user_id' => $userId,
        'customer_name' => $name,
        'phone' => $phone,
        'email' => trim($_POST['email'] ?? ''),
        'title' => $title,
        'details' => $detailsText,
        'pickup_address' => $pickup,
        'dropoff_address' => $dropoff,
        'budget' => $budgetLine,
        'preferred_date' => trim($_POST['preferred_date'] ?? ''),
    ]);
    unset($_SESSION['service_form']);
    $_SESSION['service_success'] = [
        'request_number' => $created['request_number'],
        'phone' => $phone,
    ];
} catch (Throwable $e) {
    $_SESSION['service_error'] = 'We could not save your request. Please try again or contact AnyCart support.';
}

header('Location: ' . $back);
exit;
