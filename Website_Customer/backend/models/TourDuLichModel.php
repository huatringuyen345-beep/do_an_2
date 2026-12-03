<?php

class TourDuLichModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function layTatCa(): array
    {
        $stmt = $this->conn->prepare(
            "SELECT slug, ten_tour, nhom_tour, uu_tien_nhom, slug_tuyen, hinh_anh,
                    diem_tham_quan, loai_xe, thoi_luong, ghi_chu, mo_ta
             FROM tour_du_lich
             WHERE trang_thai = 'hien_thi'
             ORDER BY thu_tu ASC, ma_tour ASC"
        );
        $stmt->execute();
        $result = $stmt->get_result();
        $groups = [];

        while ($row = $result->fetch_assoc()) {
            $groupTitle = (string)$row['nhom_tour'];
            if (!isset($groups[$groupTitle])) {
                $groups[$groupTitle] = [
                    'title' => $groupTitle,
                    'priority' => $row['uu_tien_nhom'] ?: null,
                    'routes' => [],
                ];
            }

            $groups[$groupTitle]['routes'][] = [
                'slug' => $row['slug'],
                'title' => $row['ten_tour'],
                'image' => $row['hinh_anh'],
                'places' => $row['diem_tham_quan'],
                'vehicles' => $row['loai_xe'] ?: null,
                'duration' => $row['thoi_luong'] ?: null,
                'note' => $row['ghi_chu'] ?: null,
                'route_slug' => $row['slug_tuyen'],
                'details' => $row['mo_ta'],
            ];
        }
        $stmt->close();

        return array_values($groups);
    }

    public function timTheoSlugHoacTuyen(string $slug, string $routeSlug = ''): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT slug, ten_tour, nhom_tour, slug_tuyen, hinh_anh,
                    diem_tham_quan, loai_xe, thoi_luong, ghi_chu, mo_ta
             FROM tour_du_lich
             WHERE trang_thai = 'hien_thi'
               AND (slug = ? OR slug_tuyen = ?)
             ORDER BY CASE WHEN slug = ? THEN 0 ELSE 1 END, thu_tu ASC
             LIMIT 1"
        );
        $stmt->bind_param('sss', $slug, $routeSlug, $slug);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) return null;

        return [
            'slug' => $row['slug'],
            'title' => $row['ten_tour'],
            'image' => $row['hinh_anh'],
            'places' => $row['diem_tham_quan'],
            'vehicles' => $row['loai_xe'] ?: null,
            'duration' => $row['thoi_luong'] ?: null,
            'note' => $row['ghi_chu'] ?: null,
            'route_slug' => $row['slug_tuyen'],
            'details' => $row['mo_ta'],
        ];
    }
}
