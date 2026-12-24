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

CREATE TEMPORARY TABLE `tmp_tour_seat_numbers` (
  `seat_no` tinyint unsigned NOT NULL PRIMARY KEY
) ENGINE=MEMORY;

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

DROP TEMPORARY TABLE `tmp_tour_seat_numbers`;
