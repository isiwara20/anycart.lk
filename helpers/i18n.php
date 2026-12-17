<?php
/**
 * Storefront language: English, Sinhala, and Tamil.
 * Persists selection across session + cookie so navigation and page refreshes stay consistent.
 */

function current_lang(): string
{
    if (isset($_GET['lang'])) {
        $q = strtolower(trim((string)$_GET['lang']));
        if (in_array($q, ['en', 'si', 'ta'], true)) {
            set_current_lang($q);
            return $q;
        }
    }

    $lang = strtolower((string)($_SESSION['lang'] ?? $_COOKIE['anycart_lang'] ?? 'en'));
    if (!in_array($lang, ['en', 'si', 'ta'], true)) {
        $lang = 'en';
    }
    $_SESSION['lang'] = $lang;
    return $lang;
}

function set_current_lang(string $lang): bool
{
    $lang = strtolower(trim($lang));
    if (!in_array($lang, ['en', 'si', 'ta'], true)) {
        return false;
    }
    $_SESSION['lang'] = $lang;
    if (!headers_sent()) {
        setcookie('anycart_lang', $lang, [
            'expires' => time() + (86400 * 365),
            'path' => '/',
            'samesite' => 'Lax',
        ]);
    }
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

function anycart_i18n_dictionary(): array
{
    return [
        'en' => [
            // Navigation & Chrome
            'home' => 'Home',
            'shop' => 'Shop',
            'about' => 'About Us',
            'contact' => 'Contact Us',
            'faq' => 'FAQ',
            'partners' => 'Partners',
            'local_shops' => 'Local Shops',
            'food_restaurants' => 'Food & Restaurants',
            'groceries' => 'Groceries',
            'online_shopping' => 'Online Shopping',
            'buy_for_me' => 'Buy For Me',
            'send_anything' => 'Send Anything',
            'become_partner' => 'Become a Partner',
            'partner_portal' => 'Partner Portal',
            'track_order' => 'Track Order',
            'help' => 'Help',
            'wishlist' => 'Wishlist',
            'cart' => 'Cart',
            'doorstep' => 'At your doorstep • Delivery available within 10 KM around Deniyaya',
            'delivery_area_banner' => 'Delivery available within 10 KM around Deniyaya.',
            'secure' => 'Secure Checkout',
            'language' => 'Language',
            'login' => 'Login',
            'register' => 'Register',
            'logout' => 'Logout',
            'my_account' => 'My Account',
            'my_profile' => 'My Profile',
            'my_orders' => 'My Orders',
            'search_placeholder' => 'Search products, groceries, shops...',
            'all_categories' => 'All Categories',
            'shop_now' => 'Shop Now',
            'view_all' => 'View All',
            'learn_more' => 'Learn More',
            'close' => 'Close',
            'submit' => 'Submit',
            'save' => 'Save',
            'cancel' => 'Cancel',
            'back' => 'Back',

            // Login & Guest
            'welcome_back' => 'Welcome Back!',
            'login_subtitle' => 'Login to your AnyCart account',
            'email_address' => 'Email Address',
            'password' => 'Password',
            'remember_me' => 'Remember Me',
            'forgot_password' => 'Forgot Password?',
            'continue_as_guest' => 'Continue as Guest',
            'guest_mode_note' => 'Browse products, add to cart, and order via WhatsApp without creating an account.',
            'no_account' => "Don't have an account?",
            'create_account' => 'Create Account',
            'register_login' => 'Register / Login',

            // Promotions & Offers
            'promotions_offers' => 'Promotions & Offers',
            'promotions_subtitle' => 'Exclusive discounts and active deals for registered AnyCart members',
            'promo_badge' => 'PROMO',
            'registered_only_badge' => 'Members Only Discount',
            'promo_guest_title' => 'Registered Customers Only',
            'promo_guest_message' => 'This discount is available for registered customers only.',
            'continue_regular_price' => 'Continue at Regular Price',
            'regular_price' => 'Regular Price',
            'member_price' => 'Member Promo Price',
            'you_save' => 'You save',
            'off' => 'OFF',

            // Product & Cart
            'add_to_cart' => 'Add to Cart',
            'added_to_cart' => 'Added to cart',
            'out_of_stock' => 'Out of Stock',
            'unavailable' => 'Unavailable',
            'in_stock' => 'In Stock',
            'quantity' => 'Quantity',
            'price' => 'Price',
            'your_cart' => 'Your Cart',
            'cart_empty' => 'Your cart is empty',
            'cart_empty_desc' => 'Looks like you have not added any items yet.',
            'continue_shopping' => 'Continue Shopping',
            'proceed_to_checkout' => 'Proceed to Checkout',
            'remove' => 'Remove',
            'subtotal' => 'Subtotal',
            'delivery_fee' => 'Delivery Fee',
            'additional_charges' => 'Additional Charges',
            'applicable_discounts' => 'Applicable Discounts',
            'discount' => 'Discount',
            'final_total' => 'Final Total',
            'order_summary' => 'Order Summary',
            'free' => 'FREE',

            // Checkout & Delivery (10km Deniyaya + Guest 2 Phones + WhatsApp)
            'checkout' => 'Checkout',
            'guest_checkout' => 'Guest Checkout',
            'customer_details' => 'Customer Details',
            'full_name' => 'Customer Name',
            'primary_phone' => 'Primary Phone Number',
            'alt_phone' => 'Alternative Phone Number',
            'delivery_address' => 'Delivery Address',
            'delivery_location_pin' => 'Delivery Location Pin (GPS or Google Maps Link)',
            'use_my_gps' => 'Use My Current GPS Location',
            'google_maps_link' => 'Google Maps Location Link or Coordinates',
            'delivery_distance' => 'Delivery Distance from Deniyaya',
            'delivery_10km_notice' => 'Delivery available within 10 KM around Deniyaya.',
            'delivery_out_of_range' => 'Sorry, your selected location is outside our 10 KM delivery radius around Deniyaya. WhatsApp ordering is unavailable for locations beyond 10 KM.',
            'order_via_whatsapp' => 'Order via WhatsApp',
            'place_order' => 'Place Order',
            'whatsapp_send_notice' => 'Important: After WhatsApp opens, please press Send in WhatsApp to submit your order. Your order reference number is saved below so you can track it anytime.',
            'order_reference' => 'Order Reference Number',
            'copy_reference' => 'Copy Reference',
            'err_required_field' => 'This field is required.',
            'err_invalid_phone' => 'Please enter a valid Sri Lankan phone number (e.g. 07X XXX XXXX).',
            'err_phones_must_differ' => 'Primary and alternative phone numbers must be different.',
            'err_location_required' => 'Please provide your GPS location or Google Maps location link.',
            'err_duplicate_order' => 'This order has already been submitted. Please check your order reference below.',
            'order_confirmed' => 'Order Confirmed',

            // Track Order
            'track_your_order' => 'Track Your Order',
            'track_order_subtitle' => 'Enter your order reference number and primary phone number to view your order summary and live status.',
            'enter_order_ref' => 'Order Reference Number (e.g. WA261214...)',
            'enter_primary_phone' => 'Primary Phone Number',
            'track_now' => 'Track Order',
            'order_not_found' => 'No matching order found. Please check your reference number and primary phone number.',
            'order_status' => 'Order Status',
            'ordered_items' => 'Ordered Items',

            // Shops & Restaurants
            'open_now' => 'Open Now',
            'closed_now' => 'Closed',
            'opening_hours' => 'Opening Hours',
            'shop_closed_notice' => 'This shop/restaurant is currently closed and not accepting orders.',
            'browse_menu' => 'Browse Menu & Products',

            // Buy For Me & Send Anything
            'special_service' => 'AnyCart Special Service',
            'bfm_subtitle' => 'Need something not listed on AnyCart? Tell us what to buy and we will purchase and deliver it within 10 KM of Deniyaya.',
            'send_subtitle' => 'Send parcels, documents, or gifts safely within our Deniyaya delivery zone and track your delivery live.',
            'contact_number' => 'Contact Number',
            'product_name_desc' => 'Product Name or Description',
            'estimated_budget' => 'Estimated Budget (LKR)',
            'shop_name_optional' => 'Shop Name (Optional)',
            'product_url_optional' => 'Product URL / Shopping Link (Optional)',
            'submit_request' => 'Submit Request',
            'request_received' => 'Request Received',
            'quoted_product_price' => 'Estimated Product Price',
            'quoted_delivery_fee' => 'Estimated Delivery Fee',
            'approve_quotation' => 'Approve Quotation & Proceed',
            'cancel_request' => 'Cancel Request',
            'pickup_address' => 'Pickup Address',
            'dropoff_address' => 'Drop-off Address',
            'recipient_name' => "Recipient's Name",
            'recipient_phone' => "Recipient's Phone Number",
            'parcel_weight' => 'Parcel Weight (kg)',
            'parcel_size' => 'Parcel Dimensions / Size',
            'fragile_items' => 'Contains Fragile Items?',
            'yes' => 'Yes',
            'no' => 'No',
            'track_service_request' => 'Track Service Request',
            'request_ref_number' => 'Request Reference Number',

            // Loyalty & Badges
            'loyalty_points' => 'Loyalty Points',
            'loyalty_rewards' => 'Loyalty & Rewards',
            'current_balance' => 'Current Points Balance',
            'points_history' => 'Points Transaction History',
            'next_reward_progress' => 'Progress Towards Next Reward',
            'loyalty_badge' => 'Loyalty Badge',
            'next_badge' => 'Next Badge',
            'badge_benefits' => 'Badge Benefits',
            'delivery_membership' => 'Delivery Membership Plan',
            'delivery_membership_note' => 'Your Delivery Membership Plan operates independently from your Loyalty Badge and rewards.',

            // Additional Storefront, Banner, Checkout & Confirmation Keys
            'banner_default_title' => 'Quality Shopping Delivered Right to Your Doorstep',
            'banner_video_title' => 'AnyCart — Everything at Your Doorstep',
            'banner_badge_quality' => 'Quality Shopping',
            'banner_badge_doorstep' => 'At Your Doorstep',
            'welcome_to' => 'Welcome to',
            'shop_by_collection' => 'Shop By Collection',
            'view_all_categories' => 'View All Categories',
            'latest_products' => 'Latest Products',
            'browse_products' => 'Browse Products',
            'clear_cart' => 'Clear Cart',
            'you_may_also_like' => 'You May Also Like',
            'secure_payments' => 'Secure Payments',
            'customer_support' => 'Customer Support',
            'province' => 'Province',
            'town_city' => 'Town / City',
            'postal_code' => 'Postal Code',
            'address_line_1' => 'Address Line 1',
            'address_line_2' => 'Address Line 2 (Optional)',
            'order_notes' => 'Order Notes (Optional)',
            'payment_method' => 'Payment Method',
            'cash_on_delivery' => 'Cash on Delivery',
            'card_payment' => 'Card Payment',
            'select_province' => 'Select your province',
            'select_province_first' => 'Select province first',
            'order_placed' => 'Order Placed',
            'processing' => 'Processing',
            'shipped' => 'Shipped',
            'delivered' => 'Delivered',
            'order_confirmed_title' => 'Order Confirmed',
            'order_thank_you' => 'Thank you for your order!',
            'download_invoice' => 'Download Invoice',
            'no_items_category' => 'No items in this category',
            'notes' => 'Notes',
            'buy_now' => 'Buy Now',
            'in_stock_label' => 'In Stock',
            'confirm_logout' => 'Confirm Logout',
            'confirm_logout_msg' => 'Are you sure you want to log out of your account?',
            'yes_logout' => 'Yes, Logout',
            'stay_updated' => 'Stay Updated',
            'subscribe' => 'Subscribe',
            'enter_your_email' => 'Enter your email',
            'collections' => 'Collections',
            'customer_service' => 'Customer Service',
            'product_col' => 'Product',
            'total_col' => 'Total',
        ],

        'si' => [
            // Navigation & Chrome
            'home' => 'මුල් පිටුව',
            'shop' => 'සාප්පුව',
            'about' => 'අප ගැන',
            'contact' => 'අප අමතන්න',
            'faq' => 'නිතර අසන පැන',
            'partners' => 'හවුල්කරුවන්',
            'local_shops' => 'ප්‍රාදේශීය වෙළඳසැල්',
            'food_restaurants' => 'ආහාර සහ ආපනශාලා',
            'groceries' => 'සිල්ලර බඩු',
            'online_shopping' => 'මාර්ගගත සාප්පු සවාරි',
            'buy_for_me' => 'මා වෙනුවෙන් මිලදී ගන්න',
            'send_anything' => 'ඕනෑම දෙයක් යවන්න',
            'become_partner' => 'හවුල්කරුවෙකු වන්න',
            'partner_portal' => 'හවුල්කරු ද්වාරය',
            'track_order' => 'ඇණවුම නිරීක්ෂණය',
            'help' => 'උදව්',
            'wishlist' => 'ප්‍රියතම',
            'cart' => 'කරත්තය',
            'doorstep' => 'ඔබේ දොරකඩට • දෙනියාය අවට කි.මී. 10ක් ඇතුළත බෙදාහැරීම',
            'delivery_area_banner' => 'දෙනියාය අවට කි.මී. 10ක් ඇතුළත බෙදාහැරීම ලබා ගත හැක.',
            'secure' => 'ආරක්ෂිත ගෙවීම',
            'language' => 'භාෂාව',
            'login' => 'පිවිසෙන්න',
            'register' => 'ලියාපදිංචි වන්න',
            'logout' => 'පිටවන්න',
            'my_account' => 'මගේ ගිණුම',
            'my_profile' => 'මගේ පැතිකඩ',
            'my_orders' => 'මගේ ඇණවුම්',
            'search_placeholder' => 'භාණ්ඩ, සිල්ලර බඩු, වෙළඳසැල් සොයන්න...',
            'all_categories' => 'සියලුම කාණ්ඩ',
            'shop_now' => 'දැන් මිලදී ගන්න',
            'view_all' => 'සියල්ල බලන්න',
            'learn_more' => 'තවත් දැනගන්න',
            'close' => 'වසන්න',
            'submit' => 'යොමු කරන්න',
            'save' => 'සුරකින්න',
            'cancel' => 'අවලංගු කරන්න',
            'back' => 'ආපසු',

            // Login & Guest
            'welcome_back' => 'නැවත සාදරයෙන් පිළිගනිමු!',
            'login_subtitle' => 'ඔබගේ AnyCart ගිණුමට පිවිසෙන්න',
            'email_address' => 'විද්‍යුත් තැපැල් ලිපිනය',
            'password' => 'මුරපදය',
            'remember_me' => 'මාව මතක තබා ගන්න',
            'forgot_password' => 'මුරපදය අමතකද?',
            'continue_as_guest' => 'ආගන්තුකයෙකු ලෙස ඉදිරියට යන්න',
            'guest_mode_note' => 'ගිණුමක් නොසාදා භාණ්ඩ බලන්න, කරත්තයට එක් කරන්න, සහ WhatsApp හරහා ඇණවුම් කරන්න.',
            'no_account' => 'ගිණුමක් නැද්ද?',
            'create_account' => 'ගිණුමක් සාදන්න',
            'register_login' => 'ලියාපදිංචි වන්න / පිවිසෙන්න',

            // Promotions & Offers
            'promotions_offers' => 'ප්‍රවර්ධන සහ දීමනා',
            'promotions_subtitle' => 'ලියාපදිංචි AnyCart සාමාජිකයින් සඳහා විශේෂ වට්ටම් සහ දීමනා',
            'promo_badge' => 'දීමනා',
            'registered_only_badge' => 'සාමාජිකයින්ට පමණයි',
            'promo_guest_title' => 'ලියාපදිංචි පාරිභෝගිකයින්ට පමණි',
            'promo_guest_message' => 'මෙම වට්ටම ලියාපදිංචි පාරිභෝගිකයින්ට පමණක් ලබා ගත හැක.',
            'continue_regular_price' => 'සාමාන්‍ය මිලට ඉදිරියට යන්න',
            'regular_price' => 'සාමාන්‍ය මිල',
            'member_price' => 'සාමාජික දීමනා මිල',
            'you_save' => 'ඔබේ ඉතිරිය',
            'off' => 'වට්ටම්',

            // Product & Cart
            'add_to_cart' => 'කරත්තයට එක් කරන්න',
            'added_to_cart' => 'කරත්තයට එක් කරන ලදී',
            'out_of_stock' => 'තොග අවසන්',
            'unavailable' => 'ලබා ගත නොහැක',
            'in_stock' => 'තොග ඇත',
            'quantity' => 'ප්‍රමාණය',
            'price' => 'මිල',
            'your_cart' => 'ඔබේ කරත්තය',
            'cart_empty' => 'ඔබේ කරත්තය හිස්ය',
            'cart_empty_desc' => 'ඔබ තවමත් කිසිදු භාණ්ඩයක් එක් කර නොමැත.',
            'continue_shopping' => 'සාප්පු සවාරි ඉදිරියට',
            'proceed_to_checkout' => 'ගෙවීමට ඉදිරියට යන්න',
            'remove' => 'ඉවත් කරන්න',
            'subtotal' => 'උප එකතුව',
            'delivery_fee' => 'බෙදාහැරීමේ ගාස්තුව',
            'additional_charges' => 'අමතර ගාස්තු',
            'applicable_discounts' => 'අදාළ වට්ටම්',
            'discount' => 'වට්ටම',
            'final_total' => 'අවසන් මුළු මුදල',
            'order_summary' => 'ඇණවුම් සාරාංශය',
            'free' => 'නොමිලේ',

            // Checkout & Delivery
            'checkout' => 'ඇණවුම සම්පූර්ණ කරන්න',
            'guest_checkout' => 'ආගන්තුක ඇණවුම',
            'customer_details' => 'පාරිභෝගික විස්තර',
            'full_name' => 'පාරිභෝගිකයාගේ නම',
            'primary_phone' => 'ප්‍රධාන දුරකථන අංකය',
            'alt_phone' => 'විකල්ප දුරකථන අංකය',
            'delivery_address' => 'බෙදාහැරීමේ ලිපිනය',
            'delivery_location_pin' => 'බෙදාහැරීමේ ස්ථානය (GPS හෝ Google Maps සබැඳිය)',
            'use_my_gps' => 'මගේ වත්මන් GPS ස්ථානය භාවිතා කරන්න',
            'google_maps_link' => 'Google Maps සබැඳිය හෝ ඛණ්ඩාංක',
            'delivery_distance' => 'දෙනියාය සිට බෙදාහැරීමේ දුර',
            'delivery_10km_notice' => 'දෙනියාය අවට කි.මී. 10ක් ඇතුළත බෙදාහැරීම ලබා ගත හැක.',
            'delivery_out_of_range' => 'සමාවන්න, ඔබ තෝරාගත් ස්ථානය දෙනියාය අවට කි.මී. 10 බෙදාහැරීමේ සීමාවෙන් පිටත පිහිටා ඇත. කි.මී. 10ට වැඩි දුර සඳහා WhatsApp ඇණවුම් කළ නොහැක.',
            'order_via_whatsapp' => 'WhatsApp හරහා ඇණවුම් කරන්න',
            'place_order' => 'ඇණවුම තහවුරු කරන්න',
            'whatsapp_send_notice' => 'වැදගත්: WhatsApp විවෘත වූ පසු, ඔබගේ ඇණවුම යොමු කිරීමට කරුණාකර WhatsApp හි Send ඔබන්න. ඔබගේ ඇණවුම් යොමු අංකය පහතින් සුරැකී ඇත.',
            'order_reference' => 'ඇණවුම් යොමු අංකය',
            'copy_reference' => 'යොමු අංකය පිටපත් කරන්න',
            'err_required_field' => 'මෙම ක්ෂේත්‍රය අත්‍යවශ්‍ය වේ.',
            'err_invalid_phone' => 'කරුණාකර වලංගු ශ්‍රී ලාංකික දුරකථන අංකයක් ඇතුළත් කරන්න (උදා: 07X XXX XXXX).',
            'err_phones_must_differ' => 'ප්‍රධාන සහ විකල්ප දුරකථන අංක දෙක වෙනස් විය යුතුය.',
            'err_location_required' => 'කරුණාකර ඔබගේ GPS ස්ථානය හෝ Google Maps සබැඳිය ලබා දෙන්න.',
            'err_duplicate_order' => 'මෙම ඇණවුම දැනටමත් යොමු කර ඇත. කරුණාකර ඔබගේ ඇණවුම් යොමු අංකය පරීක්ෂා කරන්න.',
            'order_confirmed' => 'ඇණවුම තහවුරු කරන ලදී',

            // Track Order
            'track_your_order' => 'ඔබේ ඇණවුම නිරීක්ෂණය කරන්න',
            'track_order_subtitle' => 'ඔබගේ ඇණවුම් සාරාංශය සහ තත්ත්වය බැලීමට ඇණවුම් යොමු අංකය සහ ප්‍රධාන දුරකථන අංකය ඇතුළත් කරන්න.',
            'enter_order_ref' => 'ඇණවුම් යොමු අංකය (උදා: WA261214...)',
            'enter_primary_phone' => 'ප්‍රධාන දුරකථන අංකය',
            'track_now' => 'ඇණවුම සොයන්න',
            'order_not_found' => 'ගැලපෙන ඇණවුමක් හමු නොවීය. කරුණාකර යොමු අංකය සහ ප්‍රධාන දුරකථන අංකය පරීක්ෂා කරන්න.',
            'order_status' => 'ඇණවුම් තත්ත්වය',
            'ordered_items' => 'ඇණවුම් කළ භාණ්ඩ',

            // Shops & Restaurants
            'open_now' => 'දැන් විවෘතයි',
            'closed_now' => 'වසා ඇත',
            'opening_hours' => 'විවෘත වේලාවන්',
            'shop_closed_notice' => 'මෙම වෙළඳසැල/ආපනශාලාව දැනට වසා ඇති අතර ඇණවුම් භාර නොගනී.',
            'browse_menu' => 'මෙනුව සහ භාණ්ඩ බලන්න',

            // Buy For Me & Send Anything
            'special_service' => 'AnyCart විශේෂ සේවාව',
            'bfm_subtitle' => 'AnyCart හි ලැයිස්තුගත කර නොමැති දෙයක් අවශ්‍යද? මිලදී ගත යුතු දේ අපට කියන්න. අපි එය මිලදී ගෙන දෙනියාය කි.මී. 10 ඇතුළත ඔබ වෙත ගෙන එන්නෙමු.',
            'send_subtitle' => 'අපගේ දෙනියාය බෙදාහැරීමේ කලාපය තුළ පාර්සල්, ලියකියවිලි හෝ තෑගි ආරක්ෂිතව යවා සජීවීව නිරීක්ෂණය කරන්න.',
            'contact_number' => 'දුරකථන අංකය',
            'product_name_desc' => 'භාණ්ඩයේ නම හෝ විස්තරය',
            'estimated_budget' => 'ඇස්තමේන්තුගත අයවැය (රු.)',
            'shop_name_optional' => 'වෙළඳසැලේ නම (අත්‍යවශ්‍ය නොවේ)',
            'product_url_optional' => 'භාණ්ඩයේ URL / සබැඳිය (අත්‍යවශ්‍ය නොවේ)',
            'submit_request' => 'ඉල්ලීම යොමු කරන්න',
            'request_received' => 'ඉල්ලීම ලැබුණි',
            'quoted_product_price' => 'ඇස්තමේන්තුගත භාණ්ඩ මිල',
            'quoted_delivery_fee' => 'ඇස්තමේන්තුගත බෙදාහැරීමේ ගාස්තුව',
            'approve_quotation' => 'මිල ගණන් අනුමත කර ඉදිරියට යන්න',
            'cancel_request' => 'ඉල්ලීම අවලංගු කරන්න',
            'pickup_address' => 'භාරගන්නා ලිපිනය',
            'dropoff_address' => 'බෙදාහරින ලිපිනය',
            'recipient_name' => 'ලබන්නාගේ නම',
            'recipient_phone' => 'ලබන්නාගේ දුරකථන අංකය',
            'parcel_weight' => 'පාර්සලයේ බර (කි.ග්‍රෑ.)',
            'parcel_size' => 'පාර්සලයේ ප්‍රමාණය',
            'fragile_items' => 'බිඳෙනසුලු ද්‍රව්‍ය අඩංගුද?',
            'yes' => 'ඔව්',
            'no' => 'නැත',
            'track_service_request' => 'සේවා ඉල්ලීම නිරීක්ෂණය කරන්න',
            'request_ref_number' => 'ඉල්ලීම් යොමු අංකය',

            // Loyalty & Badges
            'loyalty_points' => 'පක්ෂපාතිත්ව ලකුණු',
            'loyalty_rewards' => 'ලකුණු සහ ත්‍යාග',
            'current_balance' => 'වත්මන් ලකුණු ශේෂය',
            'points_history' => 'ලකුණු ගනුදෙනු ඉතිහාසය',
            'next_reward_progress' => 'ඊළඟ ත්‍යාගය සඳහා ප්‍රගතිය',
            'loyalty_badge' => 'පක්ෂපාතිත්ව ලාංඡනය',
            'next_badge' => 'ඊළඟ ලාංඡනය',
            'badge_benefits' => 'ලාංඡන ප්‍රතිලාභ',
            'delivery_membership' => 'බෙදාහැරීමේ සාමාජික සැලැස්ම',
            'delivery_membership_note' => 'ඔබගේ බෙදාහැරීමේ සාමාජික සැලැස්ම පක්ෂපාතිත්ව ලාංඡනයෙන් සහ ත්‍යාග වලින් ස්වාධීනව ක්‍රියාත්මක වේ.',

            // Additional Storefront, Banner, Checkout & Confirmation Keys
            'banner_default_title' => 'ගුණාත්මක සාප්පු සවාරි ඔබේ දොරකඩටම',
            'banner_video_title' => 'AnyCart — සියල්ල ඔබේ දොරකඩට',
            'banner_badge_quality' => 'ගුණාත්මක සාප්පු සවාරි',
            'banner_badge_doorstep' => 'ඔබේ දොරකඩටම',
            'welcome_to' => 'සාදරයෙන් පිළිගනිමු',
            'shop_by_collection' => 'කාණ්ඩ අනුව මිලදී ගන්න',
            'view_all_categories' => 'සියලුම කාණ්ඩ බලන්න',
            'latest_products' => 'නවතම භාණ්ඩ',
            'browse_products' => 'භාණ්ඩ බලන්න',
            'clear_cart' => 'කරත්තය හිස් කරන්න',
            'you_may_also_like' => 'ඔබ කැමති විය හැකි තවත් භාණ්ඩ',
            'secure_payments' => 'ආරක්ෂිත ගෙවීම්',
            'customer_support' => 'පාරිභෝගික සහාය',
            'province' => 'පළාත',
            'town_city' => 'නගරය',
            'postal_code' => 'තැපැල් කේතය',
            'address_line_1' => 'ලිපිනය 1',
            'address_line_2' => 'ලිපිනය 2 (අත්‍යවශ්‍ය නොවේ)',
            'order_notes' => 'ඇණවුම් සටහන් (අත්‍යවශ්‍ය නොවේ)',
            'payment_method' => 'ගෙවීමේ ක්‍රමය',
            'cash_on_delivery' => 'භාණ්ඩ ලැබුණු පසු ගෙවීම',
            'card_payment' => 'කාඩ්පත් ගෙවීම',
            'select_province' => 'පළාත තෝරන්න',
            'select_province_first' => 'පළමුව පළාත තෝරන්න',
            'order_placed' => 'ඇණවුම යොමු කරන ලදී',
            'processing' => 'සැකසෙමින් පවතී',
            'shipped' => 'පිටත් කරන ලදී',
            'delivered' => 'බෙදාහරින ලදී',
            'order_confirmed_title' => 'ඇණවුම තහවුරු කරන ලදී',
            'order_thank_you' => 'ඔබගේ ඇණවුමට ස්තූතියි!',
            'download_invoice' => 'ඉන්වොයිසිය බාගන්න',
            'no_items_category' => 'මෙම කාණ්ඩයේ භාණ්ඩ නොමැත',
            'notes' => 'සටහන්',
            'buy_now' => 'දැන් මිලදී ගන්න',
            'in_stock_label' => 'තොග ඇත',
            'confirm_logout' => 'පිටවීම තහවුරු කරන්න',
            'confirm_logout_msg' => 'ඔබට ඔබේ ගිණුමෙන් පිටවීමට අවශ්‍ය බව විශ්වාසද?',
            'yes_logout' => 'ඔව්, පිටවන්න',
            'stay_updated' => 'යාවත්කාලීනව සිටින්න',
            'subscribe' => 'දායක වන්න',
            'enter_your_email' => 'ඔබගේ විද්‍යුත් තැපෑල ඇතුළත් කරන්න',
            'collections' => 'කාණ්ඩ',
            'customer_service' => 'පාරිභෝගික සේවාව',
            'product_col' => 'භාණ්ඩය',
            'total_col' => 'එකතුව',
        ],

        'ta' => [
            // Navigation & Chrome
            'home' => 'முகப்பு',
            'shop' => 'கடை',
            'about' => 'எங்களை பற்றி',
            'contact' => 'தொடர்பு',
            'faq' => 'கேள்விகள்',
            'partners' => 'பங்காளர்கள்',
            'local_shops' => 'உள்ளூர் கடைகள்',
            'food_restaurants' => 'உணவு & உணவகங்கள்',
            'groceries' => 'மளிகைப் பொருட்கள்',
            'online_shopping' => 'ஆன்லைன் ஷாப்பிங்',
            'buy_for_me' => 'எனக்காக வாங்கு',
            'send_anything' => 'எதையும் அனுப்பு',
            'become_partner' => 'பங்காளராகுங்கள்',
            'partner_portal' => 'பங்காளர் தளம்',
            'track_order' => 'ஆர்டரை கண்காணி',
            'help' => 'உதவி',
            'wishlist' => 'விருப்பப்பட்டியல்',
            'cart' => 'கூடை',
            'doorstep' => 'உங்கள் வாசலில் • தெனியாயவை சுற்றி 10 கி.மீ.க்குள் விநியோகம்',
            'delivery_area_banner' => 'தெனியாயவை சுற்றி 10 கி.மீ.க்குள் விநியோகம் கிடைக்கும்.',
            'secure' => 'பாதுகாப்பான செலுத்துதல்',
            'language' => 'மொழி',
            'login' => 'உள்நுழை',
            'register' => 'பதிவு செய்',
            'logout' => 'வெளியேறு',
            'my_account' => 'என் கணக்கு',
            'my_profile' => 'என் சுயவிவரம்',
            'my_orders' => 'என் ஆர்டர்கள்',
            'search_placeholder' => 'பொருட்கள், மளிகை, கடைகளைத் தேடுங்கள்...',
            'all_categories' => 'அனைத்து வகைகள்',
            'shop_now' => 'இப்போது வாங்கு',
            'view_all' => 'அனைத்தையும் பார்',
            'learn_more' => 'மேலும் அறிக',
            'close' => 'மூடு',
            'submit' => 'சமர்ப்பி',
            'save' => 'சேமி',
            'cancel' => 'ரத்து செய்',
            'back' => 'பின்னால்',

            // Login & Guest
            'welcome_back' => 'மீண்டும் வருக!',
            'login_subtitle' => 'உங்கள் AnyCart கணக்கில் உள்நுழையவும்',
            'email_address' => 'மின்னஞ்சல் முகவரி',
            'password' => 'கடவுச்சொல்',
            'remember_me' => 'என்னை நினைவில் கொள்',
            'forgot_password' => 'கடவுச்சொல் மறந்துவிட்டதா?',
            'continue_as_guest' => 'விருந்தினராக தொடரவும்',
            'guest_mode_note' => 'கணக்கு உருவாக்காமல் பொருட்களைப் பார்க்கவும், கூடையில் சேர்க்கவும், WhatsApp மூலம் ஆர்டர் செய்யவும்.',
            'no_account' => 'கணக்கு இல்லையா?',
            'create_account' => 'கணக்கை உருவாக்கு',
            'register_login' => 'பதிவு செய் / உள்நுழை',

            // Promotions & Offers
            'promotions_offers' => 'சலுகைகள் & தள்ளுபடிகள்',
            'promotions_subtitle' => 'பதிவு செய்த AnyCart வாடிக்கையாளர்களுக்கான சிறப்பு தள்ளுபடிகள்',
            'promo_badge' => 'சலுகை',
            'registered_only_badge' => 'உறுப்பினர்களுக்கு மட்டும்',
            'promo_guest_title' => 'பதிவு செய்த வாடிக்கையாளர்களுக்கு மட்டும்',
            'promo_guest_message' => 'இந்த தள்ளுபடி பதிவு செய்த வாடிக்கையாளர்களுக்கு மட்டுமே கிடைக்கும்.',
            'continue_regular_price' => 'சாதாரண விலையில் தொடரவும்',
            'regular_price' => 'சாதாரண விலை',
            'member_price' => 'உறுப்பினர் சலுகை விலை',
            'you_save' => 'உங்கள் சேமிப்பு',
            'off' => 'தள்ளுபடி',

            // Product & Cart
            'add_to_cart' => 'கூடையில் சேர்',
            'added_to_cart' => 'கூடையில் சேர்க்கப்பட்டது',
            'out_of_stock' => 'கையிருப்பு இல்லை',
            'unavailable' => 'கிடைக்கவில்லை',
            'in_stock' => 'கையிருப்பில் உள்ளது',
            'quantity' => 'அளவு',
            'price' => 'விலை',
            'your_cart' => 'உங்கள் கூடை',
            'cart_empty' => 'உங்கள் கூடை காலியாக உள்ளது',
            'cart_empty_desc' => 'நீங்கள் இன்னும் எந்தப் பொருளையும் சேர்க்கவில்லை.',
            'continue_shopping' => 'ஷாப்பிங் தொடரவும்',
            'proceed_to_checkout' => 'செக்அவுட்டிற்கு செல்லவும்',
            'remove' => 'அகற்று',
            'subtotal' => 'உப மொத்தம்',
            'delivery_fee' => 'விநியோக கட்டணம்',
            'additional_charges' => 'கூடுதல் கட்டணங்கள்',
            'applicable_discounts' => 'பொருந்தும் தள்ளுபடிகள்',
            'discount' => 'தள்ளுபடி',
            'final_total' => 'இறுதி மொத்தம்',
            'order_summary' => 'ஆர்டர் சுருக்கம்',
            'free' => 'இலவசம்',

            // Checkout & Delivery
            'checkout' => 'செக்அவுட்',
            'guest_checkout' => 'விருந்தினர் செக்அவுட்',
            'customer_details' => 'வாடிக்கையாளர் விவரங்கள்',
            'full_name' => 'வாடிக்கையாளர் பெயர்',
            'primary_phone' => 'முதன்மை தொலைபேசி எண்',
            'alt_phone' => 'மாற்று தொலைபேசி எண்',
            'delivery_address' => 'விநியோக முகவரி',
            'delivery_location_pin' => 'விநியோக இடம் (GPS அல்லது Google Maps இணைப்பு)',
            'use_my_gps' => 'எனது தற்போதைய GPS இடத்தைப் பயன்படுத்து',
            'google_maps_link' => 'Google Maps இணைப்பு அல்லது ஆயத்தொலைவுகள்',
            'delivery_distance' => 'தெனியாயவிலிருந்து விநியோக தூரம்',
            'delivery_10km_notice' => 'தெனியாயவை சுற்றி 10 கி.மீ.க்குள் விநியோகம் கிடைக்கும்.',
            'delivery_out_of_range' => 'மன்னிக்கவும், நீங்கள் தேர்ந்தெடுத்த இடம் தெனியாயவை சுற்றி 10 கி.மீ. விநியோக எல்லைக்கு வெளியே உள்ளது. 10 கி.மீ.க்கு மேல் WhatsApp ஆர்டர் செய்ய முடியாது.',
            'order_via_whatsapp' => 'WhatsApp மூலம் ஆர்டர் செய்',
            'place_order' => 'ஆர்டரை உறுதிப்படுத்து',
            'whatsapp_send_notice' => 'முக்கியம்: WhatsApp திறந்த பிறகு, உங்கள் ஆர்டரை சமர்ப்பிக்க WhatsApp-ல் Send பொத்தானை அழுத்தவும். உங்கள் ஆர்டர் குறிப்பு எண் கீழே சேமிக்கப்பட்டுள்ளது.',
            'order_reference' => 'ஆர்டர் குறிப்பு எண்',
            'copy_reference' => 'குறிப்பு எண்ணை நகலெடு',
            'err_required_field' => 'இந்த புலம் கட்டாயமாகும்.',
            'err_invalid_phone' => 'சரியான இலங்கை தொலைபேசி எண்ணை உள்ளிடவும் (எ.கா: 07X XXX XXXX).',
            'err_phones_must_differ' => 'முதன்மை மற்றும் மாற்று தொலைபேசி எண்கள் வேறுபட்டிருக்க வேண்டும்.',
            'err_location_required' => 'உங்கள் GPS இடம் அல்லது Google Maps இணைப்பை வழங்கவும்.',
            'err_duplicate_order' => 'இந்த ஆர்டர் ஏற்கனவே சமர்ப்பிக்கப்பட்டது. உங்கள் ஆர்டர் குறிப்பு எண்ணைச் சரிபார்க்கவும்.',
            'order_confirmed' => 'ஆர்டர் உறுதிப்படுத்தப்பட்டது',

            // Track Order
            'track_your_order' => 'உங்கள் ஆர்டரைக் கண்காணிக்கவும்',
            'track_order_subtitle' => 'உங்கள் ஆர்டர் சுருக்கம் மற்றும் நிலையைப் பார்க்க ஆர்டர் குறிப்பு எண் மற்றும் முதன்மை தொலைபேசி எண்ணை உள்ளிடவும்.',
            'enter_order_ref' => 'ஆர்டர் குறிப்பு எண் (எ.கா: WA261214...)',
            'enter_primary_phone' => 'முதன்மை தொலைபேசி எண்',
            'track_now' => 'ஆர்டரைத் தேடு',
            'order_not_found' => 'பொருந்தும் ஆர்டர் எதுவும் கிடைக்கவில்லை. உங்கள் குறிப்பு எண் மற்றும் தொலைபேசி எண்ணைச் சரிபார்க்கவும்.',
            'order_status' => 'ஆர்டர் நிலை',
            'ordered_items' => 'ஆர்டர் செய்த பொருட்கள்',

            // Shops & Restaurants
            'open_now' => 'இப்போது திறந்துள்ளது',
            'closed_now' => 'மூடப்பட்டுள்ளது',
            'opening_hours' => 'திறந்திருக்கும் நேரம்',
            'shop_closed_notice' => 'இந்த கடை/உணவகம் தற்போது மூடப்பட்டுள்ளது. ஆர்டர்கள் ஏற்கப்படவில்லை.',
            'browse_menu' => 'மெனு & பொருட்களைப் பார்',

            // Buy For Me & Send Anything
            'special_service' => 'AnyCart சிறப்பு சேவை',
            'bfm_subtitle' => 'AnyCart-ல் பட்டியலிடப்படாத பொருள் தேவையா? என்ன வாங்க வேண்டும் என்று சொல்லுங்கள். தெனியாய 10 கி.மீ.க்குள் நாங்கள் வாங்கி டெலிவரி செய்வோம்.',
            'send_subtitle' => 'தெனியாய விநியோக பகுதிக்குள் பார்சல்கள், ஆவணங்கள் அல்லது பரிசுகளைப் பாதுகாப்பாக அனுப்பி நேரலையில் கண்காணிக்கவும்.',
            'contact_number' => 'தொடர்பு எண்',
            'product_name_desc' => 'பொருளின் பெயர் அல்லது விவரம்',
            'estimated_budget' => 'மதிப்பிடப்பட்ட பட்ஜெட் (LKR)',
            'shop_name_optional' => 'கடையின் பெயர் (விரும்பினால்)',
            'product_url_optional' => 'பொருளின் URL / இணைப்பு (விரும்பினால்)',
            'submit_request' => 'கோரிக்கையை சமர்ப்பி',
            'request_received' => 'கோரிக்கை பெறப்பட்டது',
            'quoted_product_price' => 'மதிப்பிடப்பட்ட பொருள் விலை',
            'quoted_delivery_fee' => 'மதிப்பிடப்பட்ட விநியோக கட்டணம்',
            'approve_quotation' => 'விலைப் பட்டியலை அங்கீகரித்து தொடரவும்',
            'cancel_request' => 'கோரிக்கையை ரத்து செய்',
            'pickup_address' => 'எடுக்கும் முகவரி',
            'dropoff_address' => 'சேர்க்கும் முகவரி',
            'recipient_name' => 'பெறுநரின் பெயர்',
            'recipient_phone' => 'பெறுநரின் தொலைபேசி எண்',
            'parcel_weight' => 'பார்சல் எடை (கிலோ)',
            'parcel_size' => 'பார்சல் அளவு',
            'fragile_items' => 'உடையக்கூடிய பொருட்கள் உள்ளதா?',
            'yes' => 'ஆம்',
            'no' => 'இல்லை',
            'track_service_request' => 'சேவை கோரிக்கையைக் கண்காணிக்கவும்',
            'request_ref_number' => 'கோரிக்கை குறிப்பு எண்',

            // Loyalty & Badges
            'loyalty_points' => 'லாயல்டி புள்ளிகள்',
            'loyalty_rewards' => 'புள்ளிகள் & வெகுமதிகள்',
            'current_balance' => 'தற்போதைய புள்ளி இருப்பு',
            'points_history' => 'புள்ளி பரிவர்த்தனை வரலாறு',
            'next_reward_progress' => 'அடுத்த வெகுமதிக்கான முன்னேற்றம்',
            'loyalty_badge' => 'லாயல்டி பேட்ஜ்',
            'next_badge' => 'அடுத்த பேட்ஜ்',
            'badge_benefits' => 'பேட்ஜ் நன்மைகள்',
            'delivery_membership' => 'விநியோக உறுப்பினர் திட்டம்',
            'delivery_membership_note' => 'உங்கள் விநியோக உறுப்பினர் திட்டம் உங்கள் லாயல்டி பேட்ஜ் மற்றும் வெகுமதிகளிலிருந்து சுயாதீனமாக செயல்படுகிறது.',

            // Additional Storefront, Banner, Checkout & Confirmation Keys
            'banner_default_title' => 'தரமான ஷாப்பிங் உங்கள் வாசலில்',
            'banner_video_title' => 'AnyCart — அனைத்தும் உங்கள் வாசலில்',
            'banner_badge_quality' => 'தரமான ஷாப்பிங்',
            'banner_badge_doorstep' => 'உங்கள் வாசலில்',
            'welcome_to' => 'நல்வரவு',
            'shop_by_collection' => 'வகை வாரியாக வாங்குங்கள்',
            'view_all_categories' => 'அனைத்து வகைகளையும் பார்',
            'latest_products' => 'புதிய பொருட்கள்',
            'browse_products' => 'பொருட்களைப் பார்',
            'clear_cart' => 'கூடையை காலி செய்',
            'you_may_also_like' => 'நீங்கள் விரும்பக்கூடியவை',
            'secure_payments' => 'பாதுகாப்பான கட்டணம்',
            'customer_support' => 'வாடிக்கையாளர் சேவை',
            'province' => 'மாகாணம்',
            'town_city' => 'நகரம்',
            'postal_code' => 'அஞ்சல் குறியீடு',
            'address_line_1' => 'முகவரி வரி 1',
            'address_line_2' => 'முகவரி வரி 2 (விரும்பினால்)',
            'order_notes' => 'ஆர்டர் குறிப்புகள் (விரும்பினால்)',
            'payment_method' => 'கட்டண முறை',
            'cash_on_delivery' => 'பொருள் பெற்ற பின் பணம்',
            'card_payment' => 'அட்டை கட்டணம்',
            'select_province' => 'மாகாணத்தைத் தேர்ந்தெடுக்கவும்',
            'select_province_first' => 'முதலில் மாகாணத்தைத் தேர்ந்தெடுக்கவும்',
            'order_placed' => 'ஆர்டர் செய்யப்பட்டது',
            'processing' => 'செயலாக்கத்தில்',
            'shipped' => 'அனுப்பப்பட்டது',
            'delivered' => 'விநியோகிக்கப்பட்டது',
            'order_confirmed_title' => 'ஆர்டர் உறுதிப்படுத்தப்பட்டது',
            'order_thank_you' => 'உங்கள் ஆர்டருக்கு நன்றி!',
            'download_invoice' => 'இன்வாய்ஸ் பதிவிறக்கு',
            'no_items_category' => 'இந்த வகையில் பொருட்கள் இல்லை',
            'notes' => 'குறிப்புகள்',
            'buy_now' => 'இப்போது வாங்கு',
            'in_stock_label' => 'கையிருப்பில் உள்ளது',
            'confirm_logout' => 'வெளியேறுவதை உறுதிப்படுத்து',
            'confirm_logout_msg' => 'உங்கள் கணக்கிலிருந்து வெளியேற விரும்புகிறீர்களா?',
            'yes_logout' => 'ஆம், வெளியேறு',
            'stay_updated' => 'தொடர்ந்து இணைந்திருங்கள்',
            'subscribe' => 'சந்தா சேர்',
            'enter_your_email' => 'உங்கள் மின்னஞ்சலை உள்ளிடவும்',
            'collections' => 'வகைகள்',
            'customer_service' => 'வாடிக்கையாளர் சேவை',
            'product_col' => 'பொருள்',
            'total_col' => 'மொத்தம்',
        ],
    ];
}

function t(string $key, array $replace = []): string
{
    static $dict = null;
    if ($dict === null) {
        $dict = anycart_i18n_dictionary();
    }

    $lang = current_lang();
    $text = $dict[$lang][$key] ?? $dict['en'][$key] ?? $key;
    if (!empty($replace)) {
        foreach ($replace as $k => $v) {
            $text = str_replace(':' . $k, (string)$v, $text);
        }
    }
    return $text;
}

function t_category(string $name): string
{
    static $catMap = [
        'groceries' => ['si' => 'සිල්ලර බඩු', 'ta' => 'மளிகைப் பொருட்கள்'],
        'vegetables' => ['si' => 'එළවළු', 'ta' => 'காய்கறிகள்'],
        'fruits' => ['si' => 'පළතුරු', 'ta' => 'பழங்கள்'],
        'meat & fish' => ['si' => 'මස් සහ මාළු', 'ta' => 'இறைச்சி & மீன்'],
        'spices' => ['si' => 'කුළුබඩු', 'ta' => 'மசாலாப் பொருட்கள்'],
        'bakery' => ['si' => 'බේකරි නිෂ්පාදන', 'ta' => 'பேக்கரி'],
        'food & restaurants' => ['si' => 'ආහාර සහ ආපනශාලා', 'ta' => 'உணவு & உணவகங்கள்'],
        'local shops' => ['si' => 'ප්‍රාදේශීය වෙළඳසැල්', 'ta' => 'உள்ளூர் கடைகள்'],
        'beverages' => ['si' => 'පාන වර්ග', 'ta' => 'பானங்கள்'],
        'dairy' => ['si' => 'කිරි නිෂ්පාදන', 'ta' => 'பால் பொருட்கள்'],
        'household' => ['si' => 'ගෘහ භාණ්ඩ', 'ta' => 'வீட்டுப் பொருட்கள்'],
        'personal care' => ['si' => 'පුද්ගලික සත්කාර', 'ta' => 'தனிப்பட்ட பராமரிப்பு'],
        'gas' => ['si' => 'ගෑස්', 'ta' => 'எரிவாயு (Gas)'],
        'cement' => ['si' => 'සිමෙන්ති', 'ta' => 'சிமெண்ட்'],
        'snacks' => ['si' => 'කෙටි කෑම', 'ta' => 'சிற்றுண்டிகள்'],
        'electronics' => ['si' => 'ඉලෙක්ට්‍රොනික උපකරණ', 'ta' => 'மின்னணுவியல்'],
        'pharmacy' => ['si' => 'ෆාමසි', 'ta' => 'மருந்தகம்'],
    ];
    $lang = current_lang();
    if ($lang === 'en') {
        return $name;
    }
    $norm = strtolower(trim($name));
    return $catMap[$norm][$lang] ?? $name;
}

function t_status(string $status): string
{
    static $statusMap = [
        'pending' => ['en' => 'Pending', 'si' => 'පොරොත්තුවෙන්', 'ta' => 'நிலுவையில்'],
        'confirmed' => ['en' => 'Confirmed', 'si' => 'තහවුරු කරන ලදී', 'ta' => 'உறுதிப்படுத்தப்பட்டது'],
        'processing' => ['en' => 'Processing', 'si' => 'සැකසෙමින් පවතී', 'ta' => 'செயலாக்கத்தில்'],
        'in_transit' => ['en' => 'In Transit', 'si' => 'බෙදාහරිමින් පවතී', 'ta' => 'வழியில் உள்ளது'],
        'shipped' => ['en' => 'Dispatched', 'si' => 'පිටත් කරන ලදී', 'ta' => 'அனுப்பப்பட்டது'],
        'delivered' => ['en' => 'Delivered', 'si' => 'බෙදාහරින ලදී', 'ta' => 'விநியோகிக்கப்பட்டது'],
        'completed' => ['en' => 'Completed', 'si' => 'සම්පූර්ණයි', 'ta' => 'முடிந்தது'],
        'cancelled' => ['en' => 'Cancelled', 'si' => 'අවලංගු කරන ලදී', 'ta' => 'ரத்து செய்யப்பட்டது'],
        'quoted' => ['en' => 'Quotation Ready', 'si' => 'මිල ගණන් සූදානම්', 'ta' => 'விலைப்பட்டியல் தயார்'],
        'approved' => ['en' => 'Approved', 'si' => 'අනුමත කරන ලදී', 'ta' => 'அங்கீகரிக்கப்பட்டது'],
        'in_progress' => ['en' => 'In Progress', 'si' => 'ක්‍රියාත්මක වෙමින්', 'ta' => 'நடைபெறுகிறது'],
        'picked_up' => ['en' => 'Picked Up', 'si' => 'භාරගන්නා ලදී', 'ta' => 'எடுக்கப்பட்டது'],
    ];
    $lang = current_lang();
    $key = strtolower(trim($status));
    return $statusMap[$key][$lang] ?? ucfirst(str_replace('_', ' ', $key));
}

function i18n_js_translations(): array
{
    $keys = [
        'promo_guest_title', 'promo_guest_message', 'register_login', 'continue_regular_price',
        'added_to_cart', 'out_of_stock', 'err_required_field', 'err_invalid_phone',
        'err_phones_must_differ', 'err_location_required', 'delivery_out_of_range',
        'whatsapp_send_notice', 'err_duplicate_order', 'close', 'open_now', 'closed_now',
        'shop_closed_notice', 'unavailable', 'copy_reference'
    ];
    $out = [];
    foreach ($keys as $k) {
        $out[$k] = t($k);
    }
    return $out;
}

/**
 * Resolve banner image, title, and subtitle for the active language (en / si / ta)
 * with graceful fallback to the default/English values.
 */
function anycart_banner_for_lang(array $banner): array
{
    $lang = current_lang();
    $image = trim((string)($banner['image'] ?? ''));
    $title = trim((string)($banner['title'] ?? ''));
    $subtitle = trim((string)($banner['subtitle'] ?? ''));

    if ($lang === 'si') {
        if (!empty($banner['image_si'])) $image = trim((string)$banner['image_si']);
        if (!empty($banner['title_si'])) $title = trim((string)$banner['title_si']);
        if (!empty($banner['subtitle_si'])) $subtitle = trim((string)$banner['subtitle_si']);
    } elseif ($lang === 'ta') {
        if (!empty($banner['image_ta'])) $image = trim((string)$banner['image_ta']);
        if (!empty($banner['title_ta'])) $title = trim((string)$banner['title_ta']);
        if (!empty($banner['subtitle_ta'])) $subtitle = trim((string)$banner['subtitle_ta']);
    }

    return [
        'image' => $image,
        'title' => $title,
        'subtitle' => $subtitle,
    ];
}
