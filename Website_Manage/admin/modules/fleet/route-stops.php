<?php
/*
 * Manage route rest stops and the ordered route-to-stop schedule.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('tuyen');

$error = '';
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$uploadedFileName = null;
$imageSaved = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);

    try {
        if ($action === 'save_stop') {
            $id = filter_var($_POST['stop_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $existing = $id ? admin_fetch_one('SELECT * FROM tram_dung_chan WHERE ma_tram=?', 'i', [$id]) : null;
            if ($id && !$existing) {
                throw new InvalidArgumentException('Không tìm thấy trạm dừng chân cần cập nhật.');
            }
            $name = trim(admin_post_string('name', 150));
            $address = trim(admin_post_string('address', 255));
            $province = trim(admin_post_string('province', 100));
            $amenities = trim(admin_post_string('amenities', 500));
            $openingHours = trim(admin_post_string('opening_hours', 100));
            $phone = trim(admin_post_string('phone', 20));
            $operator = admin_post_string('operator', 20);
            $status = admin_post_string('status', 20);
            $latitudeRaw = trim(admin_post_string('latitude', 30));
            $longitudeRaw = trim(admin_post_string('longitude', 30));
            $latitude = $latitudeRaw === '' ? null : filter_var($latitudeRaw, FILTER_VALIDATE_FLOAT);
            $longitude = $longitudeRaw === '' ? null : filter_var($longitudeRaw, FILTER_VALIDATE_FLOAT);

            if ($name === '' || $address === '' || $province === ''
                || !admin_valid_enum($operator, ['noi_bo', 'doi_tac'])
                || !admin_valid_enum($status, ['hoat_dong', 'tam_ngung'])) {
                throw new InvalidArgumentException('Vui lòng nhập tên, địa chỉ, tỉnh/thành và chọn trạng thái hợp lệ.');
            }
            if ($phone !== '' && preg_match('/^[+0-9().\s-]{6,20}$/', $phone) !== 1) {
                throw new InvalidArgumentException('Số hotline của trạm không hợp lệ.');
            }
            if (($latitudeRaw === '') !== ($longitudeRaw === '')
                || ($latitudeRaw !== '' && ($latitude === false || $longitude === false
                    || $latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180))) {
                throw new InvalidArgumentException('Tọa độ phải có đủ vĩ độ, kinh độ và nằm trong giới hạn hợp lệ.');
            }

            $uploadedFileName = admin_upload_image('image', 'rest-stops', 'stop');
            $imagePath = $uploadedFileName !== null
                ? 'storage/uploads/rest-stops/' . $uploadedFileName
                : ($existing['hinh_anh'] ?? null);
            if ($existing && $uploadedFileName === null && ($_POST['remove_image'] ?? '') === '1') {
                $imagePath = null;
            }

            if ($id) {
                admin_exec(
                    'UPDATE tram_dung_chan
                     SET ten_tram=?, dia_chi=?, tinh_thanh=?, tien_ich=?, gio_mo_cua=?, hotline=?,
                         loai_don_vi=?, vi_do=?, kinh_do=?, trang_thai=?, hinh_anh=?
                     WHERE ma_tram=?',
                    'sssssssddssi',
                    [$name, $address, $province, $amenities, $openingHours, $phone, $operator, $latitude, $longitude, $status, $imagePath, $id]
                );
                $imageSaved = true;
                if (($existing['hinh_anh'] ?? null) !== $imagePath) {
                    route_stop_cleanup_image($existing['hinh_anh'] ?? null);
                }
                admin_log('route_stop.update', 'tram_dung_chan', $id, $name . ' · ' . $province);
                admin_flash('success', 'Đã cập nhật trạm dừng chân.');
            } else {
                admin_exec(
                    'INSERT INTO tram_dung_chan
                     (ten_tram, dia_chi, tinh_thanh, tien_ich, gio_mo_cua, hotline, loai_don_vi, vi_do, kinh_do, trang_thai, hinh_anh)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'sssssssddss',
                    [$name, $address, $province, $amenities, $openingHours, $phone, $operator, $latitude, $longitude, $status, $imagePath]
                );
                $imageSaved = true;
                admin_log('route_stop.create', 'tram_dung_chan', (int) $conn->insert_id, $name . ' · ' . $province);
                admin_flash('success', 'Đã thêm trạm dừng chân.');
            }
        } elseif ($action === 'assign_stop') {
            $routeId = filter_var($_POST['route_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $stopId = filter_var($_POST['stop_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $order = filter_var($_POST['stop_order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100]]);
            $minutes = filter_var($_POST['stop_minutes'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 360]]);
            $note = trim(admin_post_string('note', 255));
            if (!$routeId || !$stopId || $order === false || $minutes === false) {
                throw new InvalidArgumentException('Vui lòng chọn tuyến, trạm và nhập thứ tự/thời gian dừng hợp lệ.');
            }
            if (!admin_fetch_one("SELECT ma_tuyen FROM tuyen_duong WHERE ma_tuyen=? AND trang_thai='hoat_dong'", 'i', [$routeId])
                || !admin_fetch_one("SELECT ma_tram FROM tram_dung_chan WHERE ma_tram=? AND trang_thai='hoat_dong'", 'i', [$stopId])) {
                throw new InvalidArgumentException('Chỉ có thể gắn trạm đang hoạt động vào tuyến đang hoạt động.');
            }
            $duplicateOrder = admin_fetch_one(
                'SELECT ma_tram FROM tuyen_tram_dung WHERE ma_tuyen=? AND thu_tu=? AND ma_tram<>?',
                'iii',
                [$routeId, $order, $stopId]
            );
            if ($duplicateOrder) {
                throw new InvalidArgumentException('Thứ tự này đã được dùng trên tuyến. Hãy chọn số thứ tự khác.');
            }
            admin_exec(
                'INSERT INTO tuyen_tram_dung (ma_tuyen, ma_tram, thu_tu, thoi_gian_dung_phut, ghi_chu)
                 VALUES (?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE thu_tu=VALUES(thu_tu), thoi_gian_dung_phut=VALUES(thoi_gian_dung_phut), ghi_chu=VALUES(ghi_chu)',
                'iiiis',
                [$routeId, $stopId, $order, $minutes, $note]
            );
            admin_log('route_stop.assign', 'tuyen_tram_dung', $routeId, 'Gắn trạm #' . $stopId . ' vào tuyến #' . $routeId);
            admin_flash('success', 'Đã lưu trạm và thời gian dừng trên tuyến.');
        } elseif ($action === 'remove_stop') {
            $routeId = filter_var($_POST['route_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $stopId = filter_var($_POST['stop_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            if (!$routeId || !$stopId) {
                throw new InvalidArgumentException('Tuyến hoặc trạm không hợp lệ.');
            }
            admin_exec('DELETE FROM tuyen_tram_dung WHERE ma_tuyen=? AND ma_tram=?', 'ii', [$routeId, $stopId]);
            admin_log('route_stop.remove', 'tuyen_tram_dung', $routeId, 'Gỡ trạm #' . $stopId . ' khỏi tuyến #' . $routeId);
            admin_flash('success', 'Đã gỡ trạm khỏi tuyến.');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
        admin_redirect('route-stops.php');
    } catch (InvalidArgumentException $exception) {
        if ($uploadedFileName !== null && !$imageSaved) {
            route_stop_cleanup_image('storage/uploads/rest-stops/' . $uploadedFileName);
        }
        $error = $exception->getMessage();
    } catch (mysqli_sql_exception $exception) {
        if ($uploadedFileName !== null && !$imageSaved) {
            route_stop_cleanup_image('storage/uploads/rest-stops/' . $uploadedFileName);
        }
        error_log('Route stop management failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thay đổi. Vui lòng kiểm tra dữ liệu tuyến/trạm rồi thử lại.';
    } catch (Throwable $exception) {
        if ($uploadedFileName !== null && !$imageSaved) {
            route_stop_cleanup_image('storage/uploads/rest-stops/' . $uploadedFileName);
        }
        error_log('Route stop management failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thông tin trạm. Vui lòng thử lại.';
    }
}

function route_stop_cleanup_image(?string $path): void
{
    $prefix = 'storage/uploads/rest-stops/';
    if ($path === null || strpos($path, $prefix) !== 0) {
        return;
    }
    $fileName = substr($path, strlen($prefix));
    if (preg_match('/^stop-[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $fileName) === 1) {
        admin_remove_uploaded_image('rest-stops', $fileName, 'stop');
    }
}

$editStop = $editId ? admin_fetch_one('SELECT * FROM tram_dung_chan WHERE ma_tram=?', 'i', [$editId]) : null;
$routes = admin_fetch_all(
    "SELECT ma_tuyen, ten_tuyen FROM tuyen_duong WHERE trang_thai='hoat_dong' ORDER BY ten_tuyen"
);
$stops = admin_fetch_all('SELECT * FROM tram_dung_chan ORDER BY tinh_thanh, ten_tram');
$routeStops = admin_fetch_all(
    'SELECT tt.ma_tuyen, tt.ma_tram, tt.thu_tu, tt.thoi_gian_dung_phut, tt.ghi_chu,
            td.ten_tuyen, tdc.ten_tram, tdc.tinh_thanh
     FROM tuyen_tram_dung tt
     INNER JOIN tuyen_duong td ON td.ma_tuyen=tt.ma_tuyen
     INNER JOIN tram_dung_chan tdc ON tdc.ma_tram=tt.ma_tram
     ORDER BY td.ten_tuyen, tt.thu_tu'
);

$activePage = 'route-stops';
$pageTitle = 'Trạm dừng chân theo tuyến';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Trạm dừng chân theo tuyến</h2><p class="muted">Quản lý thông tin trạm và thứ tự ghé, thời gian dừng dự kiến trên từng tuyến.</p></div>
    <a class="button button-light" href="<?= admin_e(admin_project_url('Website_Customer/pages/DiemDungChan.php')) ?>">Xem trang khách hàng</a>
</div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card" id="stop-catalog">
    <div class="card-head"><h2><?= $editStop ? 'Cập nhật trạm dừng' : 'Thêm trạm dừng chân' ?></h2><?php if ($editStop): ?><a class="button button-light button-small" href="route-stops.php#stop-catalog">Hủy sửa</a><?php endif; ?></div>
    <form method="post" enctype="multipart/form-data" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save_stop">
        <input type="hidden" name="stop_id" value="<?= (int) ($editStop['ma_tram'] ?? 0) ?>">
        <div class="grid-3">
            <label>Tên trạm<input name="name" maxlength="150" required value="<?= admin_e($editStop['ten_tram'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="address" maxlength="255" required value="<?= admin_e($editStop['dia_chi'] ?? '') ?>"></label>
            <label>Tỉnh / thành<input name="province" maxlength="100" required value="<?= admin_e($editStop['tinh_thanh'] ?? '') ?>"></label>
            <label>Tiện ích<input name="amenities" maxlength="500" placeholder="Ăn uống, vệ sinh, nghỉ ngơi" value="<?= admin_e($editStop['tien_ich'] ?? '') ?>"></label>
            <label>Giờ mở cửa<input name="opening_hours" maxlength="100" placeholder="Ví dụ: 05:00–22:00" value="<?= admin_e($editStop['gio_mo_cua'] ?? '') ?>"></label>
            <label>Hotline quản lý<input name="phone" maxlength="20" value="<?= admin_e($editStop['hotline'] ?? '') ?>"></label>
            <label>Đơn vị quản lý<select name="operator"><option value="doi_tac" <?= ($editStop['loai_don_vi'] ?? 'doi_tac') === 'doi_tac' ? 'selected' : '' ?>>Đối tác liên kết</option><option value="noi_bo" <?= ($editStop['loai_don_vi'] ?? '') === 'noi_bo' ? 'selected' : '' ?>>Nhà xe tự quản lý</option></select></label>
            <label>Vĩ độ (không bắt buộc)<input type="number" name="latitude" min="-90" max="90" step="0.0000001" value="<?= admin_e($editStop['vi_do'] ?? '') ?>"></label>
            <label>Kinh độ (không bắt buộc)<input type="number" name="longitude" min="-180" max="180" step="0.0000001" value="<?= admin_e($editStop['kinh_do'] ?? '') ?>"></label>
            <label>Trạng thái<select name="status"><option value="hoat_dong" <?= ($editStop['trang_thai'] ?? 'hoat_dong') === 'hoat_dong' ? 'selected' : '' ?>>Đang hiển thị</option><option value="tam_ngung" <?= ($editStop['trang_thai'] ?? '') === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option></select></label>
            <label>Ảnh trạm (JPG, PNG, WebP; tối đa 5 MB)<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
        </div>
        <?php if ($editStop && !empty($editStop['hinh_anh'])): ?>
            <div class="news-current-image">
                <span>Ảnh hiện tại:</span>
                <img src="<?= admin_e(admin_project_url($editStop['hinh_anh'])) ?>" alt="<?= admin_e($editStop['ten_tram']) ?>">
                <label><input type="checkbox" name="remove_image" value="1"> Gỡ ảnh khi lưu</label>
            </div>
        <?php endif; ?>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editStop ? 'Lưu trạm' : 'Thêm trạm' ?></button></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Trạm</th><th>Địa chỉ</th><th>Tiện ích</th><th>Đơn vị</th><th>Trạng thái</th><th></th></tr></thead>
        <tbody>
        <?php if (!$stops): ?><tr><td colspan="6" class="empty-state">Chưa có trạm dừng chân. Thêm trạm rồi gắn vào tuyến ở phần bên dưới.</td></tr><?php endif; ?>
        <?php foreach ($stops as $stop): ?>
            <tr>
                <td>
                    <?php if (!empty($stop['hinh_anh'])): ?><img class="service-banner-thumb" src="<?= admin_e(admin_project_url($stop['hinh_anh'])) ?>" alt="<?= admin_e($stop['ten_tram']) ?>"><?php endif; ?>
                    <strong><?= admin_e($stop['ten_tram']) ?></strong><br><span class="muted small"><?= admin_e($stop['tinh_thanh']) ?><?= $stop['hotline'] ? ' · ' . admin_e($stop['hotline']) : '' ?></span>
                </td>
                <td><?= admin_e($stop['dia_chi']) ?></td>
                <td><?= admin_e($stop['tien_ich'] ?: '—') ?></td>
                <td><?= $stop['loai_don_vi'] === 'noi_bo' ? 'Nhà xe quản lý' : 'Đối tác' ?></td>
                <td><span class="<?= $stop['trang_thai'] === 'hoat_dong' ? 'status status-success' : 'status status-warn' ?>"><?= $stop['trang_thai'] === 'hoat_dong' ? 'Đang hiển thị' : 'Tạm ngưng' ?></span></td>
                <td><a class="button button-light button-small" href="route-stops.php?edit=<?= (int) $stop['ma_tram'] ?>#stop-catalog">Sửa</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>

<section class="card" id="route-assignments">
    <div class="card-head"><h2>Gắn trạm vào tuyến</h2></div>
    <form method="post" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="assign_stop">
        <div class="grid-3">
            <label>Tuyến xe<select name="route_id" required><option value="">Chọn tuyến đang hoạt động</option><?php foreach ($routes as $route): ?><option value="<?= (int) $route['ma_tuyen'] ?>"><?= admin_e($route['ten_tuyen']) ?></option><?php endforeach; ?></select></label>
            <label>Trạm dừng<select name="stop_id" required><option value="">Chọn trạm đang hoạt động</option><?php foreach ($stops as $stop): if ($stop['trang_thai'] !== 'hoat_dong') continue; ?><option value="<?= (int) $stop['ma_tram'] ?>"><?= admin_e($stop['ten_tram'] . ' · ' . $stop['tinh_thanh']) ?></option><?php endforeach; ?></select></label>
            <label>Thứ tự ghé<input type="number" name="stop_order" min="1" max="100" required value="1"></label>
            <label>Thời gian dừng dự kiến (phút)<input type="number" name="stop_minutes" min="1" max="360" required value="20"></label>
            <label>Ghi chú cho hành khách<input name="note" maxlength="255" placeholder="Ví dụ: nghỉ ăn tối"></label>
        </div>
        <div class="form-actions"><button class="button button-primary" type="submit">Lưu điểm ghé tuyến</button></div>
    </form>
    <div class="table-wrap"><table>
        <thead><tr><th>Tuyến</th><th>Thứ tự</th><th>Trạm</th><th>Thời gian dừng</th><th>Ghi chú</th><th></th></tr></thead>
        <tbody>
        <?php if (!$routeStops): ?><tr><td colspan="6" class="empty-state">Chưa có trạm nào được gắn vào tuyến.</td></tr><?php endif; ?>
        <?php foreach ($routeStops as $routeStop): ?>
            <tr>
                <td><strong><?= admin_e($routeStop['ten_tuyen']) ?></strong></td>
                <td><?= (int) $routeStop['thu_tu'] ?></td>
                <td><?= admin_e($routeStop['ten_tram'] . ' · ' . $routeStop['tinh_thanh']) ?></td>
                <td><?= (int) $routeStop['thoi_gian_dung_phut'] ?> phút</td>
                <td><?= admin_e($routeStop['ghi_chu'] ?: '—') ?></td>
                <td>
                    <form method="post" onsubmit="return confirm('Gỡ trạm này khỏi tuyến?');">
                        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                        <input type="hidden" name="action" value="remove_stop">
                        <input type="hidden" name="route_id" value="<?= (int) $routeStop['ma_tuyen'] ?>">
                        <input type="hidden" name="stop_id" value="<?= (int) $routeStop['ma_tram'] ?>">
                        <button class="button button-danger button-small" type="submit">Gỡ khỏi tuyến</button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
