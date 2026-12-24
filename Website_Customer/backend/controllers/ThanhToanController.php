<?php
/*
 * Luồng thanh toán mô phỏng cho đặt vé nhà xe.
 * - Kiểm tra quyền sở hữu đơn của tài khoản khách hàng
 * - Hiển thị kết quả demo mà không ghi nhận giao dịch hoặc doanh thu
 */

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/DatVeModel.php';
require_once __DIR__ . '/../models/ThanhToanModel.php';

customer_require_account('TaiKhoan.php');

$paymentErrorMessage = '';
$paymentSuccessMessage = '';
$paymentData = null;
$justPaid = false;
$autoConfirmed = false;
$otpRequired = false;
$isBulkPayment = (($_GET['bulk'] ?? $_POST['bulk'] ?? '') === '1');
$orderCode = trim((string)($_GET['order'] ?? $_POST['order'] ?? ''));
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? 'view'));
$selectedMethod = trim((string)($_POST['phuong_thuc'] ?? 'quay'));
$allowedMethods = ['quay', 'ck', 'the', 'vi'];
if (!in_array($selectedMethod, $allowedMethods, true)) {
    $selectedMethod = 'quay';
}

if ($isBulkPayment) {
    $bulkBookings = [];
    $bulkCodes = [];
    $bulkTotal = 0.0;
    $currentUserId = (int)($_SESSION['account']['id'] ?? 0);
    if ($currentUserId < 1 || !isset($conn) || !$conn instanceof mysqli) {
        $_SESSION['account_flash'] = ['error' => 'Không thể tải danh sách vé cần thanh toán.'];
        header('Location: TaiKhoan.php?tab=ve', true, 303);
        exit;
    }
    $stmt = $conn->prepare(
        "SELECT d.ma_dat_ve_id, d.ma_dat_ve, d.ten_khach_hang, d.sdt_khach_hang, d.thanh_tien, d.trang_thai
         FROM dat_ve d
         WHERE d.ma_nguoi_dung = ?
           AND d.trang_thai IN ('cho_xac_nhan', 'da_xac_nhan', 'cho_thanh_toan')
           AND NOT EXISTS (
               SELECT 1 FROM thanh_toan t
               WHERE t.ma_dat_ve_id = d.ma_dat_ve_id AND t.trang_thai = 'thanh_cong'
           )
         ORDER BY d.ngay_dat DESC"
    );
    $stmt->bind_param('i', $currentUserId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        $bulkBookings[] = $row;
        $bulkCodes[] = (string)$row['ma_dat_ve'];
        $bulkTotal += (float)$row['thanh_tien'];
    }
    $stmt->close();

    if (empty($bulkBookings)) {
        $_SESSION['account_flash'] = ['success' => 'Không còn vé nào cần thanh toán.'];
        header('Location: TaiKhoan.php?tab=ve', true, 303);
        exit;
    }
    $paymentData = [
        'ma_dat_ve' => implode(', ', $bulkCodes),
        'ma_dat_ve_id' => (int)$bulkBookings[0]['ma_dat_ve_id'],
        'ten_khach_hang' => (string)$bulkBookings[0]['ten_khach_hang'],
        'sdt_khach_hang' => (string)$bulkBookings[0]['sdt_khach_hang'],
        'trang_thai' => (string)$bulkBookings[0]['trang_thai'],
        'thanh_tien' => $bulkTotal,
        'payment_status' => 'cho_thanh_toan',
        'phuong_thuc' => 'quay',
        '_bulk_codes' => $bulkCodes,
    ];
    $bookingModel = null;
} else {
    if ($orderCode === '') {
        $_SESSION['account_flash'] = ['error' => 'Không tìm thấy mã đặt vé cần thanh toán.'];
        header('Location: TaiKhoan.php?tab=ve', true, 303);
        exit;
    }

    $bookingModel = (isset($conn) && $conn instanceof mysqli) ? new DatVeModel($conn) : null;
    if ($bookingModel !== null) {
        try {
            $paymentData = $bookingModel->timDonTheoMa($orderCode);
        } catch (Throwable $e) {
            error_log('Payment order lookup failed: ' . $e->getMessage());
            $paymentErrorMessage = 'Không thể tải đơn thanh toán. Vui lòng thử lại sau.';
        }
    }
}

if ($paymentData === null) {
    $_SESSION['account_flash'] = ['error' => 'Không tìm thấy đơn đặt vé hoặc bạn không có quyền truy cập.'];
    header('Location: TaiKhoan.php?tab=ve', true, 303);
    exit;
}

$currentUserId = (int)($_SESSION['account']['id'] ?? 0);
if (!$isBulkPayment && ($currentUserId < 1 || (int)$paymentData['ma_nguoi_dung'] !== $currentUserId)) {
    $_SESSION['account_flash'] = ['error' => 'Bạn không có quyền xử lý giao dịch của đơn này.'];
    header('Location: TaiKhoan.php?tab=ve', true, 303);
    exit;
}

$otpSessionKey = $isBulkPayment ? 'BULK_' . $currentUserId : $orderCode;
$activeOtp = $_SESSION['payment_otp'][$otpSessionKey] ?? null;
if (is_array($activeOtp) && (int) ($activeOtp['expires'] ?? 0) > time()) {
    $otpRequired = true;
} elseif ($activeOtp !== null) {
    unset($_SESSION['payment_otp'][$otpSessionKey]);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && in_array($action, ['confirm', 'auto_confirm', 'verify_otp', 'resend_otp', 'cancel'], true) && ($bookingModel !== null || $isBulkPayment)) {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $paymentErrorMessage = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
    } elseif ($action === 'cancel') {
        unset($_SESSION['payment_otp'][$otpSessionKey]);
        $_SESSION['account_flash'] = [
            'success' => 'Giao dịch đã được đóng. Trạng thái thanh toán chưa thay đổi.',
        ];
        header('Location: TaiKhoan.php?tab=ve', true, 303);
        exit;
    } elseif (in_array($paymentData['trang_thai'], ['da_huy', 'hoan_tien', 'da_thanh_toan'], true) || ($paymentData['payment_status'] ?? '') === 'thanh_cong') {
        $paymentErrorMessage = 'Đơn này đã được thanh toán hoặc không còn đủ điều kiện để giao dịch.';
    } elseif ($action === 'auto_confirm') {
        // Tự động xác nhận thanh toán ngay lập tức.
        unset($_SESSION['payment_otp'][$otpSessionKey]);
        $paymentModel = new ThanhToanModel($conn);
        $storedMethod = $paymentModel->phuongThucLuu($selectedMethod);
        $targetBookings = $isBulkPayment ? $bulkBookings : [[
            'ma_dat_ve_id' => (int) $paymentData['ma_dat_ve_id'],
            'ma_dat_ve' => (string) $paymentData['ma_dat_ve'],
            'thanh_tien' => (float) $paymentData['thanh_tien'],
        ]];
        try {
            $conn->begin_transaction();
            foreach ($targetBookings as $tb) {
                $tbId = (int) $tb['ma_dat_ve_id'];
                $tbCode = (string) $tb['ma_dat_ve'];
                $tbAmount = (float) $tb['thanh_tien'];
                $tbRef = 'AUTO-' . $tbCode . '-' . date('YmdHis');
                $tbNote = 'Tự động xác nhận thanh toán';
                $updated = $paymentModel->capNhatThanhToan($tbId, $tbRef, $storedMethod, $tbAmount, 'thanh_cong', $tbNote);
                if (!$updated) {
                    $paymentModel->taoThanhToan($tbId, $tbRef, $storedMethod, $tbAmount, $tbNote);
                    $paymentModel->capNhatThanhToan($tbId, $tbRef, $storedMethod, $tbAmount, 'thanh_cong', $tbNote);
                }
                $uBooking = $conn->prepare("UPDATE dat_ve SET trang_thai = 'da_thanh_toan' WHERE ma_dat_ve_id = ?");
                $uBooking->bind_param('i', $tbId);
                $uBooking->execute();
                $uBooking->close();
                $uTicket = $conn->prepare("UPDATE chi_tiet_ve SET trang_thai = 'da_xac_nhan' WHERE ma_dat_ve_id = ? AND trang_thai = 'giu_cho'");
                $uTicket->bind_param('i', $tbId);
                $uTicket->execute();
                $uTicket->close();
                $paymentModel->ghiLichSu($tbId, $tbRef, $storedMethod, 'cho_thanh_toan', 'thanh_cong', $tbAmount, $tbNote);
            }
            $conn->commit();
            $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
            if ($notificationTable && $notificationTable->num_rows > 0) {
                $nStmt = $conn->prepare(
                    "INSERT INTO thong_bao_khach_hang
                     (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                     VALUES (?, 'thanh_toan', 'Thanh toán tự động thành công', ?, 'TaiKhoan.php?tab=ve')"
                );
                $nContent = 'Đơn ' . $paymentData['ma_dat_ve'] . ' (' . number_format((float) $paymentData['thanh_tien'], 0, ',', '.') . 'đ) đã được tự động xác nhận thanh toán thành công.';
                $nStmt->bind_param('is', $currentUserId, $nContent);
                $nStmt->execute();
                $nStmt->close();
            }
            $autoConfirmed = true;
            $justPaid = true;
            $otpRequired = false;
            $paymentData['payment_status'] = 'thanh_cong';
            $paymentData['trang_thai'] = 'da_thanh_toan';
            try {
                $auditTbl = $conn->query("SHOW TABLES LIKE 'nhat_ky_hoat_dong'");
                if ($auditTbl && $auditTbl->num_rows > 0) {
                    $aName = (string) ($_SESSION['account']['name'] ?? $paymentData['ten_khach_hang']);
                    $aIp = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
                    $aObj = (string) $paymentData['ma_dat_ve'];
                    $aDetail = 'Khách hàng tự động xác nhận thanh toán (' . $selectedMethod . ') · ' . number_format((float) $paymentData['thanh_tien'], 0, ',', '.') . 'đ';
                    $aStmt = $conn->prepare(
                        "INSERT INTO nhat_ky_hoat_dong (ma_nguoi_dung, ten_nguoi_dung, hanh_dong, doi_tuong, ma_doi_tuong, chi_tiet, dia_chi_ip)
                         VALUES (?, ?, 'payment.customer_auto_confirm', 'dat_ve', ?, ?, ?)"
                    );
                    $aStmt->bind_param('issss', $currentUserId, $aName, $aObj, $aDetail, $aIp);
                    $aStmt->execute();
                    $aStmt->close();
                }
            } catch (Throwable $auditErr) {
                error_log('Customer payment audit log failed: ' . $auditErr->getMessage());
            }
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Auto payment confirm failed: ' . $e->getMessage());
            $paymentErrorMessage = 'Không thể tự động xác nhận thanh toán. Vui lòng thử lại.';
        }
        $paymentData['phuong_thuc'] = $selectedMethod;
    } elseif ($action === 'confirm') {
        unset($_SESSION['payment_otp'][$otpSessionKey]);
        $otpRequired = false;
        if ($isBulkPayment) {
            $paymentModel = new ThanhToanModel($conn);
            $storedMethod = $paymentModel->phuongThucLuu($selectedMethod);
            $methodPrefix = [
                'ck' => 'TN-CK-BULK-',
                'vi' => 'TN-VI-BULK-',
                'the' => 'TN-THE-BULK-',
            ][$selectedMethod] ?? '';
            $demoReference = $methodPrefix !== ''
                ? $methodPrefix . date('YmdHis')
                : '';
            $demoNote = 'Khách xác nhận thanh toán toàn bộ';

            try {
                $conn->begin_transaction();
                foreach ($bulkBookings as $booking) {
                    $bookingId = (int)$booking['ma_dat_ve_id'];
                    $bookingCode = (string)$booking['ma_dat_ve'];
                    $bookingReference = $demoReference !== ''
                        ? $demoReference . '-' . $bookingCode
                        : '';
                    $bookingNote = $demoNote . ' · Mã vé: ' . $bookingCode;
                    $updated = $paymentModel->capNhatThanhToan(
                        $bookingId,
                        $bookingReference,
                        $storedMethod,
                        (float)$booking['thanh_tien'],
                        'cho_thanh_toan',
                        $bookingNote
                    );
                    if (!$updated) {
                        $created = $paymentModel->taoThanhToan(
                            $bookingId,
                            $bookingReference,
                            $storedMethod,
                            (float)$booking['thanh_tien'],
                            $bookingNote
                        );
                        if (!$created) {
                            throw new RuntimeException('Không thể tạo yêu cầu thanh toán cho vé ' . $bookingCode . '.');
                        }
                    }
                    $paymentModel->ghiLichSu(
                        $bookingId,
                        $bookingReference,
                        $storedMethod,
                        'cho_thanh_toan',
                        'cho_thanh_toan',
                        (float)$booking['thanh_tien'],
                        $bookingNote
                    );
                }
                $conn->commit();
                $justPaid = true;
                $paymentData['payment_status'] = 'cho_thanh_toan';
                $paymentData['ghi_chu_thanh_toan'] = $demoNote;
                $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
                if ($notificationTable && $notificationTable->num_rows > 0) {
                    $notificationStmt = $conn->prepare(
                        "INSERT INTO thong_bao_khach_hang
                         (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                         VALUES (?, 'thanh_toan', 'Đang chờ xác nhận thanh toán',
                                 ?, 'TaiKhoan.php?tab=ve')"
                    );
                    foreach ($bulkBookings as $booking) {
                        $content = 'Yêu cầu thanh toán cho vé ' . $booking['ma_dat_ve'] . ' đã được gửi tới nhân viên.';
                        $notificationStmt->bind_param('is', $currentUserId, $content);
                        $notificationStmt->execute();
                    }
                    $notificationStmt->close();
                }
            } catch (Throwable $e) {
                $conn->rollback();
                error_log('Bulk demo payment confirmation failed: ' . $e->getMessage());
                $paymentErrorMessage = 'Không thể gửi yêu cầu thanh toán toàn bộ. Vui lòng thử lại.';
            }
            $paymentData['phuong_thuc'] = $selectedMethod;
        } else {
        $bookingId = (int)$paymentData['ma_dat_ve_id'];
        $paymentModel = new ThanhToanModel($conn);
        $storedMethod = $paymentModel->phuongThucLuu($selectedMethod);
        $methodPrefix = [
            'ck' => 'TN-',
            'vi' => 'TN-VI-',
            'the' => 'TN-THE-',
        ][$selectedMethod] ?? '';
        $demoReference = $methodPrefix !== ''
            ? $methodPrefix . $orderCode . '-' . date('YmdHis')
            : '';
        $demoNote = 'Khách xác nhận thanh toán';
        if ($selectedMethod === 'vi') {
            $walletChoice = (($_POST['wallet_provider'] ?? '') === 'zalopay') ? 'ZaloPay' : 'MoMo';
            $demoNote .= ' · Ví: ' . $walletChoice;
        }
        if ($selectedMethod === 'ck') {
            $bank = trim((string)($_POST['demo_manual_bank'] ?? ''));
            $account = trim((string)($_POST['demo_manual_account'] ?? ''));
            $payer = trim((string)($_POST['demo_manual_payer'] ?? ''));
            $bankLabels = [
                'vietcombank' => 'Vietcombank',
                'bidv' => 'BIDV',
                'agribank' => 'Agribank',
                'techcombank' => 'Techcombank',
                'mb' => 'MB Bank',
                'acb' => 'ACB',
            ];
            $demoNote .= ' · Ngân hàng: ' . ($bankLabels[$bank] ?? 'Chưa chọn');
            if ($account !== '') {
                $demoNote .= ' · STK: ' . mb_substr(preg_replace('/[^0-9]/', '', $account), 0, 16);
            }
            if ($payer !== '') {
                $demoNote .= ' · Chủ TK: ' . mb_substr($payer, 0, 60);
            }
        }

        try {
            $conn->begin_transaction();
            $updated = $paymentModel->capNhatThanhToan(
                $bookingId,
                $demoReference,
                $storedMethod,
                (float)$paymentData['thanh_tien'],
                'cho_thanh_toan',
                $demoNote
            );
            if (!$updated) {
                $created = $paymentModel->taoThanhToan(
                    $bookingId,
                    $demoReference,
                    $storedMethod,
                    (float)$paymentData['thanh_tien'],
                    $demoNote
                );
                if (!$created) {
                    throw new RuntimeException('Không thể tạo yêu cầu thanh toán.');
                }
            }
            $oldStatus = (string)($paymentData['payment_status'] ?? 'cho_thanh_toan');
            $paymentModel->ghiLichSu(
                $bookingId,
                $demoReference,
                $storedMethod,
                $oldStatus,
                'cho_thanh_toan',
                (float)$paymentData['thanh_tien'],
                $demoNote
            );
            $conn->commit();
            $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
            if ($notificationTable && $notificationTable->num_rows > 0) {
                $notificationStmt = $conn->prepare(
                    "INSERT INTO thong_bao_khach_hang
                     (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                     VALUES (?, 'thanh_toan', 'Đang chờ xác nhận thanh toán',
                             ?, 'TaiKhoan.php?tab=ve')"
                );
                $content = 'Yêu cầu thanh toán cho vé ' . $orderCode . ' đã được gửi tới nhân viên.';
                $notificationStmt->bind_param('is', $currentUserId, $content);
                $notificationStmt->execute();
                $notificationStmt->close();
            }
        } catch (Throwable $e) {
            $conn->rollback();
            error_log('Demo payment confirmation failed: ' . $e->getMessage());
            $paymentErrorMessage = 'Không thể gửi yêu cầu thanh toán. Vui lòng thử lại.';
        }

        if ($paymentErrorMessage !== '') {
            $paymentData['payment_status'] = $paymentData['payment_status'] ?? 'cho_thanh_toan';
        } else {
            $justPaid = true;
            $paymentData['payment_status'] = 'cho_thanh_toan';
            $paymentData['ghi_chu_thanh_toan'] = $demoNote;
            try {
                $auditTbl = $conn->query("SHOW TABLES LIKE 'nhat_ky_hoat_dong'");
                if ($auditTbl && $auditTbl->num_rows > 0) {
                    $aName = (string) ($_SESSION['account']['name'] ?? $paymentData['ten_khach_hang']);
                    $aIp = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
                    $aDetail = $demoNote . ' · Đơn ' . $orderCode . ' · ' . number_format((float) $paymentData['thanh_tien'], 0, ',', '.') . 'đ';
                    $aStmt = $conn->prepare(
                        "INSERT INTO nhat_ky_hoat_dong (ma_nguoi_dung, ten_nguoi_dung, hanh_dong, doi_tuong, ma_doi_tuong, chi_tiet, dia_chi_ip)
                         VALUES (?, ?, 'payment.customer_confirm', 'dat_ve', ?, ?, ?)"
                    );
                    $aStmt->bind_param('issss', $currentUserId, $aName, $orderCode, $aDetail, $aIp);
                    $aStmt->execute();
                    $aStmt->close();
                }
            } catch (Throwable $auditErr) {
                error_log('Customer payment audit log failed: ' . $auditErr->getMessage());
            }
        }
        $paymentData['phuong_thuc'] = $selectedMethod;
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
