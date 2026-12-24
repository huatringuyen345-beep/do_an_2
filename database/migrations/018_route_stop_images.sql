SET @stop_image_column_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tram_dung_chan'
    AND COLUMN_NAME = 'hinh_anh'
);
SET @stop_image_migration = IF(
  @stop_image_column_exists = 0,
  'ALTER TABLE `tram_dung_chan` ADD COLUMN `hinh_anh` varchar(255) DEFAULT NULL AFTER `tien_ich`',
  'SELECT 1'
);
PREPARE stop_image_statement FROM @stop_image_migration;
EXECUTE stop_image_statement;
DEALLOCATE PREPARE stop_image_statement;
