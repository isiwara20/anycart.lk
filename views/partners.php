<?php
/**
 * Public Partners Directory
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';
require_once __DIR__ . '/../dal/ProductDAL.php';

$pageTitle = 'Our Partners - ' . store_display_name();
$activeNav = 'partners';

$typeFilter = strtolower(trim((string)($_GET['type'] ?? 'all')));
$partners = [];
$partnerProductPreviews = [];
try {
    $allPartners = (new SupplierDAL())->getPublicVerifiedPartners(200);
    foreach ($allPartners as $row) {
        $pType = strtolower((string)($row['partner_type'] ?? 'shop'));
        if ($typeFilter === 'restaurant' && $pType !== 'restaurant') {
            continue;
        }
        if ($typeFilter === 'shop' && $pType === 'restaurant') {
            continue;
        }
        $partners[] = $row;
    }
    $productDAL = new ProductDAL();
    foreach ($partners as $partnerRow) {
        $pid = (int)($partnerRow['id'] ?? 0);
        if ($pid <= 0) {
            continue;
        }
        $partnerProductPreviews[$pid] = $productDAL->getActiveBySupplierExcept($pid, 0, 4);
    }
} catch (Throwable $e) {
    $partners = $partners ?: [];
}

require_once __DIR__ . '/partials/header.php';

$partnersBannerPath = '';
$partnersBannerRoot = dirname(__DIR__);
foreach ([
    'assets/images/partners/anycart-partners-banner.webp',
    'assets/images/partners/anycart-partners-banner.jpg',
] as $candidate) {
    if (is_file($partnersBannerRoot . '/' . $candidate)) {
        $partnersBannerPath = $candidate;
        break;
    }
}

function partners_public_logo(?array $partner): string
{
    if (!$partner) {
        return '';
    }
    if (function_exists('partner_store_logo_path')) {
        $path = partner_store_logo_path($partner, 'header');
        if ($path !== '') {
            return $path;
        }
    }
    foreach (['header_logo', 'logo'] as $key) {
        $path = trim((string)($partner[$key] ?? ''));
        if ($path !== '') {
            return $path;
        }
    }
    return '';
}

function partners_display_name(array $partner): string
{
    $name = trim((string)($partner['business_name'] ?? ''));
    if ($name === '') {
        $name = trim((string)($partner['full_name'] ?? ''));
    }
    return $name !== '' ? $name : 'AnyCart Partner';
}
?>

<style>
.partners-page {
    background: linear-gradient(180deg, #FFF8F4 0%, #ffffff 42%, #FFF6F2 100%);
    padding-bottom: 72px;
}
.partners-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, #1E1510 0%, #F1592A 58%, #D4471B 100%);
    color: #fff;
    padding: clamp(48px, 7vw, 84px) 0;
    margin-bottom: 36px;
}
.partners-hero.has-banner {
    background: #1E1510;
}
.partners-hero-media,
.partners-hero-overlay {
    position: absolute;
    inset: 0;
}
.partners-hero-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.partners-hero-overlay {
    background:
        linear-gradient(120deg, rgba(30, 21, 16, 0.88) 0%, rgba(56, 32, 16, 0.72) 48%, rgba(241, 89, 42, 0.55) 100%),
        linear-gradient(180deg, rgba(0, 0, 0, 0.2) 0%, rgba(0, 0, 0, 0.5) 100%);
}
.partners-hero .container {
    position: relative;
    z-index: 2;
}
.partners-hero h1 {
    font-size: clamp(1.8rem, 3.4vw, 2.6rem);
    font-weight: 800;
    margin: 0 0 10px;
    letter-spacing: -0.02em;
}
.partners-hero p {
    margin: 0;
    max-width: 640px;
    font-size: 15px;
    line-height: 1.6;
    opacity: 0.92;
}
.partners-count {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    margin-top: 18px;
    background: rgba(255,255,255,0.14);
    border: 1px solid rgba(255,255,255,0.22);
    border-radius: 999px;
    padding: 7px 14px;
    font-size: 13px;
    font-weight: 600;
}
.partners-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 22px;
}
.partner-card {
    background: #fff;
    border: 1px solid #E8ECF1;
    border-radius: 16px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    min-height: 100%;
    transition: transform .2s ease, box-shadow .2s ease;
}
.partner-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 30px rgba(30, 21, 16, 0.08);
}
.partner-card-top {
    padding: 22px 22px 16px;
    display: flex;
    gap: 16px;
    align-items: center;
    border-bottom: 1px solid #F1F5F9;
}
.partner-logo {
    width: 72px;
    height: 72px;
    border-radius: 14px;
    border: 1px solid #E8ECF1;
    background: #FFF6F2;
    object-fit: cover;
    flex-shrink: 0;
}
.partner-logo-fallback {
    display: flex;
    align-items: center;
    justify-content: center;
    color: #F1592A;
    font-size: 1.4rem;
    font-weight: 800;
}
.partner-card-top h2 {
    margin: 0 0 6px;
    font-size: 1.05rem;
    font-weight: 750;
    color: #1E1510;
    line-height: 1.3;
}
.partner-meta {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.partner-pill {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11.5px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 999px;
    background: #FFF1EA;
    color: #B8380F;
}
.partner-pill.live {
    background: #ECFDF5;
    color: #047857;
}
.partner-card-body {
    padding: 16px 22px 8px;
    flex: 1;
}
.partner-products-preview {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 8px;
    margin: 12px 0 4px;
}
.partner-products-preview a {
    display: block;
    border-radius: 10px;
    overflow: hidden;
    border: 1px solid #F1F5F9;
    background: #FFF8F4;
    aspect-ratio: 1;
}
.partner-products-preview img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.partner-products-preview .ph {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #F1592A;
    font-size: 14px;
}
.partner-card-body p {
    margin: 0 0 10px;
    font-size: 13.5px;
    color: #64748b;
    line-height: 1.55;
}
.partner-profile-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: grid;
    gap: 8px;
}
.partner-profile-list li {
    display: flex;
    gap: 8px;
    align-items: flex-start;
    font-size: 13px;
    color: #475569;
}
.partner-profile-list i {
    color: #F1592A;
    width: 16px;
    margin-top: 2px;
}
.partner-card-actions {
    padding: 16px 22px 22px;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
}
.partner-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    border-radius: 10px;
    padding: 10px 14px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: background .15s ease, color .15s ease;
}
.partner-btn-primary {
    background: #F1592A;
    color: #fff !important;
}
.partner-btn-primary:hover {
    background: #D4471B;
}
.partner-btn-secondary {
    background: #FFF6F2;
    color: #B8380F !important;
    border: 1px solid #F8D3C4;
}
.partner-btn-secondary:hover {
    background: #FFE8DE;
}
.partners-empty {
    background: #fff;
    border: 1px dashed #E8ECF1;
    border-radius: 16px;
    padding: 48px 24px;
    text-align: center;
    color: #64748b;
}
.partners-empty i {
    font-size: 2rem;
    color: #F1592A;
    margin-bottom: 12px;
}
@media (max-width: 991px) {
    .partners-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
}
@media (max-width: 640px) {
    .partners-grid { grid-template-columns: 1fr; }
    .partner-card-top { align-items: flex-start; }
}
</style>

<section class="partners-page">
    <div class="partners-hero<?php echo $partnersBannerPath !== '' ? ' has-banner' : ''; ?>">
        <?php if ($partnersBannerPath !== ''): ?>
        <div class="partners-hero-media" aria-hidden="true">
            <?php echo render_asset_image($partnersBannerPath, [
                'alt' => '',
                'loading' => 'eager',
                'fetchpriority' => 'high',
                'width' => 1920,
                'height' => 720,
            ]); ?>
        </div>
        <div class="partners-hero-overlay" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="container">
            <h1>Our Partners</h1>
            <p>Discover verified Sri Lankan partners on AnyCart. Browse their profiles and visit their dedicated storefronts.</p>
            <div class="partners-count">
                <i class="fas fa-handshake"></i>
                <?php echo count($partners); ?> verified partner<?php echo count($partners) === 1 ? '' : 's'; ?>
            </div>
        </div>
    </div>

    <div class="container">
        <div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:20px;">
            <a href="<?php echo BASE_URL; ?>partners.php" class="partner-btn <?php echo $typeFilter === 'all' ? 'partner-btn-primary' : 'partner-btn-secondary'; ?>" style="flex:0 0 auto;">
                <?php echo htmlspecialchars(t('partners')); ?>
            </a>
            <a href="<?php echo BASE_URL; ?>partners.php?type=restaurant" class="partner-btn <?php echo $typeFilter === 'restaurant' ? 'partner-btn-primary' : 'partner-btn-secondary'; ?>" style="flex:0 0 auto;">
                <i class="fas fa-utensils"></i> <?php echo htmlspecialchars(t('food_restaurants')); ?>
            </a>
            <a href="<?php echo BASE_URL; ?>partners.php?type=shop" class="partner-btn <?php echo $typeFilter === 'shop' ? 'partner-btn-primary' : 'partner-btn-secondary'; ?>" style="flex:0 0 auto;">
                <i class="fas fa-store"></i> <?php echo htmlspecialchars(t('local_shops')); ?>
            </a>
        </div>
        <?php if (empty($partners)): ?>
            <div class="partners-empty">
                <div><i class="fas fa-store"></i></div>
                <h3 style="margin:0 0 8px; color:#1E1510;">No partners listed yet</h3>
                <p style="margin:0 0 18px;">Verified partners will appear here with their logos and store links.</p>
                <a href="<?php echo BASE_URL; ?>become-a-supplier.php" class="partner-btn partner-btn-primary">Become a Partner</a>
            </div>
        <?php else: ?>
            <div class="partners-grid">
                <?php foreach ($partners as $partner): ?>
                    <?php
                    $name = partners_display_name($partner);
                    $logo = partners_public_logo($partner);
                    $slug = trim((string)($partner['subdomain'] ?? ''));
                    $storeLive = $slug !== '' && ($partner['subdomain_status'] ?? '') === 'active';
                    $storeUrl = ($storeLive && function_exists('partner_store_entry_url')) ? partner_store_entry_url($slug) : '';
                    $profileUrl = BASE_URL . 'partner.php?id=' . (int)$partner['id'];
                    $initials = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name) ?: 'P', 0, 2));
                    $hours = trim((string)($partner['opening_hours'] ?? ''));
                    $address = trim((string)($partner['address'] ?? ''));
                    $district = trim((string)($partner['district'] ?? ''));
                    $products = (int)($partner['active_products'] ?? 0);
                    $previewProducts = $partnerProductPreviews[(int)$partner['id']] ?? [];
                    ?>
                    <article class="partner-card">
                        <div class="partner-card-top">
                            <?php if ($logo !== ''): ?>
                                <img class="partner-logo" src="<?php echo htmlspecialchars(BASE_URL . ltrim($logo, '/')); ?>" alt="<?php echo htmlspecialchars($name); ?>">
                            <?php else: ?>
                                <div class="partner-logo partner-logo-fallback"><?php echo htmlspecialchars($initials); ?></div>
                            <?php endif; ?>
                            <div>
                                <h2><?php echo htmlspecialchars($name); ?></h2>
                                <div class="partner-meta">
                                    <?php $isOpen = anycart_is_partner_open($partner); ?>
                                    <span class="partner-pill" style="background:<?php echo $isOpen ? '#ecfdf5' : '#fef2f2'; ?>;color:<?php echo $isOpen ? '#065f46' : '#991b1b'; ?>;border-color:<?php echo $isOpen ? '#86efac' : '#fecaca'; ?>;">
                                        <i class="fas fa-circle" style="font-size:8px;"></i> <?php echo htmlspecialchars($isOpen ? t('open_now') : t('closed_now')); ?>
                                    </span>
                                    <?php if ($district !== ''): ?>
                                        <span class="partner-pill"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($district); ?></span>
                                    <?php endif; ?>
                                    <?php if ($storeLive): ?>
                                        <span class="partner-pill live"><i class="fas fa-check-circle"></i> Live store</span>
                                    <?php endif; ?>
                                    <span class="partner-pill"><i class="fas fa-box-open"></i> <?php echo $products; ?> product<?php echo $products === 1 ? '' : 's'; ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="partner-card-body">
                            <p>Verified AnyCart partner offering authentic Sri Lankan products through the marketplace<?php echo $storeLive ? ' and their own storefront' : ''; ?>.</p>
                            <?php if (!empty($previewProducts)): ?>
                            <div class="partner-products-preview">
                                <?php foreach ($previewProducts as $pp): ?>
                                    <a href="<?php echo BASE_URL; ?>product.php?slug=<?php echo htmlspecialchars($pp['slug']); ?>" title="<?php echo htmlspecialchars($pp['name']); ?>">
                                        <?php if (!empty($pp['image'])): ?>
                                            <img src="<?php echo htmlspecialchars(function_exists('media_image_url') ? media_image_url($pp['image']) : (BASE_URL . ltrim($pp['image'], '/'))); ?>" alt="<?php echo htmlspecialchars($pp['name']); ?>">
                                        <?php else: ?>
                                            <div class="ph"><i class="fas fa-box"></i></div>
                                        <?php endif; ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                            <ul class="partner-profile-list">
                                <?php if ($address !== ''): ?>
                                    <li><i class="fas fa-location-dot"></i><span><?php echo htmlspecialchars($address); ?></span></li>
                                <?php endif; ?>
                                <?php if ($hours !== ''): ?>
                                    <li><i class="fas fa-clock"></i><span><?php echo htmlspecialchars($hours); ?></span></li>
                                <?php endif; ?>
                                <?php if (!empty($partner['supplier_code'])): ?>
                                    <li><i class="fas fa-id-badge"></i><span><?php echo htmlspecialchars($partner['supplier_code']); ?></span></li>
                                <?php endif; ?>
                                <?php if ($storeLive): ?>
                                    <li><i class="fas fa-globe"></i><span><?php echo htmlspecialchars($slug); ?>.anycart.lk</span></li>
                                <?php endif; ?>
                            </ul>
                        </div>
                        <div class="partner-card-actions">
                            <a class="partner-btn partner-btn-secondary" href="<?php echo htmlspecialchars($profileUrl); ?>">
                                <i class="fas fa-user"></i> View Profile
                            </a>
                            <?php if ($storeLive && $storeUrl !== ''): ?>
                                <a class="partner-btn partner-btn-primary" href="<?php echo htmlspecialchars($storeUrl); ?>">
                                    <i class="fas fa-store"></i> Visit Store
                                </a>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
