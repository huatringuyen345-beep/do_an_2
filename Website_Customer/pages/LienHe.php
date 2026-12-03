<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/data/loader.php';
require_once __DIR__ . '/../backend/controllers/LienHeController.php';

$pageTitle = 'Liên hệ';
$pageDesc  = 'Gửi câu hỏi hoặc góp ý đến đội ngũ Tài Nguyên qua biểu mẫu trực tuyến.';
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head contact-head">
    <div class="wrap">
        <span class="contact-eyebrow">TÀI NGUYÊN · LUÔN LẮNG NGHE</span>
        <h1>Chúng tôi có thể giúp gì cho bạn?</h1>
        <p>Gửi câu hỏi hoặc góp ý trực tiếp. Không cần cung cấp số điện thoại.</p>
    </div>
</section>

<section class="section contact-page">
    <div class="wrap contact-page-grid">
        <aside class="contact-info-card">
            <span class="contact-card-kicker">KẾT NỐI VỚI CHÚNG TÔI</span>
            <h2>Để lại lời nhắn, đội ngũ sẽ tiếp nhận</h2>
            <p class="contact-info-intro">Mọi câu hỏi và góp ý được chuyển đến bộ phận chăm sóc khách hàng để xem xét.</p>

            <ul class="contact-list">
                <li>
                    <?= icon('pin', 22) ?>
                    <div><strong>Văn phòng</strong><span><?= e($company['dia_chi']) ?></span></div>
                </li>
                <li>
                    <?= icon('mail', 22) ?>
                    <div><strong>Email</strong><a href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a></div>
                </li>
                <li>
                    <?= icon('clock', 22) ?>
                    <div><strong>Thời gian phục vụ</strong><span><?= e($company['gio_mo']) ?></span></div>
                </li>
            </ul>

            <iframe
                class="map"
                title="Bản đồ khu vực Bạc Liêu"
                loading="lazy"
                src="https://www.google.com/maps?q=B%E1%BA%A1c+Li%C3%AAu&amp;output=embed"
            ></iframe>
        </aside>

        <div class="contact-form-card" id="gui-tin">
            <?php if ($wasSubmitted && $requestType === 'lien_he'): ?>
                <div class="contact-success" role="status">
                    <?= icon('check-circle', 28) ?>
                    <div>
                        <h2>Đã gửi lời nhắn</h2>
                        <p>Cảm ơn bạn đã liên hệ. Yêu cầu đã được chuyển đến bộ phận chăm sóc khách hàng.</p>
                    </div>
                </div>
                <a class="btn btn-line" href="LienHe.php">Gửi lời nhắn khác</a>
            <?php else: ?>
                <span class="contact-card-kicker">BIỂU MẪU LIÊN HỆ</span>
                <h2>Gửi câu hỏi hoặc góp ý</h2>
                <p class="contact-form-intro">Các mục có dấu <span class="required">*</span> là bắt buộc. Số điện thoại không cần thiết.</p>

                <?php if ($errors && $requestType === 'lien_he'): ?>
                    <div class="alert alert-bad" role="alert">
                        <p style="font-weight:700;">Vui lòng kiểm tra lại thông tin:</p>
                        <ul>
                            <?php foreach ($errors as $detailedErrors): ?><li><?= e($detailedErrors) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="LienHe.php#gui-tin" class="contact-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="request_type" value="lien_he">
                    <div class="field">
                        <label for="ten">Họ và tên <span class="required">*</span></label>
                        <input type="text" id="ten" name="ten" autocomplete="name" maxlength="100"
                               placeholder="Ví dụ: Nguyễn Văn An"
                               value="<?= old('ten', $_SESSION['account']['name'] ?? '') ?>" required>
                    </div>
                    <div class="field">
                        <label for="email">Email <span class="contact-optional">(không bắt buộc)</span></label>
                        <input type="email" id="email" name="email" autocomplete="email" maxlength="150"
                               placeholder="ban@example.com"
                               value="<?= old('email', $_SESSION['account']['email'] ?? '') ?>">
                        <small>Nếu cung cấp email, chúng tôi có thể phản hồi trực tiếp cho bạn.</small>
                    </div>
                    <div class="field">
                        <label for="chu_de">Chủ đề <span class="required">*</span></label>
                        <select id="chu_de" name="chu_de" required>
                            <option value="">Chọn chủ đề cần hỗ trợ</option>
                            <option value="dat_ve" <?= (($_POST['chu_de'] ?? '') === 'dat_ve') ? 'selected' : '' ?>>Hỗ trợ đặt vé</option>
                            <option value="dich_vu" <?= (($_POST['chu_de'] ?? '') === 'dich_vu') ? 'selected' : '' ?>>Hỏi về dịch vụ</option>
                            <option value="gop_y" <?= (($_POST['chu_de'] ?? '') === 'gop_y') ? 'selected' : '' ?>>Góp ý chất lượng phục vụ</option>
                            <option value="khac" <?= (($_POST['chu_de'] ?? '') === 'khac') ? 'selected' : '' ?>>Khác</option>
                        </select>
                    </div>
                    <div class="field">
                        <label for="noi_dung">Nội dung <span class="required">*</span></label>
                        <textarea id="noi_dung" name="noi_dung" rows="6" maxlength="5000"
                                  placeholder="Hãy mô tả câu hỏi hoặc góp ý của bạn..." required><?= old('noi_dung') ?></textarea>
                    </div>
                    <button class="btn btn-y btn-lg contact-submit" type="submit">
                        <?= icon('mail', 18) ?> <span>Gửi lời nhắn</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
