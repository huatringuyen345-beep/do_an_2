-- Migration 001: roles and user accounts
-- Chay mot lan tren database moi truoc migrations 002-014.
-- Khong chay lai tren database dang co du lieu vi cac lenh tao bang
-- khong su dung IF NOT EXISTS va co the xung dot voi du lieu da ton tai.
-- Sau khi migration, chay seed hoac tao tai khoan rieng bang password_hash().

CREATE TABLE `vai_tro` (
  `ma_vai_tro` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ten_vai_tro` varchar(50) NOT NULL,
  `mo_ta` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ma_vai_tro`),
  UNIQUE KEY `uk_vai_tro_ten` (`ten_vai_tro`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_vai_tro` int(10) UNSIGNED NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `so_dien_thoai` varchar(20) DEFAULT NULL,
  `mat_khau` varchar(255) NOT NULL,
  `dia_chi` varchar(255) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_khoa') NOT NULL DEFAULT 'hoat_dong',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_nguoi_dung`),
  UNIQUE KEY `uk_nguoi_dung_email` (`email`),
  KEY `idx_nguoi_dung_vai_tro` (`ma_vai_tro`),
  CONSTRAINT `fk_nguoi_dung_vai_tro_001`
    FOREIGN KEY (`ma_vai_tro`) REFERENCES `vai_tro` (`ma_vai_tro`)
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `vai_tro` (`ma_vai_tro`, `ten_vai_tro`, `mo_ta`) VALUES
(1, 'quan_tri', 'Quản trị toàn bộ website'),
(2, 'nhan_vien', 'Xử lý đặt vé, đơn gửi hàng và liên hệ'),
(3, 'khach_hang', 'Đặt vé và sử dụng dịch vụ'),
(4, 'tai_xe', 'Tài xế lái xe'),
(5, 'dieu_hanh', 'Quản lý tuyến đường, đội xe và lịch chạy'),
(6, 'phong_ve', 'Xử lý đặt vé, thanh toán và chăm sóc khách hàng'),
(7, 'logistics', 'Xử lý đơn dịch vụ và vận đơn hàng hóa'),
(8, 'marketing', 'Quản lý tin tức, tuyển dụng, khuyến mãi và hỏi đáp');

-- Create user accounts through the application so passwords are hashed with password_hash().
