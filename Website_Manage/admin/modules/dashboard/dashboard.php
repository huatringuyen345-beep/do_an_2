<?php
/*
 * Tổng quan: số liệu nhanh, biểu đồ doanh thu/vé, chuyến sắp khởi hành, đơn mới
 * và các cảnh báo vận hành. Mỗi khối chỉ hiện khi tài khoản có quyền xem dữ liệu đó
 * (doanh thu cần quyền thong_ke, đơn đặt vé cần dat_ve, ...).
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('xem_dashboard');

$canRevenue = admin_can('thong_ke');
$canBookings = admin_can('dat_ve');
$canTrips = admin_can(['chuyen_xe', 'phan_cong_tai_xe']);
$today = date('Y-m-d');
$monthStart = date('Y-m-01');
$yearStart = date('Y-01-01');

$metrics = [];
if ($canRevenue) {
    $revenueSql = "SELECT COALESCE(SUM(so_tien), 0) FROM thanh_toan WHERE trang_thai = 'thanh_cong' AND thoi_gian >= ? AND thoi_gian < DATE_ADD(?, INTERVAL 1 DAY)";
    $metrics[] = ['Doanh thu hôm nay', admin_money(admin_scalar($revenueSql, 'ss', [$today, $today])), 'Giao dịch thành công', ''];
    $metrics[] = ['Doanh thu tháng này', admin_money(admin_scalar($revenueSql, 'ss', [$monthStart, $today])), 'Từ ' . date('d/m', strtotime($monthStart)), ''];
    $metrics[] = ['Doanh thu năm nay', admin_money(admin_scalar($revenueSql, 'ss', [$yearStart, $today])), 'Từ 01/01', ''];
}
if ($canBookings) {
    $sold = (int) admin_scalar("SELECT COUNT(*) FROM chi_tiet_ve WHERE trang_thai = 'da_xac_nhan'");
    $soldToday = (int) admin_scalar("SELECT COUNT(*) FROM chi_tiet_ve WHERE trang_thai = 'da_xac_nhan' AND ngay_tao >= ? AND ngay_tao < DATE_ADD(?, INTERVAL 1 DAY)", 'ss', [$today, $today]);
    $pending = (int) admin_scalar("SELECT COUNT(*) FROM dat_ve WHERE trang_thai = 'cho_xac_nhan'");
    $metrics[] = ['Vé đã bán', number_format($sold, 0, ',', '.'), 'Hôm nay: ' . $soldToday, ''];
    $metrics[] = ['Đơn chờ xác nhận', number_format($pending, 0, ',', '.'), $pending > 0 ? 'Cần xử lý' : 'Không tồn đọng', $pending > 0 ? 'metric-warn' : ''];
}
if ($canTrips) {
    $tripTotal = (int) admin_scalar('SELECT COUNT(*) FROM chuyen_xe');
    $tripRunning = (int) admin_scalar("SELECT COUNT(*) FROM chuyen_xe WHERE trang_thai = 'dang_chay'");
    $metrics[] = ['Tổng chuyến xe', number_format($tripTotal, 0, ',', '.'), 'Đang chạy: ' . $tripRunning, ''];
}
if (admin_can('khach_hang')) {
    $metrics[] = ['Khách hàng', number_format((int) admin_scalar("SELECT COUNT(*) FROM nguoi_dung WHERE ma_vai_tro = 3"), 0, ',', '.'), 'Tài khoản đăng ký', ''];
}
if (admin_is_admin()) {
    $staffRoles = array_merge(['nhan_vien'], array_keys(ADMIN_STAFF_ROLE_PERMISSIONS));
    $rolePlaceholders = implode(', ', array_fill(0, count($staffRoles), '?'));
    $activeStaff = admin_scalar(
        "SELECT COUNT(*) FROM nguoi_dung nd
         INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
         WHERE nd.trang_thai = 'hoat_dong' AND vt.ten_vai_tro IN ($rolePlaceholders)",
        str_repeat('s', count($staffRoles)),
        $staffRoles
    );
    $metrics[] = ['Nhân viên', number_format((int) $activeStaff, 0, ',', '.'), 'Đang hoạt động', ''];
}
if (admin_can('nhan_vien')) {
    $metrics[] = ['Tài xế', number_format((int) admin_scalar("SELECT COUNT(*) FROM nguoi_dung WHERE ma_vai_tro = 4 AND trang_thai = 'hoat_dong'"), 0, ',', '.'), 'Đang hoạt động', ''];
}

// Doanh thu 30 ngày gần nhất và số vé bán ra theo ngày.
$revenueDays = [];
$ticketDays = [];
$routeRevenue = [];
if ($canRevenue) {
    $revenueDays = admin_daily_revenue(date('Y-m-d', strtotime('-29 days')), $today);
    $routeRevenue = admin_route_revenue($monthStart, $today, 5);
}
if ($canBookings) {
    $rows = admin_fetch_all(
        "SELECT DATE(ngay_tao) AS ngay, COUNT(*) AS so_ve FROM chi_tiet_ve
         WHERE trang_thai = 'da_xac_nhan' AND ngay_tao >= DATE_SUB(?, INTERVAL 13 DAY)
         GROUP BY DATE(ngay_tao)",
        's',
        [$today]
    );
    $byDay = array_column($rows, 'so_ve', 'ngay');
    for ($i = 13; $i >= 0; $i--) {
        $day = date('Y-m-d', strtotime("-$i days"));
        $ticketDays[$day] = (int) ($byDay[$day] ?? 0);
    }
}

$upcomingTrips = [];
if ($canTrips) {
    $upcomingTrips = admin_fetch_all(
        "SELECT cx.ma_chuyen, cx.gio_khoi_hanh, cx.trang_thai, td.ten_tuyen, x.bien_so, lx.so_ghe AS suc_chua, nd.ho_ten AS tai_xe,
                (SELECT COUNT(*) FROM chi_tiet_ve ct WHERE ct.ma_chuyen = cx.ma_chuyen AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')) AS so_ve
         FROM chuyen_xe cx
         INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
         INNER JOIN xe x ON x.ma_xe = cx.ma_xe
         INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
         LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = cx.ma_tai_xe
         WHERE cx.gio_khoi_hanh >= NOW() AND cx.trang_thai IN ('mo_ban', 'het_cho', 'dang_chay')
         ORDER BY cx.gio_khoi_hanh ASC
         LIMIT 8"
    );
}
$latestBookings = $canBookings ? admin_fetch_all(
    'SELECT ma_dat_ve_id, ma_dat_ve, ten_khach_hang, sdt_khach_hang, thanh_tien, trang_thai, ngay_dat
     FROM dat_ve ORDER BY ngay_dat DESC LIMIT 6'
) : [];

// Cảnh báo vận hành.
$alerts = [];
if (admin_can(['chuyen_xe', 'phan_cong_tai_xe'])) {
    $noDriver = (int) admin_scalar(
        "SELECT COUNT(*) FROM chuyen_xe WHERE ma_tai_xe IS NULL AND trang_thai IN ('mo_ban', 'het_cho')
         AND gio_khoi_hanh >= NOW() AND gio_khoi_hanh < DATE_ADD(NOW(), INTERVAL 48 HOUR)"
    );
    if ($noDriver > 0) {
        $alerts[] = ['danger', $noDriver . ' chuyến khởi hành trong 48 giờ tới chưa có tài xế.'];
    }
}
if (admin_can(['xe', 'chuyen_xe'])) {
    $maintenance = (int) admin_scalar("SELECT COUNT(*) FROM xe WHERE trang_thai = 'bao_tri'");
    if ($maintenance > 0) {
        $alerts[] = ['warn', $maintenance . ' xe đang bảo dưỡng, không thể xếp chuyến.'];
    }
    $badVehicleTrips = (int) admin_scalar(
        "SELECT COUNT(*) FROM chuyen_xe cx INNER JOIN xe x ON x.ma_xe = cx.ma_xe
         WHERE x.trang_thai <> 'hoat_dong' AND cx.trang_thai IN ('mo_ban', 'het_cho') AND cx.gio_khoi_hanh >= NOW()"
    );
    if ($badVehicleTrips > 0) {
        $alerts[] = ['danger', $badVehicleTrips . ' chuyến sắp tới đang dùng xe bảo dưỡng/ngừng hoạt động.'];
    }
}
if (admin_can('nhan_vien') && admin_table_exists('ho_so_tai_xe')) {
    $license = admin_fetch_one(
        "SELECT SUM(h.han_giay_phep < CURDATE()) AS het_han,
                SUM(h.han_giay_phep >= CURDATE() AND h.han_giay_phep <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS sap_het
         FROM ho_so_tai_xe h INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = h.ma_nguoi_dung AND nd.trang_thai = 'hoat_dong'"
    );
    if ((int) ($license['het_han'] ?? 0) > 0) {
        $alerts[] = ['danger', (int) $license['het_han'] . ' tài xế đã hết hạn giấy phép lái xe.'];
    }
    if ((int) ($license['sap_het'] ?? 0) > 0) {
        $alerts[] = ['warn', (int) $license['sap_het'] . ' tài xế sắp hết hạn giấy phép trong 30 ngày.'];
    }
}
if (admin_can('thanh_toan')) {
    $waitingPayments = (int) admin_scalar("SELECT COUNT(*) FROM thanh_toan WHERE trang_thai = 'cho_thanh_toan'");
    if ($waitingPayments > 0) {
        $alerts[] = ['warn', $waitingPayments . ' giao dịch đang chờ xác nhận thanh toán.'];
    }
}
if (admin_can('lien_he')) {
    $newContacts = (int) admin_scalar("SELECT COUNT(*) FROM lien_he WHERE trang_thai = 'moi'");
    if ($newContacts > 0) {
        $alerts[] = ['warn', $newContacts . ' liên hệ mới từ khách hàng chưa xử lý.'];
    }
}

$activePage = 'dashboard';
$pageTitle = 'Tổng quan';
require __DIR__ . '/../../../includes/header.php';

/** Vẽ biểu đồ cột CSS từ mảng ngày => giá trị. */
function dashboard_bars(array $series, callable $format): void
{
    $max = max(1, ...array_values($series ?: [0]));
    echo '<div class="bars" role="img" aria-label="Biểu đồ theo ngày">';
    foreach ($series as $day => $value) {
        $height = $value > 0 ? max(3, (int) round($value / $max * 100)) : 1;
        echo '<div class="bar" style="height:' . $height . '%"><span>' . admin_e(date('d/m', strtotime($day)) . ': ' . $format($value)) . '</span></div>';
    }
    echo '</div>';
    $keys = array_keys($series);
    if ($keys) {
        echo '<div class="bar-axis"><span>' . admin_e(date('d/m', strtotime($keys[0]))) . '</span><span>' . admin_e(date('d/m', strtotime(end($keys)))) . '</span></div>';
    }
}
?>
<section class="dashboard-welcome">
    <div>
        <span class="dashboard-welcome-label">BẢNG TỔNG QUAN</span>
        <h2>Xin chào, <?= admin_e($_SESSION['account']['name']) ?></h2>
        <p>Số liệu cập nhật lúc <?= admin_e(date('H:i d/m/Y')) ?> · chỉ hiển thị dữ liệu bạn được cấp quyền.</p>
    </div>
    <div class="dashboard-welcome-date">
        <strong><?= admin_e(date('d')) ?></strong>
        <span><?= admin_e('Tháng ' . date('m')) ?><br><?= admin_e(date('Y')) ?></span>
    </div>
</section>

<section class="dashboard-actions" aria-label="Lối truy cập nhanh">
    <?php if ($canBookings): ?><a href="<?= admin_e(admin_url('modules/bookings/bookings.php')) ?>"><span>Đặt vé</span><strong>Quản lý đơn</strong></a><?php endif; ?>
    <?php if ($canTrips): ?><a href="<?= admin_e(admin_url('modules/trips/trips.php')) ?>"><span>Chuyến xe</span><strong>Điều hành lịch chạy</strong></a><?php endif; ?>
    <?php if ($canRevenue): ?><a href="<?= admin_e(admin_url('modules/reports/reports.php')) ?>"><span>Báo cáo</span><strong>Xem thống kê</strong></a><?php endif; ?>
    <?php if (admin_can('noi_dung')): ?><a href="<?= admin_e(admin_url('modules/content/news.php')) ?>"><span>Nội dung</span><strong>Tin tức & thông báo</strong></a><?php endif; ?>
</section>

<?php if ($metrics): ?>
<div class="metric-grid">
    <?php foreach ($metrics as [$label, $value, $hint, $class]): ?>
        <div class="metric <?= admin_e($class) ?>"><span><?= admin_e($label) ?></span><strong><?= admin_e($value) ?></strong><small><?= admin_e($hint) ?></small></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($alerts): ?>
<section class="card">
    <div class="card-head"><h2>Cảnh báo cần chú ý</h2></div>
    <ul class="alert-list">
        <?php foreach ($alerts as [$level, $text]): ?>
            <li class="<?= $level === 'danger' ? 'alert-danger' : '' ?>"><?= admin_e($text) ?></li>
        <?php endforeach; ?>
    </ul>
</section>
<?php endif; ?>

<?php if ($canRevenue || $canBookings): ?>
<div class="grid-2">
    <?php if ($canRevenue): ?>
    <section class="card">
        <div class="card-head"><h2>Doanh thu 30 ngày</h2><span class="muted small">Tổng: <?= admin_e(admin_money(array_sum($revenueDays))) ?></span></div>
        <?php dashboard_bars($revenueDays, 'admin_money'); ?>
    </section>
    <?php endif; ?>
    <?php if ($canBookings): ?>
    <section class="card">
        <div class="card-head"><h2>Vé bán ra 14 ngày</h2><span class="muted small">Tổng: <?= (int) array_sum($ticketDays) ?> vé</span></div>
        <?php dashboard_bars($ticketDays, static fn ($v) => $v . ' vé'); ?>
    </section>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if ($canRevenue): ?>
<section class="card">
    <div class="card-head"><h2>Doanh thu theo tuyến (tháng này)</h2><a class="button button-light button-small" href="<?= admin_e(admin_url('modules/reports/reports.php')) ?>">Xem báo cáo</a></div>
    <?php if (!$routeRevenue): ?>
        <p class="empty-state">Chưa có vé đã thanh toán trong tháng này.</p>
    <?php else: $topRoute = max(1, (float) $routeRevenue[0]['doanh_thu']); ?>
        <?php foreach ($routeRevenue as $route): ?>
            <div class="hbar"><span><?= admin_e($route['ten_tuyen']) ?></span><span class="track"><span class="fill" style="width:<?= (int) round((float) $route['doanh_thu'] / $topRoute * 100) ?>%"></span></span><strong><?= admin_e(admin_money($route['doanh_thu'])) ?></strong></div>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php endif; ?>

<?php if ($canTrips): ?>
<section class="card">
    <div class="card-head"><h2>Chuyến sắp khởi hành</h2><?php if (admin_can('chuyen_xe')): ?><a class="button button-light button-small" href="<?= admin_e(admin_url('modules/trips/trips.php')) ?>">Quản lý chuyến</a><?php endif; ?></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Khởi hành</th><th>Tuyến</th><th>Xe / tài xế</th><th>Ghế</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php if (!$upcomingTrips): ?><tr><td colspan="5" class="empty-state">Không có chuyến sắp khởi hành.</td></tr><?php endif; ?>
        <?php foreach ($upcomingTrips as $trip): ?>
            <tr>
                <td class="nowrap"><strong><?= admin_e(date('d/m/Y H:i', strtotime($trip['gio_khoi_hanh']))) ?></strong></td>
                <td><?= admin_e($trip['ten_tuyen']) ?></td>
                <td><?= admin_e($trip['bien_so']) ?><br><span class="muted small"><?= admin_e($trip['tai_xe'] ?: 'Chưa phân công tài xế') ?></span></td>
                <td><?= (int) $trip['so_ve'] ?> / <?= (int) $trip['suc_chua'] ?></td>
                <td><span class="<?= admin_e(admin_status_class($trip['trang_thai'])) ?>"><?= admin_e(admin_status_label($trip['trang_thai'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<?php if ($canBookings): ?>
<section class="card">
    <div class="card-head"><h2>Đơn đặt vé mới nhất</h2><a class="button button-light button-small" href="<?= admin_e(admin_url('modules/bookings/bookings.php')) ?>">Xem tất cả</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Mã đặt vé</th><th>Khách hàng</th><th>Thành tiền</th><th>Ngày đặt</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php if (!$latestBookings): ?><tr><td colspan="5" class="empty-state">Chưa có đơn đặt vé.</td></tr><?php endif; ?>
        <?php foreach ($latestBookings as $booking): ?>
            <tr>
                <td><a href="<?= admin_e(admin_url('modules/bookings/bookings.php?q=' . urlencode($booking['ma_dat_ve']))) ?>"><strong><?= admin_e($booking['ma_dat_ve']) ?></strong></a></td>
                <td><?= admin_e($booking['ten_khach_hang']) ?><br><span class="muted small"><?= admin_e($booking['sdt_khach_hang']) ?></span></td>
                <td><?= admin_e(admin_money($booking['thanh_tien'])) ?></td>
                <td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($booking['ngay_dat']))) ?></td>
                <td><span class="<?= admin_e(admin_status_class($booking['trang_thai'])) ?>"><?= admin_e(admin_status_label($booking['trang_thai'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<?php if (!$metrics && !$canTrips && !$alerts): ?>
    <div class="card"><p class="empty-state">Tài khoản của bạn chưa được cấp quyền xem số liệu nào. Hãy chọn chức năng ở menu bên trái.</p></div>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
