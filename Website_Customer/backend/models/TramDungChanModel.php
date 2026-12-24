<?php

class TramDungChanModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function layDanhSachHoatDong(?string $province = null): array
    {
        $sql = "SELECT tdc.ma_tram, tdc.ten_tram, tdc.dia_chi, tdc.tinh_thanh, tdc.tien_ich, tdc.hinh_anh,
                       tdc.gio_mo_cua, tdc.hotline, tdc.loai_don_vi, tdc.vi_do, tdc.kinh_do,
                       td.ten_tuyen
                FROM tram_dung_chan tdc
                LEFT JOIN tuyen_tram_dung tt ON tt.ma_tram = tdc.ma_tram
                LEFT JOIN tuyen_duong td ON td.ma_tuyen = tt.ma_tuyen AND td.trang_thai = 'hoat_dong'
                WHERE tdc.trang_thai = 'hoat_dong'";
        $types = '';
        $params = [];
        if ($province !== null && $province !== '') {
            $sql .= ' AND tdc.tinh_thanh = ?';
            $types = 's';
            $params[] = $province;
        }
        $sql .= ' ORDER BY tdc.tinh_thanh, tdc.ten_tram, td.ten_tuyen';

        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        $stops = [];
        while ($row = $result->fetch_assoc()) {
            $id = (int) $row['ma_tram'];
            if (!isset($stops[$id])) {
                $amenities = array_values(array_filter(array_map('trim', explode(',', (string) ($row['tien_ich'] ?? '')))));
                $stops[$id] = [
                    'id' => $id,
                    'ten' => $row['ten_tram'],
                    'dia_chi' => $row['dia_chi'],
                    'tinh_thanh' => $row['tinh_thanh'],
                    'tien_ich' => $amenities,
                    'hinh_anh' => $row['hinh_anh'] ?? null,
                    'gio_mo_cua' => $row['gio_mo_cua'] ?? '',
                    'hotline' => $row['hotline'] ?? '',
                    'loai_don_vi' => $row['loai_don_vi'],
                    'vi_do' => $row['vi_do'] === null ? null : (float) $row['vi_do'],
                    'kinh_do' => $row['kinh_do'] === null ? null : (float) $row['kinh_do'],
                    'tuyen' => [],
                ];
            }
            if ($row['ten_tuyen'] !== null) {
                $stops[$id]['tuyen'][] = $row['ten_tuyen'];
            }
        }
        $stmt->close();

        return array_values($stops);
    }
}
