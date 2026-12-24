<?php
/*
 * Quản lý tin tức:
 * - Nhân viên có quyền noi_dung tạo bài ở trạng thái bản nháp chờ admin duyệt.
 * - Chỉ quản trị viên được xuất bản hoặc ẩn bài.
 */

require_once __DIR__ . '/../../_bootstrap.php';
require_once __DIR__ . '/news_document.php';
admin_require_staff();
admin_require_permission('noi_dung');

$isAdmin = admin_is_admin();
$editId = admin_int($_GET['edit'] ?? 0);
$error = '';

function news_upload_image(int $indexId): ?string
{
    $fileName = admin_upload_image('image', 'news', 'news-' . $indexId);

    return $fileName === null ? null : 'storage/uploads/news/' . $fileName;
}

function news_store_embedded_image(string $contents, int $indexId): string
{
    if ($contents === '' || strlen($contents) > 5 * 1024 * 1024) {
        throw new InvalidArgumentException('Ảnh trong file Word phải có dung lượng tối đa 5 MB.');
    }

    $imageInfo = @getimagesizefromstring($contents);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    $mime = is_array($imageInfo) ? ($imageInfo['mime'] ?? '') : '';
    if (!isset($extensions[$mime])) {
        throw new InvalidArgumentException('Ảnh trong file Word phải ở định dạng JPG, PNG hoặc WebP.');
    }

    $directory = admin_project_root() . DIRECTORY_SEPARATOR . 'storage'
        . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu ảnh tin tức.');
    }

    $fileName = 'news-' . $indexId . '-' . bin2hex(random_bytes(16)) . '.' . $extensions[$mime];
    $written = file_put_contents($directory . DIRECTORY_SEPARATOR . $fileName, $contents, LOCK_EX);
    if ($written !== strlen($contents)) {
        throw new RuntimeException('Không thể lưu ảnh trong file Word.');
    }

    return 'storage/uploads/news/' . $fileName;
}

function news_read_docx(): ?array
{
    if (!isset($_FILES['word_document']) || ($_FILES['word_document']['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $upload = $_FILES['word_document'];
    if (($upload['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Không thể tải file Word lên. Vui lòng chọn lại tệp.');
    }
    if (strtolower(pathinfo((string)($upload['name'] ?? ''), PATHINFO_EXTENSION)) !== 'docx') {
        throw new InvalidArgumentException('Chỉ chấp nhận file Word định dạng .docx.');
    }

    $temporaryPath = (string)($upload['tmp_name'] ?? '');
    $fileSize = (int)($upload['size'] ?? 0);
    if (!is_uploaded_file($temporaryPath) || $fileSize < 1 || $fileSize > 10 * 1024 * 1024) {
        throw new InvalidArgumentException('File Word phải hợp lệ và có dung lượng tối đa 10 MB.');
    }

    $document = news_parse_docx_file($temporaryPath);
    $document['temporary_path'] = $temporaryPath;
    $document['original_name'] = (string) ($upload['name'] ?? 'tin-tuc.docx');
    return $document;
}

function news_store_docx(string $temporaryPath, int $indexId): string
{
    $directory = admin_project_root() . DIRECTORY_SEPARATOR . 'storage'
        . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news';
    if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
        throw new RuntimeException('Không thể tạo thư mục lưu file Word.');
    }

    $fileName = 'news-' . $indexId . '-' . bin2hex(random_bytes(16)) . '.docx';
    if (!move_uploaded_file($temporaryPath, $directory . DIRECTORY_SEPARATOR . $fileName)) {
        throw new RuntimeException('Không thể lưu file Word.');
    }

    return 'storage/uploads/news/' . $fileName;
}

function news_content_html(string $content): string
{
    $html = [];
    $inList = false;
    foreach (preg_split('/\R/u', trim($content)) ?: [] as $line) {
        $line = trim($line);
        if ($line === '') {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
            continue;
        }

        if (strpos($line, '## ') === 0) {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
            $html[] = '<h3>' . admin_e(substr($line, 3)) . '</h3>';
        } elseif (strpos($line, '- ') === 0) {
            if (!$inList) {
                $html[] = '<ul>';
                $inList = true;
            }
            $html[] = '<li>' . admin_e(substr($line, 2)) . '</li>';
        } else {
            if ($inList) {
                $html[] = '</ul>';
                $inList = false;
            }
            $html[] = '<p>' . admin_e($line) . '</p>';
        }
    }
    if ($inList) {
        $html[] = '</ul>';
    }

    return implode("\n", $html);
}

function news_cleanup_uploaded_image(?string $path): void
{
    $prefix = 'storage/uploads/news/';
    if ($path === null || strpos($path, $prefix) !== 0) {
        return;
    }

    $fileName = substr($path, strlen($prefix));
    if (preg_match('/^(news-[a-z0-9-]+)-[a-f0-9]{32}\.(?:jpg|png|webp)$/D', $fileName, $matches) === 1) {
        admin_remove_uploaded_image('news', $fileName, $matches[1]);
    }
}

function news_cleanup_uploaded_docx(?string $path): void
{
    $prefix = 'storage/uploads/news/';
    if ($path === null || strpos($path, $prefix) !== 0) {
        return;
    }

    $fileName = substr($path, strlen($prefix));
    if (preg_match('/^news-[a-z0-9-]+-[a-f0-9]{32}\.docx$/D', $fileName) === 1) {
        $diskPath = admin_project_root() . DIRECTORY_SEPARATOR . 'storage'
            . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'news'
            . DIRECTORY_SEPARATOR . $fileName;
        if (is_file($diskPath) && !unlink($diskPath)) {
            error_log('Không thể xóa file Word tải lên.');
        }
    }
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
            $wordDocument = news_read_docx();
            if ($wordDocument !== null) {
                if ($wordDocument['title'] !== '') {
                    $title = $wordDocument['title'];
                }
                if ($wordDocument['summary'] !== '') {
                    $summary = $wordDocument['summary'];
                }
                if ($wordDocument['content'] !== '') {
                    $content = $wordDocument['content'];
                }
            }
            $type = admin_post_string('type', 30);
            $endDate = admin_post_string('end_date', 10);
            $allowedTypes = ['tin_tuc', 'su_kien', 'thong_bao', 'khuyen_mai'];
            if (mb_strlen($title, 'UTF-8') < 5 || mb_strlen($content, 'UTF-8') < 20) {
                throw new InvalidArgumentException('Tiêu đề tối thiểu 5 ký tự và nội dung tối thiểu 20 ký tự.');
            }
            if (mb_strlen($title, 'UTF-8') > 255 || mb_strlen($summary, 'UTF-8') > 500 || mb_strlen($content, 'UTF-8') > 10000) {
                throw new InvalidArgumentException('Tiêu đề tối đa 255 ký tự, tóm tắt 500 ký tự và nội dung 10.000 ký tự.');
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

            $slug = admin_unique_slug('tin_tuc', 'ma_tin_tuc', $title, $newsId, 'tin-tuc');
            $tempId = $newsId ?: time();
            $imagePath = news_upload_image((int) $tempId);
            if ($imagePath === null && $wordDocument !== null && $wordDocument['image'] !== null) {
                $imagePath = news_store_embedded_image($wordDocument['image'], (int)$tempId);
            }
            $documentPath = null;
            if ($wordDocument !== null) {
                $documentPath = news_store_docx($wordDocument['temporary_path'], (int) $tempId);
            }
            $removeImage = $existing && $imagePath === null && ($_POST['remove_image'] ?? '') === '1';
            if ($existing && $imagePath === null && !$removeImage) {
                $imagePath = $existing['hinh_anh'];
            } elseif ($removeImage) {
                $imagePath = null;
            }
            if ($existing && $documentPath === null) {
                $documentPath = $existing['tep_word'] ?? null;
            }
            $htmlContent = news_content_html($content);

            if ($existing) {
                admin_exec(
                    "UPDATE tin_tuc SET tieu_de=?, slug=?, tom_tat=?, noi_dung=?, hinh_anh=?, tep_word=?, loai_tin=?, ngay_ket_thuc=? WHERE ma_tin_tuc=?",
                    'ssssssssi',
                    [$title, $slug, $summary, $htmlContent, $imagePath, $documentPath, $type, $endDate ?: null, $newsId]
                );
                if ($existing['hinh_anh'] !== $imagePath) {
                    news_cleanup_uploaded_image($existing['hinh_anh']);
                }
                if (($existing['tep_word'] ?? null) !== $documentPath) {
                    news_cleanup_uploaded_docx($existing['tep_word'] ?? null);
                }
                admin_log('news.update', 'tin_tuc', $newsId, 'Cập nhật bản nháp tin tức');
                admin_flash('success', 'Đã cập nhật bài viết.');
            } else {
                admin_exec(
                    "INSERT INTO tin_tuc (ma_nguoi_dang, tieu_de, slug, tom_tat, noi_dung, hinh_anh, tep_word, loai_tin, trang_thai, ngay_ket_thuc)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'ban_nhap', ?)",
                    'issssssss',
                    [(int) $_SESSION['account']['id'], $title, $slug, $summary, $htmlContent, $imagePath, $documentPath, $type, $endDate ?: null]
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
                $publishedNews = admin_fetch_one(
                    'SELECT tieu_de, tom_tat, slug, loai_tin FROM tin_tuc WHERE ma_tin_tuc=?',
                    'i',
                    [$newsId]
                );
                if ($publishedNews) {
                    $notificationTable = $conn->query("SHOW TABLES LIKE 'thong_bao_khach_hang'");
                    if ($notificationTable && $notificationTable->num_rows > 0) {
                        $notificationType = in_array($publishedNews['loai_tin'], ['tin_tuc','su_kien','thong_bao','khuyen_mai'], true)
                            ? $publishedNews['loai_tin']
                            : 'thong_bao';
                        $notificationTitle = (string) $publishedNews['tieu_de'];
                        $notificationContent = trim((string) ($publishedNews['tom_tat'] ?: 'Có nội dung mới vừa được Tài Nguyên công bố.'));
                        $notificationLink = 'TinTuc.php?slug=' . rawurlencode((string) $publishedNews['slug']);
                        $notificationStmt = $conn->prepare(
                            'INSERT INTO thong_bao_khach_hang
                                (ma_nguoi_dung, loai_thong_bao, tieu_de, noi_dung, lien_ket)
                             VALUES (NULL, ?, ?, ?, ?)'
                        );
                        $notificationStmt->bind_param(
                            'ssss',
                            $notificationType,
                            $notificationTitle,
                            $notificationContent,
                            $notificationLink
                        );
                        $notificationStmt->execute();
                        $notificationStmt->close();
                    }
                }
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
$editContent = (string) ($edit['noi_dung'] ?? '');
$editContent = preg_replace('/<h[1-6]\b[^>]*>/i', "\n## ", $editContent) ?? $editContent;
$editContent = preg_replace('/<\/h[1-6]\s*>/i', "\n", $editContent) ?? $editContent;
$editContent = preg_replace('/<li\b[^>]*>/i', "\n- ", $editContent) ?? $editContent;
$editContent = preg_replace('/<\/p>\s*<p\b[^>]*>|<br\s*\/?>|<\/p>|<\/li>|<\/(?:ul|ol)>/i', "\n", $editContent) ?? $editContent;
$editContent = html_entity_decode(strip_tags($editContent), ENT_QUOTES | ENT_HTML5, 'UTF-8');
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
    <div><h2>Quản lý tin tức</h2><p class="muted"><?= $isAdmin ? 'Quản lý nội dung, ảnh và trạng thái xuất bản của tin tức.' : 'Tạo bài bản nháp; admin sẽ duyệt trước khi đăng công khai.' ?></p></div>
</div>
<?php if ($error): ?><div class="notice notice-error"><?= admin_e($error) ?></div><?php endif; ?>

<section class="card">
    <div class="card-head"><h2><?= $edit ? 'Sửa bài viết' : 'Thêm bài viết' ?></h2></div>
    <form method="post" enctype="multipart/form-data" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="news_id" value="<?= (int) ($edit['ma_tin_tuc'] ?? 0) ?>">
        <label>Tải nội dung từ Word (.docx, tối đa 10 MB)<input type="file" name="word_document" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document"></label>
        <p class="muted small">Dòng đầu tiên nên là “Tiêu đề: ...”; có thể thêm “Tóm tắt: ...”. Các tiêu đề mục, đoạn văn và ảnh đầu tiên trong tài liệu sẽ được đưa vào bài. Tải Word mới sẽ thay nội dung hiện tại.</p>
        <div class="grid-2">
            <label>Tiêu đề<input name="title" maxlength="255" value="<?= admin_e($edit['tieu_de'] ?? '') ?>"></label>
            <label>Loại tin
                <select name="type">
                    <?php foreach (['tin_tuc'=>'Tin tức','su_kien'=>'Sự kiện','thong_bao'=>'Thông báo','khuyen_mai'=>'Khuyến mãi'] as $key=>$label): ?>
                        <option value="<?= $key ?>" <?= (($edit['loai_tin'] ?? 'tin_tuc') === $key) ? 'selected' : '' ?>><?= $label ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>
        <label>Tóm tắt<textarea name="summary" maxlength="500"><?= admin_e($edit['tom_tat'] ?? '') ?></textarea></label>
        <label>Nội dung<textarea name="content" rows="10" maxlength="10000"><?= admin_e($editContent) ?></textarea></label>
        <div class="grid-2">
            <label>Ảnh bài viết (JPG, PNG, WebP; tối đa 5 MB)<?= $edit ? ' · để trống nếu giữ ảnh hiện tại' : '' ?><input type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"></label>
            <label>Ngày kết thúc (không bắt buộc)<input type="date" name="end_date" value="<?= admin_e($edit['ngay_ket_thuc'] ?? '') ?>"></label>
        </div>
        <?php if ($edit && !empty($edit['hinh_anh'])): ?>
            <div class="news-current-image">
                <span>Ảnh hiện tại:</span>
                <img src="<?= admin_e(admin_project_url($edit['hinh_anh'])) ?>" alt="<?= admin_e($edit['tieu_de']) ?>">
                <label><input type="checkbox" name="remove_image" value="1"> Gỡ ảnh khi lưu</label>
            </div>
        <?php endif; ?>
        <?php if ($edit && !empty($edit['tep_word'])): ?>
            <p class="muted small">File Word hiện tại: <a href="<?= admin_e(admin_project_url($edit['tep_word'])) ?>" target="_blank" rel="noopener">Tải / xem file .docx</a></p>
        <?php endif; ?>
        <p class="muted small">Ảnh được hiển thị trên danh sách và nội dung chi tiết của trang Tin tức. Chọn ảnh mới để thay ảnh hiện tại.</p>
        <div class="form-actions">
            <button class="button button-primary" type="submit"><?= $edit ? 'Cập nhật' : ($isAdmin ? 'Lưu bản nháp' : 'Gửi chờ duyệt') ?></button>
            <a class="button button-light" href="<?= admin_e(admin_project_url('Website_Customer/pages/TinTuc.php')) ?>">Mở trang Tin Tức</a>
            <?php if ($edit): ?><a class="button button-light" href="news.php">Thêm bài mới</a><?php endif; ?>
        </div>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Danh sách bài viết</h2></div>
    <div class="table-wrap"><table>
        <thead><tr><th>Ảnh</th><th>Tiêu đề</th><th>Loại</th><th>Người gửi</th><th>Trạng thái</th><th class="nowrap">Thao tác</th></tr></thead>
        <tbody>
        <?php if (!$newsRows): ?><tr><td colspan="6" class="empty-state">Chưa có bài viết nào.</td></tr><?php endif; ?>
        <?php foreach ($newsRows as $row): ?>
            <tr>
                <td><?php if (!empty($row['hinh_anh'])): ?><img src="<?= admin_e(admin_project_url($row['hinh_anh'])) ?>" alt="" width="72" height="48" style="object-fit:cover;border-radius:6px"><?php else: ?><span class="muted">Chưa có</span><?php endif; ?></td>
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
