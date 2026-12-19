# Báo cáo đánh giá website Tài Nguyên

**Phạm vi:** Website khách hàng (`Website_Customer`), khu vực quản lý (`Website_Manage`), schema/migration trong `database` và công cụ thử tải cục bộ (`tools/load-test`).

**Mục đích:** Tổng hợp chính xác các chức năng đã triển khai, phân loại theo quản trị viên, nhân viên theo vai trò và khách hàng; chỉ rõ phần nào đang kết nối cơ sở dữ liệu, phần nào mới ở mức mô phỏng/dữ liệu mẫu và các hạng mục cần hoàn thiện trước khi đưa vào vận hành thực tế.

> **Ghi nhận kiểm tra thực tế:** Đã chạy `php -l` trên toàn bộ **99 tệp PHP** thuộc `Website_Customer`, `Website_Manage`, `database` và `tools` (đạt 100%, không có lỗi cú pháp). Đã chạy unit test CLI cho helper đặt vé/UI và smoke render (`error_reporting(E_ALL)`) cho các trang khách hàng (`DatVe.php`, `DatDichVu.php`, `HoTro.php`, `LienHe.php`, `TuyenDung.php`). Ở lần cập nhật giao diện gần nhất, đã kiểm tra chuyển đổi hai chế độ tìm kiếm trên trang chủ và gửi truy vấn “khuyến mãi” tới trang kết quả thành công. CRUD toàn phần trong khu quản lý chưa chạy lại trên trình duyệt; kết quả chạy demo trước đó xem tại [docs/BAO_CAO_DEMO_KHACH_HANG_NHAN_VIEN.md](./docs/BAO_CAO_DEMO_KHACH_HANG_NHAN_VIEN.md). Dữ liệu tuyến, giá, giờ chạy, thông tin liên hệ doanh nghiệp và tài khoản mẫu vẫn cần được xác minh/thay thế trước khi dùng thật.

---

## 1. Kết luận chung

Dự án đã có nền tảng hoàn chỉnh tương đối đầy đủ cho mô hình vận hành nhà xe gồm 2 ứng dụng PHP thuần (`mysqli`) tách biệt phiên làm việc (`TN_CUSTOMER_SESSION` và `TN_STAFF_SESSION`), dùng chung cơ sở dữ liệu MySQL/MariaDB (`website_tainguyen`) và thư mục tệp tải lên tập trung (`storage/uploads/`):

- **Website khách hàng (`Website_Customer`):** Có đầy đủ trang công khai đọc từ CSDL (tuyến, lịch chuyến mở bán theo ngày, tour du lịch, dịch vụ, banner dịch vụ, tin tức, FAQ, tuyển dụng, đánh giá), tìm kiếm nội dung toàn website, tài khoản khách hàng, đặt vé chọn chuyến và sơ đồ ghế/giường thật, thanh toán mô phỏng, đăng ký gửi hàng/trung chuyển/điểm dừng chân/khách sạn, gửi liên hệ/hủy vé, ứng tuyển và gửi đánh giá.
- **Khu vực quản lý (`Website_Manage`):** Có hệ thống **phân quyền theo 4 vai trò nghiệp vụ cố định** (`dieu_hanh`, `phong_ve`, `logistics`, `marketing`) và quản trị viên (`quan_tri`), kiểm tra lại quyền và trạng thái tài khoản từ CSDL trên mỗi yêu cầu, chống CSRF ở mọi form POST, ghi nhật ký hoạt động chỉ đọc và đầy đủ các module bán vé quầy, xử lý đặt vé, thanh toán/hoàn tiền, điều hành chuyến/đội xe/tuyến/tài xế, đơn dịch vụ, khách hàng, chăm sóc khách hàng, quản trị nội dung và thống kê doanh thu (xuất CSV).
- **Cơ sở dữ liệu & công cụ:** Schema và chuỗi migration `001`–`015` hỗ trợ cài đặt qua CLI ([install.php](./Website_Customer/backend/tools/install.php)) có bảng `schema_migrations`; migration `015` bổ sung dữ liệu danh mục điểm dừng chân và khách sạn. Dự án cũng có công cụ reset lịch demo và bộ chạy bot giả lập tải nội bộ (`tools/load-test/`).

Tuy nhiên, hệ thống vẫn còn các giới hạn cần giải quyết trước khi đưa lên production:

1. **Thanh toán trực tuyến vẫn là mô phỏng (`MOCK-...`):** `ThanhToan.php` chỉ giả lập trạng thái thanh toán thành công/thất bại để kiểm thử luồng dữ liệu, chưa kết nối cổng thanh toán thật hoặc đối soát ngân hàng tự động.
2. **Chưa có cơ chế tự động hết hạn giữ chỗ:** Đơn mới tạo ở trạng thái `cho_xac_nhan` / `giu_cho` chưa có tác vụ tự động giải phóng ghế sau thời gian chờ thanh toán.
3. **Chưa mở bán chiều về / khứ hồi:** Luồng đặt vé chỉ phục vụ các chuyến khởi hành từ Bạc Liêu; cả giao diện lẫn server (`DatVeController.php`) hiện từ chối yêu cầu chiều về.
4. **Một số bảng/nội dung chưa có giao diện quản trị hoặc chưa gắn nghiệp vụ:** Chưa có module quản trị cho `tuyen_dung` / `ho_so_ung_tuyen`, `hoi_dap` (FAQ), danh mục `dich_vu` (giá tham khảo) và `khuyen_mai`. Khách hàng đã có thể gửi yêu cầu điểm dừng chân/khách sạn, nhưng đây là yêu cầu tư vấn/báo giá, không phải đặt phòng hay mua dịch vụ đã xác nhận. Thông tin doanh nghiệp trong [app.php](./Website_Customer/backend/config/app.php) và phần mô tả tĩnh ở `GioiThieu.php` / `DichVu.php` vẫn đang khai báo mẫu.
5. **Chưa có thông báo tự động & kiểm thử tự động:** Hệ thống chưa tích hợp gửi email/SMS (`mail()`/PHPMailer); thư mục `Website_Manage/tests/` chưa có bộ test tự động.

---

## 2. Quản trị viên (`quan_tri`)

### Đã có

- **Đăng nhập & xác thực:** Đăng nhập riêng tại `Website_Manage/admin/login.php`; không có luồng tự đăng ký tài khoản nội bộ; kiểm tra lại vai trò và trạng thái `hoat_dong` từ CSDL trên mỗi trang.
- **Toàn quyền & xem thử phân quyền (`preview-role.php`):** Admin có toàn bộ 13 nhóm quyền chức năng và có nút **Xem thử theo nhiệm vụ** trên sidebar để chuyển sang chế độ xem thử chỉ đọc của 4 vai trò nhân viên (mọi thao tác POST đều bị chặn khi đang xem thử).
- **Quản lý nhân sự & tài khoản (`staff.php`, `customers.php`, `drivers.php`):**
  - Tạo tài khoản nhân viên mới, gán 1 trong 4 vai trò cố định (`dieu_hanh`, `phong_ve`, `logistics`, `marketing`), cập nhật hồ sơ, khóa/mở khóa và đặt lại mật khẩu.
  - Xem/sửa thông tin khách hàng, khóa/mở khóa tài khoản khách hàng (`customers.php`).
  - Quản lý tài khoản tài xế, số/hạng/hạn giấy phép lái xe trong `ho_so_tai_xe` và xem lịch sử phân công (`drivers.php`).
- **Quản trị nội dung & kiểm duyệt:**
  - Duyệt xuất bản hoặc ẩn bài viết tin tức (`news.php` — quyền xuất bản/ẩn chỉ dành cho admin).
  - Thêm/sửa/ẩn/hiện/xóa tour du lịch (`tours.php`) và banner trang Dịch vụ (`service-banners.php`).
  - Duyệt/ẩn đánh giá khách hàng (`reviews.php`) và xử lý liên hệ (`contacts.php`).
- **Vận hành, bán vé, tài chính & giám sát:**
  - Đầy đủ quyền trên `dashboard.php`, `counter.php`, `bookings.php`, `ticket.php`, `payments.php`, `trips.php`, `fleet.php`, `services.php`, `reports.php` (báo cáo doanh thu theo ngày/tháng/năm, tuyến, phương thức thanh toán, hiệu suất xe và xuất CSV).
  - **Nhật ký hoạt động (`audit.php`):** Xem, lọc theo người dùng/nhóm chức năng/từ khóa/thời gian trên `nhat_ky_hoat_dong`; nhật ký chỉ đọc, không có chức năng sửa/xóa.
- **Hồ sơ cá nhân (`profile.php`):** Cập nhật họ tên, số điện thoại, địa chỉ và đổi mật khẩu (bắt buộc nhập mật khẩu hiện tại).

### Còn thiếu / cần hoàn thiện

- **Quản trị một số nội dung công khai còn lại:** Chưa có giao diện quản trị cho vị trí tuyển dụng & hồ sơ ứng tuyển (`tuyen_dung`, `ho_so_ung_tuyen`), câu hỏi thường gặp (`hoi_dap`), danh mục dịch vụ & giá gốc (`dich_vu`) và mã khuyến mãi (`khuyen_mai`).
- **Đối soát & hoàn tiền thực tế:** Mục `payments.php` ghi nhận thu tiền thủ công (yêu cầu mã giao dịch với phương thức ngoài tiền mặt) và hoàn tiền trong hệ thống; chưa tích hợp webhook/API đối soát ngân hàng hoặc cổng thanh toán.
- **Vận hành nâng cao:** Chưa có chức năng sao lưu/khôi phục CSDL trực tiếp từ giao diện quản trị, chưa có quản lý phiên đăng nhập đa thiết bị hoặc lịch sử đăng nhập thất bại để khóa tự động.

---

## 3. Nhân viên (`dieu_hanh`, `phong_ve`, `logistics`, `marketing`, `nhan_vien`)

### Đã có

- **Tách quyền rõ ràng ở server (`admin_require_permission()`):** Menu chỉ hiển thị mục được phép và mọi endpoint đều kiểm tra quyền ở server (trả HTTP 403 nếu vượt quyền):
  - **Điều hành (`dieu_hanh`):** Tổng quan (`xem_dashboard`), Chuyến xe (`chuyen_xe`), Phân công tài xế (`phan_cong_tai_xe`), Xe & sơ đồ ghế (`xe`), Tuyến & điểm dừng (`tuyen`), Hồ sơ tài xế (`nhan_vien`). Trong `trips.php` đã chặn tạo/sửa chuyến trùng giờ xe, trùng giờ tài xế và tài xế hết hạn giấy phép.
  - **Phòng vé (`phong_ve`):** Tổng quan, Bán vé tại quầy (`counter.php` khóa dòng chuyến `FOR UPDATE` + ràng buộc duy nhất `uk_chuyen_ghe_dang_dat`), Đặt vé & in vé (`bookings.php`, `ticket.php`), Thanh toán (`payments.php`), Khách hàng (`customers.php` — sửa hồ sơ, không được khóa tài khoản), Liên hệ & duyệt đánh giá (`contacts.php`, `reviews.php`).
  - **Logistics (`logistics`):** Tổng quan, Đơn dịch vụ & cập nhật trạng thái vận đơn hàng hóa (`services.php`).
  - **Marketing (`marketing`):** Tổng quan, Tin tức (`news.php` — tạo/sửa bài ở trạng thái `ban_nhap` chờ admin duyệt, không được sửa bài đã xuất bản hay tự xuất bản), Tour du lịch (`tours.php`), Banner trang Dịch vụ (`service-banners.php`).
  - **Nhân viên cũ (`nhan_vien`):** Không được tự động cấp quyền module nghiệp vụ nào; chỉ truy cập được `profile.php` cho đến khi admin phân công nhiệm vụ mới.
- **Tài khoản cá nhân (`profile.php`):** Nhân viên tự sửa họ tên/SĐT/địa chỉ, đổi mật khẩu và đăng xuất qua POST có CSRF.

### Còn thiếu / cần làm rõ

- **Phân công & theo dõi tác nghiệp cá nhân:** Chưa có cơ chế nhận/gán đơn đặt vé, đơn dịch vụ hoặc yêu cầu liên hệ cho từng nhân viên cụ thể, chưa có SLA hay nhắc việc.
- **Giao tiếp với khách hàng qua hệ thống:** Phản hồi liên hệ (`lien_he`) hoặc cập nhật trạng thái đơn vé/vận đơn chỉ lưu CSDL, chưa tự động gửi email/SMS thông báo tới khách.
- **Xử lý biến động vé phức tạp:** Chưa có chức năng đổi ghế/đổi chuyến trực tiếp trên đơn hiện có (hiện nhân viên xác nhận/hủy ở `bookings.php` hoặc hoàn tiền ở `payments.php` rồi tạo đơn mới tại quầy).

---

## 4. Khách hàng (`Website_Customer`)

### Đã có

- **Trang thông tin & tra cứu công khai:**
  - Trang chủ ([Index.php](./Website_Customer/pages/Index.php)): một khung tìm kiếm có thể chuyển giữa **Tìm chuyến** (tuyến/ngày đi) và **Tìm thông tin**; chế độ tìm thông tin dẫn đến [TimKiem.php](./Website_Customer/pages/TimKiem.php), tìm tin tức/khuyến mãi, tuyến, tour, dịch vụ, FAQ và tuyển dụng. Trang cũng có bộ lọc khung giờ, danh sách tour du lịch (`tour_du_lich`), banner ưu đãi/dịch vụ (`dich_vu_banner`), tin khuyến mãi (`tin_tuc`) và bộ đếm khách đang hoạt động (`ActiveCustomers.php`).
  - Lịch trình ([LichTrinh.php](./Website_Customer/pages/LichTrinh.php)): lọc tuyến và xem danh sách chuyến đang mở bán theo ngày qua JSON.
  - Dịch vụ ([DichVu.php](./Website_Customer/pages/DichVu.php)), Tin tức ([TinTuc.php](./Website_Customer/pages/TinTuc.php)), Hỗ trợ/FAQ ([HoTro.php](./Website_Customer/pages/HoTro.php)), Tuyển dụng ([TuyenDung.php](./Website_Customer/pages/TuyenDung.php)), Đánh giá ([DanhGia.php](./Website_Customer/pages/DanhGia.php)), Giới thiệu ([GioiThieu.php](./Website_Customer/pages/GioiThieu.php)).
- **Tài khoản khách hàng (`Login.php`, `TaiKhoan.php`):**
  - Đăng ký, đăng nhập, đăng xuất qua POST có CSRF; mật khẩu băm `password_hash()`; tự động chuyển hướng nếu tài khoản nội bộ đăng nhập vào khu khách hàng.
  - Cập nhật họ tên/SĐT/địa chỉ, đổi mật khẩu và xem lịch sử vé gắn đúng `ma_nguoi_dung` đăng nhập (kèm nút mở trang thanh toán mô phỏng cho đơn chưa thanh toán).
- **Đặt vé theo chuyến thật (`DatVe.php`, `DatVeController.php`):**
  - Yêu cầu đăng nhập tài khoản khách hàng; lấy tuyến, chuyến đang `mo_ban` chưa khởi hành và số chỗ còn trống từ `chuyen_xe` & `chi_tiet_ve`; giá lấy từ chuyến đã chọn.
  - Cho phép chọn 1–10 vé, chọn vị trí ghế (`G01`...) hoặc giường tầng dưới/tầng trên (`D01`..., `T01`...), hình thức thanh toán dự kiến và yêu cầu xe trung chuyển. Lưu `dat_ve`, `chi_tiet_ve`, `ghe_xe`, `thanh_toan` trong DB transaction; sử dụng PRG (`303`) sau khi đặt thành công.
  - Mã nguồn view `DatVe.php` đã được tách gọn thành partials trong `includes/booking/`, helper dùng chung (`helpers/ui.php`, `helpers/booking.php`) và `assets/js/booking.js`.
- **Thanh toán mô phỏng (`ThanhToan.php`, `ThanhToanController.php`):**
  - Kiểm tra quyền sở hữu đơn; cho phép xác nhận hoặc hủy giao dịch mô phỏng (`MOCK-...`), cập nhật trạng thái đơn/giao dịch và ghi `lich_su_thanh_toan`.
  - Khi chọn chuyển khoản, trang hiển thị QR đồ họa minh họa có nhãn DEMO và thông tin đơn/tiền để mô phỏng giao diện. Mã này không quét được bằng ứng dụng ngân hàng, không kết nối cổng thanh toán và không thu tiền thật.
- **Dịch vụ, liên hệ, hủy vé, ứng tuyển & đánh giá:**
  - `DatDichVu.php` cho đăng ký gửi hàng, xe trung chuyển, điểm dừng chân và khách sạn; lưu yêu cầu vào `dat_dich_vu` và chi tiết hàng hóa vào `chi_tiet_hang` khi áp dụng. Điểm dừng chân/khách sạn cần nhân viên báo giá, chưa có quy trình xác nhận đặt chỗ hoặc thanh toán dịch vụ.
  - `HoTro.php` (hủy vé/hoàn tiền) và `LienHe.php` lưu vào `lien_he`.
  - `TuyenDung.php` lưu vào `ho_so_ung_tuyen`.
  - `DanhGia.php` gửi đánh giá vào `danh_gia` ở trạng thái `cho_duyet` (có honeypot chống bot và giới hạn tần suất 60 giây).

### Còn thiếu / cần làm

- **Chiều về / khứ hồi:** Chưa mở bán và chưa có tuyến ngược trong luồng đặt vé.
- **Giữ ghế có thời hạn & thanh toán trực tuyến thật:** Đơn mới đặt chưa tự hết hạn giải phóng ghế; giao dịch vẫn là mô phỏng.
- **Theo dõi yêu cầu khác trong `TaiKhoan.php`:** Khách hàng xem được danh sách vé đặt nhưng chưa có tab/màn hình theo dõi **đơn dịch vụ/vận đơn**, **phản hồi liên hệ/yêu cầu hủy vé** hoặc **hồ sơ ứng tuyển**; cũng chưa có thao tác tự hủy/đổi vé trực tiếp trong `TaiKhoan.php`.
- **Đính kèm CV & áp dụng mã khuyến mãi:** Form ứng tuyển chưa hỗ trợ upload tệp CV; form đặt vé chưa tích hợp nhập/áp dụng mã `khuyen_mai`.

---

## 5. Đánh giá cơ sở dữ liệu và mức độ tích hợp

### Schema đã có (`database/website_tainguyen.sql` & migrations `001`–`015`)

- **Tài khoản, phân quyền & audit:** `vai_tro`, `nguoi_dung`, `quyen_nguoi_dung`, `ho_so_tai_xe`, `nhat_ky_hoat_dong`.
- **Tuyến, đội xe & lịch chạy:** `diem_dung`, `tuyen_duong`, `loai_xe`, `xe`, `ghe_xe`, `gio_khoi_hanh_tuyen`, `chuyen_xe`.
- **Đặt vé & thanh toán:** `dat_ve`, `chi_tiet_ve`, `thanh_toan`, `lich_su_thanh_toan`, `khuyen_mai`, `phuong_thuc_thanh_toan`.
- **Dịch vụ & vận đơn:** `dich_vu`, `dat_dich_vu`, `chi_tiet_hang`, `dich_vu_banner`.
- **Nội dung & hỗ trợ:** `tour_du_lich`, `tin_tuc`, `hoi_dap`, `tuyen_dung`, `ho_so_ung_tuyen`, `lien_he`, `danh_gia`.
- **Theo dõi migration:** `schema_migrations` (được tạo và ghi nhận tự động bởi `Website_Customer/backend/tools/install.php`).

### Tình trạng đồng bộ & tích hợp

- **Đã tích hợp hai chiều CSDL:** Tuyến đường, xe, ghế, chuyến xe, đặt vé, thanh toán/lịch sử thanh toán, đơn dịch vụ/vận đơn, khách hàng, nhân viên/tài xế, liên hệ, đánh giá, tin tức, tour du lịch và banner dịch vụ đều đã đọc/ghi đồng bộ giữa `Website_Customer` và `Website_Manage`.
- **Được website khách sử dụng nhưng chưa có admin CRUD:** `tuyen_dung` (hiển thị vị trí tuyển dụng), `ho_so_ung_tuyen` (nhận hồ sơ ứng tuyển), `hoi_dap` (FAQ) và danh mục `dich_vu` (giá tham khảo).
- **Schema chưa khai thác hoặc đã chuyển mô hình:**
  - `khuyen_mai`: có bảng trong schema nhưng chưa gắn vào luồng tính giá đặt vé hoặc module quản trị.
  - Migration `015_service_hotel_stop_catalog.sql` bổ sung các bản ghi danh mục `tram_dung` và `khach_san`; danh mục giá vẫn chưa có giao diện CRUD trong khu quản lý.
  - `quyen_nguoi_dung` (migration `009`): đã chuyển sang mô hình phân quyền cố định theo 4 vai trò nhân viên ở migration `014` và `_helpers.php`; `staff.php` xóa các dòng quyền lẻ cũ khi phân công lại vai trò.
- **Dữ liệu mẫu & tài liệu cần đồng bộ:**
  - Chuyến xe mở bán phụ thuộc dữ liệu lịch tương lai trong `chuyen_xe` (có script hỗ trợ demo [reset_demo.php](./database/tools/reset_demo.php) và [update_demo_schedule.php](./database/tools/update_demo_schedule.php)).
  - Tài liệu [docs/permissions.md](./docs/permissions.md) và một phần [docs/architecture.md](./docs/architecture.md) vẫn còn mô tả cũ (nói chưa tách quyền nhân viên hoặc chưa có module mở rộng), cần cập nhật đồng bộ với kiến trúc hiện tại.

---

## 6. Các vấn đề cần xử lý trước khi đưa vào sử dụng thật

1. **Hoàn thiện thanh toán thực tế & tự động nhả ghế:** Thay luồng mô phỏng `MOCK-...` bằng cổng thanh toán/chính sách thu tiền rõ ràng và thêm job tự động hủy đơn quá hạn giữ chỗ.
2. **Kiểm thử nghiệp vụ đầu cuối & kiểm thử tự động:** Bổ sung test tự động trong `Website_Manage/tests/` và kiểm thử trực tiếp toàn bộ luồng ghi (đặt vé, bán vé quầy, xung đột ghế đồng thời, thanh toán, hoàn tiền, phân quyền 4 vai trò, upload ảnh).
3. **Bảo mật cấu hình & thay dữ liệu mẫu:** Nạp biến môi trường DB an toàn với tài khoản DB quyền tối thiểu; thay thông tin công ty mẫu (`app.php`), xóa tài khoản/seed demo và các file lưu trữ tạm ở gốc repo (`tin tức.zip`, `bản lưu chuân chay với 4 bot/`) trước khi đóng gói triển khai.
4. **Thông báo cho khách hàng:** Bổ sung gửi email/SMS khi xác nhận/hủy vé, phản hồi liên hệ hoặc cập nhật vận đơn.
5. **Hoàn thiện các màn hình quản trị còn thiếu:** Quản trị tuyển dụng/hồ sơ ứng tuyển, FAQ, danh mục dịch vụ và khuyến mãi.

---

## 7. Thứ tự ưu tiên đề xuất

### Ưu tiên 1 — Khép kín nghiệp vụ lõi & kiểm thử

- Thêm cơ chế hết hạn giữ ghế cho đơn `cho_xac_nhan` / `giu_cho`.
- Tích hợp cổng thanh toán thật (hoặc chuẩn hóa quy trình xác nhận thu/hoàn tiền thực tế).
- Kiểm thử E2E trên trình duyệt và bổ sung test tự động cho đặt vé, bán vé quầy, xử lý tranh chấp ghế và phân quyền 4 vai trò.

### Ưu tiên 2 — Hoàn thiện trải nghiệm khách hàng

- Tích hợp gửi thông báo email/SMS khi trạng thái vé, dịch vụ hoặc liên hệ thay đổi.
- Mở rộng [TaiKhoan.php](./Website_Customer/pages/TaiKhoan.php) để khách theo dõi đơn dịch vụ/vận đơn, phản hồi liên hệ và trạng thái yêu cầu hủy vé.
- Bổ sung dữ liệu tuyến ngược để mở bán chiều về/khứ hồi nếu cần.

### Ưu tiên 3 — Hoàn thiện quản trị nội dung & vận hành

- Bổ sung CRUD quản trị cho tuyển dụng/hồ sơ ứng tuyển (hỗ trợ đính kèm CV), FAQ, danh mục dịch vụ và khuyến mãi.
- Thay toàn bộ dữ liệu mẫu, dọn dẹp tài liệu cũ trong `docs/` cho khớp với code hiện tại và chuẩn hóa quy trình sao lưu DB định kỳ.

---

## 8. Các tài liệu/mã nguồn liên quan

- Kiến trúc hệ thống: [docs/architecture.md](./docs/architecture.md)
- Cơ sở dữ liệu & migration: [docs/database.md](./docs/database.md)
- Danh sách endpoint biểu mẫu: [docs/form-endpoints.md](./docs/form-endpoints.md)
- Báo cáo chạy demo: [docs/BAO_CAO_DEMO_KHACH_HANG_NHAN_VIEN.md](./docs/BAO_CAO_DEMO_KHACH_HANG_NHAN_VIEN.md)
- Backend & giao diện khách hàng: [Website_Customer/](./Website_Customer/)
- Khu vực quản lý: [Website_Manage/admin/](./Website_Manage/admin/)
- Schema & migrations: [database/migrations/](./database/migrations/)
