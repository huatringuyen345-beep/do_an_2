<?php
declare(strict_types=1);
/*
 * Hàm dùng chung cho khu quản lý: truy vấn có tham số, phân quyền theo chức năng,
 * nhật ký hoạt động, phương thức thanh toán và đồng bộ trạng thái chuyến.
 *
 * File này được nạp từ _bootstrap.php; không gọi trực tiếp từ trình duyệt.
 */

/**
 * Danh mục quyền chức năng có thể cấp cho nhân viên. Admin luôn có tất cả quyền.
 * Trang "Nhân viên & phân quyền" và "Nhật ký hoạt động" chỉ dành cho admin,
 * không nằm trong danh mục này để nhân viên không thể tự cấp quyền.
 */
const ADMIN_PERMISSIONS = [
    'xem_dashboard' => 'Xem Dashboard',
    'dat_ve' => 'Quản lý đặt vé và bán vé tại quầy',
    'khach_hang' => 'Quản lý khách hàng',
    'xe' => 'Quản lý xe và sơ đồ ghế',
    'tuyen' => 'Quản lý tuyến đường và điểm dừng',
    'chuyen_xe' => 'Quản lý chuyến xe',
    'phan_cong_tai_xe' => 'Phân công tài xế',
    'thanh_toan' => 'Quản lý thanh toán',
    'thong_ke' => 'Thống kê doanh thu',
    'nhan_vien' => 'Quản lý hồ sơ tài xế',
    'dich_vu' => 'Quản lý đơn dịch vụ',
    'lien_he' => 'Xử lý liên hệ khách hàng',
    'noi_dung' => 'Quản lý nội dung website (tin tức, banner)',
];

/** Quyền tạm dùng khi chưa chạy migration 009 (giữ hành vi cũ của nhân viên). */
const ADMIN_LEGACY_PERMISSIONS = ['xem_dashboard', 'dat_ve', 'chuyen_xe', 'xe', 'tuyen', 'dich_vu', 'lien_he'];

/** Nhóm quyền gợi ý theo vị trí; admin có thể chỉnh lại từng quyền sau khi áp dụng. */
const ADMIN_POSITION_PRESETS = [
    'ban_ve' => ['label' => 'Nhân viên bán vé', 'permissions' => ['xem_dashboard', 'dat_ve', 'khach_hang', 'thanh_toan']],
    'dieu_hanh' => ['label' => 'Nhân viên điều hành', 'permissions' => ['xem_dashboard', 'chuyen_xe', 'phan_cong_tai_xe', 'xe', 'tuyen']],
    'cskh' => ['label' => 'Nhân viên chăm sóc khách hàng', 'permissions' => ['xem_dashboard', 'khach_hang', 'lien_he', 'noi_dung']],
];

/** Chạy truy vấn SELECT có tham số và trả về mọi dòng dạng mảng kết hợp. */
function admin_fetch_all(string $sql, string $types = '', array $params = []): array
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $rows = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();

    return $rows;
}

/** Trả về dòng đầu tiên của truy vấn hoặc null nếu không có kết quả. */
function admin_fetch_one(string $sql, string $types = '', array $params = []): ?array
{
    $rows = admin_fetch_all($sql, $types, $params);

    return $rows[0] ?? null;
}

/** Trả về giá trị ở cột đầu tiên của dòng đầu tiên (hoặc $default). */
function admin_scalar(string $sql, string $types = '', array $params = [], $default = 0)
{
    $row = admin_fetch_one($sql, $types, $params);
    if (!$row) {
        return $default;
    }
    $value = reset($row);

    return $value === null ? $default : $value;
}

/** Chạy INSERT/UPDATE/DELETE có tham số; trả về số dòng bị ảnh hưởng. */
function admin_exec(string $sql, string $types = '', array $params = []): int
{
    global $conn;
    $stmt = $conn->prepare($sql);
    if ($types !== '') {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $affected = $stmt->affected_rows;
    $stmt->close();

    return (int) $affected;
}

/** Kiểm tra một bảng có tồn tại trong database hiện tại hay không (có nhớ kết quả). */
function admin_table_exists(string $table): bool
{
    static $cache = [];
    if (!isset($cache[$table])) {
        $cache[$table] = (int) admin_scalar(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
            's',
            [$table]
        ) > 0;
    }

    return $cache[$table];
}

function admin_is_admin(): bool
{
    return ($_SESSION['account']['role'] ?? '') === 'quan_tri';
}

/**
 * Danh sách mã quyền của tài khoản hiện tại. Quyền được đọc lại từ database ở mỗi
 * yêu cầu nên khi admin thu hồi quyền, hiệu lực có ngay.
 */
function admin_permissions(): array
{
    static $cache = null;
    if ($cache !== null) {
        return $cache;
    }
    $all = array_keys(ADMIN_PERMISSIONS);
    if (admin_is_admin()) {
        return $cache = $all;
    }
    try {
        $rows = admin_fetch_all(
            'SELECT ma_quyen FROM quyen_nguoi_dung WHERE ma_nguoi_dung = ?',
            'i',
            [(int) ($_SESSION['account']['id'] ?? 0)]
        );
        $cache = array_values(array_intersect($all, array_column($rows, 'ma_quyen')));
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin permissions unavailable (chưa chạy migration 009?): ' . $exception->getMessage());
        $cache = ADMIN_LEGACY_PERMISSIONS;
    }

    return $cache;
}

/** Tài khoản hiện tại có ít nhất một trong các quyền được nêu hay không. */
function admin_can($permissions): bool
{
    $granted = admin_permissions();
    foreach ((array) $permissions as $permission) {
        if (in_array($permission, $granted, true)) {
            return true;
        }
    }

    return false;
}

/** Dừng với trang 403 nếu tài khoản không có quyền cần thiết. Luôn kiểm tra ở phía máy chủ. */
function admin_require_permission($permissions): void
{
    if (!admin_can($permissions)) {
        admin_forbidden();
    }
}

/** Chỉ cho admin truy cập (phân quyền, quản lý tài khoản nhân viên, nhật ký). */
function admin_require_admin(): void
{
    if (!admin_is_admin()) {
        admin_forbidden();
    }
}

function admin_forbidden(): void
{
    http_response_code(403);
    $activePage = '';
    $pageTitle = 'Không có quyền truy cập';
    require __DIR__ . '/../includes/header.php';
    echo '<div class="notice notice-error" role="alert">Tài khoản của bạn chưa được cấp quyền dùng chức năng này. '
        . 'Vui lòng liên hệ quản trị viên nếu cần bổ sung quyền.</div>';
    require __DIR__ . '/../includes/footer.php';
    exit;
}

/** Trang mặc định sau đăng nhập: chức năng đầu tiên mà tài khoản được phép dùng. */
function admin_home_path(): string
{
    $candidates = [
        ['xem_dashboard', 'modules/dashboard/dashboard.php'],
        ['dat_ve', 'modules/bookings/bookings.php'],
        ['chuyen_xe', 'modules/trips/trips.php'],
        ['thanh_toan', 'modules/payments/payments.php'],
        ['khach_hang', 'modules/users/customers.php'],
        ['xe', 'modules/fleet/fleet.php'],
        ['tuyen', 'modules/fleet/fleet.php'],
        ['dich_vu', 'modules/services/services.php'],
        ['lien_he', 'modules/support/contacts.php'],
        ['thong_ke', 'modules/reports/reports.php'],
        ['nhan_vien', 'modules/users/drivers.php'],
    ];
    foreach ($candidates as [$permission, $path]) {
        if (admin_can($permission)) {
            return $path;
        }
    }

    return 'modules/users/profile.php';
}

/**
 * Ghi nhật ký thao tác quan trọng. Lỗi ghi nhật ký không làm hỏng thao tác chính
 * (ví dụ database chưa có bảng nhat_ky_hoat_dong) mà chỉ được ghi vào error_log.
 */
function admin_log(string $action, string $object = '', $objectId = null, string $detail = ''): void
{
    try {
        $userId = (int) ($_SESSION['account']['id'] ?? 0);
        $userId = $userId > 0 ? $userId : null;
        $name = (string) ($_SESSION['account']['name'] ?? '');
        $ip = substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45);
        $objectKey = $objectId === null ? null : substr((string) $objectId, 0, 40);
        admin_exec(
            'INSERT INTO nhat_ky_hoat_dong (ma_nguoi_dung, ten_nguoi_dung, hanh_dong, doi_tuong, ma_doi_tuong, chi_tiet, dia_chi_ip)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            'issssss',
            [$userId, mb_substr($name, 0, 100, 'UTF-8'), mb_substr($action, 0, 60, 'UTF-8'), mb_substr($object, 0, 60, 'UTF-8'), $objectKey, $detail, $ip]
        );
    } catch (Throwable $exception) {
        error_log('Admin audit log failed: ' . $exception->getMessage());
    }
}

/** Nhãn tiếng Việt cho từng loại tài khoản. */
function admin_role_label(string $role): string
{
    return [
        'quan_tri' => 'Quản trị viên',
        'nhan_vien' => 'Nhân viên',
        'tai_xe' => 'Tài xế',
        'khach_hang' => 'Khách hàng',
    ][$role] ?? $role;
}

/**
 * Cột thanh_toan.phuong_thuc có hai dạng tùy cách dựng database: ENUM (file dump)
 * hoặc mã ngắn nối với bảng phuong_thuc_thanh_toan (chuỗi migration). Hàm này nhận
 * biết dạng đang dùng để ghi đúng giá trị.
 */
function admin_payment_column_is_enum(): bool
{
    static $isEnum = null;
    if ($isEnum === null) {
        $column = admin_fetch_one("SHOW COLUMNS FROM `thanh_toan` LIKE 'phuong_thuc'");
        $isEnum = $column !== null && stripos((string) ($column['Type'] ?? ''), 'enum') === 0;
    }

    return $isEnum;
}

/** Các phương thức thanh toán nghiệp vụ: khóa logic => [nhãn, giá trị mã, giá trị enum, cần mã giao dịch]. */
function admin_payment_methods(): array
{
    return [
        'tien_mat' => ['label' => 'Tiền mặt (tại quầy)', 'code' => 'quay', 'enum' => 'tien_mat', 'needs_reference' => false],
        'chuyen_khoan' => ['label' => 'Chuyển khoản ngân hàng', 'code' => 'ck', 'enum' => 'chuyen_khoan', 'needs_reference' => true],
        'vi_dien_tu' => ['label' => 'Ví điện tử', 'code' => 'vi', 'enum' => 'vi_dien_tu', 'needs_reference' => true],
        'the_ngan_hang' => ['label' => 'Thẻ ngân hàng', 'code' => 'the', 'enum' => 'the_ngan_hang', 'needs_reference' => true],
    ];
}

/** Giá trị cần ghi vào thanh_toan.phuong_thuc cho một phương thức logic. */
function admin_payment_method_value(string $logicalKey): string
{
    $method = admin_payment_methods()[$logicalKey] ?? null;
    if ($method === null) {
        throw new InvalidArgumentException('Phương thức thanh toán không hợp lệ.');
    }

    return admin_payment_column_is_enum() ? $method['enum'] : $method['code'];
}

/** Từ giá trị lưu trong database (mã hoặc enum) suy ra khóa logic, hoặc null nếu không nhận ra. */
function admin_payment_method_key(string $stored): ?string
{
    foreach (admin_payment_methods() as $key => $method) {
        if ($stored === $method['code'] || $stored === $method['enum']) {
            return $key;
        }
    }

    return null;
}

function admin_payment_method_label(string $stored): string
{
    $key = admin_payment_method_key($stored);

    return $key === null ? $stored : admin_payment_methods()[$key]['label'];
}

/** Ghi một dòng vào lịch sử thanh toán (bỏ qua nếu database chưa có migration 007). */
function admin_payment_history(int $bookingId, ?string $reference, string $method, ?string $oldStatus, string $newStatus, $amount, string $note = ''): void
{
    if (!admin_table_exists('lich_su_thanh_toan')) {
        return;
    }
    admin_exec(
        'INSERT INTO lich_su_thanh_toan (ma_dat_ve_id, ma_giao_dich, phuong_thuc, trang_thai_cu, trang_thai_moi, so_tien, ghi_chu)
         VALUES (?, ?, ?, ?, ?, ?, ?)',
        'issssds',
        [$bookingId, $reference, $method, $oldStatus, $newStatus, (float) $amount, $note]
    );
}

/** Cập nhật chuyến giữa "mở bán" và "hết chỗ" theo số ghế đang giữ/đã xác nhận. */
function admin_sync_trip_availability(int $tripId): void
{
    $row = admin_fetch_one(
        "SELECT cx.trang_thai, lx.so_ghe AS suc_chua,
                (SELECT COUNT(DISTINCT ct.ma_ghe) FROM chi_tiet_ve ct
                 WHERE ct.ma_chuyen = cx.ma_chuyen AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')) AS da_dat
         FROM chuyen_xe cx
         INNER JOIN xe x ON x.ma_xe = cx.ma_xe
         INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
         WHERE cx.ma_chuyen = ?",
        'i',
        [$tripId]
    );
    if ($row && in_array($row['trang_thai'], ['mo_ban', 'het_cho'], true)) {
        $newStatus = (int) $row['da_dat'] >= (int) $row['suc_chua'] ? 'het_cho' : 'mo_ban';
        if ($newStatus !== $row['trang_thai']) {
            admin_exec('UPDATE chuyen_xe SET trang_thai = ? WHERE ma_chuyen = ?', 'si', [$newStatus, $tripId]);
        }
    }
}

/** Tạo mã đặt vé ngẫu nhiên khó đoán, ví dụ QV3F9A12BC. Cột ma_dat_ve có ràng buộc duy nhất. */
function admin_new_booking_code(string $prefix = 'QV'): string
{
    return $prefix . strtoupper(bin2hex(random_bytes(4)));
}

/** Mật khẩu tạm 10 ký tự, bỏ các ký tự dễ nhầm (0/O, 1/l/I). */
function admin_random_password(int $length = 10): string
{
    $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }

    return $password;
}

/** Số điện thoại Việt Nam: 9-11 chữ số, cho phép dấu + ở đầu. */
function admin_valid_phone(string $phone): bool
{
    return (bool) preg_match('/^\+?[0-9]{9,11}$/', $phone);
}

/** Đọc số nguyên dương từ mảng đầu vào; trả về 0 nếu không hợp lệ. */
function admin_int($value): int
{
    $result = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    return $result === false ? 0 : (int) $result;
}

/** Đọc ngày dạng Y-m-d từ chuỗi; trả về null nếu sai định dạng. */
function admin_date_or_null($value): ?string
{
    if (!is_string($value) || $value === '') {
        return null;
    }
    $date = DateTime::createFromFormat('Y-m-d', $value);

    return $date && $date->format('Y-m-d') === $value ? $value : null;
}

/** Xuất các dòng ra CSV (UTF-8 có BOM để Excel đọc đúng tiếng Việt) rồi kết thúc yêu cầu. */
function admin_send_csv(string $filename, array $header, array $rows): void
{
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) . '"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, $header);
    foreach ($rows as $row) {
        // Chống CSV injection: ô bắt đầu bằng = + - @ bị Excel hiểu là công thức.
        $row = array_map(static function ($cell) {
            $text = (string) $cell;

            return $text !== '' && strpos("=+-@\t\r", $text[0]) !== false && !is_numeric($text) ? "'" . $text : $text;
        }, $row);
        fputcsv($out, $row);
    }
    fclose($out);
    exit;
}

/**
 * Doanh thu theo tuyến trong khoảng ngày thanh toán [$fromDate, $toDate] (Y-m-d).
 * Chỉ tính vé đã xác nhận của đơn có giao dịch thành công; chia đều khuyến mãi theo
 * tỷ lệ thành_tiền / tổng_tiền của đơn nên tổng các tuyến khớp doanh thu thực thu.
 */
function admin_route_revenue(string $fromDate, string $toDate, int $limit = 0, int $routeId = 0, string $paymentMethod = ''): array
{
    $sql = "SELECT td.ma_tuyen, td.ten_tuyen, COUNT(*) AS so_ve,
                   SUM(IF(dv.tong_tien > 0, ct.gia_ve * dv.thanh_tien / dv.tong_tien, ct.gia_ve)) AS doanh_thu
            FROM chi_tiet_ve ct
            INNER JOIN dat_ve dv ON dv.ma_dat_ve_id = ct.ma_dat_ve_id
            INNER JOIN (SELECT ma_dat_ve_id, MAX(thoi_gian) AS paid_at FROM thanh_toan
                        WHERE trang_thai = 'thanh_cong' GROUP BY ma_dat_ve_id) p ON p.ma_dat_ve_id = dv.ma_dat_ve_id
            INNER JOIN chuyen_xe cx ON cx.ma_chuyen = ct.ma_chuyen
            INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
            WHERE ct.trang_thai = 'da_xac_nhan'
              AND p.paid_at >= ? AND p.paid_at < DATE_ADD(?, INTERVAL 1 DAY)
            ";
    $types = 'ss';
    $params = [$fromDate, $toDate];
    if ($routeId > 0) {
        $sql .= ' AND td.ma_tuyen = ?';
        $types .= 'i';
        $params[] = $routeId;
    }
    if ($paymentMethod !== '') {
        $sql .= " AND EXISTS (
            SELECT 1 FROM thanh_toan tt_filter
            WHERE tt_filter.ma_dat_ve_id = dv.ma_dat_ve_id
              AND tt_filter.trang_thai = 'thanh_cong'
              AND tt_filter.phuong_thuc = ?
        )";
        $types .= 's';
        $params[] = $paymentMethod;
    }
    $sql .= ' GROUP BY td.ma_tuyen, td.ten_tuyen
              ORDER BY doanh_thu DESC';
    if ($limit > 0) {
        $sql .= ' LIMIT ' . $limit;
    }

    return admin_fetch_all($sql, $types, $params);
}

/** Doanh thu thực thu theo từng ngày trong [$fromDate, $toDate]; trả về mảng 'Y-m-d' => số tiền (đủ mọi ngày). */
function admin_daily_revenue(string $fromDate, string $toDate): array
{
    $rows = admin_fetch_all(
        "SELECT DATE(thoi_gian) AS ngay, SUM(so_tien) AS doanh_thu
         FROM thanh_toan
         WHERE trang_thai = 'thanh_cong' AND thoi_gian >= ? AND thoi_gian < DATE_ADD(?, INTERVAL 1 DAY)
         GROUP BY DATE(thoi_gian)",
        'ss',
        [$fromDate, $toDate]
    );
    $byDay = array_column($rows, 'doanh_thu', 'ngay');
    $result = [];
    $cursor = new DateTime($fromDate);
    $end = new DateTime($toDate);
    while ($cursor <= $end) {
        $key = $cursor->format('Y-m-d');
        $result[$key] = (float) ($byDay[$key] ?? 0);
        $cursor->modify('+1 day');
    }

    return $result;
}

/** Giờ đến mặc định khi chuyến chưa nhập giờ đến dự kiến: dùng để so sánh trùng lịch. */
const ADMIN_DEFAULT_TRIP_HOURS = 12;

/**
 * Tìm chuyến chưa hủy làm trùng khung giờ với [$start, $end] (định dạng 'Y-m-d H:i:s') của
 * cùng một xe hoặc cùng một tài xế (QT03, QT04). Hai khoảng trùng nhau khi mỗi khoảng bắt đầu
 * trước lúc khoảng kia kết thúc; chạm đầu mút (đến đúng lúc kia đi) không tính là trùng.
 *
 * @param string $column 'ma_xe' hoặc 'ma_tai_xe'
 * @return array|null Chuyến xung đột đầu tiên (ma_chuyen, gio_khoi_hanh, ten_tuyen) hoặc null.
 */
function admin_find_schedule_conflict(string $column, int $resourceId, string $start, ?string $end, int $excludeTripId = 0): ?array
{
    if (!in_array($column, ['ma_xe', 'ma_tai_xe'], true)) {
        throw new InvalidArgumentException('Cột kiểm tra lịch không hợp lệ.');
    }
    $hours = ADMIN_DEFAULT_TRIP_HOURS;

    return admin_fetch_one(
        "SELECT cx.ma_chuyen, cx.gio_khoi_hanh, td.ten_tuyen
         FROM chuyen_xe cx INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
         WHERE cx.$column = ? AND cx.trang_thai <> 'da_huy' AND cx.ma_chuyen <> ?
           AND cx.gio_khoi_hanh < COALESCE(?, DATE_ADD(?, INTERVAL $hours HOUR))
           AND COALESCE(cx.gio_den_du_kien, DATE_ADD(cx.gio_khoi_hanh, INTERVAL $hours HOUR)) > ?
         ORDER BY cx.gio_khoi_hanh LIMIT 1",
        'iisss',
        [$resourceId, $excludeTripId, $end, $start, $start]
    );
}
