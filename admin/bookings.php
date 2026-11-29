<?php
require_once __DIR__ . '/../config/db.php';
require_role(['admin']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_booking_status'])) {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid CSRF token.";
    } else {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $newStatus = (string)($_POST['status'] ?? '');
        $allowed   = ['pending', 'confirmed', 'completed', 'cancelled'];

        if ($bookingId <= 0 || !in_array($newStatus, $allowed, true)) {
            $error = "Invalid booking or status selection.";
        } else {
            try {
                run_in_transaction($conn, function (mysqli $db) use ($bookingId, $newStatus) {
                    $stmt = $db->prepare("SELECT car_id, status FROM bookings WHERE booking_id = ? FOR UPDATE");
                    $stmt->bind_param('i', $bookingId);
                    $stmt->execute();
                    $booking = $stmt->get_result()->fetch_assoc();
                    $stmt->close();

                    if (!$booking) {
                        throw new RuntimeException("Booking #$bookingId not found.");
                    }

                    $upd = $db->prepare("UPDATE bookings SET status = ? WHERE booking_id = ?");
                    $upd->bind_param('si', $newStatus, $bookingId);
                    $upd->execute();
                    $upd->close();

                    $carId = (int)($booking['car_id'] ?? 0);
                    if ($carId > 0) {
                        $carStatus = in_array($newStatus, ['completed', 'cancelled'], true) ? 'available' : 'rented';
                        $cUpd = $db->prepare("UPDATE cars SET status = ? WHERE car_id = ?");
                        $cUpd->bind_param('si', $carStatus, $carId);
                        $cUpd->execute();
                        $cUpd->close();
                    }

                    log_action($db, 'UPDATE_BOOKING_STATUS', "Booking #$bookingId set to '$newStatus' (Car #$carId)");
                });
                $message = "Booking #$bookingId updated to '$newStatus'.";
            } catch (Throwable $e) {
                $error = $e->getMessage();
            }
        }
    }
}

$bookings = [];
$res = $conn->query("SELECT * FROM bookings ORDER BY booking_id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $bookings[] = $row;
    }
}
$token = csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DriveEasy | Manage Bookings</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h3 class="fw-bold mb-0">Booking Workflow Management</h3>
        <div class="d-flex gap-2">
            <a href="dashboard.php" class="btn btn-secondary btn-sm">Dashboard</a>
            <a href="reports.php" class="btn btn-outline-dark btn-sm">Reports</a>
            <a href="audit_logs.php" class="btn btn-outline-primary btn-sm">Audit Logs</a>
        </div>
    </div>

    <?php if ($message): ?><div class="alert alert-success"><?= htmlspecialchars($message) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-danger"><?= htmlspecialchars($error) ?></div><?php endif; ?>

    <div class="card p-3 shadow-sm">
        <table class="table table-bordered align-middle">
            <thead class="table-dark">
                <tr><th>ID</th><th>User</th><th>Car</th><th>Pickup</th><th>Return</th><th>Amount (KSh)</th><th>Status</th><th>Action</th></tr>
            </thead>
            <tbody>
                <?php foreach ($bookings as $b): ?>
                <tr>
                    <form method="POST">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token) ?>">
                        <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                        <td><?= (int)$b['booking_id'] ?></td>
                        <td><?= (int)($b['user_id'] ?? 0) ?></td>
                        <td><?= (int)($b['car_id'] ?? 0) ?></td>
                        <td><?= htmlspecialchars((string)($b['pickup_date'] ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string)($b['return_date'] ?? '-')) ?></td>
                        <td><?= number_format((float)($b['total_amount'] ?? 0), 2) ?></td>
                        <td>
                            <select name="status" class="form-select form-select-sm">
                                <?php foreach (['pending', 'confirmed', 'completed', 'cancelled'] as $st): ?>
                                    <option value="<?= $st ?>" <?= (($b['status'] ?? '') === $st) ? 'selected' : '' ?>><?= ucfirst($st) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </td>
                        <td><button type="submit" name="update_booking_status" class="btn btn-primary btn-sm">Update</button></td>
                    </form>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
</body>
</html>