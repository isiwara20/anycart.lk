<?php
/**
 * Create customer tables that the storefront and admin dashboard expect
 * when an older database was imported without them.
 */
function anycart_ensure_core_tables(): void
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

        $db->exec("CREATE TABLE IF NOT EXISTS users (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) NOT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            password VARCHAR(255) NOT NULL,
            remember_token VARCHAR(64) DEFAULT NULL,
            points INT(11) DEFAULT 0,
            dob DATE DEFAULT NULL,
            address VARCHAR(255) DEFAULT NULL,
            city VARCHAR(100) DEFAULT NULL,
            district VARCHAR(100) DEFAULT NULL,
            postal_code VARCHAR(10) DEFAULT NULL,
            profile_photo VARCHAR(255) DEFAULT NULL,
            email_updates TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY email (email)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS wishlist (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            product_id INT(11) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY unique_wishlist_item (user_id, product_id),
            KEY product_id (product_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS user_saved_addresses (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            label VARCHAR(50) DEFAULT 'Home',
            full_name VARCHAR(100) DEFAULT NULL,
            phone VARCHAR(20) DEFAULT NULL,
            address VARCHAR(255) NOT NULL,
            city VARCHAR(100) DEFAULT NULL,
            district VARCHAR(100) DEFAULT NULL,
            postal_code VARCHAR(10) DEFAULT NULL,
            is_default TINYINT(1) DEFAULT 0,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT NULL,
            PRIMARY KEY (id),
            KEY idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS testimonials (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) DEFAULT NULL,
            name VARCHAR(100) NOT NULL,
            email VARCHAR(150) DEFAULT NULL,
            rating INT(11) NOT NULL DEFAULT 5,
            message TEXT NOT NULL,
            order_number VARCHAR(50) DEFAULT NULL,
            status ENUM('pending','approved','rejected') DEFAULT 'pending',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS supplier_settlements (
            id INT(11) NOT NULL AUTO_INCREMENT,
            settlement_number VARCHAR(50) NOT NULL,
            supplier_id INT(11) NOT NULL,
            period_start DATE DEFAULT NULL,
            period_end DATE DEFAULT NULL,
            gross_sales_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            marketplace_commission_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            payment_processing_fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            authorized_adjustments DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            net_payable_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            payment_status ENUM('pending','eligible','processing','paid','on_hold','disputed') NOT NULL DEFAULT 'pending',
            payment_reference VARCHAR(100) DEFAULT NULL,
            payment_receipt_path VARCHAR(255) DEFAULT NULL,
            paid_at DATETIME DEFAULT NULL,
            admin_id INT(11) DEFAULT NULL,
            notes TEXT DEFAULT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY settlement_number (settlement_number),
            KEY idx_settlement_supplier (supplier_id),
            KEY idx_settlement_status (payment_status)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $db->exec("CREATE TABLE IF NOT EXISTS supplier_adjustments (
            id INT(11) NOT NULL AUTO_INCREMENT,
            supplier_id INT(11) NOT NULL,
            order_id INT(11) DEFAULT NULL,
            amount DECIMAL(10,2) NOT NULL,
            type ENUM('refund_deduction','chargeback','fee_reversal','custom_adjustment','penalty') NOT NULL,
            reason TEXT NOT NULL,
            authorized_by_admin_id INT(11) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY supplier_id (supplier_id),
            KEY order_id (order_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        $orderItemColumns = [];
        foreach ($db->query('SHOW COLUMNS FROM order_items') as $row) {
            $orderItemColumns[$row['Field']] = true;
        }
        $orderItemAdds = [
            'supplier_id' => 'ALTER TABLE order_items ADD COLUMN supplier_id INT(11) DEFAULT NULL',
            'commission_rate' => 'ALTER TABLE order_items ADD COLUMN commission_rate DECIMAL(5,2) NOT NULL DEFAULT 1.00',
            'commission_amount' => 'ALTER TABLE order_items ADD COLUMN commission_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00',
            'payment_fee_rate' => 'ALTER TABLE order_items ADD COLUMN payment_fee_rate DECIMAL(5,2) NOT NULL DEFAULT 2.50',
            'payment_fee_amount' => 'ALTER TABLE order_items ADD COLUMN payment_fee_amount DECIMAL(10,2) NOT NULL DEFAULT 0.00',
            'supplier_net_payable' => 'ALTER TABLE order_items ADD COLUMN supplier_net_payable DECIMAL(10,2) NOT NULL DEFAULT 0.00',
            'settlement_status' => "ALTER TABLE order_items ADD COLUMN settlement_status ENUM('pending','on_hold','eligible','processing','paid','disputed') NOT NULL DEFAULT 'pending'",
            'settlement_id' => 'ALTER TABLE order_items ADD COLUMN settlement_id INT(11) DEFAULT NULL',
        ];
        foreach ($orderItemAdds as $name => $sql) {
            if (!isset($orderItemColumns[$name])) {
                $db->exec($sql);
            }
        }

        $complaintColumns = [];
        foreach ($db->query('SHOW COLUMNS FROM complaints') as $row) {
            $complaintColumns[$row['Field']] = true;
        }
        if (!isset($complaintColumns['hold_supplier_payout'])) {
            $db->exec('ALTER TABLE complaints ADD COLUMN hold_supplier_payout TINYINT(1) NOT NULL DEFAULT 0');
        }

        // Users: loyalty badge + delivery membership plan (independent systems)
        $userCols = [];
        foreach ($db->query('SHOW COLUMNS FROM users') as $row) {
            $userCols[$row['Field']] = true;
        }
        if (!isset($userCols['loyalty_badge_id'])) {
            $db->exec('ALTER TABLE users ADD COLUMN loyalty_badge_id INT(11) DEFAULT NULL');
        }
        if (!isset($userCols['delivery_membership_plan'])) {
            $db->exec("ALTER TABLE users ADD COLUMN delivery_membership_plan VARCHAR(50) DEFAULT NULL");
        }

        // Orders: guest checkout, two phones, location pin, distance, additional charges, rider, partner receipt, loyalty
        try {
            $db->exec("ALTER TABLE orders DROP FOREIGN KEY orders_ibfk_1");
        } catch (Throwable $e) {}
        try {
            $db->exec("ALTER TABLE orders MODIFY COLUMN user_id INT(11) NULL DEFAULT NULL");
        } catch (Throwable $e) {}
        try {
            $db->exec("ALTER TABLE orders MODIFY COLUMN order_status ENUM('pending','confirmed','receipt_uploaded','awaiting_admin_verification','processing','shipped','in_transit','delivered','completed','cancelled','refund_requested','refunded','disputed') NOT NULL DEFAULT 'pending'");
        } catch (Throwable $e) {}

        $orderCols = [];
        foreach ($db->query('SHOW COLUMNS FROM orders') as $row) {
            $orderCols[$row['Field']] = true;
        }
        $orderAdds = [
            'is_guest' => 'ALTER TABLE orders ADD COLUMN is_guest TINYINT(1) NOT NULL DEFAULT 0',
            'alt_phone' => 'ALTER TABLE orders ADD COLUMN alt_phone VARCHAR(25) DEFAULT NULL',
            'delivery_lat' => 'ALTER TABLE orders ADD COLUMN delivery_lat DECIMAL(10,7) DEFAULT NULL',
            'delivery_lng' => 'ALTER TABLE orders ADD COLUMN delivery_lng DECIMAL(10,7) DEFAULT NULL',
            'location_pin_url' => 'ALTER TABLE orders ADD COLUMN location_pin_url VARCHAR(500) DEFAULT NULL',
            'delivery_distance_km' => 'ALTER TABLE orders ADD COLUMN delivery_distance_km DECIMAL(6,2) DEFAULT NULL',
            'additional_charges' => 'ALTER TABLE orders ADD COLUMN additional_charges DECIMAL(10,2) NOT NULL DEFAULT 0.00',
            'submission_token' => 'ALTER TABLE orders ADD COLUMN submission_token VARCHAR(64) DEFAULT NULL',
            'partner_received' => 'ALTER TABLE orders ADD COLUMN partner_received TINYINT(1) NOT NULL DEFAULT 0',
            'partner_received_at' => 'ALTER TABLE orders ADD COLUMN partner_received_at DATETIME DEFAULT NULL',
            'rider_id' => 'ALTER TABLE orders ADD COLUMN rider_id INT(11) DEFAULT NULL',
            'rider_name' => 'ALTER TABLE orders ADD COLUMN rider_name VARCHAR(120) DEFAULT NULL',
            'rider_phone' => 'ALTER TABLE orders ADD COLUMN rider_phone VARCHAR(30) DEFAULT NULL',
            'loyalty_points_awarded' => 'ALTER TABLE orders ADD COLUMN loyalty_points_awarded INT(11) NOT NULL DEFAULT 0',
            'loyalty_points_reversed' => 'ALTER TABLE orders ADD COLUMN loyalty_points_reversed TINYINT(1) NOT NULL DEFAULT 0',
            'loyalty_discount' => 'ALTER TABLE orders ADD COLUMN loyalty_discount DECIMAL(10,2) NOT NULL DEFAULT 0.00',
        ];
        foreach ($orderAdds as $col => $sql) {
            if (!isset($orderCols[$col])) {
                $db->exec($sql);
            }
        }
        try {
            $db->exec('ALTER TABLE orders ADD UNIQUE KEY uniq_submission_token (submission_token)');
        } catch (Throwable $e) {}

        // Products: category charge type (gas, cement, heavy, none)
        $prodCols = [];
        foreach ($db->query('SHOW COLUMNS FROM products') as $row) {
            $prodCols[$row['Field']] = true;
        }
        if (!isset($prodCols['category_charge_type'])) {
            $db->exec("ALTER TABLE products ADD COLUMN category_charge_type VARCHAR(30) DEFAULT 'none'");
        }

        // Suppliers (Partner Shops & Restaurants): type & hours
        $supCols = [];
        foreach ($db->query('SHOW COLUMNS FROM suppliers') as $row) {
            $supCols[$row['Field']] = true;
        }
        $supAdds = [
            'partner_type' => "ALTER TABLE suppliers ADD COLUMN partner_type ENUM('shop','restaurant','supplier') NOT NULL DEFAULT 'shop'",
            'opening_time' => 'ALTER TABLE suppliers ADD COLUMN opening_time TIME DEFAULT NULL',
            'closing_time' => 'ALTER TABLE suppliers ADD COLUMN closing_time TIME DEFAULT NULL',
            'is_temporarily_closed' => 'ALTER TABLE suppliers ADD COLUMN is_temporarily_closed TINYINT(1) NOT NULL DEFAULT 0',
        ];
        foreach ($supAdds as $col => $sql) {
            if (!isset($supCols[$col])) {
                $db->exec($sql);
            }
        }

        // Loyalty Badges table
        $db->exec("CREATE TABLE IF NOT EXISTS loyalty_badges (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(60) NOT NULL,
            slug VARCHAR(60) NOT NULL,
            min_points INT(11) NOT NULL DEFAULT 0,
            min_orders INT(11) NOT NULL DEFAULT 0,
            discount_percent DECIMAL(5,2) NOT NULL DEFAULT 0.00,
            points_multiplier DECIMAL(4,2) NOT NULL DEFAULT 1.00,
            badge_color VARCHAR(20) NOT NULL DEFAULT '#F1592A',
            badge_icon VARCHAR(50) NOT NULL DEFAULT 'fa-award',
            benefits_text TEXT DEFAULT NULL,
            sort_order INT(11) NOT NULL DEFAULT 0,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_badge_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Loyalty Reward Rules (configurable in Admin Panel)
        $db->exec("CREATE TABLE IF NOT EXISTS loyalty_reward_rules (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            trigger_type ENUM('completed_orders','confirmed_prepayments') NOT NULL DEFAULT 'completed_orders',
            target_count INT(11) NOT NULL DEFAULT 10,
            reward_type ENUM('discount_percent','discount_fixed','bonus_points') NOT NULL DEFAULT 'discount_percent',
            reward_value DECIMAL(10,2) NOT NULL DEFAULT 10.00,
            description VARCHAR(255) DEFAULT NULL,
            is_active TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Loyalty Reward Claims
        $db->exec("CREATE TABLE IF NOT EXISTS loyalty_reward_claims (
            id INT(11) NOT NULL AUTO_INCREMENT,
            user_id INT(11) NOT NULL,
            rule_id INT(11) NOT NULL,
            order_id INT(11) DEFAULT NULL,
            reward_type VARCHAR(30) NOT NULL,
            reward_value DECIMAL(10,2) NOT NULL DEFAULT 0.00,
            status ENUM('available','used','reversed') NOT NULL DEFAULT 'available',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY idx_claim_user (user_id, status),
            KEY idx_claim_order (order_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");

        // Points history: allow reversed & bonus
        try {
            $db->exec("ALTER TABLE points_history MODIFY COLUMN type ENUM('earned','redeemed','reversed','bonus') DEFAULT 'earned'");
        } catch (Throwable $e) {}

        // Delivery Riders
        $db->exec("CREATE TABLE IF NOT EXISTS delivery_riders (
            id INT(11) NOT NULL AUTO_INCREMENT,
            name VARCHAR(120) NOT NULL,
            phone VARCHAR(30) NOT NULL,
            vehicle_number VARCHAR(40) DEFAULT NULL,
            status ENUM('active','inactive') NOT NULL DEFAULT 'active',
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci");
    } catch (Throwable $e) {
        // Do not block the page if schema repair cannot run.
    }
}
