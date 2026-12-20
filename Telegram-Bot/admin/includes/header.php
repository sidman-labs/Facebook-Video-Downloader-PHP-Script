<?php
/**
 * @File Name: TG Admin Header - Shared Layout
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Shared standalone layout for the Telegram Bot admin panel — Facebook-blue sidebar navigation, mobile slide-in drawer and flash messages.
 */
require_once __DIR__ . '/auth.php';

$pageTitle = $pageTitle ?? 'Telegram Bot';
$brandName = 'FB2MATE';
$currentAdminPage = basename($_SERVER['PHP_SELF']);

// Sidebar navigation for the Telegram Bot panel
$navItems = [
    ['dashboard.php',     'fa-chart-line',      'Dashboard'],
    ['users.php',         'fa-users',           'Bot Users'],
    ['pasted-links.php',  'fa-link',            'Pasted Links'],
    ['downloads.php',     'fa-download',        'Downloads'],
    ['commands.php',      'fa-terminal',        'Commands'],
    ['bot-logs.php',      'fa-list-check',      'Bot Logs'],
    ['broadcast.php',     'fa-bullhorn',        'Broadcast'],
    ['db-setup.php',      'fa-database',        'DB Setup'],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo tg_e($pageTitle); ?> - FB2MATE Bot Admin</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', system-ui, -apple-system, 'Segoe UI', sans-serif; }
        body.admin-with-sidebar { padding-left: 248px; }
        .admin-sidebar {
            position: fixed; inset: 0 auto 0 0; width: 248px; min-height: 100vh; z-index: 100;
            display: flex; flex-direction: column;
            background: linear-gradient(180deg, #1877F2 0%, #0D5FD1 55%, #0A47A1 100%);
            color: #fff; box-shadow: 4px 0 24px rgba(13, 95, 209, .28);
            overflow-y: auto;
        }
        .admin-sidebar-brand { min-height: 82px; display: flex; align-items: center; gap: 11px; padding: 18px 20px; border-bottom: 1px solid rgba(255,255,255,.2); }
        .admin-sidebar-brand-icon { width: 38px; height: 38px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border: 1px solid rgba(255,255,255,.35); border-radius: 10px; background: rgba(255,255,255,.18); font-size: 17px; color: #fff; }
        .admin-sidebar-brand-text { font-size: 14px; font-weight: 700; line-height: 1.25; }
        .admin-sidebar-brand-text small { display: block; margin-top: 3px; color: rgba(255,255,255,.7); font-size: 11px; font-weight: 400; }
        .admin-sidebar-nav { flex: 1; padding: 16px 10px; }
        .admin-sidebar-label { padding: 8px 10px 7px; color: rgba(255,255,255,.62); font-size: 10px; font-weight: 700; letter-spacing: 1.2px; text-transform: uppercase; }
        .admin-sidebar-link { display: flex; align-items: center; gap: 11px; min-height: 44px; margin: 2px 0; padding: 10px 12px; border-left: 3px solid transparent; border-radius: 7px; color: rgba(255,255,255,.82); font-size: 13.5px; font-weight: 500; text-decoration: none; transition: .18s ease; }
        .admin-sidebar-link i { width: 22px; text-align: center; font-size: 15px; }
        .admin-sidebar-link:hover { background: rgba(255,255,255,.15); color: #fff; }
        .admin-sidebar-link.active { border-left-color: #fff; background: rgba(255,255,255,.24); color: #fff; font-weight: 700; }
        .admin-sidebar-footer { padding: 14px 20px; border-top: 1px solid rgba(255,255,255,.2); color: rgba(255,255,255,.72); font-size: 12px; }
        .admin-sidebar-footer strong { color: #fff; }
        .admin-sidebar-footer a { display: inline-block; margin-top: 8px; color: #FFD6D6; font-weight: 700; text-decoration: none; }
        .admin-sidebar-footer a:hover { color: #fff; }
        .admin-sidebar-close { display: none; }
        .admin-card { background: #fff; border-radius: 14px; box-shadow: 0 4px 18px rgba(15,23,42,.06); border: 1px solid #eef1f7; }
        .admin-input { width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; background: #fff; outline: none; }
        .admin-input:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(96,165,250,.25); }
        .admin-label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .admin-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 11px 20px; border-radius: 10px; font-weight: 700; font-size: 14px; border: 0; cursor: pointer; text-decoration: none; transition: .18s ease; }
        .admin-btn-primary { background: linear-gradient(90deg, #1877F2, #0D5FD1); color: #fff; }
        .admin-btn-primary:hover { filter: brightness(1.08); }
        .admin-btn-soft { background: #eef2ff; color: #3730a3; }
        .admin-btn-danger { background: #fee2e2; color: #b91c1c; }
        .admin-btn-sm { padding: 8px 12px; font-size: 13px; }
        .admin-table { width: 100%; border-collapse: collapse; }
        .admin-table th { text-align: left; font-size: 11px; text-transform: uppercase; letter-spacing: .04em; color: #6b7280; padding: 12px 14px; background: #f9fafb; }
        .admin-table td { padding: 12px 14px; font-size: 13.5px; border-top: 1px solid #f1f5f9; vertical-align: top; }
        .admin-badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
        .admin-alert { padding: 14px 18px; border-radius: 12px; font-size: 14px; font-weight: 500; margin-bottom: 20px; }
        .admin-alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
        .admin-alert-error { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
        /* Mobile top bar + drawer */
        .admin-mobile-topbar { display: none; }
        .admin-sidebar-overlay { display: none; }
        @media (max-width: 768px) {
            body.admin-with-sidebar { padding-left: 0; padding-top: 54px; }
            .admin-mobile-topbar {
                display: flex; align-items: center; gap: 12px;
                position: fixed; top: 0; left: 0; right: 0; height: 54px; z-index: 900;
                padding: 0 14px; color: #fff;
                background: linear-gradient(90deg, #1877F2 0%, #0D5FD1 100%);
                box-shadow: 0 4px 16px rgba(13, 95, 209, .28);
            }
            .admin-mobile-menu-btn { width: 40px; height: 40px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border: 0; border-radius: 10px; background: rgba(255,255,255,.18); color: #fff; font-size: 17px; cursor: pointer; }
            .admin-mobile-title { font-size: 15px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
            .admin-sidebar {
                inset: 0 auto 0 0; width: 248px; max-width: 82vw; height: 100vh; min-height: 0;
                transform: translateX(-105%); transition: transform .25s ease; z-index: 1000;
                overflow-y: auto; overflow-x: hidden; box-shadow: 8px 0 32px rgba(0,0,0,.35);
            }
            .admin-sidebar.open { transform: translateX(0); }
            .admin-sidebar-close { display: flex; align-items: center; justify-content: center; margin-left: auto; width: 34px; height: 34px; flex-shrink: 0; border: 0; border-radius: 9px; background: rgba(255,255,255,.18); color: #fff; font-size: 15px; cursor: pointer; }
            .admin-sidebar-nav { display: block; padding: 16px 10px; }
            .admin-sidebar-link { flex-direction: row; justify-content: flex-start; gap: 11px; margin: 2px 0; padding: 10px 12px; border-left: 3px solid transparent; font-size: 13.5px; text-align: left; }
            .admin-sidebar-overlay { display: block; position: fixed; inset: 0; z-index: 999; background: rgba(10, 16, 32, .55); opacity: 0; visibility: hidden; transition: opacity .2s ease, visibility .2s ease; }
            .admin-sidebar-overlay.show { opacity: 1; visibility: visible; }
            body.admin-menu-open { overflow: hidden; }
        }
    </style>
    <?php if (!empty($extraHead ?? '')) { echo $extraHead; } ?>
</head>
<body class="bg-gray-100 admin-with-sidebar min-h-screen">
<div class="admin-mobile-topbar">
    <button type="button" class="admin-mobile-menu-btn" id="adminMenuToggle" aria-label="Open menu" aria-expanded="false">
        <i class="fa-solid fa-bars"></i>
    </button>
    <span class="admin-mobile-title">FB2MATE Bot — <?php echo tg_e($pageTitle); ?></span>
</div>
<div class="admin-sidebar-overlay" id="adminSidebarOverlay"></div>
<aside class="admin-sidebar" id="adminSidebar">
    <div class="admin-sidebar-brand">
        <div class="admin-sidebar-brand-icon"><i class="fa-brands fa-telegram"></i></div>
        <div class="admin-sidebar-brand-text">
            FB2MATE
            <small>Telegram Bot Admin</small>
        </div>
        <button type="button" class="admin-sidebar-close" id="adminSidebarClose" aria-label="Close menu">
            <i class="fa-solid fa-xmark"></i>
        </button>
    </div>
    <nav class="admin-sidebar-nav" aria-label="Telegram bot navigation">
        <div class="admin-sidebar-label">Bot Menu</div>
        <?php foreach ($navItems as [$navPage, $navIcon, $navLabel]): ?>
            <a href="<?php echo tg_e($navPage); ?>" class="admin-sidebar-link <?php echo $currentAdminPage === $navPage ? 'active' : ''; ?>">
                <i class="fa-solid <?php echo tg_e($navIcon); ?>" aria-hidden="true"></i>
                <span><?php echo tg_e($navLabel); ?></span>
            </a>
        <?php endforeach; ?>
    </nav>
    <div class="admin-sidebar-footer">
        Logged in as<br>
        <strong><?php echo tg_e($_SESSION['tg_admin_user'] ?? 'Admin'); ?></strong><br>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket mr-1"></i>Logout</a>
    </div>
</aside>
<script>
(function () {
    var toggle = document.getElementById('adminMenuToggle');
    var sidebar = document.getElementById('adminSidebar');
    var overlay = document.getElementById('adminSidebarOverlay');
    if (!toggle || !sidebar || !overlay) return;
    function openMenu() { sidebar.classList.add('open'); overlay.classList.add('show'); document.body.classList.add('admin-menu-open'); toggle.setAttribute('aria-expanded', 'true'); }
    function closeMenu() { sidebar.classList.remove('open'); overlay.classList.remove('show'); document.body.classList.remove('admin-menu-open'); toggle.setAttribute('aria-expanded', 'false'); }
    toggle.addEventListener('click', function () { if (sidebar.classList.contains('open')) closeMenu(); else openMenu(); });
    overlay.addEventListener('click', closeMenu);
    var closeBtn = document.getElementById('adminSidebarClose');
    if (closeBtn) closeBtn.addEventListener('click', closeMenu);
    sidebar.querySelectorAll('a').forEach(function (a) {
        a.addEventListener('click', function () { if (window.innerWidth <= 768) closeMenu(); });
    });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
})();
</script>
<main class="px-4 sm:px-8 py-8 max-w-7xl mx-auto">
<?php
// Flash messages
$thisFlash = tg_take_flash();
if ($thisFlash):
?>
<div class="admin-alert <?php echo $thisFlash['type'] === 'success' ? 'admin-alert-success' : 'admin-alert-error'; ?>">
    <i class="fa-solid <?php echo $thisFlash['type'] === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation'; ?> mr-2"></i>
    <?php echo tg_e($thisFlash['message']); ?>
</div>
<?php endif; ?>
