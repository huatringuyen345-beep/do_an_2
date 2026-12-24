<?php
/*
 * TuyenDuongModel.php
 * Model quan ly tuyen duong, diem den va gio khoi hanh
 */

class TuyenDuongModel
{
    private mysqli $conn;

    private const REGULAR_DEPARTURE_TIMES = [
        '05:30', '07:30', '09:30', '11:30', '13:30', '15:30', '17:30',
    ];

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Lay tat ca tuyen xe hoat dong xuat phat tu mot tinh/thanh (mac dinh: Bac Lieu)
     */
    public function layTatCaTuyen(string $originProvince = 'Bạc Liêu'): array
    {
        $stmt = $this->conn->prepare(
            "SELECT td.ma_tuyen, td.slug, td.ten_tuyen, td.nhom_tuyen, td.khoang_cach_km,
                    td.thoi_gian_phut, td.gia_ve_co_ban, td.gia_ve_giuong_nam,
                    TIME_FORMAT(gkh.gio_chay, '%H:%i') AS gio_chay
             FROM tuyen_duong td
             INNER JOIN diem_dung diem_di ON diem_di.ma_diem_dung = td.ma_diem_di
             LEFT JOIN gio_khoi_hanh_tuyen gkh ON gkh.ma_tuyen = td.ma_tuyen
             WHERE diem_di.tinh_thanh = ? AND td.trang_thai = 'hoat_dong'
               AND (td.nhom_tuyen IS NULL OR td.nhom_tuyen <> 'Du lịch')
               AND td.slug IS NOT NULL AND td.slug <> ''
             ORDER BY td.ma_tuyen, gkh.gio_chay"
        );
        $stmt->bind_param('s', $originProvince);
        $stmt->execute();
        $result = $stmt->get_result();

        $routes = [];
        while ($row = $result->fetch_assoc()) {
            $slug = $row['slug'];
            if (!isset($routes[$slug])) {
                $routeName = (string) $row['ten_tuyen'];
                $separatorPosition = strrpos($routeName, ' - ');
                $destinationName = $separatorPosition === false
                    ? $routeName
                    : substr($routeName, $separatorPosition + 3);

                $routes[$slug] = [
                    'id' => (int) $row['ma_tuyen'],
                    'slug' => $slug,
                    'route_name' => $routeName,
                    'ten' => $destinationName,
                    'nhom' => $row['nhom_tuyen'] ?? '',
                    'km' => (float) $row['khoang_cach_km'],
                    'gio' => (float) $row['thoi_gian_phut'] / 60,
                    'ghe' => (float) $row['gia_ve_co_ban'],
                    'giuong' => $row['gia_ve_giuong_nam'] === null
                        ? null
                        : (float) $row['gia_ve_giuong_nam'],
                    'khoi_hanh' => [],
                    'tram_dung' => [],
                ];
            }

            if ($row['gio_chay'] !== null) {
                $routes[$slug]['khoi_hanh'][] = $row['gio_chay'];
            }
        }
        $stmt->close();

        foreach ($routes as $slug => &$route) {
            $route['khoi_hanh'] = self::REGULAR_DEPARTURE_TIMES;
        }
        unset($route);

        if ($routes) {
            $routeIds = array_column($routes, 'id');
            $placeholders = implode(',', array_fill(0, count($routeIds), '?'));
            $stopStmt = $this->conn->prepare(
                "SELECT tt.ma_tuyen, tt.thu_tu, tt.thoi_gian_dung_phut, tt.ghi_chu,
                        tdc.ten_tram, tdc.dia_chi, tdc.tinh_thanh, tdc.vi_do, tdc.kinh_do, tdc.hinh_anh
                 FROM tuyen_tram_dung tt
                 INNER JOIN tram_dung_chan tdc ON tdc.ma_tram = tt.ma_tram
                 INNER JOIN tuyen_duong td ON td.ma_tuyen = tt.ma_tuyen
                 WHERE tt.ma_tuyen IN ($placeholders)
                   AND tdc.trang_thai = 'hoat_dong'
                   AND td.trang_thai = 'hoat_dong'
                 ORDER BY tt.ma_tuyen, tt.thu_tu"
            );
            $stopStmt->bind_param(str_repeat('i', count($routeIds)), ...$routeIds);
            $stopStmt->execute();
            $stopResult = $stopStmt->get_result();
            $routeIdsByDatabaseId = [];
            foreach ($routes as $slug => $route) {
                $routeIdsByDatabaseId[$route['id']] = $slug;
            }
            while ($row = $stopResult->fetch_assoc()) {
                $slug = $routeIdsByDatabaseId[(int) $row['ma_tuyen']] ?? null;
                if ($slug === null) {
                    continue;
                }
                $routes[$slug]['tram_dung'][] = [
                    'ten' => $row['ten_tram'],
                    'dia_chi' => $row['dia_chi'],
                    'tinh_thanh' => $row['tinh_thanh'],
                    'thu_tu' => (int) $row['thu_tu'],
                    'phut' => (int) $row['thoi_gian_dung_phut'],
                    'ghi_chu' => $row['ghi_chu'] ?? '',
                    'hinh_anh' => $row['hinh_anh'] ?? null,
                    'vi_do' => $row['vi_do'] === null ? null : (float) $row['vi_do'],
                    'kinh_do' => $row['kinh_do'] === null ? null : (float) $row['kinh_do'],
                ];
            }
            $stopStmt->close();

            $returnStmt = $this->conn->prepare(
                "SELECT kh.ma_tuyen_di, tv.ma_tuyen, tv.slug, tv.ten_tuyen,
                        tv.gia_ve_co_ban, tv.gia_ve_giuong_nam
                 FROM tuyen_khu_hoi kh
                 INNER JOIN tuyen_duong tv ON tv.ma_tuyen = kh.ma_tuyen_ve
                 WHERE kh.ma_tuyen_di IN ($placeholders)
                   AND tv.trang_thai = 'hoat_dong'"
            );
            $returnStmt->bind_param(str_repeat('i', count($routeIds)), ...$routeIds);
            $returnStmt->execute();
            $returnResult = $returnStmt->get_result();
            $returnRouteIds = [];
            $returnRouteSlugsById = [];
            while ($row = $returnResult->fetch_assoc()) {
                $slug = $routeIdsByDatabaseId[(int) $row['ma_tuyen_di']] ?? null;
                if ($slug === null) {
                    continue;
                }
                $routes[$slug]['return_route'] = [
                    'id' => (int) $row['ma_tuyen'],
                    'slug' => $row['slug'],
                    'name' => $row['ten_tuyen'],
                    'ghe' => (float) $row['gia_ve_co_ban'],
                    'giuong' => $row['gia_ve_giuong_nam'] === null
                        ? null
                        : (float) $row['gia_ve_giuong_nam'],
                    'khoi_hanh' => [],
                    'tram_dung' => [],
                ];
                $returnRouteIds[] = (int) $row['ma_tuyen'];
                $returnRouteSlugsById[(int) $row['ma_tuyen']] = $slug;
            }
            $returnStmt->close();

            if ($returnRouteIds) {
                $returnPlaceholders = implode(',', array_fill(0, count($returnRouteIds), '?'));
                $returnTimesStmt = $this->conn->prepare(
                    "SELECT ma_tuyen, TIME_FORMAT(gio_chay, '%H:%i') AS gio_chay
                     FROM gio_khoi_hanh_tuyen
                     WHERE ma_tuyen IN ($returnPlaceholders)
                     ORDER BY ma_tuyen, gio_chay"
                );
                $returnTimesStmt->bind_param(str_repeat('i', count($returnRouteIds)), ...$returnRouteIds);
                $returnTimesStmt->execute();
                $returnTimesResult = $returnTimesStmt->get_result();
                while ($row = $returnTimesResult->fetch_assoc()) {
                    $slug = $returnRouteSlugsById[(int) $row['ma_tuyen']] ?? null;
                    if ($slug !== null) {
                        $routes[$slug]['return_route']['khoi_hanh'][] = $row['gio_chay'];
                    }
                }
                $returnTimesStmt->close();
                foreach ($routes as &$route) {
                    if (!empty($route['return_route'])) {
                        $route['return_route']['khoi_hanh'] = self::REGULAR_DEPARTURE_TIMES;
                    }
                }
                unset($route);

                $returnStopsStmt = $this->conn->prepare(
                    "SELECT tt.ma_tuyen, tt.thu_tu, tt.thoi_gian_dung_phut, tt.ghi_chu,
                            tdc.ten_tram, tdc.dia_chi, tdc.tinh_thanh, tdc.vi_do, tdc.kinh_do, tdc.hinh_anh
                     FROM tuyen_tram_dung tt
                     INNER JOIN tram_dung_chan tdc ON tdc.ma_tram = tt.ma_tram
                     WHERE tt.ma_tuyen IN ($returnPlaceholders)
                       AND tdc.trang_thai = 'hoat_dong'
                     ORDER BY tt.ma_tuyen, tt.thu_tu"
                );
                $returnStopsStmt->bind_param(str_repeat('i', count($returnRouteIds)), ...$returnRouteIds);
                $returnStopsStmt->execute();
                $returnStopsResult = $returnStopsStmt->get_result();
                while ($row = $returnStopsResult->fetch_assoc()) {
                    $slug = $returnRouteSlugsById[(int) $row['ma_tuyen']] ?? null;
                    if ($slug === null) {
                        continue;
                    }
                    $routes[$slug]['return_route']['tram_dung'][] = [
                        'ten' => $row['ten_tram'],
                        'dia_chi' => $row['dia_chi'],
                        'tinh_thanh' => $row['tinh_thanh'],
                        'thu_tu' => (int) $row['thu_tu'],
                        'phut' => (int) $row['thoi_gian_dung_phut'],
                        'ghi_chu' => $row['ghi_chu'] ?? '',
                        'hinh_anh' => $row['hinh_anh'] ?? null,
                        'vi_do' => $row['vi_do'] === null ? null : (float) $row['vi_do'],
                        'kinh_do' => $row['kinh_do'] === null ? null : (float) $row['kinh_do'],
                    ];
                }
                $returnStopsStmt->close();
            }
        }

        return array_values($routes);
    }

    public function findRoute(string $slug, array $routes): ?array
    {
        foreach ($routes as $route) {
            if ($route['slug'] === $slug) {
                return $route;
            }
        }

        return null;
    }

    public function minPrice(string $type, array $routes): float
    {
        if (!in_array($type, ['ghe', 'giuong'], true)) {
            return 0;
        }

        $prices = array_filter(array_column($routes, $type), function ($price) {
            return $price !== null;
        });

        return $prices ? (float)min($prices) : 0;
    }
}
