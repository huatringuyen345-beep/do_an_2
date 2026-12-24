-- Migration 011: refresh public tour descriptions

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

UPDATE `tour_du_lich`
SET `mo_ta` = CASE `slug`
  WHEN 'bac-lieu-soc-trang-can-tho' THEN 'Khởi hành từ Bạc Liêu, hành trình đưa bạn qua Sóc Trăng để cảm nhận sắc màu văn hóa miền Tây, rồi tiếp tục đến Cần Thơ – nơi sông nước và nhịp sống chợ nổi tạo nên dấu ấn riêng. Dạo bến Ninh Kiều, khám phá chợ nổi Cái Răng và thưởng thức đặc sản địa phương trong chuyến đi đậm chất miền Tây.'
  WHEN 'bac-lieu-ca-mau-dat-mui' THEN 'Rời Bạc Liêu đến Cà Mau, khám phá vẻ đẹp nơi địa đầu cực Nam với Mũi Cà Mau, không gian rừng U Minh xanh mát và Hòn Đá Bạc mang nét hoang sơ. Chuyến đi phù hợp để cảm nhận thiên nhiên, văn hóa và nhịp sống đặc trưng của vùng đất cuối trời Nam.'
  WHEN 'bac-lieu-can-tho-chau-doc' THEN 'Từ Bạc Liêu, nối hành trình qua Cần Thơ và Long Xuyên để đến Châu Đốc. Ghé Núi Sam, miếu Bà Chúa Xứ và rừng tràm Trà Sư, tận hưởng vẻ đẹp sông nước, núi non cùng nét văn hóa đặc sắc miền biên giới Tây Nam.'
  WHEN 'bac-lieu-rach-gia-ha-tien' THEN 'Bắt đầu từ Bạc Liêu, hành trình kết nối Rạch Giá và Hà Tiên, mở ra khung cảnh biển trời cùng những điểm đến giàu dấu ấn địa phương. Dành thời gian khám phá Mũi Nai, Thạch Động và các điểm ven biển, lưu lại trải nghiệm thư thái giữa miền Tây Nam Bộ.'
  WHEN 'bac-lieu-tp-ho-chi-minh' THEN 'Từ Bạc Liêu đến TP. Hồ Chí Minh, khám phá nhịp sống sôi động giữa những công trình lịch sử, kiến trúc và không gian phố trung tâm. Dinh Độc Lập, Nhà thờ Đức Bà và phố đi bộ Nguyễn Huệ là những gợi ý nổi bật cho hành trình kết hợp tham quan, trải nghiệm đô thị và ẩm thực.'
  WHEN 'bac-lieu-vung-tau' THEN 'Từ Bạc Liêu, đi qua TP. Hồ Chí Minh để đến thành phố biển Vũng Tàu. Tận hưởng không khí biển ở Bãi Sau, ngắm thành phố từ tượng Chúa Kitô và Hải đăng; hành trình gợi ý sự cân bằng giữa tham quan, dạo biển và nghỉ ngơi.'
  WHEN 'bac-lieu-tay-ninh' THEN 'Kết nối Bạc Liêu – TP. Hồ Chí Minh – Tây Ninh, hành trình mở ra cơ hội khám phá Núi Bà Đen và Tòa Thánh Tây Ninh. Từ cảnh quan núi non đến kiến trúc tôn giáo đặc sắc, chuyến đi mang đến góc nhìn mới về văn hóa và thiên nhiên miền Đông Nam Bộ.'
  WHEN 'bac-lieu-mui-ne' THEN 'Từ Bạc Liêu, hành trình qua TP. Hồ Chí Minh đưa bạn đến Phan Thiết – Mũi Né, nơi sắc màu biển xanh hòa cùng những triền cát đặc trưng. Khám phá Đồi Cát Bay, Bàu Trắng và các điểm ven biển, tận hưởng không khí nghỉ dưỡng và lưu lại những khung hình ấn tượng.'
  WHEN 'bac-lieu-nha-trang' THEN 'Bắt đầu từ Bạc Liêu, nối tuyến qua TP. Hồ Chí Minh đến thành phố biển Nha Trang. Bạn có thể khám phá Hòn Chồng, trải nghiệm biển đảo và tham khảo các hoạt động vui chơi tại VinWonders, kết hợp tận hưởng nhịp sống sôi động bên bờ biển.'
  WHEN 'bac-lieu-da-lat' THEN 'Rời Bạc Liêu, hành trình qua TP. Hồ Chí Minh và Bảo Lộc dẫn lối đến Đà Lạt mát lành. Dạo quanh Hồ Xuân Hương, ngắm những triền đồi chè, thung lũng và vườn hoa, để chuyến đi thêm thi vị giữa khí trời cao nguyên và cảnh sắc lãng mạn.'
  WHEN 'bac-lieu-phu-quoc' THEN 'Khởi hành từ Bạc Liêu đến Rạch Giá, tiếp tục bằng tàu ra đảo Phú Quốc. Đến nơi, khám phá Bãi Sao cùng không gian giải trí tại Grand World và Sunset Town; hành trình có chặng chuyển phương tiện tại cảng, thích hợp cho chuyến đi biển đảo nhiều trải nghiệm.'
  WHEN 'bac-lieu-con-dao' THEN 'Từ Bạc Liêu qua Sóc Trăng, tiếp tục hành trình đến Côn Đảo – vùng đất giao hòa giữa thiên nhiên biển đảo và những trang sử đặc biệt. Tham quan Nhà tù Côn Đảo, nghĩa trang Hàng Dương và bãi Đầm Trầu; chặng ra đảo cần kết hợp tàu hoặc máy bay theo kế hoạch chuyến đi.'
  ELSE `mo_ta`
END
WHERE `slug` IN (
  'bac-lieu-soc-trang-can-tho',
  'bac-lieu-ca-mau-dat-mui',
  'bac-lieu-can-tho-chau-doc',
  'bac-lieu-rach-gia-ha-tien',
  'bac-lieu-tp-ho-chi-minh',
  'bac-lieu-vung-tau',
  'bac-lieu-tay-ninh',
  'bac-lieu-mui-ne',
  'bac-lieu-nha-trang',
  'bac-lieu-da-lat',
  'bac-lieu-phu-quoc',
  'bac-lieu-con-dao'
);