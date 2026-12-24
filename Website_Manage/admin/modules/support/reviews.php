<?php
/*
 * Duyệt và ẩn đánh giá do khách hàng gửi.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('lien_he');

$reviewStatuses = ['cho_duyet', 'hien_thi', 'an'];
$reviewStatusLabels = [
    'cho_duyet' => 'Chờ duyệt',
    'hien_thi' => 'Đang hiển thị',
    'an' => 'Đã ẩn',
];
$reviewStatusClasses = [
    'cho_duyet' => 'status status-warn',
    'hien_thi' => 'status status-success',
    'an' => 'status status-danger',
];
$tableExists = admin_table_exists('danh_gia');
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
if ($statusFilter !== '' && !admin_valid_enum($statusFilter, $reviewStatuses)) {
    $statusFilter = '';
}

if ($tableExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $reviewId = filter_var($_POST['review_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $newStatus = admin_post_string('status', 30);

    if (!$reviewId || !admin_valid_enum($newStatus, $reviewStatuses)) {
        admin_flash('error', 'Thông tin đánh giá không hợp lệ.');
        admin_redirect('reviews.php');
    }

    try {
        $staffId = (int) $_SESSION['account']['id'];
        $statement = $conn->prepare(
            'UPDATE danh_gia
             SET trang_thai = ?, ma_nguoi_duyet = ?,
                 ngay_duyet = IF(? = \'hien_thi\', COALESCE(ngay_duyet, CURRENT_TIMESTAMP), NULL)
             WHERE ma_danh_gia = ? AND trang_thai <> ?'
        );
        $statement->bind_param('sisis', $newStatus, $staffId, $newStatus, $reviewId, $newStatus);
        $statement->execute();
        $updated = $statement->affected_rows > 0;
        $statement->close();

        if ($updated) {
            admin_log('review.moderate', 'danh_gia', $reviewId, 'Trạng thái → ' . $newStatus);
            admin_flash('success', 'Đã cập nhật trạng thái đánh giá.');
        } else {
            $check = $conn->prepare('SELECT 1 FROM danh_gia WHERE ma_danh_gia = ?');
            $check->bind_param('i', $reviewId);
            $check->execute();
            $exists = $check->get_result()->num_rows > 0;
            $check->close();
            admin_flash(
                $exists ? 'success' : 'error',
                $exists ? 'Đánh giá đã ở trạng thái này.' : 'Không tìm thấy đánh giá.'
            );
        }
    } catch (mysqli_sql_exception $databaseError) {
        error_log('Admin review moderation failed: ' . $databaseError->getMessage());
        admin_flash('error', 'Không thể cập nhật đánh giá. Vui lòng thử lại.');
    }

    $redirect = 'reviews.php';
    if ($statusFilter !== '') {
        $redirect .= '?status=' . rawurlencode($statusFilter);
    }
    admin_redirect($redirect);
}

$reviews = [];
if ($tableExists) {
    $statement = $conn->prepare(
        "SELECT ma_danh_gia, ho_ten, so_sao, noi_dung, trang_thai, ngay_gui
         FROM danh_gia
         WHERE (? = '' OR trang_thai = ?)
         ORDER BY FIELD(trang_thai, 'cho_duyet', 'hien_thi', 'an'), ngay_gui DESC
         LIMIT 100"
    );
    $statement->bind_param('ss', $statusFilter, $statusFilter);
    $statement->execute();
    $reviews = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
    $statement->close();
}

$activePage = 'reviews';
$pageTitle = 'Đánh giá khách hàng';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Đánh giá khách hàng</h2><p class="muted">Chỉ đánh giá được duyệt mới xuất hiện công khai trên website.</p></div>
    <span class="status"><?= count($reviews) ?> đánh giá</span>
</div>
<?php if (!$tableExists): ?>
    <div class="notice notice-error" role="alert">
        Database chưa có bảng <code>danh_gia</code> từ migration 013. Hãy sao lưu rồi chạy <code>database/migrations/013_customer_reviews.sql</code> và tải lại trang.
    </div>
<?php else: ?>
<section class="card">
    <form class="filter-form" method="get" action="reviews.php">
        <div class="field">
            <label for="status">Trạng thái</label>
            <select id="status" name="status">
                <option value="">Tất cả đánh giá</option>
                <?php foreach ($reviewStatuses as $statusOption): ?>
                    <option value="<?= admin_e($statusOption) ?>" <?= $statusFilter === $statusOption ? 'selected' : '' ?>><?= admin_e($reviewStatusLabels[$statusOption]) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <button class="button button-primary" type="submit">Lọc</button>
        <a class="button button-light" href="reviews.php">Xóa lọc</a>
        <a class="button button-light" href="<?= admin_e(admin_project_url('Website_Customer/pages/DanhGia.php')) ?>">Mở trang đánh giá</a>
    </form>
</section>
<?php if (!$reviews): ?>
    <section class="card empty-state">Chưa có đánh giá trong mục này.</section>
<?php endif; ?>
<?php foreach ($reviews as $review): ?>
    <section class="card">
        <div class="card-head">
            <div>
                <h2><?= admin_e($review['ho_ten']) ?></h2>
                <span class="muted small">Gửi <?= admin_e(date('d/m/Y H:i', strtotime($review['ngay_gui']))) ?> · <?= (int) $review['so_sao'] ?>/5 sao</span>
            </div>
            <span class="<?= admin_e($reviewStatusClasses[$review['trang_thai']]) ?>"><?= admin_e($reviewStatusLabels[$review['trang_thai']]) ?></span>
        </div>
        <div class="notice" style="white-space:pre-wrap"><?= admin_e($review['noi_dung']) ?></div>
        <form method="post" action="reviews.php<?= $statusFilter !== '' ? '?status=' . rawurlencode($statusFilter) : '' ?>" class="filter-form">
            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
            <input type="hidden" name="review_id" value="<?= (int) $review['ma_danh_gia'] ?>">
            <div class="field">
                <label for="status-<?= (int) $review['ma_danh_gia'] ?>">Trạng thái mới</label>
                <select id="status-<?= (int) $review['ma_danh_gia'] ?>" name="status">
                    <?php foreach ($reviewStatuses as $statusOption): ?>
                        <option value="<?= admin_e($statusOption) ?>" <?= $review['trang_thai'] === $statusOption ? 'selected' : '' ?>><?= admin_e($reviewStatusLabels[$statusOption]) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button class="button button-primary" type="submit">Lưu trạng thái</button>
        </form>
    </section>
<?php endforeach; ?>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
