-- Chỉ dành cho môi trường phát triển cục bộ. Hãy thay đổi mật khẩu sau lần đăng nhập thành công đầu tiên.
INSERT INTO `nguoi_dung`
  (`ma_vai_tro`, `ho_ten`, `email`, `so_dien_thoai`, `mat_khau`, `trang_thai`)
SELECT
  `ma_vai_tro`,
  'admin@example.com',
  'admin@example.com',
  '0900000000',
  '$2y$10$aW3qB8EFYBNqnM8/uSdSw.Z06si/btVrU.nHLKxvjkC61gMt5k4d2', -- Mật khẩu: 12345678
  'hoat_dong'  --trang thai
FROM `vai_tro`
WHERE `ten_vai_tro` = 'quan_tri'
  AND NOT EXISTS (
    SELECT 1 FROM `nguoi_dung` WHERE `email` = 'admin@example.com'
  )
LIMIT 1;
