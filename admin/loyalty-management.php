<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$db = Database::getInstance();
if ($db) {
    anycart_loyalty_ensure_defaults($db);
}
$settingsDAL = new SiteSettingsDAL();
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $db) {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_points_config') {
        $settingsDAL->set('loyalty_enabled', isset($_POST['loyalty_enabled']) ? '1' : '0');
        $settingsDAL->set('loyalty_lkr_per_point', (string)max(1, (int)($_POST['loyalty_lkr_per_point'] ?? 100)));
        $msg = 'Loyalty points configuration saved!';
    } elseif ($action === 'add_rule') {
        $stmt = $db->prepare("INSERT INTO loyalty_reward_rules (name, trigger_type, target_count, reward_type, reward_value, description, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([
            trim((string)$_POST['name']),
            $_POST['trigger_type'] === 'confirmed_prepayments' ? 'confirmed_prepayments' : 'completed_orders',
            max(1, (int)$_POST['target_count']),
            in_array($_POST['reward_type'], ['discount_percent', 'discount_fixed', 'bonus_points'], true) ? $_POST['reward_type'] : 'discount_percent',
            (float)$_POST['reward_value'],
            trim((string)($_POST['description'] ?? '')),
        ]);
        $msg = 'Reward rule added!';
    } elseif ($action === 'toggle_rule') {
        $db->prepare("UPDATE loyalty_reward_rules SET is_active = IF(is_active=1,0,1) WHERE id = ?")->execute([(int)$_POST['rule_id']]);
        $msg = 'Reward rule updated.';
    } elseif ($action === 'add_badge') {
        $slug = strtolower(preg_replace('/[^a-z0-9]+/', '-', trim((string)$_POST['name'])));
        $stmt = $db->prepare("INSERT INTO loyalty_badges (name, slug, min_points, min_orders, discount_percent, points_multiplier, badge_color, badge_icon, benefits_text, sort_order, is_active) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)");
        $stmt->execute([
            trim((string)$_POST['name']),
            $slug ?: ('badge-' . time()),
            max(0, (int)$_POST['min_points']),
            max(0, (int)$_POST['min_orders']),
            max(0, (float)$_POST['discount_percent']),
            max(1.0, (float)$_POST['points_multiplier']),
            trim((string)($_POST['badge_color'] ?? '#F1592A')),
            trim((string)($_POST['badge_icon'] ?? 'fa-award')),
            trim((string)($_POST['benefits_text'] ?? '')),
            (int)($_POST['sort_order'] ?? 10),
        ]);
        $msg = 'Loyalty badge added!';
    } elseif ($action === 'toggle_badge') {
        $db->prepare("UPDATE loyalty_badges SET is_active = IF(is_active=1,0,1) WHERE id = ?")->execute([(int)$_POST['badge_id']]);
        $msg = 'Badge status updated.';
    }
}

$cfg = anycart_loyalty_config();
$rules = $db ? $db->query("SELECT * FROM loyalty_reward_rules ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC) : [];
$badges = $db ? $db->query("SELECT * FROM loyalty_badges ORDER BY sort_order ASC, min_points ASC")->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Loyalty & Badges - Admin | AnyCart</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-layout">
    <?php $currentPage = 'loyalty-management'; include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="main-content">
        <?php include __DIR__ . '/partials/topbar.php'; ?>
        <div class="dashboard-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fas fa-award" style="color:#F1592A;"></i> Loyalty Points, Rewards & Badges</h1>
                    <p class="page-subtitle">Configure loyalty points, milestone targets, and Plus / Pro / Premium badges</p>
                </div>
            </div>

            <?php if ($msg): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div>
            <?php endif; ?>

            <div class="table-card" style="padding:24px;margin-bottom:24px;">
                <h3 style="margin:0 0 12px;">Points Configuration</h3>
                <form method="POST" style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-end;">
                    <input type="hidden" name="action" value="save_points_config">
                    <label style="display:flex;align-items:center;gap:8px;font-size:13px;font-weight:600;">
                        <input type="checkbox" name="loyalty_enabled" value="1" <?php echo $cfg['enabled'] ? 'checked' : ''; ?>> Enable Loyalty Points
                    </label>
                    <div>
                        <label style="font-size:12px;font-weight:600;display:block;">LKR Spent per 1 Point</label>
                        <input class="form-control" type="number" min="1" name="loyalty_lkr_per_point" value="<?php echo (int)$cfg['lkr_per_point']; ?>">
                    </div>
                    <button type="submit" class="btn-primary"><i class="fas fa-save"></i> Save</button>
                </form>
            </div>

            <div class="table-card" style="padding:24px;margin-bottom:24px;">
                <h3 style="margin:0 0 12px;">Reward Milestone Rules</h3>
                <form method="POST" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(160px,1fr));gap:10px;margin-bottom:16px;">
                    <input type="hidden" name="action" value="add_rule">
                    <input class="form-control" name="name" placeholder="Rule Name" required>
                    <select class="form-control" name="trigger_type">
                        <option value="completed_orders">Completed Orders</option>
                        <option value="confirmed_prepayments">Confirmed Prepayments</option>
                    </select>
                    <input class="form-control" type="number" min="1" name="target_count" placeholder="Target (e.g. 10)" required>
                    <select class="form-control" name="reward_type">
                        <option value="discount_percent">Discount %</option>
                        <option value="discount_fixed">Discount LKR</option>
                        <option value="bonus_points">Bonus Points</option>
                    </select>
                    <input class="form-control" type="number" step="0.01" min="1" name="reward_value" placeholder="Value" required>
                    <input class="form-control" name="description" placeholder="Description">
                    <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Add Rule</button>
                </form>
                <table class="data-table" style="width:100%;">
                    <thead><tr><th>Name</th><th>Trigger</th><th>Target</th><th>Reward</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($rules as $r): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($r['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['trigger_type']); ?></td>
                            <td><?php echo (int)$r['target_count']; ?></td>
                            <td><?php echo htmlspecialchars($r['reward_type'] . ': ' . $r['reward_value']); ?></td>
                            <td><?php echo $r['is_active'] ? 'Active' : 'Inactive'; ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle_rule">
                                    <input type="hidden" name="rule_id" value="<?php echo (int)$r['id']; ?>">
                                    <button type="submit" class="btn-secondary" style="padding:4px 10px;font-size:12px;">Toggle</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="table-card" style="padding:24px;">
                <h3 style="margin:0 0 12px;">Loyalty Badges (Plus, Pro, Premium, etc.)</h3>
                <form method="POST" style="display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:10px;margin-bottom:16px;">
                    <input type="hidden" name="action" value="add_badge">
                    <input class="form-control" name="name" placeholder="Badge Name" required>
                    <input class="form-control" type="number" min="0" name="min_points" placeholder="Min Points" required>
                    <input class="form-control" type="number" min="0" name="min_orders" placeholder="Min Orders" required>
                    <input class="form-control" type="number" step="0.5" min="0" name="discount_percent" placeholder="Discount %">
                    <input class="form-control" type="number" step="0.1" min="1" name="points_multiplier" value="1.0" placeholder="Multiplier">
                    <input class="form-control" name="badge_color" value="#F1592A" placeholder="Hex Color">
                    <input class="form-control" name="benefits_text" placeholder="Benefits description">
                    <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Add Badge</button>
                </form>
                <table class="data-table" style="width:100%;">
                    <thead><tr><th>Badge</th><th>Min Points</th><th>Min Orders</th><th>Multiplier</th><th>Benefits</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($badges as $b): ?>
                        <tr>
                            <td><span style="padding:3px 10px;border-radius:999px;color:#fff;background:<?php echo htmlspecialchars($b['badge_color']); ?>;font-weight:700;font-size:12px;"><?php echo htmlspecialchars($b['name']); ?></span></td>
                            <td><?php echo (int)$b['min_points']; ?></td>
                            <td><?php echo (int)$b['min_orders']; ?></td>
                            <td><?php echo htmlspecialchars((string)$b['points_multiplier']); ?>x</td>
                            <td><?php echo htmlspecialchars($b['benefits_text'] ?? ''); ?></td>
                            <td><?php echo $b['is_active'] ? 'Active' : 'Inactive'; ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle_badge">
                                    <input type="hidden" name="badge_id" value="<?php echo (int)$b['id']; ?>">
                                    <button type="submit" class="btn-secondary" style="padding:4px 10px;font-size:12px;">Toggle</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>
</body>
</html>
