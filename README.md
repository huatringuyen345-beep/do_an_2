# Website nhà xe Tài Nguyên

Ứng dụng PHP thuần gồm website khách hàng và khu vực quản lý nội bộ, sử dụng chung cơ sở dữ liệu MySQL/MariaDB.

## Cấu trúc dự án

```text
Website_TaiNguyen/
├── Website_Customer/
│   ├── backend/
│   │   ├── bootstrap.php      # Điểm nạp session, cấu hình, helpers và DB
│   │   ├── config/            # Cấu hình ứng dụng và kết nối database
│   │   ├── controllers/
│   │   ├── data/loader.php    # Nạp dữ liệu dùng chung cho giao diện
│   │   ├── helpers/
│   │   ├── models/
│   │   └── tools/install.php  # Cài schema ban đầu từ CLI
│   ├── pages/                 # Trang khách hàng
│   ├── assets/                # CSS, JavaScript, hình ảnh
│   ├── includes/              # Header, footer và phần giao diện dùng chung
├── Website_Manage/
│   ├── admin/
│   │   ├── controllers/
│   │   ├── middleware/
│   │   ├── models/
│   │   ├── services/
│   │   └── modules/           # bookings, users, services, trips, fleet, support...
│   ├── assets/
│   ├── includes/
│   └── config/
├── database/
│   ├── migrations/
│   ├── seeds/
│   └── website_tainguyen.sql
├── storage/
│   ├── uploads/
│   ├── logs/
│   └── backups/
├── docs/
│   ├── architecture.md
│   ├── database.md
│   └── permissions.md
├── .env.example
├── .gitignore
└── README.md
```

Backend khách hàng dùng `bootstrap.php` làm điểm khởi tạo chung; `data/loader.php` nạp dữ liệu hiển thị. Các luồng đặt vé, thanh toán, dịch vụ, liên hệ và tuyển dụng nằm trong controller/model riêng.

Ảnh do nhân viên tải lên được lưu tập trung ngoài hai ứng dụng tại `storage/uploads/`, chia theo chức năng (`news/`, `service-banners/`, `tours/`). Website khách hàng và khu quản lý cùng dùng ảnh từ thư mục này; ảnh giao diện tĩnh vẫn nằm trong `Website_Customer/assets/images/`.

## Chạy trên XAMPP

1. Đặt project trong `C:\xampp\htdocs\Website_TaiNguyen`.
2. Khởi động **Apache** và **MySQL** trong XAMPP.
3. Tạo database bằng lệnh `php Website_Customer/backend/tools/install.php` từ thư mục gốc. Script chỉ nhập schema khởi tạo khi bảng `vai_tro` chưa tồn tại, sau đó áp dụng và ghi nhận migration `007` đến `014` trong `schema_migrations`. Với database hiện có, sao lưu trước khi chạy installer; các bảng migration đã có được ghi nhận làm baseline để tránh chạy lại seed/cập nhật dữ liệu.
4. Cấu hình các biến môi trường PHP/Apache theo `.env.example`. Ứng dụng đọc trực tiếp biến môi trường; `.env.example` là mẫu, không tự động được nạp.
5. Mở trang khách hàng:

   `http://localhost/Website_TaiNguyen/Website_Customer/`

   Đăng nhập nhân viên/quản trị (trang riêng):

   `http://localhost/Website_TaiNguyen/Website_Manage/admin/login.php`

Database connection không tự import schema khi có request web. Không import lại schema hoặc chạy lại migration thủ công trên database đang có dữ liệu. Sao lưu database trước khi thay đổi.
Tài khoản quản trị demo chỉ dùng local; đổi mật khẩu ngay sau lần đăng nhập đầu và không dùng trên môi trường công khai.

## Tài liệu

- [Kiến trúc dự án](./docs/architecture.md)
- [Cơ sở dữ liệu](./docs/database.md)
- [Vai trò và quyền truy cập](./docs/permissions.md)
- [Hướng dẫn nhanh](./docs/quick-start.txt)
- [Hướng dẫn khách hàng](./docs/customer-guide.txt)
- [Hướng dẫn quản trị viên](./docs/admin-guide.txt)
- [Báo cáo đánh giá dự án](./BAO-CAO-DANH-GIA-PROJECT.md)

## Trạng thái chức năng

Website hiện có các trang khách hàng, tài khoản, yêu cầu đặt vé, liên hệ và tuyển dụng; khu quản lý có nghiệp vụ đơn vé, chuyến xe, tuyến/đội xe, dịch vụ và liên hệ. Một số nội dung và dữ liệu tuyến còn là mẫu. Xem [báo cáo đánh giá](./BAO-CAO-DANH-GIA-PROJECT.md) trước khi triển khai thực tế.
