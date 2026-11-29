<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$error = '';
$notice = '';
$fieldErrors = [];
$token = csrf_token();

if (isset($_GET['error']) && $_GET['error'] === 'unauthorized') {
    $error = "Please sign in with an authorized account to access that page.";
}
if (isset($_GET['logged_out'])) {
    $notice = "You have been signed out safely.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $email    = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');

        if (!is_valid_any_email($email)) {
            $fieldErrors['email'] = "Enter a valid email address (e.g. name@example.com).";
        } else {
            $localPart = explode('@', $email)[0] ?? '';
            if (strlen($localPart) < 2 || preg_match('/(.)\1{4,}/i', $localPart)) {
                $fieldErrors['email'] = "Enter a genuine email address (avoid repeated characters).";
            }
        }

        if ($password === '') {
            $fieldErrors['password'] = "Password is required.";
        } elseif (preg_match('/\s/', $password)) {
            $fieldErrors['password'] = "Password cannot contain spaces.";
        } elseif (strlen($password) < 6) {
            $fieldErrors['password'] = "Password must be at least 6 characters.";
        }

        if (empty($fieldErrors)) {
            $stmt = $conn->prepare("SELECT user_id, full_name, email, password, role FROM users WHERE email = ? LIMIT 1");
            if (!$stmt) {
                $error = "Database query error: " . $conn->error;
            } else {
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($user && password_verify($password, (string)$user['password'])) {
                    session_regenerate_id(true);

                    $uid  = (int)$user['user_id'];
                    $role = (string)($user['role'] ?? 'customer');
                    $name = (string)($user['full_name'] ?? 'Customer');

                    $_SESSION['user_id']   = $uid;
                    $_SESSION['full_name'] = $name;
                    $_SESSION['user_name'] = $name;
                    $_SESSION['email']     = (string)$user['email'];
                    $_SESSION['role']      = $role;

                    if ($role === 'admin') {
                        $_SESSION['admin_id']   = $uid;
                        $_SESSION['admin_name'] = $name;
                        log_action($conn, 'ADMIN_LOGIN', "Admin signed in: {$user['email']}", $uid);
                        header("Location: admin/dashboard.php");
                        exit;
                    }

                    unset($_SESSION['admin_id'], $_SESSION['admin_name']);
                    log_action($conn, 'USER_LOGIN', "Customer signed in: {$user['email']}", $uid);
                    header("Location: my-bookings.php");
                    exit;
                } else {
                    log_action($conn, 'LOGIN_FAILED', "Failed login attempt for email: $email", $user ? (int)$user['user_id'] : null);
                    $error = "Invalid email address or password. Please check your credentials or reset via Email OTP.";
                }
            }
        } else {
            $error = "Please correct the highlighted fields below.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | Sign In</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .auth-shell {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 44px 20px;
        }
        .auth-split {
            width: 100%;
            max-width: 900px;
            background: #ffffff;
            border-radius: 18px;
            overflow: hidden;
            display: grid;
            grid-template-columns: 5fr 7fr;
            box-shadow: 0 22px 50px rgba(7, 20, 38, 0.10);
            border: 1px solid #e6e1d6;
        }
        .auth-brand-panel {
            background: linear-gradient(155deg, #071426 0%, #0f294a 65%, #163a66 100%);
            color: #ffffff;
            padding: 40px 34px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 28px;
        }
        .auth-pill {
            display: inline-block;
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
            padding: 5px 12px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 14px;
        }
        .auth-brand-panel h2 {
            font-size: 1.75rem;
            font-weight: 800;
            line-height: 1.2;
            margin-bottom: 12px;
        }
        .auth-brand-panel p {
            color: #cbd5e1;
            font-size: 0.94rem;
            line-height: 1.55;
        }
        .auth-perks {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 14px;
            margin-top: 24px;
        }
        .auth-perks li {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            font-size: 0.9rem;
            color: #e2e8f0;
        }
        .auth-perk-dot {
            width: 20px;
            height: 20px;
            border-radius: 999px;
            background: rgba(245, 158, 11, 0.2);
            color: #fbbf24;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 800;
            flex-shrink: 0;
            margin-top: 2px;
        }
        .auth-brand-foot {
            border-top: 1px solid rgba(255, 255, 255, 0.12);
            padding-top: 16px;
            font-size: 0.82rem;
            color: #94a3b8;
        }
        .auth-form-panel {
            padding: 40px 38px;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .auth-title {
            font-size: 1.7rem;
            font-weight: 800;
            color: #071426;
            margin-bottom: 4px;
            letter-spacing: -0.02em;
        }
        .auth-sub {
            color: #64748b;
            font-size: 0.92rem;
            margin-bottom: 24px;
        }
        .de-field {
            margin-bottom: 18px;
        }
        .de-field label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.86rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .de-label-link {
            font-size: 0.8rem;
            font-weight: 700;
            color: #b45309;
            text-decoration: none;
        }
        .de-label-link:hover { text-decoration: underline; }
        .de-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }
        .de-input-wrap input {
            width: 100%;
            padding: 11px 40px 11px 13px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.95rem;
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }
        .de-input-wrap input.is-valid {
            border-color: #16a34a;
            background-color: #f8fffb;
        }
        .de-input-wrap input.is-invalid {
            border-color: #dc2626;
            background-color: #fffafa;
            box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.10);
        }
        .de-status-icon {
            position: absolute;
            right: 12px;
            font-size: 0.9rem;
            font-weight: 800;
            pointer-events: none;
            display: none;
        }
        .de-status-icon.ok {
            display: inline;
            color: #16a34a;
        }
        .de-field-error {
            display: none;
            color: #b91c1c;
            font-size: 0.8rem;
            font-weight: 600;
            margin-top: 5px;
        }
        .de-field-error.visible {
            display: block;
        }
        .de-check-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            margin: 6px 0 20px;
            font-size: 0.85rem;
            color: #475569;
        }
        .de-check-label {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            font-weight: 500;
        }
        .de-check-label input[type="checkbox"] {
            width: 16px;
            height: 16px;
            accent-color: #071426;
            cursor: pointer;
            padding: 0;
        }
        .de-alert-err {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 600;
        }
        .de-alert-ok {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 600;
        }
        .de-submit-btn {
            width: 100%;
            padding: 13px 20px;
            font-size: 0.98rem;
            border-radius: 10px;
            transition: transform 0.1s ease, background-color 0.15s ease;
        }
        .de-submit-btn:active { transform: scale(0.99); }
        .auth-footer-links {
            margin-top: 22px;
            padding-top: 16px;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.86rem;
        }
        .auth-footer-links a {
            color: #071426;
            font-weight: 700;
            text-decoration: none;
        }
        .auth-footer-links a:hover { text-decoration: underline; }
        @media (max-width: 780px) {
            .auth-split { grid-template-columns: 1fr; }
            .auth-brand-panel { padding: 28px 24px; }
            .auth-form-panel { padding: 28px 24px; }
        }
    </style>
</head>
<body>
<header class="de-topbar">
    <div class="de-container de-nav-wrap">
        <a class="de-logo" href="index.php">Drive<span>Easy</span></a>
        <nav class="de-links">
            <a href="index.php">Home</a>
            <a href="cars.php">Our Cars</a>
            <a href="contact.php">Contact</a>
            <a href="help.php">Help</a>
        </nav>
        <div class="de-actions">
            <a href="login.php" class="de-btn-ghost">Login</a>
            <a href="register.php" class="de-btn-amber">Sign Up</a>
        </div>
    </div>
</header>

<main class="auth-shell">
    <section class="auth-split">
        <aside class="auth-brand-panel">
            <div>
                <span class="auth-pill">Welcome Back</span>
                <h2>Pick Up Right Where You Left Off.</h2>
                <p>Sign in to view your upcoming reservations, check pickup dates, or book another vehicle in seconds.</p>

                <ul class="auth-perks">
                    <li><span class="auth-perk-dot">&#10003;</span><span>Track booking confirmations and payment receipts</span></li>
                    <li><span class="auth-perk-dot">&#10003;</span><span>Protected sessions with CSRF &amp; encrypted credentials</span></li>
                    <li><span class="auth-perk-dot">&#10003;</span><span>Instant 6-digit Email OTP self-service password reset</span></li>
                </ul>
            </div>
            <div class="auth-brand-foot">
                Need support? Call <strong>+254 700 000 000</strong> or open the <a href="help.php" style="color:#fbbf24;text-decoration:none;font-weight:600;">User Manual</a>.
            </div>
        </aside>

        <div class="auth-form-panel">
            <h1 class="auth-title">Sign In</h1>
            <p class="auth-sub">Enter your registered email and password to access DriveEasy.</p>

            <?php if ($notice !== ''): ?>
                <div class="de-alert-ok" role="status"><?= htmlspecialchars($notice, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($error !== ''): ?>
                <div class="de-alert-err" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form method="POST" id="loginForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                <div class="de-field">
                    <label for="email"><span>Email Address</span></label>
                    <div class="de-input-wrap">
                        <input type="email" id="email" name="email" autocomplete="email"
                               value="<?= htmlspecialchars((string)($_POST['email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="you@example.com"
                               class="<?= isset($fieldErrors['email']) ? 'is-invalid' : '' ?>" required>
                        <span class="de-status-icon" aria-hidden="true">&#10003;</span>
                    </div>
                    <small class="de-field-error <?= isset($fieldErrors['email']) ? 'visible' : '' ?>" data-error-for="email">
                        <?= htmlspecialchars($fieldErrors['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </small>
                </div>

                <div class="de-field">
                    <label for="password">
                        <span>Password</span>
                        <a href="auth/forgot_password.php" class="de-label-link">Forgot password (OTP)?</a>
                    </label>
                    <div class="de-input-wrap">
                        <input type="password" id="password" name="password" autocomplete="current-password"
                               placeholder="Enter your password"
                               class="<?= isset($fieldErrors['password']) ? 'is-invalid' : '' ?>" required>
                    </div>
                    <small class="de-field-error <?= isset($fieldErrors['password']) ? 'visible' : '' ?>" data-error-for="password">
                        <?= htmlspecialchars($fieldErrors['password'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </small>
                </div>

                <div class="de-check-row">
                    <label class="de-check-label" for="remember_email">
                        <input type="checkbox" id="remember_email" name="remember_email">
                        <span>Remember my email on this device</span>
                    </label>
                </div>

                <button type="submit" class="de-btn-dark de-submit-btn" id="submitBtn">Sign In</button>

                <div class="auth-footer-links">
                    <span>New to DriveEasy? <a href="register.php">Create Account</a></span>
                    <a href="admin/login.php" style="color:#64748b;font-weight:600;">Admin Portal &rarr;</a>
                </div>
            </form>
        </div>
    </section>
</main>

<footer class="de-footer">
    <div class="de-container de-footer-grid">
        <div>
            <h4>Drive<span style="color:#f59e0b;">Easy</span></h4>
            <p>Your journey, our priority. Rent your perfect car with ease.</p>
        </div>
        <div>
            <h4>Quick Links</h4>
            <a href="index.php">Home</a>
            <a href="cars.php">Our Cars</a>
            <a href="help.php">User Manual &amp; Help</a>
        </div>
        <div>
            <h4>Contact Us</h4>
            <p>Email: info@driveeasy.com</p>
            <p>Phone: +254 700 000 000</p>
            <p>Location: Nairobi, Kenya</p>
        </div>
    </div>
</footer>

<script src="<?= htmlspecialchars(driveeasy_asset('assets/js/responsiveness.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
<script src="<?= htmlspecialchars(driveeasy_asset('assets/js/auth-validation.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>