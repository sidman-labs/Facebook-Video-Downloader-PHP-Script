<?php
/**
 * @File Name: Admin Login - Authentication Page
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Admin login page — verifies credentials against admin_users, supports remember-me cookie, CSRF protection and redirects to the dashboard.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$db = getDB();
if ($db->isConnected()) {
    ensure_schema($db);
}
$error = '';

// Remember-me cookie দিয়ে অটো লগইন
if (isset($_COOKIE['admin_remember']) && empty($_SESSION['admin_logged_in']) && $db->isConnected()) {
    $token = (string)$_COOKIE['admin_remember'];
    if ($token !== '') {
        $admin = $db->fetch('SELECT * FROM admin_users WHERE remember_token = ?', [$token]);
        if ($admin) {
            $newToken = bin2hex(random_bytes(32));
            $db->execute('UPDATE admin_users SET remember_token = ? WHERE id = ?', [$newToken, $admin['id']]);
            setcookie('admin_remember', $newToken, time() + (30 * 24 * 60 * 60), app_base_path() . '/admin/', '', false, true);

            session_regenerate_id(true);
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username']  = $admin['username'];
            $_SESSION['admin_id']        = $admin['id'];
            $_SESSION['last_activity']   = time();
            header('Location: ' . app_url('admin/dashboard.php'));
            exit;
        }
    }
}

if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: ' . app_url('admin/dashboard.php'));
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf()) {
        $error = 'Session expired. Please try again.';
    } else {
        $username = trim((string)($_POST['username'] ?? ''));
        $password = (string)($_POST['password'] ?? '');
        $remember = isset($_POST['remember_me']);

        if ($username === '' || $password === '') {
            $error = 'Please fill in all fields.';
        } elseif (!$db->isConnected()) {
            $error = 'Database connection failed. Check includes/config.php and run admin/database/init_db.php.';
        } else {
            $admin = $db->fetch('SELECT * FROM admin_users WHERE username = ?', [$username]);
            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_username']  = $admin['username'];
                $_SESSION['admin_id']        = $admin['id'];
                $_SESSION['last_activity']   = time();

                if ($remember) {
                    $token = bin2hex(random_bytes(32));
                    $db->execute('UPDATE admin_users SET remember_token = ? WHERE id = ?', [$token, $admin['id']]);
                    setcookie('admin_remember', $token, time() + (30 * 24 * 60 * 60), app_base_path() . '/admin/', '', false, true);
                } else {
                    $db->execute('UPDATE admin_users SET remember_token = NULL WHERE id = ?', [$admin['id']]);
                }

                $db->execute('UPDATE admin_users SET last_login = NOW() WHERE id = ?', [$admin['id']]);
                header('Location: ' . app_url('admin/dashboard.php'));
                exit;
            }
            $error = 'Invalid username or password.';
        }
    }
}

$timeoutMsg = isset($_GET['timeout']);
?><!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login - FB2MATE</title>
    <link rel="icon" href="<?php echo e(app_url('assets/images/icon.png')); ?>">
    <link href="https://cdn.jsdelivr.net/npm/tailwindcss@2.2.19/dist/tailwind.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Poppins', system-ui, -apple-system, 'Segoe UI', sans-serif; }
        .login-bg {
            background:
                radial-gradient(ellipse 700px 420px at 15% -10%, rgba(255,255,255,.16), transparent 60%),
                radial-gradient(ellipse 600px 420px at 100% 10%, rgba(10,71,161,.55), transparent 55%),
                linear-gradient(160deg, #1877F2 0%, #0D5FD1 55%, #0A47A1 100%);
        }
        .login-card {
            background: rgba(255,255,255,.07);
            border: 1px solid rgba(255,255,255,.16);
            backdrop-filter: blur(16px);
            border-radius: 22px;
            padding: 38px 32px 34px;
            width: 100%;
            max-width: 420px;
            box-shadow: 0 30px 70px -20px rgba(0,0,0,.65);
        }
        .login-input {
            width: 100%;
            padding: 13px 16px 13px 44px;
            border-radius: 12px;
            background: rgba(255,255,255,.08);
            border: 1px solid rgba(255,255,255,.2);
            color: #fff;
            font-size: 14px;
            outline: none;
            transition: .18s ease;
        }
        .login-input::placeholder { color: rgba(255,255,255,.42); }
        .login-input:focus { border-color: #60a5fa; background: rgba(255,255,255,.12); box-shadow: 0 0 0 3px rgba(96,165,250,.25); }
        .login-field { position: relative; }
        .login-field > i.field-icon {
            position: absolute; left: 15px; top: 50%; transform: translateY(-50%);
            color: rgba(255,255,255,.5); font-size: 14px; pointer-events: none;
        }
        .login-toggle {
            position: absolute; right: 12px; top: 50%; transform: translateY(-50%);
            background: none; border: 0; color: rgba(255,255,255,.55); cursor: pointer; padding: 4px;
        }
        .login-toggle:hover { color: #fff; }
        .login-btn {
            width: 100%;
            padding: 14px;
            border: 0;
            border-radius: 12px;
            font-weight: 700;
            font-size: 15px;
            color: #fff;
            cursor: pointer;
            background: linear-gradient(90deg, #1877F2, #0D5FD1);
            box-shadow: 0 14px 30px -12px rgba(24,119,242,.8);
            transition: .2s ease;
        }
        .login-btn:hover { transform: translateY(-1px); filter: brightness(1.08); }
        .login-btn:active { transform: translateY(0); }
        .login-error {
            background: rgba(225,54,77,.16);
            border: 1px solid rgba(225,54,77,.55);
            color: #fecdd3;
            border-radius: 12px;
            padding: 12px 14px;
            font-size: 13.5px;
            margin-bottom: 18px;
        }
    </style>
</head>
<body class="login-bg min-h-screen flex items-center justify-center px-4">
    <div class="login-card">
        <div class="text-center mb-8">
            <div class="mx-auto mb-4 flex items-center justify-center rounded-2xl"
                 style="width:68px;height:68px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.4);box-shadow:0 16px 34px -12px rgba(0,0,0,.35)">
                <i class="fa-brands fa-facebook-f text-white" style="font-size:28px"></i>
            </div>
            <h1 class="text-white font-bold mb-1" style="font-size:26px;letter-spacing:-.3px">Admin Panel</h1>
            <p class="text-sm" style="color:rgba(255,255,255,.55)">FB2MATE — Facebook Video Downloader</p>
        </div>

        <?php if ($error): ?>
        <div class="login-error" role="alert">
            <i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo e($error); ?>
        </div>
        <?php elseif ($timeoutMsg): ?>
        <div class="login-error" style="background:rgba(214,148,28,.16);border-color:rgba(214,148,28,.55);color:#fde68a">
            <i class="fa-solid fa-clock mr-2"></i>Session expired. Please login again.
        </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-5">
            <?php echo csrf_field(); ?>
            <div>
                <label for="username" class="block text-sm font-semibold mb-2" style="color:rgba(255,255,255,.85)">
                    Username
                </label>
                <div class="login-field">
                    <i class="fa-solid fa-user field-icon"></i>
                    <input type="text" id="username" name="username" required autocomplete="username" autofocus
                           class="login-input" placeholder="Enter your username"
                           value="<?php echo e($_POST['username'] ?? ''); ?>">
                </div>
            </div>

            <div>
                <label for="password" class="block text-sm font-semibold mb-2" style="color:rgba(255,255,255,.85)">
                    Password
                </label>
                <div class="login-field">
                    <i class="fa-solid fa-lock field-icon"></i>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           class="login-input" placeholder="Enter your password" style="padding-right:42px">
                    <button type="button" class="login-toggle" id="togglePassword" aria-label="Show password">
                        <i class="fa-solid fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            <label class="flex items-center text-sm select-none cursor-pointer" style="color:rgba(255,255,255,.7)">
                <input type="checkbox" id="remember_me" name="remember_me" class="mr-2 rounded"
                       style="width:16px;height:16px;accent-color:#1877F2">
                Remember me for 30 days
            </label>

            <button type="submit" class="login-btn">
                <i class="fa-solid fa-right-to-bracket mr-2"></i>Login
            </button>
        </form>

        <div class="mt-7 text-center">
            <a href="<?php echo e(app_url('')); ?>" class="text-sm no-underline" style="color:rgba(255,255,255,.6)">
                <i class="fa-solid fa-arrow-left mr-2"></i>Back to Home
            </a>
        </div>
    </div>

    <script>
        (function () {
            var btn = document.getElementById('togglePassword');
            var input = document.getElementById('password');
            var eye = document.getElementById('eyeIcon');
            btn.addEventListener('click', function () {
                var show = input.type === 'password';
                input.type = show ? 'text' : 'password';
                eye.classList.toggle('fa-eye', !show);
                eye.classList.toggle('fa-eye-slash', show);
                btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            });
        })();
    </script>
</body>
</html>
