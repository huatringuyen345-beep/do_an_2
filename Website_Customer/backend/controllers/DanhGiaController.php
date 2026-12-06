<?php
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/DanhGiaModel.php';

$reviewErrors = [];
$reviewSuccess = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && isset($_SESSION['review_flash'])) {
    $reviewSuccess = is_string($_SESSION['review_flash']) ? $_SESSION['review_flash'] : null;
    unset($_SESSION['review_flash']);
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $readPost = static function (string $key): string {
        return is_string($_POST[$key] ?? null) ? trim($_POST[$key]) : '';
    };

    $fullName = $readPost('ho_ten');
    $content = $readPost('noi_dung');
    $rating = filter_var($_POST['so_sao'] ?? null, FILTER_VALIDATE_INT);

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $reviewErrors[] = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
    }
    if ($readPost('website') !== '') {
        $reviewErrors[] = 'Không thể gửi đánh giá lúc này. Vui lòng tải lại trang và thử lại.';
    }
    if (mb_strlen($fullName) < 2 || mb_strlen($fullName) > 100) {
        $reviewErrors[] = 'Vui lòng nhập họ tên từ 2 đến 100 ký tự.';
    }
    if ($rating === false || $rating < 1 || $rating > 5) {
        $reviewErrors[] = 'Vui lòng chọn số sao từ 1 đến 5.';
    }
    if (mb_strlen($content) < 10 || mb_strlen($content) > 2000) {
        $reviewErrors[] = 'Nội dung đánh giá cần từ 10 đến 2.000 ký tự.';
    }
    if ((int) ($_SESSION['review_last_submit'] ?? 0) > time() - 60) {
        $reviewErrors[] = 'Vui lòng đợi một phút trước khi gửi đánh giá tiếp theo.';
    }

    if (!$reviewErrors && (!isset($conn) || !($conn instanceof mysqli))) {
        $reviewErrors[] = 'Chưa thể lưu đánh giá lúc này. Vui lòng thử lại sau.';
    }

    if (!$reviewErrors) {
        try {
            $userId = ($_SESSION['account']['role'] ?? '') === 'khach_hang'
                ? (int) ($_SESSION['account']['id'] ?? 0)
                : null;
            $userId = $userId > 0 ? $userId : null;
            $model = new DanhGiaModel($conn);
            $model->guiDanhGia($userId, $fullName, (int) $rating, $content);
            $_SESSION['review_last_submit'] = time();
            $_SESSION['review_flash'] = 'Cảm ơn bạn đã gửi đánh giá. Nội dung sẽ được hiển thị sau khi đội ngũ duyệt.';
            header('Location: DanhGia.php#gui-danh-gia', true, 303);
            exit;
        } catch (mysqli_sql_exception $databaseError) {
            error_log('Customer review submission failed: ' . $databaseError->getMessage());
            $reviewErrors[] = 'Không thể lưu đánh giá lúc này. Vui lòng thử lại sau.';
        }
    }
}
