<?php
/*
 * DichVuModel.php
 * Model quan ly dich vu van chuyen hang hoa, trung chuyen va don dat dich vu
 */

class DichVuModel
{
    private mysqli $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    /**
     * Lay danh sach tat ca cac dich vu dang hoat dong
     */
    public function layDanhSachDichVuHoatDong(): array
    {
        $stmt = $this->conn->prepare(
            "SELECT ma_dich_vu, ten_dich_vu, loai_dich_vu, mo_ta, gia_tham_khao
             FROM dich_vu
             WHERE trang_thai = 'hoat_dong'
             ORDER BY ma_dich_vu"
        );
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $result;
    }

    /**
     * Lay danh sach cac dich vu dang hoat dong loc theo danh sach phan loai
     */
    public function layDanhSachTheoLoai(array $serviceTypes): array
    {
        if (empty($serviceTypes)) {
            return $this->layDanhSachDichVuHoatDong();
        }

        $placeholders = implode(',', array_fill(0, count($serviceTypes), '?'));
        $types = str_repeat('s', count($serviceTypes));

        $stmt = $this->conn->prepare(
            "SELECT ma_dich_vu, ten_dich_vu, loai_dich_vu, gia_tham_khao, mo_ta
             FROM dich_vu
             WHERE trang_thai = 'hoat_dong' AND loai_dich_vu IN ($placeholders)
             ORDER BY ma_dich_vu"
        );
        $stmt->bind_param($types, ...$serviceTypes);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $result;
    }

    /**
     * Tim mot dich vu cu the theo ID, co the loc theo phan loai cho phep
     */
    public function timDichVuTheoId(int $serviceRecordId, array $permittedServiceTypes = []): ?array
    {
        if (!empty($permittedServiceTypes)) {
            $placeholders = implode(',', array_fill(0, count($permittedServiceTypes), '?'));
            $types = 'i' . str_repeat('s', count($permittedServiceTypes));
            $params = array_merge([$serviceRecordId], $permittedServiceTypes);

            $stmt = $this->conn->prepare(
                "SELECT ma_dich_vu, ten_dich_vu, loai_dich_vu, gia_tham_khao, mo_ta
                 FROM dich_vu
                 WHERE ma_dich_vu = ? AND trang_thai = 'hoat_dong' AND loai_dich_vu IN ($placeholders)
                 LIMIT 1"
            );
            $stmt->bind_param($types, ...$params);
        } else {
            $stmt = $this->conn->prepare(
                'SELECT ma_dich_vu, ten_dich_vu, loai_dich_vu, gia_tham_khao, mo_ta
                 FROM dich_vu
                 WHERE ma_dich_vu = ? AND trang_thai = "hoat_dong"
                 LIMIT 1'
            );
            $stmt->bind_param('i', $serviceRecordId);
        }

        $stmt->execute();
        $service = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $service ?: null;
    }

    /**
     * Tao don dat dich vu moi
     */
    public function taoDonDatDichVu(
        string $serviceOrderCode,
        ?int $userId,
        int $serviceRecordId,
        string $personFullName,
        string $phoneNumber,
        string $serviceDate,
        int $quantity,
        float $totalAmount,
        string $pickupAddress,
        string $deliveryAddress,
        string $noteText,
        ?int $hotelPartnerId = null
    ): int {
        $stmt = $this->conn->prepare(
            'INSERT INTO dat_dich_vu (ma_dat_dich_vu, ma_nguoi_dung, ma_dich_vu, ma_khach_san_lien_ket, ho_ten, so_dien_thoai, ngay_su_dung, so_luong, tong_tien, dia_chi_don, dia_chi_nhan, trang_thai, ghi_chu)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "cho_xu_ly", ?)'
        );
        $stmt->bind_param('siiisssidsss', $serviceOrderCode, $userId, $serviceRecordId, $hotelPartnerId, $personFullName, $phoneNumber, $serviceDate, $quantity, $totalAmount, $pickupAddress, $deliveryAddress, $noteText);
        $stmt->execute();
        $id = (int)$this->conn->insert_id;
        $stmt->close();

        return $id;
    }

    /**
     * Tao chi tiet kien hang van chuyen
     */
    public function taoChiTietHang(
        int $serviceOrderId,
        string $senderName,
        string $senderPhoneNumber,
        string $recipientName,
        string $recipientPhoneNumber,
        string $cargoType,
        string $cargoDescription,
        float $cargoWeightKg,
        float $declaredValue,
        string $shipmentTrackingCode
    ): bool {
        $stmt = $this->conn->prepare(
            'INSERT INTO chi_tiet_hang (ma_dat_dich_vu_id, ten_nguoi_gui, sdt_nguoi_gui, ten_nguoi_nhan, sdt_nguoi_nhan, loai_hang, mo_ta_hang, khoi_luong_kg, gia_tri_khai_bao, ma_van_don, trang_thai_van_don)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "cho_lay_hang")'
        );
        $stmt->bind_param('issssssdds', $serviceOrderId, $senderName, $senderPhoneNumber, $recipientName, $recipientPhoneNumber, $cargoType, $cargoDescription, $cargoWeightKg, $declaredValue, $shipmentTrackingCode);
        $success = $stmt->execute();
        $stmt->close();

        return $success;
    }
}
