# Đối chiếu yêu cầu đề tài với ứng dụng hiện tại

## Yêu cầu trong đề tài

Đề tài yêu cầu xây dựng website cho công ty vận tải hành khách và hàng hóa tại Bạc Liêu, nhằm:

- giới thiệu công ty và các dịch vụ;
- cung cấp thông tin tuyến, lịch khởi hành và lịch trình;
- hỗ trợ mua vé trực tuyến, chọn ghế/giường;
- hỗ trợ vận chuyển hàng hóa, xe trung chuyển, trạm dừng chân;
- cung cấp tin tức, khuyến mãi, liên hệ, tuyển dụng;
- xây dựng khu vực quản lý cho nhân viên và quản trị.

## Kết quả đối chiếu

| Yêu cầu | Trạng thái | Minh chứng trong mã nguồn |
| --- | --- | --- |
| Giới thiệu công ty | Đã có | `Website_Customer/pages/GioiThieu.php` |
| Trang chủ và tìm chuyến | Đã có | `Website_Customer/pages/Index.php` |
| Lịch trình và giá vé | Đã có | `Website_Customer/pages/LichTrinh.php` |
| Đặt vé trực tuyến | Đã có | `Website_Customer/pages/DatVe.php`, `backend/controllers/DatVeController.php` |
| Chọn ghế/giường | Đã có | Sơ đồ ghế trong luồng đặt vé |
| Vận chuyển hàng hóa | Đã có | `Website_Customer/pages/DatDichVu.php` |
| Xe trung chuyển | Đã có | `DichVu.php`, `DatDichVu.php` |
| Trạm dừng chân / điểm nghỉ | Đã có thông tin công khai | `Website_Customer/pages/DichVu.php` |
| Tin tức và khuyến mãi | Đã có | `Website_Customer/pages/TinTuc.php` |
| Liên hệ và hỗ trợ | Đã có | `LienHe.php`, `HoTro.php` |
| Tuyển dụng | Đã có | `Website_Customer/pages/TuyenDung.php` |
| Quản lý vé, chuyến, tuyến, xe | Đã có | `Website_Manage/admin/modules/` |
| Phân quyền nhân viên | Đã có | Vai trò điều hành, phòng vé, logistics, marketing |
| Tra cứu vé công khai | Đã bổ sung | `Website_Customer/pages/TraCuu.php` |
| Tra cứu vận đơn công khai | Đã bổ sung | `Website_Customer/pages/TraCuu.php` |
| Theo dõi vận đơn trong tài khoản | Có thể tra cứu công khai | Không thêm tab riêng vào hồ sơ khách |
| Thanh toán trực tuyến thật | Chưa triển khai | Luồng hiện là mô phỏng bằng giao dịch `MOCK-*` |
| Gửi email/SMS tự động | Chưa triển khai | Chưa tích hợp nhà cung cấp thông báo |
| Chiều về/khứ hồi | Chưa triển khai | Hệ thống hiện tập trung chuyến khởi hành từ Bạc Liêu |

## Các bổ sung mới trong đợt đối chiếu

1. Thêm mục `Giới thiệu` và `Lịch trình` vào menu chính.
2. Thêm trang `Tra cứu vé & vận đơn` cho phép tra cứu công khai bằng mã và số điện thoại.
3. Không thêm tab vận đơn vào hồ sơ khách hàng; dùng khung tra cứu nhỏ nổi trên header.
4. Đổi liên kết biểu tượng tìm kiếm trên header sang trang tra cứu công khai.
5. Cập nhật địa chỉ doanh nghiệp để không còn dòng giữ chỗ `Số 00, đường ...`.

## Các hạng mục cần thay dữ liệu thực trước triển khai

- Thông tin địa chỉ văn phòng, hotline và email trong `Website_Customer/backend/config/app.php`.
- Dữ liệu tuyến, giá vé, giờ chạy, xe và tài xế.
- Chính sách thanh toán, đổi vé, hoàn vé và vận chuyển.
- Chính sách bảo mật khi công bố thực tế.
