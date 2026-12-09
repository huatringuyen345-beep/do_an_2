<?php
declare(strict_types=1);

define('APP_SKIP_DATABASE', true);
require_once __DIR__ . '/../backend/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
    http_response_code(405);
    header('Allow: POST');
    echo json_encode(['error' => 'Yêu cầu không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    echo json_encode(
        ['count' => active_customer_count()],
        JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
    );
} catch (RuntimeException | JsonException $error) {
    error_log('Active customer endpoint failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Không cập nhật được số khách đang sử dụng.'], JSON_UNESCAPED_UNICODE);
}
