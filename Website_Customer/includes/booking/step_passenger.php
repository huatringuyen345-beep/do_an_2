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

        <div style="margin-top:10px;">
            <button class="btn btn-y btn-lg btn-block" type="submit">
                <?= icon('ticket', 20) ?> <span>Gửi yêu cầu đặt vé ngay</span>
            </button>
        </div>
    </div>
</div>
