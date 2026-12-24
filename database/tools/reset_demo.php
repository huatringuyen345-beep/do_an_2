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
    '015_service_hotel_stop_catalog.sql',
    '016_news_word_document.sql',
    '017_route_stops_and_hotel_partners.sql',
    '018_route_stop_images.sql',
    '019_return_routes_and_tour_combos.sql',
    '020_vehicle_suppliers.sql',
    '022_customer_notifications.sql',
    '023_vehicle_fleet_groups.sql',
    '024_featured_tours_and_real_names.sql',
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
    'tour_combo_yeu_cau',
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
    ['Nguyễn Văn Minh', 'admin@example.com', '0900000000', 'quan_tri'],
    ['Trần Thị Mai', 'manage@example.com', '0900000001', 'dieu_hanh'],
    ['Lê Văn Hùng', 'staff@example.com', '0900000002', 'phong_ve'],
    ['Phạm Thu Hà', 'logistics@example.com', '0900000004', 'logistics'],
    ['Vũ Hoàng Anh', 'marketing@example.com', '0900000005', 'marketing'],
    ['Nguyễn Thị Lan', 'customer@example.com', '0900000003', 'khach_hang'],
    ['Trần Minh Khoa', 'khoa.khach@example.com', '0912333444', 'khach_hang'],
    ['Lê Ngọc Trâm', 'tram.khach@example.com', '0913555666', 'khach_hang'],
    ['Phạm Quang Dũng', 'dung.khach@example.com', '0914777888', 'khach_hang'],
    ['Võ Thị Hương', 'huong.khach@example.com', '0916999000', 'khach_hang'],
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

$driverInsert = $connection->prepare(
    'INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, dia_chi, trang_thai)
     SELECT ma_vai_tro, ?, ?, ?, ?, ?, "hoat_dong"
     FROM vai_tro WHERE ten_vai_tro = "tai_xe"'
);
for ($driverIndex = 1; $driverIndex <= 20; $driverIndex++) {
    $driverName = 'Tài xế Nguyễn Văn ' . str_pad((string) $driverIndex, 2, '0', STR_PAD_LEFT);
    $driverEmail = 'taixe' . str_pad((string) $driverIndex, 2, '0', STR_PAD_LEFT) . '@example.com';
    $driverPhone = '090810' . str_pad((string) $driverIndex, 4, '0', STR_PAD_LEFT);
    $driverAddress = 'Bạc Liêu';
    $driverInsert->bind_param('sssss', $driverName, $driverEmail, $driverPhone, $staffPassword, $driverAddress);
    $driverInsert->execute();
}
$driverInsert->close();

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
    'soc-trang-bac-lieu',
    'binh-duong-bac-lieu',
    'vung-tau-bac-lieu',
    'ca-mau-bac-lieu',
    'can-tho-bac-lieu',
    'rach-gia-bac-lieu',
    'tp-hcm-bac-lieu',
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
$regularVehiclesByType = [];
$regularVehicles = $connection->query(
    'SELECT ma_xe, ma_loai_xe FROM xe WHERE trang_thai = "hoat_dong" AND nhom_phan_bo = "thuong" ORDER BY ma_loai_xe, ma_xe'
);
while ($vehicle = $regularVehicles->fetch_assoc()) {
    $regularVehiclesByType[(int) $vehicle['ma_loai_xe']][] = (int) $vehicle['ma_xe'];
}
if (!$regularVehiclesByType) {
    throw new RuntimeException('No regular-fleet vehicles are available.');
}

$insertSeat = $connection->prepare('INSERT INTO ghe_xe (ma_xe, so_ghe, tang) VALUES (?, ?, ?)');
foreach ($vehicleIds as $vehicleId) {
    $vehRow = $connection->query(
        "SELECT lx.so_ghe, lx.ten_loai_xe FROM xe x INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe WHERE x.ma_xe = " . $vehicleId
    )->fetch_assoc();
    $vehicleCapacity = (int) $vehRow['so_ghe'];
    $typeLower = mb_strtolower((string) $vehRow['ten_loai_xe'], 'UTF-8');
    $isSleeper = str_contains($typeLower, 'giường') || str_contains($typeLower, 'phòng');

    if ($isSleeper) {
        $lowerCount = (int) ceil($vehicleCapacity / 2);
        $upperCount = (int) floor($vehicleCapacity / 2);
        for ($seatNumber = 1; $seatNumber <= $lowerCount; $seatNumber++) {
            $code = 'D' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
            $tier = 1;
            $insertSeat->bind_param('isi', $vehicleId, $code, $tier);
            $insertSeat->execute();
        }
        for ($seatNumber = 1; $seatNumber <= $upperCount; $seatNumber++) {
            $code = 'T' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
            $tier = 2;
            $insertSeat->bind_param('isi', $vehicleId, $code, $tier);
            $insertSeat->execute();
        }
    } else {
        for ($seatNumber = 1; $seatNumber <= $vehicleCapacity; $seatNumber++) {
            $code = 'G' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
            $tier = 1;
            $insertSeat->bind_param('isi', $vehicleId, $code, $tier);
            $insertSeat->execute();
        }
    }
}
$insertSeat->close();

$connection->query("UPDATE xe SET nhom_phan_bo = 'thuong'");
$connection->query(
    "INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai, nhom_phan_bo)
     VALUES
     (2, 'TN-TOUR-G01', 'Ghế ngồi Tour 01', 'hoat_dong', 'tour'),
     (2, 'TN-TOUR-G02', 'Ghế ngồi Tour 02', 'hoat_dong', 'tour'),
     (2, 'TN-TOUR-G03', 'Ghế ngồi Tour 03', 'hoat_dong', 'tour'),
     (2, 'TN-TOUR-G04', 'Ghế ngồi Tour 04', 'hoat_dong', 'tour'),
     (2, 'TN-TOUR-G05', 'Ghế ngồi Tour 05', 'hoat_dong', 'tour'),
     (1, 'TN-TOUR-B01', 'Giường nằm Tour 01', 'hoat_dong', 'tour'),
     (1, 'TN-TOUR-B02', 'Giường nằm Tour 02', 'hoat_dong', 'tour'),
     (1, 'TN-TOUR-B03', 'Giường nằm Tour 03', 'hoat_dong', 'tour'),
     (1, 'TN-TOUR-B04', 'Giường nằm Tour 04', 'hoat_dong', 'tour'),
     (1, 'TN-TOUR-B05', 'Giường nằm Tour 05', 'hoat_dong', 'tour')"
);
$tourVehicles = $connection->query(
    "SELECT x.ma_xe, lx.so_ghe, lx.ten_loai_xe
     FROM xe x
     INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
     WHERE x.nhom_phan_bo = 'tour'"
);
$insertTourSeat = $connection->prepare('INSERT IGNORE INTO ghe_xe (ma_xe, so_ghe, tang) VALUES (?, ?, ?)');
while ($tourVehicle = $tourVehicles->fetch_assoc()) {
    $tourVehicleId = (int) $tourVehicle['ma_xe'];
    $tourCapacity = (int) $tourVehicle['so_ghe'];
    $typeLower = mb_strtolower((string) $tourVehicle['ten_loai_xe'], 'UTF-8');
    $isSleeper = str_contains($typeLower, 'giường') || str_contains($typeLower, 'phòng');
    if ($isSleeper) {
        $lowerCount = (int) ceil($tourCapacity / 2);
        $upperCount = (int) floor($tourCapacity / 2);
        for ($seatNumber = 1; $seatNumber <= $lowerCount; $seatNumber++) {
            $code = 'D' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
            $tier = 1;
            $insertTourSeat->bind_param('isi', $tourVehicleId, $code, $tier);
            $insertTourSeat->execute();
        }
        for ($seatNumber = 1; $seatNumber <= $upperCount; $seatNumber++) {
            $code = 'T' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
            $tier = 2;
            $insertTourSeat->bind_param('isi', $tourVehicleId, $code, $tier);
            $insertTourSeat->execute();
        }
    } else {
        for ($seatNumber = 1; $seatNumber <= $tourCapacity; $seatNumber++) {
            $code = 'G' . str_pad((string) $seatNumber, 2, '0', STR_PAD_LEFT);
            $tier = 1;
            $insertTourSeat->bind_param('isi', $tourVehicleId, $code, $tier);
            $insertTourSeat->execute();
        }
    }
}
$insertTourSeat->close();

$routes = [];
$routesResult = $connection->query(
    "SELECT td.ma_tuyen, td.khoang_cach_km, td.gia_ve_co_ban, td.gia_ve_giuong_nam, td.thoi_gian_phut
     FROM tuyen_duong td
     WHERE td.trang_thai = 'hoat_dong'
       AND td.slug IN ($southernSlugSql)
     ORDER BY td.ma_tuyen"
);
while ($route = $routesResult->fetch_assoc()) {
    $routes[] = $route;
}

$routeTimes = [
    '05:30:00', '07:30:00', '09:30:00', '11:30:00',
    '13:30:00', '15:30:00', '17:30:00',
];
$insertRouteTime = $connection->prepare(
    'INSERT IGNORE INTO gio_khoi_hanh_tuyen (ma_tuyen, gio_chay) VALUES (?, ?)'
);
foreach ($routes as $route) {
    $routeId = (int) $route['ma_tuyen'];
    foreach ($routeTimes as $routeTime) {
        $insertRouteTime->bind_param('is', $routeId, $routeTime);
        $insertRouteTime->execute();
    }
}
$insertRouteTime->close();

$scheduleStatement = $connection->prepare(
    'SELECT gio_chay FROM gio_khoi_hanh_tuyen WHERE ma_tuyen = ? ORDER BY gio_chay'
);
$insertTrip = $connection->prepare(
    'INSERT INTO chuyen_xe (ma_tuyen, ma_xe, ma_tai_xe, gio_khoi_hanh, gio_den_du_kien, gia_ve, trang_thai)
     VALUES (?, ?, NULL, ?, ?, ?, "mo_ban")'
);

$now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));
$regularSeatVehicles = array_merge($regularVehiclesByType[2] ?? [], $regularVehiclesByType[3] ?? []);
$regularBedVehicles = array_merge($regularVehiclesByType[1] ?? [], $regularVehiclesByType[4] ?? []);
for ($day = 0; $day <= 17; $day++) {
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
            $times = $routeTimes;
        }

        $seatVehicleId = $regularSeatVehicles[($index + $day) % count($regularSeatVehicles)];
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
            $insertTrip->bind_param('iissd', $routeId, $seatVehicleId, $departureText, $arrivalText, $fare);
            $insertTrip->execute();

            if ($route['gia_ve_giuong_nam'] !== null && $regularBedVehicles) {
                $bedVehicleId = $regularBedVehicles[($index + $day) % count($regularBedVehicles)];
                $bedFare = (float)$route['gia_ve_giuong_nam'];
                $insertTrip->bind_param('iissd', $routeId, $bedVehicleId, $departureText, $arrivalText, $bedFare);
                $insertTrip->execute();
            }
        }
    }
}

$tourVehiclesByType = [];
$tourVehicleResult = $connection->query(
    'SELECT x.ma_xe, x.ma_loai_xe
     FROM xe x
     WHERE x.trang_thai = "hoat_dong" AND x.nhom_phan_bo = "tour"
     ORDER BY x.ma_loai_xe, x.ma_xe'
);
while ($vehicle = $tourVehicleResult->fetch_assoc()) {
    $tourVehiclesByType[(int) $vehicle['ma_loai_xe']][] = (int) $vehicle['ma_xe'];
}

for ($day = 0; $day <= 20; $day++) {
    $date = $now->modify("+$day day");
    foreach ($routes as $index => $route) {
        $routeId = (int) $route['ma_tuyen'];
        foreach ($routeTimes as $timeIndex => $time) {
            $departure = new DateTimeImmutable($date->format('Y-m-d') . ' ' . $time, new DateTimeZone('Asia/Ho_Chi_Minh'));
            if ($departure <= $now) {
                continue;
            }
            $duration = (int) $route['thoi_gian_phut'];
            $arrival = $departure->modify("+$duration minutes");
            $departureText = $departure->format('Y-m-d H:i:s');
            $arrivalText = $arrival->format('Y-m-d H:i:s');

            if (!empty($tourVehiclesByType[2])) {
                $seatTourId = $tourVehiclesByType[2][($index + $day + $timeIndex) % count($tourVehiclesByType[2])];
                $fare = (float) $route['gia_ve_co_ban'];
                $insertTrip->bind_param('iissd', $routeId, $seatTourId, $departureText, $arrivalText, $fare);
                $insertTrip->execute();
            }
            if (!empty($tourVehiclesByType[1])) {
                $bedTourId = $tourVehiclesByType[1][($index + $day + $timeIndex) % count($tourVehiclesByType[1])];
                $bedFare = $route['gia_ve_giuong_nam'] !== null ? (float) $route['gia_ve_giuong_nam'] : (float) $route['gia_ve_co_ban'];
                $insertTrip->bind_param('iissd', $routeId, $bedTourId, $departureText, $arrivalText, $bedFare);
                $insertTrip->execute();
            }
        }
    }
}
$scheduleStatement->close();
$insertTrip->close();

$driverIds = [];
$driverRows = $connection->query(
    "SELECT nd.ma_nguoi_dung
     FROM nguoi_dung nd
     INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
     WHERE vt.ten_vai_tro = 'tai_xe' AND nd.trang_thai = 'hoat_dong'
     ORDER BY nd.ma_nguoi_dung"
);
while ($driver = $driverRows->fetch_assoc()) {
    $driverIds[] = (int) $driver['ma_nguoi_dung'];
}
if ($driverIds) {
    $assignDriver = $connection->prepare('UPDATE chuyen_xe SET ma_tai_xe = ? WHERE ma_chuyen = ?');
    $tripRows = $connection->query(
        "SELECT ma_chuyen FROM chuyen_xe
         WHERE trang_thai = 'mo_ban' AND ma_tai_xe IS NULL
         ORDER BY gio_khoi_hanh, ma_chuyen"
    );
    $tripIndex = 0;
    while ($trip = $tripRows->fetch_assoc()) {
        $driverId = $driverIds[$tripIndex % count($driverIds)];
        $tripId = (int) $trip['ma_chuyen'];
        $assignDriver->bind_param('ii', $driverId, $tripId);
        $assignDriver->execute();
        $tripIndex++;
    }
    $assignDriver->close();
}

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
