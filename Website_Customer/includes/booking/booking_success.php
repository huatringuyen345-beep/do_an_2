<div class="ticket ticket-ok">
    <div class="ticket-head">
        <span class="user-role-badge badge-nhan_vien" style="font-size:0.82rem; margin-bottom:8px;">Yêu cầu đặt vé trực tuyến</span>
        <p style="margin:4px 0 2px;">Mã yêu cầu giữ chỗ</p>
        <p class="code"><?= e($bookingResult['ma']) ?></p>
    </div>
    <div class="ticket-body">
        <div class="alert alert-ok" style="margin-bottom:18px;">
            <p style="font-weight:600; margin-bottom:4px; display:flex; align-items:center; gap:8px;">
                <?= icon('check-circle', 20) ?> <span>Đã ghi nhận yêu cầu đặt vé thành công!</span>
            </p>
            <p style="font-size:0.92rem;">
                Nhân viên nhà xe Tài Nguyên sẽ liên hệ trực tiếp số điện thoại <strong><?= e($bookingResult['sdt']) ?></strong> để xác nhận tình trạng chỗ và hướng dẫn thanh toán chi tiết.
            </p>
        </div>

        <dl class="kv">
            <div><dt><?= icon('bus', 18) ?> Tuyến đường</dt><dd><strong><?= e($bookingResult['tuyen']) ?></strong></dd></div>
            <div><dt><?= icon('calendar', 18) ?> Ngày giờ chạy</dt><dd><?= date('d/m/Y', strtotime($bookingResult['ngay'])) ?> · <?= e($bookingResult['gio']) ?></dd></div>
            <div><dt><?= icon('tag', 18) ?> Loại phương tiện</dt><dd><?= e($bookingResult['loai']) ?></dd></div>
            <div><dt><?= icon('ticket', 18) ?> Chỗ đã chọn</dt><dd><span class="tag tag-khuyen-mai" style="font-size:0.95rem;"><?= e(implode(', ', $bookingResult['seats'])) ?></span></dd></div>
            <div><dt><?= icon('user', 18) ?> Hành khách</dt><dd><?= e($bookingResult['ten']) ?></dd></div>
            <div><dt><?= icon('card', 18) ?> Hình thức thanh toán</dt><dd><?= e($bookingResult['tt']) ?></dd></div>
            <?php if (!empty($bookingResult['ghi_chu'])): ?>
                <div><dt><?= icon('edit', 18) ?> Ghi chú</dt><dd><?= e($bookingResult['ghi_chu']) ?></dd></div>
            <?php endif; ?>
            <?php if ($bookingResult['tc']): ?>
                <div><dt><?= icon('pin', 18) ?> Đón tận nhà</dt><dd><?= e($bookingResult['tc']) ?></dd></div>
            <?php endif; ?>
            <?php if (!empty($bookingResult['hotel_request'])): ?>
                <div><dt><?= icon('bed', 18) ?> Yêu cầu khách sạn</dt><dd>
                    <strong><?= e($bookingResult['hotel_request']['ten_khach_san']) ?></strong><br>
                    Nhận phòng <?= e(date('d/m/Y', strtotime($bookingResult['hotel_request']['ngay_nhan']))) ?> · <?= (int)$bookingResult['hotel_request']['so_khach'] ?> khách
                    <br><small>Mã tư vấn: <?= e($bookingResult['hotel_request']['ma_don']) ?></small>
                </dd></div>
            <?php endif; ?>
            <div style="border-top:1.5px solid var(--color-border); padding-top:12px; margin-top:6px;">
                <?php if (!empty($bookingResult['ma_giam_gia'])): ?>
                    <dt>Tiền vé</dt><dd><?= money($bookingResult['tong_goc']) ?></dd>
                    <dt>Mã giảm giá <?= e($bookingResult['ma_giam_gia']) ?></dt><dd>−<?= money($bookingResult['tien_giam']) ?></dd>
                <?php endif; ?>
                <dt style="font-size:1.05rem; color:var(--color-text); font-weight:700;">Tổng tiền dự kiến</dt>
                <dd style="font-size:1.35rem; color:var(--color-primary); font-weight:800;"><?= money($bookingResult['tong']) ?></dd>
            </div>
        </dl>

        <div style="display:grid; gap:10px; margin-top:10px;">
            <?php if (!empty($account)): ?>
                <a class="btn btn-y btn-block" href="ThanhToan.php?order=<?= e($bookingResult['ma']) ?>">
                    <?= icon('wallet', 18) ?> <span>Tiến hành thanh toán ngay</span>
                </a>
                <a class="btn btn-line btn-block" href="TaiKhoan.php?tab=ve">
                    <?= icon('ticket', 18) ?> <span>Xem danh sách vé trong tài khoản</span>
                </a>
            <?php endif; ?>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <a class="btn btn-g" href="DatVe.php">
                    <?= icon('edit', 16) ?> <span>Đặt thêm vé khác</span>
                </a>
                <a class="btn btn-line" href="Index.php">
                    <?= icon('arrow-right', 16) ?> <span>Về trang chủ</span>
                </a>
            </div>
        </div>
    </div>
</div>
