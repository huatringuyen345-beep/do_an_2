<?php
/*
 * Manage referral hotel partners; bookings are handled as staff follow-up requests.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('dich_vu');

$error = '';
$editId = filter_var($_GET['edit'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
$uploadedFileName = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    try {
        if ($action === 'save_partner') {
            $id = filter_var($_POST['partner_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $existing = $id ? admin_fetch_one('SELECT * FROM khach_san_lien_ket WHERE ma_khach_san_lien_ket=?', 'i', [$id]) : null;
            if ($id && !$existing) {
                throw new InvalidArgumentException('Không tìm thấy khách sạn đối tác cần cập nhật.');
            }

            $name = trim(admin_post_string('name', 180));
            $address = trim(admin_post_string('address', 255));
            $province = trim(admin_post_string('province', 100));
            $starsRaw = trim(admin_post_string('stars', 2));
            $priceRaw = trim(admin_post_string('price_from', 20));
            $phone = trim(admin_post_string('phone', 20));
            $bookingUrl = trim(admin_post_string('booking_url', 500));
            $offer = trim(admin_post_string('offer', 500));
            $status = admin_post_string('status', 20);
            $stars = $starsRaw === '' ? null : filter_var($starsRaw, FILTER_VALIDATE_INT);
            $priceFrom = $priceRaw === '' ? null : filter_var($priceRaw, FILTER_VALIDATE_FLOAT);

            if ($name === '' || $address === '' || $province === ''
                || !admin_valid_enum($status, ['hoat_dong', 'tam_ngung'])
                || ($starsRaw !== '' && ($stars === false || $stars < 1 || $stars > 5))
                || ($priceRaw !== '' && ($priceFrom === false || $priceFrom < 0))) {
                throw new InvalidArgumentException('Vui lòng kiểm tra tên, địa chỉ, tỉnh/thành, hạng sao, giá và trạng thái.');
            }
            if ($phone !== '' && preg_match('/^[+0-9().\s-]{6,20}$/', $phone) !== 1) {
                throw new InvalidArgumentException('Số điện thoại khách sạn không hợp lệ.');
            }
            if ($bookingUrl !== ''
                && (filter_var($bookingUrl, FILTER_VALIDATE_URL) === false
                    || strtolower((string) parse_url($bookingUrl, PHP_URL_SCHEME)) !== 'https')) {
                throw new InvalidArgumentException('Liên kết đặt phòng phải là địa chỉ HTTPS hợp lệ.');
            }

            $uploadedFileName = admin_upload_image('image', 'hotels', 'hotel');
            $imagePath = $uploadedFileName !== null
                ? 'storage/uploads/hotels/' . $uploadedFileName
                : ($existing['hinh_anh'] ?? null);
            if ($existing && $uploadedFileName === null && ($_POST['remove_image'] ?? '') === '1') {
                $imagePath = null;
            }

            if ($id) {
                admin_exec(
                    'UPDATE khach_san_lien_ket
                     SET ten_khach_san=?, dia_chi=?, tinh_thanh=?, hang_sao=?, gia_tu=?, hinh_anh=?,
                         so_dien_thoai=?, link_dat_phong=?, uu_dai=?, trang_thai=?
                     WHERE ma_khach_san_lien_ket=?',
                    'sssidsssssi',
                    [$name, $address, $province, $stars, $priceFrom, $imagePath, $phone, $bookingUrl, $offer, $status, $id]
                );
                if (($existing['hinh_anh'] ?? null) !== $imagePath) {
                    partners_cleanup_image($existing['hinh_anh'] ?? null);
                }
                admin_log('hotel_partner.update', 'khach_san_lien_ket', $id, $name . ' · ' . $province);
                admin_flash('success', 'Đã cập nhật khách sạn đối tác.');
            } else {
                admin_exec(
                    'INSERT INTO khach_san_lien_ket
                     (ten_khach_san, dia_chi, tinh_thanh, hang_sao, gia_tu, hinh_anh, so_dien_thoai, link_dat_phong, uu_dai, trang_thai)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                    'sssidsssss',
                    [$name, $address, $province, $stars, $priceFrom, $imagePath, $phone, $bookingUrl, $offer, $status]
                );
                admin_log('hotel_partner.create', 'khach_san_lien_ket', (int) $conn->insert_id, $name . ' · ' . $province);
                admin_flash('success', 'Đã thêm khách sạn đối tác.');
            }
            admin_redirect('partners.php');
        }

        if ($action === 'toggle_partner') {
            $id = filter_var($_POST['partner_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
            $partner = $id ? admin_fetch_one('SELECT ten_khach_san, trang_thai FROM khach_san_lien_ket WHERE ma_khach_san_lien_ket=?', 'i', [$id]) : null;
            if (!$partner) {
                throw new InvalidArgumentException('Không tìm thấy khách sạn đối tác.');
            }
            $nextStatus = $partner['trang_thai'] === 'hoat_dong' ? 'tam_ngung' : 'hoat_dong';
            admin_exec('UPDATE khach_san_lien_ket SET trang_thai=? WHERE ma_khach_san_lien_ket=?', 'si', [$nextStatus, $id]);
            admin_log('hotel_partner.status', 'khach_san_lien_ket', $id, $partner['ten_khach_san'] . ' → ' . $nextStatus);
            admin_flash('success', $nextStatus === 'hoat_dong' ? 'Đã hiển thị khách sạn đối tác.' : 'Đã tạm ngưng khách sạn đối tác.');
            admin_redirect('partners.php');
        }

        throw new InvalidArgumentException('Thao tác không hợp lệ.');
    } catch (InvalidArgumentException $exception) {
        if ($uploadedFileName !== null) {
            partners_cleanup_image('storage/uploads/hotels/' . $uploadedFileName);
        }
        $error = $exception->getMessage();
    } catch (Throwable $exception) {
        if ($uploadedFileName !== null) {
            partners_cleanup_image('storage/uploads/hotels/' . $uploadedFileName);
        }
        error_log('Hotel partner management failed: ' . $exception->getMessage());
        $error = 'Không thể lưu thông tin khách sạn. Vui lòng thử lại.';
    }
}

function partners_cleanup_image(?string $path): void
{
    $prefix = 'storage/uploads/hotels/';
    if ($path === null || strpos($path, $prefix) !== 0) {
        return;
    }
    $fileName = substr($path, strlen($prefix));
    if (preg_match('/^hotel-[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $fileName) === 1) {
        admin_remove_uploaded_image('hotels', $fileName, 'hotel');
    }
}

$editPartner = $editId ? admin_fetch_one('SELECT * FROM khach_san_lien_ket WHERE ma_khach_san_lien_ket=?', 'i', [$editId]) : null;
$partners = admin_fetch_all(
    'SELECT kp.*,
        (SELECT COUNT(*) FROM dat_dich_vu dv WHERE dv.ma_khach_san_lien_ket=kp.ma_khach_san_lien_ket) AS so_yeu_cau
     FROM khach_san_lien_ket kp
     ORDER BY kp.tinh_thanh, kp.ten_khach_san'
);

$activePage = 'hotel-partners';
$pageTitle = 'Khách sạn đối tác';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Khách sạn đối tác</h2><p class="muted">Quản lý danh sách lưu trú theo điểm đến. Yêu cầu của khách sẽ do nhân viên xác nhận trực tiếp.</p></div>
    <a class="button button-light" href="<?= admin_e(admin_project_url('Website_Customer/pages/KhachSan.php')) ?>">Xem trang khách hàng</a>
</div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card" id="partner-form">
    <div class="card-head"><h2><?= $editPartner ? 'Cập nhật khách sạn' : 'Thêm khách sạn đối tác' ?></h2><?php if ($editPartner): ?><a class="button button-light button-small" href="partners.php#partner-form">Hủy sửa</a><?php endif; ?></div>
    <form method="post" enctype="multipart/form-data" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save_partner">
        <input type="hidden" name="partner_id" value="<?= (int) ($editPartner['ma_khach_san_lien_ket'] ?? 0) ?>">
        <div class="grid-3">
            <label>Tên khách sạn<input name="name" maxlength="180" required value="<?= admin_e($editPartner['ten_khach_san'] ?? '') ?>"></label>
            <label>Địa chỉ<input name="address" maxlength="255" required value="<?= admin_e($editPartner['dia_chi'] ?? '') ?>"></label>
            <label>Tỉnh / thành<input name="province" maxlength="100" required value="<?= admin_e($editPartner['tinh_thanh'] ?? '') ?>"></label>
            <label>Hạng sao<select name="stars"><option value="">Chưa cập nhật</option><?php for ($star = 1; $star <= 5; $star++): ?><option value="<?= $star ?>" <?= (int) ($editPartner['hang_sao'] ?? 0) === $star ? 'selected' : '' ?>><?= $star ?> sao</option><?php endfor; ?></select></label>
            <label>Giá tham khảo từ (đ / đêm)<input type="number" name="price_from" min="0" step="1000" value="<?= admin_e($editPartner['gia_tu'] ?? '') ?>"></label>
            <label>Điện thoại<input name="phone" maxlength="20" value="<?= admin_e($editPartner['so_dien_thoai'] ?? '') ?>"></label>
            <label>Link đặt phòng đối tác (HTTPS)<input type="url" name="booking_url" maxlength="500" placeholder="https://..." value="<?= admin_e($editPartner['link_dat_phong'] ?? '') ?>"></label>
            <label>Trạng thái<select name="status"><option value="hoat_dong" <?= ($editPartner['trang_thai'] ?? 'hoat_dong') === 'hoat_dong' ? 'selected' : '' ?>>Đang hiển thị</option><option value="tam_ngung" <?= ($editPartner['trang_thai'] ?? '') === 'tam_ngung' ? 'selected' : '' ?>>Tạm ngưng</option></select></label>
            <label>Ảnh đại diện (JPG, PNG, WebP; tối đa 5 MB)<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
        </div>
        <label>Ưu đãi dành cho khách Tài Nguyên<textarea name="offer" maxlength="500" rows="2" placeholder="Thông tin ưu đãi do đối tác xác nhận"><?= admin_e($editPartner['uu_dai'] ?? '') ?></textarea></label>
        <?php if ($editPartner && !empty($editPartner['hinh_anh'])): ?>
            <div class="news-current-image">
                <span>Ảnh hiện tại:</span>
                <img src="<?= admin_e(admin_project_url($editPartner['hinh_anh'])) ?>" alt="<?= admin_e($editPartner['ten_khach_san']) ?>">
                <label><input type="checkbox" name="remove_image" value="1"> Gỡ ảnh khi lưu</label>
            </div>
        <?php endif; ?>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editPartner ? 'Lưu khách sạn' : 'Thêm khách sạn' ?></button></div>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Danh sách đối tác lưu trú</h2><span class="status"><?= count($partners) ?> khách sạn</span></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Khách sạn</th><th>Điểm đến</th><th>Hạng / giá từ</th><th>Yêu cầu</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$partners): ?><tr><td colspan="6" class="empty-state">Chưa có khách sạn đối tác. Thêm đối tác để khách hàng có thể tìm theo điểm đến.</td></tr><?php endif; ?>
        <?php foreach ($partners as $partner): ?>
            <tr>
                <td><strong><?= admin_e($partner['ten_khach_san']) ?></strong><br><span class="muted small"><?= admin_e($partner['dia_chi']) ?></span></td>
                <td><?= admin_e($partner['tinh_thanh']) ?></td>
                <td><?= $partner['hang_sao'] ? (int) $partner['hang_sao'] . ' sao' : '—' ?><br><span class="muted small"><?= $partner['gia_tu'] !== null ? 'Từ ' . admin_e(admin_money($partner['gia_tu'])) . ' / đêm' : 'Chưa có giá tham khảo' ?></span></td>
                <td><?= (int) $partner['so_yeu_cau'] ?></td>
                <td><span class="<?= $partner['trang_thai'] === 'hoat_dong' ? 'status status-success' : 'status status-warn' ?>"><?= $partner['trang_thai'] === 'hoat_dong' ? 'Đang hiển thị' : 'Tạm ngưng' ?></span></td>
                <td>
                    <div class="inline-form">
                        <a class="button button-light button-small" href="partners.php?edit=<?= (int) $partner['ma_khach_san_lien_ket'] ?>#partner-form">Sửa</a>
                        <form method="post">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                            <input type="hidden" name="action" value="toggle_partner">
                            <input type="hidden" name="partner_id" value="<?= (int) $partner['ma_khach_san_lien_ket'] ?>">
                            <button class="button button-light button-small" type="submit"><?= $partner['trang_thai'] === 'hoat_dong' ? 'Tạm ngưng' : 'Bật hiển thị' ?></button>
                        </form>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
