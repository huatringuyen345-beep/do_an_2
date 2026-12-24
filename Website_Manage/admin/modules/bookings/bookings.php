<?php
/*
 * Danh sách đặt vé: tìm/lọc đơn, xem chi tiết vé và thanh toán, xác nhận hoặc hủy đơn.
 *
 * Quy tắc nghiệp vụ áp dụng ở đây:
 *  - QT01: ghế trên cùng chuyến không bán hai lần (ràng buộc duy nhất ở chi_tiet_ve;
 *    khi kích hoạt lại đơn đã hủy mà ghế bị người khác lấy, báo lỗi rõ ràng).
 *  - QT02: không kích hoạt lại đơn nếu chuyến đã khởi hành hoặc đã hủy.
 *  - QT09: trạng thái "đã thanh toán" và "hoàn tiền" chỉ đổi qua trang Thanh toán,
 *    nơi yêu cầu kết quả giao dịch hợp lệ - không đổi tay ở đây.
 *  - QT10: mọi thay đổi trạng thái được ghi nhật ký.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('dat_ve');

$allowedStatuses = ['cho_xac_nhan', 'da_xac_nhan', 'da_thanh_toan', 'da_huy', 'hoan_tien'];
$manualStatuses = ['cho_xac_nhan', 'da_xac_nhan', 'da_huy'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $bookingId = admin_int($_POST['booking_id'] ?? 0);
    $status = admin_post_string('status', 30);

    if (!$bookingId || !admin_valid_enum($status, $manualStatuses)) {
        admin_flash('error', 'Thông tin cập nhật đặt vé không hợp lệ.');
        admin_redirect('bookings.php');
    }

    try {
        $conn->begin_transaction();
        $booking = admin_fetch_one('SELECT ma_dat_ve_id, ma_dat_ve, trang_thai FROM dat_ve WHERE ma_dat_ve_id = ? FOR UPDATE', 'i', [$bookingId]);
        if (!$booking) {
            throw new InvalidArgumentException('Không tìm thấy đơn đặt vé.');
        }
        if (in_array($booking['trang_thai'], ['da_thanh_toan', 'hoan_tien'], true)) {
            throw new InvalidArgumentException('Đơn đã thanh toán hoặc đã hoàn tiền: hãy xử lý trong mục Thanh toán.');
        }
        if ($booking['trang_thai'] === $status) {
            $conn->rollback();
            admin_flash('success', 'Đơn đã ở trạng thái này, không có thay đổi.');
            admin_redirect('bookings.php');
        }
        if ($status === 'da_huy' && (int) admin_scalar("SELECT COUNT(*) FROM thanh_toan WHERE ma_dat_ve_id = ? AND trang_thai = 'thanh_cong'", 'i', [$bookingId]) > 0) {
            throw new InvalidArgumentException('Đơn có giao dịch đã thu tiền: hãy hoàn tiền trong mục Thanh toán thay vì hủy trực tiếp.');
        }

        $trips = admin_fetch_all('SELECT DISTINCT ma_chuyen FROM chi_tiet_ve WHERE ma_dat_ve_id = ?', 'i', [$bookingId]);
        if ($booking['trang_thai'] === 'da_huy') {
            foreach ($trips as $trip) {
                $sellable = (int) admin_scalar(
                    "SELECT COUNT(*) FROM chuyen_xe WHERE ma_chuyen = ? AND trang_thai IN ('mo_ban', 'het_cho') AND gio_khoi_hanh > NOW()",
                    'i',
                    [(int) $trip['ma_chuyen']]
                );
                if (!$sellable) {
                    throw new InvalidArgumentException('Không thể khôi phục đơn: có chuyến đã khởi hành, đã hủy hoặc không còn mở bán.');
                }
            }
        }

        admin_exec('UPDATE dat_ve SET trang_thai = ? WHERE ma_dat_ve_id = ?', 'si', [$status, $bookingId]);
        $ticketStatus = $status === 'da_xac_nhan' ? 'da_xac_nhan' : ($status === 'da_huy' ? 'da_huy' : 'giu_cho');
        admin_exec('UPDATE chi_tiet_ve SET trang_thai = ? WHERE ma_dat_ve_id = ?', 'si', [$ticketStatus, $bookingId]);

        if ($status === 'da_huy') {
            // Giao dịch đang chờ của đơn bị hủy được đánh dấu thất bại và ghi lịch sử.
            $pending = admin_fetch_all("SELECT ma_thanh_toan, ma_giao_dich, phuong_thuc, so_tien FROM thanh_toan WHERE ma_dat_ve_id = ? AND trang_thai = 'cho_thanh_toan'", 'i', [$bookingId]);
            foreach ($pending as $payment) {
                admin_exec("UPDATE thanh_toan SET trang_thai = 'that_bai' WHERE ma_thanh_toan = ?", 'i', [(int) $payment['ma_thanh_toan']]);
                admin_payment_history($bookingId, $payment['ma_giao_dich'], $payment['phuong_thuc'], 'cho_thanh_toan', 'that_bai', $payment['so_tien'], 'Đơn đặt vé bị hủy');
            }
        }
        foreach ($trips as $trip) {
            admin_sync_trip_availability((int) $trip['ma_chuyen']);
        }
        $conn->commit();

        admin_log('booking.status', 'dat_ve', $booking['ma_dat_ve'], $booking['trang_thai'] . ' → ' . $status);
        admin_flash('success', 'Đã cập nhật trạng thái đặt vé và vé chi tiết.');
    } catch (InvalidArgumentException $exception) {
        $conn->rollback();
        admin_flash('error', $exception->getMessage());
    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        error_log('Admin booking update failed: ' . $exception->getMessage());
        admin_flash('error', (int) $exception->getCode() === 1062
            ? 'Không thể khôi phục: có ghế đã được đơn khác đặt trên cùng chuyến.'
            : 'Không thể cập nhật đặt vé. Vui lòng kiểm tra database rồi thử lại.');
    }
    admin_redirect('bookings.php');
}

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 100, 'UTF-8')) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
if ($statusFilter !== '' && !admin_valid_enum($statusFilter, $allowedStatuses)) {
    $statusFilter = '';
}
$searchLike = '%' . $search . '%';
$bookings = admin_fetch_all(
    "SELECT d.*,
        (SELECT GROUP_CONCAT(CONCAT(td.ten_tuyen, ' · ', DATE_FORMAT(cx.gio_khoi_hanh, '%d/%m %H:%i'), ' · ghế ', gx.so_ghe) SEPARATOR '; ')
         FROM chi_tiet_ve ct
         INNER JOIN chuyen_xe cx ON cx.ma_chuyen = ct.ma_chuyen
         INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
         INNER JOIN ghe_xe gx ON gx.ma_ghe = ct.ma_ghe
         WHERE ct.ma_dat_ve_id = d.ma_dat_ve_id) AS thong_tin_ve,
        (SELECT GROUP_CONCAT(CONCAT(tt.trang_thai, '|', tt.so_tien) SEPARATOR ';')
         FROM thanh_toan tt WHERE tt.ma_dat_ve_id = d.ma_dat_ve_id) AS thong_tin_thanh_toan
     FROM dat_ve d
     WHERE (? = '' OR d.ma_dat_ve LIKE ? OR d.ten_khach_hang LIKE ? OR d.sdt_khach_hang LIKE ?)
       AND (? = '' OR d.trang_thai = ?)
     ORDER BY d.ngay_dat DESC
     LIMIT 100",
    'ssssss',
    [$search, $searchLike, $searchLike, $searchLike, $statusFilter, $statusFilter]
);
foreach ($bookings as &$booking) {
    $payments = [];
    foreach (explode(';', (string) ($booking['thong_tin_thanh_toan'] ?? '')) as $payment) {
        if ($payment === '') {
            continue;
        }
        [$paymentStatus, $amount] = explode('|', $payment, 2);
        $payments[] = admin_status_label($paymentStatus) . ': ' . admin_money($amount);
    }
    $booking['thong_tin_thanh_toan'] = implode(' · ', $payments);
}
unset($booking);

// Chi tiết một đơn (?view=ID).
$viewId = admin_int($_GET['view'] ?? 0);
$detail = null;
if ($viewId) {
    $detail = admin_fetch_one('SELECT * FROM dat_ve WHERE ma_dat_ve_id = ?', 'i', [$viewId]);
    if ($detail) {
        $detail['ve'] = admin_fetch_all(
            "SELECT ct.ma_chi_tiet_ve, ct.gia_ve, ct.trang_thai, gx.so_ghe, td.ten_tuyen, cx.gio_khoi_hanh, x.bien_so,
                    dd1.ten_diem_dung AS diem_don, dd2.ten_diem_dung AS diem_tra
             FROM chi_tiet_ve ct
             INNER JOIN ghe_xe gx ON gx.ma_ghe = ct.ma_ghe
             INNER JOIN chuyen_xe cx ON cx.ma_chuyen = ct.ma_chuyen
             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             LEFT JOIN diem_dung dd1 ON dd1.ma_diem_dung = ct.diem_don_id
             LEFT JOIN diem_dung dd2 ON dd2.ma_diem_dung = ct.diem_tra_id
             WHERE ct.ma_dat_ve_id = ? ORDER BY cx.gio_khoi_hanh, gx.so_ghe",
            'i',
            [$viewId]
        );
        $detail['thanh_toan'] = admin_fetch_all('SELECT * FROM thanh_toan WHERE ma_dat_ve_id = ? ORDER BY thoi_gian DESC', 'i', [$viewId]);
    }
}

$activePage = 'bookings';
$pageTitle = 'Quản lý đặt vé';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Danh sách đặt vé</h2><p class="muted">Tối đa 100 đơn mới nhất · Trạng thái "đã thanh toán" và "hoàn tiền" chỉ đổi ở mục Thanh toán.</p></div>
    <div class="inline-form"><span class="status"><?= count($bookings) ?> đơn</span><a class="button button-primary" href="counter.php">+ Bán vé tại quầy</a></div>
</div>

<?php if ($viewId && !$detail): ?>
    <div class="notice notice-error" role="alert">Không tìm thấy đơn đặt vé.</div>
<?php elseif ($detail): ?>
<section class="card" id="detail">
    <div class="card-head"><h2>Đơn <?= admin_e($detail['ma_dat_ve']) ?> <span class="<?= admin_e(admin_status_class($detail['trang_thai'])) ?>"><?= admin_e(admin_status_label($detail['trang_thai'])) ?></span></h2>
        <div class="inline-form"><a class="button button-light button-small" href="ticket.php?id=<?= (int) $detail['ma_dat_ve_id'] ?>" target="_blank" rel="noopener">In vé</a><a class="button button-light button-small" href="bookings.php">Đóng</a></div></div>
    <dl class="detail-grid">
        <div><dt>Khách hàng</dt><dd><?= admin_e($detail['ten_khach_hang']) ?></dd></div>
        <div><dt>Điện thoại / email</dt><dd><?= admin_e($detail['sdt_khach_hang']) ?> · <?= admin_e($detail['email_khach_hang'] ?: 'không có email') ?></dd></div>
        <div><dt>Tổng tiền / giảm giá</dt><dd><?= admin_e(admin_money($detail['tong_tien'])) ?> / <?= admin_e(admin_money($detail['tien_giam'])) ?></dd></div>
        <div><dt>Thành tiền</dt><dd><strong><?= admin_e(admin_money($detail['thanh_tien'])) ?></strong></dd></div>
        <div><dt>Ngày đặt</dt><dd><?= admin_e(date('d/m/Y H:i', strtotime($detail['ngay_dat']))) ?></dd></div>
        <div><dt>Ghi chú</dt><dd><?= admin_e($detail['ghi_chu'] ?: '—') ?></dd></div>
    </dl>
    <h3 style="margin:20px 0 8px;font-size:14px">Vé chi tiết</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Chuyến</th><th>Ghế</th><th>Đón / trả</th><th>Giá vé</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php if (!$detail['ve']): ?><tr><td colspan="5" class="empty-state">Đơn chưa có vé chi tiết (yêu cầu đặt vé từ website). Chốt chỗ cụ thể bằng cách bán vé tại quầy cho khách.</td></tr><?php endif; ?>
        <?php foreach ($detail['ve'] as $ticket): ?>
            <tr>
                <td><strong><?= admin_e($ticket['ten_tuyen']) ?></strong><br><span class="muted small"><?= admin_e(date('d/m/Y H:i', strtotime($ticket['gio_khoi_hanh']))) ?> · <?= admin_e($ticket['bien_so']) ?></span></td>
                <td><?= admin_e($ticket['so_ghe']) ?></td>
                <td><?= admin_e($ticket['diem_don'] ?: '—') ?> → <?= admin_e($ticket['diem_tra'] ?: '—') ?></td>
                <td><?= admin_e(admin_money($ticket['gia_ve'])) ?></td>
                <td><span class="<?= admin_e(admin_status_class($ticket['trang_thai'])) ?>"><?= admin_e(admin_status_label($ticket['trang_thai'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <h3 style="margin:20px 0 8px;font-size:14px">Thanh toán</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Phương thức</th><th>Số tiền</th><th>Mã giao dịch</th><th>Thời gian</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php if (!$detail['thanh_toan']): ?><tr><td colspan="5" class="empty-state">Chưa ghi nhận thanh toán. <?php if (admin_can('thanh_toan')): ?><a href="../payments/payments.php?record=<?= urlencode($detail['ma_dat_ve']) ?>">Ghi nhận thanh toán</a><?php endif; ?></td></tr><?php endif; ?>
        <?php foreach ($detail['thanh_toan'] as $payment): ?>
            <tr><td><?= admin_e(admin_payment_method_label($payment['phuong_thuc'])) ?></td><td><?= admin_e(admin_money($payment['so_tien'])) ?></td><td><?= admin_e($payment['ma_giao_dich'] ?: '—') ?></td><td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($payment['thoi_gian']))) ?></td><td><span class="<?= admin_e(admin_status_class($payment['trang_thai'])) ?>"><?= admin_e(admin_status_label($payment['trang_thai'])) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<section class="card">
    <form class="filter-form" method="get" action="bookings.php">
        <div class="field grow"><label for="q">Tìm mã vé, tên hoặc số điện thoại</label><input id="q" name="q" value="<?= admin_e($search) ?>" placeholder="VD: TN12AB34"></div>
        <div class="field"><label for="status">Trạng thái</label>
            <select id="status" name="status">
                <option value="">Tất cả trạng thái</option>
                <?php foreach ($allowedStatuses as $option): ?>
                    <option value="<?= admin_e($option) ?>" <?= $statusFilter === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-primary" type="submit">Lọc danh sách</button>
        <a class="button button-light" href="bookings.php">Xóa lọc</a>
    </form>
</section>

<section class="card">
    <div class="table-wrap">
        <table>
            <thead><tr><th>Mã đặt vé</th><th>Khách hàng</th><th>Hành trình / ghế</th><th>Thanh toán</th><th>Thành tiền</th><th>Ngày đặt</th><th>Trạng thái / cập nhật</th></tr></thead>
            <tbody>
            <?php if (!$bookings): ?>
                <tr><td colspan="7" class="empty-state">Không tìm thấy đơn đặt vé.</td></tr>
            <?php endif; ?>
            <?php foreach ($bookings as $booking): $locked = in_array($booking['trang_thai'], ['da_thanh_toan', 'hoan_tien'], true); ?>
                <tr>
                    <td><a href="bookings.php?view=<?= (int) $booking['ma_dat_ve_id'] ?>#detail"><strong><?= admin_e($booking['ma_dat_ve']) ?></strong></a><br><span class="muted small">#<?= (int) $booking['ma_dat_ve_id'] ?></span></td>
                    <td><strong><?= admin_e($booking['ten_khach_hang']) ?></strong><br><?= admin_e($booking['sdt_khach_hang']) ?><br><span class="muted small"><?= admin_e($booking['email_khach_hang'] ?: 'Không có email') ?></span></td>
                    <td><?= admin_e($booking['thong_tin_ve'] ?: 'Chưa có chi tiết vé') ?></td>
                    <td><?= admin_e($booking['thong_tin_thanh_toan'] ?: 'Chưa ghi nhận') ?></td>
                    <td><strong><?= admin_e(admin_money($booking['thanh_tien'])) ?></strong><br><span class="muted small">Tổng <?= admin_e(admin_money($booking['tong_tien'])) ?></span></td>
                    <td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($booking['ngay_dat']))) ?></td>
                    <td>
                        <span class="<?= admin_e(admin_status_class($booking['trang_thai'])) ?>"><?= admin_e(admin_status_label($booking['trang_thai'])) ?></span>
                        <?php if ($locked): ?>
                            <div class="muted small" style="margin-top:6px"><?= admin_can('thanh_toan') ? '<a href="../payments/payments.php?q=' . urlencode($booking['ma_dat_ve']) . '">Xử lý ở mục Thanh toán</a>' : 'Xử lý ở mục Thanh toán' ?></div>
                        <?php else: ?>
                            <form class="inline-form" method="post" action="bookings.php" style="margin-top:7px">
                                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                <input type="hidden" name="booking_id" value="<?= (int) $booking['ma_dat_ve_id'] ?>">
                                <select name="status" aria-label="Trạng thái đơn <?= admin_e($booking['ma_dat_ve']) ?>">
                                    <?php foreach ($manualStatuses as $option): ?>
                                        <option value="<?= admin_e($option) ?>" <?= $booking['trang_thai'] === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button class="button button-primary button-small" type="submit">Lưu</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
