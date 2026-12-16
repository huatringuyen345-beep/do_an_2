<?php
/*
 * Xu ly va kiem tra yeu cau dat ve cua khach hang.
 * Tao ban ghi dat ve trong co so du lieu va luu thong tin vua dat vao phien.
 */
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../helpers/booking.php';

$isPostRequest = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');
$isTripUpdate = $isPostRequest && (($_POST['booking_action'] ?? '') === 'refresh');
$isSeatChange = $isPostRequest && isset($_POST['toggle_seat']);
$isBookingSubmission = $isPostRequest && !$isTripUpdate && !$isSeatChange;

if ($isPostRequest) {
    customer_require_account('DatVe.php');
}

$requestData = $isPostRequest ? $_POST : $_GET;

$errors = [];
$bookingResult = null;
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
$currentRouteInfo = $requestedRouteInfo ?? $routeModel->findRoute('tp-hcm', $routes);
$directionInput = is_string($requestData['chieu'] ?? null) ? $requestData['chieu'] : 'di';
$travelDirection = 'di';
if ($directionInput !== 'di') {
    $errors[] = 'Hiện chỉ hỗ trợ chuyến khởi hành từ Bạc Liêu. Chiều về chưa được mở bán.';
}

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
$travelDate = $dateIsValid ? $normalizedDateInput : date('Y-m-d');
if ($isPostRequest && $dateInput === '') {
    $errors[] = 'Vui lòng chọn ngày khởi hành.';
}
if ($dateInput !== '' && !$dateIsValid) {
    $errors[] = 'Ngày khởi hành không hợp lệ. Vui lòng chọn lại ngày.';
}
if ($dateIsValid && $travelDate < date('Y-m-d')) {
    $errors[] = 'Ngày khởi hành đã qua. Vui lòng chọn ngày hôm nay hoặc ngày trong tương lai.';
    $travelDate = date('Y-m-d');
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

if (isset($conn) && $conn instanceof mysqli) {
    try {
        require_once __DIR__ . '/../models/DatVeModel.php';
        $bookingModelSeatList = new DatVeModel($conn);
        $availableTrips = $bookingModelSeatList->layDanhSachChuyenMoBan($currentRouteInfo['slug'], $travelDate);
        if (!in_array($requestedType, ['ghe', 'giuong'], true) && $availableTrips) {
            $selectedType = $availableTrips[0]['loai'];
        }
        $tripsForSelectedType = array_values(array_filter(
            $availableTrips,
            static fn(array $trip): bool => $trip['loai'] === $selectedType
        ));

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
                $currentRouteInfo['slug'],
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
    } elseif (count($selectedSeats) >= (int)$seatInformation['so_ghe_con_trong']) {
        $errors[] = 'Bạn đã chọn đủ số chỗ còn trống trên chuyến này.';
    } else {
        $selectedSeats[] = $replacementSeatCode;
    }
    $seatsPosted = implode(',', $selectedSeats);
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
                    $currentRouteInfo['slug'],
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
                $bookingRecordId = $bookingModel->taoDonDatVe($bookingCode, $userId, $personFullName, $phoneNumber, $contactEmail, $totalAmount, $noteText);
                foreach ($selectedSeats as $seatCodeValue) {
                    $seatId = $bookingModel->layHoacTaoMaGhe($tripCode, $seatCodeValue);
                    $bookingModel->taoChiTietVe($bookingRecordId, $tripCode, $seatId, $ticketPrice);
                }
                $bookingModel->capNhatTrangThaiChoNgoi($tripCode);

                $transactionCode = 'TN-' . $bookingCode . '-' . date('YmdHis');
                $paymentNote = 'Đặt vé ' . $bookingCode . ' · ' . ($payments[$paymentMethod]['ten'] ?? 'Thanh toán tại quầy') . ' · ' . count($selectedSeats) . ' ghế';
                $storedPaymentMethod = $paymentModel->phuongThucLuu($paymentMethod);
                $paymentModel->taoThanhToan($bookingRecordId, $transactionCode, $storedPaymentMethod, $totalAmount, $paymentNote);
                $conn->commit();

                $bookingResult = [
                    'ma' => $bookingCode,
                    'user_id' => $userId,
                    'tuyen' => route_label($currentRouteInfo),
                    'ngay' => $travelDate,
                    'gio' => $requestedDepartureTime,
                    'loai' => $selectedType === 'ghe' ? 'Ghế ngồi' : 'Giường nằm',
                    'seats' => $selectedSeats,
                    'tong' => $totalAmount,
                    'ten' => $personFullName,
                    'sdt' => $phoneNumber,
                    'email' => $contactEmail,
                    'tt' => $payments[$paymentMethod]['ten'],
                    'tc' => $hasShuttleService ? $pickupAddress : '',
                    'ghi_chu' => $customerNote,
                    'payment_status' => 'cho_thanh_toan',
                    'created_at' => date('Y-m-d H:i:s'),
                ];

                if (!isset($_SESSION['my_bookings']) || !is_array($_SESSION['my_bookings'])) {
                    $_SESSION['my_bookings'] = [];
                }
                array_unshift($_SESSION['my_bookings'], $bookingResult);
                $_SESSION['booking_result'] = $bookingResult;
                header('Location: DatVe.php', true, 303);
                exit;
            } catch (Throwable $dataErrors) {
                if (isset($conn) && $conn instanceof mysqli) {
                    $conn->rollback();
                }
                error_log("Lỗi khi lưu đặt vé vào MySQL: " . $dataErrors->getMessage());
                $errors[] = $dataErrors instanceof DomainException
                    ? $dataErrors->getMessage()
                    : 'Chưa thể lưu yêu cầu đặt vé lúc này. Vui lòng thử lại sau hoặc liên hệ nhà xe.';
            }
        }
    }
}

$ticketPrice = (float)($selectedTrip['gia_ve'] ?? 0);
$typeName = $selectedType === 'ghe' ? 'Ghế ngồi' : 'Giường nằm';
$displayedRoute = route_label($currentRouteInfo);
$displayedDate = date('d/m/Y', strtotime($travelDate));

$tourName = isset($_GET['tour']) && is_string($_GET['tour']) ? trim($_GET['tour']) : '';
$tourName = substr($tourName, 0, 160);
$tourInfo = null;
if (($tourName !== '' || !empty($_GET['tuyen'])) && isset($conn) && $conn instanceof mysqli) {
    try {
        require_once __DIR__ . '/../models/TourDuLichModel.php';
        $activeTourModel = (isset($tourModel) && $tourModel instanceof TourDuLichModel)
            ? $tourModel
            : new TourDuLichModel($conn);
        $tourInfo = $activeTourModel->timTheoSlugHoacTuyen(
            rawurldecode((string)($tourName !== '' ? $_GET['tour'] : '')),
            (string)($_GET['tuyen'] ?? '')
        );
    } catch (Throwable $tourError) {
        error_log('Không thể tải thông tin tour đặt vé: ' . $tourError->getMessage());
    }
}
if ($tourInfo) {
    $tourName = $tourInfo['title'];
}
