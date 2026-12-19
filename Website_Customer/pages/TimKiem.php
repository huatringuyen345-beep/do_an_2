<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/data/loader.php';

$query = isset($_GET['q']) && is_string($_GET['q'])
    ? mb_substr(trim($_GET['q']), 0, 100, 'UTF-8')
    : '';
$normalizedQuery = function (string $value): string {
    $value = mb_strtolower($value, 'UTF-8');
    $accentGroups = [
        'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
        'e' => 'éèẻẽẹêếềểễệ',
        'i' => 'íìỉĩị',
        'o' => 'óòỏõọôốồổỗộơớờởỡợ',
        'u' => 'úùủũụưứừửữự',
        'y' => 'ýỳỷỹỵ',
        'd' => 'đ',
    ];
    $accentMap = [];
    foreach ($accentGroups as $plain => $accentedCharacters) {
        foreach (preg_split('//u', $accentedCharacters, -1, PREG_SPLIT_NO_EMPTY) as $accented) {
            $accentMap[$accented] = $plain;
        }
    }

    return strtr($value, $accentMap);
};
$queryTerms = preg_split('/\s+/', trim($normalizedQuery($query)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
$results = [];
$addResult = function (string $category, string $title, string $description, string $url, string $searchText) use (&$results, $queryTerms, $normalizedQuery): void {
    if (!$queryTerms || count($results) >= 40) {
        return;
    }

    $content = $normalizedQuery($category . ' ' . $title . ' ' . $description . ' ' . $searchText);
    foreach ($queryTerms as $term) {
        if (strpos($content, $term) === false) {
            return;
        }
    }

    $results[] = [
        'category' => $category,
        'title' => $title,
        'description' => $description,
        'url' => $url,
    ];
};

if ($queryTerms) {
    foreach ($news as $item) {
        $category = $news_types[$item['loai']] ?? 'Tin tức';
        $synonyms = $item['loai'] === 'khuyen-mai' ? 'ưu đãi giảm giá khuyến mãi' : '';
        $addResult(
            $category,
            $item['tieu_de'],
            $item['tom_tat'],
            'TinTuc.php?id=' . (int)$item['id'],
            implode(' ', $item['noi_dung']) . ' ' . $synonyms
        );
    }

    foreach ($routes as $route) {
        $description = (int)$route['km'] . ' km · ' . duration($route['gio']) . ' · Ghế ngồi ' . money($route['ghe']);
        if ($route['giuong'] !== null) {
            $description .= ' · Giường nằm ' . money($route['giuong']);
        }
        $addResult(
            'Tuyến xe',
            'Bạc Liêu – ' . $route['ten'],
            $description,
            'LichTrinh.php#tuyen-' . rawurlencode($route['slug']),
            $route['nhom'] . ' xe khách tuyến cố định'
        );
    }

    foreach ($tourismGroups as $group) {
        foreach ($group['routes'] as $tour) {
            $description = trim(implode(' · ', array_filter([
                $tour['places'] ?? '',
                $tour['duration'] ?? '',
                $tour['vehicles'] ?? '',
                $tour['note'] ?? '',
                $tour['details'] ?? '',
            ])));
            $addResult('Tour du lịch', $tour['title'], $description, 'Index.php#tour-du-lich', $group['title']);
        }
    }

    $serviceSections = [
        'van_chuyen_hang' => 'hang-hoa',
        'trung_chuyen' => 'trung-chuyen',
        'tram_dung' => 'tram-dung-chan',
        'khach_san' => 'khach-san',
    ];
    foreach ($services as $service) {
        $type = (string)$service['loai'];
        $searchTerms = $type === 'van_chuyen_hang'
            ? 'gửi hàng express bưu kiện giao nhận'
            : ($type === 'trung_chuyen'
                ? 'xe trung chuyển đón tận nhà'
                : ($type === 'tram_dung'
                    ? 'điểm dừng trạm nghỉ ăn uống'
                    : ($type === 'khach_san' ? 'hotel nhà nghỉ phòng ưu đãi giảm giá' : '')));
        $anchor = $serviceSections[$type] ?? 'hang-hoa';
        $addResult(
            'Dịch vụ',
            $service['ten'],
            $service['mota'],
            'DichVu.php#' . $anchor,
            $type . ' ' . $searchTerms
        );
    }

    foreach ($faqs as $faq) {
        $addResult('Hỗ trợ', $faq['q'], $faq['a'], 'HoTro.php#cau-hoi', 'câu hỏi thường gặp FAQ');
    }

    foreach ($jobs as $job) {
        $description = trim($job['mota'] . ' ' . $job['noi'] . ' ' . $job['luong'] . ' ' . implode(' ', $job['yeu_cau']));
        $addResult('Tuyển dụng', $job['ten'], $description, 'TuyenDung.php#ung-tuyen', 'việc làm tuyển dụng');
    }
}

$pageTitle = 'Tìm kiếm thông tin';
$pageDesc = 'Tìm tin tức, khuyến mãi, tuyến xe, dịch vụ, tour du lịch, câu hỏi thường gặp và tuyển dụng của Tài Nguyên.';
include __DIR__ . '/../includes/header.php';
?>

<section class="page-head search-page-head">
    <div class="wrap">
        <h1>Tìm kiếm thông tin</h1>
        <p>Tìm tin tức, khuyến mãi, tuyến xe, dịch vụ và nhiều nội dung khác của Tài Nguyên.</p>
        <form class="site-search-form search-page-form" action="TimKiem.php" method="get" role="search">
            <label for="pageSearchQuery">Bạn đang muốn tìm gì?</label>
            <div class="site-search-controls">
                <input id="pageSearchQuery" name="q" type="search" maxlength="100"
                       value="<?= e($query) ?>" placeholder="Ví dụ: giảm giá, gửi hàng, Đà Lạt..." required>
                <button class="site-search-submit" type="submit">
                    <?= icon('search', 20) ?> <span>Tìm kiếm</span>
                </button>
            </div>
        </form>
    </div>
</section>

<section class="section search-results-section">
    <div class="wrap">
        <?php if (!$queryTerms): ?>
            <p class="search-empty">Nhập từ khóa để tìm nội dung trên website.</p>
        <?php elseif (!$results): ?>
            <div class="search-empty" role="status">
                <strong>Chưa tìm thấy kết quả cho “<?= e($query) ?>”.</strong>
                <p>Thử từ khóa khác như “khuyến mãi”, “gửi hàng”, “tuyến xe” hoặc “khách sạn”.</p>
            </div>
        <?php else: ?>
            <h2 class="search-results-title">Tìm thấy <?= count($results) ?> kết quả cho “<?= e($query) ?>”</h2>
            <div class="search-results-list">
                <?php foreach ($results as $result): ?>
                    <article class="search-result-card">
                        <span class="search-result-category"><?= e($result['category']) ?></span>
                        <h3><a href="<?= e($result['url']) ?>"><?= e($result['title']) ?></a></h3>
                        <?php if ($result['description'] !== ''): ?>
                            <p><?= e(mb_substr($result['description'], 0, 240, 'UTF-8')) ?></p>
                        <?php endif; ?>
                        <a class="search-result-link" href="<?= e($result['url']) ?>">Xem nội dung <span aria-hidden="true">→</span></a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
