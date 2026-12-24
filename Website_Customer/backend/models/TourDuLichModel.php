<?php

class TourDuLichModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    private function resolveImagePath(string $image): string
    {
        if (strpos($image, 'storage/') === 0) {
            return '../../' . $image;
        }

        return $image;
    }

    public function layTatCa(): array
    {
        $stmt = $this->conn->prepare(
            "SELECT slug, ten_tour, nhom_tour, uu_tien_nhom, slug_tuyen, hinh_anh,
                    diem_tham_quan, loai_xe, thoi_luong, gia_tham_khao_moi_khach, ghi_chu, mo_ta
             FROM tour_du_lich
             WHERE trang_thai = 'hien_thi' AND loai_hinh = 'du_lich'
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
            } elseif ($groups[$groupTitle]['priority'] === null && !empty($row['uu_tien_nhom'])) {
                $groups[$groupTitle]['priority'] = $row['uu_tien_nhom'];
            }

            $groups[$groupTitle]['routes'][] = [
                'slug' => $row['slug'],
                'title' => $row['ten_tour'],
                'image' => $this->resolveImagePath((string)$row['hinh_anh']),
                'places' => $row['diem_tham_quan'],
                'vehicles' => $row['loai_xe'] ?: null,
                'duration' => $row['thoi_luong'] ?: null,
                'gia_tham_khao_moi_khach' => $row['gia_tham_khao_moi_khach'] === null
                    ? null
                    : (float)$row['gia_tham_khao_moi_khach'],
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
                    diem_tham_quan, loai_xe, thoi_luong, gia_tham_khao_moi_khach, ghi_chu, mo_ta
             FROM tour_du_lich
             WHERE trang_thai = 'hien_thi' AND loai_hinh = 'du_lich'
               AND ((? <> '' AND slug = ?) OR (? <> '' AND slug_tuyen = ?))
             ORDER BY CASE WHEN slug = ? THEN 0 ELSE 1 END, thu_tu ASC
             LIMIT 1"
        );
        $stmt->bind_param('sssss', $slug, $slug, $routeSlug, $routeSlug, $slug);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$row) return null;

        return [
            'slug' => $row['slug'],
            'title' => $row['ten_tour'],
            'image' => $this->resolveImagePath((string)$row['hinh_anh']),
            'places' => $row['diem_tham_quan'],
            'vehicles' => $row['loai_xe'] ?: null,
            'duration' => $row['thoi_luong'] ?: null,
            'gia_tham_khao_moi_khach' => $row['gia_tham_khao_moi_khach'] === null
                ? null
                : (float)$row['gia_tham_khao_moi_khach'],
            'note' => $row['ghi_chu'] ?: null,
            'route_slug' => $row['slug_tuyen'],
            'details' => $row['mo_ta'],
        ];
    }
}
