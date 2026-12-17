<?php
/**
 * AnyCart Loyalty Points, Rewards & Badges Helper (Registered Customers Only)
 * Operates independently from Delivery Membership Plans.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../dal/PointsDAL.php';
require_once __DIR__ . '/../dal/SiteSettingsDAL.php';

function anycart_loyalty_ensure_defaults(PDO $db): void
{
    static $seeded = false;
    if ($seeded) {
        return;
    }
    $seeded = true;

    try {
        $badgeCount = (int)$db->query('SELECT COUNT(*) FROM loyalty_badges')->fetchColumn();
        if ($badgeCount === 0) {
            $stmt = $db->prepare("INSERT INTO loyalty_badges (name, slug, min_points, min_orders, discount_percent, points_multiplier, badge_color, badge_icon, benefits_text, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute(['Member', 'member', 0, 0, 0, 1.00, '#64748b', 'fa-user-check', 'Earn 1 loyalty point per LKR 100 spent.', 1]);
            $stmt->execute(['Plus', 'plus', 100, 3, 3.00, 1.25, '#f59e0b', 'fa-star', '1.25x points multiplier & 3% member bonus discount on eligible orders.', 2]);
            $stmt->execute(['Pro', 'pro', 350, 8, 5.00, 1.50, '#F1592A', 'fa-crown', '1.5x points multiplier, 5% member discount & priority support.', 3]);
            $stmt->execute(['Premium', 'premium', 800, 15, 8.00, 2.00, '#7c3aed', 'fa-gem', '2x points multiplier, 8% member discount & exclusive VIP offers.', 4]);
        }

        $ruleCount = (int)$db->query('SELECT COUNT(*) FROM loyalty_reward_rules')->fetchColumn();
        if ($ruleCount === 0) {
            $stmt = $db->prepare("INSERT INTO loyalty_reward_rules (name, trigger_type, target_count, reward_type, reward_value, description, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
            $stmt->execute(['10 Orders Milestone Discount', 'completed_orders', 10, 'discount_percent', 10.00, 'Complete 10 orders to unlock 10% off your next order.', 1]);
            $stmt->execute(['5 Confirmed Prepayments Bonus', 'confirmed_prepayments', 5, 'bonus_points', 100.00, 'Make 5 confirmed prepayments to receive 100 bonus loyalty points.', 1]);
        }
    } catch (Throwable $e) {
        // Ignore if tables are not ready
    }
}

function anycart_loyalty_config(): array
{
    $settings = new SiteSettingsDAL();
    return [
        'enabled' => $settings->get('loyalty_enabled', '1') === '1',
        'lkr_per_point' => max(1, (int)$settings->get('loyalty_lkr_per_point', '100')),
        'point_value_lkr' => max(0.1, (float)$settings->get('loyalty_point_value_lkr', '1')),
    ];
}

function anycart_loyalty_sync_badge(int $userId): ?array
{
    $db = Database::getInstance();
    if (!$db || $userId <= 0) {
        return null;
    }
    anycart_loyalty_ensure_defaults($db);

    $points = (int)$db->query("SELECT COALESCE(points, 0) FROM users WHERE id = " . (int)$userId)->fetchColumn();
    $completedOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE user_id = " . (int)$userId . " AND order_status IN ('confirmed','processing','shipped','in_transit','delivered','completed')")->fetchColumn();

    $badges = $db->query("SELECT * FROM loyalty_badges WHERE is_active = 1 ORDER BY sort_order ASC, min_points ASC")->fetchAll(PDO::FETCH_ASSOC);
    $matchedBadge = null;
    foreach ($badges as $b) {
        if ($points >= (int)$b['min_points'] && $completedOrders >= (int)$b['min_orders']) {
            $matchedBadge = $b;
        }
    }

    if ($matchedBadge) {
        $stmt = $db->prepare("UPDATE users SET loyalty_badge_id = :bid WHERE id = :uid");
        $stmt->execute([':bid' => (int)$matchedBadge['id'], ':uid' => $userId]);
    }
    return $matchedBadge;
}

function anycart_loyalty_user_summary(int $userId): array
{
    $db = Database::getInstance();
    if (!$db || $userId <= 0) {
        return [];
    }
    anycart_loyalty_ensure_defaults($db);

    $pointsDAL = new PointsDAL();
    $points = $pointsDAL->getUserPoints($userId);
    $history = $pointsDAL->getHistory($userId, 50);

    $completedOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE user_id = " . (int)$userId . " AND order_status IN ('confirmed','processing','shipped','in_transit','delivered','completed')")->fetchColumn();
    $confirmedPrepayments = (int)$db->query("SELECT COUNT(*) FROM orders WHERE user_id = " . (int)$userId . " AND payment_status = 'paid' AND order_status NOT IN ('cancelled','refunded')")->fetchColumn();

    $badges = $db->query("SELECT * FROM loyalty_badges WHERE is_active = 1 ORDER BY sort_order ASC, min_points ASC")->fetchAll(PDO::FETCH_ASSOC);
    $currentBadge = anycart_loyalty_sync_badge($userId);
    $nextBadge = null;
    foreach ($badges as $b) {
        if (!$currentBadge || (int)$b['sort_order'] > (int)$currentBadge['sort_order']) {
            if ($points < (int)$b['min_points'] || $completedOrders < (int)$b['min_orders']) {
                $nextBadge = $b;
                break;
            }
        }
    }

    $rules = $db->query("SELECT * FROM loyalty_reward_rules WHERE is_active = 1 ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
    $ruleProgress = [];
    foreach ($rules as $r) {
        $target = max(1, (int)$r['target_count']);
        $currentCount = $r['trigger_type'] === 'confirmed_prepayments' ? $confirmedPrepayments : $completedOrders;
        $mod = $currentCount % $target;
        $progressCount = ($currentCount > 0 && $mod === 0) ? $target : $mod;
        $remaining = max(0, $target - $progressCount);
        $ruleProgress[] = [
            'rule' => $r,
            'current' => $currentCount,
            'progress' => $progressCount,
            'target' => $target,
            'remaining' => $remaining,
            'percent' => min(100, (int)round(($progressCount / $target) * 100)),
        ];
    }

    $availableClaims = $db->prepare("SELECT c.*, r.name AS rule_name FROM loyalty_reward_claims c LEFT JOIN loyalty_reward_rules r ON r.id = c.rule_id WHERE c.user_id = :uid AND c.status = 'available' ORDER BY c.id DESC");
    $availableClaims->execute([':uid' => $userId]);
    $claims = $availableClaims->fetchAll(PDO::FETCH_ASSOC);

    $userStmt = $db->prepare("SELECT delivery_membership_plan FROM users WHERE id = :uid");
    $userStmt->execute([':uid' => $userId]);
    $deliveryMembershipPlan = $userStmt->fetchColumn() ?: 'Standard (Pay-per-delivery)';

    return [
        'points' => $points,
        'history' => $history,
        'completed_orders' => $completedOrders,
        'confirmed_prepayments' => $confirmedPrepayments,
        'current_badge' => $currentBadge,
        'next_badge' => $nextBadge,
        'all_badges' => $badges,
        'rule_progress' => $ruleProgress,
        'available_claims' => $claims,
        'delivery_membership_plan' => $deliveryMembershipPlan,
    ];
}

/**
 * Award points & milestone rewards when an order is confirmed/delivered/completed.
 */
function anycart_loyalty_award_for_order(int $orderId): void
{
    $db = Database::getInstance();
    if (!$db || $orderId <= 0) {
        return;
    }
    anycart_loyalty_ensure_defaults($db);
    $cfg = anycart_loyalty_config();
    if (!$cfg['enabled']) {
        return;
    }

    $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order || empty($order['user_id']) || !empty($order['is_guest'])) {
        return;
    }
    if ((int)($order['loyalty_points_awarded'] ?? 0) > 0) {
        return; // Already awarded
    }

    $userId = (int)$order['user_id'];
    $badge = anycart_loyalty_sync_badge($userId);
    $multiplier = $badge ? max(1.0, (float)$badge['points_multiplier']) : 1.0;

    $basePoints = (int)floor(((float)$order['total']) / $cfg['lkr_per_point']);
    $pointsEarned = (int)round($basePoints * $multiplier);

    $pointsDAL = new PointsDAL();
    if ($pointsEarned > 0) {
        $pointsDAL->addPoints($userId, $pointsEarned, 'Order #' . $order['order_number'] . ' loyalty points', $orderId);
    }

    $db->prepare("UPDATE orders SET loyalty_points_awarded = :pts, loyalty_points_reversed = 0, points_earned = :pts2 WHERE id = :id")
       ->execute([':pts' => $pointsEarned, ':pts2' => $pointsEarned, ':id' => $orderId]);

    // Check milestone rules
    $completedOrders = (int)$db->query("SELECT COUNT(*) FROM orders WHERE user_id = " . $userId . " AND order_status IN ('confirmed','processing','shipped','in_transit','delivered','completed')")->fetchColumn();
    $confirmedPrepayments = (int)$db->query("SELECT COUNT(*) FROM orders WHERE user_id = " . $userId . " AND payment_status = 'paid' AND order_status NOT IN ('cancelled','refunded')")->fetchColumn();

    $rules = $db->query("SELECT * FROM loyalty_reward_rules WHERE is_active = 1")->fetchAll(PDO::FETCH_ASSOC);
    foreach ($rules as $rule) {
        $target = max(1, (int)$rule['target_count']);
        $count = $rule['trigger_type'] === 'confirmed_prepayments'
            ? (($order['payment_status'] === 'paid') ? $confirmedPrepayments : 0)
            : $completedOrders;
        if ($count > 0 && ($count % $target) === 0) {
            if ($rule['reward_type'] === 'bonus_points') {
                $bonus = (int)$rule['reward_value'];
                if ($bonus > 0) {
                    $pointsDAL->addPoints($userId, $bonus, $rule['name'] . ' (Order #' . $order['order_number'] . ')', $orderId);
                }
            } else {
                $db->prepare("INSERT INTO loyalty_reward_claims (user_id, rule_id, order_id, reward_type, reward_value, status) VALUES (:uid, :rid, :oid, :rtype, :rval, 'available')")
                   ->execute([
                       ':uid' => $userId,
                       ':rid' => (int)$rule['id'],
                       ':oid' => $orderId,
                       ':rtype' => $rule['reward_type'],
                       ':rval' => (float)$rule['reward_value'],
                   ]);
            }
        }
    }

    anycart_loyalty_sync_badge($userId);
}

/**
 * Reverse previously awarded loyalty points and milestone rewards when an order is cancelled or refunded.
 */
function anycart_loyalty_reverse_for_order(int $orderId): void
{
    $db = Database::getInstance();
    if (!$db || $orderId <= 0) {
        return;
    }

    $stmt = $db->prepare("SELECT * FROM orders WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $orderId]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order || empty($order['user_id']) || !empty($order['is_guest'])) {
        return;
    }
    if ((int)($order['loyalty_points_reversed'] ?? 0) === 1) {
        return; // Already reversed
    }

    $userId = (int)$order['user_id'];
    $awarded = (int)($order['loyalty_points_awarded'] ?? 0);

    // Sum all earned points tied to this order (including milestone bonus points)
    $histStmt = $db->prepare("SELECT COALESCE(SUM(points), 0) FROM points_history WHERE user_id = :uid AND order_id = :oid AND type IN ('earned','bonus')");
    $histStmt->execute([':uid' => $userId, ':oid' => $orderId]);
    $totalFromHistory = (int)$histStmt->fetchColumn();
    $toReverse = max($awarded, $totalFromHistory);

    if ($toReverse > 0) {
        $db->prepare("UPDATE users SET points = GREATEST(0, COALESCE(points, 0) - :pts) WHERE id = :uid")
           ->execute([':pts' => $toReverse, ':uid' => $userId]);
        $db->prepare("INSERT INTO points_history (user_id, points, type, description, order_id) VALUES (:uid, :pts, 'reversed', :desc, :oid)")
           ->execute([
               ':uid' => $userId,
               ':pts' => $toReverse,
               ':desc' => 'Reversed points for cancelled/refunded Order #' . $order['order_number'],
               ':oid' => $orderId,
           ]);
    }

    // Reverse any milestone reward claims unlocked by this order
    $db->prepare("UPDATE loyalty_reward_claims SET status = 'reversed' WHERE order_id = :oid AND status = 'available'")
       ->execute([':oid' => $orderId]);

    $db->prepare("UPDATE orders SET loyalty_points_reversed = 1 WHERE id = :id")->execute([':id' => $orderId]);
    anycart_loyalty_sync_badge($userId);
}
