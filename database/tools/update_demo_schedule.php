<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this schedule updater from the command line.\n");
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

$host = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$database = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';

if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    throw new InvalidArgumentException('WEBSITE_DB_NAME may contain only letters, numbers, and underscores.');
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection = new mysqli($host, $username, $password, $database);
$connection->set_charset('utf8mb4');

$timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
$now = new DateTimeImmutable('now', $timezone);
$targetDate = $now->modify('+7 days')->format('Y-m-d');
$fallbackTimes = ['05:30:00', '09:30:00', '14:00:00', '18:30:00', '22:00:00'];

$routesResult = $connection->query(
    "SELECT ma_tuyen, gia_ve_co_ban, thoi_gian_phut
     FROM tuyen_duong
     WHERE trang_thai = 'hoat_dong'
       AND nhom_tuyen IN ('Đông Nam Bộ', 'Đồng bằng sông Cửu Long')
     ORDER BY ma_tuyen"
);
$routes = [];
while ($route = $routesResult->fetch_assoc()) {
    $routes[] = $route;
}

$vehicleResult = $connection->query(
    "SELECT ma_xe
     FROM xe
     WHERE trang_thai = 'hoat_dong'
     ORDER BY ma_xe"
);
$vehicleIds = [];
while ($vehicle = $vehicleResult->fetch_assoc()) {
    $vehicleIds[] = (int)$vehicle['ma_xe'];
}

if (!$routes) {
    throw new RuntimeException('No active Southern routes were found.');
}
if (!$vehicleIds) {
    throw new RuntimeException('No active vehicles were found.');
}

$scheduleStatement = $connection->prepare(
    'SELECT gio_chay FROM gio_khoi_hanh_tuyen WHERE ma_tuyen = ? ORDER BY gio_chay'
);
$existingStatement = $connection->prepare(
    'SELECT ma_chuyen FROM chuyen_xe WHERE ma_tuyen = ? AND gio_khoi_hanh = ? LIMIT 1'
);
$insertStatement = $connection->prepare(
    'INSERT INTO chuyen_xe (ma_tuyen, ma_xe, ma_tai_xe, gio_khoi_hanh, gio_den_du_kien, gia_ve, trang_thai)
     VALUES (?, ?, NULL, ?, ?, ?, "mo_ban")'
);

$added = 0;
$alreadyScheduled = 0;
$connection->begin_transaction();

try {
    foreach ($routes as $routeIndex => $route) {
        $routeId = (int)$route['ma_tuyen'];
        $durationMinutes = (int)$route['thoi_gian_phut'];
        $fare = (float)$route['gia_ve_co_ban'];
        $scheduleStatement->bind_param('i', $routeId);
        $scheduleStatement->execute();
        $scheduleResult = $scheduleStatement->get_result();
        $times = [];
        while ($schedule = $scheduleResult->fetch_assoc()) {
            $times[] = $schedule['gio_chay'];
        }
        $scheduleResult->free();

        if (!$times) {
            $times = $fallbackTimes;
        }

        foreach ($times as $timeIndex => $time) {
            $departure = new DateTimeImmutable($targetDate . ' ' . $time, $timezone);
            $departureText = $departure->format('Y-m-d H:i:s');
            $existingStatement->bind_param('is', $routeId, $departureText);
            $existingStatement->execute();
            $existingResult = $existingStatement->get_result();
            $exists = $existingResult->num_rows > 0;
            $existingResult->free();

            if ($exists) {
                $alreadyScheduled++;
                continue;
            }

            $vehicleId = $vehicleIds[($routeIndex + $timeIndex) % count($vehicleIds)];
            $arrivalText = $departure
                ->modify('+' . $durationMinutes . ' minutes')
                ->format('Y-m-d H:i:s');
            $insertStatement->bind_param(
                'iissd',
                $routeId,
                $vehicleId,
                $departureText,
                $arrivalText,
                $fare
            );
            $insertStatement->execute();
            $added++;
        }
    }

    $connection->commit();
} catch (Throwable $error) {
    $connection->rollback();
    throw $error;
} finally {
    $scheduleStatement->close();
    $existingStatement->close();
    $insertStatement->close();
}

echo "Schedule update complete for $targetDate.\n";
echo "Trips added: $added\n";
echo "Already scheduled: $alreadyScheduled\n";
