<?php
require_once __DIR__ . '/config/db.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    http_response_code(400);
    die("Invalid car ID.");
}

$stmt = $conn->prepare("SELECT * FROM cars WHERE car_id = ? LIMIT 1");
if (!$stmt) {
    die("Query preparation failed: " . htmlspecialchars($conn->error));
}
$stmt->bind_param('i', $id);
$stmt->execute();
$res = $stmt->get_result();
$car = $res ? $res->fetch_assoc() : null;
$stmt->close();

if (!$car) {
    http_response_code(404);
    die("Car not found.");
}

$rawImg = trim((string)($car['image'] ?? ''));
$cleanPath = ltrim(str_replace('\\', '/', $rawImg), '/');
if ($cleanPath === '') {
    $cleanPath = 'uploads/cars/axio.jpg';
} elseif (!str_starts_with($cleanPath, 'uploads/')) {
    $cleanPath = 'uploads/cars/' . $cleanPath;
}
if (!is_file(__DIR__ . '/' . $cleanPath)) {
    $cleanPath = 'uploads/cars/axio.jpg';
}

$titleName = trim((string)($car['car_name'] ?? '')) !== ''
    ? (string)$car['car_name']
    : trim((string)($car['brand'] ?? '') . ' ' . (string)($car['model'] ?? ''));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | <?= htmlspecialchars($titleName, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .details-wrap {
            max-width: 980px;
            margin: 40px auto;
            padding: 0 20px;
        }
        .details-card {
            background: #ffffff;
            border-radius: 16px;
            padding: 28px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 28px;
            align-items: center;
            box-shadow: 0 16px 38px rgba(7, 20, 38, 0.08);
            border: 1px solid #e6e1d6;
        }
        .details-img {
            width: 100%;
            height: 290px;
            object-fit: cover;
            border-radius: 12px;
            display: block;
            background: #e2e8f0;
        }
        .details-info h1 {
            font-size: 1.9rem;
            font-weight: 800;
            color: #071426;
            margin-bottom: 12px;
        }
        .details-info p {
            margin-bottom: 8px;
            color: #334155;
            font-size: 0.98rem;
        }
        .price-tag {
            font-size: 1.15rem;
            font-weight: 800;
            color: #071426;
            margin: 12px 0;
        }
        .btn-book-now {
            display: inline-block;
            margin-top: 12px;
            background: #071426;
            color: #ffffff;
            text-decoration: none;
            padding: 11px 22px;
            border-radius: 8px;
            font-weight: 700;
        }
        .btn-book-now:hover { background: #13294b; }
    </style>
</head>
<body>
<header class="de-topbar">
    <div class="de-container de-nav-wrap">
        <a class="de-logo" href="index.php">Drive<span>Easy</span></a>
        <nav class="de-links">
            <a href="index.php">Home</a>
            <a href="cars.php">Our Cars</a>
            <a href="contact.php">Contact</a>
            <a href="help.php">Help</a>
        </nav>
        <div class="de-actions">
            <a href="login.php" class="de-btn-ghost">Login</a>
            <a href="register.php" class="de-btn-amber">Sign Up</a>
        </div>
    </div>
</header>

<main class="details-wrap">
    <div class="details-card">
        <div>
            <img
                src="<?= htmlspecialchars($cleanPath, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($titleName, ENT_QUOTES, 'UTF-8') ?>"
                class="details-img"
                onerror="this.onerror=null;this.src='uploads/cars/axio.jpg';"
            >
        </div>
        <div class="details-info">
            <h1><?= htmlspecialchars($titleName, ENT_QUOTES, 'UTF-8') ?></h1>
            <p><strong>Year:</strong> <?= htmlspecialchars((string)($car['year'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
            <p><strong>Registration:</strong> <?= htmlspecialchars((string)($car['registration_number'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></p>
            <p class="price-tag">Price: KSh <?= number_format((float)($car['price_per_day'] ?? 0), 2) ?> per day</p>
            <p><?= htmlspecialchars((string)($car['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></p>
            <a href="booking.php?car_id=<?= (int)$car['car_id'] ?>" class="btn-book-now">Book This Car</a>
        </div>
    </div>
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