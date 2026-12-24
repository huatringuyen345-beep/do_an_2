<aside class="summary">
    <h2>
        <span>Thông tin vé xe</span>
        <span class="user-role-badge badge-nhan_vien" style="font-size:0.75rem;">Trực tuyến</span>
    </h2>

    <dl>
        <div><dt>Tuyến</dt><dd><?= e($displayedRoute) ?></dd></div>
        <div><dt>Ngày đi</dt><dd><?= e($displayedDate) ?></dd></div>
        <div><dt>Giờ chạy</dt><dd><?= $requestedDepartureTime !== '' ? e($requestedDepartureTime) : 'Chưa có chuyến' ?></dd></div>
        <div><dt>Loại xe</dt><dd><?= e($typeName) ?></dd></div>
        <div><dt>Số vé</dt><dd id="summaryTicketCount"><?= (int)$requestedSeatCount ?> vé</dd></div>
        <div><dt>Chỗ chọn</dt><dd><?= $selectedSeats ? e(implode(', ', $selectedSeats)) : 'Chưa chọn' ?></dd></div>
        <div><dt>Đơn giá</dt><dd><?= $selectedTrip ? money($ticketPrice) : '—' ?></dd></div>
    </dl>

    <?php if (!empty($appliedPromotion)): ?>
    <dl class="coupon-price-breakdown">
        <div><dt>Tiền vé</dt><dd><?= money($ticketSubtotal) ?></dd></div>
        <div><dt>Giảm (<?= e($appliedPromotion['code']) ?>)</dt><dd>−<?= money($couponDiscount) ?></dd></div>
    </dl>
    <?php endif; ?>

    <div class="total">
        <span>Tổng tạm tính:</span>
        <strong><?= $selectedTrip ? money($payableAmount) : '—' ?></strong>
    </div>

    <button class="btn btn-y btn-block" id="summarySubmitBtn" type="submit" data-submit-state style="margin-bottom:12px;"<?= (!$selectedTrip || !$selectedSeats || count($selectedSeats) !== $requestedSeatCount) ? ' disabled' : '' ?>>
        <?= icon('check', 18) ?> <span data-submit-label>Xác nhận đặt vé</span>
    </button>

    <?= render_summary_features([
        ['shield-check', 'Cam kết giữ đúng vị trí chỗ'],
        ['phone', 'Nhà xe xác nhận nhanh chóng'],
        ['clock', 'Hỗ trợ đổi chuyến trước 24h'],
    ]) ?>
</aside>
