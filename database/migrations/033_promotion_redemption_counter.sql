-- Migration 033: atomic global usage limits for customer discount codes.
ALTER TABLE `khuyen_mai`
  ADD COLUMN `so_luot_da_dung` int(10) UNSIGNED NOT NULL DEFAULT 0
  AFTER `so_luong`;

UPDATE `khuyen_mai` p
SET `so_luot_da_dung` = (
  SELECT COUNT(*)
  FROM `dat_ve` d
  WHERE d.`ma_khuyen_mai_id` = p.`ma_khuyen_mai_id`
);
