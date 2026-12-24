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
$fallbackTimes = ['05:30:00', '07:30:00', '09:30:00', '11:30:00', '13:30:00', '15:30:00', '17:30:00'];

$options = getopt('', ['from:', 'to:', 'region::']);
$fromDate = $options['from'] ?? null;
$toDate = $options['to'] ?? null;
$region = $options['region'] ?? 'mien-tay';

$validateDate = static function ($value, string $name): string {
    if (!is_string($value) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)) {
        throw new InvalidArgumentException("Invalid --$name date. Use Y-m-d.");
    }
    [$year, $month, $day] = array_map('intval', explode('-', $value));
    if (!checkdate($month, $day, $year)) {
        throw new InvalidArgumentException("Invalid --$name date.");
    }
    return $value;
};

$defaultFrom = (new DateTimeImmutable('now', $timezone))->modify('+7 days')->format('Y-m-d');
$fromDate = $validateDate($fromDate ?? $defaultFrom, 'from');
$toDate = $validateDate($toDate ?? $fromDate, 'to');

if ($toDate < $fromDate) {
    throw new InvalidArgumentException('The --to date must be on or after the --from date.');
}

$regionFilters = [
    'mien-tay' => "AND (t.nhom_tuyen = 'Đồng bằng sông Cửu Long')",
    'mien-nam' => "AND t.nhom_tuyen IN ('Đồng bằng sông Cửu Long', 'Đông Nam Bộ')",
    'all' => '',
];
if (!isset($regionFilters[$region])) {
    throw new InvalidArgumentException('Invalid --region. Use mien-tay, mien-nam, or all.');
}

$routesResult = $connection->query(
    "SELECT t.ma_tuyen, t.gia_ve_co_ban, t.thoi_gian_phut
     FROM tuyen_duong t
     WHERE t.trang_thai = 'hoat_dong'
     " . $regionFilters[$region] . "
     ORDER BY t.ma_tuyen"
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
    $target = new DateTimeImmutable($fromDate, $timezone);
    $end = new DateTimeImmutable($toDate, $timezone);

    while ($target <= $end) {
        $targetDate = $target->format('Y-m-d');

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

        $target = $target->modify('+1 day');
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

echo "Schedule update complete for $fromDate through $toDate ($region).\n";
echo "Trips added: $added\n";
echo "Already scheduled: $alreadyScheduled\n";
