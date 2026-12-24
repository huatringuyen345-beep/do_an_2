<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/controllers/DanhGiaController.php';

$pageTitle = 'Đánh giá khách hàng';
$pageDesc = 'Chia sẻ trải nghiệm và xem đánh giá của khách hàng về dịch vụ Tài Nguyên.';
$routes = [
    ['slug' => 'tp-hcm', 'ten' => 'TP. Hồ Chí Minh'],
    ['slug' => 'can-tho', 'ten' => 'Cần Thơ'],
    ['slug' => 'ca-mau', 'ten' => 'Cà Mau'],
    ['slug' => 'rach-gia', 'ten' => 'Rạch Giá'],
];

$reviews = [];
$reviewSummary = ['so_luong' => 0, 'diem_trung_binh' => 0.0];
$reviewLoadError = false;
if (isset($conn) && $conn instanceof mysqli) {
    try {
        $reviewModel = new DanhGiaModel($conn);
        $reviews = $reviewModel->layDanhGiaHienThi();
        $reviewSummary = $reviewModel->layTongQuanHienThi();
    } catch (mysqli_sql_exception $databaseError) {
        error_log('Customer reviews could not be loaded: ' . $databaseError->getMessage());
        $reviewLoadError = true;
    }
} else {
    $reviewLoadError = true;
}

include __DIR__ . '/../includes/header.php';
?>

<section class="review-hero">
    <div class="wrap review-hero-inner">
        <div>
            <p class="review-eyebrow">LẮNG NGHE TỪ KHÁCH HÀNG</p>
            <h1>Mỗi hành trình, một lời sẻ chia</h1>
            <p>Đánh giá của bạn giúp Tài Nguyên hoàn thiện dịch vụ và phục vụ tốt hơn trên mỗi chuyến đi.</p>
            <a class="review-hero-button" href="#gui-danh-gia">Gửi đánh giá <span aria-hidden="true">&rarr;</span></a>
        </div>
        <div class="review-summary" aria-label="Điểm đánh giá khách hàng">
            <span class="review-summary-score"><?= $reviewSummary['so_luong'] ? number_format($reviewSummary['diem_trung_binh'], 1) : '—' ?></span>
            <span class="review-stars" aria-label="<?= $reviewSummary['so_luong'] ? number_format($reviewSummary['diem_trung_binh'], 1) . ' trên 5 sao' : 'Chưa có điểm đánh giá' ?>">
                <?= $reviewSummary['so_luong'] ? str_repeat('★', (int) round($reviewSummary['diem_trung_binh'])) . str_repeat('☆', 5 - (int) round($reviewSummary['diem_trung_binh'])) : '☆☆☆☆☆' ?>
            </span>
            <span class="review-summary-count"><?= number_format($reviewSummary['so_luong']) ?> đánh giá đã duyệt</span>
        </div>
    </div>
</section>

<section class="review-section">
    <div class="wrap review-layout">
        <div class="review-list-column">
            <div class="review-section-heading">
                <div><p class="review-kicker">TRẢI NGHIỆM THỰC TẾ</p><h2>Khách hàng nói gì?</h2></div>
                <span><?= number_format($reviewSummary['so_luong']) ?> đánh giá</span>
            </div>

            <?php if ($reviewLoadError): ?>
                <div class="review-empty review-error" role="alert">Chưa thể tải đánh giá lúc này. Vui lòng thử lại sau.</div>
            <?php elseif (!$reviews): ?>
                <div class="review-empty">
                    <span class="review-empty-icon" aria-hidden="true">★</span>
                    <h3>Chưa có đánh giá được hiển thị</h3>
                    <p>Hãy là người đầu tiên chia sẻ trải nghiệm của bạn với Tài Nguyên.</p>
                </div>
            <?php else: ?>
                <div class="review-list">
                    <?php foreach ($reviews as $review): ?>
                        <?php $rating = (int) $review['so_sao']; ?>
                        <article class="review-card">
                            <div class="review-card-head">
                                <span class="review-avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr($review['ho_ten'], 0, 1, 'UTF-8'), 'UTF-8')) ?></span>
                                <div class="review-author">
                                    <h3><?= e($review['ho_ten']) ?></h3>
                                    <time datetime="<?= e(date('Y-m-d', strtotime($review['ngay_gui']))) ?>"><?= e(date('d/m/Y', strtotime($review['ngay_gui']))) ?></time>
                                </div>
                                <span class="review-stars review-card-stars" aria-label="<?= $rating ?> trên 5 sao"><?= str_repeat('★', $rating) . str_repeat('☆', 5 - $rating) ?></span>
                            </div>
                            <p><?= nl2br(e($review['noi_dung'])) ?></p>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <aside class="review-form-card" id="gui-danh-gia">
            <p class="review-kicker">CHIA SẺ Ý KIẾN</p>
            <h2>Gửi đánh giá của bạn</h2>
            <p class="review-form-intro">Đánh giá sẽ được đội ngũ xem xét trước khi hiển thị công khai.</p>

            <?php if ($reviewSuccess): ?>
                <div class="review-success" role="status"><?= icon('check-circle', 22) ?><span><?= e($reviewSuccess) ?></span></div>
            <?php endif; ?>
            <?php if ($reviewErrors): ?>
                <div class="review-errors" role="alert">
                    <strong>Vui lòng kiểm tra lại:</strong>
                    <ul><?php foreach ($reviewErrors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>

            <?php if ($reviewLoadError): ?>
                <div class="review-errors" role="alert">Biểu mẫu chưa thể nhận đánh giá lúc này. Vui lòng thử lại sau.</div>
            <?php else: ?>
            <form method="post" action="DanhGia.php#gui-danh-gia" class="review-form">
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <div class="review-trap" aria-hidden="true">
                    <label for="website">Website</label>
                    <input type="text" id="website" name="website" tabindex="-1" aria-hidden="true" autocomplete="off">
                </div>
                <div class="field">
                    <label for="ho_ten">Họ và tên <span aria-hidden="true">*</span></label>
                    <input type="text" id="ho_ten" name="ho_ten" autocomplete="name" maxlength="100"
                           value="<?= old('ho_ten', $_SESSION['account']['name'] ?? '') ?>" required>
                </div>
                <fieldset class="review-rating-field">
                    <legend>Điểm đánh giá <span aria-hidden="true">*</span></legend>
                    <div class="review-rating-picker">
                        <?php for ($ratingOption = 1; $ratingOption <= 5; $ratingOption++): ?>
                            <label class="review-rating-choice">
                                <input type="radio" name="so_sao" value="<?= $ratingOption ?>" required <?= (string) ($_POST['so_sao'] ?? '') === (string) $ratingOption ? 'checked' : '' ?>>
                                <span aria-hidden="true">★</span><small><?= $ratingOption ?> sao</small>
                            </label>
                        <?php endfor; ?>
                    </div>
                </fieldset>
                <div class="field">
                    <label for="noi_dung">Nội dung đánh giá <span aria-hidden="true">*</span></label>
                    <textarea id="noi_dung" name="noi_dung" rows="5" minlength="10" maxlength="2000"
                              placeholder="Chia sẻ trải nghiệm chuyến đi hoặc dịch vụ của bạn..." required><?= old('noi_dung') ?></textarea>
                    <small>Từ 10 đến 2.000 ký tự. Không nhập thông tin nhạy cảm.</small>
                </div>
                <button class="btn btn-y btn-lg review-submit" type="submit">Gửi đánh giá</button>
                <p class="review-privacy">Tên và nội dung chỉ được công khai sau khi đánh giá được duyệt.</p>
            </form>
            <?php endif; ?>
        </aside>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
