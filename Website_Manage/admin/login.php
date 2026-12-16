<?php
/*
 * Cổng đăng nhập riêng cho quản trị viên và nhân viên.
 * Dùng chung bộ xác thực nhưng luôn dùng session dành riêng cho nhân viên.
 */

$_GET['area'] = 'staff';
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $_POST['area'] = 'staff';
}
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

require_once __DIR__ . '/../../Website_Customer/backend/bootstrap.php';

if (!empty($_SESSION['account']['id'])) {
    header('Location: index.php', true, 302);
    exit;
}

require_once __DIR__ . '/../../Website_Customer/backend/controllers/TaiKhoanController.php';

$pageTitle = 'Đăng nhập quản trị';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | <?= e(SITE_NAME) ?></title>
    <meta name="description" content="Đăng nhập dành riêng cho quản trị viên và nhân viên được phân công.">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700&family=Lexend:wght@500;600;700&display=swap&subset=vietnamese" rel="stylesheet">
    <link rel="stylesheet" href="../../Website_Customer/assets/css/login.css">
    <script src="../../Website_Customer/assets/js/login.js" defer></script>
</head>
<body data-theme="dark" class="staff-login">
    <div class="login-orb login-orb-one" aria-hidden="true"></div>
    <div class="login-orb login-orb-two" aria-hidden="true"></div>
    <div class="login-orb login-orb-three" aria-hidden="true"></div>
    <div class="login-spotlight" id="loginSpotlight" aria-hidden="true"></div>

    <button class="theme-toggle" id="themeToggle" type="button" aria-label="Chuyển chế độ sáng hoặc tối" title="Chuyển chế độ sáng hoặc tối">
        <span class="theme-icon" aria-hidden="true">☼</span>
        <span class="theme-label">Giao diện</span>
    </button>

    <main class="login-layout">
        <a class="login-brand" href="../../Website_Customer/pages/Index.php" aria-label="<?= e(SITE_NAME) ?> - Trang chủ">
            <span class="login-brand-mark"><?= icon('bus', 28) ?></span>
            <span><strong><?= e(SITE_NAME) ?></strong><small>QUẢN LÝ NỘI BỘ</small></span>
        </a>

        <?php if (!empty($successMessage)): ?>
            <div class="login-alert login-alert-success" role="status"><?= e($successMessage) ?></div>
        <?php endif; ?>
        <?php if (!empty($errors)): ?>
            <div class="login-alert login-alert-error" role="alert">
                <ul><?php foreach ($errors as $detailedError): ?><li><?= e($detailedError) ?></li><?php endforeach; ?></ul>
            </div>
        <?php elseif (!empty($errorMessage)): ?>
            <div class="login-alert login-alert-error" role="alert"><?= e($errorMessage) ?></div>
        <?php endif; ?>

        <section class="login-card" id="loginCard" aria-labelledby="authHeading">
            <div class="login-card-glow" aria-hidden="true"></div>
            <header class="login-card-header">
                <span class="login-icon"><?= icon('bus', 30) ?></span>
                <p class="login-eyebrow">CỔNG QUẢN TRỊ &amp; NHÂN VIÊN</p>
                <h1 id="authHeading">Đăng nhập khu quản lý</h1>
                <p id="authSubheading">Truy cập theo nhiệm vụ được quản trị viên phân công.</p>
            </header>

            <div class="auth-forms">
                <section class="auth-panel is-active" id="loginPanel" aria-labelledby="authHeading">
                    <form method="post" action="login.php" class="auth-form">
                        <input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="action" value="login">
                        <input type="hidden" name="area" value="staff">
                        <input type="hidden" name="next" value="">

                        <div class="auth-field">
                            <label for="loginEmail">Email tài khoản nội bộ</label>
                            <div class="auth-input-wrap">
                                <span class="field-icon"><?= icon('mail', 19) ?></span>
                                <input type="email" id="loginEmail" name="email" class="auth-input" placeholder="tenban@example.com" autocomplete="username" maxlength="150" required value="<?= old('email') ?>">
                            </div>
                        </div>

                        <div class="auth-field">
                            <label for="loginPassword">Mật khẩu</label>
                            <div class="auth-input-wrap">
                                <span class="field-icon"><?= icon('lock', 19) ?></span>
                                <input type="password" id="loginPassword" name="password" class="auth-input" placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                                <button class="password-toggle" type="button" data-toggle-target="loginPassword" aria-label="Hiện mật khẩu"><?= icon('eye', 19) ?></button>
                            </div>
                        </div>

                        <button class="auth-submit" type="submit">
                            <span class="submit-label">Đăng nhập khu quản lý <?= icon('chevron-down', 17) ?></span>
                            <span class="submit-spinner" aria-hidden="true"></span>
                        </button>
                    </form>

                    <div class="demo-accounts">
                        <strong>Tài khoản nội bộ</strong>
                        <p>Chỉ tài khoản do quản trị viên cấp mới đăng nhập được. Quyền truy cập phụ thuộc vào nhiệm vụ đã phân công.</p>
                    </div>
                </section>
            </div>

            <p class="auth-back"><a href="../../Website_Customer/pages/Login.php">← Đăng nhập khách hàng</a></p>
        </section>
        <p class="login-footer">© <?= date('Y') ?> <?= e($company['ten']) ?></p>
    </main>
</body>
</html>
