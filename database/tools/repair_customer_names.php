<?php

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Run this repair tool from the command line.\n");
}

$host = getenv('WEBSITE_DB_HOST') ?: '127.0.0.1';
$username = getenv('WEBSITE_DB_USER') ?: 'root';
$password = getenv('WEBSITE_DB_PASSWORD') ?: '';
$database = getenv('WEBSITE_DB_NAME') ?: 'website_tainguyen';

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
$conn = new mysqli($host, $username, $password, $database);
$conn->set_charset('utf8mb4');
$conn->query("SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci");

$updates = [
    "UPDATE dat_ve d
     INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = d.ma_nguoi_dung
     SET d.ten_khach_hang = nd.ho_ten,
         d.sdt_khach_hang = COALESCE(NULLIF(nd.so_dien_thoai, ''), d.sdt_khach_hang),
         d.email_khach_hang = COALESCE(NULLIF(nd.email, ''), d.email_khach_hang)",
    "UPDATE dat_dich_vu dv
     INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = dv.ma_nguoi_dung
     SET dv.ho_ten = nd.ho_ten,
         dv.so_dien_thoai = COALESCE(NULLIF(nd.so_dien_thoai, ''), dv.so_dien_thoai)",
    "UPDATE tour_combo_yeu_cau r
     INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = r.ma_nguoi_dung
     SET r.ho_ten = nd.ho_ten,
         r.so_dien_thoai = COALESCE(NULLIF(nd.so_dien_thoai, ''), r.so_dien_thoai),
         r.email = COALESCE(NULLIF(nd.email, ''), r.email)",
    "UPDATE lien_he lh
     INNER JOIN nguoi_dung nd ON nd.ma_nguoi_dung = lh.ma_nguoi_dung
     SET lh.ho_ten = nd.ho_ten,
         lh.email = COALESCE(NULLIF(nd.email, ''), lh.email),
         lh.so_dien_thoai = COALESCE(NULLIF(nd.so_dien_thoai, ''), lh.so_dien_thoai)",
];

$total = 0;
$conn->begin_transaction();
try {
    foreach ($updates as $sql) {
        $total += $conn->query($sql) ? $conn->affected_rows : 0;
    }

    $requestResult = $conn->query(
        "SELECT ma_yeu_cau, ghi_chu, tong_tien_tham_khao
         FROM tour_combo_yeu_cau"
    );
    $requestUpdate = $conn->prepare(
        'UPDATE tour_combo_yeu_cau SET ghi_chu = ? WHERE ma_yeu_cau = ?'
    );
    while ($request = $requestResult->fetch_assoc()) {
        $oldNote = (string) ($request['ghi_chu'] ?? '');
        $packageCode = null;
        if (preg_match('/Mã gói:\s*([A-Z0-9]+)/u', $oldNote, $packageMatch)) {
            $packageCode = strtoupper($packageMatch[1]);
        }
        $newNote = 'Yêu cầu tư vấn gói du lịch';
        if (str_contains($oldNote, 'Giường nằm')) {
            $newNote .= ' | Loại xe khách chọn: Giường nằm';
        } else {
            $newNote .= ' | Loại xe khách chọn: Ghế ngồi';
        }
        if ($packageCode !== null) {
            $newNote .= ' | Mã gói: ' . $packageCode;
        }
        $requestId = (int) $request['ma_yeu_cau'];
        $requestUpdate->bind_param('si', $newNote, $requestId);
        $requestUpdate->execute();
        $total += $requestUpdate->affected_rows;
    }
    $requestUpdate->close();
    $conn->commit();
} catch (Throwable $error) {
    $conn->rollback();
    throw $error;
}

echo "Customer names repaired: $total rows updated.\n";
