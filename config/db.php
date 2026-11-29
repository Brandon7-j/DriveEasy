<?php
declare(strict_types=1);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$DB_HOST = 'localhost';
$DB_USER = 'root';
$DB_PASS = '';
$DB_NAME = 'car_rental_db';

$conn = new mysqli($DB_HOST, $DB_USER, $DB_PASS, $DB_NAME);
if ($conn->connect_error) {
    die('Database connection failed: ' . htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}
$conn->set_charset('utf8mb4');

if (!function_exists('e')) {
    function e($value): string {
        return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string {
        if (empty($_SESSION['csrf_token']) || !is_string($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }
}

if (!function_exists('verify_csrf')) {
    function verify_csrf(?string $token): bool {
        if (!$token || empty($_SESSION['csrf_token'])) {
            return false;
        }
        return hash_equals((string)$_SESSION['csrf_token'], $token);
    }
}

if (!function_exists('log_action')) {
    function log_action(mysqli $conn, string $action, string $details, ?int $userId = null): void {
        if ($userId === null) {
            if (!empty($_SESSION['user_id'])) {
                $userId = (int)$_SESSION['user_id'];
            } elseif (!empty($_SESSION['admin_id'])) {
                $userId = (int)$_SESSION['admin_id'];
            }
        }
        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        $stmt = $conn->prepare("INSERT INTO audit_logs (user_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        if ($stmt) {
            $stmt->bind_param('isss', $userId, $action, $details, $ip);
            $stmt->execute();
            $stmt->close();
        }
    }
}

if (!function_exists('is_valid_any_email')) {
    function is_valid_any_email(string $email): bool {
        $clean = trim($email);
        if ($clean === '') {
            return false;
        }
        return filter_var($clean, FILTER_VALIDATE_EMAIL) !== false;
    }
}

if (!function_exists('driveeasy_base_url')) {
    function driveeasy_base_url(): string {
        $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '');
        $appRoot = realpath(__DIR__ . '/..');
        if ($docRoot && $appRoot) {
            $docNorm = rtrim(str_replace('\\', '/', $docRoot), '/');
            $appNorm = rtrim(str_replace('\\', '/', $appRoot), '/');
            if (stripos($appNorm, $docNorm) === 0) {
                $rel = substr($appNorm, strlen($docNorm));
                return $rel === '' ? '' : '/' . ltrim($rel, '/');
            }
        }
        return '';
    }
}

if (!function_exists('driveeasy_asset')) {
    function driveeasy_asset(string $path): string {
        $clean = ltrim(str_replace('\\', '/', $path), '/');
        $base  = driveeasy_base_url();
        $full  = __DIR__ . '/../' . $clean;
        $ver   = is_file($full) ? (string)filemtime($full) : (string)time();
        return ($base !== '' ? $base : '') . '/' . $clean . '?v=' . $ver;
    }
}

if (!function_exists('require_role')) {
    function require_role(array $allowedRoles, string $redirectTo = ''): void {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }

        $uid  = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : 0);
        $role = (string)($_SESSION['role'] ?? '');
        if ($role === '' && !empty($_SESSION['admin_id'])) {
            $role = 'admin';
        }

        if ($uid <= 0 || $role === '' || !in_array($role, $allowedRoles, true)) {
            if ($uid > 0 && isset($GLOBALS['conn']) && $GLOBALS['conn'] instanceof mysqli) {
                log_action($GLOBALS['conn'], 'UNAUTHORIZED_ACCESS', "Blocked role '$role' from accessing " . ($_SERVER['REQUEST_URI'] ?? ''), $uid);
            }

            $base        = driveeasy_base_url();
            $reqUri      = parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: '';
            $isAdminArea = str_contains($reqUri, '/admin/');

            if ($redirectTo === '') {
                $target = $isAdminArea
                    ? ($base . '/admin/login.php?error=unauthorized')
                    : ($base . '/login.php?error=unauthorized');
            } else {
                $target = str_starts_with($redirectTo, '/') || str_starts_with($redirectTo, 'http')
                    ? $redirectTo
                    : ($base . '/' . ltrim($redirectTo, '/'));
            }

            $tgtUri = parse_url($target, PHP_URL_PATH) ?: '';
            if ($reqUri !== '' && $reqUri === $tgtUri) {
                http_response_code(403);
                exit('Access denied.');
            }

            header("Location: $target");
            exit;
        }

        if ($role === 'admin') {
            $_SESSION['admin_id'] = $uid;
            $_SESSION['user_id']  = $uid;
            $_SESSION['role']     = 'admin';
        } else {
            unset($_SESSION['admin_id']);
        }
    }
}

if (!function_exists('run_in_transaction')) {
    function run_in_transaction(mysqli $conn, callable $fn) {
        $conn->begin_transaction();
        try {
            $result = $fn($conn);
            $conn->commit();
            return $result;
        } catch (Throwable $e) {
            $conn->rollback();
            throw $e;
        }
    }
}