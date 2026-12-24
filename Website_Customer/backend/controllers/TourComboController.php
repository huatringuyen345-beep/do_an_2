<?php

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/TourComboModel.php';
require_once __DIR__ . '/../models/TourDuLichModel.php';
require_once __DIR__ . '/../models/LienHeModel.php';

$comboErrors = [];
$comboNotice = '';
$comboRequestSuccess = null;
$comboFormValues = [];
$requestedComboSlug = is_string($_GET['tour'] ?? null) ? trim($_GET['tour']) : '';
$allowedTourDepartureDates = [
    '2026-12-24',
    '2026-12-25',
    '2026-12-26',
    '2026-12-27',
    '2026-12-28',
];

if (isset($_SESSION['tour_combo_flash']) && is_array($_SESSION['tour_combo_flash'])) {
    $comboRequestSuccess = $_SESSION['tour_combo_flash'];
    unset($_SESSION['tour_combo_flash']);
}

if (!isset($conn) || !$conn instanceof mysqli) {
    throw new RuntimeException('Không thể kết nối cơ sở dữ liệu để tải gói du lịch.');
}

$tourComboModel = new TourComboModel($conn);
try {
    $tourCombos = $tourComboModel->layDanhSach();
    if ($requestedComboSlug !== '') {
        $matched = false;
        foreach ($tourCombos as $candidate) {
            if ($candidate['slug'] === $requestedComboSlug || $candidate['tour_slug'] === $requestedComboSlug) {
                $matched = true;
                break;
            }
        }
        if (!$matched) {
            $extraCombo = $tourComboModel->timComboTheoSlugHoacTour($requestedComboSlug);
            if ($extraCombo) {
                array_unshift($tourCombos, $extraCombo);
            } else {
                $comboNotice = 'Gói du lịch bạn chọn hiện đang tạm ngưng hoặc chưa mở bán. Bạn có thể chọn một trong các gói đang hoạt động bên dưới.';
            }
        }
    }
} catch (Throwable $queryError) {
    error_log('Lỗi tải danh sách gói du lịch: ' . $queryError->getMessage());
    throw new RuntimeException('Không thể tải danh sách gói du lịch lúc này.', 0, $queryError);
}

$tourCatalog = [];
try {
    $tourModel = new TourDuLichModel($conn);
    $linkedCombosByTour = [];
    foreach ($tourCombos as $combo) {
        $linkedCombosByTour[(string) $combo['tour_slug']] = $combo;
    }

    foreach ($tourModel->layTatCa() as $group) {
        foreach ($group['routes'] as $tour) {
            $linkedCombo = $linkedCombosByTour[(string) $tour['slug']] ?? null;
            $tourCatalog[] = array_merge($tour, [
                'group_title' => (string) $group['title'],
                'hotel_stars' => $linkedCombo['hang_sao'] ?? null,
                'hotel_city' => $linkedCombo['tinh_thanh'] ?? null,
                'combo_slug' => $linkedCombo['slug'] ?? null,
                'combo' => $linkedCombo,
            ]);
        }
    }
} catch (Throwable $queryError) {
    error_log('Lỗi tải danh mục tour du lịch: ' . $queryError->getMessage());
    throw new RuntimeException('Không thể tải danh mục tour du lịch lúc này.', 0, $queryError);
}

$availableTourVehicles = ['ghe' => [], 'giuong' => [], 'limousine' => [], 'phong' => []];
try {
    $vehicleResult = $conn->query(
        "SELECT x.ma_xe, x.bien_so, x.ten_xe, lx.ma_loai_xe, lx.ten_loai_xe
         FROM xe x
         INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
         WHERE x.trang_thai = 'hoat_dong' AND x.nhom_phan_bo = 'tour'
         ORDER BY lx.ten_loai_xe, x.bien_so"
    );
    while ($vehicle = $vehicleResult->fetch_assoc()) {
        $name = (string)$vehicle['ten_loai_xe'];
        $key = str_contains(mb_strtolower($name), 'limousine')
            ? 'limousine'
            : (str_contains(mb_strtolower($name), 'giường') && str_contains(mb_strtolower($name), 'phòng')
                ? 'phong'
                : (str_contains(mb_strtolower($name), 'giường') ? 'giuong' : 'ghe'));
        $availableTourVehicles[$key][] = [
            'ma_xe' => (int)$vehicle['ma_xe'],
            'bien_so' => (string)$vehicle['bien_so'],
            'ten_xe' => (string)($vehicle['ten_xe'] ?? ''),
            'loai_xe' => $name,
        ];
    }
} catch (Throwable $vehicleError) {
    error_log('Lỗi tải danh sách xe gói du lịch: ' . $vehicleError->getMessage());
}
$availableTourSeatVehicles = array_merge($availableTourVehicles['ghe'], $availableTourVehicles['limousine']);
$availableTourBedVehicles = array_merge($availableTourVehicles['giuong'], $availableTourVehicles['phong']);
$defaultTourVehicleType = $availableTourSeatVehicles ? 'ghe' : 'giuong';

// Tour chưa có gói combo: vẫn xem chi tiết và gửi yêu cầu ngay trên trang này.
$selectedTour = null;
foreach ($tourCatalog as $tour) {
    if ($tour['combo'] === null && $tour['slug'] === $requestedComboSlug) {
        $selectedTour = $tour;
        $comboNotice = '';
        break;
    }
}
$isTourRequest = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && isset($_POST['tour_slug']);

if ($isTourRequest) {
    $read = static fn (string $key): string => is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    foreach (['ho_ten', 'so_dien_thoai', 'email', 'ngay_khoi_hanh', 'so_khach', 'loai_xe', 'ghi_chu'] as $key) {
        $comboFormValues[$key] = $read($key);
    }
    $phone = preg_replace('/[\s.\-]/', '', $comboFormValues['so_dien_thoai']);
    $email = $comboFormValues['email'];
    $guestCount = filter_var($comboFormValues['so_khach'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 10]]);

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $comboErrors[] = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và gửi lại yêu cầu.';
    }
    if (!$selectedTour || $read('tour_slug') !== $selectedTour['slug']) {
        $comboErrors[] = 'Tour đã chọn không còn khả dụng. Vui lòng chọn lại.';
    }
    if (mb_strlen($comboFormValues['ho_ten']) < 2 || mb_strlen($comboFormValues['ho_ten']) > 100) {
        $comboErrors[] = 'Vui lòng nhập họ tên từ 2 đến 100 ký tự.';
    }
    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phone)) {
        $comboErrors[] = 'Số điện thoại chưa đúng. Ví dụ: 0912345678.';
    }
    if ($email !== '' && (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $comboErrors[] = 'Email chưa đúng định dạng.';
    }
    if (!in_array($comboFormValues['ngay_khoi_hanh'], $allowedTourDepartureDates, true)) {
        $comboErrors[] = 'Vui lòng chọn ngày khởi hành trong danh sách.';
    }
    if ($guestCount === false) {
        $comboErrors[] = 'Số khách phải từ 1 đến 10.';
    }
    if (mb_strlen($comboFormValues['ghi_chu']) > 1000) {
        $comboErrors[] = 'Ghi chú không được vượt quá 1.000 ký tự.';
    }

    // Xe phải đang hoạt động và đúng loại đã chọn.
    $isBed = $comboFormValues['loai_xe'] === 'giuong';
    $vehicleName = '';
    foreach ($isBed ? $availableTourBedVehicles : $availableTourSeatVehicles as $vehicle) {
        if ((string) $vehicle['ma_xe'] === $read('xe_ghep')) {
            $vehicleName = $vehicle['bien_so'] . ' · ' . $vehicle['ten_xe'];
            break;
        }
    }
    if ($vehicleName === '') {
        $comboErrors[] = 'Vui lòng chọn xe cụ thể đúng với loại xe.';
    }

    if (!$comboErrors) {
        try {
            $content = "Tour: {$selectedTour['title']}\n"
                . 'Ngày khởi hành: ' . date('d/m/Y', strtotime($comboFormValues['ngay_khoi_hanh'])) . "\n"
                . "Số khách: {$guestCount}\n"
                . 'Loại xe: ' . ($isBed ? 'Giường nằm' : 'Ghế ngồi') . "\n"
                . "Xe khách chọn: {$vehicleName}\n"
                . 'Liên kết công ty du lịch: ' . (!empty($_POST['lien_ket_cong_ty_du_lich']) ? 'Có' : 'Không') . "\n"
                . ($selectedTour['gia_tham_khao_moi_khach'] !== null
                    ? 'Tổng tham khảo: ' . number_format($selectedTour['gia_tham_khao_moi_khach'] * $guestCount, 0, ',', '.') . "đ\n"
                    : '')
                . 'Ghi chú: ' . ($comboFormValues['ghi_chu'] !== '' ? $comboFormValues['ghi_chu'] : 'Không có');
            $saved = (new LienHeModel($conn))->guiLienHe(
                customer_verified_session_user_id($conn),
                $comboFormValues['ho_ten'],
                $email,
                $phone,
                'Yêu cầu tư vấn tour',
                $content
            );
            if ($saved) {
                $_SESSION['tour_request_sent'] = true;
                header('Location: TourCombo.php?tour=' . rawurlencode($selectedTour['slug']) . '#request-form', true, 303);
                exit;
            }
            $comboErrors[] = 'Chưa thể lưu yêu cầu lúc này. Vui lòng thử lại sau.';
        } catch (Throwable $saveError) {
            error_log('Lỗi lưu yêu cầu tour: ' . $saveError->getMessage());
            $comboErrors[] = 'Chưa thể lưu yêu cầu lúc này. Vui lòng thử lại sau.';
        }
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !$isTourRequest) {
    $requestedComboSlug = is_string($_POST['combo_slug'] ?? null) ? trim($_POST['combo_slug']) : '';
    $comboFormValues = [
        'ho_ten' => is_string($_POST['ho_ten'] ?? null) ? trim($_POST['ho_ten']) : '',
        'so_dien_thoai' => is_string($_POST['so_dien_thoai'] ?? null) ? trim($_POST['so_dien_thoai']) : '',
        'email' => is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '',
        'ngay_khoi_hanh' => is_string($_POST['ngay_khoi_hanh'] ?? null) ? trim($_POST['ngay_khoi_hanh']) : '',
        'so_khach' => is_string($_POST['so_khach'] ?? null) ? trim($_POST['so_khach']) : '2',
        'loai_xe' => is_string($_POST['loai_xe'] ?? null) ? trim($_POST['loai_xe']) : $defaultTourVehicleType,
        'ghi_chu' => is_string($_POST['ghi_chu'] ?? null) ? trim($_POST['ghi_chu']) : '',
    ];

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $comboErrors[] = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và gửi lại yêu cầu.';
    }

    $selectedCombo = null;
    foreach ($tourCombos as $candidate) {
        if ($candidate['slug'] === $requestedComboSlug || $candidate['tour_slug'] === $requestedComboSlug) {
            $selectedCombo = $candidate;
            break;
        }
    }
    if (!$selectedCombo && $requestedComboSlug !== '') {
        $selectedCombo = $tourComboModel->timComboTheoSlugHoacTour($requestedComboSlug);
        if ($selectedCombo) {
            array_unshift($tourCombos, $selectedCombo);
        }
    }
    if (!$selectedCombo) {
        $comboErrors[] = 'Gói du lịch đã chọn không còn khả dụng. Vui lòng tải lại trang và chọn lại.';
    }

    $fullName = $comboFormValues['ho_ten'];
    $phone = preg_replace('/[\s.\-]/', '', $comboFormValues['so_dien_thoai']);
    $email = $comboFormValues['email'];
    $travelDate = $comboFormValues['ngay_khoi_hanh'];
    $normalizedTravelDate = $travelDate;
    if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $travelDate, $dateParts) === 1) {
        $normalizedTravelDate = $dateParts[3] . '-' . $dateParts[2] . '-' . $dateParts[1];
    }
    $guestCount = filter_var($comboFormValues['so_khach'], FILTER_VALIDATE_INT);
    $vehicleType = $comboFormValues['loai_xe'];
    $selectedVehicleId = filter_var($_POST['xe_ghep'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $linkTourCompany = !empty($_POST['lien_ket_cong_ty_du_lich']);
    if ($selectedVehicleId === false) {
        $selectedVehicleId = null;
    }
    $note = $comboFormValues['ghi_chu'];

    if ($fullName === '' || mb_strlen($fullName) < 2 || mb_strlen($fullName) > 120) {
        $comboErrors[] = 'Vui lòng nhập họ tên từ 2 đến 120 ký tự.';
    }
    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phone)) {
        $comboErrors[] = 'Số điện thoại chưa đúng. Ví dụ: 0912345678.';
    }
    if ($email !== '' && (mb_strlen($email) > 150 || !filter_var($email, FILTER_VALIDATE_EMAIL))) {
        $comboErrors[] = 'Email chưa đúng định dạng.';
    }
    $travelDateIsValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $normalizedTravelDate) === 1
        && checkdate((int) substr($normalizedTravelDate, 5, 2), (int) substr($normalizedTravelDate, 8, 2), (int) substr($normalizedTravelDate, 0, 4));
    if (!$travelDateIsValid || !in_array($normalizedTravelDate, $allowedTourDepartureDates, true)) {
        $comboErrors[] = 'Chuyến du lịch chỉ khởi hành vào các ngày 24, 25, 26, 27, 28/12/2026.';
    }
    if ($guestCount === false || $guestCount < 1 || $guestCount > 10) {
        $comboErrors[] = 'Số khách phải từ 1 đến 10.';
        $guestCount = 0;
    }
    if (!in_array($vehicleType, ['ghe', 'giuong'], true)) {
        $comboErrors[] = 'Vui lòng chọn loại xe hợp lệ.';
    }
    if ($selectedVehicleId !== null) {
        $vehicleExists = false;
        $compatibleVehicleGroups = $vehicleType === 'giuong'
            ? array_merge($availableTourVehicles['giuong'], $availableTourVehicles['phong'])
            : array_merge($availableTourVehicles['ghe'], $availableTourVehicles['limousine']);
        foreach ($compatibleVehicleGroups as $vehicle) {
            if ((int)$vehicle['ma_xe'] === (int)$selectedVehicleId) {
                $vehicleExists = true;
                break;
            }
        }
        if (!$vehicleExists) {
            $comboErrors[] = 'Xe đã chọn không phù hợp với loại xe của gói.';
        }
    } else {
        $comboErrors[] = 'Vui lòng chọn xe cụ thể cho gói du lịch.';
    }
    if (mb_strlen($note) > 1000) {
        $comboErrors[] = 'Ghi chú không được vượt quá 1.000 ký tự.';
    }

    $estimatedTotal = 0.0;
    if ($selectedCombo && $guestCount > 0) {
        $outboundFare = $vehicleType === 'giuong'
            ? $selectedCombo['gia_giuong_di']
            : $selectedCombo['gia_ve_di'];
        $returnFare = $vehicleType === 'giuong'
            ? $selectedCombo['gia_giuong_ve']
            : $selectedCombo['gia_ve_ve'];
        if ($outboundFare === null || $returnFare === null) {
            $comboErrors[] = 'Loại xe này chưa có giá đủ cho cả hai chiều. Vui lòng chọn ghế ngồi.';
        } elseif ($selectedCombo['gia_tu'] === null) {
            $comboErrors[] = 'Khách sạn chưa có giá tham khảo để tính combo. Vui lòng liên hệ nhân viên.';
        } else {
            $roomCount = (int) ceil($guestCount / 2);
            $estimatedTotal = round(
                (($outboundFare + $returnFare + $selectedCombo['phu_thu_moi_khach']) * $guestCount)
                + ($selectedCombo['gia_tu'] * $selectedCombo['so_dem'] * $roomCount),
                2
            );
        }
    }

    if (!$comboErrors && $selectedCombo) {
        $transactionStarted = false;
        try {
            $conn->begin_transaction();
            $transactionStarted = true;
            $note = trim($note . ($note !== '' ? ' | ' : '') . 'Loại xe khách chọn: ' . ($vehicleType === 'giuong' ? 'Giường nằm' : 'Ghế ngồi'));
            if ($selectedVehicleId !== null) {
                $note .= ' | Xe khách chọn: #' . (int)$selectedVehicleId;
            }
            if ($linkTourCompany) {
                $note .= ' | Liên kết công ty du lịch: Có';
            }
            $verifiedCustomerId = customer_verified_session_user_id($conn);
            $requestId = $tourComboModel->taoYeuCau(
                (int) $selectedCombo['ma_tour_combo'],
                $verifiedCustomerId,
                $fullName,
                $phone,
                $email !== '' ? $email : null,
                $normalizedTravelDate,
                (int) $guestCount,
                (int) $selectedCombo['so_dem'],
                $estimatedTotal,
                $note
            );
            $conn->commit();
            $transactionStarted = false;

            $_SESSION['tour_combo_flash'] = [
                'request_id' => $requestId,
                'estimate' => $estimatedTotal,
            ];
            header('Location: TourCombo.php?tour=' . rawurlencode($requestedComboSlug) . '#request-form', true, 303);
            exit;
        } catch (Throwable $saveError) {
            if ($transactionStarted) {
                $conn->rollback();
            }
            error_log('Lỗi lưu yêu cầu tour combo: ' . $saveError->getMessage());
            $comboErrors[] = 'Chưa thể lưu yêu cầu lúc này. Vui lòng thử lại sau.';
        }
    }
}

$selectedCombo = null;
foreach ($tourCombos as $candidate) {
    if ($candidate['slug'] === $requestedComboSlug || $candidate['tour_slug'] === $requestedComboSlug) {
        $selectedCombo = $candidate;
        break;
    }
}
