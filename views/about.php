<?php
require_once __DIR__ . '/../config/app.php';

$aboutBannerPath = '';
$aboutStoryImagePath = '';
$aboutBannerRoot = dirname(__DIR__);

foreach ([
    'assets/images/about/anycart-about-banner.webp',
    'assets/images/about/anycart-about-banner.jpg',
    'assets/images/about/ezymart-about-banner.webp',
    'assets/images/about/ezymart-about-banner.jpg',
    'assets/images/about/ezymart-about-banner.png',
] as $candidate) {
    if (is_file($aboutBannerRoot . '/' . $candidate)) {
        $aboutBannerPath = $candidate;
        break;
    }
}

foreach (['assets/images/about/ezymart-skincare-collection.webp', 'assets/images/about/ezymart-skincare-collection.png', 'assets/images/about/ezymart-beauty-store.webp'] as $candidate) {
    if (is_file($aboutBannerRoot . '/' . $candidate)) {
        $aboutStoryImagePath = $candidate;
        break;
    }
}

$partnerIdentity = (function_exists('partner_store_display_identity') ? partner_store_display_identity() : null);
$isPartnerStore = is_array($partnerIdentity);

if ($isPartnerStore) {
    $storeName = $partnerIdentity['name'];
    $tagline = $partnerIdentity['tagline'];
    $ownerCompany = $partnerIdentity['owner_company'];
    $ownerName = '';
    $ownerTitle = '';
    $address = $partnerIdentity['address'];
    $email = $partnerIdentity['email'];
    $whatsapp = $partnerIdentity['whatsapp'];
    $phones = $partnerIdentity['phones'];
    $businessReg = '';
    $partnerHours = $partnerIdentity['opening_hours'];
    $partnerContactName = $partnerIdentity['owner_name'];
    $partnerDistrict = $partnerIdentity['district'];
    $aboutHeroLead = $storeName . ' is a verified partner store on AnyCart. Shop their products online and get them delivered through the AnyCart network across Sri Lanka.';
    $aboutStoryLead = $storeName . ' serves local shoppers with quality products and reliable fulfilment through AnyCart.';
    $aboutStoryBody = ($partnerContactName !== '' ? ('Led by ' . $partnerContactName . ', ') : '')
        . $storeName
        . ($partnerDistrict !== '' ? (' in ' . $partnerDistrict) : '')
        . ' offers a curated selection for everyday shopping. Orders placed on this storefront are handled with partner care and AnyCart delivery support.';
} else {
    $storeName = store_display_name();
    $tagline = store_tagline();
    $ownerCompany = store_owner_company();
    $ownerName = store_owner_name();
    $ownerTitle = store_owner_title();
    $address = store_address();
    $email = store_email();
    $whatsapp = store_whatsapp();
    $phones = store_phones();
    $businessReg = store_business_reg();
    $partnerHours = '';
    $partnerContactName = '';
    $partnerDistrict = '';
    $aboutHeroLead = $storeName . ' is your reliable e-commerce destination, bringing a diverse range of top-quality products directly to you across Sri Lanka. We serve shoppers with guaranteed authenticity, exceptional customer support, and fast, dependable doorstep delivery.';
    $aboutStoryLead = $storeName . ' was built to serve shoppers who want more than just products. We focus on a reliable buying experience, clear product presentation, and a store that keeps up with what customers actually need today.';
    $aboutStoryBody = ($ownerCompany !== '' ? ('Operated by ' . $ownerCompany . ', ') : '')
        . 'our store brings you an extensive selection of trusted essentials and premium goods directly to your doorstep. We are committed to uncompromised quality, competitive prices, and delightful shopping from start to finish.';
}

$pageTitle = 'About Us - ' . $storeName;
require_once __DIR__ . '/partials/header.php';
?>

<style>
.etr-about-page {
    background: linear-gradient(180deg, #FFFCFA 0%, #ffffff 38%, #FFF6F2 100%);
}
.etr-about-hero {
    position: relative;
    overflow: hidden;
    background: linear-gradient(135deg, rgba(36, 23, 14, 0.95) 0%, rgba(241, 89, 42, 0.93) 55%, rgba(212, 175, 55, 0.92) 100%);
    color: #fff;
    padding: clamp(56px, 8vw, 92px) 0;
}
.etr-about-hero.has-banner {
    background: #24170E;
}
.etr-about-hero-media,
.etr-about-hero-overlay {
    position: absolute;
    inset: 0;
}
.etr-about-hero-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.etr-about-hero-overlay {
    background:
        linear-gradient(120deg, rgba(40, 16, 3, 0.84) 0%, rgba(84, 31, 6, 0.7) 35%, rgba(241, 89, 42, 0.46) 100%),
        linear-gradient(180deg, rgba(0, 0, 0, 0.18), rgba(0, 0, 0, 0.45));
}
.etr-about-hero .container {
    position: relative;
    z-index: 2;
}
.etr-about-hero-grid {
    display: grid;
    grid-template-columns: minmax(0, 1.4fr) minmax(280px, 0.9fr);
    gap: 28px;
    align-items: center;
}
.etr-about-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 8px 16px;
    border-radius: 999px;
    border: 1px solid rgba(255, 255, 255, 0.24);
    background: rgba(255, 255, 255, 0.12);
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 18px;
}
.etr-about-hero h1 {
    font-size: clamp(1.75rem, 2.5vw, 2.3rem);
    line-height: 1.18;
    margin: 0 0 14px;
    font-weight: 800;
}
.etr-about-hero h1 span {
    color: #F2E7D5;
}
.etr-about-hero p {
    max-width: 680px;
    color: rgba(255, 255, 255, 0.9);
    font-size: clamp(13.5px, 1.1vw, 14.5px);
    line-height: 1.7;
    margin: 0 0 22px;
}
.etr-about-hero-actions {
    display: flex;
    gap: 12px;
    flex-wrap: wrap;
}
.etr-about-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 13px 22px;
    border-radius: 12px;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: transform 0.2s ease, box-shadow 0.2s ease, background 0.2s ease;
}
.etr-about-btn:hover {
    transform: translateY(-2px);
}
.etr-about-btn.primary {
    background: #fff;
    color: #F1592A;
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.16);
}
.etr-about-btn.secondary {
    background: rgba(255, 255, 255, 0.12);
    color: #fff;
    border: 1px solid rgba(255, 255, 255, 0.26);
}
.etr-about-highlight {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.18);
    border-radius: 22px;
    padding: 24px;
    backdrop-filter: blur(6px);
    box-shadow: 0 18px 40px rgba(0, 0, 0, 0.12);
}
.etr-about-highlight h3 {
    margin: 0 0 14px;
    font-size: 18px;
    font-weight: 800;
}
.etr-about-highlight-list {
    display: grid;
    gap: 12px;
}
.etr-about-highlight-item {
    display: flex;
    gap: 12px;
    align-items: flex-start;
}
.etr-about-highlight-item i {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 10px;
    background: rgba(255, 255, 255, 0.16);
    display: flex;
    align-items: center;
    justify-content: center;
}
.etr-about-highlight-item strong {
    display: block;
    font-size: 13px;
    margin-bottom: 2px;
}
.etr-about-highlight-item span {
    display: block;
    color: rgba(255, 255, 255, 0.82);
    font-size: 12px;
    line-height: 1.6;
}
.etr-about-stats {
    margin-top: -34px;
    position: relative;
    z-index: 3;
}
.etr-about-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-stat {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 16px 14px;
    display: flex;
    align-items: center;
    gap: 12px;
    box-shadow: 0 12px 30px rgba(241, 89, 42, 0.08);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.etr-about-stat:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(241, 89, 42, 0.12);
    border-color: #E6B567;
}
.etr-about-stat-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    background: linear-gradient(135deg, #FFF8EF 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #F1592A;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
    flex-shrink: 0;
}
.etr-about-stat-info {
    display: flex;
    flex-direction: column;
    min-width: 0;
}
.etr-about-stat-info strong {
    font-size: 1.25rem;
    line-height: 1.15;
    color: #1E1510;
    font-weight: 800;
    letter-spacing: -0.01em;
}
.etr-about-stat-info span {
    font-size: 11px;
    color: #7D6B5E;
    font-weight: 600;
    line-height: 1.3;
    margin-top: 2px;
}
.etr-about-body {
    padding: 56px 0 80px;
}
.etr-about-section + .etr-about-section {
    margin-top: 56px;
}
/* ===== Modern Editorial Story Showcase ===== */
.etr-about-story-showcase {
    display: grid;
    grid-template-columns: minmax(0, 44%) minmax(0, 56%);
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 24px;
    box-shadow: 0 16px 44px rgba(241, 89, 42, 0.08);
    overflow: hidden;
    align-items: stretch;
}
.etr-about-story-visual {
    position: relative;
    background: #FAF5EE;
    min-height: 380px;
    height: 100%;
    overflow: hidden;
}
.etr-about-story-visual picture,
.etr-about-story-visual img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center;
    display: block;
}
.etr-about-story-visual::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, transparent 65%, rgba(30, 21, 16, 0.65) 100%);
    pointer-events: none;
}
.etr-about-story-badge {
    position: absolute;
    bottom: 20px;
    left: 20px;
    z-index: 2;
    display: flex;
    align-items: center;
    gap: 10px;
    background: rgba(30, 21, 16, 0.85);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(212, 175, 55, 0.4);
    padding: 8px 16px;
    border-radius: 12px;
    color: #fff;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.25);
}
.etr-about-story-badge i {
    color: #FF7A45;
    font-size: 18px;
}
.etr-about-story-badge strong {
    display: block;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.02em;
    color: #fff;
    line-height: 1.2;
}
.etr-about-story-badge span {
    font-size: 10px;
    color: #FFE5D8;
    line-height: 1.2;
}
.etr-about-story-body {
    padding: clamp(28px, 4vw, 44px);
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.etr-about-story-body h2 {
    margin: 0 0 14px;
    font-size: clamp(1.35rem, 2.5vw, 1.85rem);
    line-height: 1.22;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-story-body p {
    color: #555;
    font-size: 13.5px;
    line-height: 1.75;
    margin: 0 0 12px;
}
.etr-about-story-points {
    display: grid;
    gap: 10px;
    margin-top: 16px;
}
.etr-about-story-point {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    background: #FFFBF7;
    border: 1px solid #FFEFE6;
    border-radius: 12px;
    padding: 12px 16px;
    transition: transform 0.2s, border-color 0.2s;
}
.etr-about-story-point:hover {
    transform: translateX(4px);
    border-color: #F1DEC9;
}
.etr-about-point-icon {
    width: 28px;
    height: 28px;
    min-width: 28px;
    border-radius: 50%;
    background: #FFF6F2;
    border: 1px solid #FFE5D8;
    color: #F1592A;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 12px;
    margin-top: 2px;
}
.etr-about-story-point div {
    font-size: 13px;
    color: #444;
    line-height: 1.55;
}
.etr-about-story-point strong {
    color: #1E1510;
}
.etr-about-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 20px;
    box-shadow: 0 14px 36px rgba(241, 89, 42, 0.08);
    overflow: hidden;
}
.etr-about-copy {
    padding: 0;
}
.etr-about-eyebrow {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #F1592A;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    margin-bottom: 12px;
}
.etr-about-copy h2,
.etr-about-center-head h2 {
    margin: 0 0 14px;
    font-size: clamp(1.35rem, 2.2vw, 1.75rem);
    line-height: 1.25;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-copy p,
.etr-about-center-head p {
    color: #5f5f5f;
    font-size: 14px;
    line-height: 1.85;
    margin: 0 0 14px;
}
.etr-about-story-points {
    display: grid;
    gap: 12px;
    margin-top: 20px;
}
.etr-about-story-point {
    display: flex;
    gap: 12px;
    align-items: flex-start;
    background: #fff7f2;
    border: 1px solid #FFE7D9;
    border-radius: 14px;
    padding: 14px 16px;
}
.etr-about-story-point i {
    color: #F1592A;
    margin-top: 2px;
}
.etr-about-center-head {
    max-width: 700px;
    text-align: center;
    margin: 0 auto 28px;
}
.etr-about-pillars {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 18px;
}
.etr-about-mini-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 22px;
    box-shadow: 0 12px 30px rgba(241, 89, 42, 0.06);
}
.etr-about-mini-card i {
    width: 46px;
    height: 46px;
    border-radius: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #FFF1E9;
    color: #F1592A;
    font-size: 18px;
    margin-bottom: 16px;
}
.etr-about-mini-card h3 {
    margin: 0 0 10px;
    font-size: 17px;
    color: #1f1f1f;
    font-weight: 700;
}
.etr-about-mini-card p {
    margin: 0;
    color: #666;
    font-size: 13px;
    line-height: 1.75;
}

/* ===== Contact Grid Dedicated Styling ===== */
.etr-about-contact-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-contact {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 20px 18px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 8px 24px rgba(241, 89, 42, 0.05);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.etr-about-contact:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(241, 89, 42, 0.12);
    border-color: #E6B567;
}
.etr-about-contact-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF9F3 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #F1592A;
    font-size: 17px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(241, 89, 42, 0.08);
}
.etr-about-contact-body {
    flex: 1;
    min-width: 0;
}
.etr-about-contact-body h3 {
    margin: 0 0 5px;
    font-size: 15px;
    font-weight: 700;
    color: #1E1510;
    line-height: 1.3;
}
.etr-about-contact-body p,
.etr-about-contact-body a,
.etr-about-contact-body span {
    margin: 0;
    color: #665c54;
    font-size: 12.5px;
    line-height: 1.55;
    text-decoration: none;
    display: inline-block;
}
.etr-about-contact-body a {
    color: #F1592A;
    font-weight: 600;
    transition: color 0.2s ease;
}
.etr-about-contact-body a:hover {
    color: #8C5B09;
    text-decoration: underline;
}
.etr-about-contact-links {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.etr-about-contact-links a {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.etr-about-contact-links a.etr-about-wa-link {
    color: #1b8e49;
}
.etr-about-contact-links a.etr-about-wa-link:hover {
    color: #126332;
}

/* ===== Export Categories Dedicated Styling ===== */
.etr-about-categories {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
}
.etr-about-category {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 18px 16px;
    display: flex;
    align-items: flex-start;
    gap: 14px;
    box-shadow: 0 8px 24px rgba(241, 89, 42, 0.05);
    text-decoration: none !important;
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    position: relative;
    overflow: hidden;
}
.etr-about-category:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 34px rgba(241, 89, 42, 0.12);
    border-color: #E6B567;
}
.etr-about-category-icon {
    width: 44px;
    height: 44px;
    min-width: 44px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF9F3 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #F1592A;
    font-size: 17px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(241, 89, 42, 0.08);
}
.etr-about-category-body {
    flex: 1;
    min-width: 0;
}
.etr-about-category-body h3 {
    margin: 0 0 5px;
    font-size: 15px;
    font-weight: 700;
    color: #1E1510;
    line-height: 1.3;
}
.etr-about-category-body p {
    margin: 0;
    color: #665c54;
    font-size: 12.5px;
    line-height: 1.55;
}
.etr-about-category-arrow {
    align-self: center;
    color: #FF7A45;
    font-size: 13px;
    margin-left: 4px;
    flex-shrink: 0;
    transition: transform 0.2s ease, color 0.2s ease;
}
.etr-about-category:hover .etr-about-category-arrow {
    transform: translateX(3px);
    color: #F1592A;
}

/* ===== Values Section Dedicated Styling ===== */
.etr-about-values {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
}
.etr-about-value-card {
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 18px;
    padding: 22px 20px;
    display: flex;
    align-items: flex-start;
    gap: 16px;
    box-shadow: 0 10px 28px rgba(241, 89, 42, 0.06);
    transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
    position: relative;
    overflow: hidden;
}
.etr-about-value-card::before {
    content: '';
    position: absolute;
    left: 0;
    top: 0;
    bottom: 0;
    width: 4px;
    background: linear-gradient(180deg, #F1592A 0%, #FF7A45 100%);
    opacity: 0;
    transition: opacity 0.2s ease;
}
.etr-about-value-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 16px 36px rgba(241, 89, 42, 0.12);
    border-color: #E6B567;
}
.etr-about-value-card:hover::before {
    opacity: 1;
}
.etr-about-value-icon {
    width: 46px;
    height: 46px;
    min-width: 46px;
    border-radius: 13px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #FFF9F3 0%, #FAF0E2 100%);
    border: 1px solid #F1E2CE;
    color: #F1592A;
    font-size: 18px;
    flex-shrink: 0;
    box-shadow: 0 4px 12px rgba(241, 89, 42, 0.08);
}
.etr-about-value-body {
    flex: 1;
    min-width: 0;
}
.etr-about-value-body h3 {
    margin: 0 0 6px;
    font-size: 16px;
    font-weight: 700;
    color: #1E1510;
    line-height: 1.3;
}
.etr-about-value-body p {
    margin: 0;
    color: #665c54;
    font-size: 13px;
    line-height: 1.65;
}
.etr-about-contact a:hover {
    color: #F1592A;
}
.etr-about-leader-card {
    display: grid;
    grid-template-columns: 190px minmax(0, 1fr);
    overflow: hidden;
    max-width: 900px;
    margin: 0 auto;
    align-items: flex-start;
    padding: 28px 30px;
    gap: 24px;
    background: #fff;
    border: 1px solid #FFE7D9;
    border-radius: 20px;
    box-shadow: 0 12px 32px rgba(241, 89, 42, 0.06);
}
.etr-about-leader-visual {
    background: transparent;
    display: flex;
    align-items: flex-start;
    justify-content: center;
    padding: 0;
    border: none;
}
.etr-about-leader-visual img {
    width: 180px;
    height: 225px;
    max-width: 180px;
    max-height: 225px;
    object-fit: cover;
    border-radius: 14px;
    border: none;
    box-shadow: none;
    display: block;
}
.etr-about-leader-copy {
    padding: 0;
}
.etr-about-leader-label {
    display: inline-block;
    color: #F1592A;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    margin-bottom: 8px;
}
.etr-about-leader-copy h3 {
    margin: 0 0 6px;
    font-size: 1.5rem;
    color: #1f1f1f;
    font-weight: 800;
}
.etr-about-leader-meta {
    color: #6d6d6d;
    font-size: 12.5px;
    line-height: 1.6;
    margin-bottom: 14px;
}
.etr-about-leader-copy p {
    color: #5f5f5f;
    font-size: 13.5px;
    line-height: 1.75;
    margin: 0 0 10px;
}
.etr-about-signature {
    margin-top: 18px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 14px;
    flex-wrap: wrap;
    padding-top: 18px;
    border-top: 1px solid #F5DFD2;
}
.etr-about-signature strong {
    display: block;
    color: #1f1f1f;
    font-size: 14px;
}
.etr-about-signature span {
    color: #6d6d6d;
    font-size: 12px;
}
.etr-about-signature img {
    max-height: 42px;
    width: auto;
}
.etr-about-cta {
    background: linear-gradient(135deg, #1E1510 0%, #2E1B10 40%, #5C3512 75%, #8C5B09 100%);
    border: 1px solid rgba(212, 175, 55, 0.35);
    color: #fff;
    border-radius: 24px;
    padding: 38px 28px;
    text-align: center;
    box-shadow: 0 16px 38px rgba(30, 21, 16, 0.22);
    position: relative;
    overflow: hidden;
}
.etr-about-cta::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 85% 20%, rgba(212, 175, 55, 0.15), transparent 50%);
    pointer-events: none;
}
.etr-about-cta h2 {
    margin: 0 0 10px;
    font-size: clamp(1.35rem, 2.2vw, 1.8rem);
    font-weight: 800;
    color: #FFF8EE;
    letter-spacing: -0.01em;
}
.etr-about-cta p {
    margin: 0 auto 20px;
    max-width: 620px;
    color: rgba(255, 245, 235, 0.88);
    line-height: 1.7;
    font-size: 13.5px;
}
.etr-about-cta .etr-about-btn.primary {
    background: #F1592A;
    border: 1px solid #F1592A;
    color: #fff;
    box-shadow: 0 6px 18px rgba(241, 89, 42, 0.35);
}
.etr-about-cta .etr-about-btn.primary:hover {
    background: #966308;
    border-color: #966308;
}
.etr-about-cta .etr-about-btn.secondary {
    background: rgba(255, 255, 255, 0.12);
    border: 1px solid rgba(255, 255, 255, 0.28);
    color: #fff;
}
.etr-about-cta .etr-about-btn.secondary:hover {
    background: rgba(255, 255, 255, 0.22);
}
@media (max-width: 992px) {
    .etr-about-hero-grid,
    .etr-about-grid,
    .etr-about-pillars,
    .etr-about-contact-grid {
        grid-template-columns: 1fr;
    }
    .etr-about-categories {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .etr-about-leader-card {
        grid-template-columns: 140px minmax(0, 1fr);
        gap: 18px;
        padding: 20px 22px;
    }
    .etr-about-leader-visual {
        padding: 0;
        border: none;
    }
    .etr-about-leader-visual img {
        width: 140px;
        height: 180px;
        max-width: 140px;
        max-height: 180px;
        border-radius: 14px;
        border: none;
        box-shadow: none;
    }
    .etr-about-leader-copy {
        padding: 0;
    }
    .etr-about-story-showcase {
        grid-template-columns: 1fr;
    }
    .etr-about-story-visual {
        min-height: 240px;
        height: 240px;
    }
    .etr-about-story-body {
        padding: 26px 20px;
    }
    .etr-about-values {
        grid-template-columns: 1fr;
    }
}
@media (max-width: 768px) {
    .etr-about-leader-card {
        grid-template-columns: 110px minmax(0, 1fr) !important;
        gap: 14px !important;
        padding: 16px !important;
        align-items: flex-start !important;
    }
    .etr-about-leader-visual {
        padding: 0 !important;
        border: none !important;
        background: transparent !important;
    }
    .etr-about-leader-visual img {
        width: 110px !important;
        height: 140px !important;
        max-width: 110px !important;
        max-height: 140px !important;
        border-radius: 12px !important;
        border: none !important;
        box-shadow: none !important;
    }
    .etr-about-leader-copy {
        padding: 0 !important;
        text-align: left !important;
    }
    .etr-about-hero {
        padding: 38px 0 34px !important;
    }
    .etr-about-badge {
        font-size: 10px !important;
        padding: 6px 12px !important;
        margin-bottom: 12px !important;
    }
    .etr-about-hero h1 {
        font-size: 1.55rem !important;
        line-height: 1.2 !important;
        margin-bottom: 10px !important;
    }
    .etr-about-hero p {
        font-size: 13px !important;
        line-height: 1.6 !important;
    }
    .etr-about-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 12px;
    }
    .etr-about-stat {
        padding: 13px 12px;
    }
    .etr-about-center-head h2 {
        font-size: 1.3rem !important;
        line-height: 1.25 !important;
    }
    .etr-about-center-head p {
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-about-story-copy h2 {
        font-size: 1.3rem !important;
        line-height: 1.25 !important;
    }
    .etr-about-story-copy p {
        font-size: 12.5px !important;
        line-height: 1.6 !important;
    }
    .etr-about-value-card {
        padding: 15px 16px;
        gap: 14px;
        border-radius: 15px;
    }
    .etr-about-value-icon {
        width: 40px;
        height: 40px;
        min-width: 40px;
        font-size: 16px;
        border-radius: 11px;
    }
    .etr-about-value-body h3 {
        font-size: 14.5px !important;
        margin-bottom: 4px;
    }
    .etr-about-value-body p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-about-category h3 {
        font-size: 14px !important;
    }
    .etr-about-category p {
        font-size: 12px !important;
        line-height: 1.5 !important;
    }
    .etr-about-cta h2 {
        font-size: 1.25rem !important;
    }
    .etr-about-cta p {
        font-size: 12.5px !important;
    }
    .etr-about-btn {
        padding: 9px 16px !important;
        font-size: 12px !important;
    }
}
@media (max-width: 520px) {
    .etr-about-story-visual {
        min-height: 185px;
        height: 185px;
    }
    .etr-about-story-badge {
        bottom: 12px;
        left: 12px;
        padding: 6px 12px;
        gap: 8px;
    }
    .etr-about-story-badge i {
        font-size: 15px;
    }
    .etr-about-story-badge strong {
        font-size: 11px;
    }
    .etr-about-story-badge span {
        font-size: 9px;
    }
    .etr-about-story-body {
        padding: 18px 14px;
    }
    .etr-about-story-point {
        padding: 10px 12px;
        gap: 10px;
    }
    .etr-about-point-icon {
        width: 24px;
        height: 24px;
        min-width: 24px;
        font-size: 10px;
    }
    .etr-about-story-point div {
        font-size: 12px;
    }
    .etr-about-hero {
        padding: 28px 0 24px !important;
    }
    .etr-about-hero h1 {
        font-size: 1.3rem !important;
        line-height: 1.22 !important;
    }
    .etr-about-hero p {
        font-size: 12px !important;
        line-height: 1.55 !important;
    }
    .etr-about-stats {
        margin-top: -18px !important;
    }
    .etr-about-stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr)) !important;
        gap: 8px !important;
    }
    .etr-about-stat {
        padding: 9px 8px !important;
        border-radius: 12px !important;
        gap: 8px !important;
    }
    .etr-about-stat-icon {
        width: 32px !important;
        height: 32px !important;
        min-width: 32px !important;
        font-size: 13px !important;
        border-radius: 8px !important;
    }
    .etr-about-stat-info strong {
        font-size: 0.92rem !important;
        line-height: 1.15 !important;
    }
    .etr-about-stat-info span {
        font-size: 9px !important;
        line-height: 1.25 !important;
        margin-top: 1px !important;
    }
    .etr-about-values {
        gap: 10px !important;
    }
    .etr-about-value-card {
        padding: 12px 14px !important;
        border-radius: 14px !important;
        gap: 12px !important;
        background: #fff !important;
        border: 1px solid #FFE7D9 !important;
        border-left: 3.5px solid #F1592A !important;
        box-shadow: 0 4px 16px rgba(241, 89, 42, 0.05) !important;
        align-items: flex-start !important;
    }
    .etr-about-value-card::before {
        display: none !important;
    }
    .etr-about-value-icon {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        margin-top: 1px !important;
        box-shadow: none !important;
    }
    .etr-about-value-body h3 {
        font-size: 13.5px !important;
        margin: 0 0 3px !important;
        line-height: 1.25 !important;
        font-weight: 700 !important;
        color: #1E1510 !important;
    }
    .etr-about-value-body p {
        font-size: 11px !important;
        line-height: 1.45 !important;
        color: #6a625b !important;
        margin: 0 !important;
    }
    .etr-about-pillars {
        gap: 10px !important;
    }
    .etr-about-mini-card {
        padding: 12px 14px !important;
        border-radius: 14px !important;
        gap: 12px !important;
        display: flex !important;
        align-items: flex-start !important;
        border-left: 3.5px solid #FF7A45 !important;
    }
    .etr-about-mini-card i {
        width: 36px !important;
        height: 36px !important;
        min-width: 36px !important;
        border-radius: 10px !important;
        font-size: 14px !important;
        margin-bottom: 0 !important;
        margin-top: 1px !important;
        flex-shrink: 0 !important;
    }
    .etr-about-mini-card h3 {
        font-size: 13.5px !important;
        margin: 0 0 3px !important;
    }
    .etr-about-mini-card p {
        font-size: 11px !important;
        line-height: 1.45 !important;
    }
    .etr-about-categories {
        grid-template-columns: 1fr !important;
        gap: 9px !important;
    }
    .etr-about-category {
        padding: 11px 12px !important;
        border-radius: 13px !important;
        gap: 11px !important;
        align-items: center !important;
        border-left: 3.5px solid #F1592A !important;
    }
    .etr-about-category-icon {
        width: 35px !important;
        height: 35px !important;
        min-width: 35px !important;
        border-radius: 9px !important;
        font-size: 13.5px !important;
        box-shadow: none !important;
    }
    .etr-about-category-body h3 {
        font-size: 13px !important;
        margin: 0 0 2px !important;
        line-height: 1.25 !important;
    }
    .etr-about-category-body p {
        font-size: 10.5px !important;
        line-height: 1.35 !important;
        color: #6a625b !important;
    }
    .etr-about-category-arrow {
        font-size: 11px !important;
        margin-left: 4px !important;
    }
    .etr-about-leader-card {
        grid-template-columns: 85px minmax(0, 1fr) !important;
        gap: 12px !important;
        padding: 14px 12px !important;
        border-radius: 14px !important;
        align-items: flex-start !important;
    }
    .etr-about-leader-visual {
        padding: 0 !important;
        background: transparent !important;
        border: none !important;
    }
    .etr-about-leader-visual img {
        width: 85px !important;
        height: 110px !important;
        max-width: 85px !important;
        max-height: 110px !important;
        border-radius: 10px !important;
        border: none !important;
        box-shadow: none !important;
    }
    .etr-about-leader-copy {
        padding: 0 !important;
        text-align: left !important;
    }
    .etr-about-leader-label {
        font-size: 9.5px !important;
        margin-bottom: 2px !important;
    }
    .etr-about-leader-copy h3 {
        font-size: 1.15rem !important;
        margin-bottom: 2px !important;
        line-height: 1.2 !important;
    }
    .etr-about-leader-meta {
        font-size: 10px !important;
        margin-bottom: 6px !important;
        line-height: 1.35 !important;
    }
    .etr-about-leader-copy p {
        font-size: 10.5px !important;
        line-height: 1.45 !important;
        margin-bottom: 6px !important;
        text-align: left !important;
    }
    .etr-about-signature {
        margin-top: 6px !important;
        padding-top: 6px !important;
        flex-direction: column !important;
        align-items: flex-start !important;
        gap: 4px !important;
    }
    .etr-about-signature strong {
        font-size: 11.5px !important;
    }
    .etr-about-signature span {
        font-size: 9.5px !important;
    }
    .etr-about-signature img {
        max-height: 26px !important;
    }
    .etr-about-contact-grid {
        gap: 9px !important;
    }
    .etr-about-contact {
        padding: 11px 12px !important;
        border-radius: 13px !important;
        gap: 11px !important;
        align-items: center !important;
        border-left: 3.5px solid #F1592A !important;
    }
    .etr-about-contact-icon {
        width: 35px !important;
        height: 35px !important;
        min-width: 35px !important;
        border-radius: 9px !important;
        font-size: 13.5px !important;
        box-shadow: none !important;
    }
    .etr-about-contact-body h3 {
        font-size: 13px !important;
        margin: 0 0 2px !important;
        line-height: 1.25 !important;
    }
    .etr-about-contact-body p,
    .etr-about-contact-body a,
    .etr-about-contact-body span {
        font-size: 11px !important;
        line-height: 1.4 !important;
    }
    .etr-about-center-head h2,
    .etr-about-story-copy h2 {
        font-size: 1.15rem !important;
    }
    .etr-about-hero-actions {
        flex-direction: column;
        align-items: stretch;
    }
    .etr-about-btn {
        justify-content: center;
    }
}
</style>

<div class="etr-about-page">
    <header class="etr-about-hero<?php echo $aboutBannerPath !== '' ? ' has-banner' : ''; ?>">
        <?php if ($aboutBannerPath !== ''): ?>
        <div class="etr-about-hero-media" aria-hidden="true">
            <?php echo render_asset_image($aboutBannerPath, [
                'alt' => '',
                'loading' => 'eager',
                'fetchpriority' => 'high',
                'width' => 1920,
                'height' => 720,
            ]); ?>
        </div>
        <div class="etr-about-hero-overlay" aria-hidden="true"></div>
        <?php endif; ?>
        <div class="container">
            <div class="etr-about-hero-grid">
                <div>
                    <span class="etr-about-badge"><i class="fas fa-<?php echo $isPartnerStore ? 'store' : 'truck-fast'; ?>"></i> <?php echo htmlspecialchars($tagline); ?></span>
                    <h1><?php echo $isPartnerStore ? 'About <span>' . htmlspecialchars($storeName) . '</span>' : 'Quality Shopping Delivered <span>Right at Your Doorstep</span>'; ?></h1>
                    <p><?php echo htmlspecialchars($aboutHeroLead); ?></p>
                    <div class="etr-about-hero-actions">
                        <a href="<?php echo BASE_URL; ?>shop.php" class="etr-about-btn primary"><i class="fas fa-shopping-bag"></i> Explore Products</a>
                        <a href="<?php echo BASE_URL; ?>contact.php" class="etr-about-btn secondary"><i class="fas fa-envelope"></i> Contact Our Team</a>
                    </div>
                </div>
                <div class="etr-about-highlight">
                    <h3><?php echo $isPartnerStore ? 'Why shop ' . htmlspecialchars($storeName) : 'Why Shoppers Choose ' . htmlspecialchars($storeName); ?></h3>
                    <div class="etr-about-highlight-list">
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-check-circle"></i>
                            <div>
                                <strong><?php echo $isPartnerStore ? 'Verified Partner Store' : '100% Genuine Quality'; ?></strong>
                                <span><?php echo $isPartnerStore ? 'Approved on AnyCart with trusted local store products.' : 'Curated products meeting high quality and satisfaction standards.'; ?></span>
                            </div>
                        </div>
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-shipping-fast"></i>
                            <div>
                                <strong><?php echo $isPartnerStore ? 'AnyCart Delivery' : 'Delivery available within 10 KM of Deniyaya.'; ?></strong>
                                <span><?php echo $isPartnerStore ? 'Orders delivered through the AnyCart fulfilment network.' : 'Prompt doorstep delivery within a 10 KM radius around Deniyaya.'; ?></span>
                            </div>
                        </div>
                        <div class="etr-about-highlight-item">
                            <i class="fas fa-headset"></i>
                            <div>
                                <strong><?php echo $isPartnerStore ? 'Direct Store Contact' : 'Dedicated Customer Support'; ?></strong>
                                <span><?php echo $isPartnerStore ? 'Reach this partner easily by phone, email, or message.' : 'Friendly hotline and WhatsApp assistance for all your shopping needs.'; ?></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <div class="container etr-about-stats">
        <div class="etr-about-stats-grid">
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-shield-alt"></i></div>
                <div class="etr-about-stat-info">
                    <strong>100%</strong>
                    <span>Authentic Products</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-shipping-fast"></i></div>
                <div class="etr-about-stat-info">
                    <strong>Fast</strong>
                    <span><?php echo htmlspecialchars(t('delivery_area_banner')); ?></span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-tags"></i></div>
                <div class="etr-about-stat-info">
                    <strong>Best</strong>
                    <span>Value &amp; Deals</span>
                </div>
            </div>
            <div class="etr-about-stat">
                <div class="etr-about-stat-icon"><i class="fas fa-thumbs-up"></i></div>
                <div class="etr-about-stat-info">
                    <strong>Top Rated</strong>
                    <span>Customer Service</span>
                </div>
            </div>
        </div>
    </div>

    <section class="etr-about-body">
        <div class="container">
            <section class="etr-about-section">
                <div class="etr-about-story-showcase">
                    <div class="etr-about-story-visual">
                        <?php if ($aboutStoryImagePath !== ''): ?>
                            <?php echo render_asset_image($aboutStoryImagePath, [
                                'alt' => $storeName . ' online store products',
                                'loading' => 'lazy',
                                'width' => 900,
                                'height' => 675,
                            ]); ?>
                        <?php endif; ?>
                        <div class="etr-about-story-badge">
                            <i class="fas fa-truck-fast"></i>
                            <div>
                                <strong>Doorstep Delivery</strong>
                                <span><?php echo htmlspecialchars(t('delivery_area_banner')); ?></span>
                            </div>
                        </div>
                    </div>
                    <div class="etr-about-story-body">
                        <span class="etr-about-eyebrow"><i class="fas fa-bullseye"></i> Our Purpose &amp; Promise</span>
                        <h2><?php echo htmlspecialchars($storeName); ?> is designed around convenience, speed, and trust</h2>
                        <p><?php echo htmlspecialchars($aboutStoryLead); ?></p>
                        <p><?php echo htmlspecialchars($aboutStoryBody); ?></p>
                        <div class="etr-about-story-points">
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-check-circle"></i></div>
                                <div><strong>Quality Guaranteed:</strong> Genuine, high-grade products curated for quality, reliability, and satisfaction.</div>
                            </div>
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-handshake"></i></div>
                                <div><strong>Reliable customer experience:</strong> Clear communication, fair value, and dedicated support at every step.</div>
                            </div>
                            <div class="etr-about-story-point">
                                <div class="etr-about-point-icon"><i class="fas fa-truck"></i></div>
                                <div><strong>Fast doorstep delivery:</strong> Prompt and secure delivery right to your address anywhere in Sri Lanka.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-compass"></i> What Drives Us</span>
                    <h2>Committed to Customer Excellence &amp; Fast Fulfillment</h2>
                    <p>Everything at <?php echo htmlspecialchars($storeName); ?> is designed to offer a seamless shopping journey with trusted doorstep delivery and exceptional service.</p>
                </div>
                <div class="etr-about-pillars">
                    <div class="etr-about-mini-card">
                        <i class="fas fa-bullseye"></i>
                        <div>
                            <h3>Our Mission</h3>
                            <p>To make online shopping effortless, accessible, and dependable by delivering genuine products swiftly to doorsteps across Sri Lanka.</p>
                        </div>
                    </div>
                    <div class="etr-about-mini-card">
                        <i class="fas fa-eye"></i>
                        <div>
                            <h3>Our Vision</h3>
                            <p>To become Sri Lanka's preferred e-commerce partner, celebrated for convenience, rapid fulfillment, and trusted customer care.</p>
                        </div>
                    </div>
                    <div class="etr-about-mini-card">
                        <i class="fas fa-handshake"></i>
                        <div>
                            <h3>Our Promise</h3>
                            <p>To deliver excellence on every order: transparent pricing, authentic products, responsive support, and reliable doorstep service.</p>
                        </div>
                    </div>
                </div>
            </section>

            <?php if ($isPartnerStore): ?>
            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-star"></i> Store Promise</span>
                    <h2>What you can expect from <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>This verified AnyCart partner focuses on quality products, clear communication, and dependable order handling.</p>
                </div>
                <div class="etr-about-values">
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-store"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Local Partner Store</h3>
                            <p><?php echo htmlspecialchars($storeName); ?><?php echo $partnerDistrict !== '' ? ' based in ' . htmlspecialchars($partnerDistrict) : ''; ?> serves shoppers through a dedicated AnyCart storefront.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-box-open"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Fresh Product Range</h3>
                            <p>Browse this partner’s live catalogue for everyday essentials and specialty items prepared for online orders.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-truck"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Doorstep Delivery</h3>
                            <p>Orders are fulfilled with AnyCart delivery support so you can shop this store from home.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-clock"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Opening Hours</h3>
                            <p><?php echo htmlspecialchars($partnerHours !== '' ? $partnerHours : 'Contact the store for current opening hours.'); ?></p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-shopping-bag"></i> Shop This Store</span>
                    <h2>Explore products from <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>Everything listed on this storefront comes from <?php echo htmlspecialchars($storeName); ?> and can be ordered online through AnyCart.</p>
                </div>
                <div class="etr-about-categories">
                    <a href="<?php echo BASE_URL; ?>shop.php" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-store"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Browse Store Products</h3>
                            <p>See the full live catalogue available from this partner right now.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>contact.php" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-headset"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Ask the Store</h3>
                            <p>Contact <?php echo htmlspecialchars($storeName); ?> for product availability, timing, or special requests.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                </div>
            </section>
            <?php else: ?>
            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-star"></i> Our Values</span>
                    <h2>The principles behind every order</h2>
                    <p>These values define how <?php echo htmlspecialchars($storeName); ?> sources products, supports shoppers, and delivers across Sri Lanka.</p>
                </div>
                <div class="etr-about-values">
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-shield-alt"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Quality &amp; Trust</h3>
                            <p>Verified partners and carefully listed products so shoppers get reliable everyday essentials.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-store"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Many Stores, One Cart</h3>
                            <p>Shop groceries, produce, meat, spices, and bakery items from multiple local partners in one order.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-bolt"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Fast Doorstep Delivery</h3>
                            <p><?php echo htmlspecialchars(t('delivery_area_banner')); ?> Clear order tracking from confirmation to delivery.</p>
                        </div>
                    </div>
                    <div class="etr-about-value-card">
                        <div class="etr-about-value-icon"><i class="fas fa-users"></i></div>
                        <div class="etr-about-value-body">
                            <h3>Dedicated Customer Care</h3>
                            <p>Friendly support for orders, delivery questions, and partner store enquiries.</p>
                        </div>
                    </div>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-shopping-bag"></i> Quality Products at Your Doorstep</span>
                    <h2>From Trusted Stores to Your Doorstep</h2>
                    <p><?php echo htmlspecialchars($storeName); ?> delivers groceries, vegetables, fruits, meat &amp; fish, spices, and bakery items from verified local partners across Sri Lanka.</p>
                </div>
                <div class="etr-about-categories">
                    <a href="<?php echo BASE_URL; ?>shop.php?category=groceries" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-basket-shopping"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Groceries</h3>
                            <p>Rice, oils, pantry staples, and everyday household essentials.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=vegetables" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-leaf"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Vegetables</h3>
                            <p>Fresh leafy greens and root vegetables from local partner stores.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=fruits" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-apple-whole"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Fruits</h3>
                            <p>Seasonal and everyday fresh fruit packed for home delivery.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=meat-fish" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-fish"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Meat &amp; Fish</h3>
                            <p>Fresh meat, chicken, and seafood from trusted partners.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=spices" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-pepper-hot"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Spices</h3>
                            <p>Ceylon spices, powders, and blends for everyday cooking.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                    <a href="<?php echo BASE_URL; ?>shop.php?category=bakery" class="etr-about-category">
                        <div class="etr-about-category-icon"><i class="fas fa-bread-slice"></i></div>
                        <div class="etr-about-category-body">
                            <h3>Bakery</h3>
                            <p>Bread, buns, cakes, and bakery-fresh favourites.</p>
                        </div>
                        <div class="etr-about-category-arrow"><i class="fas fa-arrow-right"></i></div>
                    </a>
                </div>
            </section>
            <?php endif; ?>

            <?php if ($ownerName !== ''): ?>
            <section class="etr-about-section">
                <div class="etr-about-card etr-about-leader-card">
                    <div class="etr-about-leader-visual">
                        <?php echo render_asset_image(store_owner_photo_path(), [
                            'alt' => $ownerName . ' - ' . $ownerTitle,
                            'loading' => 'lazy',
                            'width' => 240,
                            'height' => 300,
                        ]); ?>
                    </div>
                    <div class="etr-about-leader-copy">
                        <span class="etr-about-leader-label">Leadership Message</span>
                        <h3><?php echo htmlspecialchars($ownerName); ?></h3>
                        <div class="etr-about-leader-meta">
                            <?php echo htmlspecialchars($ownerTitle); ?>
                            <?php if ($ownerCompany !== ''): ?> · <?php echo htmlspecialchars($ownerCompany); ?><?php endif; ?>
                            <?php if ($businessReg !== ''): ?><br>Business Registration: <?php echo htmlspecialchars($businessReg); ?><?php endif; ?>
                        </div>
                        <p>At <?php echo htmlspecialchars($storeName); ?>, our commitment is simple: providing shoppers across Sri Lanka with quality, affordability, and trusted service delivered right to your doorstep.</p>
                        <p>We work tirelessly to ensure that our customers enjoy smooth ordering, transparent communication, and fast fulfillment. Thank you for choosing <?php echo htmlspecialchars($storeName); ?> as your preferred shopping destination.</p>
                        <div class="etr-about-signature">
                            <div>
                                <strong><?php echo htmlspecialchars($ownerName); ?></strong>
                                <span><?php echo htmlspecialchars($ownerTitle); ?><?php if ($ownerCompany !== ''): ?>, <?php echo htmlspecialchars($ownerCompany); ?><?php endif; ?></span>
                            </div>
                            <?php echo render_asset_image(store_signature_path(), [
                                'alt' => 'Signature',
                                'loading' => 'lazy',
                                'onerror' => "this.style.display='none'",
                            ]); ?>
                        </div>
                    </div>
                </div>
            </section>
            <?php endif; ?>

            <section class="etr-about-section">
                <div class="etr-about-center-head">
                    <span class="etr-about-eyebrow"><i class="fas fa-phone-alt"></i> Reach Us</span>
                    <h2>Stay connected with <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>If you need help with products, orders, or general inquiries, our team is ready to assist you through the channels below.</p>
                </div>
                <div class="etr-about-contact-grid">
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Location</h3>
                            <p><?php echo htmlspecialchars($address !== '' ? $address : ($isPartnerStore ? 'Address will be updated soon.' : 'Add your address in Admin → Site Settings')); ?></p>
                        </div>
                    </div>
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-phone-alt"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Phone Support</h3>
                            <?php if (!empty($phones)): ?>
                                <?php foreach ($phones as $index => $phone): ?>
                                    <a href="tel:<?php echo preg_replace('/\s+/', '', $phone); ?>"><i class="fas fa-phone-volume"></i> <?php echo htmlspecialchars($phone); ?></a><?php if ($index < count($phones) - 1): ?><br><?php endif; ?>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <span>Contact number will be updated soon.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-envelope-open-text"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Email &amp; WhatsApp</h3>
                            <div class="etr-about-contact-links">
                                <?php if ($email !== ''): ?>
                                    <a href="mailto:<?php echo htmlspecialchars($email); ?>"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($email); ?></a>
                                <?php endif; ?>
                                <?php if ($whatsapp !== ''): ?>
                                    <a href="https://wa.me/<?php echo store_whatsapp_international(); ?>" target="_blank" rel="noopener" class="etr-about-wa-link"><i class="fab fa-whatsapp"></i> <?php echo htmlspecialchars($whatsapp); ?></a>
                                <?php endif; ?>
                                <?php if ($email === '' && $whatsapp === ''): ?>
                                    <span>Contact details will be updated soon.</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php if ($isPartnerStore && $partnerHours !== ''): ?>
                    <div class="etr-about-contact">
                        <div class="etr-about-contact-icon"><i class="fas fa-clock"></i></div>
                        <div class="etr-about-contact-body">
                            <h3>Opening Hours</h3>
                            <p><?php echo htmlspecialchars($partnerHours); ?></p>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </section>

            <section class="etr-about-section">
                <div class="etr-about-cta">
                    <h2>Shop Conveniently with <?php echo htmlspecialchars($storeName); ?></h2>
                    <p>Discover incredible deals, genuine products, and swift delivery right at your doorstep.</p>
                    <div class="etr-about-hero-actions" style="justify-content:center;">
                        <a href="<?php echo BASE_URL; ?>shop.php" class="etr-about-btn primary"><i class="fas fa-store"></i> Visit Shop</a>
                        <a href="<?php echo BASE_URL; ?>contact.php" class="etr-about-btn secondary"><i class="fas fa-comments"></i> Talk to Us</a>
                    </div>
                </div>
            </section>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
