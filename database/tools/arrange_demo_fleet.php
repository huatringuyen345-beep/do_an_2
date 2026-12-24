<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this fleet arranger from the command line.\n");
}

$host = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$database = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $username, $password, $database);
$conn->set_charset('utf8mb4');

$vehicles = [];
$result = $conn->query(
    "SELECT ma_xe, ma_loai_xe
     FROM xe
     WHERE trang_thai = 'hoat_dong' AND nhom_phan_bo = 'thuong'
     ORDER BY ma_loai_xe, ma_xe"
);
while ($row = $result->fetch_assoc()) {
    $vehicles[(int) $row['ma_loai_xe']][] = (int) $row['ma_xe'];
}

$allowedByDistance = static function (float $km): array {
    if ($km <= 120) {
        return [3, 2];
    }
    if ($km <= 280) {
        return [2, 4, 3];
    }
    return [1, 4];
};

$trips = $conn->query(
    "SELECT cx.ma_chuyen, td.khoang_cach_km
     FROM chuyen_xe cx
     INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
     WHERE cx.trang_thai = 'mo_ban'
     ORDER BY cx.ma_chuyen"
);
$counter = 0;
$update = $conn->prepare('UPDATE chuyen_xe SET ma_xe = ? WHERE ma_chuyen = ?');
while ($trip = $trips->fetch_assoc()) {
    $distance = (float) $trip['khoang_cach_km'];
    $candidates = [];
    foreach ($allowedByDistance($distance) as $vehicleType) {
        foreach ($vehicles[$vehicleType] ?? [] as $vehicleId) {
            $candidates[] = $vehicleId;
        }
    }
    if (!$candidates) {
        continue;
    }
    $vehicleId = $candidates[$counter % count($candidates)];
    $tripId = (int) $trip['ma_chuyen'];
    $update->bind_param('ii', $vehicleId, $tripId);
    $update->execute();
    $counter++;
}
$update->close();

echo "Fleet arrangement updated: short routes use small vehicles; long routes use large vehicles.\n";
