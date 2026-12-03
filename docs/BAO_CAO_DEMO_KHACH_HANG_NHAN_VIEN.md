# Báo cáo chạy demo luồng khách hàng và nhân viên

## 1. Thông tin kiểm thử

| Mục | Nội dung |
|---|---|
| Ngày | 03/12/2026 |
| Môi trường | XAMPP local: Apache, PHP 8.2, MySQL |
| Website khách hàng | `http://localhost/do_an_2-main/Website_Customer/pages/Index.php` |
| Website quản lý | `http://localhost/do_an_2-main/Website_Manage/admin/index.php` |
| Luồng chính | Đăng ký khách hàng → đặt vé tour → nhân viên xác nhận → ghi nhật ký |
| Kết quả tổng thể | Đạt |

## 2. Tài khoản demo

### Khách hàng

| Trường | Giá trị |
|---|---|
| Họ tên | `Nguyen Thi Demo` |
| Email | `demo.customer.20261203@example.com` |
| Số điện thoại | `0912345678` |
| Mật khẩu | `12345678` |

Tài khoản được tạo mới bằng form đăng ký khách hàng. Đây là dữ liệu chỉ dành cho môi trường demo.

### Quản trị kiểm thử

| Trường | Giá trị |
|---|---|
| Email | `admin@example.com` |
| Mật khẩu | `12345678` |
| Vai trò | Quản trị viên |

Tài khoản `manage@example.com` trong seed không đăng nhập được trong cơ sở dữ liệu đang chạy, nên bước kiểm thử nhân viên sử dụng tài khoản quản trị `admin@example.com`.

## 3. Luồng đặt vé của khách hàng

### Các bước đã thực hiện

1. Mở trang đăng nhập khách hàng.
2. Chuyển sang tab **Tạo tài khoản**.
3. Nhập họ tên, số điện thoại, email và mật khẩu.
4. Tạo tài khoản thành công; hệ thống tự đăng nhập.
5. Mở tour **Bạc Liêu – Cà Mau – Đất Mũi**.
6. Chọn tuyến `Bạc Liêu – Cà Mau`.
7. Chọn ngày `03/12/2026`.
8. Chọn giờ khởi hành `05:30`.
9. Chọn ghế `G01`.
10. Chọn hình thức thanh toán tại quầy vé.
11. Gửi yêu cầu đặt vé.

### Dữ liệu đơn tạo ra

| Mục | Kết quả |
|---|---|
| Mã yêu cầu | `TN3A830B` |
| Hành khách | `Nguyen Thi Demo` |
| Số điện thoại | `0912345678` |
| Tuyến | Bạc Liêu – Cà Mau |
| Ngày khởi hành | 03/12/2026 |
| Giờ khởi hành | 05:30 |
| Ghế | G01 |
| Loại xe | Ghế ngồi |
| Hình thức thanh toán | Thanh toán tại quầy vé |
| Tổng tiền dự kiến | 60.000 đ |
| Trạng thái ban đầu | Chờ xác nhận |

Hệ thống hiển thị thông báo:

> Đã ghi nhận yêu cầu đặt vé thành công!

Khách hàng cũng hiển thị một vé trong mục **Vé xe của tôi** sau khi đặt.

## 4. Luồng xử lý của nhân viên/quản lý

### Các bước đã thực hiện

1. Đăng nhập khu quản lý bằng tài khoản quản trị.
2. Kiểm tra đơn mới nhất trên trang Tổng quan.
3. Mở trang **Quản lý đặt vé**.
4. Tìm mã đơn `TN3A830B`.
5. Xác minh hành khách, tuyến, ghế, ngày giờ và tổng tiền.
6. Đổi trạng thái từ `Chờ xác nhận` sang `Đã xác nhận`.
7. Lưu thay đổi.

### Kết quả xử lý

| Mục | Kết quả |
|---|---|
| Đơn hiển thị trong danh sách | Đạt |
| Tìm đúng theo mã `TN3A830B` | Đạt |
| Thông tin khách hàng hiển thị đúng | Đạt |
| Tuyến hiển thị đúng | Đạt |
| Ghế hiển thị đúng | Đạt |
| Tổng tiền hiển thị đúng | Đạt |
| Cập nhật trạng thái thành công | Đạt |
| Trạng thái sau cập nhật | Đã xác nhận |
| Thông báo hệ thống | `Đã cập nhật trạng thái đặt vé và vé chi tiết.` |

Nhật ký hoạt động ghi nhận chính xác:

- Thời gian: `03/12/2026 11:20:42`
- Người thực hiện: `Demo Admin`
- Hành động: `Đổi trạng thái đặt vé`
- Đối tượng: `dat_ve #TN3A830B`
- Thay đổi: `cho_xac_nhan → da_xac_nhan`

## 5. Sự cố phát hiện và đã khắc phục

### Cảnh báo footer trên trang tài khoản

**Triệu chứng**

- Trang tài khoản từng phát sinh cảnh báo PHP:
  - `Undefined variable $routes`
  - `foreach()` nhận giá trị `null`.

**Nguyên nhân**

- Trang tài khoản không nạp biến `$routes`, trong khi footer luôn gọi vòng lặp trên biến này.

**Khắc phục**

- Thay vòng lặp footer bằng:

```php
foreach ($routes ?? [] as $r)
```

- File thay đổi: [footer.php](../Website_Customer/includes/footer.php).

**Kết quả sau vá**

- Trang tài khoản tải lại không còn cảnh báo `$routes`.
- Footer không hiển thị danh sách tuyến khi trang không nạp dữ liệu tuyến, nhưng không làm dừng trang hoặc phát sinh lỗi PHP.

## 6. Ma trận kết quả

| Chức năng | Kết quả |
|---|---|
| Tạo tài khoản khách hàng | Đạt |
| Tự đăng nhập sau đăng ký | Đạt |
| Hiển thị trang cá nhân | Đạt |
| Mở trang đặt vé tour | Đạt |
| Chọn tuyến và giờ khởi hành | Đạt |
| Chọn ghế G01 | Đạt |
| Gửi yêu cầu đặt vé | Đạt |
| Hiển thị mã giữ chỗ | Đạt |
| Hiển thị vé trong tài khoản khách hàng | Đạt |
| Nhân viên tìm và mở đơn | Đạt |
| Nhân viên xác nhận đơn | Đạt |
| Ghi nhật ký thay đổi trạng thái | Đạt |
| Footer trên trang không nạp routes | Đạt sau khi vá |

## 7. Phạm vi chưa thực hiện

- Chưa xác nhận thanh toán thành công.
- Chưa thu tiền hoặc tạo giao dịch thanh toán thực tế.
- Chưa kiểm tra luồng hoàn vé/hủy vé.
- Chưa kiểm tra luồng khứ hồi trên trang chủ bằng dữ liệu giao diện.

## 8. Khuyến nghị

1. Xóa tài khoản khách hàng demo trước khi triển khai môi trường dùng thật.
2. Thay mật khẩu demo sau khi hoàn tất kiểm thử.
3. Kiểm tra lại luồng thanh toán bằng một tài khoản thử riêng.
4. Bổ sung test tự động cho đăng ký, đặt vé, xác nhận đơn và nhật ký hoạt động.
