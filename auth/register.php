<?php
require_once __DIR__ . '/../config/db.php';

$error = '';
$success = '';
$token = csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $email    = strtolower(trim($_POST['email'] ?? ''));
        $phone    = trim($_POST['phone'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if (strlen($fullName) < 2 || !is_valid_any_email($email) || strlen($phone) < 9 || strlen($password) < 6) {
            $error = "Enter a valid name, any valid email address, phone number (9+ digits), and password (6+ chars).";
        } else {
            $check = $conn->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
            $check->bind_param('s', $email);
            $check->execute();
            $exists = $check->get_result()->fetch_assoc();
            $check->close();

            if ($exists) {
                $error = "An account with that email already exists.";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $role = 'customer';
                $ins = $conn->prepare("INSERT INTO users (full_name, email, phone, password, role) VALUES (?, ?, ?, ?, ?)");
                $ins->bind_param('sssss', $fullName, $email, $phone, $hash, $role);
                $ins->execute();
                $newId = (int)$conn->insert_id;
                $ins->close();

                log_action($conn, 'USER_REGISTER', "Registered customer account with email: $email", $newId);
                $success = "Account created for $email. You can now sign in.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DriveEasy | Register</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
<div class="container" style="max-width: 440px;">
    <div class="card shadow-sm border-0 p-4">
        <h3 class="fw-bold mb-1">Customer Registration</h3>
        <p class="text-muted small mb-3">Supports all standard email domains (.com, .ke, .org, .edu, etc.).</p>
        <?php if ($error): ?><div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success py-2"><?= htmlspecialchars($success) ?></div><?php endif; ?>
        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
            <div class="mb-2">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
            </div>
            <div class="mb-2">
                <label class="form-label">Email Address (Any Valid Email)</label>
                <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" placeholder="name@example.com or name@domain.co.ke" required>
            </div>
            <div class="mb-2">
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" class="form-control" value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Password (min 6 characters)</label>
                <input type="password" name="password" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 mb-2">Register</button>
            <div class="text-center small"><a href="login.php">Already have an account? Login</a></div>
        </form>
    </div>
</div>
<script src="<?= htmlspecialchars(driveeasy_asset('assets/js/responsiveness.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>