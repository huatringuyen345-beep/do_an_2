<?php

if (session_status() !== PHP_SESSION_ACTIVE) {
    $loginArea = (string) (($_GET['area'] ?? $_POST['area'] ?? ''));
    session_name($loginArea === 'staff' ? 'TN_STAFF_SESSION' : 'TN_CUSTOMER_SESSION');
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/helpers/format.php';
require_once __DIR__ . '/helpers/security.php';
require_once __DIR__ . '/helpers/auth.php';
require_once __DIR__ . '/helpers/active_customers.php';
require_once __DIR__ . '/helpers/icons.php';
require_once __DIR__ . '/helpers/ui.php';
require_once __DIR__ . '/helpers/mailer.php';
require_once __DIR__ . '/config/mail.php';
try {
    record_active_customer_activity();
} catch (RuntimeException | JsonException $error) {
    error_log('Active customer tracking failed: ' . $error->getMessage());
}
if (!defined('APP_SKIP_DATABASE') || APP_SKIP_DATABASE !== true) {
    require_once __DIR__ . '/config/database.php';
}

csrf_token();
