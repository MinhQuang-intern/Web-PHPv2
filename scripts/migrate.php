<?php
// Chạy một lần bằng CLI; không có thao tác DROP hoặc DELETE.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
$config = require __DIR__.'/../config/database.php';
$pdo = new PDO("mysql:host={$config['host']};port={$config['port']};dbname={$config['name']};charset=utf8mb4", $config['user'], $config['password'], [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
$sql = file_get_contents(__DIR__.'/../database/migrations/001_purchase_requests.sql');
foreach (preg_split('/;\s*(?:\r?\n|$)/', trim($sql)) as $statement) {
    if (trim($statement) !== '') $pdo->exec($statement);
}
echo "OK: purchase_requests, supplier_quotes, quote_decisions. Du lieu cu duoc giu nguyen.\n";
