<?php
/*
 * Xu ly bieu mau lien he cua khach hang.
 * Kiem tra thong tin gui den va luu tin nhan vao co so du lieu neu co ket noi.
 */
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/LienHeModel.php';

$errors = [];
$wasSubmitted = false;

// Xử lý form liên hệ:
// - validate họ tên, số điện thoại, email và nội dung
// - lưu tin nhắn nếu dữ liệu hợp lệ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $personFullName = trim($_POST['ten'] ?? '');
    $phoneNumber = preg_replace('/[\s.\-]/', '', $_POST['sdt'] ?? '');
    $contactEmail = trim($_POST['email'] ?? '');
    $contactMessage = trim($_POST['noi_dung'] ?? '');

    if (mb_strlen($personFullName) < 2) $errors[] = 'Vui lòng nhập họ và tên.';
    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber))
        $errors[] = 'Số điện thoại chưa đúng. Ví dụ: 0912345678.';
    if ($contactEmail !== '' && !filter_var($contactEmail, FILTER_VALIDATE_EMAIL))
        $errors[] = 'Email chưa đúng định dạng.';
    if (mb_strlen($contactMessage) < 5)
        $errors[] = 'Vui lòng nhập nội dung cần liên hệ.';

    if (!$errors) {
        if (isset($conn) && $conn instanceof mysqli) {
            try {
                $userId = isset($_SESSION['account']['id']) ? (int)$_SESSION['account']['id'] : null;
            $model = new LienHeModel($conn);
            $model->guiLienHe(
                $userId,
                $personFullName,
                $contactEmail,
                $phoneNumber,
                'Tin nhắn liên hệ từ website',
                $contactMessage
            );
                $wasSubmitted = true;
            } catch (Throwable $dataErrors) {
                error_log("Lỗi khi lưu liên hệ vào cơ sở dữ liệu: " . $dataErrors->getMessage());
                $errors[] = 'Hệ thống chưa thể gửi tin nhắn lúc này. Vui lòng thử lại sau hoặc gọi hotline.';
            }
        } else {
            $errors[] = 'Không thể kết nối cơ sở dữ liệu để gửi tin nhắn.';
        }
    }
}
