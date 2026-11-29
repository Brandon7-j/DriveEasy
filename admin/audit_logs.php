<?php
require_once __DIR__ . '/../config/db.php';
require_role(['admin', 'super_admin']);

$actionFilter = trim($_GET['action'] ?? '');
$sql = "SELECT a.log_id, a.user_id, a.action, a.details, a.ip_address, a.created_at, u.full_name, u.role
        FROM audit_logs a
        LEFT JOIN users u ON a.user_id = u.user_id";

if ($actionFilter !== '') {
    $sql .= " WHERE a.action = ?";
}
$sql .= " ORDER BY a.created_at DESC LIMIT 200";

$logs = [];
if ($actionFilter !== '') {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $actionFilter);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $logs[] = $row;
    }
    $stmt->close();
} else {
    $res = $conn->query($sql);
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $logs[] = $row;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DriveEasy | Audit Logs</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">System Audit Trail</h3>
        <a href="dashboard.php" class="btn btn-secondary btn-sm">Back to Admin</a>
    </div>
    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-4">
            <select name="action" class="form-select">
                <option value="">All Actions</option>
                <option value="LOGIN_SUCCESS" <?= $actionFilter==='LOGIN_SUCCESS'?'selected':'' ?>>LOGIN_SUCCESS</option>
                <option value="LOGIN_FAILED" <?= $actionFilter==='LOGIN_FAILED'?'selected':'' ?>>LOGIN_FAILED</option>
                <option value="CREATE_BOOKING" <?= $actionFilter==='CREATE_BOOKING'?'selected':'' ?>>CREATE_BOOKING</option>
                <option value="ADD_VEHICLE" <?= $actionFilter==='ADD_VEHICLE'?'selected':'' ?>>ADD_VEHICLE</option>
                <option value="UPDATE_VEHICLE" <?= $actionFilter==='UPDATE_VEHICLE'?'selected':'' ?>>UPDATE_VEHICLE</option>
                <option value="DELETE_VEHICLE" <?= $actionFilter==='DELETE_VEHICLE'?'selected':'' ?>>DELETE_VEHICLE</option>
            </select>
        </div>
        <div class="col-md-2"><button type="submit" class="btn btn-dark">Filter</button></div>
    </form>
    <div class="card p-3 shadow-sm">
        <table class="table table-sm table-striped">
            <thead class="table-dark">
                <tr><th>Time</th><th>Actor</th><th>Role</th><th>Action</th><th>Details</th><th>IP</th></tr>
            </thead>
            <tbody>
                <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?= htmlspecialchars($l['created_at']) ?></td>
                    <td><?= htmlspecialchars($l['full_name'] ?? 'Guest/System') ?></td>
                    <td><?= htmlspecialchars($l['role'] ?? '-') ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($l['action']) ?></span></td>
                    <td><?= htmlspecialchars($l['details']) ?></td>
                    <td><?= htmlspecialchars($l['ip_address']) ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>
