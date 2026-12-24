<?php
/*
 * Xu ly tai khoan khach hang va xac thuc nhan vien:
 * dang nhap/dang ky, dang xuat qua POST, cap nhat ho so va doi mat khau.
 * Duoc nap tu cac trang tai khoan khach hang va cong dang nhap khu quan ly.
 */

require_once __DIR__ . '/../bootstrap.php';

$errors = [];
$successMessage = '';
$errorMessage = '';
$currentForm = $currentForm ?? ($_GET['mode'] ?? 'login');
if (!in_array($currentForm, ['login', 'register'], true)) {
    $currentForm = 'login';
}
$postLoginRedirect = customer_auth_next($_POST['next'] ?? $_GET['next'] ?? '');
$isStaffLogin = (($_POST['area'] ?? $_GET['area'] ?? '') === 'staff');
$passwordResetOpen = !empty($_SESSION['password_reset']['open']);
$passwordResetStep = $_SESSION['password_reset']['step'] ?? 'email';
$passwordResetRequest = null;

$account = $_SESSION['account'] ?? null;

// Doc va xoa thong bao tam trong phien.
if (!empty($_SESSION['account_flash'])) {
    if (!empty($_SESSION['account_flash']['success'])) {
        $successMessage = $_SESSION['account_flash']['success'];
    }
    if (!empty($_SESSION['account_flash']['error'])) {
        $errorMessage = $_SESSION['account_flash']['error'];
    }
    unset($_SESSION['account_flash']);
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Nap cau hinh ket noi co so du lieu.
require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/NguoiDungModel.php';
$userModel = isset($conn) && $conn instanceof mysqli
    ? new NguoiDungModel($conn)
    : null;

if ($passwordResetOpen && $passwordResetStep === 'verify' && $userModel !== null) {
    $passwordResetRequest = $userModel->findApprovedPasswordResetRequest(
        (string) ($_SESSION['password_reset']['email'] ?? '')
    );
}

$requestMethod = $_SERVER['REQUEST_METHOD'] ?? 'GET';
// Xử lý toàn bộ hành động xác thực của khách hàng và nhân viên:
// - đăng nhập
// - đăng ký
// - đăng xuất
// - cập nhật hồ sơ
// - đổi mật khẩu
if ($requestMethod === 'POST') {
    $action = is_string($_POST['action'] ?? null) ? trim($_POST['action']) : '';

    if (!csrf_verify($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Phiên làm việc đã hết hạn hoặc mã bảo mật không khớp. Vui lòng thử lại.';
    } elseif ($action === 'logout') {
        unset(
            $_SESSION['account'],
            $_SESSION['my_bookings'],
            $_SESSION['booking_result'],
            $_SESSION['service_booking_flash'],
            $_SESSION['recruitment_flash'],
            $_SESSION['contact_flash']
        );
        if (!headers_sent()) {
            session_regenerate_id(true);
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['account_flash'] = ['success' => 'Bạn đã đăng xuất tài khoản an toàn thành công.'];
            $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
            $staffLoginUrl = strpos($scriptName, '/Website_Manage/admin/') !== false
                ? 'login.php'
                : '../../Website_Manage/admin/login.php';
            header('Location: ' . ($isStaffLogin ? $staffLoginUrl : 'Index.php'), true, 303);
            exit;
        } else {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            $_SESSION['account_flash'] = ['success' => 'Bạn đã đăng xuất tài khoản an toàn thành công.'];
        }
    } elseif ($action === 'forgot_request') {
        $enteredEmail = mb_strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''), 'UTF-8');
        if ($enteredEmail === '' || !filter_var($enteredEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Vui lòng nhập địa chỉ email hợp lệ.';
        }

        if (!$errors) {
            $_SESSION['password_reset'] = [
                'open' => true,
                'step' => 'email',
                'email' => '',
            ];

            if ($userModel !== null) {
                try {
                    $resetUser = $userModel->findPasswordResetUser($enteredEmail, $isStaffLogin ? 'staff' : 'customer');
                    if ($resetUser) {
                        $userModel->createPasswordResetRequest((int) $resetUser['ma_nguoi_dung'], $enteredEmail);
                        $_SESSION['password_reset'] = [
                            'open' => true,
                            'step' => 'verify',
                            'email' => $enteredEmail,
                            'user_id' => (int) $resetUser['ma_nguoi_dung'],
                            'waiting_approval' => true,
                        ];
                        $successMessage = 'Yêu cầu đã gửi. Vui lòng chờ quản trị xác nhận trước khi nhận mã.';
                    } else {
                        $successMessage = 'Nếu email thuộc tài khoản hợp lệ, mã xác nhận sẽ được gửi đến hộp thư của bạn.';
                    }
                } catch (Throwable $dataErrors) {
                    error_log('Lỗi tạo mã đặt lại mật khẩu: ' . $dataErrors->getMessage());
                    $errors[] = 'Chưa cấu hình SMTP hoặc máy chủ email không phản hồi. Vui lòng liên hệ quản trị viên cấu hình email.';
                }
            } else {
                $errors[] = 'Không thể kết nối cơ sở dữ liệu. Vui lòng khởi động MySQL trong XAMPP.';
            }
        }
        $passwordResetOpen = !empty($_SESSION['password_reset']['open']);
        $passwordResetStep = $_SESSION['password_reset']['step'] ?? 'email';
    } elseif ($action === 'forgot_verify') {
        $code = trim(is_string($_POST['code'] ?? null) ? $_POST['code'] : '');
        $resetState = $_SESSION['password_reset'] ?? null;

        if (!$resetState || ($resetState['step'] ?? '') !== 'verify') {
            $errors[] = 'Phiên đặt lại mật khẩu đã hết hạn. Vui lòng yêu cầu mã mới.';
        } elseif (!preg_match('/^\d{6}$/', $code)) {
            $errors[] = 'Vui lòng nhập đủ mã xác nhận 6 số.';
        } else {
            $approvedRequest = $userModel !== null
                ? $userModel->findApprovedPasswordResetRequest((string) ($resetState['email'] ?? ''))
                : null;

            if (!$approvedRequest) {
                $errors[] = 'Yêu cầu chưa được quản trị xác nhận. Vui lòng chờ quản trị duyệt.';
            } elseif (strtotime((string) $approvedRequest['han_het_han']) < time()) {
                $_SESSION['password_reset']['step'] = 'email';
                $errors[] = 'Mã xác nhận đã hết hạn. Vui lòng gửi yêu cầu mới.';
            } elseif ((int) $approvedRequest['so_lan_nhap'] >= 5) {
                $_SESSION['password_reset']['step'] = 'email';
                $errors[] = 'Bạn đã nhập sai quá 5 lần. Vui lòng gửi yêu cầu mới.';
            } else {
                $codeMatches = $approvedRequest['ma_xac_nhan_demo'] !== null
                    ? hash_equals((string) $approvedRequest['ma_xac_nhan_demo'], $code)
                    : password_verify($code, (string) $approvedRequest['ma_xac_nhan_hash']);

                if (!$codeMatches) {
                    $userModel->incrementResetRequestAttempts((int) $approvedRequest['ma_yeu_cau']);
                    $errors[] = 'Mã xác nhận không chính xác.';
                } else {
                    $userModel->markResetRequestVerified((int) $approvedRequest['ma_yeu_cau']);
                    $_SESSION['password_reset']['step'] = 'reset';
                    $_SESSION['password_reset']['verified'] = true;
                    $_SESSION['password_reset']['request_id'] = (int) $approvedRequest['ma_yeu_cau'];
                    $_SESSION['password_reset']['user_id'] = (int) $approvedRequest['ma_nguoi_dung'];
                    $passwordResetOpen = true;
                    $passwordResetStep = 'reset';
                    $successMessage = 'Mã xác nhận chính xác. Hãy nhập mật khẩu mới.';
                }
            }
        }

        $passwordResetOpen = !empty($_SESSION['password_reset']['open']);
        $passwordResetStep = $_SESSION['password_reset']['step'] ?? 'email';
    } elseif ($action === 'forgot_reset') {
        $resetState = $_SESSION['password_reset'] ?? null;
        $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        if (!$resetState || ($resetState['step'] ?? '') !== 'reset' || empty($resetState['verified'])) {
            $errors[] = 'Phiên đặt lại mật khẩu không hợp lệ. Vui lòng bắt đầu lại.';
        } else {
            $resetRequest = $userModel !== null
                ? $userModel->findPasswordResetRequestById((int) ($resetState['request_id'] ?? 0))
                : null;
            if (
                !$resetRequest
                || ($resetRequest['trang_thai'] ?? '') !== 'da_xac_nhan'
                || strtotime((string) ($resetRequest['han_het_han'] ?? '')) < time()
            ) {
                $_SESSION['password_reset'] = ['open' => true, 'step' => 'email', 'email' => ''];
                $errors[] = 'Phiên đặt lại mật khẩu đã hết hạn hoặc không hợp lệ. Vui lòng gửi yêu cầu mới.';
            } elseif (strlen($newPassword) < 8) {
                $errors[] = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
            } elseif ($newPassword !== $confirmPassword) {
                $errors[] = 'Mật khẩu xác nhận không khớp.';
            } elseif ($userModel !== null) {
                try {
                    $userId = (int) $resetState['user_id'];
                    $userModel->updatePasswordHash($userId, password_hash($newPassword, PASSWORD_DEFAULT));
                    $userModel->markResetRequestUpdated((int) ($resetState['request_id'] ?? 0));
                    unset($_SESSION['password_reset']);
                    $_SESSION['account_flash'] = ['success' => 'Đặt lại mật khẩu thành công. Bạn có thể đăng nhập bằng mật khẩu mới.'];
                    if (!headers_sent()) {
                        $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
                        $redirect = strpos($scriptName, '/Website_Manage/admin/') !== false
                            ? 'login.php'
                            : 'Login.php';
                        header('Location: ' . $redirect, true, 303);
                        exit;
                    }
                } catch (Throwable $dataErrors) {
                    error_log('Lỗi đặt lại mật khẩu: ' . $dataErrors->getMessage());
                    $errors[] = 'Không thể đặt lại mật khẩu lúc này. Vui lòng thử lại.';
                }
            }
        }

        $passwordResetOpen = !empty($_SESSION['password_reset']['open']);
        $passwordResetStep = $_SESSION['password_reset']['step'] ?? 'email';
    } elseif ($action === 'login') {
        $currentForm = 'login';
        $enteredEmail = mb_strtolower(trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : ''), 'UTF-8');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';

        if ($enteredEmail === '' || !filter_var($enteredEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Vui lòng nhập địa chỉ email hợp lệ.';
        }
        if ($password === '') {
            $errors[] = 'Vui lòng nhập mật khẩu của bạn.';
        }

        if (!$errors) {
            $foundUser = null;
            if ($userModel !== null) {
                try {
                    $foundUser = $userModel->findForAuthentication($enteredEmail);
                } catch (Throwable $dataErrors) {
                    error_log('Lỗi cơ sở dữ liệu khi đăng nhập: ' . $dataErrors->getMessage());
                }
            }

            $isPasswordValid = false;
            if ($foundUser) {
                $storedPassword = (string) $foundUser['mat_khau'];
                $isPasswordValid = password_verify($password, $storedPassword);

                if (!$isPasswordValid && hash_equals($storedPassword, $password)) {
                    try {
                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        $userId = (int) $foundUser['ma_nguoi_dung'];
                        $userModel->updateLegacyPassword($userId, $storedPassword, $passwordHash);
                        $isPasswordValid = true;
                    } catch (Throwable $dataErrors) {
                        error_log('Lỗi nâng cấp mật khẩu cũ: ' . $dataErrors->getMessage());
                        $errors[] = 'Không thể cập nhật bảo mật tài khoản lúc này. Vui lòng thử lại sau.';
                    }
                }
            }

            $isStaff = $foundUser && in_array(
                $foundUser['ten_vai_tro'],
                ['quan_tri', 'nhan_vien', 'dieu_hanh', 'phong_ve', 'logistics', 'marketing'],
                true
            );
            if (!$foundUser || !$isPasswordValid) {
                if (!$errors) {
                    $errors[] = 'Email hoặc mật khẩu không chính xác. Vui lòng kiểm tra lại.';
                }
            } elseif ($foundUser['trang_thai'] !== 'hoat_dong') {
                $errors[] = 'Tài khoản của bạn hiện đang bị tạm khóa. Vui lòng liên hệ hotline để được hỗ trợ.';
            } elseif ($isStaffLogin && !$isStaff) {
                $errors[] = 'Tài khoản này không có quyền truy cập khu vực nhân viên.';
            } elseif (!$isStaffLogin && $isStaff) {
                $errors[] = 'Tài khoản nhân viên vui lòng đăng nhập tại khu vực quản lý.';
            } else {
                unset(
                    $_SESSION['my_bookings'],
                    $_SESSION['booking_result'],
                    $_SESSION['service_booking_flash'],
                    $_SESSION['recruitment_flash'],
                    $_SESSION['contact_flash']
                );
                unset($_SESSION['admin_preview_role']);
                $_SESSION['account'] = [
                    'id'      => (int)$foundUser['ma_nguoi_dung'],
                    'name'    => $foundUser['ho_ten'],
                    'email'   => $foundUser['email'],
                    'phone'   => $foundUser['so_dien_thoai'] ?? '',
                    'address' => $foundUser['dia_chi'] ?? '',
                    'role'    => $foundUser['ten_vai_tro'],
                ];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                $_SESSION['account_flash'] = ['success' => 'Đăng nhập thành công! Chào mừng ' . $foundUser['ho_ten'] . ' quay trở lại.'];
                if (!headers_sent()) {
                    session_regenerate_id(true);
                    $scriptName = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
                    $staffHome = strpos($scriptName, '/Website_Manage/admin/') !== false
                        ? 'index.php'
                        : '../../Website_Manage/admin/index.php';
                    $redirectTarget = $isStaff ? $staffHome : $postLoginRedirect;
                    header('Location: ' . $redirectTarget, true, 303);
                    exit;
                }
            }
        }
    } elseif ($action === 'register') {
        if ($isStaffLogin) {
            $errors[] = 'Nhân viên không thể tự đăng ký tài khoản khu vực quản lý.';
        }
        $currentForm = 'register';
        $personFullName = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
        $enteredEmail = trim(is_string($_POST['email'] ?? null) ? $_POST['email'] : '');
        $phoneNumber = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
        $phoneNumber = preg_replace('/[\s.\-]/', '', $phoneNumber);
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

        if (mb_strlen($personFullName) < 2 || mb_strlen($personFullName) > 100) {
            $errors[] = 'Họ và tên phải có từ 2 đến 100 ký tự.';
        }
        if ($enteredEmail === '' || !filter_var($enteredEmail, FILTER_VALIDATE_EMAIL) || strlen($enteredEmail) > 150) {
            $errors[] = 'Vui lòng nhập địa chỉ email hợp lệ (tối đa 150 ký tự).';
        }
        if ($phoneNumber !== '' && !preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber)) {
            $errors[] = 'Số điện thoại không hợp lệ. Ví dụ: 0912345678.';
        }
        if (strlen($password) < 8) {
            $errors[] = 'Mật khẩu phải có ít nhất 8 ký tự để đảm bảo an toàn.';
        }
        if ($password !== $confirmPassword) {
            $errors[] = 'Mật khẩu xác nhận không khớp với mật khẩu đã nhập.';
        }

        if (!$errors) {
            if ($userModel !== null) {
                try {
                    if ($userModel->emailExists($enteredEmail)) {
                        $errors[] = 'Địa chỉ email này đã được sử dụng. Vui lòng đăng nhập hoặc dùng email khác.';
                    } else {
                        $roleId = $userModel->findRoleId('khach_hang');
                        $roleId = $roleId === null ? 3 : $roleId;

                        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                        $newUserId = $userModel->createCustomer(
                            $roleId,
                            $personFullName,
                            $enteredEmail,
                            $phoneNumber,
                            $passwordHash
                        );

                        unset(
                            $_SESSION['my_bookings'],
                            $_SESSION['booking_result'],
                            $_SESSION['service_booking_flash'],
                            $_SESSION['recruitment_flash'],
                            $_SESSION['contact_flash']
                        );
                        $_SESSION['account'] = [
                            'id'      => $newUserId,
                            'name'    => $personFullName,
                            'email'   => $enteredEmail,
                            'phone'   => $phoneNumber,
                            'address' => '',
                            'role'    => 'khach_hang',
                        ];
                        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
                        $_SESSION['account_flash'] = ['success' => 'Tạo tài khoản thành công! Bạn đã được đăng nhập tự động.'];
                        if (!headers_sent()) {
                            session_regenerate_id(true);
                            header('Location: ' . $postLoginRedirect, true, 303);
                            exit;
                        }
                    }
                } catch (Throwable $dataErrors) {
                    error_log('Lỗi cơ sở dữ liệu khi đăng ký: ' . $dataErrors->getMessage());
                    $errors[] = 'Không thể đăng ký lúc này. Vui lòng thử lại sau.';
                }
            } else {
                $errors[] = 'Không thể kết nối cơ sở dữ liệu. Vui lòng khởi động MySQL trong XAMPP.';
            }
        }
    } elseif ($action === 'update_profile') {
        if (!$account) {
            $errors[] = 'Bạn cần đăng nhập để cập nhật thông tin.';
        } else {
            $personFullName = trim(is_string($_POST['name'] ?? null) ? $_POST['name'] : '');
            $phoneNumber = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
            $phoneNumber = preg_replace('/[\s.\-]/', '', $phoneNumber);
            $customerAddress = trim(is_string($_POST['address'] ?? null) ? $_POST['address'] : '');

            if (mb_strlen($personFullName) < 2 || mb_strlen($personFullName) > 100) {
                $errors[] = 'Họ và tên phải có từ 2 đến 100 ký tự.';
            }
            if ($phoneNumber !== '' && !preg_match('/^(0|\+84)\d{9,10}$/', $phoneNumber)) {
                $errors[] = 'Số điện thoại không hợp lệ.';
            }

            if (!$errors) {
                if ($userModel !== null) {
                    try {
                        $userId = (int)$account['id'];
                        $userModel->updateProfile($userId, $personFullName, $phoneNumber, $customerAddress);

                        $_SESSION['account']['name'] = $personFullName;
                        $_SESSION['account']['phone'] = $phoneNumber;
                        $_SESSION['account']['address'] = $customerAddress;
                        $_SESSION['account_flash'] = ['success' => 'Thông tin cá nhân đã được cập nhật thành công!'];
                        if (!headers_sent()) {
                            header('Location: TaiKhoan.php', true, 303);
                            exit;
                        }
                    } catch (Throwable $dataErrors) {
                        error_log('Lỗi cập nhật hồ sơ: ' . $dataErrors->getMessage());
                        $errors[] = 'Lỗi cập nhật dữ liệu. Vui lòng thử lại.';
                    }
                }
            }
        }
    } elseif ($action === 'change_password') {
        if (!$account) {
            $errors[] = 'Bạn cần đăng nhập để đổi mật khẩu.';
        } else {
            $currentPassword = is_string($_POST['old_password'] ?? null) ? $_POST['old_password'] : '';
            $newPassword = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
            $confirmPassword = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';

            if (strlen($newPassword) < 8) {
                $errors[] = 'Mật khẩu mới phải có ít nhất 8 ký tự.';
            }
            if ($newPassword !== $confirmPassword) {
                $errors[] = 'Mật khẩu mới xác nhận không khớp.';
            }

            if (!$errors && $userModel !== null) {
                try {
                    $userId = (int)$account['id'];
                    $storedPassword = $userModel->findPasswordHash($userId);

                    if (!$storedPassword || !password_verify($currentPassword, $storedPassword)) {
                        $errors[] = 'Mật khẩu hiện tại không chính xác.';
                    } else {
                        $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                        $userModel->updatePasswordHash($userId, $newPasswordHash);

                        $_SESSION['account_flash'] = ['success' => 'Đổi mật khẩu thành công!'];
                        if (!headers_sent()) {
                            header('Location: TaiKhoan.php?tab=mat-khau', true, 303);
                            exit;
                        }
                    }
                } catch (Throwable $dataErrors) {
                    error_log('Lỗi hệ thống khi đổi mật khẩu: ' . $dataErrors->getMessage());
                    $errors[] = 'Lỗi hệ thống khi đổi mật khẩu. Vui lòng thử lại.';
                }
            }
        }
    }

    if ($errors) {
        $errorMessage = implode(' ', $errors);
    }
}

$account = $_SESSION['account'] ?? null;
