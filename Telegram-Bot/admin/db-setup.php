<?php
/**
 * @File Name: TG DB Setup - Bot Tables & Tools
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Shows the bot database connection status, creates/fixes the tg_* tables, and provides tools to clear command logs and view logs.
 */
$pageTitle = 'Bot DB Setup';
require_once __DIR__ . '/includes/auth.php';
tg_require_login();
require_once dirname(__DIR__) . '/includes/telegram.php';
$tgPdo = tg_pdo();

// Handle table creation / log clearing before any HTML output
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tg_verify_csrf()) {
        tg_flash('error', 'Session expired. Please try again.');
        header('Location: db-setup.php');
        exit;
    }
    $action = $_POST['action'] ?? '';

    if ($action === 'create_tables' && $tgPdo) {
        tg_ensure_schema($tgPdo);
        tg_flash('success', 'All bot tables created / verified successfully.');
        header('Location: db-setup.php');
        exit;
    }

    if ($action === 'clear_logs' && $tgPdo) {
        try {
            $tgPdo->exec('TRUNCATE TABLE tg_commands');
            tg_flash('success', 'Command logs cleared.');
        } catch (PDOException $e) {
            tg_flash('error', 'Could not clear command logs: ' . $e->getMessage());
        }
        header('Location: db-setup.php');
        exit;
    }

    if ($action === 'register_menu') {
        // Register slash commands + input-bar hamburger menu button (command list)
        $res = tg_setup_bot_menu(TG_BOT_TOKEN);
        if (!empty($res['ok'])) {
            // Mark as freshly registered so the bot doesn't re-send on the next update
            @touch(TG_CACHE_DIR . 'commands_registered.flag');
            tg_flash('success', 'Bot command menu registered — /start, /fb, /insta, /help, /about, /donate, /cancel. Re-open the bot chat (or restart Telegram) to see the new menu.');
        } else {
            tg_flash('error', 'Could not register the command menu: ' . ($res['description'] ?? 'unknown error'));
        }
        header('Location: db-setup.php');
        exit;
    }
}

// Table row counts
$tableInfo  = [];
$tableNames = ['tg_users', 'tg_pasted_links', 'tg_downloads', 'tg_commands'];
foreach ($tableNames as $t) {
    if (!$tgPdo) {
        $tableInfo[$t] = ['rows' => 0, 'exists' => false];
        continue;
    }
    try {
        $chk = $tgPdo->prepare('SHOW TABLES LIKE ?');
        $chk->execute([$t]);
        $exists = (bool)$chk->fetch();
        $rows   = $exists ? (int)$tgPdo->query("SELECT COUNT(*) FROM `{$t}`")->fetchColumn() : 0;
        $tableInfo[$t] = ['rows' => $rows, 'exists' => $exists];
    } catch (PDOException $e) {
        $tableInfo[$t] = ['rows' => 0, 'exists' => false];
    }
}

require_once __DIR__ . '/includes/header.php';
?>
<div class="mb-8">
    <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-database mr-2 text-blue-600"></i>Bot DB Setup &amp; Tools</h1>
    <p class="text-gray-500 mt-1">Bot database connection, tables and maintenance tools.</p>
</div>

<!-- Connection Status -->
<div class="admin-card p-6 mb-6">
    <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-plug mr-2 text-green-600"></i>Connection Status</h2>
    <?php if ($tgPdo): ?>
        <div class="admin-alert admin-alert-success">
            ✅ Connected to <strong><?php echo tg_e(TG_DB_NAME); ?></strong> on <strong><?php echo tg_e(TG_DB_HOST); ?></strong> as <strong><?php echo tg_e(TG_DB_USER); ?></strong>
        </div>
    <?php else: ?>
        <div class="admin-alert admin-alert-error">
            ❌ Cannot connect. Check TG_DB_HOST, TG_DB_NAME, TG_DB_USER, TG_DB_PASS in <code>tg/includes/config.php</code>.
        </div>
    <?php endif; ?>

    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>Setting</th><th>Value</th></tr></thead>
            <tbody>
                <tr><td>Host</td><td><code><?php echo tg_e(TG_DB_HOST); ?></code></td></tr>
                <tr><td>Database</td><td><code><?php echo tg_e(TG_DB_NAME); ?></code></td></tr>
                <tr><td>User</td><td><code><?php echo tg_e(TG_DB_USER); ?></code></td></tr>
                <tr><td>Charset</td><td><code>utf8mb4</code></td></tr>
            </tbody>
        </table>
    </div>
</div>

<!-- Tables -->
<div class="admin-card p-6 mb-6">
    <div class="flex items-center justify-between mb-4">
        <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-table mr-2 text-purple-600"></i>Bot Tables</h2>
        <?php if ($tgPdo): ?>
        <form method="POST" class="inline">
            <?php echo tg_csrf_field(); ?>
            <input type="hidden" name="action" value="create_tables">
            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm"><i class="fa-solid fa-screwdriver-wrench"></i>Create / Fix Tables</button>
        </form>
        <?php endif; ?>
    </div>
    <div class="overflow-x-auto">
        <table class="admin-table">
            <thead><tr><th>Table</th><th>Status</th><th>Rows</th></tr></thead>
            <tbody>
            <?php foreach ($tableInfo as $tbl => $info): ?>
                <tr>
                    <td><code><?php echo tg_e($tbl); ?></code></td>
                    <td>
                        <?php if ($info['exists']): ?>
                            <span class="admin-badge bg-green-100 text-green-700">EXISTS</span>
                        <?php else: ?>
                            <span class="admin-badge bg-red-100 text-red-700">MISSING</span>
                        <?php endif; ?>
                    </td>
                    <td><?php echo $info['exists'] ? number_format($info['rows']) : '—'; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Tools -->
<?php if ($tgPdo): ?>
<div class="admin-card p-6">
    <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-toolbox mr-2 text-orange-500"></i>Tools</h2>
    <div class="flex flex-wrap gap-3">
        <form method="POST" onsubmit="return confirm('Register the command menu for the bot?');">
            <?php echo tg_csrf_field(); ?>
            <input type="hidden" name="action" value="register_menu">
            <button type="submit" class="admin-btn admin-btn-primary admin-btn-sm"><i class="fa-solid fa-bars-staggered"></i>Register Command Menu</button>
        </form>
        <form method="POST" onsubmit="return confirm('Clear command logs?');">
            <?php echo tg_csrf_field(); ?>
            <input type="hidden" name="action" value="clear_logs">
            <button type="submit" class="admin-btn admin-btn-danger admin-btn-sm"><i class="fa-solid fa-trash"></i>Clear Command Logs</button>
        </form>
        <a href="bot-logs.php" class="admin-btn admin-btn-soft admin-btn-sm"><i class="fa-solid fa-list-check"></i>View Updates Log</a>
        <a href="bot-logs.php?tab=errors" class="admin-btn admin-btn-soft admin-btn-sm"><i class="fa-solid fa-triangle-exclamation"></i>View Errors Log</a>
    </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
