<?php
/**
 * Shared layout for Buy For Me and Send Anything requests.
 * Expects $serviceType = buy_for_me|send_anything
 */
require_once __DIR__ . '/../dal/ServiceRequestDAL.php';

$isSend = ($serviceType ?? '') === 'send_anything';
$pageTitle = ($isSend ? t('send_anything') : t('buy_for_me')) . ' - AnyCart';
$serviceOpen = !function_exists('is_feature_rfq_enabled') || is_feature_rfq_enabled();

$serviceError = $_SESSION['service_error'] ?? '';
$serviceSuccess = $_SESSION['service_success'] ?? null;
$old = $_SESSION['service_form'] ?? [];
unset($_SESSION['service_error'], $_SESSION['service_success'], $_SESSION['service_form']);

$prefillName = $old['customer_name'] ?? ($_SESSION['user_name'] ?? '');
$prefillEmail = $old['email'] ?? ($_SESSION['user_email'] ?? '');
$prefillPhone = $old['phone'] ?? '';

$trackedRequest = null;
$trackCode = trim((string)($_GET['track'] ?? ''));
if ($trackCode !== '') {
    try {
        $trackedRequest = (new ServiceRequestDAL())->getByRequestNumber($trackCode);
    } catch (Throwable $e) {}
}

require_once __DIR__ . '/partials/header.php';
require_once __DIR__ . '/partials/category-nav.php';
?>
<style>
.service-wrap { background:#FFFCFA; padding:32px 16px 70px; }
.service-layout { max-width:1180px; margin:0 auto; display:grid; grid-template-columns:340px 1fr; gap:28px; align-items:start; }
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
.service-card h1 { margin:8px 0 10px; font-size:28px; color:#1E1510; }
.service-lead { color:#6B584C; line-height:1.6; margin:0 0 20px; }
.service-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
.service-field { margin-bottom:14px; }
.service-field label { display:block; font-size:13px; font-weight:600; margin-bottom:6px; color:#1E1510; }
.service-field input, .service-field textarea, .service-field select { width:100%; box-sizing:border-box; border:1px solid #E7D7C8; border-radius:10px; padding:11px 12px; font:inherit; }
.service-submit { background:var(--cl-gold,#F1592A); color:#fff; border:0; border-radius:10px; padding:12px 20px; font-weight:700; cursor:pointer; }
.service-track-box { margin-top:26px; padding-top:22px; border-top:1px dashed #EADBCE; }
@media (max-width:700px) { .service-grid { grid-template-columns:1fr; } }
.service-alert {
    position: fixed; top: 18px; left: 50%; transform: translateX(-50%); z-index: 100000;
    width: min(560px, calc(100% - 24px)); display: flex; align-items: flex-start; gap: 12px;
    padding: 14px 16px; border-radius: 14px; box-shadow: 0 16px 40px rgba(30,21,16,.18); font-size: 14px; line-height: 1.5;
}
.service-alert.success { background: #ecfdf5; border: 1px solid #86efac; color: #065f46; }
.service-alert.error { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; }
</style>

<?php if ($serviceError || $serviceSuccess): ?>
<div class="service-alert <?php echo $serviceError ? 'error' : 'success'; ?>" id="serviceAlert" role="alert">
    <i class="fas <?php echo $serviceError ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
    <p style="margin:0;flex:1;">
        <?php if ($serviceError): ?>
            <?php echo htmlspecialchars($serviceError); ?>
        <?php elseif (!empty($serviceSuccess['message'])): ?>
            <?php echo htmlspecialchars($serviceSuccess['message']); ?> (<strong><?php echo htmlspecialchars($serviceSuccess['request_number']); ?></strong>)
        <?php else: ?>
            <?php echo htmlspecialchars(t('request_received')); ?>: <strong><?php echo htmlspecialchars($serviceSuccess['request_number']); ?></strong>
        <?php endif; ?>
    </p>
    <button type="button" onclick="document.getElementById('serviceAlert').remove()" aria-label="<?php echo htmlspecialchars(t('close')); ?>" style="border:0;background:transparent;color:inherit;font-size:18px;cursor:pointer;">&times;</button>
</div>
<?php endif; ?>

<div class="service-wrap">
    <div class="service-layout">
        <aside class="service-side" aria-hidden="true">
            <img src="<?php echo BASE_URL; ?>assets/images/<?php echo $isSend ? 'send-anything-side.jpg' : 'buy-for-me-side.jpg'; ?>" alt="">
            <div class="service-side-caption">
                <strong><?php echo htmlspecialchars($isSend ? t('send_anything') : t('buy_for_me')); ?></strong>
                <span><?php echo htmlspecialchars($isSend ? t('send_subtitle') : t('bfm_subtitle')); ?></span>
            </div>
        </aside>

        <div class="service-card">
            <?php if (!$serviceOpen): ?>
                <h1><?php echo htmlspecialchars($isSend ? t('send_anything') : t('buy_for_me')); ?></h1>
                <p class="service-lead"><?php echo htmlspecialchars(t('unavailable')); ?></p>
                <a href="<?php echo BASE_URL; ?>contact.php" class="service-submit" style="display:inline-block;text-decoration:none;"><?php echo htmlspecialchars(t('contact')); ?></a>
            <?php else: ?>
                <div class="service-kicker"><?php echo htmlspecialchars(t('special_service')); ?></div>
                <h1><?php echo htmlspecialchars($isSend ? t('send_anything') : t('buy_for_me')); ?></h1>
                <p class="service-lead"><?php echo htmlspecialchars($isSend ? t('send_subtitle') : t('bfm_subtitle')); ?></p>

                <form method="post" action="<?php echo BASE_URL; ?>controllers/ServiceRequestController.php" autocomplete="off" data-turbo="false">
                    <input type="hidden" name="action" value="create">
                    <input type="hidden" name="type" value="<?php echo $isSend ? 'send_anything' : 'buy_for_me'; ?>">

                    <div class="service-grid">
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('full_name')); ?> *</label>
                            <input name="customer_name" required value="<?php echo htmlspecialchars($prefillName); ?>">
                        </div>
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('contact_number')); ?> *</label>
                            <input type="tel" name="phone" required placeholder="07X XXX XXXX" value="<?php echo htmlspecialchars($prefillPhone); ?>">
                        </div>
                    </div>

                    <?php if ($isSend): ?>
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('product_name_desc')); ?> *</label>
                            <input name="title" required placeholder="Documents, gift, parcel" value="<?php echo htmlspecialchars($old['title'] ?? ''); ?>">
                        </div>
                        <div class="service-grid">
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('recipient_name')); ?> *</label>
                                <input name="recipient_name" required value="<?php echo htmlspecialchars($old['recipient_name'] ?? ''); ?>">
                            </div>
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('recipient_phone')); ?> *</label>
                                <input type="tel" name="recipient_phone" required placeholder="07X XXX XXXX" value="<?php echo htmlspecialchars($old['recipient_phone'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('pickup_address')); ?> *</label>
                            <textarea name="pickup_address" rows="2" required><?php echo htmlspecialchars($old['pickup_address'] ?? ''); ?></textarea>
                        </div>
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('dropoff_address')); ?> *</label>
                            <textarea name="dropoff_address" rows="2" required><?php echo htmlspecialchars($old['dropoff_address'] ?? ''); ?></textarea>
                        </div>
                        <div class="service-grid">
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('parcel_weight')); ?> *</label>
                                <input type="number" step="0.1" min="0.1" name="parcel_weight" required value="<?php echo htmlspecialchars($old['parcel_weight'] ?? ''); ?>">
                            </div>
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('parcel_size')); ?> *</label>
                                <input name="parcel_size" required placeholder="Small / Medium / 30x20x15 cm" value="<?php echo htmlspecialchars($old['parcel_size'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="service-grid">
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('fragile_items')); ?> *</label>
                                <select name="is_fragile" required>
                                    <option value="0" <?php echo empty($old['is_fragile']) ? 'selected' : ''; ?>><?php echo htmlspecialchars(t('no')); ?></option>
                                    <option value="1" <?php echo !empty($old['is_fragile']) ? 'selected' : ''; ?>><?php echo htmlspecialchars(t('yes')); ?></option>
                                </select>
                            </div>
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('delivery_location_pin')); ?></label>
                                <input name="location_pin_url" id="srLocationPin" placeholder="https://maps.google.com/?q=..." value="<?php echo htmlspecialchars($old['location_pin_url'] ?? ''); ?>">
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('product_name_desc')); ?> *</label>
                            <input name="title" required value="<?php echo htmlspecialchars($old['title'] ?? ''); ?>">
                        </div>
                        <div class="service-grid">
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('quantity')); ?> *</label>
                                <input type="number" min="1" name="quantity" required value="<?php echo htmlspecialchars((string)($old['quantity'] ?? '1')); ?>">
                            </div>
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('estimated_budget')); ?> *</label>
                                <input type="number" min="0" step="0.01" name="budget" required value="<?php echo htmlspecialchars($old['budget'] ?? ''); ?>">
                            </div>
                        </div>
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('delivery_address')); ?> *</label>
                            <textarea name="dropoff_address" rows="2" required><?php echo htmlspecialchars($old['dropoff_address'] ?? ''); ?></textarea>
                        </div>
                        <div class="service-field">
                            <label><?php echo htmlspecialchars(t('delivery_location_pin')); ?> *</label>
                            <div style="display:flex;gap:8px;margin-bottom:6px;">
                                <button type="button" onclick="captureServiceGps()" style="padding:7px 12px;border-radius:8px;border:1px solid #F1592A;background:#FFF6F2;color:#D4471B;font-size:12px;font-weight:600;cursor:pointer;">
                                    <i class="fas fa-crosshairs"></i> <?php echo htmlspecialchars(t('use_my_gps')); ?>
                                </button>
                            </div>
                            <input name="location_pin_url" id="srLocationPin" required placeholder="https://maps.google.com/?q=6.3422,80.5567" value="<?php echo htmlspecialchars($old['location_pin_url'] ?? ''); ?>">
                        </div>
                        <div class="service-grid">
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('shop_name_optional')); ?></label>
                                <input name="shop_name" value="<?php echo htmlspecialchars($old['shop_name'] ?? ''); ?>">
                            </div>
                            <div class="service-field">
                                <label><?php echo htmlspecialchars(t('product_url_optional')); ?></label>
                                <input type="url" name="product_url" placeholder="https://..." value="<?php echo htmlspecialchars($old['product_url'] ?? ''); ?>">
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="service-field">
                        <label><?php echo htmlspecialchars(t('notes')); ?></label>
                        <textarea name="details" rows="2"><?php echo htmlspecialchars($old['details'] ?? ''); ?></textarea>
                    </div>

                    <button type="submit" class="service-submit"><?php echo htmlspecialchars(t('submit_request')); ?></button>
                </form>

                <!-- Track Service Request & Quotation Approval -->
                <div class="service-track-box">
                    <h3 style="font-size:16px;margin:0 0 10px;color:#1E1510;"><i class="fas fa-search" style="color:#F1592A;"></i> <?php echo htmlspecialchars(t('track_service_request')); ?></h3>
                    <form method="GET" style="display:flex;gap:8px;flex-wrap:wrap;">
                        <input type="text" name="track" placeholder="<?php echo htmlspecialchars(t('request_ref_number')); ?>" value="<?php echo htmlspecialchars($trackCode); ?>" style="flex:1;min-width:200px;border:1px solid #E7D7C8;border-radius:10px;padding:10px 12px;">
                        <button type="submit" class="service-submit" style="padding:10px 18px;"><?php echo htmlspecialchars(t('track_now')); ?></button>
                    </form>

                    <?php if ($trackCode !== '' && !$trackedRequest): ?>
                        <p style="color:#dc2626;font-size:13px;margin-top:10px;"><?php echo htmlspecialchars(t('order_not_found')); ?></p>
                    <?php elseif ($trackedRequest): ?>
                        <div style="margin-top:14px;padding:16px;border-radius:12px;background:#FFF6F2;border:1px solid #F3D7C8;">
                            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:8px;">
                                <strong><?php echo htmlspecialchars($trackedRequest['request_number']); ?></strong>
                                <span style="padding:4px 10px;border-radius:999px;background:#fff;border:1px solid #F1592A;color:#D4471B;font-size:12px;font-weight:700;">
                                    <?php echo htmlspecialchars(t_status($trackedRequest['status'])); ?>
                                </span>
                            </div>
                            <p style="margin:8px 0 4px;font-size:13px;color:#334155;"><strong><?php echo htmlspecialchars($trackedRequest['title']); ?></strong></p>
                            <?php if ($trackedRequest['quoted_product_price'] !== null || $trackedRequest['quoted_delivery_fee'] !== null): ?>
                                <div style="margin-top:10px;padding:10px;border-radius:8px;background:#fff;border:1px solid #e2e8f0;font-size:13px;">
                                    <div><?php echo htmlspecialchars(t('quoted_product_price')); ?>: <strong><?php echo format_price((float)$trackedRequest['quoted_product_price']); ?></strong></div>
                                    <div><?php echo htmlspecialchars(t('quoted_delivery_fee')); ?>: <strong><?php echo format_price((float)$trackedRequest['quoted_delivery_fee']); ?></strong></div>
                                    <?php if ($trackedRequest['status'] === 'quoted' && $trackedRequest['customer_approval'] === 'pending'): ?>
                                        <form method="POST" action="<?php echo BASE_URL; ?>controllers/ServiceRequestController.php" style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">
                                            <input type="hidden" name="action" value="respond_quotation">
                                            <input type="hidden" name="type" value="<?php echo $isSend ? 'send_anything' : 'buy_for_me'; ?>">
                                            <input type="hidden" name="request_number" value="<?php echo htmlspecialchars($trackedRequest['request_number']); ?>">
                                            <button type="submit" name="decision" value="approve" class="service-submit" style="background:#16a34a;padding:8px 14px;font-size:12.5px;"><?php echo htmlspecialchars(t('approve_quotation')); ?></button>
                                            <button type="submit" name="decision" value="cancel" class="service-submit" style="background:#dc2626;padding:8px 14px;font-size:12.5px;"><?php echo htmlspecialchars(t('cancel_request')); ?></button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
function captureServiceGps() {
    var inp = document.getElementById('srLocationPin');
    if (!navigator.geolocation || !inp) return;
    navigator.geolocation.getCurrentPosition(function(pos) {
        inp.value = 'https://maps.google.com/?q=' + pos.coords.latitude.toFixed(6) + ',' + pos.coords.longitude.toFixed(6);
    });
}
</script>

<?php require_once __DIR__ . '/partials/footer.php'; ?>
