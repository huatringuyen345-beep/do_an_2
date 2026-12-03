<?php
/*
 * Xu ly bieu mau ung tuyen cua khach hang.
 * Kiem tra thong tin lien he va vi tri ung tuyen duoc chon.
 */
require_once __DIR__ . '/../bootstrap.php';
// Xử lý hồ sơ ứng tuyển:
// - validate thông tin cá nhân
// - kiểm tra vị trí ứng tuyển có hợp lệ hay không
// - xác nhận hồ sơ đã được nhận
$errors = [];
$wasSubmitted = false;
$submittedPhone = '';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST' && isset($_SESSION['recruitment_flash'])) {
    $submittedPhone = is_string($_SESSION['recruitment_flash']) ? $_SESSION['recruitment_flash'] : '';
    unset($_SESSION['recruitment_flash']);
    $wasSubmitted = $submittedPhone !== '';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Phiên làm việc đã hết hạn. Vui lòng tải lại trang và thử lại.';
    }

    $personFullName = trim(
        $_POST['ten'] ?? ''
        );
    $phoneNumber = preg_replace('/[\s.\-]/', '', $_POST['sdt'] ?? '');
    $applicantEmail = trim($_POST['email'] ?? '');
    $jobApplicationId = $_POST['vi_tri'] ?? '';
    $validSeatPositions = array_column($jobs, 'ma');

    if (mb_strlen($personFullName) < 2)
        $errors[] = 'Vui lòng nhập họ và tên.';

    if (!preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber))
        $errors[] = 'Số điện thoại chưa đúng. Ví dụ: 0912345678.';

    if ($applicantEmail !== '' && !filter_var($applicantEmail, FILTER_VALIDATE_EMAIL))
        $errors[] = 'Email chưa đúng định dạng.';

    if (!in_array($jobApplicationId, $validSeatPositions, true))
        $errors[] = 'Vui lòng chọn vị trí ứng tuyển.';

    if (!$errors) {
        try {
            $model = new TuyenDungModel($conn);
            $model->luuHoSoUngTuyen(
                $jobApplicationId,
                $personFullName,
                $phoneNumber,
                $applicantEmail,
                trim($_POST['gioi_thieu'] ?? '')
            );
            $_SESSION['recruitment_flash'] = $phoneNumber;
            header('Location: TuyenDung.php#ung-tuyen', true, 303);
            exit;
        } catch (Throwable $error) {
            error_log('Recruitment application save failed: ' . $error->getMessage());
            $errors[] = 'Không thể lưu hồ sơ ứng tuyển lúc này. Vui lòng thử lại sau.';
        }
    }
}
