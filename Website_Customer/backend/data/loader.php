<?php

require_once __DIR__ . '/../bootstrap.php';
require_once __DIR__ . '/../models/TuyenDuongModel.php';
require_once __DIR__ . '/../models/ThanhToanModel.php';
require_once __DIR__ . '/../models/DichVuModel.php';
require_once __DIR__ . '/../models/TinTucModel.php';
require_once __DIR__ . '/../models/TuyenDungModel.php';
require_once __DIR__ . '/../models/HoiDapModel.php';
require_once __DIR__ . '/../models/TourDuLichModel.php';
require_once __DIR__ . '/../models/DichVuBannerModel.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    throw new RuntimeException('Không thể tải dữ liệu vì chưa kết nối được cơ sở dữ liệu.');
}

$routes = [];
$payments = [];
$news = [];
$jobs = [];
$faqs = [];
$services = [];
$serviceBanners = [];
$tourismGroups = [];
$news_types = [
    'tin-tuc' => 'Tin tức',
    'su-kien' => 'Sự kiện',
    'khuyen-mai' => 'Khuyến mãi',
    'thong-bao' => 'Thông báo',
];

try {
    $routeModel = new TuyenDuongModel($conn);
    $routes = $routeModel->layTatCaTuyen('Bạc Liêu');
    if (!$routes) {
        throw new RuntimeException('Không tìm thấy tuyến hoạt động xuất phát từ Bạc Liêu.');
    }

    $paymentModel = new ThanhToanModel($conn);
    $serviceModel = new DichVuModel($conn);
    $newsModel = new TinTucModel($conn);
    $recruitmentModel = new TuyenDungModel($conn);
    $faqModel = new HoiDapModel($conn);
    $tourModel = new TourDuLichModel($conn);
    $serviceBannerModel = new DichVuBannerModel($conn);

    $payments = $paymentModel->layPhuongThuc();
    $news = $newsModel->layDanhSach();
    $jobs = $recruitmentModel->layDanhSach();
    $faqs = $faqModel->layDanhSach();
    $tourismGroups = $tourModel->layTatCa();
    $serviceBanners = $serviceBannerModel->layDanhSachHienThi();

    foreach ($serviceModel->layDanhSachDichVuHoatDong() as $row) {
        $services[] = [
            'id' => (int)$row['ma_dich_vu'],
            'ten' => $row['ten_dich_vu'],
            'loai' => $row['loai_dich_vu'],
            'mota' => $row['mo_ta'] ?? '',
            'gia' => (float)$row['gia_tham_khao'],
        ];
    }
} catch (Throwable $error) {
    error_log('Customer data loader failed: ' . $error->getMessage());
    throw new RuntimeException('Không thể tải dữ liệu khách hàng từ cơ sở dữ liệu.', 0, $error);
}
