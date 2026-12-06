<?php
require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('noi_dung');

function service_banner_validate_url(string $url): string
{
    $url = trim($url);
    if ($url === '' || strlen($url) > 500) {
        throw new InvalidArgumentException('Vui lòng nhập đường dẫn dài tối đa 500 ký tự.');
    }

    if (preg_match('/^#[A-Za-z][A-Za-z0-9_-]*$/D', $url) === 1) {
        return $url;
    }

    if (preg_match('/^https:\/\//i', $url) === 1) {
        $parts = parse_url($url);
        if ($parts && strtolower($parts['scheme'] ?? '') === 'https' && !empty($parts['host'])
            && !isset($parts['user']) && !isset($parts['pass']) && filter_var($url, FILTER_VALIDATE_URL)) {
            return $url;
        }
        throw new InvalidArgumentException('Đường dẫn ngoài phải là địa chỉ HTTPS hợp lệ.');
    }

    if (preg_match('/^[A-Za-z0-9_.\/?=&%-]+$/D', $url) === 1
        && $url[0] !== '/' && strpos($url, '..') === false) {
        return $url;
    }

    throw new InvalidArgumentException('Chỉ dùng đường dẫn nội bộ, liên kết neo (#...), hoặc địa chỉ HTTPS.');
}

function service_banner_upload_image(): ?string
{
    if (!isset($_FILES['image']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($_FILES['image']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Không thể tải ảnh lên. Vui lòng chọn lại tệp.');
    }

    $temporaryPath = (string) ($_FILES['image']['tmp_name'] ?? '');
    $fileSize = (int) ($_FILES['image']['size'] ?? 0);
    if (!is_uploaded_file($temporaryPath) || $fileSize < 1 || $fileSize > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ảnh phải hợp lệ và có dung lượng tối đa 5 MB.');
    }

    $imageInfo = getimagesize($temporaryPath);
    $allowedTypes = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
    if (!isset($allowedTypes[$mime])) {
        throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP hợp lệ.');
    }

    $directory = dirname(__DIR__, 4) . DIRECTORY_SEPARATOR
        . 'storage' . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'service-banners';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh dịch vụ.');
    }

    $fileName = 'service-banner-' . bin2hex(random_bytes(16)) . '.' . $allowedTypes[$mime];
    if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $fileName)) {
        throw new RuntimeException('Không thể lưu ảnh dịch vụ.');
    }

    return $fileName;
}

function service_banner_remove_uploaded_image(string $fileName): void
{
    if (preg_match('/^service-banner-[a-f0-9]{32}\.(jpg|png|webp)$/D', $fileName) !== 1) {
        return;
    }

    $projectRoot = dirname(__DIR__, 4);
    $path = $projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR
        . 'uploads' . DIRECTORY_SEPARATOR . 'service-banners' . DIRECTORY_SEPARATOR . $fileName;
    if (!is_file($path)) {
        $path = $projectRoot . DIRECTORY_SEPARATOR . 'Website_Customer' . DIRECTORY_SEPARATOR
            . 'assets' . DIRECTORY_SEPARATOR . 'images' . DIRECTORY_SEPARATOR . 'services'
            . DIRECTORY_SEPARATOR . $fileName;
    }
    if (is_file($path) && !unlink($path)) {
        error_log('Không thể xóa ảnh banner dịch vụ: ' . $fileName);
    }
}

function service_banner_image_url(string $fileName): string
{
    $projectRoot = dirname(__DIR__, 4);
    $uploadedFileName = preg_match('/^service-banner-[a-f0-9]{32}\.(jpg|png|webp)$/D', $fileName) === 1;
    $uploadedPath = $projectRoot . DIRECTORY_SEPARATOR . 'storage' . DIRECTORY_SEPARATOR
        . 'uploads' . DIRECTORY_SEPARATOR . 'service-banners' . DIRECTORY_SEPARATOR . $fileName;

    if ($uploadedFileName && is_file($uploadedPath)) {
        return admin_project_url('storage/uploads/service-banners/' . $fileName);
    }

    return admin_project_url('Website_Customer/assets/images/services/' . rawurlencode(basename($fileName)));
}

$error = '';
$action = '';
$editId = admin_int($_GET['edit'] ?? 0);
$edit = $editId ? admin_fetch_one('SELECT * FROM dich_vu_banner WHERE ma_banner = ?', 'i', [$editId]) : null;
if ($editId && !$edit) {
    $error = 'Không tìm thấy banner cần chỉnh sửa.';
    $editId = 0;
}
$uploadedImageName = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    try {
        if ($action === 'save') {
            $bannerId = admin_int($_POST['banner_id'] ?? 0);
            $existing = $bannerId
                ? admin_fetch_one('SELECT * FROM dich_vu_banner WHERE ma_banner = ?', 'i', [$bannerId])
                : null;
            if ($bannerId && !$existing) {
                throw new InvalidArgumentException('Không tìm thấy banner cần cập nhật.');
            }

            $title = admin_post_string('title', 150);
            $altText = admin_post_string('alt_text', 255);
            $targetUrl = service_banner_validate_url(admin_post_string('target_url', 500));
            $order = filter_var($_POST['display_order'] ?? null, FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 0, 'max_range' => 9999],
            ]);
            $status = admin_post_string('status', 20);
            if (mb_strlen($title, 'UTF-8') < 2 || $altText === '') {
                throw new InvalidArgumentException('Tiêu đề cần ít nhất 2 ký tự và nội dung ảnh thay thế không được để trống.');
            }
            if ($order === false) {
                throw new InvalidArgumentException('Thứ tự hiển thị phải là số từ 0 đến 9999.');
            }
            if (!in_array($status, ['hien_thi', 'an'], true)) {
                throw new InvalidArgumentException('Trạng thái hiển thị không hợp lệ.');
            }

            $uploadedImageName = service_banner_upload_image();
            if (!$existing && $uploadedImageName === null) {
                throw new InvalidArgumentException('Vui lòng chọn ảnh cho banner mới.');
            }
            $imageName = $uploadedImageName ?? ($existing['ten_anh'] ?? '');

            if ($existing) {
                admin_exec(
                    'UPDATE dich_vu_banner SET tieu_de=?, ten_anh=?, alt_text=?, duong_dan=?, thu_tu=?, trang_thai=? WHERE ma_banner=?',
                    'ssssisi',
                    [$title, $imageName, $altText, $targetUrl, (int) $order, $status, $bannerId]
                );
                admin_log('service_banner.update', 'dich_vu_banner', $bannerId, 'Cập nhật banner: ' . $title);
                if ($uploadedImageName !== null && $existing['ten_anh'] !== $imageName) {
                    if ((int) admin_scalar('SELECT COUNT(*) FROM dich_vu_banner WHERE ten_anh = ?', 's', [$existing['ten_anh']]) === 0) {
                        service_banner_remove_uploaded_image($existing['ten_anh']);
                    }
                }
                admin_flash('success', 'Đã cập nhật banner dịch vụ.');
            } else {
                admin_exec(
                    'INSERT INTO dich_vu_banner (tieu_de, ten_anh, alt_text, duong_dan, thu_tu, trang_thai) VALUES (?, ?, ?, ?, ?, ?)',
                    'ssssis',
                    [$title, $imageName, $altText, $targetUrl, (int) $order, $status]
                );
                $bannerId = (int) $conn->insert_id;
                admin_log('service_banner.create', 'dich_vu_banner', $bannerId, 'Thêm banner: ' . $title);
                admin_flash('success', 'Đã thêm banner dịch vụ.');
            }
            admin_redirect('service-banners.php');
        } elseif ($action === 'delete') {
            $bannerId = admin_int($_POST['banner_id'] ?? 0);
            $existing = $bannerId
                ? admin_fetch_one('SELECT ma_banner, ten_anh, tieu_de FROM dich_vu_banner WHERE ma_banner = ?', 'i', [$bannerId])
                : null;
            if (!$existing) {
                throw new InvalidArgumentException('Không tìm thấy banner cần xóa.');
            }
            admin_exec('DELETE FROM dich_vu_banner WHERE ma_banner = ?', 'i', [$bannerId]);
            if ((int) admin_scalar('SELECT COUNT(*) FROM dich_vu_banner WHERE ten_anh = ?', 's', [$existing['ten_anh']]) === 0) {
                service_banner_remove_uploaded_image($existing['ten_anh']);
            }
            admin_log('service_banner.delete', 'dich_vu_banner', $bannerId, 'Xóa banner: ' . $existing['tieu_de']);
            admin_flash('success', 'Đã xóa banner dịch vụ.');
            admin_redirect('service-banners.php');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    } catch (InvalidArgumentException $exception) {
        if ($uploadedImageName !== null) {
            service_banner_remove_uploaded_image($uploadedImageName);
        }
        $error = $exception->getMessage();
        $editId = admin_int($_POST['banner_id'] ?? 0);
        $edit = $editId ? admin_fetch_one('SELECT * FROM dich_vu_banner WHERE ma_banner = ?', 'i', [$editId]) : null;
    } catch (Throwable $exception) {
        if ($uploadedImageName !== null) {
            service_banner_remove_uploaded_image($uploadedImageName);
        }
        error_log('Admin service banner update failed: ' . $exception->getMessage());
        $error = 'Không thể cập nhật banner dịch vụ. Vui lòng thử lại.';
        $editId = admin_int($_POST['banner_id'] ?? 0);
        $edit = $editId ? admin_fetch_one('SELECT * FROM dich_vu_banner WHERE ma_banner = ?', 'i', [$editId]) : null;
    }
}

$formValues = $edit ?? [];
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save' && $error !== '') {
    $formValues = array_merge($formValues, [
        'tieu_de' => admin_post_string('title', 150),
        'alt_text' => admin_post_string('alt_text', 255),
        'duong_dan' => admin_post_string('target_url', 500),
        'thu_tu' => $_POST['display_order'] ?? 0,
        'trang_thai' => admin_post_string('status', 20),
    ]);
}
$banners = admin_fetch_all('SELECT * FROM dich_vu_banner ORDER BY thu_tu ASC, ma_banner ASC');

$activePage = 'service-banners';
$pageTitle = 'Banner trang Dịch vụ';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Hình ảnh nổi bật trên trang Dịch vụ</h2><p class="muted">Thêm, chỉnh sửa, sắp xếp hoặc ẩn/xóa banner hiển thị với khách hàng.</p></div>
    <?php if ($edit): ?><a class="button button-light" href="service-banners.php">Thêm banner mới</a><?php endif; ?>
</div>
<?php if ($error): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card" id="banner-form">
    <div class="card-head"><h2><?= $edit ? 'Chỉnh sửa banner' : 'Thêm banner mới' ?></h2></div>
    <form method="post" enctype="multipart/form-data" action="service-banners.php<?= $edit ? '?edit=' . (int) $edit['ma_banner'] : '' ?>" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="banner_id" value="<?= (int) ($edit['ma_banner'] ?? 0) ?>">
        <div class="grid-2">
            <label for="banner-title">Tiêu đề
                <input id="banner-title" name="title" maxlength="150" required value="<?= admin_e($formValues['tieu_de'] ?? '') ?>">
            </label>
            <label for="banner-order">Thứ tự hiển thị
                <input id="banner-order" type="number" name="display_order" min="0" max="9999" required value="<?= admin_e((string) ($formValues['thu_tu'] ?? 0)) ?>">
            </label>
        </div>
        <div class="grid-2">
            <label for="banner-alt">Mô tả ảnh (alt)
                <input id="banner-alt" name="alt_text" maxlength="255" required value="<?= admin_e($formValues['alt_text'] ?? '') ?>">
            </label>
            <label for="banner-url">Đường dẫn khi nhấn ảnh
                <input id="banner-url" name="target_url" maxlength="500" required placeholder="DatVe.php hoặc #hang-hoa" value="<?= admin_e($formValues['duong_dan'] ?? '') ?>">
            </label>
        </div>
        <div class="grid-2">
            <label for="banner-image">Ảnh (JPG, PNG, WebP; tối đa 5 MB)<?= $edit ? ' · để trống nếu giữ ảnh hiện tại' : '' ?>
                <input id="banner-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" <?= $edit ? '' : 'required' ?>>
            </label>
            <label for="banner-status">Trạng thái
                <select id="banner-status" name="status">
                    <option value="hien_thi" <?= ($formValues['trang_thai'] ?? 'hien_thi') === 'hien_thi' ? 'selected' : '' ?>>Đang hiển thị</option>
                    <option value="an" <?= ($formValues['trang_thai'] ?? '') === 'an' ? 'selected' : '' ?>>Đang ẩn</option>
                </select>
            </label>
        </div>
        <?php if (!empty($edit['ten_anh'])): ?>
            <p class="muted small">Ảnh hiện tại: <img class="service-banner-thumb" src="<?= admin_e(service_banner_image_url($edit['ten_anh'])) ?>" alt="<?= admin_e($edit['alt_text']) ?>"></p>
        <?php endif; ?>
        <p class="muted small">Ảnh tải lên được lưu tại storage/uploads/service-banners. Liên kết ngoài chỉ chấp nhận HTTPS; ảnh tải lên bị xóa khỏi máy chủ khi banner được xóa hoặc thay thế.</p>
        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $edit ? 'Lưu thay đổi' : 'Thêm banner' ?></button>
            <?php if ($edit): ?><a class="button button-light" href="service-banners.php">Hủy chỉnh sửa</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Danh sách banner <span class="muted small">(<?= count($banners) ?>)</span></h2></div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Ảnh</th><th>Tiêu đề / liên kết</th><th>Thứ tự</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php if (!$banners): ?><tr><td colspan="5" class="empty-state">Chưa có banner. Hãy thêm ảnh đầu tiên bằng biểu mẫu phía trên.</td></tr><?php endif; ?>
            <?php foreach ($banners as $banner): ?>
                <tr>
                    <td><img class="service-banner-thumb" src="<?= admin_e(service_banner_image_url($banner['ten_anh'])) ?>" alt="<?= admin_e($banner['alt_text']) ?>"></td>
                    <td><strong><?= admin_e($banner['tieu_de']) ?></strong><br><span class="muted small"><?= admin_e($banner['duong_dan']) ?></span></td>
                    <td><?= (int) $banner['thu_tu'] ?></td>
                    <td><span class="<?= $banner['trang_thai'] === 'hien_thi' ? 'status status-success' : 'status status-danger' ?>"><?= $banner['trang_thai'] === 'hien_thi' ? 'Đang hiển thị' : 'Đang ẩn' ?></span></td>
                    <td>
                        <div class="banner-actions">
                            <a class="button button-light button-small" href="service-banners.php?edit=<?= (int) $banner['ma_banner'] ?>">Sửa</a>
                            <form method="post" action="service-banners.php" onsubmit="return confirm('Xóa banner này khỏi trang Dịch vụ?')">
                                <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="banner_id" value="<?= (int) $banner['ma_banner'] ?>">
                                <button class="button button-danger button-small" type="submit">Xóa</button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
