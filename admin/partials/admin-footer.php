<?php
$ownerCompany = function_exists('store_owner_company') ? store_owner_company() : 'AnyCart';
$adminBrand = defined('ADMIN_BRAND') ? ADMIN_BRAND : 'AnyCart Admin';
?>
<div class="admin-footer">
    <p>&copy; <?php echo date('Y'); ?> <?php echo htmlspecialchars($adminBrand); ?>. All rights reserved. Developed by <a href="https://www.facebook.com/chandilagroups/" target="_blank" rel="noopener" style="color:var(--admin-btn-color, #F1592A); text-decoration:none; font-weight:600;">Chandila</a>.</p>
    <p>Made with <span class="heart" style="color:#ef4444;">&hearts;</span> by <?php echo htmlspecialchars($ownerCompany); ?></p>
</div>
