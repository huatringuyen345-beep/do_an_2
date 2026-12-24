<?php
/*
 * DatVeModel.php
 * Model quan ly don dat ve va giao dich thanh toan
 */

require_once __DIR__ . '/../helpers/booking.php';

class DatVeModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function layDanhSachChuyenMoBan(string $routeSlug, string $travelDate, string $fleetGroup = 'thuong'): array
    {
        booking_ensure_rolling_schedule($this->conn, $travelDate, $fleetGroup, $routeSlug);
        $dateStart = $travelDate . ' 00:00:00';
        $dateEnd = date('Y-m-d 00:00:00', strtotime($travelDate . ' +1 day'));
        $routeKindCondition = $fleetGroup === 'tour'
            ? "AND td.nhom_tuyen = 'Du lịch'"
            : "AND (td.nhom_tuyen IS NULL OR td.nhom_tuyen <> 'Du lịch')";
        $stmt = $this->conn->prepare(
            "SELECT cx.ma_chuyen, TIME_FORMAT(cx.gio_khoi_hanh, '%H:%i') AS gio_khoi_hanh,
                    cx.gia_ve, lx.ten_loai_xe, lx.so_ghe AS suc_chua,
                    CASE
                        WHEN LOWER(lx.ten_loai_xe) LIKE '%ghế%' OR LOWER(lx.ten_loai_xe) LIKE '%limousine%' THEN 'ghe'
                        WHEN LOWER(lx.ten_loai_xe) LIKE '%giường%' OR LOWER(lx.ten_loai_xe) LIKE '%phòng%' THEN 'giuong'
                        ELSE ''
                    END AS loai,
                    lx.so_ghe - COUNT(ct.ma_chi_tiet_ve) AS so_ghe_con_trong
             FROM chuyen_xe cx
             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             LEFT JOIN chi_tiet_ve ct
                ON ct.ma_chuyen = cx.ma_chuyen
               AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')
             WHERE td.slug = ?
               AND x.nhom_phan_bo = ?
               AND td.trang_thai = 'hoat_dong'
               AND cx.trang_thai = 'mo_ban'
               AND cx.gio_khoi_hanh >= ?
               AND cx.gio_khoi_hanh < ?
               AND cx.gio_khoi_hanh > CURRENT_TIMESTAMP "
            . $routeKindCondition
            . booking_saleable_vehicle_condition()
            . "
               AND (
                    LOWER(lx.ten_loai_xe) LIKE '%ghế%'
                    OR LOWER(lx.ten_loai_xe) LIKE '%limousine%'
                    OR LOWER(lx.ten_loai_xe) LIKE '%giường%'
                    OR LOWER(lx.ten_loai_xe) LIKE '%phòng%'
               )
             GROUP BY cx.ma_chuyen, cx.gio_khoi_hanh, cx.gia_ve, lx.ten_loai_xe, lx.so_ghe
             HAVING COUNT(ct.ma_chi_tiet_ve) < lx.so_ghe
             ORDER BY cx.gio_khoi_hanh, cx.ma_chuyen"
        );
        $stmt->bind_param('ssss', $routeSlug, $fleetGroup, $dateStart, $dateEnd);
        $stmt->execute();
        $result = $stmt->get_result();
        $trips = [];
        while ($row = $result->fetch_assoc()) {
            $trips[] = [
                'ma_chuyen' => (int)$row['ma_chuyen'],
                'ngay' => date('d/m/Y', strtotime($travelDate)),
                'gio' => $row['gio_khoi_hanh'],
                'gia_ve' => (float)$row['gia_ve'],
                'ten_loai_xe' => $row['ten_loai_xe'],
                'loai' => $row['loai'],
                'suc_chua' => (int)$row['suc_chua'],
                'so_ghe_con_trong' => max(0, (int)$row['so_ghe_con_trong']),
            ];
        }
        $stmt->close();

        return $trips;
    }

    public function layDanhSachChuyenMoBanMienNam(string $travelDate): array
    {
        booking_ensure_rolling_schedule($this->conn, $travelDate, 'thuong');
        $dateStart = $travelDate . ' 00:00:00';
        $dateEnd = date('Y-m-d 00:00:00', strtotime($travelDate . ' +1 day'));
        $stmt = $this->conn->prepare(
            "SELECT cx.ma_chuyen, td.slug, td.ten_tuyen, td.thoi_gian_phut,
                    diem_di.tinh_thanh AS diem_di, diem_den.tinh_thanh AS diem_den,
                    DATE_FORMAT(cx.gio_khoi_hanh, '%d/%m/%Y') AS ngay,
                    TIME_FORMAT(cx.gio_khoi_hanh, '%H:%i') AS gio_khoi_hanh,
                    cx.gia_ve, lx.ten_loai_xe, lx.so_ghe AS suc_chua,
                   CASE
                       WHEN LOWER(lx.ten_loai_xe) LIKE '%ghế%' OR LOWER(lx.ten_loai_xe) LIKE '%limousine%' THEN 'ghe'
                       WHEN LOWER(lx.ten_loai_xe) LIKE '%giường%' OR LOWER(lx.ten_loai_xe) LIKE '%phòng%' THEN 'giuong'
                       ELSE ''
                   END AS loai,
                    lx.so_ghe - COUNT(ct.ma_chi_tiet_ve) AS so_ghe_con_trong
             FROM chuyen_xe cx
             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
             INNER JOIN diem_dung diem_di ON diem_di.ma_diem_dung = td.ma_diem_di
             INNER JOIN diem_dung diem_den ON diem_den.ma_diem_dung = td.ma_diem_den
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             LEFT JOIN chi_tiet_ve ct
                ON ct.ma_chuyen = cx.ma_chuyen
               AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')
             WHERE (td.nhom_tuyen IS NULL OR td.nhom_tuyen <> 'Du lịch')
               AND x.nhom_phan_bo = 'thuong'
               AND td.trang_thai = 'hoat_dong'
               AND cx.trang_thai = 'mo_ban'
               AND cx.gio_khoi_hanh >= ?
               AND cx.gio_khoi_hanh < ?
               AND cx.gio_khoi_hanh > CURRENT_TIMESTAMP
               "
            . booking_saleable_vehicle_condition()
            . "
             GROUP BY cx.ma_chuyen, td.slug, td.ten_tuyen, td.thoi_gian_phut,
                      diem_di.tinh_thanh, diem_den.tinh_thanh, cx.gio_khoi_hanh,
                      cx.gia_ve, lx.ten_loai_xe, lx.so_ghe
             HAVING COUNT(ct.ma_chi_tiet_ve) < lx.so_ghe
             ORDER BY cx.gio_khoi_hanh, td.ten_tuyen, cx.ma_chuyen"
        );
        $stmt->bind_param('ss', $dateStart, $dateEnd);
        $stmt->execute();
        $result = $stmt->get_result();
        $trips = [];
        while ($row = $result->fetch_assoc()) {
            $trips[] = [
                'ma_chuyen' => (int)$row['ma_chuyen'],
                'slug' => $row['slug'],
                'ten_tuyen' => $row['ten_tuyen'],
                'thoi_gian_phut' => (int)$row['thoi_gian_phut'],
                'diem_di' => $row['diem_di'],
                'diem_den' => $row['diem_den'],
                'ngay' => $row['ngay'],
                'gio' => $row['gio_khoi_hanh'],
                'gia_ve' => (float)$row['gia_ve'],
                'ten_loai_xe' => $row['ten_loai_xe'],
                'loai' => $row['loai'],
                'suc_chua' => (int)$row['suc_chua'],
                'so_ghe_con_trong' => max(0, (int)$row['so_ghe_con_trong']),
            ];
        }
        $stmt->close();

        return $trips;
    }

    /**
     * Tao mot don dat ve moi
     */
    public function taoDonDatVe(
        string $bookingCode,
        ?int $userId,
        string $customerName,
        string $customerPhoneNumber,
        string $customerEmail,
        float $totalAmount,
        string $noteText,
        ?int $promotionId = null,
        float $discountAmount = 0.0
    ): int {
        $stmt = $this->conn->prepare(
            "INSERT INTO dat_ve
             (ma_dat_ve, ma_nguoi_dung, ma_khuyen_mai_id, ten_khach_hang, sdt_khach_hang,
              email_khach_hang, tong_tien, tien_giam, thanh_tien, trang_thai, ghi_chu)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'cho_xac_nhan', ?)"
        );
        $payableAmount = max(0, $totalAmount - $discountAmount);
        $stmt->bind_param(
            'siisssddds',
            $bookingCode,
            $userId,
            $promotionId,
            $customerName,
            $customerPhoneNumber,
            $customerEmail,
            $totalAmount,
            $discountAmount,
            $payableAmount,
            $noteText
        );
        $stmt->execute();
        $id = (int)$this->conn->insert_id;
        $stmt->close();

        return $id;
    }

    public function layThongTinChoNgoi(
        string $routeSlug,
        string $travelDate,
        string $requestedDepartureTime,
        string $selectedType,
        ?int $tripId = null,
        string $fleetGroup = 'thuong'
    ): array
    {
        $departureTime = $travelDate . ' ' . $requestedDepartureTime . ':00';
        $dateStart = $travelDate . ' 00:00:00';
        $dateEnd = date('Y-m-d 00:00:00', strtotime($travelDate . ' +1 day'));
        $tripFilter = $tripId === null
            ? ' AND cx.gio_khoi_hanh = ?'
            : ' AND cx.ma_chuyen = ? AND cx.gio_khoi_hanh >= ? AND cx.gio_khoi_hanh < ?';
        $routeKindCondition = $fleetGroup === 'tour'
            ? "AND td.nhom_tuyen = 'Du lịch'"
            : "AND (td.nhom_tuyen IS NULL OR td.nhom_tuyen <> 'Du lịch')";
        $stmt = $this->conn->prepare(
            "SELECT cx.ma_chuyen, cx.trang_thai, lx.so_ghe AS suc_chua
             FROM chuyen_xe cx
             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             WHERE td.slug = ?
               AND x.nhom_phan_bo = ?
               AND cx.trang_thai IN ('mo_ban', 'het_cho')
               AND cx.gio_khoi_hanh > CURRENT_TIMESTAMP
               AND td.trang_thai = 'hoat_dong' "
            . $routeKindCondition
            . booking_saleable_vehicle_condition()
            . "
               AND ((? = 'ghe' AND (LOWER(lx.ten_loai_xe) LIKE '%ghế%' OR LOWER(lx.ten_loai_xe) LIKE '%limousine%'))
                    OR (? = 'giuong' AND (LOWER(lx.ten_loai_xe) LIKE '%giường%' OR LOWER(lx.ten_loai_xe) LIKE '%phòng%')))" . $tripFilter . "
             ORDER BY cx.ma_chuyen
             LIMIT 1"
        );
        if ($tripId === null) {
            $stmt->bind_param('sssss', $routeSlug, $fleetGroup, $selectedType, $selectedType, $departureTime);
        } else {
            $stmt->bind_param('ssissss', $routeSlug, $fleetGroup, $selectedType, $selectedType, $tripId, $dateStart, $dateEnd);
        }
        $stmt->execute();
        $trip = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$trip) {
            return [
                'ma_chuyen' => null,
                'trang_thai' => 'chua_len_lich',
                'suc_chua' => 0,
                'so_ghe_da_dat' => 0,
                'so_ghe_con_trong' => 0,
                'ghe_da_dat' => [],
            ];
        }

        $tripId = (int)$trip['ma_chuyen'];
        $capacity = (int)$trip['suc_chua'];
        $taken = $this->layMaGheDaDat($tripId);

        return [
            'ma_chuyen' => $tripId,
            'trang_thai' => $trip['trang_thai'],
            'suc_chua' => $capacity,
            'so_ghe_da_dat' => count($taken),
            'so_ghe_con_trong' => max(0, $capacity - count($taken)),
            'ghe_da_dat' => $taken,
        ];
    }

    private function layMaGheDaDat(int $tripId, bool $lock = false): array
    {
        $stmt = $this->conn->prepare(
            "SELECT gx.so_ghe
             FROM chi_tiet_ve ct
             INNER JOIN ghe_xe gx ON gx.ma_ghe = ct.ma_ghe
             WHERE ct.ma_chuyen = ? AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')
             ORDER BY gx.so_ghe" . ($lock ? ' FOR UPDATE' : '')
        );
        $stmt->bind_param('i', $tripId);
        $stmt->execute();
        $result = $stmt->get_result();
        $seats = [];
        while ($row = $result->fetch_assoc()) {
            $seats[] = $row['so_ghe'];
        }
        $stmt->close();

        return $seats;
    }

    public function kiemTraChoNgoiTrong(int $tripId, array $seatCodes): int
    {
        $stmt = $this->conn->prepare(
            'SELECT cx.trang_thai, lx.so_ghe AS suc_chua
             FROM chuyen_xe cx
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             WHERE cx.ma_chuyen = ?
             FOR UPDATE'
        );
        $stmt->bind_param('i', $tripId);
        $stmt->execute();
        $trip = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$trip) {
            throw new RuntimeException('Không tìm thấy chuyến xe.');
        }
        if ($trip['trang_thai'] !== 'mo_ban') {
            throw new DomainException('Chuyến xe không còn mở bán.');
        }

        $taken = $this->layMaGheDaDat($tripId, true);
        if (array_intersect($seatCodes, $taken)) {
            throw new DomainException('Một hoặc nhiều ghế vừa được khách khác đặt. Vui lòng chọn lại.');
        }
        $capacity = (int)$trip['suc_chua'];
        if (count($taken) + count($seatCodes) > $capacity) {
            throw new DomainException('Chuyến xe không còn đủ chỗ. Vui lòng tải lại sơ đồ ghế.');
        }

        return $capacity;
    }

    public function capNhatTrangThaiChoNgoi(int $tripId): void
    {
        $stmt = $this->conn->prepare(
            'SELECT cx.trang_thai, lx.so_ghe AS suc_chua
             FROM chuyen_xe cx
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             WHERE cx.ma_chuyen = ?'
        );
        $stmt->bind_param('i', $tripId);
        $stmt->execute();
        $trip = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$trip) {
            throw new RuntimeException('Không tìm thấy chuyến xe để cập nhật tình trạng chỗ.');
        }

        $stmt = $this->conn->prepare(
            "SELECT COUNT(DISTINCT ct.ma_ghe) AS so_ghe_da_dat
             FROM chi_tiet_ve ct
             WHERE ct.ma_chuyen = ? AND ct.trang_thai IN ('giu_cho', 'da_xac_nhan')"
        );
        $stmt->bind_param('i', $tripId);
        $stmt->execute();
        $booked = (int)$stmt->get_result()->fetch_assoc()['so_ghe_da_dat'];
        $stmt->close();

        $currentStatus = $trip['trang_thai'];
        $nextStatus = $currentStatus;
        if ($booked >= (int)$trip['suc_chua']) {
            $nextStatus = 'het_cho';
        } elseif ($currentStatus === 'het_cho') {
            $nextStatus = 'mo_ban';
        }
        if ($nextStatus !== $currentStatus) {
            $stmt = $this->conn->prepare('UPDATE chuyen_xe SET trang_thai = ? WHERE ma_chuyen = ?');
            $stmt->bind_param('si', $nextStatus, $tripId);
            $stmt->execute();
            $stmt->close();
        }
    }

    public function timChuyenDatVe(
        int $tripId,
        string $routeSlug,
        string $travelDate,
        string $expectedDepartureTime,
        string $selectedType
    ): ?array
    {
        $dateStart = $travelDate . ' 00:00:00';
        $dateEnd = date('Y-m-d 00:00:00', strtotime($travelDate . ' +1 day'));
        $stmt = $this->conn->prepare(
            "SELECT cx.ma_chuyen, cx.gio_khoi_hanh, cx.gia_ve, cx.trang_thai
             FROM chuyen_xe cx
             INNER JOIN tuyen_duong td ON td.ma_tuyen = cx.ma_tuyen
             INNER JOIN xe x ON x.ma_xe = cx.ma_xe
             INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
             WHERE cx.ma_chuyen = ?
               AND x.nhom_phan_bo = 'thuong'
               AND td.slug = ?
               AND td.trang_thai = 'hoat_dong'
               AND (td.nhom_tuyen IS NULL OR td.nhom_tuyen <> 'Du lịch')
               AND x.trang_thai = 'hoat_dong'
               AND cx.gio_khoi_hanh >= ?
               AND cx.gio_khoi_hanh < ?
               AND cx.gio_khoi_hanh > CURRENT_TIMESTAMP
               AND cx.trang_thai = 'mo_ban'
               AND TIME_FORMAT(cx.gio_khoi_hanh, '%H:%i') = ?
               AND ((? = 'ghe' AND (LOWER(lx.ten_loai_xe) LIKE '%ghế%' OR LOWER(lx.ten_loai_xe) LIKE '%limousine%'))
                    OR (? = 'giuong' AND (LOWER(lx.ten_loai_xe) LIKE '%giường%' OR LOWER(lx.ten_loai_xe) LIKE '%phòng%')))
             " . booking_saleable_vehicle_condition() . "
             LIMIT 1
             FOR UPDATE"
        );
        $stmt->bind_param(
            'issssss',
            $tripId,
            $routeSlug,
            $dateStart,
            $dateEnd,
            $expectedDepartureTime,
            $selectedType,
            $selectedType
        );
        $stmt->execute();
        $trip = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $trip ?: null;
    }

    public function layHoacTaoMaGhe(int $tripId, string $seatCode): int
    {
        $stmt = $this->conn->prepare(
            "SELECT x.ma_xe FROM chuyen_xe cx INNER JOIN xe x ON x.ma_xe = cx.ma_xe WHERE cx.ma_chuyen = ?"
        );
        $stmt->bind_param('i', $tripId);
        $stmt->execute();
        $trip = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$trip) {
            throw new RuntimeException('Không tìm thấy chuyến xe.');
        }

        $vehicleId = (int) $trip['ma_xe'];
        $stmt = $this->conn->prepare('SELECT ma_ghe FROM ghe_xe WHERE ma_xe = ? AND so_ghe = ? LIMIT 1');
        $stmt->bind_param('is', $vehicleId, $seatCode);
        $stmt->execute();
        $seat = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if ($seat) {
            return (int) $seat['ma_ghe'];
        }

        $floor = str_starts_with($seatCode, 'T') ? 2 : 1;
        $stmt = $this->conn->prepare('INSERT INTO ghe_xe (ma_xe, so_ghe, tang) VALUES (?, ?, ?)');
        $stmt->bind_param('isi', $vehicleId, $seatCode, $floor);
        $stmt->execute();
        $seatId = (int) $this->conn->insert_id;
        $stmt->close();
        return $seatId;
    }

    public function taoChiTietVe(int $bookingId, int $tripId, int $seatId, float $ticketPrice): void
    {
        $status = 'giu_cho';
        $stmt = $this->conn->prepare(
            'INSERT INTO chi_tiet_ve (ma_dat_ve_id, ma_chuyen, ma_ghe, gia_ve, trang_thai)
             VALUES (?, ?, ?, ?, ?)'
        );
        $stmt->bind_param('iiids', $bookingId, $tripId, $seatId, $ticketPrice, $status);
        $stmt->execute();
        $stmt->close();
    }

    /**
     * Tim don dat ve theo ma dat ve (kem thong tin thanh toan)
     */
    public function timDonTheoMa(string $bookingCode): ?array
    {
        $stmt = $this->conn->prepare(
            "SELECT d.ma_dat_ve_id, d.ma_dat_ve, d.ma_nguoi_dung, d.ten_khach_hang, d.sdt_khach_hang,
                    d.email_khach_hang, d.tong_tien, d.thanh_tien, d.trang_thai, d.trang_thai AS trang_thai_don,
                    d.ghi_chu, d.ngay_dat,
                    t.ma_thanh_toan, t.ma_giao_dich, t.phuong_thuc, t.trang_thai AS payment_status,
                    t.trang_thai AS trang_thai_thanh_toan, t.so_tien, t.ghi_chu, t.ghi_chu AS ghi_chu_thanh_toan,
                    t.thoi_gian AS ngay_thanh_toan
             FROM dat_ve d
             LEFT JOIN thanh_toan t ON t.ma_dat_ve_id = d.ma_dat_ve_id
             WHERE d.ma_dat_ve = ?
             ORDER BY t.ma_thanh_toan DESC
             LIMIT 1"
        );
        $stmt->bind_param('s', $bookingCode);
        $stmt->execute();
        $order = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $order ?: null;
    }

    /**
     * Lay lich su dat ve theo ma nguoi dung.
     */
    public function layLichSuTheoUser(int $userId): array
    {
        $stmt = $this->conn->prepare(
            'SELECT ma_dat_ve_id, ma_dat_ve, ten_khach_hang, sdt_khach_hang, email_khach_hang,
                    tong_tien, thanh_tien, trang_thai, ghi_chu, ngay_dat
             FROM dat_ve
             WHERE ma_nguoi_dung = ?
             ORDER BY ngay_dat DESC, ma_dat_ve_id DESC'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $result;
    }

    /**
     * Cap nhat trang thai don dat ve
     */
    public function capNhatTrangThaiDon(int $bookingRecordId, string $statusValue): bool
    {
        $stmt = $this->conn->prepare('UPDATE dat_ve SET trang_thai = ? WHERE ma_dat_ve_id = ?');
        $stmt->bind_param('si', $statusValue, $bookingRecordId);
        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }

}
