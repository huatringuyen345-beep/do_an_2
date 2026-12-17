-- Migration 013: customer reviews with staff moderation

CREATE TABLE IF NOT EXISTS `danh_gia` (
  `ma_danh_gia` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `so_sao` tinyint(3) UNSIGNED NOT NULL,
  `noi_dung` varchar(2000) NOT NULL,
  `trang_thai` enum('cho_duyet','hien_thi','an') NOT NULL DEFAULT 'cho_duyet',
  `ngay_gui` timestamp NOT NULL DEFAULT current_timestamp(),
  `ma_nguoi_duyet` bigint(20) UNSIGNED DEFAULT NULL,
  `ngay_duyet` datetime DEFAULT NULL,
  PRIMARY KEY (`ma_danh_gia`),
  KEY `idx_danh_gia_trang_thai_ngay` (`trang_thai`, `ngay_gui`),
  KEY `idx_danh_gia_nguoi_dung` (`ma_nguoi_dung`),
  CONSTRAINT `fk_danh_gia_nguoi_dung_013`
    FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`)
    ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_danh_gia_nguoi_duyet_013`
    FOREIGN KEY (`ma_nguoi_duyet`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
