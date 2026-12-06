<?php
require_once __DIR__ . '/../backend/bootstrap.php';
customer_require_account('DatVe.php');
require_once __DIR__ . '/../backend/data/loader.php';
require_once __DIR__ . '/../backend/controllers/DatVeController.php';

$pageTitle = 'Đặt vé online';
$pageDesc  = 'Đặt vé xe Tài Nguyên online: chọn tuyến, giờ chạy, chỗ ngồi và thanh toán.';
$extraScripts = [];
include __DIR__ . '/../includes/header.php';

$ticketPrice = (float)($selectedTrip['gia_ve'] ?? 0);
$typeName = $selectedType === 'ghe' ? 'Ghế ngồi' : 'Giường nằm';
$displayedRoute = route_label($currentRouteInfo);
$displayedDate = date('d/m/Y', strtotime($travelDate));
$tourName = isset($_GET['tour']) && is_string($_GET['tour']) ? trim($_GET['tour']) : '';
$tourName = substr($tourName, 0, 160);
$tourInfo = null;
if ($tourName !== '' || !empty($_GET['tuyen'])) {
    try {
        $tourModel = new TourDuLichModel($conn);
        $tourInfo = $tourModel->timTheoSlugHoacTuyen(
            rawurldecode((string)($tourName !== '' ? $_GET['tour'] : '')),
            (string)($_GET['tuyen'] ?? '')
        );
    } catch (Throwable $tourError) {
        error_log('Không thể tải thông tin tour đặt vé: ' . $tourError->getMessage());
    }
}
if ($tourInfo) {
    $tourName = $tourInfo['title'];
}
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
<script>
(function () {
    var modal = document.getElementById('bookingTourModal');
    if (!modal) return;

    var closeModal = function (event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }
        if (typeof modal.close === 'function') modal.close();
        else modal.removeAttribute('open');
    };

    if (typeof modal.showModal === 'function') modal.showModal();
    else modal.setAttribute('open', '');

    document.querySelectorAll('[data-booking-tour-close]').forEach(function (button) {
        button.addEventListener('click', closeModal);
    });
    modal.addEventListener('click', function (event) {
        if (event.target === modal) closeModal();
    });
})();
</script>
<?php endif; ?>

<section class="section">
    <div class="wrap">
        <?php if ($bookingResult): ?>
            <!-- ================= MÀN HÌNH VÉ ĐÃ ĐẶT THÀNH CÔNG ================= -->
            <div class="ticket ticket-ok">
                <div class="ticket-head">
                    <span class="user-role-badge badge-nhan_vien" style="font-size:0.82rem; margin-bottom:8px;">Yêu cầu đặt vé trực tuyến</span>
                    <p style="margin:4px 0 2px;">Mã yêu cầu giữ chỗ</p>
                    <p class="code"><?= e($bookingResult['ma']) ?></p>
                </div>
                <div class="ticket-body">
                    <div class="alert alert-ok" style="margin-bottom:18px;">
                        <p style="font-weight:600; margin-bottom:4px; display:flex; align-items:center; gap:8px;">
                            <?= icon('check-circle', 20) ?> <span>Đã ghi nhận yêu cầu đặt vé thành công!</span>
                        </p>
                        <p style="font-size:0.92rem;">
                            Nhân viên nhà xe Tài Nguyên sẽ liên hệ trực tiếp số điện thoại <strong><?= e($bookingResult['sdt']) ?></strong> để xác nhận tình trạng chỗ và hướng dẫn thanh toán chi tiết.
                        </p>
                    </div>

                    <dl class="kv">
                        <div><dt><?= icon('bus', 18) ?> Tuyến đường</dt><dd><strong><?= e($bookingResult['tuyen']) ?></strong></dd></div>
                        <div><dt><?= icon('calendar', 18) ?> Ngày giờ chạy</dt><dd><?= date('d/m/Y', strtotime($bookingResult['ngay'])) ?> · <?= e($bookingResult['gio']) ?></dd></div>
                        <div><dt><?= icon('tag', 18) ?> Loại phương tiện</dt><dd><?= e($bookingResult['loai']) ?></dd></div>
                        <div><dt><?= icon('ticket', 18) ?> Chỗ đã chọn</dt><dd><span class="tag tag-khuyen-mai" style="font-size:0.95rem;"><?= e(implode(', ', $bookingResult['seats'])) ?></span></dd></div>
                        <div><dt><?= icon('user', 18) ?> Hành khách</dt><dd><?= e($bookingResult['ten']) ?></dd></div>
                        <div><dt><?= icon('card', 18) ?> Hình thức thanh toán</dt><dd><?= e($bookingResult['tt']) ?></dd></div>
                        <?php if (!empty($bookingResult['ghi_chu'])): ?>
                            <div><dt><?= icon('edit', 18) ?> Ghi chú</dt><dd><?= e($bookingResult['ghi_chu']) ?></dd></div>
                        <?php endif; ?>
                        <?php if ($bookingResult['tc']): ?>
                            <div><dt><?= icon('pin', 18) ?> Đón tận nhà</dt><dd><?= e($bookingResult['tc']) ?></dd></div>
                        <?php endif; ?>
                        <div style="border-top:1.5px solid var(--color-border); padding-top:12px; margin-top:6px;">
                            <dt style="font-size:1.05rem; color:var(--color-text); font-weight:700;">Tổng tiền dự kiến</dt>
                            <dd style="font-size:1.35rem; color:var(--color-primary); font-weight:800;"><?= money($bookingResult['tong']) ?></dd>
                        </div>
                    </dl>

                    <div style="display:grid; gap:10px; margin-top:10px;">
                        <?php if (!empty($account)): ?>
                            <a class="btn btn-y btn-block" href="ThanhToan.php?order=<?= e($bookingResult['ma']) ?>">
                                <?= icon('wallet', 18) ?> <span>Tiến hành thanh toán ngay</span>
                            </a>
                            <a class="btn btn-line btn-block" href="TaiKhoan.php?tab=ve">
                                <?= icon('ticket', 18) ?> <span>Xem danh sách vé trong tài khoản</span>
                            </a>
                        <?php endif; ?>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                            <a class="btn btn-g" href="DatVe.php">
                                <?= icon('edit', 16) ?> <span>Đặt thêm vé khác</span>
                            </a>
                            <a class="btn btn-line" href="Index.php">
                                <?= icon('arrow-right', 16) ?> <span>Về trang chủ</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        <?php else: ?>
            <!-- ================= FORM ĐẶT VÉ CHÍNH ================= -->
            <?php if ($errors): ?>
                <div class="alert alert-bad" role="alert">
                    <p style="font-weight:700; margin-bottom:6px; display:flex; align-items:center; gap:8px;">
                        <?= icon('alert-circle', 20) ?> <span>Chưa đặt được vé. Vui lòng kiểm tra lại:</span>
                    </p>
                    <ul>
                        <?php foreach ($errors as $detailedErrors): ?>
                            <li><?= e($detailedErrors) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form id="bookForm" method="post" action="DatVe.php" novalidate>
                <input type="hidden" name="csrf_token" value="<?= e(csrf_token()) ?>">
                <input type="hidden" name="sl" value="<?= (int)$requestedSeatCount ?>">
                <input type="hidden" name="booking_context" value="<?= e($bookingContext) ?>">
                <input type="hidden" name="ghe" id="ghe" value="<?= e($seatsPosted) ?>">

                <div class="book-grid">
                    <div>
                        <!-- BƯỚC 1: CHỌN CHUYẾN XE -->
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
                                <button class="btn btn-line" type="submit" name="booking_action" value="refresh">
                                    <span>Cập nhật chuyến và sơ đồ ghế</span>
                                </button>
                            </div>
                        </div>

                        <!-- BƯỚC 2: CHỌN VỊ TRÍ CHỖ NGỒI / GIƯỜNG NẰM -->
                        <div class="book-sec">
                            <h2><span class="n">2</span> Chọn vị trí chỗ mong muốn</h2>
                            <p class="hint" style="margin-top:-10px; margin-bottom:12px;">
                                Chọn chuyến đã lên lịch rồi bấm “Cập nhật chuyến và sơ đồ ghế”. Bấm vào chỗ trống để chọn hoặc bỏ chọn; mỗi thao tác sẽ tải lại trang.
                            </p>

                            <div class="seat-legend">
                                <span><i></i> Chỗ còn trống</span>
                                <span><i class="i-pick"></i> Chỗ bạn đang chọn</span>
                                <span><i class="i-taken"></i> Chỗ đã có người đặt</span>
                            </div>

                            <?php if ($capacity < 1): ?>
                                <p class="hint" role="status" style="margin-bottom:12px;">Chưa có chuyến mở bán còn chỗ cho ngày và loại xe đã chọn. Hãy chọn ngày khác hoặc đổi loại xe.</p>
                            <?php elseif (!in_array($seatInformation['trang_thai'], ['mo_ban', 'het_cho'], true)): ?>
                                <p class="hint" role="status" style="margin-bottom:12px;">Chuyến xe không còn mở bán.</p>
                            <?php else: ?>
                                <p class="hint" role="status" style="margin-bottom:12px;">
                                    Đã đặt <?= (int)$seatInformation['so_ghe_da_dat'] ?> / <?= $capacity ?> chỗ
                                    · Còn trống <?= (int)$seatInformation['so_ghe_con_trong'] ?> chỗ.
                                </p>
                            <?php endif; ?>
                            <?php if ($capacity > 0): ?>
                            <div class="seatmap">
                                <?php if ($selectedType === 'ghe'): ?>
                                    <div class="deck">
                                        <h3>Xe ghế ngồi (<?= $capacity ?> chỗ)</h3>
                                        <div class="deck-grid sit">
                                            <?php for ($sequenceNumber = 1; $sequenceNumber <= $capacity; $sequenceNumber++): ?>
                                                <?php if (($sequenceNumber - 1) % 4 === 2): ?><span class="gap" aria-hidden="true"></span><?php endif; ?>
                                                <?php $seatCodeValue = 'G' . str_pad((string)$sequenceNumber, 2, '0', STR_PAD_LEFT); ?>
                                                <button type="submit" class="seat" name="toggle_seat" value="<?= e($seatCodeValue) ?>"
                                                    aria-pressed="<?= in_array($seatCodeValue, $selectedSeats, true) ? 'true' : 'false' ?>"
                                                    aria-label="Chỗ <?= e($seatCodeValue) ?><?= in_array($seatCodeValue, $bookedSeats, true) ? ', đã có người đặt' : '' ?>"
                                                    <?= ($capacity < 1 || $seatInformation['trang_thai'] !== 'mo_ban' || in_array($seatCodeValue, $bookedSeats, true)) ? 'disabled' : '' ?>>
                                                    <?= (int)$sequenceNumber ?>
                                                </button>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                <?php else: ?>
                                    <?php
                                    $lowerDeckBedCount = (int)ceil($capacity / 2);
                                    $upperDeckBedCount = (int)floor($capacity / 2);
                                    foreach (['D' => ['Tầng dưới', $lowerDeckBedCount], 'T' => ['Tầng trên', $upperDeckBedCount]] as $deck => $deckInformation):
                                    ?>
                                        <div class="deck">
                                            <h3><?= e($deckInformation[0]) ?> (<?= (int)$deckInformation[1] ?> chỗ)</h3>
                                            <div class="deck-grid bed">
                                                <?php for ($sequenceNumber = 1; $sequenceNumber <= $deckInformation[1]; $sequenceNumber++): ?>
                                                    <?php if (($sequenceNumber - 1) % 3 === 1): ?><span class="gap" aria-hidden="true"></span><?php endif; ?>
                                                    <?php $seatCodeValue = $deck . str_pad((string)$sequenceNumber, 2, '0', STR_PAD_LEFT); ?>
                                                    <button type="submit" class="seat" name="toggle_seat" value="<?= e($seatCodeValue) ?>"
                                                        aria-pressed="<?= in_array($seatCodeValue, $selectedSeats, true) ? 'true' : 'false' ?>"
                                                        aria-label="Chỗ <?= e($seatCodeValue) ?><?= in_array($seatCodeValue, $bookedSeats, true) ? ', đã có người đặt' : '' ?>"
                                                        <?= ($capacity < 1 || $seatInformation['trang_thai'] !== 'mo_ban' || in_array($seatCodeValue, $bookedSeats, true)) ? 'disabled' : '' ?>>
                                                        <?= (int)$sequenceNumber ?>
                                                    </button>
                                                <?php endfor; ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                            <?php if ($requestedSeatCount > 1): ?>
                                <p class="hint" style="margin-top:12px;">Bạn dự định đi <?= (int)$requestedSeatCount ?> người, hãy chọn đủ <?= (int)$requestedSeatCount ?> chỗ.</p>
                            <?php endif; ?>
                        </div>

                        <!-- BƯỚC 3: THÔNG TIN HÀNH KHÁCH & THANH TOÁN -->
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

                                <!-- Dịch vụ trung chuyển đón tận nhà -->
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
                    </div>

                    <!-- ASIDE: TÓM TẮT THÔNG TIN VÉ (STICKY) -->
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
                            <div><dt>Chỗ chọn</dt><dd><?= $selectedSeats ? e(implode(', ', $selectedSeats)) : 'Chưa chọn' ?></dd></div>
                            <div><dt>Đơn giá</dt><dd><?= $selectedTrip ? money($ticketPrice) : '—' ?></dd></div>
                        </dl>

                        <div class="total">
                            <span>Tổng tạm tính:</span>
                            <strong><?= $selectedTrip ? money($ticketPrice * count($selectedSeats)) : '—' ?></strong>
                        </div>

                        <button class="btn btn-y btn-block" type="submit" style="margin-bottom:12px;"<?= (!$selectedTrip || !$selectedSeats || count($selectedSeats) !== $requestedSeatCount) ? ' disabled' : '' ?>>
                            <?= icon('check', 18) ?> <span>Xác nhận đặt vé</span>
                        </button>

                        <ul class="summary-features">
                            <li><?= icon('shield-check', 16) ?> <span>Cam kết giữ đúng vị trí chỗ</span></li>
                            <li><?= icon('phone', 16) ?> <span>Nhà xe xác nhận nhanh chóng</span></li>
                            <li><?= icon('clock', 16) ?> <span>Hỗ trợ đổi chuyến trước 24h</span></li>
                        </ul>
                    </aside>
                </div>
            </form>

        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
