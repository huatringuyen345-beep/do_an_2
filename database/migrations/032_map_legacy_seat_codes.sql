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
