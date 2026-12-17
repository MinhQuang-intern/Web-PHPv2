<?php
// Mỗi trang public nạp file này trước khi xuất HTML.
declare(strict_types=1);
date_default_timezone_set('Asia/Ho_Chi_Minh');
ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true, 'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store');
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/layout.php';
$config = require __DIR__ . '/../config/database.php';
try {
    $pdo = new PDO(
        "mysql:host={$config['host']};port={$config['port']};dbname={$config['name']};charset=utf8mb4",
        $config['user'], $config['password'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
         PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
         PDO::ATTR_EMULATE_PREPARES => false]
    );
    if (!empty($_SESSION['user_id'])) {
        $profile = $pdo->prepare('SELECT full_name FROM users WHERE id = ?');
        $profile->execute([$_SESSION['user_id']]);
        $name = $profile->fetchColumn();
        if ($name === false) {
            unset($_SESSION['user_id'], $_SESSION['full_name']);
        } else {
            $_SESSION['full_name'] = $name;
        }
    }
} catch (PDOException $e) {
    error_log($e->getMessage());
    http_response_code(503);
    exit('Chưa kết nối được database. Hãy bật MySQL, import database/schema.sql và kiểm tra config/database.php.');
}
