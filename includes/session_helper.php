<?php
// includes/session_helper.php - Signed cookie fallback for stateless serverless (Vercel)

define('DLSB_AUTH_SECRET', getenv('APP_SECRET') ?: 'dlsb_fifo_secret_key_2026_unimal');
define('DLSB_AUTH_COOKIE', 'dlsb_auth');

function dlsb_session_init(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (!isset($_SESSION['role']) && !empty($_COOKIE[DLSB_AUTH_COOKIE])) {
        $parts = explode('.', $_COOKIE[DLSB_AUTH_COOKIE], 2);
        if (count($parts) === 2) {
            [$payload_b64, $sig] = $parts;
            $expected = hash_hmac('sha256', $payload_b64, DLSB_AUTH_SECRET);
            if (hash_equals($expected, $sig)) {
                $data = json_decode(base64_decode($payload_b64), true);
                if (is_array($data) && !empty($data['role']) && ($data['exp'] ?? 0) > time()) {
                    $_SESSION['role'] = $data['role'];
                    $_SESSION['nama'] = $data['nama'] ?? 'User';
                    $_SESSION['nim']  = $data['nim'] ?? null;
                }
            }
        }
    }
}

function dlsb_set_auth(string $role, string $nama, ?string $nim = null): void {
    $_SESSION['role'] = $role;
    $_SESSION['nama'] = $nama;
    $_SESSION['nim']  = $nim;

    $payload = json_encode([
        'role' => $role,
        'nama' => $nama,
        'nim'  => $nim,
        'exp'  => time() + (86400 * 7)
    ]);
    $payload_b64 = base64_encode($payload);
    $sig = hash_hmac('sha256', $payload_b64, DLSB_AUTH_SECRET);
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');

    setcookie(DLSB_AUTH_COOKIE, $payload_b64 . '.' . $sig, [
        'expires'  => time() + (86400 * 7),
        'path'     => '/',
        'httponly' => true,
        'secure'   => $is_https,
        'samesite' => 'Lax'
    ]);
}

function dlsb_clear_auth(): void {
    $_SESSION = [];
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    setcookie(DLSB_AUTH_COOKIE, '', [
        'expires'  => time() - 3600,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}
