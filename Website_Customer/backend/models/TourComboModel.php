<?php

class TourComboModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function layDanhSach(): array
    {
        $stmt = $this->conn->prepare(
            "SELECT combo.ma_tour_combo, combo.slug, combo.so_dem, combo.phu_thu_moi_khach, combo.ghi_chu,
                    tour.slug AS tour_slug, tour.ten_tour, tour.slug_tuyen, tour.hinh_anh,
                    tour.diem_tham_quan, tour.thoi_luong, tour.mo_ta,
                    outbound.ma_tuyen AS ma_tuyen_di, outbound.ten_tuyen AS ten_tuyen_di,
                    outbound.gia_ve_co_ban AS gia_ve_di, outbound.gia_ve_giuong_nam AS gia_giuong_di,
                    ret.ma_tuyen AS ma_tuyen_ve, ret.ten_tuyen AS ten_tuyen_ve,
                    ret.gia_ve_co_ban AS gia_ve_ve, ret.gia_ve_giuong_nam AS gia_giuong_ve,
                    hotel.ma_khach_san_lien_ket, hotel.ten_khach_san, hotel.dia_chi AS dia_chi_khach_san,
                    hotel.tinh_thanh, hotel.hang_sao, hotel.gia_tu, hotel.hinh_anh AS anh_khach_san,
                    hotel.link_dat_phong
             FROM tour_combo combo
             INNER JOIN tour_du_lich tour ON tour.ma_tour = combo.ma_tour
             INNER JOIN khach_san_lien_ket hotel
                ON hotel.ma_khach_san_lien_ket = combo.ma_khach_san_lien_ket
             INNER JOIN tuyen_duong outbound ON outbound.slug = tour.slug_tuyen
             INNER JOIN tuyen_khu_hoi pair ON pair.ma_tuyen_di = outbound.ma_tuyen
             INNER JOIN tuyen_duong ret ON ret.ma_tuyen = pair.ma_tuyen_ve
             WHERE combo.trang_thai = 'hien_thi'
               AND tour.trang_thai = 'hien_thi'
               AND tour.loai_hinh = 'du_lich'
               AND hotel.trang_thai = 'hoat_dong'
               AND outbound.trang_thai = 'hoat_dong'
               AND ret.trang_thai = 'hoat_dong'
             ORDER BY combo.ma_tour_combo ASC"
        );
        $stmt->execute();
        $result = $stmt->get_result();
        $combos = [];
        $routeIds = [];
        while ($row = $result->fetch_assoc()) {
            $row['ma_tour_combo'] = (int) $row['ma_tour_combo'];
            $row['so_dem'] = (int) $row['so_dem'];
            $row['phu_thu_moi_khach'] = (float) $row['phu_thu_moi_khach'];
            $row['ma_tuyen_di'] = (int) $row['ma_tuyen_di'];
            $row['ma_tuyen_ve'] = (int) $row['ma_tuyen_ve'];
            $row['gia_ve_di'] = (float) $row['gia_ve_di'];
            $row['gia_ve_ve'] = (float) $row['gia_ve_ve'];
            $row['gia_giuong_di'] = $row['gia_giuong_di'] === null ? null : (float) $row['gia_giuong_di'];
            $row['gia_giuong_ve'] = $row['gia_giuong_ve'] === null ? null : (float) $row['gia_giuong_ve'];
            $row['gia_tu'] = $row['gia_tu'] === null ? null : (float) $row['gia_tu'];
            $row['hang_sao'] = $row['hang_sao'] === null ? null : (int) $row['hang_sao'];
            $row['tram_di'] = [];
            $row['tram_ve'] = [];
            $routeIds[$row['ma_tuyen_di']] = true;
            $routeIds[$row['ma_tuyen_ve']] = true;
            $combos[] = $row;
        }
        $stmt->close();

        if (!$combos) {
            return [];
        }

        $routeIds = array_keys($routeIds);
        $placeholders = implode(',', array_fill(0, count($routeIds), '?'));
        $stopStmt = $this->conn->prepare(
            "SELECT tt.ma_tuyen, tt.thu_tu, tt.thoi_gian_dung_phut, tt.ghi_chu,
                    stop.ten_tram, stop.dia_chi, stop.tinh_thanh, stop.hinh_anh
             FROM tuyen_tram_dung tt
             INNER JOIN tram_dung_chan stop ON stop.ma_tram = tt.ma_tram
             WHERE tt.ma_tuyen IN ($placeholders)
               AND stop.trang_thai = 'hoat_dong'
             ORDER BY tt.ma_tuyen, tt.thu_tu"
        );
        $stopStmt->bind_param(str_repeat('i', count($routeIds)), ...$routeIds);
        $stopStmt->execute();
        $stopResult = $stopStmt->get_result();
        $stopsByRoute = [];
        while ($stop = $stopResult->fetch_assoc()) {
            $stopsByRoute[(int) $stop['ma_tuyen']][] = [
                'ten' => $stop['ten_tram'],
                'dia_chi' => $stop['dia_chi'],
                'tinh_thanh' => $stop['tinh_thanh'],
                'phut' => (int) $stop['thoi_gian_dung_phut'],
                'ghi_chu' => $stop['ghi_chu'] ?? '',
                'hinh_anh' => $stop['hinh_anh'] ?? null,
            ];
        }
        $stopStmt->close();

        foreach ($combos as &$combo) {
            $combo['tram_di'] = $stopsByRoute[$combo['ma_tuyen_di']] ?? [];
            $combo['tram_ve'] = $stopsByRoute[$combo['ma_tuyen_ve']] ?? [];
        }
        unset($combo);

        return $combos;
    }

    public function timComboTheoSlugHoacTour(string $slug): ?array
    {
        if ($slug === '') {
            return null;
        }
        $stmt = $this->conn->prepare(
            "SELECT combo.ma_tour_combo, combo.slug, combo.so_dem, combo.phu_thu_moi_khach, combo.ghi_chu,
                    tour.slug AS tour_slug, tour.ten_tour, tour.slug_tuyen, tour.hinh_anh,
                    tour.diem_tham_quan, tour.thoi_luong, tour.mo_ta,
                    outbound.ma_tuyen AS ma_tuyen_di, outbound.ten_tuyen AS ten_tuyen_di,
                    outbound.gia_ve_co_ban AS gia_ve_di, outbound.gia_ve_giuong_nam AS gia_giuong_di,
                    ret.ma_tuyen AS ma_tuyen_ve, ret.ten_tuyen AS ten_tuyen_ve,
                    ret.gia_ve_co_ban AS gia_ve_ve, ret.gia_ve_giuong_nam AS gia_giuong_ve,
                    hotel.ma_khach_san_lien_ket, hotel.ten_khach_san, hotel.dia_chi AS dia_chi_khach_san,
                    hotel.tinh_thanh, hotel.hang_sao, hotel.gia_tu, hotel.hinh_anh AS anh_khach_san,
                    hotel.link_dat_phong
             FROM tour_combo combo
             INNER JOIN tour_du_lich tour ON tour.ma_tour = combo.ma_tour
             INNER JOIN khach_san_lien_ket hotel
                ON hotel.ma_khach_san_lien_ket = combo.ma_khach_san_lien_ket
             INNER JOIN tuyen_duong outbound ON outbound.slug = tour.slug_tuyen
             INNER JOIN tuyen_khu_hoi pair ON pair.ma_tuyen_di = outbound.ma_tuyen
             INNER JOIN tuyen_duong ret ON ret.ma_tuyen = pair.ma_tuyen_ve
             WHERE combo.trang_thai = 'hien_thi'
               AND tour.trang_thai = 'hien_thi'
               AND tour.loai_hinh = 'du_lich'
               AND hotel.trang_thai = 'hoat_dong'
               AND outbound.trang_thai = 'hoat_dong'
               AND ret.trang_thai = 'hoat_dong'
               AND (combo.slug = ? OR tour.slug = ?)
             ORDER BY CASE WHEN combo.slug = ? THEN 0 ELSE 1 END, combo.ma_tour_combo
             LIMIT 1"
        );
        $stmt->bind_param('sss', $slug, $slug, $slug);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) {
            return null;
        }

        $row['ma_tour_combo'] = (int) $row['ma_tour_combo'];
        $row['so_dem'] = (int) $row['so_dem'];
        $row['phu_thu_moi_khach'] = (float) $row['phu_thu_moi_khach'];
        $row['ma_tuyen_di'] = (int) $row['ma_tuyen_di'];
        $row['ma_tuyen_ve'] = (int) $row['ma_tuyen_ve'];
        $row['gia_ve_di'] = (float) $row['gia_ve_di'];
        $row['gia_ve_ve'] = (float) $row['gia_ve_ve'];
        $row['gia_giuong_di'] = $row['gia_giuong_di'] === null ? null : (float) $row['gia_giuong_di'];
        $row['gia_giuong_ve'] = $row['gia_giuong_ve'] === null ? null : (float) $row['gia_giuong_ve'];
        $row['gia_tu'] = $row['gia_tu'] === null ? null : (float) $row['gia_tu'];
        $row['hang_sao'] = $row['hang_sao'] === null ? null : (int) $row['hang_sao'];
        $row['tram_di'] = [];
        $row['tram_ve'] = [];

        $stopStmt = $this->conn->prepare(
            "SELECT tt.ma_tuyen, tt.thu_tu, tt.thoi_gian_dung_phut, tt.ghi_chu,
                    stop.ten_tram, stop.dia_chi, stop.tinh_thanh, stop.hinh_anh
             FROM tuyen_tram_dung tt
             INNER JOIN tram_dung_chan stop ON stop.ma_tram = tt.ma_tram
             WHERE tt.ma_tuyen IN (?, ?)
               AND stop.trang_thai = 'hoat_dong'
             ORDER BY tt.ma_tuyen, tt.thu_tu"
        );
        $stopStmt->bind_param('ii', $row['ma_tuyen_di'], $row['ma_tuyen_ve']);
        $stopStmt->execute();
        $stopResult = $stopStmt->get_result();
        while ($stop = $stopResult->fetch_assoc()) {
            $item = [
                'ten' => $stop['ten_tram'],
                'dia_chi' => $stop['dia_chi'],
                'tinh_thanh' => $stop['tinh_thanh'],
                'phut' => (int) $stop['thoi_gian_dung_phut'],
                'ghi_chu' => $stop['ghi_chu'] ?? '',
                'hinh_anh' => $stop['hinh_anh'] ?? null,
            ];
            if ((int) $stop['ma_tuyen'] === $row['ma_tuyen_di']) {
                $row['tram_di'][] = $item;
            } else {
                $row['tram_ve'][] = $item;
            }
        }
        $stopStmt->close();

        return $row;
    }

    public function taoYeuCau(
        int $comboId,
        ?int $userId,
        string $fullName,
        string $phone,
        ?string $email,
        string $travelDate,
        int $guestCount,
        int $nights,
        float $estimatedTotal,
        string $note
    ): int {
        $stmt = $this->conn->prepare(
            "INSERT INTO tour_combo_yeu_cau
                (ma_tour_combo, ma_nguoi_dung, ho_ten, so_dien_thoai, email,
                 ngay_khoi_hanh, so_khach, so_dem, tong_tien_tham_khao, ghi_chu)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmt->bind_param(
            'iissssiids',
            $comboId,
            $userId,
            $fullName,
            $phone,
            $email,
            $travelDate,
            $guestCount,
            $nights,
            $estimatedTotal,
            $note
        );
        $stmt->execute();
        $requestId = (int) $stmt->insert_id;
        $stmt->close();

        return $requestId;
    }
}
