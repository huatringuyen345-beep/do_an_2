<?php
/* Chuyển phiên admin sang xem thử quyền chỉ đọc; không đổi tài khoản trong database. */

require_once __DIR__ . '/_bootstrap.php';
admin_require_staff();

if (!admin_is_root_admin()) {
    admin_forbidden();
}
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Phương thức không được hỗ trợ.');
}

admin_verify_csrf();
$action = admin_post_string('action', 20);
if ($action === 'preview') {
    $role = admin_post_string('role', 30);
    if (!isset(ADMIN_STAFF_ROLE_PERMISSIONS[$role])) {
        admin_flash('error', 'Nhiệm vụ xem thử không hợp lệ.');
    } else {
        $_SESSION['admin_preview_role'] = $role;
        admin_flash('success', 'Đang xem thử giao diện theo nhiệm vụ ' . ADMIN_STAFF_ROLE_LABELS[$role] . '.');
    }
} elseif ($action === 'return') {
    unset($_SESSION['admin_preview_role']);
    admin_flash('success', 'Đã quay lại quyền quản trị đầy đủ.');
} else {
    admin_flash('error', 'Thao tác không hợp lệ.');
}

admin_redirect(admin_url(admin_home_path()));
