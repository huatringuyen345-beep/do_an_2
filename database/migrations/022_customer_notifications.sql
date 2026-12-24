SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `thong_bao_khach_hang` (
  `ma_thong_bao` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `loai_thong_bao` enum('thanh_toan','that_bai','khuyen_mai','tin_tuc','thong_bao') NOT NULL DEFAULT 'thong_bao',
  `tieu_de` varchar(180) NOT NULL,
  `noi_dung` varchar(500) NOT NULL,
  `lien_ket` varchar(255) DEFAULT NULL,
  `da_doc` tinyint(1) UNSIGNED NOT NULL DEFAULT 0,
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_thong_bao`),
  KEY `idx_tb_customer_user_read_time` (`ma_nguoi_dung`,`da_doc`,`ngay_tao`),
  CONSTRAINT `fk_tb_customer_user_022`
    FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `thong_bao_khach_hang`
  (`ma_nguoi_dung`, `loai_thong_bao`, `tieu_de`, `noi_dung`, `lien_ket`, `da_doc`)
SELECT NULL, 'khuyen_mai', 'Ưu đãi & khuyến mãi mới',
       'Tìm chương trình ưu đãi và lịch khuyến mãi đang áp dụng cho hành khách.',
       'TinTuc.php?loai=khuyen-mai', 0
WHERE NOT EXISTS (
  SELECT 1 FROM `thong_bao_khach_hang`
  WHERE `loai_thong_bao` = 'khuyen_mai'
);
