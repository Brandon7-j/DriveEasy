<?php
declare(strict_types=1);
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'add_car') {
        $catId = (int)($_POST['category_id'] ?? 1);
        $name  = trim($_POST['car_name'] ?? '');
        $brand = trim($_POST['brand'] ?? '');
        $model = trim($_POST['model'] ?? '');
        $reg   = strtoupper(trim($_POST['registration_number'] ?? ''));
        $year  = (int)($_POST['year'] ?? 2023);
        $price = (float)($_POST['price_per_day'] ?? 0);
        $desc  = trim($_POST['description'] ?? '');
        $img   = 'uploads/cars/default.jpg';

        if ($name !== '' && $brand !== '' && $model !== '' && $reg !== '' && $price > 0) {
            $stmt = $conn->prepare("
                INSERT INTO cars (category_id, car_name, brand, model, registration_number, year, price_per_day, image, description, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'available')
            ");
            $stmt->bind_param('issssidss', $catId, $name, $brand, $model, $reg, $year, $price, $img, $desc);
            $stmt->execute();
        }
    } elseif ($action === 'car_status') {
        $carId  = (int)($_POST['car_id'] ?? 0);
        $status = $_POST['status'] ?? 'available';
        if (in_array($status, ['available', 'rented', 'maintenance'], true)) {
            $stmt = $conn->prepare('UPDATE cars SET status = ? WHERE car_id = ?');
            $stmt->bind_param('si', $status, $carId);
            $stmt->execute();
        }
    } elseif ($action === 'booking_status') {
        $bookingId = (int)($_POST['booking_id'] ?? 0);
        $status    = $_POST['status'] ?? 'pending';
        if (in_array($status, ['pending', 'confirmed', 'completed', 'cancelled'], true)) {
            $stmt = $conn->prepare('UPDATE bookings SET status = ? WHERE booking_id = ?');
            $stmt->bind_param('si', $status, $bookingId);
            $stmt->execute();
        }
    }

    header('Location: index.php');
    exit;
}

$categories = $conn->query('SELECT category_id, category_name FROM categories ORDER BY category_name ASC');
$cars = $conn->query("
    SELECT c.*, cat.category_name
    FROM cars c
    LEFT JOIN categories cat ON c.category_id = cat.category_id
    ORDER BY c.car_id DESC
");
$bookings = $conn->query("
    SELECT b.*, u.full_name, c.car_name
    FROM bookings b
    JOIN users u ON b.user_id = u.user_id
    JOIN cars c ON b.car_id = c.car_id
    ORDER BY b.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Panel — DriveEasy</title>
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <?php render_nav('../'); ?>
    <main class="container">
        <h2>Admin Dashboard</h2>

        <div class="form-box" style="margin-bottom:24px;">
            <h3>Add New Car</h3>
            <form method="POST">
                <input type="hidden" name="action" value="add_car">
                <div class="field">
                    <label for="category_id">Category</label>
                    <select id="category_id" name="category_id" required>
                        <?php while ($cat = $categories->fetch_assoc()): ?>
                            <option value="<?= (int)$cat['category_id'] ?>"><?= e($cat['category_name']) ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="car_name">Car Name</label>
                    <input type="text" id="car_name" name="car_name" required>
                </div>
                <div class="field">
                    <label for="brand">Brand</label>
                    <input type="text" id="brand" name="brand" required>
                </div>
                <div class="field">
                    <label for="model">Model</label>
                    <input type="text" id="model" name="model" required>
                </div>
                <div class="field">
                    <label for="registration_number">Registration Number</label>
                    <input type="text" id="registration_number" name="registration_number" required>
                </div>
                <div class="field">
                    <label for="year">Year</label>
                    <input type="number" id="year" name="year" value="2023" required>
                </div>
                <div class="field">
                    <label for="price_per_day">Price Per Day (KES)</label>
                    <input type="number" step="0.01" id="price_per_day" name="price_per_day" required>
                </div>
                <div class="field">
                    <label for="description">Description</label>
                    <textarea id="description" name="description" rows="2"></textarea>
                </div>
                <button class="btn" type="submit">Add Vehicle</button>
            </form>
        </div>

        <h3>Fleet Management</h3>
        <table style="margin-bottom:28px;">
            <thead>
                <tr>
                    <th>ID</th><th>Car</th><th>Category</th><th>Reg No</th><th>Rate/Day</th><th>Status</th><th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($c = $cars->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$c['car_id'] ?></td>
                        <td><?= e($c['car_name']) ?></td>
                        <td><?= e($c['category_name'] ?? '') ?></td>
                        <td><?= e($c['registration_number']) ?></td>
                        <td>KES <?= number_format((float)$c['price_per_day'], 2) ?></td>
                        <td><?= e($c['status']) ?></td>
                        <td>
                            <form method="POST" style="display:flex;gap:6px;">
                                <input type="hidden" name="action" value="car_status">
                                <input type="hidden" name="car_id" value="<?= (int)$c['car_id'] ?>">
                                <select name="status">
                                    <option value="available" <?= $c['status'] === 'available' ? 'selected' : '' ?>>available</option>
                                    <option value="rented" <?= $c['status'] === 'rented' ? 'selected' : '' ?>>rented</option>
                                    <option value="maintenance" <?= $c['status'] === 'maintenance' ? 'selected' : '' ?>>maintenance</option>
                                </select>
                                <button class="btn btn-sm" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <h3>Bookings Management</h3>
        <table>
            <thead>
                <tr>
                    <th>ID</th><th>Customer</th><th>Car</th><th>Dates</th><th>Total (KES)</th><th>Status</th><th>Update</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($b = $bookings->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$b['booking_id'] ?></td>
                        <td><?= e($b['full_name']) ?></td>
                        <td><?= e($b['car_name']) ?></td>
                        <td><?= e($b['start_date']) ?> to <?= e($b['end_date']) ?></td>
                        <td><?= number_format((float)$b['total_amount'], 2) ?></td>
                        <td><?= e($b['status']) ?></td>
                        <td>
                            <form method="POST" style="display:flex;gap:6px;">
                                <input type="hidden" name="action" value="booking_status">
                                <input type="hidden" name="booking_id" value="<?= (int)$b['booking_id'] ?>">
                                <select name="status">
                                    <option value="pending" <?= $b['status'] === 'pending' ? 'selected' : '' ?>>pending</option>
                                    <option value="confirmed" <?= $b['status'] === 'confirmed' ? 'selected' : '' ?>>confirmed</option>
                                    <option value="completed" <?= $b['status'] === 'completed' ? 'selected' : '' ?>>completed</option>
                                    <option value="cancelled" <?= $b['status'] === 'cancelled' ? 'selected' : '' ?>>cancelled</option>
                                </select>
                                <button class="btn btn-sm" type="submit">Save</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </main>
</body>
</html>
