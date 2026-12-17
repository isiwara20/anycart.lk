<?php
/**
 * WhatsApp order message helpers.
 */

function ezymart_whatsapp_number(): string
{
    $raw = defined('STORE_WHATSAPP') ? STORE_WHATSAPP : '0714545006';
    try {
        require_once __DIR__ . '/../dal/SiteSettingsDAL.php';
        $fromSettings = trim((new SiteSettingsDAL())->get('whatsapp_number', ''));
        if ($fromSettings !== '') {
            $raw = $fromSettings;
        }
    } catch (Throwable $e) {
        // use constant fallback
    }

    $digits = preg_replace('/\D+/', '', $raw);
    if ($digits === '' || $digits === '0779642146' || $digits === '94779642146') {
        return '94714545006';
    }
    if (str_starts_with($digits, '0')) {
        $digits = '94' . substr($digits, 1);
    }
    return $digits;
}

function ezymart_whatsapp_order_message(
    string $orderNumber,
    string $fullName,
    string $phone,
    string $email,
    string $address,
    array $cartItems,
    float $total,
    array $extra = []
): string {
    $altPhone = trim((string)($extra['alt_phone'] ?? ''));
    $locationLink = trim((string)($extra['location_pin_url'] ?? ''));
    $subtotal = (float)($extra['subtotal'] ?? $total);
    $deliveryFee = (float)($extra['delivery_fee'] ?? 0);
    $additionalCharges = (float)($extra['additional_charges'] ?? 0);
    $discount = (float)($extra['discount'] ?? 0);

    $lines = [
        '*New Order from AnyCart*',
        '',
        '*Order Reference #:* ' . $orderNumber,
        '*Customer Name:* ' . $fullName,
        '*Primary Phone:* ' . $phone,
        '*Alternative Phone:* ' . ($altPhone !== '' ? $altPhone : 'N/A'),
        '*Delivery Address:* ' . ($address !== '' ? $address : 'N/A'),
        '*Delivery Location Link:* ' . ($locationLink !== '' ? $locationLink : 'N/A'),
        '',
        '*Order Items:*',
    ];

    foreach ($cartItems as $item) {
        $unitPrice = (float)($item['price'] ?? 0);
        $qty = max(1, (int)($item['quantity'] ?? 1));
        $lineTotal = $unitPrice * $qty;
        $name = $item['name'] ?? 'Product';
        if (!empty($item['variation_label'])) {
            $name .= ' (' . $item['variation_label'] . ')';
        }
        $lines[] = '- ' . $name . ' x' . $qty . ' @ ' . format_price($unitPrice) . ' = ' . format_price($lineTotal);
    }

    $lines[] = '';
    $lines[] = '*Subtotal:* ' . format_price($subtotal);
    $lines[] = '*Delivery Fee:* ' . format_price($deliveryFee);
    $lines[] = '*Additional Charges:* ' . format_price($additionalCharges);
    $lines[] = '*Applicable Discounts:* -' . format_price($discount);
    $lines[] = '*Final Total: ' . format_price($total) . '*';
    $lines[] = '';
    $lines[] = 'Please confirm this order. Thank you!';

    return implode("\n", $lines);
}

function ezymart_whatsapp_order_url(string $message): string
{
    $number = ezymart_whatsapp_number();
    if ($number === '') {
        return '';
    }
    return 'https://wa.me/' . $number . '?text=' . rawurlencode($message);
}

/** Opens WhatsApp app directly when installed (mobile / desktop app). */
function ezymart_whatsapp_app_url(string $message): string
{
    $number = ezymart_whatsapp_number();
    if ($number === '') {
        return '';
    }
    return 'whatsapp://send?phone=' . $number . '&text=' . rawurlencode($message);
}

/** Mobile-friendly link that deep-links to the app more reliably than wa.me in some browsers. */
function ezymart_whatsapp_api_url(string $message): string
{
    $number = ezymart_whatsapp_number();
    if ($number === '') {
        return '';
    }
    return 'https://api.whatsapp.com/send?phone=' . $number . '&text=' . rawurlencode($message);
}

function ezymart_whatsapp_open_urls(string $message): array
{
    return [
        'web' => ezymart_whatsapp_order_url($message),
        'app' => ezymart_whatsapp_app_url($message),
        'api' => ezymart_whatsapp_api_url($message),
    ];
}
