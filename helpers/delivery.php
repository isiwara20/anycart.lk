<?php
/**
 * AnyCart Deniyaya 10 KM Delivery Coverage & Pricing Helper
 */

require_once __DIR__ . '/../dal/SiteSettingsDAL.php';

function anycart_delivery_config(): array
{
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }

    $defaults = [
        'ref_lat' => 6.3422,   // Deniyaya town center reference latitude
        'ref_lng' => 80.5567,  // Deniyaya town center reference longitude
        'max_radius_km' => 10.0,
        'tier1_max_km' => 5.0,
        'tier1_fee' => 200.0,
        'tier2_max_km' => 6.0,
        'tier2_fee' => 280.0,
        'tier3_max_km' => 10.0,
        'tier3_fee' => 380.0,
        'guest_extra_fee' => 50.0,
        'registered_discount_fee' => 0.0,
        'free_delivery_threshold' => 0.0, // 0 = disabled unless set in admin
        'weight_threshold_kg' => 5.0,
        'weight_extra_per_kg' => 50.0,
        'gas_surcharge' => 150.0,
        'cement_surcharge' => 100.0,
    ];

    try {
        $settings = new SiteSettingsDAL();
        $raw = $settings->get('deniyaya_delivery_config', '');
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                foreach ($defaults as $k => $v) {
                    if (isset($decoded[$k]) && is_numeric($decoded[$k])) {
                        $defaults[$k] = (float)$decoded[$k];
                    }
                }
            }
        }
        $storeLat = $settings->get('store_map_lat', '');
        $storeLng = $settings->get('store_map_lng', '');
        if (is_numeric($storeLat) && is_numeric($storeLng) && (float)$storeLat != 0.0 && (float)$storeLng != 0.0) {
            $defaults['ref_lat'] = (float)$storeLat;
            $defaults['ref_lng'] = (float)$storeLng;
        }
    } catch (Throwable $e) {
        // Use defaults
    }

    $cached = $defaults;
    return $cached;
}

function anycart_save_delivery_config(array $input): void
{
    $settings = new SiteSettingsDAL();
    $current = anycart_delivery_config();
    $updated = [];
    foreach ($current as $k => $v) {
        $updated[$k] = isset($input[$k]) && is_numeric($input[$k]) ? (float)$input[$k] : $v;
    }
    $settings->set('deniyaya_delivery_config', json_encode($updated));
}

/**
 * Extract latitude & longitude from a Google Maps URL or coordinate string.
 */
function anycart_parse_location_coords(?string $input, ?float $lat = null, ?float $lng = null): ?array
{
    if ($lat !== null && $lng !== null && abs($lat) > 0.001 && abs($lng) > 0.001) {
        return ['lat' => $lat, 'lng' => $lng];
    }

    $str = trim((string)$input);
    if ($str === '') {
        return null;
    }

    // Direct "lat, lng"
    if (preg_match('/(-?\d{1,2}\.\d+)\s*,\s*(-?\d{1,3}\.\d+)/', $str, $m)) {
        $parsedLat = (float)$m[1];
        $parsedLng = (float)$m[2];
        if ($parsedLat >= -90 && $parsedLat <= 90 && $parsedLng >= -180 && $parsedLng <= 180) {
            return ['lat' => $parsedLat, 'lng' => $parsedLng];
        }
    }

    // Google Maps @lat,lng
    if (preg_match('/@(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/', $str, $m)) {
        return ['lat' => (float)$m[1], 'lng' => (float)$m[2]];
    }

    // Google Maps ?q=lat,lng or ll=lat,lng or destination=lat,lng
    if (preg_match('/[?&](?:q|ll|destination|center)=(-?\d{1,2}\.\d+),(-?\d{1,3}\.\d+)/', $str, $m)) {
        return ['lat' => (float)$m[1], 'lng' => (float)$m[2]];
    }

    return null;
}

/**
 * Haversine distance in kilometers.
 */
function anycart_haversine_km(float $lat1, float $lng1, float $lat2, float $lng2): float
{
    $earthRadius = 6371.0;
    $dLat = deg2rad($lat2 - $lat1);
    $dLng = deg2rad($lng2 - $lng1);
    $a = sin($dLat / 2) * sin($dLat / 2)
        + cos(deg2rad($lat1)) * cos(deg2rad($lat2))
        * sin($dLng / 2) * sin($dLng / 2);
    $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    return round($earthRadius * $c, 2);
}

/**
 * Calculate delivery fee, additional charges, and 10km Deniyaya coverage validation.
 *
 * @param array $cartItems Each item may have: price, quantity, weight_kg, category_charge_type, name, category_name
 * @param float|null $distanceKm Explicit distance or calculated from lat/lng
 * @param bool $isGuest
 * @param float $subtotal
 */
function anycart_calculate_delivery_breakdown(
    array $cartItems,
    ?float $distanceKm,
    bool $isGuest,
    float $subtotal = 0.0
): array {
    $cfg = anycart_delivery_config();
    $maxKm = (float)$cfg['max_radius_km'];

    // If distance is null, default to tier 1 until location is provided, but mark distance_known=false
    $distanceKnown = $distanceKm !== null;
    $effectiveKm = $distanceKnown ? max(0.0, (float)$distanceKm) : 0.0;
    $withinCoverage = !$distanceKnown || $effectiveKm <= $maxKm;

    // Distance-based base delivery fee
    if ($effectiveKm <= $cfg['tier1_max_km']) {
        $baseDeliveryFee = $cfg['tier1_fee'];
    } elseif ($effectiveKm <= $cfg['tier2_max_km']) {
        $baseDeliveryFee = $cfg['tier2_fee'];
    } else {
        $baseDeliveryFee = $cfg['tier3_fee'];
    }

    // Guest vs Registered customer pricing
    if ($isGuest) {
        $baseDeliveryFee += $cfg['guest_extra_fee'];
    } else {
        $baseDeliveryFee = max(0.0, $baseDeliveryFee - $cfg['registered_discount_fee']);
        if ($cfg['free_delivery_threshold'] > 0 && $subtotal >= $cfg['free_delivery_threshold']) {
            $baseDeliveryFee = 0.0;
        }
    }

    // Weight & Special Category (Gas / Cement) additional charges
    $totalWeightKg = 0.0;
    $gasUnits = 0;
    $cementUnits = 0;

    foreach ($cartItems as $item) {
        $qty = max(1, (int)($item['quantity'] ?? 1));
        $itemWeight = isset($item['weight_kg']) && is_numeric($item['weight_kg']) ? (float)$item['weight_kg'] : 0.5;
        $totalWeightKg += $itemWeight * $qty;

        $chargeType = strtolower(trim((string)($item['category_charge_type'] ?? '')));
        $nameLower = strtolower((string)($item['name'] ?? ''));
        $catLower = strtolower((string)($item['category_name'] ?? ''));

        if ($chargeType === 'gas' || strpos($nameLower, 'gas') !== false || strpos($catLower, 'gas') !== false) {
            $gasUnits += $qty;
        } elseif ($chargeType === 'cement' || strpos($nameLower, 'cement') !== false || strpos($catLower, 'cement') !== false) {
            $cementUnits += $qty;
        }
    }

    $weightSurcharge = 0.0;
    if ($totalWeightKg > $cfg['weight_threshold_kg']) {
        $extraKg = ceil($totalWeightKg - $cfg['weight_threshold_kg']);
        $weightSurcharge = $extraKg * $cfg['weight_extra_per_kg'];
    }

    $gasSurcharge = $gasUnits * $cfg['gas_surcharge'];
    $cementSurcharge = $cementUnits * $cfg['cement_surcharge'];
    $additionalCharges = round($weightSurcharge + $gasSurcharge + $cementSurcharge, 2);

    return [
        'distance_km' => $distanceKnown ? round($effectiveKm, 2) : null,
        'distance_known' => $distanceKnown,
        'max_radius_km' => $maxKm,
        'within_coverage' => $withinCoverage,
        'delivery_fee' => round($baseDeliveryFee, 2),
        'total_weight_kg' => round($totalWeightKg, 2),
        'weight_surcharge' => round($weightSurcharge, 2),
        'gas_surcharge' => round($gasSurcharge, 2),
        'cement_surcharge' => round($cementSurcharge, 2),
        'additional_charges' => $additionalCharges,
    ];
}
