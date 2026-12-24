<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/models/DatVeModel.php';

$pageTitle = 'Xác nhận chuyển khoản';
$pageDesc = 'Trang xác nhận thanh toán chuyển khoản trên điện thoại.';
$extraStyles = ['../assets/css/pages/payment-demo.css?v=' . (int) filemtime(__DIR__ . '/../assets/css/pages/payment-demo.css')];
$extraScripts = [
    '../assets/js/vendor/qrcode-generator.min.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/vendor/qrcode-generator.min.js'),
    '../assets/js/payment-phone-demo.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/payment-phone-demo.js'),
];
$orderCode = strtoupper(trim((string)($_GET['order'] ?? '')));
$paymentData = null;
$paymentPageError = '';

if (!preg_match('/^[A-Z0-9_-]{1,50}$/', $orderCode)) {
    $paymentPageError = 'Mã đơn không hợp lệ. Hãy quét lại mã QR từ trang đặt vé.';
} elseif (!isset($conn) || !$conn instanceof mysqli) {
    $paymentPageError = 'Không thể kết nối để tải thông tin đơn thanh toán. Vui lòng thử lại sau.';
} else {
    try {
        $paymentData = (new DatVeModel($conn))->timDonTheoMa($orderCode);
        if ($paymentData === null) {
            $paymentPageError = 'Không tìm thấy đơn đặt vé. Hãy quét lại mã QR.';
        } elseif (in_array($paymentData['trang_thai'], ['da_huy', 'hoan_tien'], true)) {
            $paymentPageError = 'Đơn này đã bị hủy hoặc hoàn tiền nên không thể thanh toán.';
        }
    } catch (Throwable $error) {
        error_log('Demo payment order lookup failed: ' . $error->getMessage());
        $paymentPageError = 'Không thể tải thông tin đơn thanh toán. Vui lòng thử lại sau.';
    }
}

$alreadyPaid = $paymentData && ($paymentData['payment_status'] ?? '') === 'thanh_cong';
include __DIR__ . '/../includes/header.php';
?>

<section class="section">
    <div class="phone-demo-wrap">
        <?php if ($paymentPageError !== ''): ?>
            <div class="phone-demo-error" role="alert">
                <h1>Không thể mở trang thanh toán</h1>
                <p><?= e($paymentPageError) ?></p>
            </div>
        <?php elseif ($paymentData): ?>
            <article class="phone-demo-card" id="phoneDemoPayment">
                <header class="phone-demo-head">
                    <span class="user-role-badge badge-nhan_vien">CHUYỂN KHOẢN NGÂN HÀNG</span>
                    <h1>Xác nhận thanh toán</h1>
                    <p>Trang thanh toán của Tài Nguyên</p>
                </header>

                <div class="phone-demo-body">
                    <div class="phone-demo-banner" role="note">
                        <strong>Hướng dẫn thanh toán</strong>
                        Vui lòng nhập đầy đủ thông tin chuyển khoản. Không nhập số thẻ, mật khẩu, PIN hoặc OTP ngoài biểu mẫu chính thức.
                    </div>

                    <dl class="phone-demo-summary">
                        <div>
                            <dt>Mã đơn</dt>
                            <dd><?= e($paymentData['ma_dat_ve']) ?></dd>
                        </div>
                        <div class="phone-demo-total">
                            <dt>Số tiền</dt>
                            <dd><?= money((float)$paymentData['thanh_tien']) ?></dd>
                        </div>
                    </dl>

                    <?php if ($alreadyPaid): ?>
                        <div class="phone-demo-success" role="status">
                            <h2>Đơn này đã có thanh toán được ghi nhận</h2>
                            <p>Giao dịch đã được ghi nhận trong hệ thống.</p>
                        </div>
                    <?php else: ?>
                        <section class="phone-demo-bank" aria-labelledby="demoBankTitle">
                            <h2 id="demoBankTitle">Thông tin nhận tiền</h2>
                            <p><strong>Ngân hàng:</strong> Vietcombank</p>
                            <p><strong>Chủ tài khoản:</strong> TÀI NGUYÊN BUS</p>
                            <p><strong>Số tài khoản:</strong> 0000000000</p>
                            <p><strong>Nội dung:</strong> <?= e($paymentData['ma_dat_ve']) ?></p>
                        </section>

                        <form class="phone-demo-form" id="phoneDemoForm" autocomplete="off">
                            <fieldset class="phone-demo-method-choice">
                                <legend>Chọn cách thanh toán</legend>
                                <label><input type="radio" name="paymentMode" value="manual" checked> Nhập tài khoản</label>
                                <label><input type="radio" name="paymentMode" value="qr"> Quét mã QR</label>
                            </fieldset>
                            <div id="phoneDemoManualFields">
                                <div class="field">
                                    <label for="demoBank">Ngân hàng gửi</label>
                                    <select id="demoBank" autocomplete="off" required>
                                        <option value="">Chọn ngân hàng</option>
                                        <option value="vietcombank">Vietcombank</option>
                                        <option value="bidv">BIDV</option>
                                        <option value="agribank">Agribank</option>
                                        <option value="techcombank">Techcombank</option>
                                        <option value="mb">MB Bank</option>
                                        <option value="acb">ACB</option>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="demoAccount">Số tài khoản ngân hàng</label>
                                    <input id="demoAccount" type="text" inputmode="numeric" pattern="[0-9]{8,16}" maxlength="16" autocomplete="off" placeholder="Nhập số tài khoản" required>
                                </div>
                                <div class="field">
                                    <label for="demoPayer">Tên chủ tài khoản</label>
                                    <input id="demoPayer" type="text" maxlength="60" autocomplete="off" placeholder="Ví dụ: NGUYEN VAN AN" required>
                                </div>
                                <p class="phone-demo-private-note">Không nhập thông tin tài khoản thật. Các trường này chỉ kiểm tra giao diện; không được gửi tới máy chủ.</p>
                                <button class="btn btn-y" id="phoneDemoSubmit" type="submit">
                                    Xác nhận thanh toán
                                </button>
                            </div>
                            <section class="phone-demo-qr-panel" id="phoneDemoQrPanel" hidden aria-labelledby="phoneDemoQrTitle">
                                <h2 id="phoneDemoQrTitle">Mã QR chuyển khoản</h2>
                                <div
                                    class="phone-demo-qr-image"
                                    id="phoneDemoQrCode"
                                    data-order="<?= e((string)$paymentData['ma_dat_ve']) ?>"
                                    data-amount="<?= e((string)(int)round((float)$paymentData['thanh_tien'])) ?>"
                                    role="img"
                                    aria-label="Mã QR chứa thông tin chuyển khoản"
                                >Chọn chế độ QR để tạo mã</div>
                                <p class="phone-demo-private-note">Kiểm tra đúng mã đơn và số tiền trước khi xác nhận chuyển khoản.</p>
                                <button class="btn btn-y" id="phoneDemoQrConfirm" type="button">Xác nhận thanh toán</button>
                            </section>
                        </form>

                        <section id="phoneDemoOtpPanel" hidden style="display:grid; gap:10px; padding:14px; border:1px solid #bfdbfe; border-radius:12px; background:#eff6ff; margin-top:12px;">
                            <div id="phoneDemoOtpToast" role="status" aria-live="polite" style="padding:10px 12px; border-radius:10px; background:#0f172a; color:#f8fafc; font-size:0.9rem;"></div>
                            <label for="phoneDemoOtpInput" style="font-weight:700;">Nhập mã xác nhận 6 số</label>
                            <input id="phoneDemoOtpInput" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" placeholder="000000" autocomplete="off" style="font-size:1.3rem; letter-spacing:0.35em; text-align:center; font-weight:800;">
                            <p id="phoneDemoOtpError" hidden style="color:#b91c1c; font-weight:700; margin:0;"></p>
                            <button class="btn btn-y" id="phoneDemoOtpVerify" type="button">Chấp nhận giao dịch</button>
                            <button class="btn btn-line" id="phoneDemoOtpResend" type="button">Gửi lại mã</button>
                        </section>

                        <section class="phone-demo-success" id="phoneDemoSuccess" role="status" aria-live="polite" hidden>
                            <div class="payment-success-icon" aria-hidden="true"><?= icon('check-circle', 38) ?></div>
                            <h2>Đã gửi xác nhận thanh toán</h2>
                            <p id="phoneDemoSuccessDetails"></p>
                            <p>Yêu cầu đã được gửi đến nhân viên để kiểm tra và xác nhận.</p>
                        </section>
                    <?php endif; ?>

                    <p class="phone-demo-footnote">Cổng xác nhận thanh toán Tài Nguyên</p>
                </div>
            </article>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
