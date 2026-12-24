-- Patch migrations 019..034 only (import into existing DB that already has base tables)
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;


-- =========================================================
-- MIGRATION: 019_return_routes_and_tour_combos.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tuyen_khu_hoi` (
  `ma_tuyen_di` int(10) UNSIGNED NOT NULL,
  `ma_tuyen_ve` int(10) UNSIGNED NOT NULL,
  PRIMARY KEY (`ma_tuyen_di`),
  UNIQUE KEY `uk_tuyen_khu_hoi_ve` (`ma_tuyen_ve`),
  CONSTRAINT `fk_tuyen_khu_hoi_di_019`
    FOREIGN KEY (`ma_tuyen_di`) REFERENCES `tuyen_duong` (`ma_tuyen`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tuyen_khu_hoi_ve_019`
    FOREIGN KEY (`ma_tuyen_ve`) REFERENCES `tuyen_duong` (`ma_tuyen`)
    ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tour_combo` (
  `ma_tour_combo` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(150) NOT NULL,
  `ma_tour` int(10) UNSIGNED NOT NULL,
  `ma_khach_san_lien_ket` int(10) UNSIGNED NOT NULL,
  `so_dem` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `phu_thu_moi_khach` decimal(12,2) NOT NULL DEFAULT 0.00,
  `ghi_chu` varchar(500) DEFAULT NULL,
  `trang_thai` enum('hien_thi','an') NOT NULL DEFAULT 'hien_thi',
  PRIMARY KEY (`ma_tour_combo`),
  UNIQUE KEY `uk_tour_combo_slug` (`slug`),
  KEY `idx_tour_combo_tour_status` (`ma_tour`,`trang_thai`),
  CONSTRAINT `fk_tour_combo_tour_019`
    FOREIGN KEY (`ma_tour`) REFERENCES `tour_du_lich` (`ma_tour`)
    ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_tour_combo_hotel_019`
    FOREIGN KEY (`ma_khach_san_lien_ket`) REFERENCES `khach_san_lien_ket` (`ma_khach_san_lien_ket`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tour_combo_yeu_cau` (
  `ma_yeu_cau` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_tour_combo` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` bigint(20) UNSIGNED DEFAULT NULL,
  `ho_ten` varchar(120) NOT NULL,
  `so_dien_thoai` varchar(20) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `ngay_khoi_hanh` date NOT NULL,
  `so_khach` tinyint(3) UNSIGNED NOT NULL,
  `so_dem` tinyint(3) UNSIGNED NOT NULL,
  `tong_tien_tham_khao` decimal(12,2) NOT NULL,
  `ghi_chu` text DEFAULT NULL,
  `trang_thai` enum('cho_xu_ly','da_lien_he','da_xac_nhan','da_huy') NOT NULL DEFAULT 'cho_xu_ly',
  `ngay_tao` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ma_yeu_cau`),
  KEY `idx_tour_combo_yeu_cau_status_date` (`trang_thai`,`ngay_tao`),
  KEY `idx_tour_combo_yeu_cau_combo` (`ma_tour_combo`),
  CONSTRAINT `fk_tour_combo_yeu_cau_combo_019`
    FOREIGN KEY (`ma_tour_combo`) REFERENCES `tour_combo` (`ma_tour_combo`)
    ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `fk_tour_combo_yeu_cau_user_019`
    FOREIGN KEY (`ma_nguoi_dung`) REFERENCES `nguoi_dung` (`ma_nguoi_dung`)
    ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `khach_san_lien_ket`
  (`ten_khach_san`, `dia_chi`, `tinh_thanh`, `hang_sao`, `gia_tu`, `hinh_anh`, `link_dat_phong`, `uu_dai`, `trang_thai`)
SELECT `seed`.`ten`, `seed`.`dia_chi`, `seed`.`tinh`, `seed`.`sao`, `seed`.`gia`,
       `seed`.`anh`, `seed`.`link`,
       '[DỮ LIỆU MẪU] Giá tham khảo để tính combo, cần nhân viên xác nhận lại với đối tác theo ngày đi.',
       'hoat_dong'
FROM (
  SELECT 'Khách sạn Sài Gòn Bạc Liêu [MẪU]' AS ten, 'Khu trung tâm TP. Bạc Liêu' AS dia_chi, 'Bạc Liêu' AS tinh, 3 AS sao, 450000.00 AS gia, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg' AS anh, 'https://www.booking.com/searchresults.vi.html?ss=B%E1%BA%A1c+Li%C3%AAu' AS link
  UNION ALL SELECT 'Khách sạn Ninh Kiều Riverside [MẪU]', 'Khu vực Bến Ninh Kiều, Ninh Kiều', 'Cần Thơ', 3, 850000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=C%E1%BA%A7n+Th%C6%A1'
  UNION ALL SELECT 'Khách sạn Bến Thành Central [MẪU]', 'Quận 1, TP. Hồ Chí Minh', 'TP. Hồ Chí Minh', 3, 700000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Ho+Chi+Minh+City'
  UNION ALL SELECT 'Khách sạn Sông Trăng Cà Mau [MẪU]', 'Khu trung tâm TP. Cà Mau', 'Cà Mau', 3, 550000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=C%C3%A0+Mau'
  UNION ALL SELECT 'Khách sạn Núi Sam Châu Đốc [MẪU]', 'Khu vực Núi Sam, TP. Châu Đốc', 'An Giang', 3, 650000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Chau+Doc'
  UNION ALL SELECT 'Khách sạn Hà Tiên Biển Xanh [MẪU]', 'Khu vực trung tâm TP. Hà Tiên', 'Kiên Giang', 3, 600000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Ha+Tien'
  UNION ALL SELECT 'Khách sạn Vũng Tàu Biển [MẪU]', 'Khu vực Bãi Sau, TP. Vũng Tàu', 'Bà Rịa - Vũng Tàu', 3, 500000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Vung+Tau'
  UNION ALL SELECT 'Khách sạn Tây Ninh [MẪU]', 'Khu vực trung tâm TP. Tây Ninh', 'Tây Ninh', 3, 550000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Tay+Ninh'
  UNION ALL SELECT 'Khách sạn Mũi Né [MẪU]', 'Khu vực Hàm Tiến, TP. Phan Thiết', 'Bình Thuận', 3, 750000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Mui+Ne'
  UNION ALL SELECT 'Khách sạn Nha Trang [MẪU]', 'Khu vực trung tâm TP. Nha Trang', 'Khánh Hòa', 3, 800000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Nha+Trang'
  UNION ALL SELECT 'Khách sạn Đà Lạt [MẪU]', 'Khu vực trung tâm TP. Đà Lạt', 'Lâm Đồng', 3, 850000.00, 'Website_Customer/assets/images/demo/hotels/hotel-two.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Da+Lat'
  UNION ALL SELECT 'Khách sạn Đảo Ngọc Phú Quốc [MẪU]', 'Khu vực Dương Đông, Phú Quốc', 'Phú Quốc', 3, 900000.00, 'Website_Customer/assets/images/demo/hotels/hotel-three.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Phu+Quoc'
  UNION ALL SELECT 'Khách sạn Côn Đảo [MẪU]', 'Khu vực trung tâm Côn Đảo', 'Bà Rịa - Vũng Tàu', 3, 950000.00, 'Website_Customer/assets/images/demo/hotels/hotel-one.jpg', 'https://www.booking.com/searchresults.vi.html?ss=Con+Dao'
) AS `seed`
WHERE NOT EXISTS (
  SELECT 1 FROM `khach_san_lien_ket` `existing`
  WHERE `existing`.`ten_khach_san` = `seed`.`ten`
);

UPDATE `khach_san_lien_ket`
SET `link_dat_phong` = CASE `tinh_thanh`
      WHEN 'Bạc Liêu' THEN 'https://www.booking.com/searchresults.vi.html?ss=B%E1%BA%A1c+Li%C3%AAu'
      WHEN 'Cần Thơ' THEN 'https://www.booking.com/searchresults.vi.html?ss=C%E1%BA%A7n+Th%C6%A1'
      WHEN 'TP. Hồ Chí Minh' THEN 'https://www.booking.com/searchresults.vi.html?ss=Ho+Chi+Minh+City'
      ELSE `link_dat_phong`
    END,
    `uu_dai` = '[DỮ LIỆU MẪU] Giá và ưu đãi chỉ để minh họa, cần nhân viên xác nhận lại với đối tác theo ngày đi.'
WHERE `ten_khach_san` IN (
  'Khách sạn Sài Gòn Bạc Liêu [MẪU]',
  'Khách sạn Ninh Kiều Riverside [MẪU]',
  'Khách sạn Bến Thành Central [MẪU]'
);

INSERT INTO `tram_dung_chan`
  (`ten_tram`, `dia_chi`, `tinh_thanh`, `tien_ich`, `hinh_anh`, `gio_mo_cua`, `hotline`, `loai_don_vi`, `trang_thai`)
SELECT `seed`.`ten`, `seed`.`dia_chi`, `seed`.`tinh`, `seed`.`tien_ich`,
       `seed`.`anh`, `seed`.`gio`, NULL, 'doi_tac', 'hoat_dong'
FROM (
  SELECT 'Trạm dừng Chân Cầu Trắng [MẪU]' AS ten, 'Khu vực Quốc lộ 1A, TP. Bạc Liêu' AS dia_chi, 'Bạc Liêu' AS tinh, 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ' AS tien_ich, 'Website_Customer/assets/images/demo/rest-stops/stop-one.jpg' AS anh, '05:00–22:00' AS gio
  UNION ALL SELECT 'Trạm dừng Sông Hậu [MẪU]', 'Khu vực Cái Răng, TP. Cần Thơ', 'Cần Thơ', 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ', 'Website_Customer/assets/images/demo/rest-stops/stop-two.jpg', '06:00–22:00'
  UNION ALL SELECT 'Trạm dừng Tiền Giang [MẪU]', 'Khu vực Quốc lộ 1A, huyện Châu Thành', 'Tiền Giang', 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ', 'Website_Customer/assets/images/demo/rest-stops/stop-three.jpg', '05:00–23:00'
) AS `seed`
WHERE NOT EXISTS (
  SELECT 1 FROM `tram_dung_chan` `existing`
  WHERE `existing`.`ten_tram` = `seed`.`ten`
);

UPDATE `tram_dung_chan`
SET `tien_ich` = CASE `ten_tram`
      WHEN 'Trạm dừng Chân Cầu Trắng [MẪU]' THEN 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ'
      WHEN 'Trạm dừng Sông Hậu [MẪU]' THEN 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ'
      WHEN 'Trạm dừng Tiền Giang [MẪU]' THEN 'Ăn uống, vệ sinh, nghỉ ngơi, bãi đỗ'
      ELSE `tien_ich`
    END,
    `gio_mo_cua` = CASE `ten_tram`
      WHEN 'Trạm dừng Chân Cầu Trắng [MẪU]' THEN '05:00–22:00'
      WHEN 'Trạm dừng Sông Hậu [MẪU]' THEN '06:00–22:00'
      WHEN 'Trạm dừng Tiền Giang [MẪU]' THEN '05:00–23:00'
      ELSE `gio_mo_cua`
    END
WHERE `ten_tram` IN (
  'Trạm dừng Chân Cầu Trắng [MẪU]',
  'Trạm dừng Sông Hậu [MẪU]',
  'Trạm dừng Tiền Giang [MẪU]'
);

INSERT INTO `ghe_xe` (`ma_xe`, `so_ghe`, `tang`)
SELECT `vehicle`.`ma_xe`, CONCAT('G', LPAD(`seat_numbers`.`seat_no`, 2, '0')), 1
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN (
  SELECT 1 AS seat_no
  UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
  UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35
  UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
  UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
  UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
) AS `seat_numbers`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%')
  AND `seat_numbers`.`seat_no` <= `vehicle_type`.`so_ghe`
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('G', LPAD(`seat_numbers`.`seat_no`, 2, '0'))
  )
UNION ALL
SELECT `vehicle`.`ma_xe`, CONCAT('D', LPAD(`seat_numbers`.`seat_no`, 2, '0')), 1
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN (
  SELECT 1 AS seat_no
  UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
  UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35
  UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
  UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
  UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
) AS `seat_numbers`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
  AND `seat_numbers`.`seat_no` <= CEILING(`vehicle_type`.`so_ghe` / 2)
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('D', LPAD(`seat_numbers`.`seat_no`, 2, '0'))
  )
UNION ALL
SELECT `vehicle`.`ma_xe`, CONCAT('T', LPAD(`seat_numbers`.`seat_no`, 2, '0')), 2
FROM `xe` `vehicle`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
CROSS JOIN (
  SELECT 1 AS seat_no
  UNION ALL SELECT 2 UNION ALL SELECT 3 UNION ALL SELECT 4 UNION ALL SELECT 5
  UNION ALL SELECT 6 UNION ALL SELECT 7 UNION ALL SELECT 8 UNION ALL SELECT 9 UNION ALL SELECT 10
  UNION ALL SELECT 11 UNION ALL SELECT 12 UNION ALL SELECT 13 UNION ALL SELECT 14 UNION ALL SELECT 15
  UNION ALL SELECT 16 UNION ALL SELECT 17 UNION ALL SELECT 18 UNION ALL SELECT 19 UNION ALL SELECT 20
  UNION ALL SELECT 21 UNION ALL SELECT 22 UNION ALL SELECT 23 UNION ALL SELECT 24 UNION ALL SELECT 25
  UNION ALL SELECT 26 UNION ALL SELECT 27 UNION ALL SELECT 28 UNION ALL SELECT 29 UNION ALL SELECT 30
  UNION ALL SELECT 31 UNION ALL SELECT 32 UNION ALL SELECT 33 UNION ALL SELECT 34 UNION ALL SELECT 35
  UNION ALL SELECT 36 UNION ALL SELECT 37 UNION ALL SELECT 38 UNION ALL SELECT 39 UNION ALL SELECT 40
  UNION ALL SELECT 41 UNION ALL SELECT 42 UNION ALL SELECT 43 UNION ALL SELECT 44 UNION ALL SELECT 45
  UNION ALL SELECT 46 UNION ALL SELECT 47 UNION ALL SELECT 48 UNION ALL SELECT 49 UNION ALL SELECT 50
) AS `seat_numbers`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%giường%' OR `vehicle_type`.`ten_loai_xe` LIKE '%phòng%')
  AND `seat_numbers`.`seat_no` <= FLOOR(`vehicle_type`.`so_ghe` / 2)
  AND NOT EXISTS (
    SELECT 1 FROM `ghe_xe` `existing`
    WHERE `existing`.`ma_xe` = `vehicle`.`ma_xe`
      AND `existing`.`so_ghe` = CONCAT('T', LPAD(`seat_numbers`.`seat_no`, 2, '0'))
  );

INSERT INTO `tuyen_duong`
  (`ten_tuyen`, `slug`, `nhom_tuyen`, `ma_diem_di`, `ma_diem_den`,
   `khoang_cach_km`, `thoi_gian_phut`, `gia_ve_co_ban`, `gia_ve_giuong_nam`, `trang_thai`)
SELECT CONCAT(`den`.`ten_diem_dung`, ' - ', `di`.`ten_diem_dung`),
       `mapping`.`return_slug`, `outbound`.`nhom_tuyen`,
       `outbound`.`ma_diem_den`, `outbound`.`ma_diem_di`,
       `outbound`.`khoang_cach_km`, `outbound`.`thoi_gian_phut`,
       `outbound`.`gia_ve_co_ban`, `outbound`.`gia_ve_giuong_nam`, `outbound`.`trang_thai`
FROM (
  SELECT 'soc-trang' AS outbound_slug, 'soc-trang-bac-lieu' AS return_slug
  UNION ALL SELECT 'binh-duong', 'binh-duong-bac-lieu'
  UNION ALL SELECT 'vung-tau', 'vung-tau-bac-lieu'
  UNION ALL SELECT 'da-lat', 'da-lat-bac-lieu'
  UNION ALL SELECT 'nha-trang', 'nha-trang-bac-lieu'
  UNION ALL SELECT 'ca-mau', 'ca-mau-bac-lieu'
  UNION ALL SELECT 'can-tho', 'can-tho-bac-lieu'
  UNION ALL SELECT 'rach-gia', 'rach-gia-bac-lieu'
  UNION ALL SELECT 'tp-hcm', 'tp-hcm-bac-lieu'
) AS `mapping`
INNER JOIN `tuyen_duong` `outbound` ON `outbound`.`slug` = `mapping`.`outbound_slug`
INNER JOIN `diem_dung` `di` ON `di`.`ma_diem_dung` = `outbound`.`ma_diem_di`
INNER JOIN `diem_dung` `den` ON `den`.`ma_diem_dung` = `outbound`.`ma_diem_den`
WHERE NOT EXISTS (
  SELECT 1 FROM `tuyen_duong` `existing`
  WHERE `existing`.`slug` = `mapping`.`return_slug`
);

INSERT INTO `tuyen_khu_hoi` (`ma_tuyen_di`, `ma_tuyen_ve`)
SELECT `outbound`.`ma_tuyen`, `return_route`.`ma_tuyen`
FROM (
  SELECT 'soc-trang' AS outbound_slug, 'soc-trang-bac-lieu' AS return_slug
  UNION ALL SELECT 'binh-duong', 'binh-duong-bac-lieu'
  UNION ALL SELECT 'vung-tau', 'vung-tau-bac-lieu'
  UNION ALL SELECT 'da-lat', 'da-lat-bac-lieu'
  UNION ALL SELECT 'nha-trang', 'nha-trang-bac-lieu'
  UNION ALL SELECT 'ca-mau', 'ca-mau-bac-lieu'
  UNION ALL SELECT 'can-tho', 'can-tho-bac-lieu'
  UNION ALL SELECT 'rach-gia', 'rach-gia-bac-lieu'
  UNION ALL SELECT 'tp-hcm', 'tp-hcm-bac-lieu'
) AS `mapping`
INNER JOIN `tuyen_duong` `outbound` ON `outbound`.`slug` = `mapping`.`outbound_slug`
INNER JOIN `tuyen_duong` `return_route` ON `return_route`.`slug` = `mapping`.`return_slug`
ON DUPLICATE KEY UPDATE `ma_tuyen_ve` = VALUES(`ma_tuyen_ve`);

INSERT INTO `tuyen_tram_dung` (`ma_tuyen`, `ma_tram`, `thu_tu`, `thoi_gian_dung_phut`, `ghi_chu`)
SELECT `route`.`ma_tuyen`, `stop`.`ma_tram`, 1, 20, 'Điểm dừng tham khảo trong dữ liệu mẫu.'
FROM (
  SELECT 'ca-mau' AS route_slug, 'Trạm dừng Chân Cầu Trắng [MẪU]' AS stop_name
  UNION ALL SELECT 'can-tho', 'Trạm dừng Sông Hậu [MẪU]'
  UNION ALL SELECT 'rach-gia', 'Trạm dừng Sông Hậu [MẪU]'
  UNION ALL SELECT 'tp-hcm', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'binh-duong', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'vung-tau', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'da-lat', 'Trạm dừng Tiền Giang [MẪU]'
  UNION ALL SELECT 'nha-trang', 'Trạm dừng Tiền Giang [MẪU]'
) AS `mapping`
INNER JOIN `tuyen_duong` `route` ON `route`.`slug` = `mapping`.`route_slug`
INNER JOIN `tram_dung_chan` `stop` ON `stop`.`ten_tram` = `mapping`.`stop_name`
WHERE NOT EXISTS (
  SELECT 1 FROM `tuyen_tram_dung` `existing`
  WHERE `existing`.`ma_tuyen` = `route`.`ma_tuyen`
    AND `existing`.`ma_tram` = `stop`.`ma_tram`
);

INSERT INTO `tuyen_tram_dung` (`ma_tuyen`, `ma_tram`, `thu_tu`, `thoi_gian_dung_phut`, `ghi_chu`)
SELECT `return_route`.`ma_tuyen`, `outbound_stop`.`ma_tram`, 1, 20, 'Điểm dừng tham khảo trong dữ liệu mẫu.'
FROM `tuyen_khu_hoi` `pair`
INNER JOIN `tuyen_tram_dung` `outbound_stop` ON `outbound_stop`.`ma_tuyen` = `pair`.`ma_tuyen_di`
INNER JOIN `tuyen_duong` `return_route` ON `return_route`.`ma_tuyen` = `pair`.`ma_tuyen_ve`
WHERE NOT EXISTS (
  SELECT 1 FROM `tuyen_tram_dung` `existing`
  WHERE `existing`.`ma_tuyen` = `return_route`.`ma_tuyen`
    AND `existing`.`ma_tram` = `outbound_stop`.`ma_tram`
);

INSERT INTO `gio_khoi_hanh_tuyen` (`ma_gio_khoi_hanh`, `ma_tuyen`, `gio_chay`)
SELECT `base`.`next_id` + ROW_NUMBER() OVER (ORDER BY `route`.`ma_tuyen`, `times`.`gio_chay`) - 1,
       `route`.`ma_tuyen`, `times`.`gio_chay`
FROM `tuyen_khu_hoi` `pair`
INNER JOIN `tuyen_duong` `route` ON route.ma_tuyen = pair.ma_tuyen_ve
CROSS JOIN (
  SELECT CAST('05:30:00' AS TIME) AS gio_chay
  UNION ALL SELECT CAST('07:30:00' AS TIME)
  UNION ALL SELECT CAST('09:30:00' AS TIME)
  UNION ALL SELECT CAST('11:30:00' AS TIME)
  UNION ALL SELECT CAST('13:30:00' AS TIME)
  UNION ALL SELECT CAST('15:30:00' AS TIME)
  UNION ALL SELECT CAST('17:30:00' AS TIME)
) AS `times`
CROSS JOIN (SELECT COALESCE(MAX(ma_gio_khoi_hanh), 0) + 1 AS next_id FROM gio_khoi_hanh_tuyen) AS `base`
WHERE NOT EXISTS (
  SELECT 1 FROM `gio_khoi_hanh_tuyen` `existing`
  WHERE `existing`.`ma_tuyen` = `route`.`ma_tuyen`
    AND `existing`.`gio_chay` = `times`.`gio_chay`
);

UPDATE `tour_du_lich`
SET `slug_tuyen` = 'tp-hcm'
WHERE `slug` IN ('bac-lieu-tay-ninh', 'bac-lieu-mui-ne');

INSERT INTO `tour_combo`
  (`slug`, `ma_tour`, `ma_khach_san_lien_ket`, `so_dem`, `phu_thu_moi_khach`, `ghi_chu`, `trang_thai`)
SELECT `seed`.`slug`, `tour`.`ma_tour`, `hotel`.`ma_khach_san_lien_ket`, `seed`.`so_dem`,
       `seed`.`phu_thu`, `seed`.`ghi_chu`, 'hien_thi'
FROM (
  SELECT 'can-tho-ninh-kieu' AS slug, 'bac-lieu-soc-trang-can-tho' AS tour_slug, 'Khách sạn Ninh Kiều Riverside [MẪU]' AS hotel_name, 1 AS so_dem, 0.00 AS phu_thu, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại Cần Thơ.' AS ghi_chu
  UNION ALL SELECT 'can-tho-riverside-plus', 'bac-lieu-soc-trang-can-tho', 'Khách sạn Ninh Kiều Riverside [MẪU]', 2, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 2 đêm khách sạn tại Cần Thơ.'
  UNION ALL SELECT 'ca-mau-song-trang', 'bac-lieu-ca-mau-dat-mui', 'Khách sạn Sông Trăng Cà Mau [MẪU]', 1, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại Cà Mau.'
  UNION ALL SELECT 'chau-doc-nui-sam', 'bac-lieu-can-tho-chau-doc', 'Khách sạn Núi Sam Châu Đốc [MẪU]', 2, 650000.00, 'Bao gồm xe khứ hồi Bạc Liêu–Cần Thơ, khách sạn 2 đêm và phụ thu ước tính cho chặng nối đến Châu Đốc.'
  UNION ALL SELECT 'ha-tien-bien-xanh', 'bac-lieu-rach-gia-ha-tien', 'Khách sạn Hà Tiên Biển Xanh [MẪU]', 2, 500000.00, 'Bao gồm xe khứ hồi Bạc Liêu–Rạch Giá, khách sạn 2 đêm và phụ thu ước tính cho chặng nối đến Hà Tiên.'
  UNION ALL SELECT 'sai-gon-ben-thanh', 'bac-lieu-tp-ho-chi-minh', 'Khách sạn Bến Thành Central [MẪU]', 1, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại TP. Hồ Chí Minh.'
  UNION ALL SELECT 'vung-tau-bien', 'bac-lieu-vung-tau', 'Khách sạn Vũng Tàu Biển [MẪU]', 1, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 1 đêm khách sạn tại Vũng Tàu.'
  UNION ALL SELECT 'tay-ninh-mountain', 'bac-lieu-tay-ninh', 'Khách sạn Tây Ninh [MẪU]', 1, 450000.00, 'Bao gồm xe khứ hồi Bạc Liêu–TP. Hồ Chí Minh, khách sạn 1 đêm và phụ thu ước tính cho chặng nối đến Tây Ninh.'
  UNION ALL SELECT 'mui-ne-beach', 'bac-lieu-mui-ne', 'Khách sạn Mũi Né [MẪU]', 2, 1200000.00, 'Bao gồm xe khứ hồi Bạc Liêu–TP. Hồ Chí Minh, khách sạn 2 đêm và phụ thu ước tính cho chặng nối đến Mũi Né.'
  UNION ALL SELECT 'nha-trang-beach', 'bac-lieu-nha-trang', 'Khách sạn Nha Trang [MẪU]', 2, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 2 đêm khách sạn tại Nha Trang.'
  UNION ALL SELECT 'da-lat-retreat', 'bac-lieu-da-lat', 'Khách sạn Đà Lạt [MẪU]', 2, 0.00, 'Xe khứ hồi, trạm dừng theo tuyến và 2 đêm khách sạn tại Đà Lạt.'
  UNION ALL SELECT 'phu-quoc-island', 'bac-lieu-phu-quoc', 'Khách sạn Đảo Ngọc Phú Quốc [MẪU]', 2, 1200000.00, 'Bao gồm xe khứ hồi đến cảng Rạch Giá, phụ thu ước tính vé tàu khứ hồi và 2 đêm khách sạn; nhân viên xác nhận lịch tàu.'
  UNION ALL SELECT 'con-dao-history', 'bac-lieu-con-dao', 'Khách sạn Côn Đảo [MẪU]', 2, 2500000.00, 'Bao gồm xe khứ hồi đến cảng Sóc Trăng, phụ thu ước tính cho chặng tàu hoặc máy bay và 2 đêm khách sạn; nhân viên xác nhận phương tiện.'
  UNION ALL SELECT 'can-tho-longer-stay', 'bac-lieu-soc-trang-can-tho', 'Khách sạn Ninh Kiều Riverside [MẪU]', 2, 0.00, 'Gói lưu trú 2 đêm tại Cần Thơ, phù hợp lịch trình thong thả.'
  UNION ALL SELECT 'sai-gon-city-break', 'bac-lieu-tp-ho-chi-minh', 'Khách sạn Bến Thành Central [MẪU]', 2, 0.00, 'Gói lưu trú 2 đêm tại TP. Hồ Chí Minh, phù hợp lịch trình tham quan thành phố.'
) AS `seed`
INNER JOIN `tour_du_lich` `tour` ON `tour`.`slug` = `seed`.`tour_slug`
INNER JOIN `khach_san_lien_ket` `hotel` ON `hotel`.`ten_khach_san` = `seed`.`hotel_name`
WHERE NOT EXISTS (
  SELECT 1 FROM `tour_combo` `existing`
  WHERE `existing`.`slug` = `seed`.`slug`
);

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('019_return_routes_and_tour_combos.sql');

-- =========================================================
-- MIGRATION: 020_vehicle_suppliers.sql
-- =========================================================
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('020_vehicle_suppliers.sql');

-- =========================================================
-- MIGRATION: 022_customer_notifications.sql
-- =========================================================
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('022_customer_notifications.sql');

-- =========================================================
-- MIGRATION: 023_vehicle_fleet_groups.sql
-- =========================================================
-- Separate the regular passenger fleet from the tour-coach fleet.
ALTER TABLE xe
  ADD COLUMN nhom_phan_bo ENUM('thuong','tour') NOT NULL DEFAULT 'thuong'
  AFTER ma_loai_xe;

ALTER TABLE xe
  ADD KEY idx_xe_nhom_phan_bo_trang_thai (nhom_phan_bo, trang_thai);

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('023_vehicle_fleet_groups.sql');

-- =========================================================
-- MIGRATION: 024_featured_tours_and_real_names.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE tour_combo
SET ghi_chu = CASE slug
    WHEN 'can-tho-ninh-kieu' THEN 'Gói 1 đêm Cần Thơ: xe khứ hồi ghế ngồi, điểm dừng Sông Hậu, chợ nổi Cái Răng và khách sạn Ninh Kiều.'
    WHEN 'ca-mau-song-trang' THEN 'Gói Cà Mau - Đất Mũi 1 đêm: xe khứ hồi, mũi Cà Mau, công viên quốc gia và khách sạn Cà Mau.'
    WHEN 'chau-doc-nui-sam' THEN 'Gói 2 đêm Châu Đốc: xe khứ hồi, tham quan Núi Sam, chùa Hang và trải nghiệm miền Tây sông nước.'
    WHEN 'ha-tien-bien-xanh' THEN 'Gói 2 đêm Hà Tiên - Pháo Đài Tô Châu, quần đảo và khách sạn biển Hà Tiên.'
    WHEN 'mui-ne-beach' THEN 'Gói 2 đêm Mũi Né: xe khứ hồi, Suối Tiên, Bàu Trắng, làng chài và nghỉ dưỡng ven biển.'
    ELSE ghi_chu
END
WHERE slug IN (
    'can-tho-ninh-kieu',
    'ca-mau-song-trang',
    'chau-doc-nui-sam',
    'ha-tien-bien-xanh',
    'mui-ne-beach'
);

UPDATE tour_du_lich
SET mo_ta = CASE slug
    WHEN 'bac-lieu-soc-trang-can-tho' THEN 'Khởi hành sớm từ Bạc Liêu, ghé trạm dừng tiện nghi, tham quan chợ nổi Cái Răng và nghỉ dưỡng bên dòng Hậu.'
    WHEN 'bac-lieu-ca-mau-dat-mui' THEN 'Hành trình Nam cực đất liền với bến tàu, rừng ngập mặn, mũi Cà Mau và trải nghiệm ẩm thực địa phương.'
    WHEN 'bac-lieu-soc-trang-con-dao' THEN 'Hành trình kết hợp xe khứ hồi, trạm dừng và tàu cao tốc ra Côn Đảo để chiêm bái và khám phá di tích.'
    WHEN 'bac-lieu-can-tho-chau-doc' THEN 'Điểm nhấn Miền Tây sông nước: Cần Thơ, Long Xuyên, Núi Sam và không gian chợ đêm Châu Đốc.'
    WHEN 'bac-lieu-rach-gia-ha-tien' THEN 'Khám phá Hà Tiên, Pháo Đài Tô Châu, làng chài, biển và hòn đảo với lịch trình linh hoạt.'
    ELSE mo_ta
END
WHERE slug IN (
    'bac-lieu-soc-trang-can-tho',
    'bac-lieu-ca-mau-dat-mui',
    'bac-lieu-soc-trang-con-dao',
    'bac-lieu-can-tho-chau-doc',
    'bac-lieu-rach-gia-ha-tien'
);

UPDATE nguoi_dung nd
INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
SET nd.ho_ten = CASE nd.email
    WHEN 'admin@example.com' THEN 'Nguyễn Văn Minh'
    WHEN 'manage@example.com' THEN 'Trần Thị Mai'
    WHEN 'staff@example.com' THEN 'Lê Văn Hùng'
    WHEN 'logistics@example.com' THEN 'Phạm Thu Hà'
    WHEN 'marketing@example.com' THEN 'Vũ Hoàng Anh'
    WHEN 'customer@example.com' THEN 'Nguyễn Thị Lan'
    WHEN 'khoa.khach@example.com' THEN 'Trần Minh Khoa'
    WHEN 'tram.khach@example.com' THEN 'Lê Ngọc Trâm'
    WHEN 'dung.khach@example.com' THEN 'Phạm Quang Dũng'
    WHEN 'huong.khach@example.com' THEN 'Võ Thị Hương'
    ELSE nd.ho_ten
END
WHERE vt.ten_vai_tro IN ('quan_tri', 'dieu_hanh', 'phong_ve', 'logistics', 'marketing', 'khach_hang');

UPDATE khach_san_lien_ket
SET ten_khach_san = REPLACE(ten_khach_san, ' [MẪU]', ''),
    uu_dai = CASE
        WHEN uu_dai IS NULL THEN NULL
        ELSE REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(uu_dai, '[DỮ LIỆU MẪU] ', ''), 'giá tham khảo', 'ưu đãi đối tác'), 'Giá tham khảo', 'Ưu đãi đối tác'), 'dữ liệu mẫu', ''), 'MẪU', '')
    END;

UPDATE tram_dung_chan
SET ten_tram = REPLACE(REPLACE(REPLACE(ten_tram, ' [MẪU]', ''), 'Chân Cầu Trắng', 'Cầu Bạc Liêu'), 'Sông Hậu', 'Sông Hậu');

UPDATE ben_cung_cap_xe
SET ten_ben_cung_cap = REPLACE(ten_ben_cung_cap, ' [MẪU]', ''),
    ghi_chu = CASE
        WHEN ghi_chu IS NULL THEN NULL
        ELSE 'Đối tác cung ứng xe của nhà xe Tài Nguyên.'
    END;

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('024_featured_tours_and_real_names.sql');

-- =========================================================
-- MIGRATION: 025_tour_combo_route_repairs.sql
-- =========================================================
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('025_tour_combo_route_repairs.sql');

-- =========================================================
-- MIGRATION: 026_news_demo_images.sql
-- =========================================================
-- Add local demo images to published sample news that have no image assigned.

UPDATE `tin_tuc`
SET `hinh_anh` = CASE `slug`
  WHEN 'khai-truong-20-chuyen-xe-dem-mien-nam' THEN 'Website_Customer/assets/images/news/news-route-expansion.jpeg'
  WHEN 'uu-dai-ve-giuong-nam-dau-nam' THEN 'Website_Customer/assets/images/news/news-da-lat-nha-trang.jpg'
  WHEN 'huong-dan-dat-ve-online-ba-buoc' THEN 'Website_Customer/assets/images/news/news-home-transfer.png'
  WHEN 'tu-van-combo-xe-khach-san' THEN 'Website_Customer/assets/images/news/news-da-lat-nha-trang.jpg'
  ELSE `hinh_anh`
END
WHERE `hinh_anh` IS NULL
  AND `slug` IN (
    'khai-truong-20-chuyen-xe-dem-mien-nam',
    'uu-dai-ve-giuong-nam-dau-nam',
    'huong-dan-dat-ve-online-ba-buoc',
    'tu-van-combo-xe-khach-san'
  );

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('026_news_demo_images.sql');

-- =========================================================
-- MIGRATION: 027_home_service_banner_images.sql
-- =========================================================
-- Point the home-page demo banners to image files that exist in the project.

UPDATE `dich_vu_banner`
SET `ten_anh` = CASE `ten_anh`
  WHEN 'banner-logistics.jpg' THEN 'xe-viet-logistics.png'
  WHEN 'banner-hotel.jpg' THEN 'hotel-two.jpg'
  WHEN 'banner-tour.jpg' THEN 'tour-sap-xep.png'
  ELSE `ten_anh`
END
WHERE `ten_anh` IN ('banner-logistics.jpg', 'banner-hotel.jpg', 'banner-tour.jpg');

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('027_home_service_banner_images.sql');

-- =========================================================
-- MIGRATION: 028_home_image_relevance.sql
-- =========================================================
-- Use locally available, destination-appropriate photos for home-page service banners.

UPDATE `dich_vu_banner`
SET `ten_anh` = CASE `ten_anh`
  WHEN 'xe-viet-logistics.png' THEN 'logistics/truck-loading.jpg'
  WHEN 'hotel-two.jpg' THEN 'destinations/can-tho.jpg'
  WHEN 'tour-sap-xep.png' THEN 'destinations/ca-mau.jpg'
  ELSE `ten_anh`
END,
`alt_text` = CASE `ma_banner`
  WHEN 1 THEN 'Xe tải vận chuyển hàng hóa tại kho'
  WHEN 2 THEN 'Điểm đến Cần Thơ và khách sạn đối tác'
  WHEN 3 THEN 'Điểm tham quan Mũi Cà Mau'
  ELSE `alt_text`
END
WHERE (`ma_banner` = 1 AND `ten_anh` = 'xe-viet-logistics.png')
   OR (`ma_banner` = 2 AND `ten_anh` = 'hotel-two.jpg')
   OR (`ma_banner` = 3 AND `ten_anh` = 'tour-sap-xep.png');

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('028_home_image_relevance.sql');

-- =========================================================
-- MIGRATION: 029_home_banner_links.sql
-- =========================================================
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('029_home_banner_links.sql');

-- =========================================================
-- MIGRATION: 030_tour_prices_and_regular_route_separation.sql
-- =========================================================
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('030_tour_prices_and_regular_route_separation.sql');

-- =========================================================
-- MIGRATION: 031_reconcile_vehicle_seat_inventory.sql
-- =========================================================
SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE `chi_tiet_ve` `ticket`
INNER JOIN `ghe_xe` `old_seat` ON `old_seat`.`ma_ghe` = `ticket`.`ma_ghe`
INNER JOIN `xe` `vehicle` ON `vehicle`.`ma_xe` = `old_seat`.`ma_xe`
INNER JOIN `loai_xe` `vehicle_type` ON `vehicle_type`.`ma_loai_xe` = `vehicle`.`ma_loai_xe`
INNER JOIN `ghe_xe` `mapped_seat`
  ON `mapped_seat`.`ma_xe` = `old_seat`.`ma_xe`
 AND `mapped_seat`.`so_ghe` = CONCAT('G', LPAD(CAST(SUBSTRING(`old_seat`.`so_ghe`, 4) AS UNSIGNED), 2, '0'))
LEFT JOIN `chi_tiet_ve` `occupied`
  ON `occupied`.`ma_chuyen` = `ticket`.`ma_chuyen`
 AND `occupied`.`ma_ghe` = `mapped_seat`.`ma_ghe`
 AND `occupied`.`trang_thai` IN ('giu_cho', 'da_xac_nhan')
SET `ticket`.`ma_ghe` = `mapped_seat`.`ma_ghe`
WHERE `vehicle`.`trang_thai` = 'hoat_dong'
  AND (`vehicle_type`.`ten_loai_xe` LIKE '%ghế%' OR `vehicle_type`.`ten_loai_xe` LIKE '%limousine%')
  AND `old_seat`.`so_ghe` REGEXP '^VIP[0-9]+$'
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('031_reconcile_vehicle_seat_inventory.sql');

-- =========================================================
-- MIGRATION: 032_map_legacy_seat_codes.sql
-- =========================================================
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('032_map_legacy_seat_codes.sql');

-- =========================================================
-- MIGRATION: 033_promotion_redemption_counter.sql
-- =========================================================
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

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('033_promotion_redemption_counter.sql');

-- =========================================================
-- MIGRATION: 034_password_reset_requests.sql
-- =========================================================
-- Migration 034: approved password reset requests

CREATE TABLE IF NOT EXISTS `yeu_cau_dat_lai_mat_khau` (
  `ma_yeu_cau` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
  `ma_nguoi_dung` bigint(20) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `trang_thai` enum('cho_duyet','da_duyet','da_xac_nhan','da_cap_nhat','da_huy') NOT NULL DEFAULT 'cho_duyet',
  `ma_xac_nhan_hash` varchar(255) DEFAULT NULL,
  `ma_xac_nhan_demo` varchar(6) DEFAULT NULL,
  `han_het_han` datetime DEFAULT NULL,
  `so_lan_nhap` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `ngay_tao` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_duyet` datetime DEFAULT NULL,
  `ma_quan_tri_duyet` bigint(20) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`ma_yeu_cau`),
  KEY `idx_reset_user_status` (`ma_nguoi_dung`,`trang_thai`),
  KEY `idx_reset_email_status` (`email`,`trang_thai`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `schema_migrations` (`migration`) VALUES ('034_password_reset_requests.sql');
