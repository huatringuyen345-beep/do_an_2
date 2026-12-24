-- Point the home-page demo banners to image files that exist in the project.

UPDATE `dich_vu_banner`
SET `ten_anh` = CASE `ten_anh`
  WHEN 'banner-logistics.jpg' THEN 'xe-viet-logistics.png'
  WHEN 'banner-hotel.jpg' THEN 'hotel-two.jpg'
  WHEN 'banner-tour.jpg' THEN 'tour-sap-xep.png'
  ELSE `ten_anh`
END
WHERE `ten_anh` IN ('banner-logistics.jpg', 'banner-hotel.jpg', 'banner-tour.jpg');
