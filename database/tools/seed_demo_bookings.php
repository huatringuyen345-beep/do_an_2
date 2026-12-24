<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this booking seeder from the command line.\n");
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
    throw new InvalidArgumentException('The demo bookings must start after today.');
}
$endExclusive = $startDate->modify('+10 days')->format('Y-m-d 00:00:00');
$startInclusive = $startDate->format('Y-m-d 00:00:00');

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$connection = new mysqli($host, $username, $password, $database);
$connection->set_charset('utf8mb4');

$groups = [1, 2, 3, 4, 5];
$existingCodes = $connection->query(
    "SELECT ma_dat_ve FROM dat_ve WHERE ma_dat_ve IN
     ('DEMO-GROUP-01', 'DEMO-GROUP-02', 'DEMO-GROUP-03', 'DEMO-GROUP-04', 'DEMO-GROUP-05')"
);
$existingByCode = [];
while ($row = $existingCodes->fetch_assoc()) {
    $existingByCode[$row['ma_dat_ve']] = true;
}

$connection->begin_transaction();
$transactionStarted = true;
try {
    $tripStatement = $connection->prepare(
        "SELECT trip.ma_chuyen, trip.ma_tuyen, trip.ma_xe, trip.gia_ve,
                route.ma_diem_di, route.ma_diem_den
         FROM chuyen_xe trip
         INNER JOIN tuyen_duong route ON route.ma_tuyen = trip.ma_tuyen
         WHERE trip.trang_thai = 'mo_ban'
           AND trip.gio_khoi_hanh >= ?
           AND trip.gio_khoi_hanh < ?
           AND route.slug IN ('can-tho', 'ca-mau', 'tp-hcm', 'vung-tau', 'rach-gia')
           AND NOT EXISTS (
               SELECT 1 FROM chi_tiet_ve ticket
               WHERE ticket.ma_chuyen = trip.ma_chuyen
                 AND ticket.trang_thai IN ('giu_cho', 'da_xac_nhan')
           )
         ORDER BY trip.gio_khoi_hanh, trip.ma_chuyen
         LIMIT 1
         FOR UPDATE"
    );
    $seatStatement = $connection->prepare(
        "SELECT seat.ma_ghe, seat.so_ghe
         FROM ghe_xe seat
         WHERE seat.ma_xe = ?
           AND NOT EXISTS (
               SELECT 1 FROM chi_tiet_ve ticket
               WHERE ticket.ma_chuyen = ?
                 AND ticket.ma_ghe = seat.ma_ghe
                 AND ticket.trang_thai IN ('giu_cho', 'da_xac_nhan')
           )
         ORDER BY CAST(SUBSTRING(seat.so_ghe, 2) AS UNSIGNED)
         LIMIT ?"
    );
    $bookingStatement = $connection->prepare(
        "INSERT INTO dat_ve
            (ma_dat_ve, ma_nguoi_dung, ten_khach_hang, sdt_khach_hang, email_khach_hang,
             tong_tien, tien_giam, thanh_tien, trang_thai, ghi_chu)
         VALUES (?, NULL, ?, ?, ?, ?, 0, ?, 'cho_xac_nhan', ?)"
    );
    $ticketStatement = $connection->prepare(
        "INSERT INTO chi_tiet_ve
            (ma_dat_ve_id, ma_chuyen, ma_ghe, diem_don_id, diem_tra_id, gia_ve, trang_thai)
         VALUES (?, ?, ?, ?, ?, ?, 'giu_cho')"
    );
    $paymentStatement = $connection->prepare(
        "INSERT INTO thanh_toan
            (ma_dat_ve_id, ma_giao_dich, phuong_thuc, so_tien, trang_thai, ghi_chu)
         VALUES (?, ?, 'quay', ?, 'cho_thanh_toan', ?)"
    );

    $created = 0;
    $skipped = 0;
    foreach ($groups as $guestCount) {
        $bookingCode = sprintf('DEMO-GROUP-%02d', $guestCount);
        if (isset($existingByCode[$bookingCode])) {
            $skipped++;
            continue;
        }

        $tripStatement->bind_param('ss', $startInclusive, $endExclusive);
        $tripStatement->execute();
        $trip = $tripStatement->get_result()->fetch_assoc();
        if (!$trip) {
            throw new RuntimeException('No unbooked demo trip remains for group size ' . $guestCount . '.');
        }

        $tripId = (int) $trip['ma_chuyen'];
        $vehicleId = (int) $trip['ma_xe'];
        $fare = (float) $trip['gia_ve'];
        $seatStatement->bind_param('iii', $vehicleId, $tripId, $guestCount);
        $seatStatement->execute();
        $seats = $seatStatement->get_result()->fetch_all(MYSQLI_ASSOC);
        if (count($seats) !== $guestCount) {
            throw new RuntimeException('Not enough free seats for sample booking ' . $bookingCode . '.');
        }

        $customerName = 'Khách mẫu ' . $guestCount . ' người';
        $customerPhone = '0900000000';
        $customerEmail = sprintf('demo-booking-%02d@example.invalid', $guestCount);
        $amount = $fare * $guestCount;
        $note = '[DỮ LIỆU MẪU] Đơn minh họa nhóm ' . $guestCount . ' khách; không phải khách hàng thật.';
        $bookingStatement->bind_param(
            'ssssdds',
            $bookingCode,
            $customerName,
            $customerPhone,
            $customerEmail,
            $amount,
            $amount,
            $note
        );
        $bookingStatement->execute();
        $bookingId = (int) $connection->insert_id;

        $pickupId = (int) $trip['ma_diem_di'];
        $dropoffId = (int) $trip['ma_diem_den'];
        foreach ($seats as $seat) {
            $seatId = (int) $seat['ma_ghe'];
            $ticketStatement->bind_param(
                'iiiiid',
                $bookingId,
                $tripId,
                $seatId,
                $pickupId,
                $dropoffId,
                $fare
            );
            $ticketStatement->execute();
        }

        $transactionCode = 'DEMO-PAY-' . str_pad((string) $guestCount, 2, '0', STR_PAD_LEFT);
        $paymentNote = '[DỮ LIỆU MẪU] Thanh toán tại quầy sau khi nhân viên xác nhận.';
        $paymentStatement->bind_param('isds', $bookingId, $transactionCode, $amount, $paymentNote);
        $paymentStatement->execute();
        $created++;
    }

    $tripStatement->close();
    $seatStatement->close();
    $bookingStatement->close();
    $ticketStatement->close();
    $paymentStatement->close();
    $connection->commit();
    $transactionStarted = false;
} catch (Throwable $error) {
    if ($transactionStarted) {
        $connection->rollback();
    }
    throw $error;
}

echo "Demo bookings checked for {$startDate->format('Y-m-d')} onward.\n";
echo "Created sample group bookings: $created\n";
echo "Already present: $skipped\n";
