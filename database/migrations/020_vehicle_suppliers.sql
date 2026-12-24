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
