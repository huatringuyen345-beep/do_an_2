# Kiến trúc dự án

## Các ứng dụng

- `Website_Customer/pages/`: trang PHP dành cho khách hàng.
- `Website_Customer/backend/`: bộ điều khiển, dữ liệu nội dung tĩnh, cấu hình phiên và kết nối database. Tuyến, giá vé và giờ khởi hành được tải từ database.
- `Website_Customer/includes/`: header, footer và phần giao diện dùng chung.
- `Website_Customer/assets/`: CSS, JavaScript và hình ảnh khách hàng.
- `Website_Manage/admin/modules/`: trang nghiệp vụ quản lý theo module; `admin/_bootstrap.php` cung cấp kết nối, kiểm tra quyền, CSRF và các hàm dùng chung.
- `Website_Manage/includes/` và `Website_Manage/assets/`: khung dùng chung và static files khu vực quản lý.
- `database/`: schema khởi tạo và migration SQL.
- `storage/`: vị trí dành cho tệp tải lên, log và bản sao lưu; dữ liệu vận hành không được commit.

Các trang khách hàng được phục vụ trực tiếp từ `Website_Customer/pages/`. URL cũ trong `Website_Customer/frontend/` đã bị gỡ bỏ; các trang quản lý cũ vẫn chuyển hướng tạm thời sang module mới để giữ tương thích với bookmark và phương thức POST.

## Luồng PHP khách hàng hiện có

- `backend/controllers/DieuKhienTaiKhoan.php`: xác thực, đăng ký và cập nhật tài khoản.
- `backend/controllers/DatVeController.php`: xử lý yêu cầu đặt vé.
- `backend/controllers/TourComboController.php`: tính giá tham khảo xe khứ hồi + khách sạn và ghi nhận yêu cầu tư vấn.
- `backend/controllers/TuyenDungController.php`: xử lý form ứng tuyển và lưu hồ sơ.
- `backend/controllers/HoTroController.php`: xử lý form liên hệ.

Các luồng đặt vé thường xuyên, thanh toán mô phỏng, gửi hàng, xe trung chuyển, tư vấn khách sạn, tour combo, liên hệ và tuyển dụng được xử lý trong controller/model. Tuyến đi và chiều về liên kết qua `tuyen_khu_hoi`. Tour combo lấy giá xe theo cả hai tuyến và giá khách sạn tham khảo, tạo yêu cầu tư vấn riêng; không thanh toán hoặc giữ phòng tự động. Trạm dừng chân được quản lý theo tuyến, không phải một loại đơn đặt dịch vụ độc lập.

Khu quản lý phân quyền theo nhiệm vụ cố định: điều hành quản lý tuyến, trạm dừng, chuyến, xe và bên cung cấp xe; logistics quản lý dịch vụ, khách sạn đối tác và yêu cầu tour combo; marketing quản lý nội dung; admin có toàn quyền.

## Cấu hình

Hai ứng dụng dùng chung các biến môi trường `WEBSITE_DB_HOST`, `WEBSITE_DB_USER`, `WEBSITE_DB_PASSWORD`, `WEBSITE_DB_NAME`. `.env.example` chỉ là mẫu, không được tự động nạp bởi PHP. Cấu hình chi tiết xem [database.md](./database.md).
