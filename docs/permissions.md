# Vai trò và quyền truy cập

## Vai trò database

| Vai trò | Mục đích |
| --- | --- |
| `quan_tri` | Quản trị viên |
| `nhan_vien` | Nhân viên vận hành |
| `khach_hang` | Khách hàng đăng ký |
| `tai_xe` | Tài xế |

## Hiện trạng truy cập

- Khách có thể xem các trang thông tin; thao tác đặt vé, liên hệ và ứng tuyển yêu cầu đăng nhập tài khoản khách hàng.
- Khu vực quản lý kiểm tra tài khoản còn hoạt động; admin có toàn quyền, nhân viên chỉ có các quyền cố định theo nhiệm vụ.
- `dieu_hanh`: dashboard, chuyến xe, phân công tài xế, xe, tuyến đường và trạm dừng.
- `phong_ve`: đặt vé, khách hàng, thanh toán và liên hệ.
- `logistics`: đơn dịch vụ, vận đơn, khách sạn đối tác và yêu cầu tour combo.
- `marketing`: tin tức, tour du lịch và banner.
- Tài khoản quản lý được cấp bên ngoài luồng đăng ký khách hàng. Không tự nâng quyền khách hàng thành admin.
- Form POST trong khu quản lý yêu cầu token CSRF. Đăng xuất dùng endpoint POST có kiểm tra CSRF.

## Khuyến nghị vận hành

Tạo tài khoản riêng cho từng nhân viên, dùng mật khẩu băm bằng `password_hash()`, thu hồi quyền khi nhân sự thay đổi và không dùng tài khoản mẫu trên môi trường công khai. Vai trò được gán trong khu quản lý; không tự nâng quyền khách hàng thành admin.
