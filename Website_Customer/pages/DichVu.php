<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/data/loader.php';
require_once __DIR__ . '/../backend/models/TramDungChanModel.php';
require_once __DIR__ . '/../backend/models/KhachSanLienKetModel.php';
$restStops = (new TramDungChanModel($conn))->layDanhSachHoatDong();
$hotelPartners = (new KhachSanLienKetModel($conn))->layDanhSachHoatDong();
$freightService = null;
foreach ($services as $service) {
    if ($service['loai'] === 'van_chuyen_hang') {
        $freightService = $service;
        break;
    }
}
$pageTitle = 'Dịch vụ';
$pageDesc  = 'Dịch vụ của Tài Nguyên: vận chuyển hàng hóa, xe trung chuyển, khách sạn và trạm dừng chân.';
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head">
    <div class="wrap">
        <h1>Dịch vụ tiện ích Tài Nguyên</h1>
        <p>Không chỉ đưa đón hành khách an toàn, chúng tôi còn cung cấp vận chuyển hàng hóa, xe trung chuyển, điểm dừng chân tiện nghi và hỗ trợ tư vấn khách sạn.</p>
    </div>
</section>

<div class="wrap">
    <!-- Vận chuyển hàng hóa -->
    <section class="service-block split" id="hang-hoa">
        <div>
            <?= icon('box', 40) ?>
            <h2>Vận chuyển hàng hóa hỏa tốc</h2>
            <p>Hàng hóa được gửi theo các chuyến xe khách chạy liên tục trong ngày giữa Bạc Liêu và các tỉnh. Phù hợp cho bưu kiện nhỏ, nông sản tươi sống, hàng tiêu dùng và tài liệu cần giao nhận trong ngày.</p>
            <h3>Quy trình gửi hàng đơn giản:</h3>
            <ol class="steps">
                <li><span>Mang hàng trực tiếp ra văn phòng Tài Nguyên hoặc yêu cầu xe trung chuyển đến lấy tận nhà.</span></li>
                <li><span>Nhân viên kiểm tra, cân hàng, tính cước minh bạch và phát phiếu biên nhận gửi hàng.</span></li>
                <li><span>Người nhận xuất trình biên nhận hoặc đọc số điện thoại để nhận hàng an toàn tại điểm đến.</span></li>
            </ol>
            <a class="btn btn-y" href="DatDichVu.php?service=van_chuyen_hang">
                <?= icon('box', 18) ?> <span>Đặt dịch vụ gửi hàng online</span>
            </a>
        </div>

        <div class="panel" style="box-shadow:var(--shadow-md);">
            <h3 style="display:flex; align-items:center; gap:8px;">
                <?= icon('tag', 20) ?> <span>Giá dịch vụ gửi hàng</span>
            </h3>
            <p class="hint" style="margin-bottom:16px;">Mức giá tham khảo được quản lý trong danh mục dịch vụ.</p>
            <div class="estimate">
                <span><?= $freightService ? e($freightService['ten']) : 'Chưa có giá dịch vụ' ?>:</span>
                <strong><?= $freightService ? money($freightService['gia']) : 'Liên hệ nhà xe' ?></strong>
            </div>
            <p class="muted" style="margin:14px 0 0; font-size:0.86rem; text-align:center;">
                Giá cuối cùng cần nhân viên xác nhận dựa trên loại hàng, kích thước và điểm giao nhận.
            </p>
        </div>
    </section>

    <!-- Xe trung chuyển -->
    <section class="service-block split split-rev" id="trung-chuyen">
        <div class="split-a">
            <?= icon('car', 40) ?>
            <h2>Xe trung chuyển đưa đón tận nơi</h2>
            <p>Quý khách không cần tự chạy xe ra bến xe đông đúc. Đội xe trung chuyển của Tài Nguyên sẽ liên hệ và đón tận cửa nhà trong nội ô TP. Bạc Liêu, đưa thẳng ra bến trước giờ xe lớn xuất phát.</p>
            <p>Khi đặt vé trực tuyến, hãy tích chọn dịch vụ trung chuyển và nhập địa chỉ. Nhân viên sẽ liên hệ xác nhận khả năng phục vụ và chi phí.</p>
            <div style="display:flex; gap:12px; margin-top:20px; flex-wrap:wrap;">
                <a class="btn btn-g" href="DatVe.php">
                    <?= icon('ticket', 18) ?> <span>Đặt vé có đón tận nhà</span>
                </a>
                <a class="btn btn-line" href="DatDichVu.php?service=trung_chuyen">
                    <span>Đăng ký trung chuyển riêng</span>
                </a>
            </div>
        </div>
        <div class="panel panel-mist">
            <h3>Lợi ích của xe trung chuyển Tài Nguyên</h3>
            <ul class="tick">
                <li><?= icon('check-circle', 20) ?> <span>Phí dịch vụ tham khảo được hiển thị trong danh mục dịch vụ</span></li>
                <li><?= icon('check-circle', 20) ?> <span>Khu vực phục vụ được nhân viên xác nhận khi tiếp nhận yêu cầu</span></li>
                <li><?= icon('check-circle', 20) ?> <span>Tài xế nhã nhặn, hỗ trợ bốc xếp hành lý cẩn thận</span></li>
                <li><?= icon('check-circle', 20) ?> <span>Chủ động thời gian, không lo trễ giờ xe xuất bến</span></li>
            </ul>
        </div>
    </section>

    <!-- Trạm dừng chân -->
    <section class="service-block split" id="tram-dung-chan">
        <div>
            <?= icon('coffee', 40) ?>
            <h2>Trạm dừng chân trên lộ trình</h2>
            <p>Trạm là điểm trung gian của tuyến xe, không phải dịch vụ đặt riêng. Xem tiện ích, địa chỉ và thời gian dừng dự kiến trong lịch trình.</p>
            <a class="btn btn-line" href="DiemDungChan.php"><?= icon('pin', 18) ?> <span>Xem tất cả trạm dừng</span></a>
        </div>
        <div class="service-preview">
            <?php if (!$restStops): ?>
                <p class="empty">Danh sách trạm đang được cập nhật.</p>
            <?php else: ?>
                <?php foreach (array_slice($restStops, 0, 3) as $stop): ?>
                    <article class="service-preview-row">
                        <span class="service-preview-icon"><?= icon('pin', 18) ?></span>
                        <span><strong><?= e($stop['ten']) ?></strong><small><?= e($stop['tinh_thanh']) ?> · <?= e($stop['dia_chi']) ?></small></span>
                        <span class="service-preview-time"><?= e($stop['gio_mo_cua'] ?: 'Trên tuyến') ?></span>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </section>

    <!-- Khách sạn & Điểm nghỉ liên kết -->
    <section class="service-block split split-rev" id="khach-san">
        <div class="split-a">
            <?= icon('pin', 40) ?>
            <h2>Khách sạn đối tác theo điểm đến</h2>
            <p><?= count($hotelPartners) ?> khách sạn đang được giới thiệu. Chọn tỉnh/thành để xem thông tin, ưu đãi và gửi yêu cầu tư vấn; nhân viên sẽ xác nhận trực tiếp với đối tác.</p>
            <p>Đây là dịch vụ giới thiệu và hỗ trợ liên hệ, không tự động giữ phòng hoặc trừ tồn kho.</p>
            <div style="display:flex; gap:12px; margin-top:20px; flex-wrap:wrap;">
                <a class="btn btn-y" href="tel:<?= preg_replace('/\D/', '', $company['hotline']) ?>">
                    <?= icon('phone', 18) ?> <span>Hotline tư vấn: <?= e($company['hotline']) ?></span>
                </a>
                <a class="btn btn-line" href="KhachSan.php">
                    <?= icon('bed', 18) ?> <span>Tìm khách sạn theo điểm đến</span>
                </a>
            </div>
        </div>
        <div class="panel panel-mist">
            <h3>Quy trình hỗ trợ</h3>
            <ul class="tick">
                <li><?= icon('check-circle', 20) ?> <span>Chọn khách sạn tại điểm đến</span></li>
                <li><?= icon('check-circle', 20) ?> <span>Gửi yêu cầu tư vấn, không cần thanh toán online</span></li>
                <li><?= icon('check-circle', 20) ?> <span>Nhân viên gọi lại để xác nhận giá và tình trạng phòng</span></li>
            </ul>
        </div>
    </section>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
