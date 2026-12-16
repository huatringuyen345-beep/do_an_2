# Cơ sở dữ liệu

## Vị trí

- Schema khởi tạo: [`database/website_tainguyen.sql`](../database/website_tainguyen.sql)
- Migration: [`database/migrations/`](../database/migrations/)
- Seed quản trị viên demo local: `database/seeds/001_demo_admin.sql`

Các migration cần chạy theo thứ tự tên:

1. `001_accounts.sql`
2. `002_routes_and_fleet.sql`
3. `003_bookings.sql`
4. `004_services.sql`
5. `005_content_and_support.sql`
6. `006_customer_routes.sql`
7. `007_payment_flow.sql`
8. `008_recruitment_applications.sql`
9. `009_admin_permissions_audit.sql`
10. `010_tour_content.sql`
11. `011_tour_descriptions.sql`
12. `012_service_banners.sql`
13. `013_customer_reviews.sql`
14. `014_staff_roles.sql`

Schema/migration tạo các nhóm dữ liệu tài khoản và vai trò; tuyến, xe, ghế và chuyến; đặt vé và thanh toán; lịch sử giao dịch; dịch vụ và vận đơn; liên hệ, nội dung công khai và hồ sơ ứng tuyển. Trang chủ và trang đặt vé chỉ hiển thị chuyến theo ngày được nhân viên tạo trong `chuyen_xe`, đang mở bán và còn chỗ; giá đặt vé lấy từ chính chuyến đó.

Nội dung tour du lịch công khai được lưu trong bảng `tour_du_lich` do migration `010_tour_content.sql`. Nhân viên có quyền quản lý nội dung website có thể thêm, sửa, sắp xếp, ẩn hoặc xóa tour trong mục **Nội dung → Tour du lịch**. Trang chủ chỉ nạp và trình bày dữ liệu, không còn lưu mảng mô tả tour trong PHP. Khi chuyển sang trang đặt vé, hệ thống tìm tour theo slug hoặc slug tuyến để hiển thị khung giới thiệu và mô tả hành trình.

Banner của trang Dịch vụ được lưu trong bảng `dich_vu_banner` do migration `012_service_banners.sql`. Nhân viên có quyền quản lý nội dung website có thể thêm, sửa, sắp xếp, ẩn hoặc xóa banner trong mục **Nội dung → Banner trang Dịch vụ**.

- Migration `001` tạo `vai_tro` và `nguoi_dung`; mật khẩu tài khoản phải được băm bằng `password_hash()` trong ứng dụng hoặc seed.
- Migration `006` bổ sung cột `gia_ve_giuong_nam`, cập nhật giá và thêm các tuyến/giờ khởi hành phục vụ khách hàng từ Bạc Liêu.
- Migration `007` tạo `lich_su_thanh_toan` để ghi các lần thay đổi trạng thái thanh toán và hỗ trợ đối soát.
- Migration `008` tạo `ho_so_ung_tuyen` liên kết với `tuyen_dung` bằng `slug_vi_tri`.
- Migration `014` bổ sung các vai trò nghiệp vụ cố định cho nhân viên; mỗi nhân viên chỉ được gán một vai trò.

Trong khu quản lý, `quan_tri` có toàn quyền; `dieu_hanh`, `phong_ve`, `logistics` và `marketing` chỉ có quyền theo nhóm nhiệm vụ cố định. Tài khoản cũ mang vai trò `nhan_vien` không được tự gán nhiệm vụ và chỉ truy cập hồ sơ cá nhân cho đến khi admin phân công. Migration không tự đổi vai trò nhân viên hiện có.

## Kết nối

Thiết lập các biến môi trường trước khi khởi chạy Apache/PHP:

| Tên | Giá trị mặc định |
| --- | --- |
| `WEBSITE_DB_HOST` | `127.0.0.1` |
| `WEBSITE_DB_USER` | `root` |
| `WEBSITE_DB_PASSWORD` | *(rỗng)* |
| `WEBSITE_DB_NAME` | `website_tainguyen` |

`Website_Customer/backend/database/config.php` và `Website_Manage/config/config.php` đọc cùng các biến. `.env.example` không phải trình nạp dotenv.

Nếu khởi tạo bằng migrations và cần tài khoản demo local, chạy seed tương ứng sau khi hoàn tất migrations. Các seed demo nằm trong `database/seeds/` và không ghi đè tài khoản cùng email đã tồn tại. Không dùng tài khoản demo trong production; đổi mật khẩu sau lần đăng nhập đầu.

Lệnh tạo database mới khuyến nghị:

```bash
php Website_Customer/backend/tools/install.php
```

Installer nhập schema khởi tạo `database/website_tainguyen.sql` nếu chưa có bảng `vai_tro`, sau đó áp dụng các migration `008-014`. Các migration đã chạy được ghi trong `schema_migrations`. Nếu database cũ chưa có bảng theo dõi này, installer ghi nhận các migration tương ứng với những bảng đã tồn tại làm baseline để không chạy lại các seed/cập nhật nội dung tour hoặc khôi phục banner đã bị xóa.

## Cài đặt an toàn

- Sao lưu trước khi chạy SQL trên database có dữ liệu.
- Schema khởi tạo là dành cho database mới; không import lặp lại.
- Với database trống, chạy các migration `001-014` theo thứ tự hoặc dùng installer; không chạy lại migration đã áp dụng.
- Sao lưu trước khi dùng installer trên database hiện có. Installer không tự phát hiện mọi trường hợp schema bị chỉnh sửa một phần.
- Chỉ chạy migration `006` trên database chưa có cột `gia_ve_giuong_nam`; kiểm tra schema trước khi chạy.
- Migration `007` yêu cầu bảng `dat_ve` đã tồn tại. Migration `008` yêu cầu bảng `tuyen_dung` đã tồn tại.
- Không commit thông tin xác thực thật.
- Production cần tài khoản database có quyền tối thiểu cần thiết, không dùng mặc định XAMPP.
