<div class="book-sec">
    <h2><span class="n">1</span> Chọn chuyến xe khởi hành</h2>
    <div class="form-grid">
        <div class="field">
            <span class="label">
                <?= icon('arrow-right', 18) ?> Chiều khởi hành
            </span>
            <p class="hint">Các chuyến hiện được mở bán theo hướng Bạc Liêu đi <?= e($currentRouteInfo['ten']) . '.' ?></p>
        </div>

        <div class="row2">
            <div class="field">
                <label for="tuyen">
                    <?= icon('pin', 17) ?> Tuyến đường <span class="required">*</span>
                </label>
                <select id="tuyen" name="tuyen">
                    <?php foreach ($routes as $r): ?>
                        <option value="<?= e($r['slug']) ?>"<?= $r['slug'] === $currentRouteInfo['slug'] ? ' selected' : '' ?>>
                            <?= e($r['ten']) ?> (<?= (int)$r['km'] ?> km)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="field">
                <label for="ngay">
                    <?= icon('calendar', 17) ?> Ngày khởi hành <span class="required">*</span>
                </label>
                <input type="text" id="ngay" name="ngay" value="<?= date('d/m/Y', strtotime($travelDate)) ?>"
                    pattern="\d{2}/\d{2}/\d{4}" inputmode="numeric"
                    placeholder="dd/mm/yyyy" title="Nhập theo định dạng ngày/tháng/năm">
            </div>
        </div>

        <div class="row2">
            <div class="field">
                <label for="trip_id">
                    <?= icon('clock', 17) ?> Chuyến đã lên lịch <span class="required">*</span>
                </label>
                <select id="trip_id" name="trip_id">
                    <?php if (!$tripsForSelectedType): ?>
                        <option value="" selected disabled>Chưa có chuyến mở bán cho ngày này</option>
                    <?php else: ?>
                        <?php foreach ($tripsForSelectedType as $trip): ?>
                            <option value="<?= (int)$trip['ma_chuyen'] ?>"<?= (int)$trip['ma_chuyen'] === (int)$requestedTripId ? ' selected' : '' ?>>
                                <?= e($trip['gio']) ?> · <?= e($trip['ten_loai_xe']) ?> · Còn <?= (int)$trip['so_ghe_con_trong'] ?> chỗ · <?= money($trip['gia_ve']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>

            <div class="field">
                <label for="loai">
                    <?= icon('bus', 17) ?> Loại phương tiện <span class="required">*</span>
                </label>
                <select id="loai" name="loai">
                    <option value="ghe"<?= $selectedType === 'ghe' ? ' selected' : '' ?>>Ghế ngồi tiện nghi</option>
                    <option value="giuong"<?= $selectedType === 'giuong' ? ' selected' : '' ?>>Giường nằm cao cấp</option>
                </select>
                <span class="hint">Loại xe và giá vé được lấy từ chuyến do nhân viên lập.</span>
            </div>
        </div>

        <div class="row2 booking-step1-bar">
            <div class="field booking-ticket-field">
                <div class="passenger-picker-shell">
                    <label class="passenger-picker" for="passengersVal">
                        <span><?= icon('ticket', 15) ?> Số vé</span>
                        <input id="passengersVal" name="sl" type="number" min="1" max="10" step="1"
                            value="<?= (int)$requestedSeatCount ?>" inputmode="numeric" required
                            aria-label="Số vé cần đặt, từ 1 đến 10">
                    </label>
                    <div class="passenger-stepper">
                        <button type="button" class="passenger-step" data-passenger-step="-1" aria-label="Giảm số vé"<?= $requestedSeatCount <= 1 ? ' disabled' : '' ?>>−</button>
                        <button type="button" class="passenger-step" data-passenger-step="1" aria-label="Tăng số vé"<?= $requestedSeatCount >= 10 ? ' disabled' : '' ?>>+</button>
                    </div>
                </div>
                <span class="hint">Từ 1 đến 10 vé; chọn đủ số chỗ tương ứng ở bước 2.</span>
            </div>

            <div class="field booking-refresh-field">
                <button class="btn btn-line booking-refresh-btn" type="submit" name="booking_action" value="refresh">
                    <span>Cập nhật chuyến và sơ đồ ghế</span>
                </button>
                <span class="hint">Nhấn sau khi đổi tuyến, ngày hoặc loại xe.</span>
            </div>
        </div>
    </div>
</div>
