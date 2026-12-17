<?php
/**
 * Business partner storefronts.
 * A partner can reserve name.anycart.lk and choose brand colours.
 * The page layout stays the AnyCart storefront; only colours and that partner's products change.
 */

function partner_ensure_schema(): void
{
    static $done = false;
    if ($done) {
        return;
    }
    $done = true;

    try {
        if (!class_exists('Database')) {
            require_once __DIR__ . '/../config/database.php';
        }
        $db = Database::getInstance();
        if (!$db) {
            return;
        }

        $existing = [];
        foreach ($db->query('SHOW COLUMNS FROM suppliers') as $row) {
            $existing[$row['Field']] = true;
        }
        $adds = [
            'subdomain' => 'ALTER TABLE suppliers ADD COLUMN subdomain VARCHAR(40) NULL DEFAULT NULL',
            'theme_primary' => 'ALTER TABLE suppliers ADD COLUMN theme_primary VARCHAR(7) NULL DEFAULT NULL',
            'theme_accent' => 'ALTER TABLE suppliers ADD COLUMN theme_accent VARCHAR(7) NULL DEFAULT NULL',
            'theme_dark' => 'ALTER TABLE suppliers ADD COLUMN theme_dark VARCHAR(7) NULL DEFAULT NULL',
            'theme_soft' => 'ALTER TABLE suppliers ADD COLUMN theme_soft VARCHAR(7) NULL DEFAULT NULL',
            'theme_text' => 'ALTER TABLE suppliers ADD COLUMN theme_text VARCHAR(7) NULL DEFAULT NULL',
            'theme_surface' => 'ALTER TABLE suppliers ADD COLUMN theme_surface VARCHAR(7) NULL DEFAULT NULL',
            'theme_header' => 'ALTER TABLE suppliers ADD COLUMN theme_header VARCHAR(7) NULL DEFAULT NULL',
            'theme_button_text' => 'ALTER TABLE suppliers ADD COLUMN theme_button_text VARCHAR(7) NULL DEFAULT NULL',
            'theme_border' => 'ALTER TABLE suppliers ADD COLUMN theme_border VARCHAR(7) NULL DEFAULT NULL',
            'opening_hours' => 'ALTER TABLE suppliers ADD COLUMN opening_hours VARCHAR(255) NULL DEFAULT NULL',
            'subdomain_status' => "ALTER TABLE suppliers ADD COLUMN subdomain_status ENUM('requested','active') NULL DEFAULT NULL",
            'header_logo' => 'ALTER TABLE suppliers ADD COLUMN header_logo VARCHAR(255) NULL DEFAULT NULL',
            'footer_logo' => 'ALTER TABLE suppliers ADD COLUMN footer_logo VARCHAR(255) NULL DEFAULT NULL',
        ];
        foreach ($adds as $name => $sql) {
            if (!isset($existing[$name])) {
                $db->exec($sql);
            }
        }
        try {
            $db->exec('ALTER TABLE suppliers ADD UNIQUE KEY uniq_supplier_subdomain (subdomain)');
        } catch (Throwable $e) {
            // Index already exists.
        }

        $db->exec("CREATE TABLE IF NOT EXISTS service_requests (
            id INT(11) NOT NULL AUTO_INCREMENT,
            request_number VARCHAR(30) NOT NULL,
            type ENUM('buy_for_me','send_anything') NOT NULL,
            user_id INT(11) DEFAULT NULL,
            customer_name VARCHAR(150) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            email VARCHAR(150) DEFAULT NULL,
            title VARCHAR(200) NOT NULL,
            details TEXT NOT NULL,
            quantity INT(11) DEFAULT 1,
            shop_name VARCHAR(150) DEFAULT NULL,
            product_url VARCHAR(500) DEFAULT NULL,
            pickup_address TEXT DEFAULT NULL,
            dropoff_address TEXT DEFAULT NULL,
            delivery_lat DECIMAL(10,7) DEFAULT NULL,
            delivery_lng DECIMAL(10,7) DEFAULT NULL,
            location_pin_url VARCHAR(500) DEFAULT NULL,
            recipient_name VARCHAR(150) DEFAULT NULL,
            recipient_phone VARCHAR(30) DEFAULT NULL,
            parcel_weight VARCHAR(50) DEFAULT NULL,
            parcel_size VARCHAR(80) DEFAULT NULL,
            is_fragile TINYINT(1) NOT NULL DEFAULT 0,
            budget VARCHAR(80) DEFAULT NULL,
            quoted_product_price DECIMAL(10,2) DEFAULT NULL,
            quoted_delivery_fee DECIMAL(10,2) DEFAULT NULL,
            customer_approval ENUM('pending','approved','cancelled') NOT NULL DEFAULT 'pending',
            preferred_date DATE DEFAULT NULL,
            status VARCHAR(30) NOT NULL DEFAULT 'pending',
            admin_notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY request_number (request_number),
            KEY idx_service_type_status (type, status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $srCols = [];
        foreach ($db->query('SHOW COLUMNS FROM service_requests') as $row) {
            $srCols[$row['Field']] = true;
        }
        $srAdds = [
            'quantity' => 'ALTER TABLE service_requests ADD COLUMN quantity INT(11) DEFAULT 1',
            'shop_name' => 'ALTER TABLE service_requests ADD COLUMN shop_name VARCHAR(150) DEFAULT NULL',
            'product_url' => 'ALTER TABLE service_requests ADD COLUMN product_url VARCHAR(500) DEFAULT NULL',
            'delivery_lat' => 'ALTER TABLE service_requests ADD COLUMN delivery_lat DECIMAL(10,7) DEFAULT NULL',
            'delivery_lng' => 'ALTER TABLE service_requests ADD COLUMN delivery_lng DECIMAL(10,7) DEFAULT NULL',
            'location_pin_url' => 'ALTER TABLE service_requests ADD COLUMN location_pin_url VARCHAR(500) DEFAULT NULL',
            'recipient_name' => 'ALTER TABLE service_requests ADD COLUMN recipient_name VARCHAR(150) DEFAULT NULL',
            'recipient_phone' => 'ALTER TABLE service_requests ADD COLUMN recipient_phone VARCHAR(30) DEFAULT NULL',
            'parcel_weight' => 'ALTER TABLE service_requests ADD COLUMN parcel_weight VARCHAR(50) DEFAULT NULL',
            'parcel_size' => 'ALTER TABLE service_requests ADD COLUMN parcel_size VARCHAR(80) DEFAULT NULL',
            'is_fragile' => 'ALTER TABLE service_requests ADD COLUMN is_fragile TINYINT(1) NOT NULL DEFAULT 0',
            'quoted_product_price' => 'ALTER TABLE service_requests ADD COLUMN quoted_product_price DECIMAL(10,2) DEFAULT NULL',
            'quoted_delivery_fee' => 'ALTER TABLE service_requests ADD COLUMN quoted_delivery_fee DECIMAL(10,2) DEFAULT NULL',
            'customer_approval' => "ALTER TABLE service_requests ADD COLUMN customer_approval ENUM('pending','approved','cancelled') NOT NULL DEFAULT 'pending'",
        ];
        foreach ($srAdds as $col => $sql) {
            if (!isset($srCols[$col])) {
                $db->exec($sql);
            }
        }
        try {
            $db->exec("ALTER TABLE service_requests MODIFY COLUMN status VARCHAR(30) NOT NULL DEFAULT 'pending'");
        } catch (Throwable $e) {}
    } catch (Throwable $e) {
        // Schema setup must never block the storefront.
    }
}

function partner_reserved_subdomains(): array
{
    return [
        'www', 'admin', 'supplier', 'api', 'mail', 'shop', 'anycart', 'localhost',
        'assets', 'store', 'support', 'help', 'ftp', 'cdn', 'app', 'login', 'register',
        'buy', 'send', 'partner', 'partners', 'delivery', 'rider', 's',
    ];
}

function partner_normalize_subdomain(string $slug): string
{
    $slug = strtolower(trim($slug));
    $slug = preg_replace('/[^a-z0-9-]+/', '-', $slug) ?? '';
    return trim($slug, '-');
}

function partner_normalize_hex(string $color, string $fallback): string
{
    $color = strtoupper(trim($color));
    if (preg_match('/^#([0-9A-F]{6})$/', $color)) {
        return $color;
    }
    if (preg_match('/^#([0-9A-F]{3})$/', $color, $m)) {
        $h = $m[1];
        return '#' . $h[0] . $h[0] . $h[1] . $h[1] . $h[2] . $h[2];
    }
    return strtoupper($fallback);
}

function partner_hex_shift(string $hex, float $factor): string
{
    $hex = ltrim(partner_normalize_hex($hex, '#F1592A'), '#');
    $r = max(0, min(255, (int)round(hexdec(substr($hex, 0, 2)) * $factor)));
    $g = max(0, min(255, (int)round(hexdec(substr($hex, 2, 2)) * $factor)));
    $b = max(0, min(255, (int)round(hexdec(substr($hex, 4, 2)) * $factor)));
    return sprintf('#%02X%02X%02X', $r, $g, $b);
}

function partner_hex_rgba(string $hex, float $alpha): string
{
    $hex = ltrim(partner_normalize_hex($hex, '#F1592A'), '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $alpha = max(0, min(1, $alpha));
    return 'rgba(' . $r . ',' . $g . ',' . $b . ',' . rtrim(rtrim(number_format($alpha, 3, '.', ''), '0'), '.') . ')';
}

function partner_hex_mix_white(string $hex, float $whiteAmount = 0.88): string
{
    $hex = ltrim(partner_normalize_hex($hex, '#F1592A'), '#');
    $whiteAmount = max(0, min(1, $whiteAmount));
    $r = (int)round(hexdec(substr($hex, 0, 2)) * (1 - $whiteAmount) + 255 * $whiteAmount);
    $g = (int)round(hexdec(substr($hex, 2, 2)) * (1 - $whiteAmount) + 255 * $whiteAmount);
    $b = (int)round(hexdec(substr($hex, 4, 2)) * (1 - $whiteAmount) + 255 * $whiteAmount);
    return sprintf('#%02X%02X%02X', $r, $g, $b);
}

function partner_hex_luminance(string $hex): float
{
    $hex = ltrim(partner_normalize_hex($hex, '#000000'), '#');
    $channels = [
        hexdec(substr($hex, 0, 2)) / 255,
        hexdec(substr($hex, 2, 2)) / 255,
        hexdec(substr($hex, 4, 2)) / 255,
    ];
    foreach ($channels as &$c) {
        $c = $c <= 0.03928 ? $c / 12.92 : pow(($c + 0.055) / 1.055, 2.4);
    }
    unset($c);
    return 0.2126 * $channels[0] + 0.7152 * $channels[1] + 0.0722 * $channels[2];
}

function partner_hex_contrast_ratio(string $a, string $b): float
{
    $l1 = partner_hex_luminance($a);
    $l2 = partner_hex_luminance($b);
    $lighter = max($l1, $l2);
    $darker = min($l1, $l2);
    return ($lighter + 0.05) / ($darker + 0.05);
}

/** Pick black or white text for a background. */
function partner_contrast_ink(string $background, string $light = '#FFFFFF', string $dark = '#111111'): string
{
    $lightRatio = partner_hex_contrast_ratio($light, $background);
    $darkRatio = partner_hex_contrast_ratio($dark, $background);
    return $darkRatio >= $lightRatio ? strtoupper($dark) : strtoupper($light);
}

/** Keep foreground readable on background; otherwise fall back to black/white. */
function partner_ensure_contrast(string $foreground, string $background, float $minRatio = 4.2): string
{
    $foreground = partner_normalize_hex($foreground, '#111111');
    $background = partner_normalize_hex($background, '#FFFFFF');
    if (partner_hex_contrast_ratio($foreground, $background) >= $minRatio) {
        return $foreground;
    }
    return partner_contrast_ink($background);
}

/** Darken a colour until it reads clearly on a light surface (for links/prices). */
function partner_readable_on(string $color, string $background, float $minRatio = 4.2): string
{
    $color = partner_normalize_hex($color, '#111111');
    $background = partner_normalize_hex($background, '#FFFFFF');
    if (partner_hex_contrast_ratio($color, $background) >= $minRatio) {
        return $color;
    }
    // Prefer darkening brand colour rather than jumping straight to black.
    $candidate = $color;
    for ($i = 0; $i < 8; $i++) {
        $candidate = partner_hex_shift($candidate, 0.78);
        if (partner_hex_contrast_ratio($candidate, $background) >= $minRatio) {
            return $candidate;
        }
    }
    return partner_contrast_ink($background);
}

function partner_validate_subdomain(string $slug, ?int $ignoreSupplierId = null): ?string
{
    if ($slug === '') {
        return 'Enter a store address, for example freshmart.';
    }
    if (strlen($slug) < 3 || strlen($slug) > 32) {
        return 'Store address must be 3 to 32 characters.';
    }
    if (!preg_match('/^[a-z0-9](?:[a-z0-9-]{1,30}[a-z0-9])$/', $slug)) {
        return 'Use only letters, numbers, and hyphens. It cannot start or end with a hyphen.';
    }
    if (in_array($slug, partner_reserved_subdomains(), true)) {
        return 'That store address is reserved. Please choose another.';
    }

    try {
        if (!class_exists('SupplierDAL')) {
            require_once __DIR__ . '/../dal/SupplierDAL.php';
        }
        $existing = (new SupplierDAL())->getBySubdomain($slug);
        if ($existing && (int)$existing['id'] !== (int)$ignoreSupplierId) {
            return 'That store address is already taken. Please choose another.';
        }
    } catch (Throwable $e) {
        return 'Could not check that store address. Please try again.';
    }

    return null;
}

function partner_request_host(): string
{
    return strtolower(preg_replace('/:\d+$/', '', (string)($_SERVER['HTTP_HOST'] ?? '')) ?? '');
}

function partner_subdomain_from_host(): string
{
    $host = partner_request_host();
    if ($host === '' || $host === 'localhost' || $host === '127.0.0.1') {
        return '';
    }
    $roots = ['anycart.lk', 'localhost'];
    foreach ($roots as $root) {
        $suffix = '.' . $root;
        if (str_ends_with($host, $suffix)) {
            $sub = substr($host, 0, -strlen($suffix));
            if ($sub !== '' && !str_contains($sub, '.')) {
                return partner_normalize_subdomain($sub);
            }
        }
    }
    return '';
}

function partner_store_context_skipped(): bool
{
    $path = strtolower((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    return str_contains($path, '/admin/') || str_contains($path, '/supplier/');
}

function partner_store_boot(): void
{
    if (PHP_SAPI === 'cli') {
        return;
    }
    partner_ensure_schema();
    if (session_status() === PHP_SESSION_NONE) {
        return;
    }

    $requested = partner_normalize_subdomain((string)($_GET['store'] ?? ''));
    if ($requested === 'exit' || $requested === 'clear') {
        unset($_SESSION['partner_store_slug']);
        return;
    }

    $hostSlug = partner_subdomain_from_host();
    if ($hostSlug !== '') {
        $requested = $hostSlug;
    }

    if ($requested !== '') {
        try {
            if (!class_exists('SupplierDAL')) {
                require_once __DIR__ . '/../dal/SupplierDAL.php';
            }
            $store = (new SupplierDAL())->getBySubdomain($requested);
            if ($store && partner_store_is_live($store)) {
                $_SESSION['partner_store_slug'] = $store['subdomain'];
                $GLOBALS['partner_store'] = $store;
                return;
            }
            $_SESSION['partner_store_missing'] = $requested;
        } catch (Throwable $e) {
            return;
        }
    }

    $slug = (string)($_SESSION['partner_store_slug'] ?? '');
    if ($slug === '') {
        return;
    }
    try {
        if (!class_exists('SupplierDAL')) {
            require_once __DIR__ . '/../dal/SupplierDAL.php';
        }
        $store = (new SupplierDAL())->getBySubdomain($slug);
        if ($store && partner_store_is_live($store)) {
            $GLOBALS['partner_store'] = $store;
        } else {
            unset($_SESSION['partner_store_slug']);
        }
    } catch (Throwable $e) {
    }
}

function partner_store_is_live(array $store): bool
{
    return !empty($store['subdomain']) && ($store['subdomain_status'] ?? '') === 'active';
}

function partner_store_live_url(string $slug): string
{
    $path = rtrim(BASE_URL, '/') . '/';
    $host = partner_request_host();
    $isLocal = $host === '' || $host === 'localhost' || $host === '127.0.0.1' || str_ends_with($host, '.localhost');
    if ($isLocal) {
        return 'http://' . $slug . '.localhost' . $path;
    }
    return 'https://' . $slug . '.anycart.lk/';
}

/**
 * Activate a partner store URL.
 * Local XAMPP: tries to append slug.anycart.lk to the Windows hosts file.
 * cPanel / live hosting: does NOT create DNS or cPanel subdomains. You need a
 * one-time wildcard (*.anycart.lk → this site). Then admin "Create subdomain"
 * only marks the partner live in the database.
 */
function partner_publish_subdomain(string $slug): array
{
    $slug = partner_normalize_subdomain($slug);
    $hostsWritten = false;
    $hostsPath = 'C:\\Windows\\System32\\drivers\\etc\\hosts';
    $hostName = $slug . '.anycart.lk';
    $isWindowsLocal = strtoupper(substr(PHP_OS, 0, 3)) === 'WIN' && is_file($hostsPath);
    if ($isWindowsLocal && is_readable($hostsPath)) {
        $contents = (string)file_get_contents($hostsPath);
        if (!preg_match('/(^|\s)' . preg_quote($hostName, '/') . '(\s|$)/m', $contents)) {
            $line = PHP_EOL . '127.0.0.1 ' . $hostName . PHP_EOL;
            $hostsWritten = @file_put_contents($hostsPath, $line, FILE_APPEND | LOCK_EX) !== false;
        } else {
            $hostsWritten = true;
        }
    }

    return [
        'hosts' => $hostsWritten,
        'local_url' => partner_store_live_url($slug),
        'public_url' => 'https://' . $hostName . '/',
        'needs_wildcard_dns' => !$hostsWritten,
    ];
}

function partner_store_logo_path(?array $store, string $which = 'header'): string
{
    if (!$store) {
        return '';
    }
    if ($which === 'footer') {
        $path = trim((string)($store['footer_logo'] ?? ''));
        if ($path !== '') {
            return $path;
        }
    }
    $path = trim((string)($store['header_logo'] ?? ''));
    if ($path !== '') {
        return $path;
    }
    return trim((string)($store['logo'] ?? ''));
}

function partner_store_current(): ?array
{
    if (partner_store_context_skipped()) {
        return null;
    }
    $store = $GLOBALS['partner_store'] ?? null;
    return is_array($store) ? $store : null;
}

/**
 * Public display fields for partner About / Contact pages.
 */
function partner_store_display_identity(?array $store = null): ?array
{
    $store = $store ?? partner_store_current();
    if (!$store) {
        return null;
    }

    $business = trim((string)($store['business_name'] ?? ''));
    $fullName = trim((string)($store['full_name'] ?? ''));
    $name = $business !== '' ? $business : ($fullName !== '' ? $fullName : 'AnyCart Partner');
    $phone = trim((string)($store['phone'] ?? ''));
    $email = trim((string)($store['email'] ?? ''));
    $address = trim((string)($store['address'] ?? ''));
    $district = trim((string)($store['district'] ?? ''));
    $hours = trim((string)($store['opening_hours'] ?? ''));
    $subdomain = trim((string)($store['subdomain'] ?? ''));

    $location = $address;
    if ($district !== '' && stripos($address, $district) === false) {
        $location = $address !== '' ? ($address . ', ' . $district) : $district;
    }

    $phones = [];
    if ($phone !== '') {
        $phones[] = $phone;
    }

    return [
        'name' => $name,
        'tagline' => 'Verified AnyCart Partner Store',
        'owner_company' => $name,
        'owner_name' => $fullName,
        'owner_title' => $business !== '' && $fullName !== '' ? 'Store Contact' : '',
        'address' => $location,
        'district' => $district,
        'email' => $email,
        'phones' => $phones,
        'whatsapp' => $phone,
        'opening_hours' => $hours !== '' ? $hours : 'Contact the store for current opening hours',
        'subdomain' => $subdomain,
        'host' => $subdomain !== '' ? partner_store_public_host($subdomain) : '',
        'logo' => partner_store_logo_path($store, 'header'),
        'store_url' => $subdomain !== '' ? partner_store_entry_url($subdomain) : '',
    ];
}

function partner_store_public_host(string $slug): string
{
    return $slug . '.anycart.lk';
}

function partner_store_entry_url(string $slug): string
{
    $host = partner_request_host();
    $isLocal = $host === 'localhost' || $host === '127.0.0.1' || str_starts_with($host, 'localhost');
    if (!$isLocal && partner_subdomain_from_host() === $slug) {
        return rtrim(BASE_URL, '/') . '/';
    }
    if (!$isLocal) {
        return 'https://' . partner_store_public_host($slug) . '/';
    }
    return rtrim(BASE_URL, '/') . '/?store=' . rawurlencode($slug);
}

function partner_store_exit_url(): string
{
    $host = partner_request_host();
    $isLocal = $host === 'localhost' || $host === '127.0.0.1' || $host === '' || str_ends_with($host, '.localhost');
    if (!$isLocal && partner_subdomain_from_host() !== '') {
        return 'https://anycart.lk/?store=exit';
    }
    return 'http://localhost' . rtrim(BASE_URL, '/') . '/?store=exit';
}

function partner_store_filter_products(array $products): array
{
    $store = partner_store_current();
    if (!$store || ($store['status'] ?? '') !== 'verified') {
        return $store ? [] : $products;
    }
    $sid = (int)$store['id'];
    return array_values(array_filter($products, static function ($product) use ($sid) {
        if ((int)($product['supplier_id'] ?? 0) !== $sid) {
            return false;
        }
        $approval = (string)($product['approval_status'] ?? 'approved');
        if ($approval !== '' && $approval !== 'approved') {
            return false;
        }
        $status = (string)($product['status'] ?? 'active');
        return $status === '' || $status === 'active';
    }));
}

/**
 * Load live products for the current partner storefront (not a filtered global list).
 */
function partner_store_get_products(int $limit = 24): array
{
    $store = partner_store_current();
    if (!$store || ($store['status'] ?? '') !== 'verified') {
        return [];
    }
    $sid = (int)($store['id'] ?? 0);
    if ($sid <= 0) {
        return [];
    }
    try {
        if (!class_exists('ProductDAL')) {
            require_once dirname(__DIR__) . '/dal/ProductDAL.php';
        }
        return (new ProductDAL())->getActiveBySupplierExcept($sid, 0, max(1, $limit));
    } catch (Throwable $e) {
        return [];
    }
}

/**
 * Full partner colour palette used by dashboard pickers + storefront CSS.
 * Keys match suppliers.theme_* columns.
 */
function partner_theme_colour_fields(): array
{
    return [
        'theme_primary' => ['label' => 'Main colour', 'help' => 'Top bar, buttons, links, prices', 'default' => '#F1592A'],
        'theme_accent' => ['label' => 'Second colour', 'help' => 'Hovers, badges, search gradient end', 'default' => '#D4471B'],
        'theme_dark' => ['label' => 'Dark colour', 'help' => 'Footer, headings, strong text', 'default' => '#1E1510'],
        'theme_soft' => ['label' => 'Soft colour', 'help' => 'Light panels, partner banner, icon chips', 'default' => '#FFF6F2'],
        'theme_text' => ['label' => 'Text colour', 'help' => 'Body text across the storefront', 'default' => '#333333'],
        'theme_surface' => ['label' => 'Page background', 'help' => 'Main page / content background', 'default' => '#FFFFFF'],
        'theme_header' => ['label' => 'Header background', 'help' => 'Navbar and chrome behind logos', 'default' => '#FFFFFF'],
        'theme_button_text' => ['label' => 'Button text', 'help' => 'Text colour on main buttons', 'default' => '#FFFFFF'],
        'theme_border' => ['label' => 'Border colour', 'help' => 'Dividers, input borders, card edges', 'default' => '#E8ECF1'],
    ];
}

function partner_theme_from_store(?array $store): array
{
    $store = is_array($store) ? $store : [];
    $fields = partner_theme_colour_fields();
    $primary = partner_normalize_hex((string)($store['theme_primary'] ?? ''), $fields['theme_primary']['default']);
    $accent = partner_normalize_hex((string)($store['theme_accent'] ?? ''), $fields['theme_accent']['default']);
    $dark = partner_normalize_hex((string)($store['theme_dark'] ?? ''), $fields['theme_dark']['default']);

    $softDefault = partner_hex_mix_white($primary, 0.92);
    $borderDefault = partner_hex_mix_white($primary, 0.78);

    return [
        'primary' => $primary,
        'accent' => $accent,
        'dark' => $dark,
        'soft' => partner_normalize_hex((string)($store['theme_soft'] ?? ''), $softDefault),
        'text' => partner_normalize_hex((string)($store['theme_text'] ?? ''), $fields['theme_text']['default']),
        'surface' => partner_normalize_hex((string)($store['theme_surface'] ?? ''), $fields['theme_surface']['default']),
        'header' => partner_normalize_hex((string)($store['theme_header'] ?? ''), $fields['theme_header']['default']),
        'button_text' => partner_normalize_hex((string)($store['theme_button_text'] ?? ''), $fields['theme_button_text']['default']),
        'border' => partner_normalize_hex((string)($store['theme_border'] ?? ''), $borderDefault),
    ];
}

function partner_theme_from_post(array $post): array
{
    $out = [];
    foreach (partner_theme_colour_fields() as $key => $meta) {
        $out[$key] = partner_normalize_hex((string)($post[$key] ?? ''), $meta['default']);
    }
    return $out;
}

function partner_store_theme_style(): string
{
    $store = partner_store_current();
    if (!$store) {
        return '';
    }
    $t = partner_theme_from_store($store);
    $primary = $t['primary'];
    $accent = $t['accent'];
    $dark = $t['dark'];
    $softBg = $t['soft'];
    $surface = $t['surface'];
    $header = $t['header'];
    $border = $t['border'];
    $hover = $accent !== $primary ? $accent : partner_hex_shift($primary, 0.86);

    // Contrast-safe derived colours — prevents same-colour text on backgrounds.
    $text = partner_ensure_contrast($t['text'], $surface);
    $heading = partner_ensure_contrast($dark, $surface);
    $linkOnSurface = partner_readable_on($primary, $surface);
    $linkOnHeader = partner_readable_on($primary, $header);
    $linkOnSoft = partner_readable_on($primary, $softBg);
    $btnText = partner_ensure_contrast($t['button_text'], $primary);
    $btnTextOnHover = partner_ensure_contrast($t['button_text'], $hover);
    $btnTextOnAccent = partner_ensure_contrast($t['button_text'], $accent);
    $topBarInk = partner_contrast_ink($primary);
    $footerInk = partner_contrast_ink($dark);
    $footerMuted = $footerInk === '#FFFFFF' ? 'rgba(255,255,255,.88)' : 'rgba(17,17,17,.78)';
    $footerHover = partner_ensure_contrast($primary, $dark);
    $bannerTitle = partner_ensure_contrast($dark, $softBg);
    $bannerBody = partner_ensure_contrast($text, $softBg);
    $bannerLabel = partner_readable_on($primary, $softBg);
    $navDefault = partner_ensure_contrast('#333333', $header);
    $iconOnSoft = partner_readable_on($primary, $softBg);
    $priceColor = partner_readable_on($primary, $surface);
    // Form fields must stay readable even if "page background" is a strong brand colour.
    $fieldBg = partner_hex_contrast_ratio('#FFFFFF', $text) >= 4.2 ? '#FFFFFF' : partner_contrast_ink($text, '#FFFFFF', '#111111');
    if (partner_hex_luminance($surface) > 0.85 && partner_hex_contrast_ratio($text, $surface) >= 4.2) {
        $fieldBg = $surface;
    }
    $fieldText = partner_contrast_ink($fieldBg);
    $headerIsDark = partner_hex_luminance($header) < 0.45;

    $tint06 = partner_hex_rgba($primary, 0.06);
    $tint08 = partner_hex_rgba($primary, 0.08);
    $tint12 = partner_hex_rgba($primary, 0.12);
    $tint14 = partner_hex_rgba($primary, 0.14);
    $scope = 'html.partner-store-active';

    return '<style id="partner-store-theme">'
        . ':root,' . $scope . ',' . $scope . ' body{'
        . '--cl-gold:' . $primary . ' !important;'
        . '--cl-gold-hover:' . $hover . ' !important;'
        . '--cl-dark:' . $heading . ' !important;'
        . '--purple-primary:' . $primary . ' !important;'
        . '--purple-mid:' . $accent . ' !important;'
        . '--purple-dark:' . $accent . ' !important;'
        . '--purple-darker:' . $heading . ' !important;'
        . '--purple-accent:' . $hover . ' !important;'
        . '--purple-light:' . $softBg . ' !important;'
        . '--purple-lavender:' . $softBg . ' !important;'
        . '--purple-soft:' . $surface . ' !important;'
        . '--blue-primary:' . $primary . ' !important;'
        . '--blue-dark:' . $hover . ' !important;'
        . '--blue-mid:' . $accent . ' !important;'
        . '--blue-light:' . $softBg . ' !important;'
        . '--orange:' . $primary . ' !important;'
        . '--partner-primary:' . $primary . ' !important;'
        . '--partner-accent:' . $accent . ' !important;'
        . '--partner-dark:' . $heading . ' !important;'
        . '--partner-soft:' . $softBg . ' !important;'
        . '--partner-text:' . $text . ' !important;'
        . '--partner-surface:' . $surface . ' !important;'
        . '--partner-header:' . $header . ' !important;'
        . '--partner-button-text:' . $btnText . ' !important;'
        . '--partner-border:' . $border . ' !important;'
        . '--partner-ink-on-primary:' . $topBarInk . ' !important;'
        . '--partner-ink-on-dark:' . $footerInk . ' !important;'
        . '--partner-link:' . $linkOnSurface . ' !important;'
        . '--partner-link-header:' . $linkOnHeader . ' !important;'
        . '--partner-link-soft:' . $linkOnSoft . ' !important;'
        . '}'
        . $scope . ' body,'
        . $scope . ' html,'
        . $scope . ' #page-wrapper,'
        . $scope . ' #main-content,'
        . $scope . ' .page-main,'
        . $scope . ' .home-categories,'
        . $scope . ' .home-products,'
        . $scope . ' .brands-strip,'
        . $scope . ' .category-icon-bar-section,'
        . $scope . ' .skincare-split,'
        . $scope . ' .skincare-split-section,'
        . $scope . ' .testimonials-section,'
        . $scope . ' .testimonial-section,'
        . $scope . ' .delivery-process,'
        . $scope . ' .delivery-process-section,'
        . $scope . ' .ordering-process,'
        . $scope . ' .about-preview,'
        . $scope . ' .about-preview-section,'
        . $scope . ' .home-about,'
        . $scope . ' .home-about-section,'
        . $scope . ' .shop-page,'
        . $scope . ' .shop-section,'
        . $scope . ' .shop-layout,'
        . $scope . ' .shop-main,'
        . $scope . ' .shop-content,'
        . $scope . ' .product-page,'
        . $scope . ' .product-detail,'
        . $scope . ' .cart-page,'
        . $scope . ' .cart-section,'
        . $scope . ' .wishlist-page,'
        . $scope . ' .checkout-page,'
        . $scope . ' .contact-page,'
        . $scope . ' .contact-section,'
        . $scope . ' .about-page,'
        . $scope . ' .faq-page,'
        . $scope . ' .faq-section,'
        . $scope . ' .page-hero,'
        . $scope . ' .content-section,'
        . $scope . ' .lumak-hero-fallback{background:' . $surface . ' !important;}'
        . $scope . ' body,'
        . $scope . ' #page-wrapper,'
        . $scope . ' #main-content,'
        . $scope . ' .page-main{color:' . $text . ' !important;}'
        . $scope . ' .home-banner{background:linear-gradient(180deg,' . $surface . ' 0%,' . $softBg . ' 100%) !important;}'
        . $scope . ' .home-mega-deals{background:linear-gradient(135deg,' . $surface . ' 0%,' . $softBg . ' 100%) !important;}'
        . $scope . ' #site-chrome,'
        . $scope . ' .navbar{background:' . $header . ' !important;}'
        . $scope . ' .top-bar,'
        . $scope . ' .category-nav .all-categories-btn,'
        . $scope . ' .btn-primary,'
        . $scope . ' .add-to-cart,'
        . $scope . ' .btn-add-cart,'
        . $scope . ' .btn-register,'
        . $scope . ' .btn-supplier-hero-apply,'
        . $scope . ' .skincare-split-btn--fill,'
        . $scope . ' .whatsapp-float,'
        . $scope . ' .newsletter-btn,'
        . $scope . ' .subscribe-btn,'
        . $scope . ' .product-card .btn,'
        . $scope . ' .checkout-btn,'
        . $scope . ' .place-order-btn,'
        . $scope . ' .cart-btn,'
        . $scope . ' .shop-now-btn,'
        . $scope . ' .load-more-btn,'
        . $scope . ' .pagination .page-link.active,'
        . $scope . ' .badge-sale,'
        . $scope . ' .sale-badge,'
        . $scope . ' .banner-cta-btn,'
        . $scope . ' .search-btn{background:' . $primary . ' !important;border-color:' . $primary . ' !important;color:' . $btnText . ' !important;}'
        . $scope . ' .search-btn{background:linear-gradient(135deg,' . $primary . ',' . $hover . ') !important;color:' . $btnText . ' !important;}'
        . $scope . ' .search-btn i,'
        . $scope . ' .all-categories-btn,'
        . $scope . ' .all-categories-btn span,'
        . $scope . ' .all-categories-btn i{color:' . $btnText . ' !important;}'
        . $scope . ' .top-bar,'
        . $scope . ' .top-bar a,'
        . $scope . ' .top-bar span,'
        . $scope . ' .top-bar .top-link,'
        . $scope . ' .top-bar i{color:' . $topBarInk . ' !important;}'
        . $scope . ' .top-bar a:hover,'
        . $scope . ' .currency-dropdown a:hover,'
        . $scope . ' .currency-dropdown a.active,'
        . $scope . ' .lang-dropdown a:hover{background:' . $accent . ' !important;color:' . $btnTextOnAccent . ' !important;}'
        . $scope . ' .category-nav .cat-link{color:' . $navDefault . ' !important;}'
        . $scope . ' .category-nav .cat-link:hover,'
        . $scope . ' .category-nav .cat-link.active,'
        . $scope . ' .category-nav .cat-link.active i,'
        . $scope . ' .category-nav .cat-link i,'
        . $scope . ' .mobile-menu-item.active,'
        . $scope . ' .mobile-menu-item.active i,'
        . $scope . ' .header-hotline .hotline-number:hover,'
        . $scope . ' .product-card .product-title:hover,'
        . $scope . ' .text-primary{color:' . $linkOnHeader . ' !important;}'
        . $scope . ' .category-nav .cat-link:hover{background:' . $tint06 . ' !important;}'
        . $scope . ' .category-nav .cat-link.active{border-bottom-color:' . $primary . ' !important;background:' . ($headerIsDark ? partner_hex_rgba($primary, 0.18) : $tint08) . ' !important;color:' . $linkOnHeader . ' !important;}'
        . $scope . ' .category-nav .cat-link.active i{color:' . $linkOnHeader . ' !important;}'
        . ($headerIsDark
            ? $scope . ' .category-nav .cat-link{color:#F8FAFC !important;}'
              . $scope . ' .category-nav .cat-link:hover,'
              . $scope . ' .category-nav .cat-link.active,'
              . $scope . ' .category-nav .cat-link.active i,'
              . $scope . ' .category-nav .cat-link i{color:' . $linkOnHeader . ' !important;}'
              . $scope . ' .nav-action-text,' . $scope . ' .hotline-label,' . $scope . ' .hotline-number{color:#F8FAFC !important;}'
            : '')
        . $scope . ' .mobile-menu-item.active{background:' . $tint12 . ' !important;border-left-color:' . $primary . ' !important;}'
        . $scope . ' .header-hotline-icon{color:' . $iconOnSoft . ' !important;background:' . $softBg . ' !important;border-color:' . $border . ' !important;}'
        . $scope . ' .header-hotline:hover .header-hotline-icon{background:' . $primary . ' !important;color:' . $btnText . ' !important;border-color:' . $primary . ' !important;}'
        // Keep the AnyCart partner notice bar in main AnyCart brand colours (not partner theme).
        . $scope . ' .partner-store-banner{background:#FFF6F2 !important;border-bottom:1px solid #F0D2C4 !important;color:#5C4033 !important;}'
        . $scope . ' .partner-store-banner strong{color:#1E1510 !important;}'
        . $scope . ' .partner-store-banner .partner-banner-label{color:#F1592A !important;}'
        . $scope . ' .partner-store-banner .partner-banner-note,'
        . $scope . ' .partner-store-banner .partner-banner-hours{color:#5C4033 !important;}'
        . $scope . ' .partner-store-banner .partner-banner-exit{color:#F1592A !important;}'
        . $scope . ' .partner-store-banner .partner-banner-exit:hover{color:#D4471B !important;}'
        . $scope . ' .btn-primary:hover,'
        . $scope . ' .add-to-cart:hover,'
        . $scope . ' .btn-add-cart:hover,'
        . $scope . ' .checkout-btn:hover,'
        . $scope . ' .place-order-btn:hover,'
        . $scope . ' .search-btn:hover{background:' . $hover . ' !important;border-color:' . $hover . ' !important;color:' . $btnTextOnHover . ' !important;}'
        . $scope . ' .footer,'
        . $scope . ' .footer-top,'
        . $scope . ' .footer-bottom{background:' . $dark . ' !important;color:' . $footerInk . ' !important;}'
        . $scope . ' .footer h4,'
        . $scope . ' .footer .footer-col h4,'
        . $scope . ' .footer-brand-name,'
        . $scope . ' .footer p,'
        . $scope . ' .footer-contact,'
        . $scope . ' .footer-bottom{color:' . $footerInk . ' !important;}'
        . $scope . ' .footer a{color:' . $footerMuted . ' !important;}'
        . $scope . ' .footer a:hover{color:' . $footerHover . ' !important;}'
        . $scope . ' .footer .subscribe-btn{background:' . $primary . ' !important;color:' . $btnText . ' !important;}'
        . $scope . ' .section-title,'
        . $scope . ' .page-title,'
        . $scope . ' h1:not(.banner-title),'
        . $scope . ' h2:not(.banner-title),'
        . $scope . ' h3:not(.banner-title){color:' . $heading . ' !important;}'
        . $scope . ' .banner-slide-caption,'
        . $scope . ' .banner-slide-caption .banner-title,'
        . $scope . ' .banner-slide-caption h2,'
        . $scope . ' .banner-slide-caption .banner-subtitle{color:#FFFFFF !important;}'
        . $scope . ' .banner-slide-caption .banner-badge{color:' . $btnText . ' !important;}'
        . $scope . ' .banner-slide-caption .banner-cta-btn{color:' . $btnText . ' !important;}'
        // Keep About / Contact / policy hero banners in AnyCart colours (white text on brand overlay).
        . $scope . ' .etr-about-hero,'
        . $scope . ' .etr-contact-hero,'
        . $scope . ' .etr-policy-hero{color:#FFFFFF !important;}'
        . $scope . ' .etr-about-hero h1,'
        . $scope . ' .etr-about-hero h2,'
        . $scope . ' .etr-about-hero h3,'
        . $scope . ' .etr-contact-hero h1,'
        . $scope . ' .etr-contact-hero h2,'
        . $scope . ' .etr-contact-hero h3,'
        . $scope . ' .etr-policy-hero h1,'
        . $scope . ' .etr-policy-hero h2,'
        . $scope . ' .etr-policy-hero h3{color:#FFFFFF !important;}'
        . $scope . ' .etr-about-hero h1 span,'
        . $scope . ' .etr-contact-hero h1 span,'
        . $scope . ' .etr-policy-hero h1 span{color:#F2E7D5 !important;}'
        . $scope . ' .etr-about-hero p,'
        . $scope . ' .etr-contact-hero p,'
        . $scope . ' .etr-policy-hero p,'
        . $scope . ' .etr-about-badge,'
        . $scope . ' .etr-contact-badge,'
        . $scope . ' .etr-policy-badge,'
        . $scope . ' .etr-about-highlight,'
        . $scope . ' .etr-about-highlight h3,'
        . $scope . ' .etr-about-highlight-item,'
        . $scope . ' .etr-about-highlight-item strong,'
        . $scope . ' .etr-about-highlight-item span,'
        . $scope . ' .etr-contact-highlight,'
        . $scope . ' .etr-contact-highlight h3,'
        . $scope . ' .etr-contact-highlight-item,'
        . $scope . ' .etr-contact-highlight-item strong,'
        . $scope . ' .etr-contact-highlight-item span{color:rgba(255,255,255,.92) !important;}'
        . $scope . ' .etr-about-btn.primary,'
        . $scope . ' .etr-contact-btn.primary{background:#FFFFFF !important;color:#F1592A !important;border-color:#FFFFFF !important;}'
        . $scope . ' .etr-about-btn.secondary,'
        . $scope . ' .etr-contact-btn.secondary{background:rgba(255,255,255,.12) !important;color:#FFFFFF !important;border-color:rgba(255,255,255,.26) !important;}'
        . $scope . ' .etr-about-hero-overlay,'
        . $scope . ' .etr-contact-hero-overlay,'
        . $scope . ' .etr-policy-hero-overlay{background:linear-gradient(120deg, rgba(40,16,3,.84) 0%, rgba(84,31,6,.7) 35%, rgba(241,89,42,.46) 100%), linear-gradient(180deg, rgba(0,0,0,.18), rgba(0,0,0,.45)) !important;}'
        . $scope . ' p:not(.banner-subtitle),'
        . $scope . ' .product-card,'
        . $scope . ' .shop-sidebar,'
        . $scope . ' .nav-action-text,'
        . $scope . ' .hotline-number{color:' . $text . ';}'
        . $scope . ' .price,'
        . $scope . ' .product-price,'
        . $scope . ' .current-price{color:' . $priceColor . ' !important;}'
        . $scope . ' input,'
        . $scope . ' select,'
        . $scope . ' textarea,'
        . $scope . ' .form-control,'
        . $scope . ' .search-bar input{border-color:' . $border . ' !important;color:' . $fieldText . ' !important;background:' . $fieldBg . ' !important;}'
        . $scope . ' input::placeholder,'
        . $scope . ' .search-bar input::placeholder{color:' . ($fieldText === '#FFFFFF' ? 'rgba(255,255,255,.7)' : 'rgba(17,17,17,.55)') . ' !important;}'
        . $scope . ' input:focus,'
        . $scope . ' select:focus,'
        . $scope . ' textarea:focus,'
        . $scope . ' .form-control:focus{border-color:' . $primary . ' !important;box-shadow:0 0 0 3px ' . $tint14 . ' !important;}'
        . $scope . ' .swiper-pagination-bullet-active,'
        . $scope . ' .progress-bar,'
        . $scope . ' .range-slider::-webkit-slider-thumb{background:' . $primary . ' !important;}'
        . $scope . ' a{accent-color:' . $primary . ';}'
        . $scope . ' #site-chrome{box-shadow:0 2px 12px ' . partner_hex_rgba($primary, 0.12) . ';border-bottom:1px solid ' . $border . ';}'
        . $scope . ' .wishlist-icon.active,'
        . $scope . ' .fa-heart.active,'
        . $scope . ' .nav-icon .badge,'
        . $scope . ' .cart-count,'
        . $scope . ' .wish-count,'
        . $scope . ' .js-header-cart-badge{background:' . $accent . ' !important;color:' . $btnTextOnAccent . ' !important;}'
        . $scope . ' .category-nav{background:' . $header . ' !important;border-color:' . $border . ' !important;}'
        . $scope . ' .product-card,'
        . $scope . ' .shop-sidebar,'
        . $scope . ' .filter-card,'
        . $scope . ' .mega-deal-card,'
        . $scope . ' .brands-card,'
        . $scope . ' .category-icon-bar,'
        . $scope . ' .testimonial-card{border-color:' . $border . ' !important;}'
        // Cards stay slightly lifted from page background so content remains clear.
        . $scope . ' .product-card,'
        . $scope . ' .mega-deal-card,'
        . $scope . ' .brands-card,'
        . $scope . ' .category-icon-bar,'
        . $scope . ' .testimonial-card,'
        . $scope . ' .shop-sidebar,'
        . $scope . ' .filter-card{background:' . (partner_hex_luminance($surface) > 0.92 ? '#FFFFFF' : partner_hex_mix_white($surface, 0.55)) . ' !important;}'
        . $scope . ' .preloader-brand-title{color:' . $heading . ' !important;}'
        . $scope . ' .preloader-brand-tagline{color:' . partner_ensure_contrast('#57534e', $softBg) . ' !important;}'
        . '</style>'
        . '<script>document.documentElement.classList.add("partner-store-active");if(document.body){document.body.classList.add("partner-store-active");}</script>';
}

function partner_store_banner_html(): string
{
    $store = partner_store_current();
    if (!$store) {
        $missing = (string)($_SESSION['partner_store_missing'] ?? '');
        unset($_SESSION['partner_store_missing']);
        if ($missing === '') {
            return '';
        }
        return '<div class="partner-store-banner" style="padding:12px 16px;text-align:center;font-size:13.5px;color:#7c2d12;background:#fff7ed;">'
            . 'No AnyCart partner store was found at <strong>' . htmlspecialchars($missing) . '.anycart.lk</strong>.'
            . '</div>';
    }

    $name = $store['business_name'] ?: ($store['full_name'] ?? 'Partner store');
    $hours = trim((string)($store['opening_hours'] ?? ''));
    $verified = ($store['status'] ?? '') === 'verified';
    $note = $verified
        ? 'You are shopping this partner on AnyCart. Layout, cart, checkout, and delivery stay the same.'
        : 'This partner store is saved and waiting for AnyCart approval. Products appear here after verification.';

    $html = '<div class="partner-store-banner" style="padding:14px 16px;background:#FFF6F2;border-bottom:1px solid #F0D2C4;color:#5C4033;">'
        . '<div class="container" style="display:flex;justify-content:space-between;gap:12px;align-items:center;flex-wrap:wrap;">'
        . '<div><div class="partner-banner-label" style="font-size:12px;font-weight:700;letter-spacing:.04em;text-transform:uppercase;color:#F1592A;">AnyCart partner store</div>'
        . '<strong style="font-size:16px;color:#1E1510;">' . htmlspecialchars($name) . '</strong>'
        . '<div class="partner-banner-note" style="font-size:13px;margin-top:2px;color:#5C4033;">' . htmlspecialchars($note) . '</div>';
    if ($hours !== '') {
        $html .= '<div class="partner-banner-hours" style="font-size:12.5px;margin-top:4px;color:#5C4033;"><i class="fas fa-clock"></i> ' . htmlspecialchars($hours) . '</div>';
    }
    $html .= '</div><a class="partner-banner-exit" href="' . htmlspecialchars(partner_store_exit_url()) . '" style="font-weight:700;font-size:13px;text-decoration:none;color:#F1592A;">Back to AnyCart</a>'
        . '</div></div>';
    return $html;
}

function anycart_is_partner_open(array $sup): bool
{
    if (!empty($sup['is_temporarily_closed'])) {
        return false;
    }
    $open = trim((string)($sup['opening_time'] ?? ''));
    $close = trim((string)($sup['closing_time'] ?? ''));
    if ($open === '' || $close === '') {
        return true; // No hours configured -> open by default
    }
    $tz = new DateTimeZone('Asia/Colombo');
    $now = new DateTime('now', $tz);
    $nowTime = $now->format('H:i:s');
    if ($open <= $close) {
        return $nowTime >= $open && $nowTime <= $close;
    }
    // Overnight hours (e.g. 18:00 to 02:00)
    return $nowTime >= $open || $nowTime <= $close;
}

function anycart_partner_hours_label(array $sup): string
{
    $open = trim((string)($sup['opening_time'] ?? ''));
    $close = trim((string)($sup['closing_time'] ?? ''));
    if ($open !== '' && $close !== '') {
        return date('g:i A', strtotime($open)) . ' – ' . date('g:i A', strtotime($close));
    }
    return trim((string)($sup['opening_hours'] ?? '8:00 AM – 9:00 PM'));
}
