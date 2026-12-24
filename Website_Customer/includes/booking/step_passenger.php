<div class="book-sec">
    <h2><span class="n">3</span> Thông tin hành khách & Thanh toán</h2>
    <div class="form-grid">
        <div class="row2">
            <div class="field">
                <label for="ten">
                    <?= icon('user', 17) ?> Họ và tên hành khách <span class="required">*</span>
                </label>
                <input type="text" id="ten" name="ten"
                    placeholder="Ví dụ: Nguyễn Văn A" value="<?= old('ten', $account['name'] ?? '') ?>"
                    autocomplete="name" required>
            </div>
            <div class="field">
                <label for="sdt">
                    <?= icon('phone', 17) ?> Số điện thoại nhận tin <span class="required">*</span>
                </label>
                <input type="tel" id="sdt" name="sdt"
                    placeholder="Ví dụ: 0912345678" value="<?= old('sdt', $account['phone'] ?? '') ?>"
                    autocomplete="tel" inputmode="tel" required>
            </div>
        </div>

        <div class="field">
            <label for="email">
                <?= icon('mail', 17) ?> Email (nhận mã vé điện tử & thông báo hành trình)
            </label>
            <input type="email" id="email" name="email"
                placeholder="email@example.com" value="<?= old('email', $account['email'] ?? '') ?>"
                autocomplete="email">
        </div>

        <div class="field booking-coupon-field">
            <label for="ma_giam_gia">Mã giảm giá</label>
            <div class="booking-coupon-row">
                <input type="text" id="ma_giam_gia" name="ma_giam_gia" maxlength="30"
                    value="<?= e($couponCode ?? '') ?>" placeholder="Nhập mã công ty gửi cho bạn"
                    autocomplete="off" autocapitalize="characters" aria-describedby="couponHelp couponFeedback">
                <button class="btn btn-line" type="submit" name="booking_action" value="preview_coupon">
                    Kiểm tra mã
                </button>
            </div>
            <small class="hint" id="couponHelp">Mỗi đơn dùng một mã; mã chỉ giảm tiền vé và không cộng dồn với ưu đãi khác.</small>
            <?php if (!empty($couponErrorMessage)): ?>
                <p class="booking-coupon-feedback is-error" id="couponFeedback" role="alert"><?= e($couponErrorMessage) ?></p>
            <?php elseif (!empty($appliedPromotion)): ?>
                <input type="hidden" name="coupon_previewed" value="1">
                <p class="booking-coupon-feedback is-success" id="couponFeedback" role="status" aria-live="polite">
                    Đã áp dụng <?= e($appliedPromotion['code']) ?> — giảm <?= money($couponDiscount) ?>.
                </p>
            <?php else: ?>
                <span id="couponFeedback" class="sr-only" aria-live="polite"></span>
            <?php endif; ?>
        </div>

        <div class="field">
            <label for="ghi_chu">
                <?= icon('edit', 17) ?> Ghi chú
            </label>
            <textarea
                id="ghi_chu"
                name="ghi_chu"
                rows="3"
                placeholder="Yêu cầu khác dành cho nhà xe, ví dụ: cần hỗ trợ hành lý hoặc điểm đón cụ thể..."
            ><?= old('ghi_chu') ?></textarea>
        </div>

        <fieldset class="field" style="border:0; padding:0; margin:8px 0 0;">
            <legend style="font-weight:700; font-size:0.95rem; margin-bottom:8px; color:var(--color-text);">
                <?= icon('card', 18) ?> Hình thức thanh toán mong muốn
            </legend>
            <div class="pay-list">
                <?php foreach ($payments as $key => $payment): ?>
                    <label class="pay">
                        <input type="radio" name="thanh_toan" value="<?= e($key) ?>"<?= (($_POST['thanh_toan'] ?? 'quay') === $key) ? ' checked' : '' ?> required>
                        <span class="icon"><?= icon($payment['icon'], 24) ?></span>
                        <span>
                            <strong><?= e($payment['ten']) ?></strong>
                            <small><?= e($payment['mota']) ?></small>
                        </span>
                    </label>
                <?php endforeach; ?>
            </div>
        </fieldset>

        <div class="field booking-shuttle-field" style="background:var(--color-surface-soft); padding:16px 20px; border-radius:var(--radius-md); border:1px solid var(--color-border); margin-top:8px;">
            <label class="check">
                <input type="checkbox" id="trung_chuyen" name="trung_chuyen" value="1"<?= !empty($_POST['trung_chuyen']) ? ' checked' : '' ?>>
                <span style="font-weight:600; color:var(--color-text);">
                    <?= icon('car', 18) ?> Yêu cầu xe trung chuyển đón tại Bạc Liêu
                </span>
            </label>
            <div id="shuttleBox" style="margin-top: 14px;">
                <label for="dia_chi_don" style="font-size:0.9rem; font-weight:600; margin-bottom:6px; display:block;">
                    Địa chỉ đón cụ thể (Số nhà, đường, phường/xã)
                </label>
                <input type="text" id="dia_chi_don" name="dia_chi_don" placeholder="Ví dụ: Số 123 đường Trần Phú, Phường 7, TP. Bạc Liêu" value="<?= old('dia_chi_don', $account['address'] ?? '') ?>">
            </div>
        </div>

        <fieldset class="field booking-hotel-field" id="hotelRequestBox" style="background:var(--color-surface-soft); padding:16px 20px; border-radius:var(--radius-md); border:1px solid var(--color-border); margin-top:8px;">
            <legend style="font-weight:700; font-size:0.95rem; margin-bottom:8px; color:var(--color-text);">
                <?= icon('bed', 18) ?> Thêm yêu cầu khách sạn
            </legend>
            <label class="check">
                <input type="checkbox" id="yeu_cau_khach_san" name="yeu_cau_khach_san" value="1"<?= !empty($_POST['yeu_cau_khach_san']) ? ' checked' : '' ?>>
                <span style="font-weight:600; color:var(--color-text);">Tôi muốn nhận tư vấn đặt phòng khách sạn</span>
            </label>
            <div id="hotelRequestFields" style="display:grid; gap:12px; margin-top:14px;">
                <div class="row2">
                    <div class="field">
                        <label for="khach_san_lien_ket">Khách sạn đối tác <span class="required">*</span></label>
                        <select id="khach_san_lien_ket" name="khach_san_lien_ket" required>
                            <option value="">Chọn khách sạn</option>
                            <?php foreach (($hotelPartners ?? []) as $hotel): ?>
                                <option value="<?= (int)$hotel['ma_khach_san_lien_ket'] ?>"<?= ((int)($_POST['khach_san_lien_ket'] ?? 0) === (int)$hotel['ma_khach_san_lien_ket']) ? ' selected' : '' ?>>
                                    <?= e($hotel['ten_khach_san'] . ' · ' . $hotel['tinh_thanh']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <?php if (empty($hotelPartners)): ?>
                            <small class="hint">Hiện chưa có khách sạn đối tác đang nhận yêu cầu.</small>
                        <?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="ngay_nhan_phong">Ngày nhận phòng <span class="required">*</span></label>
                        <input type="date" id="ngay_nhan_phong" name="ngay_nhan_phong"
                            min="<?= e(date('Y-m-d')) ?>"
                            value="<?= e(is_string($_POST['ngay_nhan_phong'] ?? null) ? $_POST['ngay_nhan_phong'] : $travelDate) ?>"
                            required>
                    </div>
                </div>
                <div class="field">
                    <label for="so_khach_khach_san">Số khách <span class="required">*</span></label>
                    <input type="number" id="so_khach_khach_san" name="so_khach_khach_san"
                        min="1" max="20" value="<?= e((string)($_POST['so_khach_khach_san'] ?? $requestedSeatCount)) ?>" required>
                </div>
            </div>
        </fieldset>

        <div style="margin-top:10px;">
            <button class="btn btn-y btn-lg btn-block" type="submit" data-submit-state>
                <?= icon('ticket', 20) ?> <span data-submit-label>Gửi yêu cầu đặt vé ngay</span>
            </button>
        </div>
    </div>
</div>
