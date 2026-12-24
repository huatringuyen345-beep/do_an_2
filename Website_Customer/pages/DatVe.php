<?php
require_once __DIR__ . '/../backend/bootstrap.php';
customer_require_account('DatVe.php');
require_once __DIR__ . '/../backend/data/loader.php';
require_once __DIR__ . '/../backend/controllers/DatVeController.php';

$pageTitle = 'Đặt vé xe thường xuyên';
$pageDesc  = 'Đặt vé xe Tài Nguyên theo lịch chạy thường xuyên: chọn tuyến, chiều đi hoặc về, giờ chạy và chỗ ngồi.';
$extraScripts = ['../assets/js/booking.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/booking.js')];
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1>Đặt vé xe thường xuyên</h1>
        <p>Chọn lịch chạy một chiều đi hoặc về, ngày, xe và chỗ ngồi. Gói du lịch được xem và tính giá riêng.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <?php if ($bookingResult): ?>
            <?php include __DIR__ . '/../includes/booking/booking_success.php'; ?>
        <?php else: ?>
            <?= render_error_alert($errors, 'Chưa đặt được vé. Vui lòng kiểm tra lại:') ?>
            <?php if (!empty($bookingUiNotice)): ?>
                <div class="booking-update-toast" id="bookingUpdateToast" role="status" aria-live="polite">
                    <?= icon('check-circle', 18) ?>
                    <span><?= e($bookingUiNotice) ?></span>
                    <button type="button" aria-label="Đóng thông báo" data-booking-toast-close>&times;</button>
                </div>
            <?php endif; ?>

            <form id="bookForm" method="post" action="DatVe.php#step-trip"
                data-selected-count="<?= (int)count($selectedSeats) ?>"
                data-has-trip="<?= $selectedTrip ? '1' : '0' ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="booking_context" value="<?= e($bookingContext) ?>">
                <input type="hidden" name="ghe" id="ghe" value="<?= e($seatsPosted) ?>">

                <div class="book-grid">
                    <div>
                        <?php include __DIR__ . '/../includes/booking/step_trip.php'; ?>
                        <?php include __DIR__ . '/../includes/booking/step_seats.php'; ?>
                        <?php include __DIR__ . '/../includes/booking/step_passenger.php'; ?>
                    </div>
                    <?php include __DIR__ . '/../includes/booking/summary_sidebar.php'; ?>
                </div>
            </form>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
