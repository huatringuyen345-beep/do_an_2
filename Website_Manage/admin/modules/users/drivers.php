<?php
/*
 * Quản lý tài xế: tài khoản đăng nhập, giấy phép lái xe và hạn sử dụng, tình trạng
 * làm việc (rảnh / có chuyến sắp tới / đang chạy), lịch sử phân công và khóa/mở khóa.
 * Việc gán tài xế vào chuyến nằm ở trang Chuyến xe (quyền phan_cong_tai_xe).
 */

require_once __DIR__ . '/../../_accounts.php';
admin_require_staff();
admin_require_permission('nhan_vien');

$error = '';
$hasProfile = admin_table_exists('ho_so_tai_xe');
$driverRoleId = admin_role_id('tai_xe');
$editId = admin_int($_GET['edit'] ?? 0);
$historyId = admin_int($_GET['history'] ?? 0);

/** Đọc và kiểm tra thông tin giấy phép lái xe từ biểu mẫu: [số, hạng, hạn (Y-m-d|null), ghi chú]. */
function driver_license_input(): array
{
    $number = admin_post_string('so_giay_phep', 30);
    $class = strtoupper(admin_post_string('hang_giay_phep', 10));
    $expiryRaw = admin_post_string('han_giay_phep', 10);
    $expiry = $expiryRaw === '' ? null : admin_date_or_null($expiryRaw);
    $note = admin_post_string('ghi_chu', 255);
    if ($expiryRaw !== '' && $expiry === null) {
        throw new InvalidArgumentException('Hạn giấy phép không hợp lệ.');
    }
    if ($number !== '' && !preg_match('/^[A-Za-z0-9 \-\/]{4,30}$/', $number)) {
        throw new InvalidArgumentException('Số giấy phép chỉ gồm chữ, số, dấu gạch và dài 4-30 ký tự.');
    }

    return [$number, $class, $expiry, $note];
}

function driver_save_license(int $userId, array $license): void
{
    [$number, $class, $expiry, $note] = $license;
    admin_exec(
        "INSERT INTO ho_so_tai_xe (ma_nguoi_dung, so_giay_phep, hang_giay_phep, han_giay_phep, ghi_chu)
         VALUES (?, NULLIF(?, ''), NULLIF(?, ''), ?, NULLIF(?, ''))
         ON DUPLICATE KEY UPDATE so_giay_phep = VALUES(so_giay_phep), hang_giay_phep = VALUES(hang_giay_phep),
                                 han_giay_phep = VALUES(han_giay_phep), ghi_chu = VALUES(ghi_chu)",
        'issss',
        [$userId, $number, $class, $expiry, $note]
    );
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $targetId = admin_int($_POST['user_id'] ?? 0);
    try {
        if ($action === 'create_driver') {
            [$name, $email, $phone, $address] = admin_account_profile_input();
            $license = $hasProfile ? driver_license_input() : null;
            $password = admin_post_string('password', 72);
            $generated = $password === '';
            if ($generated) {
                $password = admin_random_password();
            }
            $conn->begin_transaction();
            try {
                $newId = admin_account_create('tai_xe', $name, $email, $phone, $address, $password);
                if ($license) {
                    driver_save_license($newId, $license);
                }
                $conn->commit();
            } catch (Throwable $inner) {
                $conn->rollback();
                throw $inner;
            }
            admin_log('driver.create', 'nguoi_dung', $newId, 'Tạo tài xế ' . $email);
            admin_flash('success', 'Đã tạo tài xế ' . $name . '.' . ($generated ? ' Mật khẩu tạm (chỉ hiện một lần): ' . $password : ''));
            admin_redirect('drivers.php');
        } elseif ($action === 'save_driver') {
            [$name, $email, $phone, $address] = admin_account_profile_input();
            $license = $hasProfile ? driver_license_input() : null;
            $conn->begin_transaction();
            try {
                if (!admin_account_update_profile($targetId, 'tai_xe', $name, $email, $phone, $address)) {
                    throw new InvalidArgumentException('Không tìm thấy tài xế.');
                }
                if ($license) {
                    driver_save_license($targetId, $license);
                }
                $conn->commit();
            } catch (Throwable $inner) {
                $conn->rollback();
                throw $inner;
            }
            admin_log('driver.update', 'nguoi_dung', $targetId, 'Cập nhật hồ sơ tài xế ' . $email);
            admin_flash('success', 'Đã cập nhật hồ sơ tài xế.');
            admin_redirect('drivers.php');
        } elseif ($action === 'toggle_lock') {
            $newStatus = admin_account_toggle_lock($targetId, 'tai_xe');
            if ($newStatus === null) {
                throw new InvalidArgumentException('Không tìm thấy tài xế.');
            }
            admin_log($newStatus === 'tam_khoa' ? 'driver.lock' : 'driver.unlock', 'nguoi_dung', $targetId);
            admin_flash('success', $newStatus === 'tam_khoa' ? 'Đã khóa tài khoản tài xế.' : 'Đã mở khóa tài khoản tài xế.');
            admin_redirect('drivers.php');
        } elseif ($action === 'reset_password') {
            $password = admin_post_string('password', 72);
            $generated = $password === '';
            if ($generated) {
                $password = admin_random_password();
            }
            if (!admin_account_set_password($targetId, 'tai_xe', $password)) {
                throw new InvalidArgumentException('Không tìm thấy tài xế.');
            }
            admin_log('driver.reset_password', 'nguoi_dung', $targetId);
            admin_flash('success', 'Đã đặt lại mật khẩu.' . ($generated ? ' Mật khẩu tạm (chỉ hiện một lần): ' . $password : ''));
            admin_redirect('drivers.php');
        }
        throw new InvalidArgumentException('Thao tác không hợp lệ.');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $editId = $targetId ?: $editId;
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin driver operation failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thay đổi. Vui lòng kiểm tra dữ liệu rồi thử lại.';
    }
}

$profileJoin = $hasProfile ? 'LEFT JOIN ho_so_tai_xe h ON h.ma_nguoi_dung = nd.ma_nguoi_dung' : '';
$profileCols = $hasProfile ? ', h.so_giay_phep, h.hang_giay_phep, h.han_giay_phep, h.ghi_chu' : ', NULL AS so_giay_phep, NULL AS hang_giay_phep, NULL AS han_giay_phep, NULL AS ghi_chu';
$drivers = admin_fetch_all(
    "SELECT nd.ma_nguoi_dung, nd.ho_ten, nd.email, nd.so_dien_thoai, nd.dia_chi, nd.trang_thai $profileCols,
        (SELECT COUNT(*) FROM chuyen_xe cx WHERE cx.ma_tai_xe = nd.ma_nguoi_dung AND cx.trang_thai = 'dang_chay') AS dang_chay,
        (SELECT COUNT(*) FROM chuyen_xe cx WHERE cx.ma_tai_xe = nd.ma_nguoi_dung AND cx.trang_thai IN ('mo_ban', 'het_cho') AND cx.gio_khoi_hanh >= NOW()) AS sap_toi,
        (SELECT MIN(cx.gio_khoi_hanh) FROM chuyen_xe cx WHERE cx.ma_tai_xe = nd.ma_nguoi_dung AND cx.trang_thai IN ('mo_ban', 'het_cho') AND cx.gio_khoi_hanh >= NOW()) AS chuyen_ke_tiep
     FROM nguoi_dung nd $profileJoin
     WHERE nd.ma_vai_tro = ?
     ORDER BY nd.ho_ten",
    'i',
    [$driverRoleId]
);
$editDriver = null;
foreach ($drivers as $driver) {
    if ($editId && (int) $driver['ma_nguoi_dung'] === $editId) {
        $editDriver = $driver;
    }
}
$history = [];
$historyDriver = null;
if ($historyId) {
    foreach ($drivers as $driver) {
        if ((int) $driver['ma_nguoi_dung'] === $historyId) {
            $historyDriver = $driver;
        }
    }
    if ($historyDriver) {
        $history = admin_fetch_all(
            "SELECT cx.ma_chuyen, cx.gio_khoi_hanh, cx.trang_thai, td.ten_tuyen, x.bien_so
             FROM chuyen_xe cx INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             WHERE cx.ma_tai_xe = ? ORDER BY cx.gio_khoi_hanh DESC LIMIT 30",
            'i',
            [$historyId]
        );
    }
}

/** Nhãn tình trạng làm việc suy ra từ lịch chuyến, và lớp CSS. */
function driver_work_state(array $driver): array
{
    if ($driver['trang_thai'] !== 'hoat_dong') {
        return ['Đã khóa', 'status status-danger'];
    }
    if ((int) $driver['dang_chay'] > 0) {
        return ['Đang chạy chuyến', 'status status-success'];
    }
    if ((int) $driver['sap_toi'] > 0) {
        return ['Có ' . (int) $driver['sap_toi'] . ' chuyến sắp tới', 'status status-warn'];
    }

    return ['Sẵn sàng', 'status'];
}

/** Trạng thái hạn giấy phép: [nhãn, lớp CSS]. */
function driver_license_state(?string $expiry): array
{
    if ($expiry === null) {
        return ['Chưa nhập', 'status status-warn'];
    }
    $days = (int) floor((strtotime($expiry) - strtotime(date('Y-m-d'))) / 86400);
    if ($days < 0) {
        return ['Đã hết hạn', 'status status-danger'];
    }
    if ($days <= 30) {
        return ['Còn ' . $days . ' ngày', 'status status-warn'];
    }

    return ['Còn hạn', 'status status-success'];
}

$activePage = 'drivers';
$pageTitle = 'Quản lý tài xế';
require __DIR__ . '/../../../includes/header.php';
$formDriver = $editDriver ?? [];
if ($error !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formDriver = array_merge($formDriver, array_intersect_key($_POST, array_flip(['ho_ten', 'email', 'so_dien_thoai', 'dia_chi', 'so_giay_phep', 'hang_giay_phep', 'han_giay_phep', 'ghi_chu'])));
}
?>
<div class="page-intro"><div><h2>Hồ sơ tài xế</h2><p class="muted">Quản lý tài khoản, giấy phép lái xe và theo dõi tình trạng làm việc. Gán tài xế vào chuyến ở trang Chuyến xe.</p></div></div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>
<?php if (!$hasProfile): ?><div class="notice notice-error">Chưa có bảng hồ sơ tài xế (migration 009) nên chưa lưu được giấy phép lái xe.</div><?php endif; ?>

<section class="card">
    <div class="card-head"><h2>Danh sách tài xế</h2><span class="status"><?= count($drivers) ?> tài xế</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Tài xế</th><th>Giấy phép lái xe</th><th>Tình trạng làm việc</th><th>Chuyến kế tiếp</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$drivers): ?><tr><td colspan="5" class="empty-state">Chưa có tài xế. Thêm tài xế ở biểu mẫu bên dưới.</td></tr><?php endif; ?>
        <?php foreach ($drivers as $driver): $uid = (int) $driver['ma_nguoi_dung']; [$workLabel, $workClass] = driver_work_state($driver); [$licenseLabel, $licenseClass] = driver_license_state($driver['han_giay_phep']); ?>
            <tr>
                <td><strong><?= admin_e($driver['ho_ten']) ?></strong><br><span class="muted small"><?= admin_e($driver['so_dien_thoai'] ?: '—') ?> · <?= admin_e($driver['email'] ?: '—') ?></span></td>
                <td><?= admin_e(trim(($driver['hang_giay_phep'] ? 'Hạng ' . $driver['hang_giay_phep'] . ' · ' : '') . ($driver['so_giay_phep'] ?: 'Chưa có số'))) ?><br>
                    <span class="<?= admin_e($licenseClass) ?>"><?= admin_e($licenseLabel) ?></span>
                    <?php if ($driver['han_giay_phep']): ?><span class="muted small"> đến <?= admin_e(date('d/m/Y', strtotime($driver['han_giay_phep']))) ?></span><?php endif; ?></td>
                <td><span class="<?= admin_e($workClass) ?>"><?= admin_e($workLabel) ?></span></td>
                <td class="nowrap"><?= $driver['chuyen_ke_tiep'] ? admin_e(date('d/m/Y H:i', strtotime($driver['chuyen_ke_tiep']))) : '—' ?></td>
                <td><div class="inline-form">
                    <a class="button button-light button-small" href="drivers.php?edit=<?= $uid ?>#form">Sửa</a>
                    <a class="button button-light button-small" href="drivers.php?history=<?= $uid ?>#history">Lịch sử chuyến</a>
                    <form method="post" action="drivers.php" onsubmit="return confirm('<?= $driver['trang_thai'] === 'hoat_dong' ? 'Khóa tài khoản tài xế này?' : 'Mở khóa tài khoản tài xế này?' ?>');">
                        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="toggle_lock"><input type="hidden" name="user_id" value="<?= $uid ?>">
                        <button class="button <?= $driver['trang_thai'] === 'hoat_dong' ? 'button-danger' : 'button-light' ?> button-small" type="submit"><?= $driver['trang_thai'] === 'hoat_dong' ? 'Khóa' : 'Mở khóa' ?></button>
                    </form>
                </div></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<?php if ($historyDriver): ?>
<section class="card" id="history">
    <div class="card-head"><h2>Lịch sử phân công: <?= admin_e($historyDriver['ho_ten']) ?></h2><a class="button button-light button-small" href="drivers.php">Đóng</a></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Khởi hành</th><th>Tuyến</th><th>Xe</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php if (!$history): ?><tr><td colspan="4" class="empty-state">Tài xế chưa được phân công chuyến nào.</td></tr><?php endif; ?>
        <?php foreach ($history as $trip): ?>
            <tr><td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($trip['gio_khoi_hanh']))) ?></td><td><?= admin_e($trip['ten_tuyen']) ?></td><td><?= admin_e($trip['bien_so']) ?></td><td><span class="<?= admin_e(admin_status_class($trip['trang_thai'])) ?>"><?= admin_e(admin_status_label($trip['trang_thai'])) ?></span></td></tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<section class="card" id="form">
    <div class="card-head"><h2><?= $editDriver ? 'Sửa tài xế: ' . admin_e($editDriver['ho_ten']) : 'Thêm tài xế' ?></h2><?php if ($editDriver): ?><a class="button button-light button-small" href="drivers.php">Hủy sửa</a><?php endif; ?></div>
    <form method="post" action="drivers.php<?= $editDriver ? '?edit=' . (int) $editDriver['ma_nguoi_dung'] : '' ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="<?= $editDriver ? 'save_driver' : 'create_driver' ?>">
        <input type="hidden" name="user_id" value="<?= (int) ($editDriver['ma_nguoi_dung'] ?? 0) ?>">
        <div class="grid-3">
            <label>Họ tên<input name="ho_ten" maxlength="100" required value="<?= admin_e($formDriver['ho_ten'] ?? '') ?>"></label>
            <label>Email (tên đăng nhập)<input type="email" name="email" maxlength="150" required value="<?= admin_e($formDriver['email'] ?? '') ?>"></label>
            <label>Số điện thoại<input name="so_dien_thoai" maxlength="20" value="<?= admin_e($formDriver['so_dien_thoai'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="dia_chi" maxlength="255" value="<?= admin_e($formDriver['dia_chi'] ?? '') ?>"></label>
            <?php if (!$editDriver): ?><label>Mật khẩu (để trống để hệ thống tự tạo)<input type="text" name="password" maxlength="72" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự"></label><?php endif; ?>
            <?php if ($hasProfile): ?>
                <label>Số giấy phép lái xe<input name="so_giay_phep" maxlength="30" value="<?= admin_e($formDriver['so_giay_phep'] ?? '') ?>"></label>
                <label>Hạng giấy phép<input name="hang_giay_phep" maxlength="10" placeholder="VD: D, E, FC" value="<?= admin_e($formDriver['hang_giay_phep'] ?? '') ?>"></label>
                <label>Hạn giấy phép<input type="date" name="han_giay_phep" value="<?= admin_e($formDriver['han_giay_phep'] ?? '') ?>"></label>
                <label>Ghi chú<input name="ghi_chu" maxlength="255" value="<?= admin_e($formDriver['ghi_chu'] ?? '') ?>"></label>
            <?php endif; ?>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editDriver ? 'Lưu tài xế' : 'Thêm tài xế' ?></button></div>
    </form>
</section>

<?php if ($editDriver): ?>
<section class="card">
    <div class="card-head"><h2>Đặt lại mật khẩu tài xế</h2></div>
    <form method="post" action="drivers.php?edit=<?= (int) $editDriver['ma_nguoi_dung'] ?>" class="filter-form" onsubmit="return confirm('Đặt lại mật khẩu cho tài xế này?');">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="reset_password"><input type="hidden" name="user_id" value="<?= (int) $editDriver['ma_nguoi_dung'] ?>">
        <div class="field grow"><label for="reset_pw">Mật khẩu mới (để trống để hệ thống tự tạo)</label><input id="reset_pw" type="text" name="password" maxlength="72" autocomplete="new-password" placeholder="Tối thiểu 8 ký tự"></div>
        <button class="button button-danger" type="submit">Đặt lại mật khẩu</button>
    </form>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
