# Báo cáo kiểm thử demo toàn dự án

Ngày kiểm thử: 21/12/2026

## 1. Phạm vi

Đã kiểm thử trực tiếp trên XAMPP local và cơ sở dữ liệu hiện có:

- Website khách hàng
- Khu quản trị
- Quyền đăng nhập theo vai trò
- Đặt vé thường xuyên
- Gói du lịch
- Thanh toán
- Gửi hàng
- Khách sạn liên kết
- Đánh giá
- Liên hệ/hủy vé
- Tuyển dụng
- Tra cứu vé
- Quản lý chuyến xe, xe, nhân sự, báo cáo và nhật ký

Không chạy `reset_demo.php`, không xóa database, không truncate bảng. Mọi dữ liệu demo được thêm qua luồng chức năng hoặc dữ liệu hiện có.

## 2. Tài khoản demo

| Vai trò | Email | Mật khẩu |
|---|---|---|
| Quản trị | `admin@example.com` | `12345678` |
| Điều hành | `manage@example.com` | `12345678` |
| Phòng vé | `staff@example.com` | `12345678` |
| Logistics | `logistics@example.com` | `12345678` |
| Marketing | `marketing@example.com` | `12345678` |
| Khách hàng demo | `customer@example.com` | `12345678` |
| Khách hàng Hứa Trí Nguyên | `huatringuyen345@gmail.com` | `12345678` |

## 3. Kết quả chính

| Chức năng | Kết quả | Ghi chú |
|---|---|---|
| Cú pháp PHP toàn dự án | Đạt | Không phát hiện lỗi cú pháp PHP |
| Trang khách hàng | Đạt | Các trang chính mở 200 và không còn fatal PHP |
| Giới thiệu | Đã sửa | Trang trước crash do gọi `$conn` khi chế độ bỏ qua database |
| Đăng ký tài khoản | Đạt | Tài khoản demo mới được tạo và lưu |
| Cập nhật hồ sơ | Đạt | Tên, điện thoại và địa chỉ được lưu |
| Đổi mật khẩu | Đạt | Mật khẩu mới hoạt động |
| Đăng nhập/đăng xuất | Đạt | Session khách và nhân viên riêng biệt |
| Lịch trình 7 ngày | Đạt | Khung giờ 05:00–17:30 |
| Ngày khởi hành trong popup | Đạt | Popup hiển thị ngày và giờ |
| Đặt vé 1 ghế | Đạt | Chọn đúng 1 ghế |
| Đặt vé 2 ghế | Đạt | Chọn đúng 2 ghế |
| Đặt gói du lịch | Đạt | Yêu cầu được lưu trong `tour_combo_yeu_cau` |
| Duyệt gói du lịch | Đạt | Tạo vé khứ hồi, thanh toán và đơn khách sạn |
| Duyệt gói 10 khách | Đã sửa và đạt | Ưu tiên xe đã chọn; tự đổi sang xe cùng loại đủ chỗ khi xe chọn không khớp chiều/ngày |
| Thanh toán | Đạt | Giao dịch chờ duyệt và nhân viên xác nhận thành công |
| Hủy vé | Đạt | Khách gửi yêu cầu, admin có thể duyệt |
| Gửi hàng 10/20/21 kg | Đạt | 10k/20k/30k theo mốc 10 kg |
| Ẩn khách sạn khi gửi hàng | Đạt | Ô tư vấn khách sạn chỉ hiện khi chọn dịch vụ khách sạn |
| Khách sạn liên kết | Đạt | Đơn tư vấn được lưu |
| Đánh giá | Đạt | Đánh giá được lưu trạng thái chờ duyệt |
| Liên hệ/góp ý | Đạt | Liên hệ được lưu và hiển thị trong quản trị |
| Tuyển dụng | Đạt | Hồ sơ được lưu |
| Tra cứu vé | Đạt | Tra cứu mã thật hiển thị khách hàng, chuyến, ghế và trạng thái |
| Phân quyền | Đạt | Nhân viên không được truy cập module ngoài quyền |
| Giao xe cho tài xế | Đạt | Mọi chuyến mở bán đều có `ma_tai_xe` |

## 4. Lỗi đã sửa

### 4.1 Trang giới thiệu bị fatal

Trang giới thiệu đặt `APP_SKIP_DATABASE=true`, trong khi header vẫn truy cập `$conn`.

- Nguyên nhân: header chạy truy vấn thông báo khi không nạp database.
- Sửa: guard kiểm tra `$conn` trước truy vấn.
- Kết quả: trang mở bình thường, không còn fatal/warning.

### 4.2 Thanh toán không có mã đơn

Truy cập thanh toán trực tiếp hoặc redirect không mã đơn bị chuyển sai sang `/pages/TaiKhoan.php`.

- Nguyên nhân: đường dẫn redirect sai cấp thư mục.
- Sửa: chuyển redirect về `TaiKhoan.php?tab=ve`.
- Kết quả: không còn 404.

### 4.3 Duyệt gói du lịch thiếu xe

Nhân viên chọn duyệt gói ghế nhưng xe đã chọn không chạy đúng chiều hoặc ngày.

- Nguyên nhân: logic chỉ nhận xe trùng chính xác mã xe.
- Sửa: giữ xe đã chọn nếu khớp và còn chỗ; nếu không, tự chọn xe cùng loại còn đủ chỗ.
- Kết quả: gói 2 khách/10 khách được duyệt cho chiều đi và chiều về.

### 4.4 Tính phí vận chuyển

Luồng trước tính phí theo số lượng kiện hoặc giá tham khảo.

- Sửa: vận chuyển hàng tính theo khối lượng:
  - 10 kg → 10.000đ
  - 20 kg → 20.000đ
  - 21 kg → 30.000đ
- Cả giao diện và backend lưu đơn cùng quy tắc.

### 4.5 Form gửi hàng vẫn hiện khách sạn

Người chọn gửi hàng/trung chuyển vẫn thấy ô chọn khách sạn vì PHP render thẻ select dù JS ẩn.

- Sửa: render trường khách sạn chỉ khi dịch vụ là `khach_san`.
- Kết quả: gửi hàng không còn trường khách sạn.

### 4.6 Tên khách hàng bị sai mã UTF-8

Một số bản ghi hiển thị `Nguy?n Th? Lan`.

- Nguyên nhân: dữ liệu sao chép cũ không được ghi qua kết nối UTF-8 đúng.
- Sửa: đồng bộ tên từ `nguoi_dung` sang vé, dịch vụ, tour và liên hệ.
- Kết quả: tên hiển thị đúng tiếng Việt.

### 4.7 Phiên tài khoản đã reset

Session cũ giữ `ma_nguoi_dung` không còn tồn tại trong dữ liệu mới.

- Sửa: trang đặt vé kiểm tra lại tài khoản trong CSDL trước khi lưu.
- Kết quả: tài khoản cũ được yêu cầu đăng nhập lại thay vì lỗi foreign key.

## 5. Trạng thái CSDL sau kiểm thử

Số liệu ghi nhận khi kết thúc:

- Tài khoản: 33
- Vé/gói đặt vé: 30
- Yêu cầu gói du lịch: 7
- Đơn dịch vụ: 9
- Giao dịch thanh toán: 5
- Liên hệ: 4
- Đánh giá: 2
- Hồ sơ tuyển dụng: 1
- Chuyến xe mở bán: 2.200
- Chuyến chưa phân tài xế: 0

## 6. Các mục được coi là pass có điều kiện

- Đánh giá có giới hạn chống spam 60 giây, là hành vi đúng, không phải lỗi.
- Thanh toán QR GitHub Pages là trang chuyển khoản minh họa; không thu tiền thật.
- Thông tin khách sạn, trạm dừng và tài liệu đối tác được kiểm thử demo; trước vận hành cần thay bằng dữ liệu thực.
