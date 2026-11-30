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

$customers = [];
$res = $conn->query("SELECT * FROM users WHERE role = 'customer' ORDER BY user_id DESC");
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $customers[] = $row;
    }
    $res->free();
}

function de_customer_date(array $row): string {
    foreach (['created_at', 'date_registered', 'registered_at'] as $col) {
        if (!empty($row[$col])) {
            return (string)$row[$col];
        }
    }
    return '-';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy Admin | Customer Management</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .adm-shell {
            flex: 1;
            max-width: 1140px;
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
            min-width: 680px;
        }
        .adm-table thead th {
            background: #071426;
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 14px 18px;
            text-align: left;
        }
        .adm-table tbody td {
            padding: 15px 18px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 0.92rem;
            color: #1e293b;
            vertical-align: middle;
        }
        .adm-table tbody tr:last-child td {
            border-bottom: none;
        }
        .adm-table tbody tr:hover {
            background: #f8fafc;
        }
        .cust-avatar {
            width: 34px;
            height: 34px;
            border-radius: 999px;
            background: #0f294a;
            color: #fbbf24;
            font-weight: 800;
            font-size: 0.84rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .cust-name-flex {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .cust-id-pill {
            display: inline-block;
            padding: 2px 8px;
            border-radius: 999px;
            background: #f1f5f9;
            color: #0f172a;
            font-size: 0.8rem;
            font-weight: 700;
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
            <a href="customers.php" class="active">Customers</a>
            <a href="reports.php">Reports</a>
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
            <span class="adm-pill">User Directory</span>
            <h1>Customer Management</h1>
            <p>View registered DriveEasy renters, contact details, and registration timestamps.</p>
        </div>
        <a href="dashboard.php" class="de-btn-amber">&larr; Back to Dashboard</a>
    </section>

    <nav class="adm-nav-pills" aria-label="Admin sections">
        <a href="dashboard.php" class="adm-nav-pill">Overview</a>
        <a href="cars.php" class="adm-nav-pill">Manage Cars</a>
        <a href="bookings.php" class="adm-nav-pill">Bookings</a>
        <a href="payments.php" class="adm-nav-pill">Payments</a>
        <a href="customers.php" class="adm-nav-pill active">Customers (<?= count($customers) ?>)</a>
        <a href="reports.php" class="adm-nav-pill">Reports</a>
        <a href="audit_logs.php" class="adm-nav-pill">Audit Logs</a>
    </nav>

    <div class="adm-toolbar">
        <input type="search" id="customerSearch" class="adm-search"
               placeholder="Search by name, email, phone, or ID..." aria-label="Search customers">
        <span id="customerCount" style="font-size:0.85rem;color:#64748b;font-weight:600;">
            <?= count($customers) ?> customer(s)
        </span>
    </div>

    <section class="adm-card">
        <div class="adm-table-wrap">
            <table class="adm-table" id="customersTable">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Full Name</th>
                        <th>Email</th>
                        <th>Phone</th>
                        <th>Date Registered</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (empty($customers)): ?>
                    <tr>
                        <td colspan="5" style="text-align:center;padding:36px;color:#64748b;">
                            No registered customers found.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($customers as $cust): ?>
                        <?php
                        $cId = (int)($cust['user_id'] ?? 0);
                        $cName = (string)($cust['full_name'] ?? 'Customer');
                        $cEmail = (string)($cust['email'] ?? '');
                        $cPhone = (string)($cust['phone'] ?? '-');
                        $cDate = de_customer_date($cust);
                        $initial = strtoupper(substr(trim($cName), 0, 1) ?: 'C');
                        ?>
                        <tr data-customer-row>
                            <td><span class="cust-id-pill">#<?= $cId ?></span></td>
                            <td>
                                <div class="cust-name-flex">
                                    <span class="cust-avatar" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></span>
                                    <strong><?= htmlspecialchars($cName, ENT_QUOTES, 'UTF-8') ?></strong>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($cEmail, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($cPhone, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($cDate, ENT_QUOTES, 'UTF-8') ?></td>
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
    const input = document.getElementById('customerSearch');
    const rows = Array.from(document.querySelectorAll('#customersTable tbody tr[data-customer-row]'));
    const countEl = document.getElementById('customerCount');

    if (input) {
        input.addEventListener('input', function () {
            const q = input.value.trim().toLowerCase();
            let shown = 0;
            rows.forEach(function (row) {
                const match = !q || row.textContent.toLowerCase().includes(q);
                row.style.display = match ? '' : 'none';
                if (match) shown++;
            });
            if (countEl) {
                countEl.textContent = shown + ' customer(s)';
            }
        });
    }
});
</script>
</body>
</html>