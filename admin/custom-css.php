<?php
/**
 * @File Name: Custom CSS - CSS Editor
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Lets the admin add custom CSS that is injected into the homepage after the default styles.
 */
$pageTitle = 'Custom CSS';
require_once __DIR__ . '/includes/bootstrap.php';
$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        admin_flash('error', 'Session expired. Please try again.');
        header('Location: custom-css.php');
        exit;
    }
    $css = (string)($_POST['custom_css'] ?? '');
    // নিরাপত্তা: closing </style> ট্যাগ ঢুকতে না দেয়া
    $css = str_ireplace('</style', '</ style', $css);
    if (strlen($css) > 500000) {
        admin_flash('error', 'CSS is too large (max 500KB).');
    } else {
        save_setting($db, 'system_settings', 'custom_css', $css);
        admin_flash('success', 'Custom CSS updated successfully!');
    }
    header('Location: custom-css.php');
    exit;
}

$system = load_settings($db, 'system_settings');

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-paint-brush mr-2 text-purple-600"></i>Custom CSS</h1>
    <p class="text-gray-500 mt-1">Add custom CSS — it loads on the homepage after all default styles.</p>
</div>

<form method="POST" action="" class="space-y-6">
    <?php echo csrf_field(); ?>

    <div class="admin-card p-6">
        <h3 class="text-xl font-bold text-gray-800 mb-4"><i class="fa-solid fa-code mr-2 text-blue-600"></i>Custom Styling</h3>
        <label for="custom_css" class="admin-label">CSS Code</label>
        <textarea id="custom_css" name="custom_css" rows="20" spellcheck="false"
                  class="admin-input font-mono text-sm"
                  placeholder="/* Add your custom CSS here */&#10;&#10;body { }"><?php echo e($system['custom_css'] ?? ''); ?></textarea>
        <p class="text-sm text-gray-500 mt-1">Useful CSS variables: <code>--primary</code>, <code>--purple</code>, <code>--text</code>, <code>--bg</code>.</p>

        <div class="mt-4 p-4 bg-blue-50 border border-blue-200 rounded-xl">
            <p class="text-sm text-blue-800">
                <i class="fa-solid fa-circle-info mr-2"></i>
                <strong>Tip:</strong> Your custom CSS is loaded after all other styles, so it can override existing styles. Test on a private window after saving.
            </p>
        </div>
    </div>

    <button type="submit" class="admin-btn admin-btn-primary w-full"><i class="fa-solid fa-floppy-disk"></i>Save Custom CSS</button>
</form>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
