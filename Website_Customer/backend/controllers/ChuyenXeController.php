<?php
require_once __DIR__ . '/../bootstrap.php';
header('Content-Type: application/json; charset=utf-8');

$routeSlug = $_GET['route'] ?? '';
$travelDate = $_GET['date'] ?? '';
$validDate = is_string($travelDate)
    && preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate) === 1
    && checkdate((int)substr($travelDate, 5, 2), (int)substr($travelDate, 8, 2), (int)substr($travelDate, 0, 4));
if ($validDate) {
    $scheduleStart = date('Y-m-d');
    $scheduleEnd = date('Y-m-d', strtotime('+15 days'));
    $validDate = $travelDate >= $scheduleStart && $travelDate <= $scheduleEnd;
}

if ((!is_string($routeSlug) || (!preg_match('/^[a-z0-9-]{1,150}$/', $routeSlug) && $routeSlug !== 'all')) || !$validDate) {
    http_response_code(400);
    echo json_encode(['error' => 'Tuyến đường hoặc ngày khởi hành không hợp lệ.'], JSON_UNESCAPED_UNICODE);
    exit;
}

if (!isset($conn) || !($conn instanceof mysqli)) {
    http_response_code(503);
    echo json_encode(['error' => 'Không thể kết nối cơ sở dữ liệu.'], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    require_once __DIR__ . '/../models/DatVeModel.php';
    $model = new DatVeModel($conn);
    echo json_encode(
        ['trips' => $routeSlug === 'all'
            ? $model->layDanhSachChuyenMoBanMienNam($travelDate)
            : $model->layDanhSachChuyenMoBan($routeSlug, $travelDate)],
        JSON_UNESCAPED_UNICODE
    );
} catch (Throwable $error) {
    error_log('Scheduled trip lookup failed: ' . $error->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Không thể tải lịch chuyến. Vui lòng thử lại.'], JSON_UNESCAPED_UNICODE);
}
