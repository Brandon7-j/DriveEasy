<?php
session_start();
require_once __DIR__ . '/../config/db.php';

function de_scalar_int(mysqli $conn, string $sql): int {
    $res = $conn->query($sql);
    if (!$res) {
        return 0;
    }
    $row = $res->fetch_row();
    $res->free();
    return ($row && isset($row[0])) ? (int)$row[0] : 0;
}

// Protect the dashboard
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit;
}

// Get system statistics
$total_cars = de_scalar_int($conn, "SELECT COUNT(*) FROM cars");

$total_customers = de_scalar_int($conn, 
    "SELECT COUNT(*) FROM users WHERE role = 'customer'"
);

$total_bookings = de_scalar_int($conn, 
    "SELECT COUNT(*) FROM bookings"
);

$total_payments = de_scalar_int($conn, 
    "SELECT COUNT(*) FROM payments"
);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | DriveEase</title>
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body>

<div class="dashboard">

    <aside class="sidebar">
        <h2>Drive<span>Ease</span></h2>
        <p>ADMIN PANEL</p>

        <a href="dashboard.php">Dashboard</a>
        <a href="cars.php">Manage Cars</a>
        <a href="customers.php">Customers</a>
        <a href="bookings.php">Bookings</a>
        <a href="payments.php">Payments</a>
        <a href="logout.php">Logout</a>
    </aside>

    <main class="main-content">

        <h1>Admin Dashboard</h1>

        <p>
            Welcome,
            <?php echo htmlspecialchars($_SESSION['admin_name']); ?>!
        </p>

        <div class="dashboard-cards">

            <div class="dashboard-card">
                <h3>Total Cars</h3>
                <p><?php echo $total_cars; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Customers</h3>
                <p><?php echo $total_customers; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Bookings</h3>
                <p><?php echo $total_bookings; ?></p>
            </div>

            <div class="dashboard-card">
                <h3>Total Payments</h3>
                <p><?php echo $total_payments; ?></p>
            </div>

        </div>

    </main>

</div>

</body>
</html>