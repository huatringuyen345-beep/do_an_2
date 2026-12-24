<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/data/loader.php';
$defaultRoute = $routeModel->findRoute('tp-hcm', $routes) ?? ($routes[0] ?? null);
$promotions = array_slice(array_values(array_filter($news, function ($item) {
    return $item['loai'] === 'khuyen-mai';
})), 0, 4);
$routeDestinations = implode(', ', array_column($routes, 'ten'));
$routePhotos = [
    'bac-lieu-soc-trang' => '../assets/images/destinations/soc-trang.jpg',
    'bac-lieu-binh-duong' => '../assets/images/destinations/binh-duong.jpg',
    'bac-lieu-vung-tau' => '../assets/images/destinations/vung-tau.jpg',
    'bac-lieu-da-lat' => '../assets/images/destinations/da-lat.jpg',
    'bac-lieu-nha-trang' => '../assets/images/destinations/nha-trang.jpg',
    'bac-lieu-ca-mau' => '../assets/images/destinations/ca-mau.jpg',
    'soc-trang'  => '../assets/images/destinations/soc-trang.jpg',
    'binh-duong' => '../assets/images/destinations/binh-duong.jpg',
    'vung-tau'   => '../assets/images/destinations/vung-tau.jpg',
    'da-lat'     => '../assets/images/destinations/da-lat.jpg',
    'nha-trang'  => '../assets/images/destinations/nha-trang.jpg',
    'ca-mau'     => '../assets/images/destinations/ca-mau.jpg',
    'can-tho'    => '../assets/images/destinations/can-tho.jpg',
    'rach-gia'   => '../assets/images/destinations/rach-gia.jpg',
    'tp-hcm'     => '../assets/images/destinations/tphcm.jpg',
];
$weekdayNames = ['Chủ nhật', 'Thứ 2', 'Thứ 3', 'Thứ 4', 'Thứ 5', 'Thứ 6', 'Thứ 7'];
$scheduleMinDate = date('Y-m-d');
$defaultDate = date('H:i') < '22:30' ? $scheduleMinDate : date('Y-m-d', strtotime('+1 day'));
$defaultDateTimestamp = strtotime($defaultDate);
$todayLabel = $weekdayNames[(int)date('w', $defaultDateTimestamp)] . ', ' . date('d/m/Y', $defaultDateTimestamp);
$scheduleMaxDate = date('Y-m-d', strtotime('+15 days'));
$extraStyles = [
    '../assets/css/pages/home-refresh.css?v=' . filemtime(__DIR__ . '/../assets/css/pages/home-refresh.css'),
    '../assets/css/pages/tim-kiem.css?v=' . filemtime(__DIR__ . '/../assets/css/pages/tim-kiem.css'),
];
$pageTitle = 'Trang chủ | Đặt vé xe khách trực tuyến Bạc Liêu';
$pageDesc = 'Đặt vé xe khách từ Bạc Liêu đi ' . $routeDestinations . ' trực tuyến. Xem lịch trình và giá vé được cập nhật từ hệ thống.';
$homeRoutesJson = json_encode(array_map(function ($route) {
    return [
        'slug' => $route['slug'],
        'name' => $route['ten'],
        'duration' => duration($route['gio']),
    ];
}, $routes), JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

$extraScripts = ['../assets/js/home.js?v=' . filemtime(__DIR__ . '/../assets/js/home.js')];
include __DIR__ . '/../includes/header.php';
?>

    <!-- ================= HERO (ẢNH BÌA) & BOOKING SEARCH BOX ================= -->
    <section class="hero-section hero-photo">
        <img class="hero-photo-img"
             src="../assets/images/hero/mui-ca-mau-1920.jpg"
             srcset="../assets/images/hero/mui-ca-mau-960.jpg 960w, ../assets/images/hero/mui-ca-mau-1920.jpg 1920w"
             sizes="100vw"
             width="1920" height="960"
             alt="Biểu tượng Mũi Cà Mau lúc hoàng hôn"
             fetchpriority="high">
        <div class="hero-photo-scrim"></div>
        <a class="hero-photo-credit" href="#tour-du-lich">Mũi Cà Mau &middot; xem tour Bạc Liêu &ndash; Đất Mũi</a>
        <div class="container">
            <div class="hero-banner-content">
                <div class="hero-badge-futa">
                    <span class="dot"></span>
                    <span><?= e($company['slogan']) ?></span>
                </div>
                <h1 class="hero-title">Đặt vé xe từ Bạc Liêu, đi đúng giờ và đúng chỗ ngồi</h1>
                <p class="hero-subtitle">Chọn chuyến, chọn ghế hoặc giường ngay trên web. Xe trung chuyển đón miễn phí trong nội ô Bạc Liêu.</p>
            </div>

            <!-- ================= THE HYBRID BOOKING SEARCH CARD ================= -->
            <div class="booking-search-card">
                <div class="search-mode-switch" role="group" aria-label="Chọn loại tìm kiếm">
                    <button class="search-mode-btn active" type="button" data-search-mode="trip"
                            aria-pressed="true" aria-controls="tripSearchPanel">
                        <?= icon('bus', 18) ?> <span>Tìm chuyến</span>
                    </button>
                    <button class="search-mode-btn" type="button" data-search-mode="content"
                            aria-pressed="false" aria-controls="siteSearchForm">
                        <?= icon('search', 18) ?> <span>Tìm thông tin</span>
                    </button>
                </div>

                <div id="tripSearchPanel">
                <!-- 1. Tabs chọn loại hình dịch vụ -->
                <div class="search-tabs">
                    <button class="search-tab-btn active" data-tab="bus">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M8 6v6M15 6v6M2 12h19.6M18 18h3s.5-1.7.8-2.8c.1-.4.2-.8.2-1.2 0-.4-.1-.8-.2-1.2l-1.4-5C20.1 6.8 19.1 6 18 6H4a2 2 0 0 0-2 2v10h3M9 18h5"/><circle cx="7" cy="18" r="2"/><circle cx="16" cy="18" r="2"/></svg>
                        <span>Xe khách tuyến cố định</span>
                    </button>
                    <button class="search-tab-btn" data-tab="parcel">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16.5 9.4 7.5 4.21M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16zM3.27 6.96 12 12.01l8.73-5.05M12 22.08V12"/></svg>
                        <span>Tài Nguyên Express (Gửi hàng)</span>
                    </button>
                    <button class="search-tab-btn" data-tab="rent">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2M7 17h10"/>
                            <circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg>
                        <span>Thuê xe hợp đồng du lịch</span>
                    </button>
                </div>

                <!-- 2. Thanh tìm kiếm tuyến và ngày đi -->
                <div class="search-inputs-grid">
                    <!-- Điểm đi -->
                    <div class="search-field-box" id="fieldBoxFrom" title="Bấm để chọn điểm đi">
                        <label>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#f26522" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><circle cx="12" cy="12" r="3"/></svg>
                            <span>Điểm xuất phát</span>
                        </label>
                        <div class="field-val" id="fromCityVal">Bạc Liêu</div>
                        <div class="field-sub">Bến xe Bạc Liêu / Đón tận nhà</div>
                    </div>

                    <!-- Điểm đến -->
                    <div class="search-field-box" id="fieldBoxTo" title="Bấm để chọn điểm đến">
                        <label>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#0d5cb6" stroke-width="2.5"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                            <span>Điểm đến</span>
                        </label>
                        <div class="field-val" id="toCityVal"><?= e($defaultRoute['ten'] ?? 'Chưa có tuyến') ?></div>
                        <div class="field-sub">BX Miền Tây / VP Quận 5</div>
                    </div>

                    <div class="search-divider"></div>

                    <!-- Ngày đi -->
                    <div class="search-field-box" id="fieldBoxDepart" role="button" tabindex="0">
                        <label>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" x2="16" y1="2" y2="6"/><line x1="8" x2="8" y1="2" y2="6"/><line x1="3" x2="21" y1="10" y2="10"/></svg>
                            <span>Ngày đi</span>
                        </label>
                        <div class="field-val" id="departDateVal"><?= e(date('d/m/Y', $defaultDateTimestamp)) ?></div>
                        <div class="field-sub" id="departDateSub"><?= e($todayLabel) ?></div>
                        <input type="date" id="departDateInput" min="<?= e($scheduleMinDate) ?>" max="<?= e($scheduleMaxDate) ?>" value="<?= e($defaultDate) ?>" style="position:absolute; opacity:0; pointer-events:none; width:0; height:0;">
                    </div>

                    <div class="search-divider"></div>

                    <!-- Khách hàng đã đăng nhập và đang hoạt động -->
                    <div class="search-field-box" id="activeCustomersField">
                        <label>
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                            <span>Khách đang sử dụng</span>
                        </label>
                        <div class="field-val" id="activeCustomersVal" role="status" aria-live="polite" aria-atomic="true" aria-label="Đang tải số khách đang sử dụng">— khách</div>
                        <div class="field-sub" id="activeCustomersHint">Đăng nhập, hoạt động trong 5 phút qua</div>
                    </div>

                    <div class="search-action-group">
                        <button class="btn-search-action" id="btnMainSearch" type="button">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/></svg>
                            <span>TÌM CHUYẾN</span>
                        </button>
                    </div>
                </div>

                <!-- 4. Gợi ý tuyến hot nhanh -->
                <div class="quick-tags-row">
                    <span class="quick-tags-label">Gợi ý tuyến hot:</span>
                    <?php foreach (array_slice($routes, 0, 5) as $route): ?>
                        <button type="button" class="quick-tag-pill" data-route-slug="<?= e($route['slug']) ?>">Bạc Liêu ➔ <?= e($route['ten']) ?></button>
                    <?php endforeach; ?>
                    </div>
                </div>

                <form class="site-search-form unified-site-search" id="siteSearchForm"
                      action="TimKiem.php" method="get" role="search" hidden>
                    <label for="siteSearchQuery">Tìm tin tức, khuyến mãi, tuyến xe, dịch vụ...</label>
                    <div class="site-search-controls">
                        <input id="siteSearchQuery" name="q" type="search" maxlength="100"
                               placeholder="Ví dụ: giảm giá, gửi hàng, Đà Lạt..." required>
                        <button class="site-search-submit" type="submit">
                            <?= icon('search', 20) ?> <span>Tìm kiếm</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- ================= FEATURES STRIP (CAM KẾT UY TÍN KIỂU FUTA) ================= -->
    <section class="features-strip">
        <div class="container">
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon-wrapper">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                    </div>
                    <div class="feature-info">
                        <h3>100% Giữ Đúng Chỗ</h3>
                        <p>Chọn chính xác vị trí ghế/giường mong muốn trực tuyến, cam kết không nhồi nhét, không bắt khách dọc đường.</p>
                    </div>
                </div>

                <div class="feature-card">
                    <div class="feature-icon-wrapper">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 17h2c.6 0 1-.4 1-1v-3c0-.9-.7-1.7-1.5-1.9C18.7 10.6 16 10 16 10s-1.3-1.4-2.2-2.3c-.5-.4-1.1-.7-1.8-.7H5c-.6 0-1.1.4-1.4.9l-1.4 2.9A3.7 3.7 0 0 0 2 12v4c0 .6.4 1 1 1h2M7 17h10"/><circle cx="7" cy="17" r="2"/><circle cx="17" cy="17" r="2"/></svg>
                    </div>
                    <div class="feature-info">
                        <h3>Đón Tận Nhà Miễn Phí</h3>
                        <p>Xe trung chuyển đón trả tận cửa trong nội ô TP. Bạc Liêu và các trạm liên kết hoàn toàn miễn phí.</p>
                    </div>
                </div>

                <div class="feature-card">
                    <div class="feature-icon-wrapper">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                    </div>
                    <div class="feature-info">
                        <h3>Xuất Bến Đúng Giờ</h3>
                        <p>Lộ trình chạy thẳng cao tốc, giờ chạy chuẩn xác, kiểm định an toàn kỹ thuật nghiêm ngặt trước mỗi chuyến đi.</p>
                    </div>
                </div>

                <div class="feature-card">
                    <div class="feature-icon-wrapper">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                    </div>
                    <div class="feature-info">
                        <h3>Tổng Đài 24/7 Tận Tâm</h3>
                        <p>Đội ngũ trực điện thoại chuyên nghiệp, thân thiện, giải quyết đổi vé, hoàn vé và gửi hàng nhanh chóng.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= TOUR DU LỊCH KHỞI HÀNH TỪ BẠC LIÊU ================= -->
    <section class="tourism-section" id="tour-du-lich">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-header-title">Tour du lịch khởi hành từ Bạc Liêu</h2>
                    <p class="section-header-desc">Hành trình miền Tây, Đông Nam Bộ, biển đảo và thuê xe riêng cho đoàn.</p>
                </div>
            </div>

            <div class="tour-tabs" role="tablist" aria-label="Nhóm hành trình">
                <?php foreach ($tourismGroups as $gi => $group): ?>
                    <button type="button" class="tour-tab<?= $gi === 0 ? ' is-active' : '' ?>" role="tab" aria-selected="<?= $gi === 0 ? 'true' : 'false' ?>" data-tour-group="<?= (int)$gi ?>"><?= e($group['title']) ?></button>
                <?php endforeach; ?>
            </div>

            <?php foreach ($tourismGroups as $gi => $group): ?>
                <div class="tour-group" data-tour-panel="<?= (int)$gi ?>" role="tabpanel" aria-label="<?= e($group['title']) ?>">
                    <h3 class="tour-group-title"><?= e($group['title']) ?><?php if (!empty($group['priority'])): ?> <span class="tour-group-flag"><?= e($group['priority']) ?></span><?php endif; ?></h3>
                    <div class="carousel-shell" data-carousel>
                        <button type="button" class="carousel-arrow carousel-prev" data-carousel-prev aria-label="Xem tour trước">&lsaquo;</button>
                        <div class="tour-grid carousel-track">
                        <?php foreach ($group['routes'] as $tour): ?>
                            <article class="tour-card" tabindex="0" role="button"
                                     aria-label="Xem chi tiết <?= e($tour['title']) ?>">
                                <div class="tour-media">
                                    <img src="<?= e($tour['image']) ?>" alt="Hình ảnh điểm đến trong hành trình <?= e($tour['title']) ?>" loading="lazy" decoding="async">
                                    <?php if (!empty($tour['duration'])): ?><span class="tour-chip"><?= e(rtrim($tour['duration'], '.')) ?></span><?php endif; ?>
                                </div>
                                <div class="tour-body">
                                    <h4>
                                        <button type="button" class="tour-title-button" data-tour-detail
                                            data-tour-title="<?= e($tour['title']) ?>"
                                            data-tour-image="<?= e($tour['image']) ?>"
                                            data-tour-duration="<?= e($tour['duration'] ?? '') ?>"
                                            data-tour-places="<?= e($tour['places'] ?? '') ?>"
                                            data-tour-vehicles="<?= e($tour['vehicles'] ?? '') ?>"
                                            data-tour-details="<?= e($tour['details'] ?? '') ?>"
                                            data-tour-slug="<?= e($tour['slug']) ?>"
                                            data-tour-route="<?= e($tour['route_slug']) ?>">
                                            <?= e($tour['title']) ?>
                                        </button>
                                    </h4>
                                    <dl class="tour-facts">
                                        <div><dt>Điểm tham quan</dt><dd><?= e($tour['places']) ?></dd></div>
                                        <?php if (!empty($tour['vehicles'])): ?>
                                            <div><dt>Loại xe</dt><dd><?= e($tour['vehicles']) ?></dd></div>
                                        <?php endif; ?>
                                    </dl>
                                    <?php if (!empty($tour['note'])): ?><p class="tour-note"><?= e($tour['note']) ?></p><?php endif; ?>
                                    <div class="tour-actions">
                                        <button type="button" class="tour-link tour-detail-button" data-tour-detail
                                            data-tour-title="<?= e($tour['title']) ?>"
                                            data-tour-image="<?= e($tour['image']) ?>"
                                            data-tour-duration="<?= e($tour['duration'] ?? '') ?>"
                                            data-tour-places="<?= e($tour['places'] ?? '') ?>"
                                            data-tour-vehicles="<?= e($tour['vehicles'] ?? '') ?>"
                                            data-tour-details="<?= e($tour['details'] ?? '') ?>"
                                            data-tour-slug="<?= e($tour['slug']) ?>"
                                            data-tour-route="<?= e($tour['route_slug']) ?>">Xem chi tiết</button>
                                        <a class="btn btn-primary btn-sm" href="TourCombo.php?tour=<?= e($tour['slug']) ?>">Xem gói &amp; giá</a>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <button type="button" class="carousel-arrow carousel-next" data-carousel-next aria-label="Xem tour tiếp theo">&rsaquo;</button>
                </div>
                </div>
            <?php endforeach; ?>

            <dialog class="tour-dialog" id="tourDetailDialog" aria-labelledby="tourDetailTitle">
                <button type="button" class="tour-dialog-close" data-tour-dialog-close aria-label="Đóng">&times;</button>
                <img class="tour-dialog-image" id="tourDetailImage" src="" alt="">
                <div class="tour-dialog-body">
                    <span class="tour-dialog-duration" id="tourDetailDuration"></span>
                    <h3 id="tourDetailTitle"></h3>
                    <p id="tourDetailDescription"></p>
                    <dl class="tour-dialog-facts">
                        <div><dt>Điểm tham quan</dt><dd id="tourDetailPlaces"></dd></div>
                        <div id="tourDetailVehiclesRow"><dt>Loại xe</dt><dd id="tourDetailVehicles"></dd></div>
                    </dl>
                    <a class="btn btn-primary" id="tourDetailBooking" href="TourCombo.php">Xem gói &amp; giá</a>
                </div>
            </dialog>
        </div>
    </section>

    <?php if ($serviceBanners): ?>
    <section class="home-promotions-section" aria-labelledby="homePromotionsTitle">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-header-title" id="homePromotionsTitle">Ưu đãi &amp; dịch vụ nổi bật</h2>
                    <p class="section-header-desc">Khám phá các tiện ích và chương trình mới từ Tài Nguyên.</p>
                </div>
                <a class="section-header-link" href="DichVu.php">Xem tất cả dịch vụ <span aria-hidden="true">&rarr;</span></a>
            </div>

            <div class="home-promo-grid">
                <?php foreach ($serviceBanners as $banner): ?>
                    <?php
                    $bannerName = (string) $banner['ten_anh'];
                    $uploadedBannerPath = dirname(__DIR__, 2) . '/storage/uploads/service-banners/' . $bannerName;
                    $isUploadedBanner = preg_match('/^service-banner-[a-f0-9]{32}\.(jpg|png|webp)$/D', $bannerName) === 1
                        && is_file($uploadedBannerPath);
                    $localBannerImages = [
                        'logistics/truck-loading.jpg' => '../assets/images/logistics/truck-loading.jpg',
                        'destinations/can-tho.jpg' => '../assets/images/destinations/can-tho.jpg',
                        'destinations/ca-mau.jpg' => '../assets/images/destinations/ca-mau.jpg',
                    ];
                    $bannerImagePath = $isUploadedBanner
                        ? '../../storage/uploads/service-banners/' . $bannerName
                        : ($localBannerImages[$bannerName]
                            ?? '../assets/images/services/' . rawurlencode(basename($bannerName)));
                    $externalBannerLink = preg_match('/^https:\/\//i', $banner['duong_dan']) === 1;
                    ?>
                    <a class="home-promo-card" href="<?= e($banner['duong_dan']) ?>"<?= $externalBannerLink ? ' target="_blank" rel="noopener noreferrer"' : '' ?>>
                        <span class="home-promo-media">
                            <img src="<?= e($bannerImagePath) ?>"
                                 alt="<?= e($banner['alt_text']) ?>"
                                 loading="lazy"
                                 decoding="async">
                        </span>
                        <span class="home-promo-content">
                            <strong><?= e($banner['tieu_de']) ?></strong>
                            <span class="home-promo-cta">Khám phá <span aria-hidden="true">&rarr;</span></span>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ================= BỘ LỌC & DANH SÁCH CHUYẾN XE (VEXERE INTERACTIVE ENGINE) ================= -->
    <section class="trip-results-section" id="tripResultsSection">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-header-title">Lịch khởi hành: <span id="resultsRouteHeader" style="color:var(--futa-orange);">Bạc Liêu ➔ <?= e($defaultRoute['ten'] ?? '') ?></span></h2>
                    <p class="section-header-desc">Chọn ngày đi ở khung tìm kiếm. Chỉ hiển thị chuyến nhân viên đã lên lịch, còn chỗ và chưa khởi hành.</p>
                </div>
            </div>

            <div class="results-layout">
                <!-- SIDEBAR BỘ LỌC (Vexere Filter Sidebar) -->
                <aside class="filter-card">
                    <div class="filter-card-header">
                        <h3>Bộ lọc tìm kiếm</h3>
                        <button type="button" class="btn-reset-filter" id="btnResetFilters">Xóa tất cả</button>
                    </div>

                    <div class="filter-group filter-fields">
                        <label class="filter-field">
                            <span>Điểm đi</span>
                            <select id="filterOrigin" disabled>
                                <option value="bac-lieu">Bạc Liêu</option>
                            </select>
                        </label>
                        <label class="filter-field">
                            <span>Điểm đến</span>
                            <select id="filterDestination">
                                <option value="all">Tất cả điểm đến</option>
                                <?php foreach ($routes as $route): ?>
                                    <option value="<?= e($route['slug']) ?>" <?= $defaultRoute && $route['slug'] === $defaultRoute['slug'] ? 'selected' : '' ?>><?= e($route['ten']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label class="filter-field">
                            <span>Chiều xe</span>
                            <select id="filterDirection">
                                <option value="all">Đi và về</option>
                                <option value="di">Bạc Liêu đi tỉnh</option>
                                <option value="ve">Tỉnh về Bạc Liêu</option>
                            </select>
                        </label>
                        <label class="filter-field">
                            <span>Ngày khởi hành</span>
                            <input type="date" id="filterTripDate" min="<?= e($scheduleMinDate) ?>" max="<?= e($scheduleMaxDate) ?>" value="<?= e($defaultDate) ?>">
                        </label>
                        <label class="filter-field">
                            <span>Loại xe</span>
                            <select id="filterVehicle">
                                <option value="all">Tất cả loại xe</option>
                                <option value="ghe">Ghế ngồi / Limousine</option>
                                <option value="giuong">Giường nằm / phòng nằm</option>
                            </select>
                        </label>
                    </div>

                    <!-- Khung giờ xuất bến -->
                    <div class="filter-group">
                        <div class="filter-group-title">Giờ khởi hành</div>
                        <div class="filter-options-list">
                            <label class="filter-checkbox-item">
                                <input type="checkbox" name="filterTime" value="early">
                                <span>Sáng sớm (00:00 - 06:00)</span>
                            </label>
                            <label class="filter-checkbox-item">
                                <input type="checkbox" name="filterTime" value="morning">
                                <span>Buổi sáng (06:00 - 12:00)</span>
                            </label>
                            <label class="filter-checkbox-item">
                                <input type="checkbox" name="filterTime" value="afternoon">
                                <span>Buổi chiều (12:00 - 18:00)</span>
                            </label>
                            <label class="filter-checkbox-item">
                                <input type="checkbox" name="filterTime" value="night">
                                <span>Buổi tối (18:00 - 24:00)</span>
                            </label>
                        </div>
                    </div>

                </aside>

                <!-- CỘT DANH SÁCH CHUYẾN XE (DYNAMIC) -->
                <div class="trips-main-col">
                    <!-- Thanh sắp xếp -->
                    <div class="trips-sorting-bar">
                        <div class="trips-count-label">Chuyến còn chỗ: <strong id="resultsCountNumber">0</strong></div>
                        <div class="trips-toolbar-actions">
                            <button type="button" class="btn-show-southern-trips" id="showSouthernTrips">
                                Hiển thị danh sách chuyến đi
                            </button>
                            <div class="sorting-chips-group">
                                <button type="button" class="sort-chip active" data-sort="time-asc">Giờ đi sớm nhất</button>
                            </div>
                        </div>
                    </div>

                    <div id="tripsListContainer" style="display:grid; gap:16px;" aria-live="polite" aria-busy="true">
                        <p class="empty">Đang tải lịch chuyến đã được lên lịch...</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- ================= TUYẾN ĐƯỜNG PHỔ BIẾN ================= -->
    <section class="routes-section" id="tuyen-duong">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-header-title">Tuyến đường phổ biến của Tài Nguyên</h2>
                    <p class="section-header-desc">Kéo sang ngang để khám phá thêm tuyến. Giờ và giá chỉ mang tính tham khảo; lịch có thể đặt sẽ hiện theo ngày đi đã chọn.</p>
                </div>
            </div>

            <div class="carousel-shell route-carousel" data-carousel data-route-carousel>
                <button type="button" class="carousel-arrow carousel-prev" data-carousel-prev aria-label="Xem các tuyến trước" aria-controls="routeCarouselTrack" hidden>&lsaquo;</button>
                <div class="route-grid carousel-track" id="routeCarouselTrack" role="region" aria-label="Danh sách tuyến đường phổ biến" tabindex="0">
                <?php foreach ($routes as $route): ?>
                    <?php
                    $prices = array_filter([$route['ghe'], $route['giuong']], function ($price) {
                        return $price !== null && $price > 0;
                    });
                    $startingPrice = $prices ? min($prices) : 0;
                    $startingPriceLabel = $startingPrice ? money($startingPrice) : 'Liên hệ';
                    $photo = $routePhotos[$route['slug']] ?? null;
                    $times = array_slice($route['khoi_hanh'] ?? [], 0, 4);
                    $departureTimes = array_map(static function ($time) {
                        return substr($time, 0, 5);
                    }, $times);
                    $moreTimes = count($route['khoi_hanh'] ?? []) - count($times);
                    $durationLabel = duration($route['gio']);
                    ?>
                    <article class="route-card">
                        <button
                            type="button"
                            class="route-card-preview"
                            data-route-preview
                            data-route-slug="<?= e($route['slug']) ?>"
                            data-route-name="<?= e($route['ten']) ?>"
                            data-route-image="<?= e($photo ?? '') ?>"
                            data-route-km="<?= (int)$route['km'] ?>"
                            data-route-duration="<?= e($durationLabel) ?>"
                            data-route-times="<?= e(implode(' · ', $departureTimes)) ?>"
                            data-route-price="<?= e($startingPriceLabel) ?>"
                            aria-label="Xem trước tuyến Bạc Liêu đi <?= e($route['ten']) ?>"
                            aria-haspopup="dialog"></button>
                        <div class="route-card-visual" aria-hidden="true">
                            <?php if ($photo): ?>
                                <img class="route-card-img" src="<?= e($photo) ?>" alt="" loading="lazy" decoding="async" draggable="false">
                            <?php endif; ?>
                            <span class="route-card-shade"></span>
                        </div>
                        <span class="route-card-chip" aria-hidden="true"><?= (int)$route['km'] ?> km &middot; <?= e($durationLabel) ?></span>
                        <div class="route-card-content" aria-hidden="true">
                            <span class="route-card-from">Bạc Liêu đi</span>
                            <h3><?= e($route['ten']) ?></h3>
                            <?php if ($times): ?>
                                <span class="route-card-times" aria-label="Giờ khởi hành tham khảo">
                                    <?php foreach ($times as $t): ?><b><?= e(substr($t, 0, 5)) ?></b><?php endforeach; ?>
                                    <?php if ($moreTimes > 0): ?><i>+<?= $moreTimes ?> chuyến</i><?php endif; ?>
                                </span>
                            <?php endif; ?>
                            <div class="route-card-foot">
                                <span class="route-card-price">
                                    <small>Giá tham khảo từ</small>
                                    <strong><?= e($startingPriceLabel) ?></strong>
                                </span>
                                <span class="route-card-cta">Xem trước</span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
                </div>
                <button type="button" class="carousel-arrow carousel-next" data-carousel-next aria-label="Xem các tuyến tiếp theo" aria-controls="routeCarouselTrack" hidden>&rsaquo;</button>
            </div>

            <dialog class="tour-dialog route-preview-dialog" id="routePreviewDialog" aria-labelledby="routePreviewTitle">
                <button type="button" class="tour-dialog-close" data-route-preview-close aria-label="Đóng">&times;</button>
                <img class="tour-dialog-image" id="routePreviewImage" src="" alt="" hidden>
                <div class="tour-dialog-body">
                    <span class="tour-dialog-duration" id="routePreviewDistance"></span>
                    <h3 id="routePreviewTitle"></h3>
                    <p id="routePreviewSummary"></p>
                    <dl class="tour-dialog-facts">
                        <div><dt>Thời gian di chuyển</dt><dd id="routePreviewDuration"></dd></div>
                        <div><dt>Giá tham khảo từ</dt><dd id="routePreviewPrice"></dd></div>
                        <div class="route-preview-times"><dt>Giờ khởi hành tham khảo</dt><dd id="routePreviewTimes"></dd></div>
                    </dl>
                    <div class="route-preview-actions">
                        <button type="button" class="btn btn-light" data-route-preview-close>Để sau</button>
                        <a class="btn btn-primary" id="routePreviewBooking" href="DatVe.php">Chọn chuyến và đặt vé</a>
                    </div>
                </div>
            </dialog>
        </div>
    </section>

    <!-- ================= CÁCH ĐẶT VÉ ================= -->
    <section class="how-section" id="cach-dat-ve">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-header-title">Đặt vé trong ba bước</h2>
                    <p class="section-header-desc">Không cần ra bến, không cần gọi điện nếu bạn đã biết chuyến muốn đi.</p>
                </div>
            </div>
            <ol class="how-steps">
                <li>
                    <h3>Chọn tuyến và giờ chạy</h3>
                    <p>Nhập điểm đến và ngày đi ở khung tìm kiếm phía trên, rồi chọn chuyến phù hợp.</p>
                </li>
                <li>
                    <h3>Chọn chỗ và điểm đón</h3>
                    <p>Bấm vào ghế hoặc giường còn trống trên sơ đồ xe, nhập điểm đón và thông tin liên hệ.</p>
                </li>
                <li>
                    <h3>Thanh toán và nhận mã vé</h3>
                    <p>Chọn phương thức thanh toán. Mã vé lưu trong mục &ldquo;Vé xe của tôi&rdquo; để tra cứu bất cứ lúc nào.</p>
                </li>
            </ol>
        </div>
    </section>

    <!-- ================= ƯU ĐÃI & KHUYẾN MÃI ================= -->
    <section class="promos-section" id="khuyen-mai">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-header-title">Ưu đãi và khuyến mãi</h2>
                    <p class="section-header-desc">Tiết kiệm hơn khi đặt vé xe Tài Nguyên trực tuyến.</p>
                </div>
                <a class="section-header-link" href="TinTuc.php?loai=khuyen-mai">Xem tất cả ưu đãi</a>
            </div>

            <div class="carousel-shell offer-carousel" data-carousel>
                <button type="button" class="carousel-arrow carousel-prev" data-carousel-prev aria-label="Xem ưu đãi trước">&lsaquo;</button>
                <div class="offer-grid carousel-track">
                <?php if ($promotions): ?>
                    <?php foreach ($promotions as $promotion): ?>
                    <article class="offer-card" tabindex="0" role="link"
                             aria-label="Xem chi tiết <?= e($promotion['tieu_de']) ?>">
                        <div class="offer-top">
                            <span class="offer-badge"><?= e($news_types[$promotion['loai']] ?? 'Khuyến mãi') ?></span>
                            <time datetime="<?= e(date('Y-m-d', strtotime($promotion['ngay']))) ?>"><?= date('d/m/Y', strtotime($promotion['ngay'])) ?></time>
                        </div>
                        <h3><?= e($promotion['tieu_de']) ?></h3>
                        <p><?= e($promotion['tom_tat']) ?></p>
                        <a class="offer-link" href="TinTuc.php?id=<?= (int)$promotion['id'] ?>">Xem chi tiết</a>
                    </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p class="empty">Hiện chưa có chương trình khuyến mãi đang được đăng.</p>
                <?php endif; ?>
                </div>
                <button type="button" class="carousel-arrow carousel-next" data-carousel-next aria-label="Xem ưu đãi tiếp theo">&rsaquo;</button>
            </div>
        </div>
    </section>

    <!-- ================= DỊCH VỤ TÀI NGUYÊN EXPRESS ================= -->
    <section class="service-section" id="dich-vu">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 class="section-header-title">Dịch vụ của nhà xe Tài Nguyên</h2>
                    <p class="section-header-desc">Gửi hàng, trung chuyển, điểm dừng chân và tư vấn khách sạn trong cùng một nơi.</p>
                </div>
            </div>

            <div class="service-grid">
                <?php
                $serviceIcons = [
                    'van_chuyen_hang' => 'box',
                    'trung_chuyen' => 'car',
                    'tram_dung' => 'coffee',
                    'khach_san' => 'bed',
                ];
                ?>
                <?php foreach ($services as $service): ?>
                <article class="service-card">
                    <div class="service-icon"><?= icon($serviceIcons[$service['loai']] ?? 'box', 28) ?></div>
                    <div class="service-text">
                        <h3><?= e($service['ten']) ?></h3>
                        <p><?= e($service['mota']) ?></p>
                        <?php if ($service['gia'] > 0): ?><p class="price-highlight">Từ <?= money($service['gia']) ?></p><?php endif; ?>
                    </div>
                    <a href="DatDichVu.php?service=<?= e($service['loai']) ?>" class="btn btn-outline-orange">Đặt dịch vụ</a>
                </article>
                <?php endforeach; ?>
                <?php if (!$services): ?>
                    <p class="empty">Hiện chưa có dịch vụ nào được mở.</p>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <?php if (!empty($faqs)): ?>
    <!-- ================= CÂU HỎI THƯỜNG GẶP ================= -->
    <section class="faq-section" id="cau-hoi">
        <div class="container faq-wrap">
            <div class="faq-intro">
                <h2 class="section-header-title">Câu hỏi thường gặp</h2>
                <p class="section-header-desc">Những điều hành khách hay hỏi trước khi đặt vé.</p>
                <a class="section-header-link" href="HoTro.php#cau-hoi">Xem thêm trong trang Hỗ trợ</a>
            </div>
            <div class="faq-list">
                <?php foreach (array_slice($faqs, 0, 5) as $f): ?>
                    <details class="faq-item">
                        <summary><?= e($f['q']) ?></summary>
                        <p><?= e($f['a']) ?></p>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- ================= LIÊN HỆ NHANH ================= -->
    <section class="cta-band">
        <div class="container cta-in">
            <div>
                <h2>Cần tư vấn chuyến đi hoặc thuê xe cho đoàn?</h2>
                <p>Tổng đài trả lời <?= e($company['gio_mo']) ?>.</p>
            </div>
            <div class="cta-actions">
                <a class="btn btn-primary btn-lg" href="tel:<?= preg_replace('/\D/', '', $company['hotline']) ?>">Gọi <?= e($company['hotline']) ?></a>
                <a class="btn btn-ghost-light btn-lg" href="LienHe.php">Gửi yêu cầu</a>
            </div>
        </div>
    </section>

    <!-- ================= MODAL: CHỌN THÀNH PHỐ (VEXERE STYLE) ================= -->
    <div class="modal-backdrop" id="cityModal">
        <div class="modal-content-card">
            <div class="modal-header">
                <h3 id="cityModalTitle">Chọn Tỉnh / Thành phố</h3>
                <button class="modal-close-btn" id="closeCityModal" type="button" aria-label="Đóng">&times;</button>
            </div>
            <div class="modal-search-input-box">
                <input type="text" id="citySearchInput" placeholder="Tìm kiếm nhanh tỉnh, thành phố (ví dụ: Sài Gòn, Đà Lạt...)">
            </div>
            <div class="modal-cities-grid" id="cityModalList">
                <!-- Được sinh bằng JS -->
            </div>
        </div>
    </div>

    <!-- ================= TOAST THÔNG BÁO ================= -->
    <div class="toast-notice" id="toastNotice">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#f26522" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span id="toastMessage">Thông báo</span>
    </div>

    <script>
        window.TAI_NGUYEN_ROUTES = <?= $homeRoutesJson ?: '[]' ?>;
    </script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
