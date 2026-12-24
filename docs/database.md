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
15. `015_service_hotel_stop_catalog.sql`
16. `016_news_word_document.sql`
17. `017_route_stops_and_hotel_partners.sql`
18. `018_route_stop_images.sql`
19. `019_return_routes_and_tour_combos.sql`
20. `020_vehicle_suppliers.sql`

Schema/migration tạo các nhóm dữ liệu tài khoản và vai trò; tuyến, xe, ghế, chuyến và trạm dừng theo tuyến; đặt vé và thanh toán; dịch vụ, khách sạn đối tác và vận đơn; liên hệ, nội dung công khai và hồ sơ ứng tuyển. Trang chủ và trang đặt vé chỉ hiển thị chuyến theo ngày được nhân viên tạo trong `chuyen_xe`, đang mở bán và còn chỗ; giá đặt vé lấy từ chính chuyến đó.

Nội dung tour du lịch công khai được lưu trong bảng `tour_du_lich` do migration `010_tour_content.sql`. Nhân viên có quyền quản lý nội dung website có thể thêm, sửa, sắp xếp, ẩn hoặc xóa tour trong mục **Nội dung → Tour du lịch**. Trang chủ chỉ nạp và trình bày dữ liệu. Tour combo được lưu riêng trong `tour_combo`; yêu cầu tư vấn được ghi vào `tour_combo_yeu_cau` để nhân viên theo dõi, không tạo vé xe hay giữ phòng tự động.

Banner của trang Dịch vụ được lưu trong bảng `dich_vu_banner` do migration `012_service_banners.sql`. Nhân viên có quyền quản lý nội dung website có thể thêm, sửa, sắp xếp, ẩn hoặc xóa banner trong mục **Nội dung → Banner trang Dịch vụ**.

- Migration `001` tạo `vai_tro` và `nguoi_dung`; mật khẩu tài khoản phải được băm bằng `password_hash()` trong ứng dụng hoặc seed.
- Migration `006` bổ sung cột `gia_ve_giuong_nam`, cập nhật giá và thêm các tuyến/giờ khởi hành phục vụ khách hàng từ Bạc Liêu.
- Migration `007` tạo `lich_su_thanh_toan` để ghi các lần thay đổi trạng thái thanh toán và hỗ trợ đối soát.
- Migration `008` tạo `ho_so_ung_tuyen` liên kết với `tuyen_dung` bằng `slug_vi_tri`.
- Migration `014` bổ sung các vai trò nghiệp vụ cố định cho nhân viên; mỗi nhân viên chỉ được gán một vai trò.
- Migration `015` thêm loại yêu cầu tư vấn khách sạn; mục trạm dừng cũ được giữ lại ở trạng thái tạm ngưng để tương thích đơn cũ.
- Migration `016` bổ sung tệp Word gốc cho tin tức.
- Migration `017` tạo trạm dừng chân, liên kết nhiều-nhiều với tuyến và danh mục khách sạn đối tác; yêu cầu tư vấn có thể gắn với khách sạn.
- Migration `018` bổ sung ảnh cho trạm dừng chân.
- Migration `019` tạo quan hệ tuyến đi/chiều về, combo tour xe khứ hồi + khách sạn, dữ liệu mẫu và bảng yêu cầu tư vấn; giá combo là tham khảo và cần nhân viên xác nhận.
- Migration `020` tạo danh mục bên cung cấp xe và liên kết tùy chọn từ từng xe đến bên cung cấp.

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

Installer nhập schema khởi tạo `database/website_tainguyen.sql` nếu chưa có bảng `vai_tro`, sau đó áp dụng và ghi nhận các migration `007-018`. Migration `016-018` kiểm tra sự tồn tại của cột trước khi thêm, nên phù hợp với cả schema mới và database cũ. Nếu database cũ chưa có bảng theo dõi, installer ghi nhận các migration baseline tương ứng với những bảng đã tồn tại.

## Cài đặt an toàn

- Sao lưu trước khi chạy SQL trên database có dữ liệu.
- Schema khởi tạo là dành cho database mới; không import lặp lại.
- Với database trống, chạy các migration `001-018` theo thứ tự hoặc dùng installer; không chạy lại migration không idempotent đã áp dụng.
- Sao lưu trước khi dùng installer trên database hiện có. Installer không tự phát hiện mọi trường hợp schema bị chỉnh sửa một phần.
- Chỉ chạy migration `006` trên database chưa có cột `gia_ve_giuong_nam`; kiểm tra schema trước khi chạy.
- Migration `007` yêu cầu bảng `dat_ve` đã tồn tại. Migration `008` yêu cầu bảng `tuyen_dung` đã tồn tại.
- Không commit thông tin xác thực thật.
- Production cần tài khoản database có quyền tối thiểu cần thiết, không dùng mặc định XAMPP.
