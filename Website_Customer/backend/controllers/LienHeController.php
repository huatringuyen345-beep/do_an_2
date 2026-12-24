<?php
/*
 * Xu ly bieu mau lien he cua khach hang.
 * Kiem tra thong tin gui den va luu tin nhan vao co so du lieu neu co ket noi.
 */
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/LienHeModel.php';

$errors = [];
$wasSubmitted = false;
$requestType = 'lien_he';
$contactFlash = $_SESSION['contact_flash'] ?? null;
unset($_SESSION['contact_flash']);
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && is_array($contactFlash)) {
    $currentPage = basename((string)($_SERVER['SCRIPT_NAME'] ?? ''));
    if (($contactFlash['page'] ?? '') === $currentPage) {
        $wasSubmitted = true;
        $requestType = (string)($contactFlash['request_type'] ?? 'lien_he');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $readPost = static function (string $key): string {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    };

    $requestType = $readPost('request_type');
    $personFullName = $readPost('ten');
    $contactEmail = $readPost('email');
    $phoneNumber = null;
    $contactMessage = $readPost('noi_dung');
    $contactTitle = '';

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
    }
    if (mb_strlen($personFullName) < 2 || mb_strlen($personFullName) > 100) {
        $errors[] = 'Vui lòng nhập họ và tên từ 2 đến 100 ký tự.';
    }
    if ($contactEmail !== '' && (!filter_var($contactEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($contactEmail) > 150)) {
        $errors[] = 'Email chưa đúng định dạng.';
    }

    if ($requestType === 'huy_ve') {
        $bookingCode = $readPost('ma_ve');
        $reason = $readPost('ly_do');
        $refundRequest = $readPost('yeu_cau_hoan_tien');
        $refundOptions = [
            'xem_xet' => 'Đề nghị xem xét hoàn tiền',
            'khong_yeu_cau' => 'Không yêu cầu hoàn tiền',
            'khong_ro' => 'Chưa rõ, mong được tư vấn',
        ];

        if ($bookingCode === '' || mb_strlen($bookingCode) > 60) {
            $errors[] = 'Vui lòng nhập mã vé hợp lệ.';
        } elseif (isset($_SESSION['account']['id']) && isset($conn) && $conn instanceof mysqli) {
            $bookingStmt = $conn->prepare(
                'SELECT ma_dat_ve_id, trang_thai
                 FROM dat_ve
                 WHERE ma_dat_ve = ? AND ma_nguoi_dung = ?
                 LIMIT 1'
            );
            $customerId = (int)$_SESSION['account']['id'];
            $bookingStmt->bind_param('si', $bookingCode, $customerId);
            $bookingStmt->execute();
            $ownedBooking = $bookingStmt->get_result()->fetch_assoc();
            $bookingStmt->close();
            if (!$ownedBooking) {
                $errors[] = 'Mã vé không thuộc tài khoản của bạn.';
            } elseif (in_array($ownedBooking['trang_thai'], ['da_huy', 'hoan_tien'], true)) {
                $errors[] = 'Vé này đã được hủy hoặc hoàn tiền.';
            }
        }
        if ($contactEmail === '') {
            $errors[] = 'Vui lòng nhập email để nhận phản hồi về yêu cầu.';
        }
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 3000) {
            $errors[] = 'Vui lòng nhập lý do hủy vé từ 5 đến 3.000 ký tự.';
        }
        if (mb_strlen($contactMessage) > 3000) {
            $errors[] = 'Thông tin bổ sung không được vượt quá 3.000 ký tự.';
        }
        if (!isset($refundOptions[$refundRequest])) {
            $errors[] = 'Vui lòng chọn phương án hoàn tiền mong muốn.';
        }

        $contactTitle = 'Yêu cầu hủy vé';
        if (isset($refundOptions[$refundRequest])) {
            $contactMessage = "Mã vé: {$bookingCode}\n"
                . "Phương án hoàn tiền: {$refundOptions[$refundRequest]}\n"
                . "Lý do hủy vé: {$reason}\n"
                . "Thông tin bổ sung: " . ($contactMessage !== '' ? $contactMessage : 'Không có');
        }
    } elseif ($requestType === 'lien_he') {
        $topics = [
            'dat_ve' => 'Hỗ trợ đặt vé',
            'dich_vu' => 'Hỏi về dịch vụ',
            'gop_y' => 'Góp ý chất lượng phục vụ',
            'khac' => 'Liên hệ khác',
        ];
        $topic = $readPost('chu_de');
        if (!isset($topics[$topic])) {
            $errors[] = 'Vui lòng chọn chủ đề liên hệ.';
        }
        if (mb_strlen($contactMessage) < 5 || mb_strlen($contactMessage) > 5000) {
            $errors[] = 'Vui lòng nhập nội dung từ 5 đến 5.000 ký tự.';
        }
        $contactTitle = $topics[$topic] ?? 'Liên hệ từ website';
    } else {
        $errors[] = 'Loại yêu cầu không hợp lệ.';
    }

    if (!$errors) {
        if (isset($conn) && $conn instanceof mysqli) {
            try {
                $userId = isset($_SESSION['account']['id']) ? (int)$_SESSION['account']['id'] : null;
                $model = new LienHeModel($conn);
                if ($model->guiLienHe(
                    $userId,
                    $personFullName,
                    $contactEmail,
                    $phoneNumber,
                    $contactTitle,
                    $contactMessage
                )) {
                    $redirectPage = $requestType === 'huy_ve' ? 'HoTro.php' : 'LienHe.php';
                    $_SESSION['contact_flash'] = [
                        'page' => $redirectPage,
                        'request_type' => $requestType,
                    ];
                    header('Location: ' . $redirectPage . ($requestType === 'huy_ve' ? '#yeu-cau-huy' : '#gui-tin'), true, 303);
                    exit;
                } else {
                    $errors[] = 'Hệ thống chưa thể gửi yêu cầu lúc này. Vui lòng thử lại sau.';
                }
            } catch (mysqli_sql_exception $dataErrors) {
                error_log("Lỗi khi lưu liên hệ vào cơ sở dữ liệu: " . $dataErrors->getMessage());
                $errors[] = 'Hệ thống chưa thể gửi yêu cầu lúc này. Vui lòng thử lại sau.';
            }
        } else {
            $errors[] = 'Không thể kết nối cơ sở dữ liệu để gửi yêu cầu.';
        }
    }
}
