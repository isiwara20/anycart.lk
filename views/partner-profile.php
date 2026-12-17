<?php
/**
 * Public Partner Profile Page
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../dal/ProductDAL.php';

$partnerId = (int)($_GET['id'] ?? 0);
if ($partnerId <= 0) {
    header('Location: ' . BASE_URL . 'partners.php');
    exit;
}

try {
    $supplierDAL = new SupplierDAL();
    $partner = $supplierDAL->getPublicPartnerProfile($partnerId);
} catch (Throwable $e) {
    $partner = null;
}

if (!$partner) {
    header('Location: ' . BASE_URL . 'partners.php');
    exit;
}

$partnerName = trim((string)($partner['business_name'] ?? ''));
if ($partnerName === '') {
    $partnerName = trim((string)($partner['full_name'] ?? 'AnyCart Partner'));
}

$logo = '';
if (function_exists('partner_store_logo_path')) {
    $logo = partner_store_logo_path($partner, 'header');
}
if ($logo === '') {
    $logo = trim((string)($partner['header_logo'] ?? $partner['logo'] ?? ''));
}

$slug = trim((string)($partner['subdomain'] ?? ''));
$storeLive = $slug !== '' && ($partner['subdomain_status'] ?? '') === 'active';
$storeUrl = ($storeLive && function_exists('partner_store_entry_url')) ? partner_store_entry_url($slug) : '';

$partnerProducts = [];
try {
    $partnerProducts = (new ProductDAL())->getActiveBySupplierExcept((int)$partner['id'], 0, 12);
} catch (Throwable $e) {
    $partnerProducts = [];
}

$pageTitle = $partnerName . ' - Partner Profile | ' . store_display_name();
$activeNav = 'partners';
require_once __DIR__ . '/partials/header.php';
?>

<style>
.partner-profile-page {
    background: linear-gradient(180deg, #FFF8F4 0%, #ffffff 40%, #FFF6F2 100%);
    padding-bottom: 70px;
}
.partner-profile-hero {
    background: linear-gradient(135deg, #1E1510 0%, #F1592A 60%, #D4471B 100%);
    color: #fff;
    padding: 42px 0 48px;
    margin-bottom: 28px;
}
.partner-profile-hero-inner {
    display: flex;
    gap: 22px;
    align-items: center;
    flex-wrap: wrap;
}
.partner-profile-logo {
    width: 96px;
    height: 96px;
    border-radius: 18px;
    border: 2px solid rgba(255,255,255,0.35);
    background: rgba(255,255,255,0.12);
    object-fit: cover;
}
.partner-profile-logo.fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.8rem;
    font-weight: 800;
}
.partner-profile-hero h1 {
    margin: 0 0 8px;
    font-size: clamp(1.6rem, 3vw, 2.2rem);
    font-weight: 800;
}
.partner-profile-hero p {
    margin: 0;
    opacity: 0.92;
    font-size: 14.5px;
}
.partner-profile-actions {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-top: 16px;
}
.partner-profile-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
}
.partner-profile-btn.primary {
    background: #fff;
    color: #B8380F !important;
}
.partner-profile-btn.ghost {
    background: rgba(255,255,255,0.12);
    color: #fff !important;
    border: 1px solid rgba(255,255,255,0.28);
}
.partner-profile-grid {
    display: grid;
    grid-template-columns: 320px minmax(0, 1fr);
    gap: 22px;
}
.partner-profile-panel {
    background: #fff;
    border: 1px solid #E8ECF1;
    border-radius: 16px;
    padding: 22px;
}
.partner-profile-panel h2 {
    margin: 0 0 14px;
    font-size: 1.05rem;
    color: #1E1510;
}
.partner-profile-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 12px;
}
.partner-profile-list li {
    display: flex;
    gap: 10px;
    font-size: 13.5px;
    color: #475569;
    line-height: 1.5;
}
.partner-profile-list i {
    color: #F1592A;
    width: 16px;
    margin-top: 3px;
}
.partner-products-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.partner-product-card {
    border: 1px solid #E8ECF1;
    border-radius: 12px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    background: #fff;
    transition: transform .2s ease, box-shadow .2s ease;
}
.partner-product-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(30,21,16,.08);
}
.partner-product-card img,
.partner-product-card .ph {
    width: 100%;
    height: 150px;
    object-fit: cover;
    display: block;
    background: #f8fafc;
}
.partner-product-card .ph {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #cbd5e1;
    font-size: 1.6rem;
}
.partner-product-card .body {
    padding: 12px;
}
.partner-product-card h3 {
    margin: 0 0 6px;
    font-size: 13px;
    font-weight: 650;
    color: #1E1510;
    line-height: 1.35;
}
.partner-product-card .price {
    font-size: 14px;
    font-weight: 750;
    color: #F1592A;
}
.partner-empty {
    color: #64748b;
    font-size: 14px;
    padding: 18px 0;
}
@media (max-width: 991px) {
    .partner-profile-grid { grid-template-columns: 1fr; }
    .partner-products-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 560px) {
    .partner-products-grid { grid-template-columns: 1fr; }
}
</style>

<section class="partner-profile-page">
    <div class="partner-profile-hero">
        <div class="container">
            <div class="partner-profile-hero-inner">
                <?php if ($logo !== ''): ?>
                    <img class="partner-profile-logo" src="<?php echo htmlspecialchars(BASE_URL . ltrim($logo, '/')); ?>" alt="<?php echo htmlspecialchars($partnerName); ?>">
                <?php else: ?>
                    <div class="partner-profile-logo fallback"><?php echo htmlspecialchars(strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $partnerName) ?: 'P', 0, 2))); ?></div>
                <?php endif; ?>
                <div style="flex:1; min-width:220px;">
                    <h1><?php echo htmlspecialchars($partnerName); ?></h1>
                    <p>
                        Verified AnyCart Partner
                        <?php if (!empty($partner['district'])): ?>
                            · <?php echo htmlspecialchars($partner['district']); ?>
                        <?php endif; ?>
                        · <?php echo (int)($partner['active_products'] ?? 0); ?> live product<?php echo (int)($partner['active_products'] ?? 0) === 1 ? '' : 's'; ?>
                    </p>
                    <div class="partner-profile-actions">
                        <a class="partner-profile-btn ghost" href="<?php echo BASE_URL; ?>partners.php"><i class="fas fa-arrow-left"></i> All Partners</a>
                        <?php if ($storeLive && $storeUrl !== ''): ?>
                            <a class="partner-profile-btn primary" href="<?php echo htmlspecialchars($storeUrl); ?>"><i class="fas fa-store"></i> Visit Partner Store</a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container">
        <div class="partner-profile-grid">
            <aside class="partner-profile-panel">
                <h2>Partner Profile</h2>
                <ul class="partner-profile-list">
                    <?php if (!empty($partner['full_name'])): ?>
                        <li><i class="fas fa-user"></i><span><?php echo htmlspecialchars($partner['full_name']); ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($partner['supplier_code'])): ?>
                        <li><i class="fas fa-id-badge"></i><span><?php echo htmlspecialchars($partner['supplier_code']); ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($partner['district'])): ?>
                        <li><i class="fas fa-map-marker-alt"></i><span><?php echo htmlspecialchars($partner['district']); ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($partner['address'])): ?>
                        <li><i class="fas fa-location-dot"></i><span><?php echo htmlspecialchars($partner['address']); ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($partner['opening_hours'])): ?>
                        <li><i class="fas fa-clock"></i><span><?php echo htmlspecialchars($partner['opening_hours']); ?></span></li>
                    <?php endif; ?>
                    <?php if (!empty($partner['phone'])): ?>
                        <li><i class="fas fa-phone"></i><span><?php echo htmlspecialchars($partner['phone']); ?></span></li>
                    <?php endif; ?>
                    <?php if ($storeLive): ?>
                        <li><i class="fas fa-globe"></i><span><?php echo htmlspecialchars($slug); ?>.anycart.lk</span></li>
                    <?php endif; ?>
                    <?php if (!empty($partner['verified_at'])): ?>
                        <li><i class="fas fa-check-circle"></i><span>Verified <?php echo htmlspecialchars(date('M Y', strtotime($partner['verified_at']))); ?></span></li>
                    <?php endif; ?>
                </ul>
            </aside>

            <div class="partner-profile-panel">
                <?php
                $isPartnerOpen = anycart_is_partner_open($partner);
                $hoursText = anycart_partner_hours_label($partner);
                ?>
                <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;margin-bottom:14px;">
                    <h2 style="margin:0;"><?php echo htmlspecialchars(t('browse_menu')); ?> — <?php echo htmlspecialchars($partnerName); ?></h2>
                    <span style="padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;background:<?php echo $isPartnerOpen ? '#ecfdf5' : '#fef2f2'; ?>;color:<?php echo $isPartnerOpen ? '#065f46' : '#991b1b'; ?>;border:1px solid <?php echo $isPartnerOpen ? '#86efac' : '#fecaca'; ?>;">
                        <?php echo htmlspecialchars($isPartnerOpen ? t('open_now') : t('closed_now')); ?> (<?php echo htmlspecialchars($hoursText); ?>)
                    </span>
                </div>
                <?php if (!$isPartnerOpen): ?>
                    <div style="padding:12px 14px;border-radius:10px;background:#fef2f2;border:1px solid #fecaca;color:#991b1b;font-size:13px;font-weight:600;margin-bottom:14px;">
                        <i class="fas fa-store-slash"></i> <?php echo htmlspecialchars(t('shop_closed_notice')); ?>
                    </div>
                <?php endif; ?>
                <?php if (empty($partnerProducts)): ?>
                    <div class="partner-empty">No live products from this partner yet.</div>
                <?php else: ?>
                    <div class="partner-products-grid">
                        <?php foreach ($partnerProducts as $p):
                            $inStock = (int)($p['stock'] ?? 0) > 0;
                            $canOrder = $isPartnerOpen && $inStock;
                        ?>
                            <div class="partner-product-card" style="display:flex;flex-direction:column;">
                                <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo htmlspecialchars($p['slug']); ?>" style="text-decoration:none;color:inherit;">
                                    <?php if (!empty($p['image'])): ?>
                                        <img src="<?php echo htmlspecialchars(function_exists('media_image_url') ? media_image_url($p['image']) : (BASE_URL . ltrim($p['image'], '/'))); ?>" alt="<?php echo htmlspecialchars($p['name']); ?>">
                                    <?php else: ?>
                                        <div class="ph"><i class="fas fa-camera"></i></div>
                                    <?php endif; ?>
                                </a>
                                <div class="body" style="flex:1;display:flex;flex-direction:column;justify-content:space-between;">
                                    <div>
                                        <h3><?php echo htmlspecialchars($p['name']); ?></h3>
                                        <div class="price"><?php echo function_exists('format_price') ? format_price($p['price']) : ('LKR ' . number_format((float)$p['price'], 2)); ?></div>
                                        <div style="font-size:11.5px;margin:4px 0 8px;font-weight:600;color:<?php echo $inStock ? '#065f46' : '#dc2626'; ?>;">
                                            <?php echo htmlspecialchars($inStock ? t('in_stock') . ' (' . (int)$p['stock'] . ')' : t('out_of_stock')); ?>
                                        </div>
                                    </div>
                                    <form action="<?php echo BASE_URL; ?>controllers/CartController.php" method="POST">
                                        <input type="hidden" name="action" value="add">
                                        <input type="hidden" name="product_id" value="<?php echo (int)$p['id']; ?>">
                                        <input type="hidden" name="quantity" value="1">
                                        <input type="hidden" name="redirect_url" value="<?php echo htmlspecialchars($_SERVER['REQUEST_URI'] ?? (BASE_URL . 'partners.php')); ?>">
                                        <button type="submit" <?php echo $canOrder ? '' : 'disabled'; ?> style="width:100%;padding:8px 10px;border:0;border-radius:8px;font-size:12px;font-weight:700;cursor:<?php echo $canOrder ? 'pointer' : 'not-allowed'; ?>;background:<?php echo $canOrder ? '#F1592A' : '#cbd5e1'; ?>;color:#fff;">
                                            <i class="fas fa-shopping-cart"></i> <?php echo htmlspecialchars($canOrder ? t('add_to_cart') : ($isPartnerOpen ? t('out_of_stock') : t('closed_now'))); ?>
                                        </button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
