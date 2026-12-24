<?php
/*
 * Điểm đăng xuất dùng chung cho khách hàng và nhân viên:
 * chỉ nhận POST, kiểm tra CSRF, xóa phiên tài khoản và tạo lại session ID.
 */

require_once __DIR__ . '/../backend/bootstrap.php';
$isStaffLogout = (($_POST['area'] ?? '') === 'staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Phương thức không được hỗ trợ.');
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!csrf_verify($csrfToken)) {
    http_response_code(403);
    exit('Phiên làm việc không hợp lệ hoặc đã hết hạn. Vui lòng tải lại trang.');
}

try {
    forget_active_customer_activity();
} catch (RuntimeException | JsonException $error) {
    error_log('Active customer logout tracking failed: ' . $error->getMessage());
}
unset(
    $_SESSION['account'],
    $_SESSION['my_bookings'],
    $_SESSION['booking_result'],
    $_SESSION['service_booking_flash'],
    $_SESSION['recruitment_flash'],
    $_SESSION['contact_flash'],
    $_SESSION['admin_preview_role']
);
session_regenerate_id(true);
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));
$_SESSION['account_flash'] = ['success' => 'Bạn đã đăng xuất tài khoản an toàn thành công!'];

header('Location: ' . ($isStaffLogout ? '../../Website_Manage/admin/login.php' : 'Index.php'), true, 303);
exit;
