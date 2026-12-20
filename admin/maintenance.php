<?php
/**
 * @File Name: Maintenance - Maintenance Mode
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Toggles maintenance mode and sets the message shown to visitors while the site is under maintenance.
 */
$pageTitle = 'Maintenance Mode';
require_once __DIR__ . '/includes/bootstrap.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        admin_flash('error', 'Session expired. Please try again.');
        header('Location: maintenance.php');
        exit;
    }
    $mode = isset($_POST['maintenance_mode']) ? '1' : '0';
    $message = trim((string)($_POST['maintenance_message'] ?? ''));
    save_setting($db, 'system_settings', 'maintenance_mode', $mode);
    save_setting($db, 'system_settings', 'maintenance_message', $message);
    admin_flash('success', $mode === '1' ? 'Maintenance mode is now ON. Visitors will see the maintenance page.' : 'Maintenance mode is now OFF.');
    header('Location: maintenance.php');
    exit;
}

$system = load_settings($db, 'system_settings');
$isOn = ($system['maintenance_mode'] ?? '0') === '1';

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-screwdriver-wrench mr-2 text-blue-600"></i>Maintenance Mode</h1>
    <p class="text-gray-500 mt-1">Temporarily hide the public site from visitors while you work on it.</p>
</div>

<form method="POST" action="" class="space-y-6">
    <?php echo csrf_field(); ?>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-5"><i class="fa-solid fa-power-off mr-2 text-red-500"></i>Maintenance Settings</h3>

        <div class="mb-6 p-4 rounded-xl <?php echo $isOn ? 'bg-red-50 border border-red-200' : 'bg-green-50 border border-green-200'; ?>">
            <label class="flex items-center cursor-pointer">
                <input type="checkbox" name="maintenance_mode" <?php echo $isOn ? 'checked' : ''; ?> class="h-5 w-5 rounded text-blue-600">
                <span class="ml-3 text-gray-800 font-semibold">Enable Maintenance Mode</span>
            </label>
            <p class="text-sm text-gray-600 mt-2 ml-8">
                When enabled, visitors see the maintenance page. Admin panel remains accessible. Current status:
                <strong class="<?php echo $isOn ? 'text-red-600' : 'text-green-700'; ?>"><?php echo $isOn ? 'MAINTENANCE ON' : 'LIVE'; ?></strong>
            </p>
        </div>

        <div>
            <label for="maintenance_message" class="admin-label">Maintenance Message</label>
            <textarea id="maintenance_message" name="maintenance_message" rows="4" class="admin-input"
                      placeholder="We are currently performing scheduled maintenance. Please check back soon!"><?php echo e($system['maintenance_message'] ?? ''); ?></textarea>
            <p class="text-sm text-gray-500 mt-1">This message is displayed to visitors during maintenance.</p>
        </div>

        <div class="mt-4 p-4 bg-yellow-50 border border-yellow-200 rounded-xl">
            <p class="text-sm text-yellow-800">
                <i class="fa-solid fa-circle-info mr-2"></i>
                The maintenance page is shown to all visitors except logged-in administrators. You can still use the admin panel normally.
            </p>
        </div>
    </div>

    <button type="submit" class="admin-btn admin-btn-primary w-full"><i class="fa-solid fa-floppy-disk"></i>Save Settings</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
