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
