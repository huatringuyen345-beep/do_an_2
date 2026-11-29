<?php
/*
 * Xu ly va kiem tra yeu cau dat ve cua khach hang.
 * Tao ban ghi dat ve trong co so du lieu va luu thong tin vua dat vao phien.
 */
require_once __DIR__ . '/../bootstrap.php';

$isPostRequest = (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST');
$isTripUpdate = $isPostRequest && (($_POST['booking_action'] ?? '') === 'refresh');
$isSeatChange = $isPostRequest && isset($_POST['toggle_seat']);
$isBookingSubmission = $isPostRequest && !$isTripUpdate && !$isSeatChange;

if ($isPostRequest) {
    customer_require_account('DatVe.php');
}

$requestData = $isPostRequest ? $_POST : $_GET;

// Hàm định dạng tên tuyến theo hướng đi/đến để hiển thị trên màn hình xác nhận đặt vé.
function route_label($currentRouteInfo, $direction)
{
    return $direction === 've' ? $currentRouteInfo['ten'] . ' – Bạc Liêu' : 'Bạc Liêu – ' . $currentRouteInfo['ten'];
}

$currentRouteInfo = $routeModel->findRoute($requestData['tuyen'] ?? '', $routes)
    ?? $routeModel->findRoute('tp-hcm', $routes);
$travelDirection = (($requestData['chieu'] ?? 'di') === 've') ? 've' : 'di';

$travelDate = $requestData['ngay'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate) || strtotime($travelDate) === false) $travelDate = date('Y-m-d');
if ($travelDate < date('Y-m-d')) $travelDate = date('Y-m-d');

$selectedType = $requestData['loai'] ?? '';
if (!in_array($selectedType, ['ghe', 'giuong'], true) || empty($currentRouteInfo[$selectedType])) {
    $selectedType = !empty($currentRouteInfo['giuong']) ? 'giuong' : 'ghe';
}
$requestedDepartureTime = $requestData['gio'] ?? $currentRouteInfo['khoi_hanh'][0];
if (!in_array($requestedDepartureTime, $currentRouteInfo['khoi_hanh'], true)) $requestedDepartureTime = $currentRouteInfo['khoi_hanh'][0];
$requestedSeatCount = max(1, min(10, (int)($requestData['sl'] ?? 1)));

$errors = [];
$bookingResult = null;
$seatsPosted = '';
$seatInformation = [
    'ma_chuyen' => null,
    'trang_thai' => 'mo_ban',
    'suc_chua' => 0,
    'so_ghe_da_dat' => 0,
    'so_ghe_con_trong' => 0,
    'ghe_da_dat' => [],
];

if (isset($conn) && $conn instanceof mysqli) {
    try {
        require_once __DIR__ . '/../models/DatVeModel.php';
        $bookingModelSeatList = new DatVeModel($conn);
        $seatInformation = $bookingModelSeatList->layThongTinChoNgoi(
            $currentRouteInfo['slug'],
            $travelDate,
            $requestedDepartureTime,
            $selectedType
        );
    } catch (Throwable $seatErrors) {
        error_log('Lỗi khi tải thông tin chỗ ngồi: ' . $seatErrors->getMessage());
        $errors[] = 'Không thể tải sức chứa và tình trạng ghế của chuyến. Vui lòng tải lại trang.';
    }
} else {
    $errors[] = 'Không thể kết nối cơ sở dữ liệu để kiểm tra tình trạng ghế.';
}
$capacity = (int)$seatInformation['suc_chua'];
$bookedSeats = $seatInformation['ghe_da_dat'];
$validSeatCode = [];
if ($selectedType === 'ghe') {
    for ($sequenceNumber = 1; $sequenceNumber <= $capacity; $sequenceNumber++) {
        $validSeatCode[] = 'G' . str_pad((string)$sequenceNumber, 2, '0', STR_PAD_LEFT);
    }
} else {
    $lowerDeckBedCount = (int)ceil($capacity / 2);
    $upperDeckBedCount = (int)floor($capacity / 2);
    foreach (['D' => $lowerDeckBedCount, 'T' => $upperDeckBedCount] as $prefix => $seatCount) {
        for ($sequenceNumber = 1; $sequenceNumber <= $seatCount; $sequenceNumber++) {
            $validSeatCode[] = $prefix . str_pad((string)$sequenceNumber, 2, '0', STR_PAD_LEFT);
        }
    }
}

$submittedSeats = $_POST['ghe'] ?? '';
$selectedSeats = is_string($submittedSeats)
    ? array_values(array_unique(array_filter(array_map('trim', explode(',', $submittedSeats)))))
    : [];
$seatsPosted = implode(',', $selectedSeats);
$bookingContext = implode('|', [$currentRouteInfo['slug'], $travelDate, $requestedDepartureTime, $selectedType, $travelDirection]);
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
    $personFullName = trim($_POST['ten'] ?? '');
    $phoneNumber = preg_replace('/[\s.\-]/', '', $_POST['sdt'] ?? '');
    $contactEmail = trim($_POST['email'] ?? '');
    $customerNote = trim($_POST['ghi_chu'] ?? '');
    $paymentMethod = $_POST['thanh_toan'] ?? '';
    $hasShuttleService = !empty($_POST['trung_chuyen']);
    $pickupAddress = trim($_POST['dia_chi_don'] ?? '');

    if ($capacity < 1) $errors[] = 'Chuyến xe chưa có sức chứa ghế hợp lệ.';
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
    if (!in_array($seatInformation['trang_thai'], ['mo_ban', 'het_cho'], true)) {
        $errors[] = 'Chuyến xe không còn mở bán.';
    }

    if ($personFullName === '' || mb_strlen($personFullName) < 2) $errors[] = 'Vui lòng nhập họ và tên.';
    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber)) $errors[] = 'Số điện thoại chưa đúng. Ví dụ: 0912345678.';
    if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Email chưa đúng định dạng.';
    if (count($selectedSeats) < 1) $errors[] = 'Vui lòng chọn chỗ trên sơ đồ xe.';
    elseif (count($selectedSeats) !== $requestedSeatCount) $errors[] = 'Vui lòng chọn đủ ' . $requestedSeatCount . ' chỗ theo số hành khách.';
    if (count($selectedSeats) > 10) $errors[] = 'Mỗi lần đặt tối đa 10 chỗ.';
    if (!isset($payments[$paymentMethod])) $errors[] = 'Vui lòng chọn hình thức thanh toán.';
    if ($hasShuttleService && $pickupAddress === '') $errors[] = 'Bạn đã chọn xe trung chuyển, vui lòng nhập địa chỉ đón.';

    if (!$errors) {
        require_once __DIR__ . '/../bootstrap.php';
        if (!isset($conn) || !($conn instanceof mysqli)) {
            $errors[] = 'Hệ thống chưa thể ghi nhận yêu cầu đặt vé. Vui lòng thử lại sau hoặc liên hệ nhà xe.';
        } else {
            $ticketPrice = $currentRouteInfo[$selectedType];
            $totalAmount = $ticketPrice * count($selectedSeats);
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
                $tripCode = $bookingModel->taoHoacLayChuyen(
                    $currentRouteInfo['slug'],
                    $travelDate,
                    $requestedDepartureTime,
                    $selectedType,
                    (float)$ticketPrice
                );
                $bookingModel->kiemTraChoNgoiTrong($tripCode, $selectedSeats);
                $bookingRecordId = $bookingModel->taoDonDatVe($bookingCode, $userId, $personFullName, $phoneNumber, $contactEmail, $totalAmount, $noteText);
                foreach ($selectedSeats as $seatCodeValue) {
                    $seatId = $bookingModel->layHoacTaoMaGhe($tripCode, $seatCodeValue);
                    $bookingModel->taoChiTietVe($bookingRecordId, $tripCode, $seatId, (float)$ticketPrice);
                }
                $bookingModel->capNhatTrangThaiChoNgoi($tripCode);

                $transactionCode = 'TN-' . $bookingCode . '-' . date('YmdHis');
                $paymentNote = 'Đặt vé ' . $bookingCode . ' · ' . ($payments[$paymentMethod]['ten'] ?? 'Thanh toán tại quầy') . ' · ' . count($selectedSeats) . ' ghế';
                $storedPaymentMethod = $paymentModel->phuongThucLuu($paymentMethod);
                $paymentModel->taoThanhToan($bookingRecordId, $transactionCode, $storedPaymentMethod, $totalAmount, $paymentNote);
                $conn->commit();

                $bookingResult = [
                    'ma' => $bookingCode,
                    'tuyen' => route_label($currentRouteInfo, $travelDirection),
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
