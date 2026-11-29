<?php
require_once __DIR__ . '/../config/db.php';

$message = '';
$error = '';
$devOtpNotice = '';
$token = csrf_token();

if (isset($_GET['reset_session'])) {
    unset($_SESSION['pwd_reset_otp']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $step = $_POST['step'] ?? 'request_otp';

        if ($step === 'request_otp') {
            $email = strtolower(trim($_POST['email'] ?? ''));

            if (!is_valid_any_email($email)) {
                $error = "Please enter a valid email address.";
            } else {
                $stmt = $conn->prepare("SELECT user_id, full_name, email FROM users WHERE email = ? LIMIT 1");
                $stmt->bind_param('s', $email);
                $stmt->execute();
                $user = $stmt->get_result()->fetch_assoc();
                $stmt->close();

                if ($user) {
                    $otpCode   = (string)random_int(100000, 999999);
                    $expiresAt = time() + 600; // 10 minutes
                    $_SESSION['pwd_reset_otp'] = [
                        'user_id'    => (int)$user['user_id'],
                        'email'      => (string)$user['email'],
                        'otp_hash'   => password_hash($otpCode, PASSWORD_DEFAULT),
                        'expires_at' => $expiresAt,
                        'attempts'   => 0
                    ];

                    $subject = "DriveEasy Password Reset OTP";
                    $body    = "Hello " . ($user['full_name'] ?? 'User') . ",\n\nYour DriveEasy password reset OTP is: $otpCode\nThis code expires in 10 minutes.";
                    $headers = "From: noreply@driveeasy.local\r\nContent-Type: text/plain; charset=UTF-8";
                    $mailSent = @mail($user['email'], $subject, $body, $headers);

                    log_action($conn, 'OTP_SENT', "Password reset OTP generated for {$user['email']}", (int)$user['user_id']);

                    if ($mailSent) {
                        $message = "A 6-digit OTP has been sent to " . htmlspecialchars($user['email']) . ". Enter it below within 10 minutes.";
                    } else {
                        $message = "OTP generated for " . htmlspecialchars($user['email']) . " (valid for 10 minutes).";
                        $devOtpNotice = "Local XAMPP Mail Notice: SMTP is not configured, so your test OTP is <strong>$otpCode</strong>.";
                    }
                } else {
                    $error = "No account found with that email address.";
                    log_action($conn, 'OTP_REQUEST_FAILED', "Password reset OTP requested for unknown email: $email");
                }
            }
        } elseif ($step === 'verify_reset') {
            $submittedOtp = trim((string)($_POST['otp_code'] ?? ''));
            $newPassword  = (string)($_POST['new_password'] ?? '');
            $confirmPass  = (string)($_POST['confirm_password'] ?? '');
            $resetState   = $_SESSION['pwd_reset_otp'] ?? null;

            if (!$resetState) {
                $error = "Please request a new OTP first.";
            } elseif (time() > (int)$resetState['expires_at']) {
                unset($_SESSION['pwd_reset_otp']);
                $error = "Your OTP has expired. Please request a new OTP.";
            } elseif ((int)$resetState['attempts'] >= 5) {
                unset($_SESSION['pwd_reset_otp']);
                $error = "Too many invalid OTP attempts. Please request a new OTP.";
            } elseif (!preg_match('/^\d{6}$/', $submittedOtp)) {
                $_SESSION['pwd_reset_otp']['attempts']++;
                $error = "OTP must be a 6-digit number.";
            } elseif (!password_verify($submittedOtp, (string)$resetState['otp_hash'])) {
                $_SESSION['pwd_reset_otp']['attempts']++;
                $error = "Incorrect OTP code. Please try again.";
            } elseif ((strlen($newPassword) < 6 || strlen($newPassword) > 8)) {
                $error = "New password must be 6–8 characters long.";
            } elseif ($newPassword !== $confirmPass) {
                $error = "New password and confirmation do not match.";
            } else {
                $uid  = (int)$resetState['user_id'];
                $em   = (string)$resetState['email'];
                $hash = password_hash($newPassword, PASSWORD_DEFAULT);

                $upd = $conn->prepare("UPDATE users SET password = ? WHERE user_id = ?");
                $upd->bind_param('si', $hash, $uid);
                $upd->execute();
                $upd->close();

                unset($_SESSION['pwd_reset_otp']);
                log_action($conn, 'PASSWORD_RESET_OTP', "Password reset via email OTP for $em", $uid);
                $message = "Password updated successfully for " . htmlspecialchars($em) . ". You can now log in.";
            }
        }
    }
}

$activeReset = $_SESSION['pwd_reset_otp'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DriveEasy | Self Password Reset (Email OTP)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container" style="max-width: 450px;">
    <div class="card shadow-sm border-0 p-4">
        <h4 class="fw-bold mb-1">Self Password Reset</h4>
        <p class="text-muted small mb-3">Verify your registered email using a 6-digit One-Time Password (OTP).</p>

        <?php if ($message): ?><div class="alert alert-success py-2"><?= $message ?></div><?php endif; ?>
        <?php if ($devOtpNotice): ?><div class="alert alert-info py-2 small"><?= $devOtpNotice ?></div><?php endif; ?>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>

        <?php if (!$activeReset): ?>
            <form method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                <input type="hidden" name="step" value="request_otp">
                <div class="mb-3">
                    <label class="form-label">Registered Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="you@example.com" required>
                </div>
                <button type="submit" class="btn btn-warning w-100 mb-2">Send Email OTP</button>
                <div class="text-center small"><a href="login.php">Back to Login</a></div>
            </form>
        <?php else: ?>
            <form method="POST" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                <input type="hidden" name="step" value="verify_reset">
                <div class="mb-2 small text-muted">
                    Verifying email: <strong><?= htmlspecialchars((string)$activeReset['email']) ?></strong>
                </div>
                <div class="mb-2">
                    <label class="form-label">6-Digit Email OTP</label>
                    <input type="text" name="otp_code" maxlength="6" pattern="\d{6}" class="form-control" placeholder="123456" required>
                </div>
                <div class="mb-2">
                    <label class="form-label">New Password (6–8 characters)</label>
                    <input type="password" name="new_password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-success w-100 mb-2">Verify OTP &amp; Reset Password</button>
                <div class="d-flex justify-content-between small">
                    <a href="forgot_password.php?reset_session=1">Use a different email / resend</a>
                    <a href="login.php">Back to Login</a>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>
<script src="<?= htmlspecialchars(driveeasy_asset('assets/js/responsiveness.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>