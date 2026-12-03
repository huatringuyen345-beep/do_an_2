<?php
/*
 * Luồng thanh toán mô phỏng cho đặt vé nhà xe.
 * - Kiểm tra quyền sở hữu đơn của tài khoản khách hàng
 * - Tạo / xử lý thanh toán giả lập
 * - Cập nhật trạng thái đơn và giao dịch thanh toán qua DatVeModel
 */

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/DatVeModel.php';
require_once __DIR__ . '/../models/ThanhToanModel.php';

customer_require_account('TaiKhoan.php');

$paymentErrorMessage = '';
$paymentData = null;
$orderCode = trim((string)($_GET['order'] ?? $_POST['order'] ?? ''));
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? 'view'));
$selectedMethod = trim((string)($_POST['phuong_thuc'] ?? 'quay'));
$allowedMethods = ['quay', 'ck', 'the', 'vi'];
if (!in_array($selectedMethod, $allowedMethods, true)) {
    $selectedMethod = 'quay';
}

if ($orderCode === '') {
    $_SESSION['account_flash'] = ['error' => 'Không tìm thấy mã đặt vé cần thanh toán.'];
    header('Location: ../../pages/TaiKhoan.php?tab=ve', true, 303);
    exit;
}

$bookingModel = (isset($conn) && $conn instanceof mysqli) ? new DatVeModel($conn) : null;
$paymentModel = (isset($conn) && $conn instanceof mysqli) ? new ThanhToanModel($conn) : null;

if ($bookingModel !== null) {
    try {
        $paymentData = $bookingModel->timDonTheoMa($orderCode);
    } catch (Throwable $e) {
        error_log('Payment order lookup failed: ' . $e->getMessage());
        $paymentErrorMessage = 'Không thể tải đơn thanh toán. Vui lòng thử lại sau.';
    }
}

if ($paymentData === null) {
    $_SESSION['account_flash'] = ['error' => 'Không tìm thấy đơn đặt vé hoặc bạn không có quyền truy cập.'];
    header('Location: ../../pages/TaiKhoan.php?tab=ve', true, 303);
    exit;
}

$currentUserId = (int)($_SESSION['account']['id'] ?? 0);
$currentEmail = (string)($_SESSION['account']['email'] ?? '');
if ((int)$paymentData['ma_nguoi_dung'] !== $currentUserId && $paymentData['email_khach_hang'] !== $currentEmail) {
    $_SESSION['account_flash'] = ['error' => 'Bạn không có quyền xử lý giao dịch của đơn này.'];
    header('Location: ../../pages/TaiKhoan.php?tab=ve', true, 303);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && in_array($action, ['confirm', 'cancel'], true) && $bookingModel !== null && $paymentModel !== null) {
    $csrfToken = is_string($_POST['csrf_token'] ?? null) ? $_POST['csrf_token'] : '';
    if (!hash_equals((string)($_SESSION['csrf_token'] ?? ''), $csrfToken)) {
        $paymentErrorMessage = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } elseif (in_array($paymentData['trang_thai'], ['da_huy', 'hoan_tien', 'da_thanh_toan'], true) || ($paymentData['payment_status'] ?? '') === 'thanh_cong') {
        $paymentErrorMessage = 'Đơn này đã được thanh toán hoặc không còn đủ điều kiện để giao dịch.';
    } else {
        try {
            $conn->begin_transaction();
            $paymentStatus = $action === 'confirm' ? 'thanh_cong' : 'that_bai';
            $transactionCode = 'MOCK-' . strtoupper(bin2hex(random_bytes(5)));

            if ($action === 'confirm') {
                $newStatus = 'da_thanh_toan';
                if (!$bookingModel->capNhatTrangThaiDon((int)$paymentData['ma_dat_ve_id'], $newStatus)) {
                    throw new RuntimeException('Không thể cập nhật trạng thái đơn mô phỏng.');
                }
            }

            $storedPaymentMethod = $paymentModel->phuongThucLuu($selectedMethod);
            $note = $action === 'confirm'
                ? 'Thanh toán mock thành công cho đơn ' . $orderCode
                : 'Khách hàng hủy thanh toán mock cho đơn ' . $orderCode;

            if (!$paymentModel->capNhatThanhToan(
                (int)$paymentData['ma_dat_ve_id'],
                $transactionCode,
                $storedPaymentMethod,
                (float)$paymentData['thanh_tien'],
                $paymentStatus,
                $note
            )) {
                throw new RuntimeException('Không tìm thấy giao dịch chờ thanh toán hoặc giao dịch đã hoàn tất.');
            }

            $oldStatus = $paymentData['payment_status'] ?? 'cho_thanh_toan';
            $paymentModel->ghiLichSu(
                (int)$paymentData['ma_dat_ve_id'],
                $transactionCode,
                $selectedMethod,
                $oldStatus,
                $paymentStatus,
                (float)$paymentData['thanh_tien'],
                $note
            );

            $conn->commit();
            $_SESSION['account_flash'] = [
                'success' => $action === 'confirm'
                    ? 'Thanh toán mock thành công cho đơn ' . $orderCode . '. Đơn đã được cập nhật sang trạng thái đã thanh toán.'
                    : 'Bạn đã hủy giao dịch thanh toán mock cho đơn ' . $orderCode . '.',
            ];
            header('Location: ../../pages/TaiKhoan.php?tab=ve', true, 303);
            exit;
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Mock payment update failed: ' . $e->getMessage());
            $paymentErrorMessage = 'Không thể xử lý thanh toán mock. Vui lòng thử lại sau.';
        }
    }
}

$paymentData['payment_status'] = $paymentData['payment_status'] ?? 'cho_thanh_toan';
$paymentData['method_label'] = [
    'quay' => 'Thanh toán tại quầy',
    'tien_mat' => 'Thanh toán tại quầy',
    'ck' => 'Chuyển khoản ngân hàng',
    'chuyen_khoan' => 'Chuyển khoản ngân hàng',
    'the' => 'Thẻ ATM / Visa / Mastercard',
    'the_ngan_hang' => 'Thẻ ATM / Visa / Mastercard',
    'vi' => 'Ví điện tử (MoMo, ZaloPay)',
    'vi_dien_tu' => 'Ví điện tử (MoMo, ZaloPay)',
][$paymentData['phuong_thuc'] ?? 'quay'] ?? 'Thanh toán theo lựa chọn';
