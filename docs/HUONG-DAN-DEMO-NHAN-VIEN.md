# Hướng dẫn demo khu quản trị theo phân quyền

## 1. Tài khoản quản trị

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị | `admin@example.com` | `12345678` |
| Điều hành | `manage@example.com` | `12345678` |
| Phòng vé | `staff@example.com` | `12345678` |
| Logistics | `logistics@example.com` | `12345678` |
| Marketing | `marketing@example.com` | `12345678` |

Mở: `http://localhost/do_an_2-main/Website_Manage/admin/login.php`

Không chạy `reset_demo.php` trong buổi demo.

## 2. Quản trị viên

Quản trị viên truy cập đầy đủ các module.

### Kiểm tra đặt vé

1. Mở **Đặt vé**.
2. Tìm vé theo mã hoặc khách hàng.
3. Kiểm tra trạng thái, ghế, chuyến và tài xế.
4. Cập nhật khi đơn cần nhân viên tiếp nhận.

### Kiểm tra thanh toán

1. Mở **Thanh toán**.
2. Chọn giao dịch trạng thái chờ thanh toán.
3. Nhấn **Cập nhật**.
4. Chọn **Thành công**.
5. Thêm mã giao dịch nếu là chuyển khoản.
6. Lưu.
7. Kiểm tra vé chuyển sang đã thanh toán.

### Duyệt gói du lịch

1. Mở **Dịch vụ** → **Yêu cầu gói du lịch**.
2. Chọn yêu cầu chờ xử lý.
3. Chọn `Đã xác nhận`.
4. Nhấn lưu.
5. Kiểm tra vé khứ hồi và đơn khách sạn được tạo.
6. Nếu xe đã chọn không khớp chiều/ngày, hệ thống tự chuyển sang xe cùng loại còn đủ chỗ.

### Xử lý liên hệ/hủy vé

1. Mở **Liên hệ**.
2. Mở yêu cầu hủy vé.
3. Kiểm tra mã vé thuộc tài khoản gửi.
4. Chọn **Duyệt hủy vé** hoặc **Từ chối hủy vé**.
5. Nhập phản hồi.
6. Với duyệt hủy:
   - Vé và ghế chuyển sang đã hủy.
   - Ghế được trả lại.
   - Thanh toán thành công chuyển sang hoàn tiền nếu có.

### Quản lý khách hàng

1. Mở **Khách hàng**.
2. Tìm tài khoản.
3. Kiểm tra thông tin, vé, trạng thái.
4. Khóa/mở khóa tài khoản nếu cần.

### Quản lý nhân viên

1. Mở **Nhân viên & phân công**.
2. Tạo tài khoản hoặc chọn nhân viên hiện có.
3. Chọn đúng một nhiệm vụ:
   - Điều hành
   - Phòng vé
   - Logistics
   - Marketing
4. Lưu phân công.

### Báo cáo

1. Mở **Báo cáo**.
2. Chọn khoảng ngày.
3. Kiểm tra doanh thu, tuyến xe và vé bán.
4. Xuất CSV nếu cần.

### Nhật ký

1. Mở **Nhật ký**.
2. Kiểm tra thao tác thanh toán, duyệt tour, cập nhật vé.
3. Nhật ký chỉ xem, không sửa hoặc xóa.

## 3. Vai trò Điều hành

Tài khoản `manage@example.com`.

Được mở:
- Dashboard
- Chuyến xe
- Tuyến/điểm dừng
- Xe/ghế
- Tài xế

Không được mở:
- Thanh toán
- Liên hệ
- Quản lý khách hàng
- Nội dung

Test: đăng nhập, mở `Quản lý chuyến xe`, tạo hoặc cập nhật chuyến, gán tài xế. Sau đó thử mở trang Thanh toán; hệ thống phải hiện “Không có quyền truy cập”.

## 4. Vai trò Phòng vé

Tài khoản `staff@example.com`.

Được mở:
- Dashboard
- Đặt vé/bán vé
- Thanh toán
- Khách hàng
- Liên hệ

Không được mở:
- Chuyến xe
- Tuyến/xe
- Nội dung

Test: đăng nhập, mở đặt vé; thử tìm khách hàng, theo dõi thanh toán, xử lý liên hệ. Sau đó thử mở Quản lý chuyến xe; phải bị chặn.

## 5. Vai trò Logistics

Tài khoản `logistics@example.com`.

Được mở:
- Dashboard
- Dịch vụ/gửi hàng
- Yêu cầu gói du lịch
- Khách sạn đối tác

Không được mở:
- Liên hệ chung
- Đặt vé
- Nội dung

Test: mở đơn dịch vụ, cập nhật trạng thái vận đơn, duyệt gói tour. Phải không thấy chức năng đặt vé và liên hệ ngoài quyền.

## 6. Vai trò Marketing

Tài khoản `marketing@example.com`.

Được mở:
- Dashboard
- Tin tức
- Tuyển dụng
- Banner
- Tour nội dung

Không được mở:
- Đặt vé
- Thanh toán
- Liên hệ

Test: tạo/sửa tin tức, banner, tour nội dung. Sau đó thử mở đặt vé; phải bị chặn.

## 7. Dữ liệu đã kiểm thử

- 2.200 chuyến xe
- 20 tài xế
- Mọi chuyến mở bán đều có tài xế
- 33 tài khoản
- Vé 1 ghế và 2 ghế đã tạo
- Gói 2 khách và 10 khách đã tạo
- Thanh toán đã được duyệt
- Gói tour đã được duyệt
- Gửi hàng 10/20/21 kg đã lưu đúng phí
