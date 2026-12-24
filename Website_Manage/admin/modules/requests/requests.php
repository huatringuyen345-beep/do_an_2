<?php
/*
 * Trung tâm yêu cầu khách hàng: gom tất cả yêu cầu cần duyệt/xử lý vào một trang duy nhất
 * (đặt vé, đơn dịch vụ & khách sạn, yêu cầu gói du lịch, liên hệ/hủy vé và đánh giá).
 * Mỗi loại chỉ hiển thị khi tài khoản hiện tại có quyền tương ứng.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission(['dat_ve', 'dich_vu', 'lien_he']);

$canBookings = admin_can('dat_ve');
$canServices = admin_can('dich_vu');
$canSupport = admin_can('lien_he');
$hasTourCombo = $canServices && admin_table_exists('tour_combo_yeu_cau') && admin_table_exists('tour_combo');
$hasReviews = $canSupport && admin_table_exists('danh_gia');

$allowedTypes = ['all'];
if ($canBookings) {
    $allowedTypes[] = 'booking';
}
if ($canServices) {
    $allowedTypes[] = 'service';
    $allowedTypes[] = 'freight';
}
if ($hasTourCombo) {
    $allowedTypes[] = 'tour';
}
if ($canSupport) {
    $allowedTypes[] = 'contact';
}
if ($hasReviews) {
    $allowedTypes[] = 'review';
}

$typeFilter = isset($_GET['type']) && is_string($_GET['type']) && in_array($_GET['type'], $allowedTypes, true)
    ? $_GET['type']
    : 'all';
$scope = (($_GET['scope'] ?? 'pending') === 'all') ? 'all' : 'pending';
$onlyPending = $scope === 'pending';

$counts = [
    'booking' => 0,
    'service' => 0,
    'freight' => 0,
    'tour' => 0,
    'contact' => 0,
    'review' => 0,
];
if ($canBookings) {
    $counts['booking'] = (int) admin_scalar("SELECT COUNT(*) FROM dat_ve WHERE trang_thai = 'cho_xac_nhan'");
}
if ($canServices) {
    $counts['service'] = (int) admin_scalar(
        "SELECT COUNT(*) FROM dat_dich_vu dv
         INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
         WHERE ds.loai_dich_vu <> 'van_chuyen_hang' AND dv.trang_thai = 'cho_xu_ly'"
    );
    $counts['freight'] = (int) admin_scalar(
        "SELECT COUNT(*) FROM dat_dich_vu dv
         INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
         LEFT JOIN chi_tiet_hang ch ON ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id
         WHERE ds.loai_dich_vu = 'van_chuyen_hang'
           AND (COALESCE(ch.trang_thai_van_don, 'cho_lay_hang') NOT IN ('da_giao', 'da_huy'))"
    );
}
if ($hasTourCombo) {
    $counts['tour'] = (int) admin_scalar("SELECT COUNT(*) FROM tour_combo_yeu_cau WHERE trang_thai IN ('cho_xu_ly', 'da_lien_he')");
}
if ($canSupport) {
    $counts['contact'] = (int) admin_scalar("SELECT COUNT(*) FROM lien_he WHERE trang_thai IN ('moi', 'dang_xu_ly')");
}
if ($hasReviews) {
    $counts['review'] = (int) admin_scalar("SELECT COUNT(*) FROM danh_gia WHERE trang_thai = 'cho_duyet'");
}
$totalPending = array_sum($counts);

$requestRows = [];
$perSourceLimit = $typeFilter === 'all' ? 30 : 80;

if ($canBookings && ($typeFilter === 'all' || $typeFilter === 'booking')) {
    $where = $onlyPending ? "WHERE dv.trang_thai = 'cho_xac_nhan'" : '';
    $rows = admin_fetch_all(
        "SELECT dv.ma_dat_ve_id, dv.ma_dat_ve, dv.ten_khach_hang, dv.sdt_khach_hang,
                dv.thanh_tien, dv.trang_thai, dv.ngay_dat
         FROM dat_ve dv
         $where
         ORDER BY dv.ngay_dat DESC
         LIMIT $perSourceLimit"
    );
    foreach ($rows as $row) {
        $requestRows[] = [
            'kind' => 'booking',
            'kind_label' => 'Đặt vé',
            'badge_class' => 'req-badge-booking',
            'code' => $row['ma_dat_ve'],
            'customer' => $row['ten_khach_hang'],
            'phone' => $row['sdt_khach_hang'],
            'summary' => 'Thành tiền: ' . admin_money($row['thanh_tien']),
            'created_at' => $row['ngay_dat'],
            'status' => $row['trang_thai'],
            'status_label' => admin_status_label($row['trang_thai']),
            'status_class' => admin_status_class($row['trang_thai']),
            'url' => admin_url('modules/bookings/bookings.php?q=' . urlencode($row['ma_dat_ve'])),
        ];
    }
}

if ($canServices && ($typeFilter === 'all' || $typeFilter === 'service')) {
    $where = $onlyPending
        ? "WHERE ds.loai_dich_vu <> 'van_chuyen_hang' AND dv.trang_thai = 'cho_xu_ly'"
        : "WHERE ds.loai_dich_vu <> 'van_chuyen_hang'";
    $hasHotelTable = admin_table_exists('khach_san_lien_ket');
    $hotelJoin = $hasHotelTable ? 'LEFT JOIN khach_san_lien_ket ks ON ks.ma_khach_san_lien_ket = dv.ma_khach_san_lien_ket' : '';
    $hotelSelect = $hasHotelTable ? 'ks.ten_khach_san' : 'NULL AS ten_khach_san';
    $rows = admin_fetch_all(
        "SELECT dv.ma_dat_dich_vu_id, dv.ma_dat_dich_vu, dv.ho_ten, dv.so_dien_thoai,
                dv.tong_tien, dv.trang_thai, dv.ngay_dat, ds.ten_dich_vu, ds.loai_dich_vu, $hotelSelect
         FROM dat_dich_vu dv
         INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
         $hotelJoin
         $where
         ORDER BY dv.ngay_dat DESC
         LIMIT $perSourceLimit"
    );
    foreach ($rows as $row) {
        $isHotel = $row['loai_dich_vu'] === 'khach_san';
        $summary = $row['ten_dich_vu'];
        if ($isHotel && !empty($row['ten_khach_san'])) {
            $summary .= ' · ' . $row['ten_khach_san'];
        } elseif ((float) $row['tong_tien'] > 0) {
            $summary .= ' · ' . admin_money($row['tong_tien']);
        }
        $requestRows[] = [
            'kind' => 'service',
            'kind_label' => $isHotel ? 'Khách sạn' : 'Dịch vụ',
            'badge_class' => $isHotel ? 'req-badge-hotel' : 'req-badge-service',
            'code' => $row['ma_dat_dich_vu'],
            'customer' => $row['ho_ten'],
            'phone' => $row['so_dien_thoai'],
            'summary' => $summary,
            'created_at' => $row['ngay_dat'],
            'status' => $row['trang_thai'],
            'status_label' => admin_status_label($row['trang_thai']),
            'status_class' => admin_status_class($row['trang_thai']),
            'url' => admin_url('modules/services/services.php?q=' . urlencode($row['ma_dat_dich_vu'])),
        ];
    }
}

$freightRows = [];
$parcelStatusLabels = [
    'cho_lay_hang' => 'Chờ lấy hàng',
    'da_nhan_hang' => 'Đã nhận hàng',
    'dang_van_chuyen' => 'Đang vận chuyển',
    'da_den_noi' => 'Đã đến nơi',
    'da_giao' => 'Đã giao',
    'that_bai' => 'Giao thất bại',
    'da_huy' => 'Đã hủy',
];
if ($canServices && ($typeFilter === 'all' || $typeFilter === 'freight')) {
    $where = $onlyPending
        ? "WHERE ds.loai_dich_vu = 'van_chuyen_hang' AND COALESCE(ch.trang_thai_van_don, 'cho_lay_hang') NOT IN ('da_giao', 'da_huy')"
        : "WHERE ds.loai_dich_vu = 'van_chuyen_hang'";
    $freightRows = admin_fetch_all(
        "SELECT dv.ma_dat_dich_vu_id, dv.ma_dat_dich_vu, dv.ho_ten, dv.so_dien_thoai,
                dv.dia_chi_don, dv.dia_chi_nhan, dv.tong_tien, dv.ngay_dat,
                ch.ma_van_don, ch.ten_nguoi_nhan, ch.sdt_nguoi_nhan, ch.loai_hang,
                ch.khoi_luong_kg, ch.trang_thai_van_don
         FROM dat_dich_vu dv
         INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
         LEFT JOIN chi_tiet_hang ch ON ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id
         $where
         ORDER BY dv.ngay_dat DESC
         LIMIT $perSourceLimit"
    );
}

$tourComboRows = [];
$tourStatusLabels = [
    'cho_xu_ly' => 'Chờ xử lý',
    'da_lien_he' => 'Đã liên hệ',
    'da_xac_nhan' => 'Đã xác nhận',
    'da_huy' => 'Đã hủy',
];
if ($hasTourCombo && ($typeFilter === 'all' || $typeFilter === 'tour')) {
    $where = $onlyPending ? "WHERE r.trang_thai IN ('cho_xu_ly', 'da_lien_he')" : '';
    $tourComboRows = admin_fetch_all(
        "SELECT r.ma_yeu_cau, r.ho_ten, r.so_dien_thoai, r.email, r.ngay_khoi_hanh,
                r.so_khach, r.so_dem, r.tong_tien_tham_khao, r.ghi_chu, r.trang_thai, r.ngay_tao,
                t.ten_tour, h.ten_khach_san, h.tinh_thanh
         FROM tour_combo_yeu_cau r
         INNER JOIN tour_combo c ON c.ma_tour_combo = r.ma_tour_combo
         INNER JOIN tour_du_lich t ON t.ma_tour = c.ma_tour
         INNER JOIN khach_san_lien_ket h ON h.ma_khach_san_lien_ket = c.ma_khach_san_lien_ket
         $where
         ORDER BY FIELD(r.trang_thai, 'cho_xu_ly', 'da_lien_he', 'da_xac_nhan', 'da_huy'), r.ngay_tao DESC
         LIMIT $perSourceLimit"
    );
}

if ($canSupport && ($typeFilter === 'all' || $typeFilter === 'contact')) {
    $where = $onlyPending ? "WHERE trang_thai IN ('moi', 'dang_xu_ly')" : '';
    $rows = admin_fetch_all(
        "SELECT ma_lien_he, ho_ten, so_dien_thoai, tieu_de, trang_thai, ngay_gui
         FROM lien_he
         $where
         ORDER BY ngay_gui DESC
         LIMIT $perSourceLimit"
    );
    foreach ($rows as $row) {
        $requestRows[] = [
            'kind' => 'contact',
            'kind_label' => stripos($row['tieu_de'], 'hủy') !== false ? 'Hủy vé' : 'Liên hệ',
            'badge_class' => 'req-badge-contact',
            'code' => 'LH-' . (int) $row['ma_lien_he'],
            'customer' => $row['ho_ten'],
            'phone' => $row['so_dien_thoai'] ?: '—',
            'summary' => $row['tieu_de'],
            'created_at' => $row['ngay_gui'],
            'status' => $row['trang_thai'],
            'status_label' => admin_status_label($row['trang_thai']),
            'status_class' => admin_status_class($row['trang_thai']),
            'url' => admin_url('modules/support/contacts.php' . ($onlyPending ? '?status=moi' : '')),
        ];
    }
}

if ($hasReviews && ($typeFilter === 'all' || $typeFilter === 'review')) {
    $where = $onlyPending ? "WHERE trang_thai = 'cho_duyet'" : '';
    $rows = admin_fetch_all(
        "SELECT ma_danh_gia, ho_ten, so_sao, noi_dung, trang_thai, ngay_gui
         FROM danh_gia
         $where
         ORDER BY ngay_gui DESC
         LIMIT $perSourceLimit"
    );
    $reviewLabels = [
        'cho_duyet' => 'Chờ duyệt',
        'hien_thi' => 'Đang hiển thị',
        'an' => 'Đã ẩn',
    ];
    foreach ($rows as $row) {
        $requestRows[] = [
            'kind' => 'review',
            'kind_label' => 'Đánh giá',
            'badge_class' => 'req-badge-review',
            'code' => 'DG-' . (int) $row['ma_danh_gia'],
            'customer' => $row['ho_ten'],
            'phone' => (int) $row['so_sao'] . '/5 sao',
            'summary' => mb_strimwidth((string) $row['noi_dung'], 0, 90, '...', 'UTF-8'),
            'created_at' => $row['ngay_gui'],
            'status' => $row['trang_thai'],
            'status_label' => $reviewLabels[$row['trang_thai']] ?? $row['trang_thai'],
            'status_class' => $row['trang_thai'] === 'cho_duyet' ? 'status status-warn' : ($row['trang_thai'] === 'hien_thi' ? 'status status-success' : 'status'),
            'url' => admin_url('modules/support/reviews.php' . ($onlyPending ? '?status=cho_duyet' : '')),
        ];
    }
}

usort($requestRows, static fn (array $a, array $b): int => strcmp((string) $b['created_at'], (string) $a['created_at']));

$activePage = 'requests';
$pageTitle = 'Yêu cầu khách hàng';
require __DIR__ . '/../../../includes/header.php';

$tabs = [['all', 'Tất cả', $totalPending]];
if ($canBookings) {
    $tabs[] = ['booking', 'Đặt vé', $counts['booking']];
}
if ($canServices) {
    $tabs[] = ['service', 'Khách sạn & dịch vụ', $counts['service']];
    $tabs[] = ['freight', 'Vận chuyển hàng', $counts['freight']];
}
if ($hasTourCombo) {
    $tabs[] = ['tour', 'Gói du lịch', $counts['tour']];
}
if ($canSupport) {
    $tabs[] = ['contact', 'Liên hệ & hủy vé', $counts['contact']];
}
if ($hasReviews) {
    $tabs[] = ['review', 'Đánh giá', $counts['review']];
}
?>
<div class="page-intro">
    <div>
        <h2>Tất cả yêu cầu từ khách hàng</h2>
        <p class="muted">Gom chung đặt vé, đơn dịch vụ/khách sạn, yêu cầu gói du lịch, liên hệ/hủy vé và đánh giá vào một nơi để dễ duyệt.</p>
    </div>
    <span class="status <?= $totalPending > 0 ? 'status-warn' : 'status-success' ?>"><?= $totalPending ?> mục chờ xử lý</span>
</div>

<div class="req-filter-bar card">
    <form method="get" action="requests.php" class="filter-form" style="width:100%;">
        <div class="field grow">
            <label for="req-type-filter">Loại yêu cầu</label>
            <select id="req-type-filter" name="type" onchange="this.form.submit()">
                <?php foreach ($tabs as [$key, $label, $count]): ?>
                    <option value="<?= admin_e($key) ?>" <?= $typeFilter === $key ? 'selected' : '' ?>>
                        <?= admin_e($label) ?> (<?= (int) $count ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="req-scope-filter">Trạng thái</label>
            <select id="req-scope-filter" name="scope" onchange="this.form.submit()">
                <option value="pending" <?= $onlyPending ? 'selected' : '' ?>>Chỉ chờ xử lý</option>
                <option value="all" <?= !$onlyPending ? 'selected' : '' ?>>Tất cả trạng thái</option>
            </select>
        </div>
        <button class="button button-primary" type="submit">Lọc</button>
        <?php if ($typeFilter !== 'all' || !$onlyPending): ?>
            <a class="button button-light" href="requests.php">Đặt lại</a>
        <?php endif; ?>
    </form>
</div>

<?php if ($typeFilter !== 'tour' && $typeFilter !== 'freight'): ?>
<section class="card">
    <div class="card-head">
        <h2><?= $onlyPending ? 'Yêu cầu chung chờ duyệt / xử lý' : 'Tất cả yêu cầu chung gần đây' ?></h2>
        <span class="muted small"><?= count($requestRows) ?> mục</span>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Loại</th>
                    <th>Mã</th>
                    <th>Khách hàng</th>
                    <th>Nội dung tóm tắt</th>
                    <th>Thời gian gửi</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$requestRows): ?>
                    <tr><td colspan="7" class="empty-state"><?= $onlyPending ? 'Tuyệt vời! Không còn yêu cầu chung nào đang chờ xử lý.' : 'Chưa có yêu cầu nào.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($requestRows as $req): ?>
                    <tr>
                        <td><span class="status <?= admin_e($req['badge_class']) ?>"><?= admin_e($req['kind_label']) ?></span></td>
                        <td class="nowrap"><strong><?= admin_e($req['code']) ?></strong></td>
                        <td><strong><?= admin_e($req['customer']) ?></strong><br><span class="muted small"><?= admin_e($req['phone']) ?></span></td>
                        <td><?= admin_e($req['summary']) ?></td>
                        <td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime((string) $req['created_at']))) ?></td>
                        <td><span class="<?= admin_e($req['status_class']) ?>"><?= admin_e($req['status_label']) ?></span></td>
                        <td class="nowrap"><a class="button button-primary button-small" href="<?= admin_e($req['url']) ?>">Xử lý →</a></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($canServices && ($typeFilter === 'all' || $typeFilter === 'freight')): ?>
<section class="card" id="freight">
    <div class="card-head">
        <h2>Vận chuyển hàng (cập nhật trạng thái vận đơn)</h2>
        <div class="inline-form">
            <span class="status req-badge-service"><?= count($freightRows) ?> vận đơn</span>
            <a class="button button-light button-small" href="<?= admin_e(admin_url('modules/services/services.php')) ?>">Mở trang dịch vụ</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Mã đơn / Vận đơn</th>
                    <th>Người gửi / Người nhận</th>
                    <th>Hàng hóa &amp; tuyến giao</th>
                    <th>Cước phí</th>
                    <th>Trạng thái vận đơn</th>
                    <th>Cập nhật trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$freightRows): ?>
                    <tr><td colspan="6" class="empty-state"><?= $onlyPending ? 'Không có vận đơn nào đang xử lý.' : 'Chưa có đơn vận chuyển hàng nào.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($freightRows as $fr):
                    $parcelStatus = $fr['trang_thai_van_don'] ?: 'cho_lay_hang';
                ?>
                    <tr>
                        <td class="nowrap">
                            <strong><?= admin_e($fr['ma_dat_dich_vu']) ?></strong>
                            <?php if (!empty($fr['ma_van_don'])): ?><br><span class="muted small"><?= admin_e($fr['ma_van_don']) ?></span><?php endif; ?>
                        </td>
                        <td>
                            <strong>Gửi: <?= admin_e($fr['ho_ten']) ?></strong> <span class="muted small">(<?= admin_e($fr['so_dien_thoai']) ?>)</span><br>
                            <span class="muted small">Nhận: <?= admin_e($fr['ten_nguoi_nhan'] ?: '—') ?><?= !empty($fr['sdt_nguoi_nhan']) ? ' (' . admin_e($fr['sdt_nguoi_nhan']) . ')' : '' ?></span>
                        </td>
                        <td>
                            <?= admin_e($fr['loai_hang'] ?: 'Hàng hóa') ?><?= !empty($fr['khoi_luong_kg']) ? ' · ' . (float) $fr['khoi_luong_kg'] . ' kg' : '' ?><br>
                            <span class="muted small"><?= admin_e($fr['dia_chi_don']) ?> → <?= admin_e($fr['dia_chi_nhan'] ?: '—') ?></span>
                        </td>
                        <td class="nowrap"><strong><?= admin_e(admin_money($fr['tong_tien'])) ?></strong></td>
                        <td><span class="<?= admin_e(admin_status_class($parcelStatus)) ?>"><?= admin_e($parcelStatusLabels[$parcelStatus] ?? $parcelStatus) ?></span></td>
                        <td>
                            <?php if (!empty($fr['ma_van_don'])): ?>
                                <form method="post" action="<?= admin_e(admin_url('modules/services/services.php')) ?>" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                    <input type="hidden" name="action" value="update_parcel">
                                    <input type="hidden" name="order_id" value="<?= (int) $fr['ma_dat_dich_vu_id'] ?>">
                                    <input type="hidden" name="return_to" value="requests">
                                    <select name="status" aria-label="Trạng thái vận đơn <?= admin_e($fr['ma_van_don']) ?>">
                                        <?php foreach ($parcelStatusLabels as $pKey => $pLabel): ?>
                                            <option value="<?= admin_e($pKey) ?>" <?= $parcelStatus === $pKey ? 'selected' : '' ?>><?= admin_e($pLabel) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="button button-primary button-small" type="submit">Lưu</button>
                                </form>
                            <?php else: ?>
                                <a class="button button-light button-small" href="<?= admin_e(admin_url('modules/services/services.php?q=' . urlencode($fr['ma_dat_dich_vu']))) ?>">Tạo vận đơn</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>

<?php if ($hasTourCombo && ($typeFilter === 'all' || $typeFilter === 'tour')): ?>
<section class="card" id="tour-combo">
    <div class="card-head">
        <h2>Yêu cầu gói du lịch (cập nhật nhiều trạng thái)</h2>
        <div class="inline-form">
            <span class="status req-badge-tour"><?= count($tourComboRows) ?> yêu cầu</span>
            <a class="button button-light button-small" href="<?= admin_e(admin_url('modules/services/tour-combo-requests.php')) ?>">Mở trang riêng</a>
        </div>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Khách hàng</th>
                    <th>Gói du lịch / Khách sạn</th>
                    <th>Ngày đi</th>
                    <th>Khách / đêm</th>
                    <th>Ước tính</th>
                    <th>Trạng thái</th>
                    <th>Cập nhật trạng thái</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!$tourComboRows): ?>
                    <tr><td colspan="7" class="empty-state"><?= $onlyPending ? 'Không có yêu cầu gói du lịch nào đang chờ xử lý / liên hệ.' : 'Chưa có yêu cầu gói du lịch nào.' ?></td></tr>
                <?php endif; ?>
                <?php foreach ($tourComboRows as $tc): ?>
                    <tr>
                        <td>
                            <strong><?= admin_e($tc['ho_ten']) ?></strong><br>
                            <span class="muted small"><?= admin_e($tc['so_dien_thoai']) ?></span>
                            <?php if (!empty($tc['ghi_chu'])): ?><br><span class="muted small"><?= admin_e(mb_strimwidth((string) $tc['ghi_chu'], 0, 90, '...', 'UTF-8')) ?></span><?php endif; ?>
                        </td>
                        <td>
                            <strong><?= admin_e($tc['ten_tour']) ?></strong><br>
                            <span class="muted small"><?= admin_e($tc['ten_khach_san']) ?> · <?= admin_e($tc['tinh_thanh']) ?></span>
                        </td>
                        <td class="nowrap"><?= admin_e(date('d/m/Y', strtotime($tc['ngay_khoi_hanh']))) ?></td>
                        <td class="nowrap"><?= (int) $tc['so_khach'] ?> khách · <?= (int) $tc['so_dem'] ?> đêm</td>
                        <td class="nowrap"><strong><?= admin_e(admin_money($tc['tong_tien_tham_khao'])) ?></strong></td>
                        <td><span class="<?= admin_e(admin_status_class($tc['trang_thai'])) ?>"><?= admin_e($tourStatusLabels[$tc['trang_thai']] ?? $tc['trang_thai']) ?></span></td>
                        <td>
                            <form method="post" action="<?= admin_e(admin_url('modules/services/tour-combo-requests.php')) ?>" class="inline-form">
                                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                <input type="hidden" name="request_id" value="<?= (int) $tc['ma_yeu_cau'] ?>">
                                <select name="status" aria-label="Trạng thái yêu cầu gói du lịch #<?= (int) $tc['ma_yeu_cau'] ?>">
                                    <?php foreach ($tourStatusLabels as $statusKey => $statusLabel): ?>
                                        <option value="<?= admin_e($statusKey) ?>" <?= $tc['trang_thai'] === $statusKey ? 'selected' : '' ?>><?= admin_e($statusLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button-primary button-small" type="submit">Lưu</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
