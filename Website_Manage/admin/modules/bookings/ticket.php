<?php
/*
 * Vé in cho khách: mã đặt vé, hành khách, chuyến, ghế, điểm đón/trả và tình trạng thanh toán.
 * Mở bằng ?id=<mã đơn>; dùng chức năng in của trình duyệt (CSS ẩn khung quản lý khi in).
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('dat_ve');

$bookingId = admin_int($_GET['id'] ?? 0);
$booking = $bookingId ? admin_fetch_one('SELECT * FROM dat_ve WHERE ma_dat_ve_id = ?', 'i', [$bookingId]) : null;
if (!$booking) {
    http_response_code(404);
    $activePage = 'bookings';
    $pageTitle = 'Không tìm thấy vé';
    require __DIR__ . '/../../../includes/header.php';
    echo '<div class="notice notice-error" role="alert">Không tìm thấy đơn đặt vé. <a href="bookings.php">Quay lại danh sách</a></div>';
    require __DIR__ . '/../../../includes/footer.php';
    exit;
}

$tickets = admin_fetch_all(
    "SELECT ct.gia_ve, ct.trang_thai, gx.so_ghe, td.ten_tuyen, cx.gio_khoi_hanh, cx.gio_den_du_kien, x.bien_so,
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
    [$bookingId]
);
$payment = admin_fetch_one('SELECT * FROM thanh_toan WHERE ma_dat_ve_id = ? ORDER BY ma_thanh_toan DESC LIMIT 1', 'i', [$bookingId]);

$activePage = 'bookings';
$pageTitle = 'Vé ' . $booking['ma_dat_ve'];
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro no-print"><div><h2>Vé <?= admin_e($booking['ma_dat_ve']) ?></h2><p class="muted">Bấm "In vé" để in hoặc lưu thành PDF từ hộp thoại in của trình duyệt.</p></div>
    <div class="inline-form"><button class="button button-primary" type="button" onclick="window.print()">In vé</button><a class="button button-light" href="bookings.php?view=<?= (int) $bookingId ?>#detail">Quay lại đơn</a></div></div>
<section class="card" style="max-width:720px">
    <div class="card-head"><h2>Nhà xe Tài Nguyên</h2><span class="<?= admin_e(admin_status_class($booking['trang_thai'])) ?>"><?= admin_e(admin_status_label($booking['trang_thai'])) ?></span></div>
    <dl class="detail-grid">
        <div><dt>Mã đặt vé</dt><dd><strong style="font-size:18px;letter-spacing:1px"><?= admin_e($booking['ma_dat_ve']) ?></strong></dd></div>
        <div><dt>Ngày đặt</dt><dd><?= admin_e(date('d/m/Y H:i', strtotime($booking['ngay_dat']))) ?></dd></div>
        <div><dt>Hành khách</dt><dd><?= admin_e($booking['ten_khach_hang']) ?></dd></div>
        <div><dt>Điện thoại</dt><dd><?= admin_e($booking['sdt_khach_hang']) ?></dd></div>
    </dl>
    <div class="table-wrap" style="margin-top:18px"><table>
        <thead><tr><th>Chuyến</th><th>Ghế</th><th>Đón → trả</th><th class="text-right">Giá vé</th></tr></thead>
        <tbody>
        <?php if (!$tickets): ?><tr><td colspan="4" class="empty-state">Đơn chưa có vé chi tiết.</td></tr><?php endif; ?>
        <?php foreach ($tickets as $ticket): ?>
            <tr>
                <td><strong><?= admin_e($ticket['ten_tuyen']) ?></strong><br><span class="muted small">Khởi hành <?= admin_e(date('d/m/Y H:i', strtotime($ticket['gio_khoi_hanh']))) ?> · Xe <?= admin_e($ticket['bien_so']) ?></span></td>
                <td><strong><?= admin_e($ticket['so_ghe']) ?></strong></td>
                <td><?= admin_e($ticket['diem_don'] ?: '—') ?> → <?= admin_e($ticket['diem_tra'] ?: '—') ?></td>
                <td class="text-right"><?= admin_e(admin_money($ticket['gia_ve'])) ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <p style="margin:16px 0 4px;text-align:right">Tổng thanh toán: <strong style="font-size:16px"><?= admin_e(admin_money($booking['thanh_tien'])) ?></strong></p>
    <p class="muted small" style="text-align:right">
        <?php if ($payment): ?>Thanh toán: <?= admin_e(admin_payment_method_label($payment['phuong_thuc'])) ?> · <?= admin_e(admin_status_label($payment['trang_thai'])) ?><?php else: ?>Chưa ghi nhận thanh toán<?php endif; ?>
    </p>
    <p class="muted small">Quý khách vui lòng có mặt tại điểm đón trước giờ khởi hành 15 phút và xuất trình mã đặt vé.</p>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
