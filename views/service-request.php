<?php
/**
 * Shared layout for Buy For Me and Send Anything requests.
 * Expects $serviceType = buy_for_me|send_anything
 */
$isSend = ($serviceType ?? '') === 'send_anything';
$pageTitle = $isSend ? 'Send Anything - AnyCart' : 'Buy For Me - AnyCart';

if (!function_exists('is_feature_rfq_enabled') || is_feature_rfq_enabled()) {
    $serviceOpen = true;
} else {
    $serviceOpen = false;
}

$serviceError = $_SESSION['service_error'] ?? '';
$serviceSuccess = $_SESSION['service_success'] ?? null;
$old = $_SESSION['service_form'] ?? [];
unset($_SESSION['service_error'], $_SESSION['service_success'], $_SESSION['service_form']);

$prefillName = $old['customer_name'] ?? '';
$prefillEmail = $old['email'] ?? '';
$prefillPhone = $old['phone'] ?? '';

require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/partials/category-nav.php';
?>
<style>
.service-wrap { background:#FFFCFA; padding:36px 16px 70px; }
.service-layout { max-width:1180px; margin:0 auto; display:grid; grid-template-columns:340px 1fr; gap:28px; align-items:stretch; }
.service-side { position:relative; min-height:640px; border-radius:18px; overflow:hidden; background:#1E1510; }
.service-side img { position:absolute; inset:0; width:100%; height:100%; object-fit:cover; display:block; }
.service-side-caption { position:absolute; left:0; right:0; bottom:0; padding:28px 22px 24px; color:#fff; background:linear-gradient(transparent, rgba(20,12,8,.88)); }
.service-side-caption strong { display:block; font-size:22px; margin-bottom:6px; }
.service-side-caption span { display:block; font-size:13.5px; line-height:1.5; color:#F3E6DA; }
.service-card { margin:0; background:#fff; border:1px solid #EADBCE; border-radius:18px; padding:28px 24px 32px; box-shadow:0 10px 30px rgba(30,21,16,.05); }
@media (max-width:991px) {
    .service-layout { grid-template-columns:1fr; }
    .service-side { display:none; }
}
.service-kicker { color:var(--cl-gold,#F1592A); font-size:12px; font-weight:800; letter-spacing:.08em; text-transform:uppercase; }
.service-card h1 { margin:8px 0 10px; font-size:30px; color:#1E1510; }
.service-lead { color:#6B584C; line-height:1.6; margin:0 0 22px; }
.service-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.service-field { margin-bottom:14px; }
.service-field label { display:block; font-size:13px; font-weight:600; margin-bottom:6px; color:#1E1510; }
.service-field input, .service-field textarea, .service-field select { width:100%; box-sizing:border-box; border:1px solid #E7D7C8; border-radius:10px; padding:11px 12px; font:inherit; }
.service-submit { background:var(--cl-gold,#F1592A); color:#fff; border:0; border-radius:10px; padding:12px 18px; font-weight:700; cursor:pointer; }
.service-note { background:#FFF6F2; border:1px solid #F3D7C8; border-radius:12px; padding:12px 14px; font-size:13px; color:#6B584C; margin-bottom:18px; }
@media (max-width:700px) { .service-grid { grid-template-columns:1fr; } }
.service-alert {
    position: fixed;
    top: 18px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 100000;
    width: min(560px, calc(100% - 24px));
    display: flex;
    align-items: flex-start;
    gap: 12px;
    padding: 14px 16px;
    border-radius: 14px;
    box-shadow: 0 16px 40px rgba(30,21,16,.18);
    font-size: 14px;
    line-height: 1.5;
}
.service-alert.success { background: #ecfdf5; border: 1px solid #86efac; color: #065f46; }
.service-alert.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
.service-alert i { margin-top: 3px; }
.service-alert p { margin: 0; flex: 1; }
.service-alert button {
    border: 0;
    background: transparent;
    color: inherit;
    font-size: 18px;
    cursor: pointer;
    line-height: 1;
}
</style>
<?php if ($serviceError || $serviceSuccess): ?>
<div class="service-alert <?php echo $serviceError ? 'error' : 'success'; ?>" id="serviceAlert" role="alert">
    <i class="fas <?php echo $serviceError ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
    <p>
        <?php if ($serviceError): ?>
            <?php echo htmlspecialchars($serviceError); ?>
        <?php else: ?>
            Request <strong><?php echo htmlspecialchars($serviceSuccess['request_number']); ?></strong> was received.
            AnyCart will review it and contact you on <?php echo htmlspecialchars($serviceSuccess['phone']); ?>.
        <?php endif; ?>
    </p>
    <button type="button" onclick="document.getElementById('serviceAlert').remove()" aria-label="Close">&times;</button>
</div>
<?php endif; ?>
<div class="service-wrap">
    <div class="service-layout">
        <aside class="service-side" aria-hidden="true">
            <img src="<?php echo BASE_URL; ?>assets/images/<?php echo $isSend ? 'send-anything-side.jpg' : 'buy-for-me-side.jpg'; ?>" alt="">
            <div class="service-side-caption">
                <strong><?php echo $isSend ? 'Send Anything' : 'Buy For Me'; ?></strong>
                <span><?php echo $isSend ? 'Parcels, documents, and gifts collected and delivered by AnyCart.' : 'Tell AnyCart what you need. We buy it and bring it to your door.'; ?></span>
            </div>
        </aside>
    <div class="service-card">
        <?php if (!$serviceOpen): ?>
            <h1><?php echo $isSend ? 'Send Anything' : 'Buy For Me'; ?> is paused</h1>
            <p class="service-lead">This service is temporarily unavailable. Please contact AnyCart support and we will help you directly.</p>
            <a href="<?php echo BASE_URL; ?>contact.php" class="service-submit" style="display:inline-block;text-decoration:none;">Contact Us</a>
        <?php else: ?>
            <div class="service-kicker">AnyCart special service</div>
            <h1><?php echo $isSend ? 'Send Anything' : 'Buy For Me'; ?></h1>
            <?php if ($isSend): ?>
                <p class="service-lead">Request delivery of a parcel, document, gift, or other permitted item from one location to another. AnyCart confirms the request, arranges collection, and keeps you updated until delivery is complete.</p>
            <?php else: ?>
                <p class="service-lead">Need something that is not listed on AnyCart? Tell us what to buy. AnyCart purchases it for you and delivers it with your other items.</p>
            <?php endif; ?>

            <form method="post" action="<?php echo BASE_URL; ?>controllers/ServiceRequestController.php" autocomplete="off">
                <input type="hidden" name="type" value="<?php echo $isSend ? 'send_anything' : 'buy_for_me'; ?>">
                <div class="service-grid">
                    <div class="service-field">
                        <label>Your name *</label>
                        <input name="customer_name" required value="<?php echo htmlspecialchars($prefillName); ?>">
                    </div>
                    <div class="service-field">
                        <label>Phone *</label>
                        <input name="phone" required value="<?php echo htmlspecialchars($prefillPhone); ?>">
                    </div>
                </div>
                <div class="service-field">
                    <label>Email</label>
                    <input type="email" name="email" value="<?php echo htmlspecialchars($prefillEmail); ?>">
                </div>
                <?php if ($isSend): ?>
                    <div class="service-field">
                        <label>What should we deliver? *</label>
                        <input name="title" required placeholder="Documents, gift, parcel" value="<?php echo htmlspecialchars($old['title'] ?? ''); ?>">
                    </div>
                    <div class="service-field">
                        <label>Pickup address *</label>
                        <textarea name="pickup_address" rows="2" required><?php echo htmlspecialchars($old['pickup_address'] ?? ''); ?></textarea>
                    </div>
                    <div class="service-field">
                        <label>Drop-off address *</label>
                        <textarea name="dropoff_address" rows="2" required><?php echo htmlspecialchars($old['dropoff_address'] ?? ''); ?></textarea>
                    </div>
                    <div class="service-grid">
                        <div class="service-field">
                            <label>Preferred date</label>
                            <input type="date" name="preferred_date" value="<?php echo htmlspecialchars($old['preferred_date'] ?? ''); ?>">
                        </div>
                        <div class="service-field">
                            <label>Item notes</label>
                            <input name="details" placeholder="Size, fragile, recipient name" value="<?php echo htmlspecialchars($old['details'] ?? ''); ?>">
                        </div>
                    </div>
                <?php else: ?>
                    <div class="service-field">
                        <label>Product you want *</label>
                        <input name="title" required placeholder="Example: 2kg red rice from the market" value="<?php echo htmlspecialchars($old['title'] ?? ''); ?>">
                    </div>
                    <div class="service-grid">
                        <div class="service-field">
                            <label>Quantity</label>
                            <input name="budget" placeholder="1 kg, 2 packs, 1 unit" value="<?php echo htmlspecialchars($old['budget'] ?? ''); ?>">
                        </div>
                        <div class="service-field">
                            <label>Budget (optional)</label>
                            <input name="details_budget" placeholder="LKR 1500" value="<?php echo htmlspecialchars($old['details_budget'] ?? ''); ?>">
                        </div>
                    </div>
                    <div class="service-field">
                        <label>Details *</label>
                        <textarea name="details" rows="4" required placeholder="Brand, size, where to find it, and any substitute you will accept."><?php echo htmlspecialchars($old['details'] ?? ''); ?></textarea>
                    </div>
                <?php endif; ?>
                <p class="service-note">Payment can be Cash on Delivery or Bank Transfer after AnyCart confirms the price and delivery charge. You can cancel according to the conditions shared with the confirmation.</p>
                <button class="service-submit" type="submit"><?php echo $isSend ? 'Request delivery' : 'Submit Buy For Me request'; ?></button>
            </form>
        <?php endif; ?>
    </div>
    </div>
</div>
<?php require_once __DIR__ . '/partials/footer.php'; ?>
