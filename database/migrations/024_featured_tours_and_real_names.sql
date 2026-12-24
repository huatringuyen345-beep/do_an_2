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
