<?php
$currentPage = 'banners';
require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../dal/BannerDAL.php';

if (!isset($_SESSION['is_admin']) || $_SESSION['is_admin'] !== true) {
    header('Location: ' . BASE_URL . 'login.php');
    exit;
}

$bannerDAL = new BannerDAL();
$adminName = $_SESSION['user_name'] ?? 'Admin';
$flash = admin_flash_consume();
$message = $flash['message'];

function admin_upload_banner_image(string $fieldName): string
{
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) {
        return '';
    }
    $file = $_FILES[$fieldName];
    $allowed = ['image/jpeg', 'image/png', 'image/webp'];
    if (!in_array($file['type'], $allowed, true) || $file['size'] >= 8 * 1024 * 1024) {
        return '';
    }
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $filename = 'banner_' . $fieldName . '_' . time() . '_' . uniqid() . '.' . $ext;
    $dest = __DIR__ . '/../assets/uploads/banners/' . $filename;
    if (move_uploaded_file($file['tmp_name'], $dest)) {
        require_once __DIR__ . '/../services/ImageOptimizer.php';
        $optimizedPath = ImageOptimizer::optimizeBanner($dest);
        return 'assets/uploads/banners/' . basename($optimizedPath);
    }
    return '';
}

// Handle translation / localized image update for existing banner
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'update_translations') {
    $bid = (int)($_POST['id'] ?? 0);
    if ($bid > 0) {
        $payload = [
            'title_si' => trim((string)($_POST['title_si'] ?? '')) ?: null,
            'subtitle_si' => trim((string)($_POST['subtitle_si'] ?? '')) ?: null,
            'title_ta' => trim((string)($_POST['title_ta'] ?? '')) ?: null,
            'subtitle_ta' => trim((string)($_POST['subtitle_ta'] ?? '')) ?: null,
        ];
        $siImg = admin_upload_banner_image('banner_image_si');
        if ($siImg !== '') $payload['image_si'] = $siImg;
        $taImg = admin_upload_banner_image('banner_image_ta');
        if ($taImg !== '') $payload['image_ta'] = $taImg;
        $bannerDAL->updateTranslations($bid, $payload);
        admin_redirect_after_post('admin/banners.php', 'success', 'Banner language versions updated!');
    }
}

// Handle upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'upload') {
    $uploadMessage = 'An error occurred while saving the banner.';
    $uploadType = 'error';

    $mediaType = $_POST['media_type'] ?? 'image';
    $title = trim($_POST['title'] ?? '');
    $subtitle = trim($_POST['subtitle'] ?? '');
    $buttonText = trim($_POST['button_text'] ?? 'Explore Now');
    $link = trim($_POST['link'] ?? '');
    $sortOrder = (int)($_POST['sort_order'] ?? 0);
    $videoUrl = trim($_POST['video_url'] ?? '');

    $bannerImagePath = admin_upload_banner_image('banner_image');
    $i18nData = [
        'title_si' => trim((string)($_POST['title_si'] ?? '')) ?: null,
        'subtitle_si' => trim((string)($_POST['subtitle_si'] ?? '')) ?: null,
        'title_ta' => trim((string)($_POST['title_ta'] ?? '')) ?: null,
        'subtitle_ta' => trim((string)($_POST['subtitle_ta'] ?? '')) ?: null,
        'image_si' => admin_upload_banner_image('banner_image_si') ?: null,
        'image_ta' => admin_upload_banner_image('banner_image_ta') ?: null,
    ];

    if ($mediaType === 'video') {
        $finalVideoPath = '';
        // Check if video file uploaded
        if (isset($_FILES['banner_video']) && $_FILES['banner_video']['error'] === UPLOAD_ERR_OK) {
            $vFile = $_FILES['banner_video'];
            $vAllowed = ['video/mp4', 'video/webm', 'video/ogg', 'video/quicktime'];
            $vExt = strtolower(pathinfo($vFile['name'], PATHINFO_EXTENSION));
            $validExts = ['mp4', 'webm', 'ogg', 'mov'];
            if ((in_array($vFile['type'], $vAllowed) || in_array($vExt, $validExts)) && $vFile['size'] < 60 * 1024 * 1024) {
                $vFilename = 'video_' . time() . '_' . uniqid() . '.' . $vExt;
                $vDest = __DIR__ . '/../assets/uploads/videos/' . $vFilename;
                if (move_uploaded_file($vFile['tmp_name'], $vDest)) {
                    $finalVideoPath = 'assets/uploads/videos/' . $vFilename;
                }
            } else {
                $uploadMessage = 'Video file too large or unsupported format. Max 60MB MP4/WEBM/MOV.';
            }
        } elseif (!empty($videoUrl)) {
            // Or video URL provided (e.g. YouTube, Vimeo, direct MP4 URL)
            $finalVideoPath = $videoUrl;
        }

        if (!empty($finalVideoPath)) {
            $bannerImagePath = $bannerImagePath ?: '';
            $bannerDAL->create($title, $bannerImagePath, $link, $sortOrder, $finalVideoPath, 'video', $subtitle, $buttonText, $i18nData);
            $uploadMessage = 'Video banner saved successfully!';
            $uploadType = 'success';
        } else if (empty($uploadMessage) || $uploadMessage === 'An error occurred while saving the banner.') {
            $uploadMessage = 'Please upload a video file or provide a valid video URL.';
        }
    } else {
        // Image banner
        if (!empty($bannerImagePath)) {
            $bannerDAL->create($title, $bannerImagePath, $link, $sortOrder, null, 'image', $subtitle, $buttonText, $i18nData);
            $uploadMessage = 'Banner image uploaded successfully!';
            $uploadType = 'success';
        } else {
            $uploadMessage = 'Please select a valid image (JPG, PNG, or WEBP under 8MB).';
        }
    }

    admin_redirect_after_post('admin/banners.php', $uploadType, $uploadMessage);
}

// Handle delete
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $bannerDAL->delete((int)$_POST['id']);
    admin_redirect_after_post('admin/banners.php', 'success', 'Banner deleted.');
}

// Handle status toggle
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'toggle') {
    $newStatus = $_POST['status'] === 'active' ? 'inactive' : 'active';
    $bannerDAL->updateStatus((int)$_POST['id'], $newStatus);
    admin_redirect_after_post('admin/banners.php', 'success', 'Banner status updated.');
}

$banners = $bannerDAL->getAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <!-- Favicon -->
    <link rel="icon" type="image/png" sizes="64x64" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <link rel="shortcut icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png" type="image/png">
    <link rel="apple-touch-icon" href="<?php echo BASE_URL; ?>assets/images/favicon.png">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Banners - Admin</title>
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        .banner-video-grid { display:grid; grid-template-columns:1fr 1fr; gap:14px; }
        .banner-inputs-grid { display:grid; grid-template-columns:repeat(auto-fit, minmax(220px, 1fr)); gap:14px; align-items:end; }
        .banners-list-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(320px, 1fr)); gap:18px; }
        @media (max-width: 768px) {
            .banner-video-grid, .banner-inputs-grid { grid-template-columns:1fr !important; }
            .banners-list-grid { grid-template-columns:1fr !important; }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <?php include __DIR__ . '/partials/sidebar.php'; ?>

        <main class="main-content">
            <?php include __DIR__ . '/partials/topbar.php'; ?>

            <div class="dashboard-content">
                <div class="page-header">
                    <div>
                        <h1 class="page-title">Banner Management</h1>
                        <p class="page-subtitle">Manage homepage slider banners</p>
                    </div>
                </div>

                <?php if ($message): ?>
                <div style="padding:14px 20px; border-radius:10px; margin-bottom:20px; font-size:13px; background:#ecfdf5; color:#065f46; border:1px solid #a7f3d0;">
                    <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>

                <!-- Upload Form -->
                <div style="background:#fff; border:1px solid #FFE7D9; border-radius:14px; padding:28px; margin-bottom:24px; box-shadow:0 4px 16px rgba(241,89,42,0.06);">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:16px;">
                        <h3 style="font-size:16px; font-weight:700; color:#1E1510; margin:0;">
                            <i class="fas fa-plus-circle" style="color:#F1592A; margin-right:6px;"></i> Add New Homepage Banner / Video
                        </h3>
                        <span style="font-size:11.5px; color:#888;">Supports Images &amp; Autoplay Videos</span>
                    </div>

                    <form method="POST" enctype="multipart/form-data" id="bannerForm">
                        <input type="hidden" name="action" value="upload">
                        
                        <!-- Media Type Selection -->
                        <div style="display:flex; gap:18px; margin-bottom:18px; padding-bottom:14px; border-bottom:1px solid #FAF0E4;">
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1E1510;">
                                <input type="radio" name="media_type" value="image" checked onchange="toggleMediaType('image')" style="accent-color:#F1592A;">
                                <i class="fas fa-image" style="color:#F1592A;"></i> Image Banner
                            </label>
                            <label style="display:flex; align-items:center; gap:8px; cursor:pointer; font-size:13px; font-weight:600; color:#1E1510;">
                                <input type="radio" name="media_type" value="video" onchange="toggleMediaType('video')" style="accent-color:#F1592A;">
                                <i class="fas fa-video" style="color:#F1592A;"></i> Autoplay Video Banner
                            </label>
                        </div>

                        <!-- Image Banner Input Block -->
                        <div id="imageBlock" style="margin-bottom:16px;">
                            <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;">
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">
                                        English / Default Banner Image * (Max 8MB)
                                    </label>
                                    <input type="file" name="banner_image" id="bannerImageInput" accept="image/*" style="width:100%; padding:10px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fafafa;">
                                </div>
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">
                                        Sinhala Banner Image (සිංහල — Optional)
                                    </label>
                                    <input type="file" name="banner_image_si" accept="image/*" style="width:100%; padding:10px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fafafa;">
                                </div>
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">
                                        Tamil Banner Image (தமிழ் — Optional)
                                    </label>
                                    <input type="file" name="banner_image_ta" accept="image/*" style="width:100%; padding:10px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fafafa;">
                                </div>
                            </div>
                        </div>

                        <!-- Video Banner Input Block -->
                        <div id="videoBlock" style="display:none; margin-bottom:16px; background:#FFFBF5; padding:16px; border-radius:12px; border:1px solid #FFE7D9;">
                            <div class="banner-video-grid">
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:6px;">
                                        <i class="fas fa-file-video" style="color:#F1592A;"></i> Upload Video File (MP4/WEBM/MOV, Max 60MB)
                                    </label>
                                    <input type="file" name="banner_video" accept="video/mp4,video/webm,video/ogg,video/quicktime" style="width:100%; padding:9px; border:1.5px solid #e4e8f0; border-radius:10px; font-size:12px; background:#fff;">
                                    <small style="color:#888; font-size:11px; display:block; margin-top:4px;">Direct uploaded video will be hosted locally and looped automatically.</small>
                                </div>
                                <div>
                                    <label style="display:block; font-size:12px; font-weight:600; color:#1E1510; margin-bottom:6px;">
                                        <i class="fas fa-link" style="color:#F1592A;"></i> OR Video URL (Direct MP4 / YouTube / Vimeo)
                                    </label>
                                    <input type="text" name="video_url" placeholder="https://example.com/promo-video.mp4 or YouTube link" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:12.5px; background:#fff;">
                                    <small style="color:#888; font-size:11px; display:block; margin-top:4px;">Paste a video link or direct CDN/MP4 URL.</small>
                                </div>
                            </div>
                            <div style="margin-top:12px;">
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:4px;">
                                    Video Fallback Poster / Cover Image (Optional)
                                </label>
                                <small style="color:#888; font-size:11px; display:block; margin-bottom:6px;">Displays on slow connections or before autoplay triggers.</small>
                            </div>
                        </div>

                        <!-- Common Metadata Inputs -->
                        <div class="banner-inputs-grid" style="margin-bottom:12px;">
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Banner Title (English)</label>
                                <input type="text" name="title" placeholder="e.g. AnyCart Mega Deals - Up to 50% Off" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Subtitle (English)</label>
                                <input type="text" name="subtitle" placeholder="e.g. Delivery within 10 KM around Deniyaya" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                        </div>
                        <div class="banner-inputs-grid" style="margin-bottom:12px;">
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Banner Title (සිංහල)</label>
                                <input type="text" name="title_si" placeholder="සිංහල ශීර්ෂය" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Subtitle (සිංහල)</label>
                                <input type="text" name="subtitle_si" placeholder="සිංහල උප ශීර්ෂය" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                        </div>
                        <div class="banner-inputs-grid" style="margin-bottom:12px;">
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Banner Title (தமிழ்)</label>
                                <input type="text" name="title_ta" placeholder="தமிழ் தலைப்பு" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Subtitle (தமிழ்)</label>
                                <input type="text" name="subtitle_ta" placeholder="தமிழ் துணைத் தலைப்பு" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                        </div>
                        <div class="banner-inputs-grid">
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">CTA Button Text</label>
                                <input type="text" name="button_text" value="Explore Now" placeholder="e.g. Explore Now, Shop Collection" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Link URL (optional)</label>
                                <input type="text" name="link" placeholder="e.g. shop.php?category=deals" style="width:100%; padding:10px 14px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <div>
                                <label style="display:block; font-size:12px; font-weight:600; color:#333; margin-bottom:6px;">Sort Order</label>
                                <input type="number" name="sort_order" value="0" min="0" style="width:100%; padding:10px 10px; border:1.5px solid #e4e8f0; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px;">
                            </div>
                            <button type="submit" style="padding:11px 18px; background:linear-gradient(135deg,#F1592A,#8C5B09); color:#fff; border:none; border-radius:10px; font-family:'Poppins',sans-serif; font-size:13px; font-weight:700; cursor:pointer; height:42px; display:inline-flex; align-items:center; justify-content:center; gap:6px; box-shadow:0 4px 12px rgba(241,89,42,0.25);">
                                <i class="fas fa-save"></i> Save Banner
                            </button>
                        </div>
                    </form>
                </div>

                <script>
                function toggleMediaType(type) {
                    var imgBlock = document.getElementById('imageBlock');
                    var vidBlock = document.getElementById('videoBlock');
                    var imgInput = document.getElementById('bannerImageInput');
                    if (type === 'video') {
                        imgBlock.style.display = 'none';
                        vidBlock.style.display = 'block';
                        if (imgInput) imgInput.removeAttribute('required');
                    } else {
                        imgBlock.style.display = 'block';
                        vidBlock.style.display = 'none';
                        if (imgInput) imgInput.setAttribute('required', 'required');
                    }
                }
                </script>

                <!-- Banners Grid -->
                <div class="banners-list-grid">
                    <?php foreach ($banners as $b): 
                        $isVid = ($b['media_type'] ?? '') === 'video' || !empty($b['video_url']);
                    ?>
                    <div style="background:#fff; border:1.5px solid #F1E2CE; border-radius:14px; overflow:hidden; box-shadow:0 6px 18px rgba(241,89,42,0.06); display:flex; flex-direction:column;">
                        <div style="position:relative; width:100%; height:160px; background:#1E1510; overflow:hidden;">
                            <?php if ($isVid): ?>
                                <div style="position:absolute; top:10px; left:10px; z-index:3; background:rgba(241,89,42,0.92); color:#fff; font-size:10px; font-weight:700; padding:4px 8px; border-radius:6px; display:inline-flex; align-items:center; gap:5px; text-transform:uppercase; letter-spacing:0.04em;">
                                    <i class="fas fa-video"></i> Video Banner
                                </div>
                                <?php if (!empty($b['video_url']) && (strpos($b['video_url'], '.mp4') !== false || strpos($b['video_url'], '.webm') !== false || strpos($b['video_url'], 'assets/uploads/videos') !== false)): ?>
                                    <video src="<?php echo htmlspecialchars((strpos($b['video_url'], 'http') === 0) ? $b['video_url'] : BASE_URL . ltrim($b['video_url'], '/')); ?>" muted loop playsinline autoplay style="width:100%; height:100%; object-fit:cover; pointer-events:none;"></video>
                                <?php else: ?>
                                    <img src="<?php echo htmlspecialchars(media_image_url($b['image'])); ?>" alt="" style="width:100%; height:100%; object-fit:cover; opacity:0.8;">
                                    <div style="position:absolute; inset:0; display:flex; align-items:center; justify-content:center; color:#fff; font-size:32px; background:rgba(0,0,0,0.3);">
                                        <i class="fas fa-play-circle"></i>
                                    </div>
                                <?php endif; ?>
                            <?php else: ?>
                                <img src="<?php echo htmlspecialchars(media_image_url($b['image'])); ?>" alt="" style="width:100%; height:100%; object-fit:cover;">
                                <div style="position:absolute; top:10px; left:10px; z-index:3; background:rgba(30,21,16,0.85); color:#F2E7D5; font-size:10px; font-weight:700; padding:4px 8px; border-radius:6px; display:inline-flex; align-items:center; gap:5px; text-transform:uppercase;">
                                    <i class="fas fa-image"></i> Image
                                </div>
                            <?php endif; ?>
                        </div>
                        <div style="padding:14px 16px; flex-grow:1; display:flex; flex-direction:column; justify-content:space-between;">
                            <div>
                                <strong style="font-size:13.5px; color:#1E1510; display:block; margin-bottom:4px;"><?php echo htmlspecialchars($b['title'] ?: 'Banner #' . $b['id']); ?></strong>
                                <?php if (!empty($b['subtitle'])): ?>
                                <p style="font-size:11.5px; color:#555; margin:0 0 6px; line-height:1.4; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden;">
                                    <?php echo htmlspecialchars($b['subtitle']); ?>
                                </p>
                                <?php endif; ?>
                                <?php if (!empty($b['video_url'])): ?>
                                <span style="font-size:11px; color:#777; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-bottom:4px;">
                                    <i class="fas fa-video" style="color:#F1592A;"></i> <?php echo htmlspecialchars($b['video_url']); ?>
                                </span>
                                <?php endif; ?>
                                <?php if (!empty($b['link'])): ?>
                                <span style="font-size:11px; color:#777; display:block; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; margin-bottom:6px;">
                                    <i class="fas fa-link" style="color:#F1592A;"></i> <?php echo htmlspecialchars($b['link']); ?> 
                                    <span style="color:#F1592A; font-weight:600;">(<?php echo htmlspecialchars($b['button_text'] ?: 'Explore Now'); ?>)</span>
                                </span>
                                <?php endif; ?>
                                <div style="display:flex; align-items:center; gap:6px; flex-wrap:wrap; margin-top:6px;">
                                    <span style="font-size:11px; color:<?php echo $b['status'] === 'active' ? '#16a34a' : '#ef4444'; ?>; font-weight:700; background:<?php echo $b['status'] === 'active' ? '#ecfdf5' : '#fef2f2'; ?>; padding:3px 8px; border-radius:6px;">
                                        <i class="fas fa-circle" style="font-size:7px; vertical-align:middle; margin-right:3px;"></i> <?php echo ucfirst($b['status']); ?>
                                    </span>
                                    <span style="font-size:11px; color:#888;">Order: <?php echo (int)($b['sort_order'] ?? 0); ?></span>
                                    <span style="font-size:10px; padding:2px 6px; border-radius:4px; background:#eff6ff; color:#1d4ed8; font-weight:700;">EN</span>
                                    <?php if (!empty($b['image_si']) || !empty($b['title_si'])): ?>
                                    <span style="font-size:10px; padding:2px 6px; border-radius:4px; background:#ecfdf5; color:#065f46; font-weight:700;">SI</span>
                                    <?php endif; ?>
                                    <?php if (!empty($b['image_ta']) || !empty($b['title_ta'])): ?>
                                    <span style="font-size:10px; padding:2px 6px; border-radius:4px; background:#fff7ed; color:#c2410c; font-weight:700;">TA</span>
                                    <?php endif; ?>
                                </div>
                                <details style="margin-top:10px;font-size:11.5px;">
                                    <summary style="cursor:pointer;color:#F1592A;font-weight:600;">Edit SI / TA Banner &amp; Text</summary>
                                    <form method="POST" enctype="multipart/form-data" style="margin-top:8px;display:grid;gap:6px;">
                                        <input type="hidden" name="action" value="update_translations">
                                        <input type="hidden" name="id" value="<?php echo (int)$b['id']; ?>">
                                        <input type="text" name="title_si" placeholder="Title (සිංහල)" value="<?php echo htmlspecialchars($b['title_si'] ?? ''); ?>" style="padding:6px 8px;border:1px solid #e4e8f0;border-radius:6px;font-size:11.5px;">
                                        <input type="text" name="subtitle_si" placeholder="Subtitle (සිංහල)" value="<?php echo htmlspecialchars($b['subtitle_si'] ?? ''); ?>" style="padding:6px 8px;border:1px solid #e4e8f0;border-radius:6px;font-size:11.5px;">
                                        <label style="font-size:10.5px;color:#666;">SI Image: <input type="file" name="banner_image_si" accept="image/*" style="font-size:11px;"></label>
                                        <input type="text" name="title_ta" placeholder="Title (தமிழ்)" value="<?php echo htmlspecialchars($b['title_ta'] ?? ''); ?>" style="padding:6px 8px;border:1px solid #e4e8f0;border-radius:6px;font-size:11.5px;">
                                        <input type="text" name="subtitle_ta" placeholder="Subtitle (தமிழ்)" value="<?php echo htmlspecialchars($b['subtitle_ta'] ?? ''); ?>" style="padding:6px 8px;border:1px solid #e4e8f0;border-radius:6px;font-size:11.5px;">
                                        <label style="font-size:10.5px;color:#666;">TA Image: <input type="file" name="banner_image_ta" accept="image/*" style="font-size:11px;"></label>
                                        <button type="submit" style="padding:6px 10px;background:#1E1510;color:#fff;border:0;border-radius:6px;font-size:11.5px;font-weight:600;cursor:pointer;">Save SI/TA</button>
                                    </form>
                                </details>
                            </div>
                            <div style="display:flex; justify-content:flex-end; gap:8px; margin-top:14px; padding-top:10px; border-top:1px solid #FAF0E4;">
                                <form method="POST" style="display:inline;">
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                                    <input type="hidden" name="status" value="<?php echo $b['status']; ?>">
                                    <button type="submit" style="padding:6px 12px; background:#FFF6F2; border:1px solid #EFE0CA; color:#8C5B09; border-radius:6px; cursor:pointer; font-size:11.5px; font-weight:600;" title="Toggle visibility">
                                        <i class="fas fa-<?php echo $b['status'] === 'active' ? 'eye-slash' : 'eye'; ?>"></i> <?php echo $b['status'] === 'active' ? 'Deactivate' : 'Activate'; ?>
                                    </button>
                                </form>
                                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this banner?')">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?php echo $b['id']; ?>">
                                    <button type="submit" style="padding:6px 10px; background:#fef2f2; color:#ef4444; border:1px solid #fecaca; border-radius:6px; cursor:pointer; font-size:11.5px;" title="Delete">
                                        <i class="fas fa-trash-alt"></i>
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                    <?php endforeach; ?>
                    <?php if (empty($banners)): ?>
                    <div style="padding:40px; text-align:center; color:#999; font-size:13px; grid-column:1/-1; background:#fff; border-radius:12px; border:1.5px dashed #FFE7D9;">
                        <i class="fas fa-images" style="font-size:36px; display:block; margin-bottom:10px; color:#F1592A; opacity:0.5;"></i>
                        No banners or videos added yet. Upload your first image or video banner above!
                    </div>
                    <?php endif; ?>
                </div>

                <?php include __DIR__ . '/partials/admin-footer.php'; ?>
            </div>
        </main>
    </div>
</body>
</html>
