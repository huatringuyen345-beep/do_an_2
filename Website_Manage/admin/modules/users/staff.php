<?php
/*
 * Quản lý tài khoản nhân viên: mỗi tài khoản được gán đúng một nhiệm vụ cố định.
 * Quyền của nhiệm vụ được kiểm tra ở máy chủ; chỉ admin được thay đổi phân công.
 */

require_once __DIR__ . '/../../_accounts.php';
admin_require_staff();
admin_require_admin();

$error = '';
$editId = admin_int($_GET['edit'] ?? 0);

function staff_managed_role_names(): array
{
    return array_merge(['nhan_vien'], array_keys(ADMIN_STAFF_ROLE_PERMISSIONS));
}

function staff_find_account(int $userId, bool $forUpdate = false): ?array
{
    $roles = staff_managed_role_names();
    $placeholders = implode(', ', array_fill(0, count($roles), '?'));
    $sql = "SELECT nd.ma_nguoi_dung, nd.ma_vai_tro, nd.ho_ten, nd.email, nd.so_dien_thoai, nd.dia_chi,
                   nd.trang_thai, vt.ten_vai_tro
            FROM nguoi_dung nd
            INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
            WHERE nd.ma_nguoi_dung = ? AND vt.ten_vai_tro IN ($placeholders)
            LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '');

    return admin_fetch_one($sql, 'i' . str_repeat('s', count($roles)), array_merge([$userId], $roles));
}

function staff_posted_role(): string
{
    $role = admin_post_string('role', 30);
    if (!isset(ADMIN_STAFF_ROLE_PERMISSIONS[$role])) {
        throw new InvalidArgumentException('Hãy chọn một nhiệm vụ hợp lệ cho nhân viên.');
    }

    return $role;
}

function staff_role_options(string $selected): void
{
    echo '<select name="role" required>';
    echo '<option value="" disabled' . ($selected === '' ? ' selected' : '') . '>Chọn nhiệm vụ</option>';
    foreach (ADMIN_STAFF_ROLE_PERMISSIONS as $role => $_permissions) {
        $isSelected = $role === $selected ? ' selected' : '';
        echo '<option value="' . admin_e($role) . '"' . $isSelected . '>'
            . admin_e(ADMIN_STAFF_ROLE_LABELS[$role] . ' — ' . ADMIN_STAFF_ROLE_DESCRIPTIONS[$role])
            . '</option>';
    }
    echo '</select>';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $targetId = admin_int($_POST['user_id'] ?? 0);

    try {
        if ($action === 'create_staff') {
            $role = staff_posted_role();
            [$name, $email, $phone, $address] = admin_account_profile_input();
            $password = admin_post_string('password', 72);
            $generated = $password === '';
            if ($generated) {
                $password = admin_random_password();
            }

            $newId = admin_account_create($role, $name, $email, $phone, $address, $password);
            admin_log('staff.create', 'nguoi_dung', $newId, 'Tạo nhân viên ' . $email . '; nhiệm vụ: ' . $role);
            admin_flash('success', 'Đã tạo tài khoản ' . ADMIN_STAFF_ROLE_LABELS[$role] . ' cho ' . $name . '.'
                . ($generated ? ' Mật khẩu tạm (chỉ hiện một lần, hãy gửi riêng cho nhân viên): ' . $password : ''));
        } elseif ($action === 'save_staff') {
            $role = staff_posted_role();
            [$name, $email, $phone, $address] = admin_account_profile_input();
            $conn->begin_transaction();
            try {
                $current = staff_find_account($targetId, true);
                if (!$current) {
                    throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
                }
                if (!admin_account_update_profile($targetId, $current['ten_vai_tro'], $name, $email, $phone, $address)) {
                    throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
                }

                if ($current['ten_vai_tro'] !== $role) {
                    admin_exec(
                        'UPDATE nguoi_dung SET ma_vai_tro = ? WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?',
                        'iii',
                        [admin_role_id($role), $targetId, (int) $current['ma_vai_tro']]
                    );
                }
                if (admin_table_exists('quyen_nguoi_dung')) {
                    admin_exec('DELETE FROM quyen_nguoi_dung WHERE ma_nguoi_dung = ?', 'i', [$targetId]);
                }
                $conn->commit();
            } catch (Throwable $inner) {
                $conn->rollback();
                throw $inner;
            }

            admin_log('staff.assignment', 'nguoi_dung', $targetId, 'Nhiệm vụ: ' . $current['ten_vai_tro'] . ' → ' . $role);
            admin_flash('success', 'Đã lưu hồ sơ và phân công ' . ADMIN_STAFF_ROLE_LABELS[$role] . '.');
        } elseif ($action === 'toggle_lock') {
            $staff = staff_find_account($targetId);
            if (!$staff) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
            }
            $newStatus = $staff['trang_thai'] === 'hoat_dong' ? 'tam_khoa' : 'hoat_dong';
            $affected = admin_exec(
                'UPDATE nguoi_dung SET trang_thai = ? WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?',
                'sii',
                [$newStatus, $targetId, (int) $staff['ma_vai_tro']]
            );
            if ($affected !== 1) {
                throw new RuntimeException('Tài khoản đã thay đổi đồng thời; hãy tải lại trang rồi thử lại.');
            }
            admin_log($newStatus === 'tam_khoa' ? 'staff.lock' : 'staff.unlock', 'nguoi_dung', $targetId);
            admin_flash('success', $newStatus === 'tam_khoa' ? 'Đã khóa tài khoản nhân viên.' : 'Đã mở khóa tài khoản nhân viên.');
        } elseif ($action === 'reset_password') {
            $staff = staff_find_account($targetId);
            if (!$staff) {
                throw new InvalidArgumentException('Không tìm thấy tài khoản nhân viên.');
            }
            $password = admin_post_string('password', 72);
            $generated = $password === '';
            if ($generated) {
                $password = admin_random_password();
            }
            if (!admin_account_set_password($targetId, $staff['ten_vai_tro'], $password)) {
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
    } catch (RuntimeException $exception) {
        $error = $exception->getMessage();
        $editId = $targetId ?: $editId;
    }
}

$listedRoles = array_merge(['quan_tri'], staff_managed_role_names());
$placeholders = implode(', ', array_fill(0, count($listedRoles), '?'));
$accounts = admin_fetch_all(
    "SELECT nd.ma_nguoi_dung, nd.ma_vai_tro, nd.ho_ten, nd.email, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai, vt.ten_vai_tro
     FROM nguoi_dung nd INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
     WHERE vt.ten_vai_tro IN ($placeholders)
     ORDER BY nd.ma_vai_tro, nd.ho_ten",
    str_repeat('s', count($listedRoles)),
    $listedRoles
);
$editStaff = null;
foreach ($accounts as $account) {
    if ((int) $account['ma_nguoi_dung'] === $editId && $account['ten_vai_tro'] !== 'quan_tri') {
        $editStaff = $account;
        break;
    }
}
$formRole = $editStaff && isset(ADMIN_STAFF_ROLE_PERMISSIONS[$editStaff['ten_vai_tro']])
    ? $editStaff['ten_vai_tro']
    : '';
if ($error !== '' && ($_POST['action'] ?? '') === 'save_staff') {
    $postedRole = (string) ($_POST['role'] ?? '');
    $formRole = isset(ADMIN_STAFF_ROLE_PERMISSIONS[$postedRole]) ? $postedRole : '';
    if ($editStaff) {
        foreach (['ho_ten', 'email', 'so_dien_thoai', 'dia_chi'] as $field) {
            if (isset($_POST[$field]) && is_string($_POST[$field])) {
                $editStaff[$field] = $_POST[$field];
            }
        }
    }
}
$createRole = '';
if ($error !== '' && ($_POST['action'] ?? '') === 'create_staff') {
    $postedRole = (string) ($_POST['role'] ?? '');
    $createRole = isset(ADMIN_STAFF_ROLE_PERMISSIONS[$postedRole]) ? $postedRole : '';
}

$activePage = 'staff';
$pageTitle = 'Nhân viên & phân công';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Tài khoản nhân viên</h2><p class="muted">Mỗi nhân viên được giao một nhiệm vụ cố định. Tài khoản cũ chưa phân công chỉ truy cập được hồ sơ cá nhân. Menu và quyền thao tác được giới hạn theo nhiệm vụ ở cả giao diện lẫn máy chủ.</p></div></div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card">
    <div class="card-head"><h2>Danh sách tài khoản</h2><span class="status"><?= count($accounts) ?> tài khoản</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Họ tên</th><th>Liên hệ</th><th>Nhiệm vụ</th><th>Mục được phép</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php foreach ($accounts as $account):
            $uid = (int) $account['ma_nguoi_dung'];
            $isAdmin = $account['ten_vai_tro'] === 'quan_tri';
            $permissions = admin_role_permissions($account['ten_vai_tro']);
            $permissionLabels = array_map(static fn ($code) => ADMIN_PERMISSIONS[$code], $permissions);
        ?>
            <tr>
                <td><strong><?= admin_e($account['ho_ten']) ?></strong></td>
                <td><?= admin_e($account['email'] ?: '—') ?><br><span class="muted small"><?= admin_e($account['so_dien_thoai'] ?: '—') ?></span></td>
                <td><?= admin_e(admin_role_label($account['ten_vai_tro'])) ?></td>
                <td><?= $isAdmin ? 'Toàn quyền quản trị' : admin_e($permissionLabels ? implode(', ', $permissionLabels) : 'Chưa có quyền nghiệp vụ') ?></td>
                <td><span class="<?= admin_e(admin_status_class($account['trang_thai'])) ?>"><?= admin_e(admin_status_label($account['trang_thai'])) ?></span></td>
                <td>
                    <?php if (!$isAdmin): ?>
                        <div class="inline-form">
                            <a class="button button-light button-small" href="staff.php?edit=<?= $uid ?>#edit">Sửa hồ sơ &amp; nhiệm vụ</a>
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
    <form method="post" action="staff.php?edit=<?= $editId ?>#edit" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_staff"><input type="hidden" name="user_id" value="<?= $editId ?>">
        <div class="grid-3">
            <label>Họ tên<input name="ho_ten" maxlength="100" required value="<?= admin_e($editStaff['ho_ten']) ?>"></label>
            <label>Email (tên đăng nhập)<input type="email" name="email" maxlength="150" required value="<?= admin_e($editStaff['email']) ?>"></label>
            <label>Số điện thoại<input name="so_dien_thoai" maxlength="20" value="<?= admin_e($editStaff['so_dien_thoai']) ?>"></label>
            <label>Địa chỉ<input name="dia_chi" maxlength="255" value="<?= admin_e($editStaff['dia_chi']) ?>"></label>
            <label>Nhiệm vụ<?php staff_role_options($formRole); ?></label>
        </div>
        <p class="muted small">Chỉ nhiệm vụ được chọn mới có quyền truy cập các mục quản lý tương ứng.</p>
        <div class="form-actions"><button class="button button-primary" type="submit">Lưu hồ sơ &amp; nhiệm vụ</button></div>
    </form>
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
    <form method="post" action="staff.php#create" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="create_staff">
        <div class="grid-3">
            <label>Họ tên<input name="ho_ten" maxlength="100" required value="<?= admin_e($_POST['ho_ten'] ?? '') ?>"></label>
            <label>Email (tên đăng nhập)<input type="email" name="email" maxlength="150" required value="<?= admin_e($_POST['email'] ?? '') ?>"></label>
            <label>Số điện thoại<input name="so_dien_thoai" maxlength="20" value="<?= admin_e($_POST['so_dien_thoai'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="dia_chi" maxlength="255" value="<?= admin_e($_POST['dia_chi'] ?? '') ?>"></label>
            <label>Mật khẩu (để trống để hệ thống tự tạo)<input type="text" name="password" maxlength="72" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự"></label>
            <label>Nhiệm vụ<?php staff_role_options($createRole); ?></label>
        </div>
        <p class="muted small">Nhiệm vụ không thể kết hợp tùy ý; hệ thống tự áp dụng đúng quyền cần thiết cho vị trí này.</p>
        <div class="form-actions"><button class="button button-primary" type="submit">Tạo nhân viên</button></div>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
