<?php

class KhachSanLienKetModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function layDanhSachHoatDong(?string $province = null): array
    {
        $sql = "SELECT ma_khach_san_lien_ket, ten_khach_san, dia_chi, tinh_thanh, hang_sao,
                       gia_tu, hinh_anh, so_dien_thoai, link_dat_phong, uu_dai
                FROM khach_san_lien_ket
                WHERE trang_thai = 'hoat_dong'";
        $types = '';
        $params = [];
        if ($province !== null && $province !== '') {
            $sql .= ' AND tinh_thanh = ?';
            $types = 's';
            $params[] = $province;
        }
        $sql .= ' ORDER BY tinh_thanh, ten_khach_san';

        $stmt = $this->conn->prepare($sql);
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $hotels = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $hotels;
    }

    public function timTheoIdDangHoatDong(int $hotelId): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT ma_khach_san_lien_ket, ten_khach_san, dia_chi, tinh_thanh
             FROM khach_san_lien_ket
             WHERE ma_khach_san_lien_ket = ? AND trang_thai = 'hoat_dong'
             LIMIT 1"
        );
        $stmt->bind_param('i', $hotelId);
        $stmt->execute();
        $hotel = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $hotel ?: null;
    }
}
