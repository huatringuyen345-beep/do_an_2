<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this schedule generator from the command line.\n");
}

date_default_timezone_set('Asia/Ho_Chi_Minh');

$host = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$database = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';
if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
    throw new InvalidArgumentException('WEBSITE_DB_NAME may contain only letters, numbers, and underscores.');
}

$options = getopt('', ['from::']);
$timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
$defaultStart = (new DateTimeImmutable('tomorrow', $timezone))->format('Y-m-d');
$fromDate = $options['from'] ?? $defaultStart;
if (!is_string($fromDate) || preg_match('/^\d{4}-\d{2}-\d{2}$/', $fromDate) !== 1) {
    throw new InvalidArgumentException('Use --from=YYYY-MM-DD.');
}
[$year, $month, $day] = array_map('intval', explode('-', $fromDate));
if (!checkdate($month, $day, $year)) {
    throw new InvalidArgumentException('The --from date is invalid.');
}
$startDate = new DateTimeImmutable($fromDate, $timezone);
$today = new DateTimeImmutable('today', $timezone);
if ($startDate <= $today) {
    throw new InvalidArgumentException('The schedule must start after today so all routes remain in the future.');
}
$endExclusive = $startDate->modify('+7 days');
$scheduleEnd = $endExclusive->format('Y-m-d H:i:s');
$scheduleStart = $startDate->format('Y-m-d 00:00:00');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection = new mysqli($host, $username, $password, $database);
$connection->set_charset('utf8mb4');

$routeResult = $connection->query(
    "SELECT outbound.ma_tuyen AS outbound_id, outbound.slug AS outbound_slug,
            outbound.khoang_cach_km AS outbound_km,
            outbound.thoi_gian_phut AS outbound_duration, outbound.gia_ve_co_ban AS outbound_fare,
            ret.ma_tuyen AS return_id, ret.slug AS return_slug,
            ret.khoang_cach_km AS return_km,
            ret.thoi_gian_phut AS return_duration, ret.gia_ve_co_ban AS return_fare
     FROM tuyen_khu_hoi pair
     INNER JOIN tuyen_duong outbound ON outbound.ma_tuyen = pair.ma_tuyen_di
     INNER JOIN tuyen_duong ret ON ret.ma_tuyen = pair.ma_tuyen_ve
     WHERE outbound.slug IN ('soc-trang', 'binh-duong', 'vung-tau', 'da-lat', 'nha-trang',
                              'ca-mau', 'can-tho', 'rach-gia', 'tp-hcm')
       AND outbound.trang_thai = 'hoat_dong'
       AND ret.trang_thai = 'hoat_dong'
     ORDER BY FIELD(outbound.slug, 'soc-trang', 'binh-duong', 'vung-tau', 'da-lat', 'nha-trang',
                                   'ca-mau', 'can-tho', 'rach-gia', 'tp-hcm')"
);
$routePairs = [];
while ($row = $routeResult->fetch_assoc()) {
    $routePairs[] = [
        'outbound' => [
            'id' => (int) $row['outbound_id'],
            'slug' => (string) $row['outbound_slug'],
            'km' => (float) $row['outbound_km'],
            'duration' => (int) $row['outbound_duration'],
            'fare' => (float) $row['outbound_fare'],
        ],
        'return' => [
            'id' => (int) $row['return_id'],
            'slug' => (string) $row['return_slug'],
            'km' => (float) $row['return_km'],
            'duration' => (int) $row['return_duration'],
            'fare' => (float) $row['return_fare'],
        ],
    ];
}
if (count($routePairs) !== 9) {
    throw new RuntimeException('Expected nine active outbound/return route pairs for the 15-day demo schedule.');
}

$vehicleResult = $connection->query(
    "SELECT x.ma_xe, x.ma_loai_xe
     FROM xe x
     WHERE x.trang_thai = 'hoat_dong' AND x.nhom_phan_bo = 'thuong'
     ORDER BY x.ma_loai_xe, x.ma_xe"
);
$vehicleIds = [];
$vehicleIdsByType = [];
while ($vehicle = $vehicleResult->fetch_assoc()) {
    $vehicleId = (int) $vehicle['ma_xe'];
    $vehicleIds[] = $vehicleId;
    $vehicleIdsByType[(int) $vehicle['ma_loai_xe']][] = $vehicleId;
}
if (!$vehicleIds) {
    throw new RuntimeException('No active vehicles are available.');
}

$plannedTrips = [];
$outboundTimes = ['05:30:00', '07:30:00', '09:30:00', '11:30:00', '13:30:00', '15:30:00', '17:30:00'];
$returnTimes = ['05:30:00', '07:30:00', '09:30:00', '11:30:00', '13:30:00', '15:30:00', '17:30:00'];
for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
    $date = $startDate->modify('+' . $dayOffset . ' days')->format('Y-m-d');
    foreach ($routePairs as $index => $pair) {
        foreach ($outboundTimes as $timeIndex => $time) {
            foreach ([
                ['route' => $pair['outbound'], 'time' => $time],
                ['route' => $pair['return'], 'time' => $returnTimes[$timeIndex]],
            ] as $departure) {
                $start = new DateTimeImmutable($date . ' ' . $departure['time'], $timezone);
                $arrival = $start->modify('+' . $departure['route']['duration'] . ' minutes');
                $plannedTrips[] = [
                    'route' => $departure['route'],
                    'departure' => $start,
                    'arrival' => $arrival,
                ];
            }
        }
    }
}
usort($plannedTrips, static function (array $left, array $right): int {
    return $left['departure'] <=> $right['departure'];
});

$cancelStatement = $connection->prepare(
        "UPDATE chuyen_xe c
         SET c.trang_thai = 'da_huy'
         WHERE c.trang_thai = 'mo_ban'
           AND c.gio_khoi_hanh >= ?
           AND c.gio_khoi_hanh < ?
           AND NOT EXISTS (
               SELECT 1
               FROM chi_tiet_ve cv
               INNER JOIN dat_ve dv ON dv.ma_dat_ve_id = cv.ma_dat_ve_id
               WHERE cv.ma_chuyen = c.ma_chuyen
                 AND cv.trang_thai IN ('giu_cho', 'da_xac_nhan')
                 AND dv.trang_thai NOT IN ('da_huy', 'hoan_tien')
           )"
);
$cancelStatement->bind_param('ss', $scheduleStart, $scheduleEnd);
$cancelStatement->execute();
$cancelledCount = $cancelStatement->affected_rows;
$cancelStatement->close();

$connection->begin_transaction();
$transactionStarted = true;
try {
    $busyStatement = $connection->prepare(
        "SELECT trip.ma_xe,
                trip.gio_khoi_hanh,
                COALESCE(
                    trip.gio_den_du_kien,
                    DATE_ADD(trip.gio_khoi_hanh, INTERVAL route.thoi_gian_phut MINUTE)
                ) AS gio_den
         FROM chuyen_xe trip
         INNER JOIN tuyen_duong route ON route.ma_tuyen = trip.ma_tuyen
         WHERE trip.trang_thai NOT IN ('da_huy', 'hoan_thanh')
           AND trip.ma_xe IN (" . implode(',', $vehicleIds) . ")
           AND COALESCE(
                 trip.gio_den_du_kien,
                 DATE_ADD(trip.gio_khoi_hanh, INTERVAL route.thoi_gian_phut MINUTE)
               ) > ?
           AND trip.gio_khoi_hanh < DATE_ADD(?, INTERVAL 1 DAY)
         ORDER BY trip.gio_khoi_hanh"
    );
    $busyStatement->bind_param('ss', $scheduleStart, $scheduleEnd);
    $busyStatement->execute();
    $busyResult = $busyStatement->get_result();
    $vehicleIntervals = array_fill_keys($vehicleIds, []);
    while ($busyTrip = $busyResult->fetch_assoc()) {
        $vehicleId = (int) $busyTrip['ma_xe'];
        $busyStart = new DateTimeImmutable($busyTrip['gio_khoi_hanh'], $timezone);
        $busyEnd = (new DateTimeImmutable($busyTrip['gio_den'], $timezone))->modify('+60 minutes');
        $vehicleIntervals[$vehicleId][] = [
            'start' => $busyStart,
            'end' => $busyEnd,
        ];
    }
    $busyStatement->close();

    $insertStatement = $connection->prepare(
        'INSERT INTO chuyen_xe
            (ma_tuyen, ma_xe, ma_tai_xe, gio_khoi_hanh, gio_den_du_kien, gia_ve, trang_thai)
         VALUES (?, ?, NULL, ?, ?, ?, "mo_ban")'
    );
    $createdCount = 0;
    $outboundCount = 0;
    $returnCount = 0;

    foreach ($plannedTrips as $trip) {
        $departure = $trip['departure'];
        $arrival = $trip['arrival'];
        $occupiedEnd = $arrival->modify('+60 minutes');
        $chosenVehicle = null;
        $lowestWorkload = PHP_INT_MAX;
        $distanceKm = (float) $trip['route']['km'];
        $allowedTypes = $distanceKm <= 120
            ? [3, 2]
            : ($distanceKm <= 280 ? [2, 4, 3] : [1, 4]);
        $eligibleVehicleIds = [];
        foreach ($allowedTypes as $vehicleType) {
            foreach ($vehicleIdsByType[$vehicleType] ?? [] as $vehicleId) {
                $eligibleVehicleIds[] = $vehicleId;
            }
        }

        foreach ($eligibleVehicleIds as $vehicleId) {
            $hasConflict = false;
            foreach ($vehicleIntervals[$vehicleId] as $interval) {
                if ($departure < $interval['end'] && $occupiedEnd > $interval['start']) {
                    $hasConflict = true;
                    break;
                }
            }
            if ($hasConflict) {
                continue;
            }

            $workload = count($vehicleIntervals[$vehicleId]);
            if ($workload < $lowestWorkload) {
                $chosenVehicle = $vehicleId;
                $lowestWorkload = $workload;
            }
        }

        if ($chosenVehicle === null) {
            throw new RuntimeException(
                'No vehicle can cover ' . $trip['route']['slug'] . ' at ' . $departure->format('Y-m-d H:i:s') . '.'
            );
        }

        $departureText = $departure->format('Y-m-d H:i:s');
        $arrivalText = $arrival->format('Y-m-d H:i:s');
        $routeId = $trip['route']['id'];
        $fare = $trip['route']['fare'];
        $insertStatement->bind_param('iissd', $routeId, $chosenVehicle, $departureText, $arrivalText, $fare);
        $insertStatement->execute();
        $vehicleIntervals[$chosenVehicle][] = [
            'start' => $departure,
            'end' => $occupiedEnd,
        ];
        $createdCount++;
        if (substr($trip['route']['slug'], -9) === '-bac-lieu') {
            $returnCount++;
        } else {
            $outboundCount++;
        }
    }
    $insertStatement->close();

    if ($createdCount !== 126 || $outboundCount !== 63 || $returnCount !== 63) {
        throw new RuntimeException('Generated trip totals did not match 63 outbound and 63 return trips.');
    }

    $connection->commit();
    $transactionStarted = false;
} catch (Throwable $error) {
    if ($transactionStarted) {
        $connection->rollback();
    }
    throw $error;
}

echo "Demo schedule rebuilt for {$startDate->format('Y-m-d')} through {$endExclusive->modify('-1 day')->format('Y-m-d')}.\n";
echo "Cancelled future empty trips: $cancelledCount\n";
echo "Created trips: $createdCount (outbound: $outboundCount, return: $returnCount)\n";
