<?php
/*
 * Xu ly va kiem tra yeu cau dat ve cua khach hang.
 * Tao ban ghi dat ve trong co so du lieu va luu thong tin vua dat vao phien.
 */
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/booking.php';

function booking_validate_discount_code(mysqli $conn, string $code, float $ticketSubtotal, bool $lock = false): array
{
    if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{2,29}$/D', $code)) {
        throw new DomainException('Mã giảm giá không đúng định dạng.');
    }

    $sql = 'SELECT ma_khuyen_mai_id, ma_code, ten_khuyen_mai, loai_giam, gia_tri,
                   giam_toi_da, don_hang_toi_thieu, ngay_bat_dau, ngay_ket_thuc,
                   so_luong, so_luot_da_dung, trang_thai
            FROM khuyen_mai WHERE ma_code = ?' . ($lock ? ' FOR UPDATE' : '');
    $stmt = $conn->prepare($sql);
    $stmt->bind_param('s', $code);
    $stmt->execute();
    $promotion = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$promotion
        || $promotion['trang_thai'] !== 'hoat_dong'
        || $promotion['loai_giam'] !== 'phan_tram'
        || (float)$promotion['gia_tri'] <= 0
        || (float)$promotion['gia_tri'] > 100
        || strtotime($promotion['ngay_bat_dau']) > time()
        || strtotime($promotion['ngay_ket_thuc']) < time()) {
        throw new DomainException('Mã giảm giá không tồn tại, đã hết hạn hoặc đang tạm ngưng.');
    }
    if ($ticketSubtotal < (float)$promotion['don_hang_toi_thieu']) {
        throw new DomainException('Đơn vé chưa đạt giá trị tối thiểu để dùng mã này.');
    }
    if ($promotion['so_luong'] !== null
        && (int)$promotion['so_luot_da_dung'] >= (int)$promotion['so_luong']) {
        throw new DomainException('Mã giảm giá đã hết lượt sử dụng.');
    }

    $discount = round($ticketSubtotal * (float)$promotion['gia_tri'] / 100);
    if ($promotion['giam_toi_da'] !== null) {
        $discount = min($discount, (float)$promotion['giam_toi_da']);
    }
    $discount = min(max(0, $discount), $ticketSubtotal);

    return [
        'id' => (int)$promotion['ma_khuyen_mai_id'],
        'code' => (string)$promotion['ma_code'],
        'name' => (string)$promotion['ten_khuyen_mai'],
        'discount' => $discount,
    ];
}

$isPostRequest = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');
$isTripUpdate = $isPostRequest && (($_POST['booking_action'] ?? '') === 'refresh');
$isSeatChange = $isPostRequest && isset($_POST['toggle_seat']);
$isCouponPreview = $isPostRequest && (($_POST['booking_action'] ?? '') === 'preview_coupon');
$isBookingSubmission = $isPostRequest && !$isTripUpdate && !$isSeatChange && !$isCouponPreview;

if ($isPostRequest) {
    customer_require_account('DatVe.php');
}

$requestData = $isPostRequest ? $_POST : $_GET;

$errors = [];
$bookingResult = null;
$bookingUiNotice = '';
$couponCode = strtoupper(trim(is_string($_POST['ma_giam_gia'] ?? null) ? $_POST['ma_giam_gia'] : ''));
$couponErrorMessage = '';
$appliedPromotion = null;
$couponDiscount = 0.0;
$couponPreviewed = !empty($_POST['coupon_previewed']);
$csrfIsValid = !$isPostRequest || csrf_verify($_POST['csrf_token'] ?? null);
if (!$csrfIsValid) {
    $errors[] = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
}
$flashBookingResult = $_SESSION['booking_result'] ?? null;
unset($_SESSION['booking_result']);
if (!$isPostRequest && is_array($flashBookingResult)
    && (int)($flashBookingResult['user_id'] ?? 0) === (int)($_SESSION['account']['id'] ?? 0)) {
    $bookingResult = $flashBookingResult;
}

$requestedRouteSlug = is_string($requestData['tuyen'] ?? null) ? $requestData['tuyen'] : '';
$requestedRouteInfo = $routeModel->findRoute($requestedRouteSlug, $routes);
if (!$requestedRouteInfo && $isPostRequest) {
    $errors[] = 'Tuyến đường không hợp lệ. Vui lòng chọn lại tuyến.';
}
$currentRouteInfo = $requestedRouteInfo
    ?? $routeModel->findRoute('tp-hcm', $routes)
    ?? ($routes[0] ?? null);
if ($currentRouteInfo === null) {
    $currentRouteInfo = [
        'slug' => '',
        'ten' => 'chưa có tuyến khả dụng',
        'giuong' => null,
        'return_route' => [],
    ];
    $errors[] = 'Hiện chưa có tuyến xe hoạt động để đặt vé. Vui lòng liên hệ nhà xe.';
}
$directionInput = is_string($requestData['chieu'] ?? null) ? $requestData['chieu'] : 'di';
$travelDirection = 'di';
if ($directionInput === 've') {
    if (!empty($currentRouteInfo['return_route']['slug'])) {
        $travelDirection = 've';
    } elseif ($isPostRequest) {
        $errors[] = 'Tuyến này chưa có lịch chạy chiều về. Vui lòng chọn chiều đi hoặc liên hệ nhà xe.';
    }
} elseif ($directionInput !== 'di') {
    if ($isPostRequest) {
        $errors[] = 'Chiều xe không hợp lệ. Vui lòng chọn chiều đi hoặc chiều về.';
    }
}
$bookingRouteSlug = $travelDirection === 've'
    ? (string) $currentRouteInfo['return_route']['slug']
    : (string) $currentRouteInfo['slug'];

$dateInput = is_string($requestData['ngay'] ?? null) ? trim($requestData['ngay']) : '';
$normalizedDateInput = $dateInput;
if (preg_match('/^(\d{2})\/(\d{2})\/(\d{4})$/', $dateInput, $dateParts) === 1) {
    $normalizedDateInput = $dateParts[3] . '-' . $dateParts[2] . '-' . $dateParts[1];
}
$dateIsValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $normalizedDateInput) === 1
    && checkdate(
        (int)substr($normalizedDateInput, 5, 2),
        (int)substr($normalizedDateInput, 8, 2),
        (int)substr($normalizedDateInput, 0, 4)
    );
$travelDate = $dateIsValid
    ? $normalizedDateInput
    : date('Y-m-d');
$scheduleStartDate = date('Y-m-d');
$scheduleEndDate = date('Y-m-d', strtotime('+15 days'));
if ($isPostRequest && $dateInput === '') {
    $errors[] = 'Vui lòng chọn ngày khởi hành.';
}
if ($dateInput !== '' && !$dateIsValid) {
    $errors[] = 'Ngày khởi hành không hợp lệ. Vui lòng chọn lại ngày.';
}
if ($dateIsValid && $travelDate < $scheduleStartDate) {
    $errors[] = 'Ngày khởi hành đã qua. Vui lòng chọn từ hôm nay (' . date('d/m/Y') . ') trở đi.';
    $travelDate = $scheduleStartDate;
}
if ($dateIsValid && $travelDate > $scheduleEndDate) {
    $errors[] = 'Lịch đặt vé chỉ mở trong 15 ngày tới.';
    $travelDate = $scheduleEndDate;
}

$requestedType = is_string($requestData['loai'] ?? null) ? $requestData['loai'] : '';
$requestedTypeIsValid = in_array($requestedType, ['ghe', 'giuong'], true);
if ($isPostRequest && !$requestedTypeIsValid) {
    $errors[] = 'Loại phương tiện không hợp lệ. Vui lòng chọn lại.';
}
$selectedType = in_array($requestedType, ['ghe', 'giuong'], true)
    ? $requestedType
    : (!empty($currentRouteInfo['giuong']) ? 'giuong' : 'ghe');
$requestedSeatCountRaw = filter_var($requestData['sl'] ?? 1, FILTER_VALIDATE_INT);
$requestedSeatCountIsValid = $requestedSeatCountRaw !== false
    && $requestedSeatCountRaw >= 1
    && $requestedSeatCountRaw <= 10;
$requestedSeatCount = $requestedSeatCountIsValid ? $requestedSeatCountRaw : 1;
if ($isPostRequest && !$requestedSeatCountIsValid) {
    $errors[] = 'Số chỗ đặt phải nằm trong khoảng từ 1 đến 10.';
}
$requestedTimeInput = is_string($requestData['gio'] ?? null) ? substr($requestData['gio'], 0, 5) : '';
$requestedTripIdValue = filter_var($requestData['trip_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$requestedTripIdIsValid = $requestedTripIdValue !== false;
$requestedTripId = $requestedTripIdValue === false ? null : (int)$requestedTripIdValue;

$availableTrips = [];
$tripsForSelectedType = [];
$selectedTrip = null;
$requestedDepartureTime = '';
$seatsPosted = '';
$seatInformation = [
    'ma_chuyen' => null,
    'trang_thai' => 'chua_len_lich',
    'suc_chua' => 0,
    'so_ghe_da_dat' => 0,
    'so_ghe_con_trong' => 0,
    'ghe_da_dat' => [],
];

$hotelPartners = [];
$hotelServiceId = null;
if (isset($conn) && $conn instanceof mysqli) {
    try {
        require_once __DIR__ . '/../models/KhachSanLienKetModel.php';
        $hotelPartners = (new KhachSanLienKetModel($conn))->layDanhSachHoatDong();
        $hotelServiceRow = $conn->query(
            "SELECT ma_dich_vu FROM dich_vu
             WHERE loai_dich_vu = 'khach_san' AND trang_thai = 'hoat_dong'
             ORDER BY ma_dich_vu LIMIT 1"
        )->fetch_assoc();
        $hotelServiceId = $hotelServiceRow ? (int)$hotelServiceRow['ma_dich_vu'] : null;
    } catch (Throwable $hotelErrors) {
        error_log('Lỗi tải danh sách khách sạn đối tác: ' . $hotelErrors->getMessage());
    }
}

if (isset($conn) && $conn instanceof mysqli) {
    try {
        require_once __DIR__ . '/../models/DatVeModel.php';
        $bookingModelSeatList = new DatVeModel($conn);
        $availableTrips = $bookingModelSeatList->layDanhSachChuyenMoBan($bookingRouteSlug, $travelDate);
        if (!$availableTrips && !$isPostRequest && $dateInput === '' && $travelDate === date('Y-m-d')) {
            $travelDate = date('Y-m-d', strtotime('+1 day'));
            $availableTrips = $bookingModelSeatList->layDanhSachChuyenMoBan($bookingRouteSlug, $travelDate);
        }

        $autoSwitchedType = false;
        if (!in_array($requestedType, ['ghe', 'giuong'], true) && $availableTrips) {
            $selectedType = $availableTrips[0]['loai'];
        }
        $tripsForSelectedType = array_values(array_filter(
            $availableTrips,
            static fn(array $trip): bool => $trip['loai'] === $selectedType
        ));
        if (!$tripsForSelectedType && $availableTrips && ($isTripUpdate || !$isPostRequest)) {
            $selectedType = $availableTrips[0]['loai'];
            $tripsForSelectedType = array_values(array_filter(
                $availableTrips,
                static fn(array $trip): bool => $trip['loai'] === $selectedType
            ));
            $autoSwitchedType = true;
        }

        if ($requestedTripId !== null) {
            foreach ($tripsForSelectedType as $trip) {
                if ($trip['ma_chuyen'] === $requestedTripId) {
                    $selectedTrip = $trip;
                    break;
                }
            }
        } elseif ($requestedTimeInput !== '') {
            foreach ($tripsForSelectedType as $trip) {
                if ($trip['gio'] === $requestedTimeInput) {
                    $selectedTrip = $trip;
                    break;
                }
            }
        } elseif ($tripsForSelectedType) {
            $selectedTrip = $tripsForSelectedType[0];
        }

        if (!$selectedTrip && $isTripUpdate && $tripsForSelectedType) {
            $selectedTrip = $tripsForSelectedType[0];
        }

        if ($selectedTrip) {
            $requestedTripId = $selectedTrip['ma_chuyen'];
            $requestedDepartureTime = $selectedTrip['gio'];
            $seatInformation = $bookingModelSeatList->layThongTinChoNgoi(
                $bookingRouteSlug,
                $travelDate,
                $requestedDepartureTime,
                $selectedType,
                $requestedTripId
            );
        }
    } catch (Throwable $seatErrors) {
        error_log('Lỗi khi tải thông tin chỗ ngồi: ' . $seatErrors->getMessage());
        $errors[] = 'Không thể tải lịch chuyến và tình trạng chỗ. Vui lòng thử lại sau.';
    }
} else {
    $errors[] = 'Không thể kết nối cơ sở dữ liệu để tải lịch chuyến.';
}
$capacity = (int)$seatInformation['suc_chua'];
$bookedSeats = $seatInformation['ghe_da_dat'];
$seatDecks = booking_seat_decks($selectedType, $capacity);
$validSeatCode = booking_valid_seat_codes($seatDecks);

$submittedSeats = $_POST['ghe'] ?? '';
$selectedSeats = is_string($submittedSeats)
    ? array_values(array_unique(array_filter(array_map('trim', explode(',', $submittedSeats)))))
    : [];
$seatsPosted = implode(',', $selectedSeats);
$bookingContext = implode('|', [
    $currentRouteInfo['slug'],
    $travelDate,
    (string)($requestedTripId ?? ''),
    $requestedDepartureTime,
    $selectedType,
    $travelDirection,
]);
$contextChanged = $isPostRequest
    && (!isset($_POST['booking_context'])
        || !is_string($_POST['booking_context'])
        || $_POST['booking_context'] !== $bookingContext);

if ($contextChanged) {
    $selectedSeats = [];
    $seatsPosted = '';
    if (!$isTripUpdate) {
        $errors[] = 'Thông tin chuyến đã thay đổi. Vui lòng cập nhật sơ đồ ghế trước khi tiếp tục.';
    }
} elseif ($isSeatChange) {
    $replacementSeatCode = is_string($_POST['toggle_seat']) ? $_POST['toggle_seat'] : '';
    if (!in_array($replacementSeatCode, $validSeatCode, true)
        || in_array($replacementSeatCode, $bookedSeats, true)
        || !in_array($seatInformation['trang_thai'], ['mo_ban', 'het_cho'], true)) {
        $errors[] = 'Không thể chọn chỗ này. Vui lòng tải lại tình trạng ghế.';
    } elseif (in_array($replacementSeatCode, $selectedSeats, true)) {
        $selectedSeats = array_values(array_diff($selectedSeats, [$replacementSeatCode]));
    } elseif (count($selectedSeats) >= 10) {
        $errors[] = 'Mỗi lần đặt tối đa 10 chỗ.';
    } elseif (count($selectedSeats) >= $requestedSeatCount) {
        $errors[] = 'Bạn đã chọn đủ ' . $requestedSeatCount . ' chỗ cho ' . $requestedSeatCount . ' vé. Hãy bỏ chỗ hiện tại nếu muốn đổi ghế.';
    } elseif (count($selectedSeats) >= (int)$seatInformation['so_ghe_con_trong']) {
        $errors[] = 'Bạn đã chọn đủ số chỗ còn trống trên chuyến này.';
    } else {
        $selectedSeats[] = $replacementSeatCode;
    }
    $seatsPosted = implode(',', $selectedSeats);
    $bookingUiNotice = in_array($replacementSeatCode, $selectedSeats, true)
        ? 'Đã cập nhật: chỗ ' . $replacementSeatCode . ' đang được chọn.'
        : 'Đã cập nhật: chỗ ' . $replacementSeatCode . ' đã bỏ chọn.';
}
if ($isTripUpdate && !$errors) {
    if ($selectedTrip && !empty($autoSwitchedType)) {
        $bookingUiNotice = 'Tuyến này hiện mở bán xe ' . ($selectedType === 'ghe' ? 'ghế ngồi' : 'giường nằm') . '; đã tự động chuyển sang loại xe có lịch chạy.';
    } else {
        $bookingUiNotice = $selectedTrip
            ? 'Đã cập nhật chuyến và sơ đồ ghế theo lựa chọn mới.'
            : 'Đã cập nhật bộ lọc. Hiện chưa có chuyến phù hợp.';
    }
}

$previewSubtotal = round((float)($selectedTrip['gia_ve'] ?? 0) * count($selectedSeats), 2);
$shouldValidateCoupon = $isCouponPreview || $isBookingSubmission || $couponPreviewed;
if ($isCouponPreview && $couponCode === '') {
    $couponErrorMessage = 'Nhập mã giảm giá trước khi kiểm tra.';
} elseif ($shouldValidateCoupon && $couponCode !== '') {
    if (!$csrfIsValid) {
        $couponErrorMessage = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang.';
    } elseif ($previewSubtotal <= 0) {
        $couponErrorMessage = 'Chọn chuyến và ghế trước khi áp dụng mã giảm giá.';
    } else {
        try {
            $appliedPromotion = booking_validate_discount_code($conn, $couponCode, $previewSubtotal);
            $couponDiscount = $appliedPromotion['discount'];
        } catch (DomainException $couponError) {
            $couponErrorMessage = $couponError->getMessage();
            if ($isBookingSubmission) {
                $errors[] = $couponErrorMessage;
            }
        } catch (mysqli_sql_exception $couponError) {
            error_log('Coupon validation failed: ' . $couponError->getMessage());
            $couponErrorMessage = 'Chưa thể kiểm tra mã giảm giá. Hãy báo quản trị viên kiểm tra migration 033 rồi thử lại.';
            if ($isBookingSubmission) {
                $errors[] = $couponErrorMessage;
            }
        }
    }
}

// Xử lý yêu cầu đặt vé:
// - kiểm tra thông tin khách hàng
// - validate số ghế và thanh toán
// - lưu thông tin đặt vé vào cơ sở dữ liệu
if ($isBookingSubmission) {
    $personFullName = is_string($_POST['ten'] ?? null) ? trim($_POST['ten']) : '';
    $phoneInput = is_string($_POST['sdt'] ?? null) ? $_POST['sdt'] : '';
    $phoneNumber = preg_replace('/[\s.\-]/', '', $phoneInput);
    $contactEmail = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $customerNote = is_string($_POST['ghi_chu'] ?? null) ? trim($_POST['ghi_chu']) : '';
    $paymentMethod = is_string($_POST['thanh_toan'] ?? null) ? $_POST['thanh_toan'] : '';
    $hasShuttleService = !empty($_POST['trung_chuyen']);
    $pickupAddress = is_string($_POST['dia_chi_don'] ?? null) ? trim($_POST['dia_chi_don']) : '';
    $hasHotelRequest = !empty($_POST['yeu_cau_khach_san']);
    $hotelPartnerId = filter_var($_POST['khach_san_lien_ket'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $hotelCheckin = is_string($_POST['ngay_nhan_phong'] ?? null) ? trim($_POST['ngay_nhan_phong']) : '';
    $hotelGuestCount = filter_var($_POST['so_khach_khach_san'] ?? null, FILTER_VALIDATE_INT);

    if (!$requestedTripIdIsValid) $errors[] = 'Vui lòng chọn một chuyến đã được lên lịch.';
    if (!$selectedTrip) {
        $errors[] = 'Vui lòng chọn một chuyến đang mở bán trước khi đặt vé.';
    } elseif ($capacity < 1) {
        $errors[] = 'Chuyến xe không còn chỗ trống.';
    }
    foreach ($selectedSeats as $seatCodeValue) {
        if (!in_array($seatCodeValue, $validSeatCode, true)) {
            $errors[] = 'Mã chỗ ngồi không hợp lệ.';
            break;
        }
    }
    if (array_intersect($selectedSeats, $bookedSeats)) {
        $errors[] = 'Một hoặc nhiều ghế vừa được khách khác đặt. Vui lòng tải lại sơ đồ ghế.';
    }
    if (count($selectedSeats) + count($bookedSeats) > $capacity) {
        $errors[] = 'Chuyến xe không còn đủ chỗ. Vui lòng tải lại sơ đồ ghế.';
    }
    if ($selectedTrip && $seatInformation['trang_thai'] !== 'mo_ban') {
        $errors[] = 'Chuyến xe không còn mở bán.';
    }

    if ($personFullName === '' || mb_strlen($personFullName) < 2) $errors[] = 'Vui lòng nhập họ và tên.';
    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber)) $errors[] = 'Số điện thoại chưa đúng. Ví dụ: 0912345678.';
    if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email chưa đúng định dạng.';
    if ($selectedTrip && count($selectedSeats) < 1) $errors[] = 'Vui lòng chọn chỗ trên sơ đồ xe.';
    elseif (count($selectedSeats) !== $requestedSeatCount) $errors[] = 'Vui lòng chọn đủ ' . $requestedSeatCount . ' chỗ theo số hành khách.';
    if (count($selectedSeats) > 10) $errors[] = 'Mỗi lần đặt tối đa 10 chỗ.';
    if (!isset($payments[$paymentMethod])) $errors[] = 'Vui lòng chọn hình thức thanh toán.';
    if ($hasShuttleService && $pickupAddress === '') $errors[] = 'Bạn đã chọn xe trung chuyển, vui lòng nhập địa chỉ đón.';
    if ($hasHotelRequest) {
        if (!$hotelPartners) {
            $errors[] = 'Hiện chưa có khách sạn đối tác đang nhận yêu cầu.';
        } elseif ($hotelPartnerId === false) {
            $errors[] = 'Vui lòng chọn khách sạn đối tác.';
        } else {
            $hotelIsAvailable = false;
            foreach ($hotelPartners as $hotel) {
                if ((int)$hotel['ma_khach_san_lien_ket'] === (int)$hotelPartnerId) {
                    $hotelIsAvailable = true;
                    break;
                }
            }
            if (!$hotelIsAvailable) $errors[] = 'Khách sạn đã chọn không còn khả dụng.';
        }
        $hotelCheckinIsValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $hotelCheckin) === 1
            && checkdate((int)substr($hotelCheckin, 5, 2), (int)substr($hotelCheckin, 8, 2), (int)substr($hotelCheckin, 0, 4));
        if (!$hotelCheckinIsValid || $hotelCheckin < date('Y-m-d')) {
            $errors[] = 'Ngày nhận phòng không hợp lệ.';
        }
        if ($hotelGuestCount === false || $hotelGuestCount < 1 || $hotelGuestCount > 20) {
            $errors[] = 'Số khách đặt phòng phải từ 1 đến 20.';
        }
        if ($hotelServiceId === null) {
            $errors[] = 'Dịch vụ tư vấn khách sạn chưa được kích hoạt.';
        }
    }

    if (!$errors) {
        require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/booking.php';
        if (!isset($conn) || !($conn instanceof mysqli)) {
            $errors[] = 'Hệ thống chưa thể ghi nhận yêu cầu đặt vé. Vui lòng thử lại sau hoặc liên hệ nhà xe.';
        } else {
            $bookingCode = 'TN' . strtoupper(substr(md5(uniqid('', true)), 0, 6));
            $userId = isset($_SESSION['account']['id']) ? (int)$_SESSION['account']['id'] : null;
            $noteText = $customerNote;
            if ($hasShuttleService && $pickupAddress !== '') {
                $noteText .= ($noteText !== '' ? ' | ' : '') . 'Địa chỉ đón: ' . $pickupAddress;
            }

            try {
                require_once __DIR__ . '/../models/DatVeModel.php';
                require_once __DIR__ . '/../models/ThanhToanModel.php';
                $bookingModel = new DatVeModel($conn);
                $paymentModel = new ThanhToanModel($conn);

                $conn->begin_transaction();
                $bookableTrip = $bookingModel->timChuyenDatVe(
                    (int)$selectedTrip['ma_chuyen'],
                    $bookingRouteSlug,
                    $travelDate,
                    $requestedDepartureTime,
                    $selectedType
                );
                if (!$bookableTrip) {
                    throw new DomainException('Chuyến xe đã qua giờ khởi hành hoặc không còn mở bán. Vui lòng chọn chuyến khác.');
                }
                $tripCode = (int)$bookableTrip['ma_chuyen'];
                $ticketPrice = (float)$bookableTrip['gia_ve'];
                $bookingModel->kiemTraChoNgoiTrong($tripCode, $selectedSeats);
                $totalAmount = $ticketPrice * count($selectedSeats);
                $promotionId = null;
                $couponDiscount = 0.0;
                $appliedPromotion = null;
                if ($couponCode !== '') {
                    $appliedPromotion = booking_validate_discount_code($conn, $couponCode, $totalAmount, true);
                    $promotionId = $appliedPromotion['id'];
                    $couponDiscount = $appliedPromotion['discount'];
                }
                $payableAmount = max(0, $totalAmount - $couponDiscount);
                $bookingRecordId = $bookingModel->taoDonDatVe(
                    $bookingCode,
                    $userId,
                    $personFullName,
                    $phoneNumber,
                    $contactEmail,
                    $totalAmount,
                    $noteText,
                    $promotionId,
                    $couponDiscount
                );
                if ($promotionId !== null) {
                    $usageStmt = $conn->prepare(
                        'UPDATE khuyen_mai
                         SET so_luot_da_dung = so_luot_da_dung + 1
                         WHERE ma_khuyen_mai_id = ?
                           AND (so_luong IS NULL OR so_luot_da_dung < so_luong)'
                    );
                    $usageStmt->bind_param('i', $promotionId);
                    $usageStmt->execute();
                    $usageUpdated = $usageStmt->affected_rows;
                    $usageStmt->close();
                    if ($usageUpdated !== 1) {
                        throw new DomainException('Mã giảm giá vừa hết lượt sử dụng. Vui lòng chọn mã khác.');
                    }
                }
                foreach ($selectedSeats as $seatCodeValue) {
                    $seatId = $bookingModel->layHoacTaoMaGhe($tripCode, $seatCodeValue);
                    $bookingModel->taoChiTietVe($bookingRecordId, $tripCode, $seatId, $ticketPrice);
                }
                $bookingModel->capNhatTrangThaiChoNgoi($tripCode);

                $transactionCode = 'TN-' . $bookingCode . '-' . date('YmdHis');
                $paymentNote = 'Đặt vé ' . $bookingCode . ' · ' . ($payments[$paymentMethod]['ten'] ?? 'Thanh toán tại quầy') . ' · ' . count($selectedSeats) . ' ghế';
                $storedPaymentMethod = $paymentModel->phuongThucLuu($paymentMethod);
                $paymentModel->taoThanhToan($bookingRecordId, $transactionCode, $storedPaymentMethod, $payableAmount, $paymentNote);

                $hotelBookingResult = null;
                if ($hasHotelRequest && $hotelPartnerId !== false && $hotelServiceId !== null) {
                    require_once __DIR__ . '/../models/DichVuModel.php';
                    $selectedHotel = null;
                    foreach ($hotelPartners as $hotel) {
                        if ((int)$hotel['ma_khach_san_lien_ket'] === (int)$hotelPartnerId) {
                            $selectedHotel = $hotel;
                            break;
                        }
                    }
                    if ($selectedHotel) {
                        $hotelOrderCode = 'DKS-' . strtoupper(substr(md5(uniqid($bookingCode, true)), 0, 8));
                        $hotelNote = 'Yêu cầu tư vấn khách sạn kèm đơn vé ' . $bookingCode
                            . ' · Nhận phòng: ' . date('d/m/Y', strtotime($hotelCheckin))
                            . ' · Số khách: ' . (int)$hotelGuestCount;
                        $serviceModel = new DichVuModel($conn);
                        $hotelServiceOrderId = $serviceModel->taoDonDatDichVu(
                            $hotelOrderCode,
                            $userId,
                            $hotelServiceId,
                            $personFullName,
                            $phoneNumber,
                            $hotelCheckin . ' 00:00:00',
                            (int)$hotelGuestCount,
                            0.0,
                            (string)$selectedHotel['dia_chi'],
                            '',
                            $hotelNote,
                            (int)$hotelPartnerId
                        );
                        $hotelBookingResult = [
                            'ma_don' => $hotelOrderCode,
                            'ten_khach_san' => (string)$selectedHotel['ten_khach_san'],
                            'ngay_nhan' => $hotelCheckin,
                            'so_khach' => (int)$hotelGuestCount,
                        ];
                    }
                }
                $conn->commit();

                $bookingResult = [
                    'ma' => $bookingCode,
                    'user_id' => $userId,
                    'tuyen' => route_label($currentRouteInfo, $travelDirection),
                    'ngay' => $travelDate,
                    'gio' => $requestedDepartureTime,
                    'loai' => $selectedType === 'ghe' ? 'Ghế ngồi' : 'Giường nằm',
                    'seats' => $selectedSeats,
                    'tong_goc' => $totalAmount,
                    'tien_giam' => $couponDiscount,
                    'ma_giam_gia' => $appliedPromotion['code'] ?? '',
                    'tong' => $payableAmount,
                    'ten' => $personFullName,
                    'sdt' => $phoneNumber,
                    'email' => $contactEmail,
                    'tt' => $payments[$paymentMethod]['ten'],
                    'tc' => $hasShuttleService ? $pickupAddress : '',
                    'ghi_chu' => $customerNote,
                    'payment_status' => 'cho_thanh_toan',
                    'hotel_request' => $hotelBookingResult,
                    'created_at' => date('Y-m-d H:i:s'),
                ];

                if (!isset($_SESSION['my_bookings']) || !is_array($_SESSION['my_bookings'])) {
                    $_SESSION['my_bookings'] = [];
                }
                array_unshift($_SESSION['my_bookings'], $bookingResult);
                $_SESSION['booking_result'] = $bookingResult;
                header(
                    'Location: DatVe.php?tuyen=' . rawurlencode($currentRouteInfo['slug'])
                    . '&chieu=' . rawurlencode($travelDirection),
                    true,
                    303
                );
                exit;
            } catch (Throwable $dataErrors) {
                if (isset($conn) && $conn instanceof mysqli) {
                    $conn->rollback();
                }
                error_log("Lỗi khi lưu đặt vé vào MySQL: " . $dataErrors->getMessage());
                $errors[] = $dataErrors instanceof DomainException
                    ? $dataErrors->getMessage()
                    : 'Chưa thể lưu yêu cầu đặt vé lúc này. Vui lòng thử lại sau hoặc liên hệ nhà xe.';
                if ($dataErrors instanceof DomainException && $couponCode !== '') {
                    $couponErrorMessage = $dataErrors->getMessage();
                }
            }
        }
    }
}

$ticketPrice = (float)($selectedTrip['gia_ve'] ?? 0);
$ticketSubtotal = round($ticketPrice * count($selectedSeats), 2);
$payableAmount = max(0, $ticketSubtotal - $couponDiscount);
$typeName = $selectedType === 'ghe' ? 'Ghế ngồi' : 'Giường nằm';
$displayedRoute = route_label($currentRouteInfo, $travelDirection);
$displayedDate = date('d/m/Y', strtotime($travelDate));
