# Website nhà xe Tài Nguyên

Ứng dụng PHP thuần gồm website khách hàng và khu vực quản lý nội bộ, sử dụng chung cơ sở dữ liệu MySQL/MariaDB.

## Cấu trúc dự án

```text
do_an_2-main/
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

Ảnh do nhân viên tải lên được lưu tập trung ngoài hai ứng dụng tại `storage/uploads/`, chia theo chức năng (`news/`, `service-banners/`, `tours/`, `hotels/`, `rest-stops/`). Website khách hàng và khu quản lý cùng dùng ảnh từ thư mục này; ảnh giao diện tĩnh và ảnh minh họa demo nằm trong `Website_Customer/assets/images/`.

## Chạy trên XAMPP

1. Đặt thư mục project trong `xampp\htdocs`; ví dụ `D:\xampp\htdocs\do_an_2-main` (điều chỉnh ổ đĩa theo nơi cài XAMPP).
2. Khởi động **Apache** và **MySQL** trong XAMPP.
3. Tạo database bằng lệnh `php Website_Customer/backend/tools/install.php` từ thư mục gốc. Script chỉ nhập schema khởi tạo khi bảng `vai_tro` chưa tồn tại, sau đó áp dụng và ghi nhận migration `007` đến `018` trong `schema_migrations`. Các migration `016` đến `018` kiểm tra schema trước khi thêm cột/bảng nên có thể áp dụng cho cả database cũ. Với database hiện có, vẫn cần sao lưu trước khi chạy installer.
4. Cấu hình các biến môi trường PHP/Apache theo `.env.example`. Ứng dụng đọc trực tiếp biến môi trường; `.env.example` là mẫu, không tự động được nạp.
5. Mở trang khách hàng:

   `http://localhost/do_an_2-main/Website_Customer/`

   Đăng nhập nhân viên/quản trị (trang riêng):

   `http://localhost/do_an_2-main/Website_Manage/admin/login.php`

## Chạy bằng Docker, không cần XAMPP

Sau khi cài Docker Desktop và clone project bằng Git, chạy từ thư mục gốc:

```powershell
docker compose up -d --build
```

Lần chạy đầu tiên sẽ tạo MariaDB, nhập schema và áp dụng migration. Mở:

- Website khách hàng: `http://localhost:8080/Website_Customer/pages/Index.php`
- Đăng nhập quản trị: `http://localhost:8080/Website_Manage/admin/login.php`

Để đổi cổng hoặc mật khẩu database, sao chép `.env.example` thành `.env` rồi thay đổi giá trị. Sau đó khởi động lại:

```powershell
docker compose down
docker compose up -d --build
```

Xóa hoàn toàn database Docker để chạy lại dữ liệu sạch:

```powershell
docker compose down -v
docker compose up -d --build
```

GitHub Pages không thể chạy dự án này vì GitHub Pages chỉ phục vụ HTML/CSS/JS tĩnh; ứng dụng cần Apache/Nginx, PHP và MariaDB/MySQL.

### Thử thanh toán demo trên điện thoại

1. Trên máy tính, chọn **Chuyển khoản ngân hàng**. Mã QR tự tạo địa chỉ nội mạng theo IP máy đang chạy XAMPP, không dùng `localhost` hoặc GitHub Pages.
2. Kết nối điện thoại và máy tính vào cùng mạng Wi-Fi. Đăng nhập, mở một đơn đang chờ thanh toán, chọn **Chuyển khoản ngân hàng** rồi quét mã QR để mở trang xác nhận thanh toán trên điện thoại.
3. Trên điện thoại chọn **Nhập tài khoản** hoặc **Quét mã QR demo**. QR trong trang chỉ chứa dữ liệu giả, không tương thích ứng dụng ngân hàng; nút xác nhận chỉ mô phỏng thao tác quét. Dữ liệu nhập không gửi/lưu, không có kết nối ngân hàng, không thu tiền và không cập nhật trạng thái vé hay doanh thu. Không nhập thông tin tài khoản, thẻ, mật khẩu, PIN hoặc OTP thật.
4. Trên trang thanh toán, MoMo/ZaloPay và thẻ ATM/Visa/Mastercard cũng chỉ mở màn hình xác nhận giả lập. Trường thẻ không được gửi hoặc lưu; chỉ nhập dữ liệu giả, tuyệt đối không nhập thẻ thật.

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

Website hiện có các trang khách hàng, tài khoản, đặt vé, liên hệ, tuyển dụng, trạm dừng chân theo tuyến và khách sạn đối tác; khu quản lý có nghiệp vụ đơn vé, chuyến xe, tuyến/đội xe, dịch vụ và nội dung. Một số nội dung và dữ liệu tuyến/đối tác là mẫu. Xem [báo cáo đánh giá](./BAO-CAO-DANH-GIA-PROJECT.md) trước khi triển khai thực tế.
