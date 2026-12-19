-- Add public service-request options for rest stops and partner hotels.
INSERT INTO `dich_vu` (`ten_dich_vu`, `loai_dich_vu`, `mo_ta`, `gia_tham_khao`, `trang_thai`)
SELECT 'Điểm dừng chân', 'tram_dung',
       'Đăng ký hỗ trợ thông tin điểm nghỉ, ăn uống và tiện ích trên hành trình.',
       0.00, 'hoat_dong'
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
