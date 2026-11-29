<?php
require_once __DIR__ . '/../config/db.php';
require_role(['admin']);

$statusFilter = $_GET['status'] ?? 'all';
$allowedStatuses = ['all', 'pending', 'confirmed', 'completed', 'cancelled'];
if (!in_array($statusFilter, $allowedStatuses, true)) {
    $statusFilter = 'all';
}

$sortCol = $_GET['sort'] ?? 'booking_id';
$allowedSorts = [
    'booking_id'   => 'b.booking_id',
    'total_amount' => 'b.total_amount',
    'pickup_date'  => 'b.pickup_date',
    'status'       => 'b.status'
];
$orderBy = $allowedSorts[$sortCol] ?? 'b.booking_id';

$dir = (isset($_GET['dir']) && strtoupper($_GET['dir']) === 'ASC') ? 'ASC' : 'DESC';

// Detect available columns on bookings, users, and cars safely
$rows = [];
$totalAmount = 0.0;

$sql = "SELECT b.*
        FROM bookings b";
if ($statusFilter !== 'all') {
    $sql .= " WHERE b.status = ?";
}
$sql .= " ORDER BY $orderBy $dir";

if ($statusFilter !== 'all') {
    $stmt = $conn->prepare($sql);
    if ($stmt) {
        $stmt->bind_param('s', $statusFilter);
        $stmt->execute();
        $res = $stmt->get_result();
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
        $stmt->close();
    }
} else {
    $res = $conn->query($sql);
    if ($res) {
        while ($r = $res->fetch_assoc()) {
            $rows[] = $r;
        }
    }
}

log_action($conn, 'VIEW_REPORT', "Generated booking report (status=$statusFilter, sort=$sortCol $dir)");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DriveEasy | Official System Report</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css" rel="stylesheet">
    <style>
        @media print {
            .no-print { display: none !important; }
            body { background: #fff !important; }
        }
        .brand-mark {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            background: #111827;
            color: #f59e0b;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }
    </style>
</head>
<body class="bg-light p-3 p-md-4">
<div class="container bg-white p-4 rounded shadow-sm">
    <div class="d-flex flex-wrap justify-content-between align-items-center border-bottom pb-3 mb-4 gap-2">
        <div class="d-flex align-items-center gap-3">
            <div class="brand-mark"><i class="fa-solid fa-car-side"></i></div>
            <div>
                <h3 class="mb-0 fw-bold">DriveEasy Car Rental System</h3>
                <div class="text-muted small">
                    Bookings &amp; Revenue Report &bull; Generated: <?= date('D, d M Y H:i:s') ?>
                </div>
            </div>
        </div>
        <div class="no-print d-flex gap-2">
            <button onclick="window.print()" class="btn btn-dark btn-sm">
                <i class="fa-solid fa-print me-1"></i> Print / Export PDF
            </button>
            <a href="dashboard.php" class="btn btn-outline-secondary btn-sm">Dashboard</a>
            <a href="audit_logs.php" class="btn btn-outline-primary btn-sm">Audit Logs</a>
        </div>
    </div>

    <form method="GET" class="row g-2 mb-4 no-print">
        <div class="col-md-4">
            <label class="form-label small fw-semibold">Filter by Status</label>
            <select name="status" class="form-select form-select-sm">
                <?php foreach ($allowedStatuses as $st): ?>
                    <option value="<?= $st ?>" <?= $statusFilter === $st ? 'selected' : '' ?>>
                        <?= ucfirst($st) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label small fw-semibold">Sort By</label>
            <select name="sort" class="form-select form-select-sm">
                <option value="booking_id" <?= $sortCol === 'booking_id' ? 'selected' : '' ?>>Booking ID</option>
                <option value="total_amount" <?= $sortCol === 'total_amount' ? 'selected' : '' ?>>Total Amount</option>
                <option value="pickup_date" <?= $sortCol === 'pickup_date' ? 'selected' : '' ?>>Pickup Date</option>
                <option value="status" <?= $sortCol === 'status' ? 'selected' : '' ?>>Status</option>
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label small fw-semibold">Direction</label>
            <select name="dir" class="form-select form-select-sm">
                <option value="DESC" <?= $dir === 'DESC' ? 'selected' : '' ?>>Descending</option>
                <option value="ASC" <?= $dir === 'ASC' ? 'selected' : '' ?>>Ascending</option>
            </select>
        </div>
        <div class="col-md-3 d-flex align-items-end">
            <button type="submit" class="btn btn-primary btn-sm w-100">
                <i class="fa-solid fa-filter me-1"></i> Apply Filter &amp; Sort
            </button>
        </div>
    </form>

    <div class="table-responsive">
        <table class="table table-bordered table-striped align-middle">
            <thead class="table-dark">
                <tr>
                    <th>#</th>
                    <th>User ID</th>
                    <th>Car ID</th>
                    <th>Pickup Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th class="text-end">Total Amount (KSh)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rows)): ?>
                    <tr><td colspan="7" class="text-center text-muted py-3">No booking records found for this filter.</td></tr>
                <?php else: ?>
                    <?php foreach ($rows as $row):
                        $amt = (float)($row['total_amount'] ?? 0);
                        if (($row['status'] ?? '') !== 'cancelled') {
                            $totalAmount += $amt;
                        }
                    ?>
                    <tr>
                        <td><?= htmlspecialchars((string)($row['booking_id'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($row['user_id'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($row['car_id'] ?? '')) ?></td>
                        <td><?= htmlspecialchars((string)($row['pickup_date'] ?? '-')) ?></td>
                        <td><?= htmlspecialchars((string)($row['return_date'] ?? '-')) ?></td>
                        <td><span class="badge bg-secondary"><?= htmlspecialchars((string)($row['status'] ?? 'pending')) ?></span></td>
                        <td class="text-end"><?= number_format($amt, 2) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot class="table-light fw-bold">
                <tr>
                    <td colspan="6" class="text-end">Total Active/Completed Revenue:</td>
                    <td class="text-end">KSh <?= number_format($totalAmount, 2) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
</body>
</html>