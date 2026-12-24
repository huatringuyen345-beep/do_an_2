<?php
/*
 * Header dùng chung của website khách hàng: dựng menu trang, nạp CSS theo trang
 * và hiển thị liên kết đăng nhập/tài khoản/khu quản lý theo phiên và vai trò.
 */

require_once __DIR__ . '/../backend/bootstrap.php';

$cur = basename($_SERVER['SCRIPT_NAME']);
$account = $_SESSION['account'] ?? null;

$pageStyles = [
    'Index.php'      => 'pages/home.css',
    'TimKiem.php'    => 'pages/tim-kiem.css',
    'TraCuu.php'     => 'pages/tra-cuu.css',
    'DanhGia.php'    => 'pages/danh-gia.css',
    'DatVe.php'      => 'pages/booking.css',
    'DatDichVu.php'  => 'pages/booking.css',
    'LichTrinh.php'  => 'pages/routes.css',
    'GioiThieu.php'  => 'pages/gioi-thieu.css',
    'DichVu.php'     => 'pages/dich-vu.css',
    'DiemDungChan.php' => 'pages/dich-vu.css',
    'KhachSan.php'   => 'pages/dich-vu.css',
    'TourCombo.php' => 'pages/tour-combo.css',
    'TinTuc.php'     => 'pages/tin-tuc.css',
    'TuyenDung.php'  => 'pages/tuyen-dung.css',
    'HoTro.php'      => 'pages/ho-tro.css',
    'LienHe.php'     => 'pages/lien-he.css',
    'Login.php'      => 'pages/account.css',
    'TaiKhoan.php'   => 'pages/account.css',
    'ThanhToan.php'  => 'pages/booking.css',
];

$nav = [
    'Index.php'     => 'Trang chủ',
    'LichTrinh.php' => 'Lịch trình',
    'DatVe.php'     => 'Đặt vé',
    'TourCombo.php' => 'Gói du lịch',
    'DichVu.php'    => 'Dịch vụ',
    'DanhGia.php'   => 'Đánh giá',
    'TinTuc.php'    => 'Tin tức',
    'TuyenDung.php' => 'Tuyển dụng',
    'HoTro.php'     => 'Hỗ trợ',
    'LienHe.php'    => 'Liên hệ',
];

$pageTitle = isset($pageTitle) ? $pageTitle . ' | ' . SITE_NAME : SITE_NAME . ' | Vận tải hành khách và hàng hóa Bạc Liêu';
$pageDesc  = $pageDesc ?? 'Nhà xe Tài Nguyên: đặt vé online, xe ghế ngồi và giường nằm từ Bạc Liêu đi TP. Hồ Chí Minh, Bình Dương, Vũng Tàu, Đà Lạt, Nha Trang và các tỉnh miền Tây.';

$roleNames = [
    'quan_tri'   => 'Quản trị viên',
    'nhan_vien'  => 'Nhân viên chưa phân nhiệm vụ',
    'dieu_hanh'  => 'Điều hành',
    'phong_ve'   => 'Phòng vé & chăm sóc khách hàng',
    'logistics'  => 'Logistics',
    'marketing'  => 'Marketing & nội dung',
    'khach_hang' => 'Khách hàng',
];
if (!function_exists('notification_time_ago')) {
    function notification_time_ago(string $datetime): string
    {
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $diff = time() - $ts;
        if ($diff < 60) {
            return 'Vừa xong';
        }
        if ($diff < 3600) {
            return floor($diff / 60) . ' phút trước';
        }
        if ($diff < 86400) {
            return floor($diff / 3600) . ' giờ trước';
        }
        $days = (int) floor($diff / 86400);
        if ($days === 1) {
            return 'Hôm qua · ' . date('H:i', $ts);
        }
        if ($days <= 7) {
            return $days . ' ngày trước';
        }

        return date('d/m/Y H:i', $ts);
    }
}
$customerNotifications = [];
$customerUnreadNotifications = 0;
if ($account && ($account['role'] ?? '') === 'khach_hang' && isset($conn) && $conn instanceof mysqli) {
    $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
    if ($notificationTable && $notificationTable->num_rows > 0) {
        $userId = (int) ($account['id'] ?? 0);
        $notificationStmt = $conn->prepare(
            "SELECT ma_thong_bao, loai_thong_bao, tieu_de, noi_dung, lien_ket, da_doc, ngay_tao
             FROM thong_bao_khach_hang
             WHERE ma_nguoi_dung IS NULL OR ma_nguoi_dung = ?
             ORDER BY ngay_tao DESC, ma_thong_bao DESC
             LIMIT 10"
        );
        $notificationStmt->bind_param('i', $userId);
        $notificationStmt->execute();
        $customerNotifications = $notificationStmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $notificationStmt->close();
        $unreadStmt = $conn->prepare(
            "SELECT COUNT(*) AS tong
             FROM thong_bao_khach_hang
             WHERE da_doc = 0 AND ma_nguoi_dung = ?"
        );
        $unreadStmt->bind_param('i', $userId);
        $unreadStmt->execute();
        $customerUnreadNotifications = (int) ($unreadStmt->get_result()->fetch_assoc()['tong'] ?? 0);
        $unreadStmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="<?= e($pageDesc) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lexend:wght@500;600;700;800&display=swap&subset=vietnamese" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css">
    <?php if (isset($pageStyles[$cur])): ?>
    <link rel="stylesheet" href="../assets/css/<?= e($pageStyles[$cur]) ?>?v=<?= (int) filemtime(__DIR__ . '/../assets/css/' . $pageStyles[$cur]) ?>">
    <?php endif; ?>
    <?php foreach (($extraStyles ?? []) as $extraCss): ?>
    <link rel="stylesheet" href="<?= e($extraCss) ?>">
    <?php endforeach; ?>
    <script>document.documentElement.classList.add('js');</script>
</head>
<body>
<a class="skip" href="#noi-dung">Bỏ qua menu</a>

<!-- ================= TOP BAR ================= -->
<div class="top-bar">
    <div class="wrap top-bar-in">
        <div class="top-bar-left">
            <div class="top-bar-item">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                <span>Tổng đài đặt vé: <a href="tel:<?= preg_replace('/\D/', '', $company['hotline']) ?>" class="hotline-number"><?= e($company['hotline']) ?></a></span>
            </div>
            <div class="top-bar-item">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/></svg>
                <span>Gửi hàng Express: <strong><?= e($company['hotline2']) ?></strong></span>
            </div>
        </div>
        <div class="top-bar-right">
            <a href="GioiThieu.php" class="top-bar-link">Giới thiệu</a>
            <a href="DichVu.php" class="top-bar-link">Tài Nguyên Express</a>
            <a href="TinTuc.php?loai=khuyen-mai" class="top-bar-link">Ưu đãi & Khuyến mãi</a>
            <a href="LienHe.php" class="top-bar-link">Hệ thống văn phòng</a>
        </div>
    </div>
</div>

<!-- ================= MAIN HEADER & NAVBAR ================= -->
<header class="site-header">
    <div class="wrap header-in">
        <a class="brand" href="Index.php" aria-label="<?= e(SITE_NAME) ?> - Trang chủ">
            <div class="brand-icon-box">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M8 6v6M15 6v6M2 12h19.6M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3M9 18h5"/>
                    <circle cx="7" cy="18" r="2"/><circle cx="16" cy="18" r="2"/>
                </svg>
            </div>
            <span class="brand-text">
                <strong><?= e(SITE_NAME) ?> <span>BUS</span></strong>
                <small>Vận tải Bạc Liêu</small>
            </span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="menu" aria-label="Mở menu">
            <?= icon('menu', 26) ?>
        </button>

        <nav id="menu" class="nav" aria-label="Menu chính">
            <ul class="nav-links">
                <?php foreach ($nav as $file => $label): ?>
                    <?php
                    $isActive = ($cur === $file)
                        || ($file === 'DichVu.php' && $cur === 'DatDichVu.php');
                    ?>
                    <li><a href="<?= $file ?>"<?= $isActive ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a></li>
                <?php endforeach; ?>
            </ul>

            <div class="header-actions">
                <?php if ($account && ($account['role'] ?? '') === 'khach_hang'): ?>
                    <div class="notification-popover" id="notificationPopover">
                        <button type="button" class="notification-bell" id="notificationBell"
                                aria-expanded="false" aria-haspopup="true" aria-controls="notificationPanel"
                                aria-label="Thông báo<?= $customerUnreadNotifications > 0 ? ', ' . $customerUnreadNotifications . ' chưa đọc' : '' ?>">
                            <?= icon('bell', 19) ?>
                            <?php if ($customerUnreadNotifications > 0): ?>
                                <span class="notification-badge"><?= $customerUnreadNotifications > 99 ? '99+' : (int) $customerUnreadNotifications ?></span>
                            <?php endif; ?>
                        </button>
                        <div class="notification-panel" id="notificationPanel" role="dialog" aria-label="Thông báo mới" hidden>
                            <div class="notification-panel-head">
                                <div>
                                    <span>THÔNG BÁO</span>
                                    <strong>Cập nhật dành cho bạn</strong>
                                </div>
                                <button type="button" id="notificationClose" aria-label="Đóng thông báo">&times;</button>
                            </div>
                            <div class="notification-list">
                                <?php if (!$customerNotifications): ?>
                                    <p class="notification-empty">Chưa có thông báo mới.</p>
                                <?php else: ?>
                                    <?php foreach ($customerNotifications as $notification): ?>
                                        <?php
                                        $notificationLink = (string) ($notification['lien_ket'] ?? '');
                                        $notificationLink = $notificationLink !== '' ? $notificationLink : 'TaiKhoan.php';
                                        $notificationKind = (string) $notification['loai_thong_bao'];
                                        ?>
                                        <a class="notification-item <?= (int) $notification['da_doc'] === 0 ? 'is-unread' : '' ?>"
                                           href="<?= e($notificationLink) ?>">
                                            <span class="notification-kind notification-kind-<?= e($notificationKind) ?>">
                                                <?= icon(in_array($notificationKind, ['thanh_toan'], true) ? 'check-circle' : (in_array($notificationKind, ['that_bai'], true) ? 'alert-circle' : 'bell'), 17) ?>
                                            </span>
                                            <span>
                                                <strong><?= e($notification['tieu_de']) ?></strong>
                                                <small><?= e($notification['noi_dung']) ?></small>
                                                <time datetime="<?= e(date(DATE_ATOM, strtotime($notification['ngay_tao']))) ?>" title="<?= e(date('d/m/Y H:i', strtotime($notification['ngay_tao']))) ?>"><?= e(notification_time_ago((string) $notification['ngay_tao'])) ?></time>
                                            </span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <a class="notification-view-all" href="TaiKhoan.php?tab=ve">
                                Xem vé & thông báo của tôi
                            </a>
                        </div>
                    </div>
                <?php endif; ?>
                <div class="lookup-popover" id="lookupPopover">
                    <button type="button" class="btn-lookup" id="lookupPopoverButton"
                            aria-expanded="false" aria-haspopup="dialog" aria-controls="lookupPanel" title="Tra cứu vé hoặc vận đơn nhanh">
                        <?= icon('search', 16) ?>
                    </button>
                    <dialog class="lookup-panel" id="lookupPanel" aria-labelledby="lookupPanelTitle">
                        <div class="lookup-panel-head">
                            <div>
                                <span class="lookup-kicker">TÀI NGUYÊN</span>
                                <strong id="lookupPanelTitle">Tra cứu nhanh</strong>
                            </div>
                            <button type="button" class="lookup-panel-close" id="lookupPanelClose" aria-label="Đóng khung tra cứu">&times;</button>
                        </div>
                        <form method="get" action="TraCuu.php" class="lookup-form">
                            <fieldset class="lookup-tabs" style="grid-template-columns: repeat(3, minmax(0, 1fr));">
                                <legend>Chọn loại tra cứu</legend>
                                <label class="lookup-tab is-active">
                                    <input type="radio" name="loai" value="ve" checked>
                                    <?= icon('ticket', 17) ?><span>Vé xe</span>
                                </label>
                                <label class="lookup-tab">
                                    <input type="radio" name="loai" value="van-don">
                                    <?= icon('box', 17) ?><span>Vận đơn</span>
                                </label>
                                <label class="lookup-tab">
                                    <input type="radio" name="loai" value="tour">
                                    <?= icon('map', 17) ?><span>Tour</span>
                                </label>
                            </fieldset>
                            <div class="lookup-field">
                                <label for="lookupQuickCode">Mã vé hoặc mã vận đơn <span class="muted">(tùy chọn)</span></label>
                                <input id="lookupQuickCode" name="ma" type="text" placeholder="Để trống nếu chỉ tìm bằng SĐT" maxlength="40">
                            </div>
                            <div class="lookup-field">
                                <label for="lookupQuickPhone">Số điện thoại đặt vé / gửi hàng</label>
                                <input id="lookupQuickPhone" name="sdt" type="tel" inputmode="tel" autocomplete="tel" placeholder="Ví dụ: 0912 345 678" required>
                            </div>
                            <button type="submit" class="btn btn-g btn-sm lookup-submit">
                                <?= icon('search', 16) ?> <span>Tra cứu ngay</span>
                            </button>
                            <p class="lookup-help">Xem thêm <a href="DichVu.php">các dịch vụ của Tài Nguyên</a></p>
                        </form>
                    </dialog>
                </div>

                <?php if ($account && ($account['role'] ?? '') === 'khach_hang'): ?>
                    <!-- Trạng thái ĐÃ ĐĂNG NHẬP (Khách hàng) -->
                    <div class="user-menu-wrap" id="userMenuWrap">
                        <button class="user-pill-btn" type="button" id="userMenuBtn" aria-expanded="false" aria-haspopup="true">
                            <span class="user-avatar"><?= mb_strtoupper(mb_substr($account['name'], 0, 1)) ?></span>
                            <span class="user-pill-info">
                                <span class="user-pill-name"><?= e($account['name']) ?></span>
                                <span class="user-pill-role"><?= e($roleNames[$account['role'] ?? 'khach_hang'] ?? 'Khách hàng') ?></span>
                            </span>
                            <span class="user-pill-caret"><?= icon('chevron-down', 16) ?></span>
                        </button>
                        <div class="user-dropdown" id="userDropdown" role="menu" aria-labelledby="userMenuBtn">
                            <div class="user-dropdown-header">
                                <span class="user-avatar-lg"><?= mb_strtoupper(mb_substr($account['name'], 0, 1)) ?></span>
                                <div class="user-dropdown-meta">
                                    <strong class="user-dropdown-name"><?= e($account['name']) ?></strong>
                                    <span class="user-dropdown-email"><?= e($account['email']) ?></span>
                                    <span class="user-role-badge badge-<?= e($account['role'] ?? 'khach_hang') ?>"><?= e($roleNames[$account['role'] ?? 'khach_hang'] ?? 'Khách hàng') ?></span>
                                </div>
                            </div>
                            <div class="user-dropdown-divider"></div>
                            <a class="user-dropdown-item" href="TaiKhoan.php">
                                <?= icon('user', 18) ?>
                                <span>Thông tin tài khoản</span>
                            </a>
                            <a class="user-dropdown-item" href="TaiKhoan.php?tab=ve">
                                <?= icon('ticket', 18) ?>
                                <span>Vé xe của tôi</span>
                            </a>
                            <a class="user-dropdown-item" href="TaiKhoan.php?tab=mat-khau">
                                <?= icon('lock', 18) ?>
                                <span>Đổi mật khẩu</span>
                            </a>
                            <div class="user-dropdown-divider"></div>
                            <form method="post" action="Logout.php">
                                <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                                <button class="user-dropdown-item user-dropdown-item-logout" type="submit">
                                    <?= icon('logout', 18) ?>
                                    <span>Đăng xuất</span>
                                </button>
                            </form>
                        </div>
                    </div>
                <?php elseif ($account): ?>
                    <!-- Trạng thái ĐÃ ĐĂNG NHẬP (Nhân viên / Quản trị) -->
                    <div class="guest-auth-group">
                        <a class="btn-auth-link" href="../../Website_Manage/admin/login.php">
                            <?= icon('user', 16) ?> <span>Khu vực nhân viên</span>
                        </a>
                        <form method="post" action="Logout.php">
                            <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token'] ?? '') ?>">
                            <button class="btn btn-line btn-sm" type="submit">Đăng xuất</button>
                        </form>
                    </div>
                <?php else: ?>
                    <!-- Trạng thái CHƯA ĐĂNG NHẬP -->
                    <div class="guest-auth-group">
                        <a class="btn-auth-link" href="Login.php"<?= $cur === 'Login.php' ? ' aria-current="page"' : '' ?>>
                            <?= icon('user', 16) ?> <span>Đăng nhập</span>
                        </a>
                        <?php if (empty($isStaffLogin)): ?>
                            <a class="btn btn-line btn-sm" href="Login.php?mode=register"<?= $cur === 'Login.php' && ($currentForm ?? '') === 'register' ? ' aria-current="page"' : '' ?>>Đăng ký</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </nav>
    </div>
</header>

<main id="noi-dung">
