<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/models/KhachSanLienKetModel.php';

$hotelModel = new KhachSanLienKetModel($conn);
$hotels = $hotelModel->layDanhSachHoatDong();
$provinces = array_values(array_unique(array_column($hotels, 'tinh_thanh')));
$selectedProvince = is_string($_GET['tinh'] ?? null) ? trim($_GET['tinh']) : '';
if ($selectedProvince !== '' && !in_array($selectedProvince, $provinces, true)) {
    $selectedProvince = '';
}
if ($selectedProvince !== '') {
    $hotels = $hotelModel->layDanhSachHoatDong($selectedProvince);
}

$pageTitle = 'Khách sạn đối tác';
$pageDesc = 'Tìm khách sạn đối tác của Tài Nguyên theo điểm đến và gửi yêu cầu tư vấn.';
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1>Khách sạn đối tác</h1>
        <p>Giá và ảnh có nhãn [MẪU] chỉ dùng minh họa, không phải báo giá hoặc xác nhận của khách sạn. Nhân viên sẽ kiểm tra ngày còn phòng và giá thực tế trước khi xác nhận.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <form class="stop-filter" method="get" action="KhachSan.php">
            <label for="hotelProvince">Điểm đến</label>
            <select id="hotelProvince" name="tinh">
                <option value="">Tất cả điểm đến</option>
                <?php foreach ($provinces as $province): ?>
                    <option value="<?= e($province) ?>" <?= $selectedProvince === $province ? 'selected' : '' ?>><?= e($province) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Tìm khách sạn</button>
            <?php if ($selectedProvince !== ''): ?><a class="btn btn-line btn-sm" href="KhachSan.php">Xóa lọc</a><?php endif; ?>
        </form>

        <?php if (!$hotels): ?>
            <p class="empty">Chưa có khách sạn đối tác<?= $selectedProvince !== '' ? ' tại ' . e($selectedProvince) : '' ?> được công bố. Vui lòng liên hệ tổng đài để được tư vấn.</p>
        <?php else: ?>
            <div class="partner-card-grid">
                <?php foreach ($hotels as $hotel): ?>
                    <?php
                    $imagePath = str_replace('\\', '/', (string) ($hotel['hinh_anh'] ?? ''));
                    $isUploadedImage = preg_match('#^storage/uploads/hotels/hotel-[a-f0-9]{32}\.(?:jpg|png|webp)$#D', $imagePath) === 1;
                    $isDemoImage = preg_match('#^Website_Customer/assets/images/demo/hotels/hotel-(?:one|two|three)\.jpg$#D', $imagePath) === 1;
                    $imageUrl = $isUploadedImage
                        ? '../../' . $imagePath
                        : ($isDemoImage ? '../assets/images/demo/hotels/' . basename($imagePath) : '');
                    $mapQuery = $hotel['ten_khach_san'] . ' ' . $hotel['dia_chi'] . ' ' . $hotel['tinh_thanh'];
                    $bookingUrl = (string) ($hotel['link_dat_phong'] ?? '');
                    if (filter_var($bookingUrl, FILTER_VALIDATE_URL) === false
                        || strtolower((string) parse_url($bookingUrl, PHP_URL_SCHEME)) !== 'https') {
                        $bookingUrl = '';
                    }
                    ?>
                    <article class="partner-card hotel-card">
                        <?php if ($imageUrl !== ''): ?>
                            <img class="partner-cover" src="<?= e($imageUrl) ?>" alt="<?= e($hotel['ten_khach_san']) ?>" width="800" height="450" loading="lazy">
                            <?php if ($isDemoImage): ?><small class="demo-image-caption">Ảnh minh họa, không phải ảnh khách sạn thực tế</small><?php endif; ?>
                        <?php endif; ?>
                        <div class="partner-card-top">
                            <span class="partner-kind">ĐỐI TÁC LƯU TRÚ</span>
                            <span class="partner-city"><?= e($hotel['tinh_thanh']) ?></span>
                        </div>
                        <h2><?= e($hotel['ten_khach_san']) ?></h2>
                        <p class="partner-address"><?= icon('pin', 16) ?> <span><?= e($hotel['dia_chi']) ?></span></p>
                        <div class="hotel-highlights">
                            <?php if ($hotel['hang_sao'] !== null): ?><span><?= (int) $hotel['hang_sao'] ?> sao</span><?php endif; ?>
                            <?php if ($hotel['gia_tu'] !== null): ?><span>Từ <?= e(money($hotel['gia_tu'])) ?> / đêm</span><?php endif; ?>
                        </div>
                        <?php if (!empty($hotel['uu_dai'])): ?><p class="hotel-promotion"><?= e($hotel['uu_dai']) ?></p><?php endif; ?>
                        <div class="partner-card-actions">
                            <a class="btn btn-primary btn-sm" href="DatDichVu.php?service=khach_san&amp;hotel=<?= (int) $hotel['ma_khach_san_lien_ket'] ?>">Gửi yêu cầu tư vấn</a>
                            <a class="btn btn-line btn-sm" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener noreferrer">Bản đồ</a>
                        </div>
                        <?php if (!empty($hotel['so_dien_thoai'])): ?><a class="partner-phone" href="tel:<?= e(preg_replace('/\D/', '', $hotel['so_dien_thoai'])) ?>"><?= icon('phone', 15) ?> <?= e($hotel['so_dien_thoai']) ?></a><?php endif; ?>
                        <?php if ($bookingUrl !== ''): ?><a class="partner-booking-link" href="<?= e($bookingUrl) ?>" target="_blank" rel="noopener noreferrer">Tìm lựa chọn phòng theo ngày</a><?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
