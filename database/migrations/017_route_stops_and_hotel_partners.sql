CREATE TABLE IF NOT EXISTS `tram_dung_chan` (
  `ma_tram` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ten_tram` varchar(150) NOT NULL,
  `dia_chi` varchar(255) NOT NULL,
  `tinh_thanh` varchar(100) NOT NULL,
  `tien_ich` varchar(500) DEFAULT NULL,
  `gio_mo_cua` varchar(100) DEFAULT NULL,
  `hotline` varchar(20) DEFAULT NULL,
  `loai_don_vi` enum('noi_bo','doi_tac') NOT NULL DEFAULT 'doi_tac',
  `vi_do` decimal(10,7) DEFAULT NULL,
  `kinh_do` decimal(10,7) DEFAULT NULL,
  `trang_thai` enum('hoat_dong','tam_ngung') NOT NULL DEFAULT 'hoat_dong',
  PRIMARY KEY (`ma_tram`),
  KEY `idx_tram_dung_chan_tinh_trang` (`tinh_thanh`,`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tuyen_tram_dung` (
  `ma_tuyen` int(10) UNSIGNED NOT NULL,
  `ma_tram` int(10) UNSIGNED NOT NULL,
  `thu_tu` smallint(5) UNSIGNED NOT NULL,
  `thoi_gian_dung_phut` smallint(5) UNSIGNED NOT NULL DEFAULT 20,
  `ghi_chu` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`ma_tuyen`,`ma_tram`),
  UNIQUE KEY `uk_tuyen_tram_thu_tu` (`ma_tuyen`,`thu_tu`),
  KEY `idx_tuyen_tram_tram` (`ma_tram`),
  CONSTRAINT `fk_tuyen_tram_tuyen_017`
    FOREIGN KEY (`ma_tuyen`) REFERENCES `tuyen_duong` (`ma_tuyen`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tuyen_tram_tram_017`
    FOREIGN KEY (`ma_tram`) REFERENCES `tram_dung_chan` (`ma_tram`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `khach_san_lien_ket` (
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

SET @hotel_link_column_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'dat_dich_vu'
    AND COLUMN_NAME = 'ma_khach_san_lien_ket'
);
SET @hotel_link_migration = IF(
  @hotel_link_column_exists = 0,
  'ALTER TABLE `dat_dich_vu`
     ADD COLUMN `ma_khach_san_lien_ket` int(10) UNSIGNED DEFAULT NULL AFTER `ma_dich_vu`,
     ADD KEY `idx_dat_dv_khach_san` (`ma_khach_san_lien_ket`),
     ADD CONSTRAINT `fk_dat_dv_khach_san_017`
       FOREIGN KEY (`ma_khach_san_lien_ket`) REFERENCES `khach_san_lien_ket` (`ma_khach_san_lien_ket`)
       ON DELETE SET NULL ON UPDATE CASCADE',
  'SELECT 1'
);
PREPARE hotel_link_statement FROM @hotel_link_migration;
EXECUTE hotel_link_statement;
DEALLOCATE PREPARE hotel_link_statement;

UPDATE `dich_vu`
SET `trang_thai` = 'tam_ngung'
WHERE `loai_dich_vu` = 'tram_dung'
  AND `trang_thai` = 'hoat_dong';
