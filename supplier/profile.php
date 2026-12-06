<?php
/**
 * Supplier Portal - Business Profile & Verified Bank Details
 */
$pageTitle = 'Partner Profile & Bank Details';
$currentPage = 'profile';
require_once __DIR__ . '/partials/supplier-header.php';
require_once __DIR__ . '/../dal/SupplierDAL.php';

$supplierId = (int)$_SESSION['supplier_id'];
$supplierDAL = new SupplierDAL();
$supplier = $supplierDAL->getById($supplierId);
?>

<div style="max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">Partner Business Account</h3>
            <p style="font-size:13px; color:#64748b; margin-top:2px;">Business credentials, store branding, compliance documents and bank payout settings</p>
        </div>
        <span class="supplier-badge <?php echo $statusInfo['class']; ?>" style="font-size:13px; padding:6px 14px;">
            <i class="fas <?php echo $statusInfo['icon']; ?>"></i> <?php echo $statusInfo['label']; ?>
        </span>
    </div>

    <!-- PROFILE FORM -->
    <form method="POST" action="<?php echo BASE_URL; ?>controllers/SupplierAuthController.php?action=update_profile" enctype="multipart/form-data" style="background:#fff; border-radius:12px; padding:32px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
        
        <!-- PROFILE PICTURE / STORE LOGO SECTION -->
        <div class="supplier-avatar-upload-card" style="display:flex; align-items:center; gap:24px; padding:20px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; margin-bottom:28px; flex-wrap:wrap;">
            <div style="position:relative; width:96px; height:96px; flex-shrink:0;">
                <div id="avatarPreviewContainer" style="width:96px; height:96px; border-radius:50%; overflow:hidden; border:3px solid var(--cl-gold, #F1592A); box-shadow:0 4px 12px rgba(241,89,42,0.25); background:#1E1510; display:flex; align-items:center; justify-content:center;">
                    <?php 
                    $hasLogo = (!empty($supplier['logo']) && file_exists(__DIR__ . '/../' . $supplier['logo']));
                    ?>
                    <img id="avatarPreviewImg" src="<?php echo $hasLogo ? BASE_URL . $supplier['logo'] : ''; ?>" alt="Profile Picture" style="width:100%; height:100%; object-fit:cover; <?php echo !$hasLogo ? 'display:none;' : ''; ?>">
                    <div id="avatarPlaceholder" style="font-size:36px; font-weight:700; color:#fff; <?php echo $hasLogo ? 'display:none;' : 'display:flex;'; ?> align-items:center; justify-content:center; width:100%; height:100%;">
                        <?php echo strtoupper(substr($supplier['business_name'] ?? $supplier['full_name'] ?? 'S', 0, 1)); ?>
                    </div>
                </div>
                <label for="logoInput" style="position:absolute; bottom:0; right:0; width:32px; height:32px; border-radius:50%; background:var(--cl-gold, #F1592A); color:#fff; display:flex; align-items:center; justify-content:center; cursor:pointer; box-shadow:0 2px 6px rgba(0,0,0,0.25); border:2px solid #fff;" title="Upload new photo">
                    <i class="fas fa-camera" style="font-size:13px;"></i>
                </label>
            </div>

            <div style="flex:1; min-width:240px;">
                <h4 style="margin:0 0 4px; font-size:16px; font-weight:700; color:#1E1510;">Store Logo & Profile Picture</h4>
                <p style="margin:0 0 12px; font-size:12.5px; color:#64748b;">Upload your official business logo or producer photo. This will appear on your storefront profile, shipping labels, and dashboard topbar.</p>
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <input type="file" id="logoInput" name="logo" accept="image/png, image/jpeg, image/webp" style="display:none;" onchange="previewSupplierAvatar(this)">
                    <button type="button" class="btn-gold" onclick="document.getElementById('logoInput').click();" style="padding:7px 15px; font-size:12.5px;">
                        <i class="fas fa-upload"></i> <?php echo $hasLogo ? 'Change Photo' : 'Upload Store Logo'; ?>
                    </button>
                    <?php if ($hasLogo): ?>
                        <button type="button" id="removeLogoBtn" onclick="removeSupplierLogo()" style="background:#fee2e2; border:1px solid #fecaca; color:#b91c1c; padding:7px 14px; border-radius:6px; font-size:12.5px; font-weight:600; cursor:pointer;">
                            <i class="fas fa-trash-alt"></i> Remove
                        </button>
                    <?php endif; ?>
                    <input type="hidden" name="remove_logo" id="removeLogoInput" value="0">
                    <span style="font-size:11.5px; color:#94a3b8;">PNG, JPG, or WebP (Max 5MB)</span>
                </div>
            </div>
        </div>
        
        <!-- SECTION 1: BUSINESS & REGISTRATION -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-building" style="color:var(--cl-gold); margin-right:8px;"></i> 1. Business & Contact Profile
        </h4>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Store / Brand Name</label>
                <input type="text" name="business_name" value="<?php echo htmlspecialchars($supplier['business_name'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Partner Code</label>
                <input type="text" value="<?php echo htmlspecialchars($supplier['supplier_code'] ?? ''); ?>" readonly style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#f8fafc; font-family:monospace; color:#64748b;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Contact Person Full Name</label>
                <input type="text" name="full_name" value="<?php echo htmlspecialchars($supplier['full_name'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Login Email Address</label>
                <input type="email" value="<?php echo htmlspecialchars($supplier['email'] ?? ''); ?>" readonly style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#f8fafc; color:#64748b;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Calling Phone Number</label>
                <input type="text" name="phone" value="<?php echo htmlspecialchars($supplier['phone'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">District / Province</label>
                <input type="text" name="district" value="<?php echo htmlspecialchars($supplier['district'] ?? ''); ?>" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="margin-bottom:24px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Business / Estate Physical Address</label>
            <textarea name="address" rows="2" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;"><?php echo htmlspecialchars($supplier['address'] ?? ''); ?></textarea>
        </div>

        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-image" style="color:var(--cl-gold); margin-right:8px;"></i> Storefront Header &amp; Footer Logos
        </h4>
        <p style="font-size:12.5px; color:#64748b; margin-top:-8px; margin-bottom:14px;">These appear on your partner storefront. AnyCart branding stays visible beside your logos so shoppers know checkout runs on AnyCart.</p>
        <?php
        $hasHeaderLogo = (!empty($supplier['header_logo']) && file_exists(__DIR__ . '/../' . $supplier['header_logo']));
        $hasFooterLogo = (!empty($supplier['footer_logo']) && file_exists(__DIR__ . '/../' . $supplier['footer_logo']));
        ?>
        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:24px;">
            <div style="border:1px solid #e2e8f0; border-radius:10px; padding:16px; background:#f8fafc;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:8px;">Top / Header Logo</label>
                <div style="height:64px; display:flex; align-items:center; justify-content:center; background:#fff; border:1px dashed #cbd5e1; border-radius:8px; margin-bottom:10px; overflow:hidden;">
                    <?php if ($hasHeaderLogo): ?>
                        <img src="<?php echo BASE_URL . htmlspecialchars($supplier['header_logo']); ?>" alt="Header logo" style="max-height:56px; max-width:100%; object-fit:contain;">
                    <?php else: ?>
                        <span style="font-size:12px; color:#94a3b8;">Uses store logo if empty</span>
                    <?php endif; ?>
                </div>
                <input type="file" name="header_logo" id="headerLogoInput" accept="image/png, image/jpeg, image/webp" style="font-size:12px; width:100%;">
                <?php if ($hasHeaderLogo): ?>
                    <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; color:#b91c1c;">
                        <input type="checkbox" name="remove_header_logo" value="1"> Remove header logo
                    </label>
                <?php endif; ?>
            </div>
            <div style="border:1px solid #e2e8f0; border-radius:10px; padding:16px; background:#f8fafc;">
                <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:8px;">Footer Logo</label>
                <div style="height:64px; display:flex; align-items:center; justify-content:center; background:#fff; border:1px dashed #cbd5e1; border-radius:8px; margin-bottom:10px; overflow:hidden;">
                    <?php if ($hasFooterLogo): ?>
                        <img src="<?php echo BASE_URL . htmlspecialchars($supplier['footer_logo']); ?>" alt="Footer logo" style="max-height:56px; max-width:100%; object-fit:contain;">
                    <?php else: ?>
                        <span style="font-size:12px; color:#94a3b8;">Uses header/store logo if empty</span>
                    <?php endif; ?>
                </div>
                <input type="file" name="footer_logo" id="footerLogoInput" accept="image/png, image/jpeg, image/webp" style="font-size:12px; width:100%;">
                <?php if ($hasFooterLogo): ?>
                    <label style="display:flex; align-items:center; gap:6px; margin-top:8px; font-size:12px; color:#b91c1c;">
                        <input type="checkbox" name="remove_footer_logo" value="1"> Remove footer logo
                    </label>
                <?php endif; ?>
            </div>
        </div>

        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-palette" style="color:var(--cl-gold); margin-right:8px;"></i> Store Address &amp; Brand Colours
        </h4>
        <p style="font-size:12.5px; color:#64748b; margin-top:-8px;">Pick a full colour set for your partner storefront. Changes apply after you save.</p>
        <label style="display:flex; align-items:center; gap:8px; margin:12px 0;">
            <input type="checkbox" name="create_subdomain" value="1" <?php echo !empty($supplier['subdomain']) ? 'checked' : ''; ?>>
            Publish my store at a anycart.lk address
        </label>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:14px; flex-wrap:wrap;">
            <input type="text" name="subdomain" value="<?php echo htmlspecialchars($supplier['subdomain'] ?? ''); ?>" placeholder="freshmart" style="max-width:220px; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px;">
            <strong>.anycart.lk</strong>
            <?php if (!empty($supplier['subdomain'])): ?>
                <a href="<?php echo htmlspecialchars(partner_store_entry_url($supplier['subdomain'])); ?>" target="_blank">Preview store</a>
            <?php endif; ?>
        </div>
        <?php
        $themePalette = partner_theme_from_store($supplier);
        $themeFields = partner_theme_colour_fields();
        $themeValues = [
            'theme_primary' => $themePalette['primary'],
            'theme_accent' => $themePalette['accent'],
            'theme_dark' => $themePalette['dark'],
            'theme_soft' => $themePalette['soft'],
            'theme_text' => $themePalette['text'],
            'theme_surface' => $themePalette['surface'],
            'theme_header' => $themePalette['header'],
            'theme_button_text' => $themePalette['button_text'],
            'theme_border' => $themePalette['border'],
        ];
        ?>
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:18px; margin-bottom:18px;">
            <div style="display:flex; justify-content:space-between; gap:12px; align-items:center; flex-wrap:wrap; margin-bottom:14px;">
                <div>
                    <div style="font-size:13px; font-weight:700; color:#0f172a;">Storefront colour studio</div>
                    <div style="font-size:12px; color:#64748b;">9 colours control your partner website look.</div>
                </div>
                <div id="partnerThemePreview" style="min-width:220px; border-radius:10px; overflow:hidden; border:1px solid #cbd5e1; box-shadow:0 4px 14px rgba(15,23,42,.08);">
                    <div data-preview="top" style="height:10px; background:<?php echo htmlspecialchars($themeValues['theme_primary']); ?>;"></div>
                    <div data-preview="header" style="background:<?php echo htmlspecialchars($themeValues['theme_header']); ?>; padding:10px 12px; display:flex; justify-content:space-between; align-items:center; border-bottom:1px solid <?php echo htmlspecialchars($themeValues['theme_border']); ?>;">
                        <span style="font-size:11px; font-weight:700; color:<?php echo htmlspecialchars($themeValues['theme_dark']); ?>;">Your Store</span>
                        <span data-preview="badge" style="font-size:10px; padding:3px 8px; border-radius:999px; background:<?php echo htmlspecialchars($themeValues['theme_accent']); ?>; color:<?php echo htmlspecialchars($themeValues['theme_button_text']); ?>;">Sale</span>
                    </div>
                    <div data-preview="body" style="background:<?php echo htmlspecialchars($themeValues['theme_surface']); ?>; padding:12px;">
                        <div data-preview="soft" style="background:<?php echo htmlspecialchars($themeValues['theme_soft']); ?>; border:1px solid <?php echo htmlspecialchars($themeValues['theme_border']); ?>; border-radius:8px; padding:10px; margin-bottom:10px;">
                            <div data-preview="title" style="font-size:12px; font-weight:700; color:<?php echo htmlspecialchars($themeValues['theme_dark']); ?>;">Featured product</div>
                            <div data-preview="text" style="font-size:11px; color:<?php echo htmlspecialchars($themeValues['theme_text']); ?>; margin-top:2px;">Sample body text</div>
                        </div>
                        <button type="button" data-preview="button" style="border:none; border-radius:8px; padding:8px 12px; font-size:11px; font-weight:700; cursor:default; background:<?php echo htmlspecialchars($themeValues['theme_primary']); ?>; color:<?php echo htmlspecialchars($themeValues['theme_button_text']); ?>;">Shop now</button>
                    </div>
                    <div data-preview="footer" style="height:14px; background:<?php echo htmlspecialchars($themeValues['theme_dark']); ?>;"></div>
                </div>
            </div>
            <div style="display:grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap:14px;">
                <?php foreach ($themeFields as $fieldName => $meta): ?>
                <label style="display:block; background:#fff; border:1px solid #e2e8f0; border-radius:10px; padding:12px;">
                    <span style="display:block; font-size:12.5px; font-weight:600; color:#334155; margin-bottom:4px;"><?php echo htmlspecialchars($meta['label']); ?></span>
                    <span style="display:block; font-size:11px; color:#94a3b8; margin-bottom:8px; min-height:28px;"><?php echo htmlspecialchars($meta['help']); ?></span>
                    <input type="color" class="partner-theme-color" name="<?php echo htmlspecialchars($fieldName); ?>" data-theme-key="<?php echo htmlspecialchars($fieldName); ?>" value="<?php echo htmlspecialchars($themeValues[$fieldName]); ?>" style="width:100%; height:40px; border:1px solid #cbd5e1; border-radius:8px; padding:2px; background:#fff; cursor:pointer;">
                    <span class="partner-theme-hex" data-hex-for="<?php echo htmlspecialchars($fieldName); ?>" style="display:block; margin-top:6px; font-size:11px; color:#64748b; font-family:ui-monospace,monospace;"><?php echo htmlspecialchars($themeValues[$fieldName]); ?></span>
                </label>
                <?php endforeach; ?>
            </div>
        </div>
        <script>
        (function () {
            var map = {
                theme_primary: ['top', 'button'],
                theme_accent: ['badge'],
                theme_dark: ['footer', 'title'],
                theme_soft: ['soft'],
                theme_text: ['text'],
                theme_surface: ['body'],
                theme_header: ['header'],
                theme_button_text: ['buttonText', 'badgeText'],
                theme_border: ['border']
            };
            function applyPreview() {
                var vals = {};
                document.querySelectorAll('.partner-theme-color').forEach(function (input) {
                    vals[input.getAttribute('data-theme-key')] = input.value;
                    var hex = document.querySelector('[data-hex-for="' + input.getAttribute('data-theme-key') + '"]');
                    if (hex) hex.textContent = input.value.toUpperCase();
                });
                var root = document.getElementById('partnerThemePreview');
                if (!root) return;
                root.querySelector('[data-preview="top"]').style.background = vals.theme_primary;
                root.querySelector('[data-preview="header"]').style.background = vals.theme_header;
                root.querySelector('[data-preview="header"]').style.borderBottomColor = vals.theme_border;
                root.querySelector('[data-preview="badge"]').style.background = vals.theme_accent;
                root.querySelector('[data-preview="badge"]').style.color = vals.theme_button_text;
                root.querySelector('[data-preview="body"]').style.background = vals.theme_surface;
                root.querySelector('[data-preview="soft"]').style.background = vals.theme_soft;
                root.querySelector('[data-preview="soft"]').style.borderColor = vals.theme_border;
                root.querySelector('[data-preview="title"]').style.color = vals.theme_dark;
                root.querySelector('[data-preview="text"]').style.color = vals.theme_text;
                root.querySelector('[data-preview="button"]').style.background = vals.theme_primary;
                root.querySelector('[data-preview="button"]').style.color = vals.theme_button_text;
                root.querySelector('[data-preview="footer"]').style.background = vals.theme_dark;
            }
            document.querySelectorAll('.partner-theme-color').forEach(function (input) {
                input.addEventListener('input', applyPreview);
            });
        })();
        </script>
        <div style="margin-bottom:24px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Opening hours</label>
            <input type="text" name="opening_hours" value="<?php echo htmlspecialchars($supplier['opening_hours'] ?? ''); ?>" placeholder="Daily 8.00 AM – 8.00 PM" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
        </div>

        <!-- SECTION 2: VERIFIED BANK ACCOUNT -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-university" style="color:var(--cl-gold); margin-right:8px;"></i> 2. Sri Lankan Bank Account for Settlements
        </h4>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Bank Name</label>
                <input type="text" name="bank_name" value="<?php echo htmlspecialchars($supplier['bank_name'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Branch Name</label>
                <input type="text" name="bank_branch" value="<?php echo htmlspecialchars($supplier['bank_branch'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Account Holder Name</label>
                <input type="text" name="bank_account_holder" value="<?php echo htmlspecialchars($supplier['bank_account_holder'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Account Number</label>
                <input type="text" name="bank_account_number" value="<?php echo htmlspecialchars($supplier['bank_account_number'] ?? ''); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <!-- SECTION 3: COMPLIANCE DOCUMENTS ON FILE -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-file-shield" style="color:var(--cl-gold); margin-right:8px;"></i> 3. Verification Documents on File
        </h4>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px; margin-bottom:24px;">
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px;">
                <span style="font-size:12px; font-weight:600; color:#64748b;">NIC / Passport Document:</span>
                <div style="margin-top:6px;">
                    <?php if (!empty($supplier['nic_doc_front'])): ?>
                        <a href="<?php echo BASE_URL . $supplier['nic_doc_front']; ?>" onclick="showDocumentOverlay('NIC / Passport Document', '<?php echo BASE_URL . $supplier['nic_doc_front']; ?>', 'file'); return false;" style="color:var(--cl-gold); font-size:13.5px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:8px;">
                            <i class="fas fa-file-image" style="font-size:16px;"></i> View Uploaded NIC Document
                        </a>
                    <?php else: ?>
                        <span style="font-size:13px; color:#94a3b8;">Not on file</span>
                    <?php endif; ?>
                </div>
            </div>

            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:14px;">
                <span style="font-size:12px; font-weight:600; color:#64748b;">Business Registration (BR):</span>
                <div style="margin-top:6px;">
                    <?php if (!empty($supplier['br_certificate']) || !empty($supplier['br_certificate_path'])): 
                        $brFile = !empty($supplier['br_certificate']) ? $supplier['br_certificate'] : $supplier['br_certificate_path'];
                    ?>
                        <a href="<?php echo BASE_URL . $brFile; ?>" onclick="showDocumentOverlay('Business Registration (BR) Certificate', '<?php echo BASE_URL . $brFile; ?>', 'file'); return false;" style="color:var(--cl-gold); font-size:13.5px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:8px;">
                            <i class="fas fa-file-pdf" style="font-size:16px; color:#ef4444;"></i> View Uploaded BR Certificate
                        </a>
                    <?php else: ?>
                        <a href="#" onclick="showDocumentOverlay('Individual Exemption Notice', '', 'info', 'Individual / Artisan Account: Business Registration (BR) certificate is not required for individual sellers and cottage producers.'); return false;" style="color:#0284c7; font-size:13px; font-weight:600; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-info-circle"></i> Individual (Not applicable)
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <button type="submit" class="btn-gold" style="width:100%; justify-content:center; padding:13px; font-size:15px;">
            <i class="fas fa-save"></i> Save Profile & Bank Updates
        </button>
    </form>
</div>

<script>
function previewSupplierAvatar(input) {
    if (input.files && input.files[0]) {
        var file = input.files[0];
        // Validate file type
        var validTypes = ['image/jpeg', 'image/png', 'image/webp'];
        if (!validTypes.includes(file.type)) {
            if (window.SupplierPopup) {
                window.SupplierPopup.error('Please select a PNG, JPG, or WebP image.', 'Invalid File');
            } else {
                alert('Please select a PNG, JPG, or WebP image.');
            }
            input.value = '';
            return;
        }

        // Validate file size (max 5MB)
        if (file.size > 5 * 1024 * 1024) {
            if (window.SupplierPopup) {
                window.SupplierPopup.error('Image size must be less than 5MB.', 'File Too Large');
            } else {
                alert('Image size must be less than 5MB.');
            }
            input.value = '';
            return;
        }

        var reader = new FileReader();
        reader.onload = function(e) {
            var img = document.getElementById('avatarPreviewImg');
            var placeholder = document.getElementById('avatarPlaceholder');
            if (img) {
                img.src = e.target.result;
                img.style.display = 'block';
            }
            if (placeholder) {
                placeholder.style.display = 'none';
            }
            var removeInput = document.getElementById('removeLogoInput');
            if (removeInput) removeInput.value = '0';

            if (window.SupplierPopup) {
                window.SupplierPopup.success('New photo selected! Click "Save Profile & Bank Updates" below to apply changes.', 'Photo Selected');
            }
        };
        reader.readAsDataURL(file);
    }
}

function removeSupplierLogo() {
    var img = document.getElementById('avatarPreviewImg');
    var placeholder = document.getElementById('avatarPlaceholder');
    var input = document.getElementById('logoInput');
    var removeInput = document.getElementById('removeLogoInput');
    var removeBtn = document.getElementById('removeLogoBtn');

    if (input) input.value = '';
    if (img) {
        img.src = '';
        img.style.display = 'none';
    }
    if (placeholder) {
        placeholder.style.display = 'flex';
    }
    if (removeInput) {
        removeInput.value = '1';
    }
    if (removeBtn) {
        removeBtn.style.display = 'none';
    }

    if (window.SupplierPopup) {
        window.SupplierPopup.info('Photo marked for removal. Click "Save Profile & Bank Updates" below to confirm.', 'Photo Removed');
    }
}
</script>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
