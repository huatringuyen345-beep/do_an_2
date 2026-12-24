<?php
/*
 * Tổng quan: thẻ chỉ số, biểu đồ doanh thu, chuyến sắp khởi hành, đơn mới
 * và các cảnh báo vận hành. Mỗi khối chỉ hiện khi tài khoản có quyền xem dữ liệu đó.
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
    $metrics[] = ['Doanh thu hôm nay', admin_money(admin_scalar($revenueSql, 'ss', [$today, $today])), 'Giao dịch thành công', '', 'modules/reports/reports.php'];
    $metrics[] = ['Doanh thu tháng này', admin_money(admin_scalar($revenueSql, 'ss', [$monthStart, $today])), 'Từ ' . date('d/m', strtotime($monthStart)), '', 'modules/reports/reports.php'];
    $metrics[] = ['Doanh thu năm nay', admin_money(admin_scalar($revenueSql, 'ss', [$yearStart, $today])), 'Từ 01/01', '', 'modules/reports/reports.php'];
}
if ($canBookings) {
    $sold = (int) admin_scalar("SELECT COUNT(*) FROM chi_tiet_ve WHERE trang_thai = 'da_xac_nhan'");
    $soldToday = (int) admin_scalar("SELECT COUNT(*) FROM chi_tiet_ve WHERE trang_thai = 'da_xac_nhan' AND ngay_tao >= ? AND ngay_tao < DATE_ADD(?, INTERVAL 1 DAY)", 'ss', [$today, $today]);
    $pending = (int) admin_scalar("SELECT COUNT(*) FROM dat_ve WHERE trang_thai = 'cho_xac_nhan'");
    $metrics[] = ['Vé đã bán', number_format($sold, 0, ',', '.'), 'Hôm nay: ' . $soldToday, '', 'modules/bookings/bookings.php'];
    $metrics[] = ['Đơn chờ xác nhận', number_format($pending, 0, ',', '.'), $pending > 0 ? 'Cần xử lý' : 'Không tồn đọng', $pending > 0 ? 'metric-warn' : '', 'modules/bookings/bookings.php?status=cho_xac_nhan'];
}
if ($canTrips) {
    $tripTotal = (int) admin_scalar('SELECT COUNT(*) FROM chuyen_xe');
    $tripRunning = (int) admin_scalar("SELECT COUNT(*) FROM chuyen_xe WHERE trang_thai = 'dang_chay'");
    $metrics[] = ['Tổng chuyến xe', number_format($tripTotal, 0, ',', '.'), 'Đang chạy: ' . $tripRunning, '', 'modules/trips/trips.php'];
}
if (admin_can('khach_hang')) {
    $metrics[] = ['Khách hàng', number_format((int) admin_scalar("SELECT COUNT(*) FROM nguoi_dung WHERE ma_vai_tro = 3"), 0, ',', '.'), 'Tài khoản đăng ký', '', 'modules/users/customers.php'];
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
    $metrics[] = ['Nhân viên', number_format((int) $activeStaff, 0, ',', '.'), 'Đang hoạt động', '', 'modules/users/staff.php'];
}
if (admin_can('nhan_vien')) {
    $metrics[] = ['Tài xế', number_format((int) admin_scalar("SELECT COUNT(*) FROM nguoi_dung WHERE ma_vai_tro = 4 AND trang_thai = 'hoat_dong'"), 0, ',', '.'), 'Đang hoạt động', '', 'modules/users/drivers.php'];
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
        $alerts[] = ['danger', $noDriver . ' chuyến khởi hành trong 48 giờ tới chưa có tài xế.', 'modules/trips/trips.php'];
    }
}
if (admin_can(['xe', 'chuyen_xe'])) {
    $maintenance = (int) admin_scalar("SELECT COUNT(*) FROM xe WHERE trang_thai = 'bao_tri'");
    if ($maintenance > 0) {
        $alerts[] = ['warn', $maintenance . ' xe đang bảo dưỡng, không thể xếp chuyến.', 'modules/fleet/fleet.php#vehicles'];
    }
    $badVehicleTrips = (int) admin_scalar(
        "SELECT COUNT(*) FROM chuyen_xe cx INNER JOIN xe x ON x.ma_xe = cx.ma_xe
         WHERE x.trang_thai <> 'hoat_dong' AND cx.trang_thai IN ('mo_ban', 'het_cho') AND cx.gio_khoi_hanh >= NOW()"
    );
    if ($badVehicleTrips > 0) {
        $alerts[] = ['danger', $badVehicleTrips . ' chuyến sắp tới đang dùng xe bảo dưỡng/ngừng hoạt động.', 'modules/trips/trips.php'];
    }
}
if (admin_can('nhan_vien') && admin_table_exists('ho_so_tai_xe')) {
    $license = admin_fetch_one(
        "SELECT SUM(h.han_giay_phep < CURDATE()) AS het_han,
                SUM(h.han_giay_phep >= CURDATE() AND h.han_giay_phep <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)) AS sap_het
         FROM ho_so_tai_xe h INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = h.ma_nguoi_dung AND nd.trang_thai = 'hoat_dong'"
    );
    if ((int) ($license['het_han'] ?? 0) > 0) {
        $alerts[] = ['danger', (int) $license['het_han'] . ' tài xế đã hết hạn giấy phép lái xe.', 'modules/users/drivers.php'];
    }
    if ((int) ($license['sap_het'] ?? 0) > 0) {
        $alerts[] = ['warn', (int) $license['sap_het'] . ' tài xế sắp hết hạn giấy phép trong 30 ngày.', 'modules/users/drivers.php'];
    }
}
if (admin_can('thanh_toan')) {
    $waitingPayments = (int) admin_scalar("SELECT COUNT(*) FROM thanh_toan WHERE trang_thai = 'cho_thanh_toan'");
    if ($waitingPayments > 0) {
        $alerts[] = ['warn', $waitingPayments . ' giao dịch đang chờ xác nhận thanh toán.', 'modules/payments/payments.php?status=cho_thanh_toan'];
    }
}
if (admin_can('lien_he')) {
    $newContacts = (int) admin_scalar("SELECT COUNT(*) FROM lien_he WHERE trang_thai = 'moi'");
    if ($newContacts > 0) {
        $alerts[] = ['warn', $newContacts . ' liên hệ mới từ khách hàng chưa xử lý.', 'modules/support/contacts.php?status=moi'];
    }
}

$activePage = 'dashboard';
$pageTitle = 'Tổng quan';
require __DIR__ . '/../../../includes/header.php';

/** Vẽ biểu đồ cột CSS từ mảng ngày => giá trị. */
function dashboard_bars(array $series, callable $format): void
{
    $max = max(1, ...array_values($series ?: [0]));
    echo '<div class="bars" role="img" aria-label="Biểu đồ số vé bán ra theo ngày trong 14 ngày gần nhất">';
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

function dashboard_revenue_line(array $series): void
{
    if (!$series) {
        echo '<p class="empty-state">Chưa có dữ liệu doanh thu.</p>';
        return;
    }

    $values = array_map('floatval', array_values($series));
    $max = max(1.0, ...$values);
    $count = count($values);
    $left = 12;
    $right = 688;
    $top = 12;
    $bottom = 174;
    $points = [];
    foreach ($values as $index => $value) {
        $x = $count > 1 ? $left + (($right - $left) * $index / ($count - 1)) : ($left + $right) / 2;
        $y = $bottom - ($value / $max * ($bottom - $top));
        $points[] = [round($x, 2), round($y, 2)];
    }

    $linePoints = implode(' ', array_map(static fn ($point) => $point[0] . ',' . $point[1], $points));
    $areaPath = 'M ' . $left . ' ' . $bottom . ' L ' . implode(' L ', array_map(static fn ($point) => $point[0] . ' ' . $point[1], $points)) . ' L ' . $right . ' ' . $bottom . ' Z';
    $dates = array_keys($series);
    $middleDate = $dates[(int) floor((count($dates) - 1) / 2)];
    ?>
    <div class="dashboard-line-chart">
        <svg viewBox="0 0 700 190" preserveAspectRatio="none" role="img" aria-label="Biểu đồ doanh thu theo ngày trong 30 ngày gần nhất">
            <defs>
                <linearGradient id="dashboardRevenueFill" x1="0" x2="0" y1="0" y2="1">
                    <stop offset="0%" stop-color="#35c7df" stop-opacity=".3"/>
                    <stop offset="100%" stop-color="#35c7df" stop-opacity="0"/>
                </linearGradient>
            </defs>
            <?php for ($line = 0; $line < 5; $line++): $y = $top + (($bottom - $top) * $line / 4); ?>
                <line x1="<?= $left ?>" y1="<?= round($y, 2) ?>" x2="<?= $right ?>" y2="<?= round($y, 2) ?>" class="dashboard-chart-gridline"/>
            <?php endfor; ?>
            <path d="<?= admin_e($areaPath) ?>" fill="url(#dashboardRevenueFill)"/>
            <polyline points="<?= admin_e($linePoints) ?>" class="dashboard-chart-line"/>
            <circle cx="<?= $points[count($points) - 1][0] ?>" cy="<?= $points[count($points) - 1][1] ?>" r="4.5" class="dashboard-chart-endpoint"/>
        </svg>
        <div class="dashboard-chart-axis">
            <span><?= admin_e(date('d/m', strtotime($dates[0]))) ?></span>
            <span><?= admin_e(date('d/m', strtotime($middleDate))) ?></span>
            <span><?= admin_e(date('d/m', strtotime($dates[count($dates) - 1]))) ?></span>
        </div>
    </div>
    <?php
}

function dashboard_route_donut(array $routes): void
{
    $total = array_sum(array_map(static fn ($route) => (float) $route['doanh_thu'], $routes));
    if (!$routes || $total <= 0) {
        echo '<p class="empty-state">Chưa có doanh thu theo tuyến.</p>';
        return;
    }

    $colors = ['#0284c7', '#059669', '#7c3aed', '#d97706', '#e11d48'];
    $offset = 0.0;
    $stops = [];
    $shares = [];
    foreach ($routes as $index => $route) {
        $share = (float) $route['doanh_thu'] / $total * 100;
        $end = $offset + $share;
        $color = $colors[$index % count($colors)];
        $stops[] = $color . ' ' . number_format($offset, 2, '.', '') . '% ' . number_format($end, 2, '.', '') . '%';
        $shares[] = [$route, $color, $share];
        $offset = $end;
    }
    ?>
    <div class="dashboard-route-layout">
        <div class="dashboard-donut" style="background: conic-gradient(<?= admin_e(implode(', ', $stops)) ?>)">
            <div class="dashboard-donut-center">
                <strong><?= count($routes) ?></strong>
                <span>tuyến nổi bật</span>
            </div>
        </div>
        <ul class="dashboard-route-legend">
            <?php foreach ($shares as [$route, $color, $share]): ?>
                <li>
                    <span class="dashboard-route-details">
                        <span class="dashboard-route-name"><i style="--route-color: <?= admin_e($color) ?>"></i><?= admin_e($route['ten_tuyen']) ?></span>
                        <small><?= admin_e(admin_money($route['doanh_thu'])) ?></small>
                    </span>
                    <strong><?= number_format($share, 0) ?>%</strong>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <?php
}
?>
<div class="dashboard-page">
    <section class="dashboard-overview-heading">
        <div>
            <span class="dashboard-overview-eyebrow">BẢNG ĐIỀU HÀNH</span>
            <h2>Xin chào, <?= admin_e($_SESSION['account']['name']) ?></h2>
        </div>
        <div class="dashboard-overview-meta">
            <?php if ($alerts): ?>
                <a class="dashboard-alert-trigger" href="#dashboard-alerts">
                    <span class="dashboard-alert-dot" aria-hidden="true"></span>
                    <span><?= count($alerts) ?> cảnh báo</span>
                </a>
            <?php endif; ?>
            <span class="dashboard-updated">Cập nhật <?= admin_e(date('H:i · d/m/Y')) ?></span>
        </div>
    </section>

<?php if ($metrics): ?>
<div class="metric-grid">
    <?php
    $metricIcons = [
        'Doanh thu hôm nay' => 'reports',
        'Doanh thu tháng này' => 'reports',
        'Doanh thu năm nay' => 'reports',
        'Vé đã bán' => 'bookings',
        'Đơn chờ xác nhận' => 'payments',
        'Tổng chuyến xe' => 'trips',
        'Khách hàng' => 'customers',
        'Nhân viên' => 'staff',
        'Tài xế' => 'drivers',
    ];
    foreach ($metrics as [$label, $value, $hint, $class, $href]):
        $metricIcon = $metricIcons[$label] ?? 'dashboard';
    ?>
        <a class="metric metric-link <?= admin_e($class) ?>" href="<?= admin_e(admin_url($href)) ?>">
            <div class="metric-top">
                <div class="metric-copy">
                    <span class="metric-label"><?= admin_e($label) ?></span>
                    <strong><?= admin_e($value) ?></strong>
                </div>
                <span class="metric-icon" aria-hidden="true"><?= admin_nav_icon_svg($metricIcon) ?></span>
            </div>
            <small><?= admin_e($hint) ?> →</small>
        </a>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<?php if ($alerts): ?>
<details class="card dashboard-alerts-card" id="dashboard-alerts">
    <summary class="dashboard-alerts-summary">
        <span class="dashboard-alerts-title">
            <span class="dashboard-alert-badge"><?= count($alerts) ?></span>
            <strong>Cảnh báo vận hành</strong>
            <span class="dashboard-alerts-inline-preview">
                <?= admin_e($alerts[0][1]) ?><?= count($alerts) > 1 ? ' · +' . (count($alerts) - 1) . ' mục khác' : '' ?>
            </span>
        </span>
        <span class="dashboard-alerts-toggle">Xem chi tiết</span>
    </summary>
    <ul class="alert-list">
        <?php foreach ($alerts as [$level, $text, $href]): ?>
            <li class="<?= $level === 'danger' ? 'alert-danger' : '' ?>">
                <a class="dashboard-alert-link" href="<?= admin_e(admin_url($href)) ?>">
                    <span class="dashboard-alert-icon" aria-hidden="true">!</span>
                    <span class="dashboard-alert-content">
                        <span class="dashboard-alert-message"><?= admin_e($text) ?></span>
                        <span class="dashboard-alert-priority"><?= $level === 'danger' ? 'Ưu tiên' : 'Theo dõi' ?> · Mở xử lý →</span>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</details>
<?php endif; ?>

<?php if ($canRevenue || $canBookings): ?>
    <div class="dashboard-analytics-grid<?= $canRevenue ? '' : ' dashboard-analytics-grid-single' ?>">
        <?php if ($canRevenue): ?>
            <section class="card dashboard-revenue-card">
                <div class="card-head dashboard-chart-head">
                    <div class="dashboard-chart-title">
                        <h2>Xu hướng hoạt động</h2>
                        <?php if ($canBookings): ?>
                            <div class="dashboard-tab-group" role="tablist" aria-label="Chọn biểu đồ">
                                <button type="button" class="dashboard-tab is-active" role="tab" aria-selected="true" data-chart-tab="revenue">Doanh thu 30 ngày</button>
                                <button type="button" class="dashboard-tab" role="tab" aria-selected="false" data-chart-tab="tickets">Vé bán 14 ngày</button>
                            </div>
                        <?php endif; ?>
                    </div>
                    <span class="dashboard-card-total" data-chart-total="revenue"><?= admin_e(admin_money(array_sum($revenueDays))) ?></span>
                    <?php if ($canBookings): ?>
                        <span class="dashboard-card-total" data-chart-total="tickets" hidden><?= (int) array_sum($ticketDays) ?> vé</span>
                    <?php endif; ?>
                </div>
                <div class="dashboard-chart-panel" data-chart-panel="revenue">
                    <?php dashboard_revenue_line($revenueDays); ?>
                </div>
                <?php if ($canBookings): ?>
                    <div class="dashboard-chart-panel dashboard-chart-panel-bars" data-chart-panel="tickets" hidden>
                        <?php dashboard_bars($ticketDays, static fn ($v) => $v . ' vé'); ?>
                    </div>
                <?php endif; ?>
            </section>
            <section class="card dashboard-route-card">
                <div class="card-head">
                    <h2>Doanh thu theo tuyến</h2>
                    <a class="button button-light button-small" href="<?= admin_e(admin_url('modules/reports/reports.php')) ?>">Báo cáo</a>
                </div>
                <?php dashboard_route_donut($routeRevenue); ?>
            </section>
        <?php elseif ($canBookings): ?>
            <section class="card dashboard-ticket-card">
                <div class="card-head"><h2>Vé bán ra · 14 ngày</h2><span class="dashboard-card-total"><?= (int) array_sum($ticketDays) ?> vé</span></div>
                <?php dashboard_bars($ticketDays, static fn ($v) => $v . ' vé'); ?>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if ($canTrips || $canBookings): ?>
    <div class="dashboard-data-grid<?= ($canTrips && $canBookings) ? '' : ' dashboard-data-grid-single' ?>">
        <?php if ($canBookings): ?>
            <section class="card dashboard-bookings-card">
                <div class="card-head"><h2>Đơn đặt vé mới nhất</h2><a class="button button-light button-small" href="<?= admin_e(admin_url('modules/bookings/bookings.php')) ?>">Xem tất cả</a></div>
                <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách đơn đặt vé mới nhất, cuộn để xem toàn bộ bảng"><table>
                    <thead><tr><th>Mã đặt vé</th><th>Khách hàng</th><th>Thành tiền</th><th>Ngày đặt</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    <?php if (!$latestBookings): ?><tr><td colspan="5" class="empty-state">Chưa có đơn đặt vé.</td></tr><?php endif; ?>
                    <?php foreach ($latestBookings as $booking): ?>
                        <tr>
                            <td><a href="<?= admin_e(admin_url('modules/bookings/bookings.php?q=' . urlencode($booking['ma_dat_ve']))) ?>"><strong><?= admin_e($booking['ma_dat_ve']) ?></strong></a></td>
                            <td><?= admin_e($booking['ten_khach_hang']) ?><br><span class="muted small"><?= admin_e($booking['sdt_khach_hang']) ?></span></td>
                            <td class="nowrap"><strong><?= admin_e(admin_money($booking['thanh_tien'])) ?></strong></td>
                            <td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($booking['ngay_dat']))) ?></td>
                            <td><span class="<?= admin_e(admin_status_class($booking['trang_thai'])) ?>"><?= admin_e(admin_status_label($booking['trang_thai'])) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            </section>
        <?php endif; ?>

        <?php if ($canTrips): ?>
            <section class="card dashboard-trips-card">
                <div class="card-head"><h2>Chuyến sắp khởi hành</h2><?php if (admin_can('chuyen_xe')): ?><a class="button button-light button-small" href="<?= admin_e(admin_url('modules/trips/trips.php')) ?>">Tất cả</a><?php endif; ?></div>
                <div class="dashboard-trip-list" tabindex="0" role="region" aria-label="Danh sách chuyến sắp khởi hành">
                    <?php if (!$upcomingTrips): ?><p class="empty-state">Không có chuyến sắp khởi hành.</p><?php endif; ?>
                    <?php foreach ($upcomingTrips as $trip): ?>
                        <article class="dashboard-trip-item">
                            <time datetime="<?= admin_e(date(DATE_ATOM, strtotime($trip['gio_khoi_hanh']))) ?>"><?= admin_e(date('H:i', strtotime($trip['gio_khoi_hanh']))) ?><small><?= admin_e(date('d/m', strtotime($trip['gio_khoi_hanh']))) ?></small></time>
                            <div>
                                <strong><?= admin_e($trip['ten_tuyen']) ?></strong>
                                <span><?= admin_e($trip['bien_so']) ?> · <?= admin_e($trip['tai_xe'] ?: 'Chưa gán tài xế') ?></span>
                            </div>
                            <span class="<?= admin_e(admin_status_class($trip['trang_thai'])) ?>"><?= admin_e(admin_status_label($trip['trang_thai'])) ?></span>
                        </article>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!$metrics && !$canTrips && !$alerts): ?>
    <div class="card"><p class="empty-state">Tài khoản của bạn chưa được cấp quyền xem số liệu nào. Hãy chọn chức năng ở menu bên trái.</p></div>
<?php endif; ?>
</div>
<script>
(() => {
    const alertTrigger = document.querySelector('.dashboard-alert-trigger');
    const alertDetails = document.getElementById('dashboard-alerts');
    if (alertTrigger && alertDetails) {
        alertTrigger.addEventListener('click', () => { alertDetails.open = true; });
    }

    const tabs = document.querySelectorAll('[data-chart-tab]');
    if (!tabs.length) return;
    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const target = tab.dataset.chartTab;
            tabs.forEach((item) => {
                const active = item.dataset.chartTab === target;
                item.classList.toggle('is-active', active);
                item.setAttribute('aria-selected', String(active));
            });
            document.querySelectorAll('[data-chart-panel]').forEach((panel) => {
                panel.hidden = panel.dataset.chartPanel !== target;
            });
            document.querySelectorAll('[data-chart-total]').forEach((total) => {
                total.hidden = total.dataset.chartTotal !== target;
            });
        });
    });
})();
</script>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
