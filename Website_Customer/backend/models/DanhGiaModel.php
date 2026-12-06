<?php

class DanhGiaModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function layDanhGiaHienThi(int $limit = 30): array
    {
        $limit = max(1, min(100, $limit));
        $statement = $this->conn->prepare(
            "SELECT ho_ten, so_sao, noi_dung, ngay_gui
             FROM danh_gia
             WHERE trang_thai = 'hien_thi'
             ORDER BY ngay_gui DESC, ma_danh_gia DESC
             LIMIT {$limit}"
        );
        $statement->execute();
        $reviews = $statement->get_result()->fetch_all(MYSQLI_ASSOC);
        $statement->close();

        return $reviews;
    }

    public function layTongQuanHienThi(): array
    {
        $statement = $this->conn->prepare(
            "SELECT COUNT(*) AS so_luong, COALESCE(AVG(so_sao), 0) AS diem_trung_binh
             FROM danh_gia
             WHERE trang_thai = 'hien_thi'"
        );
        $statement->execute();
        $summary = $statement->get_result()->fetch_assoc();
        $statement->close();

        return [
            'so_luong' => (int) ($summary['so_luong'] ?? 0),
            'diem_trung_binh' => (float) ($summary['diem_trung_binh'] ?? 0),
        ];
    }

    public function guiDanhGia(?int $userId, string $fullName, int $rating, string $content): bool
    {
        $statement = $this->conn->prepare(
            "INSERT INTO danh_gia (ma_nguoi_dung, ho_ten, so_sao, noi_dung)
             VALUES (?, ?, ?, ?)"
        );
        $statement->bind_param('isis', $userId, $fullName, $rating, $content);
        $success = $statement->execute();
        $statement->close();

        return $success;
    }
}
