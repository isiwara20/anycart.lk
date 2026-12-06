<?php
/**
 * Supplier Portal - Add / Edit Product
 * Integrates Export & Quality compliance, HS codes, wholesale quotes, dimensions and certifications
 */
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/ProductDAL.php';
require_once __DIR__ . '/../dal/CategoryDAL.php';

if (empty($_SESSION['supplier_id'])) {
    header('Location: ' . BASE_URL . 'supplier/login.php');
    exit;
}

$supplierId = (int)$_SESSION['supplier_id'];
$productId = 0;
if (isset($_GET['product_id']) && $_GET['product_id'] !== '' && $_GET['product_id'] !== null) {
    $productId = (int)$_GET['product_id'];
} elseif (isset($_GET['id']) && $_GET['id'] !== '' && $_GET['id'] !== null) {
    $productId = (int)$_GET['id'];
} elseif (!empty($_SERVER['QUERY_STRING'])) {
    $qs = [];
    parse_str((string)$_SERVER['QUERY_STRING'], $qs);
    if (!empty($qs['product_id'])) {
        $productId = (int)$qs['product_id'];
    } elseif (!empty($qs['id'])) {
        $productId = (int)$qs['id'];
    }
}

$productDAL = new ProductDAL();
$categoryDAL = new CategoryDAL();
$product = null;

if ($productId > 0) {
    $product = $productDAL->getById($productId);
    if (!$product || (int)($product['supplier_id'] ?? 0) !== $supplierId) {
        $_SESSION['supplier_flash'] = [
            'type' => 'error',
            'message' => 'That product could not be opened for editing.'
        ];
        header('Location: ' . BASE_URL . 'supplier/products.php');
        exit;
    }
} else {
    $productId = null;
}

$pageTitle = $productId ? 'Edit Product' : 'Add Product';
// Keep My Products active while editing so it does not look like "Add New Product"
$currentPage = $productId ? 'products' : 'add-product';
require_once __DIR__ . '/partials/supplier-header.php';

$categories = $categoryDAL->getAll();
?>

<div style="max-width:900px; margin:0 auto;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:24px;">
        <div>
            <h3 style="font-size:18px; font-weight:700; color:#1E1510; margin:0;">
                <?php if ($productId): ?>
                    Edit Product Listing
                    <?php if (!empty($product['name'])): ?>
                        <span style="font-weight:500; color:#64748b; font-size:15px;">— <?php echo htmlspecialchars($product['name']); ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    Submit New Product
                <?php endif; ?>
            </h3>
            <p style="font-size:13px; color:#64748b; margin-top:2px;">
                Products submitted are reviewed by AnyCart before going live on the marketplace.
            </p>
        </div>
        <a href="<?php echo BASE_URL; ?>supplier/products.php" style="color:#64748b; text-decoration:none; font-size:13px;">
            <i class="fas fa-arrow-left"></i> Back to Products
        </a>
    </div>

    <form method="POST" action="<?php echo BASE_URL; ?>controllers/SupplierProductController.php?action=save" enctype="multipart/form-data" style="background:#fff; border-radius:12px; padding:32px; box-shadow:0 1px 3px rgba(0,0,0,0.06);">
        <input type="hidden" name="product_id" value="<?php echo $productId ? (int)$productId : ''; ?>">
        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($product['image'] ?? ''); ?>">

        <!-- BASIC DETAILS -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-tag" style="color:var(--cl-gold); margin-right:8px;"></i> 1. Product Identity & Category
        </h4>

        <div style="display:grid; grid-template-columns: 2fr 1fr; gap:18px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Product Title <span style="color:#ef4444;">*</span></label>
                <input type="text" name="name" class="form-input" value="<?php echo htmlspecialchars($product['name'] ?? ''); ?>" placeholder="e.g. Premium Wireless Headphones / Ceylon Tea 200g" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Category <span style="color:#ef4444;">*</span></label>
                <select name="category_id" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;">
                    <option value="">Select Category</option>
                    <?php foreach ($categories as $cat): ?>
                        <option value="<?php echo $cat['id']; ?>" <?php echo ((int)($product['category_id'] ?? 0) === (int)$cat['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($cat['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>

        <div style="margin-bottom:18px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Short Description</label>
            <textarea name="description" rows="2" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;" placeholder="Brief highlight of grade, aroma, origin and packing..."><?php echo htmlspecialchars($product['description'] ?? ''); ?></textarea>
        </div>

        <div style="margin-bottom:24px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Full Product Story & Specifications</label>
            <textarea name="details" rows="4" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;" placeholder="Detailed processing method, organic certification, flavor notes, health benefits..."><?php echo htmlspecialchars($product['details'] ?? ''); ?></textarea>
        </div>

        <!-- PRICING & INVENTORY -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-coins" style="color:var(--cl-gold); margin-right:8px;"></i> 2. Retail & Bulk Pricing (LKR)
        </h4>

        <div style="display:grid; grid-template-columns: repeat(4, 1fr); gap:16px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Retail Price (LKR) <span style="color:#ef4444;">*</span></label>
                <input type="number" step="0.01" name="price" value="<?php echo htmlspecialchars($product['price'] ?? ''); ?>" required placeholder="3500.00" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Original/Compare Price</label>
                <input type="number" step="0.01" name="original_price" value="<?php echo htmlspecialchars($product['original_price'] ?? ''); ?>" placeholder="4000.00" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Bulk Price (LKR)</label>
                <input type="number" step="0.01" name="wholesale_price" value="<?php echo htmlspecialchars($product['wholesale_price'] ?? ''); ?>" placeholder="2800.00" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Bulk MOQ (Units)</label>
                <input type="number" name="wholesale_moq" value="<?php echo htmlspecialchars($product['wholesale_moq'] ?? '10'); ?>" placeholder="10" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Available Inventory Stock <span style="color:#ef4444;">*</span></label>
                <input type="number" name="stock" value="<?php echo htmlspecialchars($product['stock'] ?? '50'); ?>" required style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Minimum Order Qty (Retail)</label>
                <input type="number" name="min_order_qty" value="<?php echo htmlspecialchars($product['min_order_qty'] ?? '1'); ?>" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <!-- EXPORT COMPLIANCE & SPECIFICATIONS -->
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-clipboard-check" style="color:var(--cl-gold); margin-right:8px;"></i> 3. Product Readiness & Details
        </h4>

        <div style="display:grid; grid-template-columns: repeat(3, 1fr); gap:16px; margin-bottom:18px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Harmonized System (HS) Code</label>
                <input type="text" name="hs_code" value="<?php echo htmlspecialchars($product['hs_code'] ?? ''); ?>" placeholder="e.g. 0906.11.00 or HS Code" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Package Gross Weight (KG)</label>
                <input type="number" step="0.001" name="weight_kg" value="<?php echo htmlspecialchars($product['weight_kg'] ?? '0.25'); ?>" placeholder="0.250" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Dimensions (L x W x H cm)</label>
                <input type="text" name="package_dimensions" value="<?php echo htmlspecialchars($product['package_dimensions'] ?? ''); ?>" placeholder="e.g. 20 x 8 x 5 cm" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <div style="display:grid; grid-template-columns: 1fr 1fr; gap:18px; margin-bottom:24px;">
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Sri Lankan Origin District</label>
                <input type="text" name="origin_district" value="<?php echo htmlspecialchars($product['origin_district'] ?? 'Galle District'); ?>" placeholder="e.g. Galle, Matara, Ratnapura" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
            <div>
                <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Certifications (Comma separated)</label>
                <input type="text" name="certifications" value="<?php echo htmlspecialchars($product['certifications'] ?? 'ISO 22000, Organic, GMP'); ?>" placeholder="e.g. USDA Organic, EU Organic, GMP, ISO 22000" style="width:100%; padding:10px 14px; border:1px solid #cbd5e1; border-radius:8px; box-sizing:border-box;">
            </div>
        </div>

        <!-- BADGES -->
        <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px; padding:18px; margin-bottom:24px;">
            <p style="font-size:13px; font-weight:600; color:#1E1510; margin-bottom:12px;">Marketplace Verification Badges:</p>
            <div style="display:flex; flex-wrap:wrap; gap:20px; font-size:13.5px;">
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="made_in_sri_lanka" value="1" <?php echo !empty($product['made_in_sri_lanka']) || !$productId ? 'checked' : ''; ?>>
                    <span>🇱🇰 <strong>Made in Sri Lanka</strong> (Authentic Ceylon Origin)</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="export_ready" value="1" <?php echo !empty($product['export_ready']) || !$productId ? 'checked' : ''; ?>>
                    <span><strong>Ready to Ship</strong> (Packed and ready for courier delivery)</span>
                </label>
                <label style="display:flex; align-items:center; gap:8px; cursor:pointer;">
                    <input type="checkbox" name="quality_verified" value="1" <?php echo !empty($product['quality_verified']) || !$productId ? 'checked' : ''; ?>>
                    <span>✓ <strong>Quality Verified</strong> (Authentic Grade Guaranteed)</span>
                </label>
            </div>
        </div>

        <!-- IMAGE UPLOAD -->
        <?php
        $existingGallery = [];
        if (!empty($product['images'])) {
            $decodedGallery = json_decode((string)$product['images'], true);
            if (is_array($decodedGallery)) {
                $existingGallery = array_values(array_filter(array_map('strval', $decodedGallery)));
            }
        }
        ?>
        <h4 style="font-size:15px; font-weight:600; color:#1E1510; margin-bottom:16px; border-bottom:1px solid #f1f5f9; padding-bottom:8px;">
            <i class="fas fa-images" style="color:var(--cl-gold); margin-right:8px;"></i> 4. Product Photos
        </h4>

        <div style="margin-bottom:18px;">
            <label style="display:block; font-size:13px; font-weight:500; color:#334155; margin-bottom:6px;">Primary photo (main listing image)</label>
            <input type="file" id="mainImageInput" name="image" accept="image/jpeg,image/png,image/webp" style="width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box;" onchange="previewMainImage(this)">
            <div id="mainImagePreview" style="margin-top:10px; display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                <?php if (!empty($product['image'])): ?>
                    <img src="<?php echo BASE_URL . htmlspecialchars($product['image']); ?>" alt="Current" style="height:72px; width:72px; object-fit:cover; border-radius:8px; border:1px solid #e2e8f0;">
                    <span style="font-size:12px; color:#64748b;">Current primary image</span>
                <?php endif; ?>
            </div>
        </div>

        <div style="margin-bottom:24px; background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:16px;">
            <label style="display:block; font-size:13px; font-weight:600; color:#334155; margin-bottom:4px;">Extra gallery photos</label>
            <p style="font-size:12px; color:#64748b; margin:0 0 10px;">Add up to 8 more images. Customers can browse them on the product page.</p>
            <input type="file" id="galleryInput" accept="image/jpeg,image/png,image/webp" multiple style="width:100%; padding:10px; border:1px dashed #cbd5e1; border-radius:8px; box-sizing:border-box; background:#fff;" onchange="handleGallerySelect(this)">
            <div id="galleryHiddenInputs"></div>
            <input type="hidden" name="existing_gallery" id="existingGalleryInput" value="<?php echo htmlspecialchars(!empty($existingGallery) ? json_encode($existingGallery) : ''); ?>">
            <div id="galleryPreview" style="display:flex; flex-wrap:wrap; gap:10px; margin-top:12px;">
                <?php foreach ($existingGallery as $gImg): ?>
                    <div class="supplier-gallery-item" data-existing="<?php echo htmlspecialchars($gImg); ?>" style="position:relative; width:80px; height:80px; border-radius:10px; overflow:hidden; border:2px solid #e2e8f0; flex-shrink:0;">
                        <img src="<?php echo BASE_URL . htmlspecialchars($gImg); ?>" alt="" style="width:100%; height:100%; object-fit:cover; display:block;">
                        <button type="button" onclick="removeGalleryItem(this)" title="Remove" style="position:absolute; top:4px; right:4px; width:22px; height:22px; border:none; border-radius:50%; background:rgba(239,68,68,.92); color:#fff; cursor:pointer; font-size:14px; line-height:1;">&times;</button>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="galleryCountLabel" style="margin-top:8px; font-size:12px; color:#64748b;"></div>
        </div>

        <button type="submit" class="btn-gold" style="width:100%; justify-content:center; padding:14px; font-size:15px;">
            <i class="fas fa-save"></i> <?php echo $productId ? 'Save & Submit Product Updates' : 'Publish Product for Review'; ?>
        </button>
    </form>
</div>

<style>
.supplier-gallery-item:hover { border-color:#ef4444 !important; }
</style>
<script>
(function () {
    var galleryFiles = [];
    var MAX_GALLERY = 8;

    function updateGalleryCount() {
        var preview = document.getElementById('galleryPreview');
        var label = document.getElementById('galleryCountLabel');
        if (!preview || !label) return;
        var count = preview.querySelectorAll('.supplier-gallery-item').length;
        label.textContent = count + ' / ' + MAX_GALLERY + ' gallery images selected';
    }

    window.previewMainImage = function (input) {
        var preview = document.getElementById('mainImagePreview');
        if (!preview || !input.files || !input.files[0]) return;
        var reader = new FileReader();
        reader.onload = function (e) {
            preview.innerHTML = '<img src="' + e.target.result + '" alt="New primary" style="height:72px; width:72px; object-fit:cover; border-radius:8px; border:1px solid #e2e8f0;">' +
                '<span style="font-size:12px; color:#64748b;">New primary image selected</span>';
        };
        reader.readAsDataURL(input.files[0]);
    };

    window.handleGallerySelect = function (input) {
        var files = input.files;
        var preview = document.getElementById('galleryPreview');
        if (!files || !preview) return;
        var currentCount = preview.querySelectorAll('.supplier-gallery-item').length;

        for (var i = 0; i < files.length; i++) {
            if (currentCount >= MAX_GALLERY) {
                alert('Maximum ' + MAX_GALLERY + ' gallery images allowed.');
                break;
            }
            var file = files[i];
            if (file.size > 5 * 1024 * 1024) {
                alert(file.name + ' is too large. Max 5MB.');
                continue;
            }
            if (['image/jpeg', 'image/png', 'image/webp'].indexOf(file.type) === -1) {
                alert(file.name + ' is not a valid image type.');
                continue;
            }
            currentCount++;
            (function (f) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    var div = document.createElement('div');
                    div.className = 'supplier-gallery-item';
                    div.style.cssText = 'position:relative;width:80px;height:80px;border-radius:10px;overflow:hidden;border:2px solid #e2e8f0;flex-shrink:0;';
                    div.innerHTML = '<img src="' + e.target.result + '" alt="" style="width:100%;height:100%;object-fit:cover;display:block;">' +
                        '<button type="button" onclick="removeGalleryItem(this)" title="Remove" style="position:absolute;top:4px;right:4px;width:22px;height:22px;border:none;border-radius:50%;background:rgba(239,68,68,.92);color:#fff;cursor:pointer;font-size:14px;line-height:1;">&times;</button>';
                    preview.appendChild(div);
                    updateGalleryCount();
                };
                reader.readAsDataURL(f);
                galleryFiles.push(f);
            })(file);
        }

        input.value = '';
        updateGalleryHiddenInputs();
        updateGalleryCount();
    };

    window.removeGalleryItem = function (btn) {
        var item = btn.closest('.supplier-gallery-item');
        if (!item) return;
        var existingPath = item.getAttribute('data-existing');
        if (existingPath) {
            var existingInput = document.getElementById('existingGalleryInput');
            var existing = [];
            try { existing = JSON.parse(existingInput.value) || []; } catch (e) { existing = []; }
            existing = existing.filter(function (p) { return p !== existingPath; });
            existingInput.value = existing.length ? JSON.stringify(existing) : '';
        } else {
            var newItems = Array.from(document.querySelectorAll('.supplier-gallery-item:not([data-existing])'));
            var removeIdx = newItems.indexOf(item);
            if (removeIdx >= 0) {
                galleryFiles.splice(removeIdx, 1);
            }
        }
        item.remove();
        updateGalleryHiddenInputs();
        updateGalleryCount();
    };

    function updateGalleryHiddenInputs() {
        var container = document.getElementById('galleryHiddenInputs');
        if (!container) return;
        container.innerHTML = '';
        if (!galleryFiles.length) return;
        var dt = new DataTransfer();
        galleryFiles.forEach(function (f) { dt.items.add(f); });
        var hiddenInput = document.createElement('input');
        hiddenInput.type = 'file';
        hiddenInput.name = 'gallery[]';
        hiddenInput.multiple = true;
        hiddenInput.style.display = 'none';
        hiddenInput.files = dt.files;
        container.appendChild(hiddenInput);
    }

    updateGalleryCount();
})();
</script>

<?php require_once __DIR__ . '/partials/supplier-footer.php'; ?>
