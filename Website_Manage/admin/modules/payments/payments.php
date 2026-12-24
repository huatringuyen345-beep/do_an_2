<?php
/*
 * Quản lý thanh toán: danh sách giao dịch, ghi nhận thu tiền, đánh dấu thất bại, hoàn tiền
 * và tổng tiền đã thu (tiền mặt tách riêng với thanh toán không dùng tiền mặt).
 *
 * QT09: chỉ chuyển giao dịch sang "thành công" khi có mã giao dịch (với phương thức không phải
 * tiền mặt). Mọi thay đổi trạng thái lưu lịch sử đối soát (lich_su_thanh_toan) và nhật ký.
 *
 * Đồng bộ trạng thái đơn:
 *   thành công → đơn "đã thanh toán";  hoàn tiền → đơn "hoàn tiền" và nhả ghế;
 *   thất bại → đơn giữ nguyên để khách thanh toán lại hoặc nhân viên hủy ở mục Đặt vé.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('thanh_toan');

$statuses = ['cho_thanh_toan', 'thanh_cong', 'that_bai', 'hoan_tien'];
$methods = admin_payment_methods();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    try {
        $conn->begin_transaction();
        if ($action === 'record') {
            $code = admin_post_string('ma_dat_ve', 30);
            $methodKey = admin_post_string('phuong_thuc', 20);
            $reference = admin_post_string('ma_giao_dich', 100);
            if (!isset($methods[$methodKey])) {
                throw new InvalidArgumentException('Hãy chọn phương thức thanh toán.');
            }
            $booking = admin_fetch_one('SELECT ma_dat_ve_id, ma_dat_ve, ma_nguoi_dung, thanh_tien, trang_thai FROM dat_ve WHERE ma_dat_ve = ? FOR UPDATE', 's', [$code]);
            if (!$booking) {
                throw new InvalidArgumentException('Không tìm thấy đơn có mã "' . $code . '".');
            }
            if (!in_array($booking['trang_thai'], ['cho_xac_nhan', 'da_xac_nhan'], true)) {
                throw new InvalidArgumentException('Chỉ ghi nhận thanh toán cho đơn đang chờ xác nhận hoặc đã xác nhận.');
            }
            $bookingId = (int) $booking['ma_dat_ve_id'];
            if ((int) admin_scalar("SELECT COUNT(*) FROM thanh_toan WHERE ma_dat_ve_id = ? AND trang_thai = 'thanh_cong'", 'i', [$bookingId]) > 0) {
                throw new InvalidArgumentException('Đơn này đã có giao dịch thu tiền thành công.');
            }
            if ($methods[$methodKey]['needs_reference'] && $reference === '') {
                $reference = 'TN-XN-' . $booking['ma_dat_ve'] . '-' . date('YmdHis');
            }
            $value = admin_payment_method_value($methodKey);
            $amount = (float) $booking['thanh_tien'];
            $note = 'Ghi nhận bởi ' . $_SESSION['account']['name'];
            $pending = admin_fetch_one("SELECT ma_thanh_toan FROM thanh_toan WHERE ma_dat_ve_id = ? AND trang_thai = 'cho_thanh_toan' ORDER BY ma_thanh_toan DESC LIMIT 1", 'i', [$bookingId]);
            if ($pending) {
                admin_exec(
                    "UPDATE thanh_toan SET phuong_thuc = ?, ma_giao_dich = NULLIF(?, ''), so_tien = ?, trang_thai = 'thanh_cong', thoi_gian = NOW(), ghi_chu = ? WHERE ma_thanh_toan = ?",
                    'ssdsi',
                    [$value, $reference, $amount, $note, (int) $pending['ma_thanh_toan']]
                );
            } else {
                admin_exec(
                    "INSERT INTO thanh_toan (ma_dat_ve_id, ma_giao_dich, phuong_thuc, so_tien, trang_thai, ghi_chu) VALUES (?, NULLIF(?, ''), ?, ?, 'thanh_cong', ?)",
                    'issds',
                    [$bookingId, $reference, $value, $amount, $note]
                );
            }
            admin_exec("UPDATE dat_ve SET trang_thai = 'da_thanh_toan' WHERE ma_dat_ve_id = ?", 'i', [$bookingId]);
            admin_exec("UPDATE chi_tiet_ve SET trang_thai = 'da_xac_nhan' WHERE ma_dat_ve_id = ? AND trang_thai = 'giu_cho'", 'i', [$bookingId]);
            if ($pending) {
                admin_exec(
                    "UPDATE thanh_toan SET trang_thai = 'that_bai', ghi_chu = CONCAT(COALESCE(ghi_chu, ''), ' | Đã xử lý ở giao dịch chính')
                     WHERE ma_dat_ve_id = ? AND trang_thai = 'cho_thanh_toan' AND ma_thanh_toan <> ?",
                    'ii',
                    [$bookingId, (int) $pending['ma_thanh_toan']]
                );
            }
            admin_payment_history($bookingId, $reference !== '' ? $reference : null, $value, $pending ? 'cho_thanh_toan' : null, 'thanh_cong', $amount, $note);
            $conn->commit();
            $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
            if ($notificationTable && $notificationTable->num_rows > 0) {
                $customerId = (int)($booking['ma_nguoi_dung'] ?? 0);
                if ($customerId > 0) {
                    $notificationTitle = 'Thanh toán thành công';
                    $notificationContent = 'Thanh toán cho vé ' . $booking['ma_dat_ve'] . ' đã được ghi nhận thành công.';
                    $notificationStmt = $conn->prepare(
                        "INSERT INTO thong_bao_khach_hang
                         (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                         VALUES (?, 'thanh_toan', ?, ?, 'TaiKhoan.php?tab=ve')"
                    );
                    $notificationStmt->bind_param('iss', $customerId, $notificationTitle, $notificationContent);
                    $notificationStmt->execute();
                    $notificationStmt->close();
                }
            }
            admin_log('payment.record', 'dat_ve', $booking['ma_dat_ve'], admin_money($amount) . ' · ' . $methods[$methodKey]['label'] . ($reference !== '' ? ' · mã ' . $reference : ''));
            admin_flash('success', 'Đã ghi nhận thanh toán ' . admin_money($amount) . ' cho đơn ' . $booking['ma_dat_ve'] . '.');
        } elseif ($action === 'bulk_wait') {
            $waitingCount = (int) admin_scalar(
                "SELECT COUNT(*) FROM thanh_toan WHERE trang_thai = 'cho_thanh_toan'"
            );
            if ($waitingCount < 1) {
                throw new InvalidArgumentException('Không còn giao dịch nào đang chờ xác nhận.');
            }
            $conn->commit();
            admin_flash(
                'success',
                'Đã giữ nguyên ' . $waitingCount . ' giao dịch ở trạng thái chờ xác nhận để kiểm tra lại.'
            );
        } elseif ($action === 'bulk_confirm') {
            $bulkNote = admin_post_string('bulk_note', 255);
            $bulkReference = admin_post_string('bulk_ma_giao_dich', 100);
            $newStatus = 'thanh_cong';
            $pendingPayments = admin_fetch_all(
                'SELECT ma_thanh_toan FROM thanh_toan WHERE trang_thai = ?',
                's',
                ['cho_thanh_toan']
            );
            if (!$pendingPayments) {
                throw new InvalidArgumentException('Không có giao dịch nào đang chờ xác nhận.');
            }
            $updatedCount = 0;
            $cleanedCount = 0;
            foreach ($pendingPayments as $pendingPayment) {
                $payment = admin_fetch_one(
                    'SELECT * FROM thanh_toan WHERE ma_thanh_toan = ? FOR UPDATE',
                    'i',
                    [(int) $pendingPayment['ma_thanh_toan']]
                );
                if (!$payment) {
                    continue;
                }
                $bookingId = (int) $payment['ma_dat_ve_id'];
                $booking = admin_fetch_one(
                    'SELECT ma_dat_ve, ma_nguoi_dung, trang_thai FROM dat_ve WHERE ma_dat_ve_id = ? FOR UPDATE',
                    'i',
                    [$bookingId]
                );
                if (!$booking) {
                    continue;
                }
                $alreadySucceeded = (int) admin_scalar(
                    "SELECT COUNT(*) FROM thanh_toan WHERE ma_dat_ve_id = ? AND trang_thai = 'thanh_cong' AND ma_thanh_toan <> ?",
                    'ii',
                    [$bookingId, (int) $payment['ma_thanh_toan']]
                ) > 0;
                if (in_array($booking['trang_thai'], ['da_huy', 'hoan_tien'], true) || $alreadySucceeded) {
                    admin_exec(
                        "UPDATE thanh_toan SET trang_thai = 'that_bai', ghi_chu = CONCAT(COALESCE(ghi_chu, ''), ' | Đóng giao dịch chờ không còn hiệu lực'), thoi_gian = NOW() WHERE ma_thanh_toan = ?",
                        'i',
                        [(int) $payment['ma_thanh_toan']]
                    );
                    $cleanedCount++;
                    continue;
                }

                $oldStatus = (string) $payment['trang_thai'];
                $method = admin_payment_method_key((string) $payment['phuong_thuc']);
                $reference = $bulkReference !== '' ? $bulkReference : (string) $payment['ma_giao_dich'];
                if ($newStatus === 'thanh_cong' && ($method === null || $methods[$method]['needs_reference']) && $reference === '') {
                    $reference = 'TN-XN-' . $booking['ma_dat_ve'] . '-' . date('YmdHis') . '-' . (int) $payment['ma_thanh_toan'];
                }

                $staffNote = trim(($payment['ghi_chu'] ? $payment['ghi_chu'] . ' | ' : '') . $_SESSION['account']['name'] . ': ' . ($bulkNote !== '' ? $bulkNote : admin_status_label($newStatus)));
                admin_exec(
                    "UPDATE thanh_toan SET trang_thai = ?, ma_giao_dich = NULLIF(?, ''), ghi_chu = ?, thoi_gian = NOW() WHERE ma_thanh_toan = ?",
                    'sssi',
                    [$newStatus, $reference, mb_substr($staffNote, 0, 2000, 'UTF-8'), (int) $payment['ma_thanh_toan']]
                );
                if ($newStatus === 'thanh_cong') {
                    admin_exec("UPDATE dat_ve SET trang_thai = 'da_thanh_toan' WHERE ma_dat_ve_id = ?", 'i', [$bookingId]);
                    admin_exec("UPDATE chi_tiet_ve SET trang_thai = 'da_xac_nhan' WHERE ma_dat_ve_id = ? AND trang_thai = 'giu_cho'", 'i', [$bookingId]);
                }
                admin_payment_history(
                    $bookingId,
                    $reference !== '' ? $reference : null,
                    (string) $payment['phuong_thuc'],
                    $oldStatus,
                    $newStatus,
                    (float) $payment['so_tien'],
                    $bulkNote
                );

                $customerId = (int) ($booking['ma_nguoi_dung'] ?? 0);
                $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
                if ($customerId > 0 && $notificationTable && $notificationTable->num_rows > 0) {
                    $notificationType = $newStatus === 'thanh_cong' ? 'thanh_toan' : 'that_bai';
                    $notificationTitle = $newStatus === 'thanh_cong' ? 'Thanh toán thành công' : 'Thanh toán thất bại';
                    $notificationContent = $newStatus === 'thanh_cong'
                        ? 'Thanh toán cho vé ' . $booking['ma_dat_ve'] . ' đã được nhân viên xác nhận thành công.'
                        : 'Thanh toán cho vé ' . $booking['ma_dat_ve'] . ' chưa được xác nhận';
                    if ($newStatus === 'that_bai' && $bulkNote !== '') {
                        $notificationContent .= ': ' . $bulkNote;
                    } elseif ($newStatus === 'that_bai') {
                        $notificationContent .= '.';
                    }
                    $notificationContent = mb_substr($notificationContent, 0, 500, 'UTF-8');
                    $notificationStmt = $conn->prepare(
                        "INSERT INTO thong_bao_khach_hang
                         (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                         VALUES (?, ?, ?, ?, 'TaiKhoan.php?tab=ve')"
                    );
                    $notificationStmt->bind_param('isss', $customerId, $notificationType, $notificationTitle, $notificationContent);
                    $notificationStmt->execute();
                    $notificationStmt->close();
                }
                admin_log(
                    'payment.' . $newStatus,
                    'dat_ve',
                    $booking['ma_dat_ve'],
                    'Cập nhật hàng loạt: ' . admin_status_label($oldStatus) . ' → ' . admin_status_label($newStatus)
                );
                $updatedCount++;
            }
            $conn->commit();
            if ($updatedCount > 0) {
                admin_flash(
                    'success',
                    'Đã xác nhận nhận tiền toàn bộ cho ' . $updatedCount . ' giao dịch.'
                    . ($cleanedCount > 0 ? ' (Đã đóng ' . $cleanedCount . ' giao dịch chờ cũ không còn hiệu lực.)' : '')
                );
            } else {
                admin_flash('success', 'Đã đóng ' . $cleanedCount . ' giao dịch chờ cũ của các đơn đã hủy hoặc đã thanh toán.');
            }
        } elseif ($action === 'update') {
            $paymentId = admin_int($_POST['payment_id'] ?? 0);
            $newStatus = admin_post_string('status', 30);
            $note = admin_post_string('note', 255);
            if (!$paymentId || !admin_valid_enum($newStatus, ['thanh_cong', 'that_bai', 'hoan_tien'])) {
                throw new InvalidArgumentException('Thông tin cập nhật thanh toán không hợp lệ.');
            }
            $payment = admin_fetch_one('SELECT * FROM thanh_toan WHERE ma_thanh_toan = ? FOR UPDATE', 'i', [$paymentId]);
            if (!$payment) {
                throw new InvalidArgumentException('Không tìm thấy giao dịch.');
            }
            $old = $payment['trang_thai'];
            $allowed = ['cho_thanh_toan' => ['thanh_cong', 'that_bai'], 'that_bai' => ['thanh_cong'], 'thanh_cong' => ['hoan_tien'], 'hoan_tien' => []];
            if (!in_array($newStatus, $allowed[$old] ?? [], true)) {
                throw new InvalidArgumentException('Không thể chuyển giao dịch từ "' . admin_status_label($old) . '" sang "' . admin_status_label($newStatus) . '".');
            }
            $bookingId = (int) $payment['ma_dat_ve_id'];
            $booking = admin_fetch_one('SELECT ma_dat_ve, ma_nguoi_dung, trang_thai FROM dat_ve WHERE ma_dat_ve_id = ? FOR UPDATE', 'i', [$bookingId]);
            if (!$booking) {
                throw new InvalidArgumentException('Không tìm thấy đơn đặt vé liên kết với giao dịch này.');
            }
            if ($newStatus === 'thanh_cong' && in_array($booking['trang_thai'], ['da_huy', 'hoan_tien'], true)) {
                throw new InvalidArgumentException('Đơn đã hủy hoặc đã hoàn tiền, không thể xác nhận thu tiền.');
            }
            if ($newStatus === 'thanh_cong'
                && (int) admin_scalar("SELECT COUNT(*) FROM thanh_toan WHERE ma_dat_ve_id = ? AND trang_thai = 'thanh_cong' AND ma_thanh_toan <> ?", 'ii', [$bookingId, $paymentId]) > 0) {
                throw new InvalidArgumentException('Đơn này đã có giao dịch thu tiền thành công khác.');
            }
            $method = admin_payment_method_key((string) $payment['phuong_thuc']);
            $reference = admin_post_string('ma_giao_dich', 100);
            if ($reference === '') {
                $reference = (string) $payment['ma_giao_dich'];
            }
            if ($newStatus === 'thanh_cong' && ($method === null || $methods[$method]['needs_reference']) && $reference === '') {
                $reference = 'TN-XN-' . $booking['ma_dat_ve'] . '-' . date('YmdHis');
            }
            if ($newStatus === 'hoan_tien' && $note === '') {
                throw new InvalidArgumentException('Hãy nhập lý do hoàn tiền để lưu đối soát.');
            }
            $fullNote = trim(($payment['ghi_chu'] ? $payment['ghi_chu'] . ' | ' : '') . $_SESSION['account']['name'] . ': ' . ($note !== '' ? $note : admin_status_label($newStatus)));
            admin_exec(
                "UPDATE thanh_toan SET trang_thai = ?, ma_giao_dich = NULLIF(?, ''), ghi_chu = ?, thoi_gian = NOW() WHERE ma_thanh_toan = ?",
                'sssi',
                [$newStatus, $reference, mb_substr($fullNote, 0, 2000, 'UTF-8'), $paymentId]
            );
            if ($newStatus === 'thanh_cong') {
                admin_exec("UPDATE dat_ve SET trang_thai = 'da_thanh_toan' WHERE ma_dat_ve_id = ?", 'i', [$bookingId]);
                admin_exec("UPDATE chi_tiet_ve SET trang_thai = 'da_xac_nhan' WHERE ma_dat_ve_id = ? AND trang_thai = 'giu_cho'", 'i', [$bookingId]);
                admin_exec(
                    "UPDATE thanh_toan SET trang_thai = 'that_bai', ghi_chu = CONCAT(COALESCE(ghi_chu, ''), ' | Đóng giao dịch trùng')
                     WHERE ma_dat_ve_id = ? AND trang_thai = 'cho_thanh_toan' AND ma_thanh_toan <> ?",
                    'ii',
                    [$bookingId, $paymentId]
                );
            } elseif ($newStatus === 'hoan_tien') {
                admin_exec("UPDATE dat_ve SET trang_thai = 'hoan_tien' WHERE ma_dat_ve_id = ?", 'i', [$bookingId]);
                admin_exec("UPDATE chi_tiet_ve SET trang_thai = 'da_huy' WHERE ma_dat_ve_id = ?", 'i', [$bookingId]);
                foreach (admin_fetch_all('SELECT DISTINCT ma_chuyen FROM chi_tiet_ve WHERE ma_dat_ve_id = ?', 'i', [$bookingId]) as $trip) {
                    admin_sync_trip_availability((int) $trip['ma_chuyen']);
                }
            }
            admin_payment_history($bookingId, $reference !== '' ? $reference : null, $payment['phuong_thuc'], $old, $newStatus, $payment['so_tien'], $note);
            $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
            if ($notificationTable && $notificationTable->num_rows > 0) {
                $customerId = (int) ($booking['ma_nguoi_dung'] ?? 0);
                if ($customerId > 0) {
                    if ($newStatus === 'thanh_cong') {
                        $notificationType = 'thanh_toan';
                        $notificationTitle = 'Thanh toán thành công';
                        $notificationContent = 'Thanh toán cho vé ' . $booking['ma_dat_ve'] . ' đã được nhân viên xác nhận thành công.';
                    } elseif ($newStatus === 'that_bai') {
                        $notificationType = 'that_bai';
                        $notificationTitle = 'Thanh toán thất bại';
                        $notificationContent = 'Thanh toán cho vé ' . $booking['ma_dat_ve'] . ' chưa được xác nhận';
                        $notificationContent .= $note !== '' ? ': ' . $note : '.';
                    } elseif ($newStatus === 'hoan_tien') {
                        $notificationType = 'thong_bao';
                        $notificationTitle = 'Hoàn tiền vé đã được ghi nhận';
                        $notificationContent = 'Nhân viên đã ghi nhận hoàn tiền cho vé ' . $booking['ma_dat_ve']
                            . ': ' . admin_money((float) $payment['so_tien']) . '.';
                        if ($note !== '') {
                            $notificationContent .= ' Lý do: ' . $note;
                        }
                    } else {
                        $notificationType = null;
                        $notificationTitle = '';
                        $notificationContent = '';
                    }
                    if ($notificationType !== null) {
                        $notificationContent = mb_substr($notificationContent, 0, 500, 'UTF-8');
                        $notificationStmt = $conn->prepare(
                            "INSERT INTO thong_bao_khach_hang
                             (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                             VALUES (?, ?, ?, ?, 'TaiKhoan.php?tab=ve')"
                        );
                        $notificationStmt->bind_param(
                            'isss',
                            $customerId,
                            $notificationType,
                            $notificationTitle,
                            $notificationContent
                        );
                        $notificationStmt->execute();
                        $notificationStmt->close();
                    }
                }
            }
            $conn->commit();
            admin_log('payment.' . $newStatus, 'dat_ve', $booking['ma_dat_ve'], admin_status_label($old) . ' → ' . admin_status_label($newStatus) . ($note !== '' ? ' · ' . $note : ''));
            admin_flash('success', 'Đã cập nhật giao dịch của đơn ' . $booking['ma_dat_ve'] . '.');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    } catch (InvalidArgumentException $exception) {
        try {
            $conn->rollback();
        } catch (Throwable $ignore) {
        }
        admin_flash('error', $exception->getMessage());
    } catch (Throwable $exception) {
        try {
            $conn->rollback();
        } catch (Throwable $ignore) {
        }
        error_log('Admin payment operation failed: ' . $exception->getMessage());
        admin_flash('error', 'Không thể lưu giao dịch. Vui lòng kiểm tra dữ liệu rồi thử lại.');
    }
    admin_redirect('payments.php');
}

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 100, 'UTF-8')) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) && in_array($_GET['status'], $statuses, true) ? $_GET['status'] : '';
$like = '%' . $search . '%';
$payments = admin_fetch_all(
    "SELECT tt.*, dv.ma_dat_ve, dv.ten_khach_hang, dv.sdt_khach_hang, dv.trang_thai AS trang_thai_don
     FROM thanh_toan tt INNER JOIN dat_ve dv ON dv.ma_dat_ve_id = tt.ma_dat_ve_id
     WHERE (? = '' OR dv.ma_dat_ve LIKE ? OR tt.ma_giao_dich LIKE ? OR dv.ten_khach_hang LIKE ? OR dv.sdt_khach_hang LIKE ?)
       AND (? = '' OR tt.trang_thai = ?)
     ORDER BY tt.thoi_gian DESC LIMIT 100",
    'sssssss',
    [$search, $like, $like, $like, $like, $statusFilter, $statusFilter]
);

// Tổng tiền đã thu, tách tiền mặt và không dùng tiền mặt.
$cashValues = [$methods['tien_mat']['code'], $methods['tien_mat']['enum']];
$totals = admin_fetch_one(
    "SELECT COALESCE(SUM(so_tien), 0) AS tong,
            COALESCE(SUM(CASE WHEN phuong_thuc IN (?, ?) THEN so_tien ELSE 0 END), 0) AS tien_mat,
            COALESCE(SUM(CASE WHEN DATE(thoi_gian) = CURDATE() THEN so_tien ELSE 0 END), 0) AS hom_nay
     FROM thanh_toan WHERE trang_thai = 'thanh_cong'",
    'ss',
    $cashValues
) ?: ['tong' => 0, 'tien_mat' => 0, 'hom_nay' => 0];
$refunded = (float) admin_scalar("SELECT COALESCE(SUM(so_tien), 0) FROM thanh_toan WHERE trang_thai = 'hoan_tien'");
$waiting = (int) admin_scalar("SELECT COUNT(*) FROM thanh_toan WHERE trang_thai = 'cho_thanh_toan'");

$recordCode = isset($_GET['record']) && is_string($_GET['record']) ? mb_substr($_GET['record'], 0, 30, 'UTF-8') : '';
$activePage = 'payments';
$pageTitle = 'Quản lý thanh toán';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="metric-grid">
    <div class="metric"><span>Tổng đã thu</span><strong><?= admin_e(admin_money($totals['tong'])) ?></strong><small>Giao dịch thành công</small></div>
    <div class="metric"><span>Tiền mặt</span><strong><?= admin_e(admin_money($totals['tien_mat'])) ?></strong><small>Không dùng tiền mặt: <?= admin_e(admin_money((float) $totals['tong'] - (float) $totals['tien_mat'])) ?></small></div>
    <div class="metric"><span>Thu hôm nay</span><strong><?= admin_e(admin_money($totals['hom_nay'])) ?></strong><small>Theo ngày hiện tại</small></div>
    <div class="metric <?= $waiting > 0 ? 'metric-warn' : '' ?>"><span>Chờ thanh toán</span><strong><?= $waiting ?></strong><small>Đã hoàn tiền: <?= admin_e(admin_money($refunded)) ?></small></div>
</div>

<?php if ($waiting > 0): ?>
<section class="card" role="status" aria-live="polite">
    <div class="card-head">
        <h2>Có khách vừa xác nhận thanh toán</h2>
        <span class="status"><?= $waiting ?> yêu cầu chờ xác nhận</span>
    </div>
    <form method="post" action="payments.php" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <div class="grid-3">
            <label>Mã giao dịch chung (nếu có)
                <input name="bulk_ma_giao_dich" maxlength="100" placeholder="Để trống để giữ mã từng giao dịch">
            </label>
            <label>Ghi chú chung
                <input name="bulk_note" maxlength="255" placeholder="Ví dụ: Đã đối soát tiền vào tài khoản">
            </label>
        </div>
        <div class="form-actions">
            <a class="button button-light" href="payments.php?status=cho_thanh_toan">Xem các yêu cầu chờ duyệt</a>
            <button class="button button-light" type="submit" name="action" value="bulk_wait"
                    onclick="return confirm('Giữ nguyên <?= $waiting ?> giao dịch ở trạng thái chờ xác nhận để kiểm tra lại?');">
                Chưa nhận tiền - để nguyên
            </button>
            <button class="button button-primary" type="submit" name="action" value="bulk_confirm"
                    onclick="return confirm('Xác nhận ĐÃ nhận tiền cho toàn bộ <?= $waiting ?> giao dịch đang chờ?');">
                Đã nhận tiền - cập nhật toàn bộ
            </button>
        </div>
    </form>
</section>
<script>
    window.setTimeout(function () { window.location.reload(); }, 30000);
</script>
<?php endif; ?>

<section class="card">
    <div class="card-head"><h2>Ghi nhận thanh toán cho đơn</h2></div>
    <form method="post" action="payments.php" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="record">
        <div class="grid-3">
            <label>Mã đặt vé<input name="ma_dat_ve" maxlength="30" required placeholder="VD: QV3F9A12BC" value="<?= admin_e($recordCode) ?>"></label>
            <label>Phương thức
                <select name="phuong_thuc"><?php foreach ($methods as $key => $method): ?><option value="<?= admin_e($key) ?>"><?= admin_e($method['label']) ?></option><?php endforeach; ?></select>
            </label>
            <label>Mã giao dịch (tự tạo nếu để trống)<input name="ma_giao_dich" maxlength="100" placeholder="Tự tạo nếu để trống"></label>
        </div>
        <p class="muted small">Số tiền lấy theo thành tiền của đơn. Đơn được chuyển sang "đã thanh toán" và vé giữ chỗ được xác nhận.</p>
        <div class="form-actions"><button class="button button-primary" type="submit">Xác nhận đã thu tiền</button></div>
    </form>
</section>

<section class="card">
    <form class="filter-form" method="get" action="payments.php">
        <div class="field grow"><label for="q">Tìm mã vé, mã giao dịch, tên hoặc số điện thoại</label><input id="q" name="q" value="<?= admin_e($search) ?>"></div>
        <div class="field"><label for="status">Trạng thái</label>
            <select id="status" name="status"><option value="">Tất cả</option><?php foreach ($statuses as $option): ?><option value="<?= admin_e($option) ?>" <?= $statusFilter === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option><?php endforeach; ?></select>
        </div>
        <button class="button button-primary" type="submit">Lọc</button><a class="button button-light" href="payments.php">Xóa lọc</a>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Giao dịch (100 mới nhất)</h2><span class="status"><?= count($payments) ?> giao dịch</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Đơn / khách</th><th>Phương thức</th><th class="text-right">Số tiền</th><th>Mã giao dịch</th><th>Thời gian</th><th>Trạng thái</th><th>Cập nhật</th></tr></thead>
        <tbody>
        <?php if (!$payments): ?><tr><td colspan="7" class="empty-state">Không có giao dịch.</td></tr><?php endif; ?>
        <?php foreach ($payments as $payment): $next = ['cho_thanh_toan' => ['thanh_cong', 'that_bai'], 'that_bai' => ['thanh_cong'], 'thanh_cong' => ['hoan_tien']][$payment['trang_thai']] ?? []; ?>
            <tr>
                <td><a href="../bookings/bookings.php?view=<?= (int) $payment['ma_dat_ve_id'] ?>#detail"><strong><?= admin_e($payment['ma_dat_ve']) ?></strong></a><br><span class="muted small"><?= admin_e($payment['ten_khach_hang']) ?> · <?= admin_e($payment['sdt_khach_hang']) ?></span></td>
                <td><?= admin_e(admin_payment_method_label($payment['phuong_thuc'])) ?></td>
                <td class="text-right nowrap"><?= admin_e(admin_money($payment['so_tien'])) ?></td>
                <td><?= admin_e($payment['ma_giao_dich'] ?: '—') ?></td>
                <td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($payment['thoi_gian']))) ?></td>
                <td><span class="<?= admin_e(admin_status_class($payment['trang_thai'])) ?>"><?= admin_e(admin_status_label($payment['trang_thai'])) ?></span></td>
                <td>
                    <?php if (!$next): ?><span class="muted small">Đã kết thúc</span><?php else: ?>
                    <details class="payment-update">
                        <summary>Cập nhật</summary>
                        <form class="payment-update-form" method="post" action="payments.php" onsubmit="return confirm('Cập nhật giao dịch này?');">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                            <input type="hidden" name="action" value="update">
                            <input type="hidden" name="payment_id" value="<?= (int) $payment['ma_thanh_toan'] ?>">
                            <label>
                                Trạng thái mới
                                <select name="status" aria-label="Trạng thái mới">
                                    <?php foreach ($next as $option): ?>
                                        <option value="<?= admin_e($option) ?>"><?= admin_e(admin_status_label($option)) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </label>
                            <label>
                                Mã giao dịch
                                <input name="ma_giao_dich" maxlength="100" placeholder="Nếu có" value="<?= admin_e($payment['ma_giao_dich'] ?? '') ?>">
                            </label>
                            <label>
                                Ghi chú
                                <input name="note" maxlength="255" placeholder="Lý do hoàn tiền">
                            </label>
                            <button class="button button-primary button-small" type="submit">Lưu</button>
                        </form>
                    </details>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
