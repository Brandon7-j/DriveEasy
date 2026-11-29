<?php
require_once __DIR__ . '/../config/db.php';
require_role(['admin']);

$message = '';$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_user'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid CSRF token.";
    } else {
        $targetId = (int)($_POST['user_id'] ?? 0);
        $role     = ($_POST['role'] ?? 'customer') === 'admin' ? 'admin' : 'customer';

        if ($targetId <= 0) {$error = "Invalid user selected.";
        } else {
            $stmt =$conn->prepare("UPDATE users SET role = ? WHERE user_id = ?");
            $stmt->bind_param('si', $role,$targetId);
            $stmt->execute();$stmt->close();

            log_action($conn, 'ADMIN_USER_ROLE', "Updated role=$role for user_id=$targetId");
            $message = "User #$targetId role updated to '$role'. Users reset their own passwords via Email OTP.";
        }
    }
}

$users = [];
$res =$conn->query("SELECT user_id, full_name, email, phone, role, created_at FROM users ORDER BY user_id ASC");
if ($res) {
    while ($row =$res->fetch_assoc()) {
        $users[] =$row;
    }
}
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DriveEasy | User &amp; Role Administration</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<header class="de-topbar">
    <div class="de-container de-nav-wrap">
        <a class="de-logo" href="../index.php">Drive<span>Easy</span></a>
        <nav class="de-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="bookings.php">Bookings</a>
            <a href="reports.php">Reports</a>
            <a href="audit_logs.php">Audit Logs</a>
        </nav>
    </div>
</header>

<main class="de-section">
    <div class="de-container">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;flex-wrap:wrap;gap:12px;">
            <h1 class="de-section-title" style="margin-bottom:0;">Users &amp; Role Profiles</h1>
            <a href="dashboard.php" class="de-btn-dark">Back to Dashboard</a>
        </div>

        <?php if ($message): ?>
            <div style="background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;padding:12px 14px;border-radius:8px;margin-bottom:16px;">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div style="background:#fef2f2;color:#991b1b;border:1px solid #fecaca;padding:12px 14px;border-radius:8px;margin-bottom:16px;">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>

        <div class="de-card" style="padding:0;overflow-x:auto;">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Role</th>
                        <th>Password Reset</th>
                        <th>Save</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as$u): ?>
                    <tr>
                        <form method="POST">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="user_id" value="<?= (int)$u['user_id'] ?>">
                            <td><?= (int)$u['user_id'] ?></td>
                            <td><?= htmlspecialchars((string)$u['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)$u['email'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars((string)$u['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <select name="role">
                                    <option value="customer" <?= (($u['role'] ?? '') === 'customer') ? 'selected' : '' ?>>Customer</option>
                                    <option value="admin" <?= (($u['role'] ?? '') === 'admin') ? 'selected' : '' ?>>Admin</option>
                                </select>
                            </td>
                            <td style="color:#64748b;font-size:0.88rem;">Self-service Email OTP only</td>
                            <td><button type="submit" name="update_user" class="de-btn-dark" style="padding:8px 14px;font-size:0.88rem;">Save</button></td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</main>

<script src="<?= htmlspecialchars(driveeasy_asset('assets/js/responsiveness.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>