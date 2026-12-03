<?php
/*
 * Quản lý tin tức:
 * - Nhân viên có quyền noi_dung tạo bài ở trạng thái bản nháp chờ admin duyệt.
 * - Chỉ quản trị viên được xuất bản hoặc ẩn bài.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_permission('noi_dung');

$isAdmin = admin_is_admin();
$editId = admin_int($_GET['edit'] ?? 0);
$error = '';

function news_slug(string $title): string
{
    $slug = mb_strtolower(trim($title), 'UTF-8');
    $map = [
        'à'=>'a','á'=>'a','ạ'=>'a','ả'=>'a','ã'=>'a','ă'=>'a','ằ'=>'a','ắ'=>'a','ặ'=>'a','ẳ'=>'a','ẵ'=>'a',
        'â'=>'a','ầ'=>'a','ấ'=>'a','ậ'=>'a','ẩ'=>'a','ẫ'=>'a','đ'=>'d',
        'è'=>'e','é'=>'e','ẹ'=>'e','ẻ'=>'e','ẽ'=>'e','ê'=>'e','ề'=>'e','ế'=>'e','ệ'=>'e','ể'=>'e','ễ'=>'e',
        'ì'=>'i','í'=>'i','ị'=>'i','ỉ'=>'i','ĩ'=>'i',
        'ò'=>'o','ó'=>'o','ọ'=>'o','ỏ'=>'o','õ'=>'o','ô'=>'o','ồ'=>'o','ố'=>'o','ộ'=>'o','ổ'=>'o','ỗ'=>'o','ơ'=>'o','ờ'=>'o','ớ'=>'o','ợ'=>'o','ở'=>'o','ỡ'=>'o',
        'ù'=>'u','ú'=>'u','ụ'=>'u','ủ'=>'u','ũ'=>'u','ư'=>'u','ừ'=>'u','ứ'=>'u','ự'=>'u','ử'=>'u','ữ'=>'u',
        'ỳ'=>'y','ý'=>'y','ỵ'=>'y','ỷ'=>'y','ỹ'=>'y'
    ];
    $slug = strtr($slug, $map);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';
    return trim($slug, '-') ?: 'tin-tuc';
}

function news_unique_slug(string $slug, int $excludeId = 0): string
{
    $base = $slug;
    $number = 2;
    while (admin_scalar('SELECT COUNT(*) FROM tin_tuc WHERE slug = ? AND ma_tin_tuc <> ?', 'si', [$slug, $excludeId])) {
        $slug = $base . '-' . $number++;
    }
    return $slug;
}

function news_upload_image(int $indexId): ?string
{
    if (empty($_FILES['image']['name']) || ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($_FILES['image']['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Không thể tải ảnh lên.');
    }
    $tmp = $_FILES['image']['tmp_name'];
    $size = (int) ($_FILES['image']['size'] ?? 0);
    if ($size > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ảnh không được lớn hơn 5 MB.');
    }
    $mime = mime_content_type($tmp);
    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) {
        throw new InvalidArgumentException('Chỉ chấp nhận ảnh JPG, PNG hoặc WebP.');
    }
    $dir = dirname(__DIR__, 4) . '/storage/uploads/news';
    if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh.');
    }
    $name = 'news-' . $indexId . '-' . time() . '-' . bin2hex(random_bytes(4)) . '.' . $allowed[$mime];
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        throw new RuntimeException('Không thể lưu ảnh bài viết.');
    }
    return 'storage/uploads/news/' . $name;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $newsId = admin_int($_POST['news_id'] ?? 0);
    try {
        if ($action === 'save') {
            $title = admin_post_string('title', 255);
            $summary = admin_post_string('summary', 500);
            $content = admin_post_string('content', 10000);
            $type = admin_post_string('type', 30);
            $endDate = admin_post_string('end_date', 10);
            $allowedTypes = ['tin_tuc', 'su_kien', 'thong_bao', 'khuyen_mai'];
            if (mb_strlen($title, 'UTF-8') < 5 || mb_strlen($content, 'UTF-8') < 20) {
                throw new InvalidArgumentException('Tiêu đề tối thiểu 5 ký tự và nội dung tối thiểu 20 ký tự.');
            }
            if (!in_array($type, $allowedTypes, true)) {
                throw new InvalidArgumentException('Loại tin không hợp lệ.');
            }
            if ($endDate !== '' && (!strtotime($endDate) || date('Y-m-d', strtotime($endDate)) !== $endDate)) {
                throw new InvalidArgumentException('Ngày kết thúc không hợp lệ.');
            }

            $existing = $newsId ? admin_fetch_one('SELECT * FROM tin_tuc WHERE ma_tin_tuc = ?', 'i', [$newsId]) : null;
            if ($newsId && (!$existing || (!$isAdmin && (int) $existing['ma_nguoi_dang'] !== (int) $_SESSION['account']['id']))) {
                throw new InvalidArgumentException('Không tìm thấy bài viết hoặc bài viết không thuộc tài khoản này.');
            }
            if ($existing && !$isAdmin && $existing['trang_thai'] === 'da_dang') {
                throw new InvalidArgumentException('Bài đã xuất bản, chỉ admin mới được chỉnh sửa.');
            }

            $slug = news_unique_slug(news_slug($title), $newsId);
            $tempId = $newsId ?: time();
            $imagePath = news_upload_image((int) $tempId);
            if ($existing && $imagePath === null) {
                $imagePath = $existing['hinh_anh'];
            }
            $htmlContent = nl2br(admin_e($content));

            if ($existing) {
                admin_exec(
                    "UPDATE tin_tuc SET tieu_de=?, slug=?, tom_tat=?, noi_dung=?, hinh_anh=?, loai_tin=?, ngay_ket_thuc=? WHERE ma_tin_tuc=?",
                    'sssssssi',
                    [$title, $slug, $summary, $htmlContent, $imagePath, $type, $endDate ?: null, $newsId]
                );
                admin_log('news.update', 'tin_tuc', $newsId, 'Cập nhật bản nháp tin tức');
                admin_flash('success', 'Đã cập nhật bài viết.');
            } else {
                admin_exec(
                    "INSERT INTO tin_tuc (ma_nguoi_dang, tieu_de, slug, tom_tat, noi_dung, hinh_anh, loai_tin, trang_thai, ngay_ket_thuc)
                     VALUES (?, ?, ?, ?, ?, ?, ?, 'ban_nhap', ?)",
                    'isssssss',
                    [(int) $_SESSION['account']['id'], $title, $slug, $summary, $htmlContent, $imagePath, $type, $endDate ?: null]
                );
                $newId = (int) $conn->insert_id;
                admin_log('news.submit', 'tin_tuc', $newId, 'Gửi bài chờ admin duyệt');
                admin_flash('success', $isAdmin ? 'Đã lưu bài ở trạng thái bản nháp.' : 'Đã gửi bài chờ admin duyệt.');
            }
        } elseif (in_array($action, ['publish', 'hide'], true) && $isAdmin) {
            $newsId = $newsId ?: admin_int($_POST['news_id'] ?? 0);
            $existing = admin_fetch_one('SELECT ma_tin_tuc FROM tin_tuc WHERE ma_tin_tuc = ?', 'i', [$newsId]);
            if (!$existing) {
                throw new InvalidArgumentException('Không tìm thấy bài viết.');
            }
            if ($action === 'publish') {
                admin_exec("UPDATE tin_tuc SET trang_thai='da_dang', ngay_dang=NOW() WHERE ma_tin_tuc=?", 'i', [$newsId]);
                admin_log('news.publish', 'tin_tuc', $newsId, 'Admin xuất bản tin tức');
                admin_flash('success', 'Đã xuất bản tin tức.');
            } else {
                admin_exec("UPDATE tin_tuc SET trang_thai='an' WHERE ma_tin_tuc=?", 'i', [$newsId]);
                admin_log('news.hide', 'tin_tuc', $newsId, 'Admin ẩn tin tức');
                admin_flash('success', 'Đã ẩn tin tức.');
            }
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    } catch (Throwable $exception) {
        $error = $exception instanceof InvalidArgumentException ? $exception->getMessage() : 'Không thể lưu bài viết: ' . $exception->getMessage();
    }
}

$edit = $editId ? admin_fetch_one('SELECT * FROM tin_tuc WHERE ma_tin_tuc=?', 'i', [$editId]) : null;
if ($edit && !$isAdmin && (int) $edit['ma_nguoi_dang'] !== (int) $_SESSION['account']['id']) {
    $edit = null;
}
$sql = "SELECT t.*, nd.ho_ten AS nguoi_dang
        FROM tin_tuc t LEFT JOIN nguoi_dung nd ON nd.ma_nguoi_dung=t.ma_nguoi_dang";
$params = [];
$types = '';
if (!$isAdmin) {
    $sql .= ' WHERE t.ma_nguoi_dang=?';
    $types = 'i';
    $params = [(int) $_SESSION['account']['id']];
}
$sql .= ' ORDER BY t.ngay_tao DESC';
$newsRows = admin_fetch_all($sql, $types, $params);

$activePage = 'news';
$pageTitle = 'Tin tức & thông báo';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div><h2>Quản lý tin tức</h2><p class="muted"><?= $isAdmin ? 'Duyệt và xuất bản bài viết do nhân viên gửi.' : 'Tạo bài bản nháp; admin sẽ duyệt trước khi đăng công khai.' ?></p></div>
</div>
<?php if ($error): ?><div class="notice notice-error"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card">
    <div class="card-head"><h2><?= $edit ? 'Sửa bài viết' : 'Thêm bài viết' ?></h2></div>
    <form method="post" enctype="multipart/form-data" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="news_id" value="<?= (int) ($edit['ma_tin_tuc'] ?? 0) ?>">
        <div class="grid-2">
            <label>Tiêu đề<input name="title" maxlength="255" required value="<?= admin_e($edit['tieu_de'] ?? '') ?>"></label>
            <label>Loại tin
                <select name="type">
                    <?php foreach (['tin_tuc'=>'Tin tức','su_kien'=>'Sự kiện','thong_bao'=>'Thông báo','khuyen_mai'=>'Khuyến mãi'] as $key=>$label): ?>
                        <option value="<?= $key ?>" <?= (($edit['loai_tin'] ?? 'tin_tuc') === $key) ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Tóm tắt<textarea name="summary" maxlength="500"><?= admin_e($edit['tom_tat'] ?? '') ?></textarea></label>
        <label>Nội dung<textarea name="content" rows="10" maxlength="10000" required><?= admin_e(isset($edit['noi_dung']) ? strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $edit['noi_dung'])) : '') ?></textarea></label>
        <div class="grid-2">
            <label>Ảnh bài viết (JPG, PNG, WebP; tối đa 5 MB)<input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
            <label>Ngày kết thúc (không bắt buộc)<input type="date" name="end_date" value="<?= admin_e($edit['ngay_ket_thuc'] ?? '') ?>"></label>
        </div>
        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $edit ? 'Cập nhật' : ($isAdmin ? 'Lưu bản nháp' : 'Gửi chờ duyệt') ?></button>
            <?php if ($edit): ?><a class="button button-light" href="news.php">Thêm bài mới</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Danh sách bài viết</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Tiêu đề</th><th>Loại</th><th>Người gửi</th><th>Trạng thái</th><th class="nowrap">Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$newsRows): ?><tr><td colspan="5" class="empty-state">Chưa có bài viết nào.</td></tr><?php endif; ?>
        <?php foreach ($newsRows as $row): ?>
            <tr>
                <td><strong><?= admin_e($row['tieu_de']) ?></strong></td>
                <td><?= admin_e(['tin_tuc'=>'Tin tức','su_kien'=>'Sự kiện','thong_bao'=>'Thông báo','khuyen_mai'=>'Khuyến mãi'][$row['loai_tin']] ?? $row['loai_tin']) ?></td>
                <td><?= admin_e($row['nguoi_dang'] ?: 'Không rõ') ?></td>
                <td>
                    <?php if ($row['trang_thai'] === 'da_dang'): ?><span class="status status-success">Đã xuất bản</span>
                    <?php elseif ($row['trang_thai'] === 'ban_nhap'): ?><span class="status status-warn">Chờ duyệt</span>
                    <?php else: ?><span class="status status-danger">Đã ẩn</span><?php endif; ?>
                </td>
                <td class="nowrap">
                    <?php if ($isAdmin || $row['trang_thai'] !== 'da_dang'): ?><a class="button button-light button-small" href="news.php?edit=<?= (int) $row['ma_tin_tuc'] ?>">Sửa</a><?php endif; ?>
                    <?php if ($isAdmin): ?>
                        <?php if ($row['trang_thai'] !== 'da_dang'): ?>
                            <form class="inline-form" method="post" style="display:inline-flex"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="publish"><input type="hidden" name="news_id" value="<?= (int) $row['ma_tin_tuc'] ?>"><button class="button button-primary button-small" type="submit">Duyệt & đăng</button></form>
                        <?php else: ?>
                            <form class="inline-form" method="post" style="display:inline-flex"><input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="hide"><input type="hidden" name="news_id" value="<?= (int) $row['ma_tin_tuc'] ?>"><button class="button button-danger button-small" type="submit">Ẩn</button></form>
                        <?php endif; ?>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table></div>
</section>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
