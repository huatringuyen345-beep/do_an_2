<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this account tool from the command line.\n");
}

$host = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$database = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $username, $password, $database);
$conn->set_charset('utf8mb4');
$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

$email = 'huatringuyen345@gmail.com';
$name = 'Hứa Trí Nguyên';
$phone = '0913038121';
$plainPassword = '12345678';
$passwordHash = password_hash($plainPassword, PASSWORD_BCRYPT);

$find = $conn->prepare('SELECT ma_nguoi_dung FROM nguoi_dung WHERE email = ? LIMIT 1');
$find->bind_param('s', $email);
$find->execute();
$existing = $find->get_result()->fetch_assoc();
$find->close();

if ($existing) {
    $stmt = $conn->prepare(
        'UPDATE nguoi_dung SET ho_ten = ?, so_dien_thoai = ?, mat_khau = ?, trang_thai = "hoat_dong" WHERE email = ?'
    );
    $stmt->bind_param('ssss', $name, $phone, $passwordHash, $email);
    $stmt->execute();
    $userId = (int) $existing['ma_nguoi_dung'];
} else {
    $role = $conn->query(
        "SELECT ma_vai_tro FROM vai_tro WHERE ten_vai_tro = 'khach_hang' LIMIT 1"
    )->fetch_assoc();
    if (!$role) {
        throw new RuntimeException('Missing customer role.');
    }
    $roleId = (int) $role['ma_vai_tro'];
    $stmt = $conn->prepare(
        'INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, trang_thai)
         VALUES (?, ?, ?, ?, ?, "hoat_dong")'
    );
    $stmt->bind_param('issss', $roleId, $name, $email, $phone, $passwordHash);
    $stmt->execute();
    $userId = (int) $conn->insert_id;
}
$stmt->close();

echo "Customer account ready: $email ($userId)\n";
