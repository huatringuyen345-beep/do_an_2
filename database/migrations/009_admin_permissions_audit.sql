CREATE TABLE IF NOT EXISTS `quyen_nguoi_dung` (
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ma_quyen` varchar(50) NOT NULL,
  `ma_nguoi_cap` int(10) UNSIGNED DEFAULT NULL,
  `ngay_cap` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_nguoi_dung`, `ma_quyen`),
  KEY `idx_quyen_ma_quyen` (`ma_quyen`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `ho_so_tai_xe` (
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `so_giay_phep` varchar(30) DEFAULT NULL,
  `hang_giay_phep` varchar(10) DEFAULT NULL,
  `han_giay_phep` date DEFAULT NULL,
  `ghi_chu` varchar(255) DEFAULT NULL,
  `ngay_cap_nhat` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`ma_nguoi_dung`),
  UNIQUE KEY `uk_ho_so_tai_xe_so_giay_phep` (`so_giay_phep`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `nhat_ky_hoat_dong` (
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
