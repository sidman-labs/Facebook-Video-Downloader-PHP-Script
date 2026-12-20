<?php
/**
 * @File Name: TG Admin Login - Authentication Page
 * @project: FB2Mate - Facebook Video Downloader
 * @author: Saieed Rahman
 * @copyright: SidMan Labs 2027
 * @description: Standalone login page for the Telegram bot admin panel — verifies credentials from tg/includes/config.php and redirects to the bot dashboard.
 */
require_once __DIR__ . '/includes/bootstrap.php';

if (!empty($_SESSION['tg_admin_logged_in'])) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!tg_verify_csrf()) {
        $error = 'Session expired. Please try again.';
    } else {
        $u = trim((string)($_POST['username'] ?? ''));
        $p = (string)($_POST['password'] ?? '');

        if ($u === '' || $p === '') {
            $error = 'Please fill in all fields.';
        } elseif (hash_equals(TG_ADMIN_USER, $u) && hash_equals(TG_ADMIN_PASS, $p)) {
            session_regenerate_id(true);
            $_SESSION['tg_admin_logged_in'] = true;
            $_SESSION['tg_admin_user']      = $u;
            $_SESSION['tg_last_activity']   = time();
            header('Location: dashboard.php');
            exit;
        } else {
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
    <title>Telegram Bot Admin Login</title>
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
        .login-field > i.field-icon { position: absolute; left: 15px; top: 50%; transform: translateY(-50%); color: rgba(255,255,255,.5); font-size: 14px; pointer-events: none; }
        .login-toggle { position: absolute; right: 12px; top: 50%; transform: translateY(-50%); background: none; border: 0; color: rgba(255,255,255,.55); cursor: pointer; padding: 4px; }
        .login-toggle:hover { color: #fff; }
        .login-btn {
            width: 100%; padding: 14px; border: 0; border-radius: 12px; font-weight: 700; font-size: 15px; color: #fff; cursor: pointer;
            background: linear-gradient(90deg, #1877F2, #0D5FD1);
            box-shadow: 0 14px 30px -12px rgba(24,119,242,.8);
            transition: .2s ease;
        }
        .login-btn:hover { transform: translateY(-1px); filter: brightness(1.08); }
        .login-error { background: rgba(225,54,77,.16); border: 1px solid rgba(225,54,77,.55); color: #fecdd3; border-radius: 12px; padding: 12px 14px; font-size: 13.5px; margin-bottom: 18px; }
    </style>
</head>
<body class="login-bg min-h-screen flex items-center justify-center px-4">
    <div class="login-card">
        <div class="text-center mb-8">
            <div class="mx-auto mb-4 flex items-center justify-center rounded-2xl"
                 style="width:68px;height:68px;background:rgba(255,255,255,.18);border:1px solid rgba(255,255,255,.4);box-shadow:0 16px 34px -12px rgba(0,0,0,.35)">
                <i class="fa-brands fa-telegram text-white" style="font-size:28px"></i>
            </div>
            <h1 class="text-white font-bold mb-1" style="font-size:26px;letter-spacing:-.3px">Telegram Bot Admin</h1>
            <p class="text-sm" style="color:rgba(255,255,255,.55)">FB2MATE Bot Panel</p>
        </div>

        <?php if ($error !== ''): ?>
        <div class="login-error" role="alert"><i class="fa-solid fa-circle-exclamation mr-2"></i><?php echo tg_e($error); ?></div>
        <?php elseif ($timeoutMsg): ?>
        <div class="login-error" style="background:rgba(214,148,28,.16);border-color:rgba(214,148,28,.55);color:#fde68a">
            <i class="fa-solid fa-clock mr-2"></i>Session expired. Please login again.
        </div>
        <?php endif; ?>

        <form method="POST" action="" class="space-y-5">
            <?php echo tg_csrf_field(); ?>
            <div>
                <label for="username" class="block text-sm font-semibold mb-2" style="color:rgba(255,255,255,.85)">Username</label>
                <div class="login-field">
                    <i class="fa-solid fa-user field-icon"></i>
                    <input type="text" id="username" name="username" required autocomplete="username" autofocus
                           class="login-input" placeholder="Enter bot admin username" value="<?php echo tg_e($_POST['username'] ?? ''); ?>">
                </div>
            </div>
            <div>
                <label for="password" class="block text-sm font-semibold mb-2" style="color:rgba(255,255,255,.85)">Password</label>
                <div class="login-field">
                    <i class="fa-solid fa-lock field-icon"></i>
                    <input type="password" id="password" name="password" required autocomplete="current-password"
                           class="login-input" placeholder="Enter password" style="padding-right:42px">
                    <button type="button" class="login-toggle" id="togglePassword" aria-label="Show password">
                        <i class="fa-solid fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>
            <button type="submit" class="login-btn"><i class="fa-solid fa-right-to-bracket mr-2"></i>Login</button>
        </form>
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
            });
        })();
    </script>
</body>
</html>
