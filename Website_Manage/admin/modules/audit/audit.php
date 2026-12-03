<?php
/*
 * Nhật ký hoạt động (chỉ admin): ai làm gì, trên đối tượng nào, lúc nào, từ địa chỉ IP nào.
 * Lọc theo người dùng, nhóm chức năng, từ khóa và khoảng thời gian; phân trang 50 dòng.
 * Nhật ký chỉ đọc - không có chức năng sửa hoặc xóa để giữ tính toàn vẹn (QT10).
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_admin();

/** Nhóm chức năng (tiền tố của mã hành động) và nhãn hiển thị. */
const AUDIT_GROUPS = [
    'booking' => 'Đặt vé / bán vé',
    'payment' => 'Thanh toán',
    'trip' => 'Chuyến xe',
    'staff' => 'Nhân viên & phân quyền',
    'driver' => 'Tài xế',
    'customer' => 'Khách hàng',
    'vehicle' => 'Xe',
    'seat' => 'Ghế xe',
    'route' => 'Tuyến đường',
    'stop' => 'Điểm dừng',
    'service' => 'Dịch vụ',
    'contact' => 'Liên hệ',
    'profile' => 'Hồ sơ cá nhân',
    'report' => 'Báo cáo',
    'auth' => 'Đăng nhập',
];

/** Nhãn dễ đọc cho mã hành động; mã lạ được giữ nguyên. */
function audit_action_label(string $action): string
{
    static $labels = [
        'booking.counter' => 'Bán vé tại quầy', 'booking.status' => 'Đổi trạng thái đặt vé',
        'payment.record' => 'Ghi nhận thanh toán', 'payment.thanh_cong' => 'Xác nhận đã thu tiền', 'payment.that_bai' => 'Đánh dấu thanh toán thất bại', 'payment.hoan_tien' => 'Hoàn tiền',
        'trip.create' => 'Tạo chuyến', 'trip.update' => 'Sửa chuyến', 'trip.assign' => 'Phân công tài xế', 'trip.status' => 'Đổi trạng thái chuyến',
        'staff.create' => 'Tạo nhân viên', 'staff.update' => 'Sửa hồ sơ nhân viên', 'staff.permissions' => 'Đổi phân quyền', 'staff.lock' => 'Khóa nhân viên', 'staff.unlock' => 'Mở khóa nhân viên', 'staff.reset_password' => 'Đặt lại mật khẩu nhân viên',
        'driver.create' => 'Tạo tài xế', 'driver.update' => 'Sửa hồ sơ tài xế', 'driver.lock' => 'Khóa tài xế', 'driver.unlock' => 'Mở khóa tài xế', 'driver.reset_password' => 'Đặt lại mật khẩu tài xế',
        'customer.update' => 'Sửa thông tin khách', 'customer.lock' => 'Khóa khách hàng', 'customer.unlock' => 'Mở khóa khách hàng',
        'vehicle.create' => 'Thêm xe', 'vehicle.update' => 'Sửa xe', 'seat.create' => 'Thêm ghế', 'seat.update' => 'Sửa ghế', 'seat.delete' => 'Xóa ghế',
        'route.create' => 'Thêm tuyến', 'route.update' => 'Sửa tuyến (gồm giá vé)', 'stop.create' => 'Thêm điểm dừng', 'stop.update' => 'Sửa điểm dừng',
        'service.status' => 'Đổi trạng thái dịch vụ', 'service.parcel' => 'Đổi trạng thái vận đơn', 'contact.update' => 'Xử lý liên hệ',
        'auth.login' => 'Đăng nhập', 'profile.update' => 'Sửa hồ sơ cá nhân', 'profile.password' => 'Đổi mật khẩu', 'report.export' => 'Xuất báo cáo',
    ];

    return $labels[$action] ?? $action;
}

$perPage = 50;
$page = max(1, admin_int($_GET['page'] ?? 1));
$userFilter = admin_int($_GET['user'] ?? 0);
$groupFilter = isset($_GET['group']) && is_string($_GET['group']) && isset(AUDIT_GROUPS[$_GET['group']]) ? $_GET['group'] : '';
$search = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 100, 'UTF-8')) : '';
$from = admin_date_or_null($_GET['from'] ?? '');
$to = admin_date_or_null($_GET['to'] ?? '');
$like = '%' . $search . '%';
$groupLike = $groupFilter === '' ? '' : $groupFilter . '.%';

$hasTable = admin_table_exists('nhat_ky_hoat_dong');
$logs = [];
$total = 0;
$users = [];
if ($hasTable) {
    $where = "(? = 0 OR nk.ma_nguoi_dung = ?)
              AND (? = '' OR nk.hanh_dong LIKE ?)
              AND (? = '' OR nk.ma_doi_tuong LIKE ? OR nk.chi_tiet LIKE ? OR nk.ten_nguoi_dung LIKE ?)
              AND (? IS NULL OR nk.thoi_gian >= ?)
              AND (? IS NULL OR nk.thoi_gian < DATE_ADD(?, INTERVAL 1 DAY))";
    $types = 'iissssssssss';
    $params = [$userFilter, $userFilter, $groupFilter, $groupLike, $search, $like, $like, $like, $from, $from, $to, $to];
    $total = (int) admin_scalar("SELECT COUNT(*) FROM nhat_ky_hoat_dong nk WHERE $where", $types, $params);
    $pages = max(1, (int) ceil($total / $perPage));
    $page = min($page, $pages);
    $logs = admin_fetch_all(
        "SELECT nk.* FROM nhat_ky_hoat_dong nk WHERE $where ORDER BY nk.thoi_gian DESC, nk.ma_nhat_ky DESC LIMIT $perPage OFFSET " . (($page - 1) * $perPage),
        $types,
        $params
    );
    $users = admin_fetch_all(
        "SELECT DISTINCT nd.ma_nguoi_dung, nd.ho_ten FROM nhat_ky_hoat_dong nk INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = nk.ma_nguoi_dung ORDER BY nd.ho_ten"
    );
}
$pages = max(1, (int) ceil($total / $perPage));
$query = static fn (array $extra = []): string => http_build_query(array_filter(array_merge(
    ['user' => $userFilter ?: '', 'group' => $groupFilter, 'q' => $search, 'from' => $from ?? '', 'to' => $to ?? ''],
    $extra
), static fn ($v) => $v !== '' && $v !== null));

$activePage = 'audit';
$pageTitle = 'Nhật ký hoạt động';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Nhật ký hệ thống</h2><p class="muted">Ghi lại thao tác quan trọng của admin và nhân viên. Chỉ xem, không sửa hoặc xóa.</p></div><span class="status"><?= number_format($total, 0, ',', '.') ?> bản ghi</span></div>

<?php if (!$hasTable): ?>
    <div class="notice notice-error" role="alert">Chưa có bảng <code>nhat_ky_hoat_dong</code>. Hãy chạy migration <code>database/migrations/009_admin_permissions_audit.sql</code>.</div>
<?php else: ?>
<section class="card">
    <form class="filter-form" method="get" action="audit.php">
        <div class="field"><label for="user">Người dùng</label>
            <select id="user" name="user"><option value="">Tất cả</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['ma_nguoi_dung'] ?>" <?= $userFilter === (int) $user['ma_nguoi_dung'] ? 'selected' : '' ?>><?= admin_e($user['ho_ten']) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="group">Chức năng</label>
            <select id="group" name="group"><option value="">Tất cả</option><?php foreach (AUDIT_GROUPS as $key => $label): ?><option value="<?= admin_e($key) ?>" <?= $groupFilter === $key ? 'selected' : '' ?>><?= admin_e($label) ?></option><?php endforeach; ?></select></div>
        <div class="field"><label for="from">Từ ngày</label><input id="from" type="date" name="from" value="<?= admin_e($from ?? '') ?>"></div>
        <div class="field"><label for="to">Đến ngày</label><input id="to" type="date" name="to" value="<?= admin_e($to ?? '') ?>"></div>
        <div class="field grow"><label for="q">Từ khóa (mã vé, nội dung, tên)</label><input id="q" name="q" value="<?= admin_e($search) ?>"></div>
        <button class="button button-primary" type="submit">Lọc</button><a class="button button-light" href="audit.php">Xóa lọc</a>
    </form>
</section>

<section class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Thời gian</th><th>Người thực hiện</th><th>Hành động</th><th>Đối tượng</th><th>Chi tiết</th><th>IP</th></tr></thead>
        <tbody>
        <?php if (!$logs): ?><tr><td colspan="6" class="empty-state">Không có bản ghi phù hợp.</td></tr><?php endif; ?>
        <?php foreach ($logs as $log): ?>
            <tr>
                <td class="nowrap"><?= admin_e(date('d/m/Y H:i:s', strtotime($log['thoi_gian']))) ?></td>
                <td><?= admin_e($log['ten_nguoi_dung'] ?: 'Hệ thống') ?></td>
                <td><strong><?= admin_e(audit_action_label($log['hanh_dong'])) ?></strong><br><span class="muted small"><?= admin_e($log['hanh_dong']) ?></span></td>
                <td><?= admin_e($log['doi_tuong']) ?><?= $log['ma_doi_tuong'] !== null && $log['ma_doi_tuong'] !== '' ? ' <span class="muted small">#' . admin_e($log['ma_doi_tuong']) . '</span>' : '' ?></td>
                <td><?= admin_e($log['chi_tiet'] ?: '—') ?></td>
                <td class="nowrap muted small"><?= admin_e($log['dia_chi_ip'] ?: '—') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
    <?php if ($pages > 1): ?>
    <div class="pager">
        <span class="muted small">Trang <?= $page ?> / <?= $pages ?></span>
        <span class="inline-form">
            <?php if ($page > 1): ?><a class="button button-light button-small" href="audit.php?<?= admin_e($query(['page' => $page - 1])) ?>">← Trước</a><?php endif; ?>
            <?php if ($page < $pages): ?><a class="button button-light button-small" href="audit.php?<?= admin_e($query(['page' => $page + 1])) ?>">Sau →</a><?php endif; ?>
        </span>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
