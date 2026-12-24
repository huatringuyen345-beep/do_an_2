<div class="book-sec" id="step-trip">
    <h2><span class="n">1</span> Chọn chuyến xe khởi hành</h2>
    <div class="form-grid">
        <div class="field">
            <label for="chieu">
                <?= icon('arrow-right', 18) ?> Chiều xe <span class="required">*</span>
            </label>
            <select id="chieu" name="chieu">
                <option value="di" <?= $travelDirection === 'di' ? 'selected' : '' ?>>Bạc Liêu → <?= e($currentRouteInfo['ten']) ?></option>
                <?php if (!empty($currentRouteInfo['return_route'])): ?>
                    <option value="ve" <?= $travelDirection === 've' ? 'selected' : '' ?>><?= e($currentRouteInfo['return_route']['name']) ?></option>
                <?php endif; ?>
            </select>
            <p class="hint">Chuyến thường xuyên khởi hành từ 05:30 đến 17:30, mỗi 2 giờ. Chuyến đi và về có giá vé và chỗ ngồi riêng.</p>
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
                <input type="date" id="ngay" name="ngay"
                    min="<?= e(date('Y-m-d')) ?>"
                    max="<?= e(date('Y-m-d', strtotime('+15 days'))) ?>"
                    value="<?= e($travelDate) ?>"
                    title="Chọn ngày khởi hành">
            </div>
        </div>

        <?php
        $hasGheTrips = false;
        $hasGiuongTrips = false;
        foreach ($availableTrips as $availTrip) {
            if (($availTrip['loai'] ?? '') === 'ghe') {
                $hasGheTrips = true;
            } elseif (($availTrip['loai'] ?? '') === 'giuong') {
                $hasGiuongTrips = true;
            }
        }
        ?>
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
                <?php if (!$tripsForSelectedType): ?>
                    <p class="booking-no-trip-warning" role="alert">
                        <?= icon('alert-circle', 16) ?>
                        Không có xe mở bán cho <?= e($travelDirection === 've' ? 'chiều về' : 'chiều đi') ?>
                        trên tuyến <?= e($currentRouteInfo['ten']) ?> vào ngày <?= e(date('d/m/Y', strtotime($travelDate))) ?>.
                        Vui lòng đổi chiều, tuyến hoặc ngày trong 15 ngày tới.
                    </p>
                <?php endif; ?>
            </div>

            <div class="field">
                <label for="loai">
                    <?= icon('bus', 17) ?> Loại phương tiện <span class="required">*</span>
                </label>
                <select id="loai" name="loai">
                    <option value="ghe"<?= $selectedType === 'ghe' ? ' selected' : '' ?><?= ($availableTrips && !$hasGheTrips) ? ' disabled' : '' ?>>
                        Ghế ngồi tiện nghi<?= ($availableTrips && !$hasGheTrips) ? ' (Tuyến/ngày này chưa có)' : '' ?>
                    </option>
                    <option value="giuong"<?= $selectedType === 'giuong' ? ' selected' : '' ?><?= ($availableTrips && !$hasGiuongTrips) ? ' disabled' : '' ?>>
                        Giường nằm cao cấp<?= ($availableTrips && !$hasGiuongTrips) ? ' (Tuyến này chỉ chạy ghế ngồi)' : '' ?>
                    </option>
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
                <span class="hint">Nhấn sau khi đổi chiều, tuyến, ngày hoặc loại xe.</span>
            </div>
        </div>
    </div>
</div>
