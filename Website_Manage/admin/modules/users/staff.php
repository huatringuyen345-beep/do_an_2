<?php
/*
 * Nhân viên và phân quyền (chỉ admin): tạo/sửa tài khoản nhân viên, khóa/mở khóa,
 * đặt lại mật khẩu và bật/tắt quyền từng chức năng.
 *
 * Quy định: nhân viên không tự đổi quyền hay cấp quyền cho người khác - trang này
 * chỉ mở cho vai trò quan_tri và được kiểm tra ở phía máy chủ ở mọi thao tác.
 */

require_once __DIR__ . '/../../_accounts.php';
admin_require_staff();
admin_require_admin();

$error = '';
$staffRoleId = admin_role_id('nhan_vien');
$adminRoleId = admin_role_id('quan_tri');
$hasPermissionTable = admin_table_exists('quyen_nguoi_dung');
$editId = admin_int($_GET['edit'] ?? 0);

/** Lấy tập quyền hợp lệ từ biểu mẫu (bỏ mọi mã không có trong danh mục). */
function staff_posted_permissions(): array
{
    $posted = $_POST['permissions'] ?? [];
    if (!is_array($posted)) {
        return [];
    }

    return array_values(array_intersect(array_keys(ADMIN_PERMISSIONS), array_map('strval', $posted)));
}

/** Thay toàn bộ quyền của một nhân viên bằng $permissions (gọi trong transaction). */
function staff_replace_permissions(int $userId, array $permissions): void
{
    admin_exec('DELETE FROM quyen_nguoi_dung WHERE ma_nguoi_dung = ?', 'i', [$userId]);
    $grantor = (int) $_SESSION['account']['id'];
    foreach ($permissions as $permission) {
        admin_exec('INSERT INTO quyen_nguoi_dung (ma_nguoi_dung, ma_quyen, ma_nguoi_cap) VALUES (?, ?, ?)', 'isi', [$userId, $permission, $grantor]);
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $targetId = admin_int($_POST['user_id'] ?? 0);
    try {
        if (!$hasPermissionTable && in_array($action, ['create_staff', 'save_permissions'], true)) {
            throw new InvalidArgumentException('Chưa chạy migration 009 nên chưa thể lưu phân quyền.');
        }
        if ($action === 'create_staff') {
            [$name, $email, $phone, $address] = admin_account_profile_input();
            $password = admin_post_string('password', 72);
            $generated = $password === '';
            if ($generated) {
                $password = admin_random_password();
            }
            $permissions = staff_posted_permissions();
            $conn->begin_transaction();
            try {
                $newId = admin_account_create('nhan_vien', $name, $email, $phone, $address, $password);
                staff_replace_permissions($newId, $permissions);
                $conn->commit();
            } catch (Throwable $inner) {
                $conn->rollback();
                throw $inner;
            }
            admin_log('staff.create', 'nguoi_dung', $newId, 'Tạo nhân viên ' . $email . '; quyền: ' . implode(',', $permissions));
            admin_flash('success', 'Đã tạo nhân viên ' . $name . '.' . ($generated ? ' Mật khẩu tạm (chỉ hiện một lần, hãy gửi riêng cho nhân viên): ' . $password : ''));
        } elseif ($action === 'save_staff') {
            [$name, $email, $phone, $address] = admin_account_profile_input();
            if (!admin_account_update_profile($targetId, 'nhan_vien', $name, $email, $phone, $address)) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
            }
            admin_log('staff.update', 'nguoi_dung', $targetId, 'Cập nhật hồ sơ ' . $email);
            admin_flash('success', 'Đã cập nhật hồ sơ nhân viên.');
        } elseif ($action === 'save_permissions') {
            if (!admin_fetch_one('SELECT ma_nguoi_dung FROM nguoi_dung WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?', 'ii', [$targetId, $staffRoleId])) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
            }
            $permissions = staff_posted_permissions();
            $conn->begin_transaction();
            try {
                staff_replace_permissions($targetId, $permissions);
                $conn->commit();
            } catch (Throwable $inner) {
                $conn->rollback();
                throw $inner;
            }
            admin_log('staff.permissions', 'nguoi_dung', $targetId, 'Quyền mới: ' . ($permissions ? implode(',', $permissions) : '(không có)'));
            admin_flash('success', 'Đã lưu phân quyền. Hiệu lực ngay ở lần thao tác tiếp theo của nhân viên.');
        } elseif ($action === 'toggle_lock') {
            $newStatus = admin_account_toggle_lock($targetId, 'nhan_vien');
            if ($newStatus === null) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
            }
            admin_log($newStatus === 'tam_khoa' ? 'staff.lock' : 'staff.unlock', 'nguoi_dung', $targetId);
            admin_flash('success', $newStatus === 'tam_khoa' ? 'Đã khóa tài khoản. Nhân viên sẽ bị chặn ngay ở thao tác kế tiếp.' : 'Đã mở khóa tài khoản.');
        } elseif ($action === 'reset_password') {
            $password = admin_post_string('password', 72);
            $generated = $password === '';
            if ($generated) {
                $password = admin_random_password();
            }
            if (!admin_account_set_password($targetId, 'nhan_vien', $password)) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
            }
            admin_log('staff.reset_password', 'nguoi_dung', $targetId);
            admin_flash('success', 'Đã đặt lại mật khẩu.' . ($generated ? ' Mật khẩu tạm (chỉ hiện một lần): ' . $password : ''));
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        admin_redirect($action === 'create_staff' || $action === 'toggle_lock' ? 'staff.php' : 'staff.php?edit=' . $targetId);
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $editId = $targetId ?: $editId;
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin staff operation failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thay đổi. Vui lòng kiểm tra dữ liệu rồi thử lại.';
    }
}

$accounts = admin_fetch_all(
    "SELECT nd.ma_nguoi_dung, nd.ma_vai_tro, nd.ho_ten, nd.email, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai, vt.ten_vai_tro
     FROM nguoi_dung nd INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
     WHERE nd.ma_vai_tro IN (?, ?)
     ORDER BY nd.ma_vai_tro, nd.ho_ten",
    'ii',
    [$adminRoleId, $staffRoleId]
);
$permissionsByUser = [];
if ($hasPermissionTable) {
    foreach (admin_fetch_all('SELECT ma_nguoi_dung, ma_quyen FROM quyen_nguoi_dung') as $row) {
        $permissionsByUser[(int) $row['ma_nguoi_dung']][] = $row['ma_quyen'];
    }
}
$editStaff = null;
if ($editId) {
    foreach ($accounts as $account) {
        if ((int) $account['ma_nguoi_dung'] === $editId && (int) $account['ma_vai_tro'] === $staffRoleId) {
            $editStaff = $account;
        }
    }
}
$editGranted = $editStaff ? ($permissionsByUser[$editId] ?? []) : [];
$formGranted = $_SERVER['REQUEST_METHOD'] === 'POST' && $error !== '' ? staff_posted_permissions() : $editGranted;

$activePage = 'staff';
$pageTitle = 'Nhân viên & phân quyền';
require __DIR__ . '/../../../includes/header.php';

/** In nhóm checkbox quyền; $granted là các mã đang được cấp. */
function staff_permission_fields(array $granted, bool $disabled = false): void
{
    echo '<div class="perm-grid">';
    foreach (ADMIN_PERMISSIONS as $code => $label) {
        echo '<label class="check"><input type="checkbox" name="permissions[]" value="' . admin_e($code) . '"'
            . (in_array($code, $granted, true) ? ' checked' : '') . ($disabled ? ' disabled' : '') . '> ' . admin_e($label) . '</label>';
    }
    echo '</div>';
}

/** In các nút áp dụng nhanh nhóm quyền theo vị trí. */
function staff_preset_buttons(): void
{
    echo '<div class="pill-row no-print">';
    foreach (ADMIN_POSITION_PRESETS as $key => $preset) {
        echo '<button class="button button-light button-small" type="button" data-preset="' . admin_e(json_encode($preset['permissions'])) . '">' . admin_e($preset['label']) . '</button>';
    }
    echo '<button class="button button-light button-small" type="button" data-preset="[]">Bỏ chọn hết</button></div>';
}
?>
<div class="page-intro"><div><h2>Tài khoản quản lý</h2><p class="muted">Chỉ admin được tạo nhân viên và bật/tắt quyền. Quyền được kiểm tra ở máy chủ, thu hồi có hiệu lực ngay.</p></div></div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card">
    <div class="card-head"><h2>Danh sách tài khoản</h2><span class="status"><?= count($accounts) ?> tài khoản</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Họ tên</th><th>Liên hệ</th><th>Vai trò</th><th>Quyền chức năng</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($accounts as $account): $uid = (int) $account['ma_nguoi_dung']; $isStaff = (int) $account['ma_vai_tro'] === $staffRoleId; ?>
            <tr>
                <td><strong><?= admin_e($account['ho_ten']) ?></strong></td>
                <td><?= admin_e($account['email'] ?: '—') ?><br><span class="muted small"><?= admin_e($account['so_dien_thoai'] ?: '—') ?></span></td>
                <td><?= admin_e(admin_role_label($account['ten_vai_tro'])) ?></td>
                <td><?= $isStaff ? count($permissionsByUser[$uid] ?? []) . ' / ' . count(ADMIN_PERMISSIONS) . ' quyền' : 'Toàn quyền' ?></td>
                <td><span class="<?= admin_e(admin_status_class($account['trang_thai'])) ?>"><?= admin_e(admin_status_label($account['trang_thai'])) ?></span></td>
                <td>
                    <?php if ($isStaff): ?>
                        <div class="inline-form">
                            <a class="button button-light button-small" href="staff.php?edit=<?= $uid ?>#edit">Sửa &amp; phân quyền</a>
                            <form method="post" action="staff.php" onsubmit="return confirm('<?= $account['trang_thai'] === 'hoat_dong' ? 'Khóa tài khoản này?' : 'Mở khóa tài khoản này?' ?>');">
                                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="toggle_lock"><input type="hidden" name="user_id" value="<?= $uid ?>">
                                <button class="button <?= $account['trang_thai'] === 'hoat_dong' ? 'button-danger' : 'button-light' ?> button-small" type="submit"><?= $account['trang_thai'] === 'hoat_dong' ? 'Khóa' : 'Mở khóa' ?></button>
                            </form>
                            <a class="button button-light button-small" href="<?= admin_e(admin_url('modules/audit/audit.php?user=' . $uid)) ?>">Lịch sử</a>
                        </div>
                    <?php else: ?>
                        <span class="muted small">Không chỉnh ở đây</span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<?php if ($editStaff): ?>
<section class="card" id="edit">
    <div class="card-head"><h2>Sửa nhân viên: <?= admin_e($editStaff['ho_ten']) ?></h2><a class="button button-light button-small" href="staff.php">Đóng</a></div>
    <form method="post" action="staff.php?edit=<?= $editId ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_staff"><input type="hidden" name="user_id" value="<?= $editId ?>">
        <div class="grid-3">
            <label>Họ tên<input name="ho_ten" maxlength="100" required value="<?= admin_e($editStaff['ho_ten']) ?>"></label>
            <label>Email (tên đăng nhập)<input type="email" name="email" maxlength="150" required value="<?= admin_e($editStaff['email']) ?>"></label>
            <label>Số điện thoại<input name="so_dien_thoai" maxlength="20" value="<?= admin_e($editStaff['so_dien_thoai']) ?>"></label>
            <label>Địa chỉ<input name="dia_chi" maxlength="255" value="<?= admin_e($editStaff['dia_chi']) ?>"></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Lưu hồ sơ</button></div>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Phân quyền chức năng</h2></div>
    <?php if (!$hasPermissionTable): ?>
        <div class="notice notice-error">Cần chạy migration 009 trước khi phân quyền.</div>
    <?php else: ?>
    <form method="post" action="staff.php?edit=<?= $editId ?>" class="stack-form" data-perm-form>
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_permissions"><input type="hidden" name="user_id" value="<?= $editId ?>">
        <p class="muted small">Áp dụng nhanh theo vị trí rồi chỉnh lại từng quyền nếu cần:</p>
        <?php staff_preset_buttons(); ?>
        <?php staff_permission_fields($formGranted); ?>
        <div class="form-actions"><button class="button button-primary" type="submit">Lưu phân quyền</button></div>
    </form>
    <?php endif; ?>
</section>

<section class="card">
    <div class="card-head"><h2>Đặt lại mật khẩu</h2></div>
    <form method="post" action="staff.php?edit=<?= $editId ?>" class="filter-form" onsubmit="return confirm('Đặt lại mật khẩu cho nhân viên này?');">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= $editId ?>">
        <div class="field grow"><label for="reset_pw">Mật khẩu mới (để trống để hệ thống tự tạo)</label><input id="reset_pw" type="text" name="password" maxlength="72" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự"></div>
        <button class="button button-danger" type="submit">Đặt lại mật khẩu</button>
    </form>
</section>
<?php else: ?>
<section class="card" id="create">
    <div class="card-head"><h2>Thêm nhân viên</h2></div>
    <form method="post" action="staff.php" class="stack-form" data-perm-form>
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="create_staff">
        <div class="grid-3">
            <label>Họ tên<input name="ho_ten" maxlength="100" required value="<?= admin_e($_POST['ho_ten'] ?? '') ?>"></label>
            <label>Email (tên đăng nhập)<input type="email" name="email" maxlength="150" required value="<?= admin_e($_POST['email'] ?? '') ?>"></label>
            <label>Số điện thoại<input name="so_dien_thoai" maxlength="20" value="<?= admin_e($_POST['so_dien_thoai'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="dia_chi" maxlength="255" value="<?= admin_e($_POST['dia_chi'] ?? '') ?>"></label>
            <label>Mật khẩu (để trống để hệ thống tự tạo)<input type="text" name="password" maxlength="72" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự"></label>
        </div>
        <p class="muted small">Quyền ban đầu - chọn nhanh theo vị trí rồi chỉnh lại:</p>
        <?php staff_preset_buttons(); ?>
        <?php staff_permission_fields($formGranted); ?>
        <div class="form-actions"><button class="button button-primary" type="submit">Tạo nhân viên</button></div>
    </form>
</section>
<?php endif; ?>
<script>
document.querySelectorAll('[data-perm-form]').forEach(function (form) {
    form.querySelectorAll('[data-preset]').forEach(function (button) {
        button.addEventListener('click', function () {
            var wanted = JSON.parse(button.getAttribute('data-preset'));
            form.querySelectorAll('input[name="permissions[]"]').forEach(function (box) {
                box.checked = wanted.indexOf(box.value) !== -1;
            });
        });
    });
});
</script>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
