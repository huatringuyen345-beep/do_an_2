<?php
/*
 * Khung giao diện chung khu quản lý: tiêu đề/trạng thái thông báo, menu theo quyền,
 * thông tin người dùng hiện tại và nút đăng xuất.
 *
 * Menu chỉ hiện các chức năng tài khoản được phép dùng; việc chặn truy cập thật
 * nằm ở admin_require_permission() trong từng trang (không chỉ ẩn nút).
 */

$activePage = $activePage ?? '';
$pageTitle = $pageTitle ?? 'Khu vực quản lý';
$flash = admin_take_flash();
$currentUser = $_SESSION['account'];
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// [khóa trang, nhãn, đường dẫn, quyền cần có (null = ai cũng thấy, 'admin' = chỉ admin), biểu tượng]
$navGroups = [
    'TỔNG QUAN' => [
        ['dashboard', 'Tổng quan', 'modules/dashboard/dashboard.php', 'xem_dashboard', '◧'],
    ],
    'BÁN VÉ' => [
        ['counter', 'Bán vé tại quầy', 'modules/bookings/counter.php', 'dat_ve', '✚'],
        ['bookings', 'Đặt vé', 'modules/bookings/bookings.php', 'dat_ve', '▣'],
        ['payments', 'Thanh toán', 'modules/payments/payments.php', 'thanh_toan', '₫'],
    ],
    'VẬN HÀNH' => [
        ['trips', 'Chuyến xe', 'modules/trips/trips.php', 'chuyen_xe', '◷'],
        ['fleet', 'Tuyến & đội xe', 'modules/fleet/fleet.php', ['xe', 'tuyen'], '▤'],
        ['services', 'Đơn dịch vụ', 'modules/services/services.php', 'dich_vu', '▧'],
    ],
    'CON NGƯỜI' => [
        ['customers', 'Khách hàng', 'modules/users/customers.php', 'khach_hang', '☺'],
        ['drivers', 'Tài xế', 'modules/users/drivers.php', 'nhan_vien', '⚑'],
        ['staff', 'Nhân viên & phân quyền', 'modules/users/staff.php', 'admin', '⚿'],
        ['contacts', 'Liên hệ', 'modules/support/contacts.php', 'lien_he', '✉'],
        ['reviews', 'Đánh giá khách hàng', 'modules/support/reviews.php', 'lien_he', '★'],
    ],
    'NỘI DUNG' => [
        ['news', 'Tin tức & thông báo', 'modules/content/news.php', 'noi_dung', '✦'],
        ['service-banners', 'Banner trang Dịch vụ', 'modules/content/service-banners.php', 'noi_dung', '▧'],
    ],
    'BÁO CÁO' => [
        ['reports', 'Thống kê doanh thu', 'modules/reports/reports.php', 'thong_ke', '▥'],
        ['audit', 'Nhật ký hoạt động', 'modules/audit/audit.php', 'admin', '☰'],
    ],
];
$navAllowed = static function ($permission): bool {
    if ($permission === null) {
        return true;
    }
    if ($permission === 'admin') {
        return admin_is_admin();
    }

    return admin_can($permission);
};
$homeLink = admin_url(admin_home_path());
?>
<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= admin_e($pageTitle) ?> | Tài Nguyên</title>
    <link rel="stylesheet" href="<?= admin_e(admin_asset_url('css/admin.css')) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/admin.css') ?>">
</head>
<body>
<div class="admin-shell">
    <aside class="sidebar">
        <a class="brand" href="<?= admin_e($homeLink) ?>"><span class="brand-mark">TN</span><span>Tài Nguyên<small>QUẢN LÝ VẬN TẢI</small></span></a>
        <nav class="side-nav" aria-label="Điều hướng quản lý">
            <?php foreach ($navGroups as $groupLabel => $items): ?>
                <?php $visible = array_filter($items, static fn ($item) => $navAllowed($item[3])); ?>
                <?php if (!$visible) { continue; } ?>
                <p class="nav-caption"><?= admin_e($groupLabel) ?></p>
                <?php foreach ($visible as $item): ?>
                    <a class="<?= $activePage === $item[0] ? 'active' : '' ?>" href="<?= admin_e(admin_url($item[2])) ?>"><span class="nav-icon"><?= admin_e($item[4]) ?></span><span><?= admin_e($item[1]) ?></span></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom">
            <div class="user-chip"><span class="avatar"><?= admin_e(mb_substr($currentUser['name'], 0, 1, 'UTF-8')) ?></span><span><?= admin_e($currentUser['name']) ?><small><?= admin_e(admin_role_label((string) $currentUser['role'])) ?></small></span></div>
            <form method="post" action="<?= admin_e(admin_project_url('Website_Customer/pages/Logout.php')) ?>">
                <input type="hidden" name="area" value="staff">
                <input type="hidden" name="csrf_token" value="<?= admin_e($_SESSION['csrf_token']) ?>">
                <button class="logout-button" type="submit">Đăng xuất</button>
            </form>
        </div>
    </aside>
    <main class="main-panel">
        <header class="topbar">
            <div><p class="eyebrow">TÀI NGUYÊN / QUẢN LÝ</p><h1><?= admin_e($pageTitle) ?></h1></div>
            <div class="topbar-user">
                <span class="avatar avatar-small"><?= admin_e(mb_substr($currentUser['name'], 0, 1, 'UTF-8')) ?></span>
                <span><?= admin_e($currentUser['name']) ?></span>
                <a class="button button-light topbar-profile-link" href="<?= admin_e(admin_url('modules/users/profile.php')) ?>">Thông tin cá nhân</a>
                <form method="post" action="<?= admin_e(admin_project_url('Website_Customer/pages/Logout.php')) ?>">
                    <input type="hidden" name="area" value="staff">
                    <input type="hidden" name="csrf_token" value="<?= admin_e($_SESSION['csrf_token']) ?>">
                    <button class="topbar-logout" type="submit">Đăng xuất</button>
                </form>
            </div>
        </header>
        <div class="content">
            <?php if ($flash): ?>
                <div class="notice <?= $flash['type'] === 'error' ? 'notice-error' : 'notice-success' ?>" role="status"><?= admin_e($flash['message']) ?></div>
            <?php endif; ?>
            <?php if (admin_is_admin() && (!admin_table_exists('quyen_nguoi_dung') || !admin_table_exists('ho_so_tai_xe') || !admin_table_exists('nhat_ky_hoat_dong'))): ?>
                <div class="notice notice-error" role="alert">Database còn thiếu bảng của migration 009 (phân quyền, hồ sơ tài xế hoặc nhật ký). Hãy sao lưu rồi chạy <code>database/migrations/009_admin_permissions_audit.sql</code>. Sau đó tải lại trang.</div>
            <?php endif; ?>
