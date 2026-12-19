<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/data/loader.php';

if (($_GET['action'] ?? '') === 'trips') {
    header('Content-Type: application/json; charset=utf-8');

    $routeSlug = trim((string)($_GET['route'] ?? ''));
    $travelDate = trim((string)($_GET['date'] ?? ''));
    $validDate = preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate) === 1
        && checkdate((int)substr($travelDate, 5, 2), (int)substr($travelDate, 8, 2), (int)substr($travelDate, 0, 4));
    $validRoute = $routeSlug === 'all' || preg_match('/^[a-z0-9-]{1,150}$/', $routeSlug) === 1;

    if (!$validRoute || !$validDate) {
        http_response_code(400);
        echo json_encode(['error' => 'Tuyến đường hoặc ngày khởi hành không hợp lệ.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (!isset($conn) || !($conn instanceof mysqli)) {
        http_response_code(503);
        echo json_encode(['error' => 'Không thể kết nối cơ sở dữ liệu.'], JSON_UNESCAPED_UNICODE);
        exit;
    }

    try {
        require_once __DIR__ . '/../backend/models/DatVeModel.php';
        $model = new DatVeModel($conn);
        $trips = $routeSlug === 'all'
            ? $model->layDanhSachChuyenMoBanMienNam($travelDate)
            : $model->layDanhSachChuyenMoBan($routeSlug, $travelDate);
        echo json_encode(['trips' => $trips], JSON_UNESCAPED_UNICODE);
    } catch (Throwable $error) {
        error_log('LichTrinh trip lookup failed: ' . $error->getMessage());
        http_response_code(500);
        echo json_encode(['error' => 'Không thể tải lịch chuyến. Vui lòng thử lại.'], JSON_UNESCAPED_UNICODE);
    }
    exit;
}

$pageTitle = 'Lịch trình và giá vé';
$pageDesc  = 'Giờ khởi hành, thời gian chạy và giá vé xe ghế ngồi, giường nằm từ Bạc Liêu đi các tỉnh.';
include __DIR__ . '/../includes/header.php';

$groups = array_values(array_unique(array_column($routes, 'nhom')));
?>

<section class="page-head">
    <div class="wrap">
        <h1>Lịch trình & Giá vé các tuyến</h1>
        <p>Giờ khởi hành bên dưới được lấy từ lịch chạy của các tuyến xuất phát tại Bạc Liêu.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <div class="toolbar">
            <div class="toolbar-main">
                <div class="chips" role="group" aria-label="Lọc theo khu vực">
                    <button type="button" class="chip" data-group="all" aria-pressed="true">Tất cả tuyến</button>
                    <?php foreach ($groups as $g): ?>
                        <button type="button" class="chip" data-group="<?= e($g) ?>" aria-pressed="false"><?= e($g) ?></button>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="btn btn-primary btn-sm" id="showAllTrips">
                    <?= icon('bus', 16) ?> <span>Hiển thị danh sách chuyến đi</span>
                </button>
            </div>
            <div>
                <label class="sr-only" for="routeSearch">Tìm điểm đến</label>
                <input type="search" id="routeSearch" placeholder="Tìm điểm đến (ví dụ: Đà Lạt, TP.HCM...)">
            </div>
        </div>

        <div class="route-list" id="routeList">
            <?php foreach ($routes as $r): ?>
                <article class="route-row" id="tuyen-<?= e($r['slug']) ?>" data-group="<?= e($r['nhom']) ?>" data-name="Bạc Liêu <?= e($r['ten']) ?>">
                    <h2 class="route-name">
                        Bạc Liêu – <?= e($r['ten']) ?>
                        <small><?= icon('pin', 14) ?> <?= e($r['nhom']) ?></small>
                    </h2>
                    <div class="route-km">
                        <?= (int)$r['km'] ?> km<br>
                        <span class="muted"><?= icon('clock', 13) ?> <?= e(duration($r['gio'])) ?></span>
                    </div>
                    <div class="times" aria-label="Giờ khởi hành">
                        <?php foreach ($r['khoi_hanh'] as $t): ?>
                            <span><?= e($t) ?></span>
                        <?php endforeach; ?>
                    </div>
                    <div>
                        <?php if ($r['ghe']): ?>
                            <span class="price-line">Ghế ngồi: <b><?= money($r['ghe']) ?></b></span>
                        <?php endif; ?>
                        <?php if ($r['giuong']): ?>
                            <span class="price-line">Giường nằm: <b><?= money($r['giuong']) ?></b></span>
                        <?php endif; ?>
                    </div>
                    <div class="go">
                        <button type="button" class="btn btn-line btn-sm route-trip-button"
                                data-route="<?= e($r['slug']) ?>"
                                data-route-name="<?= e($r['ten']) ?>">
                            <?= icon('clock', 15) ?> <span>Xem chuyến</span>
                        </button>
                        <a class="btn btn-y btn-sm" href="DatVe.php?tuyen=<?= e($r['slug']) ?>">
                            <?= icon('ticket', 15) ?> <span>Đặt vé</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <dialog class="trip-dialog" id="tripDialog" aria-labelledby="tripDialogTitle">
            <div class="trip-dialog-header">
                <div>
                    <span class="trip-dialog-kicker">CHUYẾN ĐANG MỞ BÁN</span>
                    <h2 id="tripDialogTitle">Danh sách chuyến đi</h2>
                </div>
                <button type="button" class="trip-dialog-close" id="tripDialogClose" aria-label="Đóng danh sách chuyến">&times;</button>
            </div>
            <div class="trip-dialog-tools">
                <label for="tripDate"><?= icon('calendar', 16) ?> Ngày khởi hành</label>
                <input type="date" id="tripDate" min="<?= date('Y-m-d') ?>" max="<?= date('Y-m-d', strtotime('+7 days')) ?>" value="<?= date('Y-m-d') ?>">
            </div>
            <div class="trip-dialog-status" id="tripDialogStatus" role="status" aria-live="polite"></div>
            <div class="trip-dialog-list" id="tripDialogList"></div>
        </dialog>

        <p class="empty" id="routeEmpty" hidden>
            <?= icon('alert-circle', 24) ?><br>
            Không tìm thấy tuyến xe phù hợp. Vui lòng thử tìm từ khóa khác hoặc chọn "Tất cả tuyến".
        </p>

        <p class="muted" style="margin-top:24px; font-size:0.9rem;">
            * Giá vé niêm yết trên website là giá vé một chiều cho một hành khách và có thể điều chỉnh theo quy định vào dịp lễ, Tết. Quý khách vui lòng gọi hotline <strong><?= e($company['hotline']) ?></strong> để được nhân viên tư vấn nhanh nhất.
        </p>
    </div>
</section>

<section class="section section-mist">
    <div class="wrap split">
        <div>
            <h2>Điểm đón và trả khách</h2>
            <p>Khách có thể lên xe tại điểm đón của tuyến. Liên hệ nhà xe để xác nhận địa điểm và đăng ký dịch vụ trung chuyển nếu cần.</p>
            <p><a class="btn btn-line" href="DichVu.php#trung-chuyen"><?= icon('car', 18) ?> <span>Tìm hiểu dịch vụ xe trung chuyển</span></a></p>
        </div>
        <div class="panel">
            <h3>Văn phòng nhà xe Tài Nguyên</h3>
            <ul class="tick">
                <li><?= icon('pin', 20) ?> <span><strong>Bạc Liêu:</strong> <?= e($company['dia_chi']) ?></span></li>
                <li><?= icon('phone', 20) ?> <span><strong>Hotline tổng đài:</strong> <?= e($company['hotline']) ?> · <?= e($company['hotline2']) ?></span></li>
                <li><?= icon('clock', 20) ?> <span><strong>Thời gian hoạt động:</strong> <?= e($company['gio_mo']) ?></span></li>
                <li><?= icon('car', 20) ?> <span><strong>Dịch vụ trung chuyển:</strong> Liên hệ nhà xe để xác nhận khu vực phục vụ và chi phí</span></li>
            </ul>
        </div>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
