<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/data/loader.php';
require_once __DIR__ . '/../backend/controllers/LienHeController.php';

$pageTitle = 'Hỗ trợ';
$pageDesc  = 'Gửi yêu cầu hủy vé, đề nghị xem xét hoàn tiền và tìm câu trả lời cho các câu hỏi thường gặp.';
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head support-head">
    <div class="wrap">
        <span class="support-eyebrow">TRUNG TÂM HỖ TRỢ TÀI NGUYÊN</span>
        <h1>Chúng tôi sẵn sàng hỗ trợ</h1>
        <p>Gửi yêu cầu trực tuyến, đội ngũ sẽ tiếp nhận và phản hồi qua email. Không cần số điện thoại.</p>
    </div>
</section>

<section class="section support-payments" id="thanh-toan">
    <div class="wrap">
        <div class="support-section-heading">
            <div>
                <span class="support-kicker">THANH TOÁN</span>
                <h2>Các hình thức thanh toán</h2>
                <p>Chọn hình thức phù hợp khi đặt vé trực tuyến.</p>
            </div>
        </div>
        <div class="pay-cards">
            <?php foreach ($payments as $p): ?>
                <article class="support-payment-card">
                    <span class="support-payment-icon"><?= icon($p['icon'], 28) ?></span>
                    <h3><?= e($p['ten']) ?></h3>
                    <p><?= e($p['mota']) ?></p>
                </article>
            <?php endforeach; ?>
            <?php if (!$payments): ?>
                <p class="empty">Thông tin thanh toán hiện chưa được cập nhật.</p>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section support-request-section" id="doi-huy">
    <div class="wrap support-request-layout">
        <aside class="support-policy-card">
            <span class="support-kicker">ĐỔI / HỦY VÉ</span>
            <h2>Gửi yêu cầu để được kiểm tra</h2>
            <p>Điều kiện hủy và hoàn tiền phụ thuộc vào trạng thái vé, thời điểm khởi hành và chính sách áp dụng cho chuyến.</p>
            <ol class="support-steps">
                <li><span>01</span><div><strong>Gửi mã vé và lý do</strong><small>Cho chúng tôi biết bạn không thể tiếp tục chuyến đi.</small></div></li>
                <li><span>02</span><div><strong>Bộ phận quản trị xem xét</strong><small>Nhân viên kiểm tra vé và điều kiện hoàn tiền.</small></div></li>
                <li><span>03</span><div><strong>Nhận phản hồi qua email</strong><small>Yêu cầu chỉ được xác nhận sau khi được xử lý.</small></div></li>
            </ol>
            <div class="support-refund-note">
                <?= icon('info', 20) ?>
                <p>Gửi yêu cầu không đồng nghĩa vé đã được hủy hoặc tiền đã được hoàn. Kết quả sẽ do nhân viên xác nhận.</p>
            </div>
        </aside>

        <div class="support-form-card" id="yeu-cau-huy">
            <?php if ($wasSubmitted && $requestType === 'huy_ve'): ?>
                <div class="contact-success" role="status">
                    <?= icon('check-circle', 28) ?>
                    <div>
                        <h2>Đã chuyển yêu cầu đến bộ phận quản trị</h2>
                        <p>Nhân viên sẽ kiểm tra mã vé, lý do và điều kiện áp dụng rồi phản hồi qua email bạn đã cung cấp.</p>
                    </div>
                </div>
                <a class="btn btn-line" href="HoTro.php#doi-huy">Gửi yêu cầu khác</a>
            <?php else: ?>
                <span class="support-kicker">BIỂU MẪU YÊU CẦU</span>
                <h2>Hủy vé / xem xét hoàn tiền</h2>
                <p class="support-form-intro">Vui lòng nhập chính xác thông tin trên vé. Không cần nhập số điện thoại.</p>

                <?php if ($errors && $requestType === 'huy_ve'): ?>
                    <div class="alert alert-bad" role="alert">
                        <p style="font-weight:700;">Vui lòng kiểm tra lại thông tin:</p>
                        <ul>
                            <?php foreach ($errors as $detailedErrors): ?><li><?= e($detailedErrors) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="post" action="HoTro.php#yeu-cau-huy" class="support-request-form">
                    <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                    <input type="hidden" name="request_type" value="huy_ve">
                    <div class="field">
                        <label for="ma_ve">Mã vé <span class="required">*</span></label>
                        <input type="text" id="ma_ve" name="ma_ve" maxlength="60" autocomplete="off"
                               placeholder="Nhập mã vé trên xác nhận đặt chỗ" value="<?= old('ma_ve') ?>" required>
                    </div>
                    <div class="support-form-row">
                        <div class="field">
                            <label for="ten">Họ và tên <span class="required">*</span></label>
                            <input type="text" id="ten" name="ten" maxlength="100" autocomplete="name"
                                   placeholder="Tên người đặt vé"
                                   value="<?= old('ten', $_SESSION['account']['name'] ?? '') ?>" required>
                        </div>
                        <div class="field">
                            <label for="email">Email nhận phản hồi <span class="required">*</span></label>
                            <input type="email" id="email" name="email" maxlength="150" autocomplete="email"
                                   placeholder="ban@example.com"
                                   value="<?= old('email', $_SESSION['account']['email'] ?? '') ?>" required>
                        </div>
                    </div>
                    <fieldset class="support-refund-options">
                        <legend>Bạn muốn xử lý tiền vé như thế nào? <span class="required">*</span></legend>
                        <label class="support-refund-option">
                            <input type="radio" name="yeu_cau_hoan_tien" value="xem_xet" <?= (($_POST['yeu_cau_hoan_tien'] ?? '') === 'xem_xet') ? 'checked' : '' ?> required>
                            <span><strong>Đề nghị xem xét hoàn tiền</strong><small>Nhân viên sẽ kiểm tra điều kiện hoàn.</small></span>
                        </label>
                        <label class="support-refund-option">
                            <input type="radio" name="yeu_cau_hoan_tien" value="khong_yeu_cau" <?= (($_POST['yeu_cau_hoan_tien'] ?? '') === 'khong_yeu_cau') ? 'checked' : '' ?>>
                            <span><strong>Không yêu cầu hoàn tiền</strong><small>Chỉ gửi yêu cầu hủy vé.</small></span>
                        </label>
                        <label class="support-refund-option">
                            <input type="radio" name="yeu_cau_hoan_tien" value="khong_ro" <?= (($_POST['yeu_cau_hoan_tien'] ?? '') === 'khong_ro') ? 'checked' : '' ?>>
                            <span><strong>Chưa rõ, cần tư vấn</strong><small>Nhờ nhân viên giải thích phương án phù hợp.</small></span>
                        </label>
                    </fieldset>
                    <div class="field">
                        <label for="ly_do">Lý do không thể tiếp tục chuyến đi <span class="required">*</span></label>
                        <textarea id="ly_do" name="ly_do" rows="4" maxlength="3000"
                                  placeholder="Mô tả lý do để nhân viên xem xét yêu cầu..." required><?= old('ly_do') ?></textarea>
                    </div>
                    <div class="field">
                        <label for="noi_dung">Thông tin bổ sung <span class="support-optional">(không bắt buộc)</span></label>
                        <textarea id="noi_dung" name="noi_dung" rows="3" maxlength="3000"
                                  placeholder="Thông tin khác bạn muốn gửi cho bộ phận hỗ trợ..."><?= old('noi_dung') ?></textarea>
                    </div>
                    <button class="btn btn-y btn-lg support-submit" type="submit">
                        <?= icon('mail', 18) ?> <span>Gửi yêu cầu đến quản trị</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</section>

<section class="section support-faq-section" id="cau-hoi">
    <div class="wrap support-faq-wrap">
        <div class="support-section-heading">
            <span class="support-kicker">CÂU HỎI THƯỜNG GẶP</span>
            <h2>Thông tin hữu ích</h2>
            <p>Các câu trả lời nhanh trước và sau khi đặt vé.</p>
        </div>
        <div class="support-faq-list">
            <?php foreach ($faqs as $f): ?>
                <details>
                    <summary><?= e($f['q']) ?></summary>
                    <div class="body"><p><?= e($f['a']) ?></p></div>
                </details>
            <?php endforeach; ?>
            <?php if (!$faqs): ?><p class="empty">Câu hỏi thường gặp hiện chưa được cập nhật.</p><?php endif; ?>
        </div>
    </div>
</section>

<section class="section section-dark support-bottom-cta">
    <div class="wrap support-bottom-cta-inner">
        <div>
            <span class="support-kicker">CẦN HỖ TRỢ THÊM?</span>
            <h2>Gửi lời nhắn cho đội ngũ Tài Nguyên</h2>
            <p>Chọn chủ đề và mô tả vấn đề, chúng tôi sẽ tiếp nhận qua hệ thống.</p>
        </div>
        <a class="btn btn-y" href="LienHe.php"><?= icon('mail', 18) ?> <span>Liên hệ trực tuyến</span></a>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
