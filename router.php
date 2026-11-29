<?php
$uriPath  = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$relPath  = preg_replace('#^/driveeasy/?#', '/', $uriPath);
$fullPath = realpath(__DIR__ . '/' . ltrim($relPath, '/'));
$rootDir  = realpath(__DIR__);

if ($fullPath && $rootDir && str_starts_with($fullPath, $rootDir) && is_file($fullPath)) {
    if (preg_match('/\.php$/i', $fullPath)) {
        chdir(dirname($fullPath));
        require $fullPath;
        return true;
    }

    if (str_starts_with($uriPath, '/driveeasy/')) {
        $ext = strtolower(pathinfo($fullPath, PATHINFO_EXTENSION));
        $mimeMap = [
            'css'  => 'text/css; charset=UTF-8',
            'js'   => 'application/javascript; charset=UTF-8',
            'json' => 'application/json; charset=UTF-8',
            'jpg'  => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png'  => 'image/png',
            'gif'  => 'image/gif',
            'svg'  => 'image/svg+xml',
            'webp' => 'image/webp',
            'ico'  => 'image/x-icon',
        ];
        if (isset($mimeMap[$ext])) {
            header('Content-Type: ' . $mimeMap[$ext]);
        }
        readfile($fullPath);
        return true;
    }

    return false;
}

require __DIR__ . '/index.php';
return true;