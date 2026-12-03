<?php
/*
 * Thống kê và báo cáo: doanh thu theo ngày/tháng/năm, doanh thu theo tuyến, số vé bán ra,
 * số chuyến hoàn thành, tỷ lệ ghế được đặt và hiệu suất khai thác xe.
 *
 * Doanh thu = tổng giao dịch thanh toán "thành công" trong khoảng ngày chọn (hoàn tiền không
 * tính vào). Xuất báo cáo: ?export=revenue|routes|vehicles tải CSV mở được bằng Excel;
 * nút "In / lưu PDF" dùng hộp thoại in của trình duyệt.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('thong_ke');

$groupModes = ['day' => 'Theo ngày', 'month' => 'Theo tháng', 'year' => 'Theo năm'];
$from = admin_date_or_null($_GET['from'] ?? '') ?? date('Y-m-01');
$to = admin_date_or_null($_GET['to'] ?? '') ?? date('Y-m-d');
$group = isset($_GET['group']) && is_string($_GET['group']) && isset($groupModes[$_GET['group']]) ? $_GET['group'] : 'day';
$preset = isset($_GET['preset']) && is_string($_GET['preset']) ? $_GET['preset'] : '';
if ($preset !== '') {
    $today = date('Y-m-d');
    if ($preset === 'today') {
        $from = $today;
        $to = $today;
    } elseif ($preset === 'week') {
        $from = date('Y-m-d', strtotime('-6 days'));
        $to = $today;
    } elseif ($preset === 'month') {
        $from = date('Y-m-01');
        $to = $today;
    } elseif ($preset === 'year') {
        $from = date('Y-01-01');
        $to = $today;
    }
}
$routeId = filter_var($_GET['route'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]) ?: 0;
$paymentMethod = isset($_GET['payment_method']) && is_string($_GET['payment_method']) ? trim($_GET['payment_method']) : '';
$notice = '';
if ($from > $to) {
    [$from, $to] = [$to, $from];
    $notice = 'Ngày bắt đầu lớn hơn ngày kết thúc nên hệ thống đã đổi chỗ hai ngày.';
}
if (strtotime($to) - strtotime($from) > 5 * 366 * 86400) {
    $from = date('Y-m-d', strtotime($to . ' -5 years'));
    $notice = 'Khoảng thời gian tối đa 5 năm; hệ thống đã thu hẹp ngày bắt đầu.';
}

$periodFormat = ['day' => '%Y-%m-%d', 'month' => '%Y-%m', 'year' => '%Y'][$group];
$periodLabel = static function (string $key) use ($group): string {
    if ($group === 'day') {
        return date('d/m/Y', strtotime($key));
    }

    return $group === 'month' ? substr($key, 5, 2) . '/' . substr($key, 0, 4) : $key;
};

$routeOptions = admin_fetch_all("SELECT ma_tuyen, ten_tuyen FROM tuyen_duong WHERE trang_thai = 'hoat_dong' ORDER BY ten_tuyen");
$validRouteIds = array_column($routeOptions, 'ma_tuyen');
if ($routeId > 0 && !in_array($routeId, array_map('intval', $validRouteIds), true)) {
    $routeId = 0;
}
$paymentOptions = admin_fetch_all("SELECT ma_phuong_thuc, ten_phuong_thuc FROM phuong_thuc_thanh_toan WHERE trang_thai = 'hoat_dong' ORDER BY ten_phuong_thuc");
$validPaymentMethods = array_column($paymentOptions, 'ma_phuong_thuc');
if ($paymentMethod !== '' && !in_array($paymentMethod, $validPaymentMethods, true)) {
    $paymentMethod = '';
}

$revenueSql = "SELECT DATE_FORMAT(thoi_gian, '$periodFormat') AS ky, COUNT(*) AS so_giao_dich, SUM(so_tien) AS doanh_thu
               FROM thanh_toan tt
               WHERE tt.trang_thai = 'thanh_cong'
                 AND tt.thoi_gian >= ? AND tt.thoi_gian < DATE_ADD(?, INTERVAL 1 DAY)";
$revenueTypes = 'ss';
$revenueParams = [$from, $to];
if ($paymentMethod !== '') {
    $revenueSql .= ' AND tt.phuong_thuc = ?';
    $revenueTypes .= 's';
    $revenueParams[] = $paymentMethod;
}
if ($routeId > 0) {
    $revenueSql .= " AND EXISTS (
        SELECT 1 FROM chi_tiet_ve ct_filter
        INNER JOIN chuyen_xe cx_filter ON cx_filter.ma_chuyen = ct_filter.ma_chuyen
        WHERE ct_filter.ma_dat_ve_id = tt.ma_dat_ve_id
          AND ct_filter.trang_thai = 'da_xac_nhan'
          AND cx_filter.ma_tuyen = ?
    )";
    $revenueTypes .= 'i';
    $revenueParams[] = $routeId;
}
$revenueSql .= ' GROUP BY ky ORDER BY ky';
$revenueRows = admin_fetch_all($revenueSql, $revenueTypes, $revenueParams);
$routeRows = admin_route_revenue($from, $to, 0, $routeId, $paymentMethod);
$totalRevenue = array_sum(array_map(static fn ($r) => (float) $r['doanh_thu'], $revenueRows));

$ticketSql = "SELECT COUNT(*)
              FROM chi_tiet_ve ct
              INNER JOIN chuyen_xe cx ON cx.ma_chuyen = ct.ma_chuyen
              WHERE ct.trang_thai = 'da_xac_nhan'
                AND ct.ngay_tao >= ? AND ct.ngay_tao < DATE_ADD(?, INTERVAL 1 DAY)";
$ticketTypes = 'ss';
$ticketParams = [$from, $to];
if ($routeId > 0) {
    $ticketSql .= ' AND cx.ma_tuyen = ?';
    $ticketTypes .= 'i';
    $ticketParams[] = $routeId;
}
if ($paymentMethod !== '') {
    $ticketSql .= " AND EXISTS (
        SELECT 1 FROM thanh_toan tt_filter
        WHERE tt_filter.ma_dat_ve_id = ct.ma_dat_ve_id
          AND tt_filter.trang_thai = 'thanh_cong'
          AND tt_filter.phuong_thuc = ?
    )";
    $ticketTypes .= 's';
    $ticketParams[] = $paymentMethod;
}
$ticketsSold = (int) admin_scalar($ticketSql, $ticketTypes, $ticketParams);
$tripSql = "SELECT COUNT(*) FROM chuyen_xe cx
            WHERE cx.trang_thai = 'hoan_thanh'
              AND cx.gio_khoi_hanh >= ? AND cx.gio_khoi_hanh < DATE_ADD(?, INTERVAL 1 DAY)";
$tripTypes = 'ss';
$tripParams = [$from, $to];
if ($routeId > 0) {
    $tripSql .= ' AND cx.ma_tuyen = ?';
    $tripTypes .= 'i';
    $tripParams[] = $routeId;
}
if ($paymentMethod !== '') {
    $tripSql .= " AND EXISTS (
        SELECT 1 FROM chi_tiet_ve ct_filter
        INNER JOIN thanh_toan tt_filter ON tt_filter.ma_dat_ve_id = ct_filter.ma_dat_ve_id
        WHERE ct_filter.ma_chuyen = cx.ma_chuyen
          AND ct_filter.trang_thai = 'da_xac_nhan'
          AND tt_filter.trang_thai = 'thanh_cong'
          AND tt_filter.phuong_thuc = ?
    )";
    $tripTypes .= 's';
    $tripParams[] = $paymentMethod;
}
$tripsCompleted = (int) admin_scalar($tripSql, $tripTypes, $tripParams);

$occupancySql = "SELECT COALESCE(SUM(lx.so_ghe), 0) AS suc_chua,
                        COALESCE(SUM((SELECT COUNT(*) FROM chi_tiet_ve ct
                                      WHERE ct.ma_chuyen = cx.ma_chuyen
                                        AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')
                        " . ($paymentMethod !== '' ? " AND EXISTS (
                            SELECT 1 FROM thanh_toan tt_filter
                            WHERE tt_filter.ma_dat_ve_id = ct.ma_dat_ve_id
                              AND tt_filter.trang_thai = 'thanh_cong'
                              AND tt_filter.phuong_thuc = ?
                        )" : '') . ")), 0) AS da_dat,
                        COUNT(*) AS so_chuyen
                 FROM chuyen_xe cx
                 INNER JOIN xe x ON x.ma_xe = cx.ma_xe
                 INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
                 WHERE cx.trang_thai <> 'da_huy'";
$occupancyTypes = $paymentMethod !== '' ? 's' : '';
$occupancyParams = [];
if ($paymentMethod !== '') {
    $occupancyParams[] = $paymentMethod;
}
if ($routeId > 0) {
    $occupancySql .= ' AND cx.ma_tuyen = ?';
    $occupancyTypes .= 'i';
    $occupancyParams[] = $routeId;
}
$occupancySql .= ' AND cx.gio_khoi_hanh >= ? AND cx.gio_khoi_hanh < DATE_ADD(?, INTERVAL 1 DAY)';
$occupancyTypes .= 'ss';
$occupancyParams = array_merge($occupancyParams, [$from, $to]);
$occupancy = admin_fetch_one($occupancySql, $occupancyTypes, $occupancyParams) ?: ['suc_chua' => 0, 'da_dat' => 0, 'so_chuyen' => 0];
$occupancyRate = (int) $occupancy['suc_chua'] > 0 ? round((int) $occupancy['da_dat'] / (int) $occupancy['suc_chua'] * 100, 1) : 0.0;

$vehicleSql = "SELECT x.bien_so, x.ten_xe, COUNT(cx.ma_chuyen) AS so_chuyen,
                     COALESCE(SUM(lx.so_ghe), 0) AS suc_chua,
                     COALESCE(SUM((SELECT COUNT(*) FROM chi_tiet_ve ct
                                   WHERE ct.ma_chuyen = cx.ma_chuyen
                                     AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')
                     " . ($paymentMethod !== '' ? " AND EXISTS (
                         SELECT 1 FROM thanh_toan tt_filter
                         WHERE tt_filter.ma_dat_ve_id = ct.ma_dat_ve_id
                           AND tt_filter.trang_thai = 'thanh_cong'
                           AND tt_filter.phuong_thuc = ?
                     )" : '') . ")), 0) AS da_dat
              FROM xe x
              INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
              LEFT JOIN chuyen_xe cx ON cx.ma_xe = x.ma_xe AND cx.trang_thai <> 'da_huy'";
$vehicleTypes = $paymentMethod !== '' ? 's' : '';
$vehicleParams = [];
if ($paymentMethod !== '') {
    $vehicleParams[] = $paymentMethod;
}
if ($routeId > 0) {
    $vehicleSql .= ' AND cx.ma_tuyen = ?';
    $vehicleTypes .= 'i';
    $vehicleParams[] = $routeId;
}
$vehicleSql .= ' AND cx.gio_khoi_hanh >= ? AND cx.gio_khoi_hanh < DATE_ADD(?, INTERVAL 1 DAY)';
$vehicleSql .= ' GROUP BY x.ma_xe, x.bien_so, x.ten_xe
                 ORDER BY so_chuyen DESC, x.bien_so';
$vehicleTypes .= 'ss';
$vehicleParams = array_merge($vehicleParams, [$from, $to]);
$vehicleRows = admin_fetch_all($vehicleSql, $vehicleTypes, $vehicleParams);

$export = isset($_GET['export']) && is_string($_GET['export']) ? $_GET['export'] : '';
if ($export !== '') {
    $stamp = $from . '_' . $to;
    if ($export === 'revenue') {
        admin_log('report.export', 'bao_cao', 'revenue', $from . ' → ' . $to);
        admin_send_csv("doanh-thu_$stamp.csv", ['Kỳ', 'Số giao dịch', 'Doanh thu (VNĐ)'], array_map(
            static fn ($r) => [$periodLabel($r['ky']), $r['so_giao_dich'], (int) round((float) $r['doanh_thu'])],
            $revenueRows
        ));
    } elseif ($export === 'routes') {
        admin_log('report.export', 'bao_cao', 'routes', $from . ' → ' . $to);
        admin_send_csv("doanh-thu-tuyen_$stamp.csv", ['Tuyến', 'Số vé', 'Doanh thu (VNĐ)'], array_map(
            static fn ($r) => [$r['ten_tuyen'], $r['so_ve'], (int) round((float) $r['doanh_thu'])],
            $routeRows
        ));
    } elseif ($export === 'vehicles') {
        admin_log('report.export', 'bao_cao', 'vehicles', $from . ' → ' . $to);
        admin_send_csv("hieu-suat-xe_$stamp.csv", ['Biển số', 'Tên xe', 'Số chuyến', 'Ghế đã đặt', 'Sức chứa', 'Tỷ lệ lấp đầy (%)'], array_map(
            static fn ($r) => [$r['bien_so'], $r['ten_xe'], $r['so_chuyen'], $r['da_dat'], $r['suc_chua'], (int) $r['suc_chua'] > 0 ? round((int) $r['da_dat'] / (int) $r['suc_chua'] * 100, 1) : 0],
            $vehicleRows
        ));
    }
}

$query = static fn (array $extra = []): string => http_build_query(array_merge([
    'from' => $from,
    'to' => $to,
    'group' => $group,
    'route' => $routeId,
    'payment_method' => $paymentMethod,
], $extra));
$activePage = 'reports';
$pageTitle = 'Thống kê doanh thu';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Báo cáo kinh doanh</h2><p class="muted">Từ <?= admin_e(date('d/m/Y', strtotime($from))) ?> đến <?= admin_e(date('d/m/Y', strtotime($to))) ?> · doanh thu tính theo giao dịch thanh toán thành công.</p></div>
    <button class="button button-light no-print" type="button" onclick="window.print()">In / lưu PDF</button>
</div>
<?php if ($notice !== ''): ?><div class="notice notice-error" role="status"><?= admin_e($notice) ?></div><?php endif; ?>

<section class="card no-print">
    <form class="filter-form" method="get" action="reports.php">
        <div class="field"><label for="preset">Khoảng nhanh</label>
            <select id="preset" name="preset">
                <option value="" <?= $preset === '' ? 'selected' : '' ?>>Tùy chọn ngày</option>
                <option value="today" <?= $preset === 'today' ? 'selected' : '' ?>>Hôm nay</option>
                <option value="week" <?= $preset === 'week' ? 'selected' : '' ?>>7 ngày gần nhất</option>
                <option value="month" <?= $preset === 'month' ? 'selected' : '' ?>>Tháng này</option>
                <option value="year" <?= $preset === 'year' ? 'selected' : '' ?>>Năm này</option>
            </select>
        </div>
        <div class="field"><label for="from">Từ ngày</label><input id="from" type="date" name="from" value="<?= admin_e($from) ?>"></div>
        <div class="field"><label for="to">Đến ngày</label><input id="to" type="date" name="to" value="<?= admin_e($to) ?>"></div>
        <div class="field"><label for="group">Nhóm doanh thu</label>
            <select id="group" name="group"><?php foreach ($groupModes as $key => $label): ?><option value="<?= admin_e($key) ?>" <?= $group === $key ? 'selected' : '' ?>><?= admin_e($label) ?></option><?php endforeach; ?></select>
        </div>
        <div class="field"><label for="route">Tuyến đường</label>
            <select id="route" name="route">
                <option value="0">Tất cả tuyến</option>
                <?php foreach ($routeOptions as $route): ?>
                    <option value="<?= (int) $route['ma_tuyen'] ?>" <?= $routeId === (int) $route['ma_tuyen'] ? 'selected' : '' ?>><?= admin_e($route['ten_tuyen']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field"><label for="payment_method">Phương thức thanh toán</label>
            <select id="payment_method" name="payment_method">
                <option value="">Tất cả phương thức</option>
                <?php foreach ($paymentOptions as $payment): ?>
                    <option value="<?= admin_e($payment['ma_phuong_thuc']) ?>" <?= $paymentMethod === $payment['ma_phuong_thuc'] ? 'selected' : '' ?>><?= admin_e($payment['ten_phuong_thuc']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-primary" type="submit">Xem báo cáo</button>
        <a class="button button-light" href="reports.php">Đặt lại</a>
    </form>
</section>

<div class="metric-grid">
    <div class="metric"><span>Doanh thu</span><strong><?= admin_e(admin_money($totalRevenue)) ?></strong><small><?= count($revenueRows) ?> kỳ có phát sinh</small></div>
    <div class="metric"><span>Vé bán ra</span><strong><?= number_format($ticketsSold, 0, ',', '.') ?></strong><small>Vé đã xác nhận</small></div>
    <div class="metric"><span>Chuyến hoàn thành</span><strong><?= number_format($tripsCompleted, 0, ',', '.') ?></strong><small>Tổng chuyến chạy: <?= (int) $occupancy['so_chuyen'] ?></small></div>
    <div class="metric"><span>Tỷ lệ ghế được đặt</span><strong><?= admin_e(number_format($occupancyRate, 1, ',', '.')) ?>%</strong><small><?= (int) $occupancy['da_dat'] ?> / <?= (int) $occupancy['suc_chua'] ?> ghế</small></div>
</div>

<section class="card">
    <div class="card-head"><h2>Doanh thu <?= admin_e(mb_strtolower($groupModes[$group], 'UTF-8')) ?></h2><a class="button button-light button-small no-print" href="reports.php?<?= admin_e($query(['export' => 'revenue'])) ?>">Xuất Excel (CSV)</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Kỳ</th><th class="text-right">Số giao dịch</th><th class="text-right">Doanh thu</th></tr></thead>
        <tbody>
        <?php if (!$revenueRows): ?><tr><td colspan="3" class="empty-state">Không có giao dịch thành công trong khoảng này.</td></tr><?php endif; ?>
        <?php foreach ($revenueRows as $row): ?>
            <tr><td><?= admin_e($periodLabel($row['ky'])) ?></td><td class="text-right"><?= (int) $row['so_giao_dich'] ?></td><td class="text-right"><strong><?= admin_e(admin_money($row['doanh_thu'])) ?></strong></td></tr>
        <?php endforeach; ?>
        </tbody>
        <?php if ($revenueRows): ?><tfoot><tr><th>Tổng</th><th class="text-right"><?= array_sum(array_column($revenueRows, 'so_giao_dich')) ?></th><th class="text-right"><?= admin_e(admin_money($totalRevenue)) ?></th></tr></tfoot><?php endif; ?>
    </table></div>
</section>

<section class="card">
    <div class="card-head"><h2>Doanh thu theo tuyến</h2><a class="button button-light button-small no-print" href="reports.php?<?= admin_e($query(['export' => 'routes'])) ?>">Xuất Excel (CSV)</a></div>
    <?php if (!$routeRows): ?><p class="empty-state">Chưa có vé đã thanh toán trong khoảng này.</p>
    <?php else: $top = max(1, (float) $routeRows[0]['doanh_thu']); ?>
        <?php foreach ($routeRows as $route): ?>
            <div class="hbar"><span><?= admin_e($route['ten_tuyen']) ?> <span class="muted small">· <?= (int) $route['so_ve'] ?> vé</span></span><span class="track"><span class="fill" style="width:<?= (int) round((float) $route['doanh_thu'] / $top * 100) ?>%"></span></span><strong><?= admin_e(admin_money($route['doanh_thu'])) ?></strong></div>
        <?php endforeach; ?>
        <p class="muted small" style="margin-top:12px">Tuyến cao nhất: <strong><?= admin_e($routeRows[0]['ten_tuyen']) ?></strong>. Doanh thu theo tuyến chia khuyến mãi theo tỷ lệ vé nên có thể lệch vài đồng so với tổng giao dịch.</p>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-head"><h2>Hiệu suất khai thác xe</h2><a class="button button-light button-small no-print" href="reports.php?<?= admin_e($query(['export' => 'vehicles'])) ?>">Xuất Excel (CSV)</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Xe</th><th class="text-right">Số chuyến</th><th class="text-right">Ghế đã đặt / sức chứa</th><th class="text-right">Tỷ lệ lấp đầy</th></tr></thead>
        <tbody>
        <?php foreach ($vehicleRows as $row): $rate = (int) $row['suc_chua'] > 0 ? round((int) $row['da_dat'] / (int) $row['suc_chua'] * 100, 1) : 0; ?>
            <tr><td><strong><?= admin_e($row['bien_so']) ?></strong> <span class="muted small"><?= admin_e($row['ten_xe']) ?></span></td><td class="text-right"><?= (int) $row['so_chuyen'] ?></td><td class="text-right"><?= (int) $row['da_dat'] ?> / <?= (int) $row['suc_chua'] ?></td><td class="text-right"><?= admin_e(number_format($rate, 1, ',', '.')) ?>%</td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
