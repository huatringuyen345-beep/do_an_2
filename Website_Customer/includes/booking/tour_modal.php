<dialog class="booking-tour-modal" id="bookingTourModal" aria-labelledby="bookingTourModalTitle">
    <button type="button" class="booking-tour-modal-close" data-booking-tour-close aria-label="Đóng">&times;</button>
    <img class="booking-tour-modal-image" src="<?= e($tourInfo['image']) ?>" alt="Hình ảnh <?= e($tourInfo['title']) ?>">
    <div class="booking-tour-modal-body">
        <?php if (!empty($tourInfo['duration'])): ?>
            <span class="booking-tour-duration"><?= e($tourInfo['duration']) ?></span>
        <?php endif; ?>
        <h2 id="bookingTourModalTitle"><?= e($tourInfo['title']) ?></h2>
        <p><?= e($tourInfo['details']) ?></p>
        <dl>
            <div><dt>Điểm tham quan</dt><dd><?= e($tourInfo['places']) ?></dd></div>
            <?php if (!empty($tourInfo['vehicles'])): ?>
                <div><dt>Loại xe</dt><dd><?= e($tourInfo['vehicles']) ?></dd></div>
            <?php endif; ?>
        </dl>
        <?php if (!empty($tourInfo['note'])): ?>
            <p class="booking-tour-note"><?= e($tourInfo['note']) ?></p>
        <?php endif; ?>
        <button type="button" class="btn btn-primary" data-booking-tour-close>Tiếp tục đặt vé</button>
    </div>
</dialog>
