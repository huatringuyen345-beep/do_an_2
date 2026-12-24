<?php
require_once __DIR__ . '/../backend/bootstrap.php';

$pageTitle = 'Tra cứu vé, vận đơn & tour du lịch';
$pageDesc = 'Tra cứu trạng thái vé xe, vận đơn hoặc yêu cầu tour du lịch Tài Nguyên bằng số điện thoại.';

$results = [];
$tourResults = [];
$lookupError = '';
$lookupType = in_array($_GET['loai'] ?? '', ['ve', 'van-don', 'tour'], true) ? $_GET['loai'] : 've';
$lookupCode = strtoupper(trim((string)($_GET['ma'] ?? '')));
$lookupPhone = preg_replace('/[\s.\-]/', '', trim((string)($_GET['sdt'] ?? '')));

$ticketStatusLabels = [
    'cho_xac_nhan' => 'Chờ xác nhận',
    'da_xac_nhan' => 'Đã xác nhận',
    'da_thanh_toan' => 'Đã thanh toán',
    'da_huy' => 'Đã hủy',
    'hoan_tien' => 'Hoàn tiền',
];
$ticketStatusClasses = [
    'cho_xac_nhan' => 'pending',
    'da_xac_nhan' => 'info',
    'da_thanh_toan' => 'success',
    'da_huy' => 'danger',
    'hoan_tien' => 'info',
];
$parcelStatusLabels = [
    'cho_lay_hang' => 'Chờ lấy hàng',
    'da_nhan_hang' => 'Đã nhận hàng',
    'dang_van_chuyen' => 'Đang vận chuyển',
    'da_den_noi' => 'Đã đến nơi',
    'da_giao' => 'Đã giao',
    'that_bai' => 'Giao không thành công',
    'da_huy' => 'Đã hủy',
];
$parcelStatusClasses = [
    'cho_lay_hang' => 'pending',
    'da_nhan_hang' => 'info',
    'dang_van_chuyen' => 'info',
    'da_den_noi' => 'info',
    'da_giao' => 'success',
    'that_bai' => 'danger',
    'da_huy' => 'danger',
];
$serviceStatusLabels = [
    'cho_xu_ly' => 'Chờ xử lý',
    'da_xac_nhan' => 'Đã xác nhận',
    'dang_thuc_hien' => 'Đang thực hiện',
    'hoan_thanh' => 'Hoàn thành',
    'da_huy' => 'Đã hủy',
];
$tourStatusLabels = [
    'cho_xu_ly' => 'Chờ xử lý',
    'da_lien_he' => 'Đã liên hệ',
    'da_xac_nhan' => 'Đã xác nhận',
    'da_huy' => 'Đã hủy',
];
$tourStatusClasses = [
    'cho_xu_ly' => 'pending',
    'da_lien_he' => 'info',
    'da_xac_nhan' => 'success',
    'da_huy' => 'danger',
];

if ($lookupCode !== '' || $lookupPhone !== '') {
    if ($lookupPhone === '') {
        $lookupError = 'Vui lòng nhập số điện thoại để tra cứu (mã đơn không bắt buộc).';
    } elseif (!preg_match('/^(0|\+84)\d{9,10}$/', $lookupPhone)) {
        $lookupError = 'Số điện thoại không hợp lệ. Ví dụ: 0912345678.';
    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $lookupError = 'Không thể kết nối cơ sở dữ liệu lúc này.';
    } else {
        if ($lookupType === 've') {
            try {
                $baseSelect = "SELECT d.ma_dat_ve, d.ten_khach_hang, d.sdt_khach_hang, d.trang_thai, d.thanh_tien, d.ngay_dat,
                            (SELECT GROUP_CONCAT(DISTINCT CONCAT(td.ten_tuyen, ' · ', DATE_FORMAT(cx.gio_khoi_hanh, '%d/%m/%Y %H:%i'))
                             SEPARATOR '; ')
                             FROM chi_tiet_ve ct
                             INNER JOIN chuyen_xe cx ON cx.ma_chuyen = ct.ma_chuyen
                             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
                             WHERE ct.ma_dat_ve_id = d.ma_dat_ve_id) AS thong_tin_chuyen,
                            (SELECT GROUP_CONCAT(DISTINCT gx.so_ghe ORDER BY gx.so_ghe SEPARATOR ', ')
                             FROM chi_tiet_ve ct
                             INNER JOIN ghe_xe gx ON gx.ma_ghe = ct.ma_ghe
                             WHERE ct.ma_dat_ve_id = d.ma_dat_ve_id AND ct.trang_thai <> 'da_huy') AS danh_sach_ghe
                     FROM dat_ve d ";
                if ($lookupCode !== '') {
                    $stmt = $conn->prepare($baseSelect . 'WHERE d.ma_dat_ve = ? AND d.sdt_khach_hang = ? ORDER BY d.ngay_dat DESC LIMIT 20');
                    $stmt->bind_param('ss', $lookupCode, $lookupPhone);
                } else {
                    $stmt = $conn->prepare($baseSelect . 'WHERE d.sdt_khach_hang = ? ORDER BY d.ngay_dat DESC LIMIT 20');
                    $stmt->bind_param('s', $lookupPhone);
                }
                $stmt->execute();
                $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            } catch (Throwable $error) {
                error_log('Ticket lookup failed: ' . $error->getMessage());
                $lookupError = 'Không thể tra cứu vé lúc này. Vui lòng thử lại sau.';
            }
        } elseif ($lookupType === 'van-don') {
            try {
                $baseSelect = "SELECT dv.ma_dat_dich_vu, dv.ho_ten, dv.so_dien_thoai, dv.trang_thai, dv.ngay_dat, dv.ngay_su_dung,
                            dv.dia_chi_don, dv.dia_chi_nhan, ch.ma_van_don, ch.trang_thai_van_don,
                            ch.ten_nguoi_nhan, ch.sdt_nguoi_nhan, ch.loai_hang, ch.khoi_luong_kg
                     FROM dat_dich_vu dv
                     INNER JOIN chi_tiet_hang ch ON ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ";
                if ($lookupCode !== '') {
                    $stmt = $conn->prepare($baseSelect . 'WHERE ch.ma_van_don = ? AND (dv.so_dien_thoai = ? OR ch.sdt_nguoi_nhan = ?) ORDER BY dv.ngay_dat DESC LIMIT 20');
                    $stmt->bind_param('sss', $lookupCode, $lookupPhone, $lookupPhone);
                } else {
                    $stmt = $conn->prepare($baseSelect . 'WHERE (dv.so_dien_thoai = ? OR ch.sdt_nguoi_nhan = ?) ORDER BY dv.ngay_dat DESC LIMIT 20');
                    $stmt->bind_param('ss', $lookupPhone, $lookupPhone);
                }
                $stmt->execute();
                $results = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                $stmt->close();
            } catch (Throwable $error) {
                error_log('Parcel lookup failed: ' . $error->getMessage());
                $lookupError = 'Không thể tra cứu vận đơn lúc này. Vui lòng thử lại sau.';
            }
        }

        // Luôn tra thêm yêu cầu tour du lịch khi chọn tab "tour" hoặc khi chỉ nhập số điện thoại.
        if ($lookupType === 'tour' || $lookupCode === '') {
            try {
                $tourSelect = "SELECT yc.ma_yeu_cau, yc.ho_ten, yc.so_dien_thoai, yc.email, yc.ngay_khoi_hanh,
                                      yc.so_khach, yc.so_dem, yc.tong_tien_tham_khao, yc.ghi_chu, yc.trang_thai, yc.ngay_tao,
                                      td.ten_tour, ks.ten_khach_san
                               FROM tour_combo_yeu_cau yc
                               INNER JOIN tour_combo tc ON tc.ma_tour_combo = yc.ma_tour_combo
                               INNER JOIN tour_du_lich td ON td.ma_tour = tc.ma_tour
                               INNER JOIN khach_san_lien_ket ks ON ks.ma_khach_san_lien_ket = tc.ma_khach_san_lien_ket ";
                if ($lookupType === 'tour' && $lookupCode !== '') {
                    $cleanTourId = (int) preg_replace('/\D+/', '', $lookupCode);
                    if ($cleanTourId > 0) {
                        $stmt = $conn->prepare($tourSelect . 'WHERE yc.ma_yeu_cau = ? AND yc.so_dien_thoai = ? ORDER BY yc.ngay_tao DESC LIMIT 20');
                        $stmt->bind_param('is', $cleanTourId, $lookupPhone);
                        $stmt->execute();
                        $tourResults = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                        $stmt->close();
                    }
                } else {
                    $stmt = $conn->prepare($tourSelect . 'WHERE yc.so_dien_thoai = ? ORDER BY yc.ngay_tao DESC LIMIT 20');
                    $stmt->bind_param('s', $lookupPhone);
                    $stmt->execute();
                    $tourResults = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
                    $stmt->close();
                }
            } catch (Throwable $error) {
                error_log('Tour request lookup failed: ' . $error->getMessage());
                if ($lookupType === 'tour') {
                    $lookupError = 'Không thể tra cứu yêu cầu tour lúc này. Vui lòng thử lại sau.';
                }
            }
        }

        if ($lookupError === '' && !$results && !$tourResults) {
            if ($lookupType === 'tour') {
                $lookupError = $lookupCode !== ''
                    ? 'Không tìm thấy yêu cầu tour phù hợp. Kiểm tra lại mã yêu cầu và số điện thoại.'
                    : 'Không tìm thấy yêu cầu tour du lịch nào gắn với số điện thoại này.';
            } elseif ($lookupType === 've') {
                $lookupError = $lookupCode !== ''
                    ? 'Không tìm thấy vé phù hợp. Kiểm tra lại mã vé và số điện thoại đã đặt.'
                    : 'Không tìm thấy vé xe hoặc yêu cầu tour nào gắn với số điện thoại này.';
            } else {
                $lookupError = $lookupCode !== ''
                    ? 'Không tìm thấy vận đơn phù hợp. Kiểm tra lại mã vận đơn và số điện thoại người gửi hoặc người nhận.'
                    : 'Không tìm thấy vận đơn hoặc yêu cầu tour nào gắn với số điện thoại này.';
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<section class="lookup-page-head">
    <div class="wrap">
        <p class="lookup-page-eyebrow">TRA CỨU ĐƠN HÀNG</p>
        <h1>Tra cứu vé & vận đơn</h1>
        <p>Kiểm tra hành trình vé xe hoặc tình trạng gửi hàng bằng mã đơn và số điện thoại đã đăng ký.</p>
    </div>
</section>

<section class="lookup-page-body">
    <div class="lookup-page-content">
        <?php if ($lookupError !== ''): ?>
            <div class="lookup-alert" role="alert">
                <?= icon('alert-circle', 20) ?>
                <div><?= e($lookupError) ?></div>
            </div>
        <?php endif; ?>

        <div class="lookup-card">
            <div class="lookup-card-heading">
                <h2>Thông tin tra cứu</h2>
                <p>Chọn loại đơn rồi nhập số điện thoại (mã đơn không bắt buộc) để xem kết quả.</p>
            </div>
            <form class="lookup-page-form" method="get" action="TraCuu.php">
                <fieldset class="lookup-page-types">
                    <legend>Loại cần tra cứu</legend>
                    <label class="lookup-type-option <?= $lookupType === 've' ? 'is-active' : '' ?>">
                        <input type="radio" name="loai" value="ve" <?= $lookupType === 've' ? 'checked' : '' ?>>
                        <span class="lookup-type-icon"><?= icon('ticket', 18) ?></span>
                        <span>Vé xe</span>
                    </label>
                    <label class="lookup-type-option <?= $lookupType === 'van-don' ? 'is-active' : '' ?>">
                        <input type="radio" name="loai" value="van-don" <?= $lookupType === 'van-don' ? 'checked' : '' ?>>
                        <span class="lookup-type-icon"><?= icon('box', 18) ?></span>
                        <span>Vận đơn</span>
                    </label>
                    <label class="lookup-type-option <?= $lookupType === 'tour' ? 'is-active' : '' ?>">
                        <input type="radio" name="loai" value="tour" <?= $lookupType === 'tour' ? 'checked' : '' ?>>
                        <span class="lookup-type-icon"><?= icon('map', 18) ?></span>
                        <span>Tour du lịch</span>
                    </label>
                </fieldset>

                <div class="lookup-fields">
                    <div class="lookup-page-field">
                        <label for="lookup-code"><?= $lookupType === 've' ? 'Mã vé' : ($lookupType === 'tour' ? 'Mã yêu cầu tour' : 'Mã vận đơn') ?> <span class="muted">(tùy chọn)</span></label>
                        <input id="lookup-code" name="ma" value="<?= e($lookupCode) ?>" placeholder="Để trống nếu chỉ tìm bằng SĐT" maxlength="40" autocomplete="off">
                    </div>
                    <div class="lookup-page-field">
                        <label for="lookup-phone">Số điện thoại <span class="required">*</span></label>
                        <input id="lookup-phone" name="sdt" type="tel" inputmode="tel" autocomplete="tel" value="<?= e($lookupPhone) ?>" placeholder="Ví dụ: 0912 345 678" required>
                    </div>
                </div>
                <button class="lookup-page-submit" type="submit"><?= icon('search', 18) ?> <span>Tra cứu ngay</span></button>
            </form>
        </div>

        <?php if ($results && $lookupType === 've'): ?>
            <?php foreach ($results as $result): ?>
                <div class="lookup-result-card">
                    <div class="lookup-result-head">
                        <div>
                            <span class="lookup-result-label">Thông tin vé xe</span>
                            <h2><?= e($result['ma_dat_ve']) ?></h2>
                        </div>
                        <span class="lookup-status lookup-status--<?= e($ticketStatusClasses[$result['trang_thai']] ?? 'info') ?>"><?= e($ticketStatusLabels[$result['trang_thai']] ?? $result['trang_thai']) ?></span>
                    </div>
                    <dl class="lookup-result-grid">
                        <div><dt>Hành khách</dt><dd><?= e($result['ten_khach_hang']) ?></dd></div>
                        <?php if (!empty($result['thong_tin_chuyen'])): ?><div><dt>Chuyến đi</dt><dd><?= e($result['thong_tin_chuyen']) ?></dd></div><?php endif; ?>
                        <?php if (!empty($result['danh_sach_ghe'])): ?><div><dt>Ghế / giường</dt><dd><?= e($result['danh_sach_ghe']) ?></dd></div><?php endif; ?>
                        <div><dt>Ngày đặt</dt><dd><?= date('d/m/Y H:i', strtotime($result['ngay_dat'])) ?></dd></div>
                        <div><dt>Thành tiền</dt><dd><?= money((float)$result['thanh_tien']) ?></dd></div>
                    </dl>
                </div>
            <?php endforeach; ?>
        <?php elseif ($results && $lookupType === 'van-don'): ?>
            <?php foreach ($results as $result): ?>
                <div class="lookup-result-card">
                    <div class="lookup-result-head">
                        <div>
                            <span class="lookup-result-label">Thông tin vận đơn</span>
                            <h2><?= e($result['ma_van_don']) ?></h2>
                        </div>
                        <span class="lookup-status lookup-status--<?= e($parcelStatusClasses[$result['trang_thai_van_don']] ?? 'info') ?>"><?= e($parcelStatusLabels[$result['trang_thai_van_don']] ?? $result['trang_thai_van_don']) ?></span>
                    </div>
                    <dl class="lookup-result-grid">
                        <div><dt>Mã đơn dịch vụ</dt><dd><?= e($result['ma_dat_dich_vu']) ?></dd></div>
                        <div><dt>Người gửi</dt><dd><?= e($result['ho_ten']) ?></dd></div>
                        <div><dt>Người nhận</dt><dd><?= e($result['ten_nguoi_nhan']) ?></dd></div>
                        <div><dt>Loại hàng</dt><dd><?= e($result['loai_hang']) ?><?php if (!empty($result['khoi_luong_kg'])): ?> · <?= (float)$result['khoi_luong_kg'] ?> kg<?php endif; ?></dd></div>
                        <?php if (!empty($result['dia_chi_don'])): ?><div><dt>Điểm nhận</dt><dd><?= e($result['dia_chi_don']) ?></dd></div><?php endif; ?>
                        <?php if (!empty($result['dia_chi_nhan'])): ?><div><dt>Điểm giao</dt><dd><?= e($result['dia_chi_nhan']) ?></dd></div><?php endif; ?>
                        <div><dt>Trạng thái đơn</dt><dd><?= e($serviceStatusLabels[$result['trang_thai']] ?? $result['trang_thai']) ?></dd></div>
                    </dl>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($tourResults): ?>
            <?php foreach ($tourResults as $tour): ?>
                <div class="lookup-result-card">
                    <div class="lookup-result-head">
                        <div>
                            <span class="lookup-result-label">Yêu cầu tour du lịch</span>
                            <h2>#<?= (int) $tour['ma_yeu_cau'] ?> · <?= e($tour['ten_tour']) ?></h2>
                        </div>
                        <span class="lookup-status lookup-status--<?= e($tourStatusClasses[$tour['trang_thai']] ?? 'info') ?>"><?= e($tourStatusLabels[$tour['trang_thai']] ?? $tour['trang_thai']) ?></span>
                    </div>
                    <dl class="lookup-result-grid">
                        <div><dt>Khách hàng</dt><dd><?= e($tour['ho_ten']) ?></dd></div>
                        <div><dt>Khách sạn liên kết</dt><dd><?= e($tour['ten_khach_san']) ?></dd></div>
                        <div><dt>Ngày khởi hành</dt><dd><?= date('d/m/Y', strtotime($tour['ngay_khoi_hanh'])) ?></dd></div>
                        <div><dt>Số khách / Số đêm</dt><dd><?= (int) $tour['so_khach'] ?> khách · <?= (int) $tour['so_dem'] ?> đêm</dd></div>
                        <div><dt>Tổng tham khảo</dt><dd><?= money((float) $tour['tong_tien_tham_khao']) ?></dd></div>
                        <div><dt>Ngày gửi yêu cầu</dt><dd><?= date('d/m/Y H:i', strtotime($tour['ngay_tao'])) ?></dd></div>
                        <?php if (!empty($tour['ghi_chu'])): ?><div><dt>Ghi chú</dt><dd><?= e($tour['ghi_chu']) ?></dd></div><?php endif; ?>
                    </dl>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
