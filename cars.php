<?php
require_once __DIR__ . '/config/db.php';

$cars = [];
$sql = "SELECT * FROM cars ORDER BY car_id ASC";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        $cars[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | Our Cars</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body>
<header class="de-topbar">
    <div class="de-container de-nav-wrap">
        <a class="de-logo" href="index.php">Drive<span>Easy</span></a>
        <nav class="de-links">
            <a href="index.php">Home</a>
            <a href="cars.php">Our Cars</a>
            <a href="my-bookings.php">My Bookings</a>
            <a href="contact.php">Contact</a>
            <a href="help.php">Help</a>
        </nav>
        <div class="de-actions">
            <a href="login.php" class="de-btn-ghost">Login</a>
            <a href="register.php" class="de-btn-amber">Sign Up</a>
        </div>
    </div>
</header>

<main class="de-section">
    <div class="de-container">
        <h1 class="de-section-title">Explore Our Cars</h1>

        <?php if (empty($cars)): ?>
            <div class="de-card">
                <p>No vehicles are currently listed.</p>
            </div>
        <?php else: ?>
            <div class="cars-grid">
                <?php
                $seenImages = [];
                foreach ($cars as $car):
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
                    if (in_array($cleanPath, $seenImages, true)) {
                        continue;
                    }
                    $seenImages[] = $cleanPath;

                    $carName = trim((string)($car['car_name'] ?? '')) !== ''
                        ? (string)$car['car_name']
                        : trim((string)($car['brand'] ?? '') . ' ' . (string)($car['model'] ?? ''));
                    $category = (string)($car['category'] ?? 'Standard');
                    $year     = (string)($car['year'] ?? '-');
                    $price    = (float)($car['price_per_day'] ?? 0);
                    $carId    = (int)($car['car_id'] ?? 0);
                ?>
                    <article class="car-card">
                        <div>
                            <img
                                src="<?= htmlspecialchars($cleanPath, ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($carName, ENT_QUOTES, 'UTF-8') ?>"
                                class="car-thumb"
                                onerror="this.onerror=null;this.src='uploads/cars/axio.jpg';"
                            >
                            <div class="car-body">
                                <h2 class="car-title"><?= htmlspecialchars($carName, ENT_QUOTES, 'UTF-8') ?></h2>
                                <p class="car-meta">Category: <?= htmlspecialchars($category, ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="car-meta">Year: <?= htmlspecialchars($year, ENT_QUOTES, 'UTF-8') ?></p>
                                <p class="car-price">KSh <?= number_format($price, 2) ?> / day</p>
                            </div>
                        </div>
                        <div class="car-body" style="padding-top:0;flex:0;">
                            <div class="car-actions">
                                <a href="car-details.php?id=<?= $carId ?>" class="de-btn-dark" style="padding:8px 16px;font-size:0.9rem;">View Details</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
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