<?php
require_once __DIR__ . '/../backend/bootstrap.php';
require_once __DIR__ . '/../backend/data/loader.php';

$id    = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$item = null;
if ($id) {
    foreach ($news as $newsItem) {
        if ($newsItem['id'] === $id) {
            $item = $newsItem;
            break;
        }
    }
}
$selectedType  = $_GET['loai'] ?? 'all';
if ($selectedType !== 'all' && !isset($news_types[$selectedType])) $selectedType = 'all';
$newsImageUrl = static function ($path): string {
    $path = str_replace('\\', '/', (string)$path);
    if (preg_match('#^(?:storage/uploads/news|Website_Customer/assets/images/news)/[A-Za-z0-9._-]+$#D', $path) !== 1) {
        return '';
    }

    return '../../' . $path;
};
$newsDocumentUrl = static function ($path): string {
    $path = str_replace('\\', '/', (string)$path);
    if (preg_match('#^storage/uploads/news/news-[A-Za-z0-9-]+-[a-f0-9]{32}\.docx$#D', $path) !== 1) {
        return '';
    }

    return '../../' . $path;
};

$pageTitle = $item ? $item['tieu_de'] : 'Tin tức và khuyến mãi';
$pageDesc  = $item ? $item['tom_tat'] : 'Tin tức, sự kiện, khuyến mãi và thông báo mới nhất từ nhà xe Tài Nguyên.';
include __DIR__ . '/../includes/header.php';
?>

<section class="news-hero">
    <div class="wrap">
        <nav class="news-breadcrumb" aria-label="Đường dẫn">
            <a href="Index.php">Trang chủ</a>
            <span aria-hidden="true">/</span>
            <span><?= $item ? 'Chi tiết tin tức' : 'Tin tức & khuyến mãi' ?></span>
        </nav>
        <div class="news-hero-copy">
            <span class="news-eyebrow">Cập nhật từ Tài Nguyên</span>
            <h1><?= $item ? 'Tin tức Tài Nguyên' : 'Tin tức & khuyến mãi' ?></h1>
            <p><?= $item ? 'Thông tin mới nhất về dịch vụ, tuyến xe và ưu đãi.' : 'Thông tin mới nhất về hoạt động, dịch vụ, sự kiện và ưu đãi dành cho khách hàng.' ?></p>
        </div>
    </div>
</section>

<section class="section news-section" id="noi-dung">
    <div class="wrap">

<?php if ($item): ?>
        <article class="article-detail">
            <header class="article-header">
                <div class="article-meta">
                    <span class="tag tag-<?= e($item['loai']) ?>"><?= e($news_types[$item['loai']] ?? 'Tin tức') ?></span>
                    <time datetime="<?= e($item['ngay']) ?>"><?= date('d/m/Y', strtotime($item['ngay'])) ?></time>
                </div>
                <h2><?= e($item['tieu_de']) ?></h2>
                <?php if (!empty($item['tom_tat'])): ?>
                    <p class="article-summary"><?= e($item['tom_tat']) ?></p>
                <?php endif; ?>
            </header>
            <?php if ($imageUrl = $newsImageUrl($item['hinh_anh'] ?? null)): ?>
                <figure class="article-cover">
                    <img src="<?= e($imageUrl) ?>" alt="<?= e($item['tieu_de']) ?>">
                </figure>
            <?php endif; ?>
            <div class="article-content">
                <?php for ($paragraphIndex = 0, $paragraphCount = count($item['noi_dung']); $paragraphIndex < $paragraphCount; $paragraphIndex++): ?>
                    <?php $paragraph = $item['noi_dung'][$paragraphIndex]; ?>
                    <?php if (strpos($paragraph, '## ') === 0): ?>
                        <h3><?= e(substr($paragraph, 3)) ?></h3>
                    <?php elseif (strpos($paragraph, '- ') === 0): ?>
                        <ul>
                            <?php while ($paragraphIndex < $paragraphCount && strpos($item['noi_dung'][$paragraphIndex], '- ') === 0): ?>
                                <li><?= e(substr($item['noi_dung'][$paragraphIndex], 2)) ?></li>
                                <?php $paragraphIndex++; ?>
                            <?php endwhile; ?>
                        </ul>
                        <?php $paragraphIndex--; ?>
                    <?php elseif (preg_match('/^([^:：]{1,70}[:：])\s*(.+)$/u', $paragraph, $labelParts) === 1): ?>
                        <p><strong><?= e($labelParts[1]) ?></strong> <?= e($labelParts[2]) ?></p>
                    <?php else: ?>
                        <p><?= e($paragraph) ?></p>
                    <?php endif; ?>
                <?php endfor; ?>
            </div>
            <footer class="article-actions">
                <a class="btn btn-line" href="TinTuc.php">Quay lại danh sách</a>
                <?php if ($documentUrl = $newsDocumentUrl($item['tep_word'] ?? null)): ?>
                    <a class="btn btn-line" href="<?= e($documentUrl) ?>" download>Tải file Word</a>
                <?php endif; ?>
                <?php if ($item['loai'] === 'khuyen-mai'): ?>
                    <a class="btn btn-primary" href="DatVe.php">Đặt vé ngay</a>
                <?php elseif ($item['loai'] === 'thong-bao'): ?>
                    <a class="btn btn-primary" href="LienHe.php">Liên hệ tư vấn</a>
                <?php endif; ?>
            </footer>
        </article>

<?php elseif ($id): ?>
        <div class="alert alert-bad"><p>Không tìm thấy bài viết này. <a href="TinTuc.php">Xem tất cả tin</a>.</p></div>

<?php else:
    $list = array_values(array_filter($news, function ($n) use ($selectedType) { return $selectedType === 'all' || $n['loai'] === $selectedType; }));
?>
        <div class="news-toolbar">
            <div class="chips" role="navigation" aria-label="Lọc theo loại tin">
                <a class="chip<?= $selectedType === 'all' ? ' is-on' : '' ?>" href="TinTuc.php">Tất cả</a>
                <?php foreach ($news_types as $key => $label): ?>
                    <a class="chip<?= $selectedType === $key ? ' is-on' : '' ?>" href="TinTuc.php?loai=<?= e($key) ?>"><?= e($label) ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if (!$list): ?>
            <p class="empty">Chưa có bài viết nào trong mục này.</p>
        <?php else: ?>
            <div class="news-grid">
                <?php foreach ($list as $index => $n): ?>
                    <article class="news-card<?= $index === 0 && $selectedType === 'all' ? ' news-card-featured' : '' ?>">
                        <a class="news-card-link" href="TinTuc.php?id=<?= (int)$n['id'] ?>">
                            <?php if ($imageUrl = $newsImageUrl($n['hinh_anh'] ?? null)): ?>
                                <div class="news-card-image">
                                    <img src="<?= e($imageUrl) ?>" alt="" loading="lazy" width="720" height="405">
                                </div>
                            <?php endif; ?>
                            <div class="news-card-top">
                                <span class="tag tag-<?= e($n['loai']) ?>"><?= e($news_types[$n['loai']] ?? 'Tin tức') ?></span>
                                <time datetime="<?= e($n['ngay']) ?>"><?= date('d/m/Y', strtotime($n['ngay'])) ?></time>
                            </div>
                            <h2><?= e($n['tieu_de']) ?></h2>
                            <p><?= e($n['tom_tat']) ?></p>
                            <span class="news-card-action">Đọc chi tiết <span aria-hidden="true">→</span></span>
                        </a>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
<?php endif; ?>

    </div>
</section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
