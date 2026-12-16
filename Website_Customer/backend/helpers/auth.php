<?php

function customer_auth_next($page)
{
    $allowedPages = ['Index.php', 'DatVe.php', 'DatDichVu.php', 'LienHe.php', 'TuyenDung.php', 'TaiKhoan.php'];

    return is_string($page) && in_array($page, $allowedPages, true) ? $page : 'Index.php';
}

function customer_require_account($next)
{
    if (!empty($_SESSION['account']['id']) && ($_SESSION['account']['role'] ?? '') === 'khach_hang') {
        return;
    }

    $hasInternalAccount = !empty($_SESSION['account']['id']);
    if ($hasInternalAccount) {
        unset($_SESSION['account']);
    }

    $_SESSION['account_flash'] = [
        'error' => $hasInternalAccount
            ? 'Tài khoản quản lý không dùng cho chức năng khách hàng. Hãy đăng nhập bằng tài khoản khách hàng.'
            : 'Vui lòng đăng nhập hoặc tạo tài khoản để thực hiện thao tác này.',
    ];
    header('Location: Login.php?next=' . rawurlencode(customer_auth_next($next)), true, 303);
    exit;
}
