<?php

/**
 * Tạo nhãn hiển thị tuyến đường xuất phát từ Bạc Liêu.
 */
function route_label(array $routeInfo, string $direction = 'di'): string
{
    if ($direction === 've' && !empty($routeInfo['return_route']['name'])) {
        return (string) $routeInfo['return_route']['name'];
    }

    return 'Bạc Liêu – ' . (string)($routeInfo['ten'] ?? '');
}

/**
 * Tạo cấu trúc tầng và danh sách mã ghế/giường theo loại xe và sức chứa.
 * Dùng chung cho cả kiểm tra hợp lệ ở controller lẫn dựng sơ đồ ở giao diện.
 *
 * @return array<int, array{
 *     title: string,
 *     grid_class: string,
 *     aisle_modulo: int,
 *     aisle_remainder: int,
 *     seats: array<int, array{number: int, code: string}>
 * }>
 */
function booking_seat_decks(string $type, int $capacity): array
{
    if ($capacity < 1) {
        return [];
    }

    if ($type === 'ghe') {
        $specs = [[
            'title' => 'Xe ghế ngồi (' . $capacity . ' chỗ)',
            'prefix' => 'G',
            'count' => $capacity,
            'grid_class' => 'sit',
            'aisle_modulo' => 4,
            'aisle_remainder' => 2,
        ]];
    } else {
        $lowerCount = (int)ceil($capacity / 2);
        $upperCount = (int)floor($capacity / 2);
        $specs = [
            [
                'title' => 'Tầng dưới (' . $lowerCount . ' chỗ)',
                'prefix' => 'D',
                'count' => $lowerCount,
                'grid_class' => 'bed',
                'aisle_modulo' => 3,
                'aisle_remainder' => 1,
            ],
            [
                'title' => 'Tầng trên (' . $upperCount . ' chỗ)',
                'prefix' => 'T',
                'count' => $upperCount,
                'grid_class' => 'bed',
                'aisle_modulo' => 3,
                'aisle_remainder' => 1,
            ],
        ];
    }

    $decks = [];
    foreach ($specs as $spec) {
        $seats = [];
        for ($sequenceNumber = 1; $sequenceNumber <= $spec['count']; $sequenceNumber++) {
            $seats[] = [
                'number' => $sequenceNumber,
                'code' => $spec['prefix'] . str_pad((string)$sequenceNumber, 2, '0', STR_PAD_LEFT),
            ];
        }
        $decks[] = [
            'title' => $spec['title'],
            'grid_class' => $spec['grid_class'],
            'aisle_modulo' => $spec['aisle_modulo'],
            'aisle_remainder' => $spec['aisle_remainder'],
            'seats' => $seats,
        ];
    }

    return $decks;
}

/**
 * Lấy danh sách tất cả mã ghế/giường hợp lệ từ cấu trúc tầng.
 *
 * @param array<int, array{seats: array<int, array{code: string}>}> $decks
 * @return string[]
 */
function booking_valid_seat_codes(array $decks): array
{
    $codes = [];
    foreach ($decks as $deck) {
        foreach ($deck['seats'] as $seat) {
            $codes[] = $seat['code'];
        }
    }

    return $codes;
}

/**
 * Keep only trips backed by an active bus whose schedule does not overlap an earlier trip.
 */
function booking_saleable_vehicle_condition(): string
{
    return "
        AND x.trang_thai = 'hoat_dong'
        AND NOT EXISTS (
            SELECT 1
            FROM chuyen_xe cx_conflict
            INNER JOIN tuyen_duong td_conflict ON td_conflict.ma_tuyen = cx_conflict.ma_tuyen
            WHERE cx_conflict.ma_xe = cx.ma_xe
              AND cx_conflict.ma_chuyen <> cx.ma_chuyen
              AND cx_conflict.trang_thai IN ('mo_ban', 'het_cho', 'dang_chay')
              AND cx_conflict.gio_khoi_hanh < TIMESTAMPADD(
                    MINUTE,
                    60,
                    COALESCE(
                        cx.gio_den_du_kien,
                        TIMESTAMPADD(MINUTE, GREATEST(COALESCE(td.thoi_gian_phut, 360), 30), cx.gio_khoi_hanh)
                    )
                  )
              AND TIMESTAMPADD(
                    MINUTE,
                    60,
                    COALESCE(
                        cx_conflict.gio_den_du_kien,
                        TIMESTAMPADD(
                            MINUTE,
                            GREATEST(COALESCE(td_conflict.thoi_gian_phut, 360), 30),
                            cx_conflict.gio_khoi_hanh
                        )
                    )
                  ) > cx.gio_khoi_hanh
              AND (
                    cx_conflict.gio_khoi_hanh < cx.gio_khoi_hanh
                    OR (
                        cx_conflict.gio_khoi_hanh = cx.gio_khoi_hanh
                        AND cx_conflict.ma_chuyen < cx.ma_chuyen
                    )
                  )
        )
    ";
}

/**
 * Tự động bổ sung các khung giờ còn thiếu trong ngày được yêu cầu (từ hôm nay đến +20 ngày).
 * Không ghi đè chuyến có sẵn hoặc khung giờ nhân viên đã hủy.
 */
function booking_ensure_rolling_schedule(
    mysqli $conn,
    string $travelDate,
    string $fleetGroup = 'thuong',
    ?string $priorityRouteSlug = null
): void
{
    static $checkedKeys = [];

    if (!in_array($fleetGroup, ['thuong', 'tour'], true)) {
        return;
    }
    // Tour du lịch là chuyến cố định do nhân viên tạo; không tự động sinh tour.
    if ($fleetGroup === 'tour') {
        return;
    }
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $travelDate) !== 1) {
        return;
    }
    [$year, $month, $day] = array_map('intval', explode('-', $travelDate));
    if (!checkdate($month, $day, $year)) {
        return;
    }

    $today = date('Y-m-d');
    $maxRollingDate = date('Y-m-d', strtotime('+20 days'));
    if ($travelDate < $today || $travelDate > $maxRollingDate) {
        return;
    }

    $cacheKey = $fleetGroup . '|' . $travelDate . '|' . ($priorityRouteSlug ?? '');
    if (isset($checkedKeys[$cacheKey])) {
        return;
    }
    $checkedKeys[$cacheKey] = true;

    try {
        $dateStart = $travelDate . ' 00:00:00';
        $dateEnd = date('Y-m-d 00:00:00', strtotime($travelDate . ' +1 day'));

        $routes = [];
        $routeSql = $fleetGroup === 'tour'
            ? "SELECT td.ma_tuyen, td.slug, td.thoi_gian_phut, td.gia_ve_co_ban, td.gia_ve_giuong_nam
               FROM tuyen_duong td
               WHERE td.trang_thai = 'hoat_dong'
                 AND td.nhom_tuyen = 'Du lịch'
                 AND td.slug IS NOT NULL AND td.slug <> ''
               ORDER BY td.ma_tuyen"
            : "SELECT td.ma_tuyen, td.slug, td.thoi_gian_phut, td.gia_ve_co_ban, td.gia_ve_giuong_nam
               FROM tuyen_duong td
               WHERE td.trang_thai = 'hoat_dong'
                 AND (td.nhom_tuyen IS NULL OR td.nhom_tuyen <> 'Du lịch')
                 AND td.slug IS NOT NULL AND td.slug <> ''
               ORDER BY td.ma_tuyen";
        $routeRes = $conn->query($routeSql);
        while ($row = $routeRes->fetch_assoc()) {
            $routes[(int) $row['ma_tuyen']] = $row;
        }
        $routeRes->free();
        if (!$routes) {
            return;
        }
        if ($priorityRouteSlug !== null) {
            foreach ($routes as $routeId => $route) {
                if ($route['slug'] === $priorityRouteSlug) {
                    unset($routes[$routeId]);
                    $routes = [$routeId => $route] + $routes;
                    break;
                }
            }
        }

        $departureTimes = [
            '05:30:00', '07:30:00', '09:30:00', '11:30:00',
            '13:30:00', '15:30:00', '17:30:00',
        ];
        $existingCoverage = [];
        $existingStmt = $conn->prepare(
            "SELECT DISTINCT cx.ma_tuyen,
                    TIME_FORMAT(cx.gio_khoi_hanh, '%H:%i:%s') AS gio_chay,
                    CASE
                        WHEN LOWER(lx.ten_loai_xe) LIKE '%giường%' OR LOWER(lx.ten_loai_xe) LIKE '%phòng%' THEN 'giuong'
                        ELSE 'ghe'
                    END AS loai
             FROM chuyen_xe cx
             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             WHERE x.nhom_phan_bo = ?
               AND cx.gio_khoi_hanh >= ?
               AND cx.gio_khoi_hanh < ?
               AND cx.gio_khoi_hanh > CURRENT_TIMESTAMP
               AND cx.trang_thai IN ('mo_ban', 'het_cho', 'dang_chay')"
        );
        $existingStmt->bind_param('sss', $fleetGroup, $dateStart, $dateEnd);
        $existingStmt->execute();
        $existingRes = $existingStmt->get_result();
        while ($row = $existingRes->fetch_assoc()) {
            $existingCoverage[(int) $row['ma_tuyen']][$row['loai']][$row['gio_chay']] = true;
        }
        $existingStmt->close();

        $timezone = new DateTimeZone('Asia/Ho_Chi_Minh');
        $vehicleBookings = [];
        $vehicleBookingsStmt = $conn->prepare(
            "SELECT cx.ma_xe, cx.gio_khoi_hanh,
                    COALESCE(
                        cx.gio_den_du_kien,
                        TIMESTAMPADD(MINUTE, GREATEST(COALESCE(td.thoi_gian_phut, 360), 30), cx.gio_khoi_hanh)
                    ) AS gio_den
             FROM chuyen_xe cx
             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             WHERE x.nhom_phan_bo = ?
               AND cx.trang_thai IN ('mo_ban', 'het_cho', 'dang_chay')
               AND cx.gio_khoi_hanh < ?
               AND TIMESTAMPADD(
                    MINUTE,
                    60,
                    COALESCE(
                        cx.gio_den_du_kien,
                        TIMESTAMPADD(MINUTE, GREATEST(COALESCE(td.thoi_gian_phut, 360), 30), cx.gio_khoi_hanh)
                    )
               ) > CURRENT_TIMESTAMP"
            . " ORDER BY cx.gio_khoi_hanh, cx.ma_chuyen"
        );
        $vehicleBookingsStmt->bind_param('ss', $fleetGroup, $dateEnd);
        $vehicleBookingsStmt->execute();
        $vehicleBookingsRes = $vehicleBookingsStmt->get_result();
        while ($booking = $vehicleBookingsRes->fetch_assoc()) {
            $vehicleBookings[(int) $booking['ma_xe']][] = [
                'start' => new DateTimeImmutable((string) $booking['gio_khoi_hanh'], $timezone),
                'end' => (new DateTimeImmutable((string) $booking['gio_den'], $timezone))->modify('+60 minutes'),
            ];
        }
        $vehicleBookingsStmt->close();

        // Không tạo lại khung giờ đã bị nhân viên hủy.
        $cancelledCoverage = [];
        $cancelledStmt = $conn->prepare(
            "SELECT DISTINCT cx.ma_tuyen, TIME_FORMAT(cx.gio_khoi_hanh, '%H:%i:%s') AS gio_chay,
                    CASE
                        WHEN LOWER(lx.ten_loai_xe) LIKE '%giường%' OR LOWER(lx.ten_loai_xe) LIKE '%phòng%' THEN 'giuong'
                        ELSE 'ghe'
                    END AS loai
             FROM chuyen_xe cx
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             WHERE x.nhom_phan_bo = ?
               AND cx.gio_khoi_hanh >= ?
               AND cx.gio_khoi_hanh < ?
               AND cx.trang_thai = 'da_huy'"
        );
        $cancelledStmt->bind_param('sss', $fleetGroup, $dateStart, $dateEnd);
        $cancelledStmt->execute();
        $cancelledRes = $cancelledStmt->get_result();
        while ($row = $cancelledRes->fetch_assoc()) {
            $cancelledCoverage[(int) $row['ma_tuyen']][$row['loai']][$row['gio_chay']] = true;
        }
        $cancelledStmt->close();

        $missingPlan = [];
        foreach ($routes as $routeId => $route) {
            $neededTypes = ['ghe'];
            if ($fleetGroup === 'tour' || $route['gia_ve_giuong_nam'] !== null) {
                $neededTypes[] = 'giuong';
            }
            foreach ($neededTypes as $type) {
                foreach ($departureTimes as $timeIndex => $time) {
                    if (
                        empty($existingCoverage[$routeId][$type][$time])
                        && empty($cancelledCoverage[$routeId][$type][$time])
                    ) {
                        $missingPlan[] = [
                            'route' => $route,
                            'type' => $type,
                            'time' => $time,
                            'time_index' => $timeIndex,
                        ];
                    }
                }
            }
        }
        if (!$missingPlan) {
            return;
        }

        $vehiclesByType = ['ghe' => [], 'giuong' => []];
        $vehStmt = $conn->prepare(
            "SELECT x.ma_xe, lx.ten_loai_xe
             FROM xe x
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             WHERE x.trang_thai = 'hoat_dong' AND x.nhom_phan_bo = ?
             ORDER BY x.ma_xe"
        );
        $vehStmt->bind_param('s', $fleetGroup);
        $vehStmt->execute();
        $vehRes = $vehStmt->get_result();
        while ($veh = $vehRes->fetch_assoc()) {
            $name = mb_strtolower((string) $veh['ten_loai_xe'], 'UTF-8');
            $type = (str_contains($name, 'giường') || str_contains($name, 'phòng')) ? 'giuong' : 'ghe';
            $vehiclesByType[$type][] = (int) $veh['ma_xe'];
        }
        $vehStmt->close();

        $driverIds = [];
        $driverRes = $conn->query(
            "SELECT nd.ma_nguoi_dung
             FROM nguoi_dung nd
             INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
             WHERE vt.ten_vai_tro = 'tai_xe' AND nd.trang_thai = 'hoat_dong'
             ORDER BY nd.ma_nguoi_dung"
        );
        while ($drv = $driverRes->fetch_assoc()) {
            $driverIds[] = (int) $drv['ma_nguoi_dung'];
        }
        $driverRes->free();

        $now = new DateTimeImmutable('now', new DateTimeZone('Asia/Ho_Chi_Minh'));

        $insertStmt = $conn->prepare(
            "INSERT INTO chuyen_xe (ma_tuyen, ma_xe, ma_tai_xe, gio_khoi_hanh, gio_den_du_kien, gia_ve, trang_thai)
             VALUES (?, ?, ?, ?, ?, ?, 'mo_ban')"
        );
        $driverIndex = 0;

        foreach ($missingPlan as $itemIndex => $item) {
            $route = $item['route'];
            $type = $item['type'];
            $vehicleCandidates = $vehiclesByType[$type] ?? [];
            if (!$vehicleCandidates) {
                continue;
            }

            $routeId = (int) $route['ma_tuyen'];
            $duration = max(30, (int) $route['thoi_gian_phut']);
            $fare = ($type === 'giuong' && $route['gia_ve_giuong_nam'] !== null)
                ? (float) $route['gia_ve_giuong_nam']
                : (float) $route['gia_ve_co_ban'];

            $departure = new DateTimeImmutable($travelDate . ' ' . $item['time'], $timezone);
            if ($departure <= $now) {
                continue;
            }
            $arrival = $departure->modify('+' . $duration . ' minutes');
            $candidateStart = ($itemIndex + $item['time_index']) % count($vehicleCandidates);
            $vehicleId = null;
            for ($candidateOffset = 0; $candidateOffset < count($vehicleCandidates); $candidateOffset++) {
                $candidateId = $vehicleCandidates[($candidateStart + $candidateOffset) % count($vehicleCandidates)];
                $hasConflict = false;
                foreach ($vehicleBookings[$candidateId] ?? [] as $scheduledTrip) {
                    if ($departure < $scheduledTrip['end'] && $arrival->modify('+60 minutes') > $scheduledTrip['start']) {
                        $hasConflict = true;
                        break;
                    }
                }
                if (!$hasConflict) {
                    $vehicleId = $candidateId;
                    break;
                }
            }
            if ($vehicleId === null) {
                continue;
            }
            $driverId = $driverIds ? $driverIds[$driverIndex % count($driverIds)] : null;
            $departureSql = $departure->format('Y-m-d H:i:s');
            $arrivalSql = $arrival->format('Y-m-d H:i:s');

            $insertStmt->bind_param('iiissd', $routeId, $vehicleId, $driverId, $departureSql, $arrivalSql, $fare);
            $insertStmt->execute();
            $vehicleBookings[$vehicleId][] = [
                'start' => $departure,
                'end' => $arrival->modify('+60 minutes'),
            ];
            $driverIndex++;
        }
        $insertStmt->close();
    } catch (Throwable $e) {
        error_log('Rolling schedule ensure failed: ' . $e->getMessage());
    }
}
