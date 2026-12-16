<?php
declare(strict_types=1);
/*
 * Các hàm xử lý nghiệp vụ và truy vấn cho trang quản lý tour du lịch.
 */

function tour_available_destination_images(): array
{
    static $files = null;
    if ($files !== null) {
        return $files;
    }

    $directory = admin_project_root() . DIRECTORY_SEPARATOR . 'Website_Customer'
        . DIRECTORY_SEPARATOR . 'assets' . DIRECTORY_SEPARATOR . 'images'
        . DIRECTORY_SEPARATOR . 'destinations';
    $files = [];
    if (is_dir($directory)) {
        foreach (scandir($directory) ?: [] as $entry) {
            if (preg_match('/^[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|webp)$/i', $entry) === 1
                && is_file($directory . DIRECTORY_SEPARATOR . $entry)) {
                $files[] = $entry;
            }
        }
    }
    sort($files, SORT_NATURAL | SORT_FLAG_CASE);

    return $files;
}

function tour_active_routes(): array
{
    $routes = admin_fetch_all(
        "SELECT slug, ten_tuyen, trang_thai
         FROM tuyen_duong
         WHERE slug IS NOT NULL AND slug <> ''
         ORDER BY FIELD(trang_thai, 'hoat_dong', 'tam_ngung'), ten_tuyen ASC"
    );
    $routeMap = [];
    foreach ($routes as $row) {
        $routeMap[$row['slug']] = $row['ten_tuyen'];
    }

    return [$routes, $routeMap];
}

function tour_existing_groups(): array
{
    return array_column(
        admin_fetch_all('SELECT nhom_tour FROM tour_du_lich GROUP BY nhom_tour ORDER BY MIN(thu_tu) ASC, nhom_tour ASC'),
        'nhom_tour'
    );
}

function tour_uploaded_filename(string $storedPath): ?string
{
    if (preg_match('/^(?:\.\.\/\.\.\/)?storage\/uploads\/tours\/(tour-[a-f0-9]{32}\.(?:jpg|png|webp))$/D', $storedPath, $matches) === 1) {
        return $matches[1];
    }

    return null;
}

function tour_cleanup_unused_image(string $storedPath): void
{
    $fileName = tour_uploaded_filename($storedPath);
    if ($fileName === null) {
        return;
    }
    if ((int) admin_scalar('SELECT COUNT(*) FROM tour_du_lich WHERE hinh_anh = ?', 's', [$storedPath]) === 0) {
        admin_remove_uploaded_image('tours', $fileName, 'tour');
    }
}

function tour_admin_image_url(string $storedPath): string
{
    $storedPath = trim($storedPath);
    $uploadedFile = tour_uploaded_filename($storedPath);
    if ($uploadedFile !== null) {
        return admin_project_url('storage/uploads/tours/' . $uploadedFile);
    }
    if (strpos($storedPath, '../assets/') === 0) {
        return admin_project_url('Website_Customer/' . substr($storedPath, 3));
    }
    if (strpos($storedPath, 'storage/') === 0) {
        return admin_project_url($storedPath);
    }
    if (preg_match('/^https?:\/\//i', $storedPath) === 1) {
        return $storedPath;
    }

    return admin_project_url('Website_Customer/assets/images/destinations/' . rawurlencode(basename($storedPath)));
}

function tour_read_filters(string $source = 'get'): array
{
    if ($source === 'post') {
        $filters = [
            'q' => admin_post_string('filter_q', 120),
            'group' => admin_post_string('filter_group', 150),
            'status' => admin_post_string('filter_status', 20),
        ];
    } else {
        $filters = [
            'q' => trim((string) ($_GET['q'] ?? '')),
            'group' => trim((string) ($_GET['group'] ?? '')),
            'status' => trim((string) ($_GET['status'] ?? '')),
        ];
    }

    if ($filters['status'] !== '' && !admin_valid_enum($filters['status'], ['hien_thi', 'an'])) {
        $filters['status'] = '';
    }

    return $filters;
}

function tour_list_url(array $filters = []): string
{
    $query = array_filter([
        'q' => (string) ($filters['q'] ?? ''),
        'group' => (string) ($filters['group'] ?? ''),
        'status' => (string) ($filters['status'] ?? ''),
    ], static fn (string $v): bool => $v !== '');

    return 'tours.php' . ($query ? '?' . http_build_query($query) : '');
}

function tour_render_filter_hidden_inputs(array $filters): void
{
    foreach (['filter_q' => 'q', 'filter_group' => 'group', 'filter_status' => 'status'] as $inputName => $key) {
        echo '<input type="hidden" name="' . $inputName . '" value="' . admin_e((string) ($filters[$key] ?? '')) . '">';
    }
}

function tour_fetch_filtered(array $filters): array
{
    $conditions = [];
    $types = '';
    $params = [];

    if ($filters['q'] !== '') {
        $conditions[] = '(ten_tour LIKE ? OR diem_tham_quan LIKE ? OR slug LIKE ?)';
        $like = '%' . $filters['q'] . '%';
        $types .= 'sss';
        array_push($params, $like, $like, $like);
    }
    if ($filters['group'] !== '') {
        $conditions[] = 'nhom_tour = ?';
        $types .= 's';
        $params[] = $filters['group'];
    }
    if ($filters['status'] !== '') {
        $conditions[] = 'trang_thai = ?';
        $types .= 's';
        $params[] = $filters['status'];
    }

    $whereSql = $conditions ? ('WHERE ' . implode(' AND ', $conditions)) : '';

    return [
        'rows' => admin_fetch_all("SELECT * FROM tour_du_lich $whereSql ORDER BY thu_tu ASC, ma_tour ASC", $types, $params),
        'visible' => (int) admin_scalar("SELECT COUNT(*) FROM tour_du_lich WHERE trang_thai = 'hien_thi'"),
        'hidden' => (int) admin_scalar("SELECT COUNT(*) FROM tour_du_lich WHERE trang_thai = 'an'"),
    ];
}

function tour_validated_input(?array $existing, int $tourId, array $destinationImages): array
{
    $title = admin_post_string('title', 255);
    $slugInput = admin_post_string('slug', 150);
    $groupName = admin_post_string('group_name', 150);
    $groupPriority = admin_post_string('group_priority', 100);
    $routeSlug = admin_post_string('route_slug', 150);
    $places = admin_post_string('places', 255);
    $vehicles = admin_post_string('vehicles', 255);
    $duration = admin_post_string('duration', 100);
    $note = admin_post_string('note', 255);
    $description = admin_post_string('description', 5000);
    $order = filter_var($_POST['display_order'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0, 'max_range' => 9999]]);
    $status = admin_post_string('status', 20);
    $presetImage = admin_post_string('preset_image', 150);

    if (mb_strlen($title, 'UTF-8') < 3) {
        throw new InvalidArgumentException('Tên tour cần ít nhất 3 ký tự.');
    }
    if (mb_strlen($groupName, 'UTF-8') < 2) {
        throw new InvalidArgumentException('Vui lòng nhập nhóm tour (VD: Tuyến miền Tây Nam Bộ).');
    }
    if (mb_strlen($places, 'UTF-8') < 3) {
        throw new InvalidArgumentException('Vui lòng nhập các điểm tham quan nổi bật.');
    }
    if (mb_strlen($description, 'UTF-8') < 10) {
        throw new InvalidArgumentException('Mô tả hành trình cần ít nhất 10 ký tự.');
    }
    if ($order === false) {
        throw new InvalidArgumentException('Thứ tự hiển thị phải là số nguyên từ 0 đến 9999.');
    }
    if (!admin_valid_enum($status, ['hien_thi', 'an'])) {
        throw new InvalidArgumentException('Trạng thái hiển thị không hợp lệ.');
    }
    if ($routeSlug !== '' && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $routeSlug) !== 1) {
        throw new InvalidArgumentException('Slug tuyến đường liên kết không hợp lệ.');
    }

    if ($slugInput !== '') {
        if (preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $slugInput) !== 1) {
            throw new InvalidArgumentException('Slug tour chỉ gồm chữ thường không dấu, số và dấu gạch ngang (-).');
        }
        if ((int) admin_scalar('SELECT COUNT(*) FROM tour_du_lich WHERE slug = ? AND ma_tour <> ?', 'si', [$slugInput, $tourId]) > 0) {
            throw new InvalidArgumentException('Slug tour "' . $slugInput . '" đã tồn tại. Vui lòng chọn slug khác.');
        }
        $slug = $slugInput;
    } else {
        $slug = admin_unique_slug('tour_du_lich', 'ma_tour', $title, $tourId, 'tour');
    }

    if ($presetImage !== '' && !in_array($presetImage, $destinationImages, true)) {
        throw new InvalidArgumentException('Ảnh điểm đến có sẵn được chọn không hợp lệ.');
    }

    $uploadedFile = admin_upload_image('image', 'tours', 'tour');
    $uploadedPath = $uploadedFile !== null ? '../../storage/uploads/tours/' . $uploadedFile : null;
    if ($uploadedPath !== null) {
        $imagePath = $uploadedPath;
    } elseif ($presetImage !== '') {
        $imagePath = '../assets/images/destinations/' . $presetImage;
    } elseif ($existing) {
        $imagePath = (string) $existing['hinh_anh'];
    } else {
        throw new InvalidArgumentException('Vui lòng tải ảnh mới hoặc chọn ảnh điểm đến có sẵn.');
    }

    return [
        'uploaded_file' => $uploadedFile,
        'title' => $title,
        'status' => $status,
        'params' => [
            $slug,
            $title,
            $groupName,
            $groupPriority !== '' ? $groupPriority : null,
            $routeSlug !== '' ? $routeSlug : null,
            $imagePath,
            $places,
            $vehicles !== '' ? $vehicles : null,
            $duration !== '' ? $duration : null,
            $note !== '' ? $note : null,
            $description,
            (int) $order,
            $status,
        ],
    ];
}

function tour_save_from_post(array $destinationImages): void
{
    global $conn;
    $tourId = admin_int($_POST['tour_id'] ?? 0);
    $existing = $tourId ? admin_fetch_one('SELECT * FROM tour_du_lich WHERE ma_tour = ?', 'i', [$tourId]) : null;
    if ($tourId && !$existing) {
        throw new InvalidArgumentException('Không tìm thấy tour cần cập nhật.');
    }

    $payload = tour_validated_input($existing, $tourId, $destinationImages);
    $uploadedFile = $payload['uploaded_file'];

    try {
        if ($existing) {
            $params = array_merge($payload['params'], [$tourId]);
            admin_exec(
                'UPDATE tour_du_lich
                 SET slug = ?, ten_tour = ?, nhom_tour = ?, uu_tien_nhom = ?, slug_tuyen = ?,
                     hinh_anh = ?, diem_tham_quan = ?, loai_xe = ?, thoi_luong = ?, ghi_chu = ?,
                     mo_ta = ?, thu_tu = ?, trang_thai = ?
                 WHERE ma_tour = ?',
                'sssssssssssisi',
                $params
            );
            admin_log('tour.update', 'tour_du_lich', $tourId, 'Cập nhật tour: ' . $payload['title'] . ' (' . $payload['status'] . ')');
            if ($existing['hinh_anh'] !== $payload['params'][5]) {
                tour_cleanup_unused_image((string) $existing['hinh_anh']);
            }
            admin_flash('success', 'Đã cập nhật tour du lịch "' . $payload['title'] . '".');
        } else {
            admin_exec(
                'INSERT INTO tour_du_lich
                    (slug, ten_tour, nhom_tour, uu_tien_nhom, slug_tuyen, hinh_anh,
                     diem_tham_quan, loai_xe, thoi_luong, ghi_chu, mo_ta, thu_tu, trang_thai)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                'sssssssssssis',
                $payload['params']
            );
            $tourId = (int) $conn->insert_id;
            admin_log('tour.create', 'tour_du_lich', $tourId, 'Thêm tour: ' . $payload['title']);
            admin_flash('success', 'Đã thêm tour du lịch "' . $payload['title'] . '".');
        }
    } catch (Throwable $exception) {
        if ($uploadedFile !== null) {
            admin_remove_uploaded_image('tours', $uploadedFile, 'tour');
        }
        throw $exception;
    }

    admin_redirect('tours.php');
}

function tour_toggle_status_from_post(array $returnFilters): void
{
    $tourId = admin_int($_POST['tour_id'] ?? 0);
    $existing = $tourId ? admin_fetch_one('SELECT ma_tour, ten_tour, trang_thai FROM tour_du_lich WHERE ma_tour = ?', 'i', [$tourId]) : null;
    if (!$existing) {
        throw new InvalidArgumentException('Không tìm thấy tour cần đổi trạng thái.');
    }

    $newStatus = $existing['trang_thai'] === 'hien_thi' ? 'an' : 'hien_thi';
    admin_exec('UPDATE tour_du_lich SET trang_thai = ? WHERE ma_tour = ?', 'si', [$newStatus, $tourId]);
    admin_log(
        $newStatus === 'hien_thi' ? 'tour.show' : 'tour.hide',
        'tour_du_lich',
        $tourId,
        ($newStatus === 'hien_thi' ? 'Hiển thị tour: ' : 'Ẩn tour: ') . $existing['ten_tour']
    );
    admin_flash('success', ($newStatus === 'hien_thi' ? 'Đã hiển thị lại tour "' : 'Đã ẩn tour "') . $existing['ten_tour'] . '".');
    admin_redirect(tour_list_url($returnFilters));
}

function tour_delete_from_post(array $returnFilters): void
{
    $tourId = admin_int($_POST['tour_id'] ?? 0);
    $existing = $tourId ? admin_fetch_one('SELECT ma_tour, ten_tour, hinh_anh FROM tour_du_lich WHERE ma_tour = ?', 'i', [$tourId]) : null;
    if (!$existing) {
        throw new InvalidArgumentException('Không tìm thấy tour cần xóa.');
    }

    admin_exec('DELETE FROM tour_du_lich WHERE ma_tour = ?', 'i', [$tourId]);
    tour_cleanup_unused_image((string) $existing['hinh_anh']);
    admin_log('tour.delete', 'tour_du_lich', $tourId, 'Xóa tour: ' . $existing['ten_tour']);
    admin_flash('success', 'Đã xóa tour "' . $existing['ten_tour'] . '".');
    admin_redirect(tour_list_url($returnFilters));
}

function tour_build_form_state(?array $edit, int $nextOrder, bool $repopulateFromPost, array $destinationImages): array
{
    $values = $edit ?? ['thu_tu' => $nextOrder, 'trang_thai' => 'hien_thi'];
    $presetImage = '';

    if ($repopulateFromPost) {
        $presetImage = admin_post_string('preset_image', 150);
        $values = array_merge($values, [
            'ten_tour' => admin_post_string('title', 255),
            'slug' => admin_post_string('slug', 150),
            'nhom_tour' => admin_post_string('group_name', 150),
            'uu_tien_nhom' => admin_post_string('group_priority', 100),
            'slug_tuyen' => admin_post_string('route_slug', 150),
            'diem_tham_quan' => admin_post_string('places', 255),
            'loai_xe' => admin_post_string('vehicles', 255),
            'thoi_luong' => admin_post_string('duration', 100),
            'ghi_chu' => admin_post_string('note', 255),
            'mo_ta' => admin_post_string('description', 5000),
            'thu_tu' => $_POST['display_order'] ?? $nextOrder,
            'trang_thai' => admin_post_string('status', 20),
        ]);
    } elseif (!empty($edit['hinh_anh'])) {
        $prefix = '../assets/images/destinations/';
        if (strpos((string) $edit['hinh_anh'], $prefix) === 0) {
            $candidate = substr((string) $edit['hinh_anh'], strlen($prefix));
            if (in_array($candidate, $destinationImages, true)) {
                $presetImage = $candidate;
            }
        }
    }

    return ['values' => $values, 'presetImage' => $presetImage];
}
