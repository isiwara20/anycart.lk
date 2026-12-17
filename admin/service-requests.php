<?php
$currentPage = 'service-requests';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ServiceRequestDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$dal = new ServiceRequestDAL();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reqId = (int)($_POST['id'] ?? 0);
    if (($_POST['form_action'] ?? '') === 'set_quote') {
        $dal->setQuotation($reqId, (float)($_POST['quoted_product_price'] ?? 0), (float)($_POST['quoted_delivery_fee'] ?? 0), trim($_POST['admin_notes'] ?? ''));
    } else {
        $dal->updateStatus($reqId, (string)($_POST['status'] ?? 'pending'), trim($_POST['admin_notes'] ?? ''));
    }
    header('Location: ' . BASE_URL . 'admin/service-requests.php?type=' . urlencode((string)($_GET['type'] ?? '')));
    exit;
}

$filter = $_GET['type'] ?? '';
if (!in_array($filter, ['', 'buy_for_me', 'send_anything'], true)) {
    $filter = '';
}
$rows = $dal->getAll($filter !== '' ? $filter : null);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buy For Me &amp; Send Anything - Admin | AnyCart</title>
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.7/css/jquery.dataTables.min.css">
</head>
<body>
    <div class="admin-layout">
    <?php include __DIR__ . '/partials/sidebar.php'; ?>
    <main class="main-content">
        <?php include __DIR__ . '/partials/topbar.php'; ?>
        <div class="dashboard-content">
            <div class="page-header">
                <div>
                    <h1 class="page-title">Buy For Me &amp; Send Anything</h1>
                    <p class="page-subtitle"><?php echo count($rows); ?> request<?php echo count($rows) === 1 ? '' : 's'; ?></p>
                </div>
            </div>
            <p style="margin:0 0 16px; display:flex; gap:8px; flex-wrap:wrap;">
                <a href="service-requests.php" style="padding:8px 12px; border-radius:8px; text-decoration:none; background:<?php echo $filter === '' ? '#F1592A' : '#fff'; ?>; color:<?php echo $filter === '' ? '#fff' : '#1E1510'; ?>; border:1px solid #EADBCE;">All</a>
                <a href="service-requests.php?type=buy_for_me" style="padding:8px 12px; border-radius:8px; text-decoration:none; background:<?php echo $filter === 'buy_for_me' ? '#F1592A' : '#fff'; ?>; color:<?php echo $filter === 'buy_for_me' ? '#fff' : '#1E1510'; ?>; border:1px solid #EADBCE;">Buy For Me</a>
                <a href="service-requests.php?type=send_anything" style="padding:8px 12px; border-radius:8px; text-decoration:none; background:<?php echo $filter === 'send_anything' ? '#F1592A' : '#fff'; ?>; color:<?php echo $filter === 'send_anything' ? '#fff' : '#1E1510'; ?>; border:1px solid #EADBCE;">Send Anything</a>
            </p>
            <div class="table-card">
                <table class="data-table">
                    <thead>
                        <tr style="text-align:left; background:#FFF6F2;">
                            <th style="padding:12px;">Request</th>
                            <th style="padding:12px;">Customer</th>
                            <th style="padding:12px;">Details</th>
                            <th style="padding:12px;">Update</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (!$rows): ?>
                        <tr><td colspan="4" style="padding:20px; color:#6B584C;">No requests yet.</td></tr>
                    <?php endif; ?>
                    <?php foreach ($rows as $row): ?>
                        <tr style="border-top:1px solid #F3E6DA; vertical-align:top;">
                            <td>
                                <strong><?php echo htmlspecialchars($row['request_number']); ?></strong><br>
                                <?php echo $row['type'] === 'send_anything' ? 'Send Anything' : 'Buy For Me'; ?><br>
                                <span style="color:#6B584C;"><?php echo htmlspecialchars($row['status']); ?></span>
                            </td>
                            <td>
                                <?php echo htmlspecialchars($row['customer_name']); ?><br>
                                <?php echo htmlspecialchars($row['phone']); ?><br>
                                <?php echo htmlspecialchars($row['email'] ?? ''); ?>
                            </td>
                            <td>
                                <strong><?php echo htmlspecialchars($row['title']); ?></strong>
                                <div style="white-space:pre-wrap; color:#444; margin-top:4px;"><?php echo htmlspecialchars($row['details']); ?></div>
                                <?php if (!empty($row['pickup_address'])): ?>
                                    <div style="margin-top:6px;"><strong>From:</strong> <?php echo htmlspecialchars($row['pickup_address']); ?></div>
                                    <div><strong>To:</strong> <?php echo htmlspecialchars($row['dropoff_address'] ?? ''); ?></div>
                                <?php endif; ?>
                                <?php if (!empty($row['budget'])): ?><div>Budget / qty: <?php echo htmlspecialchars($row['budget']); ?></div><?php endif; ?>
                                <?php if (!empty($row['preferred_date'])): ?><div>Date: <?php echo htmlspecialchars($row['preferred_date']); ?></div><?php endif; ?>
                            </td>
                            <td style="min-width:240px;">
                                <form method="post" action="service-requests.php?type=<?php echo urlencode($filter); ?>" style="margin-bottom:10px;">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                    <select name="status" style="width:100%; margin-bottom:8px; padding:8px;">
                                        <?php foreach (['pending','quoted','approved','confirmed','picked_up','in_progress','in_transit','delivered','completed','cancelled'] as $status): ?>
                                            <option value="<?php echo $status; ?>" <?php echo $row['status'] === $status ? 'selected' : ''; ?>><?php echo ucwords(str_replace('_', ' ', $status)); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <textarea name="admin_notes" rows="2" style="width:100%; margin-bottom:8px;" placeholder="Notes for the team"><?php echo htmlspecialchars($row['admin_notes'] ?? ''); ?></textarea>
                                    <button type="submit" style="background:#F1592A; color:#fff; border:0; border-radius:8px; padding:7px 12px; font-weight:700;">Update Status</button>
                                </form>
                                <?php if ($row['type'] === 'buy_for_me'): ?>
                                <form method="post" action="service-requests.php?type=<?php echo urlencode($filter); ?>" style="padding-top:8px;border-top:1px dashed #e2e8f0;">
                                    <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                    <input type="hidden" name="form_action" value="set_quote">
                                    <div style="display:flex;gap:6px;margin-bottom:6px;">
                                        <input type="number" step="0.01" name="quoted_product_price" placeholder="Item LKR" value="<?php echo htmlspecialchars((string)($row['quoted_product_price'] ?? '')); ?>" style="width:50%;padding:6px;font-size:12px;">
                                        <input type="number" step="0.01" name="quoted_delivery_fee" placeholder="Delivery LKR" value="<?php echo htmlspecialchars((string)($row['quoted_delivery_fee'] ?? '')); ?>" style="width:50%;padding:6px;font-size:12px;">
                                    </div>
                                    <button type="submit" style="background:#1E1510; color:#fff; border:0; border-radius:6px; padding:6px 10px; font-size:12px; font-weight:600;">Send Quotation</button>
                                </form>
                                <?php endif; ?>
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
