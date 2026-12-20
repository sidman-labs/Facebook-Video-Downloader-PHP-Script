<?php
/**
 * @File Name: Ad Settings - Ads Manager
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Manages custom media ads (image/video/gif/YouTube/Facebook/Drive, upload or URL) and paid ad-network code placements (header, preview, native, FAQ, popup, social bar, popunder).
 */
$pageTitle = 'Ad Settings';
require_once __DIR__ . '/includes/bootstrap.php';
$db = getDB();
require_once __DIR__ . '/../includes/embeds.php';

$extraHead = '<style>
.admin-ad-preview .embed-frame{width:min(100%,24rem);aspect-ratio:16/9;overflow:hidden;background:#000;border-radius:.5rem}
.admin-ad-preview .embed-frame iframe{width:100%;height:100%;border:0}
</style>';

$paidAdPlacements = [
    'header_banner'  => 'Header Banner (728x90 desktop / 320x50 mobile)',
    'video_preview'  => 'Video Preview Banner (300x250)',
    'native_banner'  => 'Native Banner (responsive)',
    'faq_banner'     => 'FAQ Banner (468x60)',
    'popup'          => 'Popup Ad (300x250)',
    'social_bar'     => 'Social Bar (mobile / responsive)',
    'popunder'       => 'Popunder (site-wide)',
];

if (!verify_csrf() && $_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_flash('error', 'Session expired. Please try again.');
    header('Location: ad-settings.php');
    exit;
}

// ---------- POST action গুলো ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $msg = '';
    $type = 'success';

    if (isset($_POST['delete_ad'])) {
        $db->execute('DELETE FROM custom_ads WHERE id = ?', [(int)($_POST['ad_id'] ?? 0)]);
        $msg = 'Ad deleted successfully!';
    } elseif (isset($_POST['toggle_ad'])) {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $isEnabled = ($_POST['is_enabled'] ?? '0') === '1' ? 1 : 0;
        $db->execute('UPDATE custom_ads SET is_enabled = ? WHERE id = ?', [$isEnabled, $adId]);
        $msg = 'Ad status updated successfully!';
    } elseif (isset($_POST['toggle_video_autoplay'])) {
        $adId = (int)($_POST['ad_id'] ?? 0);
        $autoplay = ($_POST['autoplay'] ?? '0') === '1' ? 1 : 0;
        $videoAd = $db->fetch("SELECT id FROM custom_ads WHERE id = ? AND ad_type = 'video'", [$adId]);
        if ($videoAd && $db->execute('UPDATE custom_ads SET autoplay = ? WHERE id = ? AND ad_type = ?', [$autoplay, $adId, 'video'])) {
            $msg = 'Video autoplay setting updated successfully!';
        } else {
            $msg = 'Unable to update video autoplay. Make sure the selected ad is a video.';
            $type = 'error';
        }
    } elseif (isset($_POST['add_ad'])) {
        $adType = (string)($_POST['ad_type'] ?? 'image');
        if (!in_array($adType, ['image', 'video', 'gif', 'youtube', 'facebook', 'gdrive'], true)) {
            admin_flash('error', 'Invalid ad type.');
            header('Location: ad-settings.php');
            exit;
        }
        $contentUrl = trim((string)($_POST['content_url'] ?? ''));
        $autoplay = $adType === 'video' && isset($_POST['autoplay']) ? 1 : 0;

        if (isset($_FILES['ad_file']) && $_FILES['ad_file']['error'] !== UPLOAD_ERR_NO_FILE) {
            $file = $_FILES['ad_file'];
            $allowedImageTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
            $allowedVideoTypes = ['video/mp4', 'video/webm', 'video/ogg'];
            $allowedExtensions = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'mp4', 'webm', 'ogg'];
            $maxFileSize = 50 * 1024 * 1024;

            $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            $mime = $finfo ? finfo_file($finfo, $file['tmp_name']) : '';
            if ($finfo) finfo_close($finfo);

            if ($file['error'] !== UPLOAD_ERR_OK) {
                $msg = 'File upload failed. Please try again.';
                $type = 'error';
            } elseif (!in_array($ext, $allowedExtensions, true)) {
                $msg = 'Invalid file type. Only images (JPG, PNG, GIF, WebP) and videos (MP4, WebM, OGG) are allowed.';
                $type = 'error';
            } elseif ($file['size'] > $maxFileSize) {
                $msg = 'File size exceeds 50MB limit.';
                $type = 'error';
            } elseif (!in_array($mime, array_merge($allowedImageTypes, $allowedVideoTypes), true)) {
                $msg = 'Invalid file content. File rejected for security reasons.';
                $type = 'error';
            } else {
                $uploadDir = rtrim(UPLOAD_PATH, '/\\') . '/ads/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $safeFilename = 'ad_' . time() . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $safeFilename)) {
                    $contentUrl = app_url('uploads/ads/' . $safeFilename);
                } else {
                    $msg = 'Failed to upload file.';
                    $type = 'error';
                }
            }
        }

        if ($msg === '') {
            if ($contentUrl === '') {
                $msg = 'Please provide content URL or upload a file.';
                $type = 'error';
            } elseif ($db->execute(
                'INSERT INTO custom_ads (ad_type, content_url, is_enabled, autoplay) VALUES (?, ?, 1, ?)',
                [$adType, $contentUrl, $autoplay]
            )) {
                $msg = 'Ad added successfully!';
            } else {
                $msg = 'Unable to save the ad.';
                $type = 'error';
            }
        }
    } elseif (isset($_POST['delete_paid_ad'])) {
        $adId = (int)($_POST['paid_ad_id'] ?? 0);
        if ($adId > 0 && $db->execute('DELETE FROM paid_ads WHERE id = ?', [$adId])) {
            $msg = 'Paid ad deleted successfully!';
        } else {
            $msg = 'Unable to delete the paid ad.';
            $type = 'error';
        }
    } elseif (isset($_POST['toggle_paid_ad'])) {
        $adId = (int)($_POST['paid_ad_id'] ?? 0);
        $isEnabled = ($_POST['is_enabled'] ?? '0') === '1' ? 1 : 0;
        if ($adId > 0 && $db->execute('UPDATE paid_ads SET is_enabled = ? WHERE id = ?', [$isEnabled, $adId])) {
            $msg = 'Paid ad status updated successfully!';
        } else {
            $msg = 'Unable to update the paid ad status.';
            $type = 'error';
        }
    } elseif (isset($_POST['add_paid_ad'])) {
        $adName    = trim((string)($_POST['ad_name'] ?? ''));
        $bannerSize = trim((string)($_POST['banner_size'] ?? ''));
        $placement = trim((string)($_POST['placement'] ?? ''));
        $adCode    = trim((string)($_POST['ad_code'] ?? ''));

        if ($adName === '' || $bannerSize === '' || $placement === '' || $adCode === '') {
            $msg = 'Ad name, banner size, placement, and JavaScript code are required.';
            $type = 'error';
        } elseif (!array_key_exists($placement, $paidAdPlacements)) {
            $msg = 'Please choose a valid paid ad placement.';
            $type = 'error';
        } elseif (strlen($adCode) > 1000000) {
            $msg = 'The ad code is too large. Please keep it below 1 MB.';
            $type = 'error';
        } elseif ($db->execute(
            'INSERT INTO paid_ads (ad_name, banner_size, placement, ad_code, is_enabled) VALUES (?, ?, ?, ?, 1)',
            [$adName, $bannerSize, $placement, $adCode]
        )) {
            $msg = 'Paid ad added successfully!';
        } else {
            $msg = 'Unable to save the paid ad. Make sure the paid_ads table exists.';
            $type = 'error';
        }
    }

    if ($msg !== '') {
        $actionDone = true;
    } else {
        $actionDone = false;
    }
    admin_flash($actionDone ? $type : 'error', $actionDone ? $msg : 'Unknown action.');
    header('Location: ad-settings.php');
    exit;
}

// ---------- ডাটা লোড ----------
$ads = [];
$paidAds = [];
if ($db->isConnected()) {
    $hasAutoplay = $db->fetch("SHOW COLUMNS FROM custom_ads LIKE 'autoplay'");
    if (!$hasAutoplay) {
        $db->execute("ALTER TABLE custom_ads ADD COLUMN autoplay TINYINT(1) NOT NULL DEFAULT 0 AFTER content_url");
    }
    $ads = $db->fetchAll('SELECT * FROM custom_ads ORDER BY created_at DESC');
    $paidAds = $db->fetchAll('SELECT * FROM paid_ads ORDER BY created_at DESC');
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-ad mr-2 text-blue-600"></i>Ad Settings</h1>
    <p class="text-gray-500 mt-1">Manage custom media ads and paid ad-network code placements.</p>
</div>

<div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
    <!-- Add Custom Ad -->
    <div class="admin-card p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4"><i class="fa-solid fa-plus-circle mr-2 text-blue-600"></i>Add New Ad</h2>
        <form method="POST" enctype="multipart/form-data" class="space-y-4">
            <?php echo csrf_field(); ?>
            <div>
                <label class="admin-label" for="ad_type">Ad Type</label>
                <select name="ad_type" id="ad_type" required class="admin-input" onchange="toggleUploadOption()">
                    <option value="image">Image</option>
                    <option value="video">Video (MP4)</option>
                    <option value="gif">GIF</option>
                    <option value="youtube">YouTube Embed</option>
                    <option value="facebook">Facebook Embed</option>
                    <option value="gdrive">Google Drive Embed</option>
                </select>
            </div>

            <div id="video_autoplay_section" class="hidden rounded-xl border border-blue-200 bg-blue-50 p-4">
                <label class="flex cursor-pointer items-start gap-3 text-gray-800">
                    <input type="checkbox" name="autoplay" value="1" class="mt-1 h-4 w-4 rounded border-gray-300 text-blue-600">
                    <span>
                        <span class="block font-semibold">Autoplay video ad</span>
                        <span class="mt-1 block text-sm text-gray-600">Autoplay is muted so browsers are more likely to allow it.</span>
                    </span>
                </label>
            </div>

            <div id="file_upload_section">
                <label class="admin-label" for="ad_file"><i class="fa-solid fa-upload mr-2"></i>Upload File (Optional)</label>
                <input type="file" name="ad_file" id="ad_file" accept="image/*,video/*" class="admin-input bg-white">
                <p class="text-sm text-gray-500 mt-1">Upload images (JPG, PNG, GIF) or videos (MP4, WebM) — max 50MB.</p>
            </div>

            <div class="text-center text-gray-500 font-semibold">- OR -</div>

            <div>
                <label class="admin-label" for="content_url">Content URL / Embed Code</label>
                <textarea name="content_url" id="content_url" rows="4" class="admin-input"
                          placeholder="Paste a media URL, a provider URL, or an iframe/embed snippet"></textarea>
                <p class="text-sm text-gray-500 mt-1">
                    Image/Video/GIF: direct URL.<br>
                    YouTube: watch, youtu.be, Shorts, embed URL, or iframe code.<br>
                    Facebook: public video URL or iframe code.<br>
                    Google Drive: share URL (<code>/file/d/</code> or <code>?id=</code>) or iframe code.
                </p>
            </div>

            <button type="submit" name="add_ad" class="admin-btn admin-btn-primary w-full"><i class="fa-solid fa-plus"></i>Add Ad</button>
        </form>

        <div class="mt-6 p-4 bg-blue-50 rounded-xl border border-blue-200">
            <h3 class="font-semibold text-blue-900 mb-2"><i class="fa-solid fa-lightbulb mr-2"></i>Quick Guide</h3>
            <ul class="text-sm text-blue-800 space-y-1 list-disc pl-5">
                <li><strong>Image/GIF/Video:</strong> upload a file OR paste a direct media URL</li>
                <li><strong>YouTube:</strong> paste any YouTube URL or iframe code</li>
                <li><strong>Facebook:</strong> paste a public video URL or embed code</li>
                <li><strong>Google Drive:</strong> share as "Anyone with the link", then paste the URL</li>
            </ul>
        </div>
    </div>

    <!-- Active Ads list -->
    <div class="admin-card p-6">
        <h2 class="text-xl font-bold text-gray-800 mb-4"><i class="fa-solid fa-list mr-2 text-purple-600"></i>Custom Ads</h2>
        <?php if (empty($ads)): ?>
            <div class="text-center py-12 text-gray-400">
                <i class="fa-solid fa-ad text-6xl mb-4"></i>
                <p>No ads created yet</p>
            </div>
        <?php else: ?>
            <div class="space-y-4">
                <?php foreach ($ads as $ad): ?>
                <div class="border border-gray-200 rounded-xl p-4">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="admin-badge bg-indigo-100 text-indigo-700"><i class="fa-solid fa-tag mr-1"></i><?php echo e(strtoupper($ad['ad_type'])); ?></span>
                        <span class="admin-badge <?php echo $ad['is_enabled'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'; ?>">
                            <?php echo $ad['is_enabled'] ? 'Active' : 'Disabled'; ?>
                        </span>
                        <?php if ($ad['ad_type'] === 'video'): ?>
                        <span class="admin-badge <?php echo !empty($ad['autoplay']) ? 'bg-blue-100 text-blue-700' : 'bg-gray-100 text-gray-600'; ?>">
                            Autoplay <?php echo !empty($ad['autoplay']) ? 'On' : 'Off'; ?>
                        </span>
                        <?php endif; ?>
                    </div>

                    <?php if ($ad['ad_type'] === 'image' || $ad['ad_type'] === 'gif'): ?>
                        <img src="<?php echo e($ad['content_url']); ?>" alt="Ad preview" loading="lazy" class="mb-3 w-full max-w-sm max-h-56 rounded-lg bg-gray-100 object-contain">
                    <?php elseif ($ad['ad_type'] === 'video'): ?>
                        <video controls preload="metadata" playsinline class="mb-3 w-full max-w-sm max-h-56 rounded-lg bg-black object-contain">
                            <source src="<?php echo e($ad['content_url']); ?>">
                        </video>
                    <?php elseif (in_array($ad['ad_type'], ['youtube', 'facebook', 'gdrive'], true)): ?>
                        <div class="admin-ad-preview mb-3 max-w-sm"><?php echo xvd_render_embed($ad['ad_type'], $ad['content_url']); ?></div>
                    <?php endif; ?>

                    <p class="text-sm text-gray-600 break-all"><?php echo e(mb_substr($ad['content_url'], 0, 120)) . (mb_strlen($ad['content_url']) > 120 ? '...' : ''); ?></p>
                    <p class="text-xs text-gray-400 mt-1">Created: <?php echo e(date('M d, Y H:i', strtotime($ad['created_at']))); ?></p>

                    <div class="flex flex-wrap gap-2 mt-3">
                        <form method="POST" class="flex-1 min-w-[120px]">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="ad_id" value="<?php echo (int)$ad['id']; ?>">
                            <input type="hidden" name="is_enabled" value="<?php echo $ad['is_enabled'] ? '0' : '1'; ?>">
                            <button type="submit" name="toggle_ad" class="admin-btn admin-btn-sm w-full <?php echo $ad['is_enabled'] ? 'admin-btn-warn' : 'admin-btn-ok'; ?>">
                                <i class="fa-solid <?php echo $ad['is_enabled'] ? 'fa-pause' : 'fa-play'; ?>"></i><?php echo $ad['is_enabled'] ? 'Disable' : 'Enable'; ?>
                            </button>
                        </form>
                        <?php if ($ad['ad_type'] === 'video'): ?>
                        <form method="POST" class="flex-1 min-w-[120px]">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="ad_id" value="<?php echo (int)$ad['id']; ?>">
                            <input type="hidden" name="autoplay" value="<?php echo !empty($ad['autoplay']) ? '0' : '1'; ?>">
                            <button type="submit" name="toggle_video_autoplay" class="admin-btn admin-btn-sm w-full admin-btn-soft">
                                <i class="fa-solid fa-volume-xmark"></i>Autoplay <?php echo !empty($ad['autoplay']) ? 'On' : 'Off'; ?>
                            </button>
                        </form>
                        <?php endif; ?>
                        <form method="POST" onsubmit="return confirm('Are you sure you want to delete this ad?');">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="ad_id" value="<?php echo (int)$ad['id']; ?>">
                            <button type="submit" name="delete_ad" class="admin-btn admin-btn-sm admin-btn-danger"><i class="fa-solid fa-trash"></i>Delete</button>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Paid Ads -->
<div class="admin-card p-6 mt-8">
    <h2 class="text-2xl font-bold text-gray-800 mb-2"><i class="fa-solid fa-money-check-dollar mr-2 text-green-600"></i>Paid Ads Setup</h2>
    <p class="text-gray-500 mb-6">Add JavaScript ad-network code and choose where the paid ad should appear on the homepage.</p>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="border border-green-200 bg-green-50 rounded-xl p-5">
            <h3 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-plus-circle mr-2 text-green-600"></i>Add Paid Ad</h3>
            <form method="POST" class="space-y-4">
                <?php echo csrf_field(); ?>
                <div>
                    <label for="ad_name" class="admin-label">Ad Name</label>
                    <input type="text" id="ad_name" name="ad_name" required maxlength="150" placeholder="e.g. Header Premium Banner" class="admin-input">
                </div>
                <div>
                    <label for="banner_size" class="admin-label">Banner Size</label>
                    <input type="text" id="banner_size" name="banner_size" required maxlength="100" placeholder="e.g. 728x90 desktop / 320x50 mobile" class="admin-input">
                </div>
                <div>
                    <label for="placement" class="admin-label">Ad Placement</label>
                    <select id="placement" name="placement" required class="admin-input">
                        <?php foreach ($paidAdPlacements as $key => $label): ?>
                            <option value="<?php echo e($key); ?>"><?php echo e($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="ad_code" class="admin-label">JavaScript Ad Code</label>
                    <textarea id="ad_code" name="ad_code" required rows="8" class="admin-input font-mono text-sm"
                              placeholder='<script async src="https://ad-network.example/ad.js"></script>'></textarea>
                    <p class="text-xs text-gray-500 mt-1">Paste the complete JavaScript/HTML snippet from your ad provider. Only add code from a trusted provider.</p>
                </div>
                <button type="submit" name="add_paid_ad" class="admin-btn admin-btn-ok w-full"><i class="fa-solid fa-plus"></i>Add Paid Ad</button>
            </form>
        </div>

        <div>
            <h3 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-list mr-2 text-blue-600"></i>Paid Ads</h3>
            <?php if (empty($paidAds)): ?>
                <div class="text-center py-12 text-gray-400 border border-dashed border-gray-300 rounded-xl">
                    <i class="fa-solid fa-money-check-dollar text-5xl mb-4"></i>
                    <p>No paid ads created yet</p>
                </div>
            <?php else: ?>
                <div class="space-y-4 max-h-screen overflow-y-auto pr-1">
                    <?php foreach ($paidAds as $pa): ?>
                    <div class="border border-gray-200 rounded-xl p-4">
                        <h4 class="font-bold text-gray-800 break-words"><?php echo e($pa['ad_name']); ?></h4>
                        <div class="flex flex-wrap gap-2 mt-2">
                            <span class="admin-badge bg-blue-100 text-blue-800"><?php echo e($pa['banner_size']); ?></span>
                            <span class="admin-badge bg-purple-100 text-purple-800"><?php echo e($paidAdPlacements[$pa['placement']] ?? $pa['placement']); ?></span>
                            <span class="admin-badge <?php echo $pa['is_enabled'] ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-600'; ?>"><?php echo $pa['is_enabled'] ? 'Active' : 'Disabled'; ?></span>
                        </div>
                        <pre class="mt-3 p-3 bg-gray-900 text-gray-200 rounded-lg text-xs whitespace-pre-wrap break-words max-h-32 overflow-y-auto"><?php echo e(mb_substr($pa['ad_code'], 0, 1000)) . (mb_strlen($pa['ad_code']) > 1000 ? '...' : ''); ?></pre>
                        <p class="text-xs text-gray-400 mt-2">Created: <?php echo e(date('M d, Y H:i', strtotime($pa['created_at']))); ?></p>
                        <div class="flex flex-wrap gap-2 mt-3">
                            <form method="POST" class="flex-1">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="paid_ad_id" value="<?php echo (int)$pa['id']; ?>">
                                <input type="hidden" name="is_enabled" value="<?php echo $pa['is_enabled'] ? '0' : '1'; ?>">
                                <button type="submit" name="toggle_paid_ad" class="admin-btn admin-btn-sm w-full <?php echo $pa['is_enabled'] ? 'admin-btn-warn' : 'admin-btn-ok'; ?>">
                                    <i class="fa-solid <?php echo $pa['is_enabled'] ? 'fa-pause' : 'fa-play'; ?>"></i><?php echo $pa['is_enabled'] ? 'Disable' : 'Enable'; ?>
                                </button>
                            </form>
                            <form method="POST" onsubmit="return confirm('Are you sure you want to delete this paid ad?');">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="paid_ad_id" value="<?php echo (int)$pa['id']; ?>">
                                <button type="submit" name="delete_paid_ad" class="admin-btn admin-btn-sm admin-btn-danger"><i class="fa-solid fa-trash"></i>Delete</button>
                            </form>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="mt-6 p-4 bg-yellow-50 border border-yellow-200 rounded-xl text-sm text-yellow-900">
        <i class="fa-solid fa-triangle-exclamation mr-2"></i>
        Paid ad code is rendered as provided when enabled. Only paste JavaScript from a trusted advertising provider.
    </div>
</div>

<div class="admin-card p-6 mt-6">
    <h2 class="text-xl font-bold text-gray-800 mb-4"><i class="fa-solid fa-eye mr-2 text-blue-600"></i>Ad Display Info</h2>
    <div class="bg-gray-50 p-4 rounded-xl space-y-2 text-sm text-gray-700">
        <p><i class="fa-solid fa-circle-check text-green-500 mr-2"></i>Active custom ads appear on the homepage above the "How to Use" section.</p>
        <p><i class="fa-solid fa-circle-info text-blue-500 mr-2"></i>Only enabled ads are shown to visitors.</p>
        <p><i class="fa-solid fa-money-check-dollar text-green-500 mr-2"></i>Paid ads render in the placement selected above (header, video preview, native banner, FAQ, popup, social bar, popunder).</p>
    </div>
</div>

<script>
function toggleUploadOption() {
    var adType = document.getElementById('ad_type').value;
    var fileUploadSection = document.getElementById('file_upload_section');
    var autoplaySection = document.getElementById('video_autoplay_section');
    if (adType === 'image' || adType === 'video' || adType === 'gif') {
        fileUploadSection.style.display = 'block';
    } else {
        fileUploadSection.style.display = 'none';
        document.getElementById('ad_file').value = '';
    }
    autoplaySection.style.display = adType === 'video' ? 'block' : 'none';
    if (adType !== 'video') {
        autoplaySection.querySelector('input[name="autoplay"]').checked = false;
    }
}
toggleUploadOption();
</script>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
