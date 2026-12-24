<?php
define('APP_SKIP_DATABASE', true);
require_once __DIR__ . '/../backend/bootstrap.php';

$pageTitle = 'Giới thiệu về Tài Nguyên';
$pageDesc = 'Tài Nguyên đồng hành cùng nhu cầu đi lại và gửi hàng từ Bạc Liêu. Tìm hiểu các dịch vụ và đặt chuyến trực tuyến.';
$routes = [
    ['slug' => 'tp-hcm', 'ten' => 'TP. Hồ Chí Minh'],
    ['slug' => 'can-tho', 'ten' => 'Cần Thơ'],
    ['slug' => 'ca-mau', 'ten' => 'Cà Mau'],
    ['slug' => 'rach-gia', 'ten' => 'Rạch Giá'],
];

include __DIR__ . '/../includes/header.php';
?>

<section class="about-hero">
    <div class="wrap about-hero-inner">
        <div class="about-hero-copy">
            <p class="about-eyebrow"><span></span> VẬN TẢI TỪ BẠC LIÊU</p>
            <h1>Mỗi chuyến đi, thêm một kết nối</h1>
            <p class="about-hero-lead">Tài Nguyên đồng hành cùng nhu cầu đi lại và gửi hàng từ Bạc Liêu. Từ tra cứu lịch chuyến đến lựa chọn chỗ ngồi, thông tin được sắp xếp rõ ràng để bạn chủ động lên kế hoạch.</p>
            <div class="about-hero-actions">
                <a class="about-button about-button-primary" href="DatVe.php">Tìm chuyến xe <span aria-hidden="true">&rarr;</span></a>
                <a class="about-button about-button-light" href="DichVu.php">Khám phá dịch vụ</a>
            </div>
            <div class="about-hero-note">
                <?= icon('pin', 19) ?>
                <span>Khởi hành từ Bạc Liêu, kết nối nhiều hành trình</span>
            </div>
        </div>
        <a class="about-hero-photo" href="DichVu.php" aria-label="Tìm hiểu dịch vụ xe trung chuyển">
            <img src="../assets/images/illustrations/about-bus.svg" alt="Minh họa xe buýt Tài Nguyên trên hành trình" fetchpriority="high">
            <span class="about-photo-caption">
                <span class="about-photo-icon"><?= icon('bus', 21) ?></span>
                <span><strong>Đi lại thuận tiện</strong><small>Khám phá các dịch vụ của Tài Nguyên</small></span>
                <span class="about-photo-arrow" aria-hidden="true">&rarr;</span>
            </span>
        </a>
    </div>
</section>

<section class="about-highlights" aria-label="Điểm nổi bật">
    <div class="wrap about-highlights-grid">
        <article class="about-highlight">
            <span class="about-highlight-icon"><?= icon('calendar', 23) ?></span>
            <div><h2>Chủ động lịch trình</h2><p>Xem tuyến, ngày đi và chuyến xe trước khi đặt.</p></div>
        </article>
        <article class="about-highlight">
            <span class="about-highlight-icon"><?= icon('ticket', 23) ?></span>
            <div><h2>Chọn chỗ dễ dàng</h2><p>Lựa chọn chỗ ngồi hoặc giường phù hợp với chuyến đi.</p></div>
        </article>
        <article class="about-highlight">
            <span class="about-highlight-icon"><?= icon('box', 23) ?></span>
            <div><h2>Thêm lựa chọn dịch vụ</h2><p>Tham khảo dịch vụ gửi hàng và trung chuyển.</p></div>
        </article>
    </div>
</section>

<section class="about-story section">
    <div class="wrap about-story-grid">
        <div class="about-story-photo">
            <img src="../assets/images/logistics/logistics-illustration.png" alt="Minh họa xe vận chuyển hàng hóa" loading="lazy" decoding="async">
            <span class="about-image-tag"><?= icon('box', 17) ?> Hành khách &amp; hàng hóa</span>
        </div>
        <div class="about-story-copy">
            <p class="about-section-kicker">VỀ TÀI NGUYÊN</p>
            <h2>Kết nối hành trình theo cách đơn giản hơn</h2>
            <p>Tài Nguyên hướng đến việc giúp khách hàng dễ dàng tìm hiểu các chuyến xe khởi hành từ Bạc Liêu và những dịch vụ đồng hành trên hành trình.</p>
            <p>Trên website, bạn có thể xem tuyến, chọn ngày đi, tham khảo chuyến còn chỗ và gửi yêu cầu đặt vé. Nếu cần gửi hàng hoặc sử dụng dịch vụ trung chuyển, hãy xem thông tin dịch vụ để chọn phương án phù hợp.</p>
            <a class="about-text-link" href="DichVu.php">Xem các dịch vụ <span aria-hidden="true">&rarr;</span></a>
        </div>
    </div>
</section>

<section class="about-services">
    <div class="wrap">
        <div class="about-section-heading">
            <p class="about-section-kicker">BẠN ĐANG CẦN GÌ?</p>
            <h2>Chọn dịch vụ phù hợp với bạn</h2>
            <p>Tìm nhanh thông tin cần thiết cho chuyến đi hoặc kiện hàng của mình.</p>
        </div>
        <div class="about-service-grid">
            <a class="about-service-card" href="DatVe.php">
                <span class="about-service-image"><img src="../assets/images/illustrations/about-city.svg" alt="Minh họa thành phố và điểm đến" loading="lazy" decoding="async"></span>
                <span class="about-service-body">
                    <span class="about-service-label">DÀNH CHO HÀNH KHÁCH</span>
                    <strong>Đặt vé xe trực tuyến</strong>
                    <span class="about-service-description">Chọn tuyến, ngày khởi hành và chỗ ngồi ngay trên website.</span>
                    <span class="about-text-link">Tìm chuyến <span aria-hidden="true">&rarr;</span></span>
                </span>
            </a>
            <a class="about-service-card" href="DatDichVu.php?service=van_chuyen_hang">
                <span class="about-service-image"><img src="../assets/images/illustrations/about-parcel.svg" alt="Minh họa giao nhận hàng hóa bằng xe tải" loading="lazy" decoding="async"></span>
                <span class="about-service-body">
                    <span class="about-service-label">DÀNH CHO NGƯỜI GỬI HÀNG</span>
                    <strong>Gửi hàng cùng Tài Nguyên</strong>
                    <span class="about-service-description">Tìm hiểu cách gửi hàng và tạo yêu cầu sử dụng dịch vụ.</span>
                    <span class="about-text-link">Tìm hiểu thêm <span aria-hidden="true">&rarr;</span></span>
                </span>
            </a>
            <a class="about-service-card" href="DichVu.php">
                <span class="about-service-image"><img src="../assets/images/illustrations/about-rest-stop.svg" alt="Minh họa điểm dừng chân cho hành khách" loading="lazy" decoding="async"></span>
                <span class="about-service-body">
                    <span class="about-service-label">DỊCH VỤ ĐỒNG HÀNH</span>
                    <strong>Khám phá tiện ích</strong>
                    <span class="about-service-description">Xem thông tin trung chuyển và các tiện ích trên hành trình.</span>
                    <span class="about-text-link">Xem dịch vụ <span aria-hidden="true">&rarr;</span></span>
                </span>
            </a>
        </div>
    </div>
</section>

<section class="about-cta">
    <div class="wrap about-cta-inner">
        <div>
            <p class="about-section-kicker">SẴN SÀNG LÊN ĐƯỜNG?</p>
            <h2>Bắt đầu với chuyến đi tiếp theo của bạn</h2>
            <p>Xem lịch trình và chọn chuyến phù hợp với kế hoạch.</p>
        </div>
        <a class="about-button about-button-primary" href="DatVe.php">Đặt vé ngay <span aria-hidden="true">&rarr;</span></a>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
