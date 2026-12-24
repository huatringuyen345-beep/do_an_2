<?php
require_once __DIR__ . '/../backend/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

customer_require_account('TaiKhoan.php');
if (!csrf_verify($_POST['csrf_token'] ?? null)) {
    http_response_code(403);
    echo 'Phiên làm việc đã hết hạn.';
    exit;
}

$userId = (int) ($_SESSION['account']['id'] ?? 0);
$table = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
if ($table && $table->num_rows > 0) {
    $stmt = $conn->prepare(
        "UPDATE thong_bao_khach_hang
         SET da_doc = 1
         WHERE da_doc = 0
           AND ma_nguoi_dung = ?"
    );
    $stmt->bind_param('i', $userId);
    $stmt->execute();
    $stmt->close();
}

header('Content-Type: application/json; charset=utf-8');
echo json_encode(['success' => true], JSON_UNESCAPED_UNICODE);
