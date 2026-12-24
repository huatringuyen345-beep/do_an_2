<?php

class NguoiDungModel
{
    private $conn;

    public function __construct(mysqli $conn)
    {
        $this->conn = $conn;
    }

    public function findForAuthentication($email)
    {
        $stmt = $this->conn->prepare(
            "SELECT nd.ma_nguoi_dung, nd.ho_ten, nd.email, nd.so_dien_thoai, nd.dia_chi, nd.mat_khau, nd.trang_thai, vt.ten_vai_tro
             FROM nguoi_dung nd
             INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
             WHERE nd.email = ?
               AND vt.ten_vai_tro IN ('quan_tri', 'nhan_vien', 'dieu_hanh', 'phong_ve', 'logistics', 'marketing', 'khach_hang')
             LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $user ?: null;
    }

    public function updateLegacyPassword($userId, $oldPasswordHash, $newPasswordHash)
    {
        $stmt = $this->conn->prepare(
            'UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ? AND mat_khau = ?'
        );
        $stmt->bind_param('sis', $newPasswordHash, $userId, $oldPasswordHash);
        $stmt->execute();
        $stmt->close();
    }

    public function emailExists($email)
    {
        $stmt = $this->conn->prepare(
            'SELECT ma_nguoi_dung FROM nguoi_dung WHERE email = ? LIMIT 1'
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $exists = (bool) $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $exists;
    }

    public function findRoleId($roleName)
    {
        $stmt = $this->conn->prepare(
            'SELECT ma_vai_tro FROM vai_tro WHERE ten_vai_tro = ? LIMIT 1'
        );
        $stmt->bind_param('s', $roleName);
        $stmt->execute();
        $role = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $role ? (int) $role['ma_vai_tro'] : null;
    }

    public function createCustomer($roleId, $name, $email, $phone, $passwordHash)
    {
        $stmt = $this->conn->prepare(
            'INSERT INTO nguoi_dung (ma_vai_tro, ho_ten, email, so_dien_thoai, mat_khau, trang_thai)
             VALUES (?, ?, ?, ?, ?, "hoat_dong")'
        );
        $stmt->bind_param('issss', $roleId, $name, $email, $phone, $passwordHash);
        $stmt->execute();
        $userId = (int) $this->conn->insert_id;
        $stmt->close();

        return $userId;
    }

    public function updateProfile($userId, $name, $phone, $address)
    {
        $stmt = $this->conn->prepare(
            'UPDATE nguoi_dung SET ho_ten = ?, so_dien_thoai = ?, dia_chi = ? WHERE ma_nguoi_dung = ?'
        );
        $stmt->bind_param('sssi', $name, $phone, $address, $userId);
        $stmt->execute();
        $stmt->close();
    }

    public function findPasswordHash($userId)
    {
        $stmt = $this->conn->prepare(
            'SELECT mat_khau FROM nguoi_dung WHERE ma_nguoi_dung = ? LIMIT 1'
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $user ? $user['mat_khau'] : null;
    }

    public function findPasswordResetUser($email, $area)
    {
        if ($area === 'staff') {
            $roleFilter = "vt.ten_vai_tro IN ('nhan_vien','dieu_hanh','phong_ve','logistics','marketing')";
        } else {
            $roleFilter = "vt.ten_vai_tro = 'khach_hang'";
        }

        $stmt = $this->conn->prepare(
            "SELECT nd.ma_nguoi_dung, nd.ho_ten, nd.email, nd.trang_thai
             FROM nguoi_dung nd
             INNER JOIN vai_tro vt ON vt.ma_vai_tro = nd.ma_vai_tro
             WHERE nd.email = ?
               AND {$roleFilter}
               AND nd.trang_thai = 'hoat_dong'
             LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $user ?: null;
    }

    public function ensurePasswordResetRequestsTable()
    {
        $this->conn->query(
            "CREATE TABLE IF NOT EXISTS yeu_cau_dat_lai_mat_khau (
                ma_yeu_cau bigint UNSIGNED NOT NULL AUTO_INCREMENT,
                ma_nguoi_dung bigint UNSIGNED NOT NULL,
                email varchar(150) NOT NULL,
                trang_thai enum('cho_duyet','da_duyet','da_xac_nhan','da_cap_nhat','da_huy') NOT NULL DEFAULT 'cho_duyet',
                ma_xac_nhan_hash varchar(255) DEFAULT NULL,
                ma_xac_nhan_demo varchar(6) DEFAULT NULL,
                han_het_han datetime DEFAULT NULL,
                so_lan_nhap tinyint UNSIGNED NOT NULL DEFAULT 0,
                ngay_tao datetime NOT NULL DEFAULT current_timestamp(),
                ngay_duyet datetime DEFAULT NULL,
                ma_quan_tri_duyet bigint UNSIGNED DEFAULT NULL,
                PRIMARY KEY (ma_yeu_cau),
                KEY idx_reset_user_status (ma_nguoi_dung,trang_thai),
                KEY idx_reset_email_status (email,trang_thai)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }

    public function createPasswordResetRequest($userId, $email)
    {
        $this->ensurePasswordResetRequestsTable();
        $stmt = $this->conn->prepare(
            "UPDATE yeu_cau_dat_lai_mat_khau
             SET trang_thai = 'da_huy'
             WHERE ma_nguoi_dung = ? AND trang_thai IN ('cho_duyet','da_duyet')"
        );
        $stmt->bind_param('i', $userId);
        $stmt->execute();
        $stmt->close();

        $stmt = $this->conn->prepare(
            'INSERT INTO yeu_cau_dat_lai_mat_khau (ma_nguoi_dung, email) VALUES (?, ?)'
        );
        $stmt->bind_param('is', $userId, $email);
        $stmt->execute();
        $id = (int) $this->conn->insert_id;
        $stmt->close();

        return $id;
    }

    public function findApprovedPasswordResetRequest($email)
    {
        $this->ensurePasswordResetRequestsTable();
        $stmt = $this->conn->prepare(
            "SELECT ma_yeu_cau, ma_nguoi_dung, ma_xac_nhan_hash, ma_xac_nhan_demo, han_het_han, so_lan_nhap
             FROM yeu_cau_dat_lai_mat_khau
             WHERE email = ? AND trang_thai = 'da_duyet'
             ORDER BY ngay_duyet DESC, ma_yeu_cau DESC LIMIT 1"
        );
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $request ?: null;
    }

    public function incrementResetRequestAttempts($requestId)
    {
        $stmt = $this->conn->prepare(
            'UPDATE yeu_cau_dat_lai_mat_khau SET so_lan_nhap = so_lan_nhap + 1 WHERE ma_yeu_cau = ?'
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        $stmt->close();
    }

    public function markResetRequestVerified($requestId)
    {
        $stmt = $this->conn->prepare(
            "UPDATE yeu_cau_dat_lai_mat_khau SET trang_thai = 'da_xac_nhan' WHERE ma_yeu_cau = ?"
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        $stmt->close();
    }

    public function findPasswordResetRequestById($requestId)
    {
        $stmt = $this->conn->prepare(
            "SELECT ma_yeu_cau, ma_nguoi_dung, trang_thai, han_het_han
             FROM yeu_cau_dat_lai_mat_khau
             WHERE ma_yeu_cau = ? LIMIT 1"
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        $request = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        return $request ?: null;
    }

    public function markResetRequestUpdated($requestId)
    {
        $stmt = $this->conn->prepare(
            "UPDATE yeu_cau_dat_lai_mat_khau SET trang_thai = 'da_cap_nhat' WHERE ma_yeu_cau = ?"
        );
        $stmt->bind_param('i', $requestId);
        $stmt->execute();
        $stmt->close();
    }

    public function updatePasswordHash($userId, $passwordHash)
    {
        $stmt = $this->conn->prepare(
            'UPDATE nguoi_dung SET mat_khau = ? WHERE ma_nguoi_dung = ?'
        );
        $stmt->bind_param('si', $passwordHash, $userId);
        $stmt->execute();
        $stmt->close();
    }
}
