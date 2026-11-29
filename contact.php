<?php
require_once __DIR__ . '/config/db.php';

$sent = false;
$error = '';
$token = csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf($_POST['csrf_token'] ?? null)) {
        $error = "Invalid request token. Please refresh and try again.";
    } else {
        $name    = trim($_POST['name'] ?? '');
        $email   = strtolower(trim($_POST['email'] ?? ''));
        $subject = trim($_POST['subject'] ?? '');
        $message = trim($_POST['message'] ?? '');

        if (strlen($name) < 2 || !is_valid_any_email($email) || strlen($message) < 5) {
            $error = "Please enter your name, a valid email address, and a message (at least 5 characters).";
        } else {
            log_action($conn, 'CONTACT_MESSAGE', "Contact inquiry from $name ($email): " . ($subject !== '' ? $subject : 'General'));
            $sent = true;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | Contact Us</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .contact-wrap {
            max-width: 980px;
            margin: 44px auto;
            padding: 0 24px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr));
            gap: 24px;
        }
        .contact-box {
            background: #ffffff;
            border-radius: 14px;
            padding: 28px;
            border: 1px solid #e6e1d6;
            box-shadow: 0 12px 30px rgba(7, 20, 38, 0.06);
        }
        .contact-box h1, .contact-box h2 {
            color: #071426;
            font-weight: 800;
            margin-bottom: 12px;
        }
        .contact-box h1 { font-size: 1.75rem; }
        .contact-box h2 { font-size: 1.35rem; }
        .field { margin-bottom: 14px; }
        .field label {
            display: block;
            font-size: 0.9rem;
            font-weight: 700;
            color: #071426;
            margin-bottom: 5px;
        }
        .field input, .field textarea {
            width: 100%;
            padding: 10px 12px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 0.95rem;
            font-family: inherit;
        }
        .field input:focus, .field textarea:focus {
            outline: none;
            border-color: #071426;
            box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.25);
        }
        .alert-ok {
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 11px 14px;
            border-radius: 8px;
            margin-bottom: 14px;
            font-size: 0.9rem;
        }
        .alert-err {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            padding: 11px 14px;
            border-radius: 8px;
            margin-bottom: 14px;
            font-size: 0.9rem;
        }
        .info-item { margin-bottom: 10px; color: #334155; font-size: 0.95rem; }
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

<main class="contact-wrap">
    <div class="contact-box">
        <h1>Send Us a Message</h1>
        <p style="color:#475569;margin-bottom:18px;font-size:0.94rem;">Have a question about bookings, fleet rates, or corporate rentals? Reach out below.</p>

        <?php if ($sent): ?>
            <div class="alert-ok">Thank you—your message has been received and logged.</div>
        <?php endif; ?>
        <?php if ($error): ?>
            <div class="alert-err"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <form method="POST" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
            <div class="field">
                <label for="name">Full Name</label>
                <input type="text" id="name" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="field">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>" required>
            </div>
            <div class="field">
                <label for="subject">Subject</label>
                <input type="text" id="subject" name="subject" value="<?= htmlspecialchars($_POST['subject'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
            </div>
            <div class="field">
                <label for="message">Message</label>
                <textarea id="message" name="message" rows="4" required><?= htmlspecialchars($_POST['message'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
            </div>
            <button type="submit" class="de-btn-dark" style="border:none;cursor:pointer;width:100%;">Send Message</button>
        </form>
    </div>

    <div class="contact-box">
        <h2>DriveEasy Support</h2>
        <p class="info-item"><strong>Email:</strong> info@driveeasy.com</p>
        <p class="info-item"><strong>Phone:</strong> +254 700 000 000</p>
        <p class="info-item"><strong>Location:</strong> Nairobi, Kenya</p>
        <p class="info-item"><strong>Hours:</strong> Mon–Sun, 7:00 AM – 8:00 PM</p>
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