<?php
require_once __DIR__ . '/../config/db.php';

if (isset($_GET['reset_email'])) {
    unset($_SESSION['login_email'], $_SESSION['pwd_reset_otp']);
    header("Location: auth/login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_email_btn'])) {
    unset($_SESSION['login_email'], $_SESSION['pwd_reset_otp']);
    header("Location: auth/login.php");
    exit;
}

$token = csrf_token();
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['reset_email_btn'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $_SESSION['login_email'] = $email;

        if (!is_valid_any_email($email) || $pass === '') {
            $error = "Please enter a valid email address and password.";
        } else {
            $stmt = $conn->prepare("SELECT user_id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1");
            $stmt->bind_param('s', $email);
            $stmt->execute();
            $res = $stmt->get_result();
            $user = $res ? $res->fetch_assoc() : null;
            $stmt->close();

            $storedPass = (string)($user['password'] ?? '');
            $validPass  = $user && (password_verify($pass, $storedPass) || hash_equals($storedPass, $pass));

            if ($validPass) {
                unset($_SESSION['login_email']);
                session_regenerate_id(true);
                $_SESSION['user_id']   = (int)$user['user_id'];
                $_SESSION['full_name'] = (string)$user['full_name'];
                $_SESSION['role']      = (string)$user['role'];

                if ($user['role'] === 'admin') {
                    $_SESSION['admin_id'] = (int)$user['user_id'];
                    log_action($conn, 'LOGIN_SUCCESS', "Logged in as admin ({$user['email']})", (int)$user['user_id']);
                    header("Location: admin/dashboard.php");
                } else {
                    unset($_SESSION['admin_id']);
                    log_action($conn, 'LOGIN_SUCCESS', "Logged in as customer ({$user['email']})", (int)$user['user_id']);
                    header("Location: cars.php");
                }
                exit;
            } else {
                $error = "Invalid email or password.";
                log_action($conn, 'LOGIN_FAILED', "Failed login attempt for email: $email");
            }
        }
    }
}

$savedEmail = (string)($_SESSION['login_email'] ?? ($_POST['email'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | Sign In</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: "Segoe UI", system-ui, -apple-system, Roboto, sans-serif;
            background: radial-gradient(circle at top right, #1e293b 0%, #0f172a 55%, #090d16 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            color: #0f172a;
        }
        .auth-shell {
            width: 100%;
            max-width: 430px;
        }
        .brand-top {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 14px;
            padding: 0 4px;
        }
        .brand-logo {
            font-size: 1.35rem;
            font-weight: 800;
            color: #ffffff;
            text-decoration: none;
            letter-spacing: -0.02em;
        }
        .brand-logo span { color: #f59e0b; }
        .home-link {
            color: #cbd5e1;
            font-size: 0.85rem;
            text-decoration: none;
        }
        .home-link:hover { color: #ffffff; text-decoration: underline; }
        .auth-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 28px;
            box-shadow: 0 24px 60px rgba(0, 0, 0, 0.45);
            border: 1px solid rgba(255, 255, 255, 0.08);
        }
        .auth-title {
            font-size: 1.5rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 4px;
        }
        .auth-sub {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 20px;
        }
        .alert {
            padding: 11px 14px;
            border-radius: 10px;
            font-size: 0.88rem;
            margin-bottom: 16px;
            line-height: 1.4;
        }
        .alert-danger {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
        }
        .alert-warning {
            background: #fffbeb;
            color: #92400e;
            border: 1px solid #fde68a;
        }
        .field-group { margin-bottom: 16px; }
        .field-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 6px;
        }
        label {
            font-size: 0.875rem;
            font-weight: 600;
            color: #1e293b;
        }
        .reset-email-btn {
            background: none;
            border: none;
            color: #d97706;
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            padding: 2px 4px;
            border-radius: 6px;
        }
        .reset-email-btn:hover {
            background: #fef3c7;
            color: #b45309;
        }
        .input-control {
            width: 100%;
            padding: 11px 13px;
            font-size: 0.95rem;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            background: #f8fafc;
            color: #0f172a;
            transition: border-color 0.15s, box-shadow 0.15s, background 0.15s;
        }
        .input-control:focus {
            outline: none;
            background: #ffffff;
            border-color: #0f172a;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.25);
        }
        .btn-submit {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: 10px;
            background: #0f172a;
            color: #ffffff;
            font-size: 0.96rem;
            font-weight: 600;
            cursor: pointer;
            transition: background 0.15s, transform 0.1s;
            margin-top: 4px;
        }
        .btn-submit:hover { background: #1e293b; }
        .btn-submit:active { transform: scale(0.99); }
        .auth-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-top: 18px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            font-size: 0.86rem;
            gap: 10px;
            flex-wrap: wrap;
        }
        .auth-footer a {
            color: #0f172a;
            font-weight: 600;
            text-decoration: none;
        }
        .auth-footer a.otp-link { color: #b45309; }
        .auth-footer a:hover { text-decoration: underline; }
    </style>
<link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<div class="auth-shell">
    <div class="brand-top">
        <a class="brand-logo" href="index.php">Drive<span>Easy</span></a>
        <a class="home-link" href="cars.php">Browse Fleet &rarr;</a>
    </div>

    <div class="auth-card">
        <h1 class="auth-title">Welcome back</h1>
        <p class="auth-sub">Sign in to manage bookings, fleet, and reports.</p>

        <?php if (isset($_GET['error']) && $_GET['error'] === 'unauthorized'): ?>
            <div class="alert alert-warning">Please sign in with an authorized account to view that page.</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">

            <div class="field-group">
                <div class="field-header">
                    <label for="loginEmail">Email Address</label>
                    <button type="submit" name="reset_email_btn" value="1" formnovalidate class="reset-email-btn" onclick="var el=document.getElementById('loginEmail'); if(el){el.value=''; el.focus();}">
                        Reset Email
                    </button>
                </div>
                <input
                    type="email"
                    id="loginEmail"
                    name="email"
                    class="input-control"
                    value="<?= htmlspecialchars($savedEmail) ?>"
                    placeholder="you@example.com"
                    autocomplete="email"
                    required
                >
            </div>

            <div class="field-group">
                <div class="field-header">
                    <label for="loginPassword">Password</label>
                </div>
                <input
                    type="password"
                    id="loginPassword"
                    name="password"
                    class="input-control"
                    placeholder="Enter your password"
                    autocomplete="current-password"
                    required
                >
            </div>

            <button type="submit" class="btn-submit">Sign In</button>

            <div class="auth-footer">
                <a href="register.php">Create account</a>
                <a href="forgot_password.php" class="otp-link">Forgot password (Email OTP)?</a>
            </div>
        </form>
    </div>
</div>
<script src="<?= htmlspecialchars(driveeasy_asset('assets/js/responsiveness.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>