SET @news_word_column_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE()
    AND TABLE_NAME = 'tin_tuc'
    AND COLUMN_NAME = 'tep_word'
);
SET @news_word_migration = IF(
  @news_word_column_exists = 0,
  'ALTER TABLE `tin_tuc` ADD COLUMN `tep_word` varchar(255) DEFAULT NULL AFTER `hinh_anh`',
  'SELECT 1'
);
PREPARE news_word_statement FROM @news_word_migration;
EXECUTE news_word_statement;
DEALLOCATE PREPARE news_word_statement;
