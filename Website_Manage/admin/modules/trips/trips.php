<?php
/*
 * Điều hành chuyến xe: tạo/sửa chuyến, chọn tuyến và xe, phân công tài xế, đổi trạng thái.
 *
 * Phân quyền (kiểm tra ở máy chủ):
 *   chuyen_xe          - tạo/sửa chuyến, chọn tuyến/xe/giá/giờ, đổi trạng thái;
 *   phan_cong_tai_xe   - gán hoặc đổi tài xế (có thể được cấp riêng, không cần chuyen_xe).
 *
 * Quy tắc nghiệp vụ:
 *   QT02 chuyến mở bán phải khởi hành trong tương lai;
 *   QT03 một xe không chạy hai chuyến trùng giờ;   QT04 một tài xế không nhận hai chuyến trùng giờ;
 *   QT08 không xóa chuyến, chuyến đã có vé chỉ được hủy sau khi xử lý hết vé và không đổi xe;
 *   QT10 mọi thay đổi ghi nhật ký. Tài xế hết hạn giấy phép không được phân công.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission(['chuyen_xe', 'phan_cong_tai_xe']);

$canManageTrips = admin_can('chuyen_xe');
$canAssignDriver = admin_can('phan_cong_tai_xe');
$tripStatuses = ['mo_ban', 'het_cho', 'dang_chay', 'hoan_thanh', 'da_huy'];
$error = '';
$editId = admin_int($_GET['edit'] ?? 0);

/** Số vé còn hiệu lực (giữ chỗ hoặc đã xác nhận) của một chuyến. */
function trip_active_tickets(int $tripId): int
{
    return (int) admin_scalar("SELECT COUNT(*) FROM chi_tiet_ve WHERE ma_chuyen = ? AND trang_thai IN ('giu_cho', 'da_xac_nhan')", 'i', [$tripId]);
}

/** Kiểm tra giấy phép của tài xế còn hạn đến ngày khởi hành; ném InvalidArgumentException nếu không. */
function trip_check_driver_license(int $driverId, string $departureSql): void
{
    if (!admin_table_exists('ho_so_tai_xe')) {
        return;
    }
    $expiry = admin_scalar('SELECT han_giay_phep FROM ho_so_tai_xe WHERE ma_nguoi_dung = ?', 'i', [$driverId], null);
    if ($expiry !== null && $expiry < substr($departureSql, 0, 10)) {
        throw new InvalidArgumentException('Giấy phép lái xe của tài xế hết hạn ngày ' . date('d/m/Y', strtotime($expiry)) . ', trước ngày khởi hành.');
    }
}

/** Mô tả chuyến xung đột để báo cho người điều hành. */
function trip_conflict_text(array $conflict): string
{
    return 'chuyến #' . (int) $conflict['ma_chuyen'] . ' (' . $conflict['ten_tuyen'] . ', ' . date('d/m/Y H:i', strtotime($conflict['gio_khoi_hanh'])) . ')';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $tripId = admin_int($_POST['trip_id'] ?? 0);
    try {
        if ($action === 'save_trip') {
            admin_require_permission(['chuyen_xe', 'phan_cong_tai_xe']);
            $existing = $tripId ? admin_fetch_one('SELECT * FROM chuyen_xe WHERE ma_chuyen = ?', 'i', [$tripId]) : null;
            if ($tripId && !$existing) {
                throw new InvalidArgumentException('Không tìm thấy chuyến xe.');
            }
            $driverRaw = $_POST['driver_id'] ?? '';
            $postedDriver = $driverRaw === '' ? null : admin_int($driverRaw);
            if ($driverRaw !== '' && !$postedDriver) {
                throw new InvalidArgumentException('Tài xế đã chọn không hợp lệ.');
            }

            if ($canManageTrips) {
                $routeId = admin_int($_POST['route_id'] ?? 0);
                $vehicleId = admin_int($_POST['vehicle_id'] ?? 0);
                $departureRaw = admin_post_string('departure_at', 20);
                $arrivalRaw = admin_post_string('arrival_at', 20);
                $price = filter_var(admin_post_string('price', 30), FILTER_VALIDATE_FLOAT);
                $status = admin_post_string('status', 30);
                $departure = DateTime::createFromFormat('Y-m-d\TH:i', $departureRaw);
                $arrival = $arrivalRaw === '' ? null : DateTime::createFromFormat('Y-m-d\TH:i', $arrivalRaw);
                if (
                    !$routeId || !$vehicleId
                    || !$departure || $departure->format('Y-m-d\TH:i') !== $departureRaw
                    || ($arrivalRaw !== '' && (!$arrival || $arrival->format('Y-m-d\TH:i') !== $arrivalRaw))
                    || ($arrival && $arrival <= $departure)
                    || $price === false || $price < 0
                    || !admin_valid_enum($status, $tripStatuses)
                ) {
                    throw new InvalidArgumentException('Thông tin chuyến xe chưa hợp lệ. Vui lòng kiểm tra tuyến, xe, thời gian, giá vé và trạng thái.');
                }
                $departureSql = $departure->format('Y-m-d H:i:s');
                $arrivalSql = $arrival ? $arrival->format('Y-m-d H:i:s') : null;
                if (in_array($status, ['mo_ban', 'het_cho'], true) && $departure <= new DateTime()) {
                    throw new InvalidArgumentException('Chuyến đang mở bán phải khởi hành trong tương lai.');
                }
                if (!admin_scalar("SELECT COUNT(*) FROM tuyen_duong WHERE ma_tuyen = ? AND trang_thai = 'hoat_dong'", 'i', [$routeId])) {
                    throw new InvalidArgumentException('Tuyến đã chọn không còn hoạt động.');
                }
                if (!admin_scalar("SELECT COUNT(*) FROM xe WHERE ma_xe = ? AND trang_thai = 'hoat_dong'", 'i', [$vehicleId])) {
                    throw new InvalidArgumentException('Xe đã chọn không còn hoạt động (đang bảo dưỡng hoặc ngừng).');
                }
            } else {
                // Chỉ có quyền phân công: không được đổi tuyến, xe, giờ, giá hay trạng thái.
                if (!$existing) {
                    throw new InvalidArgumentException('Bạn chỉ được phân công tài xế cho chuyến có sẵn.');
                }
                $routeId = (int) $existing['ma_tuyen'];
                $vehicleId = (int) $existing['ma_xe'];
                $departureSql = $existing['gio_khoi_hanh'];
                $arrivalSql = $existing['gio_den_du_kien'];
                $price = (float) $existing['gia_ve'];
                $status = $existing['trang_thai'];
            }

            // Tài xế: người chỉ có quyền chuyen_xe giữ nguyên tài xế hiện tại.
            $driverId = $canAssignDriver ? $postedDriver : ($existing['ma_tai_xe'] !== null ? (int) $existing['ma_tai_xe'] : null);

            if ($existing) {
                $hasTickets = trip_active_tickets($tripId) > 0;
                if ($hasTickets && (int) $existing['ma_xe'] !== $vehicleId) {
                    throw new InvalidArgumentException('Chuyến đã có vé: không thể đổi xe vì ghế gắn với xe hiện tại.');
                }
                if ($hasTickets && $status === 'da_huy') {
                    throw new InvalidArgumentException('Chuyến còn vé đang hiệu lực: hãy hủy/hoàn vé trong mục Đặt vé trước khi hủy chuyến.');
                }
            }
            if ($driverId !== null) {
                if (!admin_scalar("SELECT COUNT(*) FROM nguoi_dung WHERE ma_nguoi_dung = ? AND ma_vai_tro = 4 AND trang_thai = 'hoat_dong'", 'i', [$driverId])) {
                    throw new InvalidArgumentException('Tài xế đã chọn không tồn tại hoặc đã bị khóa.');
                }
            }

            if ($status !== 'da_huy') {
                $conflict = admin_find_schedule_conflict('ma_xe', $vehicleId, $departureSql, $arrivalSql, $tripId);
                if ($conflict) {
                    throw new InvalidArgumentException('Xe này đã có ' . trip_conflict_text($conflict) . ' trùng khung giờ.');
                }
                if ($driverId !== null) {
                    $conflict = admin_find_schedule_conflict('ma_tai_xe', $driverId, $departureSql, $arrivalSql, $tripId);
                    if ($conflict) {
                        throw new InvalidArgumentException('Tài xế này đã được phân công ' . trip_conflict_text($conflict) . ' trùng khung giờ.');
                    }
                    if (!$existing || (int) ($existing['ma_tai_xe'] ?? 0) !== $driverId) {
                        trip_check_driver_license($driverId, $departureSql);
                    }
                }
            }

            if ($existing) {
                admin_exec(
                    'UPDATE chuyen_xe SET ma_tuyen = ?, ma_xe = ?, ma_tai_xe = ?, gio_khoi_hanh = ?, gio_den_du_kien = ?, gia_ve = ?, trang_thai = ? WHERE ma_chuyen = ?',
                    'iiissdsi',
                    [$routeId, $vehicleId, $driverId, $departureSql, $arrivalSql, $price, $status, $tripId]
                );
                $changes = [];
                if ((float) $existing['gia_ve'] !== (float) $price) {
                    $changes[] = 'giá ' . admin_money($existing['gia_ve']) . ' → ' . admin_money($price);
                }
                if ((int) ($existing['ma_tai_xe'] ?? 0) !== (int) ($driverId ?? 0)) {
                    $changes[] = 'tài xế #' . ($existing['ma_tai_xe'] ?? 'trống') . ' → #' . ($driverId ?? 'trống');
                }
                if ($existing['trang_thai'] !== $status) {
                    $changes[] = 'trạng thái ' . $existing['trang_thai'] . ' → ' . $status;
                }
                if ((int) $existing['ma_xe'] !== $vehicleId) {
                    $changes[] = 'xe #' . $existing['ma_xe'] . ' → #' . $vehicleId;
                }
                if ($existing['gio_khoi_hanh'] !== $departureSql) {
                    $changes[] = 'giờ đi ' . $existing['gio_khoi_hanh'] . ' → ' . $departureSql;
                }
                $driverChanged = (int) ($existing['ma_tai_xe'] ?? 0) !== (int) ($driverId ?? 0);
                admin_log($driverChanged && !$canManageTrips ? 'trip.assign' : 'trip.update', 'chuyen_xe', $tripId, implode('; ', $changes) ?: 'Không đổi nội dung');
                admin_sync_trip_availability($tripId);
                admin_flash('success', 'Đã cập nhật chuyến xe.');
            } else {
                admin_exec(
                    'INSERT INTO chuyen_xe (ma_tuyen, ma_xe, ma_tai_xe, gio_khoi_hanh, gio_den_du_kien, gia_ve, trang_thai) VALUES (?, ?, ?, ?, ?, ?, ?)',
                    'iiissds',
                    [$routeId, $vehicleId, $driverId, $departureSql, $arrivalSql, $price, $status]
                );
                global $conn;
                admin_log('trip.create', 'chuyen_xe', (int) $conn->insert_id, 'Tuyến #' . $routeId . ', xe #' . $vehicleId . ', ' . $departureSql . ', giá ' . admin_money($price));
                admin_flash('success', 'Đã tạo chuyến xe mới.');
            }
            admin_redirect('trips.php');
        } elseif ($action === 'update_status') {
            admin_require_permission('chuyen_xe');
            $status = admin_post_string('status', 30);
            if (!$tripId || !admin_valid_enum($status, $tripStatuses)) {
                throw new InvalidArgumentException('Trạng thái chuyến xe không hợp lệ.');
            }
            $trip = admin_fetch_one('SELECT trang_thai, gio_khoi_hanh FROM chuyen_xe WHERE ma_chuyen = ?', 'i', [$tripId]);
            if (!$trip) {
                throw new InvalidArgumentException('Không tìm thấy chuyến xe.');
            }
            if ($status === 'da_huy' && trip_active_tickets($tripId) > 0) {
                throw new InvalidArgumentException('Chuyến còn vé đang hiệu lực: hãy hủy/hoàn vé trong mục Đặt vé trước khi hủy chuyến.');
            }
            if (in_array($status, ['mo_ban', 'het_cho'], true) && strtotime($trip['gio_khoi_hanh']) <= time()) {
                throw new InvalidArgumentException('Chuyến đã quá giờ khởi hành, không thể mở bán lại.');
            }
            admin_exec('UPDATE chuyen_xe SET trang_thai = ? WHERE ma_chuyen = ?', 'si', [$status, $tripId]);
            admin_sync_trip_availability($tripId);
            admin_log('trip.status', 'chuyen_xe', $tripId, $trip['trang_thai'] . ' → ' . $status);
            admin_flash('success', 'Đã cập nhật trạng thái chuyến xe.');
            admin_redirect('trips.php');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $editId = $tripId ?: $editId;
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin trip operation failed: ' . $exception->getMessage());
        $error = 'Không thể lưu chuyến xe. Hãy kiểm tra dữ liệu liên kết và thử lại.';
    }
}

$editTrip = $editId ? admin_fetch_one('SELECT * FROM chuyen_xe WHERE ma_chuyen = ?', 'i', [$editId]) : null;
// Giữ lại dữ liệu đã nhập khi lưu lỗi để người dùng không phải nhập lại.
$form = $editTrip ?? [];
if ($error !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = array_merge($form, [
        'ma_tuyen' => admin_int($_POST['route_id'] ?? 0), 'ma_xe' => admin_int($_POST['vehicle_id'] ?? 0),
        'ma_tai_xe' => admin_int($_POST['driver_id'] ?? 0), 'gio_khoi_hanh' => str_replace('T', ' ', (string) ($_POST['departure_at'] ?? '')),
        'gio_den_du_kien' => str_replace('T', ' ', (string) ($_POST['arrival_at'] ?? '')), 'gia_ve' => $_POST['price'] ?? '',
        'trang_thai' => $_POST['status'] ?? 'mo_ban',
    ]);
}

$routes = admin_fetch_all(
    "SELECT ma_tuyen, ten_tuyen, thoi_gian_phut, gia_ve_co_ban, gia_ve_giuong_nam
     FROM tuyen_duong WHERE trang_thai = 'hoat_dong' ORDER BY ten_tuyen"
);
$vehicles = admin_fetch_all(
    "SELECT x.ma_xe, x.bien_so, x.ten_xe, lx.ten_loai_xe FROM xe x INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
     WHERE x.trang_thai = 'hoat_dong' AND x.nhom_phan_bo = 'thuong' ORDER BY x.bien_so"
);
$drivers = admin_fetch_all("SELECT ma_nguoi_dung, ho_ten FROM nguoi_dung WHERE ma_vai_tro = 4 AND trang_thai = 'hoat_dong' ORDER BY ho_ten");
$allRoutes = admin_fetch_all('SELECT ma_tuyen, ten_tuyen FROM tuyen_duong ORDER BY ten_tuyen');

$filterError = '';
$isValidFilterDate = static function (string $date): bool {
    return preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) === 1
        && checkdate((int) substr($date, 5, 2), (int) substr($date, 8, 2), (int) substr($date, 0, 4));
};
$dateFromRaw = $_GET['date_from'] ?? '';
$dateToRaw = $_GET['date_to'] ?? '';
$dateFrom = is_string($dateFromRaw) ? trim($dateFromRaw) : '';
$dateTo = is_string($dateToRaw) ? trim($dateToRaw) : '';
if (!is_string($dateFromRaw) || !is_string($dateToRaw)) {
    $filterError = 'Bộ lọc ngày không hợp lệ.';
}
if (($dateFrom !== '' && !$isValidFilterDate($dateFrom)) || ($dateTo !== '' && !$isValidFilterDate($dateTo))) {
    $filterError = 'Ngày lọc không hợp lệ. Vui lòng chọn lại.';
    $dateFrom = $isValidFilterDate($dateFrom) ? $dateFrom : '';
    $dateTo = $isValidFilterDate($dateTo) ? $dateTo : '';
}
if ($dateFrom !== '' && $dateTo !== '' && $dateFrom > $dateTo) {
    $filterError = 'Ngày bắt đầu phải trước hoặc bằng ngày kết thúc.';
    $dateFrom = '';
    $dateTo = '';
}

$routeFilterRaw = $_GET['route_id'] ?? '';
if (!is_string($routeFilterRaw)) {
    $filterError = 'Tuyến lọc không hợp lệ.';
    $routeFilterRaw = '';
}
$routeFilterValue = $routeFilterRaw === ''
    ? null
    : filter_var($routeFilterRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$routeFilterId = $routeFilterValue === false ? null : $routeFilterValue;
if ($routeFilterRaw !== '' && $routeFilterValue === false) {
    $filterError = 'Tuyến lọc không hợp lệ.';
}

$statusFilterValue = $_GET['status'] ?? '';
$statusFilterRaw = is_string($statusFilterValue) ? trim($statusFilterValue) : '';
if (!is_string($statusFilterValue)) {
    $filterError = 'Trạng thái lọc không hợp lệ.';
}
$statusFilter = in_array($statusFilterRaw, $tripStatuses, true) ? $statusFilterRaw : '';
if ($statusFilterRaw !== '' && $statusFilter === '') {
    $filterError = 'Trạng thái lọc không hợp lệ.';
}
$searchValue = $_GET['search'] ?? '';
$searchFilter = is_string($searchValue) ? trim($searchValue) : '';
if (!is_string($searchValue)) {
    $filterError = 'Từ khóa tìm kiếm không hợp lệ.';
}
$searchFilter = mb_substr($searchFilter, 0, 100, 'UTF-8');

$tripConditions = [];
$tripFilterTypes = '';
$tripFilterParams = [];
if ($dateFrom !== '') {
    $tripConditions[] = 'cx.gio_khoi_hanh >= ?';
    $tripFilterTypes .= 's';
    $tripFilterParams[] = $dateFrom . ' 00:00:00';
}
if ($dateTo !== '') {
    $tripConditions[] = 'cx.gio_khoi_hanh <= ?';
    $tripFilterTypes .= 's';
    $tripFilterParams[] = $dateTo . ' 23:59:59';
}
if ($routeFilterId !== null) {
    $tripConditions[] = 'cx.ma_tuyen = ?';
    $tripFilterTypes .= 'i';
    $tripFilterParams[] = (int) $routeFilterId;
}
if ($statusFilter !== '') {
    $tripConditions[] = 'cx.trang_thai = ?';
    $tripFilterTypes .= 's';
    $tripFilterParams[] = $statusFilter;
}
if ($searchFilter !== '') {
    $tripConditions[] = "(td.ten_tuyen LIKE ? OR x.bien_so LIKE ? OR COALESCE(x.ten_xe, '') LIKE ?
        OR COALESCE(nd.ho_ten, '') LIKE ? OR CAST(cx.ma_chuyen AS CHAR) = ?)";
    $searchPattern = '%' . $searchFilter . '%';
    $tripFilterTypes .= 'sssss';
    array_push($tripFilterParams, $searchPattern, $searchPattern, $searchPattern, $searchPattern, $searchFilter);
}
$tripWhereSql = $tripConditions ? 'WHERE ' . implode(' AND ', $tripConditions) : '';
$hasTripAudit = admin_table_exists('nhat_ky_hoat_dong');
$tripActivityJoin = $hasTripAudit
    ? "LEFT JOIN (
        SELECT ma_doi_tuong, MAX(thoi_gian) AS last_updated
        FROM nhat_ky_hoat_dong
        WHERE doi_tuong = 'chuyen_xe'
          AND hanh_dong IN ('trip.create', 'trip.update', 'trip.assign', 'trip.status')
        GROUP BY ma_doi_tuong
       ) trip_activity ON trip_activity.ma_doi_tuong = CAST(cx.ma_chuyen AS CHAR CHARACTER SET utf8mb4) COLLATE utf8mb4_unicode_ci"
    : '';
$tripActivitySelect = $hasTripAudit
    ? 'trip_activity.last_updated AS last_updated,
       (trip_activity.last_updated >= DATE_SUB(NOW(), INTERVAL 7 DAY)) AS updated_recently'
    : 'NULL AS last_updated, 0 AS updated_recently';
$tripActivityOrder = $hasTripAudit
    ? 'updated_recently DESC, trip_activity.last_updated DESC, cx.gio_khoi_hanh DESC'
    : 'cx.gio_khoi_hanh DESC';
$trips = admin_fetch_all(
    "SELECT cx.*, td.ten_tuyen, x.bien_so, x.ten_xe, lx.so_ghe AS suc_chua, nd.ho_ten AS tai_xe,
        $tripActivitySelect,
        (SELECT COUNT(*) FROM chi_tiet_ve ct WHERE ct.ma_chuyen = cx.ma_chuyen AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')) AS so_ve
     FROM chuyen_xe cx
     INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
     INNER JOIN xe x ON x.ma_xe = cx.ma_xe
     INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
     LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = cx.ma_tai_xe
     $tripActivityJoin
     $tripWhereSql
     ORDER BY $tripActivityOrder
     LIMIT 100",
    $tripFilterTypes,
    $tripFilterParams
);
$recentTrips = [];
$otherTrips = [];
foreach ($trips as $trip) {
    if ((int) ($trip['updated_recently'] ?? 0) === 1) {
        $recentTrips[] = $trip;
    } else {
        $otherTrips[] = $trip;
    }
}

$activePage = 'trips';
$pageTitle = 'Quản lý chuyến xe';
require __DIR__ . '/../../../includes/header.php';
$lockForCapabilities = $editTrip && !$canManageTrips;
?>
<div class="page-intro">
    <div><h2>Lịch chạy và điều phối</h2><p class="muted">Hệ thống chặn trùng lịch xe và tài xế. Chuyến đã có vé không bị xóa, chỉ hủy sau khi xử lý hết vé.</p></div>
    <?php if ($editTrip): ?><a class="button button-light" href="trips.php">Hủy chỉnh sửa</a><?php endif; ?>
</div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<?php if ($canManageTrips || $editTrip): ?>
<section class="card">
    <div class="card-head"><h2><?= $editTrip ? 'Cập nhật chuyến #' . (int) $editTrip['ma_chuyen'] : 'Tạo chuyến xe' ?></h2></div>
    <?php if (!$routes || !$vehicles): ?>
        <div class="notice notice-error">Cần có ít nhất một tuyến đang hoạt động và một xe đang hoạt động trước khi tạo chuyến.</div>
    <?php else: ?>
        <form method="post" action="trips.php<?= $editTrip ? '?edit=' . (int) $editTrip['ma_chuyen'] : '' ?>" class="stack-form">
            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
            <input type="hidden" name="action" value="save_trip">
            <input type="hidden" name="trip_id" value="<?= (int) ($editTrip['ma_chuyen'] ?? 0) ?>">
            <div class="grid-3">
                <label>Tuyến
                    <select id="trip-route" name="route_id" required <?= $lockForCapabilities ? 'disabled' : '' ?>>
                        <option value="">Chọn tuyến</option>
                        <?php foreach ($routes as $route): ?>
                            <option value="<?= (int) $route['ma_tuyen'] ?>"
                                    data-duration="<?= (int) ($route['thoi_gian_phut'] ?? 0) ?>"
                                    data-seat-fare="<?= admin_e((string) $route['gia_ve_co_ban']) ?>"
                                    data-bed-fare="<?= admin_e($route['gia_ve_giuong_nam'] === null ? '' : (string) $route['gia_ve_giuong_nam']) ?>"
                                <?= (int) ($form['ma_tuyen'] ?? 0) === (int) $route['ma_tuyen'] ? 'selected' : '' ?>><?= admin_e($route['ten_tuyen']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Xe
                    <select id="trip-vehicle" name="vehicle_id" required <?= $lockForCapabilities ? 'disabled' : '' ?>>
                        <option value="">Chọn xe</option>
                        <?php foreach ($vehicles as $vehicle): ?>
                            <?php
                            $vehicleTypeName = mb_strtolower((string) $vehicle['ten_loai_xe'], 'UTF-8');
                            $fareClass = str_contains($vehicleTypeName, 'giường') || str_contains($vehicleTypeName, 'phòng')
                                ? 'bed'
                                : 'seat';
                            ?>
                            <option value="<?= (int) $vehicle['ma_xe'] ?>" data-fare-class="<?= $fareClass ?>" <?= (int) ($form['ma_xe'] ?? 0) === (int) $vehicle['ma_xe'] ? 'selected' : '' ?>><?= admin_e($vehicle['bien_so'] . ' · ' . ($vehicle['ten_xe'] ?? '') . ' · ' . $vehicle['ten_loai_xe']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Tài xế <?= $canAssignDriver ? '' : '<span class="muted small">(cần quyền phân công)</span>' ?>
                    <select name="driver_id" <?= $canAssignDriver ? '' : 'disabled' ?>>
                        <option value="">Chưa phân công</option>
                        <?php foreach ($drivers as $driver): ?>
                            <option value="<?= (int) $driver['ma_nguoi_dung'] ?>" <?= (int) ($form['ma_tai_xe'] ?? 0) === (int) $driver['ma_nguoi_dung'] ? 'selected' : '' ?>><?= admin_e($driver['ho_ten']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Giờ khởi hành
                    <input id="trip-departure" type="datetime-local" name="departure_at" required <?= $lockForCapabilities ? 'disabled' : '' ?> value="<?= admin_e(!empty($form['gio_khoi_hanh']) ? date('Y-m-d\TH:i', strtotime($form['gio_khoi_hanh'])) : '') ?>">
                </label>
                <label>Giờ đến dự kiến
                    <input id="trip-arrival" type="datetime-local" name="arrival_at" <?= $lockForCapabilities ? 'disabled' : '' ?> value="<?= admin_e(!empty($form['gio_den_du_kien']) ? date('Y-m-d\TH:i', strtotime($form['gio_den_du_kien'])) : '') ?>">
                    <small>Tự tính theo thời gian dự kiến của tuyến; có thể điều chỉnh.</small>
                </label>
                <label>Giá vé (VNĐ)
                    <input id="trip-price" type="number" name="price" min="0" step="1000" required <?= $lockForCapabilities ? 'disabled' : '' ?> value="<?= admin_e($form['gia_ve'] ?? '') ?>">
                    <small>Tự lấy giá tuyến theo loại xe; có thể điều chỉnh.</small>
                </label>
                <label>Trạng thái
                    <select name="status" <?= $lockForCapabilities ? 'disabled' : '' ?>>
                        <?php foreach ($tripStatuses as $option): ?>
                            <option value="<?= admin_e($option) ?>" <?= ($form['trang_thai'] ?? 'mo_ban') === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>
            <div class="form-actions"><button class="button button-primary" type="submit"><?= $editTrip ? 'Lưu chuyến xe' : 'Tạo chuyến xe' ?></button></div>
        </form>
    <?php endif; ?>
</section>
<?php endif; ?>

<section class="card">
    <div class="card-head"><h2>Lọc chuyến xe</h2><span class="muted small">Hiển thị tối đa 100 chuyến phù hợp</span></div>
    <form class="filter-form trip-filter-form" method="get" action="trips.php">
        <label class="field">Từ ngày
            <input type="date" name="date_from" value="<?= admin_e($dateFrom) ?>">
        </label>
        <label class="field">Đến ngày
            <input type="date" name="date_to" value="<?= admin_e($dateTo) ?>">
        </label>
        <label class="field">Tuyến
            <select name="route_id">
                <option value="">Tất cả tuyến</option>
                <?php foreach ($allRoutes as $route): ?>
                    <option value="<?= (int) $route['ma_tuyen'] ?>" <?= (int) $routeFilterId === (int) $route['ma_tuyen'] ? 'selected' : '' ?>><?= admin_e($route['ten_tuyen']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field">Trạng thái
            <select name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($tripStatuses as $option): ?>
                    <option value="<?= admin_e($option) ?>" <?= $statusFilter === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="field grow">Tìm tuyến, biển số, tài xế hoặc mã chuyến
            <input type="search" name="search" maxlength="100" value="<?= admin_e($searchFilter) ?>" placeholder="Nhập từ khóa">
        </label>
        <button class="button button-primary" type="submit">Lọc chuyến</button>
        <a class="button button-light" href="trips.php">Xóa bộ lọc</a>
    </form>
</section>

<?php if ($filterError !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($filterError) ?></div><?php endif; ?>
<?php if (!$hasTripAudit): ?><div class="notice notice-error" role="alert">Chưa có nhật ký cập nhật chuyến; hãy chạy migration 009 để bật nhóm “Vừa cập nhật”.</div><?php endif; ?>

<?php
$tripGroups = [
    [
        'title' => 'Vừa cập nhật trong 7 ngày gần nhất',
        'description' => 'Chuyến mới tạo, vừa sửa, đổi trạng thái hoặc phân công tài xế.',
        'trips' => $recentTrips,
        'open' => true,
    ],
    [
        'title' => 'Các chuyến khác',
        'description' => 'Các chuyến không có thay đổi trong 7 ngày gần nhất.',
        'trips' => $otherTrips,
        'open' => false,
    ],
];
?>
<?php foreach ($tripGroups as $group): ?>
<details class="card trip-group" <?= $group['open'] ? 'open' : '' ?>>
    <summary class="trip-group-summary">
        <span class="trip-group-heading">
            <strong><?= admin_e($group['title']) ?></strong>
            <small><?= admin_e($group['description']) ?></small>
        </span>
        <span class="trip-group-count"><?= count($group['trips']) ?> chuyến</span>
    </summary>
    <div class="table-wrap"><table>
        <thead><tr><th>Thời gian</th><th>Tuyến</th><th>Xe / tài xế</th><th>Giá vé</th><th>Ghế đã đặt / sức chứa</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$group['trips']): ?><tr><td colspan="7" class="empty-state">Không có chuyến nào trong nhóm này với bộ lọc hiện tại.</td></tr><?php endif; ?>
        <?php foreach ($group['trips'] as $trip): ?>
            <tr>
                <td>
                    <strong><?= admin_e(date('d/m/Y H:i', strtotime($trip['gio_khoi_hanh']))) ?></strong>
                    <br><span class="muted small">Đến: <?= admin_e($trip['gio_den_du_kien'] ? date('d/m/Y H:i', strtotime($trip['gio_den_du_kien'])) : 'Chưa đặt') ?></span>
                    <?php if ($trip['last_updated']): ?><br><span class="muted small">Cập nhật: <?= admin_e(date('d/m/Y H:i', strtotime($trip['last_updated']))) ?></span><?php endif; ?>
                </td>
                <td><?= admin_e($trip['ten_tuyen']) ?></td>
                <td><strong><?= admin_e($trip['bien_so']) ?></strong><br><?= admin_e($trip['ten_xe'] ?: 'Chưa đặt tên') ?><br><span class="muted small">Tài xế: <?= admin_e($trip['tai_xe'] ?: 'Chưa phân công') ?></span></td>
                <td><?= admin_e(admin_money($trip['gia_ve'])) ?></td>
                <td><?= (int) $trip['so_ve'] ?> / <?= (int) $trip['suc_chua'] ?><br><span class="muted small">Còn <?= max(0, (int) $trip['suc_chua'] - (int) $trip['so_ve']) ?> chỗ</span></td>
                <td><span class="<?= admin_e(admin_status_class($trip['trang_thai'])) ?>"><?= admin_e(admin_status_label($trip['trang_thai'])) ?></span></td>
                <td>
                    <a class="button button-light button-small" href="trips.php?edit=<?= (int) $trip['ma_chuyen'] ?>#top"><?= $canManageTrips ? 'Sửa' : 'Phân công' ?></a>
                    <?php if ($canManageTrips): ?>
                    <form class="inline-form" method="post" action="trips.php" style="margin-top:6px">
                        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                        <input type="hidden" name="action" value="update_status">
                        <input type="hidden" name="trip_id" value="<?= (int) $trip['ma_chuyen'] ?>">
                        <select name="status" aria-label="Trạng thái chuyến #<?= (int) $trip['ma_chuyen'] ?>">
                            <?php foreach ($tripStatuses as $option): ?>
                                <option value="<?= admin_e($option) ?>" <?= $trip['trang_thai'] === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <button class="button button-primary button-small" type="submit">Lưu</button>
                    </form>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</details>
<?php endforeach; ?>
<?php if ($canManageTrips): ?>
<script>
    (function () {
        var route = document.getElementById('trip-route');
        var vehicle = document.getElementById('trip-vehicle');
        var departure = document.getElementById('trip-departure');
        var arrival = document.getElementById('trip-arrival');
        var price = document.getElementById('trip-price');
        if (!route || !vehicle || !departure || !arrival || !price) return;

        var arrivalAuto = true;
        var priceAuto = true;

        function selectedOption(select) {
            return select.options[select.selectedIndex];
        }

        function updateArrival() {
            if (!arrivalAuto || !departure.value) return;
            var duration = parseInt(selectedOption(route).getAttribute('data-duration') || '0', 10);
            if (duration <= 0) return;
            var departureDate = new Date(departure.value);
            if (Number.isNaN(departureDate.getTime())) return;
            departureDate.setMinutes(departureDate.getMinutes() + duration);
            var pad = function (value) { return String(value).padStart(2, '0'); };
            arrival.value = departureDate.getFullYear() + '-'
                + pad(departureDate.getMonth() + 1) + '-'
                + pad(departureDate.getDate()) + 'T'
                + pad(departureDate.getHours()) + ':'
                + pad(departureDate.getMinutes());
        }

        function updatePrice() {
            if (!priceAuto) return;
            var routeOption = selectedOption(route);
            var vehicleOption = selectedOption(vehicle);
            var fareAttribute = vehicleOption.getAttribute('data-fare-class') === 'bed'
                ? 'data-bed-fare'
                : 'data-seat-fare';
            price.value = routeOption.getAttribute(fareAttribute) || '';
        }

        route.addEventListener('change', function () {
            updateArrival();
            updatePrice();
        });
        vehicle.addEventListener('change', updatePrice);
        departure.addEventListener('change', updateArrival);
        arrival.addEventListener('input', function () { arrivalAuto = false; });
        price.addEventListener('input', function () { priceAuto = false; });

        if (!arrival.value) updateArrival();
        if (!price.value) updatePrice();
    }());
</script>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
