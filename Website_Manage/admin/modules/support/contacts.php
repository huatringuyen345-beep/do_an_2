<?php
/*
 * Chăm sóc khách hàng: xem liên hệ, phản hồi và cập nhật trạng thái xử lý.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('lien_he');

$contactStatuses = ['moi', 'dang_xu_ly', 'da_phan_hoi', 'dong'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $contactId = filter_var($_POST['contact_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = admin_post_string('status', 30);
    $replyContent = admin_post_string('reply', 5000);
    $action = admin_post_string('action', 30);

    if (!$contactId || !admin_valid_enum($newStatus, $contactStatuses)) {
        admin_flash('error', 'Thông tin phản hồi không hợp lệ.');
        admin_redirect('contacts.php');
    }
    if ($newStatus === 'da_phan_hoi' && $replyContent === '') {
        admin_flash('error', 'Nhập nội dung phản hồi trước khi đánh dấu đã phản hồi.');
        admin_redirect('contacts.php#contact-' . $contactId);
    }

    try {
        $staffId = (int) $_SESSION['account']['id'];
        $responseAt = in_array($newStatus, ['da_phan_hoi', 'dong'], true) ? date('Y-m-d H:i:s') : null;
        $contactRow = admin_fetch_one(
            'SELECT ma_lien_he, ma_nguoi_dung, tieu_de, noi_dung FROM lien_he WHERE ma_lien_he = ?',
            'i',
            [$contactId]
        );
        if (!$contactRow) {
            throw new InvalidArgumentException('Không tìm thấy liên hệ.');
        }

        $cancellationResult = null;
        if (str_starts_with((string)$contactRow['tieu_de'], 'Yêu cầu hủy vé') && in_array($action, ['approve_cancel', 'reject_cancel'], true)) {
            if (!preg_match('/Mã vé:\s*([A-Z0-9_-]+)/iu', (string)$contactRow['noi_dung'], $matches)) {
                throw new InvalidArgumentException('Liên hệ hủy vé không chứa mã vé hợp lệ.');
            }
            $bookingCode = strtoupper(trim($matches[1]));
            $booking = admin_fetch_one(
                'SELECT ma_dat_ve_id, ma_dat_ve, ma_nguoi_dung, trang_thai FROM dat_ve WHERE ma_dat_ve = ?',
                's',
                [$bookingCode]
            );
            if (!$booking) {
                throw new InvalidArgumentException('Không tìm thấy vé ' . $bookingCode . '.');
            }
            if ((int)$booking['ma_nguoi_dung'] !== (int)$contactRow['ma_nguoi_dung']) {
                throw new InvalidArgumentException('Mã vé không thuộc tài khoản đã gửi yêu cầu.');
            }
            if ($action === 'approve_cancel') {
                if (in_array($booking['trang_thai'], ['da_huy', 'hoan_tien'], true)) {
                    throw new InvalidArgumentException('Vé đã được hủy hoặc hoàn tiền trước đó.');
                }
                $conn->begin_transaction();
                $bookingPayments = admin_fetch_all(
                    'SELECT ma_thanh_toan, ma_giao_dich, phuong_thuc, trang_thai, so_tien
                     FROM thanh_toan WHERE ma_dat_ve_id = ?',
                    'i',
                    [(int)$booking['ma_dat_ve_id']]
                );
                $hasSuccessfulPayment = false;
                foreach ($bookingPayments as $payment) {
                    if ($payment['trang_thai'] === 'thanh_cong') {
                        $hasSuccessfulPayment = true;
                        admin_exec(
                            "UPDATE thanh_toan SET trang_thai = 'hoan_tien', ghi_chu = CONCAT(COALESCE(ghi_chu,''), ' | Hủy vé được duyệt bởi nhân viên') WHERE ma_thanh_toan = ?",
                            'i',
                            [(int)$payment['ma_thanh_toan']]
                        );
                        admin_payment_history(
                            (int)$booking['ma_dat_ve_id'],
                            $payment['ma_giao_dich'],
                            $payment['phuong_thuc'],
                            'thanh_cong',
                            'hoan_tien',
                            (float)$payment['so_tien'],
                            'Yêu cầu hủy vé được duyệt'
                        );
                    } elseif ($payment['trang_thai'] === 'cho_thanh_toan') {
                        admin_exec(
                            "UPDATE thanh_toan SET trang_thai = 'that_bai', ghi_chu = CONCAT(COALESCE(ghi_chu,''), ' | Hủy vé được duyệt bởi nhân viên') WHERE ma_thanh_toan = ?",
                            'i',
                            [(int)$payment['ma_thanh_toan']]
                        );
                        admin_payment_history(
                            (int)$booking['ma_dat_ve_id'],
                            $payment['ma_giao_dich'],
                            $payment['phuong_thuc'],
                            'cho_thanh_toan',
                            'that_bai',
                            (float)$payment['so_tien'],
                            'Yêu cầu hủy vé được duyệt'
                        );
                    }
                }
                $cancelledStatus = $hasSuccessfulPayment ? 'hoan_tien' : 'da_huy';
                admin_exec("UPDATE dat_ve SET trang_thai = ? WHERE ma_dat_ve_id = ?", 'si', [$cancelledStatus, (int)$booking['ma_dat_ve_id']]);
                admin_exec("UPDATE chi_tiet_ve SET trang_thai = 'da_huy' WHERE ma_dat_ve_id = ?", 'i', [(int)$booking['ma_dat_ve_id']]);
                $trips = admin_fetch_all('SELECT DISTINCT ma_chuyen FROM chi_tiet_ve WHERE ma_dat_ve_id = ?', 'i', [(int)$booking['ma_dat_ve_id']]);
                foreach ($trips as $trip) {
                    admin_sync_trip_availability((int)$trip['ma_chuyen']);
                }
                $replyContent = trim(($replyContent !== '' ? $replyContent . "\n" : '')
                    . 'Kết quả: Đã duyệt hủy vé ' . $bookingCode . '. '
                    . ($hasSuccessfulPayment ? 'Giao dịch đã thanh toán đã chuyển sang trạng thái hoàn tiền.' : 'Không có giao dịch đã thanh toán cần hoàn tiền.'));
                $newStatus = 'dong';
                $cancellationResult = 'approved';
            } else {
                $replyContent = trim(($replyContent !== '' ? $replyContent . "\n" : '') . 'Kết quả: Từ chối yêu cầu hủy vé ' . $bookingCode . '. Vé vẫn có hiệu lực.');
                $newStatus = 'dong';
                $cancellationResult = 'rejected';
            }

            $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
            if ($notificationTable && $notificationTable->num_rows > 0) {
                $notificationType = $cancellationResult === 'approved' ? 'that_bai' : 'thong_bao';
                $notificationTitle = $cancellationResult === 'approved' ? 'Yêu cầu hủy vé được duyệt' : 'Yêu cầu hủy vé bị từ chối';
                $notificationContent = $cancellationResult === 'approved'
                    ? 'Vé ' . $bookingCode . ' đã được nhân viên duyệt hủy.'
                    : 'Yêu cầu hủy vé ' . $bookingCode . ' đã bị từ chối. Vé vẫn có hiệu lực.';
                if ($cancellationResult === 'approved' && $hasSuccessfulPayment) {
                    $notificationContent .= ' Giao dịch đã thanh toán đã chuyển sang trạng thái chờ hoàn tiền.';
                }
                $notificationStmt = $conn->prepare(
                    "INSERT INTO thong_bao_khach_hang
                     (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                     VALUES (?, ?, ?, ?, 'TaiKhoan.php?tab=ve')"
                );
                $notificationStmt->bind_param(
                    'isss',
                    $contactRow['ma_nguoi_dung'],
                    $notificationType,
                    $notificationTitle,
                    $notificationContent
                );
                $notificationStmt->execute();
                $notificationStmt->close();
            }
        }

        $statement = $conn->prepare(
            'UPDATE lien_he SET trang_thai = ?, noi_dung_phan_hoi = ?, ma_nguoi_xu_ly = ?, ngay_phan_hoi = ? WHERE ma_lien_he = ?'
        );
        $statement->bind_param('ssisi', $newStatus, $replyContent, $staffId, $responseAt, $contactId);
        $statement->execute();
        $statement->close();
        if ($cancellationResult === 'approved' && isset($conn) && $conn instanceof mysqli) {
            $conn->commit();
        }
        admin_log('contact.update', 'lien_he', $contactId, 'Trạng thái → ' . $newStatus . ($cancellationResult ? ' · hủy vé: ' . $cancellationResult : ''));
        admin_flash('success', $cancellationResult === 'approved'
            ? 'Đã duyệt hủy vé và cập nhật trạng thái vé.'
            : ($cancellationResult === 'rejected' ? 'Đã từ chối yêu cầu hủy vé.' : 'Đã lưu trạng thái và nội dung xử lý liên hệ.'));
    } catch (InvalidArgumentException $validationError) {
        if (isset($conn) && $conn instanceof mysqli && $conn->errno !== 0) {
            $conn->rollback();
        }
        admin_flash('error', $validationError->getMessage());
    } catch (mysqli_sql_exception $databaseError) {
        if (isset($conn) && $conn instanceof mysqli) {
            $conn->rollback();
        }
        error_log('Admin contact update failed: ' . $databaseError->getMessage());
        admin_flash('error', 'Không thể cập nhật liên hệ. Vui lòng thử lại.');
    }
    admin_redirect('contacts.php');
}

$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
if ($statusFilter !== '' && !admin_valid_enum($statusFilter, $contactStatuses)) {
    $statusFilter = '';
}
$statement = $conn->prepare(
    "SELECT lh.*, nd.ho_ten AS nhan_vien
     FROM lien_he lh LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = lh.ma_nguoi_xu_ly
     WHERE (? = '' OR lh.trang_thai = ?)
     ORDER BY FIELD(lh.trang_thai, 'moi', 'dang_xu_ly', 'da_phan_hoi', 'dong'), lh.ngay_gui DESC
     LIMIT 100"
);
$statement->bind_param('ss', $statusFilter, $statusFilter);
$statement->execute();
$contacts = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
$statement->close();

$activePage = 'contacts';
$pageTitle = 'Liên hệ khách hàng';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Hộp thư liên hệ</h2><p class="muted">Phân công người xử lý, ghi phản hồi và theo dõi trạng thái liên hệ.</p></div><span class="status"><?= count($contacts) ?> liên hệ</span></div>
<section class="card">
    <form class="filter-form" method="get" action="contacts.php">
        <div class="field"><label for="status">Trạng thái</label><select id="status" name="status"><option value="">Tất cả liên hệ</option><?php foreach ($contactStatuses as $statusOption): ?><option value="<?= admin_e($statusOption) ?>" <?= $statusFilter === $statusOption ? 'selected' : '' ?>><?= admin_e(admin_status_label($statusOption)) ?></option><?php endforeach; ?></select></div>
        <button class="button button-primary" type="submit">Lọc</button><a class="button button-light" href="contacts.php">Xóa lọc</a>
    </form>
</section>
<?php if (!$contacts): ?><section class="card empty-state">Chưa có liên hệ khách hàng.</section><?php endif; ?>
<?php foreach ($contacts as $contact): ?>
    <?php $contactIsOpen = in_array($contact['trang_thai'], ['moi', 'dang_xu_ly'], true); ?>
    <details id="contact-<?= (int) $contact['ma_lien_he'] ?>" class="card contact-card"<?= $contactIsOpen ? ' open' : '' ?>>
        <summary class="contact-card-summary">
            <div class="contact-card-heading">
                <h2><?= admin_e($contact['tieu_de']) ?></h2>
                <span class="muted small"><?php if (strpos((string)$contact['tieu_de'], 'Yêu cầu hủy vé') === 0): ?>Yêu cầu hủy vé / xem xét hoàn tiền · <?php endif; ?>Gửi <?= admin_e(date('d/m/Y H:i', strtotime($contact['ngay_gui']))) ?> · xử lý: <?= admin_e($contact['nhan_vien'] ?: 'Chưa phân công') ?></span>
            </div>
            <span class="<?= admin_e(admin_status_class($contact['trang_thai'])) ?>"><?= admin_e(admin_status_label($contact['trang_thai'])) ?></span>
        </summary>
        <div class="grid-2 contact-card-body">
            <div>
                <p><strong><?= admin_e($contact['ho_ten']) ?></strong></p>
                <p class="muted"><?= admin_e($contact['email'] ?: 'Không có email') ?><?php if (!empty($contact['so_dien_thoai'])): ?><br><?= admin_e($contact['so_dien_thoai']) ?><?php endif; ?></p>
                <div class="notice" style="white-space:pre-wrap"><?= admin_e($contact['noi_dung']) ?></div>
                <?php if ($contact['noi_dung_phan_hoi']): ?><p class="muted small">Phản hồi đã lưu (<?= admin_e($contact['ngay_phan_hoi'] ? date('d/m/Y H:i', strtotime($contact['ngay_phan_hoi'])) : 'chưa ghi ngày') ?>):</p><div class="notice notice-success" style="white-space:pre-wrap"><?= admin_e($contact['noi_dung_phan_hoi']) ?></div><?php endif; ?>
            </div>
            <form method="post" action="contacts.php" class="stack-form">
                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="contact_id" value="<?= (int) $contact['ma_lien_he'] ?>">
                <label>Nội dung phản hồi<textarea name="reply" maxlength="5000" placeholder="Nhập phản hồi cho khách hàng..."><?= admin_e($contact['noi_dung_phan_hoi'] ?? '') ?></textarea></label>
                <label>Trạng thái xử lý<select name="status"><?php foreach ($contactStatuses as $statusOption): ?><option value="<?= admin_e($statusOption) ?>" <?= $contact['trang_thai'] === $statusOption ? 'selected' : '' ?>><?= admin_e(admin_status_label($statusOption)) ?></option><?php endforeach; ?></select></label>
                <?php if (strpos((string)$contact['tieu_de'], 'Yêu cầu hủy vé') === 0): ?>
                    <div class="form-actions">
                        <button class="button button-danger button-small" type="submit" name="action" value="approve_cancel"
                                onclick="return confirm('Duyệt hủy vé này? Vé và ghế sẽ được nhả lại.');">
                            Duyệt hủy vé
                        </button>
                        <button class="button button-light button-small" type="submit" name="action" value="reject_cancel"
                                onclick="return confirm('Từ chối yêu cầu hủy vé này? Vé vẫn có hiệu lực.');">
                            Từ chối hủy vé
                        </button>
                    </div>
                <?php endif; ?>
                <div class="form-actions"><button class="button button-primary" type="submit">Lưu xử lý</button></div>
            </form>
        </div>
    </details>
<?php endforeach; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
