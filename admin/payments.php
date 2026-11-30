<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

if (!isset($_SESSION['admin_id']) && (($_SESSION['role'] ?? '') !== 'admin')) {
    header('Location: login.php?error=unauthorized');
    exit;
}

$payments = [];
$sql = "
    SELECT
        p.*,
        u.full_name AS customer_name,
        u.email AS customer_email
    FROM payments p
    LEFT JOIN bookings b ON p.booking_id = b.booking_id
    LEFT JOIN users u ON b.user_id = u.user_id
    ORDER BY p.payment_id DESC
";

try {
    $res = $conn->query($sql);
} catch (Throwable $e) {
    $res = $conn->query("SELECT * FROM payments ORDER BY payment_id DESC");
}

if ($res) {
    while ($row = $res->fetch_assoc()) {
        $payments[] = $row;
    }
    $res->free();
}

$totalPaid = 0.0;
foreach ($payments as $pRow) {
    $st = strtolower((string)($pRow['status'] ?? $pRow['payment_status'] ?? ''));
    if ($st === 'paid' || $st === 'completed' || $st === 'success' || $st === '') {
        $totalPaid += (float)($pRow['amount'] ?? 0);
    }
}

function de_pay_badge(string $status): string {
    return match (strtolower(trim($status))) {
        'paid', 'completed', 'success' => 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;',
        'failed', 'cancelled', 'refunded' => 'background:#fef2f2;color:#991b1b;border:1px solid #fecaca;',
        default => 'background:#fffbeb;color:#92400e;border:1px solid #fde68a;',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy Admin | Payment Management</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .adm-shell {
            flex: 1;
            max-width: 1180px;
            width: 100%;
            margin: 32px auto 52px;
            padding: 0 20px;
        }
        .adm-top-banner {
            background: linear-gradient(155deg, #071426 0%, #0f294a 68%, #163a66 100%);
            color: #ffffff;
            border-radius: 18px;
            padding: 26px 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            box-shadow: 0 16px 38px rgba(7, 20, 38, 0.12);
            margin-bottom: 22px;
        }
        .adm-pill {
            display: inline-block;
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 8px;
        }
        .adm-top-banner h1 {
            font-size: 1.75rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 4px;
        }
        .adm-top-banner p {
            color: #cbd5e1;
            font-size: 0.92rem;
        }
        .adm-nav-pills {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .adm-nav-pill {
            padding: 8px 14px;
            border-radius: 999px;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            color: #0f172a;
            font-size: 0.85rem;
            font-weight: 700;
            text-decoration: none;
            transition: all 0.15s ease;
        }
        .adm-nav-pill:hover,
        .adm-nav-pill.active {
            background: #071426;
            color: #ffffff;
            border-color: #071426;
        }
        .adm-toolbar {
            background: #ffffff;
            border: 1px solid #e6e1d6;
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 8px 24px rgba(7, 20, 38, 0.05);
        }
        .adm-search {
            flex: 1;
            min-width: 240px;
            padding: 10px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.92rem;
        }
        .adm-search:focus {
            outline: none;
            border-color: #0f294a;
            box-shadow: 0 0 0 3px rgba(15, 41, 74, 0.12);
        }
        .adm-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e6e1d6;
            box-shadow: 0 12px 30px rgba(7, 20, 38, 0.06);
            overflow: hidden;
        }
        .adm-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .adm-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 780px;
        }
        .adm-table thead th {
            background: #071426;
            color: #ffffff;
            font-size: 0.79rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 14px 16px;
            text-align: left;
        }
        .adm-table tbody td {
            padding: 14px 16px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.9rem;
            color: #1e293b;
            vertical-align: middle;
        }
        .adm-table tbody tr:last-child td {
            border-bottom: none;
        }
        .adm-table tbody tr:hover {
            background: #f8fafc;
        }
        .pay-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: capitalize;
        }
        .pay-ref-code {
            font-family: Consolas, Monaco, monospace;
            background: #f1f5f9;
            padding: 2px 7px;
            border-radius: 6px;
            font-size: 0.82rem;
            color: #0f172a;
        }
    </style>
</head>
<body>
<header class="de-topbar">
    <div class="de-container de-nav-wrap">
        <a class="de-logo" href="../index.php">Drive<span>Easy</span></a>
        <nav class="de-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="cars.php">Manage Cars</a>
            <a href="bookings.php">Bookings</a>
            <a href="customers.php">Customers</a>
            <a href="payments.php" class="active">Payments</a>
        </nav>
        <div class="de-actions">
            <a href="../index.php" class="de-btn-ghost">View Site</a>
            <a href="../logout.php" class="de-btn-amber">Logout</a>
        </div>
    </div>
</header>

<main class="adm-shell">
    <section class="adm-top-banner">
        <div>
            <span class="adm-pill">Billing &amp; Transactions</span>
            <h1>Payment Management</h1>
            <p>Track customer rental payments, transaction references, payment methods, and statuses in KSh.</p>
        </div>
        <a href="dashboard.php" class="de-btn-amber">&larr; Back to Dashboard</a>
    </section>

    <nav class="adm-nav-pills" aria-label="Admin sections">
        <a href="dashboard.php" class="adm-nav-pill">Overview</a>
        <a href="cars.php" class="adm-nav-pill">Manage Cars</a>
        <a href="bookings.php" class="adm-nav-pill">Bookings</a>
        <a href="payments.php" class="adm-nav-pill active">Payments (<?= count($payments) ?>)</a>
        <a href="customers.php" class="adm-nav-pill">Customers</a>
        <a href="reports.php" class="adm-nav-pill">Reports</a>
        <a href="audit_logs.php" class="adm-nav-pill">Audit Logs</a>
    </nav>

    <div class="adm-toolbar">
        <input type="search" id="paymentSearch" class="adm-search"
               placeholder="Search by customer, booking ID, reference code, method, or status..."
               aria-label="Search payments">
        <span id="paymentSummary" style="font-size:0.85rem;color:#071426;font-weight:700;">
            <?= count($payments) ?> record(s) &middot; KSh <?= number_format($totalPaid, 2) ?>
        </span>
    </div>

    <section class="adm-card">
        <div class="adm-table-wrap">
            <table class="adm-table" id="paymentsTable">
                <thead>
                    <tr>
                        <th>Payment ID</th>
                        <th>Customer</th>
                        <th>Booking ID</th>
                        <th>Amount</th>
                        <th>Method</th>
                        <th>Status</th>
                        <th>Transaction Reference</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($payments)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;padding:38px;color:#64748b;">
                            No payment transactions recorded yet.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($payments as $p): ?>
                        <?php
                        $pId = (int)($p['payment_id'] ?? $p['id'] ?? 0);
                        $custName = trim((string)($p['customer_name'] ?? ''));
                        if ($custName === '') {
                            $custName = (string)($p['customer_email'] ?? 'Customer');
                        }
                        $bId = (int)($p['booking_id'] ?? 0);
                        $amt = (float)($p['amount'] ?? 0);
                        $method = (string)($p['payment_method'] ?? $p['method'] ?? '-');
                        $status = (string)($p['status'] ?? $p['payment_status'] ?? 'pending');
                        $ref = (string)($p['transaction_reference'] ?? $p['reference'] ?? $p['mpesa_receipt'] ?? '-');
                        $payDate = (string)($p['payment_date'] ?? $p['created_at'] ?? '-');
                        ?>
                        <tr data-payment-row>
                            <td><strong>#<?= $pId ?></strong></td>
                            <td><?= htmlspecialchars($custName, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= $bId > 0 ? '#' . $bId : '-' ?></td>
                            <td><strong>KSh <?= number_format($amt, 2) ?></strong></td>
                            <td><?= htmlspecialchars($method, ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <span class="pay-badge" style="<?= de_pay_badge($status) ?>">
                                    <?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                            <td><span class="pay-ref-code"><?= htmlspecialchars($ref, ENT_QUOTES, 'UTF-8') ?></span></td>
                            <td><?= htmlspecialchars($payDate, ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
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
            <h4>Admin Links</h4>
            <a href="dashboard.php">Dashboard</a>
            <a href="cars.php">Manage Cars</a>
            <a href="bookings.php">Bookings</a>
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    const input = document.getElementById('paymentSearch');
    const rows = Array.from(document.querySelectorAll('#paymentsTable tbody tr[data-payment-row]'));
    const summaryEl = document.getElementById('paymentSummary');

    if (input) {
        input.addEventListener('input', function () {
            const q = input.value.trim().toLowerCase();
            let shown = 0;
            rows.forEach(function (row) {
                const match = !q || row.textContent.toLowerCase().includes(q);
                row.style.display = match ? '' : 'none';
                if (match) shown++;
            });
            if (summaryEl) {
                summaryEl.textContent = shown + ' record(s) shown';
            }
        });
    }
});
</script>
</body>
</html>