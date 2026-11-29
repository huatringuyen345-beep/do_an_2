<?php
/*
 * Xu ly va luu yeu cau dat dich vu cua khach hang.
 * Dung cho don van chuyen hang hoa va xe trung chuyen toi nha.
 */
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/DichVuModel.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    customer_require_account('DatDichVu.php');
}

$errors = [];
$successMessage = '';

// Xử lý đặt dịch vụ:
// - kiểm tra dữ liệu đầu vào
// - xác minh mã bảo mật CSRF
// - lưu đơn dịch vụ và chi tiết hàng hóa vào DB
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $securityCode = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $securityCode)) {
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
            $bookedService = $model->timDichVuTheoId($serviceRecordId, ['van_chuyen_hang', 'trung_chuyen']);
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

    $personFullName = trim((string)($_POST['ho_ten'] ?? ''));
    $phoneNumber = preg_replace('/[\s.\-]/', '', (string)($_POST['so_dien_thoai'] ?? ''));
    $serviceDate = trim((string)($_POST['ngay_su_dung'] ?? ''));
    $quantity = max(1, (int)($_POST['so_luong'] ?? 1));
    $cargoType = trim((string)($_POST['loai_hang'] ?? ''));
    $cargoWeightKg = (float)($_POST['khoi_luong_kg'] ?? 0);
    $declaredValue = (float)($_POST['gia_tri_khai_bao'] ?? 0);
    $pickupAddress = trim((string)($_POST['dia_chi_don'] ?? ''));
    $recipientName = trim((string)($_POST['ten_nguoi_nhan'] ?? ''));
    $recipientPhoneNumber = preg_replace('/[\s.\-]/', '', (string)($_POST['sdt_nguoi_nhan'] ?? ''));
    $deliveryAddress = trim((string)($_POST['dia_chi_nhan'] ?? ''));
    $noteText = trim((string)($_POST['ghi_chu'] ?? ''));

    if ($personFullName === '' || mb_strlen($personFullName) < 2) {
        $errors[] = 'Vui lòng nhập họ và tên khách hàng.';
    }
    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber)) {
        $errors[] = 'Số điện thoại khách hàng không hợp lệ. Ví dụ: 0912345678.';
    }
    if ($serviceDate === '' || strtotime($serviceDate) === false) {
        $errors[] = 'Vui lòng chọn ngày sử dụng hợp lệ.';
    }
    if ($quantity < 1 || $quantity > 20) {
        $errors[] = 'Số lượng phải nằm trong khoảng từ 1 đến 20.';
    }
    if ($serviceSlug === 'van_chuyen_hang' && $cargoType === '') {
        $errors[] = 'Vui lòng nhập loại hàng hoặc vật dụng cần chuyển.';
    }
    if ($serviceSlug === 'van_chuyen_hang' && $cargoWeightKg <= 0) {
        $errors[] = 'Khối lượng hàng phải lớn hơn 0 kg.';
    }
    if ($pickupAddress === '') {
        $errors[] = 'Vui lòng nhập địa chỉ lấy hàng hoặc địa chỉ đón.';
    }
    if ($serviceSlug === 'van_chuyen_hang' && ($recipientName === '' || !preg_match('/^(0|\+84)\d{9,10}$/', $recipientPhoneNumber) || $deliveryAddress === '')) {
        $errors[] = 'Với dịch vụ vận chuyển hàng hóa, vui lòng nhập đầy đủ thông tin người nhận và địa chỉ giao hàng.';
    }

    if (!$errors) {
        $referencePrice = (float)($bookedService['gia_tham_khao'] ?? 0);
        $serviceName = (string)$bookedService['ten_dich_vu'];

        $totalAmount = round($referencePrice * $quantity, 2);
        $serviceOrderCode = 'DDV-' . date('Ymd') . '-' . strtoupper(substr(md5(uniqid((string)($_SESSION['account']['id'] ?? 'guest'), true)), 0, 6));
        $serviceDateSql = date('Y-m-d H:i:s', strtotime($serviceDate));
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
                $noteText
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
        } catch (Throwable $dataErrors) {
            $conn->rollback();
            error_log('Lỗi khi lưu đặt dịch vụ: ' . $dataErrors->getMessage());
            $errors[] = 'Không thể lưu đơn dịch vụ lúc này. Vui lòng thử lại sau.';
        }
    }
}
