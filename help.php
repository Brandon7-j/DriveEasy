<?php
declare(strict_types=1);

require_once __DIR__ . '/config/db.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>DriveEasy | User Manual &amp; Troubleshooting</title>
    <link rel="stylesheet" href="<?= htmlspecialchars(driveeasy_asset('assets/css/style.css'), ENT_QUOTES, 'UTF-8') ?>">
    <style>
        .help-shell {
            flex: 1;
            max-width: 1020px;
            width: 100%;
            margin: 36px auto 52px;
            padding: 0 20px;
        }
        .help-hero {
            background: linear-gradient(155deg, #071426 0%, #0f294a 68%, #163a66 100%);
            color: #ffffff;
            border-radius: 18px;
            padding: 32px 34px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            box-shadow: 0 18px 42px rgba(7, 20, 38, 0.12);
            margin-bottom: 24px;
        }
        .help-pill {
            display: inline-block;
            background: rgba(245, 158, 11, 0.16);
            color: #fbbf24;
            border: 1px solid rgba(245, 158, 11, 0.35);
            padding: 4px 12px;
            border-radius: 999px;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            margin-bottom: 10px;
        }
        .help-hero h1 {
            font-size: 1.85rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            margin-bottom: 6px;
        }
        .help-hero p {
            color: #cbd5e1;
            font-size: 0.95rem;
            max-width: 620px;
        }
        .help-hero-actions {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
        }
        .help-back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: rgba(255, 255, 255, 0.12);
            color: #ffffff;
            border: 1px solid rgba(255, 255, 255, 0.25);
            padding: 9px 16px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 700;
            text-decoration: none;
            cursor: pointer;
            transition: background-color 0.15s ease;
        }
        .help-back-btn:hover {
            background: rgba(255, 255, 255, 0.22);
        }
        .help-filter-bar {
            background: #ffffff;
            border: 1px solid #e6e1d6;
            border-radius: 14px;
            padding: 14px 18px;
            margin-bottom: 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 12px;
            box-shadow: 0 8px 24px rgba(7, 20, 38, 0.05);
        }
        .help-search-input {
            flex: 1;
            min-width: 240px;
            padding: 10px 14px;
            border: 1.5px solid #cbd5e1;
            border-radius: 10px;
            font-size: 0.92rem;
        }
        .help-search-input:focus {
            outline: none;
            border-color: #0f294a;
            box-shadow: 0 0 0 3px rgba(15, 41, 74, 0.12);
        }
        .help-stack {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .help-card {
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e6e1d6;
            padding: 24px 28px;
            box-shadow: 0 12px 30px rgba(7, 20, 38, 0.06);
        }
        .help-card-head {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 12px;
        }
        .help-num {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            background: #071426;
            color: #fbbf24;
            font-size: 0.88rem;
            font-weight: 800;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .help-card h2 {
            font-size: 1.2rem;
            font-weight: 800;
            color: #071426;
            margin: 0;
        }
        .help-card p {
            color: #334155;
            font-size: 0.95rem;
            line-height: 1.6;
        }
        .help-inline-link {
            color: #0f294a;
            font-weight: 700;
            text-decoration: underline;
        }
        .help-code {
            background: #fef2f2;
            color: #be123c;
            border: 1px solid #fecdd3;
            padding: 2px 7px;
            border-radius: 6px;
            font-family: Consolas, Monaco, monospace;
            font-size: 0.85em;
            font-weight: 600;
        }
        .help-err-list {
            list-style: none;
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 8px;
        }
        .help-err-item {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 4px solid #071426;
            border-radius: 10px;
            padding: 12px 16px;
            font-size: 0.92rem;
            color: #1e293b;
            line-height: 1.5;
        }
        .help-err-item strong {
            color: #071426;
        }
        .help-empty {
            display: none;
            text-align: center;
            padding: 32px 20px;
            color: #64748b;
            font-size: 0.94rem;
            background: #ffffff;
            border-radius: 16px;
            border: 1px solid #e6e1d6;
        }
        @media (max-width: 720px) {
            .help-hero { padding: 24px 20px; }
            .help-card { padding: 20px; }
            .help-hero h1 { font-size: 1.5rem; }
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
            <a href="my-bookings.php">My Bookings</a>
            <a href="contact.php">Contact</a>
            <a href="help.php" class="active">Help</a>
        </nav>
        <div class="de-actions">
            <?php if (!empty($_SESSION['user_id']) || !empty($_SESSION['admin_id'])): ?>
                <a href="logout.php" class="de-btn-ghost">Logout</a>
            <?php else: ?>
                <a href="login.php" class="de-btn-ghost">Login</a>
                <a href="register.php" class="de-btn-amber">Sign Up</a>
            <?php endif; ?>
        </div>
    </div>
</header>

<main class="help-shell">
    <section class="help-hero">
        <div>
            <span class="help-pill">Documentation &amp; Support</span>
            <h1>DriveEasy User Manual &amp; Troubleshooting</h1>
            <p>Step-by-step guidance for customer bookings, fleet administration, and resolving common setup or reservation issues.</p>
        </div>
        <div class="help-hero-actions">
            <a href="javascript:history.back()" id="helpBackBtn" class="help-back-btn">&larr; Back</a>
        </div>
    </section>

    <div class="help-filter-bar">
        <input type="search" id="helpSearch" class="help-search-input"
               placeholder="Filter manual topics or error messages (e.g. pickup date, MySQL, reports)..."
               aria-label="Filter manual topics">
        <span id="helpCount" style="font-size:0.84rem;color:#64748b;font-weight:600;">3 sections shown</span>
    </div>

    <div class="help-stack" id="helpSections">
        <article class="help-card" data-searchable>
            <div class="help-card-head">
                <span class="help-num">1</span>
                <h2>Customer Booking Workflow</h2>
            </div>
            <p>
                Sign in via <a href="login.php" class="help-inline-link">login.php</a>, filter vehicles by make, model,
                plate, or category on <a href="cars.php" class="help-inline-link">cars.php</a>, select valid pickup and
                return dates, choose a payment method, and confirm your reservation under
                <a href="my-bookings.php" class="help-inline-link">my-bookings.php</a>.
            </p>
        </article>

        <article class="help-card" data-searchable>
            <div class="help-card-head">
                <span class="help-num">2</span>
                <h2>Admin &amp; Staff Operations</h2>
            </div>
            <p>
                Authorized administrators can add vehicles, update daily rates or availability status, remove records,
                filter printable booking revenue reports, and review system audit logs from the admin portal.
            </p>
        </article>

        <article class="help-card" data-searchable>
            <div class="help-card-head">
                <span class="help-num">3</span>
                <h2>Common Error Messages &amp; Fixes</h2>
            </div>
            <ul class="help-err-list">
                <li class="help-err-item">
                    <strong>Return date must be at least 1 day after pickup date:</strong> Choose a return date later than your pickup date.
                </li>
                <li class="help-err-item">
                    <strong>Selected vehicle is no longer available:</strong> Another transaction reserved the car; pick an available vehicle.
                </li>
                <li class="help-err-item">
                    <strong>Database Connection Failed:</strong> Verify XAMPP MySQL is running and <code class="help-code">car_rental_db</code> is imported.
                </li>
            </ul>
        </article>
    </div>

    <div class="help-empty" id="helpEmpty">
        No matching manual sections or error fixes found for your search.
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
<script>
document.addEventListener('DOMContentLoaded', function () {
    const searchInput = document.getElementById('helpSearch');
    const cards = Array.from(document.querySelectorAll('#helpSections .help-card'));
    const emptyBox = document.getElementById('helpEmpty');
    const countEl = document.getElementById('helpCount');
    const backBtn = document.getElementById('helpBackBtn');

    if (backBtn && window.history.length <= 1) {
        backBtn.setAttribute('href', 'index.php');
    }

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const q = searchInput.value.trim().toLowerCase();
            let visible = 0;

            cards.forEach(function (card) {
                const match = !q || card.textContent.toLowerCase().includes(q);
                card.style.display = match ? '' : 'none';
                if (match) visible++;
            });

            if (countEl) {
                countEl.textContent = visible + (visible === 1 ? ' section shown' : ' sections shown');
            }
            if (emptyBox) {
                emptyBox.style.display = visible === 0 ? 'block' : 'none';
            }
        });
    }
});
</script>
</body>
</html>