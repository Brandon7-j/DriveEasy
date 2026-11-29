<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function is_logged_in(): bool
{
    return !empty($_SESSION['user_id']);
}

function is_admin(): bool
{
    return is_logged_in() && ($_SESSION['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        header('Location: index.php');
        exit;
    }
}

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function render_nav(string $prefix = ''): void
{
    ?>
    <header class="topbar">
        <div class="container nav-inner">
            <a class="brand" href="<?= $prefix ?>index.php">DriveEasy</a>
            <nav class="nav-links">
                <a href="<?= $prefix ?>index.php">Home</a>
                <a href="<?= $prefix ?>cars.php">Cars</a>
                <a href="<?= $prefix ?>my-bookings.php">My Bookings</a>
                <a href="<?= $prefix ?>contact.php">Contact</a>
                <?php if (is_logged_in()): ?>
                    <?php if (is_admin()): ?>
                        <a href="<?= $prefix ?>admin/index.php">Admin</a>
                    <?php endif; ?>
                    <span class="nav-user"><?= e($_SESSION['full_name'] ?? 'User') ?></span>
                    <a class="btn btn-sm" href="<?= $prefix ?>logout.php">Logout</a>
                <?php else: ?>
                    <a href="<?= $prefix ?>login.php">Login</a>
                    <a class="btn btn-sm" href="<?= $prefix ?>register.php">Register</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>
    <?php
}