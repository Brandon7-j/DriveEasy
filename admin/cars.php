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

$flashSuccess = '';
$flashError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (function_exists('verify_csrf') && isset($_POST['csrf_token']) && !verify_csrf($_POST['csrf_token'])) {
        $flashError = 'Invalid request token. Please refresh and try again.';
    } else {
        $action = (string)($_POST['action'] ?? '');

        if ($action === 'add_car') {
            $carName   = trim((string)($_POST['car_name'] ?? ''));
            $brand     = trim((string)($_POST['brand'] ?? ''));
            $model     = trim((string)($_POST['model'] ?? ''));
            $year      = (int)($_POST['year'] ?? date('Y'));
            $regNo     = strtoupper(trim((string)($_POST['registration_number'] ?? '')));
            $dailyRate = (float)($_POST['price_per_day'] ?? 0);
            $status    = strtolower(trim((string)($_POST['status'] ?? 'available')));
            $desc      = trim((string)($_POST['description'] ?? ''));

            if ($carName === '') {
                $carName = trim($brand . ' ' . $model);
            }
            if (!in_array($status, ['available', 'booked', 'maintenance'], true)) {
                $status = 'available';
            }

            if ($carName === '' || $dailyRate <= 0) {
                $flashError = 'Please provide a vehicle name/model and a valid daily rate in KSh.';
            } else {
                $colsRes = $conn->query("SHOW COLUMNS FROM cars");
                $cols = [];
                while ($colsRes && ($cRow = $colsRes->fetch_assoc())) {
                    $cols[$cRow['Field']] = true;
                }

                $insertCols = [];
                $placeholders = [];
                $types = '';
                $vals = [];

                $candidates = [
                    'car_name'            => ['s', $carName],
                    'brand'               => ['s', $brand !== '' ? $brand : $carName],
                    'model'               => ['s', $model !== '' ? $model : $carName],
                    'year'                => ['i', $year],
                    'registration_number' => ['s', $regNo],
                    'price_per_day'       => ['d', $dailyRate],
                    'daily_rate'          => ['d', $dailyRate],
                    'status'              => ['s', $status],
                    'availability'        => ['s', $status],
                    'description'         => ['s', $desc],
                ];

                foreach ($candidates as $colName => [$t, $v]) {
                    if (isset($cols[$colName])) {
                        $insertCols[] = $colName;
                        $placeholders[] = '?';
                        $types .= $t;
                        $vals[] = $v;
                    }
                }

                if (!empty($insertCols)) {
                    $sqlIns = "INSERT INTO cars (" . implode(', ', $insertCols) . ") VALUES (" . implode(', ', $placeholders) . ")";
                    $stmt = $conn->prepare($sqlIns);
                    if ($stmt) {
                        $stmt->bind_param($types, ...$vals);
                        if ($stmt->execute()) {
                            $flashSuccess = 'Vehicle added to the DriveEasy fleet.';
                            if (function_exists('log_action')) {
                                log_action($conn, 'ADMIN_ADD_CAR', "Added vehicle: $carName ($regNo)", (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0) ?: null);
                            }
                        } else {
                            $flashError = 'Could not add vehicle: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                }
            }
        } elseif ($action === 'toggle_status') {
            $carId = (int)($_POST['car_id'] ?? 0);
            $newStatus = strtolower(trim((string)($_POST['status'] ?? 'available')));
            if ($carId > 0 && in_array($newStatus, ['available', 'booked', 'maintenance'], true)) {
                $stmt = $conn->prepare("UPDATE cars SET status = ? WHERE car_id = ?");
                if ($stmt) {
                    $stmt->bind_param('si', $newStatus, $carId);
                    if ($stmt->execute()) {
                        $flashSuccess = "Updated vehicle #{$carId} status to {$newStatus}.";
                    }
                    $stmt->close();
                }
            }
                } elseif ($action === 'delete_all_cars') {
            $conn->begin_transaction();
            try {
                $conn->query("DELETE p FROM payments p INNER JOIN bookings b ON p.booking_id = b.booking_id");
                $conn->query("DELETE FROM bookings");
                $conn->query("DELETE FROM cars");
                $conn->commit();
                $flashSuccess = 'All vehicles and their linked bookings/payments have been removed.';
                if (function_exists('log_action')) {
                    log_action($conn, 'ADMIN_DELETE_ALL_CARS', 'Deleted all vehicles and linked booking records', (int)($_SESSION['admin_id'] ?? $_SESSION['user_id'] ?? 0) ?: null);
                }
            } catch (Throwable $e) {
                $conn->rollback();
                $flashError = 'Could not delete all cars: ' . $e->getMessage();
            }
} elseif ($action === 'delete_car') {
            $carId = (int)($_POST['car_id'] ?? 0);
            if ($carId > 0) {
                $stmt = $conn->prepare("DELETE FROM cars WHERE car_id = ?");
                if ($stmt) {
                    $stmt->bind_param('i', $carId);
                    if ($stmt->execute()) {
                        $flashSuccess = "Removed vehicle #{$carId} from fleet.";
                    } else {
                        $flashError = 'Cannot remove vehicle while referenced by active bookings.';
                    }
                    $stmt->close();
                }
            }
        }
    }
}

$cars = [];
$resCars = $conn->query("SELECT * FROM cars ORDER BY car_id DESC");
if ($resCars) {
    while ($row = $resCars->fetch_assoc()) {
        $cars[] = $row;
    }
    $resCars->free();
}

$csrfVal = function_exists('csrf_token') ? (string)csrf_token() : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy Admin | Manage Cars</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .adm-shell {
            flex: 1;
            max-width: 1160px;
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
            margin-bottom: 24px;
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
            margin-bottom: 22px;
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
        .adm-grid {
            display: grid;
            grid-template-columns: 360px 1fr;
            gap: 22px;
            align-items: start;
        }
        .adm-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e6e1d6;
            box-shadow: 0 12px 30px rgba(7, 20, 38, 0.06);
            overflow: hidden;
        }
        .adm-card-body {
            padding: 22px 24px;
        }
        .adm-card-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #071426;
            margin-bottom: 14px;
        }
        .adm-field {
            margin-bottom: 14px;
        }
        .adm-field label {
            display: block;
            font-size: 0.84rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 5px;
        }
        .adm-field input,
        .adm-field select,
        .adm-field textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.92rem;
            background: #ffffff;
        }
        .adm-field input:focus,
        .adm-field select:focus,
        .adm-field textarea:focus {
            outline: none;
            border-color: #0f294a;
            box-shadow: 0 0 0 3px rgba(15, 41, 74, 0.12);
        }
        .adm-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .adm-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 660px;
        }
        .adm-table thead th {
            background: #071426;
            color: #ffffff;
            font-size: 0.8rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 13px 16px;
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
        .adm-thumb {
            width: 64px;
            height: 44px;
            object-fit: cover;
            border-radius: 8px;
            background: #e2e8f0;
            flex-shrink: 0;
        }
        .adm-car-flex {
            display: flex;
            align-items: center;
            gap: 11px;
        }
        .adm-badge {
            display: inline-block;
            padding: 3px 10px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
            text-transform: capitalize;
        }
        .adm-badge-available { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
        .adm-badge-booked    { background: #fffbeb; color: #92400e; border: 1px solid #fde68a; }
        .adm-badge-maint     { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
        .adm-btn-sm {
            padding: 6px 10px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            cursor: pointer;
        }
        .adm-btn-sm:hover { background: #f1f5f9; }
        .adm-btn-danger {
            border-color: #fecaca;
            background: #fef2f2;
            color: #b91c1c;
        }
        .adm-btn-danger:hover { background: #fee2e2; }
        .adm-alert-ok {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 600;
        }
        .adm-alert-err {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            padding: 11px 14px;
            border-radius: 10px;
            margin-bottom: 16px;
            font-size: 0.88rem;
            font-weight: 600;
        }
        @media (max-width: 920px) {
            .adm-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
<header class="de-topbar">
    <div class="de-container de-nav-wrap">
        <a class="de-logo" href="../index.php">Drive<span>Easy</span></a>
        <nav class="de-links">
            <a href="dashboard.php">Dashboard</a>
            <a href="cars.php" class="active">Manage Cars</a>
            <a href="bookings.php">Bookings</a>
            <a href="users.php">Users</a>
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
            <span class="adm-pill">Fleet Administration</span>
            <h1>Manage Cars</h1>
            <p>Add vehicles, update daily KSh rates, switch availability statuses, and monitor fleet inventory.</p>
        </div>
        <a href="dashboard.php" class="de-btn-amber">&larr; Back to Dashboard</a>
    </section>

    <nav class="adm-nav-pills" aria-label="Admin sections">
        <a href="dashboard.php" class="adm-nav-pill">Overview</a>
        <a href="cars.php" class="adm-nav-pill active">Manage Cars (<?= count($cars) ?>)</a>
        <a href="bookings.php" class="adm-nav-pill">Bookings</a>
        <a href="payments.php" class="adm-nav-pill">Payments</a>
        <a href="users.php" class="adm-nav-pill">Customers</a>
        <a href="reports.php" class="adm-nav-pill">Reports</a>
        <a href="audit_logs.php" class="adm-nav-pill">Audit Logs</a>
    </nav>

    <?php if ($flashSuccess !== ''): ?>
        <div class="adm-alert-ok" role="status"><?= htmlspecialchars($flashSuccess, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>
    <?php if ($flashError !== ''): ?>
        <div class="adm-alert-err" role="alert"><?= htmlspecialchars($flashError, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="adm-grid">
        <section class="adm-card">
            <div class="adm-card-body">
                <h2 class="adm-card-title">Add New Vehicle</h2>
                <form method="POST">
                    <?php if ($csrfVal !== ''): ?>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfVal, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <input type="hidden" name="action" value="add_car">

                    <div class="adm-field">
                        <label for="car_name">Vehicle Title / Model</label>
                        <input type="text" id="car_name" name="car_name" placeholder="e.g. Toyota Corolla Axio" required>
                    </div>
                    <div class="adm-field">
                        <label for="brand">Make / Brand</label>
                        <input type="text" id="brand" name="brand" placeholder="e.g. Toyota">
                    </div>
                    <div class="adm-field">
                        <label for="registration_number">Registration Plate</label>
                        <input type="text" id="registration_number" name="registration_number" placeholder="e.g. KDG 123A">
                    </div>
                    <div class="adm-field">
                        <label for="year">Year</label>
                        <input type="number" id="year" name="year" value="<?= (int)date('Y') ?>" min="1995" max="2030">
                    </div>
                    <div class="adm-field">
                        <label for="price_per_day">Daily Rate (KSh)</label>
                        <input type="number" id="price_per_day" name="price_per_day" step="50" min="500" placeholder="3500" required>
                    </div>
                    <div class="adm-field">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="available">Available</option>
                            <option value="booked">Booked</option>
                            <option value="maintenance">Maintenance</option>
                        </select>
                    </div>
                    <div class="adm-field">
                        <label for="description">Notes / Features</label>
                        <textarea id="description" name="description" rows="2" placeholder="Automatic, AC, Nairobi pickup..."></textarea>
                    </div>
                    <button type="submit" class="de-btn-dark" style="width:100%;padding:11px 16px;">+ Add Vehicle</button>
                </form>
            </div>
        </section>

        <section class="adm-card">
                        <div style="padding:14px 18px;border-bottom:1px solid #e2e8f0;display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:10px;">
                <strong style="color:#071426;font-size:0.95rem;">Fleet Inventory (<?= count($cars) ?>)</strong>
                <?php if (!empty($cars)): ?>
                <form method="POST" style="display:inline;" onsubmit="return confirm('Delete ALL cars and their linked bookings? This cannot be undone.');">
                    <?php if ($csrfVal !== ''): ?>
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfVal, ENT_QUOTES, 'UTF-8') ?>">
                    <?php endif; ?>
                    <input type="hidden" name="action" value="delete_all_cars">
                    <button type="submit" class="adm-btn-sm adm-btn-danger">Delete All Cars</button>
                </form>
                <?php endif; ?>
            </div>
            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Vehicle</th>
                            <th>Plate</th>
                            <th>Rate / Day</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (empty($cars)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;padding:36px;color:#64748b;">
                                No vehicles found in the database yet. Use the form on the left to add one.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($cars as $c): ?>
                            <?php
                            $cId = (int)($c['car_id'] ?? 0);
                            $cTitle = trim((string)($c['car_name'] ?? '')) !== ''
                                ? (string)$c['car_name']
                                : trim((string)($c['brand'] ?? '') . ' ' . (string)($c['model'] ?? ''));
                            $rateVal = (float)($c['price_per_day'] ?? $c['daily_rate'] ?? 0);
                            $stVal = strtolower((string)($c['status'] ?? $c['availability'] ?? 'available'));
                            $badgeClass = match ($stVal) {
                                'booked'      => 'adm-badge-booked',
                                'maintenance' => 'adm-badge-maint',
                                default       => 'adm-badge-available',
                            };
                            $rawImg = trim((string)($c['image'] ?? ''));
                            $imgPath = ltrim(str_replace('\\', '/', $rawImg), '/');
                            if ($imgPath === '') {
                                $imgPath = 'uploads/cars/axio.jpg';
                            } elseif (!str_starts_with($imgPath, 'uploads/')) {
                                $imgPath = 'uploads/cars/' . $imgPath;
                            }
                            $imgUrl = '../' . $imgPath;
                            ?>
                            <tr>
                                <td>
                                    <div class="adm-car-flex">
                                        <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($cTitle, ENT_QUOTES, 'UTF-8') ?>"
                                             class="adm-thumb"
                                             onerror="this.onerror=null;this.src='../uploads/cars/axio.jpg';">
                                        <div>
                                            <strong><?= htmlspecialchars($cTitle, ENT_QUOTES, 'UTF-8') ?></strong><br>
                                            <span style="font-size:0.78rem;color:#64748b;">
                                                <?= htmlspecialchars((string)($c['year'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                                &middot; ID #<?= $cId ?>
                                            </span>
                                        </div>
                                    </div>
                                </td>
                                <td><strong><?= htmlspecialchars((string)($c['registration_number'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></strong></td>
                                <td><strong>KSh <?= number_format($rateVal, 2) ?></strong></td>
                                <td><span class="adm-badge <?= $badgeClass ?>"><?= htmlspecialchars($stVal, ENT_QUOTES, 'UTF-8') ?></span></td>
                                <td>
                                    <div style="display:flex;gap:6px;flex-wrap:wrap;">
                                        <form method="POST" style="display:inline;">
                                            <?php if ($csrfVal !== ''): ?>
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfVal, ENT_QUOTES, 'UTF-8') ?>">
                                            <?php endif; ?>
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="car_id" value="<?= $cId ?>">
                                            <input type="hidden" name="status" value="<?= $stVal === 'available' ? 'maintenance' : 'available' ?>">
                                            <button type="submit" class="adm-btn-sm">
                                                <?= $stVal === 'available' ? 'Maintenance' : 'Set Available' ?>
                                            </button>
                                        </form>
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this vehicle?');">
                                            <?php if ($csrfVal !== ''): ?>
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfVal, ENT_QUOTES, 'UTF-8') ?>">
                                            <?php endif; ?>
                                            <input type="hidden" name="action" value="delete_car">
                                            <input type="hidden" name="car_id" value="<?= $cId ?>">
                                            <button type="submit" class="adm-btn-sm adm-btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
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
</body>
</html>