SET FOREIGN_KEY_CHECKS = 0;
-- Full merged SQL dump for InfinityFree / phpMyAdmin import
-- Base: database/website_tainguyen.sql + migrations 019..034 + seed 002_demo_nhanvien.sql

-- phpMyAdmin SQL Dump
-- version 5.2.3deb1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Nov 07, 2026 at 02:14 PM
-- Server version: 11.8.6-MariaDB-5ubuntu0.1 from Ubuntu
-- PHP Version: 8.5.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `website_tainguyen`
--

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_hang`
--

CREATE TABLE `chi_tiet_hang` (
  `ma_chi_tiet_hang` bigint(20) UNSIGNED NOT NULL,
  `ma_dat_dich_vu_id` bigint(20) UNSIGNED NOT NULL,
  `ten_nguoi_gui` varchar(100) NOT NULL,
  `sdt_nguoi_gui` varchar(20) NOT NULL,
  `ten_nguoi_nhan` varchar(100) NOT NULL,
  `sdt_nguoi_nhan` varchar(20) NOT NULL,
  `loai_hang` varchar(100) NOT NULL,
  `mo_ta_hang` text DEFAULT NULL,
  `khoi_luong_kg` decimal(10,2) DEFAULT NULL,
  `gia_tri_khai_bao` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ma_van_don` varchar(40) NOT NULL,
  `trang_thai_van_don` enum('cho_lay_hang','da_nhan_hang','dang_van_chuyen','da_den_noi','da_giao','that_bai','da_huy') NOT NULL DEFAULT 'cho_lay_hang'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_hang`
--

INSERT INTO `chi_tiet_hang` (`ma_chi_tiet_hang`, `ma_dat_dich_vu_id`, `ten_nguoi_gui`, `sdt_nguoi_gui`, `ten_nguoi_nhan`, `sdt_nguoi_nhan`, `loai_hang`, `mo_ta_hang`, `khoi_luong_kg`, `gia_tri_khai_bao`, `ma_van_don`, `trang_thai_van_don`) VALUES
(1, 1, 'Trần Đức Thắng', '0966777888', 'Người Nhận Thắng', '0911223355', 'Tài liệu', 'Hồ sơ', 1.00, 100000.00, 'VD99998888', 'cho_lay_hang');

-- --------------------------------------------------------

--
-- Table structure for table `chi_tiet_ve`
--

CREATE TABLE `chi_tiet_ve` (
  `ma_chi_tiet_ve` bigint(20) UNSIGNED NOT NULL,
  `ma_dat_ve_id` bigint(20) UNSIGNED NOT NULL,
  `ma_chuyen` bigint(20) UNSIGNED NOT NULL,
  `ma_ghe` int(10) UNSIGNED NOT NULL,
  `diem_don_id` int(10) UNSIGNED DEFAULT NULL,
  `diem_tra_id` int(10) UNSIGNED DEFAULT NULL,
  `gia_ve` decimal(12,2) NOT NULL,
  `trang_thai` enum('giu_cho','da_xac_nhan','da_huy') NOT NULL DEFAULT 'giu_cho',
  `ghe_dang_dat` int(10) UNSIGNED GENERATED ALWAYS AS (case when `trang_thai` in ('giu_cho','da_xac_nhan') then `ma_ghe` else NULL end) STORED,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chi_tiet_ve`
--

INSERT INTO `chi_tiet_ve` (`ma_chi_tiet_ve`, `ma_dat_ve_id`, `ma_chuyen`, `ma_ghe`, `diem_don_id`, `diem_tra_id`, `gia_ve`, `trang_thai`, `ngay_tao`) VALUES
(1, 1, 1, 1, 1, 2, 180000.00, 'da_xac_nhan', '2026-10-24 12:21:00'),
(2, 2, 2, 5, 1, 3, 250000.00, 'giu_cho', '2026-10-24 12:21:00');

-- --------------------------------------------------------

--
-- Table structure for table `chuyen_xe`
--

CREATE TABLE `chuyen_xe` (
  `ma_chuyen` bigint(20) UNSIGNED NOT NULL,
  `ma_tuyen` int(10) UNSIGNED NOT NULL,
  `ma_xe` int(10) UNSIGNED NOT NULL,
  `ma_tai_xe` bigint(20) UNSIGNED DEFAULT NULL,
  `gio_khoi_hanh` datetime NOT NULL,
  `gio_den_du_kien` datetime DEFAULT NULL,
  `gia_ve` decimal(12,2) NOT NULL,
  `trang_thai` enum('mo_ban','het_cho','dang_chay','hoan_thanh','da_huy') NOT NULL DEFAULT 'mo_ban'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `chuyen_xe`
--

INSERT INTO `chuyen_xe` (`ma_chuyen`, `ma_tuyen`, `ma_xe`, `ma_tai_xe`, `gio_khoi_hanh`, `gio_den_du_kien`, `gia_ve`, `trang_thai`) VALUES
(1, 1, 1, 9, '2026-10-24 20:00:00', '2026-10-25 02:00:00', 180000.00, 'mo_ban'),
(2, 3, 4, 10, '2026-10-25 07:00:00', '2026-10-25 10:30:00', 250000.00, 'mo_ban'),
(3, 4, 7, 9, '2026-10-25 21:00:00', '2026-10-26 05:00:00', 350000.00, 'mo_ban'),
(4, 5, 8, 10, '2026-10-25 08:00:00', '2026-10-25 14:00:00', 190000.00, 'mo_ban'),
(5, 6, 9, 9, '2026-10-26 09:00:00', '2026-10-26 15:00:00', 200000.00, 'mo_ban');

-- --------------------------------------------------------

--
-- Table structure for table `dat_dich_vu`
--

CREATE TABLE `dat_dich_vu` (
  `ma_dat_dich_vu_id` bigint(20) UNSIGNED NOT NULL,
  `ma_dat_dich_vu` varchar(30) NOT NULL,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `ma_dich_vu` int(10) UNSIGNED NOT NULL,
  `ma_khach_san_lien_ket` int(10) UNSIGNED DEFAULT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `ngay_su_dung` datetime DEFAULT NULL,
  `so_luong` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `tong_tien` decimal(12,2) NOT NULL DEFAULT 0.00,
  `dia_chi_don` varchar(255) DEFAULT NULL,
  `dia_chi_nhan` varchar(255) DEFAULT NULL,
  `trang_thai` enum('cho_xu_ly','da_xac_nhan','dang_thuc_hien','hoan_thanh','da_huy') NOT NULL DEFAULT 'cho_xu_ly',
  `ghi_chu` text DEFAULT NULL,
  `ngay_dat` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dat_dich_vu`
--

INSERT INTO `dat_dich_vu` (`ma_dat_dich_vu_id`, `ma_dat_dich_vu`, `ma_nguoi_dung`, `ma_dich_vu`, `ho_ten`, `so_dien_thoai`, `ngay_su_dung`, `so_luong`, `tong_tien`, `dia_chi_don`, `dia_chi_nhan`, `trang_thai`, `ghi_chu`, `ngay_dat`) VALUES
(1, 'DDV20261024_01', 7, 1, 'Trần Đức Thắng', '0966777888', '2026-10-25 08:00:00', 1, 50000.00, 'Quận 1, HCM', 'Thành phố Vĩnh Châu', 'da_xac_nhan', 'Gửi tài liệu', '2026-10-24 12:21:00');

-- --------------------------------------------------------

--
-- Table structure for table `dat_ve`
--

CREATE TABLE `dat_ve` (
  `ma_dat_ve_id` bigint(20) UNSIGNED NOT NULL,
  `ma_dat_ve` varchar(30) NOT NULL,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `ma_khuyen_mai_id` int(10) UNSIGNED DEFAULT NULL,
  `ten_khach_hang` varchar(100) NOT NULL,
  `sdt_khach_hang` varchar(20) NOT NULL,
  `email_khach_hang` varchar(150) DEFAULT NULL,
  `tong_tien` decimal(12,2) NOT NULL DEFAULT 0.00,
  `tien_giam` decimal(12,2) NOT NULL DEFAULT 0.00,
  `thanh_tien` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trang_thai` enum('cho_xac_nhan','da_xac_nhan','da_thanh_toan','da_huy','hoan_tien') NOT NULL DEFAULT 'cho_xac_nhan',
  `ghi_chu` text DEFAULT NULL,
  `ngay_dat` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dat_ve`
--

INSERT INTO `dat_ve` (`ma_dat_ve_id`, `ma_dat_ve`, `ma_nguoi_dung`, `ma_khuyen_mai_id`, `ten_khach_hang`, `sdt_khach_hang`, `email_khach_hang`, `tong_tien`, `tien_giam`, `thanh_tien`, `trang_thai`, `ghi_chu`, `ngay_dat`) VALUES
(1, 'DV20261024_01', 5, 1, 'Lưu Thạnh Mậu', '0944555666', 'mau.khachhang@example.com', 180000.00, 30000.00, 150000.00, 'da_thanh_toan', 'Đón tại BX Miền Tây', '2026-10-24 12:21:00'),
(2, 'DV20261024_02', 6, NULL, 'Lê Huỳnh Thái', '0955666777', 'thai.khachhang@example.com', 250000.00, 0.00, 250000.00, 'cho_xac_nhan', 'Cho ghế đầu', '2026-10-24 12:21:00');

-- --------------------------------------------------------

--
-- Table structure for table `dich_vu`
--

CREATE TABLE `dich_vu` (
  `ma_dich_vu` int(10) UNSIGNED NOT NULL,
  `ten_dich_vu` varchar(150) NOT NULL,
  `loai_dich_vu` enum('van_chuyen_hang','trung_chuyen','khach_san','tram_dung','khac') NOT NULL,
  `mo_ta` text DEFAULT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL,
  `gia_tham_khao` decimal(12,2) NOT NULL DEFAULT 0.00,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dich_vu`
--

INSERT INTO `dich_vu` (`ma_dich_vu`, `ten_dich_vu`, `loai_dich_vu`, `mo_ta`, `hinh_anh`, `gia_tham_khao`, `trang_thai`) VALUES
(1, 'Vận chuyển hàng hóa nhanh', 'van_chuyen_hang', 'Nhận gửi bưu phẩm, hàng hóa dọc tuyến miền Nam.', NULL, 50000.00, 'hoat_dong'),
(2, 'Trung chuyển tận nơi', 'trung_chuyen', 'Đưa đón khách tận nơi trong nội thành Sài Gòn, Cần Thơ, Bạc Liêu.', NULL, 30000.00, 'hoat_dong'),
(3, 'Điểm dừng chân', 'tram_dung', 'Thông tin điểm nghỉ và tiện ích được quản lý theo lộ trình tuyến xe.', NULL, 0.00, 'tam_ngung'),
(4, 'Khách sạn liên kết', 'khach_san', 'Gửi yêu cầu tư vấn khách sạn, nhà nghỉ và ưu đãi tại điểm đến.', NULL, 0.00, 'hoat_dong');

-- --------------------------------------------------------

--
-- Table structure for table `diem_dung`
--

CREATE TABLE `diem_dung` (
  `ma_diem_dung` int(10) UNSIGNED NOT NULL,
  `ten_diem_dung` varchar(120) NOT NULL,
  `dia_chi` varchar(255) NOT NULL,
  `tinh_thanh` varchar(100) NOT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `diem_dung`
--

INSERT INTO `diem_dung` (`ma_diem_dung`, `ten_diem_dung`, `dia_chi`, `tinh_thanh`, `so_dien_thoai`) VALUES
(1, 'Bến xe Miền Tây', '395 Kinh Dương Vương, An Lạc, Bình Tân', 'Hồ Chí Minh', '02838771234'),
(2, 'Bến xe Bạc Liêu', 'Quốc lộ 1A, Khóm 2, Phường 7', 'Bạc Liêu', '02913822333'),
(3, 'Bến xe Trung tâm Cần Thơ', 'Khu đô thị Nam Cần Thơ, Hưng Thạnh, Cái Răng', 'Cần Thơ', '02923911222'),
(4, 'Bến xe Cà Mau', 'Lý Thường Kiệt, Phường 6', 'Cà Mau', '02903833444'),
(5, 'Bến xe Châu Đốc', 'Tôn Đức Thắng, Phường Vĩnh Mỹ', 'An Giang', '02963866866'),
(6, 'Bến xe Rạch Giá', '206A Mạc Cửu, Phường Vĩnh Thanh', 'Kiên Giang', '02973862274'),
(7, 'Bến xe Sóc Trăng', '38 Lê Duẩn, Phường 3', 'Sóc Trăng', NULL),
(8, 'Bến xe Bình Dương', 'Đường 30/4, Chánh Nghĩa, Thủ Dầu Một', 'Bình Dương', NULL),
(9, 'Bến xe Vũng Tàu', 'Nam Kỳ Khởi Nghĩa, Phường Thắng Tam', 'Bà Rịa - Vũng Tàu', NULL),
(10, 'Bến xe Liên tỉnh Đà Lạt', '1 Tô Hiến Thành, Phường 3', 'Lâm Đồng', NULL),
(11, 'Bến xe phía Nam Nha Trang', 'Đường 23/10, Vĩnh Trung', 'Khánh Hòa', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `ghe_xe`
--

CREATE TABLE `ghe_xe` (
  `ma_ghe` int(10) UNSIGNED NOT NULL,
  `ma_xe` int(10) UNSIGNED NOT NULL,
  `so_ghe` varchar(10) NOT NULL,
  `tang` tinyint(3) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `ghe_xe`
--

INSERT INTO `ghe_xe` (`ma_ghe`, `ma_xe`, `so_ghe`, `tang`) VALUES
(1, 1, 'A01', 1),
(2, 1, 'A02', 1),
(3, 1, 'B01', 2),
(4, 1, 'B02', 2),
(5, 4, 'VIP1', 1),
(6, 4, 'VIP2', 1),
(7, 7, 'P01', 1),
(8, 7, 'P02', 1);

-- --------------------------------------------------------

--
-- Table structure for table `gio_khoi_hanh_tuyen`
--

CREATE TABLE `gio_khoi_hanh_tuyen` (
  `ma_gio_khoi_hanh` int(10) UNSIGNED NOT NULL,
  `ma_tuyen` int(10) UNSIGNED NOT NULL,
  `gio_chay` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `gio_khoi_hanh_tuyen`
--

INSERT INTO `gio_khoi_hanh_tuyen` (`ma_gio_khoi_hanh`, `ma_tuyen`, `gio_chay`) VALUES
(1, 1, '05:00:00'),
(2, 1, '07:30:00'),
(3, 1, '10:00:00'),
(4, 1, '13:00:00'),
(5, 1, '17:00:00'),
(6, 1, '20:30:00'),
(7, 1, '22:00:00'),
(8, 6, '05:30:00'),
(9, 6, '08:00:00'),
(10, 6, '11:00:00'),
(11, 6, '14:00:00'),
(12, 2, '05:30:00'),
(13, 2, '07:30:00'),
(14, 2, '09:30:00'),
(15, 2, '11:30:00'),
(16, 2, '13:30:00'),
(17, 2, '15:30:00'),
(18, 2, '17:30:00'),
(19, 3, '05:00:00'),
(20, 7, '05:00:00'),
(22, 3, '07:00:00'),
(23, 7, '07:00:00'),
(25, 3, '09:00:00'),
(26, 7, '09:00:00'),
(28, 3, '11:00:00'),
(29, 7, '11:00:00'),
(31, 3, '13:00:00'),
(32, 7, '13:00:00'),
(34, 3, '15:00:00'),
(35, 7, '15:00:00'),
(37, 3, '17:00:00'),
(38, 7, '17:00:00'),
(40, 8, '06:00:00'),
(41, 8, '09:00:00'),
(42, 8, '13:30:00'),
(43, 8, '19:00:00'),
(44, 8, '21:30:00'),
(45, 9, '05:30:00'),
(46, 9, '09:30:00'),
(47, 9, '18:00:00'),
(48, 9, '21:00:00'),
(49, 10, '17:00:00'),
(50, 10, '19:00:00'),
(51, 10, '20:30:00'),
(52, 11, '15:00:00'),
(53, 11, '17:00:00'),
(54, 12, '05:30:00'), (55, 12, '07:30:00'), (56, 12, '09:30:00'),
(57, 12, '11:30:00'), (58, 12, '13:30:00'), (59, 12, '15:30:00'), (60, 12, '17:30:00'),
(61, 13, '05:00:00'), (62, 13, '07:00:00'), (63, 13, '09:00:00'),
(64, 13, '11:00:00'), (65, 13, '13:00:00'), (66, 13, '15:00:00'), (67, 13, '17:00:00'),
(68, 14, '05:30:00'), (69, 14, '08:00:00'), (70, 14, '11:00:00'), (71, 14, '14:00:00'),
(72, 15, '05:00:00'), (73, 15, '07:30:00'), (74, 15, '10:00:00'),
(75, 15, '13:00:00'), (76, 15, '17:00:00'), (77, 15, '20:30:00'), (78, 15, '22:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `hoi_dap`
--

CREATE TABLE `hoi_dap` (
  `ma_faq` int(10) UNSIGNED NOT NULL,
  `cau_hoi` varchar(255) NOT NULL,
  `cau_tra_loi` text NOT NULL,
  `thu_tu` int(11) NOT NULL DEFAULT 0,
  `trang_thai` enum('hien_thi','an') NOT NULL DEFAULT 'hien_thi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hoi_dap`
--

INSERT INTO `hoi_dap` (`ma_faq`, `cau_hoi`, `cau_tra_loi`, `thu_tu`, `trang_thai`) VALUES
(1, 'Tôi cần đến sớm bao lâu trước giờ xe chạy?', 'Quý khách nên có mặt tại điểm đón trước giờ khởi hành 20 đến 30 phút để làm thủ tục và gửi hành lý.', 1, 'hien_thi'),
(2, 'Xe ghế ngồi và giường nằm khác nhau thế nào?', 'Xe ghế ngồi phù hợp các tuyến ngắn trong khu vực miền Tây. Xe giường nằm có hai tầng, phù hợp các tuyến dài đi TP. Hồ Chí Minh, Đà Lạt, Nha Trang.', 2, 'hien_thi'),
(3, 'Tôi có thể đổi hoặc hủy vé không?', 'Quý khách có thể đổi hoặc hủy vé trước giờ xe chạy. Mức phí phụ thuộc thời điểm hủy, xem bảng bên dưới hoặc gọi hotline.', 3, 'hien_thi'),
(4, 'Trẻ em có phải mua vé không?', 'Trẻ em dưới 5 tuổi ngồi cùng người lớn được miễn vé. Từ 5 tuổi trở lên mua vé như người lớn.', 4, 'hien_thi'),
(5, 'Hành lý được mang theo bao nhiêu?', 'Mỗi khách được mang theo hành lý tối đa 20 kg miễn cước. Phần vượt quá tính theo bảng cước gửi hàng.', 5, 'hien_thi'),
(6, 'Tôi muốn gửi hàng thì làm thế nào?', 'Mang hàng đến văn phòng Tài Nguyên hoặc gọi hotline để xe trung chuyển đến lấy. Xem thêm tại trang Dịch vụ.', 6, 'hien_thi');

-- --------------------------------------------------------

--
-- Table structure for table `khuyen_mai`
--

CREATE TABLE `khuyen_mai` (
  `ma_khuyen_mai_id` int(10) UNSIGNED NOT NULL,
  `ma_code` varchar(30) NOT NULL,
  `ten_khuyen_mai` varchar(150) NOT NULL,
  `loai_giam` enum('phan_tram','so_tien') NOT NULL,
  `gia_tri` decimal(12,2) NOT NULL,
  `giam_toi_da` decimal(12,2) DEFAULT NULL,
  `don_hang_toi_thieu` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ngay_bat_dau` datetime NOT NULL,
  `ngay_ket_thuc` datetime NOT NULL,
  `so_luong` int(10) UNSIGNED DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `khuyen_mai`
--

INSERT INTO `khuyen_mai` (`ma_khuyen_mai_id`, `ma_code`, `ten_khuyen_mai`, `loai_giam`, `gia_tri`, `giam_toi_da`, `don_hang_toi_thieu`, `ngay_bat_dau`, `ngay_ket_thuc`, `so_luong`, `trang_thai`) VALUES
(1, 'MIENNAM2026', 'Ưu đãi Miền Nam 2026', 'so_tien', 30000.00, 30000.00, 100000.00, '2026-10-01 00:00:00', '2026-11-30 23:59:59', 500, 'hoat_dong');

-- --------------------------------------------------------

--
-- Table structure for table `lien_he`
--

CREATE TABLE `lien_he` (
  `ma_lien_he` bigint(20) UNSIGNED NOT NULL,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `tieu_de` varchar(200) NOT NULL,
  `noi_dung` text NOT NULL,
  `trang_thai` enum('moi','dang_xu_ly','da_phan_hoi','dong') NOT NULL DEFAULT 'moi',
  `noi_dung_phan_hoi` text DEFAULT NULL,
  `ma_nguoi_xu_ly` bigint(20) UNSIGNED DEFAULT NULL,
  `ngay_gui` timestamp NOT NULL DEFAULT current_timestamp(),
  `ngay_phan_hoi` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `lien_he`
--

INSERT INTO `lien_he` (`ma_lien_he`, `ma_nguoi_dung`, `ho_ten`, `email`, `so_dien_thoai`, `tieu_de`, `noi_dung`, `trang_thai`, `noi_dung_phan_hoi`, `ma_nguoi_xu_ly`, `ngay_gui`, `ngay_phan_hoi`) VALUES
(1, 8, 'Nguyễn Song Nhân', 'nhan.khachhang@example.com', '0977888999', 'Hỏi về xe đi Bạc Liêu', 'Bên mình có xe giường phòng đi Bạc Liêu không ạ?', 'moi', NULL, NULL, '2026-10-24 12:21:00', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `loai_xe`
--

CREATE TABLE `loai_xe` (
  `ma_loai_xe` int(10) UNSIGNED NOT NULL,
  `ten_loai_xe` varchar(100) NOT NULL,
  `so_ghe` int(10) UNSIGNED NOT NULL,
  `mo_ta` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `loai_xe`
--

INSERT INTO `loai_xe` (`ma_loai_xe`, `ten_loai_xe`, `so_ghe`, `mo_ta`) VALUES
(1, 'Xe Giường Nằm 44 Chỗ', 44, 'Xe giường nằm cao cấp có điều hòa, nước uống, wifi.'),
(2, 'Xe Ghế Ngồi 29 Chỗ', 29, 'Xe ghế ngồi êm ái, thích hợp cho các tuyến ngắn.'),
(3, 'Xe Limousine 9 Chỗ', 9, 'Xe Limousine đẳng cấp thương gia, ghế massage.'),
(4, 'Xe Giường Phòng 22 Chỗ', 22, 'Phòng nằm riêng biệt, tivi, rèm che, riêng tư.');

-- --------------------------------------------------------

--
-- Table structure for table `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` bigint(20) UNSIGNED NOT NULL,
  `ma_vai_tro` int(10) UNSIGNED NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `dia_chi` varchar(255) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_khoa') NOT NULL DEFAULT 'hoat_dong',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`ma_nguoi_dung`, `ma_vai_tro`, `ho_ten`, `email`, `so_dien_thoai`, `mat_khau`, `dia_chi`, `trang_thai`, `ngay_tao`) VALUES
(1, 1, 'Demo Admin', 'admin@example.com', '0900000000', '$2y$10$aW3qB8EFYBNqnM8/uSdSw.Z06si/btVrU.nHLKxvjkC61gMt5k4d2', NULL, 'hoat_dong', '2026-10-24 12:21:00'),
(2, 1, 'Châu Văn Tài', 'tai.admin@example.com', '0912111222', '$2y$10$abcdef1234567890abcdef', 'Quận 1, TP Hồ Chí Minh', 'hoat_dong', '2026-10-24 12:21:00'),
(3, 5, 'Ngô Nhật Duy', 'duy.nhanvien@example.com', '0922333444', '$2y$10$abcdef1234567890abcdef', 'Bình Thủy, Cần Thơ', 'hoat_dong', '2026-10-24 12:21:00'),
(4, 6, 'Nguyễn Hữu Đạt', 'dat.nhanvien@example.com', '0933444555', '$2y$10$abcdef1234567890abcdef', 'Thành phố Cà Mau, Cà Mau', 'hoat_dong', '2026-10-24 12:21:00'),
(5, 3, 'Lưu Thạnh Mậu', 'mau.khachhang@example.com', '0944555666', '$2y$10$abcdef1234567890abcdef', 'Rạch Giá, Kiên Giang', 'hoat_dong', '2026-10-24 12:21:00'),
(6, 3, 'Lê Huỳnh Thái', 'thai.khachhang@example.com', '0955666777', '$2y$10$abcdef1234567890abcdef', 'Châu Đốc, An Giang', 'hoat_dong', '2026-10-24 12:21:00'),
(7, 3, 'Trần Đức Thắng', 'thang.khachhang@example.com', '0966777888', '$2y$10$abcdef1234567890abcdef', 'Vĩnh Châu, Sóc Trăng', 'hoat_dong', '2026-10-24 12:21:00'),
(8, 3, 'Nguyễn Song Nhân', 'nhan.khachhang@example.com', '0977888999', '$2y$10$abcdef1234567890abcdef', 'Hòa Bình, Bạc Liêu', 'hoat_dong', '2026-10-24 12:21:00'),
(9, 4, 'Nguyễn Văn Tài Xế 1', 'taixe1@example.com', '0988999000', '$2y$10$abcdef1234567890abcdef', 'Quận 7, TP Hồ Chí Minh', 'hoat_dong', '2026-10-24 12:21:00'),
(10, 4, 'Lê Văn Tài Xế 2', 'taixe2@example.com', '0999000111', '$2y$10$abcdef1234567890abcdef', 'Ninh Kiều, Cần Thơ', 'hoat_dong', '2026-10-24 12:21:00'),
(11, 1, 'Demo Admin', 'demo-admin-disabled@example.com', '0900000000', 'DISABLED_DEMO_PASSWORD_HASH', NULL, 'tam_khoa', '2026-10-25 05:19:05');

-- --------------------------------------------------------

--
-- Table structure for table `phuong_thuc_thanh_toan`
--

CREATE TABLE `phuong_thuc_thanh_toan` (
  `ma_phuong_thuc` varchar(30) NOT NULL,
  `ten_phuong_thuc` varchar(100) NOT NULL,
  `mo_ta` varchar(255) DEFAULT NULL,
  `icon` varchar(50) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `phuong_thuc_thanh_toan`
--

INSERT INTO `phuong_thuc_thanh_toan` (`ma_phuong_thuc`, `ten_phuong_thuc`, `mo_ta`, `icon`, `trang_thai`) VALUES
('ck', 'Chuyển khoản ngân hàng', 'Chỉ chuyển khoản sau khi nhân viên xác nhận và cung cấp thông tin nhận tiền.', 'bank', 'hoat_dong'),
('quay', 'Thanh toán tại quầy vé', 'Nhân viên sẽ xác nhận thông tin và hướng dẫn thanh toán.', 'wallet', 'hoat_dong'),
('the', 'Thẻ ATM / Visa / Mastercard', 'Website chưa thu tiền trực tuyến; nhân viên sẽ xác nhận cách thanh toán.', 'card', 'hoat_dong'),
('vi', 'Ví điện tử (MoMo, ZaloPay)', 'Nhân viên sẽ xác nhận phương thức thanh toán trước khi bạn thanh toán.', 'phone', 'hoat_dong');

-- --------------------------------------------------------

--
-- Table structure for table `thanh_toan`
--

CREATE TABLE `thanh_toan` (
  `ma_thanh_toan` bigint(20) UNSIGNED NOT NULL,
  `ma_dat_ve_id` bigint(20) UNSIGNED NOT NULL,
  `ma_giao_dich` varchar(100) DEFAULT NULL,
  `phuong_thuc` enum('tien_mat','chuyen_khoan','vi_dien_tu','the_ngan_hang') NOT NULL,
  `so_tien` decimal(12,2) NOT NULL,
  `trang_thai` enum('cho_thanh_toan','thanh_cong','that_bai','hoan_tien') NOT NULL DEFAULT 'cho_thanh_toan',
  `thoi_gian` datetime NOT NULL DEFAULT current_timestamp(),
  `ghi_chu` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `thanh_toan`
--

INSERT INTO `thanh_toan` (`ma_thanh_toan`, `ma_dat_ve_id`, `ma_giao_dich`, `phuong_thuc`, `so_tien`, `trang_thai`, `thoi_gian`, `ghi_chu`) VALUES
(1, 1, 'MOMO12345678', 'vi_dien_tu', 150000.00, 'thanh_cong', '2026-10-24 19:25:00', 'Thanh toán thành công MoMo');

-- --------------------------------------------------------

--
-- Table structure for table `tin_tuc`
--

CREATE TABLE `tin_tuc` (
  `ma_tin_tuc` bigint(20) UNSIGNED NOT NULL,
  `ma_nguoi_dang` bigint(20) UNSIGNED DEFAULT NULL,
  `tieu_de` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `tom_tat` text DEFAULT NULL,
  `noi_dung` longtext NOT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL,
  `tep_word` varchar(255) DEFAULT NULL,
  `loai_tin` enum('tin_tuc','su_kien','thong_bao','khuyen_mai') NOT NULL DEFAULT 'tin_tuc',
  `trang_thai` enum('ban_nhap','da_dang','an') NOT NULL DEFAULT 'ban_nhap',
  `luot_xem` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `ngay_dang` datetime DEFAULT NULL,
  `ngay_ket_thuc` date DEFAULT NULL,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tin_tuc`
--

INSERT INTO `tin_tuc` (`ma_tin_tuc`, `ma_nguoi_dang`, `tieu_de`, `slug`, `tom_tat`, `noi_dung`, `hinh_anh`, `loai_tin`, `trang_thai`, `luot_xem`, `ngay_dang`, `ngay_ket_thuc`, `ngay_tao`) VALUES
(1, 1, 'Vận tải Tài Nguyên mở rộng tuyến xe Miền Nam 2026', 'mo-rong-tuyen-xe-mien-nam-2026', 'Khai trương loạt tuyến kết nối Miền Tây, Đồng Nai, Tây Ninh và Phan Thiết, đồng thời mở rộng dịch vụ chở hàng liên tỉnh.', '<p>Đồng Tháp, An Giang, Vĩnh Long, Trà Vinh và Bến Tre được kết nối thêm với các tỉnh Đông Nam Bộ và Duyên hải. Hành khách được hỗ trợ xe giường nằm, limousine, xe trung chuyển và tra cứu vận đơn trực tuyến.</p>', 'Website_Customer/assets/images/news/news-route-expansion.jpeg', 'tin_tuc', 'da_dang', 0, '2026-12-20 08:00:00', NULL, '2026-12-20 08:00:00'),
(2, 1, 'Vận tải Tài Nguyên tăng cường chuyến xe đi Đà Lạt và Nha Trang phục vụ cao điểm cuối năm 2026', 'tang-chuyen-da-lat-nha-trang-2026', 'Đáp ứng nhu cầu du lịch, nghỉ dưỡng và gửi hàng hóa tăng cao dịp cuối năm, Tài Nguyên bổ sung nhiều khung giờ xuất bến mỗi ngày.', '<p>Bổ sung chuyến buổi tối và sáng sớm đi Đà Lạt; tăng chuyến xe chạy thẳng đi Nha Trang. Đội xe giường nằm và limousine được kiểm tra kỹ thuật trước mỗi hành trình.</p>', 'Website_Customer/assets/images/news/news-da-lat-nha-trang.jpg', 'thong_bao', 'da_dang', 0, '2026-12-19 08:00:00', NULL, '2026-12-19 08:00:00'),
(3, 1, 'Vận tải Tài Nguyên triển khai xe trung chuyển đón trả khách tận nơi trong nội ô Bạc Liêu', 'xe-trung-chuyen-don-tra-khach-bac-lieu', 'Khách đặt vé trực tuyến có thể đăng ký đón trả tận nhà miễn phí trong khu vực nội ô Bạc Liêu và các xã lân cận.', '<p>Chọn đăng ký xe trung chuyển khi đặt vé hoặc báo địa chỉ cho tổng đài. Nhân viên điều hành xác nhận điểm đón trước giờ chạy và hỗ trợ trả khách về tận nhà.</p>', 'Website_Customer/assets/images/news/news-home-transfer.png', 'tin_tuc', 'da_dang', 0, '2026-12-18 08:00:00', NULL, '2026-12-18 08:00:00'),
(4, 1, 'Vận tải Tài Nguyên thông báo tuyển dụng lái xe đường dài và nhân viên phòng vé năm 2026', 'tuyen-dung-lai-xe-nhan-vien-phong-ve-2026', 'Công ty tuyển lái xe hạng D, E và nhân viên bán vé, trực tổng đài tại Bạc Liêu, Cần Thơ và TP. Hồ Chí Minh.', '<p>Cần tuyển lái xe đường dài và nhân viên phòng vé cùng các chế độ lương, phụ cấp, bảo hiểm và hỗ trợ chuyến. Chi tiết và cách ứng tuyển được công bố trên trang Tuyển dụng.</p>', NULL, 'thong_bao', 'da_dang', 0, '2026-12-17 08:00:00', NULL, '2026-12-17 08:00:00'),
(5, 1, 'Vận tải Tài Nguyên ưu đãi cước gửi hàng lên đến 20% dành cho khách hàng thân thiết và chủ shop', 'uu-dai-cuoc-gui-hang-20-phan-tram', 'Chính sách chiết khấu cước vận chuyển cho chủ shop, nhà vườn và doanh nghiệp, đi kèm tra cứu vận đơn trực tuyến.', '<p>Bên cạnh dịch vụ vận tải hành khách chất lượng cao, mảng giao nhận hàng hóa liên tỉnh của Công ty Vận tải Tài Nguyên luôn là lựa chọn tin cậy của đông đảo tiểu thương, nhà vườn và các shop bán hàng online. Để tri ân và tối ưu chi phí vận chuyển cho bà con, công ty triển khai chương trình ưu đãi cước gửi hàng đặc biệt dành cho khách hàng thường xuyên trong năm 2026.</p><h3>Chi tiết mức chiết khấu áp dụng</h3><p>Giảm trực tiếp 10% cước phí: Dành cho khách hàng cá nhân hoặc chủ shop có tần suất gửi hàng từ 10 – 20 đơn/tháng.</p><p>Giảm trực tiếp 15% cước phí: Dành cho khách hàng thân thiết, đại lý hoặc nhà vườn gửi từ 21 – 50 đơn/tháng hoặc gửi hàng số lượng lớn định kỳ.</p><p>Chiết khấu lên đến 20% và đối soát công nợ theo tháng: Áp dụng riêng cho các doanh nghiệp, xưởng sản xuất và đối tác ký hợp đồng vận chuyển dài hạn với Vận tải Tài Nguyên.</p><h3>Ưu thế khi gửi hàng tại Vận tải Tài Nguyên</h3><p>Hàng đi nhanh trong ngày: Nhờ tần suất xe chạy liên tục giữa các tỉnh Miền Tây, TP.HCM, Đông Nam Bộ và Đà Lạt, kiện hàng được luân chuyển ngay theo chuyến, hạn chế tối đa thời gian lưu kho.</p><p>Nhận đa dạng mặt hàng: Từ bưu phẩm, giấy tờ, hàng tiêu dùng cho đến nông sản, trái cây miệt vườn và các kiện hàng cồng kềnh đều được phân loại, sắp xếp cẩn thận.</p><p>Tra cứu vận đơn minh bạch: Mỗi đơn hàng đều được cấp mã vận đơn riêng để khách hàng dễ dàng theo dõi trạng thái (chờ lấy hàng, đang vận chuyển, đã giao) ngay trên website chính thức.</p><p>Hỗ trợ giao nhận tận nơi: Kết hợp cùng đội xe trung chuyển nội ô giúp việc lấy hàng tại kho/shop và giao tận tay người nhận diễn ra nhanh gọn.</p><h3>Cách thức đăng ký nhận ưu đãi</h3><p>Quý khách hàng và chủ shop có thể đăng ký thông tin khách hàng thân thiết trực tiếp tại các quầy giao nhận hàng hóa ở Bạc Liêu, Cần Thơ, TP.HCM hoặc liên hệ qua mục Dịch vụ trên website.</p><p>Đội ngũ nhân viên tư vấn sẽ liên hệ xác nhận, kích hoạt mã ưu đãi theo số điện thoại đăng ký để tự động áp dụng giảm giá cho các lần gửi hàng tiếp theo.</p>', NULL, 'khuyen_mai', 'da_dang', 0, '2026-12-16 08:00:00', NULL, '2026-12-16 08:00:00'),
(6, 1, 'Hướng dẫn đặt vé xe trực tuyến tại Vận tải Tài Nguyên chỉ trong 3 bước đơn giản', 'huong-dan-dat-ve-truc-tuyen-3-buoc', 'Tra cứu chuyến, chọn vị trí ghế, thanh toán và nhận mã vé điện tử chỉ bằng ba bước thao tác trên website.', '<p>Bước 1: chọn tuyến, ngày đi và chuyến phù hợp. Bước 2: chọn ghế trống, điền thông tin hành khách và đăng ký trung chuyển nếu cần. Bước 3: thanh toán và nhận mã vé trên màn hình.</p>', NULL, 'su_kien', 'da_dang', 0, '2026-12-15 08:00:00', NULL, '2026-12-15 08:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `quyen_nguoi_dung`
--

CREATE TABLE `quyen_nguoi_dung` (
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ma_quyen` varchar(50) NOT NULL,
  `ma_nguoi_cap` int(10) UNSIGNED DEFAULT NULL,
  `ngay_cap` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_nguoi_dung`,`ma_quyen`),
  KEY `idx_quyen_ma_quyen` (`ma_quyen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `danh_gia`
--

CREATE TABLE `danh_gia` (
  `ma_danh_gia` bigint(20) UNSIGNED NOT NULL,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `so_sao` tinyint(3) UNSIGNED NOT NULL,
  `noi_dung` varchar(2000) NOT NULL,
  `trang_thai` enum('cho_duyet','hien_thi','an') NOT NULL DEFAULT 'cho_duyet',
  `ngay_gui` timestamp NOT NULL DEFAULT current_timestamp(),
  `ma_nguoi_duyet` bigint(20) UNSIGNED DEFAULT NULL,
  `ngay_duyet` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `dich_vu_banner`
--

CREATE TABLE `dich_vu_banner` (
  `ma_banner` int(10) UNSIGNED NOT NULL,
  `tieu_de` varchar(150) NOT NULL,
  `ten_anh` varchar(255) NOT NULL,
  `alt_text` varchar(255) NOT NULL,
  `duong_dan` varchar(500) NOT NULL,
  `thu_tu` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `trang_thai` enum('hien_thi','an') NOT NULL DEFAULT 'hien_thi',
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `dich_vu_banner`
--

INSERT INTO `dich_vu_banner` (`ma_banner`, `tieu_de`, `ten_anh`, `alt_text`, `duong_dan`, `thu_tu`, `trang_thai`) VALUES
(1, 'Đặt vé trực tuyến', 'xe-viet-app.png', 'Ưu đãi và tiện ích khi đặt vé qua ứng dụng', 'DatVe.php', 1, 'hien_thi'),
(2, 'Gửi hàng cùng Tài Nguyên Express', 'xe-viet-logistics.png', 'Dịch vụ bưu cục và vận chuyển hàng hóa', '#hang-hoa', 2, 'hien_thi');

-- --------------------------------------------------------

--
-- Table structure for table `ho_so_ung_tuyen`
--

CREATE TABLE `ho_so_ung_tuyen` (
  `ma_ho_so` bigint(20) UNSIGNED NOT NULL,
  `slug_vi_tri` varchar(150) NOT NULL,
  `ho_ten` varchar(150) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `gioi_thieu` text DEFAULT NULL,
  `trang_thai` enum('moi','dang_xem','da_lien_he','tu_choi') NOT NULL DEFAULT 'moi',
  `ngay_nop` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `lich_su_thanh_toan`
--

CREATE TABLE `lich_su_thanh_toan` (
  `ma_lich_su` bigint(20) UNSIGNED NOT NULL,
  `ma_dat_ve_id` bigint(20) UNSIGNED NOT NULL,
  `ma_giao_dich` varchar(100) DEFAULT NULL,
  `phuong_thuc` varchar(30) NOT NULL DEFAULT 'quay',
  `trang_thai_cu` enum('cho_thanh_toan','thanh_cong','that_bai','hoan_tien') DEFAULT NULL,
  `trang_thai_moi` enum('cho_thanh_toan','thanh_cong','that_bai','hoan_tien') NOT NULL,
  `so_tien` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ghi_chu` text DEFAULT NULL,
  `thoi_gian` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `schema_migrations`
--

CREATE TABLE `schema_migrations` (
  `migration` varchar(191) NOT NULL,
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `schema_migrations`
--

INSERT INTO `schema_migrations` (`migration`) VALUES
('007_payment_flow.sql'),
('008_recruitment_applications.sql'),
('009_admin_permissions_audit.sql'),
('010_tour_content.sql'),
('011_tour_descriptions.sql'),
('012_service_banners.sql'),
('013_customer_reviews.sql'),
('014_staff_roles.sql');

-- --------------------------------------------------------

--
-- Table structure for table `tour_du_lich`
--

CREATE TABLE `tour_du_lich` (
  `ma_tour` int(10) UNSIGNED NOT NULL,
  `slug` varchar(150) NOT NULL,
  `ten_tour` varchar(255) NOT NULL,
  `nhom_tour` varchar(150) NOT NULL,
  `uu_tien_nhom` varchar(100) DEFAULT NULL,
  `slug_tuyen` varchar(150) DEFAULT NULL,
  `hinh_anh` varchar(255) NOT NULL,
  `diem_tham_quan` varchar(255) NOT NULL,
  `loai_xe` varchar(255) DEFAULT NULL,
  `thoi_luong` varchar(100) DEFAULT NULL,
  `ghi_chu` varchar(255) DEFAULT NULL,
  `mo_ta` text NOT NULL,
  `thu_tu` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `trang_thai` enum('hien_thi','an') NOT NULL DEFAULT 'hien_thi'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tour_du_lich`
--

INSERT INTO `tour_du_lich` (`ma_tour`, `slug`, `ten_tour`, `nhom_tour`, `uu_tien_nhom`, `slug_tuyen`, `hinh_anh`, `diem_tham_quan`, `loai_xe`, `thoi_luong`, `ghi_chu`, `mo_ta`, `thu_tu`, `trang_thai`) VALUES
(1, 'bac-lieu-soc-trang-can-tho', 'Bạc Liêu – Sóc Trăng – Cần Thơ', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'can-tho', '../assets/images/destinations/can-tho.jpg', 'Bến Ninh Kiều, chợ nổi Cái Răng.', '16, 29, 45 chỗ.', 'Tuyến 1–2 ngày.', NULL, 'Khởi hành từ Bạc Liêu, hành trình đưa bạn qua Sóc Trăng để cảm nhận sắc màu văn hóa miền Tây, rồi tiếp tục đến Cần Thơ – nơi sông nước và nhịp sống chợ nổi tạo nên dấu ấn riêng. Dạo bến Ninh Kiều, khám phá chợ nổi Cái Răng và thưởng thức đặc sản địa phương trong chuyến đi đậm chất miền Tây.', 1, 'hien_thi'),
(2, 'bac-lieu-ca-mau-dat-mui', 'Bạc Liêu – Cà Mau – Đất Mũi', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'ca-mau', '../assets/images/destinations/ca-mau.jpg', 'Mũi Cà Mau, rừng U Minh, Hòn Đá Bạc.', '16, 29, 45 chỗ.', 'Tour 2 ngày 1 đêm.', NULL, 'Rời Bạc Liêu đến Cà Mau, khám phá vẻ đẹp nơi địa đầu cực Nam với Mũi Cà Mau, không gian rừng U Minh xanh mát và Hòn Đá Bạc mang nét hoang sơ. Chuyến đi phù hợp để cảm nhận thiên nhiên, văn hóa và nhịp sống đặc trưng của vùng đất cuối trời Nam.', 2, 'hien_thi'),
(3, 'bac-lieu-can-tho-chau-doc', 'Bạc Liêu – Cần Thơ – Long Xuyên – Châu Đốc', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'can-tho', '../assets/images/destinations/soc-trang.jpg', 'Núi Sam, miếu Bà Chúa Xứ, rừng tràm Trà Sư.', '29, 45 chỗ.', 'Tour 3 ngày 2 đêm.', NULL, 'Từ Bạc Liêu, nối hành trình qua Cần Thơ và Long Xuyên để đến Châu Đốc. Ghé Núi Sam, miếu Bà Chúa Xứ và rừng tràm Trà Sư, tận hưởng vẻ đẹp sông nước, núi non cùng nét văn hóa đặc sắc miền biên giới Tây Nam.', 3, 'hien_thi'),
(4, 'bac-lieu-rach-gia-ha-tien', 'Bạc Liêu – Rạch Giá – Hà Tiên', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'rach-gia', '../assets/images/destinations/rach-gia.jpg', 'Biển Mũi Nai, Thạch Động, các điểm ven biển.', '16, 29, 45 chỗ.', 'Tour 2–3 ngày.', NULL, 'Bắt đầu từ Bạc Liêu, hành trình kết nối Rạch Giá và Hà Tiên, mở ra khung cảnh biển trời cùng những điểm đến giàu dấu ấn địa phương. Dành thời gian khám phá Mũi Nai, Thạch Động và các điểm ven biển, lưu lại trải nghiệm thư thái giữa miền Tây Nam Bộ.', 4, 'hien_thi'),
(5, 'bac-lieu-tp-ho-chi-minh', 'Bạc Liêu – TP. Hồ Chí Minh', 'Tuyến Đông Nam Bộ', NULL, 'tp-hcm', '../assets/images/destinations/tphcm.jpg', 'Dinh Độc Lập, Nhà thờ Đức Bà, phố đi bộ Nguyễn Huệ.', 'Limousine, giường nằm, 29–45 chỗ.', NULL, NULL, 'Từ Bạc Liêu đến TP. Hồ Chí Minh, khám phá nhịp sống sôi động giữa những công trình lịch sử, kiến trúc và không gian phố trung tâm. Dinh Độc Lập, Nhà thờ Đức Bà và phố đi bộ Nguyễn Huệ là những gợi ý nổi bật cho hành trình kết hợp tham quan, trải nghiệm đô thị và ẩm thực.', 5, 'hien_thi'),
(6, 'bac-lieu-vung-tau', 'Bạc Liêu – TP. Hồ Chí Minh – Vũng Tàu', 'Tuyến Đông Nam Bộ', NULL, 'vung-tau', '../assets/images/destinations/vung-tau.jpg', 'Bãi Sau, tượng Chúa Kitô, Hải đăng Vũng Tàu.', '16, 29, 45 chỗ.', 'Tour 2 ngày 1 đêm.', NULL, 'Từ Bạc Liêu, đi qua TP. Hồ Chí Minh để đến thành phố biển Vũng Tàu. Tận hưởng không khí biển ở Bãi Sau, ngắm thành phố từ tượng Chúa Kitô và Hải đăng; hành trình gợi ý sự cân bằng giữa tham quan, dạo biển và nghỉ ngơi.', 6, 'hien_thi'),
(7, 'bac-lieu-tay-ninh', 'Bạc Liêu – TP. Hồ Chí Minh – Tây Ninh', 'Tuyến Đông Nam Bộ', NULL, 'binh-duong', '../assets/images/destinations/binh-duong.jpg', 'Núi Bà Đen, Tòa Thánh Tây Ninh.', '16, 29, 45 chỗ.', 'Tour 2–3 ngày.', NULL, 'Kết nối Bạc Liêu – TP. Hồ Chí Minh – Tây Ninh, hành trình mở ra cơ hội khám phá Núi Bà Đen và Tòa Thánh Tây Ninh. Từ cảnh quan núi non đến kiến trúc tôn giáo đặc sắc, chuyến đi mang đến góc nhìn mới về văn hóa và thiên nhiên miền Đông Nam Bộ.', 7, 'hien_thi'),
(8, 'bac-lieu-mui-ne', 'Bạc Liêu – TP. Hồ Chí Minh – Phan Thiết – Mũi Né', 'Tuyến du lịch biển và nghỉ dưỡng', NULL, 'vung-tau', '../assets/images/destinations/vung-tau.jpg', 'Đồi cát bay, Bàu Trắng, biển Mũi Né.', NULL, 'Tour 3 ngày 2 đêm.', NULL, 'Từ Bạc Liêu, hành trình qua TP. Hồ Chí Minh đưa bạn đến Phan Thiết – Mũi Né, nơi sắc màu biển xanh hòa cùng những triền cát đặc trưng. Khám phá Đồi Cát Bay, Bàu Trắng và các điểm ven biển, tận hưởng không khí nghỉ dưỡng và lưu lại những khung hình ấn tượng.', 8, 'hien_thi'),
(9, 'bac-lieu-nha-trang', 'Bạc Liêu – TP. Hồ Chí Minh – Nha Trang', 'Tuyến du lịch biển và nghỉ dưỡng', NULL, 'nha-trang', '../assets/images/destinations/nha-trang.jpg', 'VinWonders, Hòn Chồng, biển Nha Trang.', NULL, 'Tour 3–4 ngày.', NULL, 'Bắt đầu từ Bạc Liêu, nối tuyến qua TP. Hồ Chí Minh đến thành phố biển Nha Trang. Bạn có thể khám phá Hòn Chồng, trải nghiệm biển đảo và tham khảo các hoạt động vui chơi tại VinWonders, kết hợp tận hưởng nhịp sống sôi động bên bờ biển.', 9, 'hien_thi'),
(10, 'bac-lieu-da-lat', 'Bạc Liêu – TP. Hồ Chí Minh – Bảo Lộc – Đà Lạt', 'Tuyến du lịch biển và nghỉ dưỡng', NULL, 'da-lat', '../assets/images/destinations/da-lat.jpg', 'Hồ Xuân Hương, thung lũng, đồi chè, các vườn hoa.', NULL, 'Tour 3–4 ngày.', NULL, 'Rời Bạc Liêu, hành trình qua TP. Hồ Chí Minh và Bảo Lộc dẫn lối đến Đà Lạt mát lành. Dạo quanh Hồ Xuân Hương, ngắm những triền đồi chè, thung lũng và vườn hoa, để chuyến đi thêm thi vị giữa khí trời cao nguyên và cảnh sắc lãng mạn.', 10, 'hien_thi'),
(11, 'bac-lieu-phu-quoc', 'Bạc Liêu – Rạch Giá – Phú Quốc', 'Tuyến du lịch đảo', NULL, 'rach-gia', '../assets/images/destinations/rach-gia.jpg', 'Bãi Sao, Grand World, Sunset Town.', NULL, 'Tour 3–4 ngày.', 'Xe đưa khách đến cảng, sau đó chuyển sang tàu.', 'Khởi hành từ Bạc Liêu đến Rạch Giá, tiếp tục bằng tàu ra đảo Phú Quốc. Đến nơi, khám phá Bãi Sao cùng không gian giải trí tại Grand World và Sunset Town; hành trình có chặng chuyển phương tiện tại cảng, thích hợp cho chuyến đi biển đảo nhiều trải nghiệm.', 11, 'hien_thi'),
(12, 'bac-lieu-con-dao', 'Bạc Liêu – Sóc Trăng – Côn Đảo', 'Tuyến du lịch đảo', NULL, 'soc-trang', '../assets/images/destinations/soc-trang.jpg', 'Nhà tù Côn Đảo, nghĩa trang Hàng Dương, bãi Đầm Trầu.', NULL, 'Tour 3 ngày 2 đêm.', 'Cần kết hợp phương tiện tàu hoặc máy bay.', 'Từ Bạc Liêu qua Sóc Trăng, tiếp tục hành trình đến Côn Đảo – vùng đất giao hòa giữa thiên nhiên biển đảo và những trang sử đặc biệt. Tham quan Nhà tù Côn Đảo, nghĩa trang Hàng Dương và bãi Đầm Trầu; chặng ra đảo cần kết hợp tàu hoặc máy bay theo kế hoạch chuyến đi.', 12, 'hien_thi');

--
-- Table structure for table `ho_so_tai_xe`
--

CREATE TABLE `ho_so_tai_xe` (
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `so_giay_phep` varchar(30) DEFAULT NULL,
  `hang_giay_phep` varchar(10) DEFAULT NULL,
  `han_giay_phep` date DEFAULT NULL,
  `ghi_chu` varchar(255) DEFAULT NULL,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ma_nguoi_dung`),
  UNIQUE KEY `uk_ho_so_tai_xe_so_giay_phep` (`so_giay_phep`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Table structure for table `nhat_ky_hoat_dong`
--

CREATE TABLE `nhat_ky_hoat_dong` (
  `ma_nhat_ky` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` int(10) UNSIGNED DEFAULT NULL,
  `ten_nguoi_dung` varchar(100) DEFAULT NULL,
  `hanh_dong` varchar(100) NOT NULL,
  `doi_tuong` varchar(100) DEFAULT NULL,
  `ma_doi_tuong` varchar(100) DEFAULT NULL,
  `chi_tiet` text DEFAULT NULL,
  `dia_chi_ip` varchar(45) DEFAULT NULL,
  `thoi_gian` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_nhat_ky`),
  KEY `idx_nhat_ky_nguoi_dung` (`ma_nguoi_dung`),
  KEY `idx_nhat_ky_hanh_dong` (`hanh_dong`),
  KEY `idx_nhat_ky_thoi_gian` (`thoi_gian`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `tuyen_dung`
--

CREATE TABLE `tuyen_dung` (
  `ma_tuyen_dung` int(10) UNSIGNED NOT NULL,
  `slug` varchar(150) NOT NULL,
  `ten_vi_tri` varchar(150) NOT NULL,
  `so_luong` int(11) NOT NULL DEFAULT 1,
  `dia_diem` varchar(150) NOT NULL,
  `muc_luong` varchar(100) DEFAULT NULL,
  `mo_ta` text NOT NULL,
  `yeu_cau` text NOT NULL,
  `trang_thai` enum('mo_tuyen','dong_tuyen') NOT NULL DEFAULT 'mo_tuyen',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tuyen_dung`
--

INSERT INTO `tuyen_dung` (`ma_tuyen_dung`, `slug`, `ten_vi_tri`, `so_luong`, `dia_diem`, `muc_luong`, `mo_ta`, `yeu_cau`, `trang_thai`, `ngay_tao`) VALUES
(1, 'lai-xe', 'Lái xe khách', 4, 'Bạc Liêu', 'Từ 12 – 18 triệu', 'Điều khiển xe khách các tuyến đi TP. Hồ Chí Minh, Bình Dương, Vũng Tàu và Đà Lạt.', '[\"Bằng lái hạng D còn hạn\", \"Từ 3 năm kinh nghiệm lái xe khách\", \"Sức khỏe tốt, có thể đi tuyến đường dài\"]', 'mo_tuyen', '2026-10-25 06:42:01'),
(2, 'phu-xe', 'Phụ xe', 3, 'Bạc Liêu', 'Từ 7 – 10 triệu', 'Hỗ trợ khách lên xuống, sắp xếp hành lý và hàng hóa gửi theo xe.', '[\"Nhanh nhẹn, giao tiếp lịch sự\", \"Chấp nhận đi tuyến dài ngày\", \"Ưu tiên có kinh nghiệm\"]', 'mo_tuyen', '2026-10-25 06:42:01'),
(3, 'phong-ve', 'Nhân viên phòng vé', 2, 'Bạc Liêu', 'Từ 8 – 10 triệu', 'Bán vé, tư vấn tuyến và giờ chạy, tiếp nhận hàng gửi tại văn phòng.', '[\"Tốt nghiệp trung cấp trở lên\", \"Sử dụng thành thạo máy tính\", \"Có thể làm theo ca\"]', 'mo_tuyen', '2026-10-25 06:42:01'),
(4, 'web', 'Nhân viên chăm sóc khách hàng online', 1, 'Bạc Liêu', 'Thỏa thuận', 'Trả lời khách qua điện thoại và website, xác nhận vé đặt online.', '[\"Giọng nói rõ ràng, kiên nhẫn\", \"Biết sử dụng máy tính văn phòng\", \"Ưu tiên người biết quản trị website\"]', 'mo_tuyen', '2026-10-25 06:42:01');

-- --------------------------------------------------------

--
-- Table structure for table `tuyen_duong`
--

CREATE TABLE `tuyen_duong` (
  `ma_tuyen` int(10) UNSIGNED NOT NULL,
  `ten_tuyen` varchar(150) NOT NULL,
  `slug` varchar(150) DEFAULT NULL,
  `nhom_tuyen` varchar(100) DEFAULT NULL,
  `ma_diem_di` int(10) UNSIGNED NOT NULL,
  `ma_diem_den` int(10) UNSIGNED NOT NULL,
  `khoang_cach_km` decimal(8,2) DEFAULT NULL,
  `thoi_gian_phut` int(10) UNSIGNED DEFAULT NULL,
  `gia_ve_co_ban` decimal(12,2) NOT NULL,
  `gia_ve_giuong_nam` decimal(12,2) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tuyen_duong`
--

INSERT INTO `tuyen_duong` (`ma_tuyen`, `ten_tuyen`, `slug`, `nhom_tuyen`, `ma_diem_di`, `ma_diem_den`, `khoang_cach_km`, `thoi_gian_phut`, `gia_ve_co_ban`, `gia_ve_giuong_nam`, `trang_thai`) VALUES
(1, 'Sài Gòn - Bạc Liêu', 'sai-gon-bac-lieu', 'Đông Nam Bộ', 1, 2, 280.00, 360, 180000.00, NULL, 'hoat_dong'),
(2, 'Cần Thơ - Cà Mau', 'can-tho-ca-mau', 'Đồng bằng sông Cửu Long', 3, 4, 180.00, 240, 120000.00, NULL, 'hoat_dong'),
(3, 'Sài Gòn - Cần Thơ', 'sai-gon-can-tho', 'Đồng bằng sông Cửu Long', 1, 3, 170.00, 210, 150000.00, NULL, 'hoat_dong'),
(4, 'Sài Gòn - Cà Mau', 'sai-gon-ca-mau', 'Đồng bằng sông Cửu Long', 1, 4, 350.00, 480, 220000.00, NULL, 'hoat_dong'),
(5, 'Sài Gòn - Châu Đốc', 'sai-gon-chau-doc', 'Đồng bằng sông Cửu Long', 1, 5, 250.00, 360, 190000.00, NULL, 'hoat_dong'),
(6, 'Sài Gòn - Rạch Giá', 'sai-gon-rach-gia', 'Đồng bằng sông Cửu Long', 1, 6, 280.00, 360, 200000.00, NULL, 'hoat_dong'),
(7, 'Bạc Liêu - Sóc Trăng', 'soc-trang', 'Đồng bằng sông Cửu Long', 2, 7, 60.00, 90, 60000.00, NULL, 'hoat_dong'),
(8, 'Bạc Liêu - Bình Dương', 'binh-duong', 'Đông Nam Bộ', 2, 8, 320.00, 420, 230000.00, 280000.00, 'hoat_dong'),
(9, 'Bạc Liêu - Vũng Tàu', 'vung-tau', 'Đông Nam Bộ', 2, 9, 360.00, 480, 260000.00, 310000.00, 'hoat_dong'),
(10, 'Bạc Liêu - Đà Lạt', 'da-lat', 'Tây Nguyên và Nam Trung Bộ', 2, 10, 530.00, 720, 330000.00, 400000.00, 'hoat_dong'),
(11, 'Bạc Liêu - Nha Trang', 'nha-trang', 'Tây Nguyên và Nam Trung Bộ', 2, 11, 700.00, 900, 380000.00, 450000.00, 'hoat_dong'),
(12, 'Bạc Liêu - Cà Mau', 'ca-mau', 'Đồng bằng sông Cửu Long', 2, 4, 65.00, 90, 60000.00, NULL, 'hoat_dong'),
(13, 'Bạc Liêu - Cần Thơ', 'can-tho', 'Đồng bằng sông Cửu Long', 2, 3, 120.00, 150, 110000.00, NULL, 'hoat_dong'),
(14, 'Bạc Liêu - Rạch Giá', 'rach-gia', 'Đồng bằng sông Cửu Long', 2, 6, 190.00, 240, 140000.00, NULL, 'hoat_dong'),
(15, 'Bạc Liêu - TP. Hồ Chí Minh', 'tp-hcm', 'Đông Nam Bộ', 2, 1, 280.00, 360, 200000.00, 250000.00, 'hoat_dong');

-- --------------------------------------------------------

--
-- Table structure for route rest stops and hotel partners
--

CREATE TABLE `tram_dung_chan` (
  `ma_tram` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ten_tram` varchar(150) NOT NULL,
  `dia_chi` varchar(255) NOT NULL,
  `tinh_thanh` varchar(100) NOT NULL,
  `tien_ich` varchar(500) DEFAULT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL,
  `gio_mo_cua` varchar(100) DEFAULT NULL,
  `hotline` varchar(20) DEFAULT NULL,
  `loai_don_vi` enum('noi_bo','doi_tac') NOT NULL DEFAULT 'doi_tac',
  `vi_do` decimal(10,7) DEFAULT NULL,
  `kinh_do` decimal(10,7) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong',
  PRIMARY KEY (`ma_tram`),
  KEY `idx_tram_dung_chan_tinh_trang` (`tinh_thanh`,`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `tuyen_tram_dung` (
  `ma_tuyen` int(10) UNSIGNED NOT NULL,
  `ma_tram` int(10) UNSIGNED NOT NULL,
  `thu_tu` smallint(5) UNSIGNED NOT NULL,
  `thoi_gian_dung_phut` smallint(5) UNSIGNED NOT NULL DEFAULT 20,
  `ghi_chu` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ma_tuyen`,`ma_tram`),
  UNIQUE KEY `uk_tuyen_tram_thu_tu` (`ma_tuyen`,`thu_tu`),
  KEY `idx_tuyen_tram_tram` (`ma_tram`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `khach_san_lien_ket` (
  `ma_khach_san_lien_ket` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ten_khach_san` varchar(180) NOT NULL,
  `dia_chi` varchar(255) NOT NULL,
  `tinh_thanh` varchar(100) NOT NULL,
  `hang_sao` tinyint(3) UNSIGNED DEFAULT NULL,
  `gia_tu` decimal(12,2) DEFAULT NULL,
  `hinh_anh` varchar(255) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `link_dat_phong` varchar(500) DEFAULT NULL,
  `uu_dai` varchar(500) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong',
  PRIMARY KEY (`ma_khach_san_lien_ket`),
  KEY `idx_khach_san_tinh_trang` (`tinh_thanh`,`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `vai_tro`
--

CREATE TABLE `vai_tro` (
  `ma_vai_tro` int(10) UNSIGNED NOT NULL,
  `ten_vai_tro` varchar(50) NOT NULL,
  `mo_ta` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vai_tro`
--

INSERT INTO `vai_tro` (`ma_vai_tro`, `ten_vai_tro`, `mo_ta`) VALUES
(1, 'quan_tri', 'Quản trị toàn bộ website'),
(2, 'nhan_vien', 'Xử lý đặt vé, đơn gửi hàng'),
(3, 'khach_hang', 'Đặt vé và sử dụng dịch vụ'),
(4, 'tai_xe', 'Tài xế lái xe'),
(5, 'dieu_hanh', 'Quản lý tuyến đường, đội xe và lịch chạy'),
(6, 'phong_ve', 'Xử lý đặt vé, thanh toán và chăm sóc khách hàng'),
(7, 'logistics', 'Xử lý đơn dịch vụ và vận đơn hàng hóa'),
(8, 'marketing', 'Quản lý tin tức, tuyển dụng, khuyến mãi và hỏi đáp');

-- --------------------------------------------------------

--
-- Table structure for table `xe`
--

CREATE TABLE `xe` (
  `ma_xe` int(10) UNSIGNED NOT NULL,
  `ma_loai_xe` int(10) UNSIGNED NOT NULL,
  `bien_so` varchar(20) NOT NULL,
  `ten_xe` varchar(100) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','bao_tri','ngung_hoat_dong') NOT NULL DEFAULT 'hoat_dong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `xe`
--

INSERT INTO `xe` (`ma_xe`, `ma_loai_xe`, `bien_so`, `ten_xe`, `trang_thai`) VALUES
(1, 1, '51B-123.45', 'Sleeper Sài Gòn 01', 'hoat_dong'),
(2, 1, '51B-234.56', 'Sleeper Sài Gòn 02', 'hoat_dong'),
(3, 2, '94B-678.90', 'Seat Bạc Liêu 01', 'hoat_dong'),
(4, 3, '51F-111.11', 'Limousine VIP 01', 'hoat_dong'),
(5, 3, '51F-222.22', 'Limousine VIP 02', 'hoat_dong'),
(6, 4, '65B-333.33', 'Phòng Nằm Cần Thơ 1', 'hoat_dong'),
(7, 4, '69B-444.44', 'Phòng Nằm Cà Mau 1', 'hoat_dong'),
(8, 1, '67B-555.55', 'Sleeper Châu Đốc 1', 'hoat_dong'),
(9, 2, '68B-666.66', 'Ghế Ngồi Rạch Giá 1', 'hoat_dong'),
(10, 1, '51B-999.99', 'Sleeper Sài Gòn 03', 'hoat_dong');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `chi_tiet_hang`
--
ALTER TABLE `chi_tiet_hang`
  ADD PRIMARY KEY (`ma_chi_tiet_hang`),
  ADD UNIQUE KEY `uk_chi_tiet_hang_van_don` (`ma_van_don`),
  ADD KEY `fk_chi_tiet_hang_dat_dv` (`ma_dat_dich_vu_id`);

--
-- Indexes for table `chi_tiet_ve`
--
ALTER TABLE `chi_tiet_ve`
  ADD PRIMARY KEY (`ma_chi_tiet_ve`),
  ADD UNIQUE KEY `uk_chuyen_ghe_dang_dat` (`ma_chuyen`,`ghe_dang_dat`),
  ADD KEY `fk_ctv_chuyen` (`ma_chuyen`),
  ADD KEY `fk_ctv_dat_ve` (`ma_dat_ve_id`),
  ADD KEY `fk_ctv_diem_don` (`diem_don_id`),
  ADD KEY `fk_ctv_diem_tra` (`diem_tra_id`),
  ADD KEY `fk_ctv_ghe` (`ma_ghe`);

--
-- Indexes for table `chuyen_xe`
--
ALTER TABLE `chuyen_xe`
  ADD PRIMARY KEY (`ma_chuyen`),
  ADD KEY `fk_chuyen_tai_xe` (`ma_tai_xe`),
  ADD KEY `fk_chuyen_tuyen` (`ma_tuyen`),
  ADD KEY `fk_chuyen_xe` (`ma_xe`);

--
-- Indexes for table `danh_gia`
--
ALTER TABLE `danh_gia`
  ADD PRIMARY KEY (`ma_danh_gia`),
  ADD KEY `idx_danh_gia_trang_thai_ngay` (`trang_thai`,`ngay_gui`),
  ADD KEY `idx_danh_gia_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `idx_danh_gia_nguoi_duyet` (`ma_nguoi_duyet`);

--
-- Indexes for table `dat_dich_vu`
--
ALTER TABLE `dat_dich_vu`
  ADD PRIMARY KEY (`ma_dat_dich_vu_id`),
  ADD UNIQUE KEY `uk_dat_dich_vu_ma` (`ma_dat_dich_vu`),
  ADD KEY `fk_dat_dv_dich_vu` (`ma_dich_vu`),
  ADD KEY `fk_dat_dv_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `idx_dat_dv_khach_san` (`ma_khach_san_lien_ket`);

--
-- Indexes for table `dat_ve`
--
ALTER TABLE `dat_ve`
  ADD PRIMARY KEY (`ma_dat_ve_id`),
  ADD UNIQUE KEY `uk_dat_ve_ma` (`ma_dat_ve`),
  ADD KEY `fk_dat_ve_khuyen_mai` (`ma_khuyen_mai_id`),
  ADD KEY `fk_dat_ve_nguoi_dung` (`ma_nguoi_dung`);

--
-- Indexes for table `dich_vu`
--
ALTER TABLE `dich_vu`
  ADD PRIMARY KEY (`ma_dich_vu`);

--
-- Indexes for table `dich_vu_banner`
--
ALTER TABLE `dich_vu_banner`
  ADD PRIMARY KEY (`ma_banner`),
  ADD KEY `idx_dich_vu_banner_visible` (`trang_thai`,`thu_tu`,`ma_banner`);

--
-- Indexes for table `diem_dung`
--
ALTER TABLE `diem_dung`
  ADD PRIMARY KEY (`ma_diem_dung`);

--
-- Indexes for table `ghe_xe`
--
ALTER TABLE `ghe_xe`
  ADD PRIMARY KEY (`ma_ghe`),
  ADD UNIQUE KEY `uk_ghe_xe_so_ghe` (`ma_xe`,`so_ghe`),
  ADD KEY `fk_ghe_xe` (`ma_xe`);

--
-- Indexes for table `gio_khoi_hanh_tuyen`
--
ALTER TABLE `gio_khoi_hanh_tuyen`
  ADD PRIMARY KEY (`ma_gio_khoi_hanh`),
  ADD UNIQUE KEY `uk_gio_tuyen` (`ma_tuyen`,`gio_chay`),
  ADD KEY `fk_gio_chay_tuyen` (`ma_tuyen`);

--
-- Indexes for table `ho_so_ung_tuyen`
--
ALTER TABLE `ho_so_ung_tuyen`
  ADD PRIMARY KEY (`ma_ho_so`),
  ADD KEY `idx_ho_so_vi_tri_ngay_nop` (`slug_vi_tri`,`ngay_nop`);

--
-- Indexes for table `hoi_dap`
--
ALTER TABLE `hoi_dap`
  ADD PRIMARY KEY (`ma_faq`);

--
-- Indexes for table `khuyen_mai`
--
ALTER TABLE `khuyen_mai`
  ADD PRIMARY KEY (`ma_khuyen_mai_id`),
  ADD UNIQUE KEY `uk_khuyen_mai_code` (`ma_code`);

--
-- Indexes for table `lich_su_thanh_toan`
--
ALTER TABLE `lich_su_thanh_toan`
  ADD PRIMARY KEY (`ma_lich_su`),
  ADD KEY `idx_lich_su_thanh_toan_dat_ve` (`ma_dat_ve_id`),
  ADD KEY `idx_lich_su_thanh_toan_time` (`thoi_gian`);

--
-- Indexes for table `lien_he`
--
ALTER TABLE `lien_he`
  ADD PRIMARY KEY (`ma_lien_he`),
  ADD KEY `fk_lien_he_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `fk_lien_he_nguoi_xu_ly` (`ma_nguoi_xu_ly`);

--
-- Indexes for table `loai_xe`
--
ALTER TABLE `loai_xe`
  ADD PRIMARY KEY (`ma_loai_xe`);

--
-- Indexes for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD UNIQUE KEY `uk_nguoi_dung_email` (`email`),
  ADD KEY `fk_nguoi_dung_vai_tro` (`ma_vai_tro`);

--
-- Indexes for table `phuong_thuc_thanh_toan`
--
ALTER TABLE `phuong_thuc_thanh_toan`
  ADD PRIMARY KEY (`ma_phuong_thuc`);

--
-- Indexes for table `schema_migrations`
--
ALTER TABLE `schema_migrations`
  ADD PRIMARY KEY (`migration`);

--
-- Indexes for table `thanh_toan`
--
ALTER TABLE `thanh_toan`
  ADD PRIMARY KEY (`ma_thanh_toan`),
  ADD KEY `fk_thanh_toan_dat_ve` (`ma_dat_ve_id`);

--
-- Indexes for table `tin_tuc`
--
ALTER TABLE `tin_tuc`
  ADD PRIMARY KEY (`ma_tin_tuc`),
  ADD KEY `fk_tin_tuc_nguoi_dang` (`ma_nguoi_dang`);

--
-- Indexes for table `tour_du_lich`
--
ALTER TABLE `tour_du_lich`
  ADD PRIMARY KEY (`ma_tour`),
  ADD UNIQUE KEY `uk_tour_slug` (`slug`);

--
-- Indexes for table `tuyen_dung`
--
ALTER TABLE `tuyen_dung`
  ADD PRIMARY KEY (`ma_tuyen_dung`),
  ADD UNIQUE KEY `uk_tuyen_dung_slug` (`slug`);

--
-- Indexes for table `tuyen_duong`
--
ALTER TABLE `tuyen_duong`
  ADD PRIMARY KEY (`ma_tuyen`),
  ADD UNIQUE KEY `uk_tuyen_slug` (`slug`),
  ADD KEY `fk_tuyen_diem_den` (`ma_diem_den`),
  ADD KEY `fk_tuyen_diem_di` (`ma_diem_di`);

--
-- Indexes for table `vai_tro`
--
ALTER TABLE `vai_tro`
  ADD PRIMARY KEY (`ma_vai_tro`),
  ADD UNIQUE KEY `uk_vai_tro_ten` (`ten_vai_tro`);

--
-- Indexes for table `xe`
--
ALTER TABLE `xe`
  ADD PRIMARY KEY (`ma_xe`),
  ADD UNIQUE KEY `uk_xe_bien_so` (`bien_so`),
  ADD KEY `fk_xe_loai` (`ma_loai_xe`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `chi_tiet_hang`
--
ALTER TABLE `chi_tiet_hang`
  MODIFY `ma_chi_tiet_hang` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `chi_tiet_ve`
--
ALTER TABLE `chi_tiet_ve`
  MODIFY `ma_chi_tiet_ve` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `chuyen_xe`
--
ALTER TABLE `chuyen_xe`
  MODIFY `ma_chuyen` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `danh_gia`
--
ALTER TABLE `danh_gia`
  MODIFY `ma_danh_gia` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `dat_dich_vu`
--
ALTER TABLE `dat_dich_vu`
  MODIFY `ma_dat_dich_vu_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `dat_ve`
--
ALTER TABLE `dat_ve`
  MODIFY `ma_dat_ve_id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `dich_vu`
--
ALTER TABLE `dich_vu`
  MODIFY `ma_dich_vu` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `dich_vu_banner`
--
ALTER TABLE `dich_vu_banner`
  MODIFY `ma_banner` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `diem_dung`
--
ALTER TABLE `diem_dung`
  MODIFY `ma_diem_dung` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `ghe_xe`
--
ALTER TABLE `ghe_xe`
  MODIFY `ma_ghe` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `gio_khoi_hanh_tuyen`
--
ALTER TABLE `gio_khoi_hanh_tuyen`
  MODIFY `ma_gio_khoi_hanh` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=107;

--
-- AUTO_INCREMENT for table `ho_so_ung_tuyen`
--
ALTER TABLE `ho_so_ung_tuyen`
  MODIFY `ma_ho_so` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hoi_dap`
--
ALTER TABLE `hoi_dap`
  MODIFY `ma_faq` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `khuyen_mai`
--
ALTER TABLE `khuyen_mai`
  MODIFY `ma_khuyen_mai_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `lich_su_thanh_toan`
--
ALTER TABLE `lich_su_thanh_toan`
  MODIFY `ma_lich_su` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `lien_he`
--
ALTER TABLE `lien_he`
  MODIFY `ma_lien_he` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `loai_xe`
--
ALTER TABLE `loai_xe`
  MODIFY `ma_loai_xe` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  MODIFY `ma_nguoi_dung` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `thanh_toan`
--
ALTER TABLE `thanh_toan`
  MODIFY `ma_thanh_toan` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `tin_tuc`
--
ALTER TABLE `tin_tuc`
  MODIFY `ma_tin_tuc` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `tour_du_lich`
--
ALTER TABLE `tour_du_lich`
  MODIFY `ma_tour` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `tuyen_dung`
--
ALTER TABLE `tuyen_dung`
  MODIFY `ma_tuyen_dung` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `tuyen_duong`
--
ALTER TABLE `tuyen_duong`
  MODIFY `ma_tuyen` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `vai_tro`
--
ALTER TABLE `vai_tro`
  MODIFY `ma_vai_tro` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `xe`
--
ALTER TABLE `xe`
  MODIFY `ma_xe` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chi_tiet_hang`
--
-- ALTER TABLE `chi_tiet_hang`
--   ADD CONSTRAINT `fk_chi_tiet_hang_dat_dv` FOREIGN KEY (`ma_dat_dich_vu_id`) REFERENCES `dat_dich_vu` (`ma_dat_dich_vu_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `chi_tiet_ve`
--
-- ALTER TABLE `chi_tiet_ve`
--   ADD CONSTRAINT `fk_ctv_chuyen` FOREIGN KEY (`ma_chuyen`) REFERENCES `chuyen_xe` (`ma_chuyen`) ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_ctv_dat_ve` FOREIGN KEY (`ma_dat_ve_id`) REFERENCES `dat_ve` (`ma_dat_ve_id`) ON DELETE CASCADE ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_ctv_diem_don` FOREIGN KEY (`diem_don_id`) REFERENCES `diem_dung` (`ma_diem_dung`) ON DELETE SET NULL ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_ctv_diem_tra` FOREIGN KEY (`diem_tra_id`) REFERENCES `diem_dung` (`ma_diem_dung`) ON DELETE SET NULL ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_ctv_ghe` FOREIGN KEY (`ma_ghe`) REFERENCES `ghe_xe` (`ma_ghe`) ON UPDATE CASCADE;

--
-- Constraints for table `chuyen_xe`
--
-- ALTER TABLE `chuyen_xe`
--   ADD CONSTRAINT `fk_chuyen_tai_xe` FOREIGN KEY (`ma_tai_xe`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_chuyen_tuyen` FOREIGN KEY (`ma_tuyen`) REFERENCES `tuyen_duong` (`ma_tuyen`) ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_chuyen_xe` FOREIGN KEY (`ma_xe`) REFERENCES `xe` (`ma_xe`) ON UPDATE CASCADE;

--
-- Constraints for table `danh_gia`
--
-- ALTER TABLE `danh_gia`
--   ADD CONSTRAINT `fk_danh_gia_nguoi_dung_013` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_danh_gia_nguoi_duyet_013` FOREIGN KEY (`ma_nguoi_duyet`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `dat_dich_vu`
--
-- ALTER TABLE `dat_dich_vu`
--   ADD CONSTRAINT `fk_dat_dv_dich_vu` FOREIGN KEY (`ma_dich_vu`) REFERENCES `dich_vu` (`ma_dich_vu`) ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_dat_dv_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_dat_dv_khach_san_017` FOREIGN KEY (`ma_khach_san_lien_ket`) REFERENCES `khach_san_lien_ket` (`ma_khach_san_lien_ket`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `dat_ve`
--
-- ALTER TABLE `dat_ve`
--   ADD CONSTRAINT `fk_dat_ve_khuyen_mai` FOREIGN KEY (`ma_khuyen_mai_id`) REFERENCES `khuyen_mai` (`ma_khuyen_mai_id`) ON DELETE SET NULL ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_dat_ve_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `ghe_xe`
--
-- ALTER TABLE `ghe_xe`
--   ADD CONSTRAINT `fk_ghe_xe` FOREIGN KEY (`ma_xe`) REFERENCES `xe` (`ma_xe`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `gio_khoi_hanh_tuyen`
--
-- ALTER TABLE `gio_khoi_hanh_tuyen`
--   ADD CONSTRAINT `fk_gio_chay_tuyen` FOREIGN KEY (`ma_tuyen`) REFERENCES `tuyen_duong` (`ma_tuyen`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `ho_so_ung_tuyen`
--
-- ALTER TABLE `ho_so_ung_tuyen`
--   ADD CONSTRAINT `fk_ho_so_ung_tuyen_vi_tri` FOREIGN KEY (`slug_vi_tri`) REFERENCES `tuyen_dung` (`slug`) ON UPDATE CASCADE;

--
-- Constraints for table `lich_su_thanh_toan`
--
-- ALTER TABLE `lich_su_thanh_toan`
--   ADD CONSTRAINT `fk_lich_su_thanh_toan_dat_ve_007` FOREIGN KEY (`ma_dat_ve_id`) REFERENCES `dat_ve` (`ma_dat_ve_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `lien_he`
--
-- ALTER TABLE `lien_he`
--   ADD CONSTRAINT `fk_lien_he_nguoi_dung` FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_lien_he_nguoi_xu_ly` FOREIGN KEY (`ma_nguoi_xu_ly`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `nguoi_dung`
--
-- ALTER TABLE `nguoi_dung`
--   ADD CONSTRAINT `fk_nguoi_dung_vai_tro` FOREIGN KEY (`ma_vai_tro`) REFERENCES `vai_tro` (`ma_vai_tro`) ON UPDATE CASCADE;

--
-- Constraints for table `thanh_toan`
--
-- ALTER TABLE `thanh_toan`
--   ADD CONSTRAINT `fk_thanh_toan_dat_ve` FOREIGN KEY (`ma_dat_ve_id`) REFERENCES `dat_ve` (`ma_dat_ve_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `tin_tuc`
--
-- ALTER TABLE `tin_tuc`
--   ADD CONSTRAINT `fk_tin_tuc_nguoi_dang` FOREIGN KEY (`ma_nguoi_dang`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `tuyen_duong`
--
-- ALTER TABLE `tuyen_duong`
--   ADD CONSTRAINT `fk_tuyen_diem_den` FOREIGN KEY (`ma_diem_den`) REFERENCES `diem_dung` (`ma_diem_dung`) ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_tuyen_diem_di` FOREIGN KEY (`ma_diem_di`) REFERENCES `diem_dung` (`ma_diem_dung`) ON UPDATE CASCADE;

--
-- Constraints for route rest stops
--
-- ALTER TABLE `tuyen_tram_dung`
--   ADD CONSTRAINT `fk_tuyen_tram_tuyen_017` FOREIGN KEY (`ma_tuyen`) REFERENCES `tuyen_duong` (`ma_tuyen`) ON DELETE CASCADE ON UPDATE CASCADE,
--   ADD CONSTRAINT `fk_tuyen_tram_tram_017` FOREIGN KEY (`ma_tram`) REFERENCES `tram_dung_chan` (`ma_tram`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `xe`
--
-- ALTER TABLE `xe`
--   ADD CONSTRAINT `fk_xe_loai` FOREIGN KEY (`ma_loai_xe`) REFERENCES `loai_xe` (`ma_loai_xe`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

-- =========================================================
-- MIGRATION: 019_return_routes_and_tour_combos.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tuyen_khu_hoi` (
  `ma_tuyen_di` int(10) UNSIGNED NOT NULL,
  `ma_tuyen_ve` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`ma_tuyen_di`),
  UNIQUE KEY `uk_tuyen_khu_hoi_ve` (`ma_tuyen_ve`),
  CONSTRAINT `fk_tuyen_khu_hoi_di_019`
    FOREIGN KEY (`ma_tuyen_di`) REFERENCES `tuyen_duong` (`ma_tuyen`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tuyen_khu_hoi_ve_019`
    FOREIGN KEY (`ma_tuyen_ve`) REFERENCES `tuyen_duong` (`ma_tuyen`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tour_combo` (
  `ma_tour_combo` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(150) NOT NULL,
  `ma_tour` int(10) UNSIGNED NOT NULL,
  `ma_khach_san_lien_ket` int(10) UNSIGNED NOT NULL,
  `so_dem` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `phu_thu_moi_khach` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ghi_chu` varchar(500) DEFAULT NULL,
  `trang_thai` enum('hien_thi','an') NOT NULL DEFAULT 'hien_thi',
  PRIMARY KEY (`ma_tour_combo`),
  UNIQUE KEY `uk_tour_combo_slug` (`slug`),
  KEY `idx_tour_combo_tour_status` (`ma_tour`,`trang_thai`),
  CONSTRAINT `fk_tour_combo_tour_019`
    FOREIGN KEY (`ma_tour`) REFERENCES `tour_du_lich` (`ma_tour`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tour_combo_hotel_019`
    FOREIGN KEY (`ma_khach_san_lien_ket`) REFERENCES `khach_san_lien_ket` (`ma_khach_san_lien_ket`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tour_combo_yeu_cau` (
  `ma_yeu_cau` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_tour_combo` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `ho_ten` varchar(120) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `ngay_khoi_hanh` date NOT NULL,
  `so_khach` tinyint(3) UNSIGNED NOT NULL,
  `so_dem` tinyint(3) UNSIGNED NOT NULL,
  `tong_tien_tham_khao` decimal(12,2) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `trang_thai` enum('cho_xu_ly','da_lien_he','da_xac_nhan','da_huy') NOT NULL DEFAULT 'cho_xu_ly',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_yeu_cau`),
  KEY `idx_tour_combo_yeu_cau_status_date` (`trang_thai`,`ngay_tao`),
  KEY `idx_tour_combo_yeu_cau_combo` (`ma_tour_combo`),
  CONSTRAINT `fk_tour_combo_yeu_cau_combo_019`
    FOREIGN KEY (`ma_tour_combo`) REFERENCES `tour_combo` (`ma_tour_combo`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tour_combo_yeu_cau_user_019`
    FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `khach_san_lien_ket`
  (`ten_khach_san`, `dia_chi`, `tinh_thanh`, `hang_sao`, `gia_tu`, `hinh_anh`, `link_dat_phong`, `uu_dai`, `trang_thai`)
SELECT `seed`.`ten`, `seed`.`dia_chi`, `seed`.`tinh`, `seed`.`sao`, `seed`.`gia`,
       `seed`.`anh`, `seed`.`link`,
       '[DỮ LIỆU MẪU] Giá tham khảo để tính combo, cần nhân viên xác nhận lại với đối tác theo ngày đi.',
       'hoat_dong'
FROM (
  SELECT 'Khách sạn Sài Gòn Bạc Liêu [MẪU]' AS ten, 'Khu trung tâm TP. Bạc Liêu' AS dia_chi, 'Bạc Liêu' AS tinh, 3 AS sao, 450000.00 AS gia, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg' AS anh, 'https://www.booking.com/searchresults.vi.html?ss=B%E1%BA%A1c+Li%C3%AAu' AS link
  UNION ALL SELECT 'Khách sạn Ninh Kiều Riverside [MẪU]', 'Khu vực Bến Ninh Kiều, Ninh Kiều', 'Cần Thơ', 3, 850000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=C%E1%BA%A7n+Th%C6%A1'
  UNION ALL SELECT 'Khách sạn Bến Thành Central [MẪU]', 'Quận 1, TP. Hồ Chí Minh', 'TP. Hồ Chí Minh', 3, 700000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Ho+Chi+Minh+City'
  UNION ALL SELECT 'Khách sạn Sông Trăng Cà Mau [MẪU]', 'Khu trung tâm TP. Cà Mau', 'Cà Mau', 3, 550000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=C%C3%A0+Mau'
  UNION ALL SELECT 'Khách sạn Núi Sam Châu Đốc [MẪU]', 'Khu vực Núi Sam, TP. Châu Đốc', 'An Giang', 3, 650000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Chau+Doc'
  UNION ALL SELECT 'Khách sạn Hà Tiên Biển Xanh [MẪU]', 'Khu vực trung tâm TP. Hà Tiên', 'Kiên Giang', 3, 600000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Ha+Tien'
  UNION ALL SELECT 'Khách sạn Vũng Tàu Biển [MẪU]', 'Khu vực Bãi Sau, TP. Vũng Tàu', 'Bà Rịa - Vũng Tàu', 3, 500000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Vung+Tau'
  UNION ALL SELECT 'Khách sạn Tây Ninh [MẪU]', 'Khu vực trung tâm TP. Tây Ninh', 'Tây Ninh', 3, 550000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Tay+Ninh'
  UNION ALL SELECT 'Khách sạn Mũi Né [MẪU]', 'Khu vực Hàm Tiến, TP. Phan Thiết', 'Bình Thuận', 3, 750000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Mui+Ne'
  UNION ALL SELECT 'Khách sạn Nha Trang [MẪU]', 'Khu vực trung tâm TP. Nha Trang', 'Khánh Hòa', 3, 800000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Nha+Trang'
  UNION ALL SELECT 'Khách sạn Đà Lạt [MẪU]', 'Khu vực trung tâm TP. Đà Lạt', 'Lâm Đồng', 3, 850000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Da+Lat'
  UNION ALL SELECT 'Khách sạn Đảo Ngọc Phú Quốc [MẪU]', 'Khu vực Dương Đông, Phú Quốc', 'Phú Quốc', 3, 900000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Phu+Quoc'
  UNION ALL SELECT 'Khách sạn Côn Đảo [MẪU]', 'Khu vực trung tâm Côn Đảo', 'Bà Rịa - Vũng Tàu', 3, 950000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Con+Dao'
) AS `seed`
WHERE NOT EXISTS (
  SELECT 1 FROM `khach_san_lien_ket` `existing`
  WHERE `existing`.`ten_khach_san` = `seed`.`ten`
);

UPDATE `khach_san_lien_ket`
SET `link_dat_phong` = CASE `tinh_thanh`
      WHEN 'Bạc Liêu' THEN 'https://www.booking.com/searchresults.vi.html?ss=B%E1%BA%A1c+Li%C3%AAu'
      WHEN 'Cần Thơ' THEN 'https://www.booking.com/searchresults.vi.html?ss=C%E1%BA%A7n+Th%C6%A1'
      WHEN 'TP. Hồ Chí Minh' THEN 'https://www.booking.com/searchresults.vi.html?ss=Ho+Chi+Minh+City'
      ELSE `link_dat_phong`
    END,
    `uu_dai` = '[DỮ LIỆU MẪU] Giá và ưu đãi chỉ để minh họa, cần nhân viên xác nhận lại với đối tác theo ngày đi.'
WHERE `ten_khach_san` IN (
  'Khách sạn Sài Gòn Bạc Liêu [MẪU]',
  'Khách sạn Ninh Kiều Riverside [MẪU]',
  'Khách sạn Bến Thành Central [MẪU]'
);

INSERT INTO `tram_dung_chan`
  (`ten_tram`, `dia_chi`, `tinh_thanh`, `tien_ich`, `hinh_anh`, `gio_mo_cua`, `hotline`, `loai_don_vi`, `trang_thai`)
SELECT `seed`.`ten`, `seed`.`dia_chi`, `seed`.`tinh`, `seed`.`tien_ich`,
       `seed`.`anh`, `seed`.`gio`, NULL, 'doi_tac', 'hoat_dong'
FROM (
  SELECT 'Trạm dừng Chân Cầu Trắng [MẪU]' AS ten, 'Khu vực Quốc lộ 1A, TP. Bạc Liêu' AS dia_chi, 'Bạc Liêu' AS tinh, 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ' AS tien_ich, 'Website_Customer/assets/images/demo/rest-stops/stop-one.jpg' AS anh, '05:00–22:00' AS gio
  UNION ALL SELECT 'Trạm dừng Sông Hậu [MẪU]', 'Khu vực Cái Răng, TP. Cần Thơ', 'Cần Thơ', 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ', 'Website_Customer/assets/images/demo/rest-stops/stop-two.jpg', '06:00–22:00'
  UNION ALL SELECT 'Trạm dừng Tiền Giang [MẪU]', 'Khu vực Quốc lộ 1A, huyện Châu Thành', 'Tiền Giang', 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ', 'Website_Customer/assets/images/demo/rest-stops/stop-three.jpg', '05:00–23:00'
) AS `seed`
WHERE NOT EXISTS (
  SELECT 1 FROM `tram_dung_chan` `existing`
  WHERE `existing`.`ten_tram` = `seed`.`ten`
);

UPDATE `tram_dung_chan`
SET `tien_ich` = CASE `ten_tram`
      WHEN 'Trạm dừng Chân Cầu Trắng [MẪU]' THEN 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ'
      WHEN 'Trạm dừng Sông Hậu [MẪU]' THEN 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ'
      WHEN 'Trạm dừng Tiền Giang [MẪU]' THEN 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ'
      ELSE `tien_ich`
    END,
    `gio_mo_cua` = CASE `ten_tram`
      WHEN 'Trạm dừng Chân Cầu Trắng [MẪU]' THEN '05:00–22:00'
      WHEN 'Trạm dừng Sông Hậu [MẪU]' THEN '06:00–22:00'
      WHEN 'Trạm dừng Tiền Giang [MẪU]' THEN '05:00–23:00'
      ELSE `gio_mo_cua`
    END
WHERE `ten_tram` IN (
  'Trạm dừng Chân Cầu Trắng [MẪU]',
  'Trạm dừng Sông Hậu [MẪU]',
  'Trạm dừng Tiền Giang [MẪU]'
);

INSERT INTO `ghe_xe` (`ma_xe`, `so_ghe`, `tang`)
SELECT `vehicle`.`ma_xe`, CONCAT('G', LPAD(`seat_numbers`.`seat_no`, 2, '0')), 1
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN (
  SELECT 1 AS seat_no
  UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
  UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35
  UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
  UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
  UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
) AS `seat_numbers`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%')
  AND `seat_numbers`.`seat_no` <= `vehicle_type`.`so_ghe`
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('G', LPAD(`seat_numbers`.`seat_no`, 2, '0'))
  )
UNION ALL
SELECT `vehicle`.`ma_xe`, CONCAT('D', LPAD(`seat_numbers`.`seat_no`, 2, '0')), 1
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN (
  SELECT 1 AS seat_no
  UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
  UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35
  UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
  UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
  UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
) AS `seat_numbers`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
  AND `seat_numbers`.`seat_no` <= CEILING(`vehicle_type`.`so_ghe` / 2)
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('D', LPAD(`seat_numbers`.`seat_no`, 2, '0'))
  )
UNION ALL
SELECT `vehicle`.`ma_xe`, CONCAT('T', LPAD(`seat_numbers`.`seat_no`, 2, '0')), 2
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN (
  SELECT 1 AS seat_no
  UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
  UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35
  UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
  UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
  UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
) AS `seat_numbers`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
  AND `seat_numbers`.`seat_no` <= FLOOR(`vehicle_type`.`so_ghe` / 2)
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('T', LPAD(`seat_numbers`.`seat_no`, 2, '0'))
  );

INSERT INTO `tuyen_duong`
  (`ten_tuyen`, `slug`, `nhom_tuyen`, `ma_diem_di`, `ma_diem_den`,
   `khoang_cach_km`, `thoi_gian_phut`, `gia_ve_co_ban`, `gia_ve_giuong_nam`, `trang_thai`)
SELECT CONCAT(`den`.`ten_diem_dung`, ' - ', `di`.`ten_diem_dung`),
       `mapping`.`return_slug`, `outbound`.`nhom_tuyen`,
       `outbound`.`ma_diem_den`, `outbound`.`ma_diem_di`,
       `outbound`.`khoang_cach_km`, `outbound`.`thoi_gian_phut`,
       `outbound`.`gia_ve_co_ban`, `outbound`.`gia_ve_giuong_nam`, `outbound`.`trang_thai`
FROM (
  SELECT 'soc-trang' AS outbound_slug, 'soc-trang-bac-lieu' AS return_slug
  UNION ALL SELECT 'binh-duong', 'binh-duong-bac-lieu'
  UNION ALL SELECT 'vung-tau', 'vung-tau-bac-lieu'
  UNION ALL SELECT 'da-lat', 'da-lat-bac-lieu'
  UNION ALL SELECT 'nha-trang', 'nha-trang-bac-lieu'
  UNION ALL SELECT 'ca-mau', 'ca-mau-bac-lieu'
  UNION ALL SELECT 'can-tho', 'can-tho-bac-lieu'
  UNION ALL SELECT 'rach-gia', 'rach-gia-bac-lieu'
  UNION ALL SELECT 'tp-hcm', 'tp-hcm-bac-lieu'
) AS `mapping`
INNER JOIN `tuyen_duong` `outbound` ON `outbound`.`slug` = `mapping`.`outbound_slug`
INNER JOIN `diem_dung` `di` ON `di`.`ma_diem_dung` = `outbound`.`ma_diem_di`
INNER JOIN `diem_dung` `den` ON `den`.`ma_diem_dung` = `outbound`.`ma_diem_den`
WHERE NOT EXISTS (
  SELECT 1 FROM `tuyen_duong` `existing`
  WHERE `existing`.`slug` = `mapping`.`return_slug`
);

INSERT INTO `tuyen_khu_hoi` (`ma_tuyen_di`, `ma_tuyen_ve`)
SELECT `outbound`.`ma_tuyen`, `return_route`.`ma_tuyen`
FROM (
  SELECT 'soc-trang' AS outbound_slug, 'soc-trang-bac-lieu' AS return_slug
  UNION ALL SELECT 'binh-duong', 'binh-duong-bac-lieu'
  UNION ALL SELECT 'vung-tau', 'vung-tau-bac-lieu'
  UNION ALL SELECT 'da-lat', 'da-lat-bac-lieu'
  UNION ALL SELECT 'nha-trang', 'nha-trang-bac-lieu'
  UNION ALL SELECT 'ca-mau', 'ca-mau-bac-lieu'
  UNION ALL SELECT 'can-tho', 'can-tho-bac-lieu'
  UNION ALL SELECT 'rach-gia', 'rach-gia-bac-lieu'
  UNION ALL SELECT 'tp-hcm', 'tp-hcm-bac-lieu'
) AS `mapping`
INNER JOIN `tuyen_duong` `outbound` ON `outbound`.`slug` = `mapping`.`outbound_slug`
INNER JOIN `tuyen_duong` `return_route` ON `return_route`.`slug` = `mapping`.`return_slug`
ON DUPLICATE KEY UPDATE `ma_tuyen_ve` = VALUES(`ma_tuyen_ve`);

INSERT INTO `tuyen_tram_dung` (`ma_tuyen`, `ma_tram`, `thu_tu`, `thoi_gian_dung_phut`, `ghi_chu`)
SELECT `route`.`ma_tuyen`, `stop`.`ma_tram`, 1, 20, 'Điểm dừng tham khảo trong dữ liệu mẫu.'
FROM (
  SELECT 'ca-mau' AS route_slug, 'Trạm dừng Chân Cầu Trắng [MẪU]' AS stop_name
  UNION ALL SELECT 'can-tho', 'Trạm dừng Sông Hậu [MẪU]'
  UNION ALL SELECT 'rach-gia', 'Trạm dừng Sông Hậu [MẪU]'
  UNION ALL SELECT 'tp-hcm', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'binh-duong', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'vung-tau', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'da-lat', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'nha-trang', 'Trạm dừng Tiền Giang [MẪU]'
) AS `mapping`
INNER JOIN `tuyen_duong` `route` ON `route`.`slug` = `mapping`.`route_slug`
INNER JOIN `tram_dung_chan` `stop` ON `stop`.`ten_tram` = `mapping`.`stop_name`
WHERE NOT EXISTS (
  SELECT 1 FROM `tuyen_tram_dung` `existing`
  WHERE `existing`.`ma_tuyen` = `route`.`ma_tuyen`
    AND `existing`.`ma_tram` = `stop`.`ma_tram`
);

INSERT INTO `tuyen_tram_dung` (`ma_tuyen`, `ma_tram`, `thu_tu`, `thoi_gian_dung_phut`, `ghi_chu`)
SELECT `return_route`.`ma_tuyen`, `outbound_stop`.`ma_tram`, 1, 20, 'Điểm dừng tham khảo trong dữ liệu mẫu.'
FROM `tuyen_khu_hoi` `pair`
INNER JOIN `tuyen_tram_dung` `outbound_stop` ON `outbound_stop`.`ma_tuyen` = `pair`.`ma_tuyen_di`
INNER JOIN `tuyen_duong` `return_route` ON `return_route`.`ma_tuyen` = `pair`.`ma_tuyen_ve`
WHERE NOT EXISTS (
  SELECT 1 FROM `tuyen_tram_dung` `existing`
  WHERE `existing`.`ma_tuyen` = `return_route`.`ma_tuyen`
    AND `existing`.`ma_tram` = `outbound_stop`.`ma_tram`
);

INSERT INTO `gio_khoi_hanh_tuyen` (`ma_gio_khoi_hanh`, `ma_tuyen`, `gio_chay`)
SELECT `base`.`next_id` + ROW_NUMBER() OVER (ORDER BY `route`.`ma_tuyen`, `times`.`gio_chay`) - 1,
       `route`.`ma_tuyen`, `times`.`gio_chay`
FROM `tuyen_khu_hoi` `pair`
INNER JOIN `tuyen_duong` `route` ON route.ma_tuyen = pair.ma_tuyen_ve
CROSS JOIN (
  SELECT CAST('05:30:00' AS TIME) AS gio_chay
  UNION ALL SELECT CAST('07:30:00' AS TIME)
  UNION ALL SELECT CAST('09:30:00' AS TIME)
  UNION ALL SELECT CAST('11:30:00' AS TIME)
  UNION ALL SELECT CAST('13:30:00' AS TIME)
  UNION ALL SELECT CAST('15:30:00' AS TIME)
  UNION ALL SELECT CAST('17:30:00' AS TIME)
) AS `times`
CROSS JOIN (SELECT COALESCE(MAX(ma_gio_khoi_hanh), 0) + 1 AS next_id FROM gio_khoi_hanh_tuyen) AS `base`
WHERE NOT EXISTS (
  SELECT 1 FROM `gio_khoi_hanh_tuyen` `existing`
  WHERE `existing`.`ma_tuyen` = `route`.`ma_tuyen`
    AND `existing`.`gio_chay` = `times`.`gio_chay`
);

UPDATE `tour_du_lich`
SET `slug_tuyen` = 'tp-hcm'
WHERE `slug` IN ('bac-lieu-tay-ninh', 'bac-lieu-mui-ne');

INSERT INTO `tour_combo`
  (`slug`, `ma_tour`, `ma_khach_san_lien_ket`, `so_dem`, `phu_thu_moi_khach`, `ghi_chu`, `trang_thai`)
SELECT `seed`.`slug`, `tour`.`ma_tour`, `hotel`.`ma_khach_san_lien_ket`, `seed`.`so_dem`,
       `seed`.`phu_thu`, `seed`.`ghi_chu`, 'hien_thi'
FROM (
  SELECT 'can-tho-ninh-kieu' AS slug, 'bac-lieu-soc-trang-can-tho' AS tour_slug, 'Khách sạn Ninh Kiều Riverside [MẪU]' AS hotel_name, 1 AS so_dem, 0.00 AS phu_thu, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại Cần Thơ.' AS ghi_chu
  UNION ALL SELECT 'can-tho-riverside-plus', 'bac-lieu-soc-trang-can-tho', 'Khách sạn Ninh Kiều Riverside [MẪU]', 2, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 2 đêm khách sạn tại Cần Thơ.'
  UNION ALL SELECT 'ca-mau-song-trang', 'bac-lieu-ca-mau-dat-mui', 'Khách sạn Sông Trăng Cà Mau [MẪU]', 1, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại Cà Mau.'
  UNION ALL SELECT 'chau-doc-nui-sam', 'bac-lieu-can-tho-chau-doc', 'Khách sạn Núi Sam Châu Đốc [MẪU]', 2, 650000.00, 'Bao gồm xe khứ hồi Bạc Liêu–Cần Thơ, khách sạn 2 đêm và phụ thu ước tính cho chặng nối đến Châu Đốc.'
  UNION ALL SELECT 'ha-tien-bien-xanh', 'bac-lieu-rach-gia-ha-tien', 'Khách sạn Hà Tiên Biển Xanh [MẪU]', 2, 500000.00, 'Bao gồm xe khứ hồi Bạc Liêu–Rạch Giá, khách sạn 2 đêm và phụ thu ước tính cho chặng nối đến Hà Tiên.'
  UNION ALL SELECT 'sai-gon-ben-thanh', 'bac-lieu-tp-ho-chi-minh', 'Khách sạn Bến Thành Central [MẪU]', 1, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại TP. Hồ Chí Minh.'
  UNION ALL SELECT 'vung-tau-bien', 'bac-lieu-vung-tau', 'Khách sạn Vũng Tàu Biển [MẪU]', 1, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại Vũng Tàu.'
  UNION ALL SELECT 'tay-ninh-mountain', 'bac-lieu-tay-ninh', 'Khách sạn Tây Ninh [MẪU]', 1, 450000.00, 'Bao gồm xe khứ hồi Bạc Liêu–TP. Hồ Chí Minh, khách sạn 1 đêm và phụ thu ước tính cho chặng nối đến Tây Ninh.'
  UNION ALL SELECT 'mui-ne-beach', 'bac-lieu-mui-ne', 'Khách sạn Mũi Né [MẪU]', 2, 1200000.00, 'Bao gồm xe khứ hồi Bạc Liêu–TP. Hồ Chí Minh, khách sạn 2 đêm và phụ thu ước tính cho chặng nối đến Mũi Né.'
  UNION ALL SELECT 'nha-trang-beach', 'bac-lieu-nha-trang', 'Khách sạn Nha Trang [MẪU]', 2, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 2 đêm khách sạn tại Nha Trang.'
  UNION ALL SELECT 'da-lat-retreat', 'bac-lieu-da-lat', 'Khách sạn Đà Lạt [MẪU]', 2, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 2 đêm khách sạn tại Đà Lạt.'
  UNION ALL SELECT 'phu-quoc-island', 'bac-lieu-phu-quoc', 'Khách sạn Đảo Ngọc Phú Quốc [MẪU]', 2, 1200000.00, 'Bao gồm xe khứ hồi đến cảng Rạch Giá, phụ thu ước tính vé tàu khứ hồi và 2 đêm khách sạn; nhân viên xác nhận lịch tàu.'
  UNION ALL SELECT 'con-dao-history', 'bac-lieu-con-dao', 'Khách sạn Côn Đảo [MẪU]', 2, 2500000.00, 'Bao gồm xe khứ hồi đến cảng Sóc Trăng, phụ thu ước tính cho chặng tàu hoặc máy bay và 2 đêm khách sạn; nhân viên xác nhận phương tiện.'
  UNION ALL SELECT 'can-tho-longer-stay', 'bac-lieu-soc-trang-can-tho', 'Khách sạn Ninh Kiều Riverside [MẪU]', 2, 0.00, 'Gói lưu trú 2 đêm tại Cần Thơ, phù hợp lịch trình thong thả.'
  UNION ALL SELECT 'sai-gon-city-break', 'bac-lieu-tp-ho-chi-minh', 'Khách sạn Bến Thành Central [MẪU]', 2, 0.00, 'Gói lưu trú 2 đêm tại TP. Hồ Chí Minh, phù hợp lịch trình tham quan thành phố.'
) AS `seed`
INNER JOIN `tour_du_lich` `tour` ON `tour`.`slug` = `seed`.`tour_slug`
INNER JOIN `khach_san_lien_ket` `hotel` ON `hotel`.`ten_khach_san` = `seed`.`hotel_name`
WHERE NOT EXISTS (
  SELECT 1 FROM `tour_combo` `existing`
  WHERE `existing`.`slug` = `seed`.`slug`
);

INSERT IGNORE INTO schema_migrations (migration) VALUES ('019_return_routes_and_tour_combos.sql');

-- =========================================================
-- MIGRATION: 020_vehicle_suppliers.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ben_cung_cap_xe` (
  `ma_ben_cung_cap` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ten_ben_cung_cap` varchar(180) NOT NULL,
  `nguoi_lien_he` varchar(120) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `dia_chi` varchar(255) DEFAULT NULL,
  `ghi_chu` varchar(500) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong',
  PRIMARY KEY (`ma_ben_cung_cap`),
  UNIQUE KEY `uk_ben_cung_cap_ten` (`ten_ben_cung_cap`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET @supplier_column_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'xe'
    AND COLUMN_NAME = 'ma_ben_cung_cap'
);
SET @supplier_column_migration = IF(
  @supplier_column_exists = 0,
  'ALTER TABLE `xe`
     ADD COLUMN `ma_ben_cung_cap` int(10) UNSIGNED DEFAULT NULL AFTER `ma_loai_xe`,
     ADD KEY `idx_xe_ben_cung_cap` (`ma_ben_cung_cap`),
     ADD CONSTRAINT `fk_xe_ben_cung_cap_020`
       FOREIGN KEY (`ma_ben_cung_cap`) REFERENCES `ben_cung_cap_xe` (`ma_ben_cung_cap`)
       ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE supplier_column_statement FROM @supplier_column_migration;
EXECUTE supplier_column_statement;
DEALLOCATE PREPARE supplier_column_statement;

INSERT INTO `ben_cung_cap_xe`
  (`ten_ben_cung_cap`, `nguoi_lien_he`, `so_dien_thoai`, `email`, `dia_chi`, `ghi_chu`, `trang_thai`)
VALUES
  ('Bên cung cấp Thaco Bạc Liêu [MẪU]', 'Phòng điều phối xe', '02913810001', 'thaco-bl@example.com', 'Bạc Liêu', 'Dữ liệu mẫu cho đồ án; thay thông tin bằng hợp đồng/đối tác thực tế trước khi vận hành.', 'hoat_dong'),
  ('Bên cung cấp Limousine Miền Tây [MẪU]', 'Bộ phận cung ứng', '02923810002', 'limousine-mientay@example.com', 'Cần Thơ', 'Dữ liệu mẫu cho đồ án; thay thông tin bằng hợp đồng/đối tác thực tế trước khi vận hành.', 'hoat_dong'),
  ('Bên cung cấp Xe Khách Đồng Khởi [MẪU]', 'Chăm sóc đối tác', '02810020003', 'dongkhoi@example.com', 'TP. Hồ Chí Minh', 'Dữ liệu mẫu cho đồ án; thay thông tin bằng hợp đồng/đối tác thực tế trước khi vận hành.', 'hoat_dong')
ON DUPLICATE KEY UPDATE
  `nguoi_lien_he` = VALUES(`nguoi_lien_he`),
  `so_dien_thoai` = VALUES(`so_dien_thoai`),
  `email` = VALUES(`email`),
  `dia_chi` = VALUES(`dia_chi`);

UPDATE `xe` x
INNER JOIN `loai_xe` lx ON lx.ma_loai_xe = x.ma_loai_xe
SET x.ma_ben_cung_cap = CASE
  WHEN lx.ten_loai_xe LIKE '%Limousine%' THEN
    (SELECT ma_ben_cung_cap FROM ben_cung_cap_xe WHERE ten_ben_cung_cap = 'Bên cung cấp Limousine Miền Tây [MẪU]' LIMIT 1)
  WHEN lx.ten_loai_xe LIKE '%Ghế Ngồi%' THEN
    (SELECT ma_ben_cung_cap FROM ben_cung_cap_xe WHERE ten_ben_cung_cap = 'Bên cung cấp Xe Khách Đồng Khởi [MẪU]' LIMIT 1)
  ELSE
    (SELECT ma_ben_cung_cap FROM ben_cung_cap_xe WHERE ten_ben_cung_cap = 'Bên cung cấp Thaco Bạc Liêu [MẪU]' LIMIT 1)
END
WHERE x.ma_ben_cung_cap IS NULL;

INSERT IGNORE INTO schema_migrations (migration) VALUES ('020_vehicle_suppliers.sql');

-- =========================================================
-- MIGRATION: 022_customer_notifications.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `thong_bao_khach_hang` (
  `ma_thong_bao` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `loai_thong_bao` enum('thanh_toan','that_bai','khuyen_mai','tin_tuc','thong_bao') NOT NULL DEFAULT 'thong_bao',
  `tieu_de` varchar(180) NOT NULL,
  `noi_dung` varchar(500) NOT NULL,
  `lien_ket` varchar(255) DEFAULT NULL,
  `da_doc` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_thong_bao`),
  KEY `idx_tb_customer_user_read_time` (`ma_nguoi_dung`,`da_doc`,`ngay_tao`),
  CONSTRAINT `fk_tb_customer_user_022`
    FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `thong_bao_khach_hang`
  (`ma_nguoi_dung`, `loai_thong_bao`, `tieu_de`, `noi_dung`, `lien_ket`, `da_doc`)
SELECT NULL, 'khuyen_mai', 'Ưu đãi & khuyến mãi mới',
       'Tìm chương trình ưu đãi và lịch khuyến mãi đang áp dụng cho hành khách.',
       'TinTuc.php?loai=khuyen-mai', 0
WHERE NOT EXISTS (
  SELECT 1 FROM `thong_bao_khach_hang`
  WHERE `loai_thong_bao` = 'khuyen_mai'
);

INSERT IGNORE INTO schema_migrations (migration) VALUES ('022_customer_notifications.sql');

-- =========================================================
-- MIGRATION: 023_vehicle_fleet_groups.sql
-- =========================================================
-- Separate the regular passenger fleet from the tour-coach fleet.
ALTER TABLE xe
  ADD COLUMN nhom_phan_bo ENUM('thuong','tour') NOT NULL DEFAULT 'thuong'
  AFTER ma_loai_xe;

ALTER TABLE xe
  ADD KEY idx_xe_nhom_phan_bo_trang_thai (nhom_phan_bo, trang_thai);

INSERT IGNORE INTO schema_migrations (migration) VALUES ('023_vehicle_fleet_groups.sql');

-- =========================================================
-- MIGRATION: 024_featured_tours_and_real_names.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE tour_combo
SET ghi_chu = CASE slug
    WHEN 'can-tho-ninh-kieu' THEN 'Gói 1 đêm Cần Thơ: xe khứ hồi ghế ngồi, điểm dừng Sông Hậu, chợ nổi Cái Răng và khách sạn Ninh Kiều.'
    WHEN 'ca-mau-song-trang' THEN 'Gói Cà Mau - Đất Mũi 1 đêm: xe khứ hồi, mũi Cà Mau, công viên quốc gia và khách sạn Cà Mau.'
    WHEN 'chau-doc-nui-sam' THEN 'Gói 2 đêm Châu Đốc: xe khứ hồi, tham quan Núi Sam, chùa Hang và trải nghiệm miền Tây sông nước.'
    WHEN 'ha-tien-bien-xanh' THEN 'Gói 2 đêm Hà Tiên - Pháo Đài Tô Châu, quần đảo và khách sạn biển Hà Tiên.'
    WHEN 'mui-ne-beach' THEN 'Gói 2 đêm Mũi Né: xe khứ hồi, Suối Tiên, Bàu Trắng, làng chài và nghỉ dưỡng ven biển.'
    ELSE ghi_chu
END
WHERE slug IN (
    'can-tho-ninh-kieu',
    'ca-mau-song-trang',
    'chau-doc-nui-sam',
    'ha-tien-bien-xanh',
    'mui-ne-beach'
);

UPDATE tour_du_lich
SET mo_ta = CASE slug
    WHEN 'bac-lieu-soc-trang-can-tho' THEN 'Khởi hành sớm từ Bạc Liêu, ghé trạm dừng tiện nghi, tham quan chợ nổi Cái Răng và nghỉ dưỡng bên dòng Hậu.'
    WHEN 'bac-lieu-ca-mau-dat-mui' THEN 'Hành trình Nam cực đất liền với bến tàu, rừng ngập mặn, mũi Cà Mau và trải nghiệm ẩm thực địa phương.'
    WHEN 'bac-lieu-soc-trang-con-dao' THEN 'Hành trình kết hợp xe khứ hồi, trạm dừng và tàu cao tốc ra Côn Đảo để chiêm bái và khám phá di tích.'
    WHEN 'bac-lieu-can-tho-chau-doc' THEN 'Điểm nhấn Miền Tây sông nước: Cần Thơ, Long Xuyên, Núi Sam và không gian chợ đêm Châu Đốc.'
    WHEN 'bac-lieu-rach-gia-ha-tien' THEN 'Khám phá Hà Tiên, Pháo Đài Tô Châu, làng chài, biển và hòn đảo với lịch trình linh hoạt.'
    ELSE mo_ta
END
WHERE slug IN (
    'bac-lieu-soc-trang-can-tho',
    'bac-lieu-ca-mau-dat-mui',
    'bac-lieu-soc-trang-con-dao',
    'bac-lieu-can-tho-chau-doc',
    'bac-lieu-rach-gia-ha-tien'
);

UPDATE nguoi_dung nd
INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
SET nd.ho_ten = CASE nd.email
    WHEN 'admin@example.com' THEN 'Nguyễn Văn Minh'
    WHEN 'manage@example.com' THEN 'Trần Thị Mai'
    WHEN 'staff@example.com' THEN 'Lê Văn Hùng'
    WHEN 'logistics@example.com' THEN 'Phạm Thu Hà'
    WHEN 'marketing@example.com' THEN 'Vũ Hoàng Anh'
    WHEN 'customer@example.com' THEN 'Nguyễn Thị Lan'
    WHEN 'khoa.khach@example.com' THEN 'Trần Minh Khoa'
    WHEN 'tram.khach@example.com' THEN 'Lê Ngọc Trâm'
    WHEN 'dung.khach@example.com' THEN 'Phạm Quang Dũng'
    WHEN 'huong.khach@example.com' THEN 'Võ Thị Hương'
    ELSE nd.ho_ten
END
WHERE vt.ten_vai_tro IN ('quan_tri', 'dieu_hanh', 'phong_ve', 'logistics', 'marketing', 'khach_hang');

UPDATE khach_san_lien_ket
SET ten_khach_san = REPLACE(ten_khach_san, ' [MẪU]', ''),
    uu_dai = CASE
        WHEN uu_dai IS NULL THEN NULL
        ELSE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(uu_dai, '[DỮ LIỆU MẪU] ', ''), 'giá tham khảo', 'ưu đãi đối tác'), 'Giá tham khảo', 'Ưu đãi đối tác'), 'dữ liệu mẫu', ''), 'MẪU', '')
    END;

UPDATE tram_dung_chan
SET ten_tram = REPLACE(REPLACE(REPLACE(ten_tram, ' [MẪU]', ''), 'Chân Cầu Trắng', 'Cầu Bạc Liêu'), 'Sông Hậu', 'Sông Hậu');

UPDATE ben_cung_cap_xe
SET ten_ben_cung_cap = REPLACE(ten_ben_cung_cap, ' [MẪU]', ''),
    ghi_chu = CASE
        WHEN ghi_chu IS NULL THEN NULL
        ELSE 'Đối tác cung ứng xe của nhà xe Tài Nguyên.'
    END;

INSERT IGNORE INTO schema_migrations (migration) VALUES ('024_featured_tours_and_real_names.sql');

-- =========================================================
-- MIGRATION: 025_tour_combo_route_repairs.sql
-- =========================================================
-- Repair demo tour combos when their linked route names differ from the original seed slugs.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

INSERT INTO `tuyen_duong`
  (`ten_tuyen`, `slug`, `nhom_tuyen`, `ma_diem_di`, `ma_diem_den`,
   `khoang_cach_km`, `thoi_gian_phut`, `gia_ve_co_ban`, `gia_ve_giuong_nam`, `trang_thai`)
SELECT CONCAT(`origin`.`ten_diem_dung`, ' - ', `destination`.`ten_diem_dung`),
       'bac-lieu-ca-mau', 'Tuyến miền Tây Nam Bộ',
       `origin`.`ma_diem_dung`, `destination`.`ma_diem_dung`,
       120, 180, 100000.00, 140000.00, 'hoat_dong'
FROM `diem_dung` `origin`
INNER JOIN `diem_dung` `destination`
  ON `origin`.`ma_diem_dung` = 2 AND `destination`.`ma_diem_dung` = 4
WHERE NOT EXISTS (
  SELECT 1 FROM `tuyen_duong` `existing`
  WHERE `existing`.`slug` = 'bac-lieu-ca-mau'
);

UPDATE `tour_du_lich`
SET `slug_tuyen` = CASE `slug`
  WHEN 'mien-tay-3-ngay-2-dem' THEN 'bac-lieu-soc-trang'
  WHEN 'bac-lieu-soc-trang-can-tho' THEN 'bac-lieu-soc-trang'
  WHEN 'ca-mau-dat-mui-2-ngay' THEN 'bac-lieu-ca-mau'
  WHEN 'bac-lieu-ca-mau-dat-mui' THEN 'bac-lieu-ca-mau'
  WHEN 'da-lat-nghi-duong-3-ngay' THEN 'bac-lieu-da-lat'
  WHEN 'bac-lieu-da-lat' THEN 'bac-lieu-da-lat'
  WHEN 'nha-trang-bien-xanh-4-ngay' THEN 'bac-lieu-nha-trang'
  WHEN 'bac-lieu-nha-trang' THEN 'bac-lieu-nha-trang'
  ELSE `slug_tuyen`
END
WHERE `slug` IN (
  'mien-tay-3-ngay-2-dem',
  'bac-lieu-soc-trang-can-tho',
  'ca-mau-dat-mui-2-ngay',
  'bac-lieu-ca-mau-dat-mui',
  'da-lat-nghi-duong-3-ngay',
  'bac-lieu-da-lat',
  'nha-trang-bien-xanh-4-ngay',
  'bac-lieu-nha-trang'
);

INSERT INTO `tuyen_duong`
  (`ten_tuyen`, `slug`, `nhom_tuyen`, `ma_diem_di`, `ma_diem_den`,
   `khoang_cach_km`, `thoi_gian_phut`, `gia_ve_co_ban`, `gia_ve_giuong_nam`, `trang_thai`)
SELECT CONCAT(`destination`.`ten_diem_dung`, ' - ', `origin`.`ten_diem_dung`),
       CONCAT(`outbound`.`slug`, '-return'),
       `outbound`.`nhom_tuyen`,
       `outbound`.`ma_diem_den`,
       `outbound`.`ma_diem_di`,
       `outbound`.`khoang_cach_km`,
       `outbound`.`thoi_gian_phut`,
       `outbound`.`gia_ve_co_ban`,
       `outbound`.`gia_ve_giuong_nam`,
       `outbound`.`trang_thai`
FROM `tuyen_duong` `outbound`
INNER JOIN `diem_dung` `origin` ON `origin`.`ma_diem_dung` = `outbound`.`ma_diem_di`
INNER JOIN `diem_dung` `destination` ON `destination`.`ma_diem_dung` = `outbound`.`ma_diem_den`
WHERE `outbound`.`slug` IN (
  'bac-lieu-soc-trang',
  'bac-lieu-ca-mau',
  'bac-lieu-da-lat',
  'bac-lieu-nha-trang'
)
AND NOT EXISTS (
  SELECT 1 FROM `tuyen_duong` `existing`
  WHERE `existing`.`slug` = CONCAT(`outbound`.`slug`, '-return')
);

INSERT INTO `tuyen_khu_hoi` (`ma_tuyen_di`, `ma_tuyen_ve`)
SELECT `outbound`.`ma_tuyen`, `return_route`.`ma_tuyen`
FROM `tuyen_duong` `outbound`
INNER JOIN `tuyen_duong` `return_route`
  ON `return_route`.`slug` = CONCAT(`outbound`.`slug`, '-return')
WHERE `outbound`.`slug` IN (
  'bac-lieu-soc-trang',
  'bac-lieu-ca-mau',
  'bac-lieu-da-lat',
  'bac-lieu-nha-trang'
)
ON DUPLICATE KEY UPDATE `ma_tuyen_ve` = VALUES(`ma_tuyen_ve`);

INSERT IGNORE INTO schema_migrations (migration) VALUES ('025_tour_combo_route_repairs.sql');

-- =========================================================
-- MIGRATION: 026_news_demo_images.sql
-- =========================================================
-- Add local demo images to published sample news that have no image assigned.

UPDATE `tin_tuc`
SET `hinh_anh` = CASE `slug`
  WHEN 'khai-truong-20-chuyen-xe-dem-mien-nam' THEN 'Website_Customer/assets/images/news/news-route-expansion.jpeg'
  WHEN 'uu-dai-ve-giuong-nam-dau-nam' THEN 'Website_Customer/assets/images/news/news-da-lat-nha-trang.jpg'
  WHEN 'huong-dan-dat-ve-online-ba-buoc' THEN 'Website_Customer/assets/images/news/news-home-transfer.png'
  WHEN 'tu-van-combo-xe-khach-san' THEN 'Website_Customer/assets/images/news/news-da-lat-nha-trang.jpg'
  ELSE `hinh_anh`
END
WHERE `hinh_anh` IS NULL
  AND `slug` IN (
    'khai-truong-20-chuyen-xe-dem-mien-nam',
    'uu-dai-ve-giuong-nam-dau-nam',
    'huong-dan-dat-ve-online-ba-buoc',
    'tu-van-combo-xe-khach-san'
  );

INSERT IGNORE INTO schema_migrations (migration) VALUES ('026_news_demo_images.sql');

-- =========================================================
-- MIGRATION: 027_home_service_banner_images.sql
-- =========================================================
-- Point the home-page demo banners to image files that exist in the project.

UPDATE `dich_vu_banner`
SET `ten_anh` = CASE `ten_anh`
  WHEN 'banner-logistics.jpg' THEN 'xe-viet-logistics.png'
  WHEN 'banner-hotel.jpg' THEN 'hotel-two.jpg'
  WHEN 'banner-tour.jpg' THEN 'tour-sap-xep.png'
  ELSE `ten_anh`
END
WHERE `ten_anh` IN ('banner-logistics.jpg', 'banner-hotel.jpg', 'banner-tour.jpg');

INSERT IGNORE INTO schema_migrations (migration) VALUES ('027_home_service_banner_images.sql');

-- =========================================================
-- MIGRATION: 028_home_image_relevance.sql
-- =========================================================
-- Use locally available, destination-appropriate photos for home-page service banners.

UPDATE `dich_vu_banner`
SET `ten_anh` = CASE `ten_anh`
  WHEN 'xe-viet-logistics.png' THEN 'logistics/truck-loading.jpg'
  WHEN 'hotel-two.jpg' THEN 'destinations/can-tho.jpg'
  WHEN 'tour-sap-xep.png' THEN 'destinations/ca-mau.jpg'
  ELSE `ten_anh`
END,
`alt_text` = CASE `ma_banner`
  WHEN 1 THEN 'Xe tải vận chuyển hàng hóa tại kho'
  WHEN 2 THEN 'Điểm đến Cần Thơ và khách sạn đối tác'
  WHEN 3 THEN 'Điểm tham quan Mũi Cà Mau'
  ELSE `alt_text`
END
WHERE (`ma_banner` = 1 AND `ten_anh` = 'xe-viet-logistics.png')
   OR (`ma_banner` = 2 AND `ten_anh` = 'hotel-two.jpg')
   OR (`ma_banner` = 3 AND `ten_anh` = 'tour-sap-xep.png');

INSERT IGNORE INTO schema_migrations (migration) VALUES ('028_home_image_relevance.sql');

-- =========================================================
-- MIGRATION: 029_home_banner_links.sql
-- =========================================================
-- Keep home-page banner targets relative to the customer pages directory.

UPDATE `dich_vu_banner`
SET `duong_dan` = CASE `ma_banner`
  WHEN 1 THEN 'DichVu.php'
  WHEN 2 THEN 'KhachSan.php'
  WHEN 3 THEN 'TourCombo.php'
  ELSE `duong_dan`
END
WHERE (`ma_banner` = 1 AND `duong_dan` = '/pages/DichVu.php')
   OR (`ma_banner` = 2 AND `duong_dan` = '/pages/KhachSan.php')
   OR (`ma_banner` = 3 AND `duong_dan` = '/pages/TourCombo.php');

INSERT IGNORE INTO schema_migrations (migration) VALUES ('029_home_banner_links.sql');

-- =========================================================
-- MIGRATION: 030_tour_prices_and_regular_route_separation.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

ALTER TABLE `tour_du_lich`
  ADD COLUMN `loai_hinh` enum('du_lich','chay_thuong_xuyen') NOT NULL DEFAULT 'du_lich' AFTER `nhom_tour`,
  ADD COLUMN `gia_tham_khao_moi_khach` decimal(12,2) DEFAULT NULL AFTER `thoi_luong`;

UPDATE `tour_du_lich`
SET `loai_hinh` = 'chay_thuong_xuyen',
    `slug_tuyen` = 'bac-lieu-tp-ho-chi-minh',
    `gia_tham_khao_moi_khach` = NULL
WHERE `slug` = 'bac-lieu-tp-ho-chi-minh';

UPDATE `tour_du_lich`
SET `gia_tham_khao_moi_khach` = CASE `slug`
  WHEN 'mien-tay-3-ngay-2-dem' THEN 2600000.00
  WHEN 'bac-lieu-soc-trang-can-tho' THEN 850000.00
  WHEN 'ca-mau-dat-mui-2-ngay' THEN 1600000.00
  WHEN 'bac-lieu-ca-mau-dat-mui' THEN 1650000.00
  WHEN 'da-lat-nghi-duong-3-ngay' THEN 3200000.00
  WHEN 'bac-lieu-can-tho-chau-doc' THEN 2550000.00
  WHEN 'nha-trang-bien-xanh-4-ngay' THEN 3900000.00
  WHEN 'bac-lieu-rach-gia-ha-tien' THEN 2100000.00
  WHEN 'bac-lieu-vung-tau' THEN 1700000.00
  WHEN 'bac-lieu-tay-ninh' THEN 2200000.00
  WHEN 'bac-lieu-mui-ne' THEN 2900000.00
  WHEN 'bac-lieu-nha-trang' THEN 3800000.00
  WHEN 'bac-lieu-da-lat' THEN 3300000.00
  WHEN 'bac-lieu-phu-quoc' THEN 4500000.00
  WHEN 'bac-lieu-con-dao' THEN 4400000.00
  ELSE `gia_tham_khao_moi_khach`
END
WHERE `loai_hinh` = 'du_lich';

INSERT INTO `tuyen_duong`
  (`ten_tuyen`, `slug`, `nhom_tuyen`, `ma_diem_di`, `ma_diem_den`,
   `khoang_cach_km`, `thoi_gian_phut`, `gia_ve_co_ban`, `gia_ve_giuong_nam`, `trang_thai`)
SELECT 'Bạc Liêu - TP. Hồ Chí Minh',
       'bac-lieu-tp-ho-chi-minh',
       'Đông Nam Bộ',
       `outbound`.`ma_diem_den`,
       `outbound`.`ma_diem_di`,
       `outbound`.`khoang_cach_km`,
       `outbound`.`thoi_gian_phut`,
       `outbound`.`gia_ve_co_ban`,
       `outbound`.`gia_ve_giuong_nam`,
       `outbound`.`trang_thai`
FROM `tuyen_duong` `outbound`
WHERE `outbound`.`slug` = 'sai-gon-bac-lieu'
  AND NOT EXISTS (
    SELECT 1 FROM `tuyen_duong` `existing`
    WHERE `existing`.`slug` = 'bac-lieu-tp-ho-chi-minh'
  );

INSERT INTO `tuyen_khu_hoi` (`ma_tuyen_di`, `ma_tuyen_ve`)
SELECT `return_route`.`ma_tuyen`, `outbound`.`ma_tuyen`
FROM `tuyen_duong` `outbound`
INNER JOIN `tuyen_duong` `return_route`
  ON `return_route`.`slug` = 'bac-lieu-tp-ho-chi-minh'
WHERE `outbound`.`slug` = 'sai-gon-bac-lieu'
ON DUPLICATE KEY UPDATE `ma_tuyen_ve` = VALUES(`ma_tuyen_ve`);

INSERT INTO `gio_khoi_hanh_tuyen` (`ma_tuyen`, `gio_chay`)
SELECT `return_route`.`ma_tuyen`, `schedule`.`gio_chay`
FROM `tuyen_duong` `outbound`
INNER JOIN `tuyen_duong` `return_route`
  ON `return_route`.`slug` = 'bac-lieu-tp-ho-chi-minh'
INNER JOIN `gio_khoi_hanh_tuyen` `schedule`
  ON `schedule`.`ma_tuyen` = `outbound`.`ma_tuyen`
WHERE `outbound`.`slug` = 'sai-gon-bac-lieu'
  AND NOT EXISTS (
    SELECT 1 FROM `gio_khoi_hanh_tuyen` `existing`
    WHERE `existing`.`ma_tuyen` = `return_route`.`ma_tuyen`
      AND `existing`.`gio_chay` = `schedule`.`gio_chay`
  );

CREATE TABLE IF NOT EXISTS `tmp_tour_seat_numbers` (
  `seat_no` tinyint unsigned NOT NULL PRIMARY KEY
) ENGINE=InnoDB;

INSERT INTO `tmp_tour_seat_numbers` (`seat_no`) VALUES
  (1),(2),(3),(4),(5),(6),(7),(8),(9),(10),
  (11),(12),(13),(14),(15),(16),(17),(18),(19),(20),
  (21),(22),(23),(24),(25),(26),(27),(28),(29),(30),
  (31),(32),(33),(34),(35),(36),(37),(38),(39),(40),
  (41),(42),(43),(44),(45),(46),(47),(48),(49),(50);

INSERT INTO `ghe_xe` (`ma_xe`, `so_ghe`, `tang`)
SELECT `vehicle`.`ma_xe`, CONCAT('G', LPAD(`seat`.`seat_no`, 2, '0')), 1
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN `tmp_tour_seat_numbers` `seat`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%')
  AND `seat`.`seat_no` <= `vehicle_type`.`so_ghe`
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('G', LPAD(`seat`.`seat_no`, 2, '0'))
  );

INSERT INTO `ghe_xe` (`ma_xe`, `so_ghe`, `tang`)
SELECT `vehicle`.`ma_xe`, CONCAT('D', LPAD(`seat`.`seat_no`, 2, '0')), 1
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN `tmp_tour_seat_numbers` `seat`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
  AND `seat`.`seat_no` <= CEILING(`vehicle_type`.`so_ghe` / 2)
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('D', LPAD(`seat`.`seat_no`, 2, '0'))
  );

INSERT INTO `ghe_xe` (`ma_xe`, `so_ghe`, `tang`)
SELECT `vehicle`.`ma_xe`, CONCAT('T', LPAD(`seat`.`seat_no`, 2, '0')), 2
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN `tmp_tour_seat_numbers` `seat`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
  AND `seat`.`seat_no` <= FLOOR(`vehicle_type`.`so_ghe` / 2)
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('T', LPAD(`seat`.`seat_no`, 2, '0'))
  );

DROP TABLE IF EXISTS `tmp_tour_seat_numbers`;

INSERT IGNORE INTO schema_migrations (migration) VALUES ('030_tour_prices_and_regular_route_separation.sql');

-- =========================================================
-- MIGRATION: 031_reconcile_vehicle_seat_inventory.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE `chi_tiet_ve` `ticket`
INNER JOIN `ghe_xe` `old_seat` ON `old_seat`.`ma_ghe` = `ticket`.`ma_ghe`
INNER JOIN `xe` `vehicle` ON `vehicle`.`ma_xe` = `old_seat`.`ma_xe`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
INNER JOIN `ghe_xe` `mapped_seat`
  ON `mapped_seat`.`ma_xe` = `old_seat`.`ma_xe`
 AND `mapped_seat`.`so_ghe` = CONCAT('G', LPAD(CAST(SUBSTRING(`old_seat`.`so_ghe`, 4) AS UNSIGNED), 2, '0'))
LEFT JOIN `chi_tiet_ve` `occupied`
  ON `occupied`.`ma_chuyen` = `ticket`.`ma_chuyen`
 AND `occupied`.`ma_ghe` = `mapped_seat`.`ma_ghe`
 AND `occupied`.`trang_thai` IN ('giu_cho', 'da_xac_nhan')
SET `ticket`.`ma_ghe` = `mapped_seat`.`ma_ghe`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%')
  AND `old_seat`.`so_ghe` REGEXP '^VIP[0-9]+$'
  AND `occupied`.`ma_chi_tiet_ve` IS NULL;

DELETE `seat`
FROM `ghe_xe` `seat`
INNER JOIN `xe` `vehicle` ON `vehicle`.`ma_xe` = `seat`.`ma_xe`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND NOT EXISTS (
    SELECT 1
    FROM `chi_tiet_ve` `ticket`
    WHERE `ticket`.`ma_ghe` = `seat`.`ma_ghe`
  )
  AND (
    (
      (`vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%')
      AND (
        `seat`.`so_ghe` NOT REGEXP '^G[0-9]{2}$'
        OR CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) < 1
        OR CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) > `vehicle_type`.`so_ghe`
      )
    )
    OR
    (
      (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
      AND (
        `seat`.`so_ghe` NOT REGEXP '^[DT][0-9]{2}$'
        OR CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) < 1
        OR (
          LEFT(`seat`.`so_ghe`, 1) = 'D'
          AND CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) > CEILING(`vehicle_type`.`so_ghe` / 2)
        )
        OR (
          LEFT(`seat`.`so_ghe`, 1) = 'T'
          AND CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) > FLOOR(`vehicle_type`.`so_ghe` / 2)
        )
      )
    )
  );

INSERT IGNORE INTO schema_migrations (migration) VALUES ('031_reconcile_vehicle_seat_inventory.sql');

-- =========================================================
-- MIGRATION: 032_map_legacy_seat_codes.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE `chi_tiet_ve` `ticket`
INNER JOIN `ghe_xe` `old_seat` ON `old_seat`.`ma_ghe` = `ticket`.`ma_ghe`
INNER JOIN `xe` `vehicle` ON `vehicle`.`ma_xe` = `old_seat`.`ma_xe`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
INNER JOIN `ghe_xe` `mapped_seat`
  ON `mapped_seat`.`ma_xe` = `old_seat`.`ma_xe`
 AND `mapped_seat`.`so_ghe` = CASE
   WHEN `vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%'
     THEN CONCAT('G', LPAD(CAST(CASE
       WHEN LEFT(`old_seat`.`so_ghe`, 3) = 'VIP' THEN SUBSTRING(`old_seat`.`so_ghe`, 4)
       ELSE SUBSTRING(`old_seat`.`so_ghe`, 2)
     END AS UNSIGNED), 2, '0'))
   WHEN CAST(CASE
       WHEN LEFT(`old_seat`.`so_ghe`, 3) = 'VIP' THEN SUBSTRING(`old_seat`.`so_ghe`, 4)
       ELSE SUBSTRING(`old_seat`.`so_ghe`, 2)
     END AS UNSIGNED) <= CEILING(`vehicle_type`.`so_ghe` / 2)
     THEN CONCAT('D', LPAD(CAST(CASE
       WHEN LEFT(`old_seat`.`so_ghe`, 3) = 'VIP' THEN SUBSTRING(`old_seat`.`so_ghe`, 4)
       ELSE SUBSTRING(`old_seat`.`so_ghe`, 2)
     END AS UNSIGNED), 2, '0'))
   ELSE CONCAT('T', LPAD(
     CAST(CASE
       WHEN LEFT(`old_seat`.`so_ghe`, 3) = 'VIP' THEN SUBSTRING(`old_seat`.`so_ghe`, 4)
       ELSE SUBSTRING(`old_seat`.`so_ghe`, 2)
     END AS UNSIGNED) - CEILING(`vehicle_type`.`so_ghe` / 2),
     2,
     '0'
   ))
 END
LEFT JOIN `chi_tiet_ve` `occupied`
  ON `occupied`.`ma_chuyen` = `ticket`.`ma_chuyen`
 AND `occupied`.`ma_ghe` = `mapped_seat`.`ma_ghe`
 AND `occupied`.`trang_thai` IN ('giu_cho', 'da_xac_nhan')
SET `ticket`.`ma_ghe` = `mapped_seat`.`ma_ghe`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND `old_seat`.`so_ghe` REGEXP '^(VIP|A|C|P)[0-9]+$'
  AND `occupied`.`ma_chi_tiet_ve` IS NULL;

DELETE `seat`
FROM `ghe_xe` `seat`
INNER JOIN `xe` `vehicle` ON `vehicle`.`ma_xe` = `seat`.`ma_xe`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND NOT EXISTS (
    SELECT 1
    FROM `chi_tiet_ve` `ticket`
    WHERE `ticket`.`ma_ghe` = `seat`.`ma_ghe`
  )
  AND (
    (
      (`vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%')
      AND (
        `seat`.`so_ghe` NOT REGEXP '^G[0-9]{2}$'
        OR CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) < 1
        OR CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) > `vehicle_type`.`so_ghe`
      )
    )
    OR
    (
      (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
      AND (
        `seat`.`so_ghe` NOT REGEXP '^[DT][0-9]{2}$'
        OR CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) < 1
        OR (
          LEFT(`seat`.`so_ghe`, 1) = 'D'
          AND CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) > CEILING(`vehicle_type`.`so_ghe` / 2)
        )
        OR (
          LEFT(`seat`.`so_ghe`, 1) = 'T'
          AND CAST(SUBSTRING(`seat`.`so_ghe`, 2) AS UNSIGNED) > FLOOR(`vehicle_type`.`so_ghe` / 2)
        )
      )
    )
  );

INSERT IGNORE INTO schema_migrations (migration) VALUES ('032_map_legacy_seat_codes.sql');

-- =========================================================
-- MIGRATION: 033_promotion_redemption_counter.sql
-- =========================================================
-- Migration 033: atomic global usage limits for customer discount codes.
ALTER TABLE `khuyen_mai`
  ADD COLUMN `so_luot_da_dung` int(10) UNSIGNED NOT NULL DEFAULT 0
  AFTER `so_luong`;

UPDATE `khuyen_mai` p
SET `so_luot_da_dung` = (
  SELECT COUNT(*)
  FROM `dat_ve` d
  WHERE d.`ma_khuyen_mai_id` = p.`ma_khuyen_mai_id`
);

INSERT IGNORE INTO schema_migrations (migration) VALUES ('033_promotion_redemption_counter.sql');

-- =========================================================
-- MIGRATION: 034_password_reset_requests.sql
-- =========================================================
-- Migration 034: approved password reset requests

CREATE TABLE IF NOT EXISTS `yeu_cau_dat_lai_mat_khau` (
  `ma_yeu_cau` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `trang_thai` enum('cho_duyet','da_duyet','da_xac_nhan','da_cap_nhat','da_huy') NOT NULL DEFAULT 'cho_duyet',
  `ma_xac_nhan_hash` varchar(255) DEFAULT NULL,
  `ma_xac_nhan_demo` varchar(6) DEFAULT NULL,
  `han_het_han` datetime DEFAULT NULL,
  `so_lan_nhap` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_duyet` datetime DEFAULT NULL,
  `ma_quan_tri_duyet` bigint(20) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`ma_yeu_cau`),
  KEY `idx_reset_user_status` (`ma_nguoi_dung`,`trang_thai`),
  KEY `idx_reset_email_status` (`email`,`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO schema_migrations (migration) VALUES ('034_password_reset_requests.sql');

-- =========================================================
-- SEED: 002_demo_nhanvien.sql
-- =========================================================
-- Chỉ dành cho môi trường phát triển cục bộ. Hãy thay đổi mật khẩu sau lần đăng nhập thành công đầu tiên.
INSERT INTO `nguoi_dung`
  (`ma_vai_tro`, `ho_ten`, `email`, `so_dien_thoai`, `mat_khau`, `trang_thai`)
SELECT
  `ma_vai_tro`,
  'Lê Văn Hùng',
  'manage@example.com',
  '0900000000',
  '$2y$10$EZmE9W.tRPuME/OnpShVHeyphVCWtRUK2i4jhUR2wnk0ULz4rdXm6', -- Mật khẩu: 12345678
  'hoat_dong'  -- trang thai
FROM `vai_tro`
WHERE `ten_vai_tro` = 'phong_ve'
  AND NOT EXISTS (
    SELECT 1 FROM `nguoi_dung` WHERE `email` = 'manage@example.com'
  )
LIMIT 1;


-- =========================================================
-- SEED: 003_demo_fleet_tour_staff.sql
-- =========================================================
-- Demo fleet expansion: 20 drivers, 30 vehicles and 5 tour-service staff.
-- Safe to run repeatedly; existing emails and plate numbers are preserved.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 20 demo drivers
INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, dia_chi, trang_thai)
SELECT vt.ma_vai_tro, seed.ho_ten, seed.email, seed.so_dien_thoai,
       '$2y$10$EZmE9W.tRPuME/OnpShVHeyphVCWtRUK2i4jhUR2wnk0ULz4rdXm6',
       'Bạc Liêu', 'hoat_dong'
FROM (
    SELECT 'Tài xế Nguyễn Văn 01' ho_ten, 'taixe01@example.com' email, '0908100001' so_dien_thoai
    UNION ALL SELECT 'Tài xế Trần Văn 02', 'taixe02@example.com', '0908100002'
    UNION ALL SELECT 'Tài xế Lê Văn 03', 'taixe03@example.com', '0908100003'
    UNION ALL SELECT 'Tài xế Phạm Văn 04', 'taixe04@example.com', '0908100004'
    UNION ALL SELECT 'Tài xế Huỳnh Văn 05', 'taixe05@example.com', '0908100005'
    UNION ALL SELECT 'Tài xế Võ Văn 06', 'taixe06@example.com', '0908100006'
    UNION ALL SELECT 'Tài xế Đặng Văn 07', 'taixe07@example.com', '0908100007'
    UNION ALL SELECT 'Tài xế Bùi Văn 08', 'taixe08@example.com', '0908100008'
    UNION ALL SELECT 'Tài xế Đỗ Văn 09', 'taixe09@example.com', '0908100009'
    UNION ALL SELECT 'Tài xế Hồ Văn 10', 'taixe10@example.com', '0908100010'
    UNION ALL SELECT 'Tài xế Dương Văn 11', 'taixe11@example.com', '0908100011'
    UNION ALL SELECT 'Tài xế Cao Văn 12', 'taixe12@example.com', '0908100012'
    UNION ALL SELECT 'Tài xế Lý Văn 13', 'taixe13@example.com', '0908100013'
    UNION ALL SELECT 'Tài xế Mai Văn 14', 'taixe14@example.com', '0908100014'
    UNION ALL SELECT 'Tài xế Nguyễn Văn 15', 'taixe15@example.com', '0908100015'
    UNION ALL SELECT 'Tài xế Trương Văn 16', 'taixe16@example.com', '0908100016'
    UNION ALL SELECT 'Tài xế Phan Văn 17', 'taixe17@example.com', '0908100017'
    UNION ALL SELECT 'Tài xế Đinh Văn 18', 'taixe18@example.com', '0908100018'
    UNION ALL SELECT 'Tài xế Vũ Văn 19', 'taixe19@example.com', '0908100019'
    UNION ALL SELECT 'Tài xế Lương Văn 20', 'taixe20@example.com', '0908100020'
) seed
JOIN vai_tro vt ON vt.ten_vai_tro = 'tai_xe'
WHERE NOT EXISTS (
    SELECT 1 FROM nguoi_dung nd WHERE nd.email = seed.email
);

INSERT IGNORE INTO ho_so_tai_xe (ma_nguoi_dung, so_giay_phep, hang_giay_phep, han_giay_phep, ghi_chu)
SELECT ma_nguoi_dung,
       CONCAT('GPLX-', LPAD(ma_nguoi_dung, 6, '0')),
       'D',
       '2027-12-31',
       'Tài xế demo sẵn sàng nhận chuyến thường xuyên và gói du lịch'
FROM nguoi_dung
WHERE ma_vai_tro = (SELECT ma_vai_tro FROM vai_tro WHERE ten_vai_tro = 'tai_xe');

-- 5 tour-service staff
INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, dia_chi, trang_thai)
SELECT vt.ma_vai_tro, seed.ho_ten, seed.email, seed.so_dien_thoai,
       '$2y$10$EZmE9W.tRPuME/OnpShVHeyphVCWtRUK2i4jhUR2wnk0ULz4rdXm6',
       'Bạc Liêu', 'hoat_dong'
FROM (
    SELECT 'Hướng dẫn viên Nguyễn An' ho_ten, 'tour01@example.com' email, '0918200001' so_dien_thoai
    UNION ALL SELECT 'Hướng dẫn viên Lê Bình', 'tour02@example.com', '0918200002'
    UNION ALL SELECT 'Hướng dẫn viên Trần Chi', 'tour03@example.com', '0918200003'
    UNION ALL SELECT 'Hướng dẫn viên Phạm Dung', 'tour04@example.com', '0918200004'
    UNION ALL SELECT 'Hướng dẫn viên Võ Giang', 'tour05@example.com', '0918200005'
) seed
JOIN vai_tro vt ON vt.ten_vai_tro = 'logistics'
WHERE NOT EXISTS (
    SELECT 1 FROM nguoi_dung nd WHERE nd.email = seed.email
);

-- 30 vehicles: 10 giuong, 10 ghe, 5 limousine, 5 giuong phong
INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 1, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-501.01' bien_so, 'Giường nằm Tour 01' ten_xe
    UNION ALL SELECT '51B-501.02', 'Giường nằm Tour 02'
    UNION ALL SELECT '51B-501.03', 'Giường nằm Tour 03'
    UNION ALL SELECT '51B-501.04', 'Giường nằm Tour 04'
    UNION ALL SELECT '51B-501.05', 'Giường nằm Tour 05'
    UNION ALL SELECT '51B-501.06', 'Giường nằm Tour 06'
    UNION ALL SELECT '51B-501.07', 'Giường nằm Tour 07'
    UNION ALL SELECT '51B-501.08', 'Giường nằm Tour 08'
    UNION ALL SELECT '51B-501.09', 'Giường nằm Tour 09'
    UNION ALL SELECT '51B-501.10', 'Giường nằm Tour 10'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);

INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 2, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-502.01' bien_so, 'Ghế ngồi Tour 01' ten_xe
    UNION ALL SELECT '51B-502.02', 'Ghế ngồi Tour 02'
    UNION ALL SELECT '51B-502.03', 'Ghế ngồi Tour 03'
    UNION ALL SELECT '51B-502.04', 'Ghế ngồi Tour 04'
    UNION ALL SELECT '51B-502.05', 'Ghế ngồi Tour 05'
    UNION ALL SELECT '51B-502.06', 'Ghế ngồi Tour 06'
    UNION ALL SELECT '51B-502.07', 'Ghế ngồi Tour 07'
    UNION ALL SELECT '51B-502.08', 'Ghế ngồi Tour 08'
    UNION ALL SELECT '51B-502.09', 'Ghế ngồi Tour 09'
    UNION ALL SELECT '51B-502.10', 'Ghế ngồi Tour 10'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);

INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 3, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-503.01' bien_so, 'Limousine Tour 01' ten_xe
    UNION ALL SELECT '51B-503.02', 'Limousine Tour 02'
    UNION ALL SELECT '51B-503.03', 'Limousine Tour 03'
    UNION ALL SELECT '51B-503.04', 'Limousine Tour 04'
    UNION ALL SELECT '51B-503.05', 'Limousine Tour 05'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);

INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 4, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-504.01' bien_so, 'Giường phòng Tour 01' ten_xe
    UNION ALL SELECT '51B-504.02', 'Giường phòng Tour 02'
    UNION ALL SELECT '51B-504.03', 'Giường phòng Tour 03'
    UNION ALL SELECT '51B-504.04', 'Giường phòng Tour 04'
    UNION ALL SELECT '51B-504.05', 'Giường phòng Tour 05'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);
UPDATE xe
SET nhom_phan_bo = 'tour'
WHERE bien_so LIKE '51B-501.%'
   OR bien_so LIKE '51B-502.%'
   OR bien_so LIKE '51B-503.%'
   OR bien_so LIKE '51B-504.%';


SET FOREIGN_KEY_CHECKS = 1;
