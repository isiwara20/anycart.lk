<?php
$pageTitle = "My Profile - AnyCart";
require_once __DIR__ . '/../config/app.php';

// Redirect if not logged in - BEFORE any output
if (!isset($_SESSION['logged_in']) || !$_SESSION['logged_in'] || (isset($_SESSION['is_admin']) && $_SESSION['is_admin'])) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/../dal/OrderDAL.php';
require_once __DIR__ . '/../dal/WishlistDAL.php';
require_once __DIR__ . '/../dal/PointsDAL.php';
require_once __DIR__ . '/../config/database.php';

$userId = $_SESSION['user_id'];

// Fetch user data
$user = null;
try {
    $database = new Database();
    $conn = $database->getConnection();

    // Ensure profile columns exist
    $profileColumns = [
        "phone VARCHAR(20) NULL",
        "dob DATE NULL",
        "address VARCHAR(255) NULL",
        "city VARCHAR(100) NULL",
        "district VARCHAR(100) NULL",
        "postal_code VARCHAR(10) NULL",
        "profile_photo VARCHAR(255) NULL",
        "email_updates TINYINT(1) DEFAULT 0",
        "updated_at DATETIME NULL"
    ];
    foreach ($profileColumns as $col) {
        try {
            $conn->exec("ALTER TABLE users ADD COLUMN IF NOT EXISTS $col");
        } catch (Exception $e) {}
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE id = :id");
    $stmt->execute([':id' => $userId]);
    $user = $stmt->fetch();
} catch (Exception $e) {
    $user = null;
}

// Fetch account overview data
$totalOrders = 0;
$totalSpent = 0;
$wishlistCount = 0;
$rewardPoints = 0;

try {
    $orderDAL = new OrderDAL();
    $userOrders = $orderDAL->getByUser($userId);
    $totalOrders = count($userOrders);
    foreach ($userOrders as $order) {
        $totalSpent += $order['total'];
    }
} catch (Exception $e) {}

try {
    $wishlistDAL = new WishlistDAL();
    $wishlistCount = $wishlistDAL->getCount($userId);
} catch (Exception $e) {}

try {
    $pointsDAL = new PointsDAL();
    $rewardPoints = $pointsDAL->getUserPoints($userId);
} catch (Exception $e) {}

// Fetch default address for personal info section
require_once __DIR__ . '/../dal/AddressDAL.php';
$defaultAddress = null;
try {
    $addressDAL = new AddressDAL();
    $defaultAddress = $addressDAL->getDefault($userId);
} catch (Exception $e) {}

$loyaltySummary = [];
try {
    $loyaltySummary = anycart_loyalty_user_summary((int)$userId);
    $rewardPoints = (int)($loyaltySummary['points'] ?? $rewardPoints);
} catch (Throwable $e) {}

// Flash messages
$successMsg = $_SESSION['profile_success'] ?? '';
$errorMsg = $_SESSION['profile_error'] ?? '';
unset($_SESSION['profile_success'], $_SESSION['profile_error']);

// Determine active section
$activeSection = $_GET['section'] ?? 'profile';
?>

<!-- Breadcrumb -->
<div class="breadcrumb-section">
    <div class="container">
        <nav class="breadcrumb">
            <a href="<?php echo BASE_URL; ?>">Home</a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <a href="<?php echo BASE_URL; ?>profile.php">My Account</a>
            <span class="breadcrumb-sep"><i class="fas fa-chevron-right"></i></span>
            <span class="breadcrumb-current">My Profile</span>
        </nav>
    </div>
</div>

<!-- Profile Page -->
<section class="profile-section">
    <div class="container">
        <div class="profile-page-header">
            <h1>My Profile</h1>
            <p>Manage your personal information and account settings</p>
        </div>

        <div class="profile-layout">
            <!-- Left Sidebar -->
            <aside class="profile-sidebar">
                <div class="profile-sidebar-card">
                    <h3 class="profile-sidebar-title">My Account</h3>
                    <nav class="profile-nav">
                        <a href="#" class="profile-nav-item <?php echo $activeSection === 'profile' ? 'active' : ''; ?>" data-section="section-profile">
                            <i class="fas fa-user"></i> My Profile
                        </a>
                        <a href="<?php echo BASE_URL; ?>my-orders.php" class="profile-nav-item">
                            <i class="fas fa-box"></i> My Orders
                        </a>
                        <a href="#" class="profile-nav-item <?php echo $activeSection === 'loyalty' ? 'active' : ''; ?>" data-section="section-loyalty">
                            <i class="fas fa-award"></i> <?php echo htmlspecialchars(t('loyalty_rewards')); ?>
                        </a>
                        <a href="<?php echo BASE_URL; ?>wishlist.php" class="profile-nav-item">
                            <i class="far fa-heart"></i> Wishlist
                        </a>
                        <a href="#" class="profile-nav-item <?php echo $activeSection === 'address' ? 'active' : ''; ?>" data-section="section-address">
                            <i class="fas fa-map-marker-alt"></i> Address Book
                        </a>
                        <a href="#" class="profile-nav-item" data-section="section-payment">
                            <i class="fas fa-credit-card"></i> Payment Methods
                        </a>
                        <a href="#" class="profile-nav-item <?php echo $activeSection === 'password' ? 'active' : ''; ?>" data-section="section-password">
                            <i class="fas fa-lock"></i> Change Password
                        </a>
                        <a href="#" class="profile-nav-item" data-section="section-notifications">
                            <i class="fas fa-bell"></i> Notifications
                        </a>
                        <a href="#" onclick="showLogoutConfirm(event)" class="profile-nav-item">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </a>
                    </nav>
                </div>

                <div class="profile-sidebar-help">
                    <h4>Need Help?</h4>
                    <p>We're here to help you</p>
                    <a href="#" class="profile-support-btn" onclick="event.preventDefault(); toggleChatbot();">
                        <i class="fas fa-headset"></i> Contact Support
                    </a>
                </div>
            </aside>

            <!-- Main Content -->
            <main class="profile-main">

                <!-- Section: My Profile (Personal Information) -->
                <div id="section-profile" class="profile-content-section <?php echo $activeSection === 'profile' ? 'active' : ''; ?>">
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h2>Personal Information</h2>
                            <button type="button" class="btn-edit-profile" id="btnEditProfile" onclick="enableProfileEdit()">
                                <i class="fas fa-pen"></i> Edit Profile
                            </button>
                        </div>
                        <div class="profile-card-body">
                            <div class="profile-info-layout">
                                <!-- Profile Photo -->
                                <div class="profile-photo-section">
                                    <div class="profile-photo-wrapper">
                                        <?php
                                        $photoUrl = 'https://ui-avatars.com/api/?name=' . urlencode($user['name'] ?? 'User') . '&size=150&background=1a1f4e&color=fff&bold=true&font-size=0.4';
                                        if (!empty($user['profile_photo'])) {
                                            $photoUrl = media_image_url('assets/uploads/profiles/' . $user['profile_photo']);
                                        }
                                        ?>
                                        <img src="<?php echo $photoUrl; ?>" alt="Profile Photo" class="profile-photo" id="profilePhotoPreview">
                                        <form action="<?php echo BASE_URL; ?>controllers/ProfileController.php" method="POST" enctype="multipart/form-data" id="photoForm">
                                            <input type="hidden" name="action" value="update_photo">
                                            <input type="file" name="profile_photo" id="profilePhotoInput" accept="image/*" style="display:none;" onchange="document.getElementById('photoForm').submit();">
                                        </form>
                                        <button type="button" class="photo-edit-btn photo-edit-hidden" id="photoEditBtn" onclick="document.getElementById('profilePhotoInput').click();">
                                            <i class="fas fa-camera"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Profile Form -->
                                <form action="<?php echo BASE_URL; ?>controllers/ProfileController.php" method="POST" class="profile-form" id="profileForm">
                                    <input type="hidden" name="action" value="update_profile">

                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="full_name">Full Name</label>
                                            <input type="text" id="full_name" name="full_name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>" required disabled class="profile-input-readonly">
                                        </div>
                                        <div class="form-group">
                                            <label for="email">Email Address</label>
                                            <input type="email" id="email" value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>" disabled class="profile-input-readonly">
                                            <span class="form-hint">Email address cannot be changed</span>
                                        </div>
                                    </div>

                                    <div class="form-row">
                                        <div class="form-group">
                                            <label for="phone">Phone Number</label>
                                            <input type="text" id="phone" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>" placeholder="+94 71 234 5678" disabled class="profile-input-readonly">
                                        </div>
                                        <div class="form-group">
                                            <label for="dob">Date of Birth</label>
                                            <input type="date" id="dob" name="dob" value="<?php echo htmlspecialchars($user['dob'] ?? ''); ?>" disabled class="profile-input-readonly">
                                        </div>
                                    </div>

                                    <div class="form-group">
                                        <label for="address">Address</label>
                                        <?php
                                        $displayAddress = $defaultAddress['address'] ?? $user['address'] ?? '';
                                        $displayCity = $defaultAddress['city'] ?? $user['city'] ?? '';
                                        $displayDistrict = $defaultAddress['district'] ?? $user['district'] ?? '';
                                        $displayPostal = $defaultAddress['postal_code'] ?? $user['postal_code'] ?? '';
                                        ?>
                                        <input type="text" id="address" name="address" value="<?php echo htmlspecialchars($displayAddress); ?>" placeholder="123, Main Street, Colombo 05" disabled class="profile-input-readonly">
                                    </div>

                                    <div class="form-row form-row-3">
                                        <div class="form-group">
                                            <label for="city">City</label>
                                            <input type="text" id="city" name="city" value="<?php echo htmlspecialchars($displayCity); ?>" placeholder="Colombo" disabled class="profile-input-readonly">
                                        </div>
                                        <div class="form-group">
                                            <label for="district">District</label>
                                            <input type="text" id="district" name="district" value="<?php echo htmlspecialchars($displayDistrict); ?>" placeholder="Colombo" disabled class="profile-input-readonly">
                                        </div>
                                        <div class="form-group">
                                            <label for="postal_code">Postal Code</label>
                                            <input type="text" id="postal_code" name="postal_code" value="<?php echo htmlspecialchars($displayPostal); ?>" placeholder="00500" disabled class="profile-input-readonly">
                                        </div>
                                    </div>

                                    <!-- Save / Cancel buttons (hidden by default) -->
                                    <div class="form-actions profile-edit-actions" id="profileEditActions" style="display:none;">
                                        <button type="button" class="btn-cancel-profile" onclick="cancelProfileEdit()">Cancel</button>
                                        <button type="submit" class="btn-save-profile">Save Changes</button>
                                    </div>

                                    <!-- Preferences -->
                                    <div class="profile-preferences">
                                        <h3>Preferences</h3>
                                        <label class="checkbox-label">
                                            <input type="checkbox" name="email_updates" id="emailUpdatesCheckbox" <?php echo (!empty($user['email_updates'])) ? 'checked' : ''; ?> disabled>
                                            <span class="checkmark"></span>
                                            Receive order updates via email
                                        </label>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Address Book -->
                <div id="section-address" class="profile-content-section <?php echo $activeSection === 'address' ? 'active' : ''; ?>">
                    <?php
                    // Fetch user addresses
                    $userAddresses = [];
                    try {
                        $addressDAL = new AddressDAL();
                        $userAddresses = $addressDAL->getByUser($userId);
                    } catch (Exception $e) {}
                    ?>

                    <!-- Saved Addresses -->
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h2>My Addresses</h2>
                            <button type="button" class="btn-edit-profile" onclick="toggleAddressForm()">
                                <i class="fas fa-plus"></i> Add New
                            </button>
                        </div>
                        <div class="profile-card-body">
                            <?php if (empty($userAddresses)): ?>
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="fas fa-map-marker-alt"></i></div>
                                <h4>No addresses saved</h4>
                                <p>Add your delivery addresses for faster checkout.</p>
                                <button type="button" class="btn-add-address-empty" onclick="toggleAddressForm()">
                                    <i class="fas fa-plus"></i> Add Address
                                </button>
                            </div>
                            <?php else: ?>
                            <div class="address-grid">
                                <?php foreach ($userAddresses as $addr): ?>
                                <div class="address-card <?php echo $addr['is_default'] ? 'address-card-default' : ''; ?>">
                                    <div class="address-card-top">
                                        <div class="address-label">
                                            <i class="fas fa-<?php echo strtolower($addr['label']) === 'office' ? 'building' : 'home'; ?>"></i>
                                            <span><?php echo htmlspecialchars($addr['label']); ?></span>
                                            <?php if ($addr['is_default']): ?>
                                            <span class="address-default-badge">Default</span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="address-card-actions">
                                            <?php if (!$addr['is_default']): ?>
                                            <a href="<?php echo BASE_URL; ?>controllers/ProfileController.php?action=set_default_address&id=<?php echo $addr['id']; ?>" class="address-action-btn" title="Set as Default">
                                                <i class="fas fa-check-circle"></i>
                                            </a>
                                            <?php endif; ?>
                                            <button type="button" class="address-action-btn" onclick="editAddress(<?php echo htmlspecialchars(json_encode($addr)); ?>)" title="Edit">
                                                <i class="fas fa-pen"></i>
                                            </button>
                                            <a href="<?php echo BASE_URL; ?>controllers/ProfileController.php?action=delete_address&id=<?php echo $addr['id']; ?>" class="address-action-btn address-action-delete" title="Delete" onclick="return confirm('Delete this address?');">
                                                <i class="fas fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="address-card-body">
                                        <?php if (!empty($addr['full_name'])): ?>
                                        <p class="address-name"><?php echo htmlspecialchars($addr['full_name']); ?></p>
                                        <?php endif; ?>
                                        <p class="address-text"><?php echo htmlspecialchars($addr['address']); ?></p>
                                        <p class="address-text">
                                            <?php 
                                            $parts = array_filter([
                                                $addr['city'] ?? '',
                                                $addr['district'] ?? '',
                                                $addr['postal_code'] ?? ''
                                            ]);
                                            echo htmlspecialchars(implode(', ', $parts));
                                            ?>
                                        </p>
                                        <?php if (!empty($addr['phone'])): ?>
                                        <p class="address-phone"><i class="fas fa-phone-alt"></i> <?php echo htmlspecialchars($addr['phone']); ?></p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Add / Edit Address Form (hidden by default) -->
                    <div class="profile-card address-form-card" id="addressFormCard" style="display:none;">
                        <div class="profile-card-header">
                            <h2 id="addressFormTitle">Add New Address</h2>
                            <button type="button" class="btn-edit-profile" onclick="toggleAddressForm()">
                                <i class="fas fa-times"></i> Close
                            </button>
                        </div>
                        <div class="profile-card-body">
                            <form action="<?php echo BASE_URL; ?>controllers/ProfileController.php" method="POST" class="profile-form" id="addressForm">
                                <input type="hidden" name="action" value="add_address" id="addressFormAction">
                                <input type="hidden" name="address_id" value="" id="addressFormId">

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="addr_label">Address Label</label>
                                        <select id="addr_label" name="label" class="profile-select">
                                            <option value="Home">Home</option>
                                            <option value="Office">Office</option>
                                            <option value="Other">Other</option>
                                        </select>
                                    </div>
                                    <div class="form-group">
                                        <label for="addr_name">Full Name</label>
                                        <input type="text" id="addr_name" name="addr_name" placeholder="Recipient name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                                    </div>
                                </div>

                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="addr_phone">Phone Number</label>
                                        <input type="text" id="addr_phone" name="addr_phone" placeholder="+94 71 234 5678" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                    </div>
                                    <div class="form-group">
                                        <label>&nbsp;</label>
                                        <label class="checkbox-label" style="margin-top:8px;">
                                            <input type="checkbox" name="is_default" id="addr_default">
                                            <span class="checkmark"></span>
                                            Set as default address
                                        </label>
                                    </div>
                                </div>

                                <div class="form-group">
                                    <label for="addr_address">Street Address</label>
                                    <input type="text" id="addr_address" name="addr_address" placeholder="123, Main Street, Colombo 05" required>
                                </div>

                                <div class="form-row form-row-3">
                                    <div class="form-group">
                                        <label for="addr_city">City</label>
                                        <input type="text" id="addr_city" name="addr_city" placeholder="Colombo">
                                    </div>
                                    <div class="form-group">
                                        <label for="addr_district">District</label>
                                        <input type="text" id="addr_district" name="addr_district" placeholder="Colombo">
                                    </div>
                                    <div class="form-group">
                                        <label for="addr_postal">Postal Code</label>
                                        <input type="text" id="addr_postal" name="addr_postal" placeholder="00500">
                                    </div>
                                </div>

                                <div class="form-actions">
                                    <button type="button" class="btn-cancel-profile" onclick="toggleAddressForm()">Cancel</button>
                                    <button type="submit" class="btn-save-profile" id="addressSubmitBtn">Save Address</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Section: Change Password -->
                <div id="section-password" class="profile-content-section <?php echo $activeSection === 'password' ? 'active' : ''; ?>">
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h2>Change Password</h2>
                        </div>
                        <div class="profile-card-body">
                            <form action="<?php echo BASE_URL; ?>controllers/ProfileController.php" method="POST" class="profile-form">
                                <input type="hidden" name="action" value="change_password">
                                <div class="form-group">
                                    <label for="current_password">Current Password</label>
                                    <div class="password-input-wrap">
                                        <input type="password" id="current_password" name="current_password" required placeholder="Enter current password">
                                        <button type="button" class="password-toggle-btn" onclick="togglePassword('current_password', this)">
                                            <i class="far fa-eye"></i>
                                        </button>
                                    </div>
                                </div>
                                <div class="form-row">
                                    <div class="form-group">
                                        <label for="new_password">New Password</label>
                                        <div class="password-input-wrap">
                                            <input type="password" id="new_password" name="new_password" required minlength="6" placeholder="Enter new password">
                                            <button type="button" class="password-toggle-btn" onclick="togglePassword('new_password', this)">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                    <div class="form-group">
                                        <label for="confirm_password">Confirm New Password</label>
                                        <div class="password-input-wrap">
                                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" placeholder="Confirm new password">
                                            <button type="button" class="password-toggle-btn" onclick="togglePassword('confirm_password', this)">
                                                <i class="far fa-eye"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="form-actions">
                                    <button type="submit" class="btn-save-profile">Update Password</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Section: Payment Methods -->
                <div id="section-payment" class="profile-content-section">
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h2>Payment Methods</h2>
                        </div>
                        <div class="profile-card-body">
                            <div class="empty-state">
                                <div class="empty-state-icon"><i class="fas fa-credit-card"></i></div>
                                <h4>No payment methods saved</h4>
                                <p>Your saved payment methods will appear here for faster checkout.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Section: Loyalty Points, Rewards & Badges -->
                <div id="section-loyalty" class="profile-content-section <?php echo $activeSection === 'loyalty' ? 'active' : ''; ?>">
                    <?php
                    $curBadge = $loyaltySummary['current_badge'] ?? null;
                    $nxtBadge = $loyaltySummary['next_badge'] ?? null;
                    $ruleProg = $loyaltySummary['rule_progress'] ?? [];
                    $availClaims = $loyaltySummary['available_claims'] ?? [];
                    $ptsHistory = $loyaltySummary['history'] ?? [];
                    $delivPlan = $loyaltySummary['delivery_membership_plan'] ?? 'Standard (Pay-per-delivery)';
                    ?>
                    <div class="profile-card" style="margin-bottom:20px;">
                        <div class="profile-card-header">
                            <h2><i class="fas fa-award" style="color:#F1592A;"></i> <?php echo htmlspecialchars(t('loyalty_rewards')); ?></h2>
                        </div>
                        <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:16px;margin-bottom:20px;">
                            <div style="padding:18px;border-radius:14px;background:linear-gradient(135deg,#FFF6F2,#fff);border:1.5px solid #F3D7C8;">
                                <div style="font-size:12px;font-weight:700;color:#9a3412;text-transform:uppercase;"><?php echo htmlspecialchars(t('current_balance')); ?></div>
                                <div style="font-size:28px;font-weight:800;color:#1E1510;margin:6px 0;"><?php echo number_format($rewardPoints); ?> <span style="font-size:14px;color:#F1592A;">pts</span></div>
                                <div style="font-size:12px;color:#64748b;">Completed Orders: <strong><?php echo (int)($loyaltySummary['completed_orders'] ?? 0); ?></strong> &bull; Confirmed Prepayments: <strong><?php echo (int)($loyaltySummary['confirmed_prepayments'] ?? 0); ?></strong></div>
                            </div>

                            <div style="padding:18px;border-radius:14px;background:#fff;border:1.5px solid <?php echo htmlspecialchars($curBadge['badge_color'] ?? '#F1592A'); ?>;">
                                <div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;"><?php echo htmlspecialchars(t('loyalty_badge')); ?></div>
                                <div style="display:flex;align-items:center;gap:10px;margin:8px 0;">
                                    <span style="width:40px;height:40px;border-radius:10px;background:<?php echo htmlspecialchars($curBadge['badge_color'] ?? '#F1592A'); ?>;color:#fff;display:flex;align-items:center;justify-content:center;font-size:18px;">
                                        <i class="fas <?php echo htmlspecialchars($curBadge['badge_icon'] ?? 'fa-award'); ?>"></i>
                                    </span>
                                    <strong style="font-size:20px;color:#1E1510;"><?php echo htmlspecialchars($curBadge['name'] ?? 'Member'); ?></strong>
                                </div>
                                <p style="font-size:12px;color:#475569;margin:0;"><?php echo htmlspecialchars($curBadge['benefits_text'] ?? ''); ?></p>
                                <?php if ($nxtBadge): ?>
                                <div style="margin-top:10px;padding-top:8px;border-top:1px dashed #e2e8f0;font-size:11.5px;color:#64748b;">
                                    <strong><?php echo htmlspecialchars(t('next_badge')); ?>: <?php echo htmlspecialchars($nxtBadge['name']); ?></strong> —
                                    Need <?php echo max(0, (int)$nxtBadge['min_points'] - $rewardPoints); ?> more pts &amp;
                                    <?php echo max(0, (int)$nxtBadge['min_orders'] - (int)($loyaltySummary['completed_orders'] ?? 0)); ?> more orders.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <h3 style="font-size:15px;margin:0 0 12px;color:#1E1510;"><?php echo htmlspecialchars(t('next_reward_progress')); ?></h3>
                        <div style="display:grid;gap:12px;margin-bottom:20px;">
                            <?php foreach ($ruleProg as $rp): $r = $rp['rule']; ?>
                            <div style="padding:14px;border-radius:12px;background:#f8fafc;border:1px solid #e2e8f0;">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:6px;">
                                    <strong style="font-size:13.5px;color:#1e293b;"><?php echo htmlspecialchars($r['name']); ?></strong>
                                    <span style="font-size:12px;font-weight:700;color:#F1592A;"><?php echo $rp['progress']; ?> / <?php echo $rp['target']; ?> (<?php echo $rp['remaining']; ?> remaining)</span>
                                </div>
                                <div style="height:8px;border-radius:999px;background:#e2e8f0;overflow:hidden;">
                                    <div style="height:100%;width:<?php echo (int)$rp['percent']; ?>%;background:linear-gradient(90deg,#F1592A,#f59e0b);"></div>
                                </div>
                                <p style="font-size:12px;color:#64748b;margin:6px 0 0;"><?php echo htmlspecialchars($r['description'] ?? ''); ?></p>
                            </div>
                            <?php endforeach; ?>
                        </div>

                        <?php if (!empty($availClaims)): ?>
                        <h3 style="font-size:15px;margin:0 0 10px;color:#1E1510;">Available Unlocked Rewards</h3>
                        <div style="display:grid;gap:8px;margin-bottom:20px;">
                            <?php foreach ($availClaims as $cl): ?>
                            <div style="padding:10px 14px;border-radius:10px;background:#ecfdf5;border:1px solid #86efac;color:#065f46;font-size:13px;display:flex;justify-content:space-between;align-items:center;">
                                <span><i class="fas fa-gift"></i> <strong><?php echo htmlspecialchars($cl['rule_name'] ?? 'Loyalty Reward'); ?></strong></span>
                                <span style="font-weight:700;"><?php echo $cl['reward_type'] === 'discount_percent' ? $cl['reward_value'] . '% OFF' : 'LKR ' . number_format((float)$cl['reward_value'], 2); ?></span>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>

                        <div style="padding:14px 16px;border-radius:12px;background:#eff6ff;border:1px solid #bfdbfe;margin-bottom:20px;">
                            <div style="font-size:12px;font-weight:700;color:#1d4ed8;text-transform:uppercase;"><?php echo htmlspecialchars(t('delivery_membership')); ?></div>
                            <div style="font-size:15px;font-weight:700;color:#1e293b;margin:4px 0;"><?php echo htmlspecialchars($delivPlan); ?></div>
                            <p style="font-size:12px;color:#475569;margin:0;"><?php echo htmlspecialchars(t('delivery_membership_note')); ?></p>
                        </div>

                        <h3 style="font-size:15px;margin:0 0 10px;color:#1E1510;"><?php echo htmlspecialchars(t('points_history')); ?></h3>
                        <?php if (empty($ptsHistory)): ?>
                        <p style="font-size:13px;color:#64748b;">No loyalty points transactions yet.</p>
                        <?php else: ?>
                        <div style="overflow-x:auto;">
                            <table style="width:100%;border-collapse:collapse;font-size:12.5px;">
                                <thead>
                                    <tr style="border-bottom:1px solid #e2e8f0;text-align:left;color:#64748b;">
                                        <th style="padding:8px;">Date</th>
                                        <th style="padding:8px;">Type</th>
                                        <th style="padding:8px;">Description</th>
                                        <th style="padding:8px;text-align:right;">Points</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($ptsHistory as $ph):
                                        $isMinus = in_array($ph['type'], ['redeemed', 'reversed'], true);
                                    ?>
                                    <tr style="border-bottom:1px solid #f1f5f9;">
                                        <td style="padding:8px;color:#64748b;"><?php echo date('M d, Y', strtotime($ph['created_at'])); ?></td>
                                        <td style="padding:8px;font-weight:600;text-transform:capitalize;"><?php echo htmlspecialchars($ph['type']); ?></td>
                                        <td style="padding:8px;color:#334155;"><?php echo htmlspecialchars($ph['description'] ?? ''); ?></td>
                                        <td style="padding:8px;text-align:right;font-weight:700;color:<?php echo $isMinus ? '#dc2626' : '#16a34a'; ?>;">
                                            <?php echo $isMinus ? '-' : '+'; ?><?php echo (int)$ph['points']; ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Section: Notifications -->
                <div id="section-notifications" class="profile-content-section">
                    <div class="profile-card">
                        <div class="profile-card-header">
                            <h2>Notification Preferences</h2>
                        </div>
                        <div class="profile-card-body">
                            <form action="<?php echo BASE_URL; ?>controllers/ProfileController.php" method="POST" class="profile-form">
                                <input type="hidden" name="action" value="update_profile">
                                <input type="hidden" name="full_name" value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>">
                                <input type="hidden" name="phone" value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>">
                                <input type="hidden" name="dob" value="<?php echo htmlspecialchars($user['dob'] ?? ''); ?>">
                                <input type="hidden" name="address" value="<?php echo htmlspecialchars($user['address'] ?? ''); ?>">
                                <input type="hidden" name="city" value="<?php echo htmlspecialchars($user['city'] ?? ''); ?>">
                                <input type="hidden" name="district" value="<?php echo htmlspecialchars($user['district'] ?? ''); ?>">
                                <input type="hidden" name="postal_code" value="<?php echo htmlspecialchars($user['postal_code'] ?? ''); ?>">

                                <div class="notification-options">
                                    <label class="checkbox-label">
                                        <input type="checkbox" name="email_updates" <?php echo (!empty($user['email_updates'])) ? 'checked' : ''; ?>>
                                        <span class="checkmark"></span>
                                        Receive order updates via email
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" checked disabled>
                                        <span class="checkmark"></span>
                                        Order confirmation emails (required)
                                    </label>
                                    <label class="checkbox-label">
                                        <input type="checkbox" checked disabled>
                                        <span class="checkmark"></span>
                                        Shipping updates (required)
                                    </label>
                                </div>

                                <div class="form-actions">
                                    <button type="submit" class="btn-save-profile">Save Preferences</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

            </main>

            <!-- Right Sidebar - Account Overview -->
            <aside class="profile-overview">
                <div class="profile-overview-card">
                    <h3>Account Overview</h3>
                    <div class="overview-stats">
                        <div class="overview-stat-item">
                            <div class="overview-stat-icon"><i class="fas fa-box"></i></div>
                            <div class="overview-stat-info">
                                <span class="overview-stat-label">Total Orders</span>
                            </div>
                            <span class="overview-stat-value"><?php echo $totalOrders; ?></span>
                        </div>
                        <div class="overview-stat-item">
                            <div class="overview-stat-icon"><i class="far fa-heart"></i></div>
                            <div class="overview-stat-info">
                                <span class="overview-stat-label">Wishlist Items</span>
                            </div>
                            <span class="overview-stat-value"><?php echo $wishlistCount; ?></span>
                        </div>
                        <div class="overview-stat-item">
                            <div class="overview-stat-icon"><i class="fas fa-star"></i></div>
                            <div class="overview-stat-info">
                                <span class="overview-stat-label">Reward Points</span>
                            </div>
                            <span class="overview-stat-value"><?php echo number_format($rewardPoints); ?> pts</span>
                        </div>
                        <div class="overview-stat-item">
                            <div class="overview-stat-icon"><i class="fas fa-wallet"></i></div>
                            <div class="overview-stat-info">
                                <span class="overview-stat-label">Total Spent</span>
                            </div>
                            <span class="overview-stat-value">LKR <?php echo number_format($totalSpent, 0); ?></span>
                        </div>
                    </div>
                    <div class="overview-meta">
                        <div class="overview-meta-item">
                            <i class="far fa-calendar-alt"></i>
                            <span>Member Since</span>
                            <strong><?php echo isset($user['created_at']) ? date('F j, Y', strtotime($user['created_at'])) : 'N/A'; ?></strong>
                        </div>
                        <div class="overview-meta-item">
                            <i class="fas fa-circle" style="color: #10b981; font-size: 8px;"></i>
                            <span>Account Status</span>
                            <strong class="status-badge status-active">Active</strong>
                        </div>
                    </div>
                </div>

                <!-- Security Notice -->
                <div class="profile-security-card">
                    <div class="security-icon">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="security-content">
                        <h4>Your data is safe with us</h4>
                        <p>We use secure encryption to protect your personal information.</p>
                    </div>
                </div>
            </aside>
        </div>
    </div>
</section>

<script>
(function() {
    // Section switching via sidebar nav
    var navItems = document.querySelectorAll('.profile-nav-item[data-section]');
    var sections = document.querySelectorAll('.profile-content-section');

    function showSection(sectionId) {
        sections.forEach(function(s) { s.classList.remove('active'); });
        var target = document.getElementById(sectionId);
        if (target) target.classList.add('active');
        navItems.forEach(function(item) { item.classList.remove('active'); });
        var activeNav = document.querySelector('.profile-nav-item[data-section="' + sectionId + '"]');
        if (activeNav) activeNav.classList.add('active');
    }

    navItems.forEach(function(item) {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            var sectionId = this.getAttribute('data-section');
            if (sectionId) {
                showSection(sectionId);
            }
        });
    });

    var hasActive = document.querySelector('.profile-content-section.active');
    if (!hasActive) {
        showSection('section-profile');
    }
})();

// ---- Profile Edit Toggle ----
function enableProfileEdit() {
    var form = document.getElementById('profileForm');
    var inputs = form.querySelectorAll('input.profile-input-readonly');
    inputs.forEach(function(input) {
        if (input.id !== 'email') {
            input.disabled = false;
            input.classList.remove('profile-input-readonly');
        }
    });
    // Enable checkbox
    var checkbox = document.getElementById('emailUpdatesCheckbox');
    if (checkbox) checkbox.disabled = false;
    // Show save/cancel, hide edit button
    document.getElementById('profileEditActions').style.display = 'flex';
    document.getElementById('btnEditProfile').style.display = 'none';
    // Show photo edit button
    document.getElementById('photoEditBtn').classList.remove('photo-edit-hidden');
}

function cancelProfileEdit() {
    var form = document.getElementById('profileForm');
    form.reset();
    var inputs = form.querySelectorAll('input[name]');
    inputs.forEach(function(input) {
        if (input.type !== 'hidden' && input.id !== 'email') {
            input.disabled = true;
            input.classList.add('profile-input-readonly');
        }
    });
    var checkbox = document.getElementById('emailUpdatesCheckbox');
    if (checkbox) checkbox.disabled = true;
    document.getElementById('profileEditActions').style.display = 'none';
    document.getElementById('btnEditProfile').style.display = 'inline-flex';
    document.getElementById('photoEditBtn').classList.add('photo-edit-hidden');
}

// ---- Password Toggle ----
function togglePassword(inputId, btn) {
    var input = document.getElementById(inputId);
    var icon = btn.querySelector('i');
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// ---- Address Form Toggle ----
function toggleAddressForm() {
    var card = document.getElementById('addressFormCard');
    if (card.style.display === 'none') {
        card.style.display = 'block';
        resetAddressForm();
        card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    } else {
        card.style.display = 'none';
        resetAddressForm();
    }
}

function resetAddressForm() {
    var form = document.getElementById('addressForm');
    form.reset();
    document.getElementById('addressFormAction').value = 'add_address';
    document.getElementById('addressFormId').value = '';
    document.getElementById('addressFormTitle').textContent = 'Add New Address';
    document.getElementById('addressSubmitBtn').textContent = 'Save Address';
    document.getElementById('addr_name').value = '<?php echo htmlspecialchars($user['name'] ?? '', ENT_QUOTES); ?>';
    document.getElementById('addr_phone').value = '<?php echo htmlspecialchars($user['phone'] ?? '', ENT_QUOTES); ?>';
}

function editAddress(addr) {
    var card = document.getElementById('addressFormCard');
    card.style.display = 'block';
    document.getElementById('addressFormAction').value = 'update_address';
    document.getElementById('addressFormId').value = addr.id;
    document.getElementById('addressFormTitle').textContent = 'Edit Address';
    document.getElementById('addressSubmitBtn').textContent = 'Update Address';
    document.getElementById('addr_label').value = addr.label || 'Home';
    document.getElementById('addr_name').value = addr.full_name || '';
    document.getElementById('addr_phone').value = addr.phone || '';
    document.getElementById('addr_address').value = addr.address || '';
    document.getElementById('addr_city').value = addr.city || '';
    document.getElementById('addr_district').value = addr.district || '';
    document.getElementById('addr_postal').value = addr.postal_code || '';
    document.getElementById('addr_default').checked = addr.is_default == 1;
    card.scrollIntoView({ behavior: 'smooth', block: 'start' });
}

// Auto-hide alerts after 5 seconds
document.addEventListener('DOMContentLoaded', function() {
    var alerts = document.querySelectorAll('.profile-alert');
    alerts.forEach(function(alert) {
        setTimeout(function() {
            alert.style.opacity = '0';
            alert.style.transform = 'translateX(100%)';
            setTimeout(function() { alert.remove(); }, 400);
        }, 4500);
    });
});
</script>

<?php if ($successMsg): ?>
<div class="profile-alert profile-alert-success">
    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($successMsg); ?>
</div>
<?php endif; ?>

<?php if ($errorMsg): ?>
<div class="profile-alert profile-alert-error">
    <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($errorMsg); ?>
</div>
<?php endif; ?>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
