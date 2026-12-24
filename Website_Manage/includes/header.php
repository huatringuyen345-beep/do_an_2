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
$previewRole = admin_preview_role();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// [khóa trang, nhãn, đường dẫn, quyền cần có (null = ai cũng thấy, 'admin' = chỉ admin), biểu tượng]
$navGroups = [
    'TỔNG QUAN' => [
        ['dashboard', 'Tổng quan', 'modules/dashboard/dashboard.php', 'xem_dashboard', 'dashboard'],
    ],
    'YÊU CẦU KHÁCH HÀNG' => [
        ['requests', 'Tất cả yêu cầu', 'modules/requests/requests.php', ['dat_ve', 'dich_vu', 'lien_he'], 'bookings'],
        ['bookings', 'Đặt vé', 'modules/bookings/bookings.php', 'dat_ve', 'bookings'],
        ['services', 'Đơn dịch vụ', 'modules/services/services.php', 'dich_vu', 'services'],
        ['contacts', 'Liên hệ & hủy vé', 'modules/support/contacts.php', 'lien_he', 'contacts'],
        ['reviews', 'Đánh giá khách hàng', 'modules/support/reviews.php', 'lien_he', 'reviews'],
    ],
    'BÁN VÉ' => [
        ['counter', 'Bán vé tại quầy', 'modules/bookings/counter.php', 'dat_ve', 'counter'],
        ['payments', 'Thanh toán', 'modules/payments/payments.php', 'thanh_toan', 'payments'],
        ['promotions', 'Mã giảm giá', 'modules/bookings/promotions.php', 'admin', 'discount'],
    ],
    'VẬN HÀNH' => [
        ['trips', 'Chuyến xe', 'modules/trips/trips.php', 'chuyen_xe', 'trips'],
        ['fleet', 'Tuyến & đội xe', 'modules/fleet/fleet.php', ['xe', 'tuyen'], 'fleet'],
        ['route-stops', 'Trạm dừng theo tuyến', 'modules/fleet/route-stops.php', 'tuyen', 'fleet'],
        ['hotel-partners', 'Khách sạn đối tác', 'modules/services/partners.php', 'dich_vu', 'services'],
    ],
    'CON NGƯỜI' => [
        ['customers', 'Khách hàng', 'modules/users/customers.php', 'khach_hang', 'customers'],
        ['drivers', 'Tài xế', 'modules/users/drivers.php', 'nhan_vien', 'drivers'],
        ['staff', 'Nhân viên & phân công', 'modules/users/staff.php', 'admin', 'staff'],
    ],
    'NỘI DUNG' => [
        ['news', 'Tin tức & thông báo', 'modules/content/news.php', 'noi_dung', 'news'],
        ['tours', 'Tour du lịch', 'modules/content/tours.php', 'noi_dung', 'tours'],
        ['service-banners', 'Banner trang Dịch vụ', 'modules/content/service-banners.php', 'noi_dung', 'banners'],
    ],
    'BÁO CÁO' => [
        ['reports', 'Thống kê doanh thu', 'modules/reports/reports.php', 'thong_ke', 'reports'],
        ['audit', 'Nhật ký hoạt động', 'modules/audit/audit.php', 'admin', 'audit'],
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
<div class="admin-shell<?= $activePage === 'dashboard' ? ' dashboard-shell' : '' ?>">
    <aside class="sidebar" id="adminSidebar">
        <a class="brand" href="<?= admin_e($homeLink) ?>" aria-label="Tài Nguyên — trang quản lý" title="Tài Nguyên — trang quản lý"><span class="brand-mark">TN</span><span>Tài Nguyên<small>QUẢN LÝ VẬN TẢI</small></span></a>
        <nav class="side-nav" aria-label="Điều hướng quản lý">
            <?php foreach ($navGroups as $groupLabel => $items): ?>
                <?php $visible = array_filter($items, static fn ($item) => $navAllowed($item[3])); ?>
                <?php if (!$visible) { continue; } ?>
                <p class="nav-caption"><?= admin_e($groupLabel) ?></p>
                <?php foreach ($visible as $item): ?>
                    <a class="<?= $activePage === $item[0] ? 'active' : '' ?>" href="<?= admin_e(admin_url($item[2])) ?>" aria-label="<?= admin_e($item[1]) ?>" title="<?= admin_e($item[1]) ?>"><span class="nav-icon" data-icon="<?= admin_e($item[4]) ?>"><?= admin_nav_icon_svg($item[4]) ?></span><span><?= admin_e($item[1]) ?></span></a>
                <?php endforeach; ?>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-bottom<?= admin_is_root_admin() ? ' role-preview-visible' : '' ?>">
            <div class="user-chip"><span class="avatar"><?= admin_e(mb_substr($currentUser['name'], 0, 1, 'UTF-8')) ?></span><span><?= admin_e($currentUser['name']) ?><small><?= admin_e(admin_role_label((string) $currentUser['role'])) ?></small></span></div>
            <form method="post" action="<?= admin_e(admin_project_url('Website_Customer/pages/Logout.php')) ?>">
                <input type="hidden" name="area" value="staff">
                <input type="hidden" name="csrf_token" value="<?= admin_e($_SESSION['csrf_token']) ?>">
                <button class="logout-button" type="submit">Đăng xuất</button>
            </form>
            <?php if (admin_is_root_admin()): ?>
                <section class="role-preview-tools" aria-label="Xem thử phân quyền">
                    <p class="role-preview-heading">Xem thử theo nhiệm vụ</p>
                    <p class="role-preview-hint">Chỉ xem; không lưu thay đổi.</p>
                    <div class="role-preview-buttons">
                        <?php foreach (ADMIN_STAFF_ROLE_SHORT_LABELS as $role => $label): ?>
                            <form method="post" action="<?= admin_e(admin_url('preview-role.php')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                <input type="hidden" name="action" value="preview">
                                <input type="hidden" name="role" value="<?= admin_e($role) ?>">
                                <button class="role-preview-button" type="submit" aria-pressed="<?= $previewRole === $role ? 'true' : 'false' ?>" title="<?= admin_e(ADMIN_STAFF_ROLE_DESCRIPTIONS[$role]) ?>"><?= admin_e($label) ?></button>
                            </form>
                        <?php endforeach; ?>
                        <?php if ($previewRole !== null): ?>
                            <form class="role-preview-exit" method="post" action="<?= admin_e(admin_url('preview-role.php')) ?>">
                                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                <input type="hidden" name="action" value="return">
                                <button class="role-preview-button" type="submit">Quay về Admin</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </aside>
    <main class="main-panel">
        <header class="topbar">
        <div class="topbar-heading">
            <button class="sidebar-toggle" id="sidebarToggle" type="button" aria-controls="adminSidebar"
                    aria-expanded="true" aria-label="Thu gọn menu" title="Thu gọn menu">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
            <div><p class="eyebrow">TÀI NGUYÊN / QUẢN LÝ</p><h1><?= admin_e($pageTitle) ?></h1></div>
        </div>
            <div class="topbar-user">
                <span class="avatar avatar-small"><?= admin_e(mb_substr($currentUser['name'], 0, 1, 'UTF-8')) ?></span>
                <span><?= admin_e($currentUser['name']) ?></span>
            <span class="topbar-role"><?= admin_e(admin_role_label((string) $currentUser['role'])) ?></span>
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
            <?php if ($previewRole !== null): ?>
                <div class="notice role-preview-notice" role="status">
                    <span>Đang xem thử quyền <strong><?= admin_e(ADMIN_STAFF_ROLE_LABELS[$previewRole]) ?></strong>. Thao tác lưu bị khóa.</span>
                    <form method="post" action="<?= admin_e(admin_url('preview-role.php')) ?>">
                        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                        <input type="hidden" name="action" value="return">
                        <button class="button button-light button-small" type="submit">Quay về Admin</button>
                    </form>
                </div>
            <?php endif; ?>
            <?php if (admin_is_admin() && (!admin_table_exists('ho_so_tai_xe') || !admin_table_exists('nhat_ky_hoat_dong'))): ?>
                <div class="notice notice-error" role="alert">Database còn thiếu bảng hồ sơ tài xế hoặc nhật ký từ migration 009. Hãy sao lưu rồi chạy <code>database/migrations/009_admin_permissions_audit.sql</code>. Sau đó tải lại trang.</div>
            <?php endif; ?>
            <?php
            if (admin_can('thanh_toan') && admin_table_exists('thanh_toan')) {
                $activePayCount = (int) admin_scalar(
                    "SELECT COUNT(*) FROM thanh_toan
                     WHERE trang_thai = 'cho_thanh_toan'
                       AND ghi_chu LIKE '%đang thực hiện giao dịch%'"
                );
                if ($activePayCount > 0): ?>
                    <div class="notice role-preview-notice" role="status">
                        <span>Có <strong><?= $activePayCount ?></strong> khách hàng đang thực hiện giao dịch chờ chấp nhận thanh toán.</span>
                        <a class="button button-primary button-small" href="<?= admin_e(admin_url('modules/payments/payments.php?status=cho_thanh_toan')) ?>">Mở kiểm tra &amp; xác nhận →</a>
                    </div>
                <?php endif;
            }
            ?>
