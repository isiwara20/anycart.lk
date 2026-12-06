<?php
require_once __DIR__ . '/../config/app.php';

header('Content-Type: application/json');

$code = strtolower(trim($_GET['code'] ?? $_POST['code'] ?? ''));
if (!set_current_lang($code)) {
    echo json_encode(['success' => false, 'error' => 'Invalid language.']);
    exit;
}

echo json_encode([
    'success' => true,
    'lang' => current_lang(),
    'label' => lang_label(current_lang()),
]);
