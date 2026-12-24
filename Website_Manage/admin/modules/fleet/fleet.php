<?php
/*
 * Quản lý dữ liệu vận tải nền: điểm dừng, tuyến đường, xe và sơ đồ ghế.
 *
 * Phân quyền theo từng phần: điểm dừng và tuyến cần quyền "tuyen"; xe và sơ đồ ghế cần quyền "xe".
 * Mọi thao tác ghi đều được kiểm tra quyền ở máy chủ và lưu nhật ký (QT10).
 */

require_once __DIR__ . '/../../_bootstrap.php';
require_once __DIR__ . '/vehicle_seats.php';
admin_require_staff();
admin_require_permission(['xe', 'tuyen']);
$canRoutes = admin_can('tuyen');
$canVehicles = admin_can('xe');
$routeGroups = ['Đồng bằng sông Cửu Long', 'Đông Nam Bộ'];
$routeNames = $conn->query('SELECT DISTINCT ten_tuyen FROM tuyen_duong ORDER BY ten_tuyen')->fetch_all(MYSQLI_ASSOC);

$error = '';
$stopId = filter_var($_GET['edit_stop'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$routeId = filter_var($_GET['edit_route'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$vehicleId = filter_var($_GET['edit_vehicle'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$seatId = filter_var($_GET['edit_seat'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$supplierId = filter_var($_GET['edit_supplier'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    try {
        $needs = ['save_stop' => 'tuyen', 'save_route' => 'tuyen', 'save_supplier' => 'xe', 'save_vehicle' => 'xe', 'generate_seats' => 'xe', 'save_seat' => 'xe', 'delete_seat' => 'xe'][$action] ?? null;
        if ($needs !== null) {
            admin_require_permission($needs);
        }
        if ($action === 'save_stop') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $name = admin_post_string('name', 120);
            $address = admin_post_string('address', 255);
            $province = admin_post_string('province', 100);
            $phone = admin_post_string('phone', 20);
            if ($name === '' || $address === '' || $province === '') {
                throw new InvalidArgumentException('Tên điểm dừng, địa chỉ và tỉnh/thành không được để trống.');
            }
            if ($id) {
                $stmt = $conn->prepare('UPDATE diem_dung SET ten_diem_dung = ?, dia_chi = ?, tinh_thanh = ?, so_dien_thoai = ? WHERE ma_diem_dung = ?');
                $stmt->bind_param('ssssi', $name, $address, $province, $phone, $id);
            } else {
                $stmt = $conn->prepare('INSERT INTO diem_dung (ten_diem_dung, dia_chi, tinh_thanh, so_dien_thoai) VALUES (?, ?, ?, ?)');
                $stmt->bind_param('ssss', $name, $address, $province, $phone);
            }
            $stmt->execute();
            $stmt->close();
            admin_log($id ? 'stop.update' : 'stop.create', 'diem_dung', $id ?: $conn->insert_id, $name . ' · ' . $province);
            admin_flash('success', $id ? 'Đã cập nhật điểm dừng.' : 'Đã thêm điểm dừng.');
        } elseif ($action === 'save_route') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $name = admin_post_string('name', 150);
            $originId = filter_var($_POST['origin_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $destinationId = filter_var($_POST['destination_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $distanceRaw = admin_post_string('distance', 20);
            $durationRaw = admin_post_string('duration', 20);
            $priceRaw = admin_post_string('base_price', 30);
            $bedPriceRaw = admin_post_string('bed_price', 30);
            $status = admin_post_string('status', 30);
            $distance = $distanceRaw === '' ? null : filter_var($distanceRaw, FILTER_VALIDATE_FLOAT);
            $duration = $durationRaw === '' ? null : filter_var($durationRaw, FILTER_VALIDATE_INT);
            $price = filter_var($priceRaw, FILTER_VALIDATE_FLOAT);
            $bedPrice = $bedPriceRaw === '' ? null : filter_var($bedPriceRaw, FILTER_VALIDATE_FLOAT);
            $existingRoute = $id
                ? admin_fetch_one('SELECT slug, nhom_tuyen, ma_diem_di, ma_diem_den FROM tuyen_duong WHERE ma_tuyen = ?', 'i', [$id])
                : null;
            if ($id && !$existingRoute) {
                throw new InvalidArgumentException('Không tìm thấy tuyến đường cần cập nhật.');
            }
            $isTourRoute = $existingRoute && $existingRoute['nhom_tuyen'] === 'Du lịch';
            $routeGroup = $isTourRoute ? 'Du lịch' : admin_post_string('route_group', 100);
            if (($distanceRaw === '' || $durationRaw === '') && $originId && $destinationId && $originId !== $destinationId) {
                $reverseDistance = admin_fetch_one(
                    'SELECT khoang_cach_km, thoi_gian_phut FROM tuyen_duong
                     WHERE ma_diem_di = ? AND ma_diem_den = ? AND ma_tuyen <> ?
                       AND (khoang_cach_km IS NOT NULL OR thoi_gian_phut IS NOT NULL)
                     ORDER BY ma_tuyen LIMIT 1',
                    'iii',
                    [$destinationId, $originId, $id]
                );
                if ($distanceRaw === '' && $reverseDistance && $reverseDistance['khoang_cach_km'] !== null) {
                    $distance = (float) $reverseDistance['khoang_cach_km'];
                    $distanceRaw = (string) $distance;
                }
                if ($durationRaw === '' && $reverseDistance && $reverseDistance['thoi_gian_phut'] !== null) {
                    $duration = (int) $reverseDistance['thoi_gian_phut'];
                    $durationRaw = (string) $duration;
                }
            }
            if (
                (!$isTourRoute && !in_array($routeGroup, $routeGroups, true))
                || !in_array($name, array_column($routeNames, 'ten_tuyen'), true)
                || !$originId || !$destinationId || $originId === $destinationId
                || ($distanceRaw !== '' && ($distance === false || $distance < 0))
                || ($durationRaw !== '' && ($duration === false || $duration < 0))
                || $price === false || $price < 0
                || ($bedPriceRaw !== '' && ($bedPrice === false || $bedPrice < 0))
                || !admin_valid_enum($status, ['hoat_dong', 'tam_ngung'])
            ) {
                throw new InvalidArgumentException('Vui lòng kiểm tra tên tuyến, điểm đi/đến, quãng đường, thời gian và giá vé.');
            }
            if ($existingRoute && (int) $existingRoute['ma_diem_di'] === $originId && (int) $existingRoute['ma_diem_den'] === $destinationId) {
                $slug = (string) $existingRoute['slug'];
            } else {
                $endpointStmt = $conn->prepare(
                    'SELECT ma_diem_dung, tinh_thanh FROM diem_dung WHERE ma_diem_dung IN (?, ?)'
                );
                $endpointStmt->bind_param('ii', $originId, $destinationId);
                $endpointStmt->execute();
                $endpointResult = $endpointStmt->get_result();
                $endpointSlugs = [];
                while ($endpoint = $endpointResult->fetch_assoc()) {
                    $endpointSlugs[(int) $endpoint['ma_diem_dung']] = admin_slugify((string) $endpoint['tinh_thanh']);
                }
                $endpointStmt->close();
                if (empty($endpointSlugs[$originId]) || empty($endpointSlugs[$destinationId])) {
                    throw new InvalidArgumentException('Không tìm thấy tỉnh/thành của điểm đi hoặc điểm đến.');
                }

                $slugBase = $endpointSlugs[$originId] . '-' . $endpointSlugs[$destinationId];
                $slug = $slugBase;
                $suffix = 2;
                while ((int) admin_scalar(
                    'SELECT COUNT(*) FROM tuyen_duong WHERE slug = ? AND ma_tuyen <> ?',
                    'si',
                    [$slug, $id]
                ) > 0) {
                    $slug = $slugBase . '-' . $suffix++;
                }
            }
            if ($id) {
                $stmt = $conn->prepare(
                    'UPDATE tuyen_duong SET slug = ?, nhom_tuyen = ?, ten_tuyen = ?, ma_diem_di = ?, ma_diem_den = ?, khoang_cach_km = ?, thoi_gian_phut = ?, gia_ve_co_ban = ?, gia_ve_giuong_nam = ?, trang_thai = ? WHERE ma_tuyen = ?'
                );
                $stmt->bind_param('sssiididdsi', $slug, $routeGroup, $name, $originId, $destinationId, $distance, $duration, $price, $bedPrice, $status, $id);
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO tuyen_duong (slug, nhom_tuyen, ten_tuyen, ma_diem_di, ma_diem_den, khoang_cach_km, thoi_gian_phut, gia_ve_co_ban, gia_ve_giuong_nam, trang_thai) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('sssiididds', $slug, $routeGroup, $name, $originId, $destinationId, $distance, $duration, $price, $bedPrice, $status);
            }
            $stmt->execute();
            $stmt->close();
            admin_log($id ? 'route.update' : 'route.create', 'tuyen_duong', $id ?: $conn->insert_id, $name . ' · giá ghế ' . admin_money($price));
            admin_flash('success', $id ? 'Đã cập nhật tuyến đường.' : 'Đã thêm tuyến đường.');
        } elseif ($action === 'save_supplier') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $name = admin_post_string('supplier_name', 180);
            $contact = admin_post_string('contact_name', 120);
            $phone = admin_post_string('supplier_phone', 20);
            $email = admin_post_string('supplier_email', 150);
            $address = admin_post_string('supplier_address', 255);
            $note = admin_post_string('supplier_note', 500);
            $status = admin_post_string('supplier_status', 20);
            if ($name === '' || !admin_valid_enum($status, ['hoat_dong', 'tam_ngung'])) {
                throw new InvalidArgumentException('Tên bên cung cấp và trạng thái không được để trống.');
            }
            if ($phone !== '' && preg_match('/^[+0-9().\s-]{6,20}$/', $phone) !== 1) {
                throw new InvalidArgumentException('Số điện thoại bên cung cấp không hợp lệ.');
            }
            if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                throw new InvalidArgumentException('Email bên cung cấp không hợp lệ.');
            }
            $duplicate = admin_fetch_one(
                'SELECT ma_ben_cung_cap FROM ben_cung_cap_xe WHERE ten_ben_cung_cap = ? AND ma_ben_cung_cap <> ?',
                'si',
                [$name, $id]
            );
            if ($duplicate) {
                throw new InvalidArgumentException('Tên bên cung cấp này đã tồn tại.');
            }
            if ($id) {
                admin_exec(
                    'UPDATE ben_cung_cap_xe
                     SET ten_ben_cung_cap=?, nguoi_lien_he=?, so_dien_thoai=?, email=?, dia_chi=?, ghi_chu=?, trang_thai=?
                     WHERE ma_ben_cung_cap=?',
                    'sssssssi',
                    [$name, $contact, $phone, $email, $address, $note, $status, $id]
                );
            } else {
                admin_exec(
                    'INSERT INTO ben_cung_cap_xe
                     (ten_ben_cung_cap, nguoi_lien_he, so_dien_thoai, email, dia_chi, ghi_chu, trang_thai)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    'sssssss',
                    [$name, $contact, $phone, $email, $address, $note, $status]
                );
            }
            admin_log($id ? 'vehicle_supplier.update' : 'vehicle_supplier.create', 'ben_cung_cap_xe', $id ?: $conn->insert_id, $name);
            admin_flash('success', $id ? 'Đã cập nhật bên cung cấp xe.' : 'Đã thêm bên cung cấp xe.');
        } elseif ($action === 'save_vehicle') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $typeId = filter_var($_POST['type_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $supplierId = filter_var($_POST['supplier_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
            $plate = admin_post_string('plate', 20);
            $name = admin_post_string('name', 100);
            $status = admin_post_string('status', 30);
            $fleetGroup = admin_post_string('fleet_group', 20);
            if (
                !$typeId || $plate === ''
                || !preg_match('/^[A-Za-z0-9 .-]{4,20}$/', $plate)
                || !admin_valid_enum($status, ['hoat_dong', 'bao_tri', 'ngung_hoat_dong'])
                || !in_array($fleetGroup, ['thuong', 'tour'], true)
            ) {
                throw new InvalidArgumentException('Vui lòng nhập biển số hợp lệ, chọn loại xe, đội xe và trạng thái.');
            }
            if ($supplierId !== null) {
                $supplierExists = admin_fetch_one(
                    'SELECT ma_ben_cung_cap FROM ben_cung_cap_xe WHERE ma_ben_cung_cap=? AND trang_thai=?',
                    'is',
                    [$supplierId, 'hoat_dong']
                );
                if (!$supplierExists) {
                    throw new InvalidArgumentException('Bên cung cấp đã chọn không hoạt động hoặc không tồn tại.');
                }
            }
            if ($id) {
                $stmt = $conn->prepare('UPDATE xe SET ma_loai_xe = ?, ma_ben_cung_cap = ?, bien_so = ?, ten_xe = ?, trang_thai = ?, nhom_phan_bo = ? WHERE ma_xe = ?');
                $stmt->bind_param('iissssi', $typeId, $supplierId, $plate, $name, $status, $fleetGroup, $id);
                $stmt->execute();
                $stmt->close();
                $vehicleLogId = $id;
            } else {
                $conn->begin_transaction();
                try {
                    $stmt = $conn->prepare('INSERT INTO xe (ma_loai_xe, ma_ben_cung_cap, bien_so, ten_xe, trang_thai, nhom_phan_bo) VALUES (?, ?, ?, ?, ?, ?)');
                    $stmt->bind_param('iissss', $typeId, $supplierId, $plate, $name, $status, $fleetGroup);
                    $stmt->execute();
                    $vehicleLogId = (int) $conn->insert_id;
                    $createdSeatCount = fleet_generate_default_seat_map($conn, $vehicleLogId, $typeId);
                    $conn->commit();
                } catch (Throwable $exception) {
                    $conn->rollback();
                    throw $exception;
                } finally {
                    if (isset($stmt) && $stmt instanceof mysqli_stmt) {
                        $stmt->close();
                    }
                }
            }
            admin_log($id ? 'vehicle.update' : 'vehicle.create', 'xe', $vehicleLogId, $plate . ' · ' . $status);
            $upcoming = $status === 'hoat_dong' ? 0 : (int) admin_scalar("SELECT COUNT(*) FROM chuyen_xe WHERE ma_xe = ? AND trang_thai IN ('mo_ban', 'het_cho') AND gio_khoi_hanh > NOW()", 'i', [$vehicleLogId]);
            admin_flash($upcoming > 0 ? 'error' : 'success', $upcoming > 0
                ? 'Đã lưu xe, nhưng xe còn ' . $upcoming . ' chuyến sắp chạy: hãy đổi xe cho các chuyến đó ở mục Chuyến xe.'
                : ($id
                    ? 'Đã cập nhật thông tin xe.'
                    : 'Đã thêm xe và tạo sơ đồ ghế mặc định gồm ' . $createdSeatCount . ' ghế. Hãy tạo chuyến cho xe ở mục Chuyến xe trước khi bán vé.'));
        } elseif ($action === 'generate_seats') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $vehicle = $id
                ? admin_fetch_one('SELECT ma_xe, ma_loai_xe, bien_so FROM xe WHERE ma_xe = ?', 'i', [$id])
                : null;
            if (!$vehicle) {
                throw new InvalidArgumentException('Không tìm thấy xe cần tạo sơ đồ ghế.');
            }
            $conn->begin_transaction();
            try {
                $createdSeatCount = fleet_generate_default_seat_map($conn, (int) $vehicle['ma_xe'], (int) $vehicle['ma_loai_xe']);
                $conn->commit();
            } catch (Throwable $exception) {
                $conn->rollback();
                throw $exception;
            }
            admin_log('seat.generate', 'xe', (int) $vehicle['ma_xe'], $vehicle['bien_so'] . ' · ' . $createdSeatCount . ' ghế');
            admin_flash('success', 'Đã tạo sơ đồ ghế mặc định gồm ' . $createdSeatCount . ' ghế. Hãy tạo chuyến cho xe ở mục Chuyến xe trước khi bán vé.');
        } elseif ($action === 'save_seat') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $carId = filter_var($_POST['car_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $seatNumber = admin_post_string('seat_number', 10);
            $floor = filter_var($_POST['floor'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 9]]);
            if (!$carId || $seatNumber === '' || !$floor) {
                throw new InvalidArgumentException('Xe, mã ghế và tầng là bắt buộc.');
            }
            $stmt = $conn->prepare('SELECT ma_ghe FROM ghe_xe WHERE ma_xe = ? AND so_ghe = ? AND ma_ghe <> ? LIMIT 1');
            $stmt->bind_param('isi', $carId, $seatNumber, $id);
            $stmt->execute();
            $duplicate = $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($duplicate) {
                throw new InvalidArgumentException('Xe này đã có mã ghế đó.');
            }
            if ($id) {
                $stmt = $conn->prepare('UPDATE ghe_xe SET ma_xe = ?, so_ghe = ?, tang = ? WHERE ma_ghe = ?');
                $stmt->bind_param('isii', $carId, $seatNumber, $floor, $id);
            } else {
                $stmt = $conn->prepare('INSERT INTO ghe_xe (ma_xe, so_ghe, tang) VALUES (?, ?, ?)');
                $stmt->bind_param('isi', $carId, $seatNumber, $floor);
            }
            $stmt->execute();
            $stmt->close();
            admin_log($id ? 'seat.update' : 'seat.create', 'ghe_xe', $id ?: $conn->insert_id, 'Xe #' . $carId . ' · ghế ' . $seatNumber);
            admin_flash('success', $id ? 'Đã cập nhật ghế xe.' : 'Đã thêm ghế xe.');
        } elseif ($action === 'delete_seat') {
            $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) {
                throw new InvalidArgumentException('Mã ghế không hợp lệ.');
            }
            $stmt = $conn->prepare('DELETE FROM ghe_xe WHERE ma_ghe = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            admin_log('seat.delete', 'ghe_xe', $id);
            admin_flash('success', 'Đã xóa ghế chưa được sử dụng.');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        admin_redirect('fleet.php');
    } catch (InvalidArgumentException $exception) {
        $error = $exception->getMessage();
    } catch (mysqli_sql_exception $exception) {
        error_log('Admin fleet operation failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thay đổi. Có thể dữ liệu đang được chuyến xe/đặt vé sử dụng hoặc mã đã tồn tại.';
    }
}

$stops = $conn->query('SELECT * FROM diem_dung ORDER BY tinh_thanh, ten_diem_dung')->fetch_all(MYSQLI_ASSOC);
$routes = $conn->query(
    'SELECT td.*, dd1.ten_diem_dung AS diem_di, dd2.ten_diem_dung AS diem_den
     FROM tuyen_duong td
     INNER JOIN diem_dung dd1 ON dd1.ma_diem_dung = td.ma_diem_di
     INNER JOIN diem_dung dd2 ON dd2.ma_diem_dung = td.ma_diem_den
     ORDER BY td.ten_tuyen'
)->fetch_all(MYSQLI_ASSOC);
$routeDistances = [];
$routeDurations = [];
foreach ($routes as $route) {
    if ($route['khoang_cach_km'] !== null) {
        $routeDistances[(int) $route['ma_diem_di'] . ':' . (int) $route['ma_diem_den']] = (float) $route['khoang_cach_km'];
    }
    if ($route['thoi_gian_phut'] !== null) {
        $routeDurations[(int) $route['ma_diem_di'] . ':' . (int) $route['ma_diem_den']] = (int) $route['thoi_gian_phut'];
    }
}
$vehicleTypes = $conn->query('SELECT ma_loai_xe, ten_loai_xe FROM loai_xe ORDER BY ten_loai_xe')->fetch_all(MYSQLI_ASSOC);
$vehicleSuppliers = $conn->query(
    'SELECT ma_ben_cung_cap, ten_ben_cung_cap
     FROM ben_cung_cap_xe
     WHERE trang_thai = "hoat_dong"
     ORDER BY ten_ben_cung_cap'
)->fetch_all(MYSQLI_ASSOC);
$vehicles = $conn->query(
    'SELECT x.*, lx.ten_loai_xe, lx.so_ghe AS suc_chua,
        bc.ten_ben_cung_cap,
        (SELECT COUNT(*) FROM ghe_xe gx WHERE gx.ma_xe = x.ma_xe) AS so_ghe
     FROM xe x INNER JOIN loai_xe lx ON lx.ma_loai_xe = x.ma_loai_xe
     LEFT JOIN ben_cung_cap_xe bc ON bc.ma_ben_cung_cap = x.ma_ben_cung_cap
     ORDER BY x.bien_so'
)->fetch_all(MYSQLI_ASSOC);
$vehicleSupplierList = $conn->query(
    'SELECT bc.*,
        (SELECT COUNT(*) FROM xe x WHERE x.ma_ben_cung_cap = bc.ma_ben_cung_cap) AS so_xe
     FROM ben_cung_cap_xe bc
     ORDER BY bc.trang_thai DESC, bc.ten_ben_cung_cap'
)->fetch_all(MYSQLI_ASSOC);
$seats = $conn->query(
    'SELECT gx.*, x.bien_so, x.ten_xe
     FROM ghe_xe gx INNER JOIN xe x ON x.ma_xe = gx.ma_xe
     ORDER BY x.bien_so, gx.tang, gx.so_ghe'
)->fetch_all(MYSQLI_ASSOC);
$editStop = null;
$editRoute = null;
$editVehicle = null;
$editSeat = null;
$editSupplier = null;
foreach ([['diem_dung', 'ma_diem_dung', $stopId, 'editStop'], ['tuyen_duong', 'ma_tuyen', $routeId, 'editRoute'], ['xe', 'ma_xe', $vehicleId, 'editVehicle'], ['ghe_xe', 'ma_ghe', $seatId, 'editSeat'], ['ben_cung_cap_xe', 'ma_ben_cung_cap', $supplierId, 'editSupplier']] as [$table, $primaryKey, $id, $variable]) {
    if ($id) {
        $stmt = $conn->prepare("SELECT * FROM `$table` WHERE `$primaryKey` = ?");
        $stmt->bind_param('i', $id);
        $stmt->execute();
        $$variable = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

$activePage = 'fleet';
$pageTitle = 'Tuyến & đội xe';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Danh mục vận hành</h2><p class="muted">Quản lý điểm dừng, tuyến đường, phương tiện và sơ đồ ghế.</p></div></div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>
<nav class="section-tabs" aria-label="Các danh mục đội xe">
    <?php if ($canRoutes): ?><a href="#stops">Điểm dừng</a><a href="#routes">Tuyến đường</a><?php endif; ?>
    <?php if ($canVehicles): ?><a href="#suppliers">Bên cung cấp</a><a href="#vehicles">Xe</a><a href="#seats">Ghế xe</a><?php endif; ?>
</nav>

<?php if ($canRoutes): ?>
<section class="card" id="stops">
    <div class="card-head"><h2><?= $editStop ? 'Sửa điểm dừng' : 'Thêm điểm dừng' ?></h2><?php if ($editStop): ?><a class="button button-light button-small" href="fleet.php#stops">Hủy sửa</a><?php endif; ?></div>
    <form method="post" action="fleet.php#stops" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_stop"><input type="hidden" name="id" value="<?= (int) ($editStop['ma_diem_dung'] ?? 0) ?>">
        <div class="grid-3">
            <label>Tên điểm dừng<input name="name" maxlength="120" required value="<?= admin_e($editStop['ten_diem_dung'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="address" maxlength="255" required value="<?= admin_e($editStop['dia_chi'] ?? '') ?>"></label>
            <label>Tỉnh / thành<input name="province" maxlength="100" required value="<?= admin_e($editStop['tinh_thanh'] ?? '') ?>"></label>
            <label>Số điện thoại<input name="phone" maxlength="20" value="<?= admin_e($editStop['so_dien_thoai'] ?? '') ?>"></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editStop ? 'Lưu điểm dừng' : 'Thêm điểm dừng' ?></button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Tên điểm dừng</th><th>Địa chỉ</th><th>Tỉnh/thành</th><th>Điện thoại</th><th></th></tr></thead><tbody>
        <?php foreach ($stops as $stop): ?><tr><td><strong><?= admin_e($stop['ten_diem_dung']) ?></strong></td><td><?= admin_e($stop['dia_chi']) ?></td><td><?= admin_e($stop['tinh_thanh']) ?></td><td><?= admin_e($stop['so_dien_thoai'] ?: '—') ?></td><td><a class="button button-light button-small" href="fleet.php?edit_stop=<?= (int) $stop['ma_diem_dung'] ?>#stops">Sửa</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>

<section class="card" id="routes">
    <div class="card-head"><h2><?= $editRoute ? 'Sửa tuyến đường' : 'Thêm tuyến đường' ?></h2><?php if ($editRoute): ?><a class="button button-light button-small" href="fleet.php#routes">Hủy sửa</a><?php endif; ?></div>
    <form method="post" action="fleet.php#routes" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_route"><input type="hidden" name="id" value="<?= (int) ($editRoute['ma_tuyen'] ?? 0) ?>">
        <div class="grid-3">
            <label>Mã tuyến (slug)<input id="route-slug" name="slug" maxlength="150" pattern="[a-z0-9]+(-[a-z0-9]+)*" required readonly value="<?= admin_e($editRoute['slug'] ?? '') ?>"><small>Tự sinh theo tỉnh/thành của điểm đi và điểm đến.</small></label>
            <label>Nhóm tuyến<?php if (($editRoute['nhom_tuyen'] ?? '') === 'Du lịch'): ?><input value="Du lịch" readonly><small>Nhóm Du lịch được quản lý trong mục Tour du lịch.</small><?php else: ?><select name="route_group" required><option value="">Chọn nhóm tuyến</option><?php foreach ($routeGroups as $group): ?><option value="<?= admin_e($group) ?>" <?= ($editRoute['nhom_tuyen'] ?? '') === $group ? 'selected' : '' ?>><?= admin_e($group) ?></option><?php endforeach; ?></select><?php endif; ?></label>
            <label>Tên tuyến<select name="name" required><option value="">Chọn tên tuyến</option><?php foreach ($routeNames as $routeName): ?><option value="<?= admin_e($routeName['ten_tuyen']) ?>" <?= ($editRoute['ten_tuyen'] ?? '') === $routeName['ten_tuyen'] ? 'selected' : '' ?>><?= admin_e($routeName['ten_tuyen']) ?></option><?php endforeach; ?></select></label>
            <label>Điểm đi<select id="route-origin" name="origin_id" required><option value="">Chọn điểm đi</option><?php foreach ($stops as $stop): ?><option value="<?= (int) $stop['ma_diem_dung'] ?>" data-province-slug="<?= admin_e(admin_slugify($stop['tinh_thanh'])) ?>" <?= (int) ($editRoute['ma_diem_di'] ?? 0) === (int) $stop['ma_diem_dung'] ? 'selected' : '' ?>><?= admin_e($stop['ten_diem_dung'] . ' · ' . $stop['tinh_thanh']) ?></option><?php endforeach; ?></select></label>
            <label>Điểm đến<select id="route-destination" name="destination_id" required><option value="">Chọn điểm đến</option><?php foreach ($stops as $stop): ?><option value="<?= (int) $stop['ma_diem_dung'] ?>" data-province-slug="<?= admin_e(admin_slugify($stop['tinh_thanh'])) ?>" <?= (int) ($editRoute['ma_diem_den'] ?? 0) === (int) $stop['ma_diem_dung'] ? 'selected' : '' ?>><?= admin_e($stop['ten_diem_dung'] . ' · ' . $stop['tinh_thanh']) ?></option><?php endforeach; ?></select></label>
            <label>Khoảng cách (km)<input id="route-distance" type="number" min="0" step="0.1" name="distance" value="<?= admin_e($editRoute['khoang_cach_km'] ?? '') ?>"><small>Tự lấy từ tuyến ngược nếu đã có dữ liệu; nếu chưa có, nhập thủ công.</small></label>
            <label>Thời gian (phút)<input id="route-duration" type="number" min="0" step="1" name="duration" value="<?= admin_e($editRoute['thoi_gian_phut'] ?? '') ?>"><small>Tự lấy từ tuyến ngược nếu đã có dữ liệu; nếu chưa có, nhập thủ công.</small></label>
            <label>Giá vé ghế ngồi (VNĐ)<input type="number" min="0" step="1000" name="base_price" required value="<?= admin_e($editRoute['gia_ve_co_ban'] ?? '') ?>"></label>
            <label>Giá vé giường nằm (VNĐ)<input type="number" min="0" step="1000" name="bed_price" value="<?= admin_e($editRoute['gia_ve_giuong_nam'] ?? '') ?>"></label>
            <label>Trạng thái<select name="status"><option value="hoat_dong" <?= ($editRoute['trang_thai'] ?? 'hoat_dong') === 'hoat_dong' ? 'selected' : '' ?>>Hoạt động</option><option value="tam_ngung" <?= ($editRoute['trang_thai'] ?? '') === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option></select></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editRoute ? 'Lưu tuyến' : 'Thêm tuyến' ?></button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Tuyến</th><th>Điểm đi - đến</th><th>Khoảng cách</th><th>Giá ghế</th><th>Giá giường</th><th>Trạng thái</th><th></th></tr></thead><tbody>
        <?php foreach ($routes as $route): ?><tr><td><strong><?= admin_e($route['ten_tuyen']) ?></strong></td><td><?= admin_e($route['diem_di'] . ' → ' . $route['diem_den']) ?></td><td><?= admin_e($route['khoang_cach_km'] === null ? '—' : $route['khoang_cach_km'] . ' km') ?></td><td><?= admin_e(admin_money($route['gia_ve_co_ban'])) ?></td><td><?= $route['gia_ve_giuong_nam'] === null ? '—' : admin_e(admin_money($route['gia_ve_giuong_nam'])) ?></td><td><span class="<?= admin_e(admin_status_class($route['trang_thai'])) ?>"><?= admin_e(admin_status_label($route['trang_thai'])) ?></span></td><td><a class="button button-light button-small" href="fleet.php?edit_route=<?= (int) $route['ma_tuyen'] ?>#routes">Sửa</a></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>

<?php endif; ?>

<?php if ($canVehicles): ?>
<section class="card" id="suppliers">
    <div class="card-head"><h2><?= $editSupplier ? 'Sửa bên cung cấp xe' : 'Thêm bên cung cấp xe' ?></h2><?php if ($editSupplier): ?><a class="button button-light button-small" href="fleet.php#suppliers">Hủy sửa</a><?php endif; ?></div>
    <form method="post" action="fleet.php#suppliers" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save_supplier">
        <input type="hidden" name="id" value="<?= (int) ($editSupplier['ma_ben_cung_cap'] ?? 0) ?>">
        <div class="grid-3">
            <label>Tên bên cung cấp<input name="supplier_name" maxlength="180" required value="<?= admin_e($editSupplier['ten_ben_cung_cap'] ?? '') ?>"></label>
            <label>Người liên hệ<input name="contact_name" maxlength="120" value="<?= admin_e($editSupplier['nguoi_lien_he'] ?? '') ?>"></label>
            <label>Số điện thoại<input name="supplier_phone" maxlength="20" value="<?= admin_e($editSupplier['so_dien_thoai'] ?? '') ?>"></label>
            <label>Email<input type="email" name="supplier_email" maxlength="150" value="<?= admin_e($editSupplier['email'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="supplier_address" maxlength="255" value="<?= admin_e($editSupplier['dia_chi'] ?? '') ?>"></label>
            <label>Trạng thái<select name="supplier_status"><option value="hoat_dong" <?= ($editSupplier['trang_thai'] ?? 'hoat_dong') === 'hoat_dong' ? 'selected' : '' ?>>Hoạt động</option><option value="tam_ngung" <?= ($editSupplier['trang_thai'] ?? '') === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option></select></label>
        </div>
        <label>Ghi chú<textarea name="supplier_note" maxlength="500" rows="2"><?= admin_e($editSupplier['ghi_chu'] ?? '') ?></textarea></label>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editSupplier ? 'Lưu bên cung cấp' : 'Thêm bên cung cấp' ?></button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Bên cung cấp</th><th>Liên hệ</th><th>Điện thoại / Email</th><th>Số xe</th><th>Trạng thái</th><th></th></tr></thead><tbody>
        <?php if (!$vehicleSupplierList): ?><tr><td colspan="6" class="empty-state">Chưa có bên cung cấp xe.</td></tr><?php endif; ?>
        <?php foreach ($vehicleSupplierList as $supplier): ?>
            <tr>
                <td><strong><?= admin_e($supplier['ten_ben_cung_cap']) ?></strong><?php if (!empty($supplier['dia_chi'])): ?><br><span class="muted small"><?= admin_e($supplier['dia_chi']) ?></span><?php endif; ?></td>
                <td><?= admin_e($supplier['nguoi_lien_he'] ?: '—') ?></td>
                <td><?= admin_e($supplier['so_dien_thoai'] ?: '—') ?><br><?= admin_e($supplier['email'] ?: '—') ?></td>
                <td><?= (int) $supplier['so_xe'] ?> xe</td>
                <td><span class="<?= admin_e(admin_status_class($supplier['trang_thai'])) ?>"><?= admin_e(admin_status_label($supplier['trang_thai'])) ?></span></td>
                <td><a class="button button-light button-small" href="fleet.php?edit_supplier=<?= (int) $supplier['ma_ben_cung_cap'] ?>#suppliers">Sửa</a></td>
            </tr>
        <?php endforeach; ?>
    </tbody></table></div>
</section>

<section class="card" id="vehicles">
    <div class="card-head"><h2><?= $editVehicle ? 'Sửa thông tin xe' : 'Thêm xe' ?></h2><?php if ($editVehicle): ?><a class="button button-light button-small" href="fleet.php#vehicles">Hủy sửa</a><?php endif; ?></div>
    <form method="post" action="fleet.php#vehicles" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_vehicle"><input type="hidden" name="id" value="<?= (int) ($editVehicle['ma_xe'] ?? 0) ?>">
        <div class="grid-3">
            <label>Biển số<input name="plate" maxlength="20" required value="<?= admin_e($editVehicle['bien_so'] ?? '') ?>"></label>
            <label>Tên xe<input name="name" maxlength="100" value="<?= admin_e($editVehicle['ten_xe'] ?? '') ?>"></label>
            <label>Loại xe<select name="type_id" required><option value="">Chọn loại xe</option><?php foreach ($vehicleTypes as $type): ?><option value="<?= (int) $type['ma_loai_xe'] ?>" <?= (int) ($editVehicle['ma_loai_xe'] ?? 0) === (int) $type['ma_loai_xe'] ? 'selected' : '' ?>><?= admin_e($type['ten_loai_xe']) ?></option><?php endforeach; ?></select></label>
            <label>Bên cung cấp xe<select name="supplier_id"><option value="">Chưa gán bên cung cấp</option><?php foreach ($vehicleSuppliers as $supplier): ?><option value="<?= (int) $supplier['ma_ben_cung_cap'] ?>" <?= (int) ($editVehicle['ma_ben_cung_cap'] ?? 0) === (int) $supplier['ma_ben_cung_cap'] ? 'selected' : '' ?>><?= admin_e($supplier['ten_ben_cung_cap']) ?></option><?php endforeach; ?></select></label>
            <label>Đội xe
                <select name="fleet_group" required>
                    <option value="thuong" <?= ($editVehicle['nhom_phan_bo'] ?? 'thuong') === 'thuong' ? 'selected' : '' ?>>Xe tuyến thường xuyên</option>
                    <option value="tour" <?= ($editVehicle['nhom_phan_bo'] ?? '') === 'tour' ? 'selected' : '' ?>>Xe phục vụ gói du lịch</option>
                </select>
            </label>
            <label>Trạng thái<select name="status"><?php foreach (['hoat_dong', 'bao_tri', 'ngung_hoat_dong'] as $option): ?><option value="<?= admin_e($option) ?>" <?= ($editVehicle['trang_thai'] ?? 'hoat_dong') === $option ? 'selected' : '' ?>><?= admin_e(admin_status_label($option)) ?></option><?php endforeach; ?></select></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editVehicle ? 'Lưu xe' : 'Thêm xe' ?></button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Biển số / tên xe</th><th>Loại xe</th><th>Đội xe</th><th>Bên cung cấp</th><th>Ghế</th><th>Trạng thái</th><th></th></tr></thead><tbody>
        <?php foreach ($vehicles as $vehicle): ?><tr><td><strong><?= admin_e($vehicle['bien_so']) ?></strong><br><?= admin_e($vehicle['ten_xe'] ?: 'Chưa đặt tên') ?></td><td><?= admin_e($vehicle['ten_loai_xe']) ?></td><td><span class="status <?= ($vehicle['nhom_phan_bo'] ?? 'thuong') === 'tour' ? 'status-warn' : 'status-success' ?>"><?= ($vehicle['nhom_phan_bo'] ?? 'thuong') === 'tour' ? 'Gói du lịch' : 'Tuyến thường xuyên' ?></span></td><td><?= admin_e($vehicle['ten_ben_cung_cap'] ?: 'Chưa gán') ?></td><td><?= (int) $vehicle['so_ghe'] ?> / <?= (int) $vehicle['suc_chua'] ?></td><td><span class="<?= admin_e(admin_status_class($vehicle['trang_thai'])) ?>"><?= admin_e(admin_status_label($vehicle['trang_thai'])) ?></span></td><td class="inline-form"><a class="button button-light button-small" href="fleet.php?edit_vehicle=<?= (int) $vehicle['ma_xe'] ?>#vehicles">Sửa</a><?php if ((int) $vehicle['so_ghe'] === 0): ?><form method="post" action="fleet.php#vehicles" onsubmit="return confirm('Tạo sơ đồ ghế mặc định theo sức chứa xe này?');"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="generate_seats"><input type="hidden" name="id" value="<?= (int) $vehicle['ma_xe'] ?>"><button class="button button-light button-small" type="submit">Tạo sơ đồ ghế</button></form><?php endif; ?></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>

<section class="card" id="seats">
    <div class="card-head"><h2><?= $editSeat ? 'Sửa ghế xe' : 'Thêm ghế xe' ?></h2><?php if ($editSeat): ?><a class="button button-light button-small" href="fleet.php#seats">Hủy sửa</a><?php endif; ?></div>
    <form method="post" action="fleet.php#seats" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="save_seat"><input type="hidden" name="id" value="<?= (int) ($editSeat['ma_ghe'] ?? 0) ?>">
        <div class="grid-3">
            <label>Xe<select name="car_id" required><option value="">Chọn xe</option><?php foreach ($vehicles as $vehicle): ?><option value="<?= (int) $vehicle['ma_xe'] ?>" <?= (int) ($editSeat['ma_xe'] ?? 0) === (int) $vehicle['ma_xe'] ? 'selected' : '' ?>><?= admin_e($vehicle['bien_so'] . ' · ' . ($vehicle['ten_xe'] ?: 'Xe #' . $vehicle['ma_xe'])) ?></option><?php endforeach; ?></select></label>
            <label>Mã ghế<input name="seat_number" maxlength="10" required value="<?= admin_e($editSeat['so_ghe'] ?? '') ?>"></label>
            <label>Tầng<input type="number" min="1" max="9" name="floor" required value="<?= admin_e($editSeat['tang'] ?? 1) ?>"></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editSeat ? 'Lưu ghế' : 'Thêm ghế' ?></button></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>Xe</th><th>Mã ghế</th><th>Tầng</th><th></th></tr></thead><tbody>
        <?php foreach ($seats as $seat): ?><tr><td><strong><?= admin_e($seat['bien_so']) ?></strong> · <?= admin_e($seat['ten_xe'] ?: 'Xe #' . $seat['ma_xe']) ?></td><td><?= admin_e($seat['so_ghe']) ?></td><td><?= (int) $seat['tang'] ?></td><td class="inline-form"><a class="button button-light button-small" href="fleet.php?edit_seat=<?= (int) $seat['ma_ghe'] ?>#seats">Sửa</a><form method="post" action="fleet.php#seats" onsubmit="return confirm('Xóa ghế này? Ghế đã nằm trong vé sẽ không thể xóa.');"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="delete_seat"><input type="hidden" name="id" value="<?= (int) $seat['ma_ghe'] ?>"><button class="button button-danger button-small" type="submit">Xóa</button></form></td></tr><?php endforeach; ?>
    </tbody></table></div>
</section>
<?php endif; ?>
<?php if ($canRoutes): ?>
<script>
    (function () {
        var slugInput = document.getElementById('route-slug');
        var origin = document.getElementById('route-origin');
        var destination = document.getElementById('route-destination');
        var distanceInput = document.getElementById('route-distance');
        var durationInput = document.getElementById('route-duration');
        var routeDistances = <?= json_encode($routeDistances, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        var routeDurations = <?= json_encode($routeDurations, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) ?>;
        if (!slugInput || !origin || !destination) return;

        function updateRouteSlug() {
            var originSlug = origin.options[origin.selectedIndex].getAttribute('data-province-slug') || '';
            var destinationSlug = destination.options[destination.selectedIndex].getAttribute('data-province-slug') || '';
            slugInput.value = originSlug && destinationSlug ? originSlug + '-' + destinationSlug : '';
        }

        function updateRouteDistance() {
            if (!distanceInput) return;
            var originId = origin.value;
            var destinationId = destination.value;
            var distance = routeDistances[originId + ':' + destinationId];
            if (distance === undefined) {
                distance = routeDistances[destinationId + ':' + originId];
            }
            distanceInput.value = distance === undefined ? '' : distance;
        }

        function updateRouteDuration() {
            if (!durationInput) return;
            var originId = origin.value;
            var destinationId = destination.value;
            var duration = routeDurations[originId + ':' + destinationId];
            if (duration === undefined) {
                duration = routeDurations[destinationId + ':' + originId];
            }
            durationInput.value = duration === undefined ? '' : duration;
        }

        origin.addEventListener('change', updateRouteSlug);
        destination.addEventListener('change', updateRouteSlug);
        origin.addEventListener('change', updateRouteDistance);
        destination.addEventListener('change', updateRouteDistance);
        origin.addEventListener('change', updateRouteDuration);
        destination.addEventListener('change', updateRouteDuration);
    }());
</script>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
