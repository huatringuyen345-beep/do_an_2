<?php
/*
 * Nghiệp vụ dịch vụ/logistics: tra cứu đơn dịch vụ và cập nhật trạng thái xử lý,
 * bao gồm trạng thái vận đơn khi có chi tiết hàng hóa.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('dich_vu');

$serviceStatuses = ['cho_xu_ly', 'da_xac_nhan', 'dang_thuc_hien', 'hoan_thanh', 'da_huy'];
$parcelStatuses = ['cho_lay_hang', 'da_nhan_hang', 'dang_van_chuyen', 'da_den_noi', 'da_giao', 'that_bai', 'da_huy'];
$catalogTypes = ['van_chuyen_hang', 'trung_chuyen', 'tram_dung', 'khach_san', 'khac'];
$catalogStatus = ['hoat_dong', 'tam_ngung'];
$catalogEditId = admin_int($_GET['catalog_edit'] ?? 0);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    $status = admin_post_string('status', 30);

    if (in_array($action, ['save_catalog', 'toggle_catalog', 'delete_catalog'], true)) {
        try {
            if ($action === 'save_catalog') {
                $catalogId = admin_int($_POST['catalog_id'] ?? 0);
                $name = trim(admin_post_string('catalog_name', 150));
                $type = admin_post_string('catalog_type', 30);
                $description = trim(admin_post_string('catalog_description', 5000));
                $price = filter_var($_POST['catalog_price'] ?? null, FILTER_VALIDATE_FLOAT);
                $catalogStatusValue = admin_post_string('catalog_status', 20);

                if ($name === '' || !admin_valid_enum($type, $catalogTypes)
                    || $price === false || $price < 0
                    || !admin_valid_enum($catalogStatusValue, $catalogStatus)) {
                    throw new InvalidArgumentException('Thông tin danh mục dịch vụ chưa hợp lệ.');
                }

                if ($catalogId) {
                    if (!admin_fetch_one('SELECT ma_dich_vu FROM dich_vu WHERE ma_dich_vu = ?', 'i', [$catalogId])) {
                        throw new InvalidArgumentException('Không tìm thấy dịch vụ cần cập nhật.');
                    }
                    admin_exec(
                        'UPDATE dich_vu SET ten_dich_vu = ?, loai_dich_vu = ?, mo_ta = ?, gia_tham_khao = ?, trang_thai = ? WHERE ma_dich_vu = ?',
                        'sssdsi',
                        [$name, $type, $description, $price, $catalogStatusValue, $catalogId]
                    );
                    admin_log('service_catalog.update', 'dich_vu', $catalogId, 'Cập nhật dịch vụ: ' . $name);
                    admin_flash('success', 'Đã cập nhật dịch vụ.');
                } else {
                    admin_exec(
                        'INSERT INTO dich_vu (ten_dich_vu, loai_dich_vu, mo_ta, gia_tham_khao, trang_thai) VALUES (?, ?, ?, ?, ?)',
                        'sssds',
                        [$name, $type, $description, $price, $catalogStatusValue]
                    );
                    admin_log('service_catalog.create', 'dich_vu', (int) $conn->insert_id, 'Thêm dịch vụ: ' . $name);
                    admin_flash('success', 'Đã thêm dịch vụ mới.');
                }
            } elseif ($action === 'toggle_catalog') {
                $catalogId = admin_int($_POST['catalog_id'] ?? 0);
                $catalog = $catalogId ? admin_fetch_one('SELECT ten_dich_vu, trang_thai FROM dich_vu WHERE ma_dich_vu = ?', 'i', [$catalogId]) : null;
                if (!$catalog) {
                    throw new InvalidArgumentException('Không tìm thấy dịch vụ.');
                }
                $nextStatus = $catalog['trang_thai'] === 'hoat_dong' ? 'tam_ngung' : 'hoat_dong';
                admin_exec('UPDATE dich_vu SET trang_thai = ? WHERE ma_dich_vu = ?', 'si', [$nextStatus, $catalogId]);
                admin_log('service_catalog.status', 'dich_vu', $catalogId, $catalog['ten_dich_vu'] . ': ' . $catalog['trang_thai'] . ' → ' . $nextStatus);
                admin_flash('success', $nextStatus === 'hoat_dong' ? 'Đã bật hiển thị dịch vụ.' : 'Đã tạm ngưng dịch vụ.');
            } elseif ($action === 'delete_catalog') {
                $catalogId = admin_int($_POST['catalog_id'] ?? 0);
                $catalog = $catalogId ? admin_fetch_one('SELECT ten_dich_vu FROM dich_vu WHERE ma_dich_vu = ?', 'i', [$catalogId]) : null;
                if (!$catalog) {
                    throw new InvalidArgumentException('Không tìm thấy dịch vụ.');
                }
                $orderCount = (int) admin_scalar('SELECT COUNT(*) FROM dat_dich_vu WHERE ma_dich_vu = ?', 'i', [$catalogId]);
                if ($orderCount > 0) {
                    throw new InvalidArgumentException('Dịch vụ đã có đơn đặt, hãy tạm ngưng thay vì xóa.');
                }
                admin_exec('DELETE FROM dich_vu WHERE ma_dich_vu = ?', 'i', [$catalogId]);
                admin_log('service_catalog.delete', 'dich_vu', $catalogId, 'Xóa dịch vụ: ' . $catalog['ten_dich_vu']);
                admin_flash('success', 'Đã xóa dịch vụ.');
            }
        } catch (InvalidArgumentException $exception) {
            admin_flash('error', $exception->getMessage());
        } catch (mysqli_sql_exception $exception) {
            error_log('Admin service catalog update failed: ' . $exception->getMessage());
            admin_flash('error', 'Không thể cập nhật danh mục dịch vụ.');
        }
        if (($_POST['return_to'] ?? '') === 'requests') {
        admin_redirect(admin_url('modules/requests/requests.php?type=freight#freight'));
    }
    admin_redirect('services.php');
    }

    if (!$orderId) {
        admin_flash('error', 'Mã đơn dịch vụ không hợp lệ.');
        if (($_POST['return_to'] ?? '') === 'requests') {
        admin_redirect(admin_url('modules/requests/requests.php?type=freight#freight'));
    }
    admin_redirect('services.php');
    }

    try {
        if ($action === 'confirm_hotel_ticket') {
            $order = admin_fetch_one(
                "SELECT dv.ma_dat_dich_vu_id, dv.ma_dat_dich_vu, dv.ma_nguoi_dung, dv.ghi_chu,
                        ds.loai_dich_vu, kp.ten_khach_san
                 FROM dat_dich_vu dv
                 INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
                 LEFT JOIN khach_san_lien_ket kp ON kp.ma_khach_san_lien_ket = dv.ma_khach_san_lien_ket
                 WHERE dv.ma_dat_dich_vu_id = ?",
                'i',
                [$orderId]
            );
            if (!$order || $order['loai_dich_vu'] !== 'khach_san') {
                throw new InvalidArgumentException('Chỉ có thể xác nhận và tạo vé cho yêu cầu khách sạn kèm đặt vé.');
            }

            $linkedBookingCode = null;
            if (preg_match('/(?:đơn vé|gói du lịch)\s+([A-Z0-9_-]{6,30})/iu', (string)$order['ghi_chu'], $matches)) {
                $linkedBookingCode = strtoupper($matches[1]);
            }
            if ($linkedBookingCode === null) {
                throw new InvalidArgumentException('Yêu cầu này không có mã vé liên kết. Không thể tạo vé hành khách.');
            }

            $booking = admin_fetch_one(
                'SELECT ma_dat_ve_id, ma_dat_ve, ma_nguoi_dung, trang_thai
                 FROM dat_ve WHERE ma_dat_ve = ?',
                's',
                [$linkedBookingCode]
            );
            if (!$booking) {
                throw new InvalidArgumentException('Không tìm thấy vé liên kết mã ' . $linkedBookingCode . '.');
            }
            if (in_array($booking['trang_thai'], ['da_huy', 'hoan_tien'], true)) {
                throw new InvalidArgumentException('Vé liên kết đã hủy hoặc hoàn tiền, không thể xác nhận.');
            }

            admin_exec(
                "UPDATE dat_dich_vu SET trang_thai = 'da_xac_nhan'
                 WHERE ma_dat_dich_vu_id = ?",
                'i',
                [$orderId]
            );
            admin_exec(
                "UPDATE dat_ve SET trang_thai = 'da_xac_nhan'
                 WHERE ma_dat_ve_id = ?",
                'i',
                [(int)$booking['ma_dat_ve_id']]
            );
            admin_exec(
                "UPDATE chi_tiet_ve SET trang_thai = 'da_xac_nhan'
                 WHERE ma_dat_ve_id = ? AND trang_thai = 'giu_cho'",
                'i',
                [(int)$booking['ma_dat_ve_id']]
            );

            $customerId = (int) $booking['ma_nguoi_dung'];
            if ($customerId > 0 && admin_table_exists('thong_bao_khach_hang')) {
                $hotelNamePart = $order['ten_khach_san'] ? '"' . $order['ten_khach_san'] . '" ' : '';
                $notificationTitle = 'Yêu cầu khách sạn đã được duyệt';
                $notificationContent = 'Yêu cầu khách sạn ' . $hotelNamePart
                    . 'của bạn đã được duyệt. Quý công ty đang liên hệ bên khách sạn, bạn vui lòng đến khách sạn để nhận phòng theo lịch hẹn. '
                    . 'Vé ' . $linkedBookingCode . ' đã chuyển sang trạng thái Đã xác nhận.';
                $notificationStmt = $conn->prepare(
                    "INSERT INTO thong_bao_khach_hang
                     (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                     VALUES (?, 'thong_bao', ?, ?, 'TaiKhoan.php?tab=ve')"
                );
                $notificationStmt->bind_param('iss', $customerId, $notificationTitle, $notificationContent);
                $notificationStmt->execute();
                $notificationStmt->close();
            }

            admin_log(
                'hotel.confirm',
                'dat_dich_vu',
                $orderId,
                'Xác nhận yêu cầu khách sạn ' . $order['ma_dat_dich_vu'] . ' và vé ' . $linkedBookingCode
            );
            admin_flash(
                'success',
                'Đã xác nhận yêu cầu khách sạn và tạo vé hành khách ' . $linkedBookingCode . ' cho khách.'
            );
        } elseif ($action === 'update_order') {
            $quantity = filter_var($_POST['quantity'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 20]]);
            $total = filter_var($_POST['total'] ?? null, FILTER_VALIDATE_FLOAT);
            $pickup = trim(admin_post_string('pickup_address', 255));
            $delivery = trim(admin_post_string('delivery_address', 255));
            $note = trim(admin_post_string('note', 5000));
            $newStatus = admin_post_string('status', 30);

            if ($quantity === false || $total === false || $total < 0 || $pickup === '' || !admin_valid_enum($newStatus, $serviceStatuses)) {
                throw new InvalidArgumentException('Thông tin đơn hàng hóa chưa hợp lệ.');
            }

            $beforeOrder = admin_fetch_one(
                "SELECT dv.ma_dat_dich_vu, dv.ma_nguoi_dung, dv.trang_thai, ds.loai_dich_vu, kp.ten_khach_san
                 FROM dat_dich_vu dv
                 INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
                 LEFT JOIN khach_san_lien_ket kp ON kp.ma_khach_san_lien_ket = dv.ma_khach_san_lien_ket
                 WHERE dv.ma_dat_dich_vu_id = ?",
                'i',
                [$orderId]
            );
            $stmt = $conn->prepare(
                'UPDATE dat_dich_vu
                 SET so_luong = ?, tong_tien = ?, dia_chi_don = ?, dia_chi_nhan = ?, ghi_chu = ?, trang_thai = ?
                 WHERE ma_dat_dich_vu_id = ?'
            );
            $stmt->bind_param('idssssi', $quantity, $total, $pickup, $delivery, $note, $newStatus, $orderId);
            $stmt->execute();
            $stmt->close();

            if (
                $beforeOrder
                && $beforeOrder['loai_dich_vu'] === 'khach_san'
                && (int) $beforeOrder['ma_nguoi_dung'] > 0
                && $beforeOrder['trang_thai'] !== $newStatus
                && admin_table_exists('thong_bao_khach_hang')
            ) {
                $hotelNamePart = $beforeOrder['ten_khach_san'] ? '"' . $beforeOrder['ten_khach_san'] . '" ' : '';
                $orderCode = $beforeOrder['ma_dat_dich_vu'];
                $notifyMap = [
                    'da_xac_nhan' => [
                        'thong_bao',
                        'Yêu cầu khách sạn đã được duyệt',
                        'Yêu cầu khách sạn ' . $hotelNamePart . '(mã ' . $orderCode . ') đã được duyệt. Quý công ty đang liên hệ bên khách sạn, bạn vui lòng đến khách sạn để nhận phòng theo lịch hẹn.',
                    ],
                    'dang_thuc_hien' => [
                        'thong_bao',
                        'Đang liên hệ khách sạn cho bạn',
                        'Yêu cầu khách sạn ' . $hotelNamePart . '(mã ' . $orderCode . ') đang được nhân viên xử lý và liên hệ trực tiếp với bên khách sạn.',
                    ],
                    'hoan_thanh' => [
                        'thong_bao',
                        'Yêu cầu khách sạn đã hoàn tất',
                        'Yêu cầu khách sạn ' . $hotelNamePart . '(mã ' . $orderCode . ') đã hoàn tất. Cảm ơn bạn đã sử dụng dịch vụ của Nhà xe Tài Nguyên.',
                    ],
                    'da_huy' => [
                        'that_bai',
                        'Yêu cầu khách sạn đã hủy',
                        'Yêu cầu khách sạn ' . $hotelNamePart . '(mã ' . $orderCode . ') đã bị hủy. Vui lòng liên hệ nhà xe nếu cần hỗ trợ thêm.',
                    ],
                ];
                if (isset($notifyMap[$newStatus])) {
                    [$notifyType, $notifyTitle, $notifyContent] = $notifyMap[$newStatus];
                    $notifyUserId = (int) $beforeOrder['ma_nguoi_dung'];
                    $notifyStmt = $conn->prepare(
                        "INSERT INTO thong_bao_khach_hang
                         (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                         VALUES (?, ?, ?, ?, 'TaiKhoan.php?tab=ve')"
                    );
                    $notifyStmt->bind_param('isss', $notifyUserId, $notifyType, $notifyTitle, $notifyContent);
                    $notifyStmt->execute();
                    $notifyStmt->close();
                }
            }

            admin_log('service.update', 'dat_dich_vu', $orderId, 'Cập nhật đơn hàng hóa, trạng thái → ' . $newStatus);
            admin_flash('success', $beforeOrder && $beforeOrder['loai_dich_vu'] === 'khach_san' && $beforeOrder['trang_thai'] !== $newStatus
                ? 'Đã cập nhật yêu cầu khách sạn và gửi thông báo cho khách hàng.'
                : 'Đã cập nhật đầy đủ thông tin đơn dịch vụ.');
        } elseif ($action === 'update_parcel' && admin_valid_enum($status, $parcelStatuses)) {
            $parcelOrder = admin_fetch_one(
                'SELECT dv.ma_nguoi_dung, dv.ma_dat_dich_vu, ch.ma_van_don, ch.trang_thai_van_don
                 FROM dat_dich_vu dv
                 INNER JOIN chi_tiet_hang ch ON ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id
                 WHERE dv.ma_dat_dich_vu_id = ?',
                'i',
                [$orderId]
            );
            if (!$parcelOrder) {
                admin_flash('error', 'Đơn này chưa có chi tiết hàng hóa để cập nhật.');
            } else {
                $stmt = $conn->prepare('UPDATE chi_tiet_hang SET trang_thai_van_don = ? WHERE ma_dat_dich_vu_id = ?');
                $stmt->bind_param('si', $status, $orderId);
                $stmt->execute();
                $affected = $stmt->affected_rows;
                $stmt->close();
                if ($affected === 0 || $parcelOrder['trang_thai_van_don'] === $status) {
                    admin_flash('success', 'Trạng thái vận đơn không thay đổi.');
                } else {
                    if ((int) $parcelOrder['ma_nguoi_dung'] > 0 && admin_table_exists('thong_bao_khach_hang')) {
                        $parcelNotifyMap = [
                            'cho_lay_hang' => ['thong_bao', 'Vận đơn đang chờ lấy hàng', 'Vận đơn ' . $parcelOrder['ma_van_don'] . ' đang chờ nhân viên đến lấy hàng.'],
                            'da_nhan_hang' => ['thong_bao', 'Đã nhận hàng gửi', 'Nhà xe đã nhận kiện hàng cho vận đơn ' . $parcelOrder['ma_van_don'] . ' và chuẩn bị sắp xe vận chuyển.'],
                            'dang_van_chuyen' => ['thong_bao', 'Đơn hàng đang vận chuyển', 'Vận đơn ' . $parcelOrder['ma_van_don'] . ' đang trên đường vận chuyển đến điểm giao.'],
                            'da_den_noi' => ['thong_bao', 'Hàng đã đến bến / điểm giao', 'Vận đơn ' . $parcelOrder['ma_van_don'] . ' đã đến nơi. Người nhận vui lòng chú ý điện thoại để nhận hàng.'],
                            'da_giao' => ['thong_bao', 'Đã giao hàng thành công', 'Vận đơn ' . $parcelOrder['ma_van_don'] . ' đã được giao thành công. Cảm ơn bạn đã sử dụng dịch vụ của Nhà xe Tài Nguyên.'],
                            'that_bai' => ['that_bai', 'Giao hàng không thành công', 'Vận đơn ' . $parcelOrder['ma_van_don'] . ' giao chưa thành công. Vui lòng liên hệ nhà xe để hẹn giao lại.'],
                            'da_huy' => ['that_bai', 'Vận đơn đã bị hủy', 'Vận đơn ' . $parcelOrder['ma_van_don'] . ' đã bị hủy. Vui lòng liên hệ nhà xe nếu cần hỗ trợ thêm.'],
                        ];
                        if (isset($parcelNotifyMap[$status])) {
                            [$nType, $nTitle, $nContent] = $parcelNotifyMap[$status];
                            $nUserId = (int) $parcelOrder['ma_nguoi_dung'];
                            $nLink = 'TraCuu.php?loai=van-don&ma=' . urlencode((string) $parcelOrder['ma_van_don']);
                            $nStmt = $conn->prepare(
                                'INSERT INTO thong_bao_khach_hang (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                                 VALUES (?, ?, ?, ?, ?)'
                            );
                            $nStmt->bind_param('issss', $nUserId, $nType, $nTitle, $nContent, $nLink);
                            $nStmt->execute();
                            $nStmt->close();
                        }
                    }
                    admin_log('service.parcel', 'dat_dich_vu', $orderId, 'Vận đơn ' . $parcelOrder['ma_van_don'] . ' → ' . $status);
                    admin_flash('success', 'Đã cập nhật trạng thái vận đơn và gửi thông báo cho khách hàng.');
                }
            }
        } elseif ($action === 'create_parcel') {
            $order = admin_fetch_one(
                'SELECT dv.ma_dat_dich_vu, dv.ho_ten, dv.so_dien_thoai, ds.loai_dich_vu
                 FROM dat_dich_vu dv INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
                 WHERE dv.ma_dat_dich_vu_id = ?',
                'i',
                [$orderId]
            );
            if (!$order || $order['loai_dich_vu'] !== 'van_chuyen_hang') {
                throw new InvalidArgumentException('Chỉ có thể tạo vận đơn cho đơn vận chuyển hàng hóa.');
            }

            $recipientName = trim(admin_post_string('recipient_name', 100));
            $recipientPhone = preg_replace('/[\s.\-]/', '', admin_post_string('recipient_phone', 20)) ?? '';
            $cargoType = trim(admin_post_string('cargo_type', 100));
            $cargoDescription = trim(admin_post_string('cargo_description', 5000));
            $weight = filter_var($_POST['weight'] ?? null, FILTER_VALIDATE_FLOAT);
            $declared = filter_var($_POST['declared'] ?? null, FILTER_VALIDATE_FLOAT);
            $tracking = trim(admin_post_string('tracking_code', 40));

            if ($recipientName === '' || !admin_valid_phone($recipientPhone) || $cargoType === ''
                || $weight === false || $weight <= 0 || $declared === false || $declared < 0) {
                throw new InvalidArgumentException('Vui lòng nhập đầy đủ thông tin người nhận, loại hàng, khối lượng và giá trị khai báo.');
            }
            if ($tracking === '') {
                $tracking = 'VD-' . strtoupper(substr(bin2hex(random_bytes(6)), 0, 12));
            }

            $stmt = $conn->prepare(
                'INSERT INTO chi_tiet_hang
                 (ma_dat_dich_vu_id, ten_nguoi_gui, sdt_nguoi_gui, ten_nguoi_nhan, sdt_nguoi_nhan,
                  loai_hang, mo_ta_hang, khoi_luong_kg, gia_tri_khai_bao, ma_van_don, trang_thai_van_don)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "cho_lay_hang")'
            );
            $stmt->bind_param(
                'issssssdds',
                $orderId,
                $order['ho_ten'],
                $order['so_dien_thoai'],
                $recipientName,
                $recipientPhone,
                $cargoType,
                $cargoDescription,
                $weight,
                $declared,
                $tracking
            );
            $stmt->execute();
            $stmt->close();
            admin_log('service.parcel.create', 'dat_dich_vu', $orderId, 'Tạo vận đơn ' . $tracking);
            admin_flash('success', 'Đã tạo vận đơn hàng hóa ' . $tracking . '.');
        } elseif ($action === 'update_parcel_details') {
            $recipientName = trim(admin_post_string('recipient_name', 100));
            $recipientPhone = preg_replace('/[\s.\-]/', '', admin_post_string('recipient_phone', 20)) ?? '';
            $cargoType = trim(admin_post_string('cargo_type', 100));
            $cargoDescription = trim(admin_post_string('cargo_description', 5000));
            $weight = filter_var($_POST['weight'] ?? null, FILTER_VALIDATE_FLOAT);
            $declared = filter_var($_POST['declared'] ?? null, FILTER_VALIDATE_FLOAT);
            $tracking = trim(admin_post_string('tracking_code', 40));
            $parcelStatus = admin_post_string('status', 30);

            if ($recipientName === '' || !admin_valid_phone($recipientPhone) || $cargoType === ''
                || $weight === false || $weight <= 0 || $declared === false || $declared < 0
                || $tracking === '' || !admin_valid_enum($parcelStatus, $parcelStatuses)) {
                throw new InvalidArgumentException('Thông tin vận đơn hàng hóa chưa hợp lệ.');
            }

            $beforeParcel = admin_fetch_one(
                'SELECT dv.ma_nguoi_dung, ch.trang_thai_van_don
                 FROM dat_dich_vu dv
                 INNER JOIN chi_tiet_hang ch ON ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id
                 WHERE dv.ma_dat_dich_vu_id = ?',
                'i',
                [$orderId]
            );
            $stmt = $conn->prepare(
                'UPDATE chi_tiet_hang
                 SET ten_nguoi_nhan = ?, sdt_nguoi_nhan = ?, loai_hang = ?, mo_ta_hang = ?,
                     khoi_luong_kg = ?, gia_tri_khai_bao = ?, ma_van_don = ?, trang_thai_van_don = ?
                 WHERE ma_dat_dich_vu_id = ?'
            );
            $stmt->bind_param(
                'ssssddssi',
                $recipientName,
                $recipientPhone,
                $cargoType,
                $cargoDescription,
                $weight,
                $declared,
                $tracking,
                $parcelStatus,
                $orderId
            );
            $stmt->execute();
            $stmt->close();
            if (
                $beforeParcel
                && (int) $beforeParcel['ma_nguoi_dung'] > 0
                && $beforeParcel['trang_thai_van_don'] !== $parcelStatus
                && admin_table_exists('thong_bao_khach_hang')
            ) {
                $parcelNotifyMap = [
                    'cho_lay_hang' => ['thong_bao', 'Vận đơn đang chờ lấy hàng', 'Vận đơn ' . $tracking . ' đang chờ nhân viên đến lấy hàng.'],
                    'da_nhan_hang' => ['thong_bao', 'Đã nhận hàng gửi', 'Nhà xe đã nhận kiện hàng cho vận đơn ' . $tracking . ' và chuẩn bị sắp xe vận chuyển.'],
                    'dang_van_chuyen' => ['thong_bao', 'Đơn hàng đang vận chuyển', 'Vận đơn ' . $tracking . ' đang trên đường vận chuyển đến điểm giao.'],
                    'da_den_noi' => ['thong_bao', 'Hàng đã đến bến / điểm giao', 'Vận đơn ' . $tracking . ' đã đến nơi. Người nhận vui lòng chú ý điện thoại để nhận hàng.'],
                    'da_giao' => ['thong_bao', 'Đã giao hàng thành công', 'Vận đơn ' . $tracking . ' đã được giao thành công. Cảm ơn bạn đã sử dụng dịch vụ của Nhà xe Tài Nguyên.'],
                    'that_bai' => ['that_bai', 'Giao hàng không thành công', 'Vận đơn ' . $tracking . ' giao chưa thành công. Vui lòng liên hệ nhà xe để hẹn giao lại.'],
                    'da_huy' => ['that_bai', 'Vận đơn đã bị hủy', 'Vận đơn ' . $tracking . ' đã bị hủy. Vui lòng liên hệ nhà xe nếu cần hỗ trợ thêm.'],
                ];
                if (isset($parcelNotifyMap[$parcelStatus])) {
                    [$nType, $nTitle, $nContent] = $parcelNotifyMap[$parcelStatus];
                    $nUserId = (int) $beforeParcel['ma_nguoi_dung'];
                    $nLink = 'TraCuu.php?loai=van-don&ma=' . urlencode($tracking);
                    $nStmt = $conn->prepare(
                        'INSERT INTO thong_bao_khach_hang (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                         VALUES (?, ?, ?, ?, ?)'
                    );
                    $nStmt->bind_param('issss', $nUserId, $nType, $nTitle, $nContent, $nLink);
                    $nStmt->execute();
                    $nStmt->close();
                }
            }
            admin_log('service.parcel.update', 'dat_dich_vu', $orderId, 'Cập nhật vận đơn ' . $tracking . ', trạng thái → ' . $parcelStatus);
            admin_flash('success', 'Đã cập nhật đầy đủ thông tin vận đơn hàng hóa.');
        } else {
            admin_flash('error', 'Trạng thái hoặc thao tác không hợp lệ.');
        }
    } catch (InvalidArgumentException $exception) {
        admin_flash('error', $exception->getMessage());
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin service update failed: ' . $exception->getMessage());
        admin_flash('error', 'Không thể cập nhật đơn dịch vụ. Vui lòng thử lại.');
    }
    if (($_POST['return_to'] ?? '') === 'requests') {
        admin_redirect(admin_url('modules/requests/requests.php?type=freight#freight'));
    }
    admin_redirect('services.php');
}

$search = isset($_GET['q']) && is_string($_GET['q']) ? trim(mb_substr($_GET['q'], 0, 100, 'UTF-8')) : '';
$statusFilter = isset($_GET['status']) && is_string($_GET['status']) ? $_GET['status'] : '';
if ($statusFilter !== '' && !admin_valid_enum($statusFilter, $serviceStatuses)) {
    $statusFilter = '';
}
$searchLike = '%' . $search . '%';
$stmt = $conn->prepare(
    "SELECT dv.*, ds.ten_dich_vu, ds.loai_dich_vu, kp.ten_khach_san,
        (SELECT ch.ma_van_don FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS ma_van_don,
        (SELECT ch.ten_nguoi_nhan FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS ten_nguoi_nhan,
        (SELECT ch.sdt_nguoi_nhan FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS sdt_nguoi_nhan,
        (SELECT ch.loai_hang FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS loai_hang,
        (SELECT ch.mo_ta_hang FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS mo_ta_hang,
        (SELECT ch.khoi_luong_kg FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS khoi_luong_kg,
        (SELECT ch.gia_tri_khai_bao FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS gia_tri_khai_bao,
        (SELECT ch.trang_thai_van_don FROM chi_tiet_hang ch WHERE ch.ma_dat_dich_vu_id = dv.ma_dat_dich_vu_id ORDER BY ch.ma_chi_tiet_hang LIMIT 1) AS trang_thai_van_don
     FROM dat_dich_vu dv
     INNER JOIN dich_vu ds ON ds.ma_dich_vu = dv.ma_dich_vu
     LEFT JOIN khach_san_lien_ket kp ON kp.ma_khach_san_lien_ket = dv.ma_khach_san_lien_ket
     WHERE (? = '' OR dv.ma_dat_dich_vu LIKE ? OR dv.ho_ten LIKE ? OR dv.so_dien_thoai LIKE ?)
       AND (? = '' OR dv.trang_thai = ?)
     ORDER BY dv.ngay_dat DESC LIMIT 100"
);
$stmt->bind_param('ssssss', $search, $searchLike, $searchLike, $searchLike, $statusFilter, $statusFilter);
$stmt->execute();
$orders = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
$stmt->close();
$catalogServices = admin_fetch_all(
    'SELECT ma_dich_vu, ten_dich_vu, loai_dich_vu, mo_ta, gia_tham_khao, trang_thai
     FROM dich_vu ORDER BY ma_dich_vu'
);
$catalogEdit = $catalogEditId
    ? admin_fetch_one('SELECT * FROM dich_vu WHERE ma_dich_vu = ?', 'i', [$catalogEditId])
    : null;

$activePage = 'services';
$pageTitle = 'Đơn dịch vụ & gửi hàng';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Đơn dịch vụ</h2><p class="muted">Quản lý vận chuyển hàng, trung chuyển và yêu cầu tư vấn khách sạn.</p></div><div class="inline-form"><a class="button button-light" href="partners.php">Quản lý khách sạn đối tác</a><span class="status"><?= count($orders) ?> đơn</span></div></div>
<section class="card" id="service-catalog">
    <div class="card-head">
        <h2><?= $catalogEdit ? 'Chỉnh sửa dịch vụ' : 'Danh mục dịch vụ khách hàng' ?></h2>
        <?php if ($catalogEdit): ?><a class="button button-light button-small" href="services.php#service-catalog">Thêm dịch vụ mới</a><?php endif; ?>
    </div>
    <form method="post" action="services.php#service-catalog" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save_catalog">
        <input type="hidden" name="catalog_id" value="<?= (int) ($catalogEdit['ma_dich_vu'] ?? 0) ?>">
        <div class="grid-3">
            <label>Tên dịch vụ
                <input name="catalog_name" maxlength="150" required placeholder="Ví dụ: Vận chuyển hàng hóa nhanh" value="<?= admin_e($catalogEdit['ten_dich_vu'] ?? '') ?>">
            </label>
            <label>Loại dịch vụ
                <?php $selectedCatalogType = (string) ($catalogEdit['loai_dich_vu'] ?? 'van_chuyen_hang'); ?>
                <select name="catalog_type" required>
                    <?php
                    $catalogTypeLabels = [
                        'van_chuyen_hang' => 'Vận chuyển hàng hóa',
                        'trung_chuyen' => 'Trung chuyển tận nơi',
                        'tram_dung' => 'Điểm dừng chân',
                        'khach_san' => 'Khách sạn liên kết',
                        'khac' => 'Dịch vụ khác',
                    ];
                    foreach ($catalogTypes as $catalogType):
                    ?>
                        <option value="<?= admin_e($catalogType) ?>" <?= $selectedCatalogType === $catalogType ? 'selected' : '' ?>><?= admin_e($catalogTypeLabels[$catalogType]) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Giá tham khảo (đ)
                <input type="number" name="catalog_price" min="0" step="1000" required value="<?= (float) ($catalogEdit['gia_tham_khao'] ?? 0) ?>">
            </label>
        </div>
        <label>Mô tả hiển thị
            <textarea name="catalog_description" rows="3" maxlength="5000" placeholder="Nội dung mô tả dịch vụ"><?= admin_e($catalogEdit['mo_ta'] ?? '') ?></textarea>
        </label>
        <?php $selectedCatalogStatus = (string) ($catalogEdit['trang_thai'] ?? 'hoat_dong'); ?>
        <label>Trạng thái
            <select name="catalog_status">
                <option value="hoat_dong" <?= $selectedCatalogStatus === 'hoat_dong' ? 'selected' : '' ?>>Đang hiển thị</option>
                <option value="tam_ngung" <?= $selectedCatalogStatus === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option>
            </select>
        </label>
        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $catalogEdit ? 'Lưu thay đổi dịch vụ' : 'Thêm dịch vụ' ?></button>
        </div>
    </form>
</section>
<section class="card">
    <div class="card-head"><h2>Danh sách dịch vụ đang cung cấp</h2><span class="status"><?= count($catalogServices) ?> dịch vụ</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Tên dịch vụ</th><th>Loại</th><th>Giá tham khảo</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$catalogServices): ?><tr><td colspan="5" class="empty-state">Chưa có dịch vụ nào.</td></tr><?php endif; ?>
        <?php foreach ($catalogServices as $catalogService): ?>
            <tr>
                <td><strong><?= admin_e($catalogService['ten_dich_vu']) ?></strong><br><span class="muted small"><?= admin_e($catalogService['mo_ta']) ?></span></td>
                <td><?= admin_e($catalogTypeLabels[$catalogService['loai_dich_vu']] ?? $catalogService['loai_dich_vu']) ?></td>
                <td><strong><?= (float) $catalogService['gia_tham_khao'] > 0 ? admin_e(admin_money($catalogService['gia_tham_khao'])) : 'Nhân viên báo giá' ?></strong></td>
                <td><span class="<?= $catalogService['trang_thai'] === 'hoat_dong' ? 'status status-success' : 'status status-warn' ?>"><?= $catalogService['trang_thai'] === 'hoat_dong' ? 'Đang hiển thị' : 'Tạm ngưng' ?></span></td>
                <td>
                    <div class="inline-form">
                        <a class="button button-light button-small" href="services.php?catalog_edit=<?= (int) $catalogService['ma_dich_vu'] ?>#service-catalog">Sửa</a>
                        <form method="post" action="services.php">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle_catalog">
                            <input type="hidden" name="catalog_id" value="<?= (int) $catalogService['ma_dich_vu'] ?>">
                            <button class="button button-light button-small" type="submit"><?= $catalogService['trang_thai'] === 'hoat_dong' ? 'Tạm ngưng' : 'Bật hiển thị' ?></button>
                        </form>
                        <form method="post" action="services.php" onsubmit="return confirm('Xóa dịch vụ này? Chỉ xóa được dịch vụ chưa phát sinh đơn.');">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                            <input type="hidden" name="action" value="delete_catalog">
                            <input type="hidden" name="catalog_id" value="<?= (int) $catalogService['ma_dich_vu'] ?>">
                            <button class="button button-danger button-small" type="submit">Xóa</button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<section class="card">
    <form class="filter-form" method="get" action="services.php">
        <div class="field grow"><label for="q">Tìm mã đơn, tên hoặc số điện thoại</label><input id="q" name="q" value="<?= admin_e($search) ?>" placeholder="Tìm đơn dịch vụ"></div>
        <div class="field"><label for="status">Trạng thái đơn</label><select id="status" name="status"><option value="">Tất cả trạng thái</option><?php foreach ($serviceStatuses as $option): ?><option value="<?= admin_e($option) ?>" <?= $statusFilter === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option><?php endforeach; ?></select></div>
        <button class="button button-primary" type="submit">Lọc</button><a class="button button-light" href="services.php">Xóa lọc</a>
    </form>
</section>
<section class="card">
    <div class="table-wrap"><table>
        <thead><tr><th>Mã đơn / dịch vụ</th><th>Khách hàng</th><th>Thông tin yêu cầu</th><th>Ngày sử dụng</th><th>Tổng tiền</th><th>Trạng thái đơn</th><th>Vận đơn</th></tr></thead>
        <tbody>
        <?php if (!$orders): ?><tr><td colspan="7" class="empty-state">Chưa có đơn dịch vụ phù hợp.</td></tr><?php endif; ?>
        <?php foreach ($orders as $order): ?>
            <tr>
                <td><strong><?= admin_e($order['ma_dat_dich_vu']) ?></strong><br><?= admin_e($order['ten_dich_vu']) ?><br><span class="muted small"><?= admin_e($order['loai_dich_vu']) ?> · Số lượng: <?= (int) $order['so_luong'] ?></span></td>
                <td><strong><?= admin_e($order['ho_ten']) ?></strong><br><?= admin_e($order['so_dien_thoai']) ?><br><span class="muted small">Đơn vị tài khoản #<?= admin_e($order['ma_nguoi_dung'] ?? 'khách') ?></span></td>
                <td><?php if ($order['ma_van_don']): ?><strong><?= admin_e($order['ma_van_don']) ?></strong><br><?= admin_e($order['loai_hang']) ?> · người nhận <?= admin_e($order['ten_nguoi_nhan']) ?><br><span class="muted small"><?= admin_e($order['sdt_nguoi_nhan']) ?></span><?php else: ?><?= admin_e($order['dia_chi_don'] ?: 'Chưa có địa chỉ nhận') ?> → <?= admin_e($order['dia_chi_nhan'] ?: 'Chưa có địa chỉ giao') ?><?php if (!empty($order['ten_khach_san'])): ?><br><strong>Khách sạn:</strong> <?= admin_e($order['ten_khach_san']) ?><?php endif; ?><?php endif; ?></td>
                <td><?= admin_e($order['ngay_su_dung'] ? date('d/m/Y H:i', strtotime($order['ngay_su_dung'])) : 'Chưa đặt lịch') ?><br><span class="muted small">Đặt <?= admin_e(date('d/m/Y H:i', strtotime($order['ngay_dat']))) ?></span></td>
                <td><strong><?= admin_e(admin_money($order['tong_tien'])) ?></strong></td>
                <td>
                    <span class="<?= admin_e(admin_status_class($order['trang_thai'])) ?>"><?= admin_e(admin_status_label($order['trang_thai'])) ?></span>
                    <?php if ($order['loai_dich_vu'] === 'khach_san' && $order['trang_thai'] === 'cho_xu_ly'): ?>
                        <form method="post" action="services.php" style="margin-top:8px;"
                              onsubmit="return confirm('Xác nhận yêu cầu khách sạn và xác nhận vé hành khách liên kết?');">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                            <input type="hidden" name="action" value="confirm_hotel_ticket">
                            <input type="hidden" name="order_id" value="<?= (int)$order['ma_dat_dich_vu_id'] ?>">
                            <button class="button button-primary button-small" type="submit">
                                Xác nhận &amp; tạo vé hành khách
                            </button>
                        </form>
                    <?php elseif ($order['loai_dich_vu'] === 'khach_san' && $order['trang_thai'] === 'da_xac_nhan'): ?>
                        <div class="status status-success" style="margin-top:8px;">Vé hành khách đã xác nhận</div>
                    <?php endif; ?>
                    <details class="parcel-editor" style="margin-top:8px">
                        <summary>Sửa toàn bộ đơn</summary>
                        <form method="post" action="services.php" class="stack-form compact-form">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="update_order"><input type="hidden" name="order_id" value="<?= (int) $order['ma_dat_dich_vu_id'] ?>">
                            <label>Số lượng<input type="number" name="quantity" min="1" max="20" required value="<?= (int) $order['so_luong'] ?>"></label>
                            <label>Tổng tiền (đ)<input type="number" name="total" min="0" step="1000" required value="<?= (float) $order['tong_tien'] ?>"></label>
                            <label>Địa chỉ lấy hàng<input name="pickup_address" maxlength="255" required value="<?= admin_e($order['dia_chi_don']) ?>"></label>
                            <label>Địa chỉ giao hàng<input name="delivery_address" maxlength="255" value="<?= admin_e($order['dia_chi_nhan']) ?>"></label>
                            <label>Ghi chú<textarea name="note" rows="3" maxlength="5000"><?= admin_e($order['ghi_chu']) ?></textarea></label>
                            <label>Trạng thái đơn<select name="status" aria-label="Trạng thái toàn bộ đơn <?= admin_e($order['ma_dat_dich_vu']) ?>"><?php foreach ($serviceStatuses as $option): ?><option value="<?= admin_e($option) ?>" <?= $order['trang_thai'] === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option><?php endforeach; ?></select></label>
                            <button class="button button-primary button-small" type="submit">Lưu đơn dịch vụ</button>
                        </form>
                    </details>
                </td>
                <td><?php if ($order['ma_van_don']): ?>
                    <span class="<?= admin_e(admin_status_class($order['trang_thai_van_don'])) ?>"><?= admin_e(admin_status_label($order['trang_thai_van_don'])) ?></span>
                    <details class="parcel-editor" style="margin-top:8px">
                        <summary>Sửa vận đơn</summary>
                        <form method="post" action="services.php" class="stack-form compact-form">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="update_parcel_details"><input type="hidden" name="order_id" value="<?= (int) $order['ma_dat_dich_vu_id'] ?>">
                            <label>Mã vận đơn<input name="tracking_code" maxlength="40" required value="<?= admin_e($order['ma_van_don']) ?>"></label>
                            <label>Người nhận<input name="recipient_name" maxlength="100" required value="<?= admin_e($order['ten_nguoi_nhan']) ?>"></label>
                            <label>SĐT người nhận<input name="recipient_phone" maxlength="20" required value="<?= admin_e($order['sdt_nguoi_nhan']) ?>"></label>
                            <label>Loại hàng<input name="cargo_type" maxlength="100" required value="<?= admin_e($order['loai_hang']) ?>"></label>
                            <label>Mô tả hàng<textarea name="cargo_description" rows="3" maxlength="5000"><?= admin_e($order['mo_ta_hang']) ?></textarea></label>
                            <label>Khối lượng (kg)<input type="number" name="weight" min="0.1" step="0.1" required value="<?= (float) $order['khoi_luong_kg'] ?>"></label>
                            <label>Giá trị khai báo (đ)<input type="number" name="declared" min="0" step="1000" required value="<?= (float) $order['gia_tri_khai_bao'] ?>"></label>
                            <label>Trạng thái vận đơn<select name="status" aria-label="Trạng thái vận đơn <?= admin_e($order['ma_van_don']) ?>"><?php foreach ($parcelStatuses as $option): ?><option value="<?= admin_e($option) ?>" <?= $order['trang_thai_van_don'] === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option><?php endforeach; ?></select></label>
                            <button class="button button-primary button-small" type="submit">Lưu vận đơn</button>
                        </form>
                    </details>
                <?php elseif ($order['loai_dich_vu'] === 'van_chuyen_hang'): ?>
                    <span class="muted">Chưa có vận đơn</span>
                    <details class="parcel-editor" style="margin-top:8px">
                        <summary>Tạo vận đơn</summary>
                        <form method="post" action="services.php" class="stack-form compact-form">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="create_parcel"><input type="hidden" name="order_id" value="<?= (int) $order['ma_dat_dich_vu_id'] ?>">
                            <label>Mã vận đơn (để trống để tạo)<input name="tracking_code" maxlength="40" placeholder="VD-..."></label>
                            <label>Người nhận<input name="recipient_name" maxlength="100" required></label>
                            <label>SĐT người nhận<input name="recipient_phone" maxlength="20" required></label>
                            <label>Loại hàng<input name="cargo_type" maxlength="100" required></label>
                            <label>Mô tả hàng<textarea name="cargo_description" rows="3" maxlength="5000"></textarea></label>
                            <label>Khối lượng (kg)<input type="number" name="weight" min="0.1" step="0.1" value="1" required></label>
                            <label>Giá trị khai báo (đ)<input type="number" name="declared" min="0" step="1000" value="0" required></label>
                            <button class="button button-primary button-small" type="submit">Tạo vận đơn</button>
                        </form>
                    </details>
                <?php else: ?><span class="muted">Không có vận đơn</span><?php endif; ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
