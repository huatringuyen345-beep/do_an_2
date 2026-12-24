<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/controllers/ThanhToanController.php';

$pageTitle = 'Thanh toán đặt vé';
$pageDesc = 'Thanh toán đơn đặt vé của khách hàng Tài Nguyên.';
$extraStyles = ['../assets/css/pages/payment-demo.css?v=' . (int) filemtime(__DIR__ . '/../assets/css/pages/payment-demo.css')];
$extraScripts = [
    '../assets/js/vendor/qrcode-generator.min.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/vendor/qrcode-generator.min.js'),
    '../assets/js/payment-demo.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/payment-demo.js'),
];
include __DIR__ . '/../includes/header.php';

$orderStatusLabels = [
    'cho_xac_nhan'   => ['label' => 'Chờ xác nhận', 'class' => 'badge-nhan_vien'],
    'da_xac_nhan'    => ['label' => 'Đã xác nhận chỗ', 'class' => 'badge-khach_hang'],
    'da_thanh_toan'  => ['label' => 'Đã thanh toán', 'class' => 'badge-khach_hang'],
    'da_huy'         => ['label' => 'Đã hủy', 'class' => 'badge-quan_tri'],
];
$paymentStatusLabels = [
    'cho_thanh_toan' => ['label' => 'Chờ thanh toán', 'class' => 'badge-quan_tri'],
    'thanh_cong' => ['label' => 'Thành công', 'class' => 'badge-khach_hang'],
    'that_bai' => ['label' => 'Chưa thanh toán', 'class' => 'badge-quan_tri'],
    'hoan_tien' => ['label' => 'Đã hoàn tiền', 'class' => 'badge-nhan_vien'],
];
$paymentMethodSelection = [
    'tien_mat' => 'quay',
    'chuyen_khoan' => 'ck',
    'the_ngan_hang' => 'the',
    'vi_dien_tu' => 'vi',
][$paymentData['phuong_thuc'] ?? 'quay'] ?? ($paymentData['phuong_thuc'] ?? 'quay');
$alreadyPaid = !$justPaid && ($paymentData['payment_status'] ?? '') === 'thanh_cong';
$waitingConfirmation = ($paymentData['payment_status'] ?? '') === 'cho_thanh_toan'
    && str_contains((string)($paymentData['ghi_chu_thanh_toan'] ?? ''), 'Khách xác nhận thanh toán');

$phoneBaseUrl = 'https://huatringuyen345-beep.github.io/do_an_2/ThanhToanDemo.html';
?>

<section class="page-head">
    <div class="wrap">
        <h1>Thanh toán đặt vé trực tuyến</h1>
        <p>Kiểm tra đơn vé và hoàn tất yêu cầu thanh toán của bạn.</p>
    </div>
</section>

<section class="section">
    <div class="wrap" style="max-width: 780px;">
        <?php if (!empty($paymentErrorMessage)): ?>
            <div class="alert alert-bad" role="alert">
                <p style="font-weight:700; display:flex; align-items:center; gap:8px;">
                    <?= icon('alert-circle', 20) ?> <span><?= e($paymentErrorMessage) ?></span>
                </p>
            </div>
        <?php endif; ?>

        <?php if (!empty($paymentSuccessMessage)): ?>
            <div class="alert alert-ok" role="status">
                <p style="font-weight:700; display:flex; align-items:center; gap:8px;">
                    <?= icon('bell', 20) ?> <span><?= e($paymentSuccessMessage) ?></span>
                </p>
            </div>
        <?php endif; ?>

        <?php if ($paymentData): ?>
            <?php if (!$alreadyPaid && !$justPaid && !$waitingConfirmation): ?>
                <aside class="payment-demo-notice" role="note">
                    <strong><?= icon('alert-circle', 18) ?> Thông tin thanh toán</strong>
                    <p>Vui lòng chọn phương thức phù hợp. Sau khi gửi xác nhận, nhân viên sẽ kiểm tra và cập nhật trạng thái thanh toán.</p>
                </aside>
            <?php endif; ?>

            <div class="ticket ticket-ok">
                <div class="ticket-head" style="text-align:center;">
                    <span class="user-role-badge badge-nhan_vien" style="font-size:0.82rem; margin-bottom:8px;">
                        <?= icon('shield-check', 16) ?> Giao dịch thanh toán
                    </span>
                    <p style="margin:8px 0 2px;">Mã đơn đặt vé</p>
                    <p class="code"><?= e($paymentData['ma_dat_ve']) ?></p>
                </div>

                <div class="ticket-body">
                    <dl class="kv">
                        <div>
                            <dt><?= icon('user', 18) ?> Khách hàng</dt>
                            <dd><strong><?= e($paymentData['ten_khach_hang']) ?></strong></dd>
                        </div>
                        <div>
                            <dt><?= icon('phone', 18) ?> Số điện thoại</dt>
                            <dd><?= e($paymentData['sdt_khach_hang']) ?></dd>
                        </div>
                        <div>
                            <dt>Trạng thái đơn</dt>
                            <dd>
                                <span class="user-role-badge <?= $orderStatusLabels[$paymentData['trang_thai']]['class'] ?? 'badge-nhan_vien' ?>">
                                    <?= e($orderStatusLabels[$paymentData['trang_thai']]['label'] ?? $paymentData['trang_thai']) ?>
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt><?= icon('card', 18) ?> Trạng thái thanh toán</dt>
                            <dd>
                                <span class="user-role-badge <?= $waitingConfirmation || $justPaid ? 'badge-nhan_vien' : ($paymentStatusLabels[$paymentData['payment_status']]['class'] ?? 'badge-quan_tri') ?>">
                                    <?= $justPaid || $waitingConfirmation ? 'Chờ xác nhận' : e($paymentStatusLabels[$paymentData['payment_status']]['label'] ?? 'Chưa thanh toán') ?>
                                </span>
                            </dd>
                        </div>
                        <div>
                            <dt>Tổng số tiền</dt>
                            <dd style="font-size:1.3rem; color:var(--color-primary); font-weight:800;">
                                <?= money((float)$paymentData['thanh_tien']) ?>
                            </dd>
                        </div>
                    </dl>

                    <?php if (!$alreadyPaid && !$justPaid): ?>
                        <form method="post" action="ThanhToan.php" class="auth-form payment-demo-form" id="paymentDemoForm" autocomplete="off" style="margin-top:18px;">
                            <input type="hidden" name="order" value="<?= e($paymentData['ma_dat_ve']) ?>">
                            <?php if (!empty($isBulkPayment)): ?>
                                <input type="hidden" name="bulk" value="1">
                            <?php endif; ?>
                            <?= csrf_field() ?>
                            <div class="field">
                                <label for="phuong_thuc"><?= icon('wallet', 18) ?> Chọn phương thức thanh toán</label>
                                <select id="phuong_thuc" name="phuong_thuc">
                                    <option value="quay"<?= $paymentMethodSelection === 'quay' ? ' selected' : '' ?>>Thanh toán tại quầy</option>
                                    <option value="ck"<?= $paymentMethodSelection === 'ck' ? ' selected' : '' ?>>Chuyển khoản ngân hàng</option>
                                    <option value="the"<?= $paymentMethodSelection === 'the' ? ' selected' : '' ?>>Thẻ ATM / Visa / Mastercard</option>
                                    <option value="vi"<?= $paymentMethodSelection === 'vi' ? ' selected' : '' ?>>Ví điện tử (MoMo, ZaloPay)</option>
                                </select>
                            </div>
                            <fieldset class="payment-demo-choice" id="transferChoice"<?= $paymentMethodSelection === 'ck' ? '' : ' hidden' ?>>
                                <legend>Quét mã QR hoặc chuyển khoản ngân hàng</legend>
                                <label><input type="radio" name="transferMode" value="qr" checked> Quét mã QR</label>
                                <label><input type="radio" name="transferMode" value="manual"> Chuyển khoản thủ công</label>
                            </fieldset>
                            <section class="mock-qr-panel" id="mockQrPanel"<?= $paymentMethodSelection === 'ck' ? '' : ' hidden' ?> aria-live="polite">
                                <div
                                    class="mock-qr-image"
                                    id="paymentQrImage"
                                    data-order="<?= e($paymentData['ma_dat_ve']) ?>"
                                    data-amount="<?= e((string)(int)round((float)$paymentData['thanh_tien'])) ?>"
                                    data-phone-base="<?= e($phoneBaseUrl) ?>"
                                    role="img"
                                    aria-label="Mã QR thanh toán demo cho đơn <?= e($paymentData['ma_dat_ve']) ?>"
                                >
                                    Đang tạo mã QR cho đơn hàng…
                                </div>
                                <div class="mock-qr-details">
                                    <span class="mock-qr-kicker">THANH TOÁN CHUYỂN KHOẢN</span>
                                    <h3>Quét mã để chuyển khoản thanh toán</h3>
                                    <dl>
                                        <div><dt>Số tiền</dt><dd><?= money((float)$paymentData['thanh_tien']) ?></dd></div>
                                        <div><dt>Nội dung</dt><dd><?= e($paymentData['ma_dat_ve']) ?></dd></div>
                                    </dl>
                                    <?php if ($phoneBaseUrl): ?>
                                        <a class="payment-qr-phone-link" id="paymentQrPhoneLink"
                                           href="<?= e($phoneBaseUrl . '?order=' . rawurlencode($paymentData['ma_dat_ve']) . '&amount=' . rawurlencode((string)(int)round((float)$paymentData['thanh_tien']))) ?>"
                                           target="_blank" rel="noopener">
                                            Mở trang xác nhận trên điện thoại
                                        </a>
                                    <?php endif; ?>
                                    <ol class="payment-demo-steps">
                                        <li>Mở camera hoặc ứng dụng quét QR trên điện thoại.</li>
                                        <li>Quét mã QR bên cạnh và kiểm tra đúng số tiền.</li>
                                        <li>Nhập nội dung chuyển khoản là <strong><?= e($paymentData['ma_dat_ve']) ?></strong> rồi xác nhận.</li>
                                    </ol>
                                    <p class="payment-demo-warning" role="note" id="paymentQrHelp">Ảnh QR tĩnh đang dùng chung cho mọi đơn; hãy đối chiếu kỹ mã đơn và số tiền trước khi chuyển.</p>
                                </div>
                            </section>
                            <section class="manual-transfer-panel" id="manualTransferPanel" hidden aria-labelledby="manualTransferTitle">
                                <h2 id="manualTransferTitle">Thông tin chuyển khoản</h2>
                                <div class="manual-transfer-fields">
                                    <div class="field">
                                        <label for="demoManualBank">Ngân hàng gửi</label>
                                        <select id="demoManualBank" name="demo_manual_bank" required disabled>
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
                                        <label for="demoManualAccount">Số tài khoản</label>
                                        <input id="demoManualAccount" name="demo_manual_account" type="text" inputmode="numeric" pattern="[0-9]{8,16}" minlength="8" maxlength="16" autocomplete="off" placeholder="Nhập số tài khoản" required disabled>
                                    </div>
                                    <div class="field">
                                        <label for="demoManualPayer">Tên chủ tài khoản</label>
                                        <input id="demoManualPayer" name="demo_manual_payer" type="text" maxlength="60" autocomplete="off" placeholder="Ví dụ: NGUYEN VAN AN" required disabled>
                                    </div>
                                </div>
                                <dl>
                                    <div><dt>Số tiền</dt><dd><?= money((float)$paymentData['thanh_tien']) ?></dd></div>
                                    <div><dt>Tài khoản nhận</dt><dd>0000000000 · TÀI NGUYÊN</dd></div>
                                    <div><dt>Nội dung chuyển khoản</dt><dd><?= e($paymentData['ma_dat_ve']) ?></dd></div>
                                </dl>
                                <ol class="payment-demo-steps">
                                    <li>Kiểm tra đúng số tài khoản và nội dung chuyển khoản.</li>
                                    <li>Chỉ thực hiện chuyển khoản sau khi nhân viên xác nhận.</li>
                                    <li>Nhấn xác nhận bên dưới để gửi yêu cầu thanh toán.</li>
                                </ol>
                            </section>
                            <section class="wallet-demo-panel" id="walletDemoPanel" hidden aria-labelledby="walletDemoTitle">
                                <h2 id="walletDemoTitle">Thanh toán qua ví điện tử (QR)</h2>
                                <p>Chọn ví MoMo hoặc ZaloPay, quét mã QR bên dưới bằng điện thoại rồi bấm xác nhận để nhận mã 6 số giả lập trên điện thoại.</p>
                                <div class="field">
                                    <label for="walletProvider">Ví điện tử</label>
                                    <select id="walletProvider" name="wallet_provider">
                                        <option value="momo">MoMo</option>
                                        <option value="zalopay">ZaloPay</option>
                                    </select>
                                </div>
                                <div class="mock-qr-panel" style="margin-top:12px;">
                                    <div
                                        class="mock-qr-image"
                                        id="walletQrImage"
                                        data-order="<?= e($paymentData['ma_dat_ve']) ?>"
                                        data-amount="<?= e((string)(int)round((float)$paymentData['thanh_tien'])) ?>"
                                        data-phone-base="<?= e($phoneBaseUrl) ?>"
                                        role="img"
                                        aria-label="Mã QR ví điện tử cho đơn <?= e($paymentData['ma_dat_ve']) ?>"
                                    >
                                        Đang tạo mã QR ví điện tử…
                                    </div>
                                    <div class="mock-qr-details">
                                        <span class="mock-qr-kicker" id="walletQrKicker">QUÉT MÃ MOMO</span>
                                        <h3 id="walletQrTitle">Quét mã để xác nhận trên điện thoại</h3>
                                        <dl>
                                            <div><dt>Số tiền</dt><dd><?= money((float)$paymentData['thanh_tien']) ?></dd></div>
                                            <div><dt>Nội dung</dt><dd><?= e($paymentData['ma_dat_ve']) ?></dd></div>
                                        </dl>
                                        <?php if ($phoneBaseUrl): ?>
                                            <a class="payment-qr-phone-link" id="walletQrPhoneLink"
                                               href="<?= e($phoneBaseUrl . '?order=' . rawurlencode($paymentData['ma_dat_ve']) . '&amount=' . rawurlencode((string)(int)round((float)$paymentData['thanh_tien'])) . '&provider=momo') ?>"
                                               target="_blank" rel="noopener">
                                                Mở trang xác nhận trên điện thoại
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </section>
                            <section class="wallet-mock-confirm" id="walletMockConfirm" hidden aria-labelledby="walletMockTitle">
                                <span class="mock-qr-kicker">XÁC NHẬN VÍ ĐIỆN TỬ</span>
                                <h2 id="walletMockTitle">Xác nhận thanh toán</h2>
                                <dl>
                                    <div><dt>Ví</dt><dd id="walletMockProvider">MoMo</dd></div>
                                    <div><dt>Mã đơn</dt><dd><?= e($paymentData['ma_dat_ve']) ?></dd></div>
                                    <div><dt>Số tiền</dt><dd><?= money((float)$paymentData['thanh_tien']) ?></dd></div>
                                </dl>
                                <p class="payment-demo-warning">Kiểm tra lại mã đơn và số tiền trước khi xác nhận.</p>
                                <div class="form-actions payment-demo-wallet-actions">
                                    <button class="btn btn-line" id="walletBack" type="button">Quay lại</button>
                                    <button class="btn btn-y" id="walletFinalConfirm" type="submit" name="action" value="confirm">Xác nhận thanh toán</button>
                                </div>
                            </section>
                            <section class="card-demo-panel" id="cardDemoPanel" hidden aria-labelledby="cardDemoTitle">
                                <h2 id="cardDemoTitle">Thanh toán bằng thẻ</h2>
                                <p>Form chỉ minh họa giao diện thẻ ATM nội địa, Visa hoặc Mastercard. Dữ liệu nhập không được gửi hoặc lưu.</p>
                                <div class="card-demo-fields">
                                    <div class="field">
                                        <label for="demoCardNumber">Số thẻ</label>
                                        <input id="demoCardNumber" type="text" inputmode="numeric" pattern="[0-9 ]{12,23}" minlength="12" maxlength="23" autocomplete="off" placeholder="4111 1111 1111 1111" required disabled>
                                    </div>
                                    <div class="field">
                                        <label for="demoCardName">Tên in trên thẻ</label>
                                        <input id="demoCardName" type="text" maxlength="60" autocomplete="off" placeholder="NGUYEN VAN A" required disabled>
                                    </div>
                                    <div class="field">
                                        <label for="demoCardExpiry">Ngày hết hạn (MM/YY)</label>
                                        <input id="demoCardExpiry" type="text" inputmode="numeric" pattern="(0[1-9]|1[0-2])/[0-9]{2}" maxlength="5" autocomplete="off" placeholder="12/30" required disabled>
                                    </div>
                                    <div class="field">
                                        <label for="demoCardCvv">Mã bảo mật (CVV/CVC)</label>
                                        <input id="demoCardCvv" type="password" inputmode="numeric" pattern="[0-9]{3,4}" maxlength="4" autocomplete="off" placeholder="123" required disabled>
                                    </div>
                                </div>
                                <p class="payment-demo-warning payment-demo-card-warning"><strong>Chỉ nhập thông tin thẻ khi đang tại thiết bị riêng tư.</strong></p>
                            </section>
                            <div class="form-actions" style="display:flex; gap:12px; margin-top:20px; flex-wrap:wrap;">
                                <button class="btn btn-y" type="submit" name="action" value="confirm" data-payment-confirm>
                                    <?= icon('check-circle', 18) ?> <span>Xác nhận thanh toán</span>
                                </button>
                                <button class="btn btn-line" type="submit" name="action" value="cancel" formnovalidate data-payment-cancel>
                                    <?= icon('close', 18) ?> Hủy thanh toán
                                </button>
                                <a class="btn btn-line" href="TaiKhoan.php?tab=ve">
                                    <?= icon('ticket', 18) ?> Vé của tôi
                                </a>
                            </div>
                        </form>
                    <?php elseif (!empty($autoConfirmed)): ?>
                        <p class="alert alert-ok" role="status" style="margin-top:18px;">
                            <?= icon('check-circle', 18) ?> Thanh toán đã được tự động xác nhận thành công. Vé của bạn đã sẵn sàng!
                        </p>
                        <a class="btn btn-line" href="TaiKhoan.php?tab=ve"><?= icon('ticket', 18) ?> Vé của tôi</a>
                    <?php elseif ($justPaid || $waitingConfirmation): ?>
                        <p class="alert alert-ok" role="status" style="margin-top:18px;">
                            <?= icon('clock', 18) ?> Khách đã xác nhận chuyển khoản. Yêu cầu đang chờ nhân viên kiểm tra.
                        </p>
                        <a class="btn btn-line" href="TaiKhoan.php?tab=ve"><?= icon('ticket', 18) ?> Vé của tôi</a>
                    <?php else: ?>
                        <p class="alert alert-ok" role="status" style="margin-top:18px;">
                            <?= icon('check-circle', 18) ?> Đơn này đã thanh toán thành công.
                        </p>
                        <a class="btn btn-line" href="TaiKhoan.php?tab=ve"><?= icon('ticket', 18) ?> Vé của tôi</a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php if ($justPaid): ?>
<div class="payment-success-modal" id="paymentSuccessModal" role="dialog" aria-modal="true" aria-labelledby="paymentSuccessTitle">
    <div class="payment-success-backdrop" data-close-success></div>
    <div class="payment-success-dialog">
        <div class="payment-success-icon" aria-hidden="true"><?= icon('check-circle', 38) ?></div>
        <span class="payment-success-kicker"><?= !empty($autoConfirmed) ? 'Hoàn tất thanh toán' : 'Đã gửi yêu cầu' ?></span>
        <h2 id="paymentSuccessTitle"><?= !empty($autoConfirmed) ? 'Thanh toán tự động thành công' : 'Yêu cầu thanh toán đang chờ xác nhận' ?></h2>
        <p><?= !empty($autoConfirmed) ? 'Đơn <strong>' . e($paymentData['ma_dat_ve']) . '</strong> đã được thanh toán thành công.' : 'Đơn <strong>' . e($paymentData['ma_dat_ve']) . '</strong> đã được gửi tới trang quản lý.' ?></p>
        <div class="payment-success-amount"><?= money((float)$paymentData['thanh_tien']) ?></div>
        <p class="payment-demo-disclaimer"><?= !empty($autoConfirmed) ? 'Cảm ơn bạn đã sử dụng dịch vụ Nhà xe Tài Nguyên.' : 'Nhân viên sẽ kiểm tra và xác nhận giao dịch trong trang quản lý.' ?></p>
        <button type="button" class="btn btn-y" id="closePaymentSuccess">Hoàn tất</button>
    </div>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
