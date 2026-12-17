<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this reset tool from the command line.\n");
}

$host = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$database = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';

if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    throw new InvalidArgumentException('WEBSITE_DB_NAME may contain only letters, numbers, and underscores.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection = new mysqli($host, $username, $password);
$connection->set_charset('utf8mb4');

$connection->query("DROP DATABASE IF EXISTS `$database`");
$connection->query("CREATE DATABASE `$database` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
$connection->select_db($database);

$dumpPath = __DIR__ . '/../../database/website_tainguyen.sql';
$dump = file_get_contents($dumpPath);
if ($dump === false) {
    throw new RuntimeException('Could not read the database dump.');
}

$connection->multi_query($dump);
do {
    if ($result = $connection->store_result()) {
        $result->free();
    }
} while ($connection->more_results() && $connection->next_result());

foreach ([
    '007_payment_flow.sql',
    '008_recruitment_applications.sql',
    '009_admin_permissions_audit.sql',
    '010_tour_content.sql',
    '011_tour_descriptions.sql',
    '012_service_banners.sql',
    '013_customer_reviews.sql',
    '014_staff_roles.sql',
] as $migrationFile) {
    $migrationPath = __DIR__ . '/../../database/migrations/' . $migrationFile;
    $migration = file_get_contents($migrationPath);
    if ($migration === false) {
        throw new RuntimeException("Could not read migration: $migrationFile");
    }

    $connection->multi_query($migration);
    do {
        if ($result = $connection->store_result()) {
            $result->free();
        }
    } while ($connection->more_results() && $connection->next_result());
}

$connection->begin_transaction();
$connection->query('SET FOREIGN_KEY_CHECKS = 0');

$tablesToClear = [
    'lich_su_thanh_toan',
    'thanh_toan',
    'chi_tiet_hang',
    'dat_dich_vu',
    'chi_tiet_ve',
    'dat_ve',
    'chuyen_xe',
    'ghe_xe',
    'ho_so_ung_tuyen',
    'lien_he',
    'danh_gia',
    'nhat_ky_hoat_dong',
    'quyen_nguoi_dung',
    'ho_so_tai_xe',
];
foreach ($tablesToClear as $table) {
    $check = $connection->query("SHOW TABLES LIKE '$table'");
    if ($check && $check->num_rows > 0) {
        $connection->query("TRUNCATE TABLE `$table`");
    }
}

$connection->query('TRUNCATE TABLE nguoi_dung');
$connection->query("DELETE FROM gio_khoi_hanh_tuyen");

$hash = password_hash('12345678', PASSWORD_BCRYPT);
$staffPassword = $hash;
$accounts = [
    ['Demo Admin', 'admin@example.com', '0900000000', 'quan_tri'],
    ['Nhân viên Điều hành Demo', 'manage@example.com', '0900000001', 'dieu_hanh'],
    ['Nhân viên Phòng vé', 'staff@example.com', '0900000002', 'phong_ve'],
    ['Khách hàng Demo', 'customer@example.com', '0900000003', 'khach_hang'],
];

$insertAccount = $connection->prepare(
    'INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, dia_chi, trang_thai)
     SELECT ma_vai_tro, ?, ?, ?, ?, NULL, "hoat_dong"
     FROM vai_tro WHERE ten_vai_tro = ?'
);
foreach ($accounts as [$name, $email, $phone, $role]) {
    $insertAccount->bind_param('sssss', $name, $email, $phone, $staffPassword, $role);
    $insertAccount->execute();
}
$insertAccount->close();

$connection->query("UPDATE tuyen_duong SET trang_thai = 'tam_ngung' WHERE slug IN ('da-lat', 'nha-trang')");
$connection->query("DELETE FROM gio_khoi_hanh_tuyen WHERE ma_tuyen IN (SELECT ma_tuyen FROM tuyen_duong WHERE slug IN ('da-lat', 'nha-trang'))");

$southernSlugs = [
    'sai-gon-bac-lieu',
    'can-tho-ca-mau',
    'sai-gon-can-tho',
    'sai-gon-ca-mau',
    'sai-gon-chau-doc',
    'sai-gon-rach-gia',
    'soc-trang',
    'binh-duong',
    'vung-tau',
    'ca-mau',
    'can-tho',
    'rach-gia',
    'tp-hcm',
];
$southernSlugSql = implode(
    ',',
    array_map(static fn(string $slug): string => "'" . str_replace("'", "''", $slug) . "'", $southernSlugs)
);
$connection->query("UPDATE tuyen_duong SET trang_thai = 'hoat_dong' WHERE slug IN ($southernSlugSql)");

$connection->query('DELETE FROM ghe_xe');
$vehicles = $connection->query('SELECT ma_xe, ma_loai_xe FROM xe WHERE trang_thai = "hoat_dong" ORDER BY ma_xe');
$vehicleIds = [];
while ($vehicle = $vehicles->fetch_assoc()) {
    $vehicleIds[] = (int)$vehicle['ma_xe'];
}

$insertSeat = $connection->prepare('INSERT INTO ghe_xe (ma_xe, so_ghe, tang) VALUES (?, ?, ?)');
foreach ($vehicleIds as $vehicleId) {
    $vehicleCapacity = (int)$connection->query(
        "SELECT lx.so_ghe FROM xe x INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe WHERE x.ma_xe = " . $vehicleId
    )->fetch_assoc()['so_ghe'];

    for ($seatNumber = 1; $seatNumber <= $vehicleCapacity; $seatNumber++) {
        $code = 'A' . str_pad((string)$seatNumber, 2, '0', STR_PAD_LEFT);
        $tier = $seatNumber > 22 ? 2 : 1;
        $insertSeat->bind_param('isi', $vehicleId, $code, $tier);
        $insertSeat->execute();
    }
}
$insertSeat->close();

$routes = [];
$routesResult = $connection->query(
    "SELECT td.ma_tuyen, td.gia_ve_co_ban, td.gia_ve_giuong_nam, td.thoi_gian_phut
     FROM tuyen_duong td
     WHERE td.trang_thai = 'hoat_dong'
       AND td.slug IN ($southernSlugSql)
     ORDER BY td.ma_tuyen"
);
while ($route = $routesResult->fetch_assoc()) {
    $routes[] = $route;
}

$scheduleStatement = $connection->prepare(
    'SELECT gio_chay FROM gio_khoi_hanh_tuyen WHERE ma_tuyen = ? ORDER BY gio_chay'
);
$insertTrip = $connection->prepare(
    'INSERT INTO chuyen_xe (ma_tuyen, ma_xe, ma_tai_xe, gio_khoi_hanh, gio_den_du_kien, gia_ve, trang_thai)
     VALUES (?, ?, NULL, ?, ?, ?, "mo_ban")'
);

$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
for ($day = 0; $day <= 7; $day++) {
    $date = $now->modify("+$day day");
    foreach ($routes as $index => $route) {
        $routeId = (int)$route['ma_tuyen'];
        $scheduleStatement->bind_param('i', $routeId);
        $scheduleStatement->execute();
        $scheduleRows = $scheduleStatement->get_result();
        $times = [];
        while ($schedule = $scheduleRows->fetch_assoc()) {
            $times[] = $schedule['gio_chay'];
        }

        if (count($times) === 0) {
            $times = ['05:30:00', '09:30:00', '14:00:00', '18:30:00', '22:00:00'];
        }

        $vehicleId = $vehicleIds[($index + $day) % count($vehicleIds)];
        foreach ($times as $time) {
            $departure = new DateTimeImmutable($date->format('Y-m-d') . ' ' . $time, new DateTimeZone('Asia/Ho_Chi_Minh'));
            if ($departure <= $now) {
                continue;
            }

            $duration = (int)$route['thoi_gian_phut'];
            $arrival = $departure->modify("+$duration minutes");
            $fare = (float)$route['gia_ve_co_ban'];
            $departureText = $departure->format('Y-m-d H:i:s');
            $arrivalText = $arrival->format('Y-m-d H:i:s');
            $insertTrip->bind_param('iissd', $routeId, $vehicleId, $departureText, $arrivalText, $fare);
            $insertTrip->execute();
        }
    }
}
$scheduleStatement->close();
$insertTrip->close();

$connection->query('SET FOREIGN_KEY_CHECKS = 1');
$connection->commit();

$tripCount = (int)$connection->query('SELECT COUNT(*) AS total FROM chuyen_xe')->fetch_assoc()['total'];
$routeCount = (int)$connection->query("SELECT COUNT(*) AS total FROM tuyen_duong WHERE trang_thai = 'hoat_dong'")->fetch_assoc()['total'];
$accountCount = (int)$connection->query('SELECT COUNT(*) AS total FROM nguoi_dung')->fetch_assoc()['total'];

echo "Demo database reset complete.\n";
echo "Southern routes: $routeCount\n";
echo "Trips from today through 7 days: $tripCount\n";
echo "Demo accounts: $accountCount\n";
echo "Staff login: manage@example.com / 12345678\n";
