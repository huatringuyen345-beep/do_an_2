<?php
/*
 * Xu ly va luu yeu cau dat dich vu cua khach hang.
 * Dung cho don van chuyen hang hoa, xe trung chuyen va yeu cau dich vu du lich.
 */
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/DichVuModel.php';
require_once __DIR__ . '/../models/KhachSanLienKetModel.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    customer_require_account('DatDichVu.php');
}

$errors = [];
$successMessage = '';
$serviceBookingResult = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && isset($_SESSION['service_booking_flash'])) {
    $serviceFlash = $_SESSION['service_booking_flash'];
    unset($_SESSION['service_booking_flash']);
    if (is_array($serviceFlash)
        && (int)($serviceFlash['user_id'] ?? 0) === (int)($_SESSION['account']['id'] ?? 0)) {
        $successMessage = (string)($serviceFlash['message'] ?? '');
        $serviceBookingResult = is_array($serviceFlash['result'] ?? null) ? $serviceFlash['result'] : null;
    }
}

// Xử lý đặt dịch vụ:
// - kiểm tra dữ liệu đầu vào
// - xác minh mã bảo mật CSRF
// - lưu đơn dịch vụ và chi tiết hàng hóa vào DB
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Phiên làm việc đã hết hạn hoặc mã bảo mật không khớp. Vui lòng thử lại.';
    }

    $serviceRecordId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $serviceSlug = '';
    $bookedService = null;
    if ($serviceRecordId === false) {
        $errors[] = 'Vui lòng chọn loại dịch vụ cần đặt.';
    } elseif (!isset($conn) || !($conn instanceof mysqli)) {
        $errors[] = 'Không thể kết nối cơ sở dữ liệu để xác minh dịch vụ.';
    } else {
        try {
            $model = new DichVuModel($conn);
            $bookedService = $model->timDichVuTheoId($serviceRecordId, ['van_chuyen_hang', 'trung_chuyen', 'khach_san']);
            if (!$bookedService) {
                $errors[] = 'Dịch vụ đã chọn không còn khả dụng. Vui lòng tải lại trang và chọn lại.';
            } else {
                $serviceSlug = $bookedService['loai_dich_vu'];
                $serviceRecordId = (int)$bookedService['ma_dich_vu'];
            }
        } catch (Throwable $queryErrors) {
            error_log('Lỗi xác minh dịch vụ: ' . $queryErrors->getMessage());
            $errors[] = 'Không thể xác minh dịch vụ đã chọn. Vui lòng thử lại sau.';
        }
    }

    $personFullName = is_string($_POST['ho_ten'] ?? null) ? trim($_POST['ho_ten']) : '';
    $phoneInput = is_string($_POST['so_dien_thoai'] ?? null) ? $_POST['so_dien_thoai'] : '';
    $phoneNumber = preg_replace('/[\s.\-]/', '', $phoneInput);
    $serviceDate = is_string($_POST['ngay_su_dung'] ?? null) ? trim($_POST['ngay_su_dung']) : '';
    $quantityValue = filter_var($_POST['so_luong'] ?? null, FILTER_VALIDATE_INT);
    $quantity = $quantityValue === false ? 0 : $quantityValue;
    $cargoType = is_string($_POST['loai_hang'] ?? null) ? trim($_POST['loai_hang']) : '';
    $cargoWeightValue = filter_var($_POST['khoi_luong_kg'] ?? 0, FILTER_VALIDATE_FLOAT);
    $cargoWeightKg = $cargoWeightValue === false ? NAN : (float)$cargoWeightValue;
    $declaredValueRaw = $_POST['gia_tri_khai_bao'] ?? 0;
    $declaredValueInput = is_string($declaredValueRaw) && trim($declaredValueRaw) === ''
        ? 0
        : filter_var($declaredValueRaw, FILTER_VALIDATE_FLOAT);
    $declaredValue = $declaredValueInput === false ? NAN : (float)$declaredValueInput;
    $pickupAddress = is_string($_POST['dia_chi_don'] ?? null) ? trim($_POST['dia_chi_don']) : '';
    $recipientName = is_string($_POST['ten_nguoi_nhan'] ?? null) ? trim($_POST['ten_nguoi_nhan']) : '';
    $recipientPhoneInput = is_string($_POST['sdt_nguoi_nhan'] ?? null) ? $_POST['sdt_nguoi_nhan'] : '';
    $recipientPhoneNumber = preg_replace('/[\s.\-]/', '', $recipientPhoneInput);
    $deliveryAddress = is_string($_POST['dia_chi_nhan'] ?? null) ? trim($_POST['dia_chi_nhan']) : '';
    $noteText = is_string($_POST['ghi_chu'] ?? null) ? trim($_POST['ghi_chu']) : '';
    $hotelPartnerId = null;
    if ($serviceSlug === 'khach_san') {
        $hotelPartnerId = filter_var($_POST['hotel_partner_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($hotelPartnerId === false) {
            $hotelPartnerId = null;
            $errors[] = 'Vui lòng chọn khách sạn đối tác cần tư vấn.';
        } elseif (!(new KhachSanLienKetModel($conn))->timTheoIdDangHoatDong((int) $hotelPartnerId)) {
            $errors[] = 'Khách sạn đã chọn không còn nhận yêu cầu. Vui lòng chọn lại.';
        }
    }

    if ($personFullName === '' || mb_strlen($personFullName) < 2) {
        $errors[] = 'Vui lòng nhập họ và tên khách hàng.';
    }
    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber)) {
        $errors[] = 'Số điện thoại khách hàng không hợp lệ. Ví dụ: 0912345678.';
    }
    $serviceDateIsValid = preg_match('/^\d{4}-\d{2}-\d{2}$/', $serviceDate) === 1
        && checkdate((int)substr($serviceDate, 5, 2), (int)substr($serviceDate, 8, 2), (int)substr($serviceDate, 0, 4));
    if (!$serviceDateIsValid) {
        $errors[] = 'Vui lòng chọn ngày sử dụng hợp lệ.';
    } elseif ($serviceDate < date('Y-m-d')) {
        $errors[] = 'Ngày sử dụng không thể ở quá khứ.';
    }
    if ($quantity < 1 || $quantity > 20) {
        $errors[] = 'Số lượng phải nằm trong khoảng từ 1 đến 20.';
    }
    if ($serviceSlug === 'van_chuyen_hang' && $cargoType === '') {
        $errors[] = 'Vui lòng nhập loại hàng hoặc vật dụng cần chuyển.';
    }
    if ($serviceSlug === 'van_chuyen_hang' && (!is_finite($cargoWeightKg) || $cargoWeightKg <= 0)) {
        $errors[] = 'Khối lượng hàng phải lớn hơn 0 kg.';
    }
    if ($serviceSlug === 'van_chuyen_hang' && (!is_finite($declaredValue) || $declaredValue < 0)) {
        $errors[] = 'Giá trị khai báo phải là số không âm.';
    }
    if ($pickupAddress === '') {
        $errors[] = 'Vui lòng nhập địa điểm hoặc địa chỉ cần hỗ trợ.';
    }
    if ($serviceSlug === 'van_chuyen_hang' && ($recipientName === '' || !preg_match('/^(0|\+84)\d{9,10}$/', $recipientPhoneNumber) || $deliveryAddress === '')) {
        $errors[] = 'Với dịch vụ vận chuyển hàng hóa, vui lòng nhập đầy đủ thông tin người nhận và địa chỉ giao hàng.';
    }

    if (!$errors) {
        $referencePrice = (float)($bookedService['gia_tham_khao'] ?? 0);
        $serviceName = (string)$bookedService['ten_dich_vu'];

        if ($serviceSlug === 'van_chuyen_hang') {
            $weightBlocks = max(1, (int) ceil($cargoWeightKg / 10));
            $weightFee = 10000 * $weightBlocks * $quantity;
            $insuranceFee = $declaredValue > 500000
                ? round(($declaredValue - 500000) * 0.01, 0)
                : 0.0;
            $totalAmount = round($weightFee + $insuranceFee, 2);
        } else {
            $totalAmount = round($referencePrice * $quantity, 2);
        }
        $serviceOrderCode = 'DDV-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid((string)($_SESSION['account']['id'] ?? 'guest'), true)), 0, 6));
        $serviceDateSql = $serviceDate . ' 00:00:00';
        $userId = isset($_SESSION['account']['id']) ? (int)$_SESSION['account']['id'] : null;

        try {
            $conn->begin_transaction();

            $model = new DichVuModel($conn);
            $serviceOrderId = $model->taoDonDatDichVu(
                $serviceOrderCode,
                $userId,
                (int)$serviceRecordId,
                $personFullName,
                $phoneNumber,
                $serviceDateSql,
                $quantity,
                $totalAmount,
                $pickupAddress,
                $deliveryAddress,
                $noteText,
                $hotelPartnerId
            );

            if ($serviceSlug === 'van_chuyen_hang') {
                $shipmentTrackingCode = 'VD-' . strtoupper(substr(md5(uniqid($serviceOrderCode . '-' . $serviceOrderId, true)), 0, 8));
                $cargoDescription = $noteText !== '' ? $noteText : ('Yêu cầu ' . $serviceName);
                $model->taoChiTietHang(
                    $serviceOrderId,
                    $personFullName,
                    $phoneNumber,
                    $recipientName,
                    $recipientPhoneNumber,
                    $cargoType,
                    $cargoDescription,
                    $cargoWeightKg,
                    $declaredValue,
                    $shipmentTrackingCode
                );
            }

            $conn->commit();
            $successMessage = 'Đơn dịch vụ ' . $serviceOrderCode . ' đã được ghi nhận. Nhân viên sẽ liên hệ xác nhận trong thời gian sớm nhất.';
            $serviceBookingResult = [
                'ma_don' => $serviceOrderCode,
                'service' => $serviceName,
                'price' => $totalAmount,
            ];
            $_SESSION['service_booking_flash'] = [
                'user_id' => $userId,
                'message' => $successMessage,
                'result' => $serviceBookingResult,
            ];
            header('Location: DatDichVu.php?service=' . rawurlencode($serviceSlug), true, 303);
            exit;
        } catch (Throwable $dataErrors) {
            $conn->rollback();
            error_log('Lỗi khi lưu đặt dịch vụ: ' . $dataErrors->getMessage());
            $errors[] = 'Không thể lưu đơn dịch vụ lúc này. Vui lòng thử lại sau.';
        }
    }
}
