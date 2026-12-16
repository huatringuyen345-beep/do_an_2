<?php
/*
 * Quản lý tour du lịch công khai khởi hành từ Bạc Liêu (bảng tour_du_lich).
 * Nhân viên có quyền noi_dung hoặc quản trị viên có thể thêm, sửa, sắp xếp,
 * ẩn/hiện hoặc xóa tour hiển thị trên trang chủ và trang đặt vé.
 */

require_once __DIR__ . '/../../_bootstrap.php';
require_once __DIR__ . '/_tours_helpers.php';
admin_require_staff();
admin_require_permission('noi_dung');

$tableExists = admin_table_exists('tour_du_lich');
$error = '';
$action = '';
$editId = admin_int($_GET['edit'] ?? 0);
$filters = tour_read_filters('get');
$destinationImages = tour_available_destination_images();
[$routes, $routeMap] = tour_active_routes();
$existingGroups = $tableExists ? tour_existing_groups() : [];

if ($tableExists && $_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $returnFilters = tour_read_filters('post');

    try {
        if ($action === 'save') {
            tour_save_from_post($destinationImages);
        } elseif ($action === 'toggle_status') {
            tour_toggle_status_from_post($returnFilters);
        } elseif ($action === 'delete') {
            tour_delete_from_post($returnFilters);
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    } catch (Throwable $exception) {
        if ($exception instanceof InvalidArgumentException) {
            $error = $exception->getMessage();
        } else {
            error_log('Admin tour management failed: ' . $exception->getMessage());
            $error = 'Không thể cập nhật tour du lịch. Vui lòng thử lại.';
        }
        $editId = admin_int($_POST['tour_id'] ?? 0);
    }
}

$edit = ($tableExists && $editId) ? admin_fetch_one('SELECT * FROM tour_du_lich WHERE ma_tour = ?', 'i', [$editId]) : null;
if ($tableExists && $editId && !$edit) {
    if ($error === '') {
        $error = 'Không tìm thấy tour cần chỉnh sửa.';
    }
    $editId = 0;
}

$nextOrder = $tableExists ? ((int) admin_scalar('SELECT COALESCE(MAX(thu_tu), 0) + 1 FROM tour_du_lich')) : 1;
$repopulate = $_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save' && $error !== '';
$formState = tour_build_form_state($edit, $nextOrder, $repopulate, $destinationImages);
$formValues = $formState['values'];
$currentPresetImage = $formState['presetImage'];
$selectedRouteSlug = (string) ($formValues['slug_tuyen'] ?? '');
$listData = $tableExists ? tour_fetch_filtered($filters) : ['rows' => [], 'visible' => 0, 'hidden' => 0];
$tours = $listData['rows'];

$activePage = 'tours';
$pageTitle = 'Tour du lịch';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro">
    <div>
        <h2>Tour du lịch khởi hành từ Bạc Liêu</h2>
        <p class="muted">Thêm, chỉnh sửa, sắp xếp hoặc ẩn/xóa nội dung tour hiển thị trên trang chủ và trang đặt vé.</p>
    </div>
    <div class="banner-actions">
        <?php if ($edit): ?><a class="button button-light" href="tours.php">Thêm tour mới</a><?php endif; ?>
        <a class="button button-light" href="<?= admin_e(admin_project_url('Website_Customer/pages/Index.php#tour-du-lich')) ?>" target="_blank" rel="noopener noreferrer">Xem mục tour trên trang chủ</a>
    </div>
</div>

<?php if (!$tableExists): ?>
    <div class="notice notice-error" role="alert">
        Database chưa có bảng <code>tour_du_lich</code> từ migration 010. Hãy sao lưu rồi chạy <code>database/migrations/010_tour_content.sql</code> và tải lại trang.
    </div>
<?php else: ?>
    <?php if ($error): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

    <section class="card" id="tour-form">
        <div class="card-head">
            <h2><?= $edit ? 'Chỉnh sửa tour: ' . admin_e($edit['ten_tour']) : 'Thêm tour du lịch mới' ?></h2>
            <span class="muted small">Đang hiển thị: <?= $listData['visible'] ?> · Đang ẩn: <?= $listData['hidden'] ?></span>
        </div>
        <form method="post" enctype="multipart/form-data" action="tours.php<?= $edit ? '?edit=' . (int) $edit['ma_tour'] : '' ?>" class="stack-form">
            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
            <input type="hidden" name="action" value="save">
            <input type="hidden" name="tour_id" value="<?= (int) ($edit['ma_tour'] ?? 0) ?>">

            <div class="grid-2">
                <label for="tour-title">Tên tour <span class="muted small">(bắt buộc)</span>
                    <input id="tour-title" name="title" maxlength="255" required placeholder="VD: Bạc Liêu – Cà Mau – Đất Mũi" value="<?= admin_e($formValues['ten_tour'] ?? '') ?>">
                </label>
                <label for="tour-slug">Slug URL <span class="muted small">(để trống sẽ tự tạo từ tên tour)</span>
                    <input id="tour-slug" name="slug" maxlength="150" pattern="[a-z0-9]+(?:-[a-z0-9]+)*" placeholder="bac-lieu-ca-mau-dat-mui" value="<?= admin_e($formValues['slug'] ?? '') ?>">
                </label>
            </div>

            <div class="grid-2">
                <label for="tour-group">Nhóm hành trình <span class="muted small">(bắt buộc)</span>
                    <input id="tour-group" name="group_name" list="tour-group-list" maxlength="150" required placeholder="Tuyến miền Tây Nam Bộ" value="<?= admin_e($formValues['nhom_tour'] ?? '') ?>">
                    <datalist id="tour-group-list">
                        <?php foreach ($existingGroups as $existingGroup): ?><option value="<?= admin_e($existingGroup) ?>"></option><?php endforeach; ?>
                    </datalist>
                </label>
                <label for="tour-priority">Nhãn ưu tiên nhóm <span class="muted small">(không bắt buộc)</span>
                    <input id="tour-priority" name="group_priority" maxlength="100" placeholder="VD: Ưu tiên khai thác" value="<?= admin_e($formValues['uu_tien_nhom'] ?? '') ?>">
                </label>
            </div>

            <div class="grid-3">
                <label for="tour-route">Tuyến đặt vé liên kết
                    <select id="tour-route" name="route_slug">
                        <option value="">-- Không gắn tuyến cụ thể --</option>
                        <?php foreach ($routes as $routeRow): ?>
                            <option value="<?= admin_e($routeRow['slug']) ?>" <?= $selectedRouteSlug === $routeRow['slug'] ? 'selected' : '' ?>>
                                <?= admin_e($routeRow['ten_tuyen']) ?> (<?= admin_e($routeRow['slug']) ?>)<?= $routeRow['trang_thai'] !== 'hoat_dong' ? ' [Tạm ngưng]' : '' ?>
                            </option>
                        <?php endforeach; ?>
                        <?php if ($selectedRouteSlug !== '' && !isset($routeMap[$selectedRouteSlug])): ?>
                            <option value="<?= admin_e($selectedRouteSlug) ?>" selected><?= admin_e($selectedRouteSlug) ?> (chưa có trong danh sách tuyến)</option>
                        <?php endif; ?>
                    </select>
                </label>
                <label for="tour-duration">Thời lượng
                    <input id="tour-duration" name="duration" maxlength="100" placeholder="VD: Tour 2 ngày 1 đêm." value="<?= admin_e($formValues['thoi_luong'] ?? '') ?>">
                </label>
                <label for="tour-order">Thứ tự hiển thị
                    <input id="tour-order" type="number" name="display_order" min="0" max="9999" required value="<?= admin_e((string) ($formValues['thu_tu'] ?? $nextOrder)) ?>">
                </label>
            </div>

            <div class="grid-2">
                <label for="tour-places">Điểm tham quan <span class="muted small">(bắt buộc)</span>
                    <input id="tour-places" name="places" maxlength="255" required placeholder="VD: Mũi Cà Mau, rừng U Minh, Hòn Đá Bạc." value="<?= admin_e($formValues['diem_tham_quan'] ?? '') ?>">
                </label>
                <label for="tour-vehicles">Loại xe phục vụ
                    <input id="tour-vehicles" name="vehicles" maxlength="255" placeholder="VD: 16, 29, 45 chỗ." value="<?= admin_e($formValues['loai_xe'] ?? '') ?>">
                </label>
            </div>

            <div class="grid-2">
                <label for="tour-note">Ghi chú ngắn
                    <input id="tour-note" name="note" maxlength="255" placeholder="VD: Xe đưa khách đến cảng, sau đó chuyển sang tàu." value="<?= admin_e($formValues['ghi_chu'] ?? '') ?>">
                </label>
                <label for="tour-status">Trạng thái
                    <select id="tour-status" name="status">
                        <option value="hien_thi" <?= ($formValues['trang_thai'] ?? 'hien_thi') === 'hien_thi' ? 'selected' : '' ?>>Đang hiển thị</option>
                        <option value="an" <?= ($formValues['trang_thai'] ?? '') === 'an' ? 'selected' : '' ?>>Đang ẩn</option>
                    </select>
                </label>
            </div>

            <div class="grid-2">
                <label for="tour-image">Tải ảnh mới (JPG, PNG, WebP; tối đa 5 MB)<?= $edit ? ' · để trống nếu giữ ảnh hiện tại' : '' ?>
                    <input id="tour-image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                </label>
                <label for="tour-preset-image">Hoặc chọn ảnh điểm đến có sẵn
                    <select id="tour-preset-image" name="preset_image">
                        <option value="">-- <?= $edit ? 'Giữ nguyên / dùng ảnh tải lên' : 'Chọn ảnh có sẵn' ?> --</option>
                        <?php foreach ($destinationImages as $imageFile): ?>
                            <option value="<?= admin_e($imageFile) ?>" <?= $currentPresetImage === $imageFile ? 'selected' : '' ?>><?= admin_e($imageFile) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
            </div>

            <?php if (!empty($edit['hinh_anh'])): ?>
                <p class="muted small">
                    Ảnh hiện tại (<code><?= admin_e($edit['hinh_anh']) ?></code>):
                    <img class="service-banner-thumb" src="<?= admin_e(tour_admin_image_url((string) $edit['hinh_anh'])) ?>" alt="<?= admin_e($edit['ten_tour']) ?>">
                </p>
            <?php endif; ?>

            <label for="tour-description">Mô tả hành trình <span class="muted small">(bắt buộc)</span>
                <textarea id="tour-description" name="description" rows="4" maxlength="5000" required placeholder="Mô tả chi tiết hành trình hiển thị trong cửa sổ chi tiết tour và trang đặt vé..."><?= admin_e($formValues['mo_ta'] ?? '') ?></textarea>
            </label>

            <p class="muted small">Ảnh tải mới được lưu tại <code>storage/uploads/tours</code>; ảnh tải lên cũ sẽ được xóa khỏi máy chủ nếu không còn tour nào sử dụng.</p>
            <div class="form-actions">
                <button class="button button-primary" type="submit"><?= $edit ? 'Lưu thay đổi' : 'Thêm tour du lịch' ?></button>
                <?php if ($edit): ?><a class="button button-light" href="tours.php">Hủy chỉnh sửa</a><?php endif; ?>
            </div>
        </form>
    </section>

    <section class="card">
        <form class="filter-form" method="get" action="tours.php">
            <div class="field grow">
                <label for="q">Từ khóa</label>
                <input id="q" name="q" placeholder="Tên tour, điểm tham quan, slug..." value="<?= admin_e($filters['q']) ?>">
            </div>
            <div class="field">
                <label for="group">Nhóm tour</label>
                <select id="group" name="group">
                    <option value="">Tất cả nhóm</option>
                    <?php foreach ($existingGroups as $existingGroup): ?>
                        <option value="<?= admin_e($existingGroup) ?>" <?= $filters['group'] === $existingGroup ? 'selected' : '' ?>><?= admin_e($existingGroup) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="status">Trạng thái</label>
                <select id="status" name="status">
                    <option value="">Tất cả</option>
                    <option value="hien_thi" <?= $filters['status'] === 'hien_thi' ? 'selected' : '' ?>>Đang hiển thị</option>
                    <option value="an" <?= $filters['status'] === 'an' ? 'selected' : '' ?>>Đang ẩn</option>
                </select>
            </div>
            <button class="button button-primary" type="submit">Lọc</button>
            <?php if ($filters['q'] !== '' || $filters['group'] !== '' || $filters['status'] !== ''): ?>
                <a class="button button-light" href="tours.php">Xóa lọc</a>
            <?php endif; ?>
        </form>
    </section>

    <section class="card">
        <div class="card-head"><h2>Danh sách tour du lịch <span class="muted small">(<?= count($tours) ?>)</span></h2></div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Ảnh</th><th>Tour &amp; liên kết</th><th>Nhóm tour</th><th>Điểm tham quan &amp; phương tiện</th><th>Thứ tự</th><th>Trạng thái</th><th>Thao tác</th></tr>
                </thead>
                <tbody>
                <?php if (!$tours): ?><tr><td colspan="7" class="empty-state">Không tìm thấy tour du lịch phù hợp.</td></tr><?php endif; ?>
                <?php foreach ($tours as $tour): ?>
                    <tr>
                        <td><img class="service-banner-thumb" src="<?= admin_e(tour_admin_image_url((string) $tour['hinh_anh'])) ?>" alt="<?= admin_e($tour['ten_tour']) ?>"></td>
                        <td>
                            <strong><?= admin_e($tour['ten_tour']) ?></strong><br>
                            <span class="muted small">Slug: <code><?= admin_e($tour['slug']) ?></code></span>
                            <?php if (!empty($tour['slug_tuyen'])): ?>
                                <br><span class="muted small">Tuyến: <?= admin_e($routeMap[$tour['slug_tuyen']] ?? $tour['slug_tuyen']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <strong><?= admin_e($tour['nhom_tour']) ?></strong>
                            <?php if (!empty($tour['uu_tien_nhom'])): ?><br><span class="status status-warn"><?= admin_e($tour['uu_tien_nhom']) ?></span><?php endif; ?>
                        </td>
                        <td>
                            <?= admin_e($tour['diem_tham_quan']) ?>
                            <?php if (!empty($tour['thoi_luong']) || !empty($tour['loai_xe'])): ?>
                                <br><span class="muted small"><?= admin_e(implode(' · ', array_filter([$tour['thoi_luong'] ?? '', $tour['loai_xe'] ?? '']))) ?></span>
                            <?php endif; ?>
                            <?php if (!empty($tour['ghi_chu'])): ?><br><span class="muted small">Ghi chú: <?= admin_e($tour['ghi_chu']) ?></span><?php endif; ?>
                        </td>
                        <td><?= (int) $tour['thu_tu'] ?></td>
                        <td>
                            <span class="<?= $tour['trang_thai'] === 'hien_thi' ? 'status status-success' : 'status status-danger' ?>">
                                <?= $tour['trang_thai'] === 'hien_thi' ? 'Đang hiển thị' : 'Đang ẩn' ?>
                            </span>
                        </td>
                        <td class="nowrap">
                            <div class="banner-actions">
                                <a class="button button-light button-small" href="tours.php?edit=<?= (int) $tour['ma_tour'] ?>">Sửa</a>
                                <form method="post" action="tours.php">
                                    <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                    <input type="hidden" name="action" value="toggle_status">
                                    <input type="hidden" name="tour_id" value="<?= (int) $tour['ma_tour'] ?>">
                                    <?php tour_render_filter_hidden_inputs($filters); ?>
                                    <button class="button button-light button-small" type="submit"><?= $tour['trang_thai'] === 'hien_thi' ? 'Ẩn' : 'Hiện' ?></button>
                                </form>
                                <form method="post" action="tours.php" onsubmit="return confirm('Xóa tour du lịch này khỏi danh sách?')">
                                    <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="tour_id" value="<?= (int) $tour['ma_tour'] ?>">
                                    <?php tour_render_filter_hidden_inputs($filters); ?>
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
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
