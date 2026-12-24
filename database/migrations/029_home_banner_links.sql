-- Keep home-page banner targets relative to the customer pages directory.

UPDATE `dich_vu_banner`
SET `duong_dan` = CASE `ma_banner`
  WHEN 1 THEN 'DichVu.php'
  WHEN 2 THEN 'KhachSan.php'
  WHEN 3 THEN 'TourCombo.php'
  ELSE `duong_dan`
END
WHERE (`ma_banner` = 1 AND `duong_dan` = '/pages/DichVu.php')
   OR (`ma_banner` = 2 AND `duong_dan` = '/pages/KhachSan.php')
   OR (`ma_banner` = 3 AND `duong_dan` = '/pages/TourCombo.php');
