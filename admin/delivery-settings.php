<?php
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';

if (!isset($_SESSION['is_admin']) || !$_SESSION['is_admin']) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$db = Database::getInstance();
$msg = '';
$msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    if ($action === 'save_delivery_rates') {
        anycart_save_delivery_config($_POST);
        $msg = 'Deniyaya 10 KM delivery rates and coverage settings saved!';
    } elseif ($action === 'add_rider' && $db) {
        $rName = trim((string)($_POST['rider_name'] ?? ''));
        $rPhone = trim((string)($_POST['rider_phone'] ?? ''));
        $rVeh = trim((string)($_POST['vehicle_number'] ?? ''));
        if ($rName !== '' && $rPhone !== '') {
            $stmt = $db->prepare("INSERT INTO delivery_riders (name, phone, vehicle_number, status) VALUES (?, ?, ?, 'active')");
            $stmt->execute([$rName, $rPhone, $rVeh]);
            $msg = 'Delivery rider added!';
        } else {
            $msg = 'Rider name and phone are required.';
            $msgType = 'error';
        }
    } elseif ($action === 'toggle_rider' && $db) {
        $rid = (int)($_POST['rider_id'] ?? 0);
        if ($rid > 0) {
            $db->prepare("UPDATE delivery_riders SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$rid]);
            $msg = 'Rider status updated.';
        }
    }
}

$cfg = anycart_delivery_config();
$riders = $db ? $db->query("SELECT * FROM delivery_riders ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC) : [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Delivery & Riders - Admin | AnyCart</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
</head>
<body>
<div class="admin-layout">
    <?php $currentPage = 'delivery-settings'; include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="main-content">
        <?php include __DIR__ . '/partials/topbar.php'; ?>
        <div class="dashboard-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title"><i class="fas fa-truck" style="color:#F1592A;"></i> Delivery Rates, 10 KM Coverage & Riders</h1>
                    <p class="page-subtitle">Configure Deniyaya 10 KM radius, distance/weight/category charges, and delivery riders</p>
                </div>
            </div>

            <?php if ($msg): ?>
            <div class="alert alert-<?php echo $msgType; ?>"><?php echo htmlspecialchars($msg); ?></div>
            <?php endif; ?>

            <div class="table-card" style="padding:24px;margin-bottom:24px;">
                <h3 style="margin:0 0 14px;">Deniyaya Delivery Coverage & Pricing</h3>
                <form method="POST">
                    <input type="hidden" name="action" value="save_delivery_rates">
                    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(210px,1fr));gap:14px;">
                        <div><label style="font-size:12px;font-weight:600;">Deniyaya Ref Latitude</label><input class="form-control" type="number" step="0.0001" name="ref_lat" value="<?php echo htmlspecialchars((string)$cfg['ref_lat']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Deniyaya Ref Longitude</label><input class="form-control" type="number" step="0.0001" name="ref_lng" value="<?php echo htmlspecialchars((string)$cfg['ref_lng']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Max Delivery Radius (KM)</label><input class="form-control" type="number" step="0.5" name="max_radius_km" value="<?php echo htmlspecialchars((string)$cfg['max_radius_km']); ?>"></div>

                        <div><label style="font-size:12px;font-weight:600;">Tier 1 Max KM (e.g. 5)</label><input class="form-control" type="number" step="0.5" name="tier1_max_km" value="<?php echo htmlspecialchars((string)$cfg['tier1_max_km']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Tier 1 Fee (LKR)</label><input class="form-control" type="number" step="10" name="tier1_fee" value="<?php echo htmlspecialchars((string)$cfg['tier1_fee']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Tier 2 Max KM (e.g. 6)</label><input class="form-control" type="number" step="0.5" name="tier2_max_km" value="<?php echo htmlspecialchars((string)$cfg['tier2_max_km']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Tier 2 Fee (LKR)</label><input class="form-control" type="number" step="10" name="tier2_fee" value="<?php echo htmlspecialchars((string)$cfg['tier2_fee']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Tier 3 Max KM (e.g. 10)</label><input class="form-control" type="number" step="0.5" name="tier3_max_km" value="<?php echo htmlspecialchars((string)$cfg['tier3_max_km']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Tier 3 Fee (LKR)</label><input class="form-control" type="number" step="10" name="tier3_fee" value="<?php echo htmlspecialchars((string)$cfg['tier3_fee']); ?>"></div>

                        <div><label style="font-size:12px;font-weight:600;">Guest Extra Fee (LKR)</label><input class="form-control" type="number" step="10" name="guest_extra_fee" value="<?php echo htmlspecialchars((string)$cfg['guest_extra_fee']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Registered Discount on Fee (LKR)</label><input class="form-control" type="number" step="10" name="registered_discount_fee" value="<?php echo htmlspecialchars((string)$cfg['registered_discount_fee']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Registered Free Delivery Threshold (0=off)</label><input class="form-control" type="number" step="100" name="free_delivery_threshold" value="<?php echo htmlspecialchars((string)$cfg['free_delivery_threshold']); ?>"></div>

                        <div><label style="font-size:12px;font-weight:600;">Weight Threshold (KG)</label><input class="form-control" type="number" step="0.5" name="weight_threshold_kg" value="<?php echo htmlspecialchars((string)$cfg['weight_threshold_kg']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Extra Fee per KG over threshold (LKR)</label><input class="form-control" type="number" step="10" name="weight_extra_per_kg" value="<?php echo htmlspecialchars((string)$cfg['weight_extra_per_kg']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Gas Surcharge per unit (LKR)</label><input class="form-control" type="number" step="10" name="gas_surcharge" value="<?php echo htmlspecialchars((string)$cfg['gas_surcharge']); ?>"></div>
                        <div><label style="font-size:12px;font-weight:600;">Cement Surcharge per unit (LKR)</label><input class="form-control" type="number" step="10" name="cement_surcharge" value="<?php echo htmlspecialchars((string)$cfg['cement_surcharge']); ?>"></div>
                    </div>
                    <button type="submit" class="btn-primary" style="margin-top:16px;"><i class="fas fa-save"></i> Save Delivery Settings</button>
                </form>
            </div>

            <div class="table-card" style="padding:24px;">
                <h3 style="margin:0 0 14px;">Delivery Riders</h3>
                <form method="POST" style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:18px;">
                    <input type="hidden" name="action" value="add_rider">
                    <input class="form-control" name="rider_name" placeholder="Rider Name" required style="flex:1;min-width:180px;">
                    <input class="form-control" name="rider_phone" placeholder="Phone (07X...)" required style="flex:1;min-width:150px;">
                    <input class="form-control" name="vehicle_number" placeholder="Vehicle / Bike No" style="flex:1;min-width:140px;">
                    <button type="submit" class="btn-primary"><i class="fas fa-plus"></i> Add Rider</button>
                </form>
                <table class="data-table" style="width:100%;">
                    <thead><tr><th>ID</th><th>Name</th><th>Phone</th><th>Vehicle</th><th>Status</th><th>Action</th></tr></thead>
                    <tbody>
                    <?php foreach ($riders as $r): ?>
                        <tr>
                            <td>#<?php echo (int)$r['id']; ?></td>
                            <td><strong><?php echo htmlspecialchars($r['name']); ?></strong></td>
                            <td><?php echo htmlspecialchars($r['phone']); ?></td>
                            <td><?php echo htmlspecialchars($r['vehicle_number'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars(ucfirst($r['status'])); ?></td>
                            <td>
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle_rider">
                                    <input type="hidden" name="rider_id" value="<?php echo (int)$r['id']; ?>">
                                    <button type="submit" class="btn-secondary" style="padding:5px 10px;font-size:12px;">Toggle</button>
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
