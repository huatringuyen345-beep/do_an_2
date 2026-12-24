<?php
/*
 * Bán vé tại quầy: chọn chuyến → chọn ghế trên sơ đồ → nhập hành khách → ghi nhận thanh toán.
 *
 * Quy tắc nghiệp vụ:
 *  - QT01: một ghế không bán hai lần trên cùng chuyến. Ngoài việc ẩn ghế đã bán ở giao diện,
 *    server khóa dòng chuyến (FOR UPDATE), kiểm tra lại và dựa vào ràng buộc duy nhất
 *    uk_chuyen_ghe_dang_dat của chi_tiet_ve; hai nhân viên bấm cùng lúc thì một người nhận lỗi.
 *  - QT02: chỉ bán chuyến đang mở bán và chưa khởi hành.
 *  - QT09: chỉ ghi nhận "đã thu tiền" khi có mã giao dịch với phương thức không phải tiền mặt.
 *  - Đơn, vé chi tiết và thanh toán được ghi trong một transaction.
 */

require_once __DIR__ . '/../../_bootstrap.php';
require_once __DIR__ . '/../../../../Website_Customer/backend/helpers/booking.php';
admin_require_staff();
admin_require_permission('dat_ve');

const COUNTER_MAX_SEATS = 10;

/** Lấy các chuyến đủ điều kiện bán, có thể giới hạn theo lịch khách thường. */
function counter_saleable_trip_ids(?string $dateFilter = null, ?int $tripId = null, bool $regularCustomerOnly = false): array
{
    $conditions = [
        "cx.trang_thai = 'mo_ban'",
        'cx.gio_khoi_hanh > NOW()',
        "td.trang_thai = 'hoat_dong'",
    ];
    if ($regularCustomerOnly) {
        $conditions[] = "(td.nhom_tuyen IS NULL OR td.nhom_tuyen <> 'Du lịch')";
        $conditions[] = "x.nhom_phan_bo = 'thuong'";
        $conditions[] = "td.slug IS NOT NULL AND td.slug <> ''";
        $conditions[] = "(LOWER(lx.ten_loai_xe) LIKE '%ghế%' OR LOWER(lx.ten_loai_xe) LIKE '%limousine%'
            OR LOWER(lx.ten_loai_xe) LIKE '%giường%' OR LOWER(lx.ten_loai_xe) LIKE '%phòng%')";
    }
    $types = '';
    $params = [];
    if ($dateFilter !== null) {
        $conditions[] = 'DATE(cx.gio_khoi_hanh) = ?';
        $types .= 's';
        $params[] = $dateFilter;
    }
    if ($tripId !== null) {
        $conditions[] = 'cx.ma_chuyen = ?';
        $types .= 'i';
        $params[] = $tripId;
    }

    $rows = admin_fetch_all(
        "SELECT cx.ma_chuyen
         FROM chuyen_xe cx
         INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
         INNER JOIN xe x ON x.ma_xe = cx.ma_xe
         INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
         LEFT JOIN chi_tiet_ve ct
            ON ct.ma_chuyen = cx.ma_chuyen
           AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')
         WHERE " . implode(' AND ', $conditions)
            . booking_saleable_vehicle_condition() . "
         GROUP BY cx.ma_chuyen, lx.so_ghe
         HAVING COUNT(ct.ma_chi_tiet_ve) < lx.so_ghe",
        $types,
        $params
    );

    return array_fill_keys(array_map(static function (array $row): int {
        return (int) $row['ma_chuyen'];
    }, $rows), true);
}

$error = '';
$tripId = admin_int($_GET['trip'] ?? ($_POST['trip_id'] ?? 0));
$methods = admin_payment_methods();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    try {
        if (!$tripId) {
            throw new InvalidArgumentException('Chưa chọn chuyến xe.');
        }
        $seatIds = [];
        foreach ((array) ($_POST['seats'] ?? []) as $seat) {
            $id = admin_int($seat);
            if ($id) {
                $seatIds[$id] = $id;
            }
        }
        $seatIds = array_values($seatIds);
        if (!$seatIds) {
            throw new InvalidArgumentException('Hãy chọn ít nhất một ghế.');
        }
        if (count($seatIds) > COUNTER_MAX_SEATS) {
            throw new InvalidArgumentException('Mỗi đơn tối đa ' . COUNTER_MAX_SEATS . ' ghế.');
        }
        $name = admin_post_string('ten_khach_hang', 100);
        $phone = preg_replace('/[\s.\-]/', '', admin_post_string('sdt_khach_hang', 20)) ?? '';
        $email = mb_strtolower(admin_post_string('email_khach_hang', 150), 'UTF-8');
        $note = admin_post_string('ghi_chu', 500);
        if (mb_strlen($name, 'UTF-8') < 2) {
            throw new InvalidArgumentException('Họ tên hành khách phải có ít nhất 2 ký tự.');
        }
        if (!admin_valid_phone($phone)) {
            throw new InvalidArgumentException('Số điện thoại hành khách không hợp lệ (9-11 chữ số).');
        }
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Email hành khách không hợp lệ.');
        }
        $pickupId = admin_int($_POST['diem_don_id'] ?? 0);
        $dropId = admin_int($_POST['diem_tra_id'] ?? 0);
        foreach ([$pickupId, $dropId] as $stopId) {
            if ($stopId && !admin_fetch_one('SELECT ma_diem_dung FROM diem_dung WHERE ma_diem_dung = ?', 'i', [$stopId])) {
                throw new InvalidArgumentException('Điểm đón/trả không hợp lệ.');
            }
        }
        $methodKey = admin_post_string('phuong_thuc', 20);
        if (!isset($methods[$methodKey])) {
            throw new InvalidArgumentException('Hãy chọn phương thức thanh toán.');
        }
        $paid = ($_POST['da_thu'] ?? '') === '1';
        $reference = admin_post_string('ma_giao_dich', 100);
        if ($paid && $methods[$methodKey]['needs_reference'] && $reference === '') {
            throw new InvalidArgumentException('Thanh toán không dùng tiền mặt cần nhập mã giao dịch trước khi xác nhận đã thu tiền.');
        }

        $conn->begin_transaction();
        $trip = admin_fetch_one(
            'SELECT ma_chuyen, ma_xe, gia_ve, trang_thai, gio_khoi_hanh FROM chuyen_xe WHERE ma_chuyen = ? FOR UPDATE',
            'i',
            [$tripId]
        );
        $saleableTripIds = counter_saleable_trip_ids(null, $tripId);
        if (!$trip || !isset($saleableTripIds[$tripId])) {
            throw new InvalidArgumentException('Chuyến này không còn đủ điều kiện bán (đã khởi hành, hết chỗ, bị ẩn trên lịch khách hoặc xe trùng lịch).');
        }
        $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
        $validSeats = (int) admin_scalar(
            "SELECT COUNT(*) FROM ghe_xe WHERE ma_xe = ? AND ma_ghe IN ($placeholders)",
            'i' . str_repeat('i', count($seatIds)),
            array_merge([(int) $trip['ma_xe']], $seatIds)
        );
        if ($validSeats !== count($seatIds)) {
            throw new InvalidArgumentException('Có ghế không thuộc xe của chuyến này.');
        }

        $price = (float) $trip['gia_ve'];
        $total = $price * count($seatIds);
        $createdBy = (string) $_SESSION['account']['name'];
        $bookingNote = trim('Bán tại quầy bởi ' . $createdBy . ($note !== '' ? ' · ' . $note : ''));
        $status = $paid ? 'da_thanh_toan' : 'da_xac_nhan';

        $code = '';
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = admin_new_booking_code('QV');
            if (!admin_fetch_one('SELECT ma_dat_ve_id FROM dat_ve WHERE ma_dat_ve = ?', 's', [$code])) {
                break;
            }
        }
        admin_exec(
            "INSERT INTO dat_ve (ma_dat_ve, ten_khach_hang, sdt_khach_hang, email_khach_hang, tong_tien, tien_giam, thanh_tien, trang_thai, ghi_chu)
             VALUES (?, ?, ?, NULLIF(?, ''), ?, 0, ?, ?, ?)",
            'ssssddss',
            [$code, $name, $phone, $email, $total, $total, $status, $bookingNote]
        );
        $bookingId = (int) $conn->insert_id;

        foreach ($seatIds as $seatId) {
            admin_exec(
                "INSERT INTO chi_tiet_ve (ma_dat_ve_id, ma_chuyen, ma_ghe, diem_don_id, diem_tra_id, gia_ve, trang_thai)
                 VALUES (?, ?, ?, NULLIF(?, 0), NULLIF(?, 0), ?, 'da_xac_nhan')",
                'iiiiid',
                [$bookingId, $tripId, $seatId, $pickupId, $dropId, $price]
            );
        }

        $paymentStatus = $paid ? 'thanh_cong' : 'cho_thanh_toan';
        $paymentValue = admin_payment_method_value($methodKey);
        $paymentNote = 'Ghi nhận tại quầy bởi ' . $createdBy;
        admin_exec(
            "INSERT INTO thanh_toan (ma_dat_ve_id, ma_giao_dich, phuong_thuc, so_tien, trang_thai, ghi_chu) VALUES (?, NULLIF(?, ''), ?, ?, ?, ?)",
            'issdss',
            [$bookingId, $reference, $paymentValue, $total, $paymentStatus, $paymentNote]
        );
        admin_payment_history($bookingId, $reference !== '' ? $reference : null, $paymentValue, null, $paymentStatus, $total, $paymentNote);
        admin_sync_trip_availability($tripId);
        $conn->commit();

        admin_log('booking.counter', 'dat_ve', $code, count($seatIds) . ' ghế, ' . admin_money($total) . ', ' . ($paid ? 'đã thu' : 'chờ thu'));
        admin_flash('success', 'Đã bán vé ' . $code . ' (' . count($seatIds) . ' ghế, ' . admin_money($total) . ').');
        admin_redirect('ticket.php?id=' . $bookingId);
    } catch (InvalidArgumentException $exception) {
        $conn->rollback();
        $error = $exception->getMessage();
    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        error_log('Admin counter sale failed: ' . $exception->getMessage());
        $error = (int) $exception->getCode() === 1062
            ? 'Có ghế vừa được người khác đặt trên chuyến này. Vui lòng chọn lại ghế.'
            : 'Không thể tạo đơn bán vé. Vui lòng thử lại.';
    }
}

$trip = null;
$tripIsCounterSaleable = false;
$tripIsCustomerVisible = false;
$seats = [];
$stops = [];
if ($tripId) {
    $trip = admin_fetch_one(
        "SELECT cx.ma_chuyen, cx.ma_xe, cx.gio_khoi_hanh, cx.gio_den_du_kien, cx.gia_ve, cx.trang_thai, td.ten_tuyen, td.ma_diem_di, td.ma_diem_den,
                x.bien_so, lx.ten_loai_xe
         FROM chuyen_xe cx
         INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
         INNER JOIN xe x ON x.ma_xe = cx.ma_xe
         INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
         WHERE cx.ma_chuyen = ?",
        'i',
        [$tripId]
    );
    if ($trip) {
        $counterSaleableTripIds = counter_saleable_trip_ids(null, $tripId);
        $customerVisibleTripIds = counter_saleable_trip_ids(null, $tripId, true);
        $tripIsCounterSaleable = isset($counterSaleableTripIds[$tripId]);
        $tripIsCustomerVisible = isset($customerVisibleTripIds[$tripId]);
        $seats = admin_fetch_all(
            "SELECT gx.ma_ghe, gx.so_ghe, gx.tang,
                    (SELECT ct.trang_thai FROM chi_tiet_ve ct
                     WHERE ct.ma_chuyen = ? AND ct.ma_ghe = gx.ma_ghe AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan') LIMIT 1) AS trang_thai_ve
             FROM ghe_xe gx WHERE gx.ma_xe = ? ORDER BY gx.tang, gx.so_ghe",
            'ii',
            [$tripId, (int) $trip['ma_xe']]
        );
        $stops = admin_fetch_all('SELECT ma_diem_dung, ten_diem_dung, tinh_thanh FROM diem_dung ORDER BY tinh_thanh, ten_diem_dung');
    }
}

$trips = [];
if (!$trip) {
    $dateFilter = admin_date_or_null($_GET['date'] ?? '');
    $trips = admin_fetch_all(
        "SELECT cx.ma_chuyen, cx.gio_khoi_hanh, cx.gia_ve, td.ten_tuyen, x.bien_so, lx.so_ghe AS suc_chua,
                (SELECT COUNT(*) FROM chi_tiet_ve ct WHERE ct.ma_chuyen = cx.ma_chuyen AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')) AS da_dat
         FROM chuyen_xe cx
         INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
         INNER JOIN xe x ON x.ma_xe = cx.ma_xe
         INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
         WHERE cx.trang_thai = 'mo_ban' AND cx.gio_khoi_hanh > NOW() AND (? IS NULL OR DATE(cx.gio_khoi_hanh) = ?)
         ORDER BY cx.gio_khoi_hanh ASC LIMIT 60",
        'ss',
        [$dateFilter, $dateFilter]
    );
    $counterSaleableTripIds = counter_saleable_trip_ids($dateFilter);
    $customerVisibleTripIds = counter_saleable_trip_ids($dateFilter, null, true);
}

$old = $_SERVER['REQUEST_METHOD'] === 'POST' && $error !== '' ? $_POST : [];
$oldSeats = array_map('intval', (array) ($old['seats'] ?? []));
$activePage = 'counter';
$pageTitle = 'Bán vé tại quầy';
require __DIR__ . '/../../../includes/header.php';
?>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<?php if ($tripId && !$trip): ?>
    <div class="notice notice-error" role="alert">Không tìm thấy chuyến xe. <a href="counter.php">Chọn lại chuyến</a></div>
<?php elseif ($trip): ?>
<div class="page-intro"><div><h2><?= admin_e($trip['ten_tuyen']) ?></h2><p class="muted"><?= admin_e(date('d/m/Y H:i', strtotime($trip['gio_khoi_hanh']))) ?> · <?= admin_e($trip['bien_so']) ?> · <?= admin_e($trip['ten_loai_xe']) ?> · <?= admin_e(admin_money($trip['gia_ve'])) ?>/ghế</p><span class="<?= $tripIsCustomerVisible ? 'status status-success' : ($tripIsCounterSaleable ? 'status status-warn' : 'status status-danger') ?>"><?= $tripIsCustomerVisible ? 'Đang hiển thị trên lịch khách' : ($tripIsCounterSaleable ? 'Chỉ bán tại quầy' : 'Không thể bán · trùng lịch/hết chỗ') ?></span></div><a class="button button-light" href="counter.php">Đổi chuyến</a></div>

<?php if (!$tripIsCounterSaleable): ?>
    <div class="notice notice-error" role="alert">Chuyến này không còn đủ điều kiện bán (đã khởi hành, hết chỗ, bị ẩn hoặc xe trùng lịch), nên không thể bán thêm vé.</div>
<?php elseif (!$seats): ?>
    <div class="notice notice-error" role="alert">Xe của chuyến này chưa khai báo sơ đồ ghế. Hãy thêm ghế trong mục Tuyến &amp; đội xe trước khi bán vé.</div>
<?php else: ?>
<form method="post" action="counter.php?trip=<?= (int) $trip['ma_chuyen'] ?>" class="stack-form" id="counter-form" data-price="<?= admin_e((string) (float) $trip['gia_ve']) ?>">
    <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
    <input type="hidden" name="trip_id" value="<?= (int) $trip['ma_chuyen'] ?>">
    <section class="card">
        <div class="card-head"><h2>1. Chọn ghế</h2><span class="muted small">Tối đa <?= COUNTER_MAX_SEATS ?> ghế/đơn</span></div>
        <?php $floor = null; ?>
        <?php foreach ($seats as $seat): ?>
            <?php if ($floor !== (int) $seat['tang']): $floor = (int) $seat['tang']; ?>
                <?= $floor === (int) $seats[0]['tang'] ? '' : '</div>' ?>
                <p class="seat-floor">Tầng <?= $floor ?></p><div class="seat-grid">
            <?php endif; ?>
            <?php if ($seat['trang_thai_ve'] === null): ?>
                <label class="seat"><input type="checkbox" name="seats[]" value="<?= (int) $seat['ma_ghe'] ?>" <?= in_array((int) $seat['ma_ghe'], $oldSeats, true) ? 'checked' : '' ?>><?= admin_e($seat['so_ghe']) ?></label>
            <?php else: ?>
                <span class="seat <?= $seat['trang_thai_ve'] === 'giu_cho' ? 'seat-hold' : 'seat-taken' ?>" title="<?= $seat['trang_thai_ve'] === 'giu_cho' ? 'Đang giữ chỗ' : 'Đã bán' ?>"><?= admin_e($seat['so_ghe']) ?></span>
            <?php endif; ?>
        <?php endforeach; ?>
        </div>
        <p class="legend"><span><i></i>Còn trống</span><span><i class="l-pick"></i>Đang chọn</span><span><i class="l-hold"></i>Đang giữ chỗ</span><span><i class="l-taken"></i>Đã bán</span></p>
    </section>

    <section class="card">
        <div class="card-head"><h2>2. Thông tin hành khách</h2></div>
        <div class="grid-3">
            <label>Họ tên<input name="ten_khach_hang" maxlength="100" required value="<?= admin_e($old['ten_khach_hang'] ?? '') ?>"></label>
            <label>Số điện thoại<input name="sdt_khach_hang" maxlength="20" required inputmode="tel" value="<?= admin_e($old['sdt_khach_hang'] ?? '') ?>"></label>
            <label>Email (không bắt buộc)<input type="email" name="email_khach_hang" maxlength="150" value="<?= admin_e($old['email_khach_hang'] ?? '') ?>"></label>
            <label>Điểm đón
                <select name="diem_don_id"><?php foreach ($stops as $stop): $sel = (int) ($old['diem_don_id'] ?? $trip['ma_diem_di']) === (int) $stop['ma_diem_dung']; ?><option value="<?= (int) $stop['ma_diem_dung'] ?>" <?= $sel ? 'selected' : '' ?>><?= admin_e($stop['ten_diem_dung'] . ' · ' . $stop['tinh_thanh']) ?></option><?php endforeach; ?></select>
            </label>
            <label>Điểm trả
                <select name="diem_tra_id"><?php foreach ($stops as $stop): $sel = (int) ($old['diem_tra_id'] ?? $trip['ma_diem_den']) === (int) $stop['ma_diem_dung']; ?><option value="<?= (int) $stop['ma_diem_dung'] ?>" <?= $sel ? 'selected' : '' ?>><?= admin_e($stop['ten_diem_dung'] . ' · ' . $stop['tinh_thanh']) ?></option><?php endforeach; ?></select>
            </label>
            <label>Ghi chú<input name="ghi_chu" maxlength="500" value="<?= admin_e($old['ghi_chu'] ?? '') ?>"></label>
        </div>
    </section>

    <section class="card">
        <div class="card-head"><h2>3. Thanh toán</h2><strong id="total-text">0 đ</strong></div>
        <div class="grid-3">
            <label>Phương thức
                <select name="phuong_thuc" id="method">
                    <?php foreach ($methods as $key => $method): ?><option value="<?= admin_e($key) ?>" data-ref="<?= $method['needs_reference'] ? '1' : '0' ?>" <?= ($old['phuong_thuc'] ?? 'tien_mat') === $key ? 'selected' : '' ?>><?= admin_e($method['label']) ?></option><?php endforeach; ?>
                </select>
            </label>
            <label>Mã giao dịch (bắt buộc nếu không phải tiền mặt và đã thu)<input name="ma_giao_dich" id="reference" maxlength="100" value="<?= admin_e($old['ma_giao_dich'] ?? '') ?>"></label>
            <label class="check" style="align-self:end;min-height:39px"><input type="checkbox" name="da_thu" value="1" <?= ($old['da_thu'] ?? '') === '1' ? 'checked' : '' ?>> Đã thu tiền của khách</label>
        </div>
        <p class="muted small">Nếu chưa thu tiền, vé vẫn giữ chỗ ở trạng thái "đã xác nhận" và giao dịch ở trạng thái chờ; xác nhận thu tiền sau trong mục Thanh toán.</p>
        <div class="form-actions"><button class="button button-primary" type="submit">Xác nhận bán vé</button><a class="button button-light" href="counter.php">Hủy</a></div>
    </section>
</form>
<script>
(function () {
    var form = document.getElementById('counter-form');
    var price = parseFloat(form.getAttribute('data-price')) || 0;
    var text = document.getElementById('total-text');
    function update() {
        var n = form.querySelectorAll('input[name="seats[]"]:checked').length;
        text.textContent = n + ' ghế · ' + new Intl.NumberFormat('vi-VN').format(n * price) + ' đ';
    }
    form.addEventListener('change', update);
    update();
})();
</script>
<?php endif; ?>

<?php else: ?>
<div class="page-intro"><div><h2>Chọn chuyến xe</h2><p class="muted">Xanh: đang hiển thị trên lịch khách. Vàng: chỉ bán tại quầy. Đỏ: xe trùng lịch hoặc hết chỗ, không thể chọn.</p></div></div>
<section class="card">
    <form class="filter-form" method="get" action="counter.php">
        <div class="field"><label for="date">Ngày khởi hành</label><input id="date" type="date" name="date" value="<?= admin_e($_GET['date'] ?? '') ?>"></div>
        <button class="button button-primary" type="submit">Lọc</button><a class="button button-light" href="counter.php">Xóa lọc</a>
    </form>
</section>
<section class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Khởi hành</th><th>Tuyến</th><th>Xe</th><th>Giá vé</th><th>Ghế đã đặt</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php if (!$trips): ?><tr><td colspan="7" class="empty-state">Không có chuyến nào đang mở bán. Vào mục Chuyến xe, tạo chuyến tương lai cho tuyến và xe đang hoạt động, rồi quay lại Quầy vé để chọn chuyến đó.</td></tr><?php endif; ?>
        <?php foreach ($trips as $row): ?>
            <?php
            $isCounterSaleable = isset($counterSaleableTripIds[(int) $row['ma_chuyen']]);
            $isCustomerVisible = isset($customerVisibleTripIds[(int) $row['ma_chuyen']]);
            ?>
            <tr>
                <td class="nowrap"><strong><?= admin_e(date('d/m/Y H:i', strtotime($row['gio_khoi_hanh']))) ?></strong></td>
                <td><?= admin_e($row['ten_tuyen']) ?></td>
                <td><?= admin_e($row['bien_so']) ?></td>
                <td><?= admin_e(admin_money($row['gia_ve'])) ?></td>
                <td><?= (int) $row['da_dat'] ?> / <?= (int) $row['suc_chua'] ?></td>
                <td><span class="<?= $isCustomerVisible ? 'status status-success' : ($isCounterSaleable ? 'status status-warn' : 'status status-danger') ?>"><?= $isCustomerVisible ? 'Đang hiển thị' : ($isCounterSaleable ? 'Chỉ bán tại quầy' : 'Không thể bán') ?></span></td>
                <td>
                    <?php if ($isCounterSaleable): ?>
                        <a class="button button-primary button-small" href="counter.php?trip=<?= (int) $row['ma_chuyen'] ?>">Chọn chuyến</a>
                    <?php else: ?>
                        <span class="status status-danger">Không thể chọn</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
