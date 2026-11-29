<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

$error = '';
$success = '';
$fieldErrors = [];
$token = csrf_token();

function de_has_sequential_digits(string $digits, int $runLen = 6): bool {
    $asc = '0123456789';
    $desc = '9876543210';
    $len = strlen($digits);
    for ($i = 0; $i <= $len - $runLen; $i++) {
        $slice = substr($digits, $i, $runLen);
        if (str_contains($asc, $slice) || str_contains($desc, $slice)) {
            return true;
        }
    }
    return false;
}

function de_is_valid_kenyan_or_intl_phone(string $phone): bool {
    $clean = preg_replace('/[\s\-()]+/', '', trim($phone)) ?? '';
    $digits = preg_replace('/\D/', '', $clean) ?? '';

    if ($digits === '' || preg_match('/(\d)\1{6,}/', $digits) || de_has_sequential_digits($digits, 6)) {
        return false;
    }

    // Kenyan local mobile: 07XXXXXXXX or 010/011XXXXXXX (10 digits)
    if (preg_match('/^(07\d{8}|01[01]\d{7})$/', $clean)) {
        return true;
    }
    // Kenyan international mobile: +2547XXXXXXXX / 2547XXXXXXXX / +2541[01]XXXXXXX
    if (preg_match('/^\+?254(7\d{8}|1[01]\d{7})$/', $clean)) {
        return true;
    }
    // Other valid international E.164 format (+ followed by 10-15 digits, not +254)
    if (preg_match('/^\+(?!254)[1-9]\d{9,14}$/', $clean)) {
        return true;
    }
    return false;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $fullName    = preg_replace('/\s+/', ' ', trim((string)($_POST['full_name'] ?? ''))) ?? '';
        $email       = strtolower(trim((string)($_POST['email'] ?? '')));
        $phone       = trim((string)($_POST['phone'] ?? ''));
        $password    = (string)($_POST['password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');
        $agreeTerms  = isset($_POST['agree_terms']);

        // Full Name validation
        $words = $fullName !== '' ? explode(' ', $fullName) : [];
        if ($fullName === '' || !preg_match("/^[A-Za-z]+(?:[\s'\-][A-Za-z]+)*$/", $fullName)) {
            $fieldErrors['full_name'] = "Use letters only (no numbers or symbols).";
        } elseif (preg_match('/(.)\1{2,}/i', str_replace(' ', '', $fullName))) {
            $fieldErrors['full_name'] = "Enter a real full name without repeated characters.";
        } elseif (count($words) < 2 || strlen($words[0]) < 2 || strlen($words[1]) < 2) {
            $fieldErrors['full_name'] = "Enter both your first and last name (at least 2 letters each).";
        } elseif (strlen($fullName) > 60) {
            $fieldErrors['full_name'] = "Full name must be 60 characters or fewer.";
        }

        // Email validation (universal RFC + anti-gibberish check)
        if (!is_valid_any_email($email)) {
            $fieldErrors['email'] = "Enter a valid email address (e.g. name@example.com).";
        } else {
            $localPart = explode('@', $email)[0] ?? '';
            if (strlen($localPart) < 2 || preg_match('/(.)\1{4,}/i', $localPart)) {
                $fieldErrors['email'] = "Enter a genuine email address (avoid repeated characters).";
            }
        }

        // Phone validation
        if (!de_is_valid_kenyan_or_intl_phone($phone)) {
            $fieldErrors['phone'] = "Enter a valid Kenyan mobile number (e.g. 0712 845 920 or +254 712 845 920).";
        }

        // Password validation (strict 6-8 characters + complexity)
        if (strlen($password) < 6 || strlen($password) > 8) {
            $fieldErrors['password'] = "Password must be 6–8 characters long.";
        } elseif (preg_match('/\s/', $password)) {
            $fieldErrors['password'] = "Password cannot contain spaces.";
        } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
            $fieldErrors['password'] = "Include at least one letter and one number.";
        } elseif (preg_match('/(.)\1{3,}/', $password)) {
            $fieldErrors['password'] = "Avoid repeating the same character 4+ times.";
        }

        // Confirm password
        if ($confirmPass === '' || $confirmPass !== $password) {
            $fieldErrors['confirm_password'] = "Passwords do not match.";
        }

        // Terms agreement
        if (!$agreeTerms) {
            $fieldErrors['agree_terms'] = "You must agree to the rental terms to create an account.";
        }

        if (empty($fieldErrors)) {
            $formattedName = ucwords(strtolower($fullName));
            $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
            if (!$check) {
                $error = "Database query error: " . $conn->error;
            } else {
                $check->bind_param('s', $email);
                $check->execute();
                $exists = $check->get_result()->fetch_assoc();
                $check->close();

                if ($exists) {
                    $fieldErrors['email'] = "An account with that email address already exists.";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);
                    $role = 'customer';
                    $ins = $conn->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
                    if (!$ins) {
                        $error = "Registration error: " . $conn->error;
                    } else {
                        $ins->bind_param('sssss', $formattedName, $email, $phone, $hash, $role);
                        $ins->execute();
                        $newId = (int)$conn->insert_id;
                        $ins->close();

                        log_action($conn, 'USER_REGISTER', "Registered customer account: $email", $newId);
                        $success = "Welcome, $formattedName! Your account has been created. You can now sign in.";
                        $_POST = [];
                    }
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
    <title>DriveEasy | Create Customer Account</title>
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
            max-width: 920px;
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
            padding: 38px 36px;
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
            margin-bottom: 22px;
        }
        .de-field {
            margin-bottom: 16px;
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
        .de-label-hint {
            font-weight: 500;
            font-size: 0.78rem;
            color: #64748b;
        }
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
        .de-row-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 14px;
        }
        .pwd-meter {
            height: 5px;
            background: #e2e8f0;
            border-radius: 999px;
            overflow: hidden;
            margin-top: 8px;
        }
        .pwd-meter-bar {
            height: 100%;
            width: 0%;
            background: #dc2626;
            transition: width 0.2s ease, background-color 0.2s ease;
        }
        .pwd-checks {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            margin-top: 7px;
        }
        .pwd-chip {
            font-size: 0.74rem;
            font-weight: 600;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #64748b;
            border: 1px solid #e2e8f0;
        }
        .pwd-chip.met {
            background: #ecfdf5;
            color: #047857;
            border-color: #a7f3d0;
        }
        .de-check-row {
            display: flex;
            align-items: flex-start;
            gap: 9px;
            margin: 16px 0 18px;
            font-size: 0.85rem;
            color: #475569;
        }
        .de-check-row input[type="checkbox"] {
            width: 17px;
            height: 17px;
            margin-top: 2px;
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
            padding: 12px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.9rem;
            font-weight: 600;
        }
        .de-submit-btn {
            width: 100%;
            padding: 13px 20px;
            font-size: 0.98rem;
            border-radius: 10px;
            transition: transform 0.1s ease, background-color 0.15s ease;
        }
        .de-submit-btn:active {
            transform: scale(0.99);
        }
        .auth-footer-links {
            margin-top: 20px;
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
            .de-row-2 { grid-template-columns: 1fr; gap: 0; }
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
                <span class="auth-pill">Customer Portal</span>
                <h2>Book Your Next Ride in Minutes.</h2>
                <p>Join DriveEasy to check real-time vehicle availability, lock in daily rates, and manage your reservations from any device.</p>

                <ul class="auth-perks">
                    <li><span class="auth-perk-dot">&#10003;</span><span>Instant online reservations with transparent KSh pricing</span></li>
                    <li><span class="auth-perk-dot">&#10003;</span><span>Well-maintained SUVs, sedans, and family cars across Nairobi</span></li>
                    <li><span class="auth-perk-dot">&#10003;</span><span>Self-service 6-digit Email OTP account recovery</span></li>
                </ul>
            </div>
            <div class="auth-brand-foot">
                Need help? Call <strong>+254 700 000 000</strong> or visit our <a href="help.php" style="color:#fbbf24;text-decoration:none;font-weight:600;">User Manual</a>.
            </div>
        </aside>

        <div class="auth-form-panel">
            <h1 class="auth-title">Create Account</h1>
            <p class="auth-sub">Enter your details below to start booking with DriveEasy.</p>

            <?php if ($error !== ''): ?>
                <div class="de-alert-err" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="de-alert-ok" role="status">
                    <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                    <a href="login.php" style="color:#065f46;text-decoration:underline;margin-left:6px;">Go to Login &rarr;</a>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">

                <div class="de-field">
                    <label for="full_name">
                        <span>Full Name</span>
                        <span class="de-label-hint">First &amp; Last name</span>
                    </label>
                    <div class="de-input-wrap">
                        <input type="text" id="full_name" name="full_name" autocomplete="name"
                               value="<?= htmlspecialchars((string)($_POST['full_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="e.g. George Muigai"
                               class="<?= isset($fieldErrors['full_name']) ? 'is-invalid' : '' ?>" required>
                        <span class="de-status-icon" aria-hidden="true">&#10003;</span>
                    </div>
                    <small class="de-field-error <?= isset($fieldErrors['full_name']) ? 'visible' : '' ?>" data-error-for="full_name">
                        <?= htmlspecialchars($fieldErrors['full_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                    </small>
                </div>

                <div class="de-row-2">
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
                        <label for="phone">
                            <span>Phone Number</span>
                            <span class="de-label-hint">Kenya / Intl</span>
                        </label>
                        <div class="de-input-wrap">
                            <input type="tel" id="phone" name="phone" autocomplete="tel"
                                   value="<?= htmlspecialchars((string)($_POST['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"
                                   placeholder="0712 845 920"
                                   class="<?= isset($fieldErrors['phone']) ? 'is-invalid' : '' ?>" required>
                            <span class="de-status-icon" aria-hidden="true">&#10003;</span>
                        </div>
                        <small class="de-field-error <?= isset($fieldErrors['phone']) ? 'visible' : '' ?>" data-error-for="phone">
                            <?= htmlspecialchars($fieldErrors['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </small>
                    </div>
                </div>

                <div class="de-row-2">
                    <div class="de-field">
                        <label for="password">
                            <span>Password</span>
                            <span class="de-label-hint" id="pwdCounter">0/8</span>
                        </label>
                        <div class="de-input-wrap">
                            <input type="password" id="password" name="password" autocomplete="new-password"
                                   minlength="6" maxlength="8" placeholder="6–8 characters"
                                   class="<?= isset($fieldErrors['password']) ? 'is-invalid' : '' ?>" required>
                        </div>
                        <div class="pwd-meter" aria-hidden="true"><div class="pwd-meter-bar" id="pwdMeterBar"></div></div>
                        <div class="pwd-checks">
                            <span class="pwd-chip" id="chipLen">6–8 chars</span>
                            <span class="pwd-chip" id="chipLetter">Letter</span>
                            <span class="pwd-chip" id="chipNum">Number</span>
                        </div>
                        <small class="de-field-error <?= isset($fieldErrors['password']) ? 'visible' : '' ?>" data-error-for="password">
                            <?= htmlspecialchars($fieldErrors['password'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </small>
                    </div>

                    <div class="de-field">
                        <label for="confirm_password"><span>Confirm Password</span></label>
                        <div class="de-input-wrap">
                            <input type="password" id="confirm_password" name="confirm_password" autocomplete="new-password"
                                   minlength="6" maxlength="8" placeholder="Re-enter password"
                                   class="<?= isset($fieldErrors['confirm_password']) ? 'is-invalid' : '' ?>" required>
                        </div>
                        <small class="de-field-error <?= isset($fieldErrors['confirm_password']) ? 'visible' : '' ?>" data-error-for="confirm_password">
                            <?= htmlspecialchars($fieldErrors['confirm_password'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                        </small>
                    </div>
                </div>

                <div class="de-check-row">
                    <input type="checkbox" id="agree_terms" name="agree_terms" <?= isset($_POST['agree_terms']) ? 'checked' : '' ?> required>
                    <label for="agree_terms" style="font-weight:500;cursor:pointer;">
                        I confirm my details are accurate and agree to DriveEasy's <a href="help.php" style="color:#071426;font-weight:700;">rental guidelines</a>.
                    </label>
                </div>
                <small class="de-field-error <?= isset($fieldErrors['agree_terms']) ? 'visible' : '' ?>" data-error-for="agree_terms" style="margin-top:-12px;margin-bottom:14px;">
                    <?= htmlspecialchars($fieldErrors['agree_terms'] ?? '', ENT_QUOTES, 'UTF-8') ?>
                </small>

                <button type="submit" class="de-btn-dark de-submit-btn" id="submitBtn">Create Account</button>

                <div class="auth-footer-links">
                    <span>Already have an account? <a href="login.php">Sign In</a></span>
                    <a href="auth/forgot_password.php" style="color:#b45309;">Reset Password (OTP)</a>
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