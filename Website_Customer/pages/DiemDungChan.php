<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/models/TramDungChanModel.php';

$stops = (new TramDungChanModel($conn))->layDanhSachHoatDong();
$provinces = array_values(array_unique(array_column($stops, 'tinh_thanh')));
$selectedProvince = is_string($_GET['tinh'] ?? null) ? trim($_GET['tinh']) : '';
if ($selectedProvince !== '' && !in_array($selectedProvince, $provinces, true)) {
    $selectedProvince = '';
}
if ($selectedProvince !== '') {
    $stops = array_values(array_filter($stops, static function ($stop) use ($selectedProvince) {
        return $stop['tinh_thanh'] === $selectedProvince;
    }));
}

$pageTitle = 'Trạm dừng chân';
$pageDesc = 'Danh sách trạm dừng chân theo tuyến xe Tài Nguyên, kèm tiện ích, địa chỉ và bản đồ.';
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1>Trạm dừng chân theo tuyến</h1>
        <p>Xem địa chỉ, tiện ích và thời gian dừng dự kiến tại các trạm trên hành trình.</p>
    </div>
</section>

<section class="section">
    <div class="wrap">
        <form class="stop-filter" method="get" action="DiemDungChan.php">
            <label for="stopProvince">Lọc theo tỉnh / thành</label>
            <select id="stopProvince" name="tinh">
                <option value="">Tất cả địa điểm</option>
                <?php foreach ($provinces as $province): ?>
                    <option value="<?= e($province) ?>" <?= $selectedProvince === $province ? 'selected' : '' ?>><?= e($province) ?></option>
                <?php endforeach; ?>
            </select>
            <button class="btn btn-primary btn-sm" type="submit">Lọc trạm</button>
            <?php if ($selectedProvince !== ''): ?><a class="btn btn-line btn-sm" href="DiemDungChan.php">Xóa lọc</a><?php endif; ?>
        </form>

        <?php if (!$stops): ?>
            <p class="empty">Chưa có trạm dừng chân đang hoạt động<?= $selectedProvince !== '' ? ' tại ' . e($selectedProvince) : '' ?>. Vui lòng quay lại sau.</p>
        <?php else: ?>
            <div class="partner-card-grid">
                <?php foreach ($stops as $stop): ?>
                    <?php
                    $mapQuery = $stop['vi_do'] !== null && $stop['kinh_do'] !== null
                        ? $stop['vi_do'] . ',' . $stop['kinh_do']
                        : $stop['ten'] . ' ' . $stop['dia_chi'] . ' ' . $stop['tinh_thanh'];
                    $imagePath = str_replace('\\', '/', (string) ($stop['hinh_anh'] ?? ''));
                    $isUploadedImage = preg_match('#^storage/uploads/rest-stops/stop-[a-f0-9]{32}\.(?:jpg|png|webp)$#D', $imagePath) === 1;
                    $isDemoImage = preg_match('#^Website_Customer/assets/images/demo/rest-stops/stop-(?:one|two|three)\.jpg$#D', $imagePath) === 1;
                    $imageUrl = $isUploadedImage
                        ? '../../' . $imagePath
                        : ($isDemoImage ? '../assets/images/demo/rest-stops/' . basename($imagePath) : '');
                    ?>
                    <article class="partner-card stop-card">
                        <?php if ($imageUrl !== ''): ?>
                            <img class="partner-cover" src="<?= e($imageUrl) ?>" alt="<?= e($stop['ten']) ?>" width="800" height="450" loading="lazy">
                            <?php if ($isDemoImage): ?><small class="demo-image-caption">Ảnh minh họa, không phải ảnh trạm thực tế</small><?php endif; ?>
                        <?php endif; ?>
                        <div class="partner-card-top">
                            <span class="partner-kind">TRẠM <?= $stop['loai_don_vi'] === 'noi_bo' ? 'TÀI NGUYÊN' : 'ĐỐI TÁC' ?></span>
                            <span class="partner-city"><?= e($stop['tinh_thanh']) ?></span>
                        </div>
                        <h2><?= e($stop['ten']) ?></h2>
                        <p class="partner-address"><?= icon('pin', 16) ?> <span><?= e($stop['dia_chi']) ?></span></p>
                        <?php if ($stop['tien_ich']): ?>
                            <ul class="partner-amenities">
                                <?php foreach ($stop['tien_ich'] as $amenity): ?><li><?= e($amenity) ?></li><?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <?php if ($stop['tuyen']): ?><p class="partner-routes"><strong>Tuyến ghé:</strong> <?= e(implode(', ', $stop['tuyen'])) ?></p><?php endif; ?>
                        <div class="partner-meta">
                            <?php if ($stop['gio_mo_cua'] !== ''): ?><span><?= icon('clock', 15) ?> <?= e($stop['gio_mo_cua']) ?></span><?php endif; ?>
                            <?php if ($stop['hotline'] !== ''): ?><a href="tel:<?= e(preg_replace('/\D/', '', $stop['hotline'])) ?>"><?= icon('phone', 15) ?> <?= e($stop['hotline']) ?></a><?php endif; ?>
                        </div>
                        <a class="btn btn-line btn-sm partner-map-link" href="https://www.google.com/maps/search/?api=1&amp;query=<?= e(rawurlencode($mapQuery)) ?>" target="_blank" rel="noopener noreferrer"><?= icon('pin', 15) ?> <span>Mở bản đồ</span></a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
