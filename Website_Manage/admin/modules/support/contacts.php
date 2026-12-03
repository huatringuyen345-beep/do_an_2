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

    if (!$contactId || !admin_valid_enum($newStatus, $contactStatuses)) {
        admin_flash('error', 'Thông tin phản hồi không hợp lệ.');
        admin_redirect('contacts.php');
    }
    if ($newStatus === 'da_phan_hoi' && $replyContent === '') {
        admin_flash('error', 'Nhập nội dung phản hồi trước khi đánh dấu đã phản hồi.');
        admin_redirect('contacts.php');
    }

    try {
        $staffId = (int) $_SESSION['account']['id'];
        $responseAt = in_array($newStatus, ['da_phan_hoi', 'dong'], true) ? date('Y-m-d H:i:s') : null;
        $statement = $conn->prepare(
            'UPDATE lien_he SET trang_thai = ?, noi_dung_phan_hoi = ?, ma_nguoi_xu_ly = ?, ngay_phan_hoi = ? WHERE ma_lien_he = ?'
        );
        $statement->bind_param('ssisi', $newStatus, $replyContent, $staffId, $responseAt, $contactId);
        $statement->execute();
        $statement->close();
        admin_log('contact.update', 'lien_he', $contactId, 'Trạng thái → ' . $newStatus);
        admin_flash('success', 'Đã lưu trạng thái và nội dung xử lý liên hệ.');
    } catch (mysqli_sql_exception $databaseError) {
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
    <section class="card">
        <div class="card-head">
            <div><h2><?= admin_e($contact['tieu_de']) ?></h2><span class="muted small"><?php if (strpos((string)$contact['tieu_de'], 'Yêu cầu hủy vé') === 0): ?>Yêu cầu hủy vé / xem xét hoàn tiền · <?php endif; ?>Gửi <?= admin_e(date('d/m/Y H:i', strtotime($contact['ngay_gui']))) ?> · xử lý: <?= admin_e($contact['nhan_vien'] ?: 'Chưa phân công') ?></span></div>
            <span class="<?= admin_e(admin_status_class($contact['trang_thai'])) ?>"><?= admin_e(admin_status_label($contact['trang_thai'])) ?></span>
        </div>
        <div class="grid-2">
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
                <div class="form-actions"><button class="button button-primary" type="submit">Lưu xử lý</button></div>
            </form>
        </div>
    </section>
<?php endforeach; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
