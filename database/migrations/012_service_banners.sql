-- Migration 012: configurable banners on the customer services page

CREATE TABLE IF NOT EXISTS `dich_vu_banner` (
  `ma_banner` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tieu_de` varchar(150) NOT NULL,
  `ten_anh` varchar(255) NOT NULL,
  `alt_text` varchar(255) NOT NULL,
  `duong_dan` varchar(500) NOT NULL,
  `thu_tu` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `trang_thai` enum('hien_thi','an') NOT NULL DEFAULT 'hien_thi',
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ma_banner`),
  KEY `idx_dich_vu_banner_visible` (`trang_thai`, `thu_tu`, `ma_banner`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `dich_vu_banner`
  (`ma_banner`, `tieu_de`, `ten_anh`, `alt_text`, `duong_dan`, `thu_tu`, `trang_thai`)
VALUES
  (1, 'Đặt vé trực tuyến', 'xe-viet-app.png', 'Ưu đãi và tiện ích khi đặt vé qua ứng dụng', 'DatVe.php', 1, 'hien_thi'),
  (2, 'Gửi hàng cùng Tài Nguyên Express', 'xe-viet-logistics.png', 'Dịch vụ bưu cục và vận chuyển hàng hóa', '#hang-hoa', 2, 'hien_thi')
ON DUPLICATE KEY UPDATE `ma_banner` = VALUES(`ma_banner`);
