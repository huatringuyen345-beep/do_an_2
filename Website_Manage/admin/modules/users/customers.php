<?php
/*
 * Quản lý khách hàng: tìm kiếm theo tên/số điện thoại/email, xem hồ sơ và lịch sử
 * đặt vé của chính tài khoản đó, sửa thông tin cơ bản (quyền khach_hang) và
 * khóa/mở khóa tài khoản (chỉ admin).
 *
 * Lịch sử chỉ gom các đơn gắn đúng mã tài khoản, không ghép theo email để tránh
 * lộ đơn của người khác khi trùng email.
 */

require_once __DIR__ . '/../../_accounts.php';
admin_require_staff();
admin_require_permission('khach_hang');

$error = '';
$viewId = admin_int($_GET['view'] ?? 0);
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 100, 'UTF-8')) : '';
$customerRoleId = admin_role_id('khach_hang');
global $conn;
$conn->query(
    "CREATE TABLE IF NOT EXISTS yeu_cau_dat_lai_mat_khau (
        ma_yeu_cau bigint UNSIGNED NOT NULL AUTO_INCREMENT,
        ma_nguoi_dung bigint UNSIGNED NOT NULL,
        email varchar(150) NOT NULL,
        trang_thai enum('cho_duyet','da_duyet','da_xac_nhan','da_cap_nhat','da_huy') NOT NULL DEFAULT 'cho_duyet',
        ma_xac_nhan_hash varchar(255) DEFAULT NULL,
        ma_xac_nhan_demo varchar(6) DEFAULT NULL,
        han_het_han datetime DEFAULT NULL,
        so_lan_nhap tinyint UNSIGNED NOT NULL DEFAULT 0,
        ngay_tao datetime NOT NULL DEFAULT current_timestamp(),
        ngay_duyet datetime DEFAULT NULL,
        ma_quan_tri_duyet bigint UNSIGNED DEFAULT NULL,
        PRIMARY KEY (ma_yeu_cau),
        KEY idx_reset_user_status (ma_nguoi_dung,trang_thai),
        KEY idx_reset_email_status (email,trang_thai)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $targetId = admin_int($_POST['user_id'] ?? 0);
    try {
        if ($action === 'save_customer') {
            [$name, $email, $phone, $address] = admin_account_profile_input(false);
            if (!admin_account_update_profile($targetId, 'khach_hang', $name, $email, $phone, $address)) {
                throw new InvalidArgumentException('Không tìm thấy khách hàng.');
            }
            admin_log('customer.update', 'nguoi_dung', $targetId, 'Cập nhật thông tin khách hàng');
            admin_flash('success', 'Đã cập nhật thông tin khách hàng.');
        } elseif ($action === 'toggle_lock') {
            admin_require_admin();
            $newStatus = admin_account_toggle_lock($targetId, 'khach_hang');
            if ($newStatus === null) {
                throw new InvalidArgumentException('Không tìm thấy khách hàng.');
            }
            admin_log($newStatus === 'tam_khoa' ? 'customer.lock' : 'customer.unlock', 'nguoi_dung', $targetId);
            admin_flash('success', $newStatus === 'tam_khoa' ? 'Đã khóa tài khoản khách hàng.' : 'Đã mở khóa tài khoản khách hàng.');
        } elseif ($action === 'approve_password_reset') {
            admin_require_admin();
            $requestId = admin_int($_POST['request_id'] ?? 0);
            $request = admin_fetch_one(
                "SELECT r.ma_yeu_cau, r.ma_nguoi_dung, r.email, nd.ho_ten
                 FROM yeu_cau_dat_lai_mat_khau r
                 INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = r.ma_nguoi_dung
                 INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
                 WHERE r.ma_yeu_cau = ? AND r.trang_thai = 'cho_duyet'
                   AND vt.ten_vai_tro != 'quan_tri'
                 LIMIT 1",
                'i',
                [$requestId]
            );
            if (!$request) {
                throw new InvalidArgumentException('Yêu cầu không tồn tại hoặc đã được xử lý.');
            }

            $code = (string) random_int(100000, 999999);
            $codeHash = password_hash($code, PASSWORD_DEFAULT);
            $adminId = (int) $_SESSION['account']['id'];
            admin_exec(
                "UPDATE yeu_cau_dat_lai_mat_khau
                 SET trang_thai = 'da_duyet',
                     ma_xac_nhan_hash = ?,
                     ma_xac_nhan_demo = ?,
                     han_het_han = DATE_ADD(NOW(), INTERVAL 10 MINUTE),
                     so_lan_nhap = 0,
                     ngay_duyet = NOW(),
                     ma_quan_tri_duyet = ?
                 WHERE ma_yeu_cau = ?",
                'ssii',
                [$codeHash, $code, $adminId, $requestId]
            );
            admin_log('customer.password_reset_approve', 'nguoi_dung', (int) $request['ma_nguoi_dung'], 'Quản trị xác nhận yêu cầu đặt lại mật khẩu');
            admin_flash('success', 'Đã xác nhận yêu cầu. Mã demo đã được cấp cho khách hàng.');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        admin_redirect('customers.php?view=' . $targetId);
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
        $viewId = $targetId ?: $viewId;
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin customer operation failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thay đổi. Vui lòng kiểm tra dữ liệu rồi thử lại.';
    }
}

$like = '%' . $search . '%';
$customers = admin_fetch_all(
    "SELECT nd.ma_nguoi_dung, nd.ho_ten, nd.email, nd.so_dien_thoai, nd.trang_thai, nd.ngay_tao,
            (SELECT COUNT(*) FROM dat_ve dv WHERE dv.ma_nguoi_dung = nd.ma_nguoi_dung) AS so_don,
            (SELECT COALESCE(SUM(dv.thanh_tien), 0) FROM dat_ve dv WHERE dv.ma_nguoi_dung = nd.ma_nguoi_dung AND dv.trang_thai = 'da_thanh_toan') AS da_chi
     FROM nguoi_dung nd
     WHERE nd.ma_vai_tro = ? AND (? = '' OR nd.ho_ten LIKE ? OR nd.email LIKE ? OR nd.so_dien_thoai LIKE ?)
     ORDER BY nd.ngay_tao DESC
     LIMIT 100",
    'issss',
    [$customerRoleId, $search, $like, $like, $like]
);
$passwordResetRequests = admin_is_admin()
    ? admin_fetch_all(
        "SELECT r.ma_yeu_cau, r.ma_nguoi_dung, r.email, r.trang_thai, r.ma_xac_nhan_demo,
                r.ngay_tao, r.ngay_duyet, r.han_het_han, nd.ho_ten
         FROM yeu_cau_dat_lai_mat_khau r
         INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = r.ma_nguoi_dung
         WHERE r.trang_thai IN ('cho_duyet','da_duyet')
         ORDER BY r.ngay_tao DESC
         LIMIT 100"
    )
    : [];

$customer = null;
$bookings = [];
if ($viewId) {
    $customer = admin_fetch_one(
        'SELECT ma_nguoi_dung, ho_ten, email, so_dien_thoai, dia_chi, trang_thai, ngay_tao FROM nguoi_dung WHERE ma_nguoi_dung = ? AND ma_vai_tro = ?',
        'ii',
        [$viewId, $customerRoleId]
    );
    if ($customer) {
        $bookings = admin_fetch_all(
            "SELECT dv.ma_dat_ve_id, dv.ma_dat_ve, dv.thanh_tien, dv.trang_thai, dv.ngay_dat,
                    (SELECT GROUP_CONCAT(CONCAT(td.ten_tuyen, ' · ', DATE_FORMAT(cx.gio_khoi_hanh, '%d/%m/%Y %H:%i'), ' · ghế ', gx.so_ghe) SEPARATOR '; ')
                     FROM chi_tiet_ve ct
                     INNER JOIN chuyen_xe cx ON cx.ma_chuyen = ct.ma_chuyen
                     INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
                     INNER JOIN ghe_xe gx ON gx.ma_ghe = ct.ma_ghe
                     WHERE ct.ma_dat_ve_id = dv.ma_dat_ve_id) AS hanh_trinh
             FROM dat_ve dv WHERE dv.ma_nguoi_dung = ? ORDER BY dv.ngay_dat DESC LIMIT 50",
            'i',
            [$viewId]
        );
    }
}
$formCustomer = $customer ?? [];
if ($error !== '' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $formCustomer = array_merge($formCustomer, array_intersect_key($_POST, array_flip(['ho_ten', 'email', 'so_dien_thoai', 'dia_chi'])));
}

$activePage = 'customers';
$pageTitle = 'Quản lý khách hàng';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Khách hàng</h2><p class="muted">Tối đa 100 tài khoản mới nhất khớp bộ lọc.</p></div><span class="status"><?= count($customers) ?> khách</span></div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<?php if (admin_is_admin()): ?>
<section class="card">
    <div class="card-head"><h2>Yêu cầu đặt lại mật khẩu</h2><span class="status"><?= count($passwordResetRequests) ?> yêu cầu</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Khách hàng</th><th>Email</th><th>Thời gian yêu cầu</th><th>Trạng thái</th><th>Mã demo</th><th></th></tr></thead>
        <tbody>
        <?php if (!$passwordResetRequests): ?><tr><td colspan="6" class="empty-state">Không có yêu cầu đặt lại mật khẩu đang chờ.</td></tr><?php endif; ?>
        <?php foreach ($passwordResetRequests as $resetRequest): ?>
            <tr>
                <td><strong><?= admin_e($resetRequest['ho_ten']) ?></strong></td>
                <td><?= admin_e($resetRequest['email']) ?></td>
                <td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($resetRequest['ngay_tao']))) ?></td>
                <td><?= $resetRequest['trang_thai'] === 'cho_duyet' ? 'Chờ quản trị xác nhận' : 'Đã duyệt - chờ nhập mã' ?></td>
                <td><strong><?= admin_e($resetRequest['ma_xac_nhan_demo'] ?: '—') ?></strong></td>
                <td>
                    <?php if ($resetRequest['trang_thai'] === 'cho_duyet'): ?>
                    <form method="post" action="customers.php">
                        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                        <input type="hidden" name="action" value="approve_password_reset">
                        <input type="hidden" name="request_id" value="<?= (int) $resetRequest['ma_yeu_cau'] ?>">
                        <button class="button button-primary button-small" type="submit">Xác nhận và cấp mã</button>
                    </form>
                    <?php else: ?>
                    <span class="muted small">Hết hạn: <?= admin_e(date('d/m/Y H:i', strtotime($resetRequest['han_het_han']))) ?></span>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<section class="card">
    <form class="filter-form" method="get" action="customers.php">
        <div class="field grow"><label for="q">Tìm theo tên, số điện thoại hoặc email</label><input id="q" name="q" value="<?= admin_e($search) ?>" placeholder="VD: 0912 hoặc nguyen@..."></div>
        <button class="button button-primary" type="submit">Tìm kiếm</button>
        <a class="button button-light" href="customers.php">Xóa lọc</a>
    </form>
</section>

<?php if ($viewId && !$customer): ?>
    <div class="notice notice-error" role="alert">Không tìm thấy khách hàng.</div>
<?php elseif ($customer): ?>
<section class="card" id="detail">
    <div class="card-head"><h2><?= admin_e($customer['ho_ten']) ?> <span class="<?= admin_e(admin_status_class($customer['trang_thai'])) ?>"><?= admin_e(admin_status_label($customer['trang_thai'])) ?></span></h2><a class="button button-light button-small" href="customers.php<?= $search !== '' ? '?q=' . urlencode($search) : '' ?>">Đóng</a></div>
    <dl class="detail-grid">
        <div><dt>Email</dt><dd><?= admin_e($customer['email'] ?: 'Chưa cập nhật') ?></dd></div>
        <div><dt>Số điện thoại</dt><dd><?= admin_e($customer['so_dien_thoai'] ?: 'Chưa cập nhật') ?></dd></div>
        <div><dt>Địa chỉ</dt><dd><?= admin_e($customer['dia_chi'] ?: 'Chưa cập nhật') ?></dd></div>
        <div><dt>Ngày đăng ký</dt><dd><?= admin_e(date('d/m/Y H:i', strtotime($customer['ngay_tao']))) ?></dd></div>
    </dl>

    <h3 style="margin:22px 0 10px;font-size:14px">Cập nhật thông tin</h3>
    <form method="post" action="customers.php?view=<?= (int) $customer['ma_nguoi_dung'] ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_customer"><input type="hidden" name="user_id" value="<?= (int) $customer['ma_nguoi_dung'] ?>">
        <div class="grid-3">
            <label>Họ tên<input name="ho_ten" maxlength="100" required value="<?= admin_e($formCustomer['ho_ten'] ?? '') ?>"></label>
            <label>Email<input type="email" name="email" maxlength="150" value="<?= admin_e($formCustomer['email'] ?? '') ?>"></label>
            <label>Số điện thoại<input name="so_dien_thoai" maxlength="20" value="<?= admin_e($formCustomer['so_dien_thoai'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="dia_chi" maxlength="255" value="<?= admin_e($formCustomer['dia_chi'] ?? '') ?>"></label>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit">Lưu thông tin</button>
        </div>
    </form>
    <?php if (admin_is_admin()): ?>
        <form method="post" action="customers.php?view=<?= (int) $customer['ma_nguoi_dung'] ?>" style="margin-top:10px" onsubmit="return confirm('<?= $customer['trang_thai'] === 'hoat_dong' ? 'Khóa tài khoản khách hàng này?' : 'Mở khóa tài khoản khách hàng này?' ?>');">
            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="toggle_lock"><input type="hidden" name="user_id" value="<?= (int) $customer['ma_nguoi_dung'] ?>">
            <button class="button <?= $customer['trang_thai'] === 'hoat_dong' ? 'button-danger' : 'button-light' ?>" type="submit"><?= $customer['trang_thai'] === 'hoat_dong' ? 'Khóa tài khoản' : 'Mở khóa tài khoản' ?></button>
        </form>
    <?php endif; ?>

    <h3 style="margin:22px 0 10px;font-size:14px">Lịch sử đặt vé (<?= count($bookings) ?> đơn gần nhất)</h3>
    <div class="table-wrap"><table>
        <thead><tr><th>Mã đặt vé</th><th>Hành trình / ghế</th><th>Thành tiền</th><th>Ngày đặt</th><th>Trạng thái</th></tr></thead>
        <tbody>
        <?php if (!$bookings): ?><tr><td colspan="5" class="empty-state">Khách chưa có đơn đặt vé gắn với tài khoản này.</td></tr><?php endif; ?>
        <?php foreach ($bookings as $booking): ?>
            <tr>
                <td><strong><?= admin_e($booking['ma_dat_ve']) ?></strong></td>
                <td><?= admin_e($booking['hanh_trinh'] ?: 'Chưa có chi tiết vé') ?></td>
                <td><?= admin_e(admin_money($booking['thanh_tien'])) ?></td>
                <td class="nowrap"><?= admin_e(date('d/m/Y H:i', strtotime($booking['ngay_dat']))) ?></td>
                <td><span class="<?= admin_e(admin_status_class($booking['trang_thai'])) ?>"><?= admin_e(admin_status_label($booking['trang_thai'])) ?></span></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php endif; ?>

<section class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Khách hàng</th><th>Liên hệ</th><th>Số đơn</th><th>Đã thanh toán</th><th>Đăng ký</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php if (!$customers): ?><tr><td colspan="7" class="empty-state">Không tìm thấy khách hàng.</td></tr><?php endif; ?>
        <?php foreach ($customers as $row): ?>
            <tr>
                <td><strong><?= admin_e($row['ho_ten']) ?></strong></td>
                <td><?= admin_e($row['so_dien_thoai'] ?: '—') ?><br><span class="muted small"><?= admin_e($row['email'] ?: '—') ?></span></td>
                <td><?= (int) $row['so_don'] ?></td>
                <td><?= admin_e(admin_money($row['da_chi'])) ?></td>
                <td class="nowrap"><?= admin_e(date('d/m/Y', strtotime($row['ngay_tao']))) ?></td>
                <td><span class="<?= admin_e(admin_status_class($row['trang_thai'])) ?>"><?= admin_e(admin_status_label($row['trang_thai'])) ?></span></td>
                <td><a class="button button-light button-small" href="customers.php?view=<?= (int) $row['ma_nguoi_dung'] ?><?= $search !== '' ? '&amp;q=' . urlencode($search) : '' ?>#detail">Xem</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
