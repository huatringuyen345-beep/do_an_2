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
