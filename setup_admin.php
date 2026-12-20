<?php
/**
 * @File Name: Setup Admin - Admin User Management
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Admin user manager — add, update and remove admin accounts. Protected by an existing admin login or a setup key; prevents deleting your own or the last admin account.
 *
 * কোথায় খুলবেন:  http://localhost/fb/v2/setup_admin.php
 *
 * অ্যাক্সেস নিয়ন্ত্রণ:
 *   ১) অ্যাডমিন প্যানেলে লগইন করা থাকলে সরাসরি কাজ করবে, অথবা
 *   ২) নিচের SETUP_KEY দিয়ে আনলক করলে কাজ করবে।
 *
 * নিরাপত্তা: নিজের অ্যাকাউন্ট বা শেষ অ্যাডমিন অ্যাকাউন্ট ডিলিট করা যাবে না।
 * কাজ শেষে চাইলে এই ফাইলটি ডিলিট করে দিতে পারেন।
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

// নিজের একটি গোপন স্ট্রিং বসান (পেজে এই key দিয়ে আনলক করবেন)
define('SETUP_KEY', 'FB2MATE_SETUP_2026_CHANGE_ME');

$db = getDB();
ensure_schema($db);

$loggedInAdmin = !empty($_SESSION['admin_logged_in']);
$error = '';
$success = '';

// ---------- আনলক (setup key) ----------
if (!$loggedInAdmin) {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'unlock') {
        if (!verify_csrf()) {
            $error = 'Session expired. Please try again.';
        } else {
            $key = trim((string)($_POST['setup_key'] ?? ''));
            if ($key !== '' && hash_equals(SETUP_KEY, $key)) {
                $_SESSION['setup_admin_unlocked'] = true;
                header('Location: setup_admin.php');
                exit;
            }
            $error = 'Invalid setup key.';
        }
    }
    $unlocked = !empty($_SESSION['setup_admin_unlocked']);
} else {
    $unlocked = true;
}

// ---------- CRUD action (শুধু authorized হলে) ----------
if ($unlocked && $_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') !== 'unlock') {
    if (!verify_csrf()) {
        $error = 'Session expired. Please try again.';
    } elseif (!$db->isConnected()) {
        $error = 'Database connection failed. Check includes/config.php.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'add_admin') {
            $username = trim((string)($_POST['username'] ?? ''));
            $email    = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $confirm  = (string)($_POST['confirm_password'] ?? '');

            if ($username === '') {
                $error = 'Username is required.';
            } elseif (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
                $error = 'Username must be 3–50 characters (letters, numbers, . _ -).';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Invalid email address.';
            } elseif (strlen($password) < 6) {
                $error = 'Password must be at least 6 characters.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } elseif ($db->fetch('SELECT id FROM admin_users WHERE username = ?', [$username])) {
                $error = "Admin user '{$username}' already exists.";
            } elseif ($db->execute(
                'INSERT INTO admin_users (username, password_hash, email, created_at) VALUES (?, ?, ?, NOW())',
                [$username, password_hash($password, PASSWORD_DEFAULT), $email !== '' ? $email : null]
            )) {
                admin_setup_flash('success', "Admin user '{$username}' added successfully!");
                header('Location: setup_admin.php');
                exit;
            } else {
                $error = 'Failed to add admin user.';
            }
        } elseif ($action === 'update_admin') {
            $id       = (int)($_POST['id'] ?? 0);
            $username = trim((string)($_POST['username'] ?? ''));
            $email    = trim((string)($_POST['email'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $confirm  = (string)($_POST['confirm_password'] ?? '');

            $target = $id > 0 ? $db->fetch('SELECT * FROM admin_users WHERE id = ?', [$id]) : false;

            if (!$target) {
                $error = 'Admin user not found.';
            } elseif ($username === '' || !preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
                $error = 'Username must be 3–50 characters (letters, numbers, . _ -).';
            } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $error = 'Invalid email address.';
            } elseif ($db->fetch('SELECT id FROM admin_users WHERE username = ? AND id <> ?', [$username, $id])) {
                $error = "Username '{$username}' is already taken.";
            } elseif ($password !== '' && strlen($password) < 6) {
                $error = 'Password must be at least 6 characters.';
            } elseif ($password !== '' && $password !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                $params = [$username, $email !== '' ? $email : null];
                $sql = 'UPDATE admin_users SET username = ?, email = ?';
                if ($password !== '') {
                    $sql .= ', password_hash = ?, remember_token = NULL';
                    $params[] = password_hash($password, PASSWORD_DEFAULT);
                }
                $sql .= ' WHERE id = ?';
                $params[] = $id;

                if ($db->execute($sql, $params)) {
                    // নিজের username বদলালে session আপডেট
                    if (!empty($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] === $id) {
                        $_SESSION['admin_username'] = $username;
                    }
                    admin_setup_flash('success', "Admin user '{$username}' updated successfully!");
                    header('Location: setup_admin.php');
                    exit;
                }
                $error = 'Failed to update admin user.';
            }
        } elseif ($action === 'delete_admin') {
            $id = (int)($_POST['id'] ?? 0);
            $target = $id > 0 ? $db->fetch('SELECT * FROM admin_users WHERE id = ?', [$id]) : false;
            $countRow = $db->fetch('SELECT COUNT(*) AS c FROM admin_users');
            $total = (int)($countRow['c'] ?? 0);

            if (!$target) {
                $error = 'Admin user not found.';
            } elseif (!empty($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] === $id) {
                $error = 'You cannot remove the account you are currently logged in with.';
            } elseif ($total <= 1) {
                $error = 'At least one admin account must remain.';
            } elseif ($db->execute('DELETE FROM admin_users WHERE id = ?', [$id])) {
                admin_setup_flash('success', "Admin user '{$target['username']}' removed successfully!");
                header('Location: setup_admin.php');
                exit;
            } else {
                $error = 'Failed to remove admin user.';
            }
        } else {
            $error = 'Unknown action.';
        }
    }
}

function admin_setup_flash(string $type, string $message): void
{
    $_SESSION['setup_admin_flash'] = ['type' => $type, 'message' => $message];
}

$flash = null;
if (!empty($_SESSION['setup_admin_flash'])) {
    $flash = $_SESSION['setup_admin_flash'];
    unset($_SESSION['setup_admin_flash']);
}
if ($flash && $flash['type'] === 'success') {
    $success = $flash['message'];
}

$editAdmin = null;
if ($unlocked && isset($_GET['edit'])) {
    $editAdmin = $db->fetch('SELECT id, username, email FROM admin_users WHERE id = ?', [(int)$_GET['edit']]);
}

$admins = ($unlocked && $db->isConnected())
    ? $db->fetchAll('SELECT id, username, email, created_at, last_login FROM admin_users ORDER BY id ASC')
    : [];
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Setup Admin - FB2MATE</title>
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', system-ui, -apple-system, 'Segoe UI', sans-serif; background: #f3f5fb; color: #101828; }
        .card { background: #fff; border-radius: 16px; border: 1px solid #e8ecf6; box-shadow: 0 10px 30px -18px rgba(15, 23, 42, .25); }
        .input { width: 100%; padding: 10px 14px; border: 1px solid #d1d5db; border-radius: 10px; font-size: 14px; background: #fff; outline: none; }
        .input:focus { border-color: #60a5fa; box-shadow: 0 0 0 3px rgba(96, 165, 250, .25); }
        .label { display: block; font-size: 13px; font-weight: 600; color: #374151; margin-bottom: 6px; }
        .btn { display: inline-flex; align-items: center; gap: 8px; padding: 10px 18px; border-radius: 10px; font-weight: 700; font-size: 14px; border: 0; cursor: pointer; text-decoration: none; transition: .15s; }
        .btn-primary { background: linear-gradient(90deg, #1877F2, #0D5FD1); color: #fff; }
        .btn-primary:hover { filter: brightness(1.08); }
        .btn-soft { background: #eef2ff; color: #3730a3; }
        .btn-danger { background: #fee2e2; color: #b91c1c; }
        .btn-sm { padding: 7px 12px; font-size: 13px; }
        table { width: 100%; border-collapse: collapse; }
        th { text-align: left; font-size: 11px; letter-spacing: .04em; text-transform: uppercase; color: #6b7280; padding: 12px 14px; background: #f8fafc; }
        td { padding: 12px 14px; font-size: 13.5px; border-top: 1px solid #f1f5f9; vertical-align: middle; }
        .badge { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 11px; font-weight: 700; }
    </style>
</head>
<body class="min-h-screen py-10 px-4">
<div class="max-w-5xl mx-auto">
    <div class="flex items-center justify-between flex-wrap gap-3 mb-8">
        <div>
            <h1 class="text-3xl font-bold text-gray-800"><i class="fa-solid fa-user-shield mr-2 text-blue-600"></i>Admin Users Setup</h1>
            <p class="text-gray-500 mt-1">নতুন অ্যাডমিন যোগ করুন, তথ্য আপডেট করুন বা অ্যাডমিন রিমুভ করুন।</p>
        </div>
        <a href="<?php echo e(app_url('admin/')); ?>" class="btn btn-soft"><i class="fa-solid fa-arrow-left"></i>Admin Panel</a>
    </div>

    <?php if (!$db->isConnected()): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
            <i class="fa-solid fa-circle-exclamation mr-2"></i>Database connection failed. Check <code>includes/config.php</code>.
        </div>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <div class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm font-medium" role="alert">
            <i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo e($error); ?>
        </div>
    <?php endif; ?>
    <?php if ($success !== ''): ?>
        <div class="mb-6 p-4 rounded-xl bg-green-50 border border-green-200 text-green-700 text-sm font-medium">
            <i class="fa-solid fa-circle-check mr-2"></i><?php echo e($success); ?>
        </div>
    <?php endif; ?>

    <?php if (!$unlocked): ?>
        <!-- Setup key unlock -->
        <div class="card p-8 max-w-md mx-auto">
            <div class="text-center mb-6">
                <div class="mx-auto mb-3 w-14 h-14 rounded-2xl flex items-center justify-center text-white text-xl"
                     style="background: linear-gradient(145deg, #1877F2, #0D5FD1)">
                    <i class="fa-solid fa-lock"></i>
                </div>
                <h2 class="text-xl font-bold text-gray-800">Setup Key Required</h2>
                <p class="text-sm text-gray-500 mt-1">এই পেজটি ব্যবহার করতে setup key দিন, অথবা অ্যাডমিন প্যানেলে লগইন করুন।</p>
            </div>
            <form method="POST" action="setup_admin.php" class="space-y-4">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="unlock">
                <div>
                    <label for="setup_key" class="label">Setup Key</label>
                    <input type="password" id="setup_key" name="setup_key" required class="input" placeholder="Enter setup key">
                </div>
                <button type="submit" class="btn btn-primary w-full justify-center"><i class="fa-solid fa-unlock"></i>Unlock</button>
            </form>
        </div>
    <?php else: ?>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Add / Edit form -->
            <div class="card p-6 lg:col-span-1">
                <?php if ($editAdmin): ?>
                    <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-pen-to-square mr-2 text-blue-600"></i>Update Admin</h2>
                    <form method="POST" action="setup_admin.php" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="update_admin">
                        <input type="hidden" name="id" value="<?php echo (int)$editAdmin['id']; ?>">
                        <div>
                            <label for="username" class="label">Username</label>
                            <input type="text" id="username" name="username" required maxlength="50"
                                   value="<?php echo e($editAdmin['username']); ?>" class="input">
                        </div>
                        <div>
                            <label for="email" class="label">Email (optional)</label>
                            <input type="email" id="email" name="email" maxlength="100"
                                   value="<?php echo e($editAdmin['email'] ?? ''); ?>" class="input">
                        </div>
                        <div>
                            <label for="password" class="label">New Password (optional)</label>
                            <input type="password" id="password" name="password" minlength="6" autocomplete="new-password"
                                   class="input" placeholder="খালি রাখলে পাসওয়ার্ড বদলাবে না">
                        </div>
                        <div>
                            <label for="confirm_password" class="label">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" minlength="6" autocomplete="new-password" class="input">
                        </div>
                        <div class="flex gap-2">
                            <button type="submit" class="btn btn-primary flex-1 justify-center"><i class="fa-solid fa-floppy-disk"></i>Update</button>
                            <a href="setup_admin.php" class="btn btn-soft justify-center"><i class="fa-solid fa-xmark"></i>Cancel</a>
                        </div>
                    </form>
                <?php else: ?>
                    <h2 class="text-lg font-bold text-gray-800 mb-4"><i class="fa-solid fa-user-plus mr-2 text-blue-600"></i>Add New Admin</h2>
                    <form method="POST" action="setup_admin.php" class="space-y-4">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="action" value="add_admin">
                        <div>
                            <label for="username" class="label">Username</label>
                            <input type="text" id="username" name="username" required maxlength="50" class="input" placeholder="e.g. editor">
                        </div>
                        <div>
                            <label for="email" class="label">Email (optional)</label>
                            <input type="email" id="email" name="email" maxlength="100" class="input" placeholder="admin@example.com">
                        </div>
                        <div>
                            <label for="password" class="label">Password</label>
                            <input type="password" id="password" name="password" required minlength="6" autocomplete="new-password" class="input" placeholder="At least 6 characters">
                        </div>
                        <div>
                            <label for="confirm_password" class="label">Confirm Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" autocomplete="new-password" class="input">
                        </div>
                        <button type="submit" class="btn btn-primary w-full justify-center"><i class="fa-solid fa-plus"></i>Add Admin</button>
                    </form>
                <?php endif; ?>
            </div>

            <!-- Admin list -->
            <div class="card p-6 lg:col-span-2">
                <div class="flex items-center justify-between mb-4">
                    <h2 class="text-lg font-bold text-gray-800"><i class="fa-solid fa-users-gear mr-2 text-purple-600"></i>Admin Users</h2>
                    <span class="badge bg-blue-100 text-blue-700"><?php echo count($admins); ?> total</span>
                </div>
                <div class="overflow-x-auto">
                    <table>
                        <thead>
                        <tr>
                            <th>#</th>
                            <th>Username</th>
                            <th>Email</th>
                            <th>Created</th>
                            <th>Last Login</th>
                            <th class="text-right">Actions</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php if (empty($admins)): ?>
                            <tr><td colspan="6" class="text-center text-gray-400 py-8">No admin users found.</td></tr>
                        <?php else: foreach ($admins as $a): ?>
                            <tr>
                                <td class="text-gray-400"><?php echo (int)$a['id']; ?></td>
                                <td class="font-semibold text-gray-900">
                                    <i class="fa-solid fa-user mr-1 text-gray-400"></i><?php echo e($a['username']); ?>
                                    <?php if (!empty($_SESSION['admin_id']) && (int)$_SESSION['admin_id'] === (int)$a['id']): ?>
                                        <span class="badge bg-green-100 text-green-700 ml-1">You</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-gray-600"><?php echo e($a['email'] ?: '—'); ?></td>
                                <td class="text-gray-500 whitespace-nowrap"><?php echo e($a['created_at'] ? date('M j, Y', strtotime($a['created_at'])) : '—'); ?></td>
                                <td class="text-gray-500 whitespace-nowrap"><?php echo e($a['last_login'] ? date('M j, Y H:i', strtotime($a['last_login'])) : 'Never'); ?></td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="setup_admin.php?edit=<?php echo (int)$a['id']; ?>" class="btn btn-soft btn-sm"><i class="fa-solid fa-pen"></i>Edit</a>
                                    <form method="POST" action="setup_admin.php" class="inline" onsubmit="return confirm('Are you sure you want to remove admin &quot;<?php echo e($a['username']); ?>&quot;?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="action" value="delete_admin">
                                        <input type="hidden" name="id" value="<?php echo (int)$a['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fa-solid fa-trash"></i>Remove</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                        </tbody>
                    </table>
                </div>
                <p class="text-xs text-gray-400 mt-4">
                    <i class="fa-solid fa-circle-info mr-1"></i>
                    নিজের অ্যাকাউন্ট বা শেষ অ্যাডমিন অ্যাকাউন্ট রিমুভ করা যাবে না। কাজ শেষে এই ফাইলটি ডিলিট করে দিলে ভালো।
                </p>
            </div>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
