<?php
require_once __DIR__ . '/../backend/controllers/TourComboController.php';

if ($selectedTour) {
    $selectedCombo = null;
} elseif (!$selectedCombo && $tourCombos) {
    $selectedCombo = $tourCombos[0];
}

$pageTitle = 'Dịch vụ du lịch';
$pageDesc = 'Tham khảo giá tour theo khách và các gói du lịch có xe, khách sạn liên kết.';
$extraScripts = ['../assets/js/tour-combo.js?v=' . (int) filemtime(__DIR__ . '/../assets/js/tour-combo.js')];
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1>Dịch vụ du lịch</h1>
        <p>Giá tour tham khảo theo khách; các gói xe chạy thường xuyên được tách riêng tại lịch trình.</p>
        <a class="btn btn-line" href="LichTrinh.php">Xem tuyến chạy thường xuyên</a>
    </div>
</section>

<section class="section tour-combo-page">
    <div class="wrap">
        <?php if ($comboRequestSuccess): ?>
            <div class="combo-alert combo-alert-success" role="status">
                <strong>Đã nhận yêu cầu #<?= (int) ($comboRequestSuccess['request_id'] ?? 0) ?>.</strong>
                <span>Tổng tham khảo: <?= e(money((float) ($comboRequestSuccess['estimate'] ?? 0))) ?>. Nhân viên sẽ liên hệ xác nhận; đây chưa phải vé xe hay đặt phòng.</span>
            </div>
        <?php endif; ?>

        <?php if (!empty($comboNotice)): ?>
            <div class="combo-alert" role="status">
                <span><?= e($comboNotice) ?></span>
            </div>
        <?php endif; ?>

        <?php if (!empty($_SESSION['tour_request_sent'])): ?>
            <?php unset($_SESSION['tour_request_sent']); ?>
            <div class="combo-alert combo-alert-success" role="status">
                <strong>Đã nhận yêu cầu tư vấn tour.</strong>
                <span>Nhân viên sẽ liên hệ xác nhận lịch và giá.</span>
            </div>
        <?php endif; ?>

        <?php if ($comboErrors): ?>
            <div class="combo-alert combo-alert-error" role="alert">
                <strong>Chưa gửi được yêu cầu</strong>
                <ul>
                    <?php foreach ($comboErrors as $comboError): ?>
                        <li><?= e($comboError) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <section class="tour-catalog" id="tour-catalog" aria-labelledby="tourCatalogTitle">
            <div class="tour-catalog-heading">
                <span class="combo-kicker">KHÁM PHÁ HÀNH TRÌNH</span>
                <h2 id="tourCatalogTitle">Tất cả tour du lịch</h2>
                <p>Danh sách tour riêng, không trộn với các tuyến xe chạy thường xuyên.</p>
            </div>
            <?php
            $tourRegions = [];
            $tourHotelStars = [];
            foreach ($tourCatalog as $tour) {
                if (!in_array($tour['group_title'], $tourRegions, true)) {
                    $tourRegions[] = $tour['group_title'];
                }
                if ($tour['hotel_stars'] !== null && !in_array((int) $tour['hotel_stars'], $tourHotelStars, true)) {
                    $tourHotelStars[] = (int) $tour['hotel_stars'];
                }
            }
            sort($tourHotelStars, SORT_NUMERIC);
            ?>
            <div class="tour-catalog-filters" role="group" aria-label="Lọc danh sách tour">
                <div class="field">
                    <label for="tourRegionFilter">Vùng du lịch</label>
                    <select id="tourRegionFilter">
                        <option value="">Tất cả vùng</option>
                        <?php foreach ($tourRegions as $region): ?>
                            <option value="<?= e($region) ?>"><?= e($region) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="tourStarsFilter">Hạng sao khách sạn liên kết</label>
                    <select id="tourStarsFilter">
                        <option value="">Tất cả hạng sao</option>
                        <?php foreach ($tourHotelStars as $stars): ?>
                            <option value="<?= (int) $stars ?>"><?= (int) $stars ?> sao</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-line" type="button" data-tour-filter-reset>Đặt lại bộ lọc</button>
            </div>
            <p class="tour-catalog-status" id="tourCatalogStatus" role="status" aria-live="polite">
                Đang hiển thị <?= count($tourCatalog) ?> / <?= count($tourCatalog) ?> tour.
            </p>

            <aside class="combo-disclaimer" aria-label="Thông tin giá gói du lịch">
                <span class="combo-disclaimer-icon" aria-hidden="true"><?= icon('info', 21) ?></span>
                <div class="combo-disclaimer-copy">
                    <strong>Giá tham khảo/người — chưa phải báo giá xác nhận</strong>
                    <p>Tour có lưu trú đã ước tính khách sạn theo 2 khách/phòng. Nhân viên sẽ xác nhận lịch xe, phòng và giá cuối cùng.</p>
                    <div class="combo-disclaimer-points">
                        <span>Tour trong ngày không tính khách sạn</span>
                        <span>Không gồm ăn uống và vé tham quan</span>
                        <span>Tour đảo chưa gồm vé tàu/máy bay</span>
                    </div>
                    <small>Giá là ước tính theo lịch trình; dịch vụ thực tế có thể thay đổi theo ngày khởi hành.</small>
                </div>
            </aside>

            <?php if (!$tourCatalog): ?>
                <p class="empty">Hiện chưa có tour du lịch được mở. Vui lòng liên hệ nhà xe để được tư vấn.</p>
            <?php else: ?>
            <div class="combo-grid tour-catalog-grid">
                <?php foreach ($tourCatalog as $tour): ?>
                    <?php
                    $combo = is_array($tour['combo'] ?? null) ? $tour['combo'] : null;
                    $hasCombo = $combo !== null;
                    $tourImage = str_replace('\\', '/', (string) ($tour['image'] ?? ''));
                    $hotelStars = $tour['hotel_stars'] !== null ? (int) $tour['hotel_stars'] : '';
                    $hotelStarsLabel = $hotelStars !== '' ? 'khách sạn ' . $hotelStars . ' sao' : 'khách sạn liên kết';
                    $defaultComboOutboundFare = $hasCombo
                        ? ($defaultTourVehicleType === 'giuong' ? $combo['gia_giuong_di'] : $combo['gia_ve_di'])
                        : null;
                    $defaultComboReturnFare = $hasCombo
                        ? ($defaultTourVehicleType === 'giuong' ? $combo['gia_giuong_ve'] : $combo['gia_ve_ve'])
                        : null;
                    $defaultEstimate = $hasCombo
                        && $defaultComboOutboundFare !== null
                        && $defaultComboReturnFare !== null
                        && $combo['gia_tu'] !== null
                            ? (($defaultComboOutboundFare + $defaultComboReturnFare + $combo['phu_thu_moi_khach']) * 2)
                                + ((float) $combo['gia_tu'] * $combo['so_dem'])
                            : null;
                    $referencePrice = $defaultEstimate !== null
                        ? $defaultEstimate / 2
                        : ($tour['gia_tham_khao_moi_khach'] ?? null);
                    $duration = (string) ($tour['duration'] ?? '');
                    $hasOvernight = preg_match('/đêm|2[–-]3 ngày|3[–-]4 ngày/i', $duration) === 1;
                    $cardId = $hasCombo ? 'combo-' . $combo['slug'] : 'tour-' . $tour['slug'];
                    $isSelected = $hasCombo
                        ? ($selectedCombo && $selectedCombo['slug'] === $combo['slug'])
                        : ($selectedTour && $selectedTour['slug'] === $tour['slug']);
                    $durationLabel = $hasCombo
                        ? ((int) $combo['so_dem'] + 1) . ' ngày ' . (int) $combo['so_dem'] . ' đêm'
                        : (trim((string) preg_replace('/^Tour\s+/iu', '', rtrim($duration, ' .'))) ?: 'Tour du lịch');
                    ?>
                    <article class="combo-card tour-catalog-card<?= $isSelected ? ' is-selected' : '' ?>"
                             id="<?= e($cardId) ?>"
                             data-catalog-tour
                             data-tour-region="<?= e($tour['group_title']) ?>"
                             data-tour-stars="<?= e((string) $hotelStars) ?>"
                             data-tour-combo-card
                             data-combo-slug="<?= e($hasCombo ? $combo['slug'] : $tour['slug']) ?>"
                             data-combo-duration="<?= e($durationLabel) ?>"
                             data-combo-hotel="<?= e($hasCombo ? $combo['ten_khach_san'] . ' · ' . $combo['tinh_thanh'] : $tour['group_title']) ?>"
                             data-combo-description="<?= e($hasCombo ? $combo['mo_ta'] : ($tour['details'] ?? '')) ?>"
                             data-combo-price="<?= e($referencePrice !== null ? money((float) $referencePrice) : 'Vui lòng xác nhận') ?>">
                        <div class="combo-card-media">
                            <?php if ($tourImage !== ''): ?>
                                <img src="<?= e($tourImage) ?>" alt="<?= e($tour['title']) ?>" loading="lazy" decoding="async">
                            <?php endif; ?>
                            <span class="combo-nights"><?= e($durationLabel) ?></span>
                        </div>
                        <div class="combo-card-body">
                            <span class="combo-kicker">
                                <?= $hasCombo ? 'XE KHỨ HỒI · KHÁCH SẠN LIÊN KẾT' : e($tour['group_title']) ?>
                            </span>
                            <h3 class="combo-card-title"><?= e($tour['title']) ?></h3>
                            <p class="combo-hotel-name">
                                <?= $hasCombo
                                    ? e($combo['ten_khach_san'] . ' · ' . $combo['tinh_thanh'])
                                    : ($hasOvernight ? 'Lưu trú tham khảo theo thời lượng tour' : 'Hành trình trong ngày') ?>
                            </p>
                            <?php if ($hasCombo): ?>
                                <div class="combo-route-pair combo-card-expanded-detail">
                                    <div><span>Chiều đi</span><strong><?= e($combo['ten_tuyen_di']) ?></strong></div>
                                    <div><span>Chiều về</span><strong><?= e($combo['ten_tuyen_ve']) ?></strong></div>
                                </div>
                                <div class="combo-stops combo-card-expanded-detail">
                                    <strong>Điểm dừng dự kiến</strong>
                                    <?php if ($combo['tram_di'] || $combo['tram_ve']): ?>
                                        <?php foreach ($combo['tram_di'] as $stop): ?>
                                            <span>Đi: <?= e($stop['ten']) ?> · nghỉ <?= (int) $stop['phut'] ?> phút</span>
                                        <?php endforeach; ?>
                                        <?php foreach ($combo['tram_ve'] as $stop): ?>
                                            <span>Về: <?= e($stop['ten']) ?> · nghỉ <?= (int) $stop['phut'] ?> phút</span>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <span>Nhân viên sẽ xác nhận điểm dừng theo lịch xe cụ thể.</span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($combo['ghi_chu'])): ?>
                                    <p class="combo-note combo-card-expanded-detail"><?= e($combo['ghi_chu']) ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                            <div class="combo-price-preview">
                                <?php if ($referencePrice !== null): ?>
                                    <span>Giá tham khảo/người<?= $hasCombo ? ' · ' . (int) $combo['so_dem'] . ' đêm' : '' ?></span>
                                    <strong><?= e(money((float) $referencePrice)) ?></strong>
                                    <small>
                                        <?php if ($hasCombo): ?>
                                            <?= $defaultTourVehicleType === 'giuong' ? 'Xe giường nằm khứ hồi' : 'Xe ghế ngồi khứ hồi' ?>
                                            + <?= (int) $combo['so_dem'] ?> đêm khách sạn · <?= e($hotelStarsLabel) ?>
                                        <?php else: ?>
                                            <?= $hasOvernight ? 'Đã tính lưu trú tham khảo, 2 khách/phòng' : 'Chưa tính khách sạn' ?>
                                        <?php endif; ?>
                                    </small>
                                    <?php if (!$hasCombo && !empty($tour['note'])): ?>
                                        <small>Lưu ý: <?= e($tour['note']) ?></small>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span>Giá tham khảo/người</span>
                                    <strong>Vui lòng xác nhận</strong>
                                    <small>Giá sẽ được nhân viên xác nhận theo lịch trình.</small>
                                <?php endif; ?>
                            </div>
                            <?php if (!$hasCombo): ?>
                                <div class="combo-route-pair combo-card-expanded-detail">
                                    <div><span>Điểm tham quan</span><strong><?= e($tour['places'] ?: 'Nhân viên sẽ tư vấn') ?></strong></div>
                                </div>
                                <div class="combo-stops combo-card-expanded-detail">
                                    <span><?= e($tour['vehicles'] ? 'Xe: ' . $tour['vehicles'] : 'Nhân viên sẽ xác nhận xe và điểm dừng.') ?></span>
                                </div>
                            <?php endif; ?>
                            <button class="btn btn-primary btn-sm" type="button" data-combo-detail aria-haspopup="dialog">
                                Xem chi tiết tour
                            </button>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
            <p class="tour-catalog-empty" data-tour-catalog-empty hidden>Không tìm thấy tour phù hợp với bộ lọc.</p>
            <?php endif; ?>
        </section>

        <?php if ($tourCatalog): ?>
            <dialog class="combo-detail-dialog" id="comboDetailDialog" aria-labelledby="comboDetailTitle">
                <button type="button" class="combo-detail-close" data-combo-detail-close aria-label="Đóng chi tiết gói">&times;</button>
                <div class="combo-detail-hero">
                    <img id="comboDetailImage" src="" alt="">
                    <div class="combo-detail-overlay">
                        <span id="comboDetailNights" class="combo-detail-nights"></span>
                        <span id="comboDetailHotel" class="combo-detail-hotel"></span>
                    </div>
                </div>
                <div class="combo-detail-body">
                    <span class="combo-kicker">CHI TIẾT TOUR</span>
                    <h2 id="comboDetailTitle"></h2>
                    <p class="combo-detail-description" id="comboDetailDescription"></p>
                    <div class="combo-detail-sections">
                        <section>
                            <h3>Lộ trình</h3>
                            <div id="comboDetailRoutes"></div>
                        </section>
                        <section>
                            <h3>Điểm dừng dự kiến</h3>
                            <div id="comboDetailStops"></div>
                        </section>
                    </div>
                    <div class="combo-detail-foot">
                        <div class="combo-detail-price">
                            <span>Giá tham khảo/người</span>
                            <strong id="comboDetailPrice"></strong>
                        </div>
                        <div class="combo-detail-actions">
                            <button type="button" class="btn btn-line" data-combo-detail-close>Để sau</button>
                            <a class="btn btn-primary" id="comboDetailChoose" href="#request-form">Chọn tour này</a>
                        </div>
                    </div>
                </div>
            </dialog>
        <?php endif; ?>

        <?php if ($selectedCombo): ?>
                <?php
                $defaultGuestCount = isset($comboFormValues['so_khach']) && ctype_digit((string) $comboFormValues['so_khach'])
                    ? max(1, min(10, (int) $comboFormValues['so_khach']))
                    : 2;
                $selectedVehicleType = $comboFormValues['loai_xe'] ?? $defaultTourVehicleType;
                $selectedOutboundFare = $selectedVehicleType === 'giuong'
                    ? (float) ($selectedCombo['gia_giuong_di'] ?? 0)
                    : (float) $selectedCombo['gia_ve_di'];
                $selectedReturnFare = $selectedVehicleType === 'giuong'
                    ? (float) ($selectedCombo['gia_giuong_ve'] ?? 0)
                    : (float) $selectedCombo['gia_ve_ve'];
                $seatReturnFare = $selectedOutboundFare + $selectedReturnFare;
                $bedReturnFare = $selectedCombo['gia_giuong_di'] !== null && $selectedCombo['gia_giuong_ve'] !== null
                    ? $selectedCombo['gia_giuong_di'] + $selectedCombo['gia_giuong_ve']
                    : null;
                $selectedHotelImage = str_replace('\\', '/', trim((string) ($selectedCombo['anh_khach_san'] ?? '')));
                $selectedComboTourImage = str_replace('\\', '/', trim((string) ($selectedCombo['hinh_anh'] ?? '')));
                if ($selectedHotelImage !== '') {
                    if (str_starts_with($selectedHotelImage, 'Website_Customer/assets/images/')) {
                        $selectedHotelImageUrl = '../' . substr($selectedHotelImage, strlen('Website_Customer/'));
                    } elseif (str_starts_with($selectedHotelImage, '../assets/') || preg_match('#^https?://#i', $selectedHotelImage) === 1) {
                        $selectedHotelImageUrl = $selectedHotelImage;
                    } else {
                        $selectedHotelImageUrl = '../assets/images/demo/hotels/' . basename($selectedHotelImage);
                    }
                } elseif ($selectedComboTourImage !== '') {
                    $selectedHotelImageUrl = str_starts_with($selectedComboTourImage, 'Website_Customer/')
                        ? '../' . substr($selectedComboTourImage, strlen('Website_Customer/'))
                        : $selectedComboTourImage;
                } else {
                    $selectedHotelImageUrl = '../assets/images/demo/hotels/hotel-one.jpg';
                }
                ?>
                <section class="combo-request" id="request-form" aria-labelledby="comboRequestTitle">
                    <div class="combo-request-intro">
                        <span class="combo-kicker">GỬI YÊU CẦU TƯ VẤN</span>
                        <h2 id="comboRequestTitle">Hoàn tất thông tin chuyến đi</h2>
                        <p>Không thanh toán online ở bước này. Nhân viên sẽ liên hệ xác nhận lịch xe khứ hồi, khách sạn và tổng giá cuối cùng.</p>
                    </div>
                    <div class="combo-request-layout">
                        <form class="combo-request-form" method="post" action="TourCombo.php?tour=<?= e(rawurlencode($selectedCombo['slug'])) ?>#request-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="combo_slug" value="<?= e($selectedCombo['slug']) ?>">
                            <div class="combo-form-grid">
                                <div class="field">
                                    <label for="comboName">Họ và tên <span class="required">*</span></label>
                                    <input id="comboName" name="ho_ten" type="text" autocomplete="name" maxlength="120" required value="<?= e($comboFormValues['ho_ten'] ?? ($_SESSION['account']['name'] ?? '')) ?>">
                                </div>
                                <div class="field">
                                    <label for="comboPhone">Số điện thoại <span class="required">*</span></label>
                                    <input id="comboPhone" name="so_dien_thoai" type="tel" autocomplete="tel" maxlength="20" required value="<?= e($comboFormValues['so_dien_thoai'] ?? ($_SESSION['account']['phone'] ?? '')) ?>">
                                </div>
                                <div class="field">
                                    <label for="comboEmail">Email (không bắt buộc)</label>
                                    <input id="comboEmail" name="email" type="email" autocomplete="email" maxlength="150" value="<?= e($comboFormValues['email'] ?? ($_SESSION['account']['email'] ?? '')) ?>">
                                </div>
                                <div class="field">
                                    <label for="comboDate">Ngày khởi hành dự kiến <span class="required">*</span></label>
                                    <select id="comboDate" name="ngay_khoi_hanh" required>
                                        <option value="">Chọn ngày khởi hành</option>
                                        <?php foreach ($allowedTourDepartureDates as $departureDate): ?>
                                            <option value="<?= e($departureDate) ?>" <?= (($comboFormValues['ngay_khoi_hanh'] ?? '2026-12-24') === $departureDate) ? 'selected' : '' ?>>
                                                <?= e(date('d/m/Y', strtotime($departureDate))) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small>Chuyến du lịch chỉ chạy vào các ngày 24, 25, 26, 27, 28/12/2026.</small>
                                </div>
                                <div class="field">
                                    <label for="comboGuests">Số khách <span class="required">*</span></label>
                                    <input id="comboGuests" name="so_khach" type="number" min="1" max="10" step="1" required value="<?= (int) $defaultGuestCount ?>">
                                    <small>2 khách/phòng; khách lẻ sẽ tính làm tròn lên số phòng.</small>
                                </div>
                                <div class="field">
                                    <label for="comboVehicle">Loại xe</label>
                                    <select id="comboVehicle" name="loai_xe">
                                        <?php if ($availableTourSeatVehicles): ?>
                                            <option value="ghe" <?= ($comboFormValues['loai_xe'] ?? $defaultTourVehicleType) === 'ghe' ? 'selected' : '' ?>>Ghế ngồi khứ hồi</option>
                                        <?php endif; ?>
                                        <?php if ($bedReturnFare !== null && $availableTourBedVehicles): ?>
                                            <option value="giuong" <?= ($comboFormValues['loai_xe'] ?? $defaultTourVehicleType) === 'giuong' ? 'selected' : '' ?>>Giường nằm khứ hồi</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="comboVehicleUnit">Xe cụ thể <span class="required">*</span></label>
                                    <select id="comboVehicleUnit" name="xe_ghep" required>
                                        <option value="">Chọn xe trong đội du lịch</option>
                                        <?php foreach (($availableTourVehicles['ghe'] ?? []) as $vehicle): ?>
                                            <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="ghe" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <?php if ($bedReturnFare !== null): ?>
                                            <?php foreach (($availableTourVehicles['giuong'] ?? []) as $vehicle): ?>
                                                <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="giuong" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                    <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                            <?php foreach (($availableTourVehicles['phong'] ?? []) as $vehicle): ?>
                                                <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="giuong" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                    <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <?php foreach (($availableTourVehicles['limousine'] ?? []) as $vehicle): ?>
                                            <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="ghe" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small>Chọn xe đang hoạt động trong đội du lịch. Nhân viên xác nhận lịch và tài xế; cần đặt trước ít nhất 3 ngày.</small>
                                </div>
                                <div class="field combo-note-field">
                                    <label for="comboNote">Ghi chú thêm</label>
                                    <textarea id="comboNote" name="ghi_chu" rows="3" maxlength="1000"><?= e($comboFormValues['ghi_chu'] ?? '') ?></textarea>
                                </div>
                                <label class="combo-tour-link" for="lien_ket_cong_ty_du_lich">
                                    <input id="lien_ket_cong_ty_du_lich" type="checkbox"
                                           name="lien_ket_cong_ty_du_lich" value="1"
                                           <?= !empty($_POST['lien_ket_cong_ty_du_lich']) ? 'checked' : '' ?>>
                                    <span>
                                        <strong>Liên kết công ty du lịch nếu muốn</strong>
                                        <small>Nhân viên sẽ hỗ trợ liên hệ thêm dịch vụ du lịch nếu công ty liên kết có thể phục vụ.</small>
                                    </span>
                                </label>
                            </div>
                            <button class="btn btn-primary" type="submit" data-submit-state>
                                <span data-submit-label>Gửi yêu cầu để nhân viên xác nhận</span>
                            </button>
                        </form>

                        <aside class="combo-estimate"
                               data-estimate
                               data-seat-out="<?= e((string) $selectedCombo['gia_ve_di']) ?>"
                               data-seat-return="<?= e((string) $selectedCombo['gia_ve_ve']) ?>"
                               data-bed-out="<?= e((string) ($selectedCombo['gia_giuong_di'] ?? 0)) ?>"
                               data-bed-return="<?= e((string) ($selectedCombo['gia_giuong_ve'] ?? 0)) ?>"
                               data-surcharge="<?= e((string) $selectedCombo['phu_thu_moi_khach']) ?>"
                               data-hotel-night="<?= e((string) ($selectedCombo['gia_tu'] ?? 0)) ?>"
                               data-nights="<?= (int) $selectedCombo['so_dem'] ?>">
                            <?php if ($selectedHotelImageUrl !== ''): ?>
                                <img src="<?= e($selectedHotelImageUrl) ?>" alt="Ảnh minh họa khách sạn <?= e($selectedCombo['ten_khach_san']) ?>" loading="lazy">
                                <small>Ảnh minh họa, không phải ảnh khách sạn thực tế.</small>
                            <?php endif; ?>
                            <span class="combo-kicker">TỔNG DỰ KIẾN</span>
                            <h3><?= e($selectedCombo['ten_khach_san']) ?></h3>
                            <p><?= e($selectedCombo['ten_tuyen_di']) ?> ⇄ Bạc Liêu · <?= (int) $selectedCombo['so_dem'] ?> đêm · <?= $defaultGuestCount ?> khách</p>
                            <dl>
                                <div><dt>Xe khứ hồi</dt><dd data-transport-total><?= e(money(($seatReturnFare + $selectedCombo['phu_thu_moi_khach']) * $defaultGuestCount)) ?></dd></div>
                                <div><dt>Khách sạn · <?= (int) ceil($defaultGuestCount / 2) ?> phòng</dt><dd data-hotel-total><?= e(money((float) ($selectedCombo['gia_tu'] ?? 0) * $selectedCombo['so_dem'] * ceil($defaultGuestCount / 2))) ?></dd></div>
                                <div class="combo-grand-total"><dt>Tổng tham khảo</dt><dd data-grand-total><?= e(money($seatReturnFare * $defaultGuestCount + $selectedCombo['phu_thu_moi_khach'] * $defaultGuestCount + (float) ($selectedCombo['gia_tu'] ?? 0) * $selectedCombo['so_dem'] * ceil($defaultGuestCount / 2))) ?></dd></div>
                            </dl>
                            <?php if (!empty($selectedCombo['ghi_chu'])): ?><p class="combo-note"><?= e($selectedCombo['ghi_chu']) ?></p><?php endif; ?>
                            <a href="KhachSan.php?tinh=<?= e(rawurlencode($selectedCombo['tinh_thanh'])) ?>">Xem khách sạn liên kết tại <?= e($selectedCombo['tinh_thanh']) ?></a>
                        </aside>
                    </div>
                </section>
            <?php endif; ?>
        <?php if ($selectedTour): ?>
            <section class="combo-request" id="request-form" aria-labelledby="comboRequestTitle">
                <div class="combo-request-intro">
                    <span class="combo-kicker">GỬI YÊU CẦU TƯ VẤN</span>
                    <h2 id="comboRequestTitle">Hoàn tất thông tin chuyến đi</h2>
                    <p><?= e($selectedTour['title']) ?>. Không thanh toán online ở bước này, nhân viên sẽ liên hệ xác nhận.</p>
                </div>
                <?php
                $tourPrice = $selectedTour['gia_tham_khao_moi_khach'] ?? null;
                $tourGuests = max(1, min(10, (int) ($comboFormValues['so_khach'] ?? 2)));
                ?>
                <div class="combo-request-layout">
                <form class="combo-request-form" method="post" action="TourCombo.php?tour=<?= e(rawurlencode($selectedTour['slug'])) ?>#request-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tour_slug" value="<?= e($selectedTour['slug']) ?>">
                    <div class="combo-form-grid">
                        <div class="field">
                            <label for="comboName">Họ và tên <span class="required">*</span></label>
                            <input id="comboName" name="ho_ten" type="text" autocomplete="name" maxlength="100" required value="<?= e($comboFormValues['ho_ten'] ?? ($_SESSION['account']['name'] ?? '')) ?>">
                        </div>
                        <div class="field">
                            <label for="comboPhone">Số điện thoại <span class="required">*</span></label>
                            <input id="comboPhone" name="so_dien_thoai" type="tel" autocomplete="tel" maxlength="20" required value="<?= e($comboFormValues['so_dien_thoai'] ?? ($_SESSION['account']['phone'] ?? '')) ?>">
                        </div>
                        <div class="field">
                            <label for="comboEmail">Email (không bắt buộc)</label>
                            <input id="comboEmail" name="email" type="email" autocomplete="email" maxlength="150" value="<?= e($comboFormValues['email'] ?? ($_SESSION['account']['email'] ?? '')) ?>">
                        </div>
                        <div class="field">
                            <label for="comboDate">Ngày khởi hành dự kiến <span class="required">*</span></label>
                            <select id="comboDate" name="ngay_khoi_hanh" required>
                                <option value="">Chọn ngày khởi hành</option>
                                <?php foreach ($allowedTourDepartureDates as $departureDate): ?>
                                    <option value="<?= e($departureDate) ?>" <?= ($comboFormValues['ngay_khoi_hanh'] ?? '') === $departureDate ? 'selected' : '' ?>><?= e(date('d/m/Y', strtotime($departureDate))) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="comboGuests">Số khách <span class="required">*</span></label>
                            <input id="comboGuests" name="so_khach" type="number" min="1" max="10" required value="<?= e($comboFormValues['so_khach'] ?? '2') ?>">
                        </div>
                                <div class="field">
                                    <label for="comboVehicle">Loại xe</label>
                                    <select id="comboVehicle" name="loai_xe">
                                        <?php if ($availableTourSeatVehicles): ?>
                                            <option value="ghe" <?= ($comboFormValues['loai_xe'] ?? $defaultTourVehicleType) === 'ghe' ? 'selected' : '' ?>>Ghế ngồi khứ hồi</option>
                                        <?php endif; ?>
                                        <?php if ($availableTourBedVehicles): ?>
                                            <option value="giuong" <?= ($comboFormValues['loai_xe'] ?? $defaultTourVehicleType) === 'giuong' ? 'selected' : '' ?>>Giường nằm khứ hồi</option>
                                        <?php endif; ?>
                                    </select>
                                </div>
                                <div class="field">
                                    <label for="comboVehicleUnit">Xe cụ thể <span class="required">*</span></label>
                                    <select id="comboVehicleUnit" name="xe_ghep" required>
                                        <option value="">Chọn xe trong đội du lịch</option>
                                        <?php foreach (($availableTourVehicles['ghe'] ?? []) as $vehicle): ?>
                                            <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="ghe" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                        <?php if ($availableTourBedVehicles): ?>
                                            <?php foreach (($availableTourVehicles['giuong'] ?? []) as $vehicle): ?>
                                                <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="giuong" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                    <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                            <?php foreach (($availableTourVehicles['phong'] ?? []) as $vehicle): ?>
                                                <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="giuong" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                    <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                        <?php foreach (($availableTourVehicles['limousine'] ?? []) as $vehicle): ?>
                                            <option value="<?= (int)$vehicle['ma_xe'] ?>" data-vehicle-type="ghe" <?= ((int)($_POST['xe_ghep'] ?? 0) === (int)$vehicle['ma_xe']) ? 'selected' : '' ?>>
                                                <?= e($vehicle['bien_so'] . ' · ' . $vehicle['ten_xe']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <small>Chọn xe đang hoạt động trong đội du lịch. Nhân viên xác nhận lịch và tài xế; cần đặt trước ít nhất 3 ngày.</small>
                                </div>
                        <div class="field combo-note-field">
                            <label for="comboNote">Ghi chú thêm</label>
                            <textarea id="comboNote" name="ghi_chu" rows="3" maxlength="1000"><?= e($comboFormValues['ghi_chu'] ?? '') ?></textarea>
                        </div>
                                <label class="combo-tour-link" for="lien_ket_cong_ty_du_lich">
                                    <input id="lien_ket_cong_ty_du_lich" type="checkbox"
                                           name="lien_ket_cong_ty_du_lich" value="1"
                                           <?= !empty($_POST['lien_ket_cong_ty_du_lich']) ? 'checked' : '' ?>>
                                    <span>
                                        <strong>Liên kết công ty du lịch nếu muốn</strong>
                                        <small>Nhân viên sẽ hỗ trợ liên hệ thêm dịch vụ du lịch nếu công ty liên kết có thể phục vụ.</small>
                                    </span>
                                </label>
                    </div>
                    <button class="btn btn-primary" type="submit" data-submit-state>
                        <span data-submit-label>Gửi yêu cầu để nhân viên xác nhận</span>
                    </button>
                </form>

                <?php
                $tourPrice = (float) ($selectedTour['gia_tham_khao_moi_khach'] ?? 0);
                $tourGuests = max(1, min(10, (int) ($comboFormValues['so_khach'] ?? 2)));
                $selectedTourImageUrl = str_replace('\\', '/', (string) ($selectedTour['image'] ?? ''));
                ?>
                <aside class="combo-estimate" data-tour-estimate="<?= e((string) $tourPrice) ?>" data-price="<?= e((string) $tourPrice) ?>">
                    <?php if ($selectedTourImageUrl !== ''): ?>
                        <img src="<?= e($selectedTourImageUrl) ?>" alt="Ảnh minh họa <?= e($selectedTour['title']) ?>" loading="lazy">
                        <small>Ảnh minh họa, không phải ảnh dịch vụ thực tế.</small>
                    <?php endif; ?>
                    <span class="combo-kicker">TỔNG DỰ KIẾN</span>
                    <h3><?= e($selectedTour['title']) ?></h3>
                    <p><?= e($selectedTour['duration'] ?: 'Tour du lịch') ?> · <span data-tour-guests><?= $tourGuests ?></span> khách</p>
                    <dl>
                        <div><dt>Giá tham khảo/người</dt><dd><?= $tourPrice !== null ? e(money((float) $tourPrice)) : 'Chờ xác nhận' ?></dd></div>
                        <div><dt>Số khách</dt><dd data-tour-guests><?= $tourGuests ?></dd></div>
                        <div class="combo-grand-total"><dt>Tổng tham khảo</dt><dd data-tour-total><?= $tourPrice !== null ? e(money((float) $tourPrice * $tourGuests)) : 'Chờ xác nhận' ?></dd></div>
                    </dl>
                    <p class="combo-note">Giá ước tính, chưa gồm ăn uống và vé tham quan. Nhân viên sẽ xác nhận giá cuối cùng.</p>
                    <a href="KhachSan.php">Xem khách sạn liên kết</a>
                </aside>
                </div>
            </section>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
