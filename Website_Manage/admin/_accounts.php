<?php
declare(strict_types=1);
/*
 * Nghiệp vụ tài khoản dùng chung cho các trang nhân viên, tài xế và khách hàng:
 * kiểm tra dữ liệu, tạo tài khoản, đặt lại mật khẩu và khóa/mở khóa.
 * Mật khẩu luôn được băm bằng password_hash(); không lưu hoặc ghi log mật khẩu thô.
 */

require_once __DIR__ . '/_bootstrap.php';


/** Mã vai trò theo tên (quan_tri, nhan_vien, khach_hang, tai_xe). */
function admin_role_id(string $roleName): int
{
    static $cache = [];
    if (!isset($cache[$roleName])) {
        $cache[$roleName] = (int) admin_scalar('SELECT ma_vai_tro FROM vai_tro WHERE ten_vai_tro = ?', 's', [$roleName], 0);
    }
    if ($cache[$roleName] <= 0) {
        throw new RuntimeException('Chưa có vai trò "' . $roleName . '" trong bảng vai_tro.');
    }

    return $cache[$roleName];
}

/**
 * Chuẩn hóa và kiểm tra thông tin hồ sơ từ biểu mẫu.
 *
 * @return array{0:string,1:string,2:string,3:string} [họ tên, email, số điện thoại, địa chỉ]
 */
function admin_account_profile_input(bool $emailRequired = true): array
{
    $name = admin_post_string('ho_ten', 100);
    $email = mb_strtolower(admin_post_string('email', 150), 'UTF-8');
    $phone = preg_replace('/[\s.\-]/', '', admin_post_string('so_dien_thoai', 20)) ?? '';
    $address = admin_post_string('dia_chi', 255);

    if (mb_strlen($name, 'UTF-8') < 2) {
        throw new InvalidArgumentException('Họ tên phải có ít nhất 2 ký tự.');
    }
    if ($email === '' && $emailRequired) {
        throw new InvalidArgumentException('Email là bắt buộc vì dùng làm tên đăng nhập.');
    }
    if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new InvalidArgumentException('Email không hợp lệ.');
    }
    if ($phone !== '' && !admin_valid_phone($phone)) {
        throw new InvalidArgumentException('Số điện thoại không hợp lệ (9-11 chữ số).');
    }

    return [$name, $email, $phone, $address];
}

/** Mật khẩu hợp lệ: 8-72 ký tự (giới hạn của bcrypt). */
function admin_account_check_password(string $password): void
{
    if (strlen($password) < 8 || strlen($password) > 72) {
        throw new InvalidArgumentException('Mật khẩu phải dài từ 8 đến 72 ký tự.');
    }
}

/** Dịch lỗi trùng email của database thành thông báo dễ hiểu. */
function admin_account_rethrow(mysqli_sql_exception $exception): void
{
    if ((int) $exception->getCode() === 1062) {
        throw new InvalidArgumentException('Email này đã được dùng cho một tài khoản khác.');
    }
    throw $exception;
}

/** Tạo tài khoản mới; trả về mã người dùng. Ném InvalidArgumentException nếu dữ liệu sai hoặc trùng email. */
function admin_account_create(string $roleName, string $name, string $email, string $phone, string $address, string $password): int
{
    global $conn;
    admin_account_check_password($password);
    $roleId = admin_role_id($roleName);
    $hash = password_hash($password, PASSWORD_DEFAULT);
    try {
        admin_exec(
            "INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, dia_chi, trang_thai)
             VALUES (?, ?, NULLIF(?, ''), NULLIF(?, ''), ?, NULLIF(?, ''), 'hoat_dong')",
            'isssss',
            [$roleId, $name, $email, $phone, $hash, $address]
        );
    } catch (mysqli_sql_exception $exception) {
        admin_account_rethrow($exception);
    }

    return (int) $conn->insert_id;
}

/** Cập nhật hồ sơ của tài khoản thuộc đúng vai trò $roleName; trả về false nếu không tìm thấy. */
function admin_account_update_profile(int $userId, string $roleName, string $name, string $email, string $phone, string $address): bool
{
    $roleId = admin_role_id($roleName);
    if (!admin_fetch_one('SELECT ma_nguoi_dung FROM nguoi_dung WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?', 'ii', [$userId, $roleId])) {
        return false;
    }
    try {
        admin_exec(
            "UPDATE nguoi_dung SET ho_ten = ?, email = NULLIF(?, ''), so_dien_thoai = NULLIF(?, ''), dia_chi = NULLIF(?, '')
             WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?",
            'ssssii',
            [$name, $email, $phone, $address, $userId, $roleId]
        );
    } catch (mysqli_sql_exception $exception) {
        admin_account_rethrow($exception);
    }

    return true;
}

/** Đặt mật khẩu mới cho tài khoản thuộc vai trò $roleName; trả về false nếu không tìm thấy. */
function admin_account_set_password(int $userId, string $roleName, string $password): bool
{
    admin_account_check_password($password);
    $roleId = admin_role_id($roleName);
    if (!admin_fetch_one('SELECT ma_nguoi_dung FROM nguoi_dung WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?', 'ii', [$userId, $roleId])) {
        return false;
    }
    admin_exec('UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?', 'sii', [password_hash($password, PASSWORD_DEFAULT), $userId, $roleId]);

    return true;
}

/**
 * Khóa hoặc mở khóa tài khoản thuộc vai trò $roleName.
 * Trả về trạng thái mới ('tam_khoa' | 'hoat_dong') hoặc null nếu không tìm thấy.
 */
function admin_account_toggle_lock(int $userId, string $roleName): ?string
{
    $roleId = admin_role_id($roleName);
    $user = admin_fetch_one('SELECT trang_thai FROM nguoi_dung WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?', 'ii', [$userId, $roleId]);
    if (!$user) {
        return null;
    }
    $newStatus = $user['trang_thai'] === 'hoat_dong' ? 'tam_khoa' : 'hoat_dong';
    admin_exec('UPDATE nguoi_dung SET trang_thai = ? WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?', 'sii', [$newStatus, $userId, $roleId]);

    return $newStatus;
}
