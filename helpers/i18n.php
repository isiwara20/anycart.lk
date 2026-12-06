<?php
/**
 * Storefront language: English, Sinhala, and Tamil.
 * Product content stays as the business entered it. Chrome and service pages use this dictionary.
 */

function current_lang(): string
{
    $lang = strtolower((string)($_SESSION['lang'] ?? 'en'));
    return in_array($lang, ['en', 'si', 'ta'], true) ? $lang : 'en';
}

function set_current_lang(string $lang): bool
{
    $lang = strtolower(trim($lang));
    if (!in_array($lang, ['en', 'si', 'ta'], true)) {
        return false;
    }
    $_SESSION['lang'] = $lang;
    return true;
}

function lang_label(string $lang): string
{
    return [
        'en' => 'English',
        'si' => 'සිංහල',
        'ta' => 'தமிழ்',
    ][$lang] ?? 'English';
}

function t(string $key): string
{
    static $dict = [
        'en' => [
            'home' => 'Home',
            'shop' => 'Shop',
            'about' => 'About Us',
            'contact' => 'Contact Us',
            'faq' => 'FAQ',
            'partners' => 'Partners',
            'buy_for_me' => 'Buy For Me',
            'send_anything' => 'Send Anything',
            'become_partner' => 'Become a Partner',
            'partner_portal' => 'Partner Portal',
            'track_order' => 'Track Order',
            'help' => 'Help',
            'wishlist' => 'Wishlist',
            'cart' => 'Cart',
            'doorstep' => 'At your doorstep • Islandwide Delivery',
            'secure' => 'Secure Checkout',
            'language' => 'Language',
        ],
        'si' => [
            'home' => 'මුල් පිටුව',
            'shop' => 'සාප්පුව',
            'about' => 'අප ගැන',
            'contact' => 'අප අමතන්න',
            'faq' => 'නිතර අසන පැන',
            'partners' => 'හවුල්කරුවන්',
            'buy_for_me' => 'මා වෙනුවෙන් මිලදී ගන්න',
            'send_anything' => 'ඕනෑම දෙයක් යවන්න',
            'become_partner' => 'හවුල්කරුවෙකු වන්න',
            'partner_portal' => 'හවුල්කරු ද්වාරය',
            'track_order' => 'ඇණවුම නිරීක්ෂණය',
            'help' => 'උදව්',
            'wishlist' => 'ප්‍රියතම',
            'cart' => 'කරත්තය',
            'doorstep' => 'ඔබේ දොරකඩට • දිවයින පුරා බෙදාහැරීම',
            'secure' => 'ආරක්ෂිත ගෙවීම',
            'language' => 'භාෂාව',
        ],
        'ta' => [
            'home' => 'முகப்பு',
            'shop' => 'கடை',
            'about' => 'எங்களை பற்றி',
            'contact' => 'தொடர்பு',
            'faq' => 'கேள்விகள்',
            'partners' => 'பங்காளர்கள்',
            'buy_for_me' => 'எனக்காக வாங்கு',
            'send_anything' => 'எதையும் அனுப்பு',
            'become_partner' => 'பங்காளராகுங்கள்',
            'partner_portal' => 'பங்காளர் தளம்',
            'track_order' => 'ஆர்டரை கண்காணி',
            'help' => 'உதவி',
            'wishlist' => 'விருப்பப்பட்டியல்',
            'cart' => 'கூடை',
            'doorstep' => 'உங்கள் வாசலில் • தீவு முழுவதும் விநியோகம்',
            'secure' => 'பாதுகாப்பான செலுத்துதல்',
            'language' => 'மொழி',
        ],
    ];

    $lang = current_lang();
    return $dict[$lang][$key] ?? $dict['en'][$key] ?? $key;
}
