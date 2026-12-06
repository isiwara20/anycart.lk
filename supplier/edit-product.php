<?php
/**
 * Supplier Portal - Edit Product
 * Accepts product id from several query shapes, then loads the shared add/edit form.
 */
require_once __DIR__ . '/../config/app.php';

if (empty($_SESSION['supplier_id'])) {
    header('Location: ' . BASE_URL . 'supplier/login.php');
    exit;
}

$editId = 0;

// Prefer explicit product_id, then id, then raw QUERY_STRING parse (in case $_GET was altered)
if (isset($_GET['product_id']) && $_GET['product_id'] !== '' && $_GET['product_id'] !== null) {
    $editId = (int)$_GET['product_id'];
} elseif (isset($_GET['id']) && $_GET['id'] !== '' && $_GET['id'] !== null) {
    $editId = (int)$_GET['id'];
} elseif (!empty($_SERVER['QUERY_STRING'])) {
    $qs = [];
    parse_str((string)$_SERVER['QUERY_STRING'], $qs);
    if (!empty($qs['product_id'])) {
        $editId = (int)$qs['product_id'];
    } elseif (!empty($qs['id'])) {
        $editId = (int)$qs['id'];
    }
}

// Last resort: /edit-product.php/123 or /edit-product.php?8
if ($editId <= 0 && !empty($_SERVER['REQUEST_URI'])) {
    if (preg_match('/edit-product\.php\/(\d+)/', (string)$_SERVER['REQUEST_URI'], $m)) {
        $editId = (int)$m[1];
    }
}

if ($editId <= 0) {
    $_SESSION['supplier_flash'] = [
        'type' => 'error',
        'message' => 'Choose a product from My Products to edit.'
    ];
    header('Location: ' . BASE_URL . 'supplier/products.php');
    exit;
}

// Hand off to the shared form in edit mode
$_GET['id'] = $editId;
$_GET['product_id'] = $editId;
require __DIR__ . '/add-product.php';
