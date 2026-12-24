<?php
require_once __DIR__ . '/../backend/bootstrap.php';
customer_require_account('DatDichVu.php');
require_once __DIR__ . '/../backend/data/loader.php';
require_once __DIR__ . '/../backend/controllers/DichVuController.php';
require_once __DIR__ . '/../backend/models/KhachSanLienKetModel.php';

$pageTitle = 'Đăng ký dịch vụ Tài Nguyên';
$pageDesc  = 'Đăng ký gửi hàng, xe trung chuyển và yêu cầu tư vấn khách sạn của Tài Nguyên.';
$extraScripts = ['../assets/js/service-booking.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/service-booking.js')];
include __DIR__ . '/../includes/header.php';

$serviceCatalog = [];
$stmt = $conn->prepare('SELECT ma_dich_vu, ten_dich_vu, loai_dich_vu, gia_tham_khao, mo_ta FROM dich_vu WHERE trang_thai = "hoat_dong" AND loai_dich_vu IN ("van_chuyen_hang", "trung_chuyen", "khach_san") ORDER BY ma_dich_vu');
$stmt->execute();
$result = $stmt->get_result();
while ($row = $result->fetch_assoc()) {
    $serviceCatalog[(int)$row['ma_dich_vu']] = [
        'slug' => $row['loai_dich_vu'],
        'ten' => $row['ten_dich_vu'],
        'gia' => (float)($row['gia_tham_khao'] ?? 0),
        'mota' => $row['mo_ta'] ?? '',
    ];
}
$stmt->close();

$selectedServiceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT);
if (!$selectedServiceId) {
    $selectedSlug = $_GET['service'] ?? '';
    foreach ($serviceCatalog as $serviceId => $service) {
        if ($service['slug'] === $selectedSlug) {
            $selectedServiceId = $serviceId;
            break;
        }
    }
}
$selectedServiceId = isset($serviceCatalog[$selectedServiceId]) ? $selectedServiceId : (array_key_first($serviceCatalog) ?: null);
$selectedServiceInfo = $selectedServiceId === null ? null : $serviceCatalog[$selectedServiceId];
$selectedServiceSlug = $selectedServiceInfo['slug'] ?? '';
$isFreightService = $selectedServiceSlug === 'van_chuyen_hang';
$hotelPartners = (new KhachSanLienKetModel($conn))->layDanhSachHoatDong();
$hotelProvinces = [];
$selectedHotelProvince = '';
foreach ($hotelPartners as $hotelRow) {
    $prov = trim((string) ($hotelRow['tinh_thanh'] ?? ''));
    if ($prov !== '' && !in_array($prov, $hotelProvinces, true)) {
        $hotelProvinces[] = $prov;
    }
}
sort($hotelProvinces, SORT_NATURAL | SORT_FLAG_CASE);
$requestedHotelId = filter_var($_POST['hotel_partner_id'] ?? $_GET['hotel'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$selectedHotelId = $requestedHotelId !== false && isset($hotelPartners)
    ? (int) $requestedHotelId
    : 0;
$matchedHotels = array_values(array_filter($hotelPartners, static function ($hotel) use ($selectedHotelId) {
    return (int) $hotel['ma_khach_san_lien_ket'] === $selectedHotelId;
}));
if ($selectedHotelId && !$matchedHotels) {
    $selectedHotelId = 0;
} elseif ($matchedHotels) {
    $selectedHotelProvince = trim((string) ($matchedHotels[0]['tinh_thanh'] ?? ''));
}
if ($selectedHotelProvince === '' && isset($_POST['hotel_province']) && is_string($_POST['hotel_province'])) {
    $postedProv = trim($_POST['hotel_province']);
    if (in_array($postedProv, $hotelProvinces, true)) {
        $selectedHotelProvince = $postedProv;
    }
}
?>

<section class="page-head">
    <div class="wrap">
        <h1>Đăng ký dịch vụ Tài Nguyên</h1>
        <p>Gửi hàng, xe trung chuyển và gửi yêu cầu tư vấn khách sạn tại các điểm đến.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <?php if (!empty($successMessage)): ?>
            <div class="alert alert-ok" role="alert">
                <p style="font-weight:700; display:flex; align-items:center; gap:8px;">
                    <?= icon('check-circle', 20) ?> <span><?= e($successMessage) ?></span>
                </p>
            </div>
        <?php endif; ?>
        <?= render_error_alert($errors, 'Vui lòng kiểm tra lại thông tin:') ?>

        <form method="post" action="DatDichVu.php" class="booking-card" novalidate>
            <?= csrf_field() ?>

            <div class="book-grid">
                <div class="book-main">
                    <!-- BƯỚC 1: CHỌN DỊCH VỤ -->
                    <div class="book-sec">
                        <h2><span class="n">1</span> Chọn loại dịch vụ cần sử dụng</h2>
                        <div class="service-choice-list">
                            <?php foreach ($serviceCatalog as $serviceId => $service): ?>
                                <?php
                                $hotelUnavailable = $service['slug'] === 'khach_san' && !$hotelPartners;
                                $serviceIcon = [
                                    'van_chuyen_hang' => 'box',
                                    'trung_chuyen' => 'car',
                                    'khach_san' => 'bed',
                                ][$service['slug']] ?? 'info';
                                ?>
                                <label class="service-choice <?= $serviceId === $selectedServiceId ? 'is-selected' : '' ?>"
                                       data-service-choice
                                       data-service-name="<?= e($service['ten']) ?>"
                                       data-service-price="<?= e((string)$service['gia']) ?>"
                                       data-service-slug="<?= e($service['slug']) ?>">
                                    <input type="radio" name="service_id" value="<?= (int)$serviceId ?>" <?= $serviceId === $selectedServiceId ? 'checked' : '' ?><?= $hotelUnavailable ? ' disabled' : '' ?>>
                                    <span>
                                        <strong>
                                            <?= icon($serviceIcon, 20) ?>
                                            <?= e($service['ten']) ?>
                                        </strong>
                                        <small><?= e($service['mota']) ?></small>
                                        <?php if ($hotelUnavailable): ?><small>Hiện chưa có khách sạn đối tác nhận yêu cầu.</small><?php endif; ?>
                                    </span>
                                    <em><?= $service['gia'] > 0 ? e(money($service['gia'])) : 'Nhân viên báo giá' ?></em>
                                </label>
                            <?php endforeach; ?>
                            <?php if (!$serviceCatalog): ?>
                                <p class="empty">Hiện chưa có dịch vụ nào được mở để đặt.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- BƯỚC 2: THÔNG TIN KHÁCH HÀNG -->
                    <div class="book-sec">
                        <h2><span class="n">2</span> Thông tin người liên hệ</h2>
                        <div class="form-grid">
                            <div class="row2">
                                <div class="field">
                                    <label for="ho_ten">
                                        <?= icon('user', 17) ?> Họ và tên người gửi <span class="required">*</span>
                                    </label>
                                    <input type="text" id="ho_ten" name="ho_ten" placeholder="Ví dụ: Nguyễn Văn A" value="<?= old('ho_ten', $account['name'] ?? '') ?>" required>
                                </div>
                                <div class="field">
                                    <label for="so_dien_thoai">
                                        <?= icon('phone', 17) ?> Số điện thoại liên hệ <span class="required">*</span>
                                    </label>
                                    <input type="tel" id="so_dien_thoai" name="so_dien_thoai" placeholder="Ví dụ: 0912345678" value="<?= old('so_dien_thoai', $account['phone'] ?? '') ?>" required>
                                </div>
                            </div>
                            <div class="row2">
                                <div class="field">
                                    <label for="ngay_su_dung">
                                        <?= icon('calendar', 17) ?> <span id="serviceDateLabel">Thời gian gửi / Đón xe</span> <span class="required">*</span>
                                    </label>
                                    <input type="date" id="ngay_su_dung" name="ngay_su_dung" value="<?= old('ngay_su_dung', date('Y-m-d')) ?>" required>
                                </div>
                                <div class="field">
                                    <label for="so_luong">
                                        <?= icon('tag', 17) ?> <span id="serviceQuantityLabel">Số lượng (kiện hàng / số khách)</span> <span class="required">*</span>
                                    </label>
                                    <input type="number" id="so_luong" name="so_luong" min="1" max="20" value="<?= old('so_luong', '1') ?>" required>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- BƯỚC 3: THÔNG TIN HÀNG HÓA & ĐỊA CHỈ -->
                    <div class="book-sec">
                        <h2><span class="n">3</span> Thông tin địa điểm & yêu cầu</h2>
                        <div class="form-grid">
                            <fieldset id="freightFields" class="form-grid service-freight-fields"<?= $isFreightService ? '' : ' disabled hidden' ?>>
                                <legend>Thông tin hàng hóa cần gửi</legend>
                                <div class="row2">
                                    <div class="field">
                                        <label for="loai_hang">
                                            <?= icon('box', 17) ?> Loại hàng hóa / Mô tả <span class="required">*</span>
                                        </label>
                                        <input type="text" id="loai_hang" name="loai_hang" value="<?= old('loai_hang') ?>" placeholder="Ví dụ: Bưu phẩm, thực phẩm khô, quần áo, thiết bị..." required>
                                    </div>
                                    <div class="field">
                                        <label for="khoi_luong_kg">
                                            <?= icon('tag', 17) ?> Khối lượng ước tính (kg) <span class="required">*</span>
                                        </label>
                                        <input type="number" id="khoi_luong_kg" name="khoi_luong_kg" min="0.1" step="0.1" value="<?= old('khoi_luong_kg', '1') ?>" required>
                                        <small class="muted">Cước: +10.000đ mỗi bậc 10 kg/kiện.</small>
                                    </div>
                                </div>

                                <div class="field">
                                    <label for="gia_tri_khai_bao">
                                        <?= icon('shield', 17) ?> Giá trị khai báo hàng hóa (đ) - Dùng để bảo hiểm hàng
                                    </label>
                                    <input type="number" id="gia_tri_khai_bao" name="gia_tri_khai_bao" min="0" step="1000" placeholder="0" value="<?= old('gia_tri_khai_bao', '0') ?>">
                                    <small class="muted">Miễn phí đến 500.000đ; trên 500.000đ cộng thêm 1% phần vượt.</small>
                                </div>

                                <div class="row2">
                                    <div class="field">
                                        <label for="ten_nguoi_nhan">
                                            <?= icon('user', 17) ?> Họ tên người nhận <span class="required">*</span>
                                        </label>
                                        <input type="text" id="ten_nguoi_nhan" name="ten_nguoi_nhan" value="<?= old('ten_nguoi_nhan') ?>" placeholder="Tên người nhận" required>
                                    </div>
                                    <div class="field">
                                        <label for="sdt_nguoi_nhan">
                                            <?= icon('phone', 17) ?> Số điện thoại người nhận <span class="required">*</span>
                                        </label>
                                        <input type="tel" id="sdt_nguoi_nhan" name="sdt_nguoi_nhan" value="<?= old('sdt_nguoi_nhan') ?>" placeholder="0912345678" required>
                                    </div>
                                </div>
                            </fieldset>

                            <?php if ($selectedServiceSlug === 'khach_san'): ?>
                                <div class="row2" id="hotelPartnerField">
                                    <div class="field">
                                        <label for="hotel_province">Khu vực / Tỉnh thành <span class="required">*</span></label>
                                        <select id="hotel_province" name="hotel_province" required>
                                            <option value="">Chọn khu vực / tỉnh</option>
                                            <?php foreach ($hotelProvinces as $prov): ?>
                                                <option value="<?= e($prov) ?>" <?= $selectedHotelProvince === $prov ? 'selected' : '' ?>><?= e($prov) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="field">
                                        <label for="hotel_partner_id">Khách sạn đối tác cần tư vấn <span class="required">*</span></label>
                                        <select id="hotel_partner_id" name="hotel_partner_id" required>
                                            <option value="">Chọn khách sạn tại khu vực đã chọn</option>
                                            <?php foreach ($hotelPartners as $hotel): ?>
                                                <?php $hProv = trim((string) ($hotel['tinh_thanh'] ?? '')); ?>
                                                <option value="<?= (int) $hotel['ma_khach_san_lien_ket'] ?>"
                                                        data-province="<?= e($hProv) ?>"
                                                        <?= $selectedHotelId === (int) $hotel['ma_khach_san_lien_ket'] ? 'selected' : '' ?>
                                                        <?= ($selectedHotelProvince === '' || $hProv !== $selectedHotelProvince) ? 'hidden disabled' : '' ?>>
                                                    <?= e($hotel['ten_khach_san']) ?><?= !empty($hotel['gia_tu']) ? ' · Từ ' . e(money((float) $hotel['gia_tu'])) . '/đêm' : '' ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if (!$hotelPartners): ?><small>Hiện chưa có khách sạn đối tác đang nhận yêu cầu.</small><?php endif; ?>
                                    </div>
                                </div>
                            <?php endif; ?>

                            <div class="field">
                                <label for="dia_chi_don">
                                    <?= icon('pin', 17) ?> <span id="serviceLocationLabel">Điểm đến / địa chỉ cần hỗ trợ</span> <span class="required">*</span>
                                </label>
                                <input type="text" id="dia_chi_don" name="dia_chi_don" value="<?= old('dia_chi_don', $account['address'] ?? '') ?>" placeholder="Điểm đến, địa chỉ khách sạn hoặc nơi đón/lấy hàng" required>
                            </div>

                            <div class="field" id="deliveryAddressField"<?= $isFreightService ? '' : ' hidden' ?>>
                                <label for="dia_chi_nhan">
                                    <?= icon('pin', 17) ?> Địa chỉ giao hàng / Bến đến nhận
                                </label>
                                <input type="text" id="dia_chi_nhan" name="dia_chi_nhan" value="<?= old('dia_chi_nhan') ?>" placeholder="Ví dụ: Bến xe Miền Tây (TP.HCM), địa chỉ nhà riêng...">
                            </div>

                            <div class="field">
                                <label for="ghi_chu">
                                    <?= icon('edit', 17) ?> Ghi chú thêm cho tài xế
                                </label>
                                <textarea id="ghi_chu" name="ghi_chu" rows="3" placeholder="Ghi rõ thời gian, tuyến xe, loại phòng hoặc yêu cầu đặc biệt..."><?= old('ghi_chu') ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- SIDEBAR TÓM TẮT ĐƠN DỊCH VỤ -->
                <aside class="summary">
                    <h2>
                        <span>Tóm tắt dịch vụ</span>
                        <span class="user-role-badge badge-nhan_vien" style="font-size:0.75rem;">Yêu cầu</span>
                    </h2>
                    <dl>
                        <?php if ($selectedServiceInfo): ?>
                        <div><dt>Dịch vụ</dt><dd data-summary-service><?= e($selectedServiceInfo['ten']) ?></dd></div>
                        <div><dt>Đơn giá</dt><dd data-summary-price><?= $selectedServiceInfo['gia'] > 0 ? e(money($selectedServiceInfo['gia'])) : 'Nhân viên báo giá' ?></dd></div>
                        <?php endif; ?>
                        <div><dt>Thời gian</dt><dd><?= e(date('d/m/Y', strtotime($_POST['ngay_su_dung'] ?? 'now')) ?: 'Hôm nay') ?></dd></div>
                        <div><dt>Số lượng</dt><dd data-summary-quantity><?= e($_POST['so_luong'] ?? '1') ?><?= $isFreightService ? ' kiện' : ' người / yêu cầu' ?></dd></div>
                        <div data-summary-insurance-row<?= $isFreightService ? '' : ' hidden' ?>><dt>Phụ phí khai báo (&gt;500k)</dt><dd data-summary-insurance>0đ (≤ 500.000đ)</dd></div>
                    </dl>
                    <div class="total">
                        <span>Chi phí ước tính:</span>
                        <strong data-summary-total><?= $selectedServiceInfo && $selectedServiceInfo['gia'] > 0 ? e(money($selectedServiceInfo['gia'] * max(1, (int)($_POST['so_luong'] ?? 1)))) : 'Nhân viên báo giá' ?></strong>
                    </div>

                    <button class="btn btn-y btn-block" type="submit" style="margin-bottom:12px;"<?= $selectedServiceInfo ? '' : ' disabled' ?>>
                        <?= icon('check', 18) ?> <span>Gửi yêu cầu dịch vụ</span>
                    </button>

                    <?= render_summary_features([
                        ['check-circle', 'Nhân viên xác nhận yêu cầu và chi phí'],
                        ['phone', 'Đội ngũ Tài Nguyên liên hệ hỗ trợ'],
                        ['shield-check', 'Chỉ thanh toán sau khi được báo giá'],
                    ]) ?>
                </aside>
            </div>
        </form>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
