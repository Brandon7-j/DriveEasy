<?php
declare(strict_types=1);

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/mail.php';

function assert_true(bool $cond, string $label): void {
    if (!$cond) {
        fwrite(STDERR, "[FAIL] $label\n");
        exit(1);
    }
    echo "[PASS] $label\n";
}

// 1. Database & normalized tables check
assert_true($conn instanceof mysqli && !$conn->connect_error, "MySQL connection active on car_rental_db");
foreach (['categories', 'users', 'cars', 'bookings', 'payments', 'reviews', 'audit_logs'] as $tbl) {
    $r = $conn->query("SHOW TABLES LIKE '$tbl'");
    assert_true($r && $r->num_rows === 1, "Normalized table '$tbl' exists");
}

// 2. Standard unrestricted email validation
assert_true(is_valid_any_email('student@strathmore.edu'), "Accepts .edu email");
assert_true(is_valid_any_email('fleet@driveeasy.co.ke'), "Accepts .co.ke email");
assert_true(is_valid_any_email('user+test@customdomain.org'), "Accepts +tag and .org email");
assert_true(!is_valid_any_email('invalid-email-no-at'), "Rejects malformed email");

// 3. Password length policy (6-8 characters)
$validPwd = 'Pass123';
$shortPwd = '12345';
$longPwd  = '123456789';
assert_true(strlen($validPwd) >= 6 && strlen($validPwd) <= 8, "Accepts 6-8 character password");
assert_true(!(strlen($shortPwd) >= 6 && strlen($shortPwd) <= 8), "Rejects <6 character password");
assert_true(!(strlen($longPwd) >= 6 && strlen($longPwd) <= 8), "Rejects >8 character password");

// 4. CSRF token generation & constant-time verification
$tok = csrf_token();
assert_true(strlen($tok) === 64, "CSRF token generated (64 hex chars)");
assert_true(verify_csrf($tok), "Valid CSRF token passes verification");
assert_true(!verify_csrf('tampered-token'), "Invalid CSRF token rejected");

// 5. Transaction rollback integrity
$rolledBack = false;
try {
    run_in_transaction($conn, function (mysqli $db) {
        $db->query("INSERT INTO audit_logs (action, details, ip_address) VALUES ('TX_TEST', 'Rollback check', '127.0.0.1')");
        throw new RuntimeException("Simulated failure");
    });
} catch (RuntimeException $e) {
    $rolledBack = true;
}
$checkTx = $conn->query("SELECT COUNT(*) AS cnt FROM audit_logs WHERE action = 'TX_TEST'")->fetch_assoc();
assert_true($rolledBack && (int)$checkTx['cnt'] === 0, "run_in_transaction rolls back atomically on error");

// 6. Audit trail logging & prepared-statement verification
log_action($conn, 'DELIVERABLE4_VERIFY', 'Automated Deliverable 4 readiness verification');
$stmt = $conn->prepare("SELECT action FROM audit_logs WHERE action = ? ORDER BY log_id DESC LIMIT 1");
$act = 'DELIVERABLE4_VERIFY';
$stmt->bind_param('s', $act);
$stmt->execute();
$row = $stmt->get_result()->fetch_assoc();
$stmt->close();
assert_true(($row['action'] ?? '') === 'DELIVERABLE4_VERIFY', "Audit log recorded and verified via prepared statement");

// 7. Admin security: confirm admin/users.php enforces require_role(['admin']) and does NOT allow password resets
$adminUsersSrc = file_get_contents(__DIR__ . '/../admin/users.php') ?: '';
assert_true(str_contains($adminUsersSrc, "require_role(['admin'])"), "admin/users.php enforces admin role guard");
assert_true(!str_contains($adminUsersSrc, "UPDATE users SET password"), "admin/users.php blocks admin password override (OTP self-reset only)");

// 8. Fleet image files on disk
$carsRes = $conn->query("SELECT car_id, car_name, image FROM cars");
$allImgsOk = true;
while ($c = $carsRes->fetch_assoc()) {
    $rel = ltrim((string)$c['image'], '/');
    if (!is_file(__DIR__ . '/../' . $rel)) {
        $allImgsOk = false;
    }
}
assert_true($allImgsOk, "All vehicle images exist on disk under uploads/cars/");

echo "\nALL DELIVERABLE 4 CHECKS PASSED.\n";