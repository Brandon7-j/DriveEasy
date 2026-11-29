<?php
require_once __DIR__ . '/config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>DriveEasy | User Manual & Help</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
</head>
<body class="bg-light">
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="fw-bold mb-0">DriveEasy User Manual & Troubleshooting</h2>
        <a href="javascript:history.back()" class="btn btn-dark btn-sm">Back</a>
    </div>
    <div class="card p-4 shadow-sm mb-3">
        <h5>1. Customer Booking Workflow</h5>
        <p class="mb-0">Sign in via <code>auth/login.php</code>, filter vehicles by make, model, plate, or category on the fleet page, select valid pickup and return dates, choose a payment method, and confirm your reservation.</p>
    </div>
    <div class="card p-4 shadow-sm mb-3">
        <h5>2. Admin & Staff Operations</h5>
        <p class="mb-0">Staff, admins, and super admins can add vehicles, update daily rates or availability status, remove records, filter printable booking revenue reports, and review audit logs.</p>
    </div>
    <div class="card p-4 shadow-sm">
        <h5>3. Common Error Messages & Fixes</h5>
        <ul class="mb-0">
            <li><strong>Return date must be at least 1 day after pickup date:</strong> Choose a return date later than your pickup date.</li>
            <li><strong>Selected vehicle is no longer available:</strong> Another transaction reserved the car; pick an available vehicle.</li>
            <li><strong>Database Connection Failed:</strong> Verify XAMPP MySQL is running and <code>driveeasy_db</code> is imported.</li>
        </ul>
    </div>
</div>
<script src="<?= htmlspecialchars(driveeasy_asset('assets/js/responsiveness.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
