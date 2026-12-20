<?php
/**
 * @File Name: Site Settings - General Settings
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Manages site name, tagline, description, logo upload and lets the logged-in admin change their password.
 */
$pageTitle = 'Site Settings';
require_once __DIR__ . '/includes/bootstrap.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && verify_csrf()) {
    $action = $_POST['action'] ?? 'site';

    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $admin = $db->fetch('SELECT * FROM admin_users WHERE id = ?', [$_SESSION['admin_id'] ?? 0]);
        if (!$admin || !password_verify($current, $admin['password_hash'])) {
            admin_flash('error', 'Current password is incorrect.');
        } elseif (strlen($new) < 6) {
            admin_flash('error', 'New password must be at least 6 characters.');
        } elseif ($new !== $confirm) {
            admin_flash('error', 'New password and confirmation do not match.');
        } else {
            $db->execute('UPDATE admin_users SET password_hash = ? WHERE id = ?', [password_hash($new, PASSWORD_DEFAULT), $admin['id']]);
            admin_flash('success', 'Admin password changed successfully!');
        }
        header('Location: site-settings.php');
        exit;
    }

    $settings = [
        'site_name'        => trim((string)($_POST['site_name'] ?? 'FB2MATE')),
        'site_tagline'     => trim((string)($_POST['site_tagline'] ?? '')),
        'site_description' => trim((string)($_POST['site_description'] ?? '')),
    ];

    if (isset($_FILES['site_logo']) && $_FILES['site_logo']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = upload_image($_FILES['site_logo'], 'logos');
        if (!$up['ok']) {
            admin_flash('error', $up['error']);
            header('Location: site-settings.php');
            exit;
        }
        if ($up['url']) {
            $settings['site_logo'] = $up['url'];
        }
    }

    foreach ($settings as $key => $value) {
        save_setting($db, 'site_settings', $key, $value);
    }
    admin_flash('success', 'Site settings updated successfully!');
    header('Location: site-settings.php');
    exit;
}

$site = load_settings($db, 'site_settings');

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-cog mr-2 text-blue-600"></i>Site Settings</h1>
    <p class="text-gray-500 mt-1">Site name, tagline, description, branding and admin login password.</p>
</div>

<form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
    <?php echo csrf_field(); ?>
    <input type="hidden" name="action" value="site">

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-5"><i class="fa-solid fa-circle-info mr-2 text-blue-600"></i>Basic Information</h3>
        <div class="space-y-5">
            <div class="grid md:grid-cols-2 gap-5">
                <div>
                    <label for="site_name" class="admin-label">Site Name</label>
                    <input type="text" id="site_name" name="site_name" class="admin-input"
                           value="<?php echo e($site['site_name'] ?? 'FB2MATE'); ?>" placeholder="FB2MATE">
                </div>
                <div>
                    <label for="site_tagline" class="admin-label">Tagline</label>
                    <input type="text" id="site_tagline" name="site_tagline" class="admin-input"
                           value="<?php echo e($site['site_tagline'] ?? ''); ?>" placeholder="Facebook Video Downloader">
                </div>
            </div>
            <div>
                <label for="site_description" class="admin-label">Site Description</label>
                <textarea id="site_description" name="site_description" rows="3" class="admin-input"
                          placeholder="Free Facebook video downloader..."><?php echo e($site['site_description'] ?? ''); ?></textarea>
            </div>
        </div>
    </div>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-5"><i class="fa-solid fa-image mr-2 text-purple-600"></i>Branding</h3>
        <div>
            <label for="site_logo" class="admin-label">Site Logo</label>
            <?php if (!empty($site['site_logo'])): ?>
                <div class="mb-3"><img src="<?php echo e($site['site_logo']); ?>" alt="Current Logo" class="h-20 object-contain border rounded-lg p-1 bg-gray-50"></div>
            <?php endif; ?>
            <input type="file" id="site_logo" name="site_logo" accept="image/*" class="admin-input bg-white">
            <p class="text-sm text-gray-500 mt-1">Upload a logo image (PNG, JPG, SVG or WEBP). Favicon is managed in SEO settings if needed.</p>
        </div>
    </div>

    <button type="submit" class="admin-btn admin-btn-primary w-full"><i class="fa-solid fa-floppy-disk"></i>Save Settings</button>
</form>

<div class="admin-card p-6 mt-8">
    <h3 class="text-xl font-bold text-gray-800 mb-2"><i class="fa-solid fa-key mr-2 text-orange-500"></i>Change Admin Password</h3>
    <p class="text-gray-500 text-sm mb-5">Logged in as <strong><?php echo e($_SESSION['admin_username'] ?? 'admin'); ?></strong>. Change the default password regularly.</p>
    <form method="POST" action="" class="space-y-4">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="password">
        <div class="grid md:grid-cols-3 gap-4">
            <div>
                <label for="current_password" class="admin-label">Current Password</label>
                <input type="password" id="current_password" name="current_password" required class="admin-input" autocomplete="current-password">
            </div>
            <div>
                <label for="new_password" class="admin-label">New Password</label>
                <input type="password" id="new_password" name="new_password" required minlength="6" class="admin-input" autocomplete="new-password">
            </div>
            <div>
                <label for="confirm_password" class="admin-label">Confirm New Password</label>
                <input type="password" id="confirm_password" name="confirm_password" required minlength="6" class="admin-input" autocomplete="new-password">
            </div>
        </div>
        <button type="submit" class="admin-btn admin-btn-warn"><i class="fa-solid fa-key"></i>Update Password</button>
    </form>
</div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
