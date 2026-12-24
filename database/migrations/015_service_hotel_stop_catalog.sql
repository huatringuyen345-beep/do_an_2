-- Keep the legacy rest-stop catalog entry inactive; stop information is route-based.
INSERT INTO `dich_vu` (`ten_dich_vu`, `loai_dich_vu`, `mo_ta`, `gia_tham_khao`, `trang_thai`)
SELECT 'Điểm dừng chân', 'tram_dung',
       'Thông tin điểm nghỉ và tiện ích được quản lý theo lộ trình tuyến xe.',
       0.00, 'tam_ngung'
WHERE NOT EXISTS (
    SELECT 1 FROM `dich_vu` WHERE `loai_dich_vu` = 'tram_dung'
);

INSERT INTO `dich_vu` (`ten_dich_vu`, `loai_dich_vu`, `mo_ta`, `gia_tham_khao`, `trang_thai`)
SELECT 'Khách sạn liên kết', 'khach_san',
       'Gửi yêu cầu tư vấn khách sạn, nhà nghỉ và ưu đãi tại điểm đến.',
       0.00, 'hoat_dong'
WHERE NOT EXISTS (
    SELECT 1 FROM `dich_vu` WHERE `loai_dich_vu` = 'khach_san'
);
