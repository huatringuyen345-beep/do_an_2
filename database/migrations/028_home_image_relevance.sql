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
