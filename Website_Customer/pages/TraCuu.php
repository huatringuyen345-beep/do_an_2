<?php
require_once __DIR__ . '/../backend/bootstrap.php';

$pageTitle = 'Tra cứu vé và vận đơn';
$pageDesc = 'Tra cứu trạng thái vé xe hoặc vận đơn Tài Nguyên bằng mã và số điện thoại.';

$result = null;
$lookupError = '';
$lookupType = in_array($_GET['loai'] ?? '', ['ve', 'van-don'], true) ? $_GET['loai'] : 've';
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

if ($lookupCode !== '' || $lookupPhone !== '') {
    if ($lookupCode === '' || $lookupPhone === '') {
        $lookupError = 'Vui lòng nhập đầy đủ mã tra cứu và số điện thoại.';
    } elseif (!preg_match('/^(0|\+84)\d{9,10}$/', $lookupPhone)) {
        $lookupError = 'Số điện thoại không hợp lệ. Ví dụ: 0912345678.';
    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $lookupError = 'Không thể kết nối cơ sở dữ liệu lúc này.';
    } elseif ($lookupType === 've') {
        try {
            $stmt = $conn->prepare(
                "SELECT d.ma_dat_ve, d.ten_khach_hang, d.sdt_khach_hang, d.trang_thai, d.thanh_tien, d.ngay_dat,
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
                 FROM dat_ve d
                 WHERE d.ma_dat_ve = ? AND d.sdt_khach_hang = ?
                 LIMIT 1"
            );
            $stmt->bind_param('ss', $lookupCode, $lookupPhone);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $result = $row ?: false;
            if (!$result) {
                $lookupError = 'Không tìm thấy vé phù hợp. Kiểm tra lại mã vé và số điện thoại đã đặt.';
            }
        } catch (Throwable $error) {
            error_log('Ticket lookup failed: ' . $error->getMessage());
            $lookupError = 'Không thể tra cứu vé lúc này. Vui lòng thử lại sau.';
        }
    } else {
        try {
            $stmt = $conn->prepare(
                "SELECT dv.ma_dat_dich_vu, dv.ho_ten, dv.so_dien_thoai, dv.trang_thai, dv.ngay_dat, dv.ngay_su_dung,
                        dv.dia_chi_don, dv.dia_chi_nhan, ch.ma_van_don, ch.trang_thai_van_don,
                        ch.ten_nguoi_nhan, ch.sdt_nguoi_nhan, ch.loai_hang, ch.khoi_luong_kg
                 FROM dat_dich_vu dv
                 INNER JOIN chi_tiet_hang ch ON ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id
                 WHERE ch.ma_van_don = ? AND (dv.so_dien_thoai = ? OR ch.sdt_nguoi_nhan = ?)
                 LIMIT 1"
            );
            $stmt->bind_param('sss', $lookupCode, $lookupPhone, $lookupPhone);
            $stmt->execute();
            $row = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            $result = $row ?: false;
            if (!$result) {
                $lookupError = 'Không tìm thấy vận đơn phù hợp. Kiểm tra lại mã vận đơn và số điện thoại người gửi hoặc người nhận.';
            }
        } catch (Throwable $error) {
            error_log('Parcel lookup failed: ' . $error->getMessage());
            $lookupError = 'Không thể tra cứu vận đơn lúc này. Vui lòng thử lại sau.';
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
                <p>Chọn loại đơn rồi điền mã và số điện thoại để xem kết quả.</p>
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
                </fieldset>

                <div class="lookup-fields">
                    <div class="lookup-page-field">
                        <label for="lookup-code"><?= $lookupType === 've' ? 'Mã vé' : 'Mã vận đơn' ?> <span class="required">*</span></label>
                        <input id="lookup-code" name="ma" value="<?= e($lookupCode) ?>" placeholder="<?= $lookupType === 've' ? 'Nhập mã vé của bạn' : 'Nhập mã vận đơn' ?>" required maxlength="40" autocomplete="off">
                    </div>
                    <div class="lookup-page-field">
                        <label for="lookup-phone">Số điện thoại <span class="required">*</span></label>
                        <input id="lookup-phone" name="sdt" type="tel" inputmode="tel" autocomplete="tel" value="<?= e($lookupPhone) ?>" placeholder="Ví dụ: 0912 345 678" required>
                    </div>
                </div>
                <button class="lookup-page-submit" type="submit"><?= icon('search', 18) ?> <span>Tra cứu ngay</span></button>
            </form>
        </div>

        <?php if (is_array($result) && $lookupType === 've'): ?>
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
        <?php elseif (is_array($result) && $lookupType === 'van-don'): ?>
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
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
