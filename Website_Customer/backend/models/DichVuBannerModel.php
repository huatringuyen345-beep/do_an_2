<?php

class DichVuBannerModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function layDanhSachHienThi(): array
    {
        $stmt = $this->conn->prepare(
            "SELECT ma_banner, tieu_de, ten_anh, alt_text, duong_dan
             FROM dich_vu_banner
             WHERE trang_thai = 'hien_thi'
             ORDER BY thu_tu ASC, ma_banner ASC"
        );
        $stmt->execute();
        $banners = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $banners;
    }
}
