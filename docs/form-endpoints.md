# URL form và trường dữ liệu

Các URL bên dưới dùng base local `http://localhost/do_an_2-main`. Các form gửi dữ liệu bằng **POST**.

## Form khách hàng

| Chức năng | URL nhận dữ liệu | Các trường `name` |
|---|---|---|
| Đăng ký | `/Website_Customer/pages/Login.php?mode=register` | `csrf_token`, `action` (`register`), `next`, `name`, `phone`, `email`, `password`, `confirm_password`, `terms` |
| Đăng nhập khách hàng | `/Website_Customer/pages/Login.php` | `csrf_token`, `action` (`login`), `area` (`customer`), `next`, `email`, `password`, `remember` (không bắt buộc) |
| Đăng nhập nhân viên | `/Website_Customer/pages/Login.php?area=staff` | `csrf_token`, `action` (`login`), `area` (`staff`), `next`, `email`, `password`, `remember` (không bắt buộc) |
| Đặt vé | `/Website_Customer/pages/DatVe.php` | `csrf_token`, `sl`, `booking_context`, `ghe`, `tuyen`, `ngay`, `trip_id`, `loai`, `booking_action`, `toggle_seat`, `ten`, `sdt`, `email`, `ghi_chu`, `thanh_toan`, `trung_chuyen`, `dia_chi_don` |
| Thanh toán | Mở `/Website_Customer/pages/ThanhToan.php?order=<ma_dat_ve>`; form POST tới `/Website_Customer/pages/ThanhToan.php` | `order`, `csrf_token`, `phuong_thuc`, `action` (`confirm` hoặc `cancel`) |
| Liên hệ | `/Website_Customer/pages/LienHe.php#gui-tin` | `csrf_token`, `request_type` (`lien_he`), `ten`, `email`, `chu_de`, `noi_dung` |

Ở form đặt vé, `booking_action` được gửi khi cập nhật chuyến; `toggle_seat` được gửi khi chọn ghế. Tùy thao tác, một số trường không được gửi trong mỗi lần POST. Phần `#gui-tin` trong URL liên hệ chỉ là anchor trên trang, không được gửi tới máy chủ.

Thanh toán là luồng **mô phỏng**, không phải cổng thanh toán thực.

## Nhân viên và quản trị viên

- Trang đăng nhập: `http://localhost/do_an_2-main/Website_Customer/pages/Login.php?area=staff`
- Sau khi đăng nhập, trang quản lý mặc định mở tại `/Website_Manage/admin/modules/bookings/bookings.php`.
- URL cũ `/Website_Manage/admin/` chuyển đến trang đăng nhập nhân viên.
- Tài khoản mẫu hiển thị trên trang đăng nhập: `admin@example.com` / `12345678`. Chỉ dùng trong môi trường local/demo; cần đổi mật khẩu trước khi triển khai thật.
- Đăng ký trên giao diện chỉ tạo tài khoản khách hàng. Tài khoản nhân viên hoặc quản trị viên phải được cấp riêng.

## Tệp triển khai liên quan

- [Trang đăng nhập và đăng ký](../Website_Customer/pages/Login.php)
- [Form đặt vé](../Website_Customer/pages/DatVe.php)
- [Form thanh toán](../Website_Customer/pages/ThanhToan.php)
- [Form liên hệ](../Website_Customer/pages/LienHe.php)
- [Hướng dẫn khu vực quản lý](./admin-guide.txt)
