<?php
// Chế độ bảo trì: chỉ cần tạo file này trên máy chủ
if (is_file('/etc/shopvpp/baotri')) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    exit('<h2>Hệ thống đang bảo trì, vui lòng quay lại sau ít phút.</h2>');
}
// Đọc từ biến môi trường (khi chạy trên Azure); nếu chưa đặt sẽ dùng giá trị local mặc định
$DB_HOST   = getenv('DB_HOST') ?: '127.0.0.1';
$DB_PORT   = getenv('DB_PORT') ?: '3306';
$DB_NAME   = getenv('DB_NAME') ?: 'shop_vpp';
$DB_USER   = getenv('DB_USER') ?: 'root';
$DB_PASS   = getenv('DB_PASS') ?: '';
$DB_SSL_CA = getenv('DB_SSL_CA') ?: '';

$SHOP_NAME  = getenv('SHOP_NAME') ?: 'Văn phòng phẩm Pastel';
$UPLOAD_DIR = __DIR__ . '/uploads';

$pdoOptions = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

if ($DB_SSL_CA !== '' && file_exists($DB_SSL_CA) && defined('PDO::MYSQL_ATTR_SSL_CA')) {
    $pdoOptions[PDO::MYSQL_ATTR_SSL_CA] = $DB_SSL_CA;
    if (defined('PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT')) {
        $pdoOptions[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = false;
    }
}

try {
    $dsn = "mysql:host={$DB_HOST};port={$DB_PORT};dbname={$DB_NAME};charset=utf8mb4";
    $pdo = new PDO($dsn, $DB_USER, $DB_PASS, $pdoOptions);
} catch (PDOException $e) {
    http_response_code(500);
    die('Không thể kết nối cơ sở dữ liệu MySQL: ' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'));
}