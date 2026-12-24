-- Migration 010: public tourism tour content

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `tour_du_lich` (
  `ma_tour` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `slug` varchar(150) NOT NULL,
  `ten_tour` varchar(255) NOT NULL,
  `nhom_tour` varchar(150) NOT NULL,
  `uu_tien_nhom` varchar(100) DEFAULT NULL,
  `slug_tuyen` varchar(150) DEFAULT NULL,
  `hinh_anh` varchar(255) NOT NULL,
  `diem_tham_quan` varchar(255) NOT NULL,
  `loai_xe` varchar(255) DEFAULT NULL,
  `thoi_luong` varchar(100) DEFAULT NULL,
  `ghi_chu` varchar(255) DEFAULT NULL,
  `mo_ta` text NOT NULL,
  `thu_tu` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `trang_thai` enum('hien_thi','an') NOT NULL DEFAULT 'hien_thi',
  PRIMARY KEY (`ma_tour`),
  UNIQUE KEY `uk_tour_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `tour_du_lich`
  (`slug`, `ten_tour`, `nhom_tour`, `uu_tien_nhom`, `slug_tuyen`, `hinh_anh`, `diem_tham_quan`, `loai_xe`, `thoi_luong`, `ghi_chu`, `mo_ta`, `thu_tu`, `trang_thai`)
VALUES
('bac-lieu-soc-trang-can-tho', 'Bạc Liêu – Sóc Trăng – Cần Thơ', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'can-tho', '../assets/images/destinations/can-tho.jpg', 'Bến Ninh Kiều, chợ nổi Cái Răng.', '16, 29, 45 chỗ.', 'Tuyến 1–2 ngày.', NULL, 'Khởi hành từ Bạc Liêu, ghé Sóc Trăng rồi trải nghiệm Cần Thơ với chợ nổi Cái Răng, Bến Ninh Kiều và ẩm thực miền sông nước.', 1, 'hien_thi'),
('bac-lieu-ca-mau-dat-mui', 'Bạc Liêu – Cà Mau – Đất Mũi', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'ca-mau', '../assets/images/destinations/ca-mau.jpg', 'Mũi Cà Mau, rừng U Minh, Hòn Đá Bạc.', '16, 29, 45 chỗ.', 'Tour 2 ngày 1 đêm.', NULL, 'Hành trình khám phá cực Nam Việt Nam: Mũi Cà Mau, rừng U Minh Hạ, khu di tích Hòn Đá Bạc và không gian sinh thái vùng Đất Mũi.', 2, 'hien_thi'),
('bac-lieu-can-tho-chau-doc', 'Bạc Liêu – Cần Thơ – Long Xuyên – Châu Đốc', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'can-tho', '../assets/images/destinations/soc-trang.jpg', 'Núi Sam, miếu Bà Chúa Xứ, rừng tràm Trà Sư.', '29, 45 chỗ.', 'Tour 3 ngày 2 đêm.', NULL, 'Từ Bạc Liêu nối tiếp Cần Thơ, Long Xuyên và Châu Đốc. Hành trình gồm Núi Sam, miếu Bà Chúa Xứ và rừng tràm Trà Sư.', 3, 'hien_thi'),
('bac-lieu-rach-gia-ha-tien', 'Bạc Liêu – Rạch Giá – Hà Tiên', 'Tuyến miền Tây Nam Bộ', 'Ưu tiên khai thác', 'rach-gia', '../assets/images/destinations/rach-gia.jpg', 'Biển Mũi Nai, Thạch Động, các điểm ven biển.', '16, 29, 45 chỗ.', 'Tour 2–3 ngày.', NULL, 'Phượt ven biển Hà Tiên và Rạch Giá với Mũi Nai, Thạch Động, thị trấn biển và các điểm check-in đặc trưng.', 4, 'hien_thi'),
('bac-lieu-tp-ho-chi-minh', 'Bạc Liêu – TP. Hồ Chí Minh', 'Tuyến Đông Nam Bộ', NULL, 'tp-hcm', '../assets/images/destinations/tphcm.jpg', 'Dinh Độc Lập, Nhà thờ Đức Bà, phố đi bộ Nguyễn Huệ.', 'Limousine, giường nằm, 29–45 chỗ.', NULL, NULL, 'Chuyến liên kết từ Bạc Liêu đến TP. Hồ Chí Minh, kết hợp tham quan Dinh Độc Lập, Nhà thờ Đức Bà và tuyến phố trung tâm.', 5, 'hien_thi'),
('bac-lieu-vung-tau', 'Bạc Liêu – TP. Hồ Chí Minh – Vũng Tàu', 'Tuyến Đông Nam Bộ', NULL, 'vung-tau', '../assets/images/destinations/vung-tau.jpg', 'Bãi Sau, tượng Chúa Kitô, Hải đăng Vũng Tàu.', '16, 29, 45 chỗ.', 'Tour 2 ngày 1 đêm.', NULL, 'Khởi hành từ Bạc Liêu qua TP. Hồ Chí Minh và nghỉ dưỡng tại Vũng Tàu với Bãi Sau, tượng Chúa Kitô và Hải đăng.', 6, 'hien_thi'),
('bac-lieu-tay-ninh', 'Bạc Liêu – TP. Hồ Chí Minh – Tây Ninh', 'Tuyến Đông Nam Bộ', NULL, 'binh-duong', '../assets/images/destinations/binh-duong.jpg', 'Núi Bà Đen, Tòa Thánh Tây Ninh.', '16, 29, 45 chỗ.', 'Tour 2–3 ngày.', NULL, 'Hành trình nối Bạc Liêu với miền Đông qua TP. Hồ Chí Minh để tham quan Núi Bà Đen và Tòa Thánh Tây Ninh.', 7, 'hien_thi'),
('bac-lieu-mui-ne', 'Bạc Liêu – TP. Hồ Chí Minh – Phan Thiết – Mũi Né', 'Tuyến du lịch biển và nghỉ dưỡng', NULL, 'vung-tau', '../assets/images/destinations/vung-tau.jpg', 'Đồi cát bay, Bàu Trắng, biển Mũi Né.', NULL, 'Tour 3 ngày 2 đêm.', NULL, 'Liên kết xe khứ hồi từ Bạc Liêu đến Phan Thiết – Mũi Né để khám phá đồi cát bay, Bàu Trắng và không gian biển.', 8, 'hien_thi'),
('bac-lieu-nha-trang', 'Bạc Liêu – TP. Hồ Chí Minh – Nha Trang', 'Tuyến du lịch biển và nghỉ dưỡng', NULL, 'nha-trang', '../assets/images/destinations/nha-trang.jpg', 'VinWonders, Hòn Chồng, biển Nha Trang.', NULL, 'Tour 3–4 ngày.', NULL, 'Tour biển Nha Trang khởi hành từ Bạc Liêu: VinWonders, Hòn Chồng, biển đảo và các điểm vui chơi nổi bật.', 9, 'hien_thi'),
('bac-lieu-da-lat', 'Bạc Liêu – TP. Hồ Chí Minh – Bảo Lộc – Đà Lạt', 'Tuyến du lịch biển và nghỉ dưỡng', NULL, 'da-lat', '../assets/images/destinations/da-lat.jpg', 'Hồ Xuân Hương, thung lũng, đồi chè, các vườn hoa.', NULL, 'Tour 3–4 ngày.', NULL, 'Hành trình nghỉ dưỡng Đà Lạt qua TP. Hồ Chí Minh: Hồ Xuân Hương, thung lũng, đồi chè và các vườn hoa.', 10, 'hien_thi'),
('bac-lieu-phu-quoc', 'Bạc Liêu – Rạch Giá – Phú Quốc', 'Tuyến du lịch đảo', NULL, 'rach-gia', '../assets/images/destinations/rach-gia.jpg', 'Bãi Sao, Grand World, Sunset Town.', NULL, 'Tour 3–4 ngày.', 'Xe đưa khách đến cảng, sau đó chuyển sang tàu.', 'Khởi hành từ Bạc Liêu đến Rạch Giá, xe đưa khách đến cảng để tiếp tục chuyến tàu ra đảo Phú Quốc.', 11, 'hien_thi'),
('bac-lieu-con-dao', 'Bạc Liêu – Sóc Trăng – Côn Đảo', 'Tuyến du lịch đảo', NULL, 'soc-trang', '../assets/images/destinations/soc-trang.jpg', 'Nhà tù Côn Đảo, nghĩa trang Hàng Dương, bãi Đầm Trầu.', NULL, 'Tour 3 ngày 2 đêm.', 'Cần kết hợp phương tiện tàu hoặc máy bay.', 'Hành trình Bạc Liêu – Sóc Trăng – Côn Đảo gồm Nhà tù Côn Đảo, nghĩa trang Hàng Dương và bãi Đầm Trầu.', 12, 'hien_thi')
ON DUPLICATE KEY UPDATE
  `ten_tour` = VALUES(`ten_tour`),
  `nhom_tour` = VALUES(`nhom_tour`),
  `uu_tien_nhom` = VALUES(`uu_tien_nhom`),
  `slug_tuyen` = VALUES(`slug_tuyen`),
  `hinh_anh` = VALUES(`hinh_anh`),
  `diem_tham_quan` = VALUES(`diem_tham_quan`),
  `loai_xe` = VALUES(`loai_xe`),
  `thoi_luong` = VALUES(`thoi_luong`),
  `ghi_chu` = VALUES(`ghi_chu`),
  `mo_ta` = VALUES(`mo_ta`),
  `thu_tu` = VALUES(`thu_tu`),
  `trang_thai` = VALUES(`trang_thai`);
