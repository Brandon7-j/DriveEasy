<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$uid = (int)($_SESSION['user_id'] ?? 0);
if ($uid <= 0) {
    header('Location: login.php?error=unauthorized');
    exit;
}

$bookings = [];
$sql = "
    SELECT
        b.*,
        c.car_id,
        c.car_name,
        c.brand,
        c.model,
        c.year,
        c.registration_number,
        c.image
    FROM bookings b
    INNER JOIN cars c ON b.car_id = c.car_id
    WHERE b.user_id = ?
    ORDER BY b.booking_id DESC
";

$stmt = $conn->prepare($sql);
if ($stmt) {
    $stmt->bind_param('i', $uid);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($res && ($row = $res->fetch_assoc())) {
        $bookings[] = $row;
    }
    $stmt->close();
}

function de_booking_badge_style(string $status): string {
    return match (strtolower($status)) {
        'confirmed', 'completed' => 'background:#ecfdf5;color:#065f46;border:1px solid #a7f3d0;',
        'cancelled'              => 'background:#fef2f2;color:#991b1b;border:1px solid #fecaca;',
        default                  => 'background:#fffbeb;color:#92400e;border:1px solid #fde68a;',
    };
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | My Bookings</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .bookings-shell {
            flex: 1;
            max-width: 1100px;
            width: 100%;
            margin: 36px auto;
            padding: 0 20px;
        }
        .bookings-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 16px;
            margin-bottom: 24px;
        }
        .bookings-header h1 {
            font-size: 1.85rem;
            font-weight: 800;
            color: #071426;
            letter-spacing: -0.02em;
            margin-bottom: 4px;
        }
        .bookings-header p {
            color: #64748b;
            font-size: 0.94rem;
        }
        .bookings-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e6e1d6;
            box-shadow: 0 16px 38px rgba(7, 20, 38, 0.08);
            overflow: hidden;
        }
        .bookings-table-wrap {
            width: 100%;
            overflow-x: auto;
        }
        .bookings-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 720px;
        }
        .bookings-table thead th {
            background: #071426;
            color: #ffffff;
            font-size: 0.84rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            padding: 14px 18px;
            text-align: left;
        }
        .bookings-table tbody td {
            padding: 15px 18px;
            border-bottom: 1px solid #e2e8f0;
            color: #1e293b;
            font-size: 0.93rem;
            vertical-align: middle;
        }
        .bookings-table tbody tr:last-child td {
            border-bottom: none;
        }
        .bookings-table tbody tr:hover {
            background: #f8fafc;
        }
        .car-cell {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .car-thumb {
            width: 68px;
            height: 46px;
            object-fit: cover;
            border-radius: 8px;
            background: #e2e8f0;
            flex-shrink: 0;
        }
        .car-title-link {
            font-weight: 700;
            color: #071426;
            text-decoration: none;
            display: block;
        }
        .car-title-link:hover {
            text-decoration: underline;
        }
        .car-meta-sub {
            font-size: 0.8rem;
            color: #64748b;
        }
        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 999px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: capitalize;
        }
        .empty-bookings {
            padding: 52px 24px;
            text-align: center;
        }
        .empty-bookings h2 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #071426;
            margin-bottom: 8px;
        }
        .empty-bookings p {
            color: #64748b;
            margin-bottom: 20px;
            font-size: 0.94rem;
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
            <a href="my-bookings.php" class="active">My Bookings</a>
            <a href="contact.php">Contact</a>
            <a href="help.php">Help</a>
        </nav>
        <div class="de-actions">
            <a href="logout.php" class="de-btn-ghost">Logout</a>
            <a href="cars.php" class="de-btn-amber">Book a Car</a>
        </div>
    </div>
</header>

<main class="bookings-shell">
    <div class="bookings-header">
        <div>
            <h1>My Bookings</h1>
            <p>View your scheduled rentals, daily totals, and current reservation statuses.</p>
        </div>
        <a href="cars.php" class="de-btn-dark">+ Reserve Another Car</a>
    </div>

    <section class="bookings-card">
        <?php if (empty($bookings)): ?>
            <div class="empty-bookings">
                <h2>You have no bookings yet.</h2>
                <p>Explore our available vehicles in Nairobi and lock in your rental dates in just a few clicks.</p>
                <a href="cars.php" class="de-btn-dark">Browse Available Cars</a>
            </div>
        <?php else: ?>
            <div class="bookings-table-wrap">
                <table class="bookings-table">
                    <thead>
                        <tr>
                            <th>Car</th>
                            <th>Start Date</th>
                            <th>End Date</th>
                            <th>Total Amount</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <?php
                        $carLabel = trim((string)($b['car_name'] ?? '')) !== ''
                            ? (string)$b['car_name']
                            : trim((string)($b['brand'] ?? '') . ' ' . (string)($b['model'] ?? ''));
                        $rawImg = trim((string)($b['image'] ?? ''));
                        $imgRel = ltrim(str_replace('\\', '/', $rawImg), '/');
                        if ($imgRel === '') {
                            $imgRel = 'uploads/cars/axio.jpg';
                        } elseif (!str_starts_with($imgRel, 'uploads/')) {
                            $imgRel = 'uploads/cars/' . $imgRel;
                        }
                        if (!is_file(__DIR__ . '/' . $imgRel)) {
                            $imgRel = 'uploads/cars/axio.jpg';
                        }
                        $startDate = (string)($b['start_date'] ?? $b['pickup_date'] ?? '-');
                        $endDate   = (string)($b['end_date'] ?? $b['return_date'] ?? '-');
                        $statusVal = (string)($b['status'] ?? 'pending');
                        ?>
                        <tr>
                            <td>
                                <div class="car-cell">
                                    <img src="<?= htmlspecialchars($imgRel, ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($carLabel, ENT_QUOTES, 'UTF-8') ?>"
                                         class="car-thumb"
                                         onerror="this.onerror=null;this.src='uploads/cars/axio.jpg';">
                                    <div>
                                        <a href="car-details.php?id=<?= (int)$b['car_id'] ?>" class="car-title-link">
                                            <?= htmlspecialchars($carLabel, ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                        <span class="car-meta-sub">
                                            <?= htmlspecialchars((string)($b['registration_number'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                            <?php if (!empty($b['total_days'])): ?>
                                                &middot; <?= (int)$b['total_days'] ?> day(s)
                                            <?php endif; ?>
                                        </span>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($startDate, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($endDate, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><strong>KSh <?= number_format((float)($b['total_amount'] ?? 0), 2) ?></strong></td>
                            <td>
                                <span class="status-badge" style="<?= de_booking_badge_style($statusVal) ?>">
                                    <?= htmlspecialchars($statusVal, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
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
</body>
</html>