<?php
/*
 * Quản lý mã giảm giá phần trăm áp dụng cho đơn vé khách đặt trực tuyến.
 * Chỉ quản trị viên được tạo, sửa, tạm ngưng hoặc xóa mã chưa sử dụng.
 */

require_once __DIR__ . '/../../_bootstrap.php';
admin_require_staff();
admin_require_admin();

$error = '';
$editId = admin_int($_GET['edit'] ?? 0);
$promotionsTableReady = admin_table_exists('khuyen_mai');
$promotionCounterReady = $promotionsTableReady && (int)admin_scalar(
    "SELECT COUNT(*) FROM information_schema.COLUMNS
     WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'khuyen_mai' AND COLUMN_NAME = 'so_luot_da_dung'"
) > 0;

function admin_promotion_datetime(string $value, bool $inclusiveEnd = false): ?string
{
    $date = DateTime::createFromFormat('Y-m-d\TH:i', $value);
    if (!$date || $date->format('Y-m-d\TH:i') !== $value) {
        return null;
    }

    return $date->format('Y-m-d H:i') . ($inclusiveEnd ? ':59' : ':00');
}

function admin_promotion_usage_count(int $promotionId): int
{
    return (int) admin_scalar(
        'SELECT so_luot_da_dung FROM khuyen_mai WHERE ma_khuyen_mai_id = ?',
        'i',
        [$promotionId]
    );
}

if (!$promotionsTableReady) {
    $error = 'Cơ sở dữ liệu chưa có bảng khuyến mãi. Hãy kiểm tra migration database/migrations/003_bookings.sql.';
} elseif (!$promotionCounterReady) {
    $error = 'Cơ sở dữ liệu chưa được cập nhật giới hạn lượt dùng. Hãy chạy migration database/migrations/033_promotion_redemption_counter.sql.';
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = admin_post_string('action', 30);
    $promotionId = admin_int($_POST['promotion_id'] ?? 0);
    try {
        $conn->begin_transaction();
        if ($action === 'save') {
            $code = strtoupper(trim(admin_post_string('code', 30)));
            $name = admin_post_string('name', 150);
            $percentRaw = admin_post_string('percent', 12);
            $maxDiscountRaw = admin_post_string('max_discount', 20);
            $minimumRaw = admin_post_string('minimum_order', 20);
            $limitRaw = admin_post_string('usage_limit', 10);
            $startRaw = admin_post_string('starts_at', 16);
            $endRaw = admin_post_string('ends_at', 16);
            $start = admin_promotion_datetime($startRaw);
            $end = admin_promotion_datetime($endRaw, true);
            $percent = filter_var($percentRaw, FILTER_VALIDATE_FLOAT);
            $maxDiscount = $maxDiscountRaw === '' ? null : filter_var($maxDiscountRaw, FILTER_VALIDATE_INT);
            $minimum = filter_var($minimumRaw, FILTER_VALIDATE_INT);
            $usageLimit = $limitRaw === '' ? null : filter_var($limitRaw, FILTER_VALIDATE_INT);

            if (!preg_match('/^[A-Z0-9][A-Z0-9_-]{2,29}$/D', $code)) {
                throw new InvalidArgumentException('Mã gồm 3-30 ký tự in hoa, chữ số, dấu gạch ngang hoặc gạch dưới.');
            }
            if (mb_strlen($name, 'UTF-8') < 2) {
                throw new InvalidArgumentException('Tên chương trình phải có ít nhất 2 ký tự.');
            }
            if ($percent === false || $percent <= 0 || $percent > 100 || !preg_match('/^\d{1,3}(?:\.\d{1,2})?$/D', $percentRaw)) {
                throw new InvalidArgumentException('Mức giảm phải lớn hơn 0% và không vượt quá 100%.');
            }
            if ($maxDiscountRaw !== '' && ($maxDiscount === false || $maxDiscount < 1)) {
                throw new InvalidArgumentException('Mức giảm tối đa phải lớn hơn 0 hoặc để trống.');
            }
            if ($minimum === false || $minimum < 0) {
                throw new InvalidArgumentException('Giá trị đơn tối thiểu không hợp lệ.');
            }
            if ($limitRaw !== '' && ($usageLimit === false || $usageLimit < 1 || $usageLimit > 4294967295)) {
                throw new InvalidArgumentException('Giới hạn lượt dùng phải là số nguyên lớn hơn 0 hoặc để trống.');
            }
            if ($start === null || $end === null || $end <= $start) {
                throw new InvalidArgumentException('Thời gian hiệu lực không hợp lệ; thời gian kết thúc phải sau thời gian bắt đầu.');
            }

            $existing = $promotionId
                ? admin_fetch_one('SELECT * FROM khuyen_mai WHERE ma_khuyen_mai_id = ? FOR UPDATE', 'i', [$promotionId])
                : null;
            if ($promotionId && !$existing) {
                throw new InvalidArgumentException('Không tìm thấy mã giảm giá cần cập nhật.');
            }
            if ($existing && admin_promotion_usage_count($promotionId) > 0) {
                throw new InvalidArgumentException('Mã này đã được sử dụng; chỉ có thể tạm ngưng hoặc bật lại để giữ nguyên lịch sử đơn hàng.');
            }

            if ($existing) {
                admin_exec(
                    "UPDATE khuyen_mai
                     SET ma_code = ?, ten_khuyen_mai = ?, loai_giam = 'phan_tram', gia_tri = ?,
                         giam_toi_da = ?, don_hang_toi_thieu = ?, ngay_bat_dau = ?, ngay_ket_thuc = ?,
                         so_luong = ?
                     WHERE ma_khuyen_mai_id = ?",
                    'ssdddssii',
                    [$code, $name, $percent, $maxDiscount, $minimum, $start, $end, $usageLimit, $promotionId]
                );
            } else {
                admin_exec(
                    "INSERT INTO khuyen_mai
                     (ma_code, ten_khuyen_mai, loai_giam, gia_tri, giam_toi_da, don_hang_toi_thieu,
                      ngay_bat_dau, ngay_ket_thuc, so_luong, trang_thai)
                     VALUES (?, ?, 'phan_tram', ?, ?, ?, ?, ?, ?, 'hoat_dong')",
                    'ssdddssi',
                    [$code, $name, $percent, $maxDiscount, $minimum, $start, $end, $usageLimit]
                );
                $promotionId = (int) $conn->insert_id;
            }
            $conn->commit();
            admin_log($existing ? 'promotion.update' : 'promotion.create', 'khuyen_mai', $promotionId, $code . ' · ' . $percent . '%');
            admin_flash('success', $existing ? 'Đã cập nhật chương trình mã giảm giá.' : 'Đã tạo mã giảm giá ' . $code . '.');
            admin_redirect('modules/bookings/promotions.php');
        } elseif ($action === 'toggle') {
            $promotion = $promotionId
                ? admin_fetch_one('SELECT ma_code, trang_thai FROM khuyen_mai WHERE ma_khuyen_mai_id = ? FOR UPDATE', 'i', [$promotionId])
                : null;
            if (!$promotion) {
                throw new InvalidArgumentException('Không tìm thấy mã giảm giá.');
            }
            $newStatus = $promotion['trang_thai'] === 'hoat_dong' ? 'tam_ngung' : 'hoat_dong';
            admin_exec('UPDATE khuyen_mai SET trang_thai = ? WHERE ma_khuyen_mai_id = ?', 'si', [$newStatus, $promotionId]);
            $conn->commit();
            admin_log('promotion.status', 'khuyen_mai', $promotionId, $promotion['ma_code'] . ' · ' . $newStatus);
            admin_flash('success', $newStatus === 'hoat_dong' ? 'Đã bật lại mã giảm giá.' : 'Đã tạm ngưng mã giảm giá.');
            admin_redirect('modules/bookings/promotions.php');
        } elseif ($action === 'delete') {
            $promotion = $promotionId
                ? admin_fetch_one('SELECT ma_code FROM khuyen_mai WHERE ma_khuyen_mai_id = ? FOR UPDATE', 'i', [$promotionId])
                : null;
            if (!$promotion) {
                throw new InvalidArgumentException('Không tìm thấy mã giảm giá.');
            }
            if (admin_promotion_usage_count($promotionId) > 0) {
                throw new InvalidArgumentException('Mã đã gắn với đơn hàng nên không thể xóa. Hãy tạm ngưng mã.');
            }
            admin_exec('DELETE FROM khuyen_mai WHERE ma_khuyen_mai_id = ?', 'i', [$promotionId]);
            $conn->commit();
            admin_log('promotion.delete', 'khuyen_mai', $promotionId, $promotion['ma_code']);
            admin_flash('success', 'Đã xóa mã giảm giá chưa được sử dụng.');
            admin_redirect('modules/bookings/promotions.php');
        } else {
            throw new InvalidArgumentException('Thao tác không hợp lệ.');
        }
    } catch (InvalidArgumentException $exception) {
        $conn->rollback();
        $error = $exception->getMessage();
        $editId = $promotionId ?: $editId;
    } catch (mysqli_sql_exception $exception) {
        $conn->rollback();
        error_log('Admin promotion operation failed: ' . $exception->getMessage());
        $error = $exception->getCode() === 1062
            ? 'Mã giảm giá này đã tồn tại. Hãy chọn mã khác.'
            : 'Không thể lưu mã giảm giá. Vui lòng kiểm tra dữ liệu và thử lại.';
        $editId = $promotionId ?: $editId;
    }
}

$promotions = !$promotionCounterReady ? [] : admin_fetch_all(
    'SELECT * FROM khuyen_mai ORDER BY ngay_bat_dau DESC, ma_khuyen_mai_id DESC'
);
$editPromotion = $promotionCounterReady && $editId ? admin_fetch_one('SELECT * FROM khuyen_mai WHERE ma_khuyen_mai_id = ?', 'i', [$editId]) : null;
$activePage = 'promotions';
$pageTitle = 'Mã giảm giá';
require __DIR__ . '/../../../includes/header.php';
?>
<div class="page-intro"><div><h2>Tạo và quản lý mã ưu đãi</h2><p class="muted">Tạo mã phần trăm để gửi cho khách; mỗi đơn chỉ dùng một mã và chỉ giảm tiền vé.</p></div></div>
<?php if ($error !== ''): ?><div class="notice notice-error" role="alert"><?= admin_e($error) ?></div><?php endif; ?>

<?php if ($promotionCounterReady): ?>
<section class="card" id="promotion-form">
    <div class="card-head"><h2><?= $editPromotion ? 'Cập nhật mã giảm giá' : 'Tạo mã giảm giá' ?></h2><?php if ($editPromotion): ?><a class="button button-light button-small" href="promotions.php">Hủy sửa</a><?php endif; ?></div>
    <form method="post" action="promotions.php" class="stack-form">
        <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>">
        <input type="hidden" name="action" value="save">
        <input type="hidden" name="promotion_id" value="<?= (int)($editPromotion['ma_khuyen_mai_id'] ?? $editId) ?>">
        <div class="grid-3">
            <label>Mã khách nhập<input name="code" maxlength="30" pattern="[A-Za-z0-9_-]{3,30}" required value="<?= admin_e($editPromotion['ma_code'] ?? ($_POST['code'] ?? '')) ?>" placeholder="VD: CHAOHE20"></label>
            <label>Tên chương trình<input name="name" maxlength="150" required value="<?= admin_e($editPromotion['ten_khuyen_mai'] ?? ($_POST['name'] ?? '')) ?>" placeholder="Ưu đãi khách hàng mới"></label>
            <label>Mức giảm (%)<input type="number" name="percent" min="0.01" max="100" step="0.01" required value="<?= admin_e($editPromotion['gia_tri'] ?? ($_POST['percent'] ?? '')) ?>"></label>
            <label>Giảm tối đa (VNĐ)<input type="number" name="max_discount" min="1" step="1" value="<?= admin_e($editPromotion['giam_toi_da'] ?? ($_POST['max_discount'] ?? '')) ?>"><small>Để trống nếu không giới hạn số tiền giảm.</small></label>
            <label>Đơn vé tối thiểu (VNĐ)<input type="number" name="minimum_order" min="0" step="1000" required value="<?= admin_e($editPromotion['don_hang_toi_thieu'] ?? ($_POST['minimum_order'] ?? '0')) ?>"></label>
            <label>Tổng lượt sử dụng<input type="number" name="usage_limit" min="1" step="1" value="<?= admin_e($editPromotion['so_luong'] ?? ($_POST['usage_limit'] ?? '')) ?>"><small>Để trống nếu không giới hạn lượt dùng.</small></label>
            <label>Bắt đầu<input type="datetime-local" name="starts_at" required value="<?= admin_e($editPromotion ? date('Y-m-d\TH:i', strtotime($editPromotion['ngay_bat_dau'])) : ($_POST['starts_at'] ?? '')) ?>"></label>
            <label>Kết thúc<input type="datetime-local" name="ends_at" required value="<?= admin_e($editPromotion ? date('Y-m-d\TH:i', strtotime($editPromotion['ngay_ket_thuc'])) : ($_POST['ends_at'] ?? '')) ?>"></label>
        </div>
        <p class="muted small">Lượt dùng được tính ngay khi mã được áp dụng thành công vào đơn; hủy đơn không hoàn lại lượt. Mã đã được dùng sẽ khóa chỉnh sửa để giữ lịch sử; vẫn có thể tạm ngưng hoặc bật lại.</p>
        <div class="form-actions"><button class="button button-primary" type="submit"><?= $editPromotion ? 'Lưu mã giảm giá' : 'Tạo mã giảm giá' ?></button></div>
    </form>
</section>

<section class="card">
    <div class="card-head"><h2>Danh sách mã giảm giá</h2><span class="status"><?= count($promotions) ?> mã</span></div>
    <div class="table-wrap" tabindex="0" role="region" aria-label="Danh sách mã giảm giá">
        <table>
            <thead><tr><th>Mã</th><th>Mức ưu đãi</th><th>Đơn tối thiểu</th><th>Lượt dùng</th><th>Thời hạn</th><th>Trạng thái</th><th>Thao tác</th></tr></thead>
            <tbody>
            <?php if (!$promotions): ?><tr><td colspan="7" class="empty-state">Chưa có mã giảm giá.</td></tr><?php endif; ?>
            <?php foreach ($promotions as $promotion): ?>
                <?php
                $used = (int)$promotion['so_luot_da_dung'];
                $limit = $promotion['so_luong'] === null ? null : (int)$promotion['so_luong'];
                $isUsed = $used > 0;
                ?>
                <tr>
                    <td><strong><?= admin_e($promotion['ma_code']) ?></strong><br><span class="muted small"><?= admin_e($promotion['ten_khuyen_mai']) ?></span></td>
                    <td><?php if ($promotion['loai_giam'] === 'phan_tram'): ?><?= admin_e(rtrim(rtrim(number_format((float)$promotion['gia_tri'], 2, '.', ''), '0'), '.')) ?>%<?php else: ?><?= admin_e(admin_money($promotion['gia_tri'])) ?><?php endif; ?><?php if ($promotion['giam_toi_da'] !== null): ?><br><span class="muted small">Tối đa <?= admin_e(admin_money($promotion['giam_toi_da'])) ?></span><?php endif; ?></td>
                    <td><?= admin_e(admin_money($promotion['don_hang_toi_thieu'])) ?></td>
                    <td><?= $used ?> / <?= $limit === null ? '∞' : $limit ?></td>
                    <td><?= admin_e(date('d/m/Y H:i', strtotime($promotion['ngay_bat_dau']))) ?><br><span class="muted small">đến <?= admin_e(date('d/m/Y H:i', strtotime($promotion['ngay_ket_thuc']))) ?></span></td>
                    <td><span class="<?= admin_e(admin_status_class($promotion['trang_thai'])) ?>"><?= admin_e(admin_status_label($promotion['trang_thai'])) ?></span></td>
                    <td><div class="inline-form">
                        <?php if (!$isUsed): ?><a class="button button-light button-small" href="promotions.php?edit=<?= (int)$promotion['ma_khuyen_mai_id'] ?>#promotion-form">Sửa</a><?php endif; ?>
                        <form method="post" action="promotions.php">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="promotion_id" value="<?= (int)$promotion['ma_khuyen_mai_id'] ?>">
                            <button class="button button-light button-small" type="submit"><?= $promotion['trang_thai'] === 'hoat_dong' ? 'Tạm ngưng' : 'Bật lại' ?></button>
                        </form>
                        <?php if (!$isUsed): ?><form method="post" action="promotions.php" onsubmit="return confirm('Xóa mã giảm giá chưa sử dụng này?');">
                            <input type="hidden" name="csrf_token" value="<?= admin_e(admin_csrf_token()) ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="promotion_id" value="<?= (int)$promotion['ma_khuyen_mai_id'] ?>">
                            <button class="button button-danger button-small" type="submit">Xóa</button>
                        </form><?php endif; ?>
                    </div></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
<?php endif; ?>
<?php require __DIR__ . '/../../../includes/footer.php'; ?>
