<?php

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('dich_vu');

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $requestId = filter_var($_POST['request_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $nextStatus = admin_post_string('status', 20);
    if ($requestId === false || !admin_valid_enum($nextStatus, ['cho_xu_ly', 'da_lien_he', 'da_xac_nhan', 'da_huy'])) {
        $error = 'Yêu cầu cập nhật không hợp lệ.';
    } else {
        try {
            $conn->begin_transaction();
            $request = admin_fetch_one(
                'SELECT r.*, c.slug AS combo_slug, c.so_dem,
                        c.ma_khach_san_lien_ket,
                        outbound.slug AS outbound_slug, ret.slug AS return_slug,
                        h.ten_khach_san, h.dia_chi AS dia_chi_khach_san
                 FROM tour_combo_yeu_cau r
                 INNER JOIN tour_combo c ON c.ma_tour_combo = r.ma_tour_combo
                 INNER JOIN tour_du_lich tour ON tour.ma_tour = c.ma_tour
                 INNER JOIN khach_san_lien_ket h ON h.ma_khach_san_lien_ket = c.ma_khach_san_lien_ket
                 INNER JOIN tuyen_duong outbound ON outbound.slug = tour.slug_tuyen
                 INNER JOIN tuyen_khu_hoi pair ON pair.ma_tuyen_di = outbound.ma_tuyen
                 INNER JOIN tuyen_duong ret ON ret.ma_tuyen = pair.ma_tuyen_ve
                 WHERE r.ma_yeu_cau = ?
                 FOR UPDATE',
                'i',
                [(int) $requestId]
            );
            if (!$request) {
                throw new InvalidArgumentException('Không tìm thấy yêu cầu gói du lịch.');
            }

            $alreadyProvisioned = $request['trang_thai'] === 'da_xac_nhan'
                || str_contains((string) $request['ghi_chu'], 'Mã gói:')
                || str_contains((string) $request['ghi_chu'], 'Mã vé khứ hồi:');
            if ($nextStatus === 'da_xac_nhan' && !$alreadyProvisioned) {
                require_once __DIR__ . '/../../../../Website_Customer/backend/helpers/booking.php';
                require_once __DIR__ . '/../../../../Website_Customer/backend/models/DatVeModel.php';
                require_once __DIR__ . '/../../../../Website_Customer/backend/models/ThanhToanModel.php';

                $bookingModel = new DatVeModel($conn);
                $paymentModel = new ThanhToanModel($conn);
                $storedMethod = $paymentModel->phuongThucLuu('quay');
                $packageCode = 'PKG' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
                $packageTrips = [];
                $guestCount = (int) $request['so_khach'];
                $verifiedCustomerId = null;
                if ($request['ma_nguoi_dung'] !== null) {
                    $existingCustomer = admin_fetch_one(
                        "SELECT ma_nguoi_dung FROM nguoi_dung WHERE ma_nguoi_dung = ? AND trang_thai = 'hoat_dong'",
                        'i',
                        [(int) $request['ma_nguoi_dung']]
                    );
                    $verifiedCustomerId = $existingCustomer ? (int) $existingCustomer['ma_nguoi_dung'] : null;
                }
                $legs = [
                    ['slug' => (string) $request['outbound_slug'], 'date' => (string) $request['ngay_khoi_hanh'], 'label' => 'chiều đi'],
                    ['slug' => (string) $request['return_slug'], 'date' => date('Y-m-d', strtotime($request['ngay_khoi_hanh'] . ' +' . (int) $request['so_dem'] . ' days')), 'label' => 'chiều về'],
                ];
                $tourStaff = admin_fetch_all(
                    "SELECT nd.ho_ten, nd.so_dien_thoai
                     FROM nguoi_dung nd
                     INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
                     WHERE vt.ten_vai_tro = 'logistics' AND nd.trang_thai = 'hoat_dong'
                     ORDER BY nd.ma_nguoi_dung"
                );
                $assignedGuide = $tourStaff
                    ? $tourStaff[((int) $requestId - 1) % count($tourStaff)]
                    : null;
                $selectedVehicleType = str_contains((string) $request['ghi_chu'], 'Loại xe khách chọn: Giường nằm')
                    ? 'giuong'
                    : 'ghe';
                $selectedVehicleId = null;
                if (preg_match('/Xe khách chọn:\s*#(\d+)/u', (string) $request['ghi_chu'], $vehicleMatch)) {
                    $selectedVehicleId = (int) $vehicleMatch[1];
                }

                foreach ($legs as $leg) {
                    booking_ensure_rolling_schedule($conn, $leg['date'], 'tour');
                    $trips = $bookingModel->layDanhSachChuyenMoBan($leg['slug'], $leg['date'], 'tour');
                    $trip = null;
                    $fallbackTrip = null;
                    foreach ($trips as $candidate) {
                        if (($candidate['loai'] ?? '') === $selectedVehicleType) {
                            $candidateSeatInfo = $bookingModel->layThongTinChoNgoi(
                                $leg['slug'],
                                $leg['date'],
                                (string) $candidate['gio'],
                                $selectedVehicleType,
                                (int) $candidate['ma_chuyen'],
                                'tour'
                            );
                            if ((int) $candidateSeatInfo['so_ghe_con_trong'] >= $guestCount && $fallbackTrip === null) {
                                $fallbackTrip = $candidate;
                            }
                            if ($selectedVehicleId !== null) {
                                $candidateVehicle = admin_fetch_one(
                                    'SELECT ma_xe FROM chuyen_xe WHERE ma_chuyen = ?',
                                    'i',
                                    [(int) $candidate['ma_chuyen']]
                                );
                                if ($candidateVehicle && (int) $candidateVehicle['ma_xe'] === $selectedVehicleId) {
                                    if ((int) $candidateSeatInfo['so_ghe_con_trong'] >= $guestCount) {
                                        $trip = $candidate;
                                        break;
                                    }
                                }
                            } else {
                                if ((int) $candidateSeatInfo['so_ghe_con_trong'] >= $guestCount) {
                                    $trip = $candidate;
                                    break;
                                }
                            }
                        }
                    }
                    if ($trip === null && $fallbackTrip !== null) {
                        $trip = $fallbackTrip;
                    }
                    if (!$trip) {
                        $vehicleLabel = $selectedVehicleType === 'giuong' ? 'giường nằm' : 'ghế ngồi';
                        throw new InvalidArgumentException('Chưa có xe ' . $vehicleLabel . ' mở bán cho ' . $leg['label'] . ' ngày ' . date('d/m/Y', strtotime($leg['date'])) . '.');
                    }
                    $seatInfo = $bookingModel->layThongTinChoNgoi(
                        $leg['slug'],
                        $leg['date'],
                        (string) $trip['gio'],
                        $selectedVehicleType,
                        (int) $trip['ma_chuyen'],
                        'tour'
                    );
                    if ((int) $seatInfo['so_ghe_con_trong'] < $guestCount) {
                        throw new InvalidArgumentException('Xe ' . $leg['label'] . ' không còn đủ ' . $guestCount . ' chỗ cho ngày ' . date('d/m/Y', strtotime($leg['date'])) . '.');
                    }
                    $seatCodes = [];
                    foreach (booking_seat_decks($selectedVehicleType, (int) $seatInfo['suc_chua']) as $deck) {
                        foreach ($deck['seats'] as $seat) {
                            if (!in_array($seat['code'], $seatInfo['ghe_da_dat'], true)) {
                                $seatCodes[] = $seat['code'];
                            }
                            if (count($seatCodes) >= $guestCount) {
                                break 2;
                            }
                        }
                    }
                    if (count($seatCodes) !== $guestCount) {
                        throw new InvalidArgumentException('Không thể lấy đủ sơ đồ ghế cho ' . $leg['label'] . '.');
                    }

                    $tripDetails = admin_fetch_one(
                        'SELECT cx.ma_chuyen, cx.gio_khoi_hanh, x.bien_so, lx.ten_loai_xe,
                                nd.ho_ten AS ten_tai_xe, nd.so_dien_thoai AS sdt_tai_xe
                         FROM chuyen_xe cx
                         INNER JOIN xe x ON x.ma_xe = cx.ma_xe
                         INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
                         LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung = cx.ma_tai_xe
                         WHERE cx.ma_chuyen = ?',
                        'i',
                        [(int) $trip['ma_chuyen']]
                    ) ?: [];
                    $packageTrips[] = [
                        'trip_id' => (int) $trip['ma_chuyen'],
                        'trip' => $trip,
                        'trip_details' => $tripDetails,
                        'seat_codes' => $seatCodes,
                    ];
                }

                $packageTotal = (float) $request['tong_tien_tham_khao'];
                $firstTrip = $packageTrips[0]['trip_details'];
                $packageNote = 'Gói du lịch trọn gói · Yêu cầu #' . $requestId
                    . ' · Khách sạn ' . $request['ten_khach_san']
                    . ' · ' . $guestCount . ' khách'
                    . ' · Xe: ' . ($firstTrip['ten_loai_xe'] ?? '')
                    . ' · Biển số đi: ' . ($packageTrips[0]['trip_details']['bien_so'] ?? '')
                    . ' · Biển số về: ' . ($packageTrips[1]['trip_details']['bien_so'] ?? '')
                    . ' · Tài xế đi: ' . ($packageTrips[0]['trip_details']['ten_tai_xe'] ?? 'Chưa phân công')
                    . ' · SĐT tài xế đi: ' . ($packageTrips[0]['trip_details']['sdt_tai_xe'] ?? 'Chưa cập nhật')
                    . ' · Tài xế về: ' . ($packageTrips[1]['trip_details']['ten_tai_xe'] ?? 'Chưa phân công')
                    . ' · SĐT tài xế về: ' . ($packageTrips[1]['trip_details']['sdt_tai_xe'] ?? 'Chưa cập nhật')
                    . ' · Hướng dẫn viên: ' . ($assignedGuide['ho_ten'] ?? 'Chưa phân công')
                    . ' · SĐT hướng dẫn viên: ' . ($assignedGuide['so_dien_thoai'] ?? 'Chưa cập nhật');

                $bookingId = $bookingModel->taoDonDatVe(
                    $packageCode,
                    $verifiedCustomerId,
                    (string) $request['ho_ten'],
                    (string) $request['so_dien_thoai'],
                    (string) ($request['email'] ?? ''),
                    $packageTotal,
                    mb_substr($packageNote, 0, 5000, 'UTF-8')
                );
                admin_exec("UPDATE dat_ve SET trang_thai = 'da_xac_nhan' WHERE ma_dat_ve_id = ?", 'i', [$bookingId]);

                foreach ($packageTrips as $packageTrip) {
                    $ticketPrice = (float) $packageTrip['trip']['gia_ve'];
                    foreach ($packageTrip['seat_codes'] as $seatCode) {
                        $seatId = $bookingModel->layHoacTaoMaGhe((int) $packageTrip['trip_id'], $seatCode);
                        $bookingModel->taoChiTietVe($bookingId, (int) $packageTrip['trip_id'], $seatId, $ticketPrice);
                    }
                    admin_exec("UPDATE chi_tiet_ve SET trang_thai = 'da_xac_nhan' WHERE ma_dat_ve_id = ? AND ma_chuyen = ?", 'ii', [$bookingId, (int) $packageTrip['trip_id']]);
                    $bookingModel->capNhatTrangThaiChoNgoi((int) $packageTrip['trip_id']);
                }

                $paymentModel->taoThanhToan(
                    $bookingId,
                    'TN-' . $packageCode . '-' . date('YmdHis'),
                    $storedMethod,
                    $packageTotal,
                    'Thanh toán một lần cho gói du lịch - yêu cầu #' . $requestId
                );

                require_once __DIR__ . '/../../../../Website_Customer/backend/models/DichVuModel.php';
                $hotelService = admin_fetch_one(
                    "SELECT ma_dich_vu FROM dich_vu
                     WHERE loai_dich_vu = 'khach_san' AND trang_thai = 'hoat_dong'
                     ORDER BY ma_dich_vu LIMIT 1"
                );
                if (!$hotelService) {
                    throw new InvalidArgumentException('Dịch vụ tư vấn khách sạn chưa được kích hoạt.');
                }
                $hotelOrderCode = 'DKS-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));
                $hotelCheckin = date('Y-m-d', strtotime($request['ngay_khoi_hanh']));
                $hotelNote = 'Yêu cầu tư vấn khách sạn kèm đơn vé ' . $packageCode . ' (gói du lịch)'
                    . ' · Nhận phòng: ' . date('d/m/Y', strtotime($hotelCheckin))
                    . ' · Số đêm: ' . (int) $request['so_dem']
                    . ' · Số khách: ' . $guestCount;
                $serviceModel = new DichVuModel($conn);
                $serviceModel->taoDonDatDichVu(
                    $hotelOrderCode,
                    $verifiedCustomerId,
                    (int) $hotelService['ma_dich_vu'],
                    (string) $request['ho_ten'],
                    (string) $request['so_dien_thoai'],
                    $hotelCheckin . ' 00:00:00',
                    $guestCount,
                    0.0,
                    (string) ($request['dia_chi_khach_san'] ?? ''),
                    '',
                    $hotelNote,
                    (int) $request['ma_khach_san_lien_ket']
                );

                $newNote = trim((string) $request['ghi_chu'])
                    . ' | Mã gói: ' . $packageCode
                    . ' | Thanh toán một lần: ' . admin_money($packageTotal);
                admin_exec(
                    'UPDATE tour_combo_yeu_cau SET trang_thai = ?, ghi_chu = ? WHERE ma_yeu_cau = ?',
                    'ssi',
                    [$nextStatus, mb_substr($newNote, 0, 5000, 'UTF-8'), (int) $requestId]
                );

                $customerId = (int) ($verifiedCustomerId ?? 0);
                $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
                if ($customerId > 0 && $notificationTable && $notificationTable->num_rows > 0) {
                    $notificationStmt = $conn->prepare(
                        "INSERT INTO thong_bao_khach_hang
                         (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                         VALUES (?, 'thanh_toan', 'Gói du lịch đã được xác nhận',
                                 ?, 'TaiKhoan.php?tab=ve')"
                    );
                    $notificationContent = mb_substr(
                        'Gói du lịch đã xác nhận. Mã gói ' . $packageCode
                        . ' thanh toán một lần ' . admin_money($packageTotal) . '. '
                        . 'Đơn tư vấn khách sạn ' . $hotelOrderCode . ' đã được tạo.',
                        0,
                        500,
                        'UTF-8'
                    );
                    $notificationStmt->bind_param('is', $customerId, $notificationContent);
                    $notificationStmt->execute();
                    $notificationStmt->close();
                }
            } else {
                admin_exec(
                    'UPDATE tour_combo_yeu_cau SET trang_thai = ? WHERE ma_yeu_cau = ?',
                    'si',
                    [$nextStatus, (int) $requestId]
                );
            }
            $conn->commit();
            admin_log('tour_combo_request.status', 'tour_combo_yeu_cau', (int) $requestId, $request['trang_thai'] . ' → ' . $nextStatus);
            admin_flash('success', 'Đã cập nhật trạng thái yêu cầu gói du lịch.');
            admin_redirect('tour-combo-requests.php');
        } catch (InvalidArgumentException $exception) {
            if (isset($conn) && $conn instanceof mysqli) {
                $conn->rollback();
            }
            $error = $exception->getMessage();
        } catch (Throwable $exception) {
            if (isset($conn) && $conn instanceof mysqli) {
                $conn->rollback();
            }
            error_log('Tour combo request update failed: ' . $exception->getMessage());
            $error = 'Không thể cập nhật yêu cầu lúc này.';
        }
    }
}

$requests = admin_fetch_all(
    'SELECT r.ma_yeu_cau, r.ho_ten, r.so_dien_thoai, r.email, r.ngay_khoi_hanh,
            r.so_khach, r.so_dem, r.tong_tien_tham_khao, r.ghi_chu, r.trang_thai, r.ngay_tao,
            c.slug AS combo_slug, t.ten_tour, h.ten_khach_san, h.tinh_thanh
     FROM tour_combo_yeu_cau r
     INNER JOIN tour_combo c ON c.ma_tour_combo = r.ma_tour_combo
     INNER JOIN tour_du_lich t ON t.ma_tour = c.ma_tour
     INNER JOIN khach_san_lien_ket h ON h.ma_khach_san_lien_ket = c.ma_khach_san_lien_ket
     ORDER BY FIELD(r.trang_thai, "cho_xu_ly", "da_lien_he", "da_xac_nhan", "da_huy"), r.ngay_tao DESC'
);

$statusLabels = [
    'cho_xu_ly' => 'Chờ xử lý',
    'da_lien_he' => 'Đã liên hệ',
    'da_xac_nhan' => 'Đã xác nhận',
    'da_huy' => 'Đã hủy',
];
$activePage = 'tour-combo-requests';
$pageTitle = 'Yêu cầu gói du lịch';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Yêu cầu tư vấn gói du lịch</h2><p class="muted">Theo dõi yêu cầu xe khứ hồi và khách sạn; mọi giá hiển thị là ước tính cho tới khi nhân viên xác nhận.</p></div>
    <a class="button button-light" href="<?= admin_e(admin_project_url('Website_Customer/pages/TourCombo.php')) ?>">Mở trang gói du lịch</a>
</div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card">
    <div class="card-head"><h2>Danh sách yêu cầu</h2><span class="status"><?= count($requests) ?> yêu cầu</span></div>
    <div class="table-wrap">
        <table>
            <thead>
            <tr><th>Khách hàng</th><th>Combo</th><th>Ngày đi</th><th>Khách / đêm</th><th>Ước tính</th><th>Trạng thái</th><th>Thao tác</th></tr>
            </thead>
            <tbody>
            <?php if (!$requests): ?><tr><td colspan="7" class="empty-state">Chưa có yêu cầu gói du lịch nào.</td></tr><?php endif; ?>
            <?php foreach ($requests as $request): ?>
                <tr>
                    <td>
                        <strong><?= admin_e($request['ho_ten']) ?></strong><br>
                        <a href="tel:<?= admin_e(preg_replace('/\D/', '', $request['so_dien_thoai'])) ?>"><?= admin_e($request['so_dien_thoai']) ?></a>
                        <?php if (!empty($request['email'])): ?><br><a href="mailto:<?= admin_e($request['email']) ?>"><?= admin_e($request['email']) ?></a><?php endif; ?>
                        <?php if (!empty($request['ghi_chu'])): ?><br><span class="muted small"><?= admin_e($request['ghi_chu']) ?></span><?php endif; ?>
                    </td>
                    <td>
                        <strong><?= admin_e($request['ten_tour']) ?></strong><br>
                        <span class="muted small"><?= admin_e($request['ten_khach_san']) ?> · <?= admin_e($request['tinh_thanh']) ?></span>
                    </td>
                    <td><?= admin_e(date('d/m/Y', strtotime($request['ngay_khoi_hanh']))) ?></td>
                    <td><?= (int) $request['so_khach'] ?> khách · <?= (int) $request['so_dem'] ?> đêm</td>
                    <td><?= admin_e(number_format((float) $request['tong_tien_tham_khao'], 0, ',', '.')) ?> ₫<br><span class="muted small">Giá tham khảo</span></td>
                    <td><span class="status"><?= admin_e($statusLabels[$request['trang_thai']] ?? $request['trang_thai']) ?></span></td>
                    <td>
                        <form method="post" class="inline-form">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                            <input type="hidden" name="request_id" value="<?= (int) $request['ma_yeu_cau'] ?>">
                            <select id="comboStatus<?= (int) $request['ma_yeu_cau'] ?>" name="status" aria-label="Trạng thái yêu cầu #<?= (int) $request['ma_yeu_cau'] ?>">
                                <?php foreach ($statusLabels as $status => $label): ?>
                                    <option value="<?= admin_e($status) ?>" <?= $request['trang_thai'] === $status ? 'selected' : '' ?>><?= admin_e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                            <button class="button button-light button-small" type="submit">Lưu</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
