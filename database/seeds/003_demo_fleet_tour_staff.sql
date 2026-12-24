-- Demo fleet expansion: 20 drivers, 30 vehicles and 5 tour-service staff.
-- Safe to run repeatedly; existing emails and plate numbers are preserved.

SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci;

-- 20 demo drivers
INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, dia_chi, trang_thai)
SELECT vt.ma_vai_tro, seed.ho_ten, seed.email, seed.so_dien_thoai,
       '$2y$10$EZmE9W.tRPuME/OnpShVHeyphVCWtRUK2i4jhUR2wnk0ULz4rdXm6',
       'Bạc Liêu', 'hoat_dong'
FROM (
    SELECT 'Tài xế Nguyễn Văn 01' ho_ten, 'taixe01@example.com' email, '0908100001' so_dien_thoai
    UNION ALL SELECT 'Tài xế Trần Văn 02', 'taixe02@example.com', '0908100002'
    UNION ALL SELECT 'Tài xế Lê Văn 03', 'taixe03@example.com', '0908100003'
    UNION ALL SELECT 'Tài xế Phạm Văn 04', 'taixe04@example.com', '0908100004'
    UNION ALL SELECT 'Tài xế Huỳnh Văn 05', 'taixe05@example.com', '0908100005'
    UNION ALL SELECT 'Tài xế Võ Văn 06', 'taixe06@example.com', '0908100006'
    UNION ALL SELECT 'Tài xế Đặng Văn 07', 'taixe07@example.com', '0908100007'
    UNION ALL SELECT 'Tài xế Bùi Văn 08', 'taixe08@example.com', '0908100008'
    UNION ALL SELECT 'Tài xế Đỗ Văn 09', 'taixe09@example.com', '0908100009'
    UNION ALL SELECT 'Tài xế Hồ Văn 10', 'taixe10@example.com', '0908100010'
    UNION ALL SELECT 'Tài xế Dương Văn 11', 'taixe11@example.com', '0908100011'
    UNION ALL SELECT 'Tài xế Cao Văn 12', 'taixe12@example.com', '0908100012'
    UNION ALL SELECT 'Tài xế Lý Văn 13', 'taixe13@example.com', '0908100013'
    UNION ALL SELECT 'Tài xế Mai Văn 14', 'taixe14@example.com', '0908100014'
    UNION ALL SELECT 'Tài xế Nguyễn Văn 15', 'taixe15@example.com', '0908100015'
    UNION ALL SELECT 'Tài xế Trương Văn 16', 'taixe16@example.com', '0908100016'
    UNION ALL SELECT 'Tài xế Phan Văn 17', 'taixe17@example.com', '0908100017'
    UNION ALL SELECT 'Tài xế Đinh Văn 18', 'taixe18@example.com', '0908100018'
    UNION ALL SELECT 'Tài xế Vũ Văn 19', 'taixe19@example.com', '0908100019'
    UNION ALL SELECT 'Tài xế Lương Văn 20', 'taixe20@example.com', '0908100020'
) seed
JOIN vai_tro vt ON vt.ten_vai_tro = 'tai_xe'
WHERE NOT EXISTS (
    SELECT 1 FROM nguoi_dung nd WHERE nd.email = seed.email
);

INSERT IGNORE INTO ho_so_tai_xe (ma_nguoi_dung, so_giay_phep, hang_giay_phep, han_giay_phep, ghi_chu)
SELECT ma_nguoi_dung,
       CONCAT('GPLX-', LPAD(ma_nguoi_dung, 6, '0')),
       'D',
       '2027-12-31',
       'Tài xế demo sẵn sàng nhận chuyến thường xuyên và gói du lịch'
FROM nguoi_dung
WHERE ma_vai_tro = (SELECT ma_vai_tro FROM vai_tro WHERE ten_vai_tro = 'tai_xe');

-- 5 tour-service staff
INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, dia_chi, trang_thai)
SELECT vt.ma_vai_tro, seed.ho_ten, seed.email, seed.so_dien_thoai,
       '$2y$10$EZmE9W.tRPuME/OnpShVHeyphVCWtRUK2i4jhUR2wnk0ULz4rdXm6',
       'Bạc Liêu', 'hoat_dong'
FROM (
    SELECT 'Hướng dẫn viên Nguyễn An' ho_ten, 'tour01@example.com' email, '0918200001' so_dien_thoai
    UNION ALL SELECT 'Hướng dẫn viên Lê Bình', 'tour02@example.com', '0918200002'
    UNION ALL SELECT 'Hướng dẫn viên Trần Chi', 'tour03@example.com', '0918200003'
    UNION ALL SELECT 'Hướng dẫn viên Phạm Dung', 'tour04@example.com', '0918200004'
    UNION ALL SELECT 'Hướng dẫn viên Võ Giang', 'tour05@example.com', '0918200005'
) seed
JOIN vai_tro vt ON vt.ten_vai_tro = 'logistics'
WHERE NOT EXISTS (
    SELECT 1 FROM nguoi_dung nd WHERE nd.email = seed.email
);

-- 30 vehicles: 10 giuong, 10 ghe, 5 limousine, 5 giuong phong
INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 1, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-501.01' bien_so, 'Giường nằm Tour 01' ten_xe
    UNION ALL SELECT '51B-501.02', 'Giường nằm Tour 02'
    UNION ALL SELECT '51B-501.03', 'Giường nằm Tour 03'
    UNION ALL SELECT '51B-501.04', 'Giường nằm Tour 04'
    UNION ALL SELECT '51B-501.05', 'Giường nằm Tour 05'
    UNION ALL SELECT '51B-501.06', 'Giường nằm Tour 06'
    UNION ALL SELECT '51B-501.07', 'Giường nằm Tour 07'
    UNION ALL SELECT '51B-501.08', 'Giường nằm Tour 08'
    UNION ALL SELECT '51B-501.09', 'Giường nằm Tour 09'
    UNION ALL SELECT '51B-501.10', 'Giường nằm Tour 10'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);

INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 2, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-502.01' bien_so, 'Ghế ngồi Tour 01' ten_xe
    UNION ALL SELECT '51B-502.02', 'Ghế ngồi Tour 02'
    UNION ALL SELECT '51B-502.03', 'Ghế ngồi Tour 03'
    UNION ALL SELECT '51B-502.04', 'Ghế ngồi Tour 04'
    UNION ALL SELECT '51B-502.05', 'Ghế ngồi Tour 05'
    UNION ALL SELECT '51B-502.06', 'Ghế ngồi Tour 06'
    UNION ALL SELECT '51B-502.07', 'Ghế ngồi Tour 07'
    UNION ALL SELECT '51B-502.08', 'Ghế ngồi Tour 08'
    UNION ALL SELECT '51B-502.09', 'Ghế ngồi Tour 09'
    UNION ALL SELECT '51B-502.10', 'Ghế ngồi Tour 10'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);

INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 3, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-503.01' bien_so, 'Limousine Tour 01' ten_xe
    UNION ALL SELECT '51B-503.02', 'Limousine Tour 02'
    UNION ALL SELECT '51B-503.03', 'Limousine Tour 03'
    UNION ALL SELECT '51B-503.04', 'Limousine Tour 04'
    UNION ALL SELECT '51B-503.05', 'Limousine Tour 05'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);

INSERT IGNORE INTO xe (ma_loai_xe, bien_so, ten_xe, trang_thai)
SELECT 4, bien_so, ten_xe, 'hoat_dong'
FROM (
    SELECT '51B-504.01' bien_so, 'Giường phòng Tour 01' ten_xe
    UNION ALL SELECT '51B-504.02', 'Giường phòng Tour 02'
    UNION ALL SELECT '51B-504.03', 'Giường phòng Tour 03'
    UNION ALL SELECT '51B-504.04', 'Giường phòng Tour 04'
    UNION ALL SELECT '51B-504.05', 'Giường phòng Tour 05'
) seed
WHERE NOT EXISTS (SELECT 1 FROM xe x WHERE x.bien_so = seed.bien_so);
UPDATE xe
SET nhom_phan_bo = 'tour'
WHERE bien_so LIKE '51B-501.%'
   OR bien_so LIKE '51B-502.%'
   OR bien_so LIKE '51B-503.%'
   OR bien_so LIKE '51B-504.%';
