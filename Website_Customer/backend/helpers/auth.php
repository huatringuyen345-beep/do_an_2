<?php

function customer_auth_next($page)
{
    $allowedPages = ['Index.php', 'DatVe.php', 'DatDichVu.php', 'TourCombo.php', 'LienHe.php', 'TuyenDung.php', 'TaiKhoan.php'];

    return is_string($page) && in_array($page, $allowedPages, true) ? $page : 'Index.php';
}

function customer_verified_session_user_id(?mysqli $conn): ?int
{
    if (empty($_SESSION['account']['id']) || ($_SESSION['account']['role'] ?? '') !== 'khach_hang') {
        return null;
    }

    $userId = (int) $_SESSION['account']['id'];
    if ($userId < 1) {
        return null;
    }

    if ($conn instanceof mysqli) {
        $stmt = $conn->prepare(
            "SELECT nd.ma_nguoi_dung
             FROM nguoi_dung nd
             INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
             WHERE nd.ma_nguoi_dung = ? AND nd.trang_thai = 'hoat_dong'
               AND vt.ten_vai_tro = 'khach_hang'
             LIMIT 1"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $valid = (bool) $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if (!$valid) {
            unset($_SESSION['account'], $_SESSION['my_bookings'], $_SESSION['booking_result']);
            return null;
        }
    }

    return $userId;
}

function customer_require_account($next)
{
    if (!empty($_SESSION['account']['id']) && ($_SESSION['account']['role'] ?? '') === 'khach_hang') {
        global $conn;
        $userId = (int) $_SESSION['account']['id'];
        if (isset($conn) && $conn instanceof mysqli) {
            $stmt = $conn->prepare(
                "SELECT nd.ma_nguoi_dung
                 FROM nguoi_dung nd
                 INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
                 WHERE nd.ma_nguoi_dung = ? AND nd.trang_thai = 'hoat_dong'
                   AND vt.ten_vai_tro = 'khach_hang'
                 LIMIT 1"
            );
            $stmt->bind_param('i', $userId);
            $stmt->execute();
            $valid = (bool) $stmt->get_result()->fetch_assoc();
            $stmt->close();
            if ($valid) {
                return;
            }
        } else {
            return;
        }

        unset($_SESSION['account'], $_SESSION['my_bookings'], $_SESSION['booking_result']);
        $_SESSION['account_flash'] = [
            'error' => 'Phiên đăng nhập đã hết hạn hoặc tài khoản không còn tồn tại. Vui lòng đăng nhập lại.',
        ];
        header('Location: Login.php?next=' . rawurlencode(customer_auth_next($next)), true, 303);
        exit;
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
