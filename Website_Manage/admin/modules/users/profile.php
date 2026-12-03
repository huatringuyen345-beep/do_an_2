<?php
/*
 * Tài khoản cá nhân của admin/nhân viên đang đăng nhập: xem hồ sơ, cập nhật họ tên,
 * số điện thoại, địa chỉ và đổi mật khẩu (bắt buộc nhập đúng mật khẩu hiện tại).
 * Chỉ thao tác trên chính tài khoản trong phiên; không nhận mã người dùng từ biểu mẫu.
 * Email là tên đăng nhập nên chỉ admin đổi được ở trang Nhân viên & phân quyền.
 */

require_once __DIR__ . '/../../_accounts.php';
admin_require_staff();

$userId = (int) $_SESSION['account']['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    try {
        if ($action === 'save_profile') {
            $name = admin_post_string('ho_ten', 100);
            $phone = preg_replace('/[\s.\-]/', '', admin_post_string('so_dien_thoai', 20)) ?? '';
            $address = admin_post_string('dia_chi', 255);
            if (mb_strlen($name, 'UTF-8') < 2) {
                throw new InvalidArgumentException('Họ tên phải có ít nhất 2 ký tự.');
            }
            if ($phone !== '' && !admin_valid_phone($phone)) {
                throw new InvalidArgumentException('Số điện thoại không hợp lệ (9-11 chữ số).');
            }
            admin_exec("UPDATE nguoi_dung SET ho_ten = ?, so_dien_thoai = NULLIF(?, ''), dia_chi = NULLIF(?, '') WHERE ma_nguoi_dung = ?", 'sssi', [$name, $phone, $address, $userId]);
            $_SESSION['account']['name'] = $name;
            admin_log('profile.update', 'nguoi_dung', $userId, 'Cập nhật thông tin cá nhân');
            admin_flash('success', 'Đã cập nhật thông tin cá nhân.');
        } elseif ($action === 'change_password') {
            $current = (string) ($_POST['current_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');
            $hash = (string) admin_scalar('SELECT mat_khau FROM nguoi_dung WHERE ma_nguoi_dung = ?', 'i', [$userId], '');
            if ($hash === '' || !password_verify($current, $hash)) {
                throw new InvalidArgumentException('Mật khẩu hiện tại không đúng.');
            }
            if ($new !== $confirm) {
                throw new InvalidArgumentException('Mật khẩu nhập lại không khớp.');
            }
            if ($new === $current) {
                throw new InvalidArgumentException('Mật khẩu mới phải khác mật khẩu hiện tại.');
            }
            admin_account_check_password($new);
            admin_exec('UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ?', 'si', [password_hash($new, PASSWORD_DEFAULT), $userId]);
            session_regenerate_id(true);
            admin_log('profile.password', 'nguoi_dung', $userId, 'Đổi mật khẩu');
            admin_flash('success', 'Đã đổi mật khẩu.');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        admin_redirect('profile.php');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin profile update failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thay đổi. Vui lòng thử lại.';
    }
}

$profile = admin_fetch_one(
    "SELECT nd.ho_ten, nd.email, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai, nd.ngay_tao, vt.ten_vai_tro
     FROM nguoi_dung nd INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
     WHERE nd.ma_nguoi_dung = ? AND nd.trang_thai = 'hoat_dong' LIMIT 1",
    'i',
    [$userId]
);
if (!$profile) {
    http_response_code(404);
    exit('Không tìm thấy thông tin tài khoản.');
}
$form = $error !== '' && ($_POST['action'] ?? '') === 'save_profile'
    ? array_merge($profile, array_intersect_key($_POST, array_flip(['ho_ten', 'so_dien_thoai', 'dia_chi'])))
    : $profile;
$granted = admin_permissions();

$activePage = 'profile';
$pageTitle = 'Thông tin cá nhân';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Thông tin tài khoản</h2><p class="muted">Cập nhật hồ sơ của bạn và đổi mật khẩu.</p></div></div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card profile-card">
    <div class="profile-heading">
        <span class="avatar profile-avatar"><?= admin_e(mb_substr($profile['ho_ten'], 0, 1, 'UTF-8')) ?></span>
        <div><h2><?= admin_e($profile['ho_ten']) ?></h2><span class="status status-success"><?= admin_e(admin_role_label($profile['ten_vai_tro'])) ?></span></div>
    </div>
    <dl class="profile-details">
        <div><dt>Email (tên đăng nhập)</dt><dd><?= admin_e($profile['email'] ?: 'Chưa cập nhật') ?></dd></div>
        <div><dt>Ngày tạo tài khoản</dt><dd><?= admin_e(date('d/m/Y H:i', strtotime($profile['ngay_tao']))) ?></dd></div>
        <div><dt>Quyền chức năng</dt><dd><?= admin_is_admin() ? 'Toàn quyền quản trị' : ($granted ? admin_e(implode(', ', array_map(static fn ($code) => ADMIN_PERMISSIONS[$code], $granted))) : 'Chưa được cấp quyền nào') ?></dd></div>
    </dl>
</section>

<section class="card">
    <div class="card-head"><h2>Cập nhật thông tin</h2></div>
    <form method="post" action="profile.php" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_profile">
        <div class="grid-3">
            <label>Họ tên<input name="ho_ten" maxlength="100" required value="<?= admin_e($form['ho_ten']) ?>"></label>
            <label>Số điện thoại<input name="so_dien_thoai" maxlength="20" value="<?= admin_e($form['so_dien_thoai']) ?>"></label>
            <label>Địa chỉ<input name="dia_chi" maxlength="255" value="<?= admin_e($form['dia_chi']) ?>"></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Lưu thông tin</button></div>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Đổi mật khẩu</h2></div>
    <form method="post" action="profile.php" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="change_password">
        <div class="grid-3">
            <label>Mật khẩu hiện tại<input type="password" name="current_password" autocomplete="current-password" required></label>
            <label>Mật khẩu mới (8-72 ký tự)<input type="password" name="new_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
            <label>Nhập lại mật khẩu mới<input type="password" name="confirm_password" autocomplete="new-password" minlength="8" maxlength="72" required></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Đổi mật khẩu</button></div>
    </form>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
