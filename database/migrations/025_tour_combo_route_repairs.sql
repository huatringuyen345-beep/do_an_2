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
