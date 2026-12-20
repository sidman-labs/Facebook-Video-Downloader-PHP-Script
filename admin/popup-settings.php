<?php
/**
 * @File Name: Popup Settings - Popup Manager
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Configures the homepage popup — enable/disable, type (message/image/both), title, message, image upload, button text and URL.
 */
$pageTitle = 'Popup Settings';
require_once __DIR__ . '/includes/bootstrap.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        admin_flash('error', 'Session expired. Please try again.');
        header('Location: popup-settings.php');
        exit;
    }

    $system = load_settings($db, 'system_settings');
    $popupEnabled    = isset($_POST['popup_enabled']) ? '1' : '0';
    $popupTitle      = trim((string)($_POST['popup_title'] ?? ''));
    $popupMessage    = trim((string)($_POST['popup_message'] ?? ''));
    $popupButtonText = trim((string)($_POST['popup_button_text'] ?? 'Close'));
    $popupButtonUrl  = trim((string)($_POST['popup_button_url'] ?? ''));
    $popupType       = (string)($_POST['popup_type'] ?? 'message');
    $popupImageUrl   = $system['popup_image_url'] ?? '';
    $error = '';

    if (!in_array($popupType, ['message', 'image', 'both'], true)) {
        $error = 'Invalid popup type.';
    }

    if ($error === '' && isset($_FILES['popup_image']) && $_FILES['popup_image']['error'] !== UPLOAD_ERR_NO_FILE) {
        $up = upload_image($_FILES['popup_image'], 'popups');
        if (!$up['ok']) {
            $error = $up['error'];
        } elseif ($up['url']) {
            $popupImageUrl = $up['url'];
        }
    }

    if ($error === '') {
        if (!$db->isConnected()) {
            $error = 'Database connection is unavailable. Popup settings were not saved.';
        } else {
            $settings = [
                'popup_enabled'     => $popupEnabled,
                'popup_title'       => $popupTitle,
                'popup_message'     => $popupMessage,
                'popup_button_text' => $popupButtonText !== '' ? $popupButtonText : 'Close',
                'popup_button_url'  => $popupButtonUrl,
                'popup_type'        => $popupType,
                'popup_image_url'   => $popupImageUrl,
                'popup_version'     => bin2hex(random_bytes(16)),
            ];
            foreach ($settings as $key => $value) {
                if (!save_setting($db, 'system_settings', $key, $value)) {
                    $error = 'Could not save popup settings.';
                    break;
                }
            }
            if ($error === '') {
                admin_flash('success', 'Popup settings updated successfully!');
                header('Location: popup-settings.php');
                exit;
            }
        }
    }
    if ($error !== '') {
        admin_flash('error', $error);
        header('Location: popup-settings.php');
        exit;
    }
}

$system = load_settings($db, 'system_settings');
$isEnabled = ($system['popup_enabled'] ?? '0') === '1';
$currentType = $system['popup_type'] ?? 'message';

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-window-restore mr-2 text-blue-600"></i>Popup Settings</h1>
    <p class="text-gray-500 mt-1">Show a promotional popup sheet on the homepage.</p>
</div>

<form method="POST" action="" enctype="multipart/form-data" class="space-y-6">
    <?php echo csrf_field(); ?>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4"><i class="fa-solid fa-toggle-on mr-2 text-green-600"></i>Popup Control</h3>

        <div class="mb-6">
            <label class="flex items-center cursor-pointer">
                <input type="checkbox" name="popup_enabled" <?php echo $isEnabled ? 'checked' : ''; ?>
                       class="h-5 w-5 rounded text-blue-600">
                <span class="ml-3 text-gray-700 font-semibold">Enable Popup</span>
            </label>
            <p class="text-sm text-gray-500 mt-2 ml-8">When enabled, the popup appears immediately on page load (no delay).</p>
        </div>

        <div>
            <label for="popup_type" class="admin-label">Popup Type</label>
            <select id="popup_type" name="popup_type" class="admin-input">
                <option value="message" <?php echo $currentType === 'message' ? 'selected' : ''; ?>>Message Only</option>
                <option value="image"   <?php echo $currentType === 'image' ? 'selected' : ''; ?>>Image Only</option>
                <option value="both"    <?php echo $currentType === 'both' ? 'selected' : ''; ?>>Message + Image</option>
            </select>
        </div>
    </div>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4"><i class="fa-solid fa-align-left mr-2 text-blue-600"></i>Popup Content</h3>

        <div class="grid md:grid-cols-2 gap-5">
            <div>
                <label for="popup_title" class="admin-label">Popup Title</label>
                <input type="text" id="popup_title" name="popup_title" class="admin-input"
                       value="<?php echo e($system['popup_title'] ?? ''); ?>" placeholder="Welcome to FB2MATE!">
            </div>
            <div>
                <label for="popup_button_text" class="admin-label">Button Text</label>
                <input type="text" id="popup_button_text" name="popup_button_text" class="admin-input"
                       value="<?php echo e($system['popup_button_text'] ?? 'Close'); ?>" placeholder="Close">
            </div>
        </div>

        <div class="mt-5">
            <label for="popup_message" class="admin-label">Popup Message</label>
            <textarea id="popup_message" name="popup_message" rows="4" class="admin-input" placeholder="Enter your popup message here..."><?php echo e($system['popup_message'] ?? ''); ?></textarea>
        </div>

        <div class="mt-5">
            <label for="popup_button_url" class="admin-label">Button URL (Optional)</label>
            <input type="url" id="popup_button_url" name="popup_button_url" class="admin-input"
                   value="<?php echo e($system['popup_button_url'] ?? ''); ?>" placeholder="https://example.com">
            <p class="text-sm text-gray-500 mt-1">Leave empty to just close the popup when clicked.</p>
        </div>

        <div class="mt-5">
            <label for="popup_image" class="admin-label">Popup Image</label>
            <?php if (!empty($system['popup_image_url'])): ?>
                <div class="mb-3"><img src="<?php echo e($system['popup_image_url']); ?>" alt="Current popup image" class="max-w-xs rounded-xl border"></div>
            <?php endif; ?>
            <input type="file" id="popup_image" name="popup_image" accept="image/*" class="admin-input bg-white">
            <p class="text-sm text-gray-500 mt-1">Upload an image for the popup (JPG, PNG, GIF, WEBP).</p>
        </div>
    </div>

    <button type="submit" class="admin-btn admin-btn-primary w-full"><i class="fa-solid fa-floppy-disk"></i>Save Popup Settings</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
