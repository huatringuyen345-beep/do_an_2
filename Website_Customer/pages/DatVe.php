<?php
require_once __DIR__ . '/../backend/bootstrap.php';
customer_require_account('DatVe.php');
require_once __DIR__ . '/../backend/data/loader.php';
require_once __DIR__ . '/../backend/controllers/DatVeController.php';

$pageTitle = 'Đặt vé online';
$pageDesc  = 'Đặt vé xe Tài Nguyên online: chọn tuyến, giờ chạy, chỗ ngồi và thanh toán.';
$extraScripts = ['../assets/js/booking.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/booking.js')];
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <?php if ($tourName): ?>
            <h1>Đặt vé tour <?= e($tourName) ?></h1>
            <p>Hành trình khởi hành từ Bạc Liêu. Chọn ngày, giờ xe, chỗ ngồi hoặc giường nằm và điểm đón phù hợp.</p>
        <?php else: ?>
            <h1>Đặt vé trực tuyến</h1>
            <p>Chọn tuyến xe, giờ khởi hành, sơ đồ chỗ ngồi mong muốn và nhận xác nhận nhanh chóng từ đội ngũ Tài Nguyên.</p>
        <?php endif; ?>
    </div>
</section>

<?php if ($tourInfo): ?>
    <?php include __DIR__ . '/../includes/booking/tour_modal.php'; ?>
<?php endif; ?>

<section class="section">
    <div class="wrap">
        <?php if ($bookingResult): ?>
            <?php include __DIR__ . '/../includes/booking/booking_success.php'; ?>
        <?php else: ?>
            <?= render_error_alert($errors, 'Chưa đặt được vé. Vui lòng kiểm tra lại:') ?>

            <form id="bookForm" method="post" action="DatVe.php"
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
