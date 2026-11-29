<?php
require_once __DIR__ . '/config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | Car Rental System</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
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

<section class="de-hero">
    <div class="de-container">
        <span class="de-eyebrow">Welcome to DriveEasy</span>
        <h1>Find Your Perfect Ride. Drive With Ease.</h1>
        <p>Discover affordable, reliable, and comfortable cars for your next trip across city roads and highways.</p>
        <a href="cars.php" class="de-btn-amber">Explore Our Cars</a>
    </div>
</section>

<section class="de-section">
    <div class="de-container">
        <h2 class="de-section-title">Why Choose DriveEasy?</h2>
        <div class="de-grid">
            <div class="de-card">
                <h3>Affordable Prices</h3>
                <p>Enjoy competitive daily rental rates with transparent pricing and no hidden fees.</p>
            </div>
            <div class="de-card">
                <h3>Wide Car Selection</h3>
                <p>Choose from fuel-efficient sedans, SUVs, and family vehicles maintained for reliability.</p>
            </div>
            <div class="de-card">
                <h3>Easy Booking</h3>
                <p>Browse real-time availability, reserve your dates quickly, and track bookings seamlessly.</p>
            </div>
        </div>

        <div class="de-cta" style="margin-top: 44px;">
            <div>
                <h2>Ready for Your Next Journey?</h2>
                <p>Find a car that matches your destination and budget.</p>
            </div>
            <a href="cars.php" class="de-btn-dark">Book a Car</a>
        </div>
    </div>
</section>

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